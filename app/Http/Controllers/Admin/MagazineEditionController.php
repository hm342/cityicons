<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\ScopesToAllowedCities;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\City;
use App\Models\MagazineEdition;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class MagazineEditionController extends Controller
{
    use ScopesToAllowedCities;

    public function index()
    {
        $activeCityId = $this->effectiveAdminCityId();
        $query = MagazineEdition::with(['city', 'category'])->orderBy('issue_number', 'desc');
        $this->applyCityReadScope($query);
        $editions = $query->get();

        return view('admin.magazine-editions.index', compact('editions', 'activeCityId'));
    }

    public function create()
    {
        $cities = $this->accessibleCities();
        $selectedCityId = $this->effectiveAdminCityId();
        $categories = Category::where('is_active', true)->orderBy('sort_order')->orderBy('name')->get();
        $nextIssueNumber = (int) (MagazineEdition::when($selectedCityId, fn ($q) => $q->where('city_id', $selectedCityId))->max('issue_number') ?? 0) + 1;

        return view('admin.magazine-editions.create', compact('cities', 'selectedCityId', 'categories', 'nextIssueNumber'));
    }

    public function store(Request $request)
    {
        $cityId = $this->resolveSubmittedCityId($request->input('city_id'), $request->has('city_id'));
        if (!$cityId) {
            $cityId = City::where('is_active', true)->orderByDesc('is_flagship')->orderBy('sort_order')->value('id')
                ?? City::query()->value('id');
        }

        $validated = $request->validate([
            'city_id' => ['nullable', 'exists:cities,id'],
            'category_id' => ['nullable', 'exists:categories,id'],
            'issue_number' => [
                'nullable',
                'integer',
                Rule::unique('magazine_editions', 'issue_number')->where(fn ($query) => $query->where('city_id', $cityId)),
            ],
            'title' => ['nullable', 'string', 'max:255'],
            'cover_image_file' => ['nullable', 'image', 'max:5120'],
            'pdf_file' => ['nullable', 'file', 'mimes:pdf', 'max:51200'],
            'detected_page_count' => ['nullable', 'integer', 'min:1', 'max:2000'],
            'generated_cover_data' => ['nullable', 'string'],
            'description' => ['nullable', 'string'],
            'published_date' => ['nullable', 'date'],
            'is_active' => ['boolean'],
        ]);

        $validated['city_id'] = $cityId;
        if (!empty($validated['category_id'])) {
            $allowedCatIds = $this->filterAllowedCategoryIds([(int) $validated['category_id']]);
            if (empty($allowedCatIds)) {
                abort(403, 'Selected category belongs to another city edition.');
            }
        }
        $validated['is_active'] = $request->has('is_active') ? $request->boolean('is_active') : true;

        $this->processMedia($request, $validated);

        \Illuminate\Support\Facades\DB::transaction(function () use ($validated, $request, $cityId): void {
            $validated['issue_number'] = !empty($validated['issue_number'])
                ? (int) $validated['issue_number']
                : ((int) (MagazineEdition::when($cityId, fn ($q) => $q->where('city_id', $cityId))->lockForUpdate()->max('issue_number') ?? 0) + 1);

            if (empty($validated['title'])) {
                $pdfTitle = $request->hasFile('pdf_file')
                    ? trim(str_replace(['-', '_'], ' ', pathinfo($request->file('pdf_file')->getClientOriginalName(), PATHINFO_FILENAME)))
                    : '';
                $validated['title'] = $pdfTitle !== ''
                    ? Str::limit(Str::title($pdfTitle), 120, '')
                    : 'Issue ' . str_pad((string) $validated['issue_number'], 2, '0', STR_PAD_LEFT);
            }

            MagazineEdition::create($validated);
        });

        return redirect()->route('admin.magazine-editions.index')->with('success', 'Magazine edition published and ready as interactive book.');
    }

    public function show($id)
    {
        return redirect()->route('admin.magazine-editions.edit', $id);
    }

    public function edit($id)
    {
        $edition = MagazineEdition::with(['city', 'category'])->findOrFail($id);
        $this->authorizeCityAccess($edition->city_id ? (int) $edition->city_id : null);

        $cities = $this->accessibleCities();
        $selectedCityId = $edition->city_id;
        $categories = Category::forCity($selectedCityId)->where('is_active', true)->orderBy('sort_order')->orderBy('name')->get();

        return view('admin.magazine-editions.edit', compact('edition', 'cities', 'selectedCityId', 'categories'));
    }

    public function update(Request $request, $id)
    {
        $edition = MagazineEdition::findOrFail($id);
        $this->authorizeCityAccess($edition->city_id ? (int) $edition->city_id : null);

        $submittedCityId = $request->has('city_id') ? $request->input('city_id') : $edition->city_id;
        $cityId = $this->resolveSubmittedCityId($submittedCityId, $request->has('city_id'));

        $validated = $request->validate([
            'city_id' => ['nullable', 'exists:cities,id'],
            'category_id' => ['nullable', 'exists:categories,id'],
            'issue_number' => [
                'nullable',
                'integer',
                Rule::unique('magazine_editions', 'issue_number')->where(fn ($query) => $query->where('city_id', $cityId))->ignore($edition->id),
            ],
            'title' => ['nullable', 'string', 'max:255'],
            'cover_image_file' => ['nullable', 'image', 'max:5120'],
            'pdf_file' => ['nullable', 'file', 'mimes:pdf', 'max:51200'],
            'detected_page_count' => ['nullable', 'integer', 'min:1', 'max:2000'],
            'generated_cover_data' => ['nullable', 'string'],
            'description' => ['nullable', 'string'],
            'published_date' => ['nullable', 'date'],
            'is_active' => ['boolean'],
        ]);

        $validated['city_id'] = $cityId;
        if (!empty($validated['category_id'])) {
            $allowedCatIds = $this->filterAllowedCategoryIds([(int) $validated['category_id']]);
            if (empty($allowedCatIds)) {
                abort(403, 'Selected category belongs to another city edition.');
            }
        }
        $validated['issue_number'] = $validated['issue_number'] ?? $edition->issue_number;
        $validated['title'] = !empty($validated['title']) ? $validated['title'] : $edition->title;
        $validated['is_active'] = $request->has('is_active') ? $request->boolean('is_active') : $edition->is_active;

        $filesToDelete = [];
        $this->processMedia($request, $validated, $edition, $filesToDelete);

        $edition->update($validated);
        \App\Support\UploadedFileCleaner::deleteStoredPath(...array_filter($filesToDelete));

        return redirect()->route('admin.magazine-editions.index')->with('success', 'Magazine edition updated.');
    }

    public function destroy($id)
    {
        $edition = MagazineEdition::findOrFail($id);
        $this->authorizeCityAccess($edition->city_id ? (int) $edition->city_id : null);
        // MagazineEdition uses SoftDeletes: preserve uploaded media until permanent purge
        $edition->delete();

        return redirect()->route('admin.magazine-editions.index')->with('success', 'Magazine edition deleted.');
    }

    /**
     * Handle cover artwork, PDF upload, automatic cover extraction, and page-count detection.
     *
     * @param  array<string, mixed>  $validated
     * @param  array<int, string|null>  $filesToDelete
     */
    private function processMedia(Request $request, array &$validated, ?MagazineEdition $existing = null, array &$filesToDelete = []): void
    {
        // 1. Cover artwork upload or removal
        if ($request->hasFile('cover_image_file')) {
            if ($existing) {
                $filesToDelete[] = $existing->cover_image;
            }
            $path = $request->file('cover_image_file')->store('magazine', 'public');
            $validated['cover_image'] = '/storage/' . $path;
        } elseif ($request->boolean('remove_cover_image_file')) {
            if ($existing) {
                $filesToDelete[] = $existing->cover_image;
            }
            $validated['cover_image'] = null;
        }

        // 2. Magazine PDF upload -> direct flipbook source
        if ($request->hasFile('pdf_file')) {
            if ($existing) {
                $filesToDelete[] = $existing->pdf_path;
            }
            $pdfPath = $request->file('pdf_file')->store('magazine/pdfs', 'public');
            $validated['pdf_path'] = '/storage/' . $pdfPath;

            $detectedCount = (int) ($validated['detected_page_count'] ?? 0);
            if ($detectedCount < 1) {
                $detectedCount = $this->countPdfPages(Storage::disk('public')->path($pdfPath));
            }
            $validated['page_count'] = $detectedCount > 0 ? $detectedCount : null;

            // Auto-assign cover artwork from Page 1 of the uploaded PDF when no explicit cover file was chosen
            $hasCoverAlready = !empty($validated['cover_image']) || ($existing && !$request->boolean('remove_cover_image_file') && !empty($existing->cover_image));
            if (!$hasCoverAlready && !empty($validated['generated_cover_data'])) {
                $storedCover = $this->storeGeneratedCoverDataUrl((string) $validated['generated_cover_data']);
                if ($storedCover) {
                    $validated['cover_image'] = $storedCover;
                }
            }
        } elseif ($request->boolean('remove_pdf_file')) {
            if ($existing) {
                $filesToDelete[] = $existing->pdf_path;
            }
            $validated['pdf_path'] = null;
            $validated['page_count'] = null;
        } elseif (!empty($validated['detected_page_count'])) {
            $validated['page_count'] = (int) $validated['detected_page_count'];
        }

        unset($validated['cover_image_file'], $validated['pdf_file'], $validated['detected_page_count'], $validated['generated_cover_data']);
    }

    private function storeGeneratedCoverDataUrl(string $dataUrl): ?string
    {
        if (!preg_match('/^data:image\/(png|jpeg|jpg|webp);base64,(.+)$/s', $dataUrl, $matches)) {
            return null;
        }

        $binary = base64_decode($matches[2], true);
        if ($binary === false || strlen($binary) > 5242880) {
            return null;
        }

        $imageInfo = @getimagesizefromstring($binary);
        $allowedMimes = ['image/png', 'image/jpeg', 'image/webp'];
        if (!$imageInfo || !in_array($imageInfo['mime'] ?? '', $allowedMimes, true)) {
            return null;
        }

        $ext = match ($imageInfo['mime']) {
            'image/png' => 'png',
            'image/webp' => 'webp',
            default => 'jpg',
        };
        $filename = 'magazine/cover_' . Str::random(24) . '.' . $ext;
        Storage::disk('public')->put($filename, $binary);

        return '/storage/' . $filename;
    }

    private function countPdfPages(string $absolutePath): int
    {
        if (!is_file($absolutePath) || !is_readable($absolutePath)) {
            return 0;
        }

        $handle = @fopen($absolutePath, 'rb');
        if ($handle === false) {
            return 0;
        }

        $maxCount = 0;
        $pageMatches = 0;
        $tail = '';

        try {
            while (!feof($handle)) {
                $chunk = fread($handle, 65536);
                if ($chunk === false || $chunk === '') {
                    break;
                }

                $buffer = $tail . $chunk;
                if (preg_match_all('/\/Count\s+(\d+)/', $buffer, $counts) && !empty($counts[1])) {
                    $maxCount = max($maxCount, max(array_map('intval', $counts[1])));
                }

                $matches = preg_match_all('/\/Type\s*\/Page\b/', $buffer);
                if (is_int($matches)) {
                    $pageMatches += $matches;
                }

                // Keep a short overlap minus double-counting risk by trimming past matched tokens
                $tail = strlen($buffer) > 64 ? substr($buffer, -64) : $buffer;
            }
        } finally {
            fclose($handle);
        }

        return $maxCount > 0 ? $maxCount : $pageMatches;
    }
}
