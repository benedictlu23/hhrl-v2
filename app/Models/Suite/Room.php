<?php

namespace App\Models\Suite;

use Illuminate\Database\Eloquent\Model;
use Database\Factories\RoomFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

#[Fillable([
    'category_id',
    'room_number',
    'name',
    'description',
    'gallery',
    'capacity_adults',
    'capacity_children',
    'allows_pets',
    'pet_fee',
    'base_price',
    'floor_number',
    'status',
    'booking_type',
    'type',
    'overnight_check_in_time',
    'overnight_check_out_time',
    'day_pass_check_in_time',
    'day_pass_check_out_time',
    'is_active',
])]
class Room extends Model
{
    /** @use HasFactory<RoomFactory> */
    use HasFactory;
    use SoftDeletes;

    protected $table = 'rooms';

    protected function casts(): array
    {
        return [
            'gallery' => 'array',
            'allows_pets' => 'boolean',
            'is_active' => 'boolean',
            'base_price' => 'decimal:2',
            'pet_fee' => 'decimal:2',
            'capacity_adults' => 'integer',
            'capacity_children' => 'integer',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(RoomCategory::class, 'category_id');
    }

    public function amenities(): BelongsToMany
    {
        return $this->belongsToMany(Amenity::class, 'room_room_amenities', 'room_id', 'amenity_id');
    }

    public function addonServices(): BelongsToMany
    {
        return $this->belongsToMany(RoomAddonService::class, 'room_room_addon_services', 'room_id', 'addon_service_id')
            ->withPivot('max_quantity')
            ->withTimestamps();
    }

    public function photos(): HasMany
    {
        return $this->hasMany(RoomPhoto::class)->orderBy('sort_order');
    }

    public function coverPhoto(): ?RoomPhoto
    {
        return $this->photos()->where('is_cover', true)->first()
            ?? $this->photos()->first();
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(RoomBooking::class);
    }

    public function housekeepingLogs(): HasMany
    {
        return $this->hasMany(HousekeepingLog::class)->latest('created_at')->latest('id');
    }

    public static function normalizeTimeString(?string $time): ?string
    {
        if (! $time) {
            return null;
        }

        $trimmed = trim($time);
        if (preg_match('/^\d{2}:\d{2}/', $trimmed, $matches)) {
            return $matches[0];
        }

        try {
            return Carbon::parse($trimmed)->format('H:i');
        } catch (\Throwable) {
            return null;
        }
    }

    public static function formatTimeLabel(?string $time): string
    {
        $normalized = static::normalizeTimeString($time) ?? '00:00';

        try {
            return Carbon::createFromFormat('H:i', $normalized)->format('g:i A');
        } catch (\Throwable) {
            return $normalized;
        }
    }

    /**
     * Resolve the effective check-in and check-out times (HH:MM) for this unit and booking type.
     *
     * @return array{check_in: string, check_out: string}
     */
    public function scheduleFor(string $bookingType = 'overnight'): array
    {
        $unitType = ($this->type ?? 'room') === 'cottage' ? 'cottage' : 'room';

        if ($bookingType === 'day_pass') {
            $in = static::normalizeTimeString($this->day_pass_check_in_time)
                ?? static::normalizeTimeString((string) ResortSetting::get("{$unitType}_day_pass_check_in_time", '06:00'))
                ?? '06:00';
            $out = static::normalizeTimeString($this->day_pass_check_out_time)
                ?? static::normalizeTimeString((string) ResortSetting::get("{$unitType}_day_pass_check_out_time", '18:00'))
                ?? '18:00';

            return ['check_in' => $in, 'check_out' => $out];
        }

        $in = static::normalizeTimeString($this->overnight_check_in_time)
            ?? static::normalizeTimeString((string) ResortSetting::get("{$unitType}_overnight_check_in_time", '14:00'))
            ?? '14:00';
        $out = static::normalizeTimeString($this->overnight_check_out_time)
            ?? static::normalizeTimeString((string) ResortSetting::get("{$unitType}_overnight_check_out_time", '12:00'))
            ?? '12:00';

        return ['check_in' => $in, 'check_out' => $out];
    }

    /**
     * Combine calendar date inputs with the resolved schedule times for this room/cottage.
     *
     * @return array{0: Carbon, 1: Carbon}
     */
    public function resolveStayWindow(\DateTimeInterface|string $checkInDate, \DateTimeInterface|string $checkOutDate, string $bookingType = 'overnight'): array
    {
        $schedule = $this->scheduleFor($bookingType);
        $in = Carbon::parse($checkInDate)->startOfDay()->setTimeFromTimeString($schedule['check_in']);

        if ($bookingType === 'day_pass') {
            $out = Carbon::parse($checkInDate)->startOfDay()->setTimeFromTimeString($schedule['check_out']);
            if ($out->lte($in)) {
                $out = $in->copy()->endOfDay();
            }

            return [$in, $out];
        }

        $outDate = Carbon::parse($checkOutDate)->startOfDay();
        if ($outDate->lte($in->copy()->startOfDay())) {
            $outDate = $in->copy()->startOfDay()->addDay();
        }
        $out = $outDate->setTimeFromTimeString($schedule['check_out']);

        return [$in, $out];
    }

    public function isAvailableFor(\DateTimeInterface $checkIn, \DateTimeInterface $checkOut, ?string $bookingType = null): bool
    {
        if (! $this->is_active || in_array($this->status, ['maintenance', 'out_of_service', 'blocked'])) {
            return false;
        }

        $cIn = Carbon::parse($checkIn);
        $cOut = Carbon::parse($checkOut);
        $isSameDayInput = $cOut->lte($cIn) || $cIn->toDateString() === $cOut->toDateString();
        $effectiveType = $bookingType ?? ($isSameDayInput ? 'day_pass' : 'overnight');

        if ($cIn->format('H:i:s') === '00:00:00' && $cOut->format('H:i:s') === '00:00:00') {
            [$reqIn, $reqOut] = $this->resolveStayWindow($cIn, $cOut, $effectiveType);
        } else {
            $reqIn = $cIn->copy();
            $reqOut = $cOut->copy();
            if ($isSameDayInput && $reqOut->lte($reqIn)) {
                $reqOut = $reqIn->copy()->endOfDay();
            }
        }

        if ($reqIn->isToday() && in_array($this->status, ['occupied', 'housekeeping'])) {
            return false;
        }

        // Check resort blackout dates
        if ($this->hasBlackoutOverlap($reqIn, $reqOut)) {
            return false;
        }

        $bufferMinutes = max(0, (int) ResortSetting::get('turnaround_buffer_minutes', 60));
        $reqOutBuffered = $reqOut->copy()->addMinutes($bufferMinutes);

        $candidates = $this->bookings()
            ->whereIn('status', ['pending', 'confirmed', 'checked_in'])
            ->whereDate('check_in', '<=', $reqOut->copy()->addDay()->toDateString())
            ->whereDate('check_out', '>=', $reqIn->copy()->subDay()->toDateString())
            ->get(['id', 'booking_type', 'check_in', 'check_out']);

        foreach ($candidates as $existing) {
            $bIn = Carbon::parse($existing->check_in);
            $bOut = Carbon::parse($existing->check_out);

            if ($bIn->format('H:i:s') === '00:00:00' && $bOut->format('H:i:s') === '00:00:00') {
                [$bIn, $bOut] = $this->resolveStayWindow(
                    $bIn,
                    $bOut,
                    $existing->booking_type === 'day_pass' ? 'day_pass' : 'overnight'
                );
            } elseif ($existing->booking_type === 'day_pass' && $bOut->lte($bIn)) {
                $bOut = $bIn->copy()->endOfDay();
            }

            $bOutBuffered = $bOut->copy()->addMinutes($bufferMinutes);

            if ($bIn->lt($reqOutBuffered) && $bOutBuffered->gt($reqIn)) {
                return false;
            }
        }

        return true;
    }

    public function hasBlackoutOverlap(Carbon $checkIn, Carbon $checkOut): bool
    {
        $raw = ResortSetting::get('blackout_dates');
        if (empty($raw)) {
            return false;
        }

        $blackoutDates = is_array($raw) ? $raw : array_filter(array_map('trim', preg_split('/[,\r\n]+/', (string) $raw)));
        $isSameDay = $checkOut->lte($checkIn) || $checkIn->toDateString() === $checkOut->toDateString();

        foreach ($blackoutDates as $blackout) {
            if (empty($blackout)) {
                continue;
            }

            if (str_contains($blackout, ' to ') || str_contains($blackout, ':')) {
                $parts = str_contains($blackout, ' to ') ? explode(' to ', $blackout) : explode(':', $blackout);
                if (count($parts) === 2) {
                    try {
                        $bStart = Carbon::parse(trim($parts[0]))->startOfDay();
                        $bEnd = Carbon::parse(trim($parts[1]))->endOfDay();
                        $stayStart = $checkIn->copy()->startOfDay();
                        $stayEnd = $isSameDay ? $checkIn->copy()->endOfDay() : $checkOut->copy()->endOfDay();
                        if ($stayStart->lte($bEnd) && $stayEnd->gte($bStart)) {
                            return true;
                        }
                    } catch (\Throwable) {
                    }
                }
            } else {
                try {
                    $bDate = Carbon::parse($blackout)->toDateString();
                    $startDate = $checkIn->toDateString();
                    $endDate = $checkOut->toDateString();

                    if ($isSameDay) {
                        if ($bDate === $startDate) {
                            return true;
                        }
                    } else {
                        if ($bDate >= $startDate && $bDate < $endDate) {
                            return true;
                        }
                    }
                } catch (\Throwable) {
                }
            }
        }

        return false;
    }

    /**
     * Find the next available check-in date starting from a given date.
     */
    public function findNextAvailableDate(?\DateTimeInterface $startDate = null, int $maxDaysAhead = 90): ?Carbon
    {
        $cursor = $startDate ? Carbon::parse($startDate) : Carbon::today();

        for ($i = 0; $i < $maxDaysAhead; $i++) {
            $testDate = $cursor->copy()->addDays($i);
            $testOut = $this->booking_type === 'day_pass' ? $testDate : $testDate->copy()->addDay();
            if ($this->isAvailableFor($testDate, $testOut)) {
                return $testDate;
            }
        }

        return null;
    }
}
