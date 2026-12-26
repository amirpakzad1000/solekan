# 📁 ساختار درختی ماژول Media

```
modules/studiobarg/Media/
├── composer.json
├── README.md
├── STRUCTURE.md (این فایل)
│
└── src/
    ├── Application/                          # لایه Application (CQRS)
    │   ├── DTOs/
    │   │   ├── DeleteMediaDTO.php
    │   │   └── UploadMediaDTO.php
    │   │
    │   └── Services/
    │       ├── DeleteMediaService.php
    │       ├── ReplaceMediaService.php
    │       └── UploadMediaService.php
    │
    ├── Controllers/                          # ⚠️ Legacy - باید به Presentation منتقل شود
    │   └── MediaController.php
    │
    ├── Database/                             # ⚠️ Legacy - باید به Infrastructure منتقل شود
    │   └── Migrations/
    │       └── 2025_02_27_101241_create_media_table.php
    │
    ├── Domain/                               # لایه Domain (DDD)
    │   ├── Entities/
    │   │   └── Media.php                     # Domain Entity خالص
    │   │
    │   ├── Exceptions/
    │   │   └── InvalidMediaException.php
    │   │
    │   ├── Interfaces/
    │   │   └── MediaRepositoryInterface.php   # Repository Interface
    │   │
    │   ├── Services/
    │   │   └── MediaValidator.php            # Domain Service
    │   │
    │   └── ValueObjects/
    │       ├── MediaSize.php
    │       └── MediaType.php
    │
    ├── Infrastructure/                       # لایه Infrastructure
    │   ├── FileStorage/
    │   │   └── SpatieMediaAdapter.php        # Adapter برای Spatie Media Library
    │   │
    │   ├── Persistence/
    │   │   ├── Migrations/
    │   │   │   └── 2025_02_27_101241_create_media_table.php
    │   │   │
    │   │   ├── Models/
    │   │   │   └── MediaModel.php            # Eloquent Model
    │   │   │
    │   │   └── Repositories/
    │   │       └── EloquentMediaRepository.php
    │   │
    │   └── Services/
    │       ├── ImageOptimizerService.php
    │       └── VideoCompressorService.php
    │
    ├── Models/                               # ⚠️ Legacy - باید حذف شود
    │   └── Media.php
    │
    ├── Presentation/                         # لایه Presentation
    │   └── Http/
    │       ├── Controllers/
    │       │   ├── AdminMediaController.php
    │       │   └── UploadController.php
    │       │
    │       └── Requests/                    # ⚠️ خالی - باید Request classes اضافه شود
    │
    ├── Providers/
    │   └── MediaServiceProvider.php
    │
    ├── Resources/                            # ⚠️ باید به Presentation/Resources منتقل شود
    │   └── Views/
    │       ├── admin/
    │       │   └── index.blade.php
    │       │
    │       ├── layouts/
    │       │   ├── admin.blade.php
    │       │   └── app.blade.php
    │       │
    │       └── upload.blade.php
    │
    ├── Routes/                               # ⚠️ باید به Presentation/Routes منتقل شود
    │   ├── routes.php
    │   └── web.php
    │
    ├── Services/                              # ⚠️ Legacy - باید به Application منتقل شود
    │   ├── imageFileService.php
    │   ├── MediaService.php
    │   ├── MediaUploadService.php
    │   └── videoFileService.php
    │
    └── Support/                               # ⚠️ باید به Infrastructure منتقل شود
        └── PathGenerator/
            └── ModulesPathGenerator.php
```

## 📊 آمار فایل‌ها

- **کل فایل‌ها**: 34 فایل PHP
- **Domain Layer**: 7 فایل
- **Application Layer**: 5 فایل
- **Infrastructure Layer**: 6 فایل
- **Presentation Layer**: 2 فایل
- **Legacy Files**: 14 فایل (نیاز به refactoring)

## ⚠️ مشکلات ساختاری

### 1. فایل‌های Legacy
- `src/Controllers/MediaController.php` → باید به `Presentation/Http/Controllers/` منتقل شود
- `src/Models/Media.php` → باید حذف شود (duplicate با Domain Entity)
- `src/Services/` → باید به `Application/Services/` منتقل شود
- `src/Database/` → duplicate با `Infrastructure/Persistence/Migrations/`

### 2. ساختار ناقص DDD
- Routes در `src/Routes/` → باید به `Presentation/Routes/` منتقل شود
- Views در `src/Resources/Views/` → باید به `Presentation/Resources/views/` منتقل شود
- Support در `src/Support/` → باید به `Infrastructure/Support/` منتقل شود

### 3. نامگذاری
- `imageFileService.php` → باید `ImageFileService.php` باشد (PSR-4)
- `videoFileService.php` → باید `VideoFileService.php` باشد (PSR-4)

## ✅ پیشنهادات Refactoring

1. **حذف فایل‌های duplicate**:
   - `src/Models/Media.php`
   - `src/Database/Migrations/2025_02_27_101241_create_media_table.php`

2. **انتقال فایل‌ها به ساختار DDD**:
   - `src/Controllers/` → `src/Presentation/Http/Controllers/`
   - `src/Services/` → `src/Application/Services/`
   - `src/Routes/` → `src/Presentation/Routes/`
   - `src/Resources/` → `src/Presentation/Resources/`
   - `src/Support/` → `src/Infrastructure/Support/`

3. **اصلاح نامگذاری**:
   - `imageFileService.php` → `ImageFileService.php`
   - `videoFileService.php` → `VideoFileService.php`

4. **ایجاد Request Classes**:
   - `UploadMediaRequest.php`
   - `DeleteMediaRequest.php`
   - `ReplaceMediaRequest.php`

## 📝 وضعیت فعلی

- ✅ Domain Layer: کامل و استاندارد
- ✅ Application Layer: کامل و استاندارد
- ⚠️ Infrastructure Layer: نیاز به اصلاح ساختار
- ⚠️ Presentation Layer: نیاز به تکمیل
- ❌ Legacy Files: نیاز به حذف/انتقال

---

**تاریخ بررسی**: 2025-01-27
**وضعیت**: ⚠️ نیاز به Refactoring برای تطبیق کامل با DDD

