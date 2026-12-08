<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Spatie\PdfToImage\Enums\OutputFormat;
use Spatie\PdfToImage\Pdf;
use Throwable;

class BrochurePreview
{
    /**
     * Render a brochure PDF into cached preview images.
     *
     * @return array{key: string, files: list<string>}|null
     */
    public function render(Product $product): ?array
    {
        if (! extension_loaded('imagick')) {
            Log::warning('Brochure preview requires the Imagick PHP extension.');

            return null;
        }

        $storedPath = $product->brochureStoragePath();
        if ($storedPath === null) {
            return null;
        }

        $pdfPath = Storage::disk('public')->path($storedPath);
        if (! is_file($pdfPath)) {
            return null;
        }

        $dpi = (int) config('cms.brochure.preview_dpi', 120);
        $format = config('cms.brochure.preview_format', 'jpeg') === 'png' ? OutputFormat::Png : OutputFormat::Jpg;
        $extension = $format->value;
        $key = sha1($pdfPath.'|'.filemtime($pdfPath).'|'.filesize($pdfPath).'|'.$dpi.'|'.$format->value.'|imagick');
        $directory = storage_path('app/brochure-previews/'.$product->id.'/'.$key);

        if (! is_dir($directory) && ! mkdir($directory, 0775, true) && ! is_dir($directory)) {
            return null;
        }

        $files = glob($directory.'/page-*.'.$extension) ?: [];

        if ($files === []) {
            try {
                $pdf = new Pdf($pdfPath);
                $pageCount = $pdf->pageCount();
                $maxPages = (int) config('cms.brochure.preview_max_pages', 10);

                if ($pageCount < 1) {
                    return null;
                }

                $pdf
                    ->resolution($dpi)
                    ->format($format)
                    ->quality(85)
                    ->selectPages(...range(1, min($pageCount, $maxPages)));

                $files = $pdf->save($directory, 'page-');
            } catch (Throwable $exception) {
                Log::warning('Brochure preview could not be rendered.', [
                    'product_id' => $product->id,
                    'path' => $pdfPath,
                    'error' => $exception->getMessage(),
                ]);

                foreach (glob($directory.'/*') ?: [] as $file) {
                    @unlink($file);
                }
                @rmdir($directory);

                return null;
            }
        }

        $files = array_values(array_filter($files, 'is_file'));
        sort($files, SORT_NATURAL);

        return $files === [] ? null : ['key' => $key, 'files' => $files];
    }

    public function file(Product $product, string $key, int $page): ?string
    {
        $extension = config('cms.brochure.preview_format', 'jpeg') === 'png' ? 'png' : 'jpg';
        $file = storage_path('app/brochure-previews/'.$product->id.'/'.$key.'/page-'.$page.'.'.$extension);

        return is_file($file) ? $file : null;
    }
}
