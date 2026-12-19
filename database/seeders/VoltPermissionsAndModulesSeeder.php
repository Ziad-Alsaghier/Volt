<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\Gender;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Addon;
use App\Models\Branch;
use App\Models\CashRegister;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\GymClass;
use App\Models\Invoice;
use App\Models\Member;
use App\Models\NotificationTemplate;
use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class VoltPermissionsAndModulesSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Granular RBAC Permissions Matrix
        $modules = [
            'members', 'member_addons', 'member_notes', 'subscriptions', 'freezes', 'invitations', 'payments', 'checkins',
            'plans', 'branches', 'expenses', 'cash_registers', 'classes', 'roles',
        ];
        $actions = ['view', 'create', 'update', 'delete'];

        $allPermissions = [
            'checkins.override', 'settings.update', 'reports.view', 'audit_logs.view',
            'member_addons.deduct', 'member_addons.reverse',
        ];
        foreach ($modules as $module) {
            foreach ($actions as $action) {
                $allPermissions[] = "{$module}.{$action}";
            }
        }

        foreach ($allPermissions as $perm) {
            Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
        }

        // Assign least-privilege permissions per role
        $roleMatrix = [
            'Super Admin' => $allPermissions,
            'Owner' => $allPermissions,
            'Branch Manager' => [
                'members.view', 'members.create', 'members.update',
                'member_addons.view', 'member_addons.create', 'member_addons.update', 'member_addons.delete', 'member_addons.deduct', 'member_addons.reverse',
                'member_notes.view', 'member_notes.create', 'member_notes.update', 'member_notes.delete',
                'subscriptions.view', 'subscriptions.create', 'subscriptions.update',
                'freezes.view', 'freezes.create', 'freezes.update',
                'invitations.view', 'invitations.create', 'invitations.update',
                'payments.view', 'payments.create',
                'checkins.view', 'checkins.create', 'checkins.update', 'checkins.override',
                'plans.view', 'expenses.view', 'expenses.create',
                'cash_registers.view', 'cash_registers.create', 'cash_registers.update',
                'classes.view', 'classes.create', 'classes.update',
                'reports.view', 'settings.update', 'audit_logs.view',
            ],
            'Receptionist' => [
                'members.view', 'members.create', 'members.update',
                'member_addons.view', 'member_addons.create', 'member_addons.deduct',
                'member_notes.view', 'member_notes.create',
                'subscriptions.view', 'subscriptions.create',
                'freezes.view', 'freezes.create',
                'invitations.view', 'invitations.create', 'invitations.update',
                'payments.view', 'payments.create',
                'checkins.view', 'checkins.create', 'checkins.update',
                'plans.view', 'classes.view',
                'cash_registers.view', 'cash_registers.create',
            ],
            'Accountant' => [
                'members.view', 'member_addons.view', 'subscriptions.view',
                'payments.view', 'payments.create', 'payments.update',
                'expenses.view', 'expenses.create', 'expenses.update', 'expenses.delete',
                'cash_registers.view', 'cash_registers.update',
                'reports.view',
            ],
            'Trainer' => [
                'members.view', 'member_addons.view', 'member_addons.deduct',
                'member_notes.view', 'member_notes.create', 'member_notes.update',
                'classes.view', 'classes.create', 'classes.update',
            ],
            'Sales' => [
                'members.view', 'members.create', 'members.update',
                'member_addons.view', 'member_addons.create',
                'subscriptions.view', 'subscriptions.create',
                'plans.view',
            ],
        ];

        foreach ($roleMatrix as $roleName => $perms) {
            $role = Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);
            $role->syncPermissions($perms);
        }

        $riyadh = Branch::query()->where('code', 'RYD-01')->first();
        $manager = User::query()->where('email', 'manager@voltgym.test')->first();
        $zaid = Member::query()->where('member_code', 'VG-2204')->first();

        if ($riyadh === null) {
            return;
        }

        // 2. Add-ons
        Addon::query()->firstOrCreate(
            ['id' => 1],
            ['name' => ['ar' => 'خزانة شخصية شهرية', 'en' => 'Monthly Personal Locker'], 'price_halalas' => 10000, 'is_active' => true],
        );
        Addon::query()->firstOrCreate(
            ['id' => 2],
            ['name' => ['ar' => 'باقة 5 جلسات تدريب شخصي', 'en' => '5 PT Sessions Pack'], 'price_halalas' => 75000, 'is_active' => true],
        );

        // 3. Expense Categories & Demo Expense
        $utilities = ExpenseCategory::query()->firstOrCreate(
            ['id' => 1],
            ['name' => ['ar' => 'كهرباء وصيانة', 'en' => 'Utilities & Maintenance'], 'is_active' => true],
        );

        Expense::query()->firstOrCreate(
            ['branch_id' => $riyadh->id, 'title' => 'Treadmill Belt Preventive Maintenance'],
            [
                'category_id' => $utilities->id,
                'amount_halalas' => 45000,
                'spent_at' => today()->subDays(2),
                'payment_method' => PaymentMethod::BankTransfer,
                'recorded_by' => $manager?->id,
            ],
        );

        // 4. Open Cash Register Shift
        if ($manager !== null) {
            CashRegister::query()->firstOrCreate(
                ['branch_id' => $riyadh->id, 'status' => 'open'],
                [
                    'opened_by' => $manager->id,
                    'opened_at' => now()->startOfDay()->addHours(6),
                    'opening_cash_halalas' => 100000,
                    'expected_cash_halalas' => 100000,
                ],
            );
        }

        // 5. Tax Invoice
        if ($zaid !== null) {
            Invoice::query()->firstOrCreate(
                ['member_id' => $zaid->id, 'branch_id' => $riyadh->id],
                [
                    'subscription_id' => $zaid->latestSubscription?->id,
                    'subtotal_halalas' => 90000,
                    'tax_halalas' => 13500,
                    'total_halalas' => 103500,
                    'paid_halalas' => 103500,
                    'status' => PaymentStatus::Paid,
                    'issued_at' => now()->subDays(5),
                ],
            );
        }

        // 6. Bilingual Notification Templates
        NotificationTemplate::query()->firstOrCreate(
            ['key' => 'subscription_expiring_7d'],
            [
                'name' => ['ar' => 'تنبيه قرب انتهاء الاشتراك (7 أيام)', 'en' => 'Subscription Expiring (7 Days)'],
                'channel' => 'whatsapp',
                'body' => [
                    'ar' => 'مرحباً {member_name}، يتبقى {days_left} أيام على انتهاء اشتراكك في VOLT GYM. جدد الآن للحفاظ على خصم التجديد.',
                    'en' => 'Hi {member_name}, your VOLT GYM membership expires in {days_left} days. Renew now to keep your streak.',
                ],
                'variables' => ['member_name', 'days_left'],
                'is_active' => true,
            ],
        );

        NotificationTemplate::query()->firstOrCreate(
            ['key' => 'freeze_approved'],
            [
                'name' => ['ar' => 'اعتماد طلب التجميد', 'en' => 'Freeze Request Approved'],
                'channel' => 'whatsapp',
                'body' => [
                    'ar' => 'تم اعتماد تجميد اشتراكك من {starts_at} إلى {ends_at} وتمديد تاريخ الانتهاء تلقائياً.',
                    'en' => 'Your freeze from {starts_at} to {ends_at} has been approved and your end date extended automatically.',
                ],
                'variables' => ['starts_at', 'ends_at'],
                'is_active' => true,
            ],
        );

        // 7. Gym Classes
        GymClass::query()->firstOrCreate(
            ['branch_id' => $riyadh->id, 'day_of_week' => 'sunday', 'starts_at' => '18:00'],
            [
                'trainer_id' => $manager?->id,
                'name' => ['ar' => 'حصة HIIT عالية الشدة', 'en' => 'High-Intensity HIIT'],
                'ends_at' => '19:00',
                'capacity' => 24,
                'gender_restriction' => Gender::Male,
                'is_active' => true,
            ],
        );
    }
}
