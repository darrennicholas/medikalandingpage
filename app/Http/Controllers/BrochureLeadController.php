<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\Process\Process;

class BrochureLeadController extends Controller
{
    public function create(string $locale, Product $product): Response
    {
        $this->ensureAvailable($product);
        $product->load('translations');

        return response()->view('brochure-request', ['product' => $product, 'language' => $locale])->header('Cache-Control', 'private, no-store');
    }

    public function store(Request $request, string $locale, Product $product): RedirectResponse
    {
        $this->ensureAvailable($product);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150'],
            'phone' => ['required', 'string', 'max:30', 'regex:/^[0-9+() .-]{6,30}$/'],
            'company' => ['nullable', 'string', 'max:150'],
            'consent' => ['accepted'],
        ]);
        DB::table('brochure_leads')->insert([
            'product_id' => $product->id, 'name' => $data['name'], 'email' => $data['email'],
            'phone' => $data['phone'], 'company' => $data['company'] ?? null,
            'consented_at' => now(), 'created_at' => now(), 'updated_at' => now(),
        ]);
        $request->session()->put('brochure_grants.'.$product->id, true);
        $path = preg_replace('#^(?:public/)?brochures/#', '', ltrim($product->brochure_path, '/'));

        return redirect()->route('stored.brochure', ['path' => $path]);
    }

    public function preview(string $locale, Product $product): JsonResponse
    {
        $this->ensureAvailable($product);

        $pdfPath = Storage::disk('public')->path($this->storedBrochurePath($product));
        abort_unless(is_file($pdfPath), 404);

        $dpi = (int) config('cms.brochure.preview_dpi', 120);
        $key = sha1($pdfPath.'|'.filemtime($pdfPath).'|'.filesize($pdfPath).'|'.$dpi);
        $directory = storage_path('app/brochure-previews/'.$product->id.'/'.$key);

        if (! is_dir($directory)) {
            if (! mkdir($directory, 0775, true) && ! is_dir($directory)) {
                abort(500);
            }

            $process = new Process([
                (string) config('cms.brochure.pdftoppm', 'pdftoppm'),
                '-png',
                '-r',
                (string) $dpi,
                '-l',
                (string) (int) config('cms.brochure.preview_max_pages', 10),
                $pdfPath,
                $directory.'/page',
            ]);
            $process->setTimeout(60)->run();

            if (! $process->isSuccessful()) {
                foreach (glob($directory.'/*') ?: [] as $file) {
                    @unlink($file);
                }
                @rmdir($directory);

                return response()->json(['message' => 'Pratinjau brosur tidak tersedia.'], 422);
            }
        }

        $files = glob($directory.'/page-*.png') ?: [];
        sort($files, SORT_NATURAL);

        $pages = [];
        foreach ($files as $index => $file) {
            $pages[] = [
                'number' => $index + 1,
                'url' => route('localized.brochure.preview.page', [
                    'locale' => $locale,
                    'product' => $product->id,
                    'key' => $key,
                    'page' => $index + 1,
                ]),
            ];
        }

        return response()->json(['pages' => $pages]);
    }

    public function previewPage(string $locale, Product $product, string $key, int $page): BinaryFileResponse
    {
        $this->ensureAvailable($product);

        $file = storage_path('app/brochure-previews/'.$product->id.'/'.$key.'/page-'.$page.'.png');
        abort_unless(is_file($file), 404);

        return response()->file($file, [
            'Content-Type' => 'image/png',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }

    public function index(): View
    {
        $leads = DB::table('brochure_leads')->join('products', 'products.id', '=', 'brochure_leads.product_id')
            ->leftJoin('product_translations', function ($join): void {
                $join->on('product_translations.product_id', '=', 'products.id')->where('product_translations.lang', '=', 'id');
            })->select('brochure_leads.*', 'product_translations.name as product_name')
            ->orderByDesc('brochure_leads.id')->paginate(20);

        return view('admin.content.brochure-leads', compact('leads'));
    }

    private function storedBrochurePath(Product $product): string
    {
        $path = preg_replace('#^(?:public/)?brochures/#', '', ltrim((string) $product->brochure_path, '/'));

        return 'brochures/'.$path;
    }

    private function ensureAvailable(Product $product): void
    {
        abort_unless($product->status === 'published' && $product->category?->status === 'published' && filled($product->brochure_path), 404);
    }
}
