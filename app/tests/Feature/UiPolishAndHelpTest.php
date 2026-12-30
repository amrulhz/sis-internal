<?php

namespace Tests\Feature;

use App\Filament\Resources\Activities\RelationManagers\SessionsRelationManager;
use App\Filament\Resources\Partners\PartnerResource;
use App\Filament\Resources\PaymentConfirmations\PaymentConfirmationResource;
use App\Models\Activity;
use App\Models\FieldOfTest;
use App\Models\Institution;
use App\Models\InstitutionPic;
use App\Models\Invoice;
use App\Models\Partner;
use App\Models\PaymentConfirmation;
use App\Models\User;
use App\Support\UiHelper;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\HtmlString;
use Tests\TestCase;

class UiPolishAndHelpTest extends TestCase
{
    use RefreshDatabase;

    public function test_ui_helper_renders_unescaped_html_string_with_stop_propagation(): void
    {
        $header = UiHelper::header('NIA', 'Nomor Induk Asesi "7 digit"');

        $this->assertInstanceOf(HtmlString::class, $header);
        $html = $header->toHtml();
        $this->assertStringContainsString('class="sis-col-header"', $html);
        $this->assertStringContainsString('class="sis-help-icon"', $html);
        $this->assertStringContainsString('x-on:click.stop.prevent', $html);
        $this->assertStringContainsString('NIA', $html);
        // Ensure double quotes inside tooltip text never prematurely close the x-tooltip attribute.
        $this->assertMatchesRegularExpression('/x-tooltip="[^"]+"/', $html);
        $this->assertStringNotContainsString('x-tooltip="{ content: "', $html);
    }

    public function test_admin_pages_render_ui_styles_help_icons_and_panduan_button(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::where('email', 'admin@lspp.local')->firstOrFail();

        $this->actingAs($admin);

        foreach ([
            '/admin/activities',
            '/admin/activity-participants',
            '/admin/partners',
            '/admin/exam-results',
            '/admin/certificates',
            '/admin/invoices',
            '/admin/institutions',
            '/admin/institution-pics',
            '/admin/users',
        ] as $url) {
            $response = $this->get($url)->assertOk();
            $content = $response->getContent();
            $this->assertStringContainsString('sis-help-icon', $content, "Missing sis-help-icon on {$url}");
            $this->assertStringContainsString('Panduan', $content, "Missing Panduan action on {$url}");
            $this->assertStringNotContainsString('&lt;span class=&quot;sis-col-header&quot;&gt;', $content, "Raw escaped HTML leaked on {$url}");
        }
    }

    public function test_portal_pages_render_table_wrap_and_help_tip_icons(): void
    {
        $inst = Institution::create(['name' => 'Bank UI Test']);
        $partner = Partner::create([
            'category' => 'asesi',
            'nia' => '1234526',
            'name' => 'Peserta UI Test',
            'email' => 'ui.peserta@example.test',
            'institution_id' => $inst->id,
            'password' => Hash::make('Secret1234!'),
            'must_reset_password' => false,
            'is_active' => true,
        ]);

        $this->actingAs($partner, 'partner');
        foreach (['/portal/peserta', '/portal/peserta/activities', '/portal/peserta/exam-results', '/portal/peserta/certificates'] as $url) {
            $res = $this->get($url)->assertOk();
            $res->assertSee('table-wrap', false);
            $res->assertSee('help-tip', false);
        }

        $pic = InstitutionPic::create([
            'institution_id' => $inst->id,
            'name' => 'PIC UI Test',
            'email' => 'ui.pic@example.test',
            'password' => Hash::make('Secret1234!'),
            'must_reset_password' => false,
            'is_active' => true,
        ]);

        $this->actingAs($pic, 'pic');
        foreach (['/portal/pic', '/portal/pic/employees', '/portal/pic/activities', '/portal/pic/results', '/portal/pic/certificates', '/portal/pic/invoices'] as $url) {
            $res = $this->get($url)->assertOk();
            $res->assertSee('table-wrap', false);
            $res->assertSee('help-tip', false);
        }
    }

    public function test_session_time_decimal_and_hhmm_conversion(): void
    {
        $this->assertSame('09:30', SessionsRelationManager::decimalToTime(9.5));
        $this->assertSame('12:00', SessionsRelationManager::decimalToTime(12.0));
        $this->assertSame('08:45', SessionsRelationManager::decimalToTime('8.75'));
        $this->assertSame('09:15', SessionsRelationManager::decimalToTime('09:15'));
        $this->assertNull(SessionsRelationManager::decimalToTime(null));

        $this->assertSame(13.75, SessionsRelationManager::timeToDecimal('13:45'));
        $this->assertSame(9.5, SessionsRelationManager::timeToDecimal('9.5'));
        $this->assertSame(12.0, SessionsRelationManager::timeToDecimal('12:00'));
        $this->assertNull(SessionsRelationManager::timeToDecimal(''));
    }

    public function test_global_search_and_payment_confirmation_badge(): void
    {
        $this->seed(DatabaseSeeder::class);

        $attrs = PartnerResource::getGloballySearchableAttributes();
        $this->assertContains('nia', $attrs);
        $this->assertContains('nik', $attrs);

        $inst = Institution::create(['name' => 'Bank Global Search']);
        $partner = Partner::create([
            'category' => 'asesi',
            'nia' => '9988726',
            'nik' => '3171010101010001',
            'name' => 'Peserta Search Test',
            'institution_id' => $inst->id,
            'is_active' => true,
        ]);
        $partner->load('institution');

        $details = PartnerResource::getGlobalSearchResultDetails($partner);
        $this->assertSame('9988726', $details['NIA']);
        $this->assertSame('Asesi', $details['Kategori']);
        $this->assertSame('Bank Global Search', $details['Institusi']);

        $this->assertNull(PaymentConfirmationResource::getNavigationBadge());

        $field = FieldOfTest::firstOrCreate(['code' => 'MR'], ['name' => 'Manajemen Risiko']);
        $invoice = Invoice::create([
            'invoice_number' => 'INV-TEST-BADGE-01',
            'category' => 'pendaftaran',
            'payment_type' => 'perusahaan',
            'billing_basis' => 'bidang',
            'field_of_test_id' => $field->id,
            'institution_id' => $inst->id,
            'issued_at' => now(),
            'due_at' => now()->addDays(7),
            'subtotal' => 1000000,
            'tax_base_amount' => 1000000,
            'ppn_rate' => 11,
            'ppn_amount' => 110000,
            'total_amount' => 1110000,
            'status' => 'open',
        ]);

        PaymentConfirmation::create([
            'invoice_id' => $invoice->id,
            'paid_at' => now(),
            'amount' => 1110000,
            'status' => 'uploaded',
        ]);

        $this->assertSame('1', PaymentConfirmationResource::getNavigationBadge());
    }

    public function test_portal_auth_role_tabs_and_grouped_edit_forms(): void
    {
        $this->get('/portal/login?type=pic')
            ->assertOk()
            ->assertSee('value="pic"', false)
            ->assertSee('Email PIC Institusi')
            ->assertSee('data-toggle-pw="password"', false);

        $this->get('/portal/activate?type=pic')
            ->assertOk()
            ->assertSee('value="pic"', false)
            ->assertSee('id="nia_field" class="field hidden"', false);

        $this->seed(DatabaseSeeder::class);
        $admin = User::where('email', 'admin@lspp.local')->firstOrFail();
        $this->actingAs($admin);

        // Smoke-test grouped Edit forms for key resources
        $partner = Partner::create(['category' => 'asesi', 'name' => 'Test Edit Partner', 'is_active' => true]);
        $this->get("/admin/partners/{$partner->id}/edit")
            ->assertOk()
            ->assertSee('Identitas Utama')
            ->assertSee('Kontak &amp; Alamat', false);

        $activity = Activity::create([
            'name' => '[REKONSTRUKSI EXCEL] Smoke Test',
            'exam_at' => now(),
            'activity_type' => 'register',
            'status' => 'draft',
            'budget_source_code' => '4',
            'ministry_code' => '100',
        ]);
        $this->get("/admin/activities/{$activity->id}/edit")
            ->assertOk()
            ->assertSee('Informasi Kegiatan')
            ->assertSee('Pelaporan BNSP &amp; Status', false);
    }

    public function test_remaining_admin_pages_load_with_panduan_batch_a(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::where('email', 'admin@lspp.local')->firstOrFail();
        $this->actingAs($admin);

        foreach ([
            '/admin/activity-change-logs',
            '/admin/app-notifications',
            '/admin/certification-schemes',
            '/admin/exam-blueprints',
            '/admin/exam-compositions',
            '/admin/field-of-tests',
            '/admin/grade-matrices',
            '/admin/participant-notes',
        ] as $url) {
            $this->get($url)
                ->assertOk()
                ->assertSee('Panduan');
        }
    }

    public function test_remaining_admin_pages_load_with_panduan_batch_b(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::where('email', 'admin@lspp.local')->firstOrFail();
        $this->actingAs($admin);

        foreach ([
            '/admin/passing-scores',
            '/admin/payment-confirmations',
            '/admin/payments',
            '/admin/question-types',
            '/admin/questions',
            '/admin/tax-schemes',
            '/admin/test-methods',
            '/admin/tuk-locations',
            '/admin/whats-app-integrations',
        ] as $url) {
            $this->get($url)
                ->assertOk()
                ->assertSee('Panduan');
        }
    }
}
