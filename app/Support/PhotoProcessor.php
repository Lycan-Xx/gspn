<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Crops a profile photo to a centred square, resizes it to 400px and stores it privately as WebP
 * (JPEG if this PHP build has no WebP support). Re-encoding also strips EXIF data such as GPS.
 */
final class PhotoProcessor
{
    public const SIZE = 400;

    public static function store(UploadedFile $file, int $userId): string
    {
        $source = @imagecreatefromstring((string) file_get_contents($file->getRealPath()));
        if ($source === false) {
            throw new RuntimeException('That image could not be read.');
        }

        $width = imagesx($source);
        $height = imagesy($source);
        $side = min($width, $height);

        $square = imagecreatetruecolor(self::SIZE, self::SIZE);
        imagecopyresampled(
            $square, $source,
            0, 0, intdiv($width - $side, 2), intdiv($height - $side, 2),
            self::SIZE, self::SIZE, $side, $side,
        );

        ob_start();
        $useWebp = function_exists('imagewebp');
        $useWebp ? imagewebp($square, null, 82) : imagejpeg($square, null, 85);
        $binary = (string) ob_get_clean();

        imagedestroy($source);
        imagedestroy($square);

        $path = 'photos/'.$userId.'-'.Str::random(16).($useWebp ? '.webp' : '.jpg');
        Storage::disk(config('gspn.files_disk'))->put($path, $binary);

        return $path;
    }

    public static function delete(?string $path): void
    {
        if ($path) {
            Storage::disk(config('gspn.files_disk'))->delete($path);
        }
    }
}
