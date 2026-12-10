<?php

namespace App\Domain\Documents;

use App\Domain\Company\LogoService;
use App\Models\DocumentFile;
use App\Models\DocumentSnapshot;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

/**
 * Renders A4 PDFs server-side with dompdf (pure PHP, no browser, no network access).
 * Issued documents are rendered from their snapshot and stored once on the private disk.
 * Drafts are rendered from live data with a DRAFT watermark and never stored.
 */
final class PdfRenderer
{
    public const RENDERER = 'dompdf-3.1';

    private static function disk(): string
    {
        return (string) config('kotakflash.files_disk', 'local');
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function render(array $payload, bool $draft = false, string $template = SnapshotBuilder::TEMPLATE_VERSION): string
    {
        // Each snapshot is rendered with the template it was issued with.
        $view = $template === 'v1' ? 'pdf.document-v1' : 'pdf.document-v2';

        $options = new Options;
        $options->setIsRemoteEnabled(false);       // never fetch remote URLs
        $options->setIsPhpEnabled(false);
        $options->setIsJavascriptEnabled(false);
        $options->setChroot([resource_path('views/pdf')]);
        $options->setDefaultFont('DejaVu Sans');
        $options->setDefaultPaperSize('a4');
        $options->setTempDir(sys_get_temp_dir());
        $options->setFontCache(storage_path('framework/cache'));

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml(view($view, [
            'doc' => $payload,
            'draft' => $draft,
            'logo' => LogoService::dataUri($payload['company']['logo_path'] ?? null),
        ])->render(), 'UTF-8');
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        $ms = ($payload['locale'] ?? 'en') === 'ms';
        $label = $draft ? ($ms ? 'DRAF' : 'DRAFT') : ($payload['number'] ?? '');
        $page = $ms ? 'Muka surat {PAGE_NUM} / {PAGE_COUNT}' : 'Page {PAGE_NUM} of {PAGE_COUNT}';
        $dompdf->getCanvas()->page_text(40, 812, "{$label}   ·   {$page}", 'DejaVu Sans', 7, [0.45, 0.45, 0.45]);

        return (string) $dompdf->output();
    }

    /**
     * The stored PDF of an issued snapshot, rendered on first request.
     */
    public function fileFor(DocumentSnapshot $snapshot): DocumentFile
    {
        $existing = $snapshot->file()->first();

        if ($existing) {
            if (! Storage::disk($existing->disk)->exists($existing->path)) {
                // The record is append-only. Rewrite the same path from the immutable snapshot and report it.
                Log::warning('Stored PDF missing, re-rendering from snapshot', ['snapshot_id' => $snapshot->id]);
                Storage::disk($existing->disk)->put($existing->path, $this->render($snapshot->payload, template: $snapshot->template_version));
            }

            return $existing;
        }

        $bytes = $this->render($snapshot->payload, template: $snapshot->template_version);
        $sha = hash('sha256', $bytes);
        $path = sprintf(
            'documents/%d/%s/%s-v%d-%s.pdf',
            $snapshot->company_id,
            $snapshot->documentable_type,
            $snapshot->payload['number'],
            $snapshot->version,
            substr($sha, 0, 12),
        );

        Storage::disk(self::disk())->put($path, $bytes);

        try {
            return DocumentFile::create([
                'document_snapshot_id' => $snapshot->id,
                'disk' => self::disk(),
                'path' => $path,
                'size_bytes' => strlen($bytes),
                'sha256' => $sha,
                'renderer' => self::RENDERER,
            ]);
        } catch (UniqueConstraintViolationException) {
            // Someone rendered the same snapshot at the same moment; keep theirs.
            Storage::disk(self::disk())->delete($path);

            return $snapshot->file()->firstOrFail();
        }
    }

    public function contents(DocumentFile $file): string
    {
        return (string) Storage::disk($file->disk)->get($file->path);
    }
}
