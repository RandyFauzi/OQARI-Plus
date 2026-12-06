<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\Exceptions\DecoderException;
use Intervention\Image\ImageManager;

class MediaService
{
    protected ImageManager $imageManager;

    protected string $disk;

    public function __construct()
    {
        // Using GD Driver by default
        $this->imageManager = new ImageManager(new Driver);

        // We force 'public' disk for media files to ensure they are accessible,
        // unless explicitly overridden by a specific media disk config.
        $this->disk = config('filesystems.media_disk', 'public');
    }

    /**
     * Resolve the public URL for a given media path.
     * This decouples the domain models from knowing the storage implementation.
     */
    public function url(?string $path): ?string
    {
        if (! $path) {
            return null;
        }

        // If path is a full URL pointing to internal uploads or storage, extract relative path
        if (Str::startsWith($path, ['http://', 'https://'])) {
            $parsedPath = parse_url($path, PHP_URL_PATH);
            if ($parsedPath && (Str::contains($parsedPath, '/uploads/') || Str::contains($parsedPath, '/storage/'))) {
                if (Str::contains($parsedPath, '/uploads/')) {
                    $path = Str::after($parsedPath, '/uploads/');
                } elseif (Str::contains($parsedPath, '/storage/')) {
                    $path = Str::after($parsedPath, '/storage/');
                }
            } else {
                return $path;
            }
        }

        $cleanPath = ltrim((string) $path, '/');
        if (Str::startsWith($cleanPath, 'uploads/')) {
            $cleanPath = substr($cleanPath, strlen('uploads/'));
        } elseif (Str::startsWith($cleanPath, 'storage/')) {
            $cleanPath = substr($cleanPath, strlen('storage/'));
        }

        $url = Storage::disk($this->disk)->url($cleanPath);

        if (Str::startsWith($url, '/')) {
            $base = app()->runningInConsole() ? config('app.url') : request()->root();
            $url = rtrim($base ?: config('app.url'), '/').$url;
        }

        return $url;
    }

    /**
     * Process and store a product image.
     * Validates, strips EXIF, resizes to max 800x800, and converts to WebP.
     */
    public function storeProductImage(UploadedFile $file, string $shopId, string $productId): string
    {
        $directory = "media/shops/{$shopId}/products/{$productId}";
        $filename = 'image_'.Str::random(10).'.webp';

        return $this->processAndStore($file, $directory, $filename, 800, 800);
    }

    /**
     * Process and store a shop branding image (logo, banners).
     */
    public function storeShopBranding(UploadedFile $file, string $shopId, string $prefix): string
    {
        $directory = "media/shops/{$shopId}/branding";
        $filename = "{$prefix}_".Str::random(10).'.webp';

        // Banners might need different dimensions, but for now we cap at 1200 max dimension
        $maxSize = $prefix === 'logo' ? 800 : 1200;

        return $this->processAndStore($file, $directory, $filename, $maxSize, $maxSize);
    }

    public function storeChecklistEvidence(UploadedFile $file, int $shopId, string $date): string
    {
        $directory = "media/shops/{$shopId}/checklists/{$date}";
        $filename = 'evidence_'.Str::random(12).'.webp';

        return $this->processAndStore($file, $directory, $filename, 1200, 1200);
    }

    public function storeStaticQris(UploadedFile $file, int $shopId, int $branchId): string
    {
        $path = "media/shops/{$shopId}/branches/{$branchId}/qris/".Str::uuid().'.png';
        try {
            $image = $this->imageManager->read($file->getRealPath())->toPng();
        } catch (DecoderException) {
            throw ValidationException::withMessages(['static_qris' => 'Gambar QRIS tidak dapat dibaca.'])->errorBag('qris'.$branchId);
        }
        abort_unless(Storage::disk($this->disk)->put($path, $image->toString()), 503, 'Gambar QRIS gagal disimpan.');

        return $path;
    }

    public function delete(string $path): void
    {
        Storage::disk($this->disk)->delete($path);
    }

    /**
     * Core image processing logic using Intervention Image v3.
     */
    protected function processAndStore(UploadedFile $file, string $directory, string $filename, int $maxWidth, int $maxHeight): string
    {
        // Ensure the directory exists if using local disk
        if ($this->disk === 'public') {
            if (! Storage::disk($this->disk)->exists($directory)) {
                Storage::disk($this->disk)->makeDirectory($directory);
            }
        }

        $image = $this->imageManager->read($file->getRealPath());

        // Scale down to max dimensions, keeping aspect ratio
        $image->scaleDown(width: $maxWidth, height: $maxHeight);

        // Encode to WebP with 80% quality (implicitly strips EXIF)
        $encodedImage = $image->toWebp(80);

        $path = "{$directory}/{$filename}";

        // Store the optimized file content
        Storage::disk($this->disk)->put($path, $encodedImage->toString());

        return $path;
    }

    /**
     * Mengambil path filesystem lokal untuk logo, dikonversi ke PNG
     * (bukan WebP) khusus untuk konteks yang tidak render WebP,
     * seperti sebagian besar email client. Hasil konversi di-cache
     * di disk yang sama supaya tidak convert ulang tiap kirim email.
     */
    public function emailSafeLogoPath(?string $logoPath): ?string
    {
        if (! $logoPath || Str::startsWith($logoPath, ['http://', 'https://'])) {
            return null; // logo dari URL eksternal (mis. S3/CDN lain) dilewati, biarkan fallback ke URL
        }

        if (! Storage::disk($this->disk)->exists($logoPath)) {
            return null;
        }

        $cachedPath = preg_replace('/\.\w+$/', '', $logoPath).'_email.png';

        if (! Storage::disk($this->disk)->exists($cachedPath)) {
            $bytes = Storage::disk($this->disk)->get($logoPath);
            $png = $this->imageManager->read($bytes)->toPng();
            Storage::disk($this->disk)->put($cachedPath, $png->toString());
        }

        return Storage::disk($this->disk)->path($cachedPath);
    }
}
