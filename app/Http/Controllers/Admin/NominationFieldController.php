<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\ScopesToAllowedCities;
use App\Http\Controllers\Controller;
use App\Models\NominationFormField;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class NominationFieldController extends Controller
{
    use ScopesToAllowedCities;

    public function index()
    {
        $this->ensureAllCitiesAccess();
        NominationFormField::ensureDefaults();

        $fields = NominationFormField::orderBy('sort_order')->orderBy('id')->get();
        $fieldTypes = NominationFormField::TYPES;

        return view('admin.nomination-fields.index', compact('fields', 'fieldTypes'));
    }

    public function store(Request $request): RedirectResponse
    {
        $this->ensureAllCitiesAccess();
        $validated = $request->validate([
            'label' => ['required', 'string', 'max:255'],
            'field_key' => ['nullable', 'string', 'max:80'],
            'type' => ['required', 'in:' . implode(',', array_keys(NominationFormField::TYPES))],
            'section_title' => ['nullable', 'string', 'max:120'],
            'placeholder' => ['nullable', 'string', 'max:255'],
            'helper_text' => ['nullable', 'string', 'max:500'],
            'options_text' => ['nullable', 'string', 'max:4000'],
            'width' => ['required', 'in:full,half'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ]);

        $rawKey = trim((string) ($validated['field_key'] ?? ''));
        $baseKey = $rawKey !== '' ? Str::slug($rawKey, '_') : Str::slug($validated['label'], '_');
        if ($baseKey === '') {
            $baseKey = 'field';
        }
        $key = $baseKey;
        $suffix = 2;
        while (NominationFormField::where('field_key', $key)->exists()) {
            $key = $baseKey . '_' . $suffix++;
        }

        $options = $this->parseOptions($validated['options_text'] ?? null, $validated['type']);
        $maxOrder = (int) NominationFormField::max('sort_order');

        NominationFormField::create([
            'field_key' => $key,
            'label' => $validated['label'],
            'type' => $validated['type'],
            'section_title' => $validated['section_title'] ?: '1. Nominee Information',
            'placeholder' => $validated['placeholder'] ?? null,
            'helper_text' => $validated['helper_text'] ?? null,
            'options' => $options,
            'is_required' => $request->boolean('is_required'),
            'is_active' => $request->boolean('is_active', true),
            'is_core' => false,
            'width' => $validated['width'],
            'sort_order' => isset($validated['sort_order']) ? (int) $validated['sort_order'] : ($maxOrder + 10),
        ]);

        return redirect()->route('admin.nomination-fields.index')
            ->with('success', "Added form field \"{$validated['label']}\".");
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $this->ensureAllCitiesAccess();
        $field = NominationFormField::findOrFail($id);

        $validated = $request->validate([
            'label' => ['required', 'string', 'max:255'],
            'type' => ['required', 'in:' . implode(',', array_keys(NominationFormField::TYPES))],
            'section_title' => ['nullable', 'string', 'max:120'],
            'placeholder' => ['nullable', 'string', 'max:255'],
            'helper_text' => ['nullable', 'string', 'max:500'],
            'options_text' => ['nullable', 'string', 'max:4000'],
            'width' => ['required', 'in:full,half'],
            'sort_order' => ['required', 'integer', 'min:0'],
        ]);

        $options = $this->parseOptions($validated['options_text'] ?? null, $validated['type']);

        $field->update([
            'label' => $validated['label'],
            'type' => $field->is_core ? $field->type : $validated['type'],
            'section_title' => $validated['section_title'] ?: $field->section_title,
            'placeholder' => $validated['placeholder'] ?? null,
            'helper_text' => $validated['helper_text'] ?? null,
            'options' => $options,
            'width' => $validated['width'],
            'is_required' => $request->boolean('is_required'),
            'is_active' => $request->boolean('is_active'),
            'sort_order' => (int) $validated['sort_order'],
        ]);

        return redirect()->route('admin.nomination-fields.index')
            ->with('success', "Updated form field \"{$field->label}\".");
    }

    public function toggle(int $id): RedirectResponse
    {
        $this->ensureAllCitiesAccess();
        $field = NominationFormField::findOrFail($id);
        $field->update(['is_active' => !$field->is_active]);

        return redirect()->route('admin.nomination-fields.index')
            ->with('success', $field->is_active ? "Field \"{$field->label}\" enabled." : "Field \"{$field->label}\" hidden.");
    }

    public function move(Request $request, int $id): RedirectResponse
    {
        $this->ensureAllCitiesAccess();
        $direction = $request->input('direction', 'up');
        \Illuminate\Support\Facades\DB::transaction(function () use ($id, $direction): void {
            $ordered = NominationFormField::orderBy('sort_order')->orderBy('id')->get()->values();
            $idx = $ordered->search(fn (NominationFormField $f): bool => $f->id === $id);

            if ($idx !== false) {
                $swapIdx = $direction === 'down' ? $idx + 1 : $idx - 1;
                if (isset($ordered[$swapIdx])) {
                    $current = $ordered[$idx];
                    $neighbor = $ordered[$swapIdx];
                    $ordered[$idx] = $neighbor;
                    $ordered[$swapIdx] = $current;

                    foreach ($ordered as $position => $item) {
                        $item->update(['sort_order' => ($position + 1) * 10]);
                    }
                }
            }
        });

        return redirect()->route('admin.nomination-fields.index')
            ->with('success', 'Nomination field order updated.');
    }

    public function destroy(int $id): RedirectResponse
    {
        $this->ensureAllCitiesAccess();
        $field = NominationFormField::findOrFail($id);
        if ($field->is_core) {
            $field->update(['is_active' => false]);
            return redirect()->route('admin.nomination-fields.index')
                ->with('success', "Core field \"{$field->label}\" hidden from the public form (core mapping preserved).");
        }

        $label = $field->label;
        $field->delete();

        return redirect()->route('admin.nomination-fields.index')
            ->with('success', "Deleted form field \"{$label}\".");
    }

    /**
     * @return array<int, string>|null
     */
    private function parseOptions(?string $raw, string $type): ?array
    {
        if ($type !== 'select' || $raw === null) {
            return null;
        }

        $parts = preg_split('/[\r\n,]+/', $raw) ?: [];
        $clean = array_values(array_unique(array_filter(array_map('trim', $parts), fn (string $v): bool => $v !== '')));

        return !empty($clean) ? $clean : null;
    }
}
