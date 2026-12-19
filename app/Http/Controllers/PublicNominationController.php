<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\City;
use App\Models\Nomination;
use App\Models\NominationFormField;
use App\Models\Subscriber;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PublicNominationController extends Controller
{
    public function store(Request $request)
    {
        NominationFormField::ensureDefaults();

        $activeFields = NominationFormField::where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $rules = [];
        $attributes = [];

        foreach ($activeFields as $field) {
            $key = $field->field_key;
            $attributes[$key] = $field->label;

            if ($field->type === 'checkbox') {
                $rules[$key] = $field->is_required ? ['accepted'] : ['nullable'];
                continue;
            }

            if ($field->type === 'file') {
                $rules[$key] = [
                    $field->is_required ? 'required' : 'nullable',
                    'file',
                    'mimes:pdf,jpg,jpeg,png,webp',
                    'max:5120',
                ];
                continue;
            }

            $reqRule = $field->is_required ? 'required' : 'nullable';
            $typeRules = match ($field->type) {
                'email' => [$reqRule, 'email', 'max:255'],
                'url' => [$reqRule, 'url:http,https', 'max:255'],
                'textarea' => [$reqRule, 'string', 'max:5000'],
                default => [$reqRule, 'string', 'max:500'],
            };

            $rules[$key] = $typeRules;
        }

        // Preserve fallback tolerance for optional legacy social links if posted externally
        $rules['nominee_social_instagram'] ??= ['nullable', 'string', 'max:255'];
        $rules['nominee_social_linkedin'] ??= ['nullable', 'url:http,https', 'max:255'];

        $validated = $request->validate($rules, [], $attributes);

        $nomineeName = (string) ($validated['nominee_name'] ?? 'Nominee');
        $nomineeCity = (string) ($validated['city_connection'] ?? 'All-India');
        $nominatorEmail = strtolower(trim((string) ($validated['email'] ?? '')));

        $recentDuplicate = Nomination::where('nominee_name', $nomineeName)
            ->where('nominator_email', $nominatorEmail)
            ->where('nominee_city', $nomineeCity)
            ->where('created_at', '>=', now()->subSeconds(60))
            ->exists();

        if ($recentDuplicate) {
            return back()->with('success', 'Your nomination has already been received and recorded for editorial review.');
        }

        $matchedCity = $nomineeCity !== '' && strtolower($nomineeCity) !== 'all-india'
            ? City::where('is_active', true)
                ->where(function ($q) use ($nomineeCity): void {
                    $q->where('slug', Str::slug($nomineeCity))
                        ->orWhere('name', $nomineeCity);
                })
                ->first()
            : null;

        $categoryValue = trim((string) ($validated['category'] ?? ''));
        $cat = null;
        if ($categoryValue !== '') {
            $cat = Category::forCity($matchedCity?->id)
                ->where('is_active', true)
                ->where(function ($q) use ($categoryValue): void {
                    $q->where('name', $categoryValue)->orWhere('slug', Str::slug($categoryValue));
                })
                ->first()
                ?? Category::where('is_active', true)
                    ->where(function ($q) use ($categoryValue): void {
                        $q->where('name', $categoryValue)->orWhere('slug', Str::slug($categoryValue));
                    })
                    ->first();
        }

        $imagePath = null;
        if ($request->hasFile('documents')) {
            $imagePath = $request->file('documents')->store('private/nominations', 'local');
        }

        $narrativeParts = [];
        if (!$cat && $categoryValue !== '') {
            $narrativeParts[] = 'Category: ' . $categoryValue;
        }
        if (!empty($validated['about_nominee'])) {
            $narrativeParts[] = 'About: ' . $validated['about_nominee'];
        }
        if (!empty($validated['achievements'])) {
            $narrativeParts[] = 'Achievements: ' . $validated['achievements'];
        }
        if (!empty($validated['why_documented'])) {
            $narrativeParts[] = 'Why Documented: ' . $validated['why_documented'];
        }
        if (!empty($validated['supporting_links'])) {
            $narrativeParts[] = 'Supporting Links: ' . $validated['supporting_links'];
        }

        $coreHandledKeys = [
            'nominee_name',
            'city_connection',
            'profession',
            'category',
            'about_nominee',
            'achievements',
            'why_documented',
            'supporting_links',
            'profile_link',
            'documents',
            'nominator_name',
            'email',
            'phone',
            'relationship_to_nominee',
            'nominee_social_instagram',
            'nominee_social_linkedin',
            'confirm_accurate',
            'confirm_permission',
            'confirm_editorial',
            'confirm_privacy',
            'opt_newsletter',
        ];

        $customAnswers = [];
        foreach ($activeFields as $field) {
            $k = $field->field_key;
            if (in_array($k, $coreHandledKeys, true)) {
                continue;
            }

            $val = null;
            if ($field->type === 'file') {
                if ($request->hasFile($k)) {
                    $val = $request->file($k)->store('private/nominations', 'local');
                }
            } elseif ($field->type === 'checkbox') {
                $val = $request->boolean($k) ? 'Yes' : 'No';
            } else {
                $val = $validated[$k] ?? null;
            }

            if ($val !== null && $val !== '') {
                $customAnswers[] = [
                    'key' => $k,
                    'label' => $field->label,
                    'type' => $field->type,
                    'value' => $val,
                ];
            }
        }

        $fullDescription = !empty($narrativeParts) ? implode("\n\n", $narrativeParts) : 'Submitted via nomination form.';

        $nominatorName = (string) ($validated['nominator_name'] ?? 'Contributor');

        DB::transaction(function () use (
            $nomineeName, $nomineeCity, $validated, $categoryValue, $cat, $fullDescription,
            $imagePath, $nominatorName, $nominatorEmail, $customAnswers, $request
        ): void {
            Nomination::create([
                'nominee_name' => $nomineeName,
                'nominee_city' => $nomineeCity,
                'nominee_profession' => (string) ($validated['profession'] ?? ($categoryValue ?: 'Editorial Nominee')),
                'nominee_category_id' => $cat?->id,
                'nominee_description' => $fullDescription,
                'nominee_website' => $validated['profile_link'] ?? null,
                'nominee_social_instagram' => $validated['nominee_social_instagram'] ?? null,
                'nominee_social_linkedin' => $validated['nominee_social_linkedin'] ?? null,
                'nominee_image_path' => $imagePath,
                'nominator_name' => $nominatorName,
                'nominator_email' => $nominatorEmail,
                'nominator_phone' => (string) ($validated['phone'] ?? ''),
                'relationship_to_nominee' => $validated['relationship_to_nominee'] ?? null,
                'custom_answers' => !empty($customAnswers) ? $customAnswers : null,
                'status' => 'pending',
                'consent_accuracy' => $request->boolean('confirm_accurate'),
                'consent_sharing' => $request->boolean('confirm_permission'),
                'consent_editorial' => $request->boolean('confirm_editorial'),
                'consent_no_payment' => $request->boolean('confirm_no_payment'),
                'consent_terms' => $request->boolean('confirm_privacy'),
                'submitted_at' => now(),
            ]);

            if ($request->boolean('opt_newsletter') && $nominatorEmail !== '') {
                $city = City::where('is_active', true)
                    ->where(function ($q) use ($nomineeCity): void {
                        $q->where('slug', Str::slug($nomineeCity))
                            ->orWhere('name', $nomineeCity);
                    })
                    ->first();
                $existing = Subscriber::where('email', $nominatorEmail)->first();

                Subscriber::updateOrCreate(
                    ['email' => $nominatorEmail],
                    [
                        'city_id' => $city?->id ?? $existing?->city_id,
                        'name' => $existing ? $existing->name : $nominatorName,
                        'source' => $existing ? $existing->source : 'nominate',
                        'is_active' => true,
                        'unsubscribe_token' => $existing?->unsubscribe_token ?: Str::random(48),
                        'subscribed_at' => now(),
                        'unsubscribed_at' => null,
                    ]
                );
            }
        });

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

        NominationFormField::ensureDefaults();
        $fields = NominationFormField::where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $fieldGroups = $fields->groupBy(fn (NominationFormField $f): string => $f->section_title ?: 'Nomination Details');

        return view('pages.nominate', [
            'active' => 'nominate',
            'city' => $city,
            'fieldGroups' => $fieldGroups,
        ]);
    }
}
