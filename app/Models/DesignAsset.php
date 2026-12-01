<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

class DesignAsset extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'design_job_id',
        'uploaded_by',
        'deleted_by',
        'file_type',
        'file_path',
        'disk',
        'file_name',
        'share_token',
        'file_size',
    ];

    protected static function booted(): void
    {
        static::creating(function (DesignAsset $asset) {
            if (empty($asset->share_token)) {
                $asset->share_token = \Illuminate\Support\Str::random(32);
            }
        });

        // Only remove the physical file from storage when permanently deleted (forceDelete),
        // keeping soft-deleted assets safely recoverable in Trash.
        static::forceDeleted(function (DesignAsset $asset) {
            if (empty($asset->file_path)) {
                return;
            }

            $disksToCheck = array_unique(array_filter([
                $asset->disk ?: config('filesystems.archive_disk', 'public'),
                'public',
            ]));

            foreach ($disksToCheck as $disk) {
                try {
                    if ($disk === 'r2' && empty(config('filesystems.disks.r2.bucket'))) {
                        continue;
                    }
                    if (Storage::disk($disk)->exists($asset->file_path)) {
                        Storage::disk($disk)->delete($asset->file_path);
                    }
                } catch (\Throwable $e) {
                    \Illuminate\Support\Facades\Log::warning("Failed to delete physical file for asset {$asset->id} on disk {$disk}: " . $e->getMessage());
                }
            }
        });
    }

    public function ensureShareToken(): string
    {
        if (empty($this->share_token)) {
            $this->share_token = \Illuminate\Support\Str::random(32);
            $this->save();
        }
        return $this->share_token;
    }

    public function getShareUrlAttribute(): string
    {
        $token = $this->ensureShareToken();
        return route('vendor.share', $token);
    }

    protected function casts(): array
    {
        return [
            'file_size' => 'integer',
        ];
    }

    public function designJob(): BelongsTo
    {
        return $this->belongsTo(DesignJob::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function deletedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'deleted_by');
    }

    public function getFormattedSizeAttribute(): string
    {
        $bytes = $this->file_size;
        if ($bytes >= 1073741824) {
            return number_format($bytes / 1073741824, 2) . ' GB';
        }
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 2) . ' MB';
        }
        if ($bytes >= 1024) {
            return number_format($bytes / 1024, 2) . ' KB';
        }
        return $bytes . ' B';
    }

    public function getFileUrlAttribute(): string
    {
        $disk = $this->disk ?: config('filesystems.archive_disk', 'public');
        try {
            return Storage::disk($disk)->url($this->file_path);
        } catch (\Throwable $e) {
            return Storage::disk('public')->url($this->file_path);
        }
    }

    public function getIsImageAttribute(): bool
    {
        $ext = strtolower(pathinfo($this->file_name, PATHINFO_EXTENSION));
        return in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif', 'svg']);
    }

    public function getFileTypeBadgeAttribute(): string
    {
        return match ($this->file_type) {
            'final_print' => 'Cetak Final',
            'preview_proof' => 'Preview / Proofing',
            'brief_ref' => 'Referensi Brief',
            default => $this->file_type,
        };
    }
}
