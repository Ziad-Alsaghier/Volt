<?php

declare(strict_types=1);

namespace App\Support;

use Malzariey\FilamentLexicalEditor\Enums\ToolbarItem;
use Malzariey\FilamentLexicalEditor\LexicalEditor;

/**
 * Standardized VOLT GYM Lexical Editor preset with controlled Arabic/Latin fonts,
 * clamped font sizes (12px–32px), balanced toolbar, and automatic server-side XSS sanitization.
 *
 * Items are listed in reading order. The editor view buckets them into groups
 * (history, block type, inline marks, lists, alignment, insert, typeface, colour,
 * utilities) and draws the separators itself, so no DIVIDER items belong here.
 */
final class VoltLexicalEditor
{
    public static function make(string $name, bool $compact = false): LexicalEditor
    {
        $toolbars = $compact
            ? [
                ToolbarItem::BOLD,
                ToolbarItem::ITALIC,
                ToolbarItem::UNDERLINE,
                ToolbarItem::BULLET,
                ToolbarItem::NUMBERED,
                ToolbarItem::START,
                ToolbarItem::CENTER,
                ToolbarItem::END,
                ToolbarItem::FONT_FAMILY,
                ToolbarItem::FONT_SIZE,
                ToolbarItem::TEXT_COLOR,
                ToolbarItem::CLEAR,
            ]
            : [
                ToolbarItem::UNDO,
                ToolbarItem::REDO,
                ToolbarItem::NORMAL,
                ToolbarItem::H2,
                ToolbarItem::H3,
                ToolbarItem::BOLD,
                ToolbarItem::ITALIC,
                ToolbarItem::UNDERLINE,
                ToolbarItem::STRIKETHROUGH,
                ToolbarItem::BULLET,
                ToolbarItem::NUMBERED,
                ToolbarItem::QUOTE,
                ToolbarItem::START,
                ToolbarItem::CENTER,
                ToolbarItem::END,
                ToolbarItem::JUSTIFY,
                ToolbarItem::LINK,
                ToolbarItem::HR,
                ToolbarItem::FONT_FAMILY,
                ToolbarItem::FONT_SIZE,
                ToolbarItem::TEXT_COLOR,
                ToolbarItem::BACKGROUND_COLOR,
                ToolbarItem::CLEAR,
            ];

        return LexicalEditor::make($name)
            ->enabledToolbars($toolbars)
            ->dehydrateStateUsing(static fn (?string $state): ?string => SafeHtml::sanitize($state))
            ->columnSpanFull();
    }
}
