{{-- استایل‌های مشترک صفحات ایجاد و ویرایش مقاله --}}
<style>
    .article-form-page .article-create-layout {
        margin-left: 0;
        margin-right: 0;
    }
    .article-form-page .article-create-main,
    .article-form-page .article-create-sidebar {
        padding-left: 0;
        padding-right: 0;
    }
    .article-form-page .form-group label {
        font-weight: 600;
        color: #2c3e50;
        margin-bottom: 0.35rem;
    }
    .article-form-page .form-control {
        border-radius: 0.375rem;
        border-color: #dee2e6;
    }
    .article-form-page .form-control:focus {
        border-color: #1b7cfc;
        box-shadow: 0 0 0 0.2rem rgba(27, 124, 252, 0.15);
    }
    .article-form-page .article-sidebar-card--actions {
        border-top: 3px solid #1b00ff;
        background: #fdfdfd;
    }
    @media (min-width: 992px) {
        .article-form-page .article-sidebar-card {
            border-radius: 0.5rem;
            border: 1px solid rgba(0,0,0,0.06);
            box-shadow: 0 2px 12px rgba(0,0,0,0.06);
        }
        .article-form-page .article-sidebar-card--actions {
            position: sticky;
            top: calc(var(--admin-header-offset, 70px) + 15px);
            z-index: 10;
        }
        .article-form-page .article-create-sidebar .card-box {
            margin-bottom: 25px;
        }
    }
    @media (max-width: 991.98px) {
        .article-form-page .article-create-sidebar { order: -1; }
        .article-form-page .article-sidebar-card {
            border-radius: 0.5rem;
            box-shadow: 0 2px 8px rgba(0,0,0,0.06);
        }
        .article-form-page .article-sidebar-card h5 { font-size: 1.1rem; }
    }
    .article-form-page .article-sidebar-card .form-text.text-muted {
        font-size: 0.8rem;
        margin-top: 0.25rem;
    }
    .article-form-page .article-sidebar-card hr {
        border-color: rgba(0,0,0,0.06);
    }
    .article-form-page .article-sidebar-card h5 {
        font-weight: 600;
        color: #2c3e50;
    }
    .article-form-page .article-featured-image-preview img {
        object-fit: contain;
    }
    /* ادیتور بدنه Editor.js */
    .article-form-page #article-body-editor,
    .article-form-page #article-body-en-editor {
        min-height: 450px;
    }
    .article-form-page .article-editor-accordion {
        border: 1px solid #e2e8f0;
        border-radius: .5rem;
    }
    .article-form-page .article-editor-accordion > summary {
        cursor: pointer;
        font-weight: 600;
        padding: 1rem 1.25rem;
        color: #2c3e50;
    }
    .article-form-page .article-editor-accordion > summary:focus-visible {
        outline: 2px solid #1b7cfc;
        outline-offset: -2px;
    }
    .article-form-page .article-editor-section {
        border-top: 1px solid #e2e8f0;
        padding: 1.25rem;
        min-width: 0;
    }
    @media (min-width: 992px) {
        .article-form-page .article-create-main { padding-inline-end: .75rem; }
    }
</style>
