<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Resources\GalleryImageResource;
use App\Models\GalleryImage;
use App\Services\CacheService;
use App\Services\MediaService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class GalleryController extends BaseCrudController
{
    protected string $model = GalleryImage::class;
    protected string $resource = GalleryImageResource::class;
    protected array $searchable = ['alt_text', 'caption'];
    protected array $sortable = ['id', 'sort_order', 'created_at'];
    protected array $with = ['media'];

    public function __construct(private readonly MediaService $mediaService)
    {
    }

    protected function validationRules(Request $request, ?Model $model = null): array
    {
        return [
            'alt_text'   => ['required', 'string', 'max:255'],
            'caption'    => ['nullable', 'string', 'max:255'],
            'media_id'   => ['nullable', 'integer', 'exists:media,id'],
            'image_url'  => ['nullable', 'url', 'max:500'],
            'is_active'  => ['sometimes', 'boolean'],
            'sort_order' => ['sometimes', 'integer', 'min:0'],
        ];
    }

    /**
     * POST /api/admin/gallery/bulk-upload
     * Drag a folder of lab photos in; each becomes a gallery row.
     */
    public function bulkUpload(Request $request): JsonResponse
    {
        $request->validate([
            'images'   => ['required', 'array', 'min:1', 'max:20'],
            'images.*' => ['required', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:5120'],
        ]);

        $created = [];

        foreach ($request->file('images') as $file) {
            $media = $this->mediaService->upload($file, 'gallery');

            $created[] = GalleryImage::create([
                'media_id'  => $media->id,
                'alt_text'  => pathinfo($media->original_name, PATHINFO_FILENAME),
                'is_active' => true,
            ]);
        }

        CacheService::flushPublic();

        return $this->created(
            GalleryImageResource::collection(collect($created)->load('media')),
            count($created) . ' image(s) uploaded.'
        );
    }
}
