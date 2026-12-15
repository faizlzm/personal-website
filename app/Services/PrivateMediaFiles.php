<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\MediaAsset;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

final class PrivateMediaFiles
{
    public const IMAGE_MIMES = ['image/jpeg', 'image/png', 'image/webp'];
    public const ALLOWED_MIMES = [...self::IMAGE_MIMES, 'application/pdf'];

    public function disk(): \Illuminate\Filesystem\FilesystemAdapter
    {
        $disk = Storage::disk('local');
        // Refuse a configured public disk or a local root outside storage/app/private.
        // Storage::fake uses a separate root under storage/framework/testing/disks.
        $root = str_replace('\\', '/', $disk->path(''));
        $expected = rtrim(str_replace('\\', '/', storage_path('app/private')), '/');
        $test = rtrim(str_replace('\\', '/', storage_path('framework/testing/disks/local')), '/');
        if (rtrim($root, '/') !== $expected && !(app()->environment('testing') && rtrim($root, '/') === $test)) {
            throw new \LogicException('The local media disk must use storage/app/private.');
        }
        return $disk;
    }

    public function validPath(MediaAsset $asset, bool $thumbnail = false): bool
    {
        if ($asset->disk !== 'local' || !Str::isUuid($asset->uuid) || !in_array($asset->mime_type, self::ALLOWED_MIMES, true)) return false;
        $prefix = 'media/'.$asset->uuid.'/';
        $extension = match ($asset->mime_type) {
            'image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'application/pdf' => 'pdf',
        };
        return $thumbnail
            ? in_array($asset->mime_type, self::IMAGE_MIMES, true) && $asset->thumbnail_path === $prefix.'thumb.webp'
            : $asset->path === $prefix.'original.'.$extension;
    }

    public function available(?MediaAsset $asset, array $mimes = self::ALLOWED_MIMES): bool
    {
        return $asset !== null && in_array($asset->mime_type, $mimes, true) && $this->validPath($asset)
            && $this->disk()->exists($asset->path);
    }
}
