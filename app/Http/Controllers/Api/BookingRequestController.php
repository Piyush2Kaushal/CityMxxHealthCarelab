<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\BookingRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The single write endpoint the public site owns.
 * Rate-limited at the route level (6/min per IP) — see routes/api.php.
 */
class BookingRequestController extends Controller
{
    /** POST /api/bookings */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name'           => ['required', 'string', 'min:2', 'max:120'],
            // Accepts +91 99912 30456, 9991230456, 099912-30456 …
            'mobile'         => ['required', 'string', 'regex:/^[+]?[0-9\s\-()]{7,20}$/'],
            'email'          => ['nullable', 'email', 'max:160'],
            'message'        => ['nullable', 'string', 'max:2000'],
            'lab_test_id'    => ['nullable', 'integer', 'exists:lab_tests,id'],
            'preferred_date' => ['nullable', 'string', 'max:60'],
            'source'         => ['nullable', 'in:' . implode(',', BookingRequest::SOURCES)],

            // Honeypot: a real user never fills this — bots fill everything.
            'website'        => ['prohibited'],
        ], [
            'mobile.regex'      => 'Please enter a valid mobile number.',
            'website.prohibited'=> 'Submission rejected.',
        ]);

        $booking = BookingRequest::create([
            ...$data,
            'source'     => $data['source'] ?? 'contact_page',
            'status'     => 'new',
            'ip_address' => $request->ip(),
            'user_agent' => substr((string) $request->userAgent(), 0, 500),
        ]);

        // Deliberately minimal response — the public site has no business
        // reading back internal fields like IP, status or handler.
        return $this->created([
            'reference' => $booking->reference,
        ], 'Thank you! Your booking request has been received. We will contact you shortly.');
    }
}
