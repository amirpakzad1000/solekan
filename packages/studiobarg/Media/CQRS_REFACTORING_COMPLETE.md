# ✅ رفکتورینگ کامل CQRS - ماژول Media

## 🎯 هدف
پیاده‌سازی کامل CQRS (Command Query Responsibility Segregation) در ماژول Media برای تطبیق با استانداردهای ماژول‌های Property و Article.

## ✅ کارهای انجام شده

### 1. Commands (دستورات Write)
✅ **Commands ایجاد شده**:
- `Application/Commands/UploadMediaCommand.php` - دستور آپلود فایل
- `Application/Commands/DeleteMediaCommand.php` - دستور حذف فایل
- `Application/Commands/ReplaceMediaCommand.php` - دستور جایگزینی فایل

### 2. Handlers (پردازشگرهای Commands)
✅ **Command Handlers ایجاد شده**:
- `Application/Handlers/UploadMediaHandler.php` - پردازش آپلود
- `Application/Handlers/DeleteMediaHandler.php` - پردازش حذف
- `Application/Handlers/ReplaceMediaHandler.php` - پردازش جایگزینی

### 3. Queries (دستورات Read)
✅ **Queries ایجاد شده**:
- `Application/Queries/GetMediaQuery.php` - دریافت یک فایل
- `Application/Queries/ListMediaQuery.php` - لیست فایل‌ها با فیلتر

### 4. Query Handlers (پردازشگرهای Queries)
✅ **Query Handlers ایجاد شده**:
- `Application/Handlers/GetMediaHandler.php` - پردازش دریافت یک فایل
- `Application/Handlers/ListMediaHandler.php` - پردازش لیست فایل‌ها

### 5. به‌روزرسانی Controllers
✅ **AdminMediaController**:
- استفاده از `UploadMediaHandler` به جای `UploadMediaService`
- استفاده از `DeleteMediaHandler` به جای `DeleteMediaService`
- استفاده از `GetMediaHandler` برای `show()`
- استفاده از `ListMediaHandler` برای `index()`

✅ **UploadController**:
- استفاده از `UploadMediaHandler` به جای `UploadMediaService`

### 6. به‌روزرسانی Service Provider
✅ **ثبت Handlers**:
- `UploadMediaHandler`
- `DeleteMediaHandler`
- `ReplaceMediaHandler`
- `GetMediaHandler`
- `ListMediaHandler`

### 7. حذف فایل‌های Legacy
✅ **فایل‌های حذف شده**:
- `src/Providers/MediaServiceProvider.php` (duplicate)
- `src/Services/imageFileService.php`
- `src/Services/videoFileService.php`
- `src/Services/MediaService.php`
- `src/Services/MediaUploadService.php`

## 📁 ساختار نهایی (CQRS + DDD)

```
modules/studiobarg/Media/src/
├── Application/
│   ├── Commands/                    # ✨ جدید - CQRS Commands
│   │   ├── UploadMediaCommand.php
│   │   ├── DeleteMediaCommand.php
│   │   └── ReplaceMediaCommand.php
│   │
│   ├── Handlers/                   # ✨ جدید - CQRS Handlers
│   │   ├── UploadMediaHandler.php
│   │   ├── DeleteMediaHandler.php
│   │   ├── ReplaceMediaHandler.php
│   │   ├── GetMediaHandler.php
│   │   └── ListMediaHandler.php
│   │
│   ├── Queries/                    # ✨ جدید - CQRS Queries
│   │   ├── GetMediaQuery.php
│   │   └── ListMediaQuery.php
│   │
│   ├── DTOs/
│   │   ├── DeleteMediaDTO.php
│   │   └── UploadMediaDTO.php
│   │
│   └── Services/                   # نگه داشته شده (استفاده توسط Handlers)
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
    │   │   ├── AdminMediaController.php  # ✨ به‌روزرسانی شده
    │   │   └── UploadController.php      # ✨ به‌روزرسانی شده
    │   └── Requests/
    │       ├── BulkDeleteMediaRequest.php
    │       ├── UpdateMediaRequest.php
    │       └── UploadMediaRequest.php
    ├── Resources/
    │   └── views/
    │       ├── admin/
    │       ├── layouts/
    │       └── upload.blade.php
    └── Routes/
        └── web.php
```

## 🔄 تغییرات در Controllers

### قبل (Service-based):
```php
$dto = UploadMediaDTO::fromRequest($request->all(), $request->file('file'));
$media = $this->uploadService->execute($dto);
```

### بعد (CQRS-based):
```php
$dto = UploadMediaDTO::fromRequest($request->all(), $request->file('file'));
$command = new UploadMediaCommand($dto);
$media = $this->uploadHandler->handle($command);
```

## 📊 آمار

- **Commands**: 3 فایل
- **Handlers**: 5 فایل
- **Queries**: 2 فایل
- **فایل‌های حذف شده**: 5 فایل legacy
- **Controllers به‌روزرسانی شده**: 2 فایل

## ✅ مزایای CQRS

1. **جداسازی Concerns**: Commands برای Write، Queries برای Read
2. **قابلیت تست**: هر Handler به صورت مستقل قابل تست است
3. **انعطاف‌پذیری**: امکان اضافه کردن Middleware، Logging، Caching به هر Handler
4. **سازگاری**: ساختار مشابه با ماژول‌های Property و Article
5. **مقیاس‌پذیری**: امکان اجرای Commands در Queue

## 🎯 الگوی استفاده

### در Controller:
```php
// Write Operation (Command)
$command = new UploadMediaCommand($dto);
$result = $this->uploadHandler->handle($command);

// Read Operation (Query)
$query = new GetMediaQuery($id);
$media = $this->getMediaHandler->handle($query);
```

### در Service Provider:
```php
$this->app->singleton(UploadMediaHandler::class);
$this->app->singleton(GetMediaHandler::class);
// ...
```

## ✅ وضعیت

- ✅ CQRS کامل پیاده‌سازی شده
- ✅ Commands و Handlers ایجاد شده
- ✅ Queries و Query Handlers ایجاد شده
- ✅ Controllers به‌روزرسانی شده
- ✅ Service Provider به‌روزرسانی شده
- ✅ فایل‌های legacy حذف شده
- ✅ ساختار مشابه با Property و Article

## 🚀 آماده استفاده

ماژول Media اکنون با ساختار کامل DDD + CQRS آماده استفاده است و کاملاً با استانداردهای پروژه سازگار است.

---

**تاریخ تکمیل**: 2025-01-27
**وضعیت**: ✅ کامل و آماده استفاده (DDD + CQRS)

