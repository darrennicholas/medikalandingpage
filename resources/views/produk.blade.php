<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @include('partials.seo', ['seo' => $seo])
    @vite(['resources/css/app.css', 'resources/css/products.css', 'resources/js/app.js', 'resources/js/products.js'])
</head>
<body class="product-page">
    <svg class="product-icons" aria-hidden="true" xmlns="http://www.w3.org/2000/svg">
        <symbol id="icon-folder" viewBox="0 0 24 24"><path d="M3 7a2 2 0 0 1 2-2h5l2 2h7a2 2 0 0 1 2 2v10H3V7Z" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/></symbol>
        <symbol id="icon-tag" viewBox="0 0 24 24"><path d="m3 12 9-9h8v8l-9 9-8-8Z" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/><circle cx="16.5" cy="7.5" r="1.5" fill="currentColor"/></symbol>
        <symbol id="icon-reset" viewBox="0 0 24 24"><path d="M4 11a8 8 0 1 1 2 7M4 5v6h6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></symbol>
        <symbol id="icon-cart" viewBox="0 0 24 24"><path d="M2 4h3l2.3 11h11.5L21 7H6M9 20h.01M18 20h.01" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></symbol>
        <symbol id="icon-pdf" viewBox="0 0 24 24"><path d="M6 2h8l5 5v15H6V2Zm8 0v5h5M9 16h7M9 19h5" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/></symbol>
        <symbol id="icon-close" viewBox="0 0 24 24"><path d="M5 5 19 19M19 5 5 19" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></symbol>
        <symbol id="icon-download" viewBox="0 0 24 24"><path d="M12 3v12m-5-5 5 5 5-5M4 17v4h16v-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></symbol>
        <symbol id="icon-chevron" viewBox="0 0 24 24"><path d="m9 18 6-6-6-6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></symbol>
    </svg>

    <header class="site-header" id="site-header">
        <div class="site-header__inner">
            <a class="site-logo" href="{{ route('localized.home', ['locale' => app()->getLocale()]) }}" aria-label="PT Interskala Medika Indonesia, beranda">
                <img src="{{ asset('images/medika-logo.png') }}" alt="IMI Medika" width="120" height="72">
            </a>

            <button class="menu-toggle" id="menu-toggle" type="button" aria-controls="primary-navigation" aria-expanded="false" aria-label="Buka menu">
                <span></span><span></span><span></span>
            </button>

            <nav class="primary-navigation" id="primary-navigation" aria-label="Navigasi utama">
            @include('partials.public-navigation')
                @include('partials.language-switcher')
            </nav>
        </div>
    </header>

    <main>
        <section class="product-hero" aria-labelledby="product-hero-title">
            <div class="container product-hero__content">
                <h1 id="product-hero-title">PT. Interskala Medika Indonesia</h1>
                <span class="product-hero__rule" aria-hidden="true"></span>
                <p data-i18n="productTagline">WE BRING THE FUTURE HEALTH CARE</p>
            </div>
        </section>

        <section class="product-catalog container" id="products" aria-labelledby="product-catalog-title">
            <div class="product-heading">
                <h2 id="product-catalog-title" data-i18n="productHeading">{{ app()->getLocale() === 'en' ? 'Discover Our Products' : 'Temukan Produk Terbaik Kami' }}</h2>
                <p data-i18n="productDescription">{{ app()->getLocale() === 'en' ? 'Explore our range of quality products for healthcare and medical needs' : 'Jelajahi berbagai kategori produk berkualitas tinggi untuk kebutuhan medis dan kesehatan Anda' }}</p>
            </div>

            @php
                $sidebarGroups = collect($categories)->map(fn ($category) => [
                    'title' => $category['name'],
                    'filter' => $category['id'],
                    'slug' => $category['slug'] ?? $category['id'],
                    'category_ids' => $category['id'],
                    'children' => collect($category['subcategories'] ?? [])->map(fn ($name) => ['label' => $name, 'filter' => $name])->all(),
                ])->all();
                $displayCategories = collect($categories);
                $newCategoryTitle = app()->getLocale() === 'en' ? 'New' : (app()->getLocale() === 'zh' ? '新品' : 'Produk Baru');
                if (! $catalogMode && $newProducts !== []) {
                    $displayCategories->prepend(['id' => 'new-products', 'name' => $newCategoryTitle, 'products' => $newProducts]);
                }
            @endphp

            <div class="product-filter-controls" hidden>
                <select id="filter-kategori" aria-label="Filter kategori produk">
                    <option value="all" @selected(! request()->boolean('new')) data-i18n="allCategories">{{ app()->getLocale() === 'en' ? '-- All Categories --' : '-- Semua Kategori --' }}</option>
                    @if ($hasNewProducts)<option value="new-products" @selected(request()->boolean('new'))>{{ $newCategoryTitle }}</option>@endif
                    @foreach ($categories as $category)
                        <option value="{{ $category['id'] }}">{{ $category['name'] }}</option>
                    @endforeach
                    @foreach ($sidebarGroups as $sidebarGroup)
                        <option value="{{ $sidebarGroup['filter'] }}">{{ $sidebarGroup['title'] }}</option>
                    @endforeach
                </select>
                <select id="filter-subkategori" aria-label="Filter subkategori produk" disabled>
                    <option value="all" data-i18n="allSubcategories">{{ app()->getLocale() === 'en' ? '-- All Subcategories --' : '-- Semua Subkategori --' }}</option>
                </select>
                <button id="reset-filters" type="button">Reset Filter</button>
            </div>

            <div class="product-catalog__layout" data-catalog-mode="{{ $catalogMode ? 'all' : 'featured' }}">
                <aside class="product-sidebar" aria-label="Kategori produk">
                    <div class="product-sidebar__heading">
                        <h2 data-i18n="categoryLabel">{{ app()->getLocale() === 'en' ? 'Product Categories' : 'Kategori Produk' }}</h2>
                        <span aria-hidden="true"></span>
                    </div>

                    <button class="product-sidebar__category product-sidebar__category--all {{ ! request()->boolean('new') && $selectedCategoryIds === [] && ! request()->filled('subcategory') ? 'is-active' : '' }}" type="button" data-category-filter="all" data-category-url="{{ route('localized.products', ['locale' => app()->getLocale()]) }}" aria-pressed="{{ ! request()->boolean('new') && $selectedCategoryIds === [] && ! request()->filled('subcategory') ? 'true' : 'false' }}" data-i18n="allCategories">{{ app()->getLocale() === 'en' ? 'All Products' : 'Semua Produk' }}</button>
                    @if ($hasNewProducts)<button class="product-sidebar__category product-sidebar__category--parent" type="button" data-category-filter="new-products" data-category-ids="new-products" data-category-title="{{ $newCategoryTitle }}" aria-pressed="{{ request()->boolean('new') ? 'true' : 'false' }}">{{ $newCategoryTitle }}</button>@endif
                    <nav class="product-sidebar__list" aria-label="Pilih kategori produk">
                        @foreach ($sidebarGroups as $groupIndex => $sidebarGroup)
                            @php
                                $sidebarCategoryIds = $sidebarGroup['category_ids'] !== '' ? $sidebarGroup['category_ids'] : $sidebarGroup['filter'];
                                $submenuId = 'product-subcategories-'.$groupIndex;
                                $isParentActive = in_array((string) $sidebarGroup['filter'], $selectedCategoryIds, true) && ! request()->filled('subcategory');
                            @endphp
                            <div class="product-sidebar__group">
                                <div class="product-sidebar__category-row">
                                    <button class="product-sidebar__category product-sidebar__category--parent {{ $isParentActive ? 'is-active' : '' }}" type="button" data-category-filter="{{ $sidebarGroup['filter'] }}" data-category-slug="{{ $sidebarGroup['slug'] }}" data-category-url="{{ route('localized.products.show', ['locale' => app()->getLocale(), 'slug' => $sidebarGroup['slug']]) }}" data-category-ids="{{ $sidebarCategoryIds }}" data-category-title="{{ $sidebarGroup['title'] }}" aria-pressed="{{ $isParentActive ? 'true' : 'false' }}">{{ $sidebarGroup['title'] }}</button>
                                    @if (count($sidebarGroup['children']))<button class="product-sidebar__toggle" type="button" data-category-toggle aria-expanded="false" aria-controls="{{ $submenuId }}" aria-label="Tampilkan subkategori {{ $sidebarGroup['title'] }}"><svg aria-hidden="true"><use href="#icon-chevron"/></svg></button>@endif
                                </div>
                                <div class="product-sidebar__children" id="{{ $submenuId }}" hidden>
                                    @foreach ($sidebarGroup['children'] as $childCategory)
                                        <button class="product-sidebar__category product-sidebar__category--child {{ in_array((string) $sidebarGroup['filter'], $selectedCategoryIds, true) && request('subcategory') === $childCategory['filter'] ? 'is-active' : '' }}" type="button" data-category-filter="{{ $sidebarGroup['filter'] }}" data-category-slug="{{ $sidebarGroup['slug'] }}" data-category-url="{{ route('localized.products.show', ['locale' => app()->getLocale(), 'slug' => $sidebarGroup['slug']]) }}" data-category-ids="{{ $sidebarCategoryIds }}" data-category-title="{{ $sidebarGroup['title'] }}" data-product-filter="{{ $childCategory['filter'] }}" aria-pressed="{{ in_array((string) $sidebarGroup['filter'], $selectedCategoryIds, true) && request('subcategory') === $childCategory['filter'] ? 'true' : 'false' }}">{{ $childCategory['label'] }} <svg aria-hidden="true"><use href="#icon-chevron"/></svg></button>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </nav>
                </aside>
                <div class="product-results-area">
                    @if ($catalogMode)<form method="GET" class="product-catalog-search"><input type="search" name="q" value="{{ request('q') }}" placeholder="{{ app()->getLocale() === 'en' ? 'Search products...' : 'Cari produk...' }}">@if(request('category'))<input type="hidden" name="category" value="{{ request('category') }}">@endif @if(request('subcategory'))<input type="hidden" name="subcategory" value="{{ request('subcategory') }}">@endif @if(request()->boolean('new'))<input type="hidden" name="new" value="1">@endif<button type="submit">{{ app()->getLocale() === 'en' ? 'Search' : 'Cari' }}</button></form>@endif
                    <p class="product-results sr-only" id="product-results" aria-live="polite"></p>
                    <h2 class="product-active-heading" id="product-active-heading"></h2>
                    <p class="product-no-matches" id="product-no-matches" data-i18n="emptyCategory" @if (! $catalogMode || $catalogPage->total() > 0) hidden @endif>{{ app()->getLocale() === 'en' ? 'No products in this category yet.' : 'Belum ada produk dalam kategori ini.' }}</p>
                    <div id="product-categories">
                        @foreach ($displayCategories as $categoryIndex => $category)
                            @if ($catalogMode && count($category['products']) === 0 && empty($category['is_preview'])) @continue @endif
                            <section class="product-category-section" data-category-filter="{{ $category['id'] }}" data-category-ids="{{ $category['id'] }}" aria-labelledby="category-group-{{ $categoryIndex }}">
                                <h3 class="product-category-section__title" id="category-group-{{ $categoryIndex }}">{{ $category['name'] }}</h3>
                                @if (count($category['products']) > 0)
                                <div class="product-grid">
                                    @foreach ($category['products'] as $product)
                                        @php
                                            $productImageName = basename($product['image']);
                                            $isDoaSevenProductImage = $productImageName === 'doa-7-new-cutout.png';
                                            $isCompactProductImage = in_array($productImageName, ['doa-10-cup.png', 'doa-3-amp-thc-meth-new.png', 'doa-3-amp-thc-mop-new.png', 'doa-3-revamp-1.png', 'doa-5-new.png', 'doa-6-new.png', 'doa-7-new.png'], true);
                                            $isAlignedDoaProductImage = in_array($productImageName, ['doa-10-cup.png', 'doa-3-amp-thc-meth-new.png', 'doa-3-amp-thc-mop-new.png', 'doa-3-revamp-1.png', 'doa-5-new.png', 'doa-6-new.png', 'doa-7-new.png'], true);
                                            $isCompactProductImageLarger = $productImageName === 'doa-3-amp-thc-mop-new.png';
                                            $compactProductImageSizeClass = match ($productImageName) {
                                                'doa-5-new.png' => ' product-card__image--compact-size-small',
                                                'doa-6-new.png' => ' product-card__image--compact-size-medium',
                                                'doa-7-new.png' => ' product-card__image--compact-size-large',
                                                default => '',
                                            };
                                            $parameterLabels = collect($product['parameters'] ?? []);
                                            $categoryLabel = $category['name'];
                                            $productUrl = !empty($product['slug'])
                                                ? route('localized.products.show.nested', ['locale' => app()->getLocale(), 'category' => $product['category_slug'] ?: $product['category_id'], 'slug' => $product['slug']])
                                                : null;
                                        @endphp
                                        <article class="product-card" data-category="{{ $product['category_id'] }}" data-subcategory="{{ $product['subcategory'] }}" data-product-id="{{ $product['id'] }}">
                                            @if ($product['logo_bottom'])
                                                <x-public-image class="product-card__watermark" :src="$product['logo_bottom']" alt="" sizes="60px"/>
                                            @endif
                                            <div class="product-card__image-wrap">
                                                @if ($product['is_new'])<span class="product-card__new">NEW</span>@endif
                                                @if ($product['image'])
                                                    @if ($productUrl)<a class="product-card__image-preview" href="{{ $productUrl }}" aria-label="{{ app()->getLocale() === 'en' ? 'View details of ' : 'Lihat detail ' }}{{ $product['name'] }}">@endif<x-public-image class="product-card__image{{ $isDoaSevenProductImage ? ' product-card__image--doa-seven-right' : '' }}{{ $isAlignedDoaProductImage ? ' product-card__image--doa-aligned' : '' }}{{ $isCompactProductImage ? ' product-card__image--compact' : '' }}{{ $isCompactProductImageLarger ? ' product-card__image--compact-larger' : '' }}{{ $compactProductImageSizeClass }}" :src="$product['image']" :alt="$product['image_alt'] ?: $product['name']" sizes="(max-width: 640px) 50vw, 25vw"/>@if ($productUrl)</a>@endif
                                                @else
                                                    <span class="product-card__image-empty">{{ app()->getLocale() === 'en' ? 'Product image unavailable' : 'Gambar produk belum tersedia' }}</span>
                                                @endif
                                                @if ($product['logo_top'])
                                                    <span class="product-card__logo"><x-public-image :src="$product['logo_top']" alt="" sizes="60px"/></span>
                                                @endif
                                            </div>
                                            <div class="product-card__content">
                                                <h4 class="product-card__title" title="{{ $product['name'] }}">@if ($productUrl)<a href="{{ $productUrl }}">{{ $product['name'] }}</a>@else{{ $product['name'] }}@endif</h4>
                                                <p class="product-card__subtitle">{{ $categoryLabel }}</p>
                                                @if ($parameterLabels->isNotEmpty())
                                                    <div class="product-card__parameters" aria-label="Parameter produk">
                                                        @foreach ($parameterLabels as $parameterLabel)
                                                            <span class="product-card__parameter-chip">{{ trim($parameterLabel) }}</span>
                                                        @endforeach
                                                    </div>
                                                @endif
                                                @if (filled($product['subcategory']) && strtolower(trim($product['subcategory'])) !== 'none')<span class="product-card__badge">{{ $product['subcategory'] }}</span>@endif
                                                <div class="product-card__actions">
                                                    <a class="product-card__buy" href="{{ $product['buy_url'] }}" target="_blank" rel="noopener noreferrer" aria-label="Beli {{ $product['name'] }}"><svg aria-hidden="true"><use href="#icon-cart"/></svg><span data-i18n="buyProduct">{{ app()->getLocale() === 'en' ? 'Buy' : 'Beli' }}</span></a>
                                                    @if (!empty($product['brochure_url']))
                                                        <button class="product-card__brochure" type="button" data-brochure-open data-brochure-name="{{ $product['name'] }}" data-brochure-request="{{ $product['brochure_url'] }}" data-brochure-preview="{{ route('localized.brochure.preview', ['locale' => app()->getLocale(), 'product' => $product['id']]) }}" aria-haspopup="dialog" aria-label="Buka brosur {{ $product['name'] }}"><svg aria-hidden="true"><use href="#icon-pdf"/></svg><span data-i18n="brochure">{{ app()->getLocale() === 'en' ? 'Brochure' : 'Brosur' }}</span></button>
                                                    @else
                                                        <button class="product-card__brochure" type="button" disabled aria-label="Brosur {{ $product['name'] }} belum tersedia"><svg aria-hidden="true"><use href="#icon-pdf"/></svg><span data-i18n="brochure">{{ app()->getLocale() === 'en' ? 'Brochure' : 'Brosur' }}</span></button>
                                                    @endif
                                                </div>
                                            </div>
                                        </article>
                                    @endforeach
                                </div>
                                @else
                                    <p class="product-category-section__empty">{{ app()->getLocale() === 'en' ? 'No products in this category yet.' : 'Belum ada produk dalam kategori ini.' }}</p>
                                @endif
                            </section>
                        @endforeach
                    </div>

                    <nav class="product-pagination" id="product-pagination" aria-label="Halaman produk">@if ($catalogMode)<span>{{ app()->getLocale() === 'en' ? 'Showing' : 'Menampilkan' }} {{ $catalogPage->firstItem() ?? 0 }}–{{ $catalogPage->lastItem() ?? 0 }} {{ app()->getLocale() === 'en' ? 'of' : 'dari' }} {{ $catalogPage->total() }}</span> @if ($catalogPage->previousPageUrl())<a href="{{ $catalogPage->previousPageUrl() }}">{{ app()->getLocale() === 'en' ? '‹ Previous' : '‹ Sebelumnya' }}</a>@endif @if ($catalogPage->nextPageUrl())<a href="{{ $catalogPage->nextPageUrl() }}">{{ app()->getLocale() === 'en' ? 'Next ›' : 'Berikutnya ›' }}</a>@endif @endif</nav>
                    @if ($isFullCatalog)
                        <a class="product-catalog__all-link public-back-button" href="{{ route('localized.products', ['locale' => app()->getLocale()]) }}">{{ app()->getLocale() === 'en' ? 'Back to Featured Products' : 'Kembali ke Produk Unggulan' }}</a>
                    @else
                        <a class="product-catalog__all-link" href="{{ route('localized.products.all', ['locale' => app()->getLocale()]) }}" data-catalog-link>{{ app()->getLocale() === 'en' ? 'View All Products' : 'Lihat Semua Produk' }}</a>
                    @endif
                </div>
            </div>
        </section>
    </main>

    <div class="product-modal" id="product-modal" hidden>
        <div class="product-modal__backdrop" data-close-modal></div>
        <div class="product-modal__dialog" role="dialog" aria-modal="true" aria-labelledby="brochure-modal-title">
            <div class="product-modal__header">
                <div class="product-modal__heading"><svg aria-hidden="true"><use href="#icon-pdf"/></svg><div><strong id="brochure-modal-title">{{ app()->getLocale() === 'en' ? 'Product Brochure' : (app()->getLocale() === 'zh' ? '产品宣传册' : 'Brosur Produk') }}</strong><span id="brochure-product-name"></span></div></div>
                <button class="product-modal__close" type="button" data-close-modal aria-label="{{ app()->getLocale() === 'en' ? 'Close brochure' : (app()->getLocale() === 'zh' ? '关闭宣传册' : 'Tutup brosur') }}"><svg aria-hidden="true"><use href="#icon-close"/></svg></button>
            </div>
            <div class="product-modal__body">
                <div class="brochure-choice" id="brochure-choice">
                    <p>{{ app()->getLocale() === 'en' ? 'Choose how to open this product brochure.' : (app()->getLocale() === 'zh' ? '选择打开此产品宣传册的方式。' : 'Pilih cara membuka brosur produk ini.') }}</p>
                    <div class="brochure-choice__actions">
                        <button id="brochure-preview-button" type="button">{{ app()->getLocale() === 'en' ? 'Preview' : (app()->getLocale() === 'zh' ? '预览' : 'Preview') }}</button>
                        <a id="brochure-request-link" href="#">{{ app()->getLocale() === 'en' ? 'Download' : (app()->getLocale() === 'zh' ? '下载' : 'Download') }}</a>
                    </div>
                </div>
                <div class="brochure-preview" id="brochure-preview" hidden>
                    <p id="brochure-preview-status">{{ app()->getLocale() === 'en' ? 'Loading preview…' : (app()->getLocale() === 'zh' ? '正在加载预览…' : 'Memuat pratinjau…') }}</p>
                    <div id="brochure-preview-pages"></div>
                </div>
            </div>
        </div>
    </div>

    <footer class="site-footer">
        @include('partials.site-footer', ['footer' => $footer])
    </footer>
</body>
</html>
