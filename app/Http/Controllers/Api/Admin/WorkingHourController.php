<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\WorkingHourResource;
use App\Models\WorkingHour;
use App\Services\CacheService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * There are exactly seven days. Rows are seeded, never created or deleted —
 * the admin only edits the hours or flips a day to "closed".
 */
class WorkingHourController extends Controller
{
    /** GET /api/admin/working-hours */
    public function index(): JsonResponse
    {
        return $this->success(
            WorkingHourResource::collection(WorkingHour::ordered()->get()),
            'Working hours retrieved.'
        );
    }

    /** PUT /api/admin/working-hours/{id} */
    public function update(Request $request, int $id): JsonResponse
    {
        $hour = WorkingHour::findOrFail($id);

        $data = $request->validate([
            'hours'     => ['required_if:is_closed,false,0', 'nullable', 'string', 'max:60'],
            'is_closed' => ['sometimes', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $hour->update($data);
        CacheService::flushPublic();

        return $this->success(new WorkingHourResource($hour->fresh()), 'Working hours updated.');
    }

    /**
     * PUT /api/admin/working-hours
     * Bulk save all seven rows in one shot — that's how the admin UI edits them.
     */
    public function bulkUpdate(Request $request): JsonResponse
    {
        $data = $request->validate([
            'hours'             => ['required', 'array', 'min:1', 'max:7'],
            'hours.*.id'        => ['required', 'integer', 'exists:working_hours,id'],
            'hours.*.hours'     => ['nullable', 'string', 'max:60'],
            'hours.*.is_closed' => ['sometimes', 'boolean'],
            'hours.*.is_active' => ['sometimes', 'boolean'],
        ]);

        DB::transaction(function () use ($data) {
            foreach ($data['hours'] as $row) {
                WorkingHour::whereKey($row['id'])->update([
                    'hours'     => $row['hours'] ?? '',
                    'is_closed' => $row['is_closed'] ?? false,
                    'is_active' => $row['is_active'] ?? true,
                ]);
            }
        });

        CacheService::flushPublic();

        return $this->success(
            WorkingHourResource::collection(WorkingHour::ordered()->get()),
            'Working hours saved.'
        );
    }
}
