# Category Module - Shared Kernel (DDD Architecture)

## 📋 Overview

ماژول Category یک **Shared Kernel** با معماری کامل **Domain-Driven Design (DDD)** و **Clean Architecture** است که برای استفاده در چندین Context (Store, Blog, Landing) طراحی شده است.

## 🏗️ Architecture

### Domain Layer
- **Entities**: Category
- **Value Objects**: Slug, CategoryType
- **Domain Services**: CategoryBehaviorService (Interface)
- **Domain Events**: CategoryCreated, CategoryUpdated, CategoryDeleted
- **Repository Interfaces**: CategoryRepositoryInterface

### Application Layer
- **DTOs**: CreateCategoryDTO, UpdateCategoryDTO
- **Use Cases**: CreateCategoryUseCase, UpdateCategoryUseCase, DeleteCategoryUseCase
- **Queries**: GetCategoryByIdQuery, GetAllCategoriesQuery
- **Query Handlers**: GetCategoryByIdQueryHandler, GetAllCategoriesQueryHandler

### Infrastructure Layer
- **Eloquent Model**: EloquentCategory
- **Repository Implementation**: EloquentCategoryRepository
- **Mapper**: CategoryMapper (Eloquent ↔ Domain)
- **Migration**: create_categories_table
- **Default Behavior Service**: DefaultCategoryBehaviorService

### Presentation Layer
- **Controllers**: Admin/CategoryController
- **Form Requests**: StoreCategoryRequest, UpdateCategoryRequest
- **Blade Views**: index, create, edit, _form (Bootstrap 5)

## 🎯 Domain Rules

1. ✅ **Slug is immutable** after creation
2. ✅ **Cannot delete** category if it has children
3. ✅ **Cannot delete** category if it has related items (products/posts/pages)
4. ✅ **Root categories** have no parent_id
5. ✅ **Category hierarchy** must be maintained (tree structure)
6. ✅ **is_active** default = true

## 🔄 Shared Kernel Behavior

ماژول از **Behavior Pattern** استفاده می‌کند:

- **DefaultCategoryBehaviorService**: پیاده‌سازی پیش‌فرض
- Context-specific modules (Store, Blog, Landing) می‌توانند Behavior Service خود را override کنند
- هر Context می‌تواند منطق خاص خود را برای:
  - Validation Rules
  - Related Items Count
  - Deletion Rules
  - Context Data

## 📦 Installation

1. **افزودن به composer.json** (انجام شده):
```json
{
    "autoload": {
        "psr-4": {
            "Studiobarg\\SharedKernel\\Category\\": "modules/studiobarg/SharedKernel/Category/src/"
        }
    }
}
```

2. **اجرای Composer**:
```bash
composer dump-autoload
```

3. **اجرای Migration**:
```bash
php artisan migrate
```

## 🚀 Usage

### ایجاد دسته‌بندی جدید

```php
use Studiobarg\SharedKernel\Category\Application\DTOs\CreateCategoryDTO;
use Studiobarg\SharedKernel\Category\Application\UseCases\CreateCategoryUseCase;
use Studiobarg\SharedKernel\Category\Domain\ValueObjects\CategoryType;
use Studiobarg\SharedKernel\Category\Domain\ValueObjects\Slug;

$dto = CreateCategoryDTO::fromArray([
    'name' => 'الکترونیک',
    'slug' => 'electronics',
    'context' => 'Store',
    'parent_id' => null,
    'description' => 'دسته‌بندی محصولات الکترونیک',
    'is_active' => true,
]);

$useCase = app(CreateCategoryUseCase::class);
$category = $useCase->execute($dto);
```

### Query دسته‌بندی‌ها

```php
use Studiobarg\SharedKernel\Category\Application\Queries\GetAllCategoriesQuery;
use Studiobarg\SharedKernel\Category\Application\QueryHandlers\GetAllCategoriesQueryHandler;
use Studiobarg\SharedKernel\Category\Domain\ValueObjects\CategoryType;

$query = new GetAllCategoriesQuery(
    CategoryType::store(),
    includeInactive: false,
    tree: true
);

$handler = app(GetAllCategoriesQueryHandler::class);
$categories = $handler->handle($query);
```

## 🔌 Extending for Context-Specific Behavior

برای ماژول Store که می‌خواهد تعداد محصولات را شمارش کند:

```php
// در ماژول Store
class StoreCategoryBehaviorService implements CategoryBehaviorService
{
    public function getRelatedItemsCount(Category $category): int
    {
        return Product::where('category_id', $category->getId())->count();
    }
}

// در StoreServiceProvider
$this->app->bind(
    CategoryBehaviorService::class,
    StoreCategoryBehaviorService::class
);
```

## 📝 Routes

- `GET /admin/category` - لیست دسته‌بندی‌ها
- `GET /admin/category/create` - فرم ایجاد
- `POST /admin/category` - ذخیره دسته‌بندی جدید
- `GET /admin/category/{id}/edit` - فرم ویرایش
- `PUT /admin/category/{id}` - به‌روزرسانی
- `DELETE /admin/category/{id}` - حذف

## ✅ Features

- ✅ Full DDD Architecture
- ✅ Clean Architecture Principles
- ✅ SOLID Principles
- ✅ Shared Kernel Pattern
- ✅ Behavior Pattern for Context-Specific Logic
- ✅ UUID Primary Keys
- ✅ Immutable Slug
- ✅ Tree Structure Support
- ✅ Bootstrap 5 UI (No Tailwind, No JS Frameworks)
- ✅ Type Safety (PHP 8.2+ Strict Types)


## Portable taxonomy package (Laravel 12)

Category is independently installable in a fresh Laravel 12 application.
Register the private Composer package repository or a local path repository,
then install:

```bash
composer require studiobarg/category:@dev
php artisan vendor:publish --tag=category-config
php artisan migrate
```

No StudioBarg feature package, Redis, Slug, SEO, Media, or custom Dashboard is
required. Slug, SEO and Media are optional integrations. Enable
`category.admin_routes_enabled` and grant the configured permissions via
Laravel Gate (or the existing role/permission package) to expose admin CRUD.
The standalone layout works without Vite or a host theme. Custom
`route_prefix` and `route_name_prefix` are respected by controllers and views.
The StudioBarg host config preserves the existing routes, middleware and theme.

### Register a taxonomy context

A context is a normalized lowercase identifier (up to 64 characters).
Register new business domains/configuration through `CategoryContextRegistryInterface`:

```php
app(\Studiobarg\Category\Domain\Ports\CategoryContextRegistryInterface::class)
    ->register('product', 'Products');
```

Or declare custom keys in `category.contexts`. Use the existing
`ContextCategoryQueryInterface::getByContext('product', 'en', 100)` for a
bounded, active localized flat list; it returns objects exposing `id` and
`title`. The requested locale takes priority, with the configured default
locale as fallback. No Eloquent relationship hydration is needed per row.

Parent chains must stay in the same context. The configured
`category.tree.max_depth` counts the root as level 1; moving a subtree must
also respect the depth of its descendants. A referenced category or parent
with children cannot be moved across contexts. Existing historical rows are
not structurally migrated.

### Protect content references

Category does not depend on feature models. The host can declare reference
tables and foreign-key columns:

```php
'usage_sources' => [
    'products' => 'category_id',
    'articles' => 'category_id',
],
```

The default reader uses grouped counts outside the structural cache, includes
soft-deleted items, and skips absent optional tables. For a different data
source, bind `CategoryUsageReaderInterface` to an implementation returning
counts keyed by category ID. Configure every reference source before use;
deletion safety cannot cover undisclosed relationships. Index the source
foreign-key columns and use suitable database constraints/transactions for
concurrent writers. No generic polymorphic pivot table is introduced by this
phase. The existing StudioBarg config registers its verified articles,
services and portfolios category_id references.

### Integration and compatibility

The default Slug adapter supports batched active slug reading; custom
implementations of `CategorySlugPortInterface` must implement
`getActiveSlugsForCategories`. Custom SEO adapters must implement
`isAvailable()`, and custom Category repositories must implement
`getDescendantDepth()`. Existing host public URLs and schema are unchanged.
Media deletion delegates to the optional Media storage port rather than
deleting database rows without removing files. Category cache invalidation
is scoped to the module namespace, including non-tagging stores.

The isolated GitHub Actions workflow verifies both Category alone and
Category + Slug + Media, SQLite CRUD/queries, and fresh MySQL migrations.
The actual Article/Service/Portfolio host integration and concurrent
category modifications still require deployment-side tests.
