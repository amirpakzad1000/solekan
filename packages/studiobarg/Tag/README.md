# Tag

Reusable Laravel 12 bilingual tag package. Install an exported Composer path package, or the `taxonomy` starter profile. No Category, Article, SEO, Slug, Eventing, User, Dashboard or RolePermission package is required. The package registers its existing three migrations by default (set `tag.load_migrations=false` before migrating to opt out). Installation itself does not create tables. Admin routes are disabled by default; enable them deliberately and configure host authentication, policy and optional layout. The default policy denies users without an explicitly granted permission. Legacy quick-store retains Persian/English fields; configure supported locales for the normal CRUD.

## Shared taggable relationship for new content
Use this in a consumer's Eloquent model and register a stable alias (not a user-controlled class name).

```php
use Studiobarg\Tag\Domain\Ports\TaggableModelInterface;
use Studiobarg\Tag\Infrastructure\Models\Concerns\HasTags;

class Product extends \Illuminate\Database\Eloquent\Model implements TaggableModelInterface
{
    use HasTags;
}
```

In a consumer ServiceProvider::boot or config/tag.php:
```php
app(\Studiobarg\Tag\Domain\Ports\TaggableResolverInterface::class)
    ->register('product', \App\Models\Product::class);
```

After the consumer authorizes its own resource:
```php
$assignments = app(\Studiobarg\Tag\Application\Services\TagAssignmentService::class);
$assignments->sync('product', $product->getKey(), [$tagId]);
$ids = $assignments->ids('product', $product->getKey());
```

All tag IDs must exist; duplicate input IDs are collapsed, an empty list detaches all, missing targets fail, and unregistered/legacy model types fail. The existing pivot supports integer and UUID content IDs on the same connection. Authorize the owning content and tenant in the host; the service is not an HTTP endpoint. Call sync with an empty list before permanently deleting content (within the same transaction); generic polymorphic targets cannot have a foreign key to all possible model tables. Tag deletion cascades to its pivot records. Existing Article still uses its legacy article_tag relationship; do not write those links twice. The article content adapter remains optional and existing article routes/URLs remain unchanged.

Slug is optional: no public slug/URL is generated without an adapter. List pages resolve slugs through an optional batch read port, not a join on another module's table. The default empty content adapter is not proof that no tagged content exists; bind TagContentPortInterface to the consumer's published-content query when serving a public tag page. No external API or scheduler is required.
