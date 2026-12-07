<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\ScopesToAllowedCities;
use App\Http\Controllers\Controller;
use App\Models\MediaKit;
use App\Support\HtmlSanitizer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class MediaKitController extends Controller
{
    use ScopesToAllowedCities;

    public function index()
    {
        $query = MediaKit::with('city')->orderBy('sort_order')->orderBy('id');
        $this->applyCityReadScope($query);
        $mediaKits = $query->get();

        return view('admin.media-kits.index', compact('mediaKits'));
    }

    public function create()
    {
        $cities = $this->accessibleCities(false);

        return view('admin.media-kits.create', compact('cities'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateKit($request);
        $validated['city_id'] = $this->resolveSubmittedCityId($validated['city_id'] ?? null, $request->has('city_id'));
        $validated['is_active'] = $request->boolean('is_active', true);
        $validated['button_label'] = !empty($validated['button_label']) ? $validated['button_label'] : 'Download Now';
        $validated['sort_order'] = (int) ($validated['sort_order'] ?? 0);

        $validated = array_merge($validated, $this->handleMedia($request));
        unset($validated['pdf_url']);

        MediaKit::create($validated);

        return redirect()->route('admin.media-kits.index')
            ->with('success', 'Media kit created.');
    }

    public function edit(int $id)
    {
        $kit = MediaKit::findOrFail($id);
        $this->authorizeCityAccess($kit->city_id ? (int) $kit->city_id : null);
        $cities = $this->accessibleCities(false);

        return view('admin.media-kits.edit', compact('kit', 'cities'));
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $kit = MediaKit::findOrFail($id);
        $this->authorizeCityAccess($kit->city_id ? (int) $kit->city_id : null);

        $validated = $this->validateKit($request);
        $validated['city_id'] = $this->resolveSubmittedCityId($validated['city_id'] ?? $kit->city_id, $request->has('city_id'));
        $validated['is_active'] = $request->boolean('is_active');
        $validated['button_label'] = !empty($validated['button_label']) ? $validated['button_label'] : 'Download Now';
        $validated['sort_order'] = (int) ($validated['sort_order'] ?? 0);

        $validated = array_merge($validated, $this->handleMedia($request, $kit));
        unset($validated['pdf_url']);

        $kit->update($validated);

        return redirect()->route('admin.media-kits.index')
            ->with('success', 'Media kit updated.');
    }

    public function toggle(int $id): RedirectResponse
    {
        $kit = MediaKit::findOrFail($id);
        $this->authorizeCityAccess($kit->city_id ? (int) $kit->city_id : null);
        $kit->update(['is_active' => !$kit->is_active]);

        return redirect()->route('admin.media-kits.index')
            ->with('success', $kit->is_active ? 'Media kit published.' : 'Media kit paused.');
    }

    public function destroy(int $id): RedirectResponse
    {
        $kit = MediaKit::findOrFail($id);
        $this->authorizeCityAccess($kit->city_id ? (int) $kit->city_id : null);
        $kit->delete();

        return redirect()->route('admin.media-kits.index')
            ->with('success', 'Media kit deleted.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validateKit(Request $request): array
    {
        return $request->validate([
            'city_id' => ['nullable', 'exists:cities,id'],
            'title' => ['required', 'string', 'max:160'],
            'description' => ['nullable', 'string', 'max:1000'],
            'button_label' => ['nullable', 'string', 'max:60'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
            'pdf_file' => ['nullable', 'file', 'mimes:pdf', 'max:51200'],
            'pdf_url' => ['nullable', 'string', 'max:500'],
            'cover_image_file' => ['nullable', 'image', 'max:5120'],
        ]);
    }

    /**
     * @return array<string, string|null>
     */
    private function handleMedia(Request $request, ?MediaKit $existing = null): array
    {
        $media = [];

        if ($request->hasFile('cover_image_file')) {
            $media['cover_image'] = '/storage/' . $request->file('cover_image_file')->store('media-kits', 'public');
        } elseif ($request->boolean('remove_cover_image_file')) {
            $media['cover_image'] = null;
        } elseif ($existing) {
            $media['cover_image'] = $existing->cover_image;
        }

        if ($request->hasFile('pdf_file')) {
            $media['pdf_path'] = '/storage/' . $request->file('pdf_file')->store('media-kits', 'public');
        } elseif ($request->boolean('remove_pdf_file')) {
            $media['pdf_path'] = null;
        } elseif ($request->filled('pdf_url')) {
            $media['pdf_path'] = HtmlSanitizer::safeUrl($request->input('pdf_url')) ?? ($existing?->pdf_path);
        } elseif ($existing) {
            $media['pdf_path'] = $existing->pdf_path;
        }

        return $media;
    }
}
