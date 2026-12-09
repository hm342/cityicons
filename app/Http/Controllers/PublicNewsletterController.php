<?php

namespace App\Http\Controllers;

use App\Models\City;
use App\Models\Subscriber;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class PublicNewsletterController extends Controller
{
    /**
     * Store or reactivate an email subscription for story notifications.
     */
    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'name' => ['nullable', 'string', 'max:120'],
            'city_id' => ['nullable', 'integer', Rule::exists('cities', 'id')->where('is_active', true)],
            'city_slug' => ['nullable', 'string', 'max:100'],
            'source' => ['nullable', 'string', 'max:40'],
            'privacy_consent' => ['accepted'],
        ], [
            'privacy_consent.accepted' => 'Please confirm you consent to receive email story notifications under our Privacy Policy.',
        ]);

        $email = strtolower(trim($validated['email']));

        $cityId = $validated['city_id'] ?? null;
        if (!$cityId && !empty($validated['city_slug'])) {
            $city = City::where('slug', $validated['city_slug'])->first();
            $cityId = $city?->id;
        }

        $rawSource = strtolower((string) ($validated['source'] ?? 'footer'));
        $allowedSources = ['homepage', 'article', 'nominate', 'advertise', 'footer', 'other'];
        $source = in_array($rawSource, $allowedSources, true)
            ? $rawSource
            : ($rawSource === 'header' ? 'homepage' : 'other');

        $existing = Subscriber::where('email', $email)->first();

        Subscriber::updateOrCreate(
            ['email' => $email],
            [
                'city_id' => $cityId ?? $existing?->city_id,
                'name' => $existing ? $existing->name : ($validated['name'] ?? null),
                'source' => $existing ? $existing->source : $source,
                'is_active' => true,
                'unsubscribe_token' => $existing?->unsubscribe_token ?: Str::random(48),
                'subscribed_at' => now(),
                'unsubscribed_at' => null,
            ]
        );

        $message = 'You are subscribed! You will get notifications when new posts and stories are published.';

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => $message,
            ]);
        }

        return back()->with('success', $message);
    }

    /**
     * Unsubscribe a subscriber via token link from notification emails.
     */
    public function unsubscribe(string $token): RedirectResponse
    {
        $subscriber = Subscriber::where('unsubscribe_token', $token)->first();

        if ($subscriber) {
            $subscriber->update([
                'is_active' => false,
                'unsubscribed_at' => now(),
            ]);
        }

        return redirect('/')->with('success', 'You have been unsubscribed from story email notifications.');
    }
}
