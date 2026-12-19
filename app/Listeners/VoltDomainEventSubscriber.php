<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Enums\CheckInStatus;
use App\Events\CashRegisterClosed;
use App\Events\CheckInCompleted;
use App\Events\FreezeStateChanged;
use App\Events\GuestInvitationRedeemed;
use App\Events\InvoicePaid;
use App\Events\LeadConverted;
use App\Events\MemberAddonChanged;
use App\Events\OfferApproved;
use App\Events\PaymentRecorded;
use App\Events\PaymentRefunded;
use App\Events\SubscriptionCancelled;
use App\Events\SubscriptionCreated;
use App\Events\SubscriptionExpiringSoon;
use App\Events\SubscriptionExtended;
use App\Events\SubscriptionStatusChanged;
use App\Jobs\ProcessDomainAlertJob;
use App\Services\DashboardCacheInvalidator;
use App\Services\OccupancyService;
use Illuminate\Events\Dispatcher;

class VoltDomainEventSubscriber
{
    public function __construct(
        private readonly DashboardCacheInvalidator $cacheInvalidator,
        private readonly OccupancyService $occupancy,
    ) {}

    public function handleSubscriptionCreated(SubscriptionCreated $event): void
    {
        $sub = $event->subscription->loadMissing('member');
        $this->cacheInvalidator->forgetAll($sub->branch_id);

        ProcessDomainAlertJob::dispatch(
            branchId: $sub->branch_id,
            title: __('alerts.subscription_created', ['code' => $sub->member?->member_code ?? '#'.$sub->member_id]),
            body: __('alerts.total_amount', ['amount' => number_format($sub->total_halalas / 100, 2).' '.config('volt.currency_symbol', 'ج.م')]),
            level: 'success',
        );
    }

    public function handleSubscriptionCancelled(SubscriptionCancelled $event): void
    {
        $sub = $event->subscription->loadMissing('member');
        $this->cacheInvalidator->forgetAll($sub->branch_id);

        ProcessDomainAlertJob::dispatch(
            branchId: $sub->branch_id,
            title: __('alerts.subscription_cancelled', ['code' => $sub->member?->member_code ?? '#'.$sub->member_id]),
            body: $event->reason,
            level: 'warning',
        );
    }

    public function handlePaymentRecorded(PaymentRecorded $event): void
    {
        $payment = $event->payment;
        $this->cacheInvalidator->forgetAll($payment->branch_id);

        ProcessDomainAlertJob::dispatch(
            branchId: $payment->branch_id,
            title: __('alerts.payment_recorded', ['receipt' => $payment->receipt_no]),
            body: number_format($payment->amount_halalas / 100, 2).' '.config('volt.currency_symbol', 'ج.م'),
            level: 'success',
            roles: ['Super Admin', 'Owner', 'Branch Manager', 'Accountant'],
        );
    }

    public function handlePaymentRefunded(PaymentRefunded $event): void
    {
        $payment = $event->payment;
        $this->cacheInvalidator->forgetAll($payment->branch_id);

        ProcessDomainAlertJob::dispatch(
            branchId: $payment->branch_id,
            title: __('alerts.payment_refunded', ['receipt' => $payment->receipt_no]),
            body: number_format($payment->amount_halalas / 100, 2).' '.config('volt.currency_symbol', 'ج.م'),
            level: 'danger',
            roles: ['Super Admin', 'Owner', 'Branch Manager', 'Accountant'],
        );
    }

    public function handleFreezeStateChanged(FreezeStateChanged $event): void
    {
        $freeze = $event->freeze;
        $this->cacheInvalidator->forgetAll($freeze->branch_id);

        $level = match ($event->transition) {
            'requested' => 'warning',
            'rejected' => 'danger',
            'approved', 'unfrozen', 'activated' => 'info',
            default => 'info',
        };

        ProcessDomainAlertJob::dispatch(
            branchId: $freeze->branch_id,
            title: __('alerts.freeze_'.$event->transition, ['days' => $freeze->days]),
            body: $freeze->notes,
            level: $level,
        );
    }

    public function handleCheckInCompleted(CheckInCompleted $event): void
    {
        $checkIn = $event->checkIn;
        $this->occupancy->bust($checkIn->branch_id);
        $this->cacheInvalidator->forgetAll($checkIn->branch_id);

        if ($event->isOverridden) {
            ProcessDomainAlertJob::dispatch(
                branchId: $checkIn->branch_id,
                title: __('alerts.checkin_override'),
                body: $checkIn->override_reason,
                level: 'warning',
            );

            return;
        }

        if ($checkIn->status !== CheckInStatus::Denied) {
            $snap = $this->occupancy->snapshot($checkIn->branch_id);
            if ($snap['percent'] >= 90.0) {
                ProcessDomainAlertJob::dispatch(
                    branchId: $checkIn->branch_id,
                    title: __('alerts.capacity_high', ['percent' => $snap['percent']]),
                    body: "{$snap['current']} / {$snap['capacity']}",
                    level: 'warning',
                );
            }
        }
    }

    public function handleGuestInvitationRedeemed(GuestInvitationRedeemed $event): void
    {
        $inv = $event->invitation;
        $this->cacheInvalidator->forgetAll($inv->branch_id);

        ProcessDomainAlertJob::dispatch(
            branchId: $inv->branch_id,
            title: __('alerts.invitation_redeemed', ['code' => $inv->code]),
            body: $inv->guest_name.' ('.$inv->guest_phone.')',
            level: 'info',
        );
    }

    public function handleLeadConverted(LeadConverted $event): void
    {
        $this->cacheInvalidator->forgetAll($event->member->branch_id);

        ProcessDomainAlertJob::dispatch(
            branchId: $event->member->branch_id,
            title: __('alerts.lead_converted', ['lead' => $event->lead->code, 'member' => $event->member->member_code]),
            level: 'success',
        );
    }

    public function handleMemberAddonChanged(MemberAddonChanged $event): void
    {
        $addon = $event->memberAddon;
        $this->cacheInvalidator->forgetAll($addon->branch_id);

        $level = match ($event->action) {
            'low_balance', 'cancelled' => 'warning',
            'purchased', 'renewed' => 'success',
            default => 'info',
        };

        $title = match ($event->action) {
            'low_balance' => __('alerts.addon_low_balance', [
                'code' => $addon->code,
                'remaining' => $event->remainingSessions ?? 0,
            ]),
            'purchased' => __('alerts.addon_purchased', ['code' => $addon->code]),
            'renewed' => __('alerts.addon_renewed', ['code' => $addon->code]),
            'deducted' => __('alerts.addon_deducted', [
                'code' => $addon->code,
                'remaining' => $event->remainingSessions ?? '∞',
            ]),
            'reversed' => __('alerts.addon_reversed', ['code' => $addon->code]),
            'cancelled' => __('alerts.addon_cancelled', ['code' => $addon->code]),
            default => __('alerts.addon_purchased', ['code' => $addon->code]),
        };

        ProcessDomainAlertJob::dispatch(
            branchId: $addon->branch_id,
            title: $title,
            body: $event->note,
            level: $level,
            roles: ['Super Admin', 'Owner', 'Branch Manager'],
        );
    }

    public function handleSubscriptionStatusChanged(SubscriptionStatusChanged $event): void
    {
        $sub = $event->subscription->loadMissing('member');
        $this->cacheInvalidator->forgetAll($sub->branch_id);

        ProcessDomainAlertJob::dispatch(
            branchId: $sub->branch_id,
            title: __('alerts.subscription_status_changed', [
                'code' => $sub->member?->member_code ?? '#'.$sub->member_id,
                'from' => $event->fromStatus->getLabel(),
                'to' => $event->toStatus->getLabel(),
            ]),
            level: $event->toStatus->value === 'expired' ? 'warning' : 'info',
        );
    }

    public function handleSubscriptionExtended(SubscriptionExtended $event): void
    {
        $sub = $event->subscription->loadMissing('member');
        $this->cacheInvalidator->forgetAll($sub->branch_id);

        ProcessDomainAlertJob::dispatch(
            branchId: $sub->branch_id,
            title: __('alerts.subscription_extended', [
                'code' => $sub->member?->member_code ?? '#'.$sub->member_id,
                'days' => $event->daysAdded,
            ]),
            level: 'success',
        );
    }

    public function handleSubscriptionExpiringSoon(SubscriptionExpiringSoon $event): void
    {
        $this->cacheInvalidator->forgetAll($event->subscription->branch_id);
    }

    public function handleCashRegisterClosed(CashRegisterClosed $event): void
    {
        $reg = $event->cashRegister;
        $this->cacheInvalidator->forgetAll($reg->branch_id);

        ProcessDomainAlertJob::dispatch(
            branchId: $reg->branch_id,
            title: __('alerts.cash_register_closed'),
            body: __('alerts.cash_variance', [
                'amount' => number_format($event->varianceHalalas / 100, 2).' '.config('volt.currency_symbol', 'ج.م'),
            ]),
            level: $event->varianceHalalas === 0 ? 'success' : 'warning',
            roles: ['Super Admin', 'Owner', 'Branch Manager', 'Accountant'],
        );
    }

    public function handleInvoicePaid(InvoicePaid $event): void
    {
        $inv = $event->invoice;
        $this->cacheInvalidator->forgetAll($inv->branch_id);

        ProcessDomainAlertJob::dispatch(
            branchId: $inv->branch_id,
            title: __('alerts.invoice_paid', ['no' => $inv->invoice_no]),
            level: 'success',
            roles: ['Super Admin', 'Owner', 'Branch Manager', 'Accountant'],
        );
    }

    public function handleOfferApproved(OfferApproved $event): void
    {
        $offer = $event->offer;
        ProcessDomainAlertJob::dispatch(
            branchId: $offer->branch_id,
            title: __('alerts.offer_approved', ['no' => $offer->number]),
            level: 'success',
        );
    }

    public function subscribe(Dispatcher $events): void
    {
        $events->listen(SubscriptionCreated::class, [self::class, 'handleSubscriptionCreated']);
        $events->listen(SubscriptionCancelled::class, [self::class, 'handleSubscriptionCancelled']);
        $events->listen(SubscriptionStatusChanged::class, [self::class, 'handleSubscriptionStatusChanged']);
        $events->listen(SubscriptionExtended::class, [self::class, 'handleSubscriptionExtended']);
        $events->listen(SubscriptionExpiringSoon::class, [self::class, 'handleSubscriptionExpiringSoon']);
        $events->listen(PaymentRecorded::class, [self::class, 'handlePaymentRecorded']);
        $events->listen(PaymentRefunded::class, [self::class, 'handlePaymentRefunded']);
        $events->listen(FreezeStateChanged::class, [self::class, 'handleFreezeStateChanged']);
        $events->listen(CheckInCompleted::class, [self::class, 'handleCheckInCompleted']);
        $events->listen(GuestInvitationRedeemed::class, [self::class, 'handleGuestInvitationRedeemed']);
        $events->listen(LeadConverted::class, [self::class, 'handleLeadConverted']);
        $events->listen(MemberAddonChanged::class, [self::class, 'handleMemberAddonChanged']);
        $events->listen(CashRegisterClosed::class, [self::class, 'handleCashRegisterClosed']);
        $events->listen(InvoicePaid::class, [self::class, 'handleInvoicePaid']);
        $events->listen(OfferApproved::class, [self::class, 'handleOfferApproved']);
    }
}
