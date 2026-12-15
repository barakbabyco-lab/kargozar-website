<?php

namespace App\Services\Accounting;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use RuntimeException;

class BrandingAssetProcessor
{
    private const CANVASES = [
        'logo' => [1200, 400],
        'stamp' => [600, 600],
        'signature' => [1000, 400],
    ];

    public function process(UploadedFile $file, string $kind, int $businessId): array
    {
        if (! isset(self::CANVASES[$kind])) {
            throw new RuntimeException('نوع فایل هویتی معتبر نیست.');
        }

        if (! extension_loaded('gd')) {
            throw new RuntimeException('پردازش تصویر روی سرور فعال نیست؛ افزونه GD باید نصب باشد.');
        }

        $bytes = file_get_contents($file->getRealPath());
        $image = $bytes === false ? false : @imagecreatefromstring($bytes);
        if (! $image) {
            throw new RuntimeException('خواندن تصویر بارگذاری‌شده ممکن نشد.');
        }

        try {
            $width = imagesx($image);
            $height = imagesy($image);
            if ($width < 1 || $height < 1 || $width * $height > 30000000) {
                throw new RuntimeException('ابعاد تصویر بیش از حد مجاز است.');
            }

            $max = 1400;
            if (max($width, $height) > $max) {
                $scale = $max / max($width, $height);
                $scaled = imagecreatetruecolor((int) round($width * $scale), (int) round($height * $scale));
                imagealphablending($scaled, false);
                imagesavealpha($scaled, true);
                $transparent = imagecolorallocatealpha($scaled, 0, 0, 0, 127);
                imagefill($scaled, 0, 0, $transparent);
                imagecopyresampled($scaled, $image, 0, 0, 0, 0, imagesx($scaled), imagesy($scaled), $width, $height);
                imagedestroy($image);
                $image = $scaled;
            }

            $this->removeUniformEdgeBackground($image);
            $image = $this->trimTransparentBounds($image);

            [$canvasWidth, $canvasHeight] = self::CANVASES[$kind];
            $canvas = imagecreatetruecolor($canvasWidth, $canvasHeight);
            imagealphablending($canvas, false);
            imagesavealpha($canvas, true);
            $transparent = imagecolorallocatealpha($canvas, 255, 255, 255, 127);
            imagefill($canvas, 0, 0, $transparent);

            $padding = (int) round(min($canvasWidth, $canvasHeight) * 0.06);
            $scale = min(
                ($canvasWidth - 2 * $padding) / max(1, imagesx($image)),
                ($canvasHeight - 2 * $padding) / max(1, imagesy($image))
            );
            $targetWidth = max(1, (int) round(imagesx($image) * $scale));
            $targetHeight = max(1, (int) round(imagesy($image) * $scale));
            $dstX = (int) floor(($canvasWidth - $targetWidth) / 2);
            $dstY = (int) floor(($canvasHeight - $targetHeight) / 2);
            imagealphablending($canvas, true);
            imagecopyresampled($canvas, $image, $dstX, $dstY, 0, 0, $targetWidth, $targetHeight, imagesx($image), imagesy($image));
            imagealphablending($canvas, false);

            $relativeDirectory = 'accounting-assets/'.$businessId;
            $filename = $kind.'-'.Str::uuid().'.png';
            $directory = $this->absolutePublicPath($relativeDirectory);
            File::ensureDirectoryExists($directory);
            $absolutePath = $directory.'/'.$filename;
            if (! imagepng($canvas, $absolutePath, 8)) {
                throw new RuntimeException('ذخیره نسخه آماده چاپ تصویر ناموفق بود.');
            }

            return [
                'path' => $relativeDirectory.'/'.$filename,
                'url' => url('/'.$relativeDirectory.'/'.$filename),
                'width' => $canvasWidth,
                'height' => $canvasHeight,
            ];
        } finally {
            if (isset($canvas) && $canvas) {
                imagedestroy($canvas);
            }
            if ($image) {
                imagedestroy($image);
            }
        }
    }

    public function absolutePublicPath(string $relativePath): string
    {
        $documentRoot = dirname(base_path());
        if (! is_file($documentRoot.'/manifest.webmanifest') && ! is_file($documentRoot.'/service-worker.js')) {
            $documentRoot = public_path();
        }

        return rtrim($documentRoot, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR.ltrim($relativePath, DIRECTORY_SEPARATOR);
    }

    private function removeUniformEdgeBackground(\GdImage $image): void
    {
        imagealphablending($image, false);
        imagesavealpha($image, true);
        $width = imagesx($image);
        $height = imagesy($image);
        if ($width < 3 || $height < 3) {
            return;
        }

        $corners = [
            $this->rgb(imagecolorat($image, 0, 0)),
            $this->rgb(imagecolorat($image, $width - 1, 0)),
            $this->rgb(imagecolorat($image, 0, $height - 1)),
            $this->rgb(imagecolorat($image, $width - 1, $height - 1)),
        ];
        $average = [0, 0, 0];
        foreach ($corners as $corner) {
            for ($channel = 0; $channel < 3; $channel++) {
                $average[$channel] += $corner[$channel] / 4;
            }
        }
        foreach ($corners as $corner) {
            if ($this->distance($corner, $average) > 42) {
                return;
            }
        }

        $queue = new \SplQueue();
        $transparent = imagecolorallocatealpha($image, 0, 0, 0, 127);
        $enqueue = function (int $x, int $y) use ($image, $average, $queue, $transparent, $width): void {
            $rgba = imagecolorat($image, $x, $y);
            $alpha = ($rgba >> 24) & 0x7F;
            if ($alpha >= 120 || $this->distance($this->rgb($rgba), $average) > 48) {
                return;
            }
            imagesetpixel($image, $x, $y, $transparent);
            $queue->enqueue(($y * $width) + $x);
        };

        for ($x = 0; $x < $width; $x++) {
            $enqueue($x, 0);
            $enqueue($x, $height - 1);
        }
        for ($y = 1; $y < $height - 1; $y++) {
            $enqueue(0, $y);
            $enqueue($width - 1, $y);
        }

        while (! $queue->isEmpty()) {
            $position = $queue->dequeue();
            $x = $position % $width;
            $y = intdiv($position, $width);
            foreach ([[$x - 1, $y], [$x + 1, $y], [$x, $y - 1], [$x, $y + 1]] as [$nx, $ny]) {
                if ($nx >= 0 && $ny >= 0 && $nx < $width && $ny < $height) {
                    $enqueue($nx, $ny);
                }
            }
        }
    }

    private function trimTransparentBounds(\GdImage $image): \GdImage
    {
        $width = imagesx($image);
        $height = imagesy($image);
        $minX = $width;
        $minY = $height;
        $maxX = -1;
        $maxY = -1;

        for ($y = 0; $y < $height; $y++) {
            for ($x = 0; $x < $width; $x++) {
                if (((imagecolorat($image, $x, $y) >> 24) & 0x7F) < 120) {
                    $minX = min($minX, $x);
                    $minY = min($minY, $y);
                    $maxX = max($maxX, $x);
                    $maxY = max($maxY, $y);
                }
            }
        }

        if ($maxX < $minX || $maxY < $minY) {
            return $image;
        }

        $trimmed = imagecreatetruecolor($maxX - $minX + 1, $maxY - $minY + 1);
        imagealphablending($trimmed, false);
        imagesavealpha($trimmed, true);
        $transparent = imagecolorallocatealpha($trimmed, 0, 0, 0, 127);
        imagefill($trimmed, 0, 0, $transparent);
        imagecopy($trimmed, $image, 0, 0, $minX, $minY, imagesx($trimmed), imagesy($trimmed));
        return $trimmed;
    }

    private function rgb(int $rgba): array
    {
        return [($rgba >> 16) & 0xFF, ($rgba >> 8) & 0xFF, $rgba & 0xFF];
    }

    private function distance(array $a, array $b): float
    {
        return sqrt(($a[0] - $b[0]) ** 2 + ($a[1] - $b[1]) ** 2 + ($a[2] - $b[2]) ** 2);
    }
}
