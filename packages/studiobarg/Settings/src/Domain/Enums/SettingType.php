<?php

declare(strict_types=1);

namespace Studiobarg\Settings\Domain\Enums;

enum SettingType: string
{
    case TEXT = 'text';
    case TEXTAREA = 'textarea';
    case RICH_TEXT = 'rich_text';
    case IMAGE = 'image';
    case BOOLEAN = 'boolean';
    case JSON = 'json';

    public static function fromString(string $type): self
    {
        return match (strtolower($type)) {
            'text', 'string' => self::TEXT,
            'textarea'       => self::TEXTAREA,
            'rich_text'      => self::RICH_TEXT,
            'image'          => self::IMAGE,
            'boolean', 'bool'=> self::BOOLEAN,
            'json'           => self::JSON,
            default          => throw new \InvalidArgumentException("Invalid setting type: {$type}"),
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
