<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\BookingRequestResource;
use App\Models\BookingRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BookingRequestController extends Controller
{
    /**
     * GET /api/admin/bookings
     * ?search= &status= &source= &from= &to= &sort_by= &sort_dir= &per_page=
     */
    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'search'   => ['nullable', 'string', 'max:150'],
            'status'   => ['nullable', 'in:' . implode(',', BookingRequest::STATUSES)],
            'source'   => ['nullable', 'in:' . implode(',', BookingRequest::SOURCES)],
            'from'     => ['nullable', 'date'],
            'to'       => ['nullable', 'date', 'after_or_equal:from'],
            'sort_by'  => ['nullable', 'in:created_at,name,status,reference'],
            'sort_dir' => ['nullable', 'in:asc,desc'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
            'trashed'  => ['nullable', 'boolean'],
        ]);

        $bookings = BookingRequest::with(['labTest:id,title', 'handler:id,name'])
            ->when($request->boolean('trashed'), fn ($q) => $q->onlyTrashed())
            ->search($request->query('search'))
            ->status($request->query('status'))
            ->source($request->query('source'))
            ->between($request->query('from'), $request->query('to'))
            ->orderBy(
                $request->query('sort_by', 'created_at'),
                $request->query('sort_dir', 'desc')
            )
            ->paginate((int) $request->query('per_page', 15))
            ->withQueryString();

        return $this->paginated($bookings, BookingRequestResource::class, 'Bookings retrieved.');
    }

    /** GET /api/admin/bookings/{id} */
    public function show(int $id): JsonResponse
    {
        $booking = BookingRequest::with(['labTest:id,title', 'handler:id,name'])
            ->withTrashed()
            ->findOrFail($id);

        return $this->success(new BookingRequestResource($booking), 'Booking retrieved.');
    }

    /** PATCH /api/admin/bookings/{id}/status */
    public function updateStatus(Request $request, int $id): JsonResponse
    {
        $booking = BookingRequest::findOrFail($id);

        $data = $request->validate([
            'status'      => ['required', 'in:' . implode(',', BookingRequest::STATUSES)],
            'admin_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $booking->update([
            'status'      => $data['status'],
            'admin_notes' => $data['admin_notes'] ?? $booking->admin_notes,
            // Stamp who picked it up the moment it leaves "new".
            'handled_by'  => $data['status'] !== 'new' ? Auth::id() : null,
            'handled_at'  => $data['status'] !== 'new' ? now() : null,
        ]);

        return $this->success(
            new BookingRequestResource($booking->fresh(['labTest', 'handler'])),
            'Booking status updated.'
        );
    }

    /** PUT /api/admin/bookings/{id}/notes */
    public function updateNotes(Request $request, int $id): JsonResponse
    {
        $booking = BookingRequest::findOrFail($id);

        $data = $request->validate([
            'admin_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $booking->update($data);

        return $this->success(
            new BookingRequestResource($booking->fresh(['labTest', 'handler'])),
            'Notes saved.'
        );
    }

    /** DELETE /api/admin/bookings/{id} */
    public function destroy(int $id): JsonResponse
    {
        BookingRequest::findOrFail($id)->delete();

        return $this->success(null, 'Booking deleted.');
    }

    /** POST /api/admin/bookings/{id}/restore */
    public function restore(int $id): JsonResponse
    {
        $booking = BookingRequest::onlyTrashed()->findOrFail($id);
        $booking->restore();

        return $this->success(
            new BookingRequestResource($booking->fresh(['labTest', 'handler'])),
            'Booking restored.'
        );
    }

    /** POST /api/admin/bookings/bulk */
    public function bulk(Request $request): JsonResponse
    {
        $data = $request->validate([
            'action' => ['required', 'in:delete,mark_contacted,mark_completed,mark_cancelled'],
            'ids'    => ['required', 'array', 'min:1'],
            'ids.*'  => ['required', 'integer', 'exists:booking_requests,id'],
        ]);

        $query = BookingRequest::whereIn('id', $data['ids']);

        match ($data['action']) {
            'delete'          => $query->get()->each->delete(),
            'mark_contacted'  => $query->update([
                'status' => 'contacted', 'handled_by' => Auth::id(), 'handled_at' => now(),
            ]),
            'mark_completed'  => $query->update([
                'status' => 'completed', 'handled_by' => Auth::id(), 'handled_at' => now(),
            ]),
            'mark_cancelled'  => $query->update([
                'status' => 'cancelled', 'handled_by' => Auth::id(), 'handled_at' => now(),
            ]),
        };

        return $this->success(
            ['affected' => count($data['ids'])],
            count($data['ids']) . ' booking(s) updated.'
        );
    }

    /**
     * GET /api/admin/bookings/export
     * Streams CSV so a 50k-row export doesn't blow the memory limit.
     */
    public function export(Request $request): StreamedResponse
    {
        $request->validate([
            'status' => ['nullable', 'in:' . implode(',', BookingRequest::STATUSES)],
            'from'   => ['nullable', 'date'],
            'to'     => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        $filename = 'bookings-' . now()->format('Y-m-d-His') . '.csv';

        return response()->streamDownload(function () use ($request) {
            $handle = fopen('php://output', 'w');

            fputcsv($handle, [
                'Reference', 'Name', 'Mobile', 'Email', 'Test',
                'Message', 'Source', 'Status', 'Handled By', 'Submitted At',
            ]);

            BookingRequest::with(['labTest:id,title', 'handler:id,name'])
                ->status($request->query('status'))
                ->between($request->query('from'), $request->query('to'))
                ->orderByDesc('created_at')
                ->chunk(500, function ($rows) use ($handle) {
                    foreach ($rows as $b) {
                        fputcsv($handle, [
                            $b->reference,
                            $b->name,
                            // Leading apostrophe keeps Excel from mangling "+91..." into a formula.
                            "'" . $b->mobile,
                            $b->email,
                            $b->labTest?->title,
                            $b->message,
                            $b->source,
                            $b->status,
                            $b->handler?->name,
                            $b->created_at?->format('Y-m-d H:i'),
                        ]);
                    }
                });

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
