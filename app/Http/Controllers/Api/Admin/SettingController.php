<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Services\CacheService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SettingController extends Controller
{
    /** GET /api/admin/settings — grouped for a tabbed settings screen. */
    public function index(): JsonResponse
    {
        $settings = Setting::orderBy('group')
            ->orderBy('sort_order')
            ->get()
            ->groupBy('group')
            ->map(fn ($group) => $group->map(fn (Setting $s) => [
                'id'    => $s->id,
                'key'   => $s->key,
                'value' => $s->typed_value,
                'type'  => $s->type,
                'label' => $s->label,
                'hint'  => $s->hint,
            ])->values());

        return $this->success($settings, 'Settings retrieved.');
    }

    /**
     * PUT /api/admin/settings
     * Body: { "settings": { "site_phone": "+91...", "popup_enabled": true } }
     * All-or-nothing: if one key is bad, none of them are written.
     */
    public function update(Request $request): JsonResponse
    {
        $request->validate([
            'settings'   => ['required', 'array', 'min:1'],
            'settings.*' => ['nullable'],
        ]);

        $incoming = $request->input('settings');

        // Only keys that already exist may be written — the settings schema
        // is defined by the seeder, not by whatever the client sends.
        $known = Setting::whereIn('key', array_keys($incoming))->get()->keyBy('key');

        $unknown = array_diff(array_keys($incoming), $known->keys()->all());
        if ($unknown !== []) {
            return $this->error(
                'Unknown setting key(s): ' . implode(', ', $unknown),
                422
            );
        }

        DB::transaction(function () use ($incoming, $known) {
            foreach ($incoming as $key => $value) {
                /** @var Setting $setting */
                $setting = $known[$key];

                $setting->value = match ($setting->type) {
                    'boolean' => $value ? '1' : '0',
                    'json'    => json_encode($value),
                    default   => is_scalar($value) || $value === null ? (string) $value : json_encode($value),
                };

                $setting->save();
            }
        });

        CacheService::flushPublic();

        return $this->success(null, 'Settings saved successfully.');
    }
}
