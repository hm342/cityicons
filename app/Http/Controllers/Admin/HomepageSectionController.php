<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\Category;
use App\Models\City;
use App\Models\PageSection;
use App\Models\Setting;
use App\Support\ManagesPageSections;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;

class HomepageSectionController extends Controller
{
    use ManagesPageSections;

    private function ensureNationalAccess(): void
    {
        $user = Auth::user();
        if (!$user || !$user->hasAllCitiesAccess()) {
            abort(403, 'National homepage builder is restricted to All-India admins.');
        }
    }

    public function index()
    {
        $this->ensureNationalAccess();
        PageSection::ensureHomepageDefaults();

        $sections = PageSection::with(['category', 'city', 'article'])
            ->homepage()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $categories = Category::where('is_active', true)->orderBy('sort_order')->orderBy('name')->get();
        $cities = City::orderBy('home_sort_order')->orderBy('sort_order')->orderBy('name')->get();
        $articles = Article::published()->latest()->take(60)->get(['id', 'title', 'city_id', 'is_cover']);
        $settings = Setting::all()->pluck('value', 'key')->all();

        return view('admin.homepage.index', compact(
            'sections',
            'categories',
            'cities',
            'articles',
            'settings'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $this->ensureNationalAccess();

        $data = $this->validateSectionPayload($request);
        $data['page_id'] = null;
        $data['sort_order'] = $data['sort_order']
            ?? ((int) PageSection::whereNull('page_id')->max('sort_order') + 1);

        PageSection::create($data);
        Cache::forget('national_sections');

        return redirect()->route('admin.homepage.index')->with('success', 'Homepage section added.');
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $this->ensureNationalAccess();

        $section = PageSection::whereNull('page_id')->findOrFail($id);
        $data = $this->validateSectionPayload($request, $section);
        $data['sort_order'] = $data['sort_order'] ?? $section->sort_order;

        $section->update($data);
        Cache::forget('national_sections');

        return redirect()->route('admin.homepage.index')->with('success', 'Homepage section updated.');
    }

    public function toggle(int $id): RedirectResponse
    {
        $this->ensureNationalAccess();

        $section = PageSection::whereNull('page_id')->findOrFail($id);
        $section->update(['is_active' => !$section->is_active]);
        Cache::forget('national_sections');

        return redirect()->route('admin.homepage.index')->with('success', 'Section visibility updated.');
    }

    public function move(Request $request, int $id): RedirectResponse
    {
        $this->ensureNationalAccess();

        $section = PageSection::whereNull('page_id')->findOrFail($id);
        $direction = $request->input('direction', 'down') === 'up' ? 'up' : 'down';
        $this->reorderSection($section, $direction);

        return redirect()->route('admin.homepage.index')->with('success', 'Homepage section order updated.');
    }

    public function destroy(int $id): RedirectResponse
    {
        $this->ensureNationalAccess();

        $section = PageSection::whereNull('page_id')->findOrFail($id);
        \App\Support\UploadedFileCleaner::deleteStoredPath($section->image_path);
        $section->delete();
        Cache::forget('national_sections');

        return redirect()->route('admin.homepage.index')->with('success', 'Homepage section removed.');
    }
}
