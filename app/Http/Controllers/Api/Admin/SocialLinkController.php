<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\SocialLink;
use App\Services\CacheService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SocialLinkController extends Controller
{
    public function index(): JsonResponse
    {
        return $this->success(
            SocialLink::ordered()->get(),
            'Social links retrieved.'
        );
    }

    public function store(Request $request): JsonResponse
    {
        $link = SocialLink::create($request->validate($this->rules()));
        CacheService::flushPublic();

        return $this->created($link, 'Social link created.');
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $link = SocialLink::findOrFail($id);
        $link->update($request->validate($this->rules()));

        CacheService::flushPublic();

        return $this->success($link->fresh(), 'Social link updated.');
    }

    public function destroy(int $id): JsonResponse
    {
        SocialLink::findOrFail($id)->delete();
        CacheService::flushPublic();

        return $this->success(null, 'Social link deleted.');
    }

    public function toggle(int $id): JsonResponse
    {
        $link = SocialLink::findOrFail($id);
        $active = $link->toggleActive();

        CacheService::flushPublic();

        return $this->success($link->fresh(), $active ? 'Enabled.' : 'Disabled.');
    }

    public function reorder(Request $request): JsonResponse
    {
        $data = $request->validate([
            'ids'   => ['required', 'array', 'min:1'],
            'ids.*' => ['required', 'integer', 'distinct', 'exists:social_links,id'],
        ]);

        SocialLink::applyOrder($data['ids']);
        CacheService::flushPublic();

        return $this->success(null, 'Social links reordered.');
    }

    private function rules(): array
    {
        return [
            'platform'  => ['required', 'string', 'max:40'],
            'icon'      => ['required', 'string', 'max:40'],
            'url'       => ['required', 'string', 'max:400'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
