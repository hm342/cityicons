<?php

namespace App\Http\Controllers;

use App\Models\City;
use App\Models\Inquiry;
use App\Models\Subscriber;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class PublicInquiryController extends Controller
{
    public function advertise(?string $citySlug = null)
    {
        $city = null;
        if ($citySlug) {
            $city = City::where('slug', strtolower($citySlug))->where('is_active', true)->firstOrFail();
        }

        return view('pages.advertise', [
            'active' => 'advertise',
            'city' => $city,
        ]);
    }

    public function storeAdvertise(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'city_id' => ['nullable', 'integer', 'exists:cities,id'],
            'first_name' => ['required', 'string', 'max:120'],
            'last_name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255'],
            'company' => ['required', 'string', 'max:255'],
            'job_title' => ['required', 'string', 'max:255'],
            'country_or_city' => ['required', 'string', 'max:160'],
            'topic' => ['required', 'string', 'max:160'],
            'message' => ['required', 'string', 'max:4000'],
        ]);

        $optIn = $request->boolean('opt_in_updates');

        Inquiry::create([
            'type' => 'advertise',
            'city_id' => $validated['city_id'] ?? null,
            'first_name' => $validated['first_name'],
            'last_name' => $validated['last_name'],
            'email' => $validated['email'],
            'company' => $validated['company'],
            'job_title' => $validated['job_title'],
            'country_or_city' => $validated['country_or_city'],
            'topic' => $validated['topic'],
            'message' => $validated['message'],
            'opt_in_updates' => $optIn,
            'status' => 'new',
        ]);

        if ($optIn) {
            $existing = Subscriber::where('email', $validated['email'])->first();
            Subscriber::updateOrCreate(
                ['email' => $validated['email']],
                [
                    'city_id' => $validated['city_id'] ?? $existing?->city_id,
                    'name' => trim($validated['first_name'] . ' ' . $validated['last_name']),
                    'source' => 'advertise',
                    'is_active' => true,
                    'unsubscribe_token' => $existing?->unsubscribe_token ?: Str::random(48),
                    'subscribed_at' => now(),
                    'unsubscribed_at' => null,
                ]
            );
        }

        return back()->with('success', 'Thank you. Your commercial inquiry has been received by our Brand & Media Partnerships team.');
    }

    public function storeContact(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'city_id' => ['nullable', 'integer', 'exists:cities,id'],
            'first_name' => ['required', 'string', 'max:120'],
            'last_name' => ['nullable', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255'],
            'company' => ['nullable', 'string', 'max:255'],
            'topic' => ['required', 'string', 'max:160'],
            'message' => ['required', 'string', 'max:4000'],
        ]);

        Inquiry::create([
            'type' => 'contact',
            'city_id' => $validated['city_id'] ?? null,
            'first_name' => $validated['first_name'],
            'last_name' => $validated['last_name'] ?? null,
            'email' => $validated['email'],
            'company' => $validated['company'] ?? null,
            'topic' => $validated['topic'],
            'message' => $validated['message'],
            'opt_in_updates' => false,
            'status' => 'new',
        ]);

        return back()->with('success', 'Thank you for writing to CityIcons. Our desk will respond within editorial business hours.');
    }
}
