<?php

namespace App\Http\Controllers;

use App\Models\AdBanner;
use Illuminate\Http\RedirectResponse;

class PublicAdController extends Controller
{
    /**
     * Record an advertisement click and redirect cleanly to its destination (defaults to /advertise).
     */
    public function redirect(int $id): RedirectResponse
    {
        $ad = AdBanner::with('city')->active()->findOrFail($id);
        $ad->increment('clicks_count');

        return redirect()->to($ad->resolvedDestinationUrl($ad->city));
    }
}
