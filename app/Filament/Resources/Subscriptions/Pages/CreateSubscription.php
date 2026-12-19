<?php

declare(strict_types=1);

namespace App\Filament\Resources\Subscriptions\Pages;

use App\Enums\MemberStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Filament\Resources\Subscriptions\Schemas\SubscriptionForm;
use App\Filament\Resources\Subscriptions\SubscriptionResource;
use App\Models\Addon;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\Subscription;
use App\Services\MemberAddonService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class CreateSubscription extends CreateRecord
{
    protected static string $resource = SubscriptionResource::class;

    private string $initialPaymentMethod = PaymentMethod::Mada->value;

    private ?string $initialPaymentReference = null;

    /** @var list<int> */
    private array $bundledAddonIds = [];

    protected function afterFill(): void
    {
        $planId = request()->integer('plan_id');
        if ($planId > 0 && ($plan = Plan::query()->find($planId))) {
            $startsAt = now()->toDateString();
            $priceEgp = round($plan->price_halalas / 100, 2);
            $taxRate = (float) $plan->tax_rate;
            $taxEgp = round($priceEgp * ($taxRate / 100), 2);
            $totalEgp = round($priceEgp + $taxEgp, 2);

            $this->form->fill([
                ...$this->data,
                'plan_id' => $plan->id,
                'starts_at' => $startsAt,
                'ends_at' => SubscriptionForm::computeEndDate($startsAt, $plan),
                'invitations_total' => (int) $plan->invitations_count,
                'sessions_total' => $plan->sessions_count,
                'price_egp' => $priceEgp,
                'discount_egp' => 0,
                'tax_rate_percent' => $taxRate,
                'tax_egp' => $taxEgp,
                'total_egp' => $totalEgp,
                'paid_egp' => $totalEgp,
                'balance_egp' => 0,
                'payment_method' => PaymentMethod::Mada->value,
            ]);
        }
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $this->initialPaymentMethod = (string) ($data['payment_method'] ?? PaymentMethod::Mada->value);
        $this->initialPaymentReference = filled($data['payment_reference'] ?? null) ? (string) $data['payment_reference'] : null;
        $this->bundledAddonIds = array_values(array_map('intval', (array) ($data['addon_ids'] ?? [])));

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
            $data['addon_ids'],
        );

        return [
            ...$data,
            'original_ends_at' => $data['ends_at'] ?? null,
            'price_snapshot_halalas' => $priceHalalas,
            'discount_halalas' => $discountHalalas,
            'tax_halalas' => $taxHalalas,
            'total_halalas' => $totalHalalas,
            'paid_halalas' => $paidHalalas,
            'balance_halalas' => $balanceHalalas,
            'created_by' => auth()->id(),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        return DB::transaction(function () use ($data): Subscription {
            /** @var Subscription $subscription */
            $subscription = static::getModel()::create($data);

            if ($subscription->paid_halalas > 0) {
                Payment::query()->create([
                    'branch_id' => $subscription->branch_id,
                    'subscription_id' => $subscription->id,
                    'member_id' => $subscription->member_id,
                    'amount_halalas' => $subscription->paid_halalas,
                    'method' => PaymentMethod::tryFrom($this->initialPaymentMethod) ?? PaymentMethod::Mada,
                    'status' => PaymentStatus::Paid,
                    'reference' => $this->initialPaymentReference,
                    'paid_at' => now(),
                    'received_by' => auth()->id(),
                ]);
            }

            $subscription->member()
                ->whereNotIn('status', [MemberStatus::Blocked->value, MemberStatus::Archived->value])
                ->update(['status' => MemberStatus::Active->value]);

            if ($this->bundledAddonIds !== []) {
                $addonService = app(MemberAddonService::class);
                $paymentMethod = PaymentMethod::tryFrom($this->initialPaymentMethod) ?? PaymentMethod::Mada;

                foreach ($this->bundledAddonIds as $addonId) {
                    $addon = Addon::query()->where('is_active', true)->find($addonId);
                    if ($addon !== null) {
                        $addonService->assign($subscription->member, $addon, [
                            'subscription_id' => $subscription->id,
                            'branch_id' => $subscription->branch_id,
                            'payment_method' => $paymentMethod,
                            'payment_reference' => $this->initialPaymentReference,
                            'paid_halalas' => 0,
                        ]);
                    }
                }
            }

            return $subscription;
        }, attempts: 3);
    }

    protected function getRedirectUrl(): string
    {
        return SubscriptionResource::getUrl('view', ['record' => $this->getRecord()]);
    }
}
