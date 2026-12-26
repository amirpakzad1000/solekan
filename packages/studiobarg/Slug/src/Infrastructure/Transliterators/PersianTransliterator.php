<?php

declare(strict_types=1);

namespace Studiobarg\Slug\Infrastructure\Transliterators;

use Studiobarg\Slug\Domain\Contracts\TransliteratorInterface;

final class PersianTransliterator implements TransliteratorInterface
{
    private const MAP = [
        'ا' => 'a',  'آ' => 'a',  'ب' => 'b',  'پ' => 'p',  'ت' => 't',
        'ث' => 's',  'ج' => 'j',  'چ' => 'ch', 'ح' => 'h',  'خ' => 'kh',
        'د' => 'd',  'ذ' => 'z',  'ر' => 'r',  'ز' => 'z',  'ژ' => 'zh',
        'س' => 's',  'ش' => 'sh', 'ص' => 's',  'ض' => 'z',  'ط' => 't',
        'ظ' => 'z',  'ع' => 'a',  'غ' => 'gh', 'ف' => 'f',  'ق' => 'gh',
        'ک' => 'k',  'گ' => 'g',  'ل' => 'l',  'م' => 'm',  'ن' => 'n',
        'و' => 'v',  'ه' => 'h',  'ی' => 'y',  'ئ' => 'y',  'ء' => '',
        'ة' => 'h',  'ؤ' => 'v',  'إ' => 'a',  'أ' => 'a',  'ى' => 'a',
        '۰' => '0',  '۱' => '1',  '۲' => '2',  '۳' => '3',  '۴' => '4',
        '۵' => '5',  '۶' => '6',  '۷' => '7',  '۸' => '8',  '۹' => '9',
    ];

    /**
     * @param array<string, string> $customMap
     */
    public function __construct(
        private readonly array $customMap = [],
    ) {}

    public function transliterate(string $text): string
    {
        $map = self::MAP;

        try {
            if (function_exists('config')) {
                $configured = config('slug.transliteration_map', []);
                if (is_array($configured) && $configured !== []) {
                    $map = array_merge($map, $configured);
                }
            }
        } catch (\Throwable) {
        }

        if ($this->customMap !== []) {
            $map = array_merge($map, $this->customMap);
        }

        return strtr($text, $map);
    }
}
