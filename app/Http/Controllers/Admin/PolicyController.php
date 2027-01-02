<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\ScopesToAllowedCities;
use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Services\AdminAuditLogger;
use App\Support\DefaultPolicies;
use App\Support\HtmlSanitizer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class PolicyController extends Controller
{
    use ScopesToAllowedCities;

    public function index()
    {
        $this->ensureAllCitiesAccess();

        $settings = Setting::all()->pluck('value', 'key')->all();
        $policies = DefaultPolicies::resolveAll($settings);

        return view('admin.policies.index', compact('policies'));
    }

    public function edit(string $slug)
    {
        $this->ensureAllCitiesAccess();

        $settings = Setting::all()->pluck('value', 'key')->all();
        $policy = DefaultPolicies::find($slug, $settings);
        if (!$policy) {
            abort(404);
        }

        $allPolicies = DefaultPolicies::resolveAll($settings);

        return view('admin.policies.edit', compact('policy', 'allPolicies'));
    }

    public function update(Request $request, string $slug): RedirectResponse
    {
        $this->ensureAllCitiesAccess();

        $defaults = DefaultPolicies::all();
        if (!array_key_exists($slug, $defaults)) {
            abort(404);
        }

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'content' => ['required', 'string', 'max:100000'],
        ]);

        $cleanContent = HtmlSanitizer::clean($validated['content'], true);
        if (trim(strip_tags($cleanContent)) === '') {
            return back()
                ->withErrors(['content' => 'Policy body cannot be empty.'])
                ->withInput();
        }

        $cleanTitle = trim($validated['title']);

        DB::transaction(function () use ($slug, $cleanTitle, $cleanContent): void {
            Setting::set("policy_title_{$slug}", $cleanTitle, 'policies');
            Setting::set("policy_content_{$slug}", $cleanContent, 'policies');
        });

        Cache::forget('site_settings');
        Cache::forget('sitemap_xml');

        AdminAuditLogger::record('policy.updated', 'policy', $slug, null, [
            'slug' => $slug,
            'title' => $cleanTitle,
        ]);

        return redirect()
            ->route('admin.policies.edit', $slug)
            ->with('success', "Policy \"{$cleanTitle}\" saved and live across National and City editions.");
    }

    public function reset(string $slug): RedirectResponse
    {
        $this->ensureAllCitiesAccess();

        $defaults = DefaultPolicies::all();
        if (!array_key_exists($slug, $defaults)) {
            abort(404);
        }

        DB::transaction(function () use ($slug): void {
            Setting::whereIn('key', ["policy_title_{$slug}", "policy_content_{$slug}"])->delete();
        });

        Cache::forget('site_settings');
        Cache::forget('sitemap_xml');

        AdminAuditLogger::record('policy.reset', 'policy', $slug, null, [
            'slug' => $slug,
        ]);

        return redirect()
            ->route('admin.policies.edit', $slug)
            ->with('success', "Restored default copy for \"{$defaults[$slug]['title']}\".");
    }
}
