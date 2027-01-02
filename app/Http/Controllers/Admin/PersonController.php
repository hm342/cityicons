<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\ScopesToAllowedCities;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Person;
use App\Models\Tag;
use App\Services\AdminAuditLogger;
use App\Support\HtmlSanitizer;
use App\Support\SlugGenerator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class PersonController extends Controller
{
    use ScopesToAllowedCities;

    public function index(Request $request)
    {
        $showTrashed = $request->boolean('trashed') && Auth::user()->hasPermission('people.delete');
        $query = ($showTrashed ? Person::onlyTrashed() : Person::query())
            ->with(['city', 'category', 'tags'])
            ->latest();

        $this->applyCityReadScope($query);

        if ($request->filled('search')) {
            $s = addcslashes((string) $request->search, '\\%_');
            $query->where(function ($q) use ($s): void {
                $q->where('name', 'like', "%{$s}%")
                    ->orWhere('profession', 'like', "%{$s}%")
                    ->orWhere('organization', 'like', "%{$s}%");
            });
        }

        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        $activeCityId = $this->effectiveAdminCityId();
        $allowedCityIds = $this->allowedCityIds();
        if (!$activeCityId && $request->filled('city_id')) {
            $requestedCity = (int) $request->city_id;
            if ($allowedCityIds === null || in_array($requestedCity, $allowedCityIds, true)) {
                $query->where('city_id', $requestedCity);
            }
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $people = $query->paginate(15)->withQueryString();
        $cities = $this->accessibleCities();
        $trashedCount = $this->applyCityReadScope(Person::onlyTrashed())->count();

        return view('admin.people.index', compact('people', 'cities', 'activeCityId', 'showTrashed', 'trashedCount'));
    }

    public function create()
    {
        $selectedCityId = $this->effectiveAdminCityId();
        $allowedCityIds = $this->allowedCityIds();
        $categories = Category::where('is_active', true)
            ->when($allowedCityIds !== null, fn ($q) => $q->where(fn ($cq) => $cq->whereNull('city_id')->orWhereIn('city_id', $allowedCityIds)))
            ->orderByRaw("CASE WHEN type = 'person' THEN 0 ELSE 1 END")
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();
        $cities = $this->accessibleCities();
        $tags = Tag::orderBy('name')->get();

        return view('admin.people.create', compact('categories', 'cities', 'tags', 'selectedCityId'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', 'unique:people,slug'],
            'type' => ['nullable', 'in:icon,rising,voice'],
            'tagline' => ['nullable', 'string', 'max:255'],
            'bio' => ['nullable', 'string'],
            'profession' => ['nullable', 'string', 'max:255'],
            'organization' => ['nullable', 'string', 'max:255'],
            'city_id' => ['nullable', 'exists:cities,id'],
            'category_id' => ['nullable', 'exists:categories,id'],
            'category_ids' => ['nullable', 'array'],
            'category_ids.*' => ['integer', 'exists:categories,id'],
            'year' => ['nullable', 'integer', 'min:2020', 'max:2050'],
            'month' => ['nullable', 'integer', 'min:1', 'max:12'],
            'edition_number' => ['nullable', 'integer', 'min:1'],
            'social_instagram' => ['nullable', 'string', 'max:255'],
            'social_linkedin' => ['nullable', 'string', 'max:255'],
            'website' => ['nullable', 'string', 'max:255'],
            'portrait_image_file' => ['nullable', 'image', 'max:5120'],
            'hero_image_file' => ['nullable', 'image', 'max:5120'],
            'show_in_hero' => ['nullable', 'boolean'],
            'gallery_images_files' => ['nullable', 'array'],
            'gallery_images_files.*' => ['image', 'max:5120'],
            'remove_gallery_images' => ['nullable', 'array'],
            'remove_gallery_images.*' => ['string', 'max:500'],
            'is_featured' => ['boolean'],
            'is_sponsored' => ['boolean'],
            'status' => ['required', 'in:draft,published'],
            'sort_order' => ['nullable', 'integer'],
            'tags' => ['nullable', 'array'],
            'tags.*' => ['exists:tags,id'],
            'factsheet_labels' => ['nullable', 'array', 'max:30'],
            'factsheet_labels.*' => ['nullable', 'string', 'max:100'],
            'factsheet_values' => ['nullable', 'array', 'max:30'],
            'factsheet_values.*' => ['nullable', 'string', 'max:500'],
        ]);

        $validated['type'] = $validated['type'] ?? 'icon';
        $categoryIds = $request->has('category_ids')
            ? array_values(array_unique(array_filter(array_map('intval', $request->input('category_ids', [])))))
            : (!empty($validated['category_id']) ? [(int) $validated['category_id']] : []);
        $categoryIds = $this->filterAllowedCategoryIds($categoryIds);
        $validated['category_id'] = $categoryIds[0] ?? null;

        if ($request->filled('tags')) {
            $request->merge(['tags' => $this->filterAllowedTagIds(array_map('intval', $request->input('tags', [])))]);
        }

        $validated['city_id'] = $this->resolveSubmittedCityId($validated['city_id'] ?? null, $request->has('city_id'));
        $canPublish = Auth::user()->hasPermission('people.publish');

        if (!$canPublish) {
            $validated['status'] = 'draft';
        }

        $validated['slug'] = SlugGenerator::unique(
            Person::class,
            !empty($validated['slug']) ? $validated['slug'] : $validated['name']
        );
        if (isset($validated['bio'])) {
            $validated['bio'] = HtmlSanitizer::clean($validated['bio']);
        }
        $validated['website'] = HtmlSanitizer::safeUrl($validated['website'] ?? null);
        $validated['social_linkedin'] = HtmlSanitizer::safeUrl($validated['social_linkedin'] ?? null);
        $validated['is_featured'] = $canPublish && $request->boolean('is_featured');
        $validated['is_sponsored'] = $request->boolean('is_sponsored');
        $validated['show_in_hero'] = $request->boolean('show_in_hero');

        if ($validated['show_in_hero'] && !$request->hasFile('hero_image_file')) {
            return back()
                ->withErrors(['hero_image_file' => 'Please upload a Hero Image (16:9) when "Show in Hero Section" is checked.'])
                ->withInput();
        }

        if ($request->hasFile('portrait_image_file')) {
            $path = $request->file('portrait_image_file')->store('people', 'public');
            $validated['portrait_image'] = '/storage/' . $path;
            $validated['cover_image'] = '/storage/' . $path;
        }
        if ($request->hasFile('hero_image_file')) {
            $heroPath = $request->file('hero_image_file')->store('people/heroes', 'public');
            $validated['hero_image'] = '/storage/' . $heroPath;
        }
        if ($request->hasFile('gallery_images_files')) {
            $gallery = [];
            foreach ($request->file('gallery_images_files') as $gFile) {
                $gallery[] = '/storage/' . $gFile->store('people/gallery', 'public');
            }
            $validated['gallery_images'] = $gallery;
        }

        unset($validated['portrait_image_file'], $validated['hero_image_file'], $validated['gallery_images_files'], $validated['tags'], $validated['category_ids'], $validated['factsheet_labels'], $validated['factsheet_values']);
        $validated['factsheet'] = $this->extractFactsheet($request);

        DB::transaction(function () use ($validated, $categoryIds, $request): void {
            $person = Person::create($validated);
            $person->categories()->sync($categoryIds);

            if ($request->filled('tags')) {
                $person->tags()->sync($request->tags);
            }
        });

        return redirect()->route('admin.people.index')->with('success', 'Profile created successfully.');
    }

    public function show($id)
    {
        return redirect()->route('admin.people.edit', $id);
    }

    public function edit($id)
    {
        $person = Person::with(['categories', 'tags'])->findOrFail($id);
        $this->authorizeCityAccess($person->city_id ? (int) $person->city_id : null);

        $selectedCityId = $this->effectiveAdminCityId() ?: $person->city_id;
        $allowedCityIds = $this->allowedCityIds();
        $categories = Category::where('is_active', true)
            ->when($allowedCityIds !== null, fn ($q) => $q->where(fn ($cq) => $cq->whereNull('city_id')->orWhereIn('city_id', $allowedCityIds)))
            ->orderByRaw("CASE WHEN type = 'person' THEN 0 ELSE 1 END")
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();
        $cities = $this->accessibleCities();
        $tags = Tag::orderBy('name')->get();

        return view('admin.people.edit', compact('person', 'categories', 'cities', 'tags', 'selectedCityId'));
    }

    public function update(Request $request, $id)
    {
        $person = Person::findOrFail($id);
        $this->authorizeCityAccess($person->city_id ? (int) $person->city_id : null);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', 'unique:people,slug,' . $person->id],
            'type' => ['nullable', 'in:icon,rising,voice'],
            'tagline' => ['nullable', 'string', 'max:255'],
            'bio' => ['nullable', 'string'],
            'profession' => ['nullable', 'string', 'max:255'],
            'organization' => ['nullable', 'string', 'max:255'],
            'city_id' => ['nullable', 'exists:cities,id'],
            'category_id' => ['nullable', 'exists:categories,id'],
            'category_ids' => ['nullable', 'array'],
            'category_ids.*' => ['integer', 'exists:categories,id'],
            'year' => ['nullable', 'integer', 'min:2020', 'max:2050'],
            'month' => ['nullable', 'integer', 'min:1', 'max:12'],
            'edition_number' => ['nullable', 'integer', 'min:1'],
            'social_instagram' => ['nullable', 'string', 'max:255'],
            'social_linkedin' => ['nullable', 'string', 'max:255'],
            'website' => ['nullable', 'string', 'max:255'],
            'portrait_image_file' => ['nullable', 'image', 'max:5120'],
            'hero_image_file' => ['nullable', 'image', 'max:5120'],
            'show_in_hero' => ['nullable', 'boolean'],
            'gallery_images_files' => ['nullable', 'array'],
            'gallery_images_files.*' => ['image', 'max:5120'],
            'remove_gallery_images' => ['nullable', 'array'],
            'remove_gallery_images.*' => ['string', 'max:500'],
            'is_featured' => ['boolean'],
            'is_sponsored' => ['boolean'],
            'status' => ['required', 'in:draft,published'],
            'sort_order' => ['nullable', 'integer'],
            'tags' => ['nullable', 'array'],
            'tags.*' => ['exists:tags,id'],
            'factsheet_labels' => ['nullable', 'array', 'max:30'],
            'factsheet_labels.*' => ['nullable', 'string', 'max:100'],
            'factsheet_values' => ['nullable', 'array', 'max:30'],
            'factsheet_values.*' => ['nullable', 'string', 'max:500'],
        ]);

        $validated['type'] = $validated['type'] ?? $person->type ?? 'icon';
        $categoryIds = ($request->has('category_ids') || $request->boolean('category_ids_present'))
            ? array_values(array_unique(array_filter(array_map('intval', $request->input('category_ids', [])))))
            : ($request->has('category_id')
                ? (!empty($validated['category_id']) ? [(int) $validated['category_id']] : [])
                : $person->categories()->pluck('categories.id')->all());
        $categoryIds = $this->filterAllowedCategoryIds($categoryIds);
        $validated['category_id'] = $categoryIds[0] ?? null;

        if ($request->filled('tags')) {
            $request->merge(['tags' => $this->filterAllowedTagIds(array_map('intval', $request->input('tags', [])))]);
        }

        $validated['city_id'] = $this->resolveSubmittedCityId($validated['city_id'] ?? $person->city_id, $request->has('city_id'));
        $canPublish = Auth::user()->hasPermission('people.publish');

        if (!$canPublish) {
            $validated['status'] = $person->status === 'published' ? 'published' : 'draft';
        }

        $validated['slug'] = SlugGenerator::unique(
            Person::class,
            !empty($validated['slug']) ? $validated['slug'] : $validated['name'],
            $person->id
        );
        if (isset($validated['bio'])) {
            $validated['bio'] = HtmlSanitizer::clean($validated['bio']);
        }
        $validated['website'] = HtmlSanitizer::safeUrl($validated['website'] ?? null);
        $validated['social_linkedin'] = HtmlSanitizer::safeUrl($validated['social_linkedin'] ?? null);
        $validated['is_featured'] = $canPublish ? $request->boolean('is_featured') : (bool) $person->is_featured;
        $validated['is_sponsored'] = $request->boolean('is_sponsored');
        $validated['show_in_hero'] = $request->boolean('show_in_hero');

        $keepingExistingHero = !empty($person->hero_image) && !$request->boolean('remove_hero_image_file');
        if ($validated['show_in_hero'] && !$request->hasFile('hero_image_file') && !$keepingExistingHero) {
            return back()
                ->withErrors(['hero_image_file' => 'Please upload a Hero Image (16:9) when "Show in Hero Section" is checked.'])
                ->withInput();
        }

        $filesToDelete = [];

        if ($request->hasFile('portrait_image_file')) {
            array_push($filesToDelete, $person->portrait_image, $person->cover_image);
            $path = $request->file('portrait_image_file')->store('people', 'public');
            $validated['portrait_image'] = '/storage/' . $path;
            $validated['cover_image'] = '/storage/' . $path;
        } elseif ($request->boolean('remove_portrait_image_file')) {
            array_push($filesToDelete, $person->portrait_image, $person->cover_image);
            $validated['portrait_image'] = null;
            $validated['cover_image'] = null;
        }
        if ($request->hasFile('hero_image_file')) {
            $filesToDelete[] = $person->hero_image;
            $heroPath = $request->file('hero_image_file')->store('people/heroes', 'public');
            $validated['hero_image'] = '/storage/' . $heroPath;
        } elseif ($request->boolean('remove_hero_image_file')) {
            $filesToDelete[] = $person->hero_image;
            $validated['hero_image'] = null;
        }
        $gallery = is_array($person->gallery_images) ? $person->gallery_images : [];
        if ($request->filled('remove_gallery_images')) {
            $removeList = (array) $request->input('remove_gallery_images', []);
            foreach (array_intersect($gallery, $removeList) as $removedImg) {
                $filesToDelete[] = $removedImg;
            }
            $gallery = array_values(array_filter($gallery, fn ($img) => !in_array($img, $removeList, true)));
        }
        if ($request->hasFile('gallery_images_files')) {
            foreach ($request->file('gallery_images_files') as $gFile) {
                $gallery[] = '/storage/' . $gFile->store('people/gallery', 'public');
            }
        }
        if ($request->hasFile('gallery_images_files') || $request->filled('remove_gallery_images')) {
            $validated['gallery_images'] = $gallery;
        }

        unset($validated['portrait_image_file'], $validated['hero_image_file'], $validated['remove_hero_image_file'], $validated['gallery_images_files'], $validated['remove_gallery_images'], $validated['tags'], $validated['category_ids'], $validated['factsheet_labels'], $validated['factsheet_values']);
        if ($request->boolean('factsheet_submitted') || $request->has('factsheet_labels')) {
            $validated['factsheet'] = $this->extractFactsheet($request);
        }

        DB::transaction(function () use ($person, $validated, $categoryIds, $request): void {
            $person->update($validated);
            $person->categories()->sync($categoryIds);

            if ($request->has('tags') || $request->boolean('tags_present')) {
                $person->tags()->sync($request->input('tags', []));
            }
        });

        \App\Support\UploadedFileCleaner::deleteStoredPath(...array_filter($filesToDelete));

        return redirect()->route('admin.people.index')->with('success', 'Profile updated successfully.');
    }

    public function destroy($id)
    {
        $person = Person::findOrFail($id);
        $this->authorizeCityAccess($person->city_id ? (int) $person->city_id : null);
        $person->delete();
        AdminAuditLogger::record('person.trashed', 'person', $person->id, $person->city_id ? (int) $person->city_id : null, [
            'name' => $person->name,
        ]);

        return redirect()->route('admin.people.index')->with('success', 'Profile moved to trash.');
    }

    /**
     * Extract clean Wikipedia-style factsheet key-value rows from form inputs.
     *
     * @return array<int, array{label: string, value: string}>|null
     */
    private function extractFactsheet(Request $request): ?array
    {
        $labels = (array) $request->input('factsheet_labels', []);
        $values = (array) $request->input('factsheet_values', []);
        $rows = [];

        foreach ($labels as $idx => $rawLabel) {
            $label = trim((string) $rawLabel);
            $value = trim((string) ($values[$idx] ?? ''));
            if ($label === '' || $value === '') {
                continue;
            }
            $rows[] = [
                'label' => mb_substr($label, 0, 100),
                'value' => mb_substr($value, 0, 500),
            ];
            if (count($rows) >= 30) {
                break;
            }
        }

        return !empty($rows) ? $rows : null;
    }

    public function restore($id)
    {
        $person = Person::onlyTrashed()->findOrFail($id);
        $this->authorizeCityAccess($person->city_id ? (int) $person->city_id : null);
        $person->restore();
        AdminAuditLogger::record('person.restored', 'person', $person->id, $person->city_id ? (int) $person->city_id : null, [
            'name' => $person->name,
        ]);

        return redirect()->route('admin.people.index', ['trashed' => 1])->with('success', 'Profile restored.');
    }

    public function forceDestroy($id)
    {
        $person = Person::onlyTrashed()->findOrFail($id);
        $this->authorizeCityAccess($person->city_id ? (int) $person->city_id : null);
        $gallery = is_array($person->gallery_images) ? $person->gallery_images : [];
        $filesToDelete = array_filter([
            $person->portrait_image,
            $person->cover_image,
            $person->hero_image,
            ...$gallery,
        ]);

        DB::transaction(function () use ($person): void {
            AdminAuditLogger::record('person.force_deleted', 'person', $person->id, $person->city_id ? (int) $person->city_id : null, [
                'name' => $person->name,
            ]);
            $person->tags()->detach();
            $person->categories()->detach();
            $person->forceDelete();
        });

        \App\Support\UploadedFileCleaner::deleteStoredPath(...$filesToDelete);

        return redirect()->route('admin.people.index', ['trashed' => 1])->with('success', 'Profile permanently deleted.');
    }

    public function bulkAction(Request $request)
    {
        $validated = $request->validate([
            'action' => ['required', 'in:publish,draft,delete,restore,force_delete'],
            'ids' => ['required', 'array', 'min:1', 'max:200'],
            'ids.*' => ['integer'],
        ]);

        $action = $validated['action'];
        $user = Auth::user();

        if (in_array($action, ['delete', 'restore', 'force_delete'], true) && !$user->hasPermission('people.delete')) {
            abort(403, 'You do not have permission to delete or restore profiles.');
        }

        if (in_array($action, ['publish', 'draft'], true) && !$user->hasPermission('people.publish')) {
            abort(403, 'You do not have permission to publish or change status in bulk.');
        }

        $ids = $validated['ids'];
        $allowed = $this->allowedCityIds();
        $count = 0;
        $filesToDelete = [];

        DB::transaction(function () use ($action, $ids, $allowed, &$count, &$filesToDelete): void {
            if ($action === 'restore') {
                $query = Person::onlyTrashed()->whereIn('id', $ids);
                if ($allowed !== null) {
                    $query->whereIn('city_id', $allowed);
                }
                $count = $query->restore();
            } elseif ($action === 'force_delete') {
                $query = Person::onlyTrashed()->whereIn('id', $ids);
                if ($allowed !== null) {
                    $query->whereIn('city_id', $allowed);
                }
                foreach ($query->get() as $item) {
                    $gallery = is_array($item->gallery_images) ? $item->gallery_images : [];
                    array_push($filesToDelete, $item->portrait_image, $item->cover_image, $item->hero_image, ...$gallery);
                    $item->tags()->detach();
                    $item->categories()->detach();
                    $item->forceDelete();
                    $count++;
                }
            } elseif ($action === 'delete') {
                $query = Person::whereIn('id', $ids);
                if ($allowed !== null) {
                    $query->whereIn('city_id', $allowed);
                }
                $count = $query->delete();
            } else {
                $newStatus = $action === 'publish' ? 'published' : 'draft';
                $query = Person::whereIn('id', $ids);
                if ($allowed !== null) {
                    $query->whereIn('city_id', $allowed);
                }
                $count = $query->update(['status' => $newStatus]);
            }
        });

        if (!empty($filesToDelete)) {
            \App\Support\UploadedFileCleaner::deleteStoredPath(...array_filter($filesToDelete));
        }

        AdminAuditLogger::record('person.bulk_' . $action, 'person', null, $this->effectiveAdminCityId(), [
            'count' => $count,
            'ids' => array_slice($ids, 0, 50),
        ]);

        return back()->with('success', "Bulk action applied to {$count} profile(s).");
    }
}
