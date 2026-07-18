<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\NewsletterSubscriber;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NewsletterController extends Controller
{
    /** POST /api/newsletter */
    public function subscribe(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email'   => ['required', 'email', 'max:190'],
            'website' => ['prohibited'],   // honeypot
        ]);

        $email = strtolower(trim($data['email']));
        $existing = NewsletterSubscriber::where('email', $email)->first();

        // Already on the list: don't leak that fact, don't error, don't duplicate.
        // Re-subscribe silently if they'd previously opted out.
        if ($existing) {
            if (! $existing->is_subscribed) {
                $existing->update([
                    'is_subscribed'   => true,
                    'subscribed_at'   => now(),
                    'unsubscribed_at' => null,
                ]);
            }

            return $this->success(null, 'You are subscribed. Thank you!');
        }

        NewsletterSubscriber::create([
            'email'         => $email,
            'is_subscribed' => true,
            'subscribed_at' => now(),
            'ip_address'    => $request->ip(),
        ]);

        return $this->created(null, 'Subscribed successfully. Thank you!');
    }

    /** POST /api/newsletter/unsubscribe */
    public function unsubscribe(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:190'],
        ]);

        NewsletterSubscriber::where('email', strtolower(trim($data['email'])))
            ->update([
                'is_subscribed'   => false,
                'unsubscribed_at' => now(),
            ]);

        return $this->success(null, 'You have been unsubscribed.');
    }
}
