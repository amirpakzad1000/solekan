{{-- Article Dynamic Multi-Locale Auto Slug Generator --}}
<script>
/**
 * ArticleAutoSlug: Enterprise-grade ES6 class for translatable slug auto-generation.
 * Supports dirty-state tracking per locale, UTF-8 Persian/Arabic sanitization,
 * and dynamic multi-language tab handling without hardcoded language keys.
 */
class ArticleAutoSlug {
    constructor(options = {}) {
        this.sourceSelector  = options.sourceSelector  || '[data-slug-source]';
        this.targetSelector  = options.targetSelector  || '[data-slug-target]';
        this.refreshSelector = options.refreshSelector || '[data-slug-refresh]';
        this.dirtyLocales    = new Set();
        this.init();
    }

    init() {
        const sources = document.querySelectorAll(this.sourceSelector);

        sources.forEach(sourceInput => {
            const locale = sourceInput.dataset.slugSource;
            if (!locale) return;

            const targetInput = document.querySelector(`${this.targetSelector}[data-slug-target="${locale}"]`);
            if (!targetInput) return;

            // Mark as dirty if target already has an initial value (e.g., edit mode)
            if (targetInput.value.trim() !== '') {
                this.dirtyLocales.add(locale);
            }

            // Dirty state tracking on manual edit
            targetInput.addEventListener('input', () => {
                const currentVal = targetInput.value.trim();
                if (currentVal !== '') {
                    this.dirtyLocales.add(locale);
                } else {
                    // When cleared, unlock and resume auto-generation
                    this.dirtyLocales.delete(locale);
                }
            });

            // Auto-generate slug from source title while typing
            sourceInput.addEventListener('input', () => {
                if (!this.dirtyLocales.has(locale)) {
                    targetInput.value = this.slugify(sourceInput.value, locale);
                    targetInput.dispatchEvent(new Event('change', { bubbles: true }));
                }
            });

            // Optional manual regenerate button
            const refreshBtn = document.querySelector(`${this.refreshSelector}[data-slug-refresh="${locale}"]`);
            if (refreshBtn) {
                refreshBtn.addEventListener('click', (e) => {
                    e.preventDefault();
                    this.dirtyLocales.delete(locale);
                    targetInput.value = this.slugify(sourceInput.value, locale);
                    targetInput.dispatchEvent(new Event('change', { bubbles: true }));
                    targetInput.focus();
                });
            }
        });
    }

    /**
     * Converts raw title text to a clean URL slug based on locale and script type.
     *
     * @param {string} text Raw text
     * @param {string} locale Language code (e.g. 'fa', 'en', 'ar')
     * @returns {string} Sanitized URL slug
     */
    slugify(text, locale) {
        if (!text || typeof text !== 'string') {
            return '';
        }

        let clean = text.trim();

        // 1. Remove control & zero-width non-joiner characters
        clean = clean.replace(/[\u200B-\u200D\uFEFF\u200E\u200F]/g, ' ');

        // 2. Persian / Arabic script handling
        const hasPersianOrArabic = /[\u0600-\u06FF\u0750-\u077F\u08A0-\u08FF]/.test(clean);

        if (locale === 'fa' || hasPersianOrArabic) {
            clean = clean
                .replace(/[\s\-_]+/g, '-')                           // Convert whitespace & underscores to hyphens
                .replace(/[^\u0600-\u06FFa-zA-Z0-9\-]/g, '')        // Keep Persian letters, Latin letters, numbers, and hyphens
                .replace(/-+/g, '-')                                 // Collapse consecutive hyphens
                .replace(/^-+|-+$/g, '');                            // Trim leading/trailing hyphens
        } else {
            // 3. Latin / Standard handling
            clean = clean
                .toLowerCase()
                .replace(/[\s\-_]+/g, '-')
                .replace(/[^a-z0-9\-]/g, '')
                .replace(/-+/g, '-')
                .replace(/^-+|-+$/g, '');
        }

        return clean;
    }
}

// Instantiate on DOM ready
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => new ArticleAutoSlug());
} else {
    new ArticleAutoSlug();
}
</script>
