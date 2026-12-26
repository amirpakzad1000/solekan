# Phase 7 — localized FAQ and live editorial drafts

Requires the prior article phases, including phase 6 hotfix. Run migrations before opening article views:
    
    php artisan migrate
    php artisan optimize:clear
    php artisan route:list --name=admin.articles.editorial
    php artisan test modules/studiobarg/Article/tests/Feature/ArticleLifecycleTest.php
    php artisan test modules/studiobarg/Article/tests/Feature/ArticleEditorialTest.php

Two new article-owned tables: `article_faqs` (ordered plain-text questions and answers per article/locale) and `article_live_edits` (one private pending working copy per public article/locale, optimistic version and live source hash). No new module or new Editor.js dependency. Existing `article_revisions` records approval, rejection, discard, and FAQ changes. FAQ audit snapshots are not automatically restored with translation history.

Author: open article workflow, then choose a language. For a draft/rejected article, manage FAQ directly. For a live translation, create a working copy, save the content/FAQ, then submit it for review. A manager can filter the workflow list by pending live edits, compare the saved draft against the public content, reject with a note or approve. Only approval changes public data. A stale copy cannot overwrite an independent direct edit: withdraw/discard and create a fresh copy. A stale browser form cannot overwrite another saved version.

Approval preserves the article ID, slug, canonical/robots and other explicit SEO settings, categories, links, media relationships, publication date, and status. It updates title, excerpt, body, Editor.js delta and FAQ for the selected language; a new language must first be added using normal article management. The article translation modification date and cache invalidation are updated at approval. Existing manager-only direct edit remains available for legacy/urgent cases; conflict detection prevents a previously staged version from silently overwriting such changes. A working copy is not a full-site or media-library draft: uploading new media may still create a media asset, but the article's public references do not change until approval.

The existing front FAQ accordion consumes the same stored locale rows as FAQ structured data and public detail API. FAQ markup does not guarantee rich search results. The legacy detail resource was corrected to serialize its actual DTO arrays and the public slug route checks publication readiness. Existing summary/list API shapes and Editor.js/Vite/CSP files are unchanged.

Staging covers already-public translations only. FAQ management for ordinary drafts remains available. Assignments, notifications, scheduled approval of live edits, and automatic three-way merging are not included. Test the admin screens and both languages in the actual Laravel environment before deployment.
