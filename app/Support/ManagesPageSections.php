<?php

namespace App\Support;

use App\Models\PageSection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\Rule;

trait ManagesPageSections
{
    /**
     * Validate and normalize a homepage or custom-page section payload.
     *
     * @return array<string, mixed>
     */
    protected function validateSectionPayload(Request $request, ?PageSection $existing = null): array
    {
        $validated = $request->validate([
            'section_type' => ['required', Rule::in(array_keys(PageSection::SECTION_TYPES))],
            'section_key' => ['nullable', 'string', 'max:60'],
            'title' => ['nullable', 'string', 'max:180'],
            'subtitle' => ['nullable', 'string', 'max:500'],
            'layout' => ['required', Rule::in(array_keys(PageSection::LAYOUT_OPTIONS))],
            'category_id' => ['nullable', 'exists:categories,id'],
            'city_id' => ['nullable', 'exists:cities,id'],
            'target_city_ids' => ['nullable', 'array'],
            'target_city_ids.*' => ['integer', 'exists:cities,id'],
            'article_id' => ['nullable', 'exists:articles,id'],
            'article_type' => ['nullable', 'in:article,story,in-city,the-list'],
            'person_type' => ['nullable', 'in:all,icon,rising,voice'],
            'sort_by' => ['required', Rule::in(array_keys(PageSection::SORT_OPTIONS))],
            'items_limit' => ['required', 'integer', 'min:1', 'max:48'],
            'background_tone' => ['required', Rule::in(array_keys(PageSection::BACKGROUND_TONES))],
            'cta_label' => ['nullable', 'string', 'max:120'],
            'cta_url' => ['nullable', 'string', 'max:255'],
            'image_file' => ['nullable', 'image', 'max:5120'],
            'body' => ['nullable', 'string'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['boolean'],
        ]);

        $validated['target_city_ids'] = array_values(array_unique(array_map('intval', $validated['target_city_ids'] ?? [])));
        if (empty($validated['target_city_ids'])) {
            $validated['target_city_ids'] = null;
        }

        $validated['is_active'] = $request->boolean('is_active', true);
        $validated['body'] = isset($validated['body']) ? HtmlSanitizer::clean($validated['body'], true) : null;

        if (!empty($validated['cta_url'])) {
            $validated['cta_url'] = HtmlSanitizer::safeUrl($validated['cta_url']);
        }

        // Enforce city scoping when user is restricted to specific city editions
        $user = \Illuminate\Support\Facades\Auth::user();
        if ($user && !$user->hasAllCitiesAccess()) {
            $allowed = $user->allowedCityIds() ?? [];
            if (!empty($validated['city_id']) && !in_array((int) $validated['city_id'], $allowed, true)) {
                abort(403, 'You cannot assign sections to a city outside your scope.');
            }
            if (!empty($validated['category_id'])) {
                $catCityId = \App\Models\Category::whereKey($validated['category_id'])->value('city_id');
                if ($catCityId && !in_array((int) $catCityId, $allowed, true)) {
                    abort(403, 'You cannot select a category from another city edition.');
                }
            }
            if (!empty($validated['target_city_ids'])) {
                $filtered = array_values(array_intersect($validated['target_city_ids'], $allowed));
                $validated['target_city_ids'] = !empty($filtered) ? $filtered : null;
            }
            if (!empty($validated['article_id'])) {
                $articleCityId = \App\Models\Article::whereKey($validated['article_id'])->value('city_id');
                if (!$articleCityId || !in_array((int) $articleCityId, $allowed, true)) {
                    $validated['article_id'] = null;
                }
            }
            if (empty($validated['city_id']) && empty($validated['target_city_ids'])) {
                if (empty($allowed)) {
                    abort(403, 'You do not have access to any city edition.');
                }
                $validated['city_id'] = (int) $allowed[0];
            }
        }

        if ($request->hasFile('image_file')) {
            if ($existing && !empty($existing->image_path)) {
                UploadedFileCleaner::deleteStoredPath($existing->image_path);
            }
            $validated['image_path'] = '/storage/' . $request->file('image_file')->store('sections', 'public');
        } elseif ($request->boolean('remove_image_file')) {
            if ($existing && !empty($existing->image_path)) {
                UploadedFileCleaner::deleteStoredPath($existing->image_path);
            }
            $validated['image_path'] = null;
        } elseif ($existing) {
            $validated['image_path'] = $existing->image_path;
        }

        unset($validated['image_file'], $validated['remove_image_file']);

        return $validated;
    }

    /**
     * Move a section up or down within its page (null = National homepage).
     */
    protected function reorderSection(PageSection $section, string $direction): void
    {
        \Illuminate\Support\Facades\DB::transaction(function () use ($section, $direction): void {
            $siblings = PageSection::where('page_id', $section->page_id)
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get()
                ->values();

            foreach ($siblings as $idx => $row) {
                $normalized = $idx + 1;
                if ((int) $row->sort_order !== $normalized) {
                    $row->sort_order = $normalized;
                    $row->save();
                }
            }

            $idx = $siblings->search(fn (PageSection $row): bool => $row->id === $section->id);
            if ($idx === false) {
                return;
            }

            $swapIdx = $direction === 'up' ? $idx - 1 : $idx + 1;
            if ($swapIdx < 0 || $swapIdx >= $siblings->count()) {
                return;
            }

            $current = $siblings[$idx];
            $other = $siblings[$swapIdx];
            $currentOrder = (int) $current->sort_order;
            $current->update(['sort_order' => (int) $other->sort_order]);
            $other->update(['sort_order' => $currentOrder]);
        });

        Cache::forget('national_sections');
    }
}
