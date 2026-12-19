<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\CheckInMethod;
use App\Enums\CheckInStatus;
use App\Enums\DenialReason;
use App\Enums\FreezeStatus;
use App\Enums\InvitationStatus;
use App\Enums\MemberStatus;
use App\Enums\OfferStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\SubscriptionStatus;
use App\Events\CheckInCompleted;
use App\Events\FreezeStateChanged;
use App\Events\GuestInvitationRedeemed;
use App\Events\LeadConverted;
use App\Events\PaymentRecorded;
use App\Events\PaymentRefunded;
use App\Events\SubscriptionCancelled;
use App\Events\SubscriptionCreated;
use App\Jobs\ProcessDomainAlertJob;
use App\Models\Branch;
use App\Models\CheckIn;
use App\Models\Freeze;
use App\Models\GuestInvitation;
use App\Models\Lead;
use App\Models\Member;
use App\Models\Offer;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use App\Services\CheckInService;
use App\Services\Crm\ConvertLeadService;
use App\Services\FreezeService;
use App\Services\InvitationService;
use App\Services\PaymentService;
use App\Services\SubscriptionService;
use App\Services\VoltNotifier;
use Carbon\CarbonImmutable;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use InvalidArgumentException;
use Tests\TestCase;

class VoltAuditAndConcurrencyTest extends TestCase
{
    use RefreshDatabase;

    private function seedBase(): array
    {
        $this->seed(DatabaseSeeder::class);

        $branch = Branch::query()->firstOrFail();
        $plan = Plan::query()->where('is_active', true)->firstOrFail();
        $owner = User::query()->where('email', 'owner@voltgym.test')->firstOrFail();
        $member = Member::query()->create([
            'branch_id' => $branch->id,
            'name' => ['ar' => 'عضو اختبار', 'en' => 'Audit Member'],
            'phone' => '+201055551111',
            'status' => MemberStatus::Active,
        ]);

        return [$branch, $plan, $owner, $member];
    }

    public function test_payment_service_activates_pending_subscription_and_blocks_overpayment(): void
    {
        Event::fake([PaymentRecorded::class, PaymentRefunded::class, SubscriptionCreated::class]);

        [$branch, $plan, $owner, $member] = $this->seedBase();
        $subService = app(SubscriptionService::class);
        $payService = app(PaymentService::class);

        $sub = $subService->create($member, $plan, ['paid_halalas' => 0]);
        $this->assertSame(SubscriptionStatus::PendingPayment, $sub->status);
        $this->assertGreaterThan(0, $sub->balance_halalas);

        // Partial payment auto-activates subscription & member
        $partial = intdiv($sub->balance_halalas, 2);
        $payment = $payService->record($sub, $partial, PaymentMethod::Cash, 'POS-1', $owner);

        $sub->refresh();
        $this->assertSame(SubscriptionStatus::Active, $sub->status);
        $this->assertSame($partial, $sub->paid_halalas);
        Event::assertDispatched(PaymentRecorded::class);

        // Overpayment must throw
        try {
            $payService->record($sub, $sub->balance_halalas + 100, PaymentMethod::Cash, 'POS-OVER', $owner);
            $this->fail('Expected overpayment to throw InvalidArgumentException');
        } catch (InvalidArgumentException) {
            $this->assertTrue(true);
        }

        // Zero amount must throw
        try {
            $payService->record($sub, 0, PaymentMethod::Cash, null, $owner);
            $this->fail('Expected zero payment to throw InvalidArgumentException');
        } catch (InvalidArgumentException) {
            $this->assertTrue(true);
        }

        // Refund recalculates subscription balance and dispatches event
        $payService->refund($payment, 'Customer request');
        $sub->refresh();
        $this->assertSame(0, $sub->paid_halalas);
        $this->assertSame($sub->total_halalas, $sub->balance_halalas);
        Event::assertDispatched(PaymentRefunded::class);

        // Refunding an already-refunded payment must throw
        $this->expectException(InvalidArgumentException::class);
        $payService->refund($payment);
    }

    public function test_payment_mark_paid_is_idempotent_and_syncs_balance(): void
    {
        [$branch, $plan, $owner, $member] = $this->seedBase();
        $sub = app(SubscriptionService::class)->create($member, $plan, ['paid_halalas' => 0]);

        $pendingPayment = Payment::query()->create([
            'subscription_id' => $sub->id,
            'member_id' => $member->id,
            'branch_id' => $branch->id,
            'amount_halalas' => $sub->total_halalas,
            'method' => PaymentMethod::Mada,
            'status' => PaymentStatus::Pending,
            'paid_at' => now(),
        ]);

        $service = app(PaymentService::class);
        $service->markPaid($pendingPayment, $owner);
        $service->markPaid($pendingPayment, $owner); // idempotent second call

        $sub->refresh();
        $this->assertSame(SubscriptionStatus::Active, $sub->status);
        $this->assertSame($sub->total_halalas, $sub->paid_halalas);
        $this->assertSame(0, $sub->balance_halalas);
    }

    public function test_checkin_prevents_duplicates_pending_payment_and_capacity_overflow(): void
    {
        Event::fake([CheckInCompleted::class]);

        [$branch, $plan, $owner, $member] = $this->seedBase();
        $existingInside = CheckIn::query()
            ->where('branch_id', $branch->id)
            ->whereIn('status', [CheckInStatus::Allowed, CheckInStatus::Warning])
            ->whereNull('checked_out_at')
            ->where('checked_in_at', '>=', now()->subHours(12))
            ->count();
        $branch->update(['capacity' => $existingInside + 1]);
        $checkInService = app(CheckInService::class);

        // PendingPayment must be denied
        $pendingSub = app(SubscriptionService::class)->create($member, $plan, ['paid_halalas' => 0]);
        $deniedPending = $checkInService->attempt($member->member_code, $branch->id, CheckInMethod::Qr);
        $this->assertSame(CheckInStatus::Denied, $deniedPending->status);
        $this->assertContains(DenialReason::OverdueInstallment, $deniedPending->reasons);

        // Activate subscription and check in
        app(PaymentService::class)->record($pendingSub, $pendingSub->balance_halalas, PaymentMethod::Cash, null, $owner);
        $first = $checkInService->attempt($member->member_code, $branch->id, CheckInMethod::Qr);
        $this->assertNotSame(CheckInStatus::Denied, $first->status, 'First check-in unexpectedly denied: '.implode(',', array_map(fn ($r) => $r->value, $first->reasons)));
        Event::assertDispatched(CheckInCompleted::class);

        // Duplicate check-in must be denied
        $duplicate = $checkInService->attempt($member->member_code, $branch->id, CheckInMethod::Qr);
        $this->assertSame(CheckInStatus::Denied, $duplicate->status);
        $this->assertContains(DenialReason::AlreadyInside, $duplicate->reasons);

        // Second member hits live branch capacity (1/1)
        $member2 = Member::query()->create([
            'branch_id' => $branch->id,
            'name' => ['ar' => 'عضو ثاني', 'en' => 'Second Member'],
            'phone' => '+201055552222',
            'status' => MemberStatus::Active,
        ]);
        app(SubscriptionService::class)->create($member2, $plan);
        $overflow = $checkInService->attempt($member2->member_code, $branch->id, CheckInMethod::Qr);
        $this->assertSame(CheckInStatus::Denied, $overflow->status);
        $this->assertContains(DenialReason::BranchAtCapacity, $overflow->reasons);

        // Check-out is idempotent and frees capacity
        $checkedOut = $checkInService->checkOut($first->checkIn);
        $checkedOutAgain = $checkInService->checkOut($checkedOut);
        $this->assertNotNull($checkedOutAgain->checked_out_at);

        $afterExit = $checkInService->attempt($member2->member_code, $branch->id, CheckInMethod::Qr);
        $this->assertNotSame(CheckInStatus::Denied, $afterExit->status);
    }

    public function test_freeze_service_blocks_invalid_status_overlap_and_double_approval(): void
    {
        Event::fake([FreezeStateChanged::class]);

        [$branch, $plan, $owner, $member] = $this->seedBase();
        $plan->update([
            'freeze_policy' => [
                'allowed' => true,
                'max_total_days' => 30,
                'max_count' => 3,
                'min_days' => 3,
                'max_days_per_freeze' => 15,
            ],
        ]);
        $freezeService = app(FreezeService::class);
        $sub = app(SubscriptionService::class)->create($member, $plan);

        // Cannot freeze PendingPayment / Cancelled / Expired subscriptions
        $cancelledSub = app(SubscriptionService::class)->create($member, $plan);
        app(SubscriptionService::class)->cancel($cancelledSub, 'Test cancel');
        try {
            $freezeService->request($cancelledSub, CarbonImmutable::today(), CarbonImmutable::today()->addDays(5), 'travel');
            $this->fail('Should reject freezing cancelled subscription');
        } catch (InvalidArgumentException) {
            $this->assertTrue(true);
        }

        // Request valid scheduled freeze starting in 5 days
        $start = CarbonImmutable::today()->addDays(5);
        $end = $start->addDays(7);
        $freeze = $freezeService->request($sub, $start, $end, 'medical');
        $this->assertNotNull($freeze->id);

        // Overlapping freeze must be rejected
        try {
            $freezeService->request($sub, $start->addDays(2), $end->addDays(2), 'travel');
            $this->fail('Should reject overlapping freeze request');
        } catch (InvalidArgumentException) {
            $this->assertTrue(true);
        }

        // Double approve is idempotent
        if ($freeze->status === FreezeStatus::Pending) {
            $approved1 = $freezeService->approve($freeze);
            $approved2 = $freezeService->approve($approved1);
            $this->assertSame($approved1->approved_at?->toDateTimeString(), $approved2->approved_at?->toDateTimeString());
        }

        // Scheduled freeze activation via locked helper
        $scheduled = Freeze::query()->create([
            'subscription_id' => $sub->id,
            'member_id' => $member->id,
            'branch_id' => $branch->id,
            'starts_at' => today(),
            'ends_at' => today()->addDays(5),
            'days' => 5,
            'reason' => 'travel',
            'status' => FreezeStatus::Scheduled,
        ]);
        $activated = $freezeService->activateScheduled($scheduled);
        $this->assertSame(FreezeStatus::Active, $activated->status);
        $this->assertSame(SubscriptionStatus::Frozen, $sub->fresh()->status);
        $this->assertSame(MemberStatus::Frozen, $member->fresh()->status);

        // Unfreeze recomputes status properly
        $unfrozen = $freezeService->unfreeze($activated);
        $this->assertSame(FreezeStatus::Completed, $unfrozen->status);
        $this->assertSame(SubscriptionStatus::Active, $sub->fresh()->status);
        Event::assertDispatched(FreezeStateChanged::class);
    }

    public function test_subscription_cancel_saves_reason_and_extend_reactivates_expired(): void
    {
        Event::fake([SubscriptionCancelled::class, SubscriptionCreated::class]);

        [$branch, $plan, $owner, $member] = $this->seedBase();
        $subService = app(SubscriptionService::class);

        // Reject excessive discount
        try {
            $subService->create($member, $plan, ['discount_halalas' => $plan->price_halalas + $plan->joining_fee_halalas + 500]);
            $this->fail('Should reject excessive discount');
        } catch (InvalidArgumentException) {
            $this->assertTrue(true);
        }

        $sub1 = $subService->create($member, $plan);
        $sub2 = $subService->create($member, $plan);

        // Cancelling sub1 while sub2 is still active must keep member Active
        $cancelled1 = $subService->cancel($sub1, 'Duplicate plan');
        $this->assertSame('Duplicate plan', $cancelled1->cancelled_reason);
        $this->assertSame(SubscriptionStatus::Cancelled, $cancelled1->status);
        $this->assertSame(MemberStatus::Active, $member->fresh()->status);
        Event::assertDispatched(SubscriptionCancelled::class);

        // Cancelling sub2 downgrades member to Expired
        $subService->cancel($sub2, 'Moving away');
        $this->assertSame(MemberStatus::Expired, $member->fresh()->status);

        // Extending an expired subscription reactivates it
        $expiredSub = $subService->create($member, $plan);
        $expiredSub->update([
            'ends_at' => now()->subDays(10),
            'status' => SubscriptionStatus::Expired,
        ]);
        $extended = $subService->extend($expiredSub, 30);
        $this->assertSame(SubscriptionStatus::Active, $extended->status);
        $this->assertTrue($extended->ends_at->isFuture());

        // Queued subscription auto-activates when starts_at arrives
        $queued = $subService->create($member, $plan, ['starts_at' => now()->addDays(2)->toDateTimeString()]);
        $this->assertSame(SubscriptionStatus::Queued, $queued->status);
        $queued->update(['starts_at' => now()->subMinute()]);
        $synced = $subService->syncStatus($queued->fresh('plan'));
        $this->assertSame(SubscriptionStatus::Active, $synced->status);
    }

    public function test_invitation_service_blocks_blocked_member_and_expired_invitation(): void
    {
        Event::fake([GuestInvitationRedeemed::class]);

        [$branch, $plan, $owner, $member] = $this->seedBase();
        $plan->update(['invitations_count' => 3]);
        $sub = app(SubscriptionService::class)->create($member, $plan);
        $service = app(InvitationService::class);

        // Expired invitation cannot be redeemed
        $expiredInv = GuestInvitation::query()->create([
            'subscription_id' => $sub->id,
            'member_id' => $member->id,
            'branch_id' => $branch->id,
            'guest_name' => 'Old Guest',
            'guest_phone' => '+201011112222',
            'status' => InvitationStatus::Pending,
            'expires_at' => now()->subDay(),
        ]);

        try {
            $service->redeem($expiredInv);
            $this->fail('Expired invitation must not redeem');
        } catch (InvalidArgumentException) {
            $this->assertTrue(true);
        }

        // Valid immediate invite normalizes phone & fires event
        $inv = $service->issue($sub, 'Friend', '01099881122', null, true);
        $this->assertSame('+201099881122', $inv->guest_phone);
        Event::assertDispatched(GuestInvitationRedeemed::class);

        // Blocked member cannot issue invitations
        $member->update(['status' => MemberStatus::Blocked]);
        $this->expectException(InvalidArgumentException::class);
        $service->issue($sub->fresh(), 'Another', '01088776655', null, true);
    }

    public function test_convert_lead_blocks_cross_lead_offer_and_double_conversion(): void
    {
        Event::fake([LeadConverted::class]);

        [$branch, $plan, $owner] = $this->seedBase();
        $lead1 = Lead::query()->where('code', 'LD-1001')->firstOrFail();
        $lead2 = Lead::query()->where('id', '!=', $lead1->id)->firstOrFail();

        $foreignOffer = Offer::query()->create([
            'lead_id' => $lead2->id,
            'branch_id' => $branch->id,
            'plan_id' => $plan->id,
            'price_halalas' => $plan->price_halalas,
            'discount_type' => 'percent',
            'discount_value' => 10,
            'discount_halalas' => (int) round($plan->price_halalas * 0.1),
            'total_halalas' => (int) round($plan->price_halalas * 0.9),
            'status' => OfferStatus::Approved,
            'created_by' => $owner->id,
        ]);

        $convertService = app(ConvertLeadService::class);

        // Cross-lead offer injection must fail
        try {
            $convertService->convert($lead1, $plan, PaymentMethod::Cash, 0, $foreignOffer, $owner);
            $this->fail('Cross-lead offer injection should throw');
        } catch (InvalidArgumentException) {
            $this->assertTrue(true);
        }

        // Valid conversion succeeds and fires LeadConverted
        $result = $convertService->convert($lead1, $plan, PaymentMethod::Cash, 0, null, $owner);
        $this->assertNotNull($result['member']->id);
        Event::assertDispatched(LeadConverted::class);

        // Double conversion must fail
        $this->expectException(InvalidArgumentException::class);
        $convertService->convert($lead1->fresh(), $plan, PaymentMethod::Cash, 0, null, $owner);
    }

    public function test_domain_events_queue_after_commit_and_send_only_in_app_notifications(): void
    {
        Http::fake();
        Queue::fake();

        $this->assertTrue((bool) config('queue.connections.database.after_commit'));

        [$branch, $plan, $owner, $member] = $this->seedBase();
        app(SubscriptionService::class)->create($member, $plan);

        Queue::assertPushed(ProcessDomainAlertJob::class);

        // Execute job directly and confirm database notification created without any external HTTP
        $job = new ProcessDomainAlertJob(
            branchId: $branch->id,
            title: 'Test In-App Alert',
            body: 'Zero external calls',
            level: 'warning',
        );
        $job->handle(app(VoltNotifier::class));

        $this->assertDatabaseHas('notifications', [
            'notifiable_type' => User::class,
            'notifiable_id' => $owner->id,
        ]);

        Http::assertNothingSent();
    }

    public function test_policy_fails_closed_for_branchless_non_owner_and_portal_guards_blocked(): void
    {
        [$branch, $plan, $owner, $member] = $this->seedBase();

        $branchlessUser = User::query()->create([
            'name' => 'No Branch User',
            'email' => 'nobranch@voltgym.test',
            'password' => 'StrongPass@2026!',
            'branch_id' => null,
            'is_active' => true,
        ]);
        $branchlessUser->assignRole('Receptionist');

        // Fail-closed: branchless non-owner must NOT view a branch-scoped member
        $this->assertFalse($branchlessUser->can('view', $member));

        // Portal unauthenticated freeze is blocked (403 by FormRequest authorize)
        $this->post('/portal/freeze', [
            'starts_at' => now()->addDays(2)->toDateString(),
            'ends_at' => now()->addDays(9)->toDateString(),
            'reason' => 'travel',
        ])->assertForbidden();

        // Portal blocks Blocked members from signing in
        $member->update(['status' => MemberStatus::Blocked]);
        $this->post('/portal/login', [
            'member_code' => $member->member_code,
            'phone' => $member->phone,
        ])->assertSessionHasErrors('member_code');
    }

    public function test_ar_and_en_translation_parity_for_audited_files(): void
    {
        $files = ['alerts', 'payments', 'freeze', 'invitations', 'subscriptions', 'crm'];

        foreach ($files as $file) {
            $ar = array_keys(Arr::dot(require base_path("lang/ar/{$file}.php")));
            $en = array_keys(Arr::dot(require base_path("lang/en/{$file}.php")));
            sort($ar);
            sort($en);

            $this->assertSame($ar, $en, "Translation key mismatch in lang/{ar,en}/{$file}.php");
        }
    }
}
