{{-- Section Management Styles --}}
<style>
    .sections-list .section-item {
        border: 1px solid #e0e0e0;
        border-radius: 4px;
        transition: box-shadow 0.2s ease;
    }

    .sections-list .section-item:hover {
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
    }

    .section-drag-handle {
        cursor: grab;
        padding: 4px 8px;
        font-size: 1.1rem;
    }

    .section-drag-handle:active {
        cursor: grabbing;
    }

    .section-item-ghost {
        opacity: 0.4;
        background: #e3f2fd;
        border: 2px dashed #1976d2;
    }

    .section-title {
        font-size: 0.95rem;
    }

    .section-actions .btn {
        margin-left: 4px;
    }

    .gallery-items-container,
    .features-items-container {
        max-height: 400px;
        overflow-y: auto;
    }

    .gallery-item,
    .feature-item {
        background-color: #f8f9fa;
        border: 1px solid #dee2e6;
    }

    .section-type-fields .form-group:last-child {
        margin-bottom: 0;
    }

    /* Modal scrollable body */
    #addSectionModal .modal-body,
    #editSectionModal .modal-body {
        max-height: 70vh;
        overflow-y: auto;
    }

    /* Multi-modal stacking: Media Selector opens over section modals seamlessly */
    body.modal-open {
        overflow: hidden !important;
    }
</style>
