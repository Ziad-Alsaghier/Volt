<?php

declare(strict_types=1);

namespace App\Support;

use Malzariey\FilamentLexicalEditor\Enums\ToolbarItem;
use Malzariey\FilamentLexicalEditor\LexicalEditor;

/**
 * Standardized VOLT GYM Lexical Editor preset with controlled Arabic/Latin fonts,
 * clamped font sizes (12px–32px), balanced toolbar, and automatic server-side XSS sanitization.
 */
final class VoltLexicalEditor
{
    public static function make(string $name, bool $compact = false): LexicalEditor
    {
        $toolbars = $compact
            ? [
                ToolbarItem::FONT_FAMILY,
                ToolbarItem::FONT_SIZE,
                ToolbarItem::DIVIDER,
                ToolbarItem::BOLD,
                ToolbarItem::ITALIC,
                ToolbarItem::UNDERLINE,
                ToolbarItem::TEXT_COLOR,
                ToolbarItem::DIVIDER,
                ToolbarItem::BULLET,
                ToolbarItem::NUMBERED,
                ToolbarItem::DIVIDER,
                ToolbarItem::START,
                ToolbarItem::CENTER,
                ToolbarItem::END,
                ToolbarItem::CLEAR,
            ]
            : [
                ToolbarItem::UNDO,
                ToolbarItem::REDO,
                ToolbarItem::DIVIDER,
                ToolbarItem::FONT_FAMILY,
                ToolbarItem::FONT_SIZE,
                ToolbarItem::DIVIDER,
                ToolbarItem::NORMAL,
                ToolbarItem::H2,
                ToolbarItem::H3,
                ToolbarItem::DIVIDER,
                ToolbarItem::BOLD,
                ToolbarItem::ITALIC,
                ToolbarItem::UNDERLINE,
                ToolbarItem::STRIKETHROUGH,
                ToolbarItem::DIVIDER,
                ToolbarItem::TEXT_COLOR,
                ToolbarItem::BACKGROUND_COLOR,
                ToolbarItem::DIVIDER,
                ToolbarItem::BULLET,
                ToolbarItem::NUMBERED,
                ToolbarItem::QUOTE,
                ToolbarItem::DIVIDER,
                ToolbarItem::START,
                ToolbarItem::CENTER,
                ToolbarItem::END,
                ToolbarItem::JUSTIFY,
                ToolbarItem::DIVIDER,
                ToolbarItem::LINK,
                ToolbarItem::HR,
                ToolbarItem::CLEAR,
            ];

        return LexicalEditor::make($name)
            ->enabledToolbars($toolbars)
            ->dehydrateStateUsing(static fn (?string $state): ?string => SafeHtml::sanitize($state))
            ->columnSpanFull();
    }
}
