<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\MediaResource;
use App\Models\Media;
use App\Services\CacheService;
use App\Services\MediaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MediaController extends Controller
{
    public function __construct(private readonly MediaService $mediaService)
    {
    }

    /** GET /api/admin/media?collection=gallery&search=hero */
    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'collection' => ['nullable', 'string', 'max:60'],
            'search'     => ['nullable', 'string', 'max:150'],
            'per_page'   => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $media = Media::with('uploader:id,name')
            ->when($request->filled('collection'), fn ($q) =>
                $q->where('collection', $request->query('collection')))
            ->when($request->filled('search'), fn ($q) =>
                $q->where('original_name', 'like', '%' . $request->query('search') . '%')
                  ->orWhere('alt_text', 'like', '%' . $request->query('search') . '%'))
            ->latest()
            ->paginate((int) $request->query('per_page', 24))
            ->withQueryString();

        return $this->paginated($media, MediaResource::class, 'Media retrieved.');
    }

    /** POST /api/admin/media — single or multiple files. */
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'files'      => ['required', 'array', 'min:1', 'max:20'],
            'files.*'    => ['required', 'file', 'mimes:jpg,jpeg,png,webp,gif,svg', 'max:5120'],
            'collection' => ['nullable', 'string', 'max:60'],
            'alt_text'   => ['nullable', 'string', 'max:255'],
        ]);

        $collection = $request->input('collection', 'general');
        $uploaded = [];

        foreach ($request->file('files') as $file) {
            $uploaded[] = $this->mediaService->upload(
                $file,
                $collection,
                $request->input('alt_text')
            );
        }

        return $this->created(
            MediaResource::collection(collect($uploaded)),
            count($uploaded) . ' file(s) uploaded.'
        );
    }

    /** GET /api/admin/media/{id} */
    public function show(int $id): JsonResponse
    {
        $media = Media::with('uploader:id,name')->findOrFail($id);

        return $this->success(new MediaResource($media), 'Media retrieved.');
    }

    /**
     * POST /api/admin/media/{id}/replace
     * Swaps the file but keeps the ID, so nothing pointing at it breaks.
     */
    public function replace(Request $request, int $id): JsonResponse
    {
        $media = Media::findOrFail($id);

        $request->validate([
            'file' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,gif,svg', 'max:5120'],
        ]);

        $updated = $this->mediaService->replace($media, $request->file('file'));

        CacheService::flushPublic();

        return $this->success(new MediaResource($updated), 'File replaced successfully.');
    }

    /** PUT /api/admin/media/{id} — metadata only. */
    public function update(Request $request, int $id): JsonResponse
    {
        $media = Media::findOrFail($id);

        $data = $request->validate([
            'alt_text'   => ['nullable', 'string', 'max:255'],
            'collection' => ['nullable', 'string', 'max:60'],
        ]);

        $media->update($data);
        CacheService::flushPublic();

        return $this->success(new MediaResource($media->fresh()), 'Media updated.');
    }

    /**
     * DELETE /api/admin/media/{id}
     * Refuses if anything still references the file — deleting it would
     * leave broken images on the live site.
     */
    public function destroy(int $id): JsonResponse
    {
        $media = Media::findOrFail($id);

        $usage = $this->usageCount($media);

        if ($usage > 0) {
            return $this->error(
                "This image is still used in {$usage} place(s). Replace or detach it first.",
                422,
                ['usage' => $usage]
            );
        }

        $this->mediaService->delete($media);
        CacheService::flushPublic();

        return $this->success(null, 'Media deleted.');
    }

    /** GET /api/admin/media/{id}/usage — where is this image used? */
    public function usage(int $id): JsonResponse
    {
        $media = Media::findOrFail($id);

        return $this->success([
            'lab_tests'     => $media->id ? \App\Models\LabTest::where('media_id', $media->id)->pluck('title') : [],
            'specialties'   => \App\Models\Specialty::where('media_id', $media->id)->pluck('title'),
            'gallery'       => \App\Models\GalleryImage::where('media_id', $media->id)->pluck('alt_text'),
            'partners'      => \App\Models\Partner::where('media_id', $media->id)->pluck('name'),
            'sections'      => \App\Models\Section::where('media_id', $media->id)->pluck('label'),
            'section_items' => \App\Models\SectionItem::where('media_id', $media->id)->pluck('title'),
            'total'         => $this->usageCount($media),
        ], 'Usage retrieved.');
    }

    private function usageCount(Media $media): int
    {
        return \App\Models\LabTest::where('media_id', $media->id)->count()
            + \App\Models\Specialty::where('media_id', $media->id)->count()
            + \App\Models\GalleryImage::where('media_id', $media->id)->count()
            + \App\Models\Partner::where('media_id', $media->id)->count()
            + \App\Models\Section::where('media_id', $media->id)->count()
            + \App\Models\SectionItem::where('media_id', $media->id)->count();
    }
}
