<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\ScopesToAllowedCities;
use App\Http\Controllers\Controller;
use App\Models\Tag;
use App\Support\SlugGenerator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class TagController extends Controller
{
    use ScopesToAllowedCities;

    public function index(Request $request)
    {
        $activeCityId = $this->effectiveAdminCityId();
        $allowed = $this->allowedCityIds();

        $query = Tag::withCount(['articles', 'people'])->with('city')->orderBy('name');

        if ($allowed !== null) {
            if ($activeCityId && in_array($activeCityId, $allowed, true)) {
                $query->where('city_id', $activeCityId);
            } else {
                $query->whereIn('city_id', $allowed);
            }
        } elseif ($activeCityId) {
            $query->where('city_id', $activeCityId);
        }

        if ($request->filled('search')) {
            $s = addcslashes((string) $request->search, '%_');
            $query->where('name', 'like', "%{$s}%");
        }

        $tags = $query->paginate(30)->withQueryString();

        return view('admin.tags.index', compact('tags', 'activeCityId'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'city_id' => ['nullable', 'exists:cities,id'],
        ]);

        $activeCityId = $this->effectiveAdminCityId();
        if (!Auth::user()->hasAllCitiesAccess()) {
            $validated['city_id'] = $this->resolveSubmittedCityId($validated['city_id'] ?? null, false);
        } elseif ($activeCityId && !$request->boolean('is_global')) {
            $validated['city_id'] = $activeCityId;
        }

        $validated['slug'] = SlugGenerator::unique(Tag::class, $validated['name']);
        Tag::create($validated);

        return back()->with('success', 'Tag created successfully.');
    }

    public function update(Request $request, $id)
    {
        $tag = Tag::findOrFail($id);
        if (!Auth::user()->hasAllCitiesAccess()) {
            $this->authorizeCityAccess($tag->city_id ? (int) $tag->city_id : null);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'city_id' => ['nullable', 'exists:cities,id'],
        ]);

        $user = Auth::user();
        $activeCityId = $this->effectiveAdminCityId();
        if (!$user->hasAllCitiesAccess()) {
            $validated['city_id'] = $tag->city_id ?: $activeCityId;
        } elseif ($request->has('is_global')) {
            $validated['city_id'] = $request->boolean('is_global') ? null : ($validated['city_id'] ?? $tag->city_id ?? $activeCityId);
        } elseif ($activeCityId) {
            $validated['city_id'] = $activeCityId;
        }

        $validated['slug'] = SlugGenerator::unique(Tag::class, $validated['name'], $tag->id);
        $tag->update($validated);

        return back()->with('success', 'Tag updated successfully.');
    }

    public function destroy($id)
    {
        $tag = Tag::findOrFail($id);
        if (!Auth::user()->hasAllCitiesAccess()) {
            $this->authorizeCityAccess($tag->city_id ? (int) $tag->city_id : null);
        }
        $tag->articles()->detach();
        $tag->people()->detach();
        $tag->delete();

        return back()->with('success', 'Tag deleted.');
    }
}
