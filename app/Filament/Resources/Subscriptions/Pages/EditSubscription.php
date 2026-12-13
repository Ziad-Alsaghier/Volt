<?php

declare(strict_types=1);

namespace App\Filament\Resources\Subscriptions\Pages;

use App\Filament\Resources\Subscriptions\SubscriptionResource;
use App\Models\Subscription;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditSubscription extends EditRecord
{
    protected static string $resource = SubscriptionResource::class;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        /** @var Subscription $record */
        $record = $this->getRecord();
        $priceEgp = round(($record->price_snapshot_halalas ?? 0) / 100, 2);
        $discountEgp = round(($record->discount_halalas ?? 0) / 100, 2);
        $taxEgp = round(($record->tax_halalas ?? 0) / 100, 2);
        $taxable = max(0.0, $priceEgp - $discountEgp);
        $taxRate = $taxable > 0 ? round(($taxEgp / $taxable) * 100, 2) : (float) ($record->plan?->tax_rate ?? 15.0);

        return [
            ...$data,
            'price_egp' => $priceEgp,
            'discount_egp' => $discountEgp,
            'tax_rate_percent' => $taxRate,
            'tax_egp' => $taxEgp,
            'total_egp' => round(($record->total_halalas ?? 0) / 100, 2),
            'paid_egp' => round(($record->paid_halalas ?? 0) / 100, 2),
            'balance_egp' => round(($record->balance_halalas ?? 0) / 100, 2),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        $priceHalalas = (int) round(((float) ($data['price_egp'] ?? 0)) * 100);
        $discountHalalas = (int) round(((float) ($data['discount_egp'] ?? 0)) * 100);
        $taxHalalas = (int) round(((float) ($data['tax_egp'] ?? 0)) * 100);
        $totalHalalas = (int) round(((float) ($data['total_egp'] ?? 0)) * 100);
        $paidHalalas = (int) round(((float) ($data['paid_egp'] ?? 0)) * 100);
        $balanceHalalas = max(0, $totalHalalas - $paidHalalas);

        unset(
            $data['price_egp'],
            $data['discount_egp'],
            $data['tax_rate_percent'],
            $data['tax_egp'],
            $data['total_egp'],
            $data['paid_egp'],
            $data['balance_egp'],
            $data['payment_method'],
            $data['payment_reference'],
        );

        return [
            ...$data,
            'price_snapshot_halalas' => $priceHalalas,
            'discount_halalas' => $discountHalalas,
            'tax_halalas' => $taxHalalas,
            'total_halalas' => $totalHalalas,
            'paid_halalas' => $paidHalalas,
            'balance_halalas' => $balanceHalalas,
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make(),
            ForceDeleteAction::make(),
            RestoreAction::make(),
        ];
    }
}
