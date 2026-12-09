<?php

namespace App\Http\Controllers;

use App\Models\City;
use App\Models\Inquiry;
use App\Models\MediaKit;
use App\Models\Subscriber;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class PublicInquiryController extends Controller
{
    public function advertise(?string $citySlug = null)
    {
        $city = null;
        if ($citySlug) {
            $city = City::where('slug', strtolower($citySlug))->where('is_active', true)->firstOrFail();
        }

        $mediaKits = Schema::hasTable('media_kits')
            ? MediaKit::active()
                ->when(
                    $city,
                    fn ($q) => $q->where(fn ($sub) => $sub->whereNull('city_id')->orWhere('city_id', $city->id)),
                    fn ($q) => $q->whereNull('city_id')
                )
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get()
            : collect();

        return view('pages.advertise', [
            'active' => 'advertise',
            'city' => $city,
            'mediaKits' => $mediaKits,
        ]);
    }

    public function downloadMediaKit(int $id): RedirectResponse
    {
        $kit = MediaKit::active()->findOrFail($id);
        MediaKit::whereKey($kit->id)->increment('downloads_count');

        if ($kit->hasDownloadFile() && ($url = $kit->resolvedDownloadUrl())) {
            return redirect()->away($url);
        }

        $target = $kit->city ? url('/' . $kit->city->slug . '/advertise#advertise-inquiry-form') : url('/advertise#advertise-inquiry-form');

        return redirect($target);
    }

    public function storeAdvertise(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'city_id' => ['nullable', 'integer', Rule::exists('cities', 'id')->where('is_active', true)],
            'first_name' => ['required', 'string', 'max:120'],
            'last_name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255'],
            'company' => ['required', 'string', 'max:255'],
            'job_title' => ['required', 'string', 'max:255'],
            'country_or_city' => ['required', 'string', 'max:160'],
            'topic' => ['required', 'string', 'max:160'],
            'message' => ['required', 'string', 'max:4000'],
            'privacy_consent' => ['accepted'],
        ], [
            'privacy_consent.accepted' => 'Please confirm you agree to our Privacy Policy before submitting your inquiry.',
        ]);

        $optIn = $request->boolean('opt_in_updates');

        $email = strtolower(trim($validated['email']));

        $recentDuplicate = Inquiry::where('type', 'advertise')
            ->where('email', $email)
            ->where('topic', $validated['topic'])
            ->where('message', $validated['message'])
            ->where('created_at', '>=', now()->subSeconds(60))
            ->exists();

        if ($recentDuplicate) {
            return back()->with('success', 'Your commercial inquiry has already been received by our Brand & Media Partnerships team.');
        }

        \Illuminate\Support\Facades\DB::transaction(function () use ($validated, $email, $optIn): void {
            Inquiry::create([
                'type' => 'advertise',
                'city_id' => $validated['city_id'] ?? null,
                'first_name' => $validated['first_name'],
                'last_name' => $validated['last_name'],
                'email' => $email,
                'company' => $validated['company'],
                'job_title' => $validated['job_title'],
                'country_or_city' => $validated['country_or_city'],
                'topic' => $validated['topic'],
                'message' => $validated['message'],
                'opt_in_updates' => $optIn,
                'status' => 'new',
            ]);

            if ($optIn) {
                $existing = Subscriber::where('email', $email)->first();
                Subscriber::updateOrCreate(
                    ['email' => $email],
                    [
                        'city_id' => $validated['city_id'] ?? $existing?->city_id,
                        'name' => $existing ? $existing->name : trim($validated['first_name'] . ' ' . $validated['last_name']),
                        'source' => $existing ? $existing->source : 'advertise',
                        'is_active' => true,
                        'unsubscribe_token' => $existing?->unsubscribe_token ?: Str::random(48),
                        'subscribed_at' => now(),
                        'unsubscribed_at' => null,
                    ]
                );
            }
        });

        return back()->with('success', 'Thank you. Your commercial inquiry has been received by our Brand & Media Partnerships team.');
    }

    public function storeContact(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'city_id' => ['nullable', 'integer', Rule::exists('cities', 'id')->where('is_active', true)],
            'first_name' => ['required', 'string', 'max:120'],
            'last_name' => ['nullable', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255'],
            'company' => ['nullable', 'string', 'max:255'],
            'topic' => ['required', 'string', 'max:160'],
            'message' => ['required', 'string', 'max:4000'],
            'privacy_consent' => ['accepted'],
        ], [
            'privacy_consent.accepted' => 'Please confirm you agree to our Privacy Policy before submitting your inquiry.',
        ]);

        $contactEmail = strtolower(trim($validated['email']));

        $recentDuplicate = Inquiry::where('type', 'contact')
            ->where('email', $contactEmail)
            ->where('topic', $validated['topic'])
            ->where('message', $validated['message'])
            ->where('created_at', '>=', now()->subSeconds(60))
            ->exists();

        if ($recentDuplicate) {
            return back()->with('success', 'Your message has already been received by CityIcons.');
        }

        Inquiry::create([
            'type' => 'contact',
            'city_id' => $validated['city_id'] ?? null,
            'first_name' => $validated['first_name'],
            'last_name' => $validated['last_name'] ?? null,
            'email' => $contactEmail,
            'company' => $validated['company'] ?? null,
            'topic' => $validated['topic'],
            'message' => $validated['message'],
            'opt_in_updates' => false,
            'status' => 'new',
        ]);

        return back()->with('success', 'Thank you for writing to CityIcons. Our desk will respond within editorial business hours.');
    }
}
