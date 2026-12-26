# ساختار درختی کامل ماژول Category (ماژول دسته‌بندی)

## 📁 ساختار کامل با تمام فایل‌ها

```
modules/studiobarg/SharedKernel/Category/
│
├── 📄 composer.json
├── 📄 README.md
├── 📄 STRUCTURE.md
│
└── 📁 src/
    │
    ├── 📁 Application/                          # لایه Application
    │   │
    │   ├── 📁 DTOs/                             # Data Transfer Objects
    │   │   ├── 📄 CreateCategoryDTO.php         # DTO برای ایجاد دسته‌بندی
    │   │   └── 📄 UpdateCategoryDTO.php         # DTO برای به‌روزرسانی دسته‌بندی
    │   │
    │   ├── 📁 Queries/                          # Query Objects
    │   │   ├── 📄 GetAllCategoriesQuery.php     # Query دریافت همه دسته‌بندی‌ها
    │   │   └── 📄 GetCategoryByIdQuery.php      # Query دریافت دسته‌بندی بر اساس ID
    │   │
    │   ├── 📁 QueryHandlers/                    # Query Handlers
    │   │   ├── 📄 GetAllCategoriesQueryHandler.php    # Handler برای GetAll
    │   │   └── 📄 GetCategoryByIdQueryHandler.php     # Handler برای GetById
    │   │
    │   └── 📁 UseCases/                         # Use Cases
    │       ├── 📄 CreateCategoryUseCase.php     # Use Case ایجاد دسته‌بندی
    │       ├── 📄 DeleteCategoryUseCase.php      # Use Case حذف دسته‌بندی
    │       └── 📄 UpdateCategoryUseCase.php     # Use Case به‌روزرسانی دسته‌بندی
    │
    ├── 📁 config/                               # فایل‌های تنظیمات
    │   └── 📄 category.php                      # تنظیمات ماژول Category
    │
    ├── 📁 Domain/                               # لایه Domain (DDD)
    │   │
    │   ├── 📁 Entities/                         # Domain Entities
    │   │   └── 📄 Category.php                  # Entity اصلی دسته‌بندی
    │   │
    │   ├── 📁 Events/                           # Domain Events
    │   │   ├── 📄 CategoryCreated.php          # رویداد ایجاد دسته‌بندی
    │   │   ├── 📄 CategoryDeleted.php           # رویداد حذف دسته‌بندی
    │   │   └── 📄 CategoryUpdated.php           # رویداد به‌روزرسانی دسته‌بندی
    │   │
    │   ├── 📁 Repositories/                     # Repository Interfaces
    │   │   └── 📄 CategoryRepositoryInterface.php  # Interface مخزن دسته‌بندی
    │   │
    │   ├── 📁 Services/                         # Domain Services
    │   │   └── 📄 CategoryBehaviorService.php   # Interface برای Behavior Pattern
    │   │
    │   └── 📁 ValueObjects/                     # Value Objects
    │       ├── 📄 CategoryType.php              # Value Object برای نوع Context
    │       └── 📄 Slug.php                      # Value Object برای Slug
    │
    ├── 📁 Infrastructure/                       # لایه Infrastructure
    │   │
    │   ├── 📁 Database/                         # Database Files
    │   │   └── 📁 Migrations/                   # Migration Files
    │   │       ├── 📄 2025_01_25_000001_create_categories_table.php      # Migration ایجاد جدول
    │   │       └── 📄 2025_11_27_150000_add_category_indexes.php         # Migration اضافه کردن Indexes
    │   │
    │   ├── 📁 Listeners/                        # Event Listeners
    │   │   └── 📄 CategoryEventListener.php     # Listener برای رویدادهای Category
    │   │
    │   ├── 📁 Mappers/                          # Mappers
    │   │   └── 📄 CategoryMapper.php            # Mapper تبدیل Eloquent ↔ Domain
    │   │
    │   ├── 📁 Repositories/                     # Repository Implementations
    │   │   └── 📄 EloquentCategoryRepository.php  # پیاده‌سازی Repository با Eloquent
    │   │
    │   ├── 📁 Services/                         # Infrastructure Services
    │   │   ├── 📄 CachedCategoryRepository.php  # Repository با Cache
    │   │   └── 📄 DefaultCategoryBehaviorService.php  # پیاده‌سازی پیش‌فرض Behavior
    │   │
    │   └── 📄 EloquentCategory.php              # Eloquent Model
    │
    ├── 📁 Presentation/                         # لایه Presentation
    │   └── 📁 Http/                             # HTTP Layer
    │       │
    │       ├── 📁 Controllers/                  # Controllers
    │       │   └── 📁 Admin/                    # Admin Controllers
    │       │       └── 📄 CategoryController.php  # Controller مدیریت دسته‌بندی
    │       │
    │       └── 📁 Requests/                     # Form Requests
    │           ├── 📄 StoreCategoryRequest.php   # Form Request ایجاد دسته‌بندی
    │           └── 📄 UpdateCategoryRequest.php  # Form Request به‌روزرسانی دسته‌بندی
    │
    ├── 📁 Providers/                            # Service Providers
    │   └── 📄 CategoryServiceProvider.php        # Service Provider ماژول
    │
    ├── 📁 Resources/                            # Resources
    │   └── 📁 views/                             # Blade Views
    │       └── 📁 admin/                         # Admin Views
    │           └── 📁 category/                  # Category Views
    │               ├── 📄 _form.blade.php        # Partial فرم مشترک
    │               ├── 📄 create.blade.php      # صفحه ایجاد دسته‌بندی
    │               ├── 📄 edit.blade.php         # صفحه ویرایش دسته‌بندی
    │               └── 📄 index.blade.php       # صفحه لیست دسته‌بندی‌ها
    │
    └── 📁 Routes/                                # Route Files
        └── 📄 web.php                            # Route های وب
```

## 📊 آمار فایل‌ها

### فایل‌های ریشه (3 فایل)
- `composer.json` - تنظیمات Composer
- `README.md` - مستندات ماژول
- `STRUCTURE.md` - مستندات ساختار

### Domain Layer (8 فایل)
- **Entities**: 1 فایل
  - `Category.php`
- **Value Objects**: 2 فایل
  - `CategoryType.php`
  - `Slug.php`
- **Services**: 1 فایل
  - `CategoryBehaviorService.php` (Interface)
- **Events**: 3 فایل
  - `CategoryCreated.php`
  - `CategoryUpdated.php`
  - `CategoryDeleted.php`
- **Repositories**: 1 فایل
  - `CategoryRepositoryInterface.php` (Interface)

### Application Layer (9 فایل)
- **DTOs**: 2 فایل
  - `CreateCategoryDTO.php`
  - `UpdateCategoryDTO.php`
- **Use Cases**: 3 فایل
  - `CreateCategoryUseCase.php`
  - `UpdateCategoryUseCase.php`
  - `DeleteCategoryUseCase.php`
- **Queries**: 2 فایل
  - `GetAllCategoriesQuery.php`
  - `GetCategoryByIdQuery.php`
- **Query Handlers**: 2 فایل
  - `GetAllCategoriesQueryHandler.php`
  - `GetCategoryByIdQueryHandler.php`

### Infrastructure Layer (9 فایل)
- **Eloquent Model**: 1 فایل
  - `EloquentCategory.php`
- **Repositories**: 1 فایل
  - `EloquentCategoryRepository.php`
- **Mappers**: 1 فایل
  - `CategoryMapper.php`
- **Services**: 2 فایل
  - `CachedCategoryRepository.php`
  - `DefaultCategoryBehaviorService.php`
- **Listeners**: 1 فایل
  - `CategoryEventListener.php`
- **Migrations**: 2 فایل
  - `2025_01_25_000001_create_categories_table.php`
  - `2025_11_27_150000_add_category_indexes.php`

### Presentation Layer (6 فایل)
- **Controllers**: 1 فایل
  - `Admin/CategoryController.php`
- **Form Requests**: 2 فایل
  - `StoreCategoryRequest.php`
  - `UpdateCategoryRequest.php`
- **Views**: 4 فایل
  - `admin/category/index.blade.php`
  - `admin/category/create.blade.php`
  - `admin/category/edit.blade.php`
  - `admin/category/_form.blade.php`

### سایر فایل‌ها (3 فایل)
- **Config**: 1 فایل
  - `config/category.php`
- **Providers**: 1 فایل
  - `CategoryServiceProvider.php`
- **Routes**: 1 فایل
  - `Routes/web.php`

## 📈 خلاصه آمار

| لایه | تعداد فایل |
|------|-----------|
| Domain Layer | 8 فایل |
| Application Layer | 9 فایل |
| Infrastructure Layer | 9 فایل |
| Presentation Layer | 6 فایل |
| Config & Providers & Routes | 3 فایل |
| **مجموع** | **35 فایل PHP** |
| **+ فایل‌های مستندات** | **3 فایل (README, STRUCTURE, composer.json)** |
| **+ فایل‌های View** | **4 فایل Blade** |
| **+ فایل‌های Migration** | **2 فایل** |
| **+ فایل Config** | **1 فایل** |
| **+ فایل Routes** | **1 فایل** |
| **جمع کل** | **46 فایل** |

## 🎯 معماری

این ماژول از **معماری Domain-Driven Design (DDD)** و **Clean Architecture** پیروی می‌کند:

- ✅ **Domain Layer**: منطق کسب‌وکار و قوانین دامنه
- ✅ **Application Layer**: Use Cases و Query Handlers
- ✅ **Infrastructure Layer**: پیاده‌سازی‌های فنی (Eloquent, Cache, etc.)
- ✅ **Presentation Layer**: Controllers و Views

## 🔗 Namespace

```
Studiobarg\SharedKernel\Category\
```

## 📦 وابستگی‌ها

- Laravel 11+
- PHP 8.2+
- ramsey/uuid ^5.0

