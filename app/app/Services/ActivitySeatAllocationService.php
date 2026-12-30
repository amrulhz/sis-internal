<?php

namespace App\Services;

use App\Models\Activity;
use App\Models\ActivityParticipant;
use App\Models\ActivityRoom;
use App\Models\ActivitySupervisor;
use Illuminate\Support\Facades\DB;

class ActivitySeatAllocationService
{
    /**
     * Automatically allocates rooms, supervisors, and sequential 3-digit seat numbers
     * per session, ordered by scheme_priority ASC, participant name ASC.
     *
     * @return array{allocated: int, unallocated: int, sessions_processed: int}
     */
    public function allocate(Activity $activity): array
    {
        return DB::transaction(function () use ($activity): array {
            ActivityParticipant::query()
                ->where('activity_id', $activity->id)
                ->update([
                    'activity_room_id' => null,
                    'room_name_snapshot' => null,
                    'supervisor_id' => null,
                    'seat_number' => null,
                ]);

            $allocated = 0;
            $unallocated = 0;
            $sessions = $activity->sessions()->orderBy('id')->get();

            $supervisorsByRoom = ActivitySupervisor::query()
                ->where('activity_id', $activity->id)
                ->orderBy('id')
                ->get()
                ->groupBy('activity_room_id');

            $supervisorUsage = [];
            foreach ($supervisorsByRoom as $list) {
                foreach ($list as $supervisor) {
                    $supervisorUsage[$supervisor->id] = 0;
                }
            }

            foreach ($sessions as $session) {
                $rooms = ActivityRoom::query()
                    ->with('tukRoom:id,name')
                    ->where('activity_id', $activity->id)
                    ->where('activity_session_id', $session->id)
                    ->orderBy('id')
                    ->get();

                $roomsByScheme = $rooms->groupBy('activity_scheme_id');
                $roomUsage = [];
                $seatCounterByTukRoom = [];

                foreach ($rooms as $room) {
                    $roomUsage[$room->id] = 0;
                    $seatCounterByTukRoom[$room->tuk_room_id] = 1;
                }

                $participants = ActivityParticipant::query()
                    ->select('activity_participants.*')
                    ->join('partners', 'partners.id', '=', 'activity_participants.partner_id')
                    ->where('activity_participants.activity_id', $activity->id)
                    ->where('activity_participants.activity_session_id', $session->id)
                    ->whereNotIn('activity_participants.status', ['cancelled', 'rejected'])
                    ->orderBy('activity_participants.scheme_priority')
                    ->orderBy('partners.name')
                    ->orderBy('activity_participants.id')
                    ->get();

                foreach ($participants as $participant) {
                    $candidateRooms = $roomsByScheme->get($participant->activity_scheme_id, collect());
                    $assigned = false;

                    foreach ($candidateRooms as $room) {
                        if ($roomUsage[$room->id] >= $room->quota) {
                            continue;
                        }

                        $assignedSupervisorId = null;
                        foreach ($supervisorsByRoom->get($room->id, collect()) as $supervisor) {
                            if ($supervisorUsage[$supervisor->id] < $supervisor->max_participants) {
                                $assignedSupervisorId = $supervisor->id;
                                $supervisorUsage[$supervisor->id]++;
                                break;
                            }
                        }

                        $seatNo = $seatCounterByTukRoom[$room->tuk_room_id];
                        $participant->update([
                            'activity_room_id' => $room->id,
                            'room_name_snapshot' => $room->tukRoom?->name,
                            'supervisor_id' => $assignedSupervisorId,
                            'seat_number' => str_pad((string) $seatNo, 3, '0', STR_PAD_LEFT),
                        ]);

                        $roomUsage[$room->id]++;
                        $seatCounterByTukRoom[$room->tuk_room_id]++;
                        $allocated++;
                        $assigned = true;
                        break;
                    }

                    if (! $assigned) {
                        $unallocated++;
                    }
                }
            }

            return [
                'allocated' => $allocated,
                'unallocated' => $unallocated,
                'sessions_processed' => $sessions->count(),
            ];
        });
    }
}
