# ساختار درختی ماژول Category (Shared Kernel - DDD)

## 📁 ساختار کامل

```
modules/studiobarg/SharedKernel/Category/
├── composer.json
├── README.md
├── STRUCTURE.md
└── src/
    │
    ├── Domain/                          # Domain Layer
    │   ├── Entities/
    │   │   └── Category.php             # Entity اصلی دسته‌بندی
    │   │
    │   ├── ValueObjects/
    │   │   ├── Slug.php                 # Value Object برای Slug
    │   │   └── CategoryType.php         # Value Object برای نوع Context
    │   │
    │   ├── Services/
    │   │   └── CategoryBehaviorService.php  # Interface برای Behavior Pattern
    │   │
    │   ├── Events/
    │   │   ├── CategoryCreated.php      # رویداد ایجاد دسته‌بندی
    │   │   ├── CategoryUpdated.php      # رویداد به‌روزرسانی
    │   │   └── CategoryDeleted.php      # رویداد حذف
    │   │
    │   └── Repositories/
    │       └── CategoryRepositoryInterface.php  # Interface مخزن
    │
    ├── Application/                     # Application Layer
    │   ├── DTOs/
    │   │   ├── CreateCategoryDTO.php    # DTO ایجاد دسته‌بندی
    │   │   └── UpdateCategoryDTO.php    # DTO به‌روزرسانی
    │   │
    │   ├── UseCases/
    │   │   ├── CreateCategoryUseCase.php    # Use Case ایجاد
    │   │   ├── UpdateCategoryUseCase.php     # Use Case به‌روزرسانی
    │   │   └── DeleteCategoryUseCase.php    # Use Case حذف
    │   │
    │   ├── Queries/
    │   │   ├── GetCategoryByIdQuery.php      # Query دریافت بر اساس ID
    │   │   └── GetAllCategoriesQuery.php     # Query دریافت همه
    │   │
    │   └── QueryHandlers/
    │       ├── GetCategoryByIdQueryHandler.php   # Handler برای GetById
    │       └── GetAllCategoriesQueryHandler.php  # Handler برای GetAll
    │
    ├── Infrastructure/                  # Infrastructure Layer
    │   ├── EloquentCategory.php        # Eloquent Model
    │   │
    │   ├── Repositories/
    │   │   └── EloquentCategoryRepository.php   # پیاده‌سازی Repository
    │   │
    │   ├── Mappers/
    │   │   └── CategoryMapper.php       # Mapper Eloquent ↔ Domain
    │   │
    │   ├── Services/
    │   │   └── DefaultCategoryBehaviorService.php  # پیاده‌سازی پیش‌فرض Behavior
    │   │
    │   └── Database/
    │       └── Migrations/
    │           └── 2025_01_25_000001_create_categories_table.php
    │
    ├── Presentation/                    # Presentation Layer
    │   ├── Http/
    │   │   ├── Controllers/
    │   │   │   └── Admin/
    │   │   │       └── CategoryController.php    # Controller مدیریت
    │   │   │
    │   │   └── Requests/
    │   │       ├── StoreCategoryRequest.php      # Form Request ایجاد
    │   │       └── UpdateCategoryRequest.php     # Form Request به‌روزرسانی
    │   │
    │   └── Resources/
    │       └── Views/
    │           └── admin/
    │               └── category/
    │                   ├── index.blade.php      # لیست دسته‌بندی‌ها
    │                   ├── create.blade.php     # فرم ایجاد
    │                   ├── edit.blade.php       # فرم ویرایش
    │                   └── _form.blade.php      # Partial فرم مشترک
    │
    ├── Providers/
    │   └── CategoryServiceProvider.php  # Service Provider
    │
    └── Routes/
        └── web.php                      # Route definitions
```

## 📊 آمار فایل‌ها

### Domain Layer (8 فایل)
- Entities: 1 فایل
- Value Objects: 2 فایل
- Services: 1 فایل (Interface)
- Events: 3 فایل
- Repositories: 1 فایل (Interface)

### Application Layer (9 فایل)
- DTOs: 2 فایل
- Use Cases: 3 فایل
- Queries: 2 فایل
- Query Handlers: 2 فایل

### Infrastructure Layer (5 فایل)
- Eloquent Model: 1 فایل
- Repository Implementation: 1 فایل
- Mapper: 1 فایل
- Behavior Service: 1 فایل
- Migration: 1 فایل

### Presentation Layer (6 فایل)
- Controllers: 1 فایل
- Form Requests: 2 فایل
- Views: 4 فایل (Bootstrap 5)

### سایر (2 فایل)
- Service Provider: 1 فایل
- Routes: 1 فایل

**مجموع: 30+ فایل**

## 🎯 ویژگی‌های کلیدی

✅ **Full DDD Architecture**
- Domain Layer با Entities و Value Objects
- Application Layer با Use Cases و Queries
- Infrastructure Layer با Repository Pattern
- Presentation Layer با Controllers و Views

✅ **Shared Kernel Pattern**
- قابل استفاده در چندین Context (Store, Blog, Landing)
- Behavior Pattern برای منطق Context-Specific

✅ **Domain Rules Enforced**
- Slug immutable
- Cannot delete with children
- Cannot delete with related items
- Tree structure maintained

✅ **Bootstrap 5 UI**
- فقط Bootstrap 5، بدون Tailwind
- بدون JS Frameworks
- Pure Laravel Blade

✅ **Type Safety**
- PHP 8.2+ Strict Types
- UUID Primary Keys
- Type Hints در همه جا

## 🔗 Namespace

```
Studiobarg\SharedKernel\Category\
```

## 📦 Dependencies

- Laravel 11+
- PHP 8.2+
- ramsey/uuid ^5.0

