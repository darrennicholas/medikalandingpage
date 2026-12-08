<?php

namespace App\Http\Controllers;

use App\Models\ContactInfo;
use App\Models\ContentBlock;
use App\Models\Media;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\SeoMeta;
use App\Models\SocialLink;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class ProductController extends Controller
{
    public function index(): View
    {
        return $this->renderCatalog(false);
    }

    public function catalog(): View
    {
        return $this->renderCatalog(true);
    }

    public function category(string $locale, string $slug): View
    {
        return $this->renderCatalog(true, $slug);
    }

    private function renderCatalog(bool $catalogMode, ?string $forcedCategory = null): View
    {
        $isFullCatalog = $catalogMode;
        $catalogMode = true;
        $categoryTokens = collect(explode(',', (string) ($forcedCategory ?? request('category', ''))))
            ->map(fn ($token): string => trim((string) $token))
            ->filter()
            ->values();
        $categoryIds = $categoryTokens->filter(fn ($token): bool => ctype_digit($token))->map(fn ($token): int => (int) $token)->all();
        $categorySlugs = $categoryTokens->reject(fn ($token): bool => ctype_digit($token))->all();
        if ($categorySlugs !== []) {
            $categoryIds = array_merge($categoryIds, ProductCategory::query()
                ->where('status', 'published')
                ->whereHas('translations', fn (Builder $query): Builder => $query->whereIn('lang', [app()->getLocale(), 'id'])->whereIn('slug', $categorySlugs))
                ->pluck('id')->map(fn ($id): int => (int) $id)->all());
        }
        $categoryIds = array_values(array_unique($categoryIds));
        $catalogPage = Product::query()->where('status', 'published')->whereHas('category', fn ($query) => $query->where('status', 'published'))
            ->when($categoryIds !== [], fn ($query) => $query->whereIn('category_id', $categoryIds))
            ->when(request()->filled('q'), fn ($query) => $query->whereHas('translations', fn ($translation) => $translation->where('name', 'like', '%'.request('q').'%')))
            ->when(request()->boolean('new'), fn ($query) => $query->whereDate('new_until', '>=', today()))
            ->when(request()->filled('subcategory'), function ($query): void {
                $query->where('subcategory', (string) request('subcategory'));
            })
            ->with(['translations', 'media', 'topLogo', 'bottomLogo', 'category.translations'])->orderByRaw('CASE WHEN new_until >= ? THEN 0 ELSE 1 END', [today()->toDateString()])->orderByRaw('CASE WHEN EXISTS (SELECT 1 FROM category_featured_products WHERE category_featured_products.product_id = products.id AND category_featured_products.category_id = products.category_id) THEN 0 ELSE 1 END')->when($categoryIds !== [], fn ($query) => $query->orderBy('category_id'))->orderBy('display_order')->orderBy('id')
            ->paginate((int) config('cms.products.catalog_per_page', 12))->withQueryString();
        $newProducts = $catalogPage->getCollection()->filter(fn (Product $product): bool => $product->new_until !== null && $product->new_until->gte(today()));
        $subcategories = Product::query()->where('status', 'published')->whereNotNull('subcategory')->where('subcategory', '<>', '')
            ->select('category_id', 'subcategory')->distinct()->orderBy('subcategory')->get()->groupBy('category_id');

        $categories = ProductCategory::query()
            ->where('status', 'published')
            ->whereHas('products', fn ($query) => $query->where('status', 'published'))
            ->with('translations')
            ->orderBy('display_order')
            ->get()
            ->map(function (ProductCategory $category) use ($catalogPage, $subcategories): array {
                $products = $catalogPage->getCollection()->where('category_id', $category->id);

                $slug = $this->localizedValue($category->translations, 'slug');

                return [
                    'id' => (string) $category->id,
                    'slug' => $slug !== '' ? $slug : (string) $category->id,
                    'name' => $this->localizedValue($category->translations, 'name'),
                    'subcategories' => ($subcategories->get($category->id) ?? collect())->pluck('subcategory')->all(),
                    'products' => $products->map(fn (Product $product): array => $this->productCard($product))->all(),
                ];
            })
            ->values()
            ->all();

        $newProducts = $newProducts->map(fn (Product $product): array => $this->productCard($product))->all();
        $hasNewProducts = Product::query()->where('status', 'published')->whereDate('new_until', '>=', today())
            ->whereHas('category', fn ($query) => $query->where('status', 'published'))->exists();

        $language = app()->getLocale();
        $seo = SeoMeta::query()->where('page_key', 'products')->where('lang', $language)->with('ogImage')->first();
        $contact = ContactInfo::query()->with('translations')->orderBy('id')->first();
        $contactTranslation = $contact ? $this->localizedTranslation($contact->translations, $language) : null;
        $footerSettings = ContentBlock::query()->where('block_key', 'footer_about')->with('translations')->first();
        $footerTranslation = $footerSettings?->status === 'published' ? $this->localizedTranslation($footerSettings->translations, $language) : null;

        return view('produk', [
            'categories' => $categories,
            'newProducts' => $newProducts,
            'hasNewProducts' => $hasNewProducts,
            'catalogMode' => $catalogMode,
            'isFullCatalog' => $isFullCatalog,
            'catalogPage' => $catalogPage,
            'selectedCategoryIds' => array_map('strval', $categoryIds),
            'seo' => [
                'title' => $seo?->meta_title ?: 'Produk Kami - Interskala Medika Indonesia',
                'description' => $seo?->meta_description ?: 'Jelajahi katalog alat kesehatan PT Interskala Medika Indonesia.',
                'canonical' => $seo?->canonical_url ?: request()->url(),
                'robots_index' => $seo?->robots_index ?? true,
                'og_image' => $this->mediaUrl($seo?->ogImage),
            ],
            'footer' => [
                'about' => $footerTranslation,
                'show_phone' => $footerSettings?->footer_show_phone ?? true,
                'show_email' => $footerSettings?->footer_show_email ?? true,
                'contact' => $contact ? ['phone' => $contact->phone, 'email' => $contact->email, 'address' => $contactTranslation?->address] : null,
                'social_links' => SocialLink::query()->where('status', 'published')->with('previewMedia')->orderBy('display_order')->get(),
                'copyright_text' => $footerTranslation?->copyright_text,
            ],
        ]);
    }

    /** @return array<string, mixed> */
    private function productCard(Product $product): array
    {
        $categorySlug = $product->category ? $this->localizedValue($product->category->translations, 'slug') : '';

        return [
            'name' => $this->localizedValue($product->translations, 'name'),
            'id' => $product->id,
            'category_id' => (string) $product->category_id,
            'category_slug' => $categorySlug !== '' ? $categorySlug : (string) $product->category_id,
            'is_new' => $product->new_until !== null && $product->new_until->gte(today()),
            'slug' => $this->localizedValue($product->translations, 'slug'),
            'subtitle' => $this->plainText($this->localizedValue($product->translations, 'description')),
            'parameter' => '',
            'parameters' => $product->parameters ?? [],
            'image' => $this->mediaUrl($product->media),
            'image_alt' => match (app()->getLocale()) {
                'zh' => $product->media?->alt_text_zh ?: ($product->media?->alt_text_en ?: $product->media?->alt_text_id),
                'en' => $product->media?->alt_text_en ?: $product->media?->alt_text_id,
                default => $product->media?->alt_text_id,
            },
            'logo_top' => $this->mediaUrl($product->topLogo),
            'logo_bottom' => $this->mediaUrl($product->bottomLogo),
            'buy_url' => $product->buy_url,
            'brochure_url' => $product->hasValidBrochure() ? route('localized.brochure.request', ['locale' => app()->getLocale(), 'product' => $product->id]) : null,
            'subcategory' => $product->subcategory ?? '',
        ];
    }

    private function localizedValue(Collection $translations, string $field): string
    {
        $language = app()->getLocale();
        $translation = $translations->firstWhere('lang', $language) ?? $translations->firstWhere('lang', 'id');

        return (string) ($translation?->{$field} ?: $translations->firstWhere('lang', 'id')?->{$field} ?: '');
    }

    private function plainText(string $value): string
    {
        if ($value === '') {
            return '';
        }

        $text = preg_replace('/<(?:br|\/p|\/li|\/h[1-6])\b[^>]*>/i', ' ', $value) ?? $value;
        $text = strip_tags($text);
        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim((string) preg_replace('/\s+/u', ' ', $text));
    }

    private function localizedTranslation(Collection $translations, string $language): ?object
    {
        $fallback = $translations->firstWhere('lang', 'id');
        $selected = $translations->firstWhere('lang', $language);
        if ($selected === null || $fallback === null || $language === 'id') {
            return $selected ?? $fallback;
        }
        $selected = clone $selected;
        foreach ($fallback->getAttributes() as $field => $value) {
            if (! in_array($field, ['id', 'lang', 'created_at', 'updated_at'], true) && blank($selected->getAttribute($field))) {
                $selected->setAttribute($field, $fallback->getAttribute($field));
            }
        }

        return $selected;
    }

    private function mediaUrl(?Media $media): string
    {
        if ($media === null) {
            return '';
        }

        return route('media.stream', ['media' => $media->id]);
    }

    private function brochureUrl(?string $path): string
    {
        if (! $path) {
            return '';
        }

        $normalizedPath = trim(ltrim($path, '/'), '/');
        $normalizedPath = preg_replace('#^(?:public/)?brochures/#', '', $normalizedPath) ?? $normalizedPath;

        return route('stored.brochure', ['path' => $normalizedPath]);
    }
}
