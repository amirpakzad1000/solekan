<?php

namespace Studiobarg\Service\Domain\Services;

class SlugGenerator
{
    public static function generate(string $text): string
    {
        $text = mb_strtolower($text, 'UTF-8');
        
        $text = preg_replace('~[^\pL\d]+~u', '-', $text);
        
        $text = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text);
        
        $text = preg_replace('~[^-\w]+~', '', $text);
        
        $text = trim($text, '-');
        
        $text = preg_replace('~-+~', '-', $text);
        
        return $text ?: 'slug';
    }
}
