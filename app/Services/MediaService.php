<?php

namespace App\Services;

use App\Models\CmsArticle;
use App\Models\CmsBanner;
use App\Models\CmsMedia;
use App\Models\CmsPage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Media library storage with guardrails:
 * - generated filenames (no path traversal),
 * - MIME + size validation,
 * - optional GD downscale for large images,
 * - safe-delete refuses files referenced by published content or brand.
 */
class MediaService
{
    public const MAX_SIZE_KB = 5120;

    /**
     * MIME yang diizinkan + ekstensi aman masing-masing (satu sumber).
     * NOTE: SVG sengaja dikecualikan — file SVG dapat membawa JavaScript
     * (stored XSS) dan disajikan langsung dari /storage. Gunakan PNG/WebP.
     * Logo SVG tetap didukung via BrandService + SvgSanitizer.
     */

    public const MAX_DIMENSION = 1920;

    /**
     * Ekstensi aman dari MIME hasil sniffing server-side (finfo).
     * Ekstensi klien (`getClientOriginalExtension`) TIDAK PERNAH dipakai:
     * `evil.php` berisi JPEG tetap tersimpan sebagai `.jpg`, sehingga file
     * executable tak bisa mendarat di disk public via upload.
     */
    public const MIME_EXTENSIONS = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/gif' => 'gif',
        'image/webp' => 'webp',
        'application/pdf' => 'pdf',
        'application/msword' => 'doc',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',
        'application/vnd.ms-excel' => 'xls',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => 'xlsx',
    ];

    public static function store(UploadedFile $file, string $folder = 'general', ?int $userId = null, ?string $alt = null): CmsMedia
    {
        $folder = preg_replace('/[^a-z0-9\-_]/i', '', $folder) ?: 'general';
        $mime = (string) $file->getMimeType();
        abort_unless(isset(self::MIME_EXTENSIONS[$mime]), 422, 'Tipe file tidak diizinkan.');
        abort_if($file->getSize() > self::MAX_SIZE_KB * 1024, 422, 'Ukuran file maksimal 5 MB.');

        // Kuota storage SaaS (402 bila penuh); instalasi tunggal lolos.
        if ($tenant = \App\Support\Saas\TenantContext::get()) {
            app(\App\Services\Saas\EntitlementService::class)->assertStorageAllowed($tenant, (int) $file->getSize());
        }

        $ext = self::MIME_EXTENSIONS[$mime];
        $name = date('Ymd-His').'-'.Str::random(8).'.'.$ext;
        // Isolasi storage antar tenant: file tenant ber-prefix t/{slug}/.
        // Instalasi tunggal/central tanpa prefix (kompatibel mundur).
        $slug = \App\Support\Saas\TenantContext::get()?->slug;
        $base = ($slug && \App\Services\Saas\TenantProvisioner::validSlug($slug))
            ? "t/{$slug}/cms/{$folder}"
            : "cms/{$folder}";
        $path = "{$base}/{$name}";

        return DB::transaction(function () use ($file, $folder, $userId, $alt, $name, $base) {
            $stored = Storage::disk('public')->putFileAs($base, $file, $name);
            $width = $height = null;

            if (str_starts_with((string) $file->getMimeType(), 'image/') && $file->getMimeType() !== 'image/svg+xml') {
                [$width, $height] = self::maybeDownscale($stored);
            }

            return CmsMedia::create([
                'filename' => $file->getClientOriginalName(),
                'path' => $stored,
                'disk' => 'public',
                'mime' => $file->getMimeType(),
                'size' => Storage::disk('public')->size($stored),
                'width' => $width,
                'height' => $height,
                'folder' => $folder,
                'alt' => $alt,
                'uploaded_by' => $userId,
            ]);
        });
    }

    /**
     * Downscale oversized raster images in place. Returns [width, height].
     * Silently skips when GD is unavailable.
     */
    protected static function maybeDownscale(string $path): array
    {
        $full = Storage::disk('public')->path($path);
        $info = @getimagesize($full);
        if ($info === false) {
            return [null, null];
        }
        [$width, $height, $type] = $info;
        if (max($width, $height) <= self::MAX_DIMENSION || ! extension_loaded('gd')) {
            return [$width, $height];
        }

        $src = match ($type) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($full),
            IMAGETYPE_PNG => @imagecreatefrompng($full),
            IMAGETYPE_GIF => @imagecreatefromgif($full),
            IMAGETYPE_WEBP => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($full) : false,
            default => false,
        };
        if ($src === false) {
            return [$width, $height];
        }

        $ratio = self::MAX_DIMENSION / max($width, $height);
        $newW = (int) round($width * $ratio);
        $newH = (int) round($height * $ratio);
        $dst = imagecreatetruecolor($newW, $newH);

        if (in_array($type, [IMAGETYPE_PNG, IMAGETYPE_GIF, IMAGETYPE_WEBP], true)) {
            imagealphablending($dst, false);
            imagesavealpha($dst, true);
        }
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $newW, $newH, $width, $height);

        match ($type) {
            IMAGETYPE_JPEG => imagejpeg($dst, $full, 85),
            IMAGETYPE_PNG => imagepng($dst, $full, 6),
            IMAGETYPE_GIF => imagegif($dst, $full),
            IMAGETYPE_WEBP => function_exists('imagewebp') ? imagewebp($dst, $full, 85) : null,
            default => null,
        };
        imagedestroy($src);
        imagedestroy($dst);
        clearstatcache(true, $full);

        return [$newW, $newH];
    }

    /** Where a media path is referenced by published content or brand. */
    public static function references(string $path): array
    {
        $refs = [];
        if (CmsPage::published()->where('content', 'like', '%'.$path.'%')->exists()) {
            $refs[] = 'Halaman CMS (published)';
        }
        if (CmsArticle::published()->where('content', 'like', '%'.$path.'%')->exists()) {
            $refs[] = 'Artikel CMS (published)';
        }
        if (CmsArticle::where('cover', $path)->exists()) {
            $refs[] = 'Cover artikel CMS';
        }
        if (CmsBanner::where('image', $path)->exists()) {
            $refs[] = 'Banner CMS';
        }
        if (CmsPage::where('og_image', $path)->exists()) {
            $refs[] = 'OG image halaman CMS';
        }
        if (CmsArticle::where('og_image', $path)->exists()) {
            $refs[] = 'OG image artikel CMS';
        }
        foreach (['primary_logo', 'secondary_logo', 'favicon'] as $key) {
            if (BrandService::get($key) === $path) {
                $refs[] = "Identitas brand ({$key})";
            }
        }

        return $refs;
    }

    public static function delete(CmsMedia $media): void
    {
        $refs = self::references($media->path);
        if ($refs !== []) {
            throw ValidationException::withMessages([
                'file' => 'File dipakai oleh: '.implode(', ', $refs).'.',
            ]);
        }

        DB::transaction(function () use ($media) {
            Storage::disk($media->disk)->delete($media->path);
            $media->delete();
        });
    }
}
