<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\BookingRequestResource;
use App\Services\DashboardService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __construct(private readonly DashboardService $dashboard)
    {
    }

    /** GET /api/admin/dashboard?days=30 */
    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'days' => ['nullable', 'integer', 'min:7', 'max:365'],
        ]);

        $days = (int) $request->query('days', 30);

        return $this->success([
            'stats'             => $this->dashboard->stats(),
            'bookingsTimeline'  => $this->dashboard->bookingsTimeline($days),
            'bookingsByStatus'  => $this->dashboard->bookingsByStatus(),
            'bookingsBySource'  => $this->dashboard->bookingsBySource(),
            'topRequestedTests' => $this->dashboard->topRequestedTests(),
            'recentBookings'    => BookingRequestResource::collection(
                $this->dashboard->recentBookings()
            ),
            'recentActivity'    => $this->dashboard->recentActivity()->map(fn ($log) => [
                'id'          => $log->id,
                'action'      => $log->action,
                'description' => $log->description,
                'subject'     => $log->subject_label,
                'user'        => $log->user?->name ?? 'System',
                'createdAt'   => $log->created_at->toIso8601String(),
            ]),
        ], 'Dashboard data retrieved.');
    }
}
