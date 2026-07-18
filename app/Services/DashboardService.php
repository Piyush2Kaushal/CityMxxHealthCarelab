<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\BookingRequest;
use App\Models\Coupon;
use App\Models\GalleryImage;
use App\Models\LabTest;
use App\Models\Media;
use App\Models\NewsletterSubscriber;
use App\Models\TestCategory;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class DashboardService
{
    /** Headline counters for the top cards. */
    public function stats(): array
    {
        $today     = Carbon::today();
        $weekStart = Carbon::now()->startOfWeek();
        $monthAgo  = Carbon::now()->subDays(30);
        $prevMonth = Carbon::now()->subDays(60);

        $bookingsThisPeriod = BookingRequest::where('created_at', '>=', $monthAgo)->count();
        $bookingsPrevPeriod = BookingRequest::whereBetween('created_at', [$prevMonth, $monthAgo])->count();

        return [
            'bookings' => [
                'total'      => BookingRequest::count(),
                'new'        => BookingRequest::new()->count(),
                'today'      => BookingRequest::whereDate('created_at', $today)->count(),
                'this_week'  => BookingRequest::where('created_at', '>=', $weekStart)->count(),
                'trend_pct'  => $this->trend($bookingsThisPeriod, $bookingsPrevPeriod),
            ],
            'tests' => [
                'total'    => LabTest::count(),
                'active'   => LabTest::active()->count(),
                'popular'  => LabTest::popular()->count(),
                'inactive' => LabTest::inactive()->count(),
            ],
            'categories'  => TestCategory::count(),
            'subscribers' => [
                'total'  => NewsletterSubscriber::count(),
                'active' => NewsletterSubscriber::subscribed()->count(),
            ],
            'coupons' => [
                'total'      => Coupon::count(),
                'redeemable' => Coupon::redeemable()->count(),
            ],
            'gallery' => GalleryImage::count(),
            'media'   => [
                'count'      => Media::count(),
                'total_size' => (int) Media::sum('size'),
            ],
        ];
    }

    /** Bookings per day for the last N days — feeds the area chart. */
    public function bookingsTimeline(int $days = 30): array
    {
        $from = Carbon::today()->subDays($days - 1);

        $rows = BookingRequest::query()
            ->selectRaw('DATE(created_at) as day, COUNT(*) as total')
            ->where('created_at', '>=', $from)
            ->groupBy('day')
            ->pluck('total', 'day');

        // Fill the gaps so the chart never has holes in it.
        $series = [];
        for ($i = 0; $i < $days; $i++) {
            $date = $from->copy()->addDays($i)->toDateString();
            $series[] = [
                'date'  => $date,
                'count' => (int) ($rows[$date] ?? 0),
            ];
        }

        return $series;
    }

    /** Booking counts grouped by status — feeds the donut. */
    public function bookingsByStatus(): array
    {
        $counts = BookingRequest::query()
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        return collect(BookingRequest::STATUSES)
            ->map(fn ($status) => [
                'status' => $status,
                'count'  => (int) ($counts[$status] ?? 0),
            ])
            ->values()
            ->all();
    }

    public function bookingsBySource(): array
    {
        $counts = BookingRequest::query()
            ->select('source', DB::raw('COUNT(*) as total'))
            ->groupBy('source')
            ->pluck('total', 'source');

        return collect(BookingRequest::SOURCES)
            ->map(fn ($source) => [
                'source' => $source,
                'count'  => (int) ($counts[$source] ?? 0),
            ])
            ->values()
            ->all();
    }

    /** Which tests people actually book. */
    public function topRequestedTests(int $limit = 5): array
    {
        return LabTest::query()
            ->select('lab_tests.id', 'lab_tests.title', 'lab_tests.price')
            ->withCount('bookingRequests')
            ->having('booking_requests_count', '>', 0)
            ->orderByDesc('booking_requests_count')
            ->limit($limit)
            ->get()
            ->all();
    }

    public function recentBookings(int $limit = 8)
    {
        return BookingRequest::with('labTest:id,title')
            ->latest()
            ->limit($limit)
            ->get();
    }

    public function recentActivity(int $limit = 10)
    {
        return ActivityLog::with('user:id,name,role')
            ->latest()
            ->limit($limit)
            ->get();
    }

    private function trend(int $current, int $previous): float
    {
        if ($previous === 0) {
            return $current > 0 ? 100.0 : 0.0;
        }

        return round((($current - $previous) / $previous) * 100, 1);
    }
}
