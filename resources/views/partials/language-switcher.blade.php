@php
    $currentLanguage = app()->getLocale();
    $availableLanguages = ['id' => 'Bahasa Indonesia', 'en' => 'English', 'zh' => '中文'];
    $languagePath = preg_replace('#^/(id|en|zh)(?=/|$)#', '', '/'.ltrim(request()->path(), '/')) ?: '/';
    $languageQuery = request()->getQueryString();
    $detailRecord = $product ?? $item ?? null;
    $detailRoute = request()->route()?->getName();
    $isProductDetail = $detailRecord instanceof \App\Models\Product;
    $localizedDetail = $detailRecord && $detailRecord->relationLoaded('translations') && ($isProductDetail
        ? in_array($detailRoute, ['localized.products.show', 'localized.products.show.nested'], true)
        : in_array($detailRoute, ['localized.documentation.show', 'localized.news.show'], true));
@endphp
<details class="language-switcher" data-language-switcher>
    <summary class="language-switcher__trigger" aria-label="{{ $currentLanguage === 'en' ? 'Change language' : 'Ubah bahasa' }}">
        <span class="material-symbols-rounded language-switcher__icon" aria-hidden="true">language</span>
        <span class="language-switcher__current">{{ $availableLanguages[$currentLanguage] ?? strtoupper($currentLanguage) }}</span>
        <span class="material-symbols-rounded language-switcher__chevron" aria-hidden="true">expand_more</span>
    </summary>
    <div class="language-switcher__menu" role="menu" aria-label="{{ $currentLanguage === 'en' ? 'Select language' : 'Pilih bahasa' }}">
        @foreach ($availableLanguages as $locale => $label)
            @php
                $targetTranslation = $localizedDetail ? ($detailRecord->translations->firstWhere('lang', $locale)?->slug ?: $detailRecord->translations->firstWhere('lang', 'id')?->slug) : null;
                $languageUrl = url('/'.$locale.$languagePath);
                if ($targetTranslation && $localizedDetail) {
                    $targetRoute = $detailRoute;
                    $targetParameters = ['locale' => $locale, 'slug' => $targetTranslation];
                    if ($isProductDetail) {
                        $categorySlug = $detailRecord->category?->translations->firstWhere('lang', $locale)?->slug
                            ?: $detailRecord->category?->translations->firstWhere('lang', 'id')?->slug;
                        if ($categorySlug) {
                            $targetRoute = 'localized.products.show.nested';
                            $targetParameters['category'] = $categorySlug;
                        } else {
                            $targetRoute = 'localized.products.show';
                        }
                    }
                    $languageUrl = route($targetRoute, $targetParameters);
                }
            @endphp
            <a class="language-switcher__option {{ $locale === $currentLanguage ? 'is-active' : '' }}"
               href="{{ $languageUrl.($languageQuery ? '?'.$languageQuery : '') }}"
               hreflang="{{ $locale }}"
               lang="{{ $locale }}"
               role="menuitemradio"
               aria-checked="{{ $locale === $currentLanguage ? 'true' : 'false' }}"
               data-language-option="{{ $locale }}">{{ $label }}</a>
        @endforeach
    </div>
</details>
