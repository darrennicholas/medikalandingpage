<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Process\Process;

class BrochurePreview
{
    /**
     * Render a brochure PDF into cached preview images.
     *
     * @return array{key: string, files: list<string>}|null
     */
    public function render(Product $product): ?array
    {
        $storedPath = $product->brochureStoragePath();
        if ($storedPath === null) {
            return null;
        }

        $pdfPath = Storage::disk('public')->path($storedPath);
        if (! is_file($pdfPath)) {
            return null;
        }

        $dpi = (int) config('cms.brochure.preview_dpi', 120);
        $format = (string) config('cms.brochure.preview_format', 'jpeg');
        $extension = $format === 'jpeg' ? 'jpg' : 'png';
        $key = sha1($pdfPath.'|'.filemtime($pdfPath).'|'.filesize($pdfPath).'|'.$dpi.'|'.$format);
        $directory = storage_path('app/brochure-previews/'.$product->id.'/'.$key);

        if (! is_dir($directory)) {
            if (! mkdir($directory, 0775, true) && ! is_dir($directory)) {
                return null;
            }

            $process = new Process([
                (string) config('cms.brochure.pdftoppm', 'pdftoppm'),
                $format === 'jpeg' ? '-jpeg' : '-png',
                '-r',
                (string) $dpi,
                '-l',
                (string) (int) config('cms.brochure.preview_max_pages', 10),
                $pdfPath,
                $directory.'/page',
            ]);
            $process->setTimeout(60)->run();

            if (! $process->isSuccessful()) {
                Log::warning('Brochure preview could not be rendered.', [
                    'product_id' => $product->id,
                    'path' => $pdfPath,
                    'error' => trim($process->getErrorOutput()) ?: $process->getOutput(),
                ]);

                foreach (glob($directory.'/*') ?: [] as $file) {
                    @unlink($file);
                }
                @rmdir($directory);

                return null;
            }
        }

        $files = glob($directory.'/page-*.'.$extension) ?: [];
        sort($files, SORT_NATURAL);

        return $files === [] ? null : ['key' => $key, 'files' => array_values($files)];
    }

    public function file(Product $product, string $key, int $page): ?string
    {
        $extension = config('cms.brochure.preview_format', 'jpeg') === 'jpeg' ? 'jpg' : 'png';
        $file = storage_path('app/brochure-previews/'.$product->id.'/'.$key.'/page-'.$page.'.'.$extension);

        return is_file($file) ? $file : null;
    }
}
