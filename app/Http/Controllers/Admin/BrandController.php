<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\ScopesToAllowedCities;
use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Support\SlugGenerator;
use Illuminate\Http\Request;

class BrandController extends Controller
{
    use ScopesToAllowedCities;

    public function index()
    {
        $query = Brand::with('city')->orderBy('sort_order');
        $this->applyCityReadScope($query);
        $brands = $query->get();

        return view('admin.brands.index', compact('brands'));
    }

    public function create()
    {
        $cities = $this->accessibleCities(false);

        return view('admin.brands.create', compact('cities'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'city_id' => ['nullable', 'exists:cities,id'],
            'name' => ['required', 'string', 'max:255'],
            'logo_image_file' => ['nullable', 'image', 'max:2048'],
            'website_url' => ['nullable', 'url:http,https', 'max:500'],
            'description' => ['nullable', 'string'],
            'disclosure_text' => ['nullable', 'string'],
            'is_active' => ['boolean'],
            'is_featured' => ['boolean'],
            'sort_order' => ['nullable', 'integer'],
        ]);

        $validated['city_id'] = $this->resolveSubmittedCityId($validated['city_id'] ?? null, $request->has('city_id'));
        $validated['slug'] = SlugGenerator::unique(Brand::class, $validated['name']);
        $validated['is_active'] = $request->boolean('is_active');
        $validated['is_featured'] = $request->boolean('is_featured');

        if ($request->hasFile('logo_image_file')) {
            $path = $request->file('logo_image_file')->store('brands', 'public');
            $validated['logo_image'] = '/storage/' . $path;
        }

        unset($validated['logo_image_file']);

        Brand::create($validated);

        return redirect()->route('admin.brands.index')->with('success', 'Brand partner added.');
    }

    public function show($id)
    {
        return redirect()->route('admin.brands.edit', $id);
    }

    public function edit($id)
    {
        $brand = Brand::findOrFail($id);
        $this->authorizeCityAccess($brand->city_id ? (int) $brand->city_id : null);
        $cities = $this->accessibleCities(false);

        return view('admin.brands.edit', compact('brand', 'cities'));
    }

    public function update(Request $request, $id)
    {
        $brand = Brand::findOrFail($id);
        $this->authorizeCityAccess($brand->city_id ? (int) $brand->city_id : null);

        $validated = $request->validate([
            'city_id' => ['nullable', 'exists:cities,id'],
            'name' => ['required', 'string', 'max:255'],
            'logo_image_file' => ['nullable', 'image', 'max:2048'],
            'website_url' => ['nullable', 'url:http,https', 'max:500'],
            'description' => ['nullable', 'string'],
            'disclosure_text' => ['nullable', 'string'],
            'is_active' => ['boolean'],
            'is_featured' => ['boolean'],
            'sort_order' => ['nullable', 'integer'],
        ]);

        $validated['city_id'] = $this->resolveSubmittedCityId($validated['city_id'] ?? $brand->city_id, $request->has('city_id'));
        $validated['slug'] = SlugGenerator::unique(Brand::class, $validated['name'], $brand->id);
        $validated['is_active'] = $request->boolean('is_active');
        $validated['is_featured'] = $request->boolean('is_featured');

        $oldLogo = null;
        if ($request->hasFile('logo_image_file')) {
            $oldLogo = $brand->logo_image;
            $path = $request->file('logo_image_file')->store('brands', 'public');
            $validated['logo_image'] = '/storage/' . $path;
        } elseif ($request->boolean('remove_logo_image_file')) {
            $oldLogo = $brand->logo_image;
            $validated['logo_image'] = null;
        }

        unset($validated['logo_image_file']);

        $brand->update($validated);
        \App\Support\UploadedFileCleaner::deleteStoredPath($oldLogo);

        return redirect()->route('admin.brands.index')->with('success', 'Brand partner updated.');
    }

    public function destroy($id)
    {
        $brand = Brand::findOrFail($id);
        $this->authorizeCityAccess($brand->city_id ? (int) $brand->city_id : null);
        // Brand uses SoftDeletes: preserve logo until permanent purge
        $brand->delete();

        return redirect()->route('admin.brands.index')->with('success', 'Brand partner removed.');
    }
}
