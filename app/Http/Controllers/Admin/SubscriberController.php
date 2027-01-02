<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\ScopesToAllowedCities;
use App\Http\Controllers\Controller;
use App\Models\Subscriber;
use App\Services\AdminAuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SubscriberController extends Controller
{
    use ScopesToAllowedCities;

    public const SOURCES = [
        'homepage' => 'Homepage / Header',
        'footer' => 'Footer Signup',
        'article' => 'Article Reader',
        'nominate' => 'Nomination Opt-in',
        'advertise' => 'Advertise Opt-in',
        'other' => 'Manual / Other',
    ];

    public function index(Request $request)
    {
        $query = Subscriber::with('city')->latest('subscribed_at');
        $this->applyCityReadScope($query);

        if ($request->filled('search')) {
            $s = addcslashes((string) $request->search, '\\%_');
            $query->where(function ($q) use ($s): void {
                $q->where('email', 'like', "%{$s}%")
                    ->orWhere('name', 'like', "%{$s}%");
            });
        }

        $activeCityId = $this->effectiveAdminCityId();

        if ($request->filled('source')) {
            $query->where('source', $request->source);
        }

        $subscribers = $query->paginate(25)->withQueryString();

        return view('admin.subscribers.index', compact('subscribers', 'activeCityId'));
    }

    public function export(): StreamedResponse
    {
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="cityicons_subscribers_' . date('Y-m-d') . '.csv"',
        ];

        $activeCityId = $this->effectiveAdminCityId();
        $allowedCityIds = $this->allowedCityIds();

        $callback = function () use ($activeCityId, $allowedCityIds): void {
            $file = fopen('php://output', 'w');
            fputcsv($file, ['ID', 'Email', 'Name', 'City', 'Source', 'Is Active', 'Subscribed At']);

            $query = Subscriber::with('city');
            if ($allowedCityIds !== null) {
                if ($activeCityId && in_array($activeCityId, $allowedCityIds, true)) {
                    $query->where('city_id', $activeCityId);
                } else {
                    $query->whereIn('city_id', $allowedCityIds);
                }
            } elseif ($activeCityId) {
                $query->where('city_id', $activeCityId);
            }

            $query->chunk(200, function ($subscribers) use ($file): void {
                foreach ($subscribers as $s) {
                    fputcsv($file, [
                        $s->id,
                        self::sanitizeCsvCell((string) $s->email),
                        self::sanitizeCsvCell((string) $s->name),
                        self::sanitizeCsvCell($s->city ? $s->city->name : 'National'),
                        self::sanitizeCsvCell((string) $s->source),
                        $s->is_active ? 'Yes' : 'No',
                        $s->subscribed_at ? $s->subscribed_at->format('Y-m-d H:i') : '',
                    ]);
                }
            });

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Prefix spreadsheet formula triggers to mitigate CSV/formula injection in Excel & Sheets.
     */
    private static function sanitizeCsvCell(string $value): string
    {
        if ($value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'" . $value;
        }

        return $value;
    }

    public function create()
    {
        $cities = $this->accessibleCities(false);
        $selectedCityId = $this->effectiveAdminCityId();
        $sources = self::SOURCES;

        return view('admin.subscribers.create', compact('cities', 'selectedCityId', 'sources'));
    }

    public function store(Request $request)
    {
        $request->merge(['email' => strtolower(trim((string) $request->input('email', '')))]);

        $validated = $request->validate([
            'email' => ['required', 'email', 'max:255', 'unique:subscribers,email'],
            'name' => ['nullable', 'string', 'max:255'],
            'city_id' => ['nullable', 'exists:cities,id'],
            'source' => ['required', Rule::in(array_keys(self::SOURCES))],
            'is_active' => ['boolean'],
        ]);

        $isActive = $request->boolean('is_active', true);

        Subscriber::create([
            'email' => strtolower(trim($validated['email'])),
            'name' => $validated['name'] ?? null,
            'city_id' => $this->resolveSubmittedCityId($validated['city_id'] ?? null, $request->has('city_id')),
            'source' => $validated['source'],
            'is_active' => $isActive,
            'unsubscribe_token' => Str::random(48),
            'subscribed_at' => now(),
            'unsubscribed_at' => $isActive ? null : now(),
        ]);

        return redirect()->route('admin.subscribers.index')->with('success', 'Subscriber added successfully.');
    }

    public function edit($id)
    {
        $subscriber = Subscriber::findOrFail($id);
        $this->authorizeCityAccess($subscriber->city_id ? (int) $subscriber->city_id : null);

        $cities = $this->accessibleCities(false);
        $sources = self::SOURCES;

        return view('admin.subscribers.edit', compact('subscriber', 'cities', 'sources'));
    }

    public function update(Request $request, $id)
    {
        $subscriber = Subscriber::findOrFail($id);
        $this->authorizeCityAccess($subscriber->city_id ? (int) $subscriber->city_id : null);

        $request->merge(['email' => strtolower(trim((string) $request->input('email', '')))]);

        $validated = $request->validate([
            'email' => ['required', 'email', 'max:255', Rule::unique('subscribers', 'email')->ignore($subscriber->id)],
            'name' => ['nullable', 'string', 'max:255'],
            'city_id' => ['nullable', 'exists:cities,id'],
            'source' => ['required', Rule::in(array_keys(self::SOURCES))],
            'is_active' => ['boolean'],
        ]);

        $isActive = $request->boolean('is_active');
        $resolvedCityId = $this->resolveSubmittedCityId($validated['city_id'] ?? $subscriber->city_id, $request->has('city_id'));

        $subscriber->update([
            'email' => strtolower(trim($validated['email'])),
            'name' => $validated['name'] ?? null,
            'city_id' => $resolvedCityId,
            'source' => $validated['source'],
            'is_active' => $isActive,
            'unsubscribe_token' => $subscriber->unsubscribe_token ?: Str::random(48),
            'subscribed_at' => $subscriber->subscribed_at ?: now(),
            'unsubscribed_at' => $isActive ? null : ($subscriber->unsubscribed_at ?: now()),
        ]);

        return redirect()->route('admin.subscribers.index')->with('success', 'Subscriber updated successfully.');
    }

    public function toggle($id)
    {
        $subscriber = Subscriber::findOrFail($id);
        $this->authorizeCityAccess($subscriber->city_id ? (int) $subscriber->city_id : null);

        $nextActive = !$subscriber->is_active;
        $subscriber->update([
            'is_active' => $nextActive,
            'unsubscribed_at' => $nextActive ? null : now(),
        ]);

        AdminAuditLogger::record($nextActive ? 'subscriber.reactivated' : 'subscriber.unsubscribed', 'subscriber', $subscriber->id, $subscriber->city_id ? (int) $subscriber->city_id : null);

        return back()->with('success', $nextActive ? 'Subscriber reactivated.' : 'Subscriber unsubscribed.');
    }

    public function destroy($id)
    {
        $sub = Subscriber::findOrFail($id);
        $this->authorizeCityAccess($sub->city_id ? (int) $sub->city_id : null);
        $cityId = $sub->city_id ? (int) $sub->city_id : null;
        $sub->delete();

        AdminAuditLogger::record('subscriber.deleted', 'subscriber', $id, $cityId);

        return back()->with('success', 'Subscriber removed.');
    }
}
