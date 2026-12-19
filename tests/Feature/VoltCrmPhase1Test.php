<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\LeadActivityType;
use App\Enums\OfferStatus;
use App\Enums\PaymentMethod;
use App\Enums\StageType;
use App\Models\Branch;
use App\Models\Lead;
use App\Models\LostReason;
use App\Models\Offer;
use App\Models\Pipeline;
use App\Models\Plan;
use App\Models\User;
use App\Services\Crm\ConvertLeadService;
use App\Services\Crm\LeadService;
use App\Services\Crm\PipelineService;
use App\Services\Crm\StageTransitionService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use Tests\TestCase;

class VoltCrmPhase1Test extends TestCase
{
    use RefreshDatabase;

    public function test_crm_seeder_and_zero_external_http_calls(): void
    {
        Http::fake();

        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseHas('pipelines', ['id' => 1, 'is_default' => true]);
        $this->assertDatabaseHas('leads', ['code' => 'LD-1001']);

        $lead = Lead::query()->where('code', 'LD-1001')->firstOrFail();
        $owner = User::query()->where('email', 'owner@voltgym.test')->firstOrFail();

        app(LeadService::class)->logActivity($lead, LeadActivityType::Message, 'Logged manual WhatsApp follow-up', $owner, 'out', 'WhatsApp (Manual Log)');

        // Hard Exclusion: zero external HTTP calls during any CRM workflow
        Http::assertNothingSent();
    }

    public function test_phone_normalization_and_duplicate_open_lead_prevention(): void
    {
        $this->seed(DatabaseSeeder::class);
        $service = app(LeadService::class);
        $branch = Branch::query()->firstOrFail();

        $this->assertSame('+201099887766', $service->normalizePhone('01099887766'));
        $this->assertSame('+966551234567', $service->normalizePhone('0551234567'));

        $this->expectException(InvalidArgumentException::class);
        $service->create([
            'name' => ['ar' => 'مكرر', 'en' => 'Duplicate'],
            'phone_e164' => '+201011223301', // Matches LD-1001
            'branch_id' => $branch->id,
        ]);
    }

    public function test_stage_gates_lost_reason_and_stage_deletion_migration(): void
    {
        $this->seed(DatabaseSeeder::class);

        $pipeline = Pipeline::query()->with('stages')->findOrFail(1);
        $offerStage = $pipeline->stages->firstWhere('sort_order', 4); // Has require_offer gate
        $lostStage = $pipeline->stages->firstWhere('type', StageType::Lost);
        $contactedStage = $pipeline->stages->firstWhere('sort_order', 2);
        $tourStage = $pipeline->stages->firstWhere('sort_order', 3);

        $lead = Lead::query()->where('code', 'LD-1001')->firstOrFail(); // Has no offer yet
        $owner = User::query()->where('email', 'owner@voltgym.test')->firstOrFail();
        $transition = app(StageTransitionService::class);

        // 1. Gate blocks moving to Offer Sent without an offer
        try {
            $transition->move($lead, $offerStage, $owner);
            $this->fail('Expected gate rejection for missing offer');
        } catch (InvalidArgumentException $e) {
            $this->assertNotEmpty($e->getMessage());
        }

        // 2. Moving to Lost without LostReason is blocked
        try {
            $transition->move($lead, $lostStage, $owner);
            $this->fail('Expected rejection for missing lost reason');
        } catch (InvalidArgumentException $e) {
            $this->assertNotEmpty($e->getMessage());
        }

        // 3. Moving to Lost with LostReason succeeds
        $reasonId = LostReason::query()->value('id');
        $moved = $transition->move($lead, $lostStage, $owner, lostReasonId: (int) $reasonId);
        $this->assertSame($lostStage->id, $moved->stage_id);

        // 4. Deleting a stage with leads migrates all leads atomically
        $movedCount = app(PipelineService::class)->deleteStageWithMigration($tourStage, $contactedStage, $owner);
        $this->assertGreaterThanOrEqual(1, $movedCount);
        $this->assertSoftDeleted('pipeline_stages', ['id' => $tourStage->id]);
    }

    public function test_convert_lead_to_member_and_subscription_atomically(): void
    {
        $this->seed(DatabaseSeeder::class);

        $lead = Lead::query()->where('code', 'LD-1005')->firstOrFail();
        $plan = Plan::query()->where('sort_order', 6)->firstOrFail();
        $offer = Offer::query()->where('lead_id', $lead->id)->first();
        $owner = User::query()->where('email', 'owner@voltgym.test')->firstOrFail();

        $result = app(ConvertLeadService::class)->convert(
            lead: $lead,
            plan: $plan,
            paymentMethod: PaymentMethod::Mada,
            offer: $offer,
            actor: $owner,
        );

        $this->assertNotNull($result['member']->id);
        $this->assertSame($lead->id, $result['member']->lead_id);
        $this->assertSame($lead->id, $result['subscription']->lead_id);
        $this->assertSame(StageType::Won, $result['lead']->stage->type);
        $this->assertSame(OfferStatus::Accepted, $offer->fresh()->status);

        // Full profile parity copied on conversion
        $this->assertSame('29409180107721', $result['member']->national_id);
        $this->assertSame('مصر الجديدة، القاهرة', $result['member']->address);

        // Bi-directional sync: updating Lead updates Member, and updating Member updates Lead
        $result['lead']->update(['address' => 'المعادي الجديدة، القاهرة']);
        $this->assertSame('المعادي الجديدة، القاهرة', $result['member']->fresh()->address);

        $result['member']->update(['address' => 'الشيخ زايد، الجيزة', 'national_id' => '29409180109999']);
        $this->assertSame('الشيخ زايد، الجيزة', $result['lead']->fresh()->address);
        $this->assertSame('29409180109999', $result['lead']->fresh()->national_id);
    }

    public function test_crm_pages_render_and_ar_en_keys_match(): void
    {
        $this->seed(DatabaseSeeder::class);

        $ar = array_keys(Arr::dot(require base_path('lang/ar/crm.php')));
        $en = array_keys(Arr::dot(require base_path('lang/en/crm.php')));
        sort($ar);
        sort($en);
        $this->assertSame($en, $ar);

        $owner = User::query()->where('email', 'owner@voltgym.test')->firstOrFail();
        $lead = Lead::query()->where('code', 'LD-1001')->firstOrFail();

        $this->actingAs($owner)->get('/admin/pipeline-board')->assertOk();
        $this->actingAs($owner)->get('/admin/leads')->assertOk();
        $this->actingAs($owner)->get("/admin/leads/{$lead->id}")->assertOk()->assertSee('LD-1001');
        $this->actingAs($owner)->get('/admin/pipelines')->assertOk();
        $this->actingAs($owner)->get('/admin/offers')->assertOk();
    }
}
