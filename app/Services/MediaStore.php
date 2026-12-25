<?php

namespace App\Services;

use App\Models\Media;
use App\Models\Shop;
use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Saves a shop's photos: checks the image, fixes its rotation, shrinks it (GD) and keeps one
 * file per upload on the public disk under shops/{shop_id}/. Logo and cover are single: the
 * newest upload replaces the previous one.
 */
class MediaStore
{
    /** `section` photos stand beside the text of a website section and `certificate` logos beside a licence number; neither is in the gallery. */
    public const KINDS = ['logo', 'cover', 'photo', 'product', 'section', 'certificate'];

    /** Longest side in pixels, per kind. */
    public const MAX_SIDE = ['logo' => 512, 'cover' => 1600, 'photo' => 1600, 'product' => 1600, 'section' => 1600, 'certificate' => 320];

    /** How many files of each kind a shop may keep. */
    public const LIMITS = ['photo' => 40, 'product' => 60, 'section' => 30, 'certificate' => 40];

    /** Images with more pixels than this are refused (decoding needs about 4 bytes per pixel). */
    private const MAX_PIXELS = 36_000_000;

    public function store(Shop $shop, UploadedFile $file, string $kind, ?string $caption = null): Media
    {
        $limit = self::LIMITS[$kind] ?? null;
        if ($limit !== null && $shop->media()->where('kind', $kind)->count() >= $limit) {
            throw ValidationException::withMessages([
                'file' => __('You can keep up to :count photos. Delete one to add another.', ['count' => $limit]),
            ]);
        }

        $encoded = $this->encode($file, self::MAX_SIDE[$kind] ?? 1600, in_array($kind, ['logo', 'certificate'], true));
        $path = "shops/{$shop->id}/{$kind}-".Str::lower(Str::random(20)).".{$encoded['extension']}";
        Storage::disk('public')->put($path, $encoded['body']);

        $media = $shop->media()->create([
            'kind' => $kind,
            'path' => $path,
            'width' => $encoded['width'],
            'height' => $encoded['height'],
            'size_bytes' => strlen($encoded['body']),
            'caption' => filled($caption) ? Str::limit(trim((string) $caption), 160, '') : null,
            'sort' => (int) $shop->media()->where('kind', $kind)->max('sort') + 1,
        ]);

        if (in_array($kind, ['logo', 'cover'], true)) {
            $shop->media()->where('kind', $kind)->whereKeyNot($media->id)->get()->each(fn (Media $old) => $this->delete($old, false));
        }
        if ($kind === 'logo') {
            $shop->update(['logo_path' => $path]);
        }

        return $media;
    }

    /**
     * Removes the file and the row, and anything that pointed at it (the shop's logo, the website's
     * cover and gallery, a product's photo).
     */
    public function delete(Media $media, bool $syncShop = true): void
    {
        $shop = $media->shop;
        $media->deleteFile();
        $media->delete();

        if ($shop === null) {
            return;
        }
        if ($media->kind === 'logo' && $shop->logo_path === $media->path && $syncShop) {
            $shop->update(['logo_path' => null]);
        }

        $site = $shop->site ?? [];
        if (($site['cover_id'] ?? null) === $media->id || in_array($media->id, $site['gallery_ids'] ?? [], true)) {
            $site['cover_id'] = ($site['cover_id'] ?? null) === $media->id ? null : ($site['cover_id'] ?? null);
            $site['gallery_ids'] = array_values(array_diff($site['gallery_ids'] ?? [], [$media->id]));
            $shop->update(['site' => $site]);
        }
    }

    /**
     * Removes certificate logos that the saved website no longer uses (a logo changed or a certificate was taken away).
     */
    public function pruneCertificates(Shop $shop): void
    {
        $legal = $shop->site['legal'] ?? [];
        $used = [...array_column($legal['certificates'] ?? [], 'logo_id'), $legal['fssai_logo_id'] ?? null];
        $shop->media()->where('kind', 'certificate')->whereNotIn('id', array_filter($used))->with('shop')->get()
            ->each(fn (Media $media) => $this->delete($media));
    }

    /**
     * Decodes, rotates and shrinks an upload. Photos become JPEG; a logo with a see-through
     * background becomes WebP so the transparency stays.
     *
     * @return array{body: string, extension: string, width: int, height: int}
     */
    private function encode(UploadedFile $file, int $maxSide, bool $keepAlpha): array
    {
        $info = @getimagesize($file->getRealPath());
        if ($info === false || ! in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {
            throw ValidationException::withMessages(['file' => __('Upload a JPG, PNG or WebP photo.')]);
        }
        if ($info[0] * $info[1] > self::MAX_PIXELS) {
            throw ValidationException::withMessages(['file' => __('This photo is too large. Choose a smaller one.')]);
        }

        $source = @imagecreatefromstring((string) file_get_contents($file->getRealPath()));
        if (! $source instanceof GdImage) {
            throw ValidationException::withMessages(['file' => __('Upload a JPG, PNG or WebP photo.')]);
        }

        if ($info[2] === IMAGETYPE_JPEG) {
            $source = $this->rotateFromExif($source, $file->getRealPath());
        }

        $width = imagesx($source);
        $height = imagesy($source);
        $scale = min(1, $maxSide / max($width, $height));
        $targetWidth = max(1, (int) round($width * $scale));
        $targetHeight = max(1, (int) round($height * $scale));
        $hasAlpha = $keepAlpha && in_array($info[2], [IMAGETYPE_PNG, IMAGETYPE_WEBP], true);

        $canvas = imagecreatetruecolor($targetWidth, $targetHeight);
        if ($hasAlpha) {
            imagealphablending($canvas, false);
            imagesavealpha($canvas, true);
            imagefill($canvas, 0, 0, (int) imagecolorallocatealpha($canvas, 255, 255, 255, 127));
        } else {
            imagefill($canvas, 0, 0, (int) imagecolorallocate($canvas, 255, 255, 255));
        }
        imagecopyresampled($canvas, $source, 0, 0, 0, 0, $targetWidth, $targetHeight, $width, $height);

        ob_start();
        $hasAlpha ? imagewebp($canvas, null, 88) : imagejpeg($canvas, null, 85);
        $body = (string) ob_get_clean();

        return ['body' => $body, 'extension' => $hasAlpha ? 'webp' : 'jpg', 'width' => $targetWidth, 'height' => $targetHeight];
    }

    private function rotateFromExif(GdImage $image, string $path): GdImage
    {
        if (! function_exists('exif_read_data')) {
            return $image;
        }
        $exif = @exif_read_data($path);
        $angle = match ((int) ($exif['Orientation'] ?? 1)) {
            3 => 180,
            6 => -90,
            8 => 90,
            default => 0,
        };

        return $angle === 0 ? $image : (imagerotate($image, $angle, 0) ?: $image);
    }
}
