<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/** Stores CMS uploads on the public disk and returns the path the site uses in `asset()`. */
class ImageStore
{
    public static function store(UploadedFile $file, string $dir): string
    {
        return 'storage/'.$file->store("uploads/{$dir}", 'public');
    }

    /** Deletes a previously uploaded file. Bundled images (img/…) are never touched. */
    public static function forget(?string $path): void
    {
        if ($path && str_starts_with($path, 'storage/uploads/')) {
            Storage::disk('public')->delete(substr($path, strlen('storage/')));
        }
    }

    /** Replace/remove helper used by the CMS forms. */
    public static function sync(?UploadedFile $upload, bool $remove, ?string $current, string $dir, ?string $fallback): ?string
    {
        if ($upload) {
            static::forget($current);

            return static::store($upload, $dir);
        }
        if ($remove) {
            static::forget($current);

            return $fallback;
        }

        return $current ?: $fallback;
    }
}
