<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum NavGroup: string implements HasLabel
{
    case Overview = 'overview';
    case FrontDesk = 'front_desk';
    case SalesCrm = 'sales_crm';
    case Tasks = 'tasks';
    case SalesManagement = 'sales_management';
    case Commissions = 'commissions';
    case Membership = 'membership';
    case Catalog = 'catalog';
    case Finance = 'finance';
    case Retention = 'retention';
    case Insights = 'insights';
    case Administration = 'administration';

    public function getLabel(): string
    {
        return __('navigation.groups.'.$this->value);
    }

    public function sort(): int
    {
        return match ($this) {
            self::Overview => 1,
            self::FrontDesk => 2,
            self::SalesCrm => 3,
            self::Tasks => 4,
            self::SalesManagement => 5,
            self::Commissions => 6,
            self::Membership => 7,
            self::Catalog => 8,
            self::Finance => 9,
            self::Retention => 10,
            self::Insights => 11,
            self::Administration => 12,
        };
    }

    public function collapsedByDefault(): bool
    {
        return in_array($this, [self::Retention, self::Administration], true);
    }
}
