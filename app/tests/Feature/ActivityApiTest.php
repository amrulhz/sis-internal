<?php

namespace Tests\Feature;

use App\Models\Activity;
use App\Models\ActivityParticipant;
use App\Models\ActivityScheme;
use App\Models\ActivitySession;
use App\Models\CertificationScheme;
use App\Models\FieldOfTest;
use App\Models\Partner;
use App\Models\TestMethod;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ActivityApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_activity_endpoints_require_sanctum_auth(): void
    {
        $this->getJson('/api/v1/activities')->assertUnauthorized();
    }

    public function test_authenticated_api_can_list_show_cancel_and_reschedule(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $fot = FieldOfTest::create(['code' => 'MR', 'name' => 'Manajemen Risiko']);
        $method = TestMethod::create(['code' => 'TLS', 'name' => 'Tertulis']);
        $scheme = CertificationScheme::create(['field_of_test_id' => $fot->id, 'code' => 'MR1', 'name' => 'MR 1', 'priority' => 1]);

        $act1 = Activity::create(['name' => 'API Act 1', 'exam_at' => now()->addDays(3), 'activity_type' => 'register', 'status' => 'approved']);
        $ses1 = ActivitySession::create(['activity_id' => $act1->id, 'code' => '1', 'start_time' => 9, 'end_time' => 11, 'quota' => 10]);
        $sch1 = ActivityScheme::create(['activity_id' => $act1->id, 'activity_session_id' => $ses1->id, 'certification_scheme_id' => $scheme->id, 'test_method_id' => $method->id]);

        $act2 = Activity::create(['name' => 'API Act 2', 'exam_at' => now()->addDays(9), 'activity_type' => 'register', 'status' => 'approved']);
        $ses2 = ActivitySession::create(['activity_id' => $act2->id, 'code' => '1', 'start_time' => 9, 'end_time' => 11, 'quota' => 10]);
        ActivityScheme::create(['activity_id' => $act2->id, 'activity_session_id' => $ses2->id, 'certification_scheme_id' => $scheme->id, 'test_method_id' => $method->id]);

        $p1 = Partner::create(['category' => 'asesi', 'name' => 'API P1']);
        $p2 = Partner::create(['category' => 'asesi', 'name' => 'API P2']);

        $ap1 = ActivityParticipant::create(['activity_id' => $act1->id, 'activity_session_id' => $ses1->id, 'activity_scheme_id' => $sch1->id, 'partner_id' => $p1->id]);
        $ap2 = ActivityParticipant::create(['activity_id' => $act1->id, 'activity_session_id' => $ses1->id, 'activity_scheme_id' => $sch1->id, 'partner_id' => $p2->id]);

        $this->getJson('/api/v1/activities')
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $this->getJson("/api/v1/activities/{$act1->id}")
            ->assertOk()
            ->assertJsonPath('data.name', 'API Act 1');

        $this->postJson("/api/v1/activities/{$act1->id}/participants/{$ap1->id}/cancel", ['reason' => 'Berhalangan'])
            ->assertOk()
            ->assertJsonPath('data.status', 'cancelled');

        $this->postJson("/api/v1/activities/{$act1->id}/participants/{$ap2->id}/reschedule", [
            'new_session_id' => $ses2->id,
            'reason' => 'Pindah jadwal',
        ])
            ->assertOk()
            ->assertJsonPath('data.new_activity_id', $act2->id)
            ->assertJsonPath('data.status', 'registered');
    }
}
