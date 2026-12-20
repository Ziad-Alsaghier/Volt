<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\AddonCategory;
use App\Enums\CheckInMethod;
use App\Enums\CheckInStatus;
use App\Enums\DurationUnit;
use App\Enums\FeatureType;
use App\Enums\FreezeStatus;
use App\Enums\Gender;
use App\Enums\MemberAddonStatus;
use App\Enums\MemberNoteType;
use App\Enums\MemberStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\PlanType;
use App\Enums\StartRule;
use App\Enums\SubscriptionStatus;
use App\Models\Addon;
use App\Models\Branch;
use App\Models\CheckIn;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Feature;
use App\Models\Freeze;
use App\Models\GuestInvitation;
use App\Models\Member;
use App\Models\MemberAddon;
use App\Models\MemberAddonUsage;
use App\Models\MemberNote;
use App\Models\MemberSource;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class VoltDemoSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Standard Roles
        foreach (['Super Admin', 'Owner', 'Branch Manager', 'Receptionist', 'Accountant', 'Trainer', 'Sales'] as $roleName) {
            Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);
        }

        // 1b. Member Add-ons permissions (idempotent)
        $addonPermissions = [
            'member_addons.view',
            'member_addons.create',
            'member_addons.update',
            'member_addons.delete',
            'member_addons.deduct',
            'member_addons.reverse',
        ];
        foreach ($addonPermissions as $perm) {
            Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
        }
        Role::findByName('Super Admin')->givePermissionTo($addonPermissions);
        Role::findByName('Owner')->givePermissionTo($addonPermissions);
        Role::findByName('Branch Manager')->givePermissionTo($addonPermissions);
        Role::findByName('Receptionist')->givePermissionTo(['member_addons.view', 'member_addons.create', 'member_addons.deduct']);
        Role::findByName('Trainer')->givePermissionTo(['member_addons.view', 'member_addons.deduct']);

        // 1c. Member Rich Notes permissions (idempotent)
        $notePermissions = ['member_notes.view', 'member_notes.create', 'member_notes.update', 'member_notes.delete'];
        foreach ($notePermissions as $perm) {
            Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
        }
        Role::findByName('Super Admin')->givePermissionTo($notePermissions);
        Role::findByName('Owner')->givePermissionTo($notePermissions);
        Role::findByName('Branch Manager')->givePermissionTo($notePermissions);
        Role::findByName('Receptionist')->givePermissionTo(['member_notes.view', 'member_notes.create']);
        Role::findByName('Trainer')->givePermissionTo(['member_notes.view', 'member_notes.create', 'member_notes.update']);

        // 2. Branches (Saudi Arabia: Riyadh Flagship + Jeddah)
        $riyadh = Branch::query()->firstOrCreate(
            ['code' => 'RYD-01'],
            [
                'name' => ['ar' => 'الفرع الرئيسي - الرياض (العليا)', 'en' => 'Riyadh Flagship - Al Olaya'],
                'city' => 'Riyadh',
                'address' => 'King Fahd Road, Al Olaya, Riyadh',
                'phone' => '+966112345678',
                'capacity' => 120,
                'is_active' => true,
            ],
        );

        $jeddah = Branch::query()->firstOrCreate(
            ['code' => 'JED-01'],
            [
                'name' => ['ar' => 'فرع جدة - التحلية', 'en' => 'Jeddah Branch - Tahlia'],
                'city' => 'Jeddah',
                'address' => 'Prince Mohammed Bin Abdulaziz St, Jeddah',
                'phone' => '+966126543210',
                'capacity' => 100,
                'is_active' => true,
            ],
        );

        // 3. Hardened Env-Driven Support Super Admin (never hardcoded password)
        $supportEmail = config('zetech.support_admin.email');
        $supportPassword = config('zetech.support_admin.password');
        if (filled($supportEmail) && filled($supportPassword)) {
            $support = User::query()->firstOrCreate(
                ['email' => $supportEmail],
                [
                    'name' => config('zetech.support_admin.name', 'Zetech Support'),
                    'password' => Hash::make((string) $supportPassword),
                    'email_verified_at' => now(),
                    'preferred_locale' => 'ar',
                    'is_active' => true,
                ],
            );
            $support->assignRole('Super Admin');
        }

        // 4. Local/Demo Staff Accounts (seeded only outside production)
        if (app()->environment(['local', 'testing'])) {
            $demoPassword = Hash::make('VoltGym@2026!');

            $owner = User::query()->firstOrCreate(
                ['email' => 'owner@voltgym.test'],
                [
                    'branch_id' => $riyadh->id,
                    'name' => 'Eng. Ahmed Nasser',
                    'phone' => '+966501110001',
                    'password' => $demoPassword,
                    'manager_pin_hash' => Hash::make('2468'),
                    'email_verified_at' => now(),
                    'preferred_locale' => 'ar',
                    'is_active' => true,
                ],
            );
            $owner->assignRole('Owner');

            $manager = User::query()->firstOrCreate(
                ['email' => 'manager@voltgym.test'],
                [
                    'branch_id' => $riyadh->id,
                    'name' => 'م. فيصل الدوسري',
                    'phone' => '+966501110002',
                    'password' => $demoPassword,
                    'manager_pin_hash' => Hash::make('2468'),
                    'email_verified_at' => now(),
                    'preferred_locale' => 'ar',
                    'is_active' => true,
                ],
            );
            $manager->assignRole('Branch Manager');

            $reception = User::query()->firstOrCreate(
                ['email' => 'reception@voltgym.test'],
                [
                    'branch_id' => $riyadh->id,
                    'name' => 'أ. هند المطيري',
                    'phone' => '+966501110003',
                    'password' => $demoPassword,
                    'email_verified_at' => now(),
                    'preferred_locale' => 'ar',
                    'is_active' => true,
                ],
            );
            $reception->assignRole('Receptionist');
        }

        // 5. Member Sources
        $walkIn = MemberSource::query()->firstOrCreate(
            ['id' => 1],
            ['name' => ['ar' => 'زيارة مباشرة', 'en' => 'Walk-in'], 'is_active' => true],
        );

        // 6. Feature Library (Matches Official VOLT GYM Packages Posters)
        $featuresData = [
            'nutrition' => ['id' => 1, 'ar' => 'تغذية علاجية (D.Nutrition)', 'en' => 'D.NUTRITION', 'type' => FeatureType::Quantity],
            'pt' => ['id' => 2, 'ar' => 'تدريب شخصي (P.T)', 'en' => 'P.T', 'type' => FeatureType::Quantity],
            'classes' => ['id' => 3, 'ar' => 'حصص جماعية (Classes)', 'en' => 'CLASSES', 'type' => FeatureType::Quantity],
            'invitation' => ['id' => 4, 'ar' => 'دعوات ضيوف (Invitation)', 'en' => 'INVITATION', 'type' => FeatureType::Quantity],
            'gym' => ['id' => 5, 'ar' => 'دخول صالة الحديد والكارديو', 'en' => 'GYM FLOOR ACCESS', 'type' => FeatureType::Boolean],
            'recovery' => ['id' => 6, 'ar' => 'ساونا واستشفاء عضلي', 'en' => 'SAUNA & RECOVERY', 'type' => FeatureType::Boolean],
            'multibranch' => ['id' => 7, 'ar' => 'دخول متعدد الفروع', 'en' => 'MULTI-BRANCH ACCESS', 'type' => FeatureType::Boolean],
        ];

        $features = [];
        foreach ($featuresData as $fKey => $f) {
            $features[$fKey] = Feature::query()->updateOrCreate(
                ['id' => $f['id']],
                ['name' => ['ar' => $f['ar'], 'en' => $f['en']], 'type' => $f['type'], 'is_active' => true],
            );
        }

        // 7. Official VOLT GYM Packages (Exact Poster Data — EGP stored in piasters * 100)
        $plansSpec = [
            'ladies_3m' => [
                'sort' => 1,
                'ar' => '3 شهور سيدات',
                'en' => '3 MONTHS LADIES',
                'category' => 'ladies',
                'badge' => 'PACKAGE',
                'featured' => false,
                'val' => 3,
                'unit' => DurationUnit::Months,
                'price' => 200000,
                'was' => 350000,
                'nutrition' => 3,
                'pt' => 8,
                'classes' => 6,
                'invites' => 6,
                'freeze' => ['allowed' => true, 'max_total_days' => 15, 'max_count' => 1, 'min_days' => 5, 'max_days_per_freeze' => 15, 'label_ar' => '15 يوماً', 'label_en' => '15 DAY'],
                'gift' => null,
                'gender' => Gender::Female,
                'color' => '#E01B1B',
            ],
            'ladies_6m' => [
                'sort' => 2,
                'ar' => '6 شهور سيدات',
                'en' => '6 MONTHS LADIES',
                'category' => 'ladies',
                'badge' => 'MOST POPULAR',
                'featured' => true,
                'val' => 6,
                'unit' => DurationUnit::Months,
                'price' => 350000,
                'was' => 500000,
                'nutrition' => 6,
                'pt' => 12,
                'classes' => 12,
                'invites' => 9,
                'freeze' => ['allowed' => true, 'max_total_days' => 60, 'max_count' => 2, 'min_days' => 7, 'max_days_per_freeze' => 30, 'label_ar' => 'شهران (60 يوماً)', 'label_en' => '2 MONTHS'],
                'gift' => null,
                'gender' => Gender::Female,
                'color' => '#FF3B30',
            ],
            'ladies_1y' => [
                'sort' => 3,
                'ar' => 'سنة كاملة سيدات',
                'en' => '1 YEAR LADIES',
                'category' => 'ladies',
                'badge' => 'BEST VALUE',
                'featured' => false,
                'val' => 12,
                'unit' => DurationUnit::Months,
                'price' => 650000,
                'was' => 1300000,
                'nutrition' => 12,
                'pt' => 24,
                'classes' => 24,
                'invites' => 12,
                'freeze' => ['allowed' => true, 'max_total_days' => 90, 'max_count' => 3, 'min_days' => 7, 'max_days_per_freeze' => 30, 'label_ar' => '3 شهور (90 يوماً)', 'label_en' => '3 MONTHS'],
                'gift' => ['ar' => 'دعوة أسبوع كامل لشخص واحد', 'en' => 'ONE WEEK INVITATION FOR ONE PERSON'],
                'gender' => Gender::Female,
                'color' => '#D97706',
            ],
            'mix_3m' => [
                'sort' => 4,
                'ar' => '3 شهور ميكس',
                'en' => '3 MONTHS MIX',
                'category' => 'mix',
                'badge' => 'PACKAGE',
                'featured' => false,
                'val' => 3,
                'unit' => DurationUnit::Months,
                'price' => 250000,
                'was' => 400000,
                'nutrition' => 3,
                'pt' => 8,
                'classes' => 6,
                'invites' => 6,
                'freeze' => ['allowed' => true, 'max_total_days' => 15, 'max_count' => 1, 'min_days' => 5, 'max_days_per_freeze' => 15, 'label_ar' => '15 يوماً', 'label_en' => '15 DAY'],
                'gift' => null,
                'gender' => Gender::All,
                'color' => '#E01B1B',
            ],
            'mix_6m' => [
                'sort' => 5,
                'ar' => '6 شهور ميكس',
                'en' => '6 MONTHS MIX',
                'category' => 'mix',
                'badge' => 'MOST POPULAR',
                'featured' => true,
                'val' => 6,
                'unit' => DurationUnit::Months,
                'price' => 400000,
                'was' => 700000,
                'nutrition' => 6,
                'pt' => 12,
                'classes' => 12,
                'invites' => 9,
                'freeze' => ['allowed' => true, 'max_total_days' => 60, 'max_count' => 2, 'min_days' => 7, 'max_days_per_freeze' => 30, 'label_ar' => 'شهران (60 يوماً)', 'label_en' => '2 MONTHS'],
                'gift' => null,
                'gender' => Gender::All,
                'color' => '#FF3B30',
            ],
            'mix_1y' => [
                'sort' => 6,
                'ar' => 'سنة كاملة ميكس',
                'en' => '1 YEAR MIX',
                'category' => 'mix',
                'badge' => 'BEST VALUE',
                'featured' => false,
                'val' => 12,
                'unit' => DurationUnit::Months,
                'price' => 700000,
                'was' => 1400000,
                'nutrition' => 12,
                'pt' => 24,
                'classes' => 24,
                'invites' => 12,
                'freeze' => ['allowed' => true, 'max_total_days' => 90, 'max_count' => 3, 'min_days' => 7, 'max_days_per_freeze' => 30, 'label_ar' => '3 شهور (90 يوماً)', 'label_en' => '3 MONTHS'],
                'gift' => ['ar' => 'دعوة أسبوع كامل لشخص واحد', 'en' => 'ONE WEEK INVITATION FOR ONE PERSON'],
                'gender' => Gender::All,
                'color' => '#D97706',
            ],
        ];

        // Remove legacy unused seeded plans above sort_order 6 if they have no subscriptions
        Plan::query()->where('sort_order', '>', 6)->doesntHave('subscriptions')->delete();

        $plans = [];
        foreach ($plansSpec as $key => $p) {
            $plan = Plan::query()->updateOrCreate(
                ['sort_order' => $p['sort']],
                [
                    'name' => ['ar' => $p['ar'], 'en' => $p['en']],
                    'type' => PlanType::TimeBased,
                    'duration_value' => $p['val'],
                    'duration_unit' => $p['unit'],
                    'sessions_count' => null,
                    'invitations_count' => $p['invites'],
                    'price_halalas' => $p['price'],
                    'compare_at_price_halalas' => $p['was'],
                    'tax_rate' => 15.00,
                    'start_rule' => StartRule::OnPurchase,
                    'grace_days' => 3,
                    'gender_restriction' => $p['gender'],
                    'category' => $p['category'],
                    'badge_label' => $p['badge'],
                    'is_featured' => $p['featured'],
                    'gift_text' => $p['gift'],
                    'is_visible' => true,
                    'is_active' => true,
                    'freeze_policy' => $p['freeze'],
                    'color' => $p['color'],
                ],
            );
            $plan->branches()->syncWithoutDetaching([$riyadh->id, $jeddah->id]);
            $plan->features()->sync([
                $features['nutrition']->id => ['limit_value' => $p['nutrition']],
                $features['pt']->id => ['limit_value' => $p['pt']],
                $features['classes']->id => ['limit_value' => $p['classes']],
                $features['invitation']->id => ['limit_value' => $p['invites']],
            ]);
            $plans[$key] = $plan;
        }

        // 8. Data Bible Members mapped to Official VOLT GYM Packages
        $membersSpec = [
            ['code' => 'VG-2204', 'ar' => 'زيد الحربي', 'en' => 'Zaid Al-Harbi', 'phone' => '+966551002204', 'gender' => Gender::Male, 'status' => MemberStatus::Active, 'plan' => 'mix_6m', 'daysLeft' => 41, 'subStatus' => SubscriptionStatus::Active],
            ['code' => 'VG-1187', 'ar' => 'سارة القحطاني', 'en' => 'Sara Al-Qahtani', 'phone' => '+966551001187', 'gender' => Gender::Female, 'status' => MemberStatus::Active, 'plan' => 'ladies_6m', 'daysLeft' => 12, 'subStatus' => SubscriptionStatus::Active],
            ['code' => 'VG-0932', 'ar' => 'فهد العتيبي', 'en' => 'Fahad Al-Otaibi', 'phone' => '+966551000932', 'gender' => Gender::Male, 'status' => MemberStatus::Active, 'plan' => 'mix_1y', 'daysLeft' => 214, 'subStatus' => SubscriptionStatus::Active],
            ['code' => 'VG-2310', 'ar' => 'نورة الدوسري', 'en' => 'Noura Al-Dosari', 'phone' => '+966551002310', 'gender' => Gender::Female, 'status' => MemberStatus::ExpiringSoon, 'plan' => 'ladies_3m', 'daysLeft' => 3, 'subStatus' => SubscriptionStatus::ExpiringSoon],
            ['code' => 'VG-0755', 'ar' => 'عبدالله الشمري', 'en' => 'Abdullah Al-Shammari', 'phone' => '+966551000755', 'gender' => Gender::Male, 'status' => MemberStatus::Active, 'plan' => 'mix_3m', 'daysLeft' => 25, 'subStatus' => SubscriptionStatus::Active],
            ['code' => 'VG-1642', 'ar' => 'ريم الغامدي', 'en' => 'Reem Al-Ghamdi', 'phone' => '+966551001642', 'gender' => Gender::Female, 'status' => MemberStatus::Frozen, 'plan' => 'ladies_1y', 'daysLeft' => 50, 'subStatus' => SubscriptionStatus::Frozen],
            ['code' => 'VG-0408', 'ar' => 'ماجد السبيعي', 'en' => 'Majed Al-Subaie', 'phone' => '+966551000408', 'gender' => Gender::Male, 'status' => MemberStatus::Expired, 'plan' => 'mix_3m', 'daysLeft' => -5, 'subStatus' => SubscriptionStatus::Expired],
            ['code' => 'VG-1999', 'ar' => 'خالد الزهراني', 'en' => 'Khalid Al-Zahrani', 'phone' => '+966551001999', 'gender' => Gender::Male, 'status' => MemberStatus::Blocked, 'plan' => 'mix_3m', 'daysLeft' => 10, 'subStatus' => SubscriptionStatus::Active, 'blocked' => 'Unpaid balance'],
        ];

        $seededSubs = [];
        foreach ($membersSpec as $m) {
            $member = Member::query()->firstOrCreate(
                ['member_code' => $m['code']],
                [
                    'branch_id' => $riyadh->id,
                    'name' => ['ar' => $m['ar'], 'en' => $m['en']],
                    'phone' => $m['phone'],
                    'gender' => $m['gender'],
                    'source_id' => $walkIn->id,
                    'status' => $m['status'],
                    'blocked_reason' => $m['blocked'] ?? null,
                ],
            );

            $plan = $plans[$m['plan']];
            $endsAt = now()->addDays($m['daysLeft']);
            $tax = (int) round($plan->price_halalas * 0.15);
            $total = $plan->price_halalas + $tax;

            $sub = Subscription::query()->firstOrCreate(
                ['member_id' => $member->id, 'plan_id' => $plan->id],
                [
                    'branch_id' => $riyadh->id,
                    'starts_at' => now()->subDays(30),
                    'ends_at' => $endsAt,
                    'original_ends_at' => $endsAt,
                    'status' => $m['subStatus'],
                    'price_snapshot_halalas' => $plan->price_halalas,
                    'tax_halalas' => $tax,
                    'total_halalas' => $total,
                    'paid_halalas' => $m['code'] === 'VG-2310' ? $total - 12000 : $total,
                    'balance_halalas' => $m['code'] === 'VG-2310' ? 12000 : 0,
                    'sessions_total' => $plan->sessions_count,
                    'sessions_used' => $m['sessionsUsed'] ?? 0,
                    'invitations_total' => (int) $plan->invitations_count,
                    'invitations_used' => 0,
                ],
            );

            $seededSubs[$m['code']] = [$member, $sub];

            Payment::query()->firstOrCreate(
                ['subscription_id' => $sub->id, 'member_id' => $member->id],
                [
                    'branch_id' => $riyadh->id,
                    'amount_halalas' => $sub->paid_halalas,
                    'method' => PaymentMethod::Mada,
                    'status' => PaymentStatus::Paid,
                    'paid_at' => now()->subDays(5),
                ],
            );
        }

        // 9. Seed Zaid's Pending Medical Waiver Freeze (14 days, fee waived) & Reem's Active Freeze
        [$zaid, $zaidSub] = $seededSubs['VG-2204'];
        Freeze::query()->firstOrCreate(
            ['subscription_id' => $zaidSub->id, 'member_id' => $zaid->id],
            [
                'branch_id' => $riyadh->id,
                'starts_at' => now()->addDays(2)->toDateString(),
                'ends_at' => now()->addDays(16)->toDateString(),
                'days' => 14,
                'reason' => 'medical',
                'notes' => 'Dr. Sulaiman Al-Habib Medical Certificate (MOH-SA-KSA-998) — Sehaty verified.',
                'status' => FreezeStatus::Pending,
                'fee_halalas' => 0,
                'fee_waived' => true,
            ],
        );

        [$reem, $reemSub] = $seededSubs['VG-1642'];
        Freeze::query()->firstOrCreate(
            ['subscription_id' => $reemSub->id, 'member_id' => $reem->id],
            [
                'branch_id' => $riyadh->id,
                'starts_at' => now()->subDays(4)->toDateString(),
                'ends_at' => now()->addDays(7)->toDateString(),
                'days' => 11,
                'reason' => 'travel',
                'status' => FreezeStatus::Active,
                'fee_halalas' => 15000,
                'fee_waived' => false,
                'approved_at' => now()->subDays(5),
            ],
        );

        // 10. Seed Live Check-Ins (Currently Inside)
        foreach (['VG-2204', 'VG-1187', 'VG-0932'] as $code) {
            [$member, $sub] = $seededSubs[$code];
            CheckIn::query()->firstOrCreate(
                ['member_id' => $member->id, 'checked_out_at' => null],
                [
                    'subscription_id' => $sub->id,
                    'branch_id' => $riyadh->id,
                    'checked_in_at' => now()->subMinutes(25),
                    'method' => CheckInMethod::Qr,
                    'status' => CheckInStatus::Allowed,
                ],
            );
        }

        // 11. Seed Realistic Multi-Day Financial Analytics (Expenses, Diverse Payments, Visits & Invitations)
        $expCatOps = ExpenseCategory::query()->firstOrCreate(
            ['id' => 1],
            ['name' => ['ar' => 'تشغيل وصيانة المعدات', 'en' => 'Operations & Equipment Maintenance'], 'is_active' => true],
        );
        $expCatUtil = ExpenseCategory::query()->firstOrCreate(
            ['id' => 2],
            ['name' => ['ar' => 'الكهرباء والمرافق', 'en' => 'Utilities & Facility'], 'is_active' => true],
        );
        $expCatStaff = ExpenseCategory::query()->firstOrCreate(
            ['id' => 3],
            ['name' => ['ar' => 'عمولات المدربين والمبيعات', 'en' => 'Trainer & Sales Commissions'], 'is_active' => true],
        );

        $expensesSpec = [
            ['ref' => 'EXP-DEMO-01', 'cat' => $expCatUtil->id, 'title' => 'فاتورة الكهرباء والتبريد — الرياض', 'amount' => 145000, 'daysAgo' => 1, 'method' => PaymentMethod::BankTransfer],
            ['ref' => 'EXP-DEMO-02', 'cat' => $expCatOps->id, 'title' => 'صيانة أجهزة الجري والكارديو', 'amount' => 85000, 'daysAgo' => 4, 'method' => PaymentMethod::Mada],
            ['ref' => 'EXP-DEMO-03', 'cat' => $expCatStaff->id, 'title' => 'عمولات مبيعات الاشتراكات الأسبوعية', 'amount' => 110000, 'daysAgo' => 8, 'method' => PaymentMethod::BankTransfer],
            ['ref' => 'EXP-DEMO-04', 'cat' => $expCatOps->id, 'title' => 'توريد مناشف ومستلزمات الاستقبال', 'amount' => 42000, 'daysAgo' => 12, 'method' => PaymentMethod::Cash],
            ['ref' => 'EXP-DEMO-05', 'cat' => $expCatUtil->id, 'title' => 'مصروفات مرافق الشهر السابق', 'amount' => 160000, 'daysAgo' => 35, 'method' => PaymentMethod::BankTransfer],
        ];

        foreach ($expensesSpec as $e) {
            Expense::query()->firstOrCreate(
                ['reference' => $e['ref']],
                [
                    'branch_id' => $riyadh->id,
                    'category_id' => $e['cat'],
                    'title' => $e['title'],
                    'amount_halalas' => $e['amount'],
                    'spent_at' => now()->subDays($e['daysAgo'])->toDateString(),
                    'payment_method' => $e['method'],
                ],
            );
        }

        // Diverse payment methods across current month + previous month for rich charts & deltas
        $extraPayments = [
            ['ref' => 'PAY-DEMO-01', 'code' => 'VG-2204', 'amount' => 103500, 'method' => PaymentMethod::ApplePay, 'daysAgo' => 0],
            ['ref' => 'PAY-DEMO-02', 'code' => 'VG-0932', 'amount' => 368000, 'method' => PaymentMethod::BankTransfer, 'daysAgo' => 2],
            ['ref' => 'PAY-DEMO-03', 'code' => 'VG-1187', 'amount' => 34500, 'method' => PaymentMethod::Cash, 'daysAgo' => 3],
            ['ref' => 'PAY-DEMO-04', 'code' => 'VG-0755', 'amount' => 55200, 'method' => PaymentMethod::Card, 'daysAgo' => 7],
            ['ref' => 'PAY-DEMO-05', 'code' => 'VG-1642', 'amount' => 103500, 'method' => PaymentMethod::Mada, 'daysAgo' => 10],
            ['ref' => 'PAY-DEMO-06', 'code' => 'VG-2204', 'amount' => 92000, 'method' => PaymentMethod::Mada, 'daysAgo' => 34],
            ['ref' => 'PAY-DEMO-07', 'code' => 'VG-0932', 'amount' => 290000, 'method' => PaymentMethod::Card, 'daysAgo' => 38],
        ];

        foreach ($extraPayments as $ep) {
            [$member, $sub] = $seededSubs[$ep['code']];
            Payment::query()->firstOrCreate(
                ['reference' => $ep['ref']],
                [
                    'branch_id' => $riyadh->id,
                    'subscription_id' => $sub->id,
                    'member_id' => $member->id,
                    'amount_halalas' => $ep['amount'],
                    'method' => $ep['method'],
                    'status' => PaymentStatus::Paid,
                    'paid_at' => now()->subDays($ep['daysAgo']),
                ],
            );
        }

        // Seed 2 demo guest invitations
        [$zaidMember, $zaidSubscription] = $seededSubs['VG-2204'];
        GuestInvitation::query()->firstOrCreate(
            ['code' => 'INV-DEMO-001'],
            [
                'branch_id' => $riyadh->id,
                'member_id' => $zaidMember->id,
                'subscription_id' => $zaidSubscription->id,
                'guest_name' => 'عمر السالم',
                'guest_phone' => '+966559001122',
                'status' => 'redeemed',
                'redeemed_at' => now()->subDays(2),
            ],
        );

        // Seed Official Add-ons Catalog (Classes / Coaching / Nutrition)
        $defaultTrainerId = User::query()->where('email', 'manager@voltgym.test')->value('id');
        $addonCatalog = [
            [
                'en' => 'Group Classes Pack (12 Sessions)',
                'ar' => 'باقة حصص جماعية (12 حصة)',
                'category' => AddonCategory::Classes,
                'price' => 90000,
                'sessions' => 12,
                'days' => 45,
                'minutes' => 50,
                'color' => '#00A6E0',
                'metadata' => ['class_level' => 'all'],
            ],
            [
                'en' => 'Personal Coaching PT (12 Sessions)',
                'ar' => 'تدريب شخصي PT (12 جلسة)',
                'category' => AddonCategory::Coaching,
                'price' => 240000,
                'sessions' => 12,
                'days' => 60,
                'minutes' => 60,
                'color' => '#E01B1B',
                'metadata' => ['training_goal' => 'hypertrophy', 'sessions_per_week' => 3],
            ],
            [
                'en' => 'Nutrition & InBody Plan (4 Follow-ups)',
                'ar' => 'برنامج تغذية ومتابعة InBody (4 جلسات)',
                'category' => AddonCategory::Nutrition,
                'price' => 120000,
                'sessions' => 4,
                'days' => 60,
                'minutes' => 30,
                'color' => '#10B981',
                'metadata' => ['diet_type' => 'high_protein', 'includes_inbody' => true, 'check_in_frequency_days' => 14],
            ],
        ];

        $seededAddons = [];
        foreach ($addonCatalog as $item) {
            $seededAddons[$item['category']->value] = Addon::query()->firstOrCreate(
                ['name->en' => $item['en']],
                [
                    'name' => ['ar' => $item['ar'], 'en' => $item['en']],
                    'description' => ['ar' => $item['ar'], 'en' => $item['en']],
                    'category' => $item['category'],
                    'price_halalas' => $item['price'],
                    'sessions_count' => $item['sessions'],
                    'duration_days' => $item['days'],
                    'session_duration_minutes' => $item['minutes'],
                    'default_trainer_id' => $defaultTrainerId,
                    'color' => $item['color'],
                    'metadata' => $item['metadata'],
                    'is_active' => true,
                ],
            );
        }

        // Seed demo Member Add-ons on VG-2204 (Coaching + Nutrition) & VG-0932 (Classes)
        $zaidCoaching = $this->seedMemberAddon('ADD-DEMO-PT01', [
            'member_id' => $zaidMember->id,
            'addon_id' => $seededAddons['coaching']->id,
            'subscription_id' => $zaidSubscription->id,
            'branch_id' => $riyadh->id,
            'trainer_id' => $defaultTrainerId,
            'category' => AddonCategory::Coaching,
            'status' => MemberAddonStatus::Active,
            'starts_at' => now()->subDays(10),
            'ends_at' => now()->addDays(50),
            'sessions_total' => 12,
            'sessions_used' => 2,
            'price_snapshot_halalas' => 240000,
            'discount_halalas' => 0,
            'tax_halalas' => 36000,
            'total_halalas' => 276000,
            'paid_halalas' => 276000,
            'balance_halalas' => 0,
            'details' => ['training_goal' => 'hypertrophy', 'sessions_per_week' => 3, 'session_minutes' => 60, 'workout_plan' => 'Upper/Lower Split'],
        ]);
        if ($zaidCoaching->usages()->count() === 0) {
            MemberAddonUsage::query()->create([
                'member_addon_id' => $zaidCoaching->id,
                'member_id' => $zaidMember->id,
                'branch_id' => $riyadh->id,
                'performed_by' => $defaultTrainerId,
                'quantity' => 1,
                'used_at' => now()->subDays(5),
                'notes' => 'Upper Body strength session — strong progression',
            ]);
            MemberAddonUsage::query()->create([
                'member_addon_id' => $zaidCoaching->id,
                'member_id' => $zaidMember->id,
                'branch_id' => $riyadh->id,
                'performed_by' => $defaultTrainerId,
                'quantity' => 1,
                'used_at' => now()->subDays(2),
                'notes' => 'Lower Body hypertrophy focus',
            ]);
        }

        $this->seedMemberAddon('ADD-DEMO-NUT1', [
            'member_id' => $zaidMember->id,
            'addon_id' => $seededAddons['nutrition']->id,
            'subscription_id' => $zaidSubscription->id,
            'branch_id' => $riyadh->id,
            'trainer_id' => $defaultTrainerId,
            'category' => AddonCategory::Nutrition,
            'status' => MemberAddonStatus::Active,
            'starts_at' => now()->subDays(7),
            'ends_at' => now()->addDays(53),
            'sessions_total' => 4,
            'sessions_used' => 1,
            'price_snapshot_halalas' => 120000,
            'discount_halalas' => 0,
            'tax_halalas' => 18000,
            'total_halalas' => 138000,
            'paid_halalas' => 100000,
            'balance_halalas' => 38000,
            'details' => ['diet_type' => 'high_protein', 'current_weight_kg' => 84.5, 'target_weight_kg' => 78.0, 'height_cm' => 178, 'daily_calories' => 2350, 'body_fat_pct' => 19.2],
        ]);

        if (isset($seededSubs['VG-0932'])) {
            [$fahadMember, $fahadSub] = $seededSubs['VG-0932'];
            $this->seedMemberAddon('ADD-DEMO-CLS1', [
                'member_id' => $fahadMember->id,
                'addon_id' => $seededAddons['classes']->id,
                'subscription_id' => $fahadSub->id,
                'branch_id' => $riyadh->id,
                'trainer_id' => $defaultTrainerId,
                'category' => AddonCategory::Classes,
                'status' => MemberAddonStatus::Active,
                'starts_at' => now()->subDays(3),
                'ends_at' => now()->addDays(42),
                'sessions_total' => 12,
                'sessions_used' => 1,
                'price_snapshot_halalas' => 90000,
                'discount_halalas' => 0,
                'tax_halalas' => 13500,
                'total_halalas' => 103500,
                'paid_halalas' => 103500,
                'balance_halalas' => 0,
                'details' => ['class_level' => 'all'],
            ]);
        }

        // Seed rich formatted Member Notes (Nutrition Guidelines / Workout Plan / Reception Alert)
        MemberNote::query()->firstOrCreate(
            ['member_id' => $zaidMember->id, 'title' => 'إرشادات غذائية عامة — المرحلة الأولى'],
            [
                'branch_id' => $riyadh->id,
                'author_id' => $defaultTrainerId,
                'type' => MemberNoteType::NutritionGuidelines,
                'is_pinned' => true,
                'content' => '<h3 style="font-family: \'Cairo\', sans-serif; font-size: 16px;">الهدف اليومي</h3><ul><li><strong>البروتين:</strong> 170 جم يومياً موزعة على 4 وجبات</li><li><strong>المياه:</strong> 3.5 لتر يومياً</li><li>تجنب السكريات السريعة بعد الساعة 8 مساءً</li></ul>',
            ],
        );

        MemberNote::query()->firstOrCreate(
            ['member_id' => $zaidMember->id, 'title' => 'خطة التمرين — Upper / Lower'],
            [
                'member_addon_id' => $zaidCoaching->id,
                'branch_id' => $riyadh->id,
                'author_id' => $defaultTrainerId,
                'type' => MemberNoteType::WorkoutPlan,
                'is_pinned' => false,
                'content' => '<p style="font-family: \'Cairo\', sans-serif; font-size: 15px;">التركيز على <strong>التقدم التدريجي</strong> في تمارين السحب والضغط مع راحة 90 ثانية.</p>',
            ],
        );
    }

    /**
     * Demo add-ons carry a session balance, but `sessions_used` is guarded against
     * mass assignment because MemberAddonService is its only runtime writer.
     * Seeding therefore writes the demo balance explicitly with forceFill.
     *
     * @param  array<string, mixed>  $attributes
     */
    private function seedMemberAddon(string $code, array $attributes): MemberAddon
    {
        $addon = MemberAddon::query()->firstOrNew(['code' => $code]);

        if ($addon->exists) {
            return $addon;
        }

        $addon->forceFill(['code' => $code, ...$attributes])->save();

        return $addon;
    }
}
