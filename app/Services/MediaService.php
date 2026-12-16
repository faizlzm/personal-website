<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\{MediaAsset, User};
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\{DB, Log, Validator};
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

final class MediaService
{
    private const MAX_IMAGE_PIXELS = 25_000_000;
    private const MAX_IMAGE_SIDE = 8000;
    private const MEMORY_RESERVE = 48 * 1024 * 1024;
    public function __construct(private PrivateMediaFiles $files, private MediaVisibilityService $visibility, private PortfolioWriteLock $lock, private AuditService $audit, private PortfolioCacheService $cache) {}

    public function upload(User $actor, UploadedFile $file, ?string $alt = null): MediaAsset
    {
        AdminGuard::authorize($actor);
        if (DB::transactionLevel() !== 0) throw new \LogicException('Upload must run outside an existing transaction.');
        Validator::validate(['file' => $file, 'alt' => $alt], ['file' => 'required|file|max:10240|mimes:jpg,jpeg,png,webp,pdf|extensions:jpg,jpeg,png,webp,pdf', 'alt' => 'nullable|string|max:255']);
        $mime = $file->getMimeType();
        $ext = strtolower($file->getClientOriginalExtension());
        $expected = ['jpg'=>'image/jpeg','jpeg'=>'image/jpeg','png'=>'image/png','webp'=>'image/webp','pdf'=>'application/pdf'];
        if (($expected[$ext] ?? null) !== $mime) $this->invalid('File type and extension do not match.');
        $uuid = (string) Str::uuid();
        $dir = 'media/'.$uuid;
        $disk = $this->files->disk();
        $width = $height = $thumb = null;
        $original = Str::limit(basename(str_replace('\\', '/', $file->getClientOriginalName())), 250, '');
        try {
            if ($mime === 'application/pdf') {
                $path = $dir.'/original.pdf';
                $handle = fopen($file->getRealPath(), 'rb');
                if ($handle === false) $this->invalid('Unable to read PDF.');
                try {
                    if (fread($handle, 5) !== '%PDF-') $this->invalid('Invalid PDF header.');
                    rewind($handle);
                    if (!$disk->put($path, $handle)) throw new \RuntimeException('Unable to store PDF.');
                } finally { fclose($handle); }
            } else {
                if ($file->getSize() > 5 * 1024 * 1024) $this->invalid('Images must be at most 5 MB.');
                if (!extension_loaded('gd') || !function_exists('imagewebp')) $this->invalid('GD with WebP support is required.');
                $info = @getimagesize($file->getRealPath());

                if (!$info || ($info['mime'] ?? '') !== $mime) {
                    $this->invalid('Invalid image data or image format.');
                }

                $sourceWidth = (int) $info[0];
                $sourceHeight = (int) $info[1];

                if ($sourceWidth < 1 || $sourceHeight < 1) {
                    $this->invalid('Image dimensions must be greater than zero.');
                }

                $pixels = $sourceWidth * $sourceHeight;

                if (
                    $pixels > self::MAX_IMAGE_PIXELS ||
                    max($sourceWidth, $sourceHeight) > self::MAX_IMAGE_SIDE
                ) {
                    $this->invalid(sprintf(
                        'Image dimensions are too large (%d x %d px). Maximum: 25 megapixels and 8000 px on the longest side.',
                        $sourceWidth,
                        $sourceHeight
                    ));
                }

                $this->ensureImageMemoryAvailable(
                    $sourceWidth,
                    $sourceHeight,
                    (int) $file->getSize()
                );
                $image = @imagecreatefromstring(file_get_contents($file->getRealPath()));
                if (!$image) $this->invalid('Image could not be decoded.');
                // Re-encode pixel data; never store uploaded executable content/metadata as image.
                try {
                    [$width, $height, $data] = $this->webp($image, 1920);
                    [, , $preview] = $this->webp($image, 480);
                } finally { imagedestroy($image); }
                $mime = 'image/webp'; $path = $dir.'/original.webp'; $thumb = $dir.'/thumb.webp';
                if (!$disk->put($path, $data) || !$disk->put($thumb, $preview)) throw new \RuntimeException('Unable to store image.');
            }
            return $this->lock->run(function () use ($actor,$uuid,$path,$original,$mime,$disk,$width,$height,$thumb,$alt) {
                AdminGuard::authorize($actor);
                $asset = MediaAsset::create(['uuid'=>$uuid,'uploaded_by'=>$actor->getKey(),'disk'=>'local','path'=>$path,'original_name'=>$original,'mime_type'=>$mime,'size_bytes'=>$disk->size($path),'width'=>$width,'height'=>$height,'thumbnail_path'=>$thumb,'alt_text'=>$alt]);
                $this->audit->record($actor, 'upload', $asset);
                return $asset;
            });
        } catch (Throwable $e) {
            // If DB outcome is uncertain, preserve files rather than delete a committed asset.
            try { if (!MediaAsset::where('uuid',$uuid)->exists() && !$disk->deleteDirectory($dir)) Log::warning('Portfolio upload cleanup required.', ['uuid'=>$uuid]); }
            catch (Throwable) { Log::warning('Portfolio upload cleanup required.', ['uuid'=>$uuid]); }
            throw $e;
        }
    }

    private function ensureImageMemoryAvailable(
    int $width,
    int $height,
    int $fileSize
    ): void {
        $rawLimit = ini_get('memory_limit');

        if ($rawLimit === false) {
            $this->invalid('Unable to determine image processing memory limit.');
        }

        $memoryLimit = ini_parse_quantity($rawLimit);

        // A hard pixel limit still applies when PHP memory is unlimited.
        if ($memoryLimit === -1) {
            return;
        }

        // Conservative estimate for decoding, resampling,
        // encoding buffers and application overhead.
        $estimatedRequired =
            ($width * $height * 8)
            + ($fileSize * 2)
            + self::MEMORY_RESERVE;

        $availableMemory =
            $memoryLimit - memory_get_usage(true);

        if ($estimatedRequired > $availableMemory) {
            $this->invalid(
                'This image requires more processing memory than is available. '
                . 'Please upload an image with a lower resolution.'
            );
        }
    }

    private function webp(\GdImage $image, int $max): array
    {
        $ratio = min(1, $max / max(imagesx($image), imagesy($image)));
        $w = max(1, (int) round(imagesx($image)*$ratio)); $h = max(1, (int) round(imagesy($image)*$ratio));
        $canvas = imagecreatetruecolor($w,$h);
        if (!$canvas) $this->invalid('Image allocation failed.');
        imagealphablending($canvas,false); imagesavealpha($canvas,true);
        imagefill($canvas,0,0,imagecolorallocatealpha($canvas,0,0,0,127));
        imagecopyresampled($canvas,$image,0,0,0,0,$w,$h,imagesx($image),imagesy($image));
        ob_start();
        try { $ok = imagewebp($canvas,null,82); $bytes = ob_get_contents(); }
        finally { ob_end_clean(); imagedestroy($canvas); }
        if (!$ok || !$bytes || !str_starts_with($bytes,'RIFF')) $this->invalid('WebP encoding failed.');
        return [$w,$h,$bytes];
    }

    public function delete(User $actor, MediaAsset $asset): void
    {
        AdminGuard::authorize($actor);
        $this->lock->run(function () use ($actor,$asset) {
            AdminGuard::authorize($actor);
            $asset = MediaAsset::query()->lockForUpdate()->findOrFail($asset->getKey());
            if ($this->visibility->isReferenced($asset)) $this->invalid('Media is still referenced by content.');
            if (!$this->files->validPath($asset) || ($asset->thumbnail_path && !$this->files->validPath($asset,true))) $this->invalid('Invalid stored media path.');
            $this->audit->record($actor,'delete_media',$asset);
            $asset->delete();
            $this->cache->invalidate();
            DB::afterCommit(function () use ($asset) {
                try {
                    if (!$this->files->disk()->deleteDirectory('media/'.$asset->uuid)) Log::warning('Portfolio media cleanup required.', ['uuid'=>$asset->uuid]);
                } catch (Throwable) { Log::warning('Portfolio media cleanup required.', ['uuid'=>$asset->uuid]); }
            });
        });
    }

    private function invalid(string $message): never { throw ValidationException::withMessages(['file'=>$message]); }
}
