<?php

namespace App\Services;

use App\Models\Attachment;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Drivers\Gd\Driver as GdDriver;
use Intervention\Image\Drivers\Imagick\Driver as ImagickDriver;
use Intervention\Image\Encoders\JpegEncoder;
use Intervention\Image\ImageManager;

/**
 * Simpan foto: resize ke lebar maks 800px, simpan JPEG, file asli dibuang.
 * Imagick dipakai bila tersedia (wajib untuk foto HEIC dari iPhone), selain itu GD.
 */
class PhotoService
{
    public const WIDTH = 800;

    /**
     * Resize foto lalu simpan sebagai JPEG di disk public. File asli tidak disimpan.
     *
     * @return array{path: string, size: int}
     */
    public static function storeResized(UploadedFile $file, string $folder): array
    {
        $driver = extension_loaded('imagick') ? ImagickDriver::class : GdDriver::class;
        $image = ImageManager::usingDriver($driver)->decodePath($file->getRealPath());
        $image->scaleDown(width: self::WIDTH);
        $encoded = (string) $image->encode(new JpegEncoder(quality: 80));

        $path = $folder.'/'.now()->format('Y/m').'/'.Str::uuid().'.jpg';
        Storage::disk('public')->put($path, $encoded);

        return ['path' => $path, 'size' => strlen($encoded)];
    }

    public static function store(Model $owner, UploadedFile $file, ?int $userId): Attachment
    {
        $saved = self::storeResized($file, Str::snake(class_basename($owner)));

        return $owner->attachments()->create([
            'path' => $saved['path'],
            'original_name' => Str::limit($file->getClientOriginalName(), 200, ''),
            'size' => $saved['size'],
            'uploaded_by' => $userId,
        ]);
    }

    /** @param  UploadedFile[]|null  $files */
    public static function storeMany(Model $owner, ?array $files, ?int $userId): int
    {
        $n = 0;
        foreach ($files ?? [] as $file) {
            if ($file instanceof UploadedFile && $file->isValid()) {
                self::store($owner, $file, $userId);
                $n++;
            }
        }

        return $n;
    }

    /**
     * Samakan lampiran dokumen dengan daftar path dari form upload.
     * Path baru dibuat lampirannya, lampiran yang dihapus dari form ikut dihapus (beserta filenya).
     *
     * @param  array<int, string>  $paths
     * @return array{added: int, removed: int}
     */
    public static function sync(Model $owner, array $paths, ?int $userId): array
    {
        $paths = array_values(array_filter($paths, 'is_string'));
        $existing = $owner->attachments()->get();
        $removed = 0;
        foreach ($existing as $attachment) {
            if (! in_array($attachment->path, $paths, true)) {
                $attachment->delete();
                $removed++;
            }
        }
        $known = $existing->pluck('path')->all();
        $added = 0;
        foreach ($paths as $path) {
            if (! in_array($path, $known, true) && Storage::disk('public')->exists($path)) {
                $owner->attachments()->create([
                    'path' => $path,
                    'original_name' => basename($path),
                    'size' => Storage::disk('public')->size($path),
                    'uploaded_by' => $userId,
                ]);
                $added++;
            }
        }

        return ['added' => $added, 'removed' => $removed];
    }
}
