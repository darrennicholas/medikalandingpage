<div class="product-modal" id="product-modal" hidden>
    <div class="product-modal__backdrop" data-close-modal></div>
    <div class="product-modal__dialog" role="dialog" aria-modal="true" aria-labelledby="brochure-modal-title">
        <div class="product-modal__header">
            <div class="product-modal__heading">
                <svg aria-hidden="true" width="22" height="22" viewBox="0 0 24 24"><path d="M6 2h8l5 5v15H6V2Zm8 0v5h5M9 16h7M9 19h5" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/></svg>
                <div>
                    <strong id="brochure-modal-title">{{ app()->getLocale() === 'en' ? 'Product Brochure' : (app()->getLocale() === 'zh' ? '产品宣传册' : 'Brosur Produk') }}</strong>
                    <span id="brochure-product-name"></span>
                </div>
            </div>
            <button class="product-modal__close" type="button" data-close-modal aria-label="{{ app()->getLocale() === 'en' ? 'Close brochure' : (app()->getLocale() === 'zh' ? '关闭宣传册' : 'Tutup brosur') }}">
                <svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24"><path d="M5 5 19 19M19 5 5 19" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
            </button>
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
