<?php

namespace App\Services;

use App\Models\Media;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Single owner of every file that enters the system.
 * Controllers never touch Storage directly — they go through here.
 */
class MediaService
{
    private const DISK = 'public';

    /** Hard allow-list. Anything not on it is rejected before it hits disk. */
    private const ALLOWED_MIMES = [
        'image/jpeg', 'image/png', 'image/webp', 'image/gif', 'image/svg+xml',
    ];

    public function upload(UploadedFile $file, string $collection = 'general', ?string $altText = null): Media
    {
        $this->guard($file);

        $extension = strtolower($file->getClientOriginalExtension() ?: $file->guessExtension());

        // Never reuse the client filename — it's attacker-controlled.
        $filename = Str::uuid()->toString() . '.' . $extension;
        $directory = 'media/' . now()->format('Y/m');
        $path = $file->storeAs($directory, $filename, self::DISK);

        [$width, $height] = $this->dimensions($file);

        return Media::create([
            'disk'          => self::DISK,
            'path'          => $path,
            'original_name' => $this->sanitizeName($file->getClientOriginalName()),
            'mime_type'     => $file->getMimeType(),
            'extension'     => $extension,
            'size'          => $file->getSize(),
            'width'         => $width,
            'height'        => $height,
            'alt_text'      => $altText,
            'collection'    => $collection,
            'uploaded_by'   => Auth::id(),
        ]);
    }

    /**
     * Replace the file behind an existing Media row, keeping the same ID.
     * Everything already pointing at this media keeps working — no dangling FKs.
     */
    public function replace(Media $media, UploadedFile $file): Media
    {
        $this->guard($file);

        $oldPath = $media->path;
        $extension = strtolower($file->getClientOriginalExtension() ?: $file->guessExtension());
        $filename = Str::uuid()->toString() . '.' . $extension;
        $directory = 'media/' . now()->format('Y/m');
        $newPath = $file->storeAs($directory, $filename, self::DISK);

        [$width, $height] = $this->dimensions($file);

        $media->update([
            'path'          => $newPath,
            'original_name' => $this->sanitizeName($file->getClientOriginalName()),
            'mime_type'     => $file->getMimeType(),
            'extension'     => $extension,
            'size'          => $file->getSize(),
            'width'         => $width,
            'height'        => $height,
        ]);

        // Only bin the old file once the new row is safely committed.
        Storage::disk(self::DISK)->delete($oldPath);

        return $media->fresh();
    }

    public function delete(Media $media): void
    {
        // The model's deleting hook removes the physical file.
        $media->delete();
    }

    private function guard(UploadedFile $file): void
    {
        if (! in_array($file->getMimeType(), self::ALLOWED_MIMES, true)) {
            abort(422, 'Unsupported file type. Allowed: JPG, PNG, WEBP, GIF, SVG.');
        }

        if ($file->getSize() > 5 * 1024 * 1024) {
            abort(422, 'File exceeds the 5 MB limit.');
        }
    }

    private function dimensions(UploadedFile $file): array
    {
        // SVGs have no raster dimensions; getimagesize returns false there.
        $info = @getimagesize($file->getRealPath());

        return $info ? [$info[0], $info[1]] : [null, null];
    }

    private function sanitizeName(string $name): string
    {
        return Str::limit(preg_replace('/[^\w\-. ]/', '', $name), 190, '');
    }
}
