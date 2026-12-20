<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Models\Branch;
use App\Models\User;
use Database\Seeders\VoltPermissionsAndModulesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Creating a user through the panel used to throw MassAssignmentException: the roles
 * field was dehydrated, so a raw `roles` array reached the model and the strict
 * Eloquent baseline refused it. Roles are a relationship and must be synced, never
 * mass-assigned - and only by someone allowed to assign them.
 */
class VoltUserCreationTest extends TestCase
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

    public function test_owner_can_create_a_user_with_roles_through_the_panel(): void
    {
        $this->actingAs($this->owner);

        $receptionist = Role::query()->where('name', 'Receptionist')->firstOrFail();

        Livewire::test(CreateUser::class)
            ->fillForm([
                'name' => 'New Receptionist',
                'email' => 'new.reception@voltgym.test',
                'phone' => '+201055557777',
                'branch_id' => $this->branch->id,
                'roles' => [$receptionist->id],
                'password' => 'Str0ng!Passw0rd#2026',
                'is_active' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $created = User::query()->where('email', 'new.reception@voltgym.test')->first();

        $this->assertNotNull($created, 'The user was not created.');
        $this->assertTrue($created->hasRole('Receptionist'), 'The selected role was not assigned.');
        $this->assertNotEmpty(
            $created->getAllPermissions(),
            'The role was assigned but carries no permissions, so the account would sign in with no rights.'
        );

        // And the new account can actually sign in with the password set in the form.
        auth()->logout();
        $this->assertTrue(
            auth()->attempt(['email' => 'new.reception@voltgym.test', 'password' => 'Str0ng!Passw0rd#2026']),
            'The created user could not sign in.'
        );
        $this->assertTrue(auth()->user()->hasRole('Receptionist'));
    }

    public function test_owner_can_change_roles_on_the_edit_page(): void
    {
        $this->actingAs($this->owner);

        $user = User::factory()->create(['branch_id' => $this->branch->id]);
        $user->assignRole('Receptionist');

        $trainer = Role::query()->where('name', 'Trainer')->firstOrFail();

        Livewire::test(EditUser::class, ['record' => $user->id])
            ->fillForm(['roles' => [$trainer->id]])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertTrue($user->fresh()->hasRole('Trainer'));
        $this->assertFalse($user->fresh()->hasRole('Receptionist'));
    }

    public function test_a_user_who_may_not_assign_roles_cannot_assign_them_by_crafting_the_request(): void
    {
        $clerk = User::factory()->create(['branch_id' => $this->branch->id]);
        $clerk->givePermissionTo(['users.view', 'users.create']);

        $this->actingAs($clerk->fresh());

        $ownerRole = Role::query()->where('name', 'Owner')->firstOrFail();

        // The field is disabled for this user; push the state in anyway, the way a
        // tampered Livewire payload would.
        Livewire::test(CreateUser::class)
            ->fillForm([
                'name' => 'Escalation Attempt',
                'email' => 'escalation@voltgym.test',
                'branch_id' => $this->branch->id,
                'password' => 'Str0ng!Passw0rd#2026',
            ])
            ->set('data.roles', [$ownerRole->id])
            ->call('create');

        $created = User::query()->where('email', 'escalation@voltgym.test')->first();

        if ($created !== null) {
            $this->assertFalse($created->hasRole('Owner'), 'Roles were assigned by a user without users.assign_roles.');
        } else {
            $this->assertNull($created);
        }
    }
}
