@props(['entity' => null, 'viewData' => []])
{!! $entity !== null ? app('seo.renderer')->render($entity, is_array($viewData) ? $viewData : []) : ($seoHtml ?? app('seo.renderer')->render(null, is_array($viewData) ? $viewData : [])) !!}
