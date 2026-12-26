{{-- The host component is optional. Resolve it at render time, not during view:cache. --}}
<x-dynamic-component component="slug-field"
    :id="'slug_' . $lang"
    :name="'translations[' . $lang . '][slug]'"
    :title-field-id="'name_' . $lang"
    :base-url="$lang === 'fa' ? url('/categories/') . '/' : url('/' . $lang . '/categories/') . '/'"
    :unique-check-url="route('admin.slug.check', ['entity_type' => 'category', 'lang' => $lang])" />
