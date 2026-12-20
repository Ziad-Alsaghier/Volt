<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\CallOutcome;
use App\Enums\FollowupState;
use App\Filament\Resources\MemberCalls\Pages\ListMemberCalls;
use App\Filament\Resources\MemberFollowups\Pages\ListMemberFollowups;
use App\Filament\Resources\Members\Pages\ListMembers;
use App\Filament\Resources\Members\Pages\ViewMember;
use App\Filament\Resources\Members\RelationManagers\MemberFollowupsRelationManager;
use App\Models\AuditLog;
use App\Models\Branch;
use App\Models\Member;
use App\Models\MemberCall;
use App\Models\MemberFollowup;
use App\Models\MemberOwnerHistory;
use App\Models\User;
use App\Services\MemberFollowupService;
use App\Services\MemberOwnershipService;
use Database\Seeders\VoltPermissionsAndModulesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * The follow-up system on the member profile: logging a call, scheduling the
 * follow-up from that call, closing it, the due-follow-ups worklist, the sales
 * owner hand-over, and the permissions and audit trail behind all of it.
 */
class VoltMemberFollowupsTest extends TestCase
{
    use RefreshDatabase;

    private Branch $branch;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();

        $this->branch = Branch::factory()->create(['code' => 'RYD-01']);
        $this->seed(VoltPermissionsAndModulesSeeder::class);

        $this->owner = User::factory()->create(['branch_id' => $this->branch->id]);
        $this->owner->assignRole('Owner');
    }

    private function userWithRole(string $role): User
    {
        $user = User::factory()->create(['branch_id' => $this->branch->id]);
        $user->assignRole($role);

        return $user->fresh();
    }

    private function member(): Member
    {
        return Member::factory()->create(['branch_id' => $this->branch->id]);
    }

    /**
     * @return array<string, mixed>
     */
    private function callPayload(User $staff, array $overrides = []): array
    {
        return array_merge([
            'direction' => 'outgoing',
            'outcome' => CallOutcome::NoAnswer->value,
            'called_at' => now()->format('Y-m-d H:i:s'),
            'duration_seconds' => 0,
            'staff_id' => $staff->id,
            'subject' => 'Renewal reminder',
            'notes' => '<p>Called about the renewal, no answer.</p>',
            'create_followup' => false,
        ], $overrides);
    }

    public function test_a_receptionist_logs_a_call_from_the_member_profile_and_it_is_audited(): void
    {
        $receptionist = $this->userWithRole('Receptionist');
        $member = $this->member();

        $this->actingAs($receptionist);

        Livewire::test(ViewMember::class, ['record' => $member->id])
            ->callAction('log_call', $this->callPayload($receptionist))
            ->assertHasNoActionErrors();

        $call = MemberCall::query()->where('member_id', $member->id)->first();

        $this->assertNotNull($call, 'The call was not recorded from the member profile.');
        $this->assertSame('Renewal reminder', $call->subject);
        $this->assertSame($receptionist->id, $call->logged_by_id);
        $this->assertSame($this->branch->id, $call->branch_id);
        $this->assertSame(CallOutcome::NoAnswer, $call->outcome);

        $this->assertDatabaseHas('audit_logs', [
            'auditable_type' => MemberCall::class,
            'auditable_id' => $call->id,
            'event' => 'created',
        ]);
    }

    public function test_logging_a_call_can_schedule_the_follow_up_in_one_step(): void
    {
        $receptionist = $this->userWithRole('Receptionist');
        $sales = $this->userWithRole('Sales');
        $member = $this->member();
        $member->update(['sales_owner_id' => $sales->id]);

        $this->actingAs($receptionist);

        Livewire::test(ViewMember::class, ['record' => $member->id])
            ->callAction('log_call', $this->callPayload($receptionist, [
                'create_followup' => true,
                'followup_due_at' => today()->addDays(2)->setTime(11, 0)->format('Y-m-d H:i:s'),
                'followup_subject' => 'Call back about renewal',
            ]))
            ->assertHasNoActionErrors();

        $call = MemberCall::query()->where('member_id', $member->id)->firstOrFail();
        $followup = MemberFollowup::query()->where('member_id', $member->id)->first();

        $this->assertNotNull($followup, 'The follow-up was not created with the call.');
        $this->assertSame($call->id, $followup->member_call_id);
        $this->assertSame('Call back about renewal', $followup->subject);
        $this->assertSame(FollowupState::Open, $followup->state);
        $this->assertSame(
            $sales->id,
            $followup->owner_id,
            'A follow-up must default to the member sales owner when no owner is picked.'
        );

        // It must be visible on the member profile immediately.
        $this->assertSame(1, $member->fresh()->followups()->count());
        $this->assertDatabaseHas('audit_logs', [
            'auditable_type' => MemberFollowup::class,
            'auditable_id' => $followup->id,
            'event' => 'created',
        ]);
    }

    public function test_a_follow_up_is_closed_from_the_member_profile_and_the_close_is_audited(): void
    {
        $receptionist = $this->userWithRole('Receptionist');
        $member = $this->member();
        $followup = MemberFollowup::factory()->forMember($member)->create([
            'owner_id' => $receptionist->id,
            'subject' => 'Chase the renewal',
        ]);

        $this->actingAs($receptionist);

        Livewire::test(MemberFollowupsRelationManager::class, [
            'ownerRecord' => $member,
            'pageClass' => ViewMember::class,
        ])
            ->callTableAction('complete_followup', $followup, ['outcome_note' => 'Renewed on the call.'])
            ->assertHasNoTableActionErrors();

        $followup->refresh();

        $this->assertSame(FollowupState::Done, $followup->state);
        $this->assertNotNull($followup->closed_at);
        $this->assertSame($receptionist->id, $followup->closed_by);
        $this->assertSame('Renewed on the call.', $followup->outcome_note);

        $audit = AuditLog::query()
            ->where('auditable_type', MemberFollowup::class)
            ->where('auditable_id', $followup->id)
            ->where('event', 'updated')
            ->get();

        $this->assertTrue($audit->isNotEmpty(), 'Closing a follow-up must write the audit trail.');
        $this->assertSame('done', $audit->last()->new_values['state'] ?? null);
    }

    public function test_the_due_follow_ups_screen_shows_overdue_today_and_upcoming(): void
    {
        $manager = $this->userWithRole('Branch Manager');

        $overdue = MemberFollowup::factory()->forMember($this->member())->overdue()->create(['owner_id' => $manager->id]);
        $today = MemberFollowup::factory()->forMember($this->member())->dueOn(today()->toDateString())->create(['owner_id' => $manager->id]);
        $upcoming = MemberFollowup::factory()->forMember($this->member())->dueOn(today()->addDays(4)->toDateString())->create(['owner_id' => $manager->id]);
        $closed = MemberFollowup::factory()->forMember($this->member())->done()->create(['owner_id' => $manager->id]);

        $this->actingAs($manager);

        Livewire::test(ListMemberFollowups::class)
            ->assertOk()
            ->assertCanSeeTableRecords([$overdue])
            ->assertCanNotSeeTableRecords([$today, $upcoming, $closed])
            ->set('activeTab', 'today')
            ->assertCanSeeTableRecords([$today])
            ->assertCanNotSeeTableRecords([$overdue, $upcoming])
            ->set('activeTab', 'upcoming')
            ->assertCanSeeTableRecords([$upcoming])
            ->assertCanNotSeeTableRecords([$overdue, $today])
            ->set('activeTab', 'all')
            ->assertCanSeeTableRecords([$overdue, $today, $upcoming, $closed]);
    }

    public function test_the_due_follow_ups_screen_can_be_filtered_by_owner(): void
    {
        $manager = $this->userWithRole('Branch Manager');
        $salesA = $this->userWithRole('Sales');
        $salesB = $this->userWithRole('Sales');

        $mine = MemberFollowup::factory()->forMember($this->member())->create(['owner_id' => $salesA->id]);
        $theirs = MemberFollowup::factory()->forMember($this->member())->create(['owner_id' => $salesB->id]);

        $this->actingAs($manager);

        Livewire::test(ListMemberFollowups::class)
            ->set('activeTab', 'all')
            ->filterTable('owner_id', $salesA->id)
            ->assertCanSeeTableRecords([$mine])
            ->assertCanNotSeeTableRecords([$theirs]);
    }

    public function test_the_call_log_can_be_filtered_by_outcome_and_by_member(): void
    {
        $manager = $this->userWithRole('Branch Manager');
        $memberA = $this->member();
        $memberB = $this->member();

        $answered = MemberCall::factory()->forMember($memberA)->create([
            'outcome' => CallOutcome::Answered,
            'logged_by_id' => $manager->id,
            'staff_id' => $manager->id,
        ]);
        $missed = MemberCall::factory()->forMember($memberA)->missed()->create([
            'logged_by_id' => $manager->id,
            'staff_id' => $manager->id,
        ]);
        $otherMember = MemberCall::factory()->forMember($memberB)->create([
            'logged_by_id' => $manager->id,
            'staff_id' => $manager->id,
        ]);

        $this->actingAs($manager);

        Livewire::test(ListMemberCalls::class)
            ->filterTable('outcome', CallOutcome::NoAnswer->value)
            ->assertCanSeeTableRecords([$missed])
            ->assertCanNotSeeTableRecords([$answered, $otherMember]);

        Livewire::test(ListMemberCalls::class)
            ->filterTable('member_id', $memberA->id)
            ->assertCanSeeTableRecords([$answered, $missed])
            ->assertCanNotSeeTableRecords([$otherMember]);
    }

    public function test_a_user_without_the_call_permission_cannot_log_a_call(): void
    {
        $clerk = User::factory()->create(['branch_id' => $this->branch->id]);
        $clerk->givePermissionTo(['members.view', 'members.view_branch']);

        $member = $this->member();

        $this->actingAs($clerk->fresh());

        $this->assertFalse(
            $clerk->fresh()->can('create', MemberCall::class),
            'A user with no member_calls.create must not be allowed to create a call.'
        );

        try {
            Livewire::test(ViewMember::class, ['record' => $member->id])
                ->callAction('log_call', $this->callPayload($clerk));
        } catch (\Throwable) {
            // The action is refused before it runs; the assertion below is what matters.
        }

        $this->assertSame(0, MemberCall::query()->count(), 'A call was created by a user without the permission.');
    }

    public function test_a_follow_up_without_the_close_permission_is_refused_on_the_server(): void
    {
        $sales = $this->userWithRole('Sales');
        $member = $this->member();
        $followup = MemberFollowup::factory()->forMember($member)->create(['owner_id' => $sales->id]);

        $clerk = User::factory()->create(['branch_id' => $this->branch->id]);
        $clerk->givePermissionTo(['member_followups.view', 'member_followups.view_branch']);

        $this->actingAs($clerk->fresh());

        $this->assertFalse($clerk->fresh()->can('close', $followup));

        try {
            app(MemberFollowupService::class)->complete($followup, 'sneaky', $clerk);
        } catch (\Throwable) {
            // Ignored: the assertion below proves nothing changed.
        }

        $this->assertSame(FollowupState::Open, $followup->fresh()->state);
    }

    public function test_owner_hands_the_member_over_to_a_sales_person_with_history_and_audit(): void
    {
        $sales = $this->userWithRole('Sales');
        $member = $this->member();

        $this->actingAs($this->owner);

        Livewire::test(ViewMember::class, ['record' => $member->id])
            ->callAction('assign_sales_owner', [
                'owner_id' => $sales->id,
                'reason' => 'Handed over at the desk',
            ])
            ->assertHasNoActionErrors();

        $this->assertSame($sales->id, $member->fresh()->sales_owner_id);

        $history = MemberOwnerHistory::query()->where('member_id', $member->id)->get();

        $this->assertCount(1, $history);
        $this->assertNull($history->first()->from_user_id);
        $this->assertSame($sales->id, $history->first()->to_user_id);
        $this->assertSame($this->owner->id, $history->first()->changed_by);
        $this->assertSame('Handed over at the desk', $history->first()->reason);

        $audit = AuditLog::query()
            ->where('auditable_type', Member::class)
            ->where('auditable_id', $member->id)
            ->where('event', 'updated')
            ->get();

        $this->assertTrue($audit->isNotEmpty(), 'The hand-over must be in the audit trail.');
        $this->assertArrayHasKey('sales_owner_id', (array) $audit->last()->new_values);
    }

    public function test_reassignment_keeps_who_it_moved_from_and_to(): void
    {
        $salesA = $this->userWithRole('Sales');
        $salesB = $this->userWithRole('Sales Manager');
        $member = $this->member();

        $service = app(MemberOwnershipService::class);
        $service->assign($member, $salesA, 'first owner', $this->owner);
        $service->assign($member->fresh(), $salesB, 'account moved', $this->owner);

        $history = MemberOwnerHistory::query()->where('member_id', $member->id)->orderBy('id')->get();

        $this->assertCount(2, $history);
        $this->assertSame($salesA->id, $history[1]->from_user_id);
        $this->assertSame($salesB->id, $history[1]->to_user_id);
        $this->assertSame($salesB->id, $member->fresh()->sales_owner_id);
    }

    public function test_a_user_without_the_reassign_right_is_refused_on_the_server(): void
    {
        $receptionist = $this->userWithRole('Receptionist');
        $sales = $this->userWithRole('Sales');
        $member = $this->member();

        $this->actingAs($receptionist);

        $this->assertFalse(
            $receptionist->can('assignSalesOwner', $member),
            'A receptionist must not be able to move account ownership.'
        );

        try {
            Livewire::test(ViewMember::class, ['record' => $member->id])
                ->callAction('assign_sales_owner', ['owner_id' => $sales->id]);
        } catch (\Throwable) {
            // Refused before it runs.
        }

        $this->assertNull($member->fresh()->sales_owner_id);
        $this->assertSame(0, MemberOwnerHistory::query()->count());
    }

    public function test_a_target_without_a_sales_role_cannot_be_made_the_owner(): void
    {
        $member = $this->member();
        $trainer = $this->userWithRole('Trainer');

        $this->actingAs($this->owner);

        $this->expectException(ValidationException::class);

        app(MemberOwnershipService::class)->assign($member, $trainer, null, $this->owner);
    }

    public function test_a_closed_follow_up_cannot_be_mutated(): void
    {
        $member = $this->member();
        $followup = MemberFollowup::factory()->forMember($member)->done()->create();

        $this->expectException(ValidationException::class);

        app(MemberFollowupService::class)->snooze($followup, today()->addDays(3)->toDateString(), 'later', $this->owner);
    }

    public function test_the_members_list_shows_and_filters_by_the_sales_owner(): void
    {
        $sales = $this->userWithRole('Sales');
        $mine = $this->member();
        $mine->update(['sales_owner_id' => $sales->id]);
        $other = $this->member();

        $this->actingAs($this->owner);

        Livewire::test(ListMembers::class)
            ->assertCanSeeTableRecords([$mine, $other])
            ->filterTable('sales_owner_id', $sales->id)
            ->assertCanSeeTableRecords([$mine])
            ->assertCanNotSeeTableRecords([$other]);
    }

    public function test_a_sales_person_sees_only_their_own_members(): void
    {
        $sales = $this->userWithRole('Sales');
        $mine = $this->member();
        $mine->update(['sales_owner_id' => $sales->id]);
        $theirs = $this->member();

        $this->actingAs($sales);

        Livewire::test(ListMembers::class)
            ->assertCanSeeTableRecords([$mine])
            ->assertCanNotSeeTableRecords([$theirs]);
    }
}
