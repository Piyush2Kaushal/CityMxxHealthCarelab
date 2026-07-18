<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\SubscriberResource;
use App\Models\NewsletterSubscriber;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SubscriberController extends Controller
{
    /** GET /api/admin/subscribers */
    public function index(Request $request): JsonResponse
    {
        $subs = NewsletterSubscriber::query()
            ->search($request->query('search'))
            ->when($request->filled('is_subscribed'), fn ($q) =>
                $q->where('is_subscribed', $request->boolean('is_subscribed')))
            ->latest()
            ->paginate((int) $request->query('per_page', 20))
            ->withQueryString();

        return $this->paginated($subs, SubscriberResource::class, 'Subscribers retrieved.');
    }

    /** PATCH /api/admin/subscribers/{id}/toggle */
    public function toggle(int $id): JsonResponse
    {
        $sub = NewsletterSubscriber::findOrFail($id);

        $sub->update([
            'is_subscribed'   => ! $sub->is_subscribed,
            'subscribed_at'   => ! $sub->is_subscribed ? now() : $sub->subscribed_at,
            'unsubscribed_at' => $sub->is_subscribed ? now() : null,
        ]);

        return $this->success(
            new SubscriberResource($sub->fresh()),
            $sub->is_subscribed ? 'Subscribed.' : 'Unsubscribed.'
        );
    }

    /** DELETE /api/admin/subscribers/{id} */
    public function destroy(int $id): JsonResponse
    {
        NewsletterSubscriber::findOrFail($id)->delete();

        return $this->success(null, 'Subscriber removed.');
    }

    /** GET /api/admin/subscribers/export */
    public function export(): StreamedResponse
    {
        $filename = 'subscribers-' . now()->format('Y-m-d') . '.csv';

        return response()->streamDownload(function () {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Email', 'Subscribed', 'Subscribed At']);

            NewsletterSubscriber::orderByDesc('created_at')
                ->chunk(500, function ($rows) use ($handle) {
                    foreach ($rows as $s) {
                        fputcsv($handle, [
                            $s->email,
                            $s->is_subscribed ? 'Yes' : 'No',
                            $s->subscribed_at?->format('Y-m-d H:i'),
                        ]);
                    }
                });

            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
