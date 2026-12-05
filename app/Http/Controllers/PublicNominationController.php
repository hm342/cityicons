<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\City;
use App\Models\Nomination;
use App\Models\Subscriber;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class PublicNominationController extends Controller
{
    public function store(Request $request)
    {
        $validated = $request->validate([
            'nominee_name' => ['required', 'string', 'max:255'],
            'profession' => ['required', 'string', 'max:255'],
            'city_connection' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', 'max:120'],
            'about_nominee' => ['required', 'string', 'max:5000'],
            'achievements' => ['required', 'string', 'max:5000'],
            'why_documented' => ['required', 'string', 'max:5000'],
            'supporting_links' => ['nullable', 'string', 'max:1000'],
            'profile_link' => ['nullable', 'url:http,https', 'max:255'],
            'nominator_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['required', 'string', 'max:50'],
            'relationship_to_nominee' => ['nullable', 'string', 'max:120'],
            'nominee_social_instagram' => ['nullable', 'string', 'max:255'],
            'nominee_social_linkedin' => ['nullable', 'url:http,https', 'max:255'],
            'confirm_accurate' => ['accepted'],
            'confirm_permission' => ['accepted'],
            'confirm_editorial' => ['accepted'],
            'confirm_privacy' => ['accepted'],
            'documents' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:5120'],
        ]);

        $cat = Category::where('name', $validated['category'])
            ->orWhere('slug', Str::slug($validated['category']))
            ->first();

        $imagePath = null;
        if ($request->hasFile('documents')) {
            $path = $request->file('documents')->store('nominations', 'public');
            $imagePath = '/storage/' . $path;
        }

        $fullDescription = 'About: ' . $validated['about_nominee']
            . "\n\nAchievements: " . $validated['achievements']
            . "\n\nWhy Documented: " . $validated['why_documented'];
        if (!empty($validated['supporting_links'])) {
            $fullDescription .= "\n\nSupporting Links: " . $validated['supporting_links'];
        }

        Nomination::create([
            'nominee_name' => $validated['nominee_name'],
            'nominee_city' => $validated['city_connection'],
            'nominee_profession' => $validated['profession'],
            'nominee_category_id' => $cat?->id,
            'nominee_description' => $fullDescription,
            'nominee_website' => $validated['profile_link'] ?? null,
            'nominee_social_instagram' => $validated['nominee_social_instagram'] ?? null,
            'nominee_social_linkedin' => $validated['nominee_social_linkedin'] ?? null,
            'nominee_image_path' => $imagePath,
            'nominator_name' => $validated['nominator_name'],
            'nominator_email' => $validated['email'],
            'nominator_phone' => $validated['phone'],
            'relationship_to_nominee' => $validated['relationship_to_nominee'] ?? null,
            'status' => 'pending',
            'consent_accuracy' => true,
            'consent_sharing' => true,
            'consent_editorial' => true,
            'consent_no_payment' => true,
            'consent_terms' => true,
            'submitted_at' => now(),
        ]);

        if ($request->boolean('opt_newsletter')) {
            $city = City::where('slug', Str::slug($validated['city_connection']))
                ->orWhere('name', $validated['city_connection'])
                ->first();
            $existing = Subscriber::where('email', $validated['email'])->first();

            Subscriber::updateOrCreate(
                ['email' => $validated['email']],
                [
                    'city_id' => $city?->id ?? $existing?->city_id,
                    'name' => $validated['nominator_name'],
                    'source' => 'nominate',
                    'is_active' => true,
                    'unsubscribe_token' => $existing?->unsubscribe_token ?: Str::random(48),
                    'subscribed_at' => now(),
                    'unsubscribed_at' => null,
                ]
            );
        }

        return back()->with('success', 'Thank you. Your nomination has been submitted and recorded for editorial review.');
    }

    /**
     * Display nomination page (National / All-India if null, or city-scoped).
     */
    public function cityNominate($citySlug = null)
    {
        $city = null;
        if ($citySlug) {
            $city = City::where('slug', strtolower($citySlug))->where('is_active', true)->firstOrFail();
        }

        return view('pages.nominate', ['active' => 'nominate', 'city' => $city]);
    }
}
