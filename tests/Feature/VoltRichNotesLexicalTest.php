<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\MemberNoteType;
use App\Filament\Resources\Members\MemberResource;
use App\Filament\Resources\Members\Pages\CreateMember;
use App\Models\Branch;
use App\Models\Member;
use App\Models\MemberNote;
use App\Models\User;
use App\Support\SafeHtml;
use App\Support\VoltLexicalEditor;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Livewire\Livewire;
use Malzariey\FilamentLexicalEditor\Enums\ToolbarItem;
use Tests\TestCase;

class VoltRichNotesLexicalTest extends TestCase
{
    use RefreshDatabase;

    public function test_safe_html_strips_xss_and_clamps_fonts_and_sizes(): void
    {
        $dirty = '<script>alert(1)</script>'
            .'<iframe src="https://evil.test"></iframe>'
            .'<p onclick="evil()" style="font-size: 99px; font-family: Cairo; background-image: url(javascript:alert(1)); color: #E01B1B;">مرحباً</p>'
            .'<span style="font-size: 6px; font-family: Comic Sans MS;">صغير</span>'
            .'<a href="javascript:alert(2)">Bad</a>'
            .'<a href="https://voltgym.test">Good</a>';

        $clean = SafeHtml::sanitize($dirty);

        $this->assertNotNull($clean);
        $this->assertStringNotContainsString('<script', $clean);
        $this->assertStringNotContainsString('<iframe', $clean);
        $this->assertStringNotContainsString('onclick', $clean);
        $this->assertStringNotContainsString('javascript:', $clean);
        $this->assertStringNotContainsString('background-image', $clean);
        $this->assertStringNotContainsString('Comic Sans', $clean);

        // Font size clamped cleanly to 12px–32px and Cairo preserved
        $this->assertStringContainsString('font-size: 32px', $clean);
        $this->assertStringContainsString('font-size: 12px', $clean);
        $this->assertStringContainsString("'Cairo', Cairo, sans-serif", $clean);
        $this->assertStringContainsString('rel="noopener noreferrer"', $clean);
        $this->assertStringContainsString('https://voltgym.test', $clean);
    }

    public function test_volt_lexical_editor_preset_contains_font_and_size_controls(): void
    {
        $editor = VoltLexicalEditor::make('content');
        $toolbars = $editor->getEnabledToolbars();

        $this->assertContains(ToolbarItem::FONT_FAMILY, $toolbars);
        $this->assertContains(ToolbarItem::FONT_SIZE, $toolbars);
        $this->assertContains(ToolbarItem::BOLD, $toolbars);
        $this->assertContains(ToolbarItem::BULLET, $toolbars);
    }

    public function test_member_note_sanitizes_on_save_and_renders_safely_in_profile(): void
    {
        $this->seed(DatabaseSeeder::class);

        $owner = User::query()->where('email', 'owner@voltgym.test')->firstOrFail();
        $member = Member::query()->where('member_code', 'VG-2204')->firstOrFail();
        $otherBranch = Branch::query()->where('code', 'JED-01')->firstOrFail();

        $note = MemberNote::query()->create([
            'member_id' => $member->id,
            'branch_id' => $member->branch_id,
            'author_id' => $owner->id,
            'type' => MemberNoteType::NutritionGuidelines,
            'title' => 'خطة كيتو مخصصة',
            'content' => '<script>xss()</script><p style="font-size: 16px; font-family: Cairo;">اشرب <strong>3 لتر</strong> ماء يومياً</p>',
            'is_pinned' => true,
        ]);

        $this->assertStringNotContainsString('<script', $note->fresh()->content);
        $this->assertStringContainsString('<strong>3 لتر</strong>', $note->fresh()->content);

        // Renders formatted HTML inside Member 360° profile without XSS
        $this->actingAs($owner)
            ->get(MemberResource::getUrl('view', ['record' => $member]))
            ->assertOk()
            ->assertSee('خطة كيتو مخصصة')
            ->assertSee('إرشادات غذائية عامة — المرحلة الأولى')
            ->assertSee('<strong>3 لتر</strong>', false)
            ->assertDontSee('<script>xss()</script>', false);

        // Fail-closed cross-branch policy isolation
        $otherRec = User::query()->create([
            'name' => 'Jeddah Trainer',
            'email' => 'jedtrainer@voltgym.test',
            'password' => 'StrongPass@2026!',
            'branch_id' => $otherBranch->id,
            'is_active' => true,
        ]);
        $otherRec->assignRole('Trainer');
        $this->assertFalse($otherRec->can('view', $note));
        $this->assertFalse($otherRec->can('update', $note));
    }

    public function test_notes_ar_and_en_translation_parity(): void
    {
        $ar = array_keys(Arr::dot(require base_path('lang/ar/notes.php')));
        $en = array_keys(Arr::dot(require base_path('lang/en/notes.php')));
        sort($ar);
        sort($en);

        $this->assertSame($ar, $en);
    }

    public function test_editor_toolbar_is_grouped_in_reading_order_with_an_overflow_control(): void
    {
        $this->seed(DatabaseSeeder::class);
        $owner = User::query()->where('email', 'owner@voltgym.test')->firstOrFail();
        $this->actingAs($owner);

        $html = Livewire::test(CreateMember::class)->assertOk()->html();

        // One grouped toolbar row per editor, announced as a toolbar with named groups.
        $this->assertStringContainsString('class="toolbar volt-editor__toolbar"', $html);
        $this->assertStringContainsString('role="toolbar"', $html);
        $this->assertStringContainsString('role="group"', $html);
        $this->assertStringContainsString('data-group="marks"', $html);
        $this->assertStringContainsString('data-group="lists"', $html);

        // Groups render in a fixed reading order, independent of the preset order.
        $order = ['marks', 'lists', 'align', 'font', 'color', 'util'];
        $positions = [];

        foreach ($order as $group) {
            $position = strpos($html, 'data-group="'.$group.'"');
            $this->assertNotFalse($position, "Missing toolbar group: {$group}");
            $positions[$group] = $position;
        }

        $sorted = $positions;
        sort($sorted);
        $this->assertSame($sorted, array_values($positions));

        // Narrow editors fold groups into the overflow disclosure instead of wrapping.
        $this->assertStringContainsString('volt-editor__more-toggle', $html);
        $this->assertStringContainsString('volt-editor__more', $html);
        $this->assertStringContainsString('data-tier="1"', $html);

        // The old fixed-width wrappers that made the controls collide are gone.
        $this->assertStringNotContainsString('relative w-48 h-11', $html);
        $this->assertStringNotContainsString('font-size-input w-16', $html);

        // Every toolbar control is a real button with its own accessible name.
        $this->assertStringNotContainsString('class="toolbar-item spaced" x-ref', $html);
    }

    public function test_editor_theme_ships_the_responsive_toolbar_tiers(): void
    {
        $css = file_get_contents(resource_path('css/filament/admin/theme.css'));

        $this->assertNotFalse($css);
        $this->assertStringContainsString('container-name: volt-editor', $css);
        $this->assertStringContainsString('@container volt-editor (min-width: 470px)', $css);
        $this->assertStringContainsString('@container volt-editor (min-width: 620px)', $css);
        $this->assertStringContainsString('@container volt-editor (min-width: 720px)', $css);
        $this->assertStringContainsString('@container volt-editor (min-width: 1040px)', $css);
        $this->assertStringContainsString('position: sticky', $css);
    }
}
