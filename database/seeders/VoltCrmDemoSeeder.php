<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\LeadActivityType;
use App\Enums\LeadTemperature;
use App\Enums\LeadType;
use App\Enums\OfferStatus;
use App\Enums\StageType;
use App\Models\Branch;
use App\Models\Lead;
use App\Models\LeadActivity;
use App\Models\LeadSource;
use App\Models\LostReason;
use App\Models\Offer;
use App\Models\Pipeline;
use App\Models\Plan;
use App\Models\ReplySnippet;
use App\Models\User;
use Illuminate\Database\Seeder;

class VoltCrmDemoSeeder extends Seeder
{
    public function run(): void
    {
        $branch = Branch::query()->first();
        if (! $branch) {
            return;
        }

        $owner = User::query()->where('email', 'owner@voltgym.test')->first() ?? User::query()->first();
        $manager = User::query()->where('email', 'manager@voltgym.test')->first() ?? $owner;

        // 1. Lead Sources
        $sources = [
            1 => ['ar' => 'زيارة مباشرة (Walk-in)', 'en' => 'Walk-in', 'cat' => 'direct', 'score' => 20],
            2 => ['ar' => 'توصية عضو (Referral)', 'en' => 'Member Referral', 'cat' => 'referral', 'score' => 25],
            3 => ['ar' => 'إنستغرام / تيك توك', 'en' => 'Instagram / TikTok', 'cat' => 'social', 'score' => 12],
            4 => ['ar' => 'نموذج الموقع الإلكتروني', 'en' => 'Website Form', 'cat' => 'web', 'score' => 15],
        ];
        foreach ($sources as $id => $s) {
            LeadSource::query()->updateOrCreate(
                ['id' => $id],
                ['name' => ['ar' => $s['ar'], 'en' => $s['en']], 'category' => $s['cat'], 'base_score' => $s['score'], 'is_active' => true],
            );
        }

        // 2. Lost Reasons
        $reasons = [
            1 => ['ar' => 'السعر أعلى من الميزانية', 'en' => 'Price above budget'],
            2 => ['ar' => 'الموقع بعيد عن السكن', 'en' => 'Location too far'],
            3 => ['ar' => 'تأجيل الاشتراك لاحقاً', 'en' => 'Postponed joining'],
            4 => ['ar' => 'اختار نادٍ منافس', 'en' => 'Joined competitor'],
        ];
        foreach ($reasons as $id => $r) {
            LostReason::query()->updateOrCreate(
                ['id' => $id],
                ['name' => ['ar' => $r['ar'], 'en' => $r['en']], 'is_active' => true],
            );
        }

        // 3. Copy-to-Clipboard Reply Snippets (Manual Log Only — No External Integration)
        $snippets = [
            1 => [
                'title' => 'ترحيب أولي ودعوة جولة (Welcome & Tour)',
                'category' => 'welcome',
                'body' => [
                    'ar' => "أهلاً {name}! سعداء بتواصلك مع VOLT GYM ⚡\nنرحب بك لجولة مجانية داخل النادي وتجربة الأجهزة ومناقشة تفاصيل باقة {plan}. متى يناسبك الحضور؟",
                    'en' => "Hi {name}! Thanks for reaching out to VOLT GYM ⚡\nWe'd love to invite you for a complimentary club tour and walk you through the {plan} package. What time works best?",
                ],
            ],
            2 => [
                'title' => 'متابعة بعد إرسال العرض (Offer Follow-up)',
                'category' => 'follow_up',
                'body' => [
                    'ar' => 'مرحباً {name}، نذكّرك أن عرض باقة {plan} مع الخصم الحصري سارٍ حتى نهاية الأسبوع. هل نؤكد تسجيلك اليوم؟',
                    'en' => 'Hi {name}, quick reminder that your special offer for {plan} is valid through the end of the week. Shall we lock in your membership today?',
                ],
            ],
        ];
        foreach ($snippets as $id => $sn) {
            ReplySnippet::query()->updateOrCreate(
                ['id' => $id],
                ['title' => $sn['title'], 'category' => $sn['category'], 'body' => $sn['body'], 'is_active' => true],
            );
        }

        // 4. Default Individual Pipeline + Corporate Pipeline
        $indPipeline = Pipeline::query()->updateOrCreate(
            ['id' => 1],
            [
                'name' => ['ar' => 'مسار العضويات الفردية', 'en' => 'Individual Membership Pipeline'],
                'type' => LeadType::Individual,
                'color' => '#E01B1B',
                'is_default' => true,
                'is_active' => true,
                'forecast_enabled' => true,
                'branch_id' => $branch->id,
            ],
        );

        $indStagesSpec = [
            'new' => ['order' => 1, 'ar' => 'جديد', 'en' => 'New', 'type' => StageType::Open, 'prob' => 10, 'color' => '#00A6E0', 'rot' => 2, 'gates' => null],
            'contacted' => ['order' => 2, 'ar' => 'تم التواصل', 'en' => 'Contacted', 'type' => StageType::Open, 'prob' => 25, 'color' => '#3B82F6', 'rot' => 4, 'gates' => null],
            'tour' => ['order' => 3, 'ar' => 'جولة / تجربة', 'en' => 'Tour / Trial', 'type' => StageType::Open, 'prob' => 50, 'color' => '#A855F7', 'rot' => 5, 'gates' => null],
            'offer' => ['order' => 4, 'ar' => 'تم إرسال العرض', 'en' => 'Offer Sent', 'type' => StageType::Open, 'prob' => 75, 'color' => '#F59E0B', 'rot' => 5, 'gates' => ['require_offer' => true]],
            'negotiation' => ['order' => 5, 'ar' => 'تفاوض نهائي', 'en' => 'Negotiation', 'type' => StageType::Open, 'prob' => 90, 'color' => '#FF3B30', 'rot' => 4, 'gates' => null],
            'won' => ['order' => 6, 'ar' => 'مكتسب (Won)', 'en' => 'Won', 'type' => StageType::Won, 'prob' => 100, 'color' => '#22C55E', 'rot' => null, 'gates' => null],
            'lost' => ['order' => 7, 'ar' => 'مفقود (Lost)', 'en' => 'Lost', 'type' => StageType::Lost, 'prob' => 0, 'color' => '#71717A', 'rot' => null, 'gates' => null],
        ];

        $stages = [];
        foreach ($indStagesSpec as $key => $st) {
            $stages[$key] = $indPipeline->stages()->updateOrCreate(
                ['sort_order' => $st['order']],
                [
                    'name' => ['ar' => $st['ar'], 'en' => $st['en']],
                    'type' => $st['type'],
                    'probability' => $st['prob'],
                    'color' => $st['color'],
                    'rotting_days' => $st['rot'],
                    'gates' => $st['gates'],
                ],
            );
        }

        // Corporate Pipeline
        $corpPipeline = Pipeline::query()->updateOrCreate(
            ['id' => 2],
            [
                'name' => ['ar' => 'مسار الشركات (B2B)', 'en' => 'Corporate B2B Pipeline'],
                'type' => LeadType::Corporate,
                'color' => '#00A6E0',
                'is_default' => true,
                'is_active' => true,
                'forecast_enabled' => true,
                'branch_id' => $branch->id,
            ],
        );

        foreach ([
            ['order' => 1, 'ar' => 'استفسار شركة', 'en' => 'Inquiry', 'type' => StageType::Open, 'prob' => 15, 'color' => '#00A6E0'],
            ['order' => 2, 'ar' => 'تقديم عرض رسمي', 'en' => 'Proposal', 'type' => StageType::Open, 'prob' => 60, 'color' => '#F59E0B'],
            ['order' => 3, 'ar' => 'توقيع العقد (Won)', 'en' => 'Contract Won', 'type' => StageType::Won, 'prob' => 100, 'color' => '#22C55E'],
            ['order' => 4, 'ar' => 'مرفوض (Lost)', 'en' => 'Closed Lost', 'type' => StageType::Lost, 'prob' => 0, 'color' => '#71717A'],
        ] as $cst) {
            $corpPipeline->stages()->updateOrCreate(
                ['sort_order' => $cst['order']],
                ['name' => ['ar' => $cst['ar'], 'en' => $cst['en']], 'type' => $cst['type'], 'probability' => $cst['prob'], 'color' => $cst['color']],
            );
        }

        // 5. Realistic Demo Leads across Stages
        $plans = Plan::query()->orderBy('sort_order')->get();
        $mix6m = $plans->firstWhere('sort_order', 5) ?? $plans->first();
        $ladies6m = $plans->firstWhere('sort_order', 2) ?? $plans->first();
        $mix1y = $plans->firstWhere('sort_order', 6) ?? $plans->first();

        $leadsSpec = [
            ['code' => 'LD-1001', 'ar' => 'أحمد الشريف', 'en' => 'Ahmed Al-Sharif', 'phone' => '+201011223301', 'nid' => '29504120102341', 'address' => 'المعادي، القاهرة', 'goal' => 'تضخيم عضلي (Hypertrophy)', 'stage' => 'new', 'temp' => LeadTemperature::Hot, 'score' => 78, 'plan' => $mix6m, 'owner' => $owner?->id, 'daysAgo' => 0],
            ['code' => 'LD-1002', 'ar' => 'مريم حسن', 'en' => 'Mariam Hassan', 'phone' => '+201011223302', 'nid' => '29708150104512', 'address' => 'التجمع الخامس، القاهرة', 'goal' => 'إنقاص وزن ولياقة (Fat Loss)', 'stage' => 'new', 'temp' => LeadTemperature::Warm, 'score' => 52, 'plan' => $ladies6m, 'owner' => null, 'daysAgo' => 4],
            ['code' => 'LD-1003', 'ar' => 'كريم المنصور', 'en' => 'Karim Al-Mansour', 'phone' => '+201011223303', 'nid' => '29301200108877', 'address' => 'مدينة نصر، القاهرة', 'goal' => 'لياقة بدنية شاملة', 'stage' => 'contacted', 'temp' => LeadTemperature::Warm, 'score' => 60, 'plan' => $mix1y, 'owner' => $manager?->id, 'daysAgo' => 1],
            ['code' => 'LD-1004', 'ar' => 'نور الهدى سالم', 'en' => 'Nourhan Salem', 'phone' => '+201011223304', 'nid' => '29805110103399', 'address' => 'الشيخ زايد، الجيزة', 'goal' => 'تناسق قوام ومرونة', 'stage' => 'tour', 'temp' => LeadTemperature::Hot, 'score' => 84, 'plan' => $ladies6m, 'owner' => $owner?->id, 'daysAgo' => 2],
            ['code' => 'LD-1005', 'ar' => 'يوسف عبد الرحمن', 'en' => 'Youssef Abdelrahman', 'phone' => '+201011223305', 'nid' => '29409180107721', 'address' => 'مصر الجديدة، القاهرة', 'goal' => 'تجهيز بدني وتدريب شخصي', 'stage' => 'offer', 'temp' => LeadTemperature::Hot, 'score' => 91, 'plan' => $mix1y, 'owner' => $owner?->id, 'daysAgo' => 1],
            ['code' => 'LD-1006', 'ar' => 'سلمى طارق', 'en' => 'Salma Tarek', 'phone' => '+201011223306', 'nid' => '29903220106654', 'address' => 'الزمالك، القاهرة', 'goal' => 'لياقة وتغذية علاجية', 'stage' => 'negotiation', 'temp' => LeadTemperature::Hot, 'score' => 95, 'plan' => $ladies6m, 'owner' => $manager?->id, 'daysAgo' => 1],
        ];

        foreach ($leadsSpec as $l) {
            $lead = Lead::query()->updateOrCreate(
                ['code' => $l['code']],
                [
                    'type' => LeadType::Individual,
                    'name' => ['ar' => $l['ar'], 'en' => $l['en']],
                    'phone_e164' => $l['phone'],
                    'national_id' => $l['nid'],
                    'address' => $l['address'],
                    'fitness_goal' => $l['goal'],
                    'birth_date' => '1996-05-15',
                    'branch_id' => $branch->id,
                    'pipeline_id' => $indPipeline->id,
                    'stage_id' => $stages[$l['stage']]->id,
                    'stage_entered_at' => now()->subDays($l['daysAgo']),
                    'owner_id' => $l['owner'],
                    'source_id' => 1,
                    'interest_plan_id' => $l['plan']?->id,
                    'expected_value_halalas' => (int) ($l['plan']?->price_halalas ?? 350000),
                    'score' => $l['score'],
                    'temperature' => $l['temp'],
                    'last_activity_at' => now()->subHours(3),
                    'created_by' => $owner?->id,
                ],
            );

            LeadActivity::query()->firstOrCreate(
                ['lead_id' => $lead->id, 'type' => LeadActivityType::Call->value],
                [
                    'direction' => 'out',
                    'channel_label' => 'Phone',
                    'outcome' => 'interested',
                    'summary' => 'تواصل هاتفي أولي وتوضيح مزايا الباقة وحصص الـ P.T والدعوات.',
                    'user_id' => $owner?->id,
                    'occurred_at' => now()->subHours(4),
                ],
            );

            if (in_array($l['stage'], ['offer', 'negotiation'], true) && $l['plan']) {
                Offer::query()->firstOrCreate(
                    ['lead_id' => $lead->id, 'plan_id' => $l['plan']->id],
                    [
                        'branch_id' => $branch->id,
                        'price_halalas' => $l['plan']->price_halalas,
                        'discount_type' => 'percent',
                        'discount_value' => 10,
                        'discount_halalas' => (int) round($l['plan']->price_halalas * 0.10),
                        'total_halalas' => (int) round($l['plan']->price_halalas * 0.90),
                        'valid_until' => now()->addDays(7)->toDateString(),
                        'status' => $l['stage'] === 'negotiation' ? OfferStatus::Sent : OfferStatus::PendingApproval,
                        'created_by' => $owner?->id,
                    ],
                );
            }
        }
    }
}
