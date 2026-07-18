<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ActivityLogController extends Controller
{
    /** GET /api/admin/activity */
    public function index(Request $request): JsonResponse
    {
        $logs = ActivityLog::with('user:id,name,role')
            ->when($request->filled('action'), fn ($q) =>
                $q->where('action', $request->query('action')))
            ->when($request->filled('user_id'), fn ($q) =>
                $q->where('user_id', $request->integer('user_id')))
            ->latest()
            ->paginate((int) $request->query('per_page', 25))
            ->withQueryString();

        $logs->getCollection()->transform(fn ($log) => [
            'id'          => $log->id,
            'action'      => $log->action,
            'description' => $log->description,
            'subject'     => $log->subject_label,
            'subjectId'   => $log->subject_id,
            'properties'  => $log->properties,
            'user'        => $log->user?->name ?? 'System',
            'ipAddress'   => $log->ip_address,
            'createdAt'   => $log->created_at->toIso8601String(),
        ]);

        return $this->success($logs->items(), 'Activity retrieved.', 200, [
            'current_page' => $logs->currentPage(),
            'per_page'     => $logs->perPage(),
            'total'        => $logs->total(),
            'last_page'    => $logs->lastPage(),
        ]);
    }
}
