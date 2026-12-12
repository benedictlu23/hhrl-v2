<?php

namespace App\Services\Suite;

use App\Models\Suite\HousekeepingLog;
use App\Models\Suite\Room;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class HousekeepingService
{
    public function startCleaning(array $data): string
    {
        $logId = $data['id'] ?? $data['housekeeping_log'] ?? null;
        if (! $logId) {
            throw ValidationException::withMessages([
                'housekeeping' => 'Housekeeping log reference is missing.',
            ]);
        }

        return DB::transaction(function () use ($logId, $data): string {
            $housekeepingLog = HousekeepingLog::query()->with('room')->lockForUpdate()->findOrFail($logId);

            if ($housekeepingLog->status === 'clean') {
                throw ValidationException::withMessages([
                    'housekeeping' => 'This housekeeping task is already marked clean.',
                ]);
            }

            $housekeepingLog->update([
                'status' => 'in_progress',
                'user_id' => $housekeepingLog->user_id ?: ($data['user_id'] ?? null),
                'staff_name' => $housekeepingLog->user_id
                    ? $housekeepingLog->staff_name
                    : ($data['user_name'] ?? 'Housekeeper'),
            ]);

            $unitLabel = ($housekeepingLog->room?->type ?? 'room') === 'cottage' ? 'Cottage' : 'Room';

            return "Started cleaning {$unitLabel} {$housekeepingLog->room?->room_number}. Status updated to In Progress.";
        });
    }

    public function assignStaff(int $logId, ?int $staffId): HousekeepingLog
    {
        return DB::transaction(function () use ($logId, $staffId): HousekeepingLog {
            $log = HousekeepingLog::query()->lockForUpdate()->findOrFail($logId);
            $staff = null;

            if ($staffId) {
                $staff = User::query()
                    ->whereKey($staffId)
                    ->whereIn('role', ['housekeeper', 'desk_staff', 'manager', 'admin'])
                    ->first();

                if (! $staff) {
                    throw ValidationException::withMessages([
                        'staffId' => 'Employee has no active user account.',
                    ]);
                }
            }

            $log->update([
                'user_id' => $staff?->id,
                'staff_name' => $staff?->name ?? 'Unassigned',
            ]);

            return $log->fresh(['room', 'assignedTo']);
        });
    }

    public function confirmClean(int $logId, ?User $actor = null, ?string $note = null): HousekeepingLog
    {
        return DB::transaction(function () use ($logId, $actor, $note): HousekeepingLog {
            $log = HousekeepingLog::query()->lockForUpdate()->findOrFail($logId);

            $notes = trim((string) ($log->notes ?? ''));
            if (filled($note)) {
                $notes = trim(($notes !== '' ? $notes . ' | ' : '') . 'Housekeeper note: ' . trim((string) $note));
            }
            $actorName = $actor?->name ?? 'Housekeeper';
            $notes = trim(($notes !== '' ? $notes . ' | ' : '') . "Confirmed clean by {$actorName} at " . now()->format('M d, Y h:i A'));

            $now = now();
            $log->update([
                'status' => 'clean',
                'user_id' => $log->user_id ?: $actor?->id,
                'staff_name' => $log->user_id ? $log->staff_name : $actorName,
                'completed_at' => $now,
                'notes' => $notes,
            ]);

            // Close any older open dirty/in_progress logs for the same room so none remain orphaned
            HousekeepingLog::query()
                ->where('room_id', $log->room_id)
                ->where('id', '!=', $log->id)
                ->whereIn('status', ['dirty', 'in_progress'])
                ->update([
                    'status' => 'clean',
                    'completed_at' => $now,
                ]);

            $room = Room::query()->lockForUpdate()->find($log->room_id);
            if ($room && $room->status === 'housekeeping') {
                $room->update(['status' => 'available']);
            }

            return $log->fresh(['room', 'assignedTo']);
        });
    }

    public function confirmRoomClean(int $roomId, ?User $actor = null, ?string $note = null): HousekeepingLog
    {
        return DB::transaction(function () use ($roomId, $actor, $note): HousekeepingLog {
            $room = Room::query()->lockForUpdate()->findOrFail($roomId);
            $actorName = $actor?->name ?? 'Housekeeper';
            $now = now();

            $openLog = HousekeepingLog::query()
                ->where('room_id', $room->id)
                ->whereIn('status', ['dirty', 'in_progress'])
                ->latest('created_at')
                ->latest('id')
                ->lockForUpdate()
                ->first();

            if ($openLog) {
                $log = $this->confirmClean($openLog->id, $actor, $note);
            } else {
                $baseNote = filled($note) ? trim((string) $note) : 'Room inspected and cleared.';
                $log = HousekeepingLog::query()->create([
                    'room_id' => $room->id,
                    'user_id' => $actor?->id,
                    'staff_name' => $actorName,
                    'status' => 'clean',
                    'notes' => "{$baseNote} | Confirmed clean by {$actorName} at " . $now->format('M d, Y h:i A'),
                    'cleaning_timestamp' => $now,
                    'completed_at' => $now,
                ]);
            }

            if ($room->status === 'housekeeping') {
                $room->update(['status' => 'available']);
            }

            return $log->fresh(['room', 'assignedTo']);
        });
    }
}
