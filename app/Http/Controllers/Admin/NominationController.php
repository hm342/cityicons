<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\ScopesToAllowedCities;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\City;
use App\Models\Nomination;
use App\Models\Person;
use App\Support\HtmlSanitizer;
use App\Support\SlugGenerator;
use App\Support\UploadedFileCleaner;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class NominationController extends Controller
{
    use ScopesToAllowedCities;

    public function index(Request $request)
    {
        $query = Nomination::with(['category', 'convertedPerson'])->latest('submitted_at');

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $activeCityId = $this->effectiveAdminCityId();
        $allowedCityIds = $this->allowedCityIds();

        if ($activeCityId) {
            $activeCity = City::find($activeCityId);
            if ($activeCity) {
                $escapedCity = addcslashes($activeCity->name, '\\%_');
                $query->where('nominee_city', 'like', "%{$escapedCity}%");
            }
        } elseif ($allowedCityIds !== null) {
            $cities = City::whereIn('id', $allowedCityIds)->get();
            if ($cities->isEmpty()) {
                $query->whereRaw('1 = 0');
            } else {
                $query->where(function ($q) use ($cities): void {
                    foreach ($cities as $c) {
                        $escaped = addcslashes($c->name, '\\%_');
                        $q->orWhere('nominee_city', 'like', "%{$escaped}%");
                    }
                });
            }
        }

        if ($request->filled('search')) {
            $s = addcslashes((string) $request->search, '\\%_');
            $query->where(function ($q) use ($s): void {
                $q->where('nominee_name', 'like', "%{$s}%")
                    ->orWhere('nominee_city', 'like', "%{$s}%")
                    ->orWhere('nominator_name', 'like', "%{$s}%")
                    ->orWhere('nominator_email', 'like', "%{$s}%");
            });
        }

        $nominations = $query->paginate(15)->withQueryString();

        return view('admin.nominations.index', compact('nominations'));
    }

    public function create()
    {
        $cities = $this->accessibleCities();
        $categories = Category::orderBy('name')->get();
        $selectedCityId = $this->effectiveAdminCityId();

        return view('admin.nominations.create', compact('cities', 'categories', 'selectedCityId'));
    }

    public function store(Request $request)
    {
        $validated = $this->validateNomination($request);
        $this->authorizeCityName($validated['nominee_city']);

        $validated['submitted_at'] = now();
        $nomination = Nomination::create($validated);

        return redirect()->route('admin.nominations.show', $nomination->id)
            ->with('success', "Nomination for \"{$nomination->nominee_name}\" created successfully.");
    }

    public function show($id)
    {
        $nomination = Nomination::with(['category', 'convertedPerson'])->findOrFail($id);
        $this->authorizeNominationCity($nomination);

        return view('admin.nominations.show', compact('nomination'));
    }

    public function edit($id)
    {
        $nomination = Nomination::findOrFail($id);
        $this->authorizeNominationCity($nomination);

        $cities = $this->accessibleCities();
        $categories = Category::orderBy('name')->get();

        return view('admin.nominations.edit', compact('nomination', 'cities', 'categories'));
    }

    public function update(Request $request, $id)
    {
        $nomination = Nomination::findOrFail($id);
        $this->authorizeNominationCity($nomination);

        $oldImagePath = $nomination->nominee_image_path;
        $validated = $this->validateNomination($request, $nomination);
        $this->authorizeCityName($validated['nominee_city']);

        $deleteOldImage = false;
        if ($request->boolean('remove_nominee_image_file')) {
            $validated['nominee_image_path'] = null;
            $deleteOldImage = true;
        } elseif ($request->hasFile('nominee_image_file')) {
            $deleteOldImage = true;
        }

        $nomination->update($validated);

        if ($deleteOldImage && $oldImagePath) {
            UploadedFileCleaner::deleteStoredPath($oldImagePath);
        }

        return redirect()->route('admin.nominations.show', $nomination->id)
            ->with('success', "Nomination for \"{$nomination->nominee_name}\" updated successfully.");
    }

    private function validateNomination(Request $request, ?Nomination $existing = null): array
    {
        $validated = $request->validate([
            'nominee_name' => ['required', 'string', 'max:255'],
            'nominee_city' => ['required', 'string', 'max:255'],
            'nominee_profession' => ['nullable', 'string', 'max:255'],
            'nominee_category_id' => ['nullable', 'exists:categories,id'],
            'nominee_description' => ['nullable', 'string'],
            'nominee_social_instagram' => ['nullable', 'string', 'max:255'],
            'nominee_social_linkedin' => ['nullable', 'string', 'max:255'],
            'nominee_website' => ['nullable', 'string', 'max:255'],
            'nominee_image_file' => ['nullable', 'image', 'max:5120'],
            'nominator_name' => ['required', 'string', 'max:255'],
            'nominator_email' => ['required', 'email', 'max:255'],
            'nominator_phone' => ['nullable', 'string', 'max:50'],
            'relationship_to_nominee' => ['nullable', 'string', 'max:255'],
            'status' => ['required', 'in:pending,reviewed,approved,rejected,converted'],
            'admin_notes' => ['nullable', 'string'],
        ]);

        if (!empty($validated['nominee_category_id'])) {
            $allowedCatIds = $this->filterAllowedCategoryIds([(int) $validated['nominee_category_id']]);
            if (empty($allowedCatIds)) {
                abort(403, 'Selected category belongs to another city edition.');
            }
        }

        $validated['nominee_social_linkedin'] = HtmlSanitizer::safeUrl($validated['nominee_social_linkedin'] ?? null);
        $validated['nominee_website'] = HtmlSanitizer::safeUrl($validated['nominee_website'] ?? null);
        $validated['consent_accuracy'] = $request->boolean('consent_accuracy', $existing?->consent_accuracy ?? true);
        $validated['consent_sharing'] = $request->boolean('consent_sharing', $existing?->consent_sharing ?? true);
        $validated['consent_editorial'] = $request->boolean('consent_editorial', $existing?->consent_editorial ?? true);
        $validated['consent_no_payment'] = $request->boolean('consent_no_payment', $existing?->consent_no_payment ?? true);
        $validated['consent_terms'] = $request->boolean('consent_terms', $existing?->consent_terms ?? true);

        if ($request->hasFile('nominee_image_file')) {
            $validated['nominee_image_path'] = $request->file('nominee_image_file')->store('private/nominations', 'local');
        }

        unset($validated['nominee_image_file']);

        return $validated;
    }

    private function authorizeCityName(string $cityName): void
    {
        $allowed = $this->allowedCityIds();
        if ($allowed === null) {
            return;
        }

        $cities = City::whereIn('id', $allowed)->get();
        $lower = strtolower(trim($cityName));
        foreach ($cities as $c) {
            if ($this->cityNameMatchesToken($lower, $c->name) || $this->cityNameMatchesToken($lower, $c->slug)) {
                return;
            }
        }

        abort(403, 'Nominee city must match your assigned city edition(s).');
    }

    private function cityNameMatchesToken(string $haystackLower, string $token): bool
    {
        $clean = strtolower(trim($token));
        if ($clean === '') {
            return false;
        }

        return preg_match('/(?:^|[\s,\/\-|])' . preg_quote($clean, '/') . '(?:$|[\s,\/\-|])/i', $haystackLower) === 1;
    }

    public function updateStatus(Request $request, $id)
    {
        $nomination = Nomination::findOrFail($id);
        $this->authorizeNominationCity($nomination);

        $validated = $request->validate([
            'status' => ['required', 'in:pending,reviewed,approved,rejected,converted'],
            'admin_notes' => ['nullable', 'string'],
        ]);

        $nomination->update($validated);

        return back()->with('success', 'Nomination status updated to ' . ucfirst($validated['status']));
    }

    public function convertToPerson(Request $request, $id)
    {
        $request->validate([
            'type' => ['nullable', 'in:icon,rising,voice'],
        ]);
        $personType = (string) $request->input('type', 'icon');

        $person = DB::transaction(function () use ($id, $personType): ?Person {
            $nomination = Nomination::whereKey($id)->lockForUpdate()->firstOrFail();
            $this->authorizeNominationCity($nomination);

            if ($nomination->converted_to_person_id) {
                return null;
            }

            $nomineeCityLower = strtolower(trim((string) $nomination->nominee_city));
            $city = City::where('slug', Str::slug((string) $nomination->nominee_city))->first();
            if (!$city && $nomineeCityLower !== '') {
                foreach (City::all() as $candidateCity) {
                    if ($this->cityNameMatchesToken($nomineeCityLower, $candidateCity->name) || $this->cityNameMatchesToken($nomineeCityLower, $candidateCity->slug)) {
                        $city = $candidateCity;
                        break;
                    }
                }
            }

            $resolvedCityId = $this->resolveSubmittedCityId($city?->id);
            $slug = SlugGenerator::unique(Person::class, $nomination->nominee_name);
            $portraitPath = $this->copyNominationImageToPublicPersonStorage($nomination->nominee_image_path);

            $created = Person::create([
                'name' => $nomination->nominee_name,
                'slug' => $slug,
                'type' => $personType,
                'tagline' => $nomination->nominee_profession,
                'profession' => $nomination->nominee_profession,
                'bio' => '<p>' . e($nomination->nominee_description) . '</p>',
                'city_id' => $resolvedCityId,
                'category_id' => $nomination->nominee_category_id,
                'portrait_image' => $portraitPath,
                'cover_image' => $portraitPath,
                'social_instagram' => $nomination->nominee_social_instagram,
                'social_linkedin' => HtmlSanitizer::safeUrl($nomination->nominee_social_linkedin),
                'website' => HtmlSanitizer::safeUrl($nomination->nominee_website),
                'status' => 'draft',
                'year' => date('Y'),
                'month' => date('n'),
            ]);

            if (!empty($nomination->nominee_category_id)) {
                $created->categories()->sync([$nomination->nominee_category_id]);
            }

            $nomination->update([
                'status' => 'converted',
                'converted_to_person_id' => $created->id,
                'admin_notes' => ($nomination->admin_notes ? $nomination->admin_notes . "\n" : '') . 'Converted to profile on ' . now()->toFormattedDateString(),
            ]);

            return $created;
        });

        if (!$person) {
            return back()->with('info', 'This nomination has already been converted to a profile.');
        }

        return redirect()->route('admin.people.edit', $person->id)
            ->with('success', 'Nomination converted to profile draft! You can now refine the bio and publish.');
    }

    public function downloadDocument(Request $request, $id)
    {
        $nomination = Nomination::findOrFail($id);
        $this->authorizeNominationCity($nomination);

        $fieldKey = (string) $request->query('field', '');
        $storedPath = $nomination->nominee_image_path;

        if ($fieldKey !== '' && is_array($nomination->custom_answers)) {
            $match = collect($nomination->custom_answers)->first(
                fn ($row): bool => is_array($row) && ($row['key'] ?? '') === $fieldKey && ($row['type'] ?? '') === 'file'
            );
            $storedPath = is_array($match) ? ($match['value'] ?? null) : null;
        }

        if (!$storedPath || !is_string($storedPath) || str_contains($storedPath, '..') || str_contains($storedPath, '\\') || str_contains($storedPath, "\0")) {
            abort(404);
        }

        if (str_starts_with($storedPath, 'private/')) {
            $disk = Storage::disk('local');
            $rel = $storedPath;
        } elseif (str_starts_with($storedPath, '/storage/nominations/')) {
            $disk = Storage::disk('public');
            $rel = ltrim(substr($storedPath, strlen('/storage/')), '/');
        } else {
            abort(404);
        }

        if (!$disk->exists($rel)) {
            abort(404);
        }

        $root = realpath($disk->path(''));
        $resolved = realpath($disk->path($rel));
        if ($root === false || $resolved === false || !str_starts_with($resolved, $root . DIRECTORY_SEPARATOR)) {
            abort(404);
        }

        $safeFilename = str_replace(['"', '\\', "\r", "\n"], '_', basename($resolved));

        return response()->file($resolved, [
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; sandbox",
            'Content-Disposition' => 'attachment; filename="' . $safeFilename . '"',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function destroy($id)
    {
        $nomination = Nomination::findOrFail($id);
        $this->authorizeNominationCity($nomination);

        $paths = [$nomination->nominee_image_path];
        if (is_array($nomination->custom_answers)) {
            foreach ($nomination->custom_answers as $ans) {
                if (is_array($ans) && ($ans['type'] ?? '') === 'file' && !empty($ans['value'])) {
                    $paths[] = (string) $ans['value'];
                }
            }
        }

        $nomination->delete();
        UploadedFileCleaner::deleteStoredPath(...array_filter($paths));

        return redirect()->route('admin.nominations.index')->with('success', 'Nomination record deleted.');
    }

    private function copyNominationImageToPublicPersonStorage(?string $storedPath): ?string
    {
        if (!$storedPath || str_contains($storedPath, '..')) {
            return null;
        }

        $ext = strtolower(pathinfo($storedPath, PATHINFO_EXTENSION));
        if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
            return null;
        }

        if (str_starts_with($storedPath, '/storage/')) {
            return $storedPath;
        }

        if (str_starts_with($storedPath, 'private/') && Storage::disk('local')->exists($storedPath)) {
            $contents = Storage::disk('local')->get($storedPath);
            $info = @getimagesizefromstring($contents);
            if ($info) {
                $target = 'people/' . Str::random(24) . '.' . $ext;
                Storage::disk('public')->put($target, $contents);
                return '/storage/' . $target;
            }
        }

        return null;
    }

    private function authorizeNominationCity(Nomination $nomination): void
    {
        $allowed = $this->allowedCityIds();
        if ($allowed === null) {
            return;
        }

        $cities = City::whereIn('id', $allowed)->get();
        $nomineeCityLower = strtolower(trim((string) $nomination->nominee_city));

        foreach ($cities as $c) {
            if ($this->cityNameMatchesToken($nomineeCityLower, $c->name) || $this->cityNameMatchesToken($nomineeCityLower, $c->slug)) {
                return;
            }
        }

        abort(403, 'This nomination belongs outside your assigned city edition(s).');
    }
}
