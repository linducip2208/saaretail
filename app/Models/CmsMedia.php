<?php

namespace App\Models;

use App\Services\MediaService;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class CmsMedia extends Model
{
    use HasFactory;

    protected static function booted(): void
    {
        // Safe-delete: tolak hapus bila masih dirujuk konten published/brand.
        static::deleting(function (CmsMedia $media) {
            $refs = MediaService::references($media->path);
            if ($refs !== []) {
                throw ValidationException::withMessages([
                    'file' => 'File dipakai oleh: '.implode(', ', $refs).'.',
                ]);
            }
        });

        static::deleted(function (CmsMedia $media) {
            Storage::disk($media->disk)->delete($media->path);
        });
    }

    protected $fillable = [
        'filename', 'path', 'disk', 'mime', 'size',
        'width', 'height', 'folder', 'alt', 'uploaded_by',
    ];

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function isImage(): bool
    {
        return str_starts_with((string) $this->mime, 'image/');
    }
}
