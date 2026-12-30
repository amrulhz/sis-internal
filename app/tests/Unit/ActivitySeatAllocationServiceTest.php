<?php

namespace Tests\Unit;

use App\Models\Activity;
use App\Models\ActivityParticipant;
use App\Models\ActivityRoom;
use App\Models\ActivityScheme;
use App\Models\ActivitySession;
use App\Models\ActivitySupervisor;
use App\Models\CertificationScheme;
use App\Models\FieldOfTest;
use App\Models\Partner;
use App\Models\TestMethod;
use App\Models\TukLocation;
use App\Models\TukRoom;
use App\Services\ActivitySeatAllocationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ActivitySeatAllocationServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_allocates_seats_rooms_and_supervisors_by_priority_and_name(): void
    {
        $fot = FieldOfTest::create(['code' => 'MR', 'name' => 'Manajemen Risiko']);
        $method = TestMethod::create(['code' => 'TLS', 'name' => 'Tertulis']);
        $schemeLow = CertificationScheme::create(['field_of_test_id' => $fot->id, 'code' => 'MR1', 'name' => 'MR Level 1', 'priority' => 1]);
        $schemeHigh = CertificationScheme::create(['field_of_test_id' => $fot->id, 'code' => 'MR2', 'name' => 'MR Level 2', 'priority' => 2]);

        $tuk = TukLocation::create(['name' => 'TUK Pusat']);
        $tukRoom = TukRoom::create(['tuk_location_id' => $tuk->id, 'name' => 'Ruang A', 'capacity' => 10]);

        $activity = Activity::create([
            'name' => 'Uji MR Batch 1',
            'exam_at' => '2027-02-01 09:00:00',
            'activity_type' => 'register',
            'tuk_location_id' => $tuk->id,
        ]);

        $session = ActivitySession::create([
            'activity_id' => $activity->id,
            'code' => '1',
            'start_time' => 9.0,
            'end_time' => 12.0,
            'quota' => 10,
        ]);

        $actSchemeLow = ActivityScheme::create([
            'activity_id' => $activity->id,
            'activity_session_id' => $session->id,
            'certification_scheme_id' => $schemeLow->id,
            'test_method_id' => $method->id,
        ]);
        $actSchemeHigh = ActivityScheme::create([
            'activity_id' => $activity->id,
            'activity_session_id' => $session->id,
            'certification_scheme_id' => $schemeHigh->id,
            'test_method_id' => $method->id,
        ]);

        $roomLow = ActivityRoom::create([
            'activity_id' => $activity->id,
            'activity_session_id' => $session->id,
            'activity_scheme_id' => $actSchemeLow->id,
            'tuk_room_id' => $tukRoom->id,
            'quota' => 2,
        ]);
        $roomHigh = ActivityRoom::create([
            'activity_id' => $activity->id,
            'activity_session_id' => $session->id,
            'activity_scheme_id' => $actSchemeHigh->id,
            'tuk_room_id' => $tukRoom->id,
            'quota' => 2,
        ]);

        $sup1 = ActivitySupervisor::create([
            'activity_id' => $activity->id,
            'activity_room_id' => $roomLow->id,
            'name' => 'Pengawas 1',
            'max_participants' => 1,
        ]);
        $sup2 = ActivitySupervisor::create([
            'activity_id' => $activity->id,
            'activity_room_id' => $roomLow->id,
            'name' => 'Pengawas 2',
            'max_participants' => 2,
        ]);

        $pBudi = Partner::create(['category' => 'asesi', 'name' => 'Budi']);
        $pAndi = Partner::create(['category' => 'asesi', 'name' => 'Andi']);
        $pCitra = Partner::create(['category' => 'asesi', 'name' => 'Citra']);
        $pCancelled = Partner::create(['category' => 'asesi', 'name' => 'Dedi']);

        $apBudi = ActivityParticipant::create([
            'activity_id' => $activity->id,
            'activity_session_id' => $session->id,
            'activity_scheme_id' => $actSchemeLow->id,
            'partner_id' => $pBudi->id,
            'status' => 'approved',
        ]);
        $apAndi = ActivityParticipant::create([
            'activity_id' => $activity->id,
            'activity_session_id' => $session->id,
            'activity_scheme_id' => $actSchemeLow->id,
            'partner_id' => $pAndi->id,
            'status' => 'approved',
        ]);
        $apCitra = ActivityParticipant::create([
            'activity_id' => $activity->id,
            'activity_session_id' => $session->id,
            'activity_scheme_id' => $actSchemeHigh->id,
            'partner_id' => $pCitra->id,
            'status' => 'approved',
        ]);
        $apCancelled = ActivityParticipant::create([
            'activity_id' => $activity->id,
            'activity_session_id' => $session->id,
            'activity_scheme_id' => $actSchemeLow->id,
            'partner_id' => $pCancelled->id,
            'status' => 'cancelled',
        ]);

        $result = (new ActivitySeatAllocationService)->allocate($activity);

        $this->assertSame(['allocated' => 3, 'unallocated' => 0, 'sessions_processed' => 1], $result);

        $apAndi->refresh();
        $apBudi->refresh();
        $apCitra->refresh();
        $apCancelled->refresh();

        $this->assertSame('001', $apAndi->seat_number);
        $this->assertSame($roomLow->id, $apAndi->activity_room_id);
        $this->assertSame('Ruang A', $apAndi->room_name_snapshot);
        $this->assertSame($sup1->id, $apAndi->supervisor_id);

        $this->assertSame('002', $apBudi->seat_number);
        $this->assertSame($sup2->id, $apBudi->supervisor_id);

        // Same physical TUK room continues sequential seat numbering across schemes
        $this->assertSame('003', $apCitra->seat_number);
        $this->assertSame($roomHigh->id, $apCitra->activity_room_id);

        $this->assertNull($apCancelled->seat_number);
        $this->assertNull($apCancelled->activity_room_id);
    }
}
