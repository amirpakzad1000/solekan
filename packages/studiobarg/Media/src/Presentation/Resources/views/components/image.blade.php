@props([
    'media'      => null,
    'model'      => null,
    'collection' => 'default',
    'conversion' => 'public',
    'src'        => null,
    'alt'        => null,
    'class'      => '',
    'loading'    => 'lazy',
    'width'      => null,
    'height'     => null,
    'picture'    => true,
])

@php
    $placeholder = (string) config('media.placeholder_url', '/front/img/all-images/single-img1.png');
    $webpUrl = null;
    $fallbackUrl = null;
    $resolvedAlt = $alt;

    if ($media !== null) {
        $mediaModel = $media instanceof \Studiobarg\Media\Infrastructure\Persistence\Models\MediaModel
            ? $media
            : (is_string($media) && $media !== '' ? \Studiobarg\Media\Infrastructure\Persistence\Models\MediaModel::find($media) : null);

        if ($mediaModel) {
            $webpUrl = $mediaModel->getWebpUrl($conversion);
            try {
                $targetConv = ($conversion !== 'webp' && $conversion !== '' && $mediaModel->hasGeneratedConversion($conversion))
                    ? $conversion
                    : '';
                $fallbackUrl = $mediaModel->getUrl($targetConv);
            } catch (\Throwable) {
                $fallbackUrl = $mediaModel->getUrl();
            }
            if (!$resolvedAlt) {
                $resolvedAlt = $mediaModel->alt ?? $mediaModel->name;
            }
        } elseif (is_string($media) && $media !== '') {
            $webpUrl = function_exists('media_webp_url') ? media_webp_url($media, $conversion) : null;
            $fallbackUrl = function_exists('media_public_url') ? media_public_url($media, $conversion) : null;
        }
    } elseif ($model !== null) {
        if (function_exists('media_public_url_for_model')) {
            $webpUrl = media_public_url_for_model($model, $collection, $conversion);
        }
        if (method_exists($model, 'getFirstMediaUrl')) {
            $fallbackUrl = $model->getFirstMediaUrl($collection, $conversion !== 'webp' ? $conversion : '') ?: null;
        }
        if (!$resolvedAlt && isset($model->title)) {
            $resolvedAlt = (string) $model->title;
        } elseif (!$resolvedAlt && isset($model->name)) {
            $resolvedAlt = (string) $model->name;
        }
    } elseif ($src !== null) {
        $fallbackUrl = $src;
        if (str_ends_with(strtolower($src), '.webp')) {
            $webpUrl = $src;
        }
    }

    $fallbackUrl = $fallbackUrl ?: $placeholder;
    $webpUrl = $webpUrl ?: $fallbackUrl;
    $resolvedAlt = (string) ($resolvedAlt ?? '');
    $isWebp = str_ends_with(strtolower(parse_url($webpUrl, PHP_URL_PATH) ?? ''), '.webp');

    $imgAttributes = $attributes->merge([
        'alt'      => $resolvedAlt,
        'class'    => $class ?: null,
        'loading'  => $loading,
        'width'    => $width ?: null,
        'height'   => $height ?: null,
        'decoding' => 'async',
    ])->filter(fn ($val) => $val !== null);
@endphp

@if($picture && $isWebp && $webpUrl !== $fallbackUrl)
    <picture class="media-picture">
        <source srcset="{{ $webpUrl }}" type="image/webp">
        <img
            src="{{ $fallbackUrl }}"
            {{ $imgAttributes }}
        >
    </picture>
@else
    <img
        src="{{ $webpUrl ?: $fallbackUrl }}"
        {{ $imgAttributes }}
    >
@endif
