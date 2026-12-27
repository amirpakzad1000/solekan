# Creovibe Team presentation

The public localized archive and member profile now use the supplied
page-team.html and page-team-details.html structures through the existing
Front master layout. Markup, grids, video banner, hover image layers,
social icons, profile and progress classes use the existing template
CSS/JS. The Team-only stylesheet mirrors physical offsets for RTL and
handles longer real member/social content, without touching shared CSS.

No database migration, new Composer package, controller, route, DTO,
admin form or inquiry endpoint change is required. Existing metadata,
JSON-LD and locale URLs are kept. Real uploaded Media conversions remain
preferred; the old missing fallback paths are replaced with the verified
Creovibe neutral card/portrait placeholders. A member without an uploaded
image therefore does not receive another person's photograph.

The archive no longer renders the old About/marketing/testimonial sections
that are absent from the supplied Team Grid. For profiles, the stored
bio, skills, expertise, work history and authored article links are
retained where available. Demo age, blood group, address, subject and
budget fields are not invented. The optional website and existing
name/email/message form still submit through the Laravel Team Inquiry
route with CSRF, native validation, old values, errors and success
feedback. Do not load the demo custom-contact.js/sendmail handler for
this form. Biography display allows existing safe formatting but strips
all HTML attributes and active elements.

After switching to the branch:

```sh
php artisan config:clear
php artisan view:clear
php artisan tinker --execute="app(\Studiobarg\Team\Domain\Services\TeamCacheManagerInterface::class)->flushTeamCache();"
```

The targeted cache flush invalidates previously cached team DTOs whose
fallback URLs may still point at the old theme. Start the configured cache
service first (e.g. Redis if used). No build is required for these Blade
views because they use the existing Creovibe assets in public/front/assets.
Check both /fa/team and /en/team and follow a real member link on each.

Use a separate test database for feature tests:

```sh
php artisan test --filter=TeamFrontAndHomepageTest
php artisan test --filter=TeamBiographyHtmlTest
```

The previous feature tests still cover active bilingual members, the
inquiry persistence and events, and homepage navigation; selectors now
assert the supplied Creovibe markup. Additional tests cover empty states,
preserved inquiry fields/errors, and biography output safety. PHP/Composer
are not available in the editing environment; actual Laravel rendering,
PHPUnit, visual comparisons and local integration require the user's
environment.
