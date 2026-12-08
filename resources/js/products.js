const categorySelect = document.querySelector('#filter-kategori');
const subcategorySelect = document.querySelector('#filter-subkategori');
const resetFilters = document.querySelector('#reset-filters');
const productResults = document.querySelector('#product-results');
const productPagination = document.querySelector('#product-pagination');
const productActiveHeading = document.querySelector('#product-active-heading');
const productNoMatches = document.querySelector('#product-no-matches');
const productResultsArea = document.querySelector('.product-results-area');
const productSections = Array.from(document.querySelectorAll('.product-category-section'));
const categoryFilterButtons = Array.from(document.querySelectorAll('button[data-category-filter]'));
const categoryToggleButtons = Array.from(document.querySelectorAll('[data-category-toggle]'));
const brochureModal = document.querySelector('#product-modal');

const expandCategoryChildren = (parentButton) => {
    const toggleButton = parentButton.closest('.product-sidebar__category-row')?.querySelector('[data-category-toggle]');
    const childCategories = toggleButton ? document.getElementById(toggleButton.getAttribute('aria-controls')) : null;
    if (!toggleButton || !childCategories || childCategories.childElementCount === 0) return;

    categoryToggleButtons.forEach((otherButton) => {
        const otherChildren = document.getElementById(otherButton.getAttribute('aria-controls'));
        const shouldExpand = otherButton === toggleButton;
        otherButton.setAttribute('aria-expanded', String(shouldExpand));
        if (otherChildren) otherChildren.hidden = !shouldExpand;
    });
};

const pathCategory = (() => {
    const match = window.location.pathname.match(/\/produk\/([^/]+)\/?$/);
    return match && match[1] !== 'semua' ? decodeURIComponent(match[1]) : '';
})();
const selectedCategoryTokens = (new URLSearchParams(window.location.search).get('category') || pathCategory)
    .split(',')
    .filter(Boolean);
if (selectedCategoryTokens.length > 0) {
    const selectedParent = Array.from(document.querySelectorAll('.product-sidebar__category--parent')).find((parentButton) =>
        (parentButton.dataset.categoryIds || '').split(',').some((categoryId) => selectedCategoryTokens.includes(categoryId))
        || (parentButton.dataset.categorySlug && selectedCategoryTokens.includes(parentButton.dataset.categorySlug)),
    );
    if (selectedParent) expandCategoryChildren(selectedParent);
}

if (categorySelect && subcategorySelect && resetFilters && productResults && productPagination && document.querySelector('.product-catalog__layout')?.dataset.catalogMode !== 'all') {
    const pageSize = 12;
    const catalogMode = document.querySelector('.product-catalog__layout')?.dataset.catalogMode === 'all';
    const productEntries = productSections.flatMap((section) =>
        Array.from(section.querySelectorAll('.product-card'), (card) => ({ card, section })),
    );
    let currentPage = 1;
    let selectedProductFilter = '';

    const isEnglish = () => document.documentElement.lang === 'en';
    const isChinese = () => document.documentElement.lang === 'zh-CN' || document.documentElement.lang === 'zh';

    const getActiveFilterButton = () => categoryFilterButtons.find((button) =>
        button.dataset.categoryFilter === categorySelect.value
        && (button.dataset.productFilter || '') === selectedProductFilter,
    );

    const getSelectedCategoryIds = () => {
        const activeFilterButton = getActiveFilterButton();
        const categoryIds = activeFilterButton?.dataset.categoryIds || activeFilterButton?.dataset.categoryFilter || '';

        return categoryIds.split(',').filter(Boolean);
    };

    const syncCategoryNavigation = () => {
        const activeFilterButton = getActiveFilterButton();
        const isAllProducts = categorySelect.value === 'all';

        categoryFilterButtons.forEach((button) => {
            const isSelectedCategory = button.dataset.categoryFilter === categorySelect.value;
            const isSelectedProduct = (button.dataset.productFilter || '') === selectedProductFilter;
            const isActive = isSelectedCategory && isSelectedProduct;

            button.classList.toggle('is-active', isActive);
            button.setAttribute('aria-pressed', String(isActive));
        });

        productActiveHeading.hidden = isAllProducts;
        productActiveHeading.textContent = isAllProducts
            ? ''
            : activeFilterButton?.dataset.categoryTitle || activeFilterButton?.textContent.trim() || '';
        productResultsArea.classList.toggle('is-category-filtered', !isAllProducts);
        const catalogLink = document.querySelector('[data-catalog-link]');
        if (catalogLink) {
            const url = new URL(catalogLink.href);
            const ids = getSelectedCategoryIds().filter((id) => /^\d+$/.test(id));
            const isNewCategory = categorySelect.value === 'new-products';
            if (isNewCategory) {
                url.searchParams.set('new', '1');
                url.searchParams.delete('category');
            } else {
                url.searchParams.delete('new');
                if (!isAllProducts && ids.length) url.searchParams.set('category', ids.join(','));
                else url.searchParams.delete('category');
            }
            if (selectedProductFilter) url.searchParams.set('subcategory', selectedProductFilter);
            else url.searchParams.delete('subcategory');
            catalogLink.href = url.toString();
        }
    };

    const populateSubcategories = () => {
        const selectedCategoryIds = getSelectedCategoryIds();
        const subcategories = [...new Set(productEntries
            .filter(({ card }) => categorySelect.value === 'all' || selectedCategoryIds.includes(card.dataset.category))
            .map(({ card }) => card.dataset.subcategory))]
            .filter(Boolean);

        subcategorySelect.replaceChildren();
        const allOption = document.createElement('option');
        allOption.value = 'all';
        allOption.textContent = isChinese() ? '-- 所有子类别 --' : (isEnglish() ? '-- All Subcategories --' : '-- Semua Subkategori --');
        subcategorySelect.appendChild(allOption);

        subcategories.forEach((subcategory) => {
            const option = document.createElement('option');
            option.value = subcategory;
            option.textContent = subcategory;
            subcategorySelect.appendChild(option);
        });

        subcategorySelect.disabled = subcategories.length === 0;
    };

    const pageNumbers = (totalPages) => {
        if (totalPages <= 7) {
            return Array.from({ length: totalPages }, (_, index) => index + 1);
        }

        const visible = new Set([1, totalPages, currentPage - 1, currentPage, currentPage + 1]);
        const pages = [...visible].filter((page) => page >= 1 && page <= totalPages).sort((first, second) => first - second);
        const result = [];

        pages.forEach((page, index) => {
            if (index > 0 && page - pages[index - 1] > 1) {
                result.push('…');
            }

            result.push(page);
        });

        return result;
    };

    const addPageButton = (label, page, disabled = false, active = false) => {
        const button = document.createElement('button');
        button.type = 'button';
        button.className = `product-pagination__button${active ? ' is-active' : ''}`;
        button.textContent = label;
        button.disabled = disabled;
        button.setAttribute('aria-label', typeof page === 'number' ? `Halaman ${page}` : label);

        if (active) {
            button.setAttribute('aria-current', 'page');
        }

        button.addEventListener('click', () => {
            currentPage = page;
            renderProducts();
            const top = document.querySelector('#product-categories').getBoundingClientRect().top + window.scrollY - 95;
            window.scrollTo({ top, behavior: 'smooth' });
        });

        productPagination.appendChild(button);
    };

    const renderProducts = () => {
        const selectedCategory = categorySelect.value;
        const selectedSubcategory = subcategorySelect.value;
        const selectedCategoryIds = getSelectedCategoryIds();
        const newIds = new Set(productEntries.filter(({ section }) => section.dataset.categoryFilter === 'new-products').map(({ card }) => card.dataset.productId));
        const matchingEntries = productEntries.filter(({ card }) =>
            (selectedCategory === 'new-products' ? card.closest('.product-category-section')?.dataset.categoryFilter === 'new-products' :
                (selectedCategory === 'all' || selectedCategoryIds.includes(card.dataset.category)) && (selectedCategory !== 'all' || card.closest('.product-category-section')?.dataset.categoryFilter === 'new-products' || !newIds.has(card.dataset.productId)) && (selectedCategory === 'all' || card.closest('.product-category-section')?.dataset.categoryFilter !== 'new-products'))
            && (selectedSubcategory === 'all' || card.dataset.subcategory === selectedSubcategory)
            && (!selectedProductFilter || card.dataset.subcategory === selectedProductFilter),
        );
        const shouldPaginate = catalogMode;
        const totalPages = shouldPaginate ? Math.ceil(matchingEntries.length / pageSize) : 1;
        currentPage = Math.min(currentPage, Math.max(totalPages, 1));
        const firstIndex = (currentPage - 1) * pageSize;
        const visibleEntries = shouldPaginate
            ? matchingEntries.slice(firstIndex, firstIndex + pageSize)
            : matchingEntries;
        const visibleCards = new Set(visibleEntries.map(({ card }) => card));

        productEntries.forEach(({ card }) => {
            card.hidden = !visibleCards.has(card);
        });

        productSections.forEach((section) => {
            const hasVisibleCard = visibleEntries.some((entry) => entry.section === section);
            section.hidden = !hasVisibleCard;
        });

        productNoMatches.hidden = matchingEntries.length > 0;

        productResults.replaceChildren();
        const count = document.createElement('strong');
        count.textContent = String(matchingEntries.length);
        productResults.append(
            document.createTextNode(isChinese() ? '显示 ' : (isEnglish() ? 'Showing ' : 'Menampilkan ')),
            count,
            document.createTextNode(isChinese() ? ' 件产品' : (isEnglish() ? ' products' : ' produk')),
        );

        if (selectedCategory !== 'all') {
            const categoryName = categorySelect.selectedOptions[0].textContent;
            const highlight = document.createElement('span');
            highlight.className = 'product-results__highlight';
            highlight.textContent = categoryName;
            productResults.append(document.createTextNode(isChinese() ? '，类别：' : (isEnglish() ? ' in ' : ' di kategori ')), highlight);
        }

        if (selectedSubcategory !== 'all') {
            const highlight = document.createElement('span');
            highlight.className = 'product-results__highlight';
            highlight.textContent = selectedSubcategory;
            productResults.append(document.createTextNode(isChinese() ? '，子类别：' : (isEnglish() ? ' subcategory ' : ' subkategori ')), highlight);
        }

        productPagination.replaceChildren();
        productPagination.hidden = !shouldPaginate || totalPages <= 1;
        syncCategoryNavigation();

        if (totalPages > 1) {
            const pageInfo = document.createElement('p');
            pageInfo.className = 'product-pagination__info';
            const firstVisible = firstIndex + 1;
            const lastVisible = Math.min(firstIndex + pageSize, matchingEntries.length);
            pageInfo.textContent = isEnglish()
                ? `Showing ${firstVisible}–${lastVisible} of ${matchingEntries.length} products`
                : (isChinese()
                    ? `显示第 ${firstVisible}–${lastVisible} 件，共 ${matchingEntries.length} 件产品`
                    : `Menampilkan ${firstVisible}–${lastVisible} dari ${matchingEntries.length} produk`);
            productPagination.appendChild(pageInfo);

            addPageButton(isChinese() ? '‹ 上一页' : (isEnglish() ? '‹ Previous' : '‹ Prev'), currentPage - 1, currentPage === 1);
            pageNumbers(totalPages).forEach((page) => {
                if (page === '…') {
                    const dots = document.createElement('span');
                    dots.className = 'product-pagination__dots';
                    dots.textContent = page;
                    productPagination.appendChild(dots);
                } else {
                    addPageButton(String(page), page, false, page === currentPage);
                }
            });
            addPageButton(isChinese() ? '下一页 ›' : 'Next ›', currentPage + 1, currentPage === totalPages);
        }
    };

    categorySelect.addEventListener('change', () => {
        selectedProductFilter = '';
        populateSubcategories();
        currentPage = 1;
        renderProducts();
    });

    subcategorySelect.addEventListener('change', () => {
        selectedProductFilter = '';
        currentPage = 1;
        renderProducts();
    });

    resetFilters.addEventListener('click', () => {
        categorySelect.value = 'all';
        selectedProductFilter = '';
        populateSubcategories();
        currentPage = 1;
        renderProducts();
    });

    categoryFilterButtons.forEach((button) => {
        button.addEventListener('click', () => {
            categorySelect.value = button.dataset.categoryFilter;
            selectedProductFilter = button.dataset.productFilter || '';
            populateSubcategories();
            subcategorySelect.value = button.dataset.subcategoryFilter || 'all';
            currentPage = 1;
            renderProducts();
        });
    });

    categoryToggleButtons.forEach((button) => {
        button.addEventListener('click', () => {
            const isExpanded = button.getAttribute('aria-expanded') === 'true';
            const childCategories = document.querySelector(`#${button.getAttribute('aria-controls')}`);

            if (!isExpanded) {
                categoryToggleButtons.forEach((otherButton) => {
                    if (otherButton === button) {
                        return;
                    }

                    otherButton.setAttribute('aria-expanded', 'false');
                    document.querySelector(`#${otherButton.getAttribute('aria-controls')}`).hidden = true;
                });
            }

            button.setAttribute('aria-expanded', String(!isExpanded));
            childCategories.hidden = isExpanded;
        });
    });

    populateSubcategories();
    renderProducts();
}

if (document.querySelector('.product-catalog__layout')?.dataset.catalogMode === 'all') {
    const savedScroll = sessionStorage.getItem('product-catalog-scroll');
    if (savedScroll !== null) {
        sessionStorage.removeItem('product-catalog-scroll');
        const restoreScroll = () => window.scrollTo({ top: Number(savedScroll), behavior: 'instant' });
        restoreScroll();
        window.addEventListener('load', restoreScroll, { once: true });
    }
    const setSidebarExpanded = (toggleButton, expanded) => {
        categoryToggleButtons.forEach((otherButton) => {
            const shouldExpand = otherButton === toggleButton && expanded;
            otherButton.setAttribute('aria-expanded', String(shouldExpand));
            const otherChildren = document.getElementById(otherButton.getAttribute('aria-controls'));
            if (otherChildren) otherChildren.hidden = !shouldExpand;
        });
    };

    document.querySelectorAll('button[data-category-filter]').forEach((button) => {
        button.addEventListener('click', () => {
            if (button.dataset.categoryFilter === 'all') {
                const allUrl = new URL(button.dataset.categoryUrl || window.location.href);
                const currentUrl = new URL(window.location.href);
                const isAllView = (currentUrl.pathname === allUrl.pathname || currentUrl.pathname.endsWith('/produk/semua'))
                    && !currentUrl.searchParams.has('category')
                    && !currentUrl.searchParams.has('subcategory')
                    && !currentUrl.searchParams.has('new')
                    && !currentUrl.searchParams.has('q')
                    && !currentUrl.searchParams.has('page');

                if (isAllView) {
                    document.querySelector('#product-categories')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
                    return;
                }

                allUrl.search = '';
                allUrl.hash = 'product-categories';
                sessionStorage.setItem('skip-public-page-transition', '1');
                window.location.assign(allUrl);
                return;
            }

            const categoryUrl = button.dataset.categoryUrl || '';
            if (categoryUrl) {
                const url = new URL(categoryUrl, window.location.origin);
                url.searchParams.delete('new');
                url.searchParams.delete('category');
                if (button.dataset.productFilter) url.searchParams.set('subcategory', button.dataset.productFilter);
                else url.searchParams.delete('subcategory');
                const search = new URL(window.location.href).searchParams.get('q');
                if (search) url.searchParams.set('q', search);
                url.searchParams.delete('page');
                url.hash = 'product-categories';
                sessionStorage.setItem('product-catalog-scroll', String(window.scrollY));
                sessionStorage.setItem('skip-public-page-transition', '1');
                window.location.assign(url);
                return;
            }

            const url = new URL(window.location.href);
            const categorySlug = button.dataset.categorySlug || '';
            const category = button.dataset.categoryIds || button.dataset.categoryFilter;
            if (button.dataset.categoryFilter === 'new-products') {
                url.searchParams.set('new', '1');
                url.searchParams.delete('category');
            } else {
                url.searchParams.delete('new');
                if (category && category !== 'all') url.searchParams.set('category', categorySlug || category);
                else url.searchParams.delete('category');
            }
            if (button.dataset.productFilter) url.searchParams.set('subcategory', button.dataset.productFilter);
            else url.searchParams.delete('subcategory');
            url.searchParams.delete('page');
            sessionStorage.setItem('product-catalog-scroll', String(window.scrollY));
            sessionStorage.setItem('skip-public-page-transition', '1');
            window.location.assign(url);
        });
    });
    document.querySelectorAll('[data-category-toggle]').forEach((button) => {
        button.addEventListener('click', () => {
            setSidebarExpanded(button, button.getAttribute('aria-expanded') !== 'true');
        });
    });
}

if (brochureModal) {
    const choice = brochureModal.querySelector('#brochure-choice');
    const preview = brochureModal.querySelector('#brochure-preview');
    const previewStatus = brochureModal.querySelector('#brochure-preview-status');
    const previewPages = brochureModal.querySelector('#brochure-preview-pages');
    const previewButton = brochureModal.querySelector('#brochure-preview-button');
    const requestLink = brochureModal.querySelector('#brochure-request-link');
    const productName = brochureModal.querySelector('#brochure-product-name');
    const closeButton = brochureModal.querySelector('.product-modal__close');
    const isEnglish = () => document.documentElement.lang === 'en';
    const isChinese = () => document.documentElement.lang === 'zh-CN' || document.documentElement.lang === 'zh';
    const messages = () => ({
        loading: isChinese() ? '正在加载预览…' : (isEnglish() ? 'Loading preview…' : 'Memuat pratinjau…'),
        failed: isChinese()
            ? '无法加载宣传册预览，请重试。'
            : (isEnglish() ? 'The brochure preview could not be loaded. Please try again.' : 'Pratinjau brosur tidak dapat dimuat. Silakan coba lagi.'),
        page: (number) => isChinese()
            ? `宣传册第 ${number} 页`
            : (isEnglish() ? `Brochure page ${number}` : `Halaman ${number} brosur`),
    });
    let previousFocus;
    let previewUrl = '';
    let previewRequest = 0;

    const resetModal = () => {
        choice.hidden = false;
        preview.hidden = true;
        previewPages.replaceChildren();
        previewStatus.hidden = false;
        previewStatus.textContent = messages().loading;
    };

    const openModal = (button) => {
        previewUrl = button.dataset.brochurePreview || '';
        productName.textContent = button.dataset.brochureName || '';
        requestLink.href = button.dataset.brochureRequest || '#';
        resetModal();
        previousFocus = button;

        const directPreview = button.hasAttribute('data-brochure-direct');
        if (directPreview) {
            choice.hidden = true;
            preview.hidden = false;
        }

        brochureModal.hidden = false;
        document.body.classList.add('modal-open');

        if (directPreview) {
            closeButton?.focus();
            showPreview();
        } else {
            previewButton.focus();
        }
    };

    const closeModal = () => {
        brochureModal.hidden = true;
        previewRequest += 1;
        document.body.classList.remove('modal-open');
        previousFocus?.focus();
    };

    const showPreview = async () => {
        if (!previewUrl) return;

        choice.hidden = true;
        preview.hidden = false;
        previewPages.replaceChildren();
        previewStatus.hidden = false;
        previewStatus.textContent = messages().loading;
        const request = ++previewRequest;

        try {
            const response = await fetch(previewUrl, { headers: { Accept: 'application/json' } });
            if (!response.ok) throw new Error('preview');

            const data = await response.json();
            if (request !== previewRequest) return;

            const pages = Array.isArray(data.pages) ? data.pages : [];
            if (pages.length === 0) {
                previewStatus.textContent = data.message || messages().failed;
                return;
            }

            pages.forEach((page, index) => {
                const image = document.createElement('img');
                image.src = page.url;
                image.alt = messages().page(Number(page.number) || index + 1);
                image.loading = index === 0 ? 'eager' : 'lazy';
                previewPages.appendChild(image);
            });
            previewStatus.hidden = true;
        } catch {
            if (request !== previewRequest) return;
            previewStatus.textContent = messages().failed;
        }
    };

    document.querySelectorAll('[data-brochure-open]').forEach((button) => {
        button.addEventListener('click', () => openModal(button));
    });
    previewButton?.addEventListener('click', showPreview);
    brochureModal.addEventListener('click', (event) => {
        if (event.target.closest('[data-close-modal]')) closeModal();
    });
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !brochureModal.hidden) closeModal();
    });
}
