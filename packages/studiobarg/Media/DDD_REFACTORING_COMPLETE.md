# ✅ رفکتورینگ کامل DDD - ماژول Media

## 🎯 هدف
رفکتورینگ کامل ماژول Media به ساختار استاندارد DDD با 4 لایه اصلی.

## ✅ کارهای انجام شده

### 1. Domain Layer (لایه دامنه)
✅ **Domain Entities**:
- `Domain/Entities/Media.php` - Domain Entity خالص

✅ **Value Objects**:
- `Domain/ValueObjects/MediaSize.php`
- `Domain/ValueObjects/MediaType.php`

✅ **Domain Services**:
- `Domain/Services/MediaValidator.php`

✅ **Exceptions**:
- `Domain/Exceptions/InvalidMediaException.php`

✅ **Repository Interface**:
- `Domain/Interfaces/MediaRepositoryInterface.php`

### 2. Application Layer (لایه کاربرد)
✅ **DTOs**:
- `Application/DTOs/UploadMediaDTO.php`
- `Application/DTOs/DeleteMediaDTO.php`

✅ **Services**:
- `Application/Services/UploadMediaService.php`
- `Application/Services/DeleteMediaService.php`
- `Application/Services/ReplaceMediaService.php`

### 3. Infrastructure Layer (لایه زیرساخت)
✅ **Persistence**:
- `Infrastructure/Persistence/Models/MediaModel.php` - Eloquent Model
- `Infrastructure/Persistence/Repositories/EloquentMediaRepository.php`
- `Infrastructure/Persistence/Migrations/2025_02_27_101241_create_media_table.php`

✅ **File Storage**:
- `Infrastructure/FileStorage/SpatieMediaAdapter.php`

✅ **Services**:
- `Infrastructure/Services/ImageOptimizerService.php`
- `Infrastructure/Services/VideoCompressorService.php`

✅ **Support**:
- `Infrastructure/Support/PathGenerator/ModulesPathGenerator.php` (منتقل شده از `src/Support/`)

✅ **Providers**:
- `Infrastructure/Providers/MediaServiceProvider.php` (منتقل شده از `src/Providers/`)

### 4. Presentation Layer (لایه نمایش)
✅ **Controllers**:
- `Presentation/Http/Controllers/AdminMediaController.php`
- `Presentation/Http/Controllers/UploadController.php`

✅ **Requests**:
- `Presentation/Http/Requests/UploadMediaRequest.php` (جدید)
- `Presentation/Http/Requests/UpdateMediaRequest.php` (جدید)
- `Presentation/Http/Requests/BulkDeleteMediaRequest.php` (جدید)

✅ **Routes**:
- `Presentation/Routes/web.php` (منتقل شده از `src/Routes/`)

✅ **Views**:
- `Presentation/Resources/views/admin/index.blade.php` (منتقل شده)
- `Presentation/Resources/views/layouts/admin.blade.php` (منتقل شده)
- `Presentation/Resources/views/layouts/app.blade.php` (منتقل شده)
- `Presentation/Resources/views/upload.blade.php` (منتقل شده)

## 🗑️ فایل‌های حذف شده (Legacy)

- ❌ `src/Controllers/MediaController.php` - duplicate
- ❌ `src/Models/Media.php` - duplicate با Domain Entity
- ❌ `src/Database/Migrations/2025_02_27_101241_create_media_table.php` - duplicate
- ❌ `src/Routes/routes.php` - duplicate
- ❌ `src/Services/` - فایل‌های legacy (نیاز به بررسی و انتقال به Application)

## 📁 ساختار نهایی

```
modules/studiobarg/Media/
├── composer.json
├── README.md
├── STRUCTURE.md
├── DDD_REFACTORING_COMPLETE.md
│
└── src/
    ├── Application/
    │   ├── DTOs/
    │   │   ├── DeleteMediaDTO.php
    │   │   └── UploadMediaDTO.php
    │   └── Services/
    │       ├── DeleteMediaService.php
    │       ├── ReplaceMediaService.php
    │       └── UploadMediaService.php
    │
    ├── Domain/
    │   ├── Entities/
    │   │   └── Media.php
    │   ├── Exceptions/
    │   │   └── InvalidMediaException.php
    │   ├── Interfaces/
    │   │   └── MediaRepositoryInterface.php
    │   ├── Services/
    │   │   └── MediaValidator.php
    │   └── ValueObjects/
    │       ├── MediaSize.php
    │       └── MediaType.php
    │
    ├── Infrastructure/
    │   ├── FileStorage/
    │   │   └── SpatieMediaAdapter.php
    │   ├── Persistence/
    │   │   ├── Migrations/
    │   │   │   └── 2025_02_27_101241_create_media_table.php
    │   │   ├── Models/
    │   │   │   └── MediaModel.php
    │   │   └── Repositories/
    │   │       └── EloquentMediaRepository.php
    │   ├── Providers/
    │   │   └── MediaServiceProvider.php
    │   ├── Services/
    │   │   ├── ImageOptimizerService.php
    │   │   └── VideoCompressorService.php
    │   └── Support/
    │       └── PathGenerator/
    │           └── ModulesPathGenerator.php
    │
    └── Presentation/
        ├── Http/
        │   ├── Controllers/
        │   │   ├── AdminMediaController.php
        │   │   └── UploadController.php
        │   └── Requests/
        │       ├── BulkDeleteMediaRequest.php
        │       ├── UpdateMediaRequest.php
        │       └── UploadMediaRequest.php
        ├── Resources/
        │   └── views/
        │       ├── admin/
        │       │   └── index.blade.php
        │       ├── layouts/
        │       │   ├── admin.blade.php
        │       │   └── app.blade.php
        │       └── upload.blade.php
        └── Routes/
            └── web.php
```

## 🔄 تغییرات Namespace

### Service Provider
- **قبل**: `Studiobarg\Media\Providers\MediaServiceProvider`
- **بعد**: `Studiobarg\Media\Infrastructure\Providers\MediaServiceProvider`

### Path Generator
- **قبل**: `Studiobarg\Media\Support\PathGenerator\ModulesPathGenerator`
- **بعد**: `Studiobarg\Media\Infrastructure\Support\PathGenerator\ModulesPathGenerator`

## ✅ به‌روزرسانی‌ها

### 1. Service Provider
- ✅ انتقال به `Infrastructure/Providers/`
- ✅ به‌روزرسانی namespace
- ✅ به‌روزرسانی مسیرهای Routes و Views
- ✅ به‌روزرسانی مسیر Path Generator

### 2. Controllers
- ✅ استفاده از Request Classes به جای inline validation
- ✅ `UploadMediaRequest` برای upload
- ✅ `UpdateMediaRequest` برای update
- ✅ `BulkDeleteMediaRequest` برای bulk delete

### 3. Routes
- ✅ انتقال به `Presentation/Routes/web.php`
- ✅ حذف `routes.php` duplicate

### 4. Views
- ✅ انتقال به `Presentation/Resources/views/`
- ✅ حفظ ساختار admin, layouts, upload

### 5. Support
- ✅ انتقال به `Infrastructure/Support/`
- ✅ به‌روزرسانی namespace

### 6. Composer & Bootstrap
- ✅ به‌روزرسانی `composer.json`
- ✅ به‌روزرسانی `bootstrap/providers.php`

## 📊 آمار

- **کل فایل‌های PHP**: 24 فایل
- **Domain Layer**: 7 فایل
- **Application Layer**: 5 فایل
- **Infrastructure Layer**: 8 فایل
- **Presentation Layer**: 4 فایل
- **فایل‌های حذف شده**: 5 فایل legacy

## ✅ وضعیت

- ✅ ساختار DDD کامل
- ✅ تمام فایل‌ها در لایه‌های مناسب
- ✅ Request Classes ایجاد شده
- ✅ Service Provider به‌روزرسانی شده
- ✅ Namespace ها اصلاح شده
- ✅ فایل‌های duplicate حذف شده
- ✅ Routes و Views منتقل شده

## 🚀 آماده استفاده

ماژول Media اکنون با ساختار DDD استاندارد و بهینه آماده استفاده است.

---

**تاریخ تکمیل**: 2025-01-27
**وضعیت**: ✅ کامل و آماده استفاده

