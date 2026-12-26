# Phase 9 — browser recovery and editorial checks

## Behaviour
- The main create/edit form and single-locale staged edit form use the existing Editor.js entry, with a browser-local backup after about 900 ms of inactivity (and a periodic check for programmatic widget changes).
- The backup is scoped by signed-in account and form/article (and staged locale), valid for 24 hours, and capped at two million JSON characters. Content and FAQ rows, SEO, tags/relations and applicable editing settings are recovered; file selections, featured-image selector, workflow status, CSRF, stage version and source hash are not restored.
- Recovery is explicit. A server revision difference and competing tabs warn the editor. The existing version/permission checks remain on the server. Disabling local backups or discarding a backup retains the live form text. Local storage is not encrypted; use the off switch on shared devices.
- A successful server redirect flashes only a key and per-snapshot token. The result view removes the corresponding browser backup only if the stored token still matches; validation or failed requests do not clear it. Server persistence/publication still requires the existing Save action.
- Advisory live checks use current form fields and text, not an SEO ranking score. The saved health view retains taxonomy-based internal-link suggestions, and checks at most 20 unique same-site destinations. Known article detail routes are compared with the central slug resolver, public article status and public locale; other routes/old aliases need manual review. No HTTP crawler is included.

## Verify locally
```sh
npm run build
php artisan view:clear
node --test tests/js/article-editor.test.mjs
php artisan test modules/studiobarg/Article/tests/Feature/ArticleEditorialTest.php
```

Manual checks (in a browser with the normal admin assets):
1. Open a new article, type Persian and English title/body, set SEO, add and reorder FAQs, select tags. Wait for the local-saved status. Reload; explicitly recover the draft and verify Editor.js blocks and FAQ order.
2. Remove all Persian FAQs, wait, reload/recover; English FAQs remain separate. Remove all tags and verify recovery preserves an empty selection.
3. Trigger invalid submission, fix the errors, save successfully; the local backup remains on invalid response and disappears after the successful detail redirect.
4. Open two tabs for the same article; change both after one snapshot exists. Verify explicit recovery/discard is offered and the other tab's newer record is not silently cleared. Use a second account to verify the UI does not offer that first account's draft.
5. Turn off local backup, change content, attempt to navigate away: the browser's unsaved-changes warning still applies. Storage-denied/quota failure must not prevent manual save.
6. In a published article's staged English/Persian version, repeat recovery. Public article content must stay unchanged until the existing approval workflow.
7. Enter a long text, headings and internal/invalid links; check the advisory panel, then review the saved health report. Inspect real public article links and draft/missing destinations; the reports do not claim HTTP 200/404.
