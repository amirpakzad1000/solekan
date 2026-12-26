# Media Helper Functions - Usage Guide

## Overview

The Media module provides secure helper functions for displaying media in public frontend contexts. These helpers **never serve original images** and always use conversions (with watermarks when applicable).

---

## 🔒 Security First

**CRITICAL:** Never use `$media->getUrl()` or `getFirstMediaUrl()` without a conversion parameter in public frontend. Always use these helpers instead.

❌ **BAD (Insecure):**
```php
<img src="{{ $property->getFirstMediaUrl('images') }}"> // Serves original!
<img src="{{ $media->getUrl() }}">                       // Serves original!
```

✅ **GOOD (Secure):**
```php
<img src="{{ media_public_url_for_property($property) }}">
<img src="{{ media_public_url($media, 'public') }}">
```

---

## 📚 Helper Functions

### 1. `media_public_url()`

Get URL for a single media item.

**Signature:**
```php
media_public_url(
    Media $media, 
    string $preferredConversion = 'public'
): string
```

**Conversion Priority:**
- `public` → `list` → `preview` → placeholder

**Usage:**
```php
// In Blade views
<img src="{{ media_public_url($media, 'public') }}" alt="Image">

// With different conversion
<img src="{{ media_public_url($media, 'thumb') }}" alt="Thumbnail">

// Null-safe (returns placeholder)
<img src="{{ media_public_url(null) }}" alt="Fallback">
```

---

### 2. `media_public_url_for_model()`

Get URL for first media in a model's collection.

**Signature:**
```php
media_public_url_for_model(
    object $model, 
    string $collection, 
    string $preferredConversion = 'public'
): ?string
```

**Returns:** URL string or `null` if no media (use placeholder in view).

**Usage:**
```php
// User avatar
@php
    $avatarUrl = media_public_url_for_model($user, 'avatar', 'thumb') 
                 ?? asset('images/default-avatar.png');
@endphp
<img src="{{ $avatarUrl }}" alt="{{ $user->name }}">

// Agency logo
<img src="{{ media_public_url_for_model($agency, 'logo', 'preview') ?? asset('images/default-logo.png') }}">

// Category featured image
<img src="{{ media_public_url_for_model($category, 'featured_image', 'list') ?? asset('images/placeholder.jpg') }}">
```

---

### 3. `media_public_url_for_property()`

Get URL for Property (smart fallback: `featured_image` → `images`).

**Signature:**
```php
media_public_url_for_property(
    object $property, 
    string $preferredConversion = 'public'
): ?string
```

**Priority:**
1. Try `featured_image` collection first
2. Fall back to first item in `images` collection
3. Return `null` if no media (use placeholder)

**Usage:**
```php
// Property card in listing
@php
    $imageUrl = media_public_url_for_property($property, 'list') 
                ?? asset('front/img/placeholder-property.jpg');
@endphp
<img src="{{ $imageUrl }}" alt="{{ $property->title }}">

// Property detail page (large, watermarked)
<img src="{{ media_public_url_for_property($property, 'public') ?? asset('images/placeholder.jpg') }}">

// Thumbnail for admin grid
<img src="{{ media_public_url_for_property($property, 'thumb') ?? asset('images/no-image.jpg') }}">
```

---

### 4. `media_public_url_for_article()`

Get URL for Article (smart fallback: `thumbnail` → `banner`).

**Signature:**
```php
media_public_url_for_article(
    object $article, 
    string $preferredConversion = 'public'
): ?string
```

**Priority:**
1. Try `thumbnail` collection first
2. Fall back to `banner` collection
3. Return `null` if no media (use placeholder)

**Usage:**
```php
// Article card
@php
    $imageUrl = media_public_url_for_article($article, 'list') 
                ?? asset('front/img/blog-placeholder.jpg');
@endphp
<img src="{{ $imageUrl }}" alt="{{ $article->title }}">

// Article hero image (large, watermarked)
<img src="{{ media_public_url_for_article($article, 'public') ?? asset('images/default-hero.jpg') }}">
```

---

## 🎯 Conversion Reference

| Conversion | Size      | Format | Quality | Use Case                        |
|-----------|-----------|--------|---------|--------------------------------|
| `thumb`   | 150×150   | WebP   | 72      | Admin grids, small thumbnails   |
| `list`    | 370×320   | WebP   | 80      | Cards, property/article lists   |
| `preview` | 600×600   | WebP   | 80      | Admin preview, modals           |
| `public`  | 1200×1200 | WebP   | 82      | Public detail (watermarked)     |

---

## 🛡️ Watermark Policy

| Model            | Collections                  | Watermarked? |
|------------------|------------------------------|--------------|
| Property         | `featured_image`, `images`   | ✅ Yes       |
| Article          | `thumbnail`, `banner`        | ✅ Yes       |
| PropertyCategory | `featured_image`, `gallery`  | ❌ No        |
| User             | `avatar`, `documents`        | ❌ No        |
| Agency           | `logo`                       | ❌ No        |

---

## 📋 Common Patterns

### Property Card Component
```php
<div class="property-card">
    @php
        $imageUrl = media_public_url_for_property($property, 'list') 
                    ?? asset('front/img/placeholder-property.jpg');
    @endphp
    <img src="{{ $imageUrl }}" 
         alt="{{ $property->title }}"
         loading="lazy">
    <h3>{{ $property->title }}</h3>
</div>
```

### Article Card Component
```php
<article class="blog-card">
    @php
        $imageUrl = media_public_url_for_article($article, 'list') 
                    ?? asset('front/img/blog-placeholder.jpg');
    @endphp
    <img src="{{ $imageUrl }}" 
         alt="{{ $article->title }}"
         loading="lazy">
    <h2>{{ $article->title }}</h2>
</article>
```

### User Profile Avatar
```php
<div class="user-profile">
    @php
        $avatarUrl = media_public_url_for_model($user, 'avatar', 'thumb') 
                     ?? asset('images/default-avatar.png');
    @endphp
    <img src="{{ $avatarUrl }}" 
         alt="{{ $user->name }}"
         class="avatar">
</div>
```

### Agency Logo
```php
<div class="agency-header">
    @php
        $logoUrl = media_public_url_for_model($agency, 'logo', 'preview') 
                   ?? asset('images/agency-placeholder.png');
    @endphp
    <img src="{{ $logoUrl }}" 
         alt="{{ $agency->name }}"
         class="agency-logo">
</div>
```

---

## 🚫 Anti-Patterns (Do NOT Use)

### ❌ Direct Media URL Access
```php
// WRONG: Serves original, bypasses watermark
<img src="{{ $property->getFirstMediaUrl('images') }}">

// WRONG: Serves original if no conversion
<img src="{{ $media->getUrl() }}">

// WRONG: May serve original on fallback
<img src="{{ $media->getUrl('public') ?: $media->getUrl() }}">
```

### ❌ Storage Path Access
```php
// WRONG: Direct storage path (Article ViewModel legacy)
<img src="{{ Storage::url($article->thumbnail) }}">

// Use this instead:
<img src="{{ media_public_url_for_article($article) ?? asset('placeholder.jpg') }}">
```

---

## 🧪 Testing

### Unit Test Example
```php
public function test_it_never_serves_original_url(): void
{
    $property = Property::factory()->create();
    $media = $property->addMedia($file)->toMediaCollection('images');
    
    $url = media_public_url_for_property($property);
    
    // Should contain 'conversions' in path
    $this->assertStringContainsString('conversions', $url);
    
    // Should NOT be original URL
    $this->assertNotEquals($media->getUrl(), $url);
}
```

---

## 📖 Further Reading

- **Service Implementation:** `modules/studiobarg/Media/src/Infrastructure/Services/PublicMediaUrlResolver.php`
- **Helper Functions:** `modules/studiobarg/Media/src/helpers.php`
- **Tests:** `modules/studiobarg/Media/src/Tests/Unit/PublicMediaUrlResolverTest.php`
- **Conversions Trait:** `modules/studiobarg/Media/src/Infrastructure/Traits/HasStandardMediaConversions.php`

---

## 🆘 Troubleshooting

### "Placeholder image shown instead of real image"
- Check if conversions were generated: `php artisan media-library:regenerate`
- Verify watermark file exists: `config('media.watermark_path')`
- Check file permissions in `storage/app/public/`

### "Original image served on public page"
- Review code for direct `$media->getUrl()` calls
- Use helper functions instead
- Check STEP 2 fixes in show.blade.php

### "Helper function not found"
- Ensure `MediaServiceProvider` is registered
- Check helpers.php is loaded in boot()
- Clear config cache: `php artisan config:clear`

---

**Last Updated:** 2026-02-01  
**Module Version:** 1.0.0
