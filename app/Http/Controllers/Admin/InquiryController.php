<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\ScopesToAllowedCities;
use App\Http\Controllers\Controller;
use App\Models\Inquiry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class InquiryController extends Controller
{
    use ScopesToAllowedCities;

    public function index(Request $request)
    {
        $query = Inquiry::with('city')->latest();

        $activeCityId = $this->effectiveAdminCityId();
        $allowedCityIds = $this->allowedCityIds();

        if ($activeCityId) {
            $query->where('city_id', $activeCityId);
        } elseif ($allowedCityIds !== null) {
            $query->whereIn('city_id', $allowedCityIds);
        }

        if ($request->filled('type') && in_array($request->input('type'), ['advertise', 'contact'], true)) {
            $query->where('type', $request->input('type'));
        }

        if ($request->filled('status') && array_key_exists($request->input('status'), Inquiry::STATUSES)) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('search')) {
            $s = addcslashes((string) $request->input('search'), '\\%_');
            $query->where(function ($q) use ($s): void {
                $q->where('first_name', 'like', "%{$s}%")
                    ->orWhere('last_name', 'like', "%{$s}%")
                    ->orWhere('email', 'like', "%{$s}%")
                    ->orWhere('company', 'like', "%{$s}%")
                    ->orWhere('topic', 'like', "%{$s}%");
            });
        }

        $inquiries = $query->paginate(20)->withQueryString();

        return view('admin.inquiries.index', compact('inquiries'));
    }

    public function show(int $id)
    {
        $inquiry = Inquiry::with('city')->findOrFail($id);
        $this->authorizeCityAccess($inquiry->city_id ? (int) $inquiry->city_id : null);

        return view('admin.inquiries.show', compact('inquiry'));
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $inquiry = Inquiry::findOrFail($id);
        $this->authorizeCityAccess($inquiry->city_id ? (int) $inquiry->city_id : null);

        $validated = $request->validate([
            'status' => ['required', 'in:' . implode(',', array_keys(Inquiry::STATUSES))],
            'admin_notes' => ['nullable', 'string', 'max:3000'],
        ]);

        $inquiry->update($validated);

        return redirect()->route('admin.inquiries.show', $inquiry->id)
            ->with('success', 'Inquiry status updated.');
    }

    public function destroy(int $id): RedirectResponse
    {
        $inquiry = Inquiry::findOrFail($id);
        $this->authorizeCityAccess($inquiry->city_id ? (int) $inquiry->city_id : null);
        $inquiry->delete();

        return redirect()->route('admin.inquiries.index')
            ->with('success', 'Inquiry archived/deleted cleanly.');
    }
}
