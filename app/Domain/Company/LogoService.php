<?php

namespace App\Domain\Company;

use App\Models\Company;
use App\Support\Audit\AuditLogger;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * Company logo for documents. The upload is decoded and re-drawn with GD into a fresh PNG,
 * so nothing from the original file (scripts, metadata, odd formats) is kept. Each logo is a
 * new file that is never overwritten: issued documents keep pointing at the logo they were
 * issued with.
 */
final class LogoService
{
    public static function disk(): string
    {
        return (string) config('kotakflash.files_disk', 'local');
    }

    private const MAX_WIDTH = 600;

    private const MAX_HEIGHT = 300;

    public function __construct(private readonly AuditLogger $audit) {}

    public function store(Company $company, UploadedFile $file): string
    {
        $image = @imagecreatefromstring((string) file_get_contents($file->getRealPath()));
        if ($image === false) {
            throw ValidationException::withMessages(['logo' => __('This file is not a readable image.')]);
        }

        [$width, $height] = [imagesx($image), imagesy($image)];
        $scale = min(1, self::MAX_WIDTH / $width, self::MAX_HEIGHT / $height);
        $newWidth = max(1, (int) round($width * $scale));
        $newHeight = max(1, (int) round($height * $scale));

        $canvas = imagecreatetruecolor($newWidth, $newHeight);
        imagealphablending($canvas, false);
        imagesavealpha($canvas, true);
        imagefill($canvas, 0, 0, imagecolorallocatealpha($canvas, 255, 255, 255, 127));
        imagecopyresampled($canvas, $image, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);

        ob_start();
        imagepng($canvas, null, 9);
        $png = (string) ob_get_clean();
        imagedestroy($image);
        imagedestroy($canvas);

        $path = sprintf('company-logos/%d/logo-%s.png', $company->id, substr(hash('sha256', $png), 0, 16));
        Storage::disk(self::disk())->put($path, $png);

        $old = $company->logo_path;
        $company->forceFill(['logo_path' => $path])->save();
        $this->audit->record('company.logo_changed', $company, ['logo_path' => $old], ['logo_path' => $path]);

        return $path;
    }

    /** Stop using the logo on new documents. The file stays for documents already issued. */
    public function remove(Company $company): void
    {
        if ($company->logo_path === null) {
            return;
        }

        $old = $company->logo_path;
        $company->forceFill(['logo_path' => null])->save();
        $this->audit->record('company.logo_removed', $company, ['logo_path' => $old], ['logo_path' => null]);
    }

    /** The logo as a data: URI for the PDF renderer (which never fetches URLs), or null. */
    public static function dataUri(?string $path): ?string
    {
        if ($path === null || ! str_starts_with($path, 'company-logos/') || ! Storage::disk(self::disk())->exists($path)) {
            return null;
        }

        return 'data:image/png;base64,'.base64_encode((string) Storage::disk(self::disk())->get($path));
    }
}
