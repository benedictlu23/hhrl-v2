<?php

use App\Models\Suite\Room;
use App\Models\Suite\RoomCategory;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Livewire\Component;

new class () extends Component {
    public string $startDate = '';

    public int $days = 7;

    public ?int $categoryId = null;

    public string $unitTypeFilter = '';

    public string $bookingTypeFilter = '';

    public string $statusFilter = 'active';

    public function mount(?string $initialStart = null, ?int $initialDays = null): void
    {
        $this->startDate = $initialStart ?: request('start', today()->format('Y-m-d'));
        $this->days = $initialDays ?: (int) request('days', 7);
        $this->statusFilter = request('status', 'active');
        $this->unitTypeFilter = request('unit_type', '');
        $this->bookingTypeFilter = request('booking_type', '');
    }

    public function previousPeriod(): void
    {
        $start = Carbon::parse($this->startDate);
        $this->startDate = $start->subDays($this->days)->format('Y-m-d');
    }

    public function nextPeriod(): void
    {
        $start = Carbon::parse($this->startDate);
        $this->startDate = $start->addDays($this->days)->format('Y-m-d');
    }

    public function today(): void
    {
        $this->startDate = today()->format('Y-m-d');
    }

    public function getDateRangeProperty(): Collection
    {
        $start = Carbon::hasFormat($this->startDate, 'Y-m-d')
            ? Carbon::parse($this->startDate)
            : today();

        return collect(range(0, $this->days - 1))
            ->map(fn ($i) => $start->copy()->addDays($i));
    }

    public function getCategoriesProperty(): EloquentCollection
    {
        return RoomCategory::where('is_active', true)->orderBy('name')->get();
    }

    public function getRoomsProperty(): EloquentCollection
    {
        $start = $this->dateRange->first()->copy()->startOfDay();
        $end = $this->dateRange->last()->copy()->endOfDay();

        return Room::with([
            'category',
            'bookings' => function ($q) use ($start, $end) {
                if ($this->statusFilter === 'active') {
                    $q->whereIn('status', ['pending', 'confirmed', 'checked_in']);
                } elseif ($this->statusFilter !== 'all') {
                    $q->where('status', $this->statusFilter);
                }

                if ($this->bookingTypeFilter !== '') {
                    $q->where('booking_type', $this->bookingTypeFilter);
                }

                $q->where(function ($sub) use ($start, $end) {
                    $sub->whereBetween('check_in', [$start, $end])
                        ->orWhereBetween('check_out', [$start, $end])
                        ->orWhere(fn ($nested) => $nested->where('check_in', '<=', $start)->where('check_out', '>=', $end));
                });
            },
        ])
            ->when($this->categoryId, fn ($q) => $q->where('category_id', $this->categoryId))
            ->when($this->unitTypeFilter !== '', fn ($q) => $q->where('type', $this->unitTypeFilter))
            ->orderBy('category_id')
            ->orderBy('room_number')
            ->get();
    }
};
?>

<div>
    {{-- Controls --}}
    <div class="flex flex-wrap items-center justify-between gap-3 mb-6">
        <div class="flex flex-wrap items-center gap-2">
            <button type="button" wire:click="previousPeriod"
                    class="px-3 py-2 bg-white border border-stone-200 rounded-xl text-xs font-semibold hover:bg-stone-50 transition-colors shadow-sm cursor-pointer">
                ← Prev {{ $days }} Days
            </button>

            <button type="button" wire:click="today"
                    class="px-3 py-2 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl text-xs font-bold hover:bg-emerald-100 transition-colors shadow-sm cursor-pointer">
                Today
            </button>

            <button type="button" wire:click="nextPeriod"
                    class="px-3 py-2 bg-white border border-stone-200 rounded-xl text-xs font-semibold hover:bg-stone-50 transition-colors shadow-sm cursor-pointer">
                Next {{ $days }} Days →
            </button>

            <input type="date" wire:model.live="startDate"
                   class="px-3 py-2 bg-white border border-stone-200 rounded-xl text-xs focus:outline-none focus:ring-2 focus:ring-emerald-500 shadow-sm">

            <select wire:model.live="days"
                    class="px-3 py-2 bg-white border border-stone-200 rounded-xl text-xs focus:outline-none focus:ring-2 focus:ring-emerald-500 shadow-sm">
                <option value="7">7 Days</option>
                <option value="14">14 Days</option>
                <option value="30">30 Days</option>
            </select>

            <select wire:model.live="unitTypeFilter"
                    class="px-3 py-2 bg-white border border-stone-200 rounded-xl text-xs focus:outline-none focus:ring-2 focus:ring-emerald-500 shadow-sm font-medium">
                <option value="">All Units (Rooms & Cottages)</option>
                <option value="room">🏠 Rooms Only</option>
                <option value="cottage">🏡 Cottages Only</option>
            </select>

            <select wire:model.live="bookingTypeFilter"
                    class="px-3 py-2 bg-white border border-stone-200 rounded-xl text-xs focus:outline-none focus:ring-2 focus:ring-emerald-500 shadow-sm font-medium">
                <option value="">All Stay Types</option>
                <option value="overnight">🌙 Overnight Only</option>
                <option value="day_pass">☀️ Day Pass Only</option>
            </select>

            <select wire:model.live="categoryId"
                    class="px-3 py-2 bg-white border border-stone-200 rounded-xl text-xs focus:outline-none focus:ring-2 focus:ring-emerald-500 shadow-sm">
                <option value="">All Categories</option>
                @foreach($this->categories as $c)
                    <option value="{{ $c->id }}">{{ $c->name }}</option>
                @endforeach
            </select>

            <select wire:model.live="statusFilter"
                    class="px-3 py-2 bg-white border border-stone-200 rounded-xl text-xs focus:outline-none focus:ring-2 focus:ring-emerald-500 shadow-sm font-medium">
                <option value="active">Active (Pending, Confirmed, In-House)</option>
                <option value="all">All (incl. Checked Out & Cancelled)</option>
                <option value="pending">⏳ Pending Only</option>
                <option value="confirmed">✓ Confirmed Only</option>
                <option value="checked_in">👤 Checked In (In-House) Only</option>
                <option value="checked_out">🚪 Checked Out Only</option>
                <option value="cancelled">✕ Cancelled Only</option>
            </select>
        </div>

        <a href="{{ route('room-booking.create') }}"
           class="px-4 py-2 bg-emerald-600 text-white text-xs font-semibold rounded-xl hover:bg-emerald-700 transition-colors shadow-sm">
            + New Walk-In
        </a>
    </div>

    {{-- Legend --}}
    <div class="flex flex-wrap items-center gap-x-5 gap-y-2 mb-4 p-4 bg-white rounded-2xl border border-stone-100 shadow-sm">
        <div class="flex items-center gap-3 pr-4 border-r border-stone-200">
            <span class="text-xs font-semibold text-stone-500 uppercase tracking-wide">Stay Type:</span>
            <div class="flex items-center gap-1.5">
                <span class="px-2 py-0.5 rounded-l-md border-l-4 border-l-indigo-600 bg-indigo-50 text-indigo-900 border border-indigo-200 text-[10px] font-bold">🌙 Overnight</span>
            </div>
            <div class="flex items-center gap-1.5">
                <span class="px-2.5 py-0.5 rounded-full border-l-4 border-l-amber-500 bg-sky-50 text-sky-900 border border-sky-300 text-[10px] font-bold">☀️ Day Pass</span>
            </div>
            <div class="flex items-center gap-1.5">
                <span class="px-2 py-0.5 rounded bg-stone-100 border border-dashed border-stone-300 text-stone-600 text-[10px] font-semibold">↗ Out (Turnover)</span>
            </div>
        </div>
        <div class="flex flex-wrap items-center gap-3">
            <span class="text-xs font-semibold text-stone-500 uppercase tracking-wide">Status:</span>
            <div class="flex items-center gap-1"><div class="w-3 h-3 rounded bg-emerald-50 border border-emerald-300"></div><span class="text-xs text-stone-600">Available</span></div>
            <div class="flex items-center gap-1"><div class="w-3 h-3 rounded bg-indigo-100 border border-indigo-400"></div><span class="text-xs text-stone-600">👤 In-House</span></div>
            <div class="flex items-center gap-1"><div class="w-3 h-3 rounded bg-emerald-100 border border-emerald-400"></div><span class="text-xs text-stone-600">✓ Confirmed</span></div>
            <div class="flex items-center gap-1"><div class="w-3 h-3 rounded bg-amber-100 border border-amber-400"></div><span class="text-xs text-stone-600">⏳ Pending</span></div>
            <div class="flex items-center gap-1"><div class="w-3 h-3 rounded bg-stone-200 border border-stone-300"></div><span class="text-xs text-stone-600">🚪 Checked Out</span></div>
            <div class="flex items-center gap-1"><div class="w-3 h-3 rounded bg-rose-50 border border-rose-200"></div><span class="text-xs text-stone-600">✕ Cancelled</span></div>
            <div class="flex items-center gap-1"><div class="w-3 h-3 rounded bg-stone-300 border border-stone-400"></div><span class="text-xs text-stone-600">🔧 Maintenance</span></div>
        </div>
    </div>

    {{-- Matrix Grid --}}
    <div class="bg-white rounded-2xl shadow-sm border border-stone-100 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-xs border-collapse min-w-max">
                <thead>
                    <tr class="bg-stone-50 border-b border-stone-200">
                        <th class="sticky left-0 z-20 bg-stone-50 p-3 text-left font-semibold text-stone-600 min-w-52 border-r border-stone-200">
                            Room / Cottage Unit
                        </th>
                        @foreach($this->dateRange as $date)
                            <th class="p-2 text-center font-medium min-w-[104px] border-r border-stone-100 {{ $date->isToday() ? 'bg-emerald-50 text-emerald-800 font-bold' : 'text-stone-500' }}">
                                <div>{{ $date->format('D') }}</div>
                                <div class="{{ $date->isToday() ? 'text-emerald-600' : '' }}">{{ $date->format('M d') }}</div>
                            </th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @php $currentCategory = null; @endphp
                    @foreach($this->rooms as $room)
                        @if($room->category_id !== $currentCategory)
                            @php $currentCategory = $room->category_id; @endphp
                            <tr class="bg-stone-800">
                                <td colspan="{{ $this->dateRange->count() + 1 }}" class="px-4 py-2 text-white font-bold text-xs uppercase tracking-widest">
                                    {{ $room->category?->name }}
                                </td>
                            </tr>
                        @endif

                        @php
                            $isCottage = ($room->type ?? 'room') === 'cottage';
                            $onSched = $room->scheduleFor('overnight');
                            $daySched = $room->scheduleFor('day_pass');
                        @endphp

                        <tr class="border-b border-stone-100 hover:bg-stone-50/50 transition-colors">
                            <td class="sticky left-0 z-10 bg-white p-3 border-r border-stone-200 align-top">
                                <div class="flex items-center justify-between gap-1.5">
                                    <span class="font-semibold text-stone-900">{{ $room->room_number }}</span>
                                    <span class="px-1.5 py-0.5 rounded text-[9px] font-bold uppercase tracking-wider {{ $isCottage ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-800' }}">
                                        {{ $isCottage ? '🏡 Cottage' : '🏠 Room' }}
                                    </span>
                                </div>
                                <div class="text-stone-500 text-xs truncate max-w-[180px] mt-0.5">{{ $room->name }}</div>
                                <div class="text-[10px] text-stone-400 mt-1 space-y-0.5 font-mono">
                                    @if(in_array($room->booking_type, ['overnight', 'both']))
                                        <div>🌙 {{ Room::formatTimeLabel($onSched['check_in']) }}–{{ Room::formatTimeLabel($onSched['check_out']) }}</div>
                                    @endif
                                    @if(in_array($room->booking_type, ['day_pass', 'both']))
                                        <div>☀️ {{ Room::formatTimeLabel($daySched['check_in']) }}–{{ Room::formatTimeLabel($daySched['check_out']) }}</div>
                                    @endif
                                </div>
                            </td>

                            @foreach($this->dateRange as $date)
                                @php
                                    $dayStr = $date->toDateString();

                                    $statusOrder = fn ($b) => match ($b->status) {
                                        'checked_in' => 1,
                                        'confirmed' => 2,
                                        'pending' => 3,
                                        'checked_out' => 4,
                                        default => 5,
                                    };

                                    $occupyingBookings = $room->bookings
                                        ->filter(function ($b) use ($date, $dayStr) {
                                            $bIn = Carbon::parse($b->check_in)->startOfDay();
                                            $bOut = Carbon::parse($b->check_out)->startOfDay();
                                            $isDay = $b->booking_type === 'day_pass' || $bIn->equalTo($bOut);

                                            if ($isDay) {
                                                return $bIn->toDateString() === $dayStr;
                                            }

                                            return $date->gte($bIn) && $date->lt($bOut);
                                        })
                                        ->sortBy([
                                            fn ($a, $b) => Carbon::parse($a->check_in)->timestamp <=> Carbon::parse($b->check_in)->timestamp,
                                            fn ($a, $b) => $statusOrder($a) <=> $statusOrder($b),
                                        ])
                                        ->values();

                                    $departingBookings = $room->bookings
                                        ->filter(function ($b) use ($dayStr) {
                                            $bIn = Carbon::parse($b->check_in)->startOfDay();
                                            $bOut = Carbon::parse($b->check_out)->startOfDay();
                                            $isDay = $b->booking_type === 'day_pass' || $bIn->equalTo($bOut);

                                            return ! $isDay && $bOut->toDateString() === $dayStr;
                                        })
                                        ->sortBy($statusOrder)
                                        ->values();

                                    $isMaintenance = in_array($room->status, ['maintenance', 'out_of_service', 'blocked']);
                                    $isHousekeeping = $room->status === 'housekeeping';
                                @endphp

                                <td class="p-1.5 border-r border-stone-100 align-top">
                                    @if($isMaintenance)
                                        <div class="min-h-[52px] rounded-lg bg-stone-200 text-stone-600 flex items-center justify-center font-semibold text-[10px]" title="{{ ucfirst($room->status) }}">
                                            🔧 Mnt
                                        </div>
                                    @elseif($isHousekeeping && $occupyingBookings->isEmpty() && $departingBookings->isEmpty())
                                        <div class="min-h-[52px] rounded-lg bg-blue-50 text-blue-600 border border-blue-200 flex items-center justify-center font-semibold text-[10px]" title="Housekeeping">
                                            🧹 Clean
                                        </div>
                                    @elseif($occupyingBookings->isNotEmpty() || $departingBookings->isNotEmpty())
                                        <div class="space-y-1 min-h-[52px] flex flex-col justify-center">
                                            {{-- Departing overnight bookings (check-out morning marker) --}}
                                            @foreach($departingBookings as $dep)
                                                @php
                                                    $depOutTime = Carbon::parse($dep->check_out)->format('H:i') === '00:00'
                                                        ? Room::formatTimeLabel($onSched['check_out'])
                                                        : Carbon::parse($dep->check_out)->format('g:i A');
                                                @endphp
                                                <a href="{{ route('room-booking.show', $dep) }}"
                                                   class="px-1.5 py-0.5 rounded border border-dashed border-stone-300 bg-stone-100/90 hover:bg-stone-200 text-stone-700 flex items-center justify-between gap-1 text-[9px] transition-colors"
                                                   title="Check-Out: {{ $dep->guest_name }} ({{ $depOutTime }}) | Code: {{ $dep->booking_code }}">
                                                    <span class="truncate font-semibold">↗ Out {{ $dep->guest_name }}</span>
                                                    <span class="shrink-0 font-mono text-[8px] text-stone-500">{{ str_replace([' AM', ' PM', ':00'], ['A', 'P', ''], $depOutTime) }}</span>
                                                </a>
                                            @endforeach

                                            {{-- Occupying bookings (Day Pass pill vs Overnight span) --}}
                                            @foreach($occupyingBookings as $occ)
                                                @php
                                                    $status = $occ->status;
                                                    $occIn = Carbon::parse($occ->check_in);
                                                    $occOut = Carbon::parse($occ->check_out);
                                                    $isDayPass = $occ->booking_type === 'day_pass' || $occIn->isSameDay($occOut);
                                                    $isCheckInDay = $occIn->toDateString() === $dayStr;

                                                    $inLabel = $occIn->format('H:i') === '00:00'
                                                        ? Room::formatTimeLabel($isDayPass ? $daySched['check_in'] : $onSched['check_in'])
                                                        : $occIn->format('g:i A');
                                                    $outLabel = $occOut->format('H:i') === '00:00'
                                                        ? Room::formatTimeLabel($isDayPass ? $daySched['check_out'] : $onSched['check_out'])
                                                        : $occOut->format('g:i A');

                                                    $compactIn = str_replace([' AM', ' PM', ':00'], ['a', 'p', ''], $inLabel);
                                                    $compactOut = str_replace([' AM', ' PM', ':00'], ['a', 'p', ''], $outLabel);

                                                    if ($isDayPass) {
                                                        $cellStyle = match ($status) {
                                                            'checked_in' => 'rounded-xl border border-sky-400 border-l-4 border-l-amber-500 bg-sky-100 text-sky-950 hover:bg-sky-200',
                                                            'confirmed' => 'rounded-xl border border-amber-300 border-l-4 border-l-amber-500 bg-amber-50 text-amber-950 hover:bg-amber-100',
                                                            'pending' => 'rounded-xl border border-amber-300 border-l-4 border-l-orange-500 bg-orange-50 text-orange-950 hover:bg-orange-100',
                                                            'checked_out' => 'rounded-xl border border-stone-300 border-l-4 border-l-amber-400 bg-stone-100 text-stone-700 hover:bg-stone-200',
                                                            'cancelled' => 'rounded-xl border border-rose-200 bg-rose-50 text-rose-500 line-through opacity-70',
                                                            default => 'rounded-xl border border-sky-200 bg-sky-50 text-sky-900',
                                                        };
                                                    } else {
                                                        $cellStyle = match ($status) {
                                                            'checked_in' => 'rounded-md border border-indigo-300 border-l-4 border-l-indigo-700 bg-indigo-100 text-indigo-950 hover:bg-indigo-200',
                                                            'confirmed' => 'rounded-md border border-emerald-300 border-l-4 border-l-emerald-700 bg-emerald-100 text-emerald-950 hover:bg-emerald-200',
                                                            'pending' => 'rounded-md border border-amber-300 border-l-4 border-l-amber-600 bg-amber-100 text-amber-950 hover:bg-amber-200',
                                                            'checked_out' => 'rounded-md border border-stone-300 border-l-4 border-l-stone-500 bg-stone-200 text-stone-700 hover:bg-stone-300',
                                                            'cancelled' => 'rounded-md border border-rose-200 bg-rose-50 text-rose-500 line-through opacity-70',
                                                            default => 'rounded-md border border-rose-200 bg-rose-100 text-rose-800',
                                                        };
                                                    }

                                                    $statusIcon = match ($status) {
                                                        'checked_in' => '👤',
                                                        'confirmed' => '✓',
                                                        'pending' => '⏳',
                                                        'checked_out' => '🚪',
                                                        'cancelled' => '✕',
                                                        default => '📅',
                                                    };
                                                @endphp
                                                <a href="{{ route('room-booking.show', $occ) }}"
                                                   class="px-1.5 py-1 {{ $cellStyle }} flex flex-col justify-center font-medium text-[10px] transition-colors block shadow-2xs"
                                                   title="{{ $isDayPass ? '☀️ DAY PASS' : '🌙 OVERNIGHT' }} | Guest: {{ $occ->guest_name }} | Status: {{ ucfirst(str_replace('_', ' ', $status)) }} | Check-In: {{ $occIn->format('M d') }} {{ $inLabel }} → Check-Out: {{ $occOut->format('M d') }} {{ $outLabel }} | Code: {{ $occ->booking_code }}">
                                                    <div class="flex items-center justify-between gap-1 font-bold leading-tight">
                                                        <span class="truncate">{{ $statusIcon }} {{ $occ->guest_name }}</span>
                                                        <span class="shrink-0 text-[9px]">{{ $isDayPass ? '☀️' : '🌙' }}</span>
                                                    </div>
                                                    <div class="flex items-center justify-between gap-1 text-[8px] opacity-85 leading-none mt-1 font-mono">
                                                        @if($isDayPass)
                                                            <span class="font-semibold">DAY {{ $compactIn }}–{{ $compactOut }}</span>
                                                        @elseif($isCheckInDay)
                                                            <span class="font-semibold">IN {{ $compactIn }}</span>
                                                        @else
                                                            <span>Stay</span>
                                                        @endif
                                                        <span class="flex items-center gap-0.5">
                                                            @if($occ->is_walk_in)
                                                                <span title="Walk-In">🚶</span>
                                                            @endif
                                                            <span>{{ substr($occ->booking_code, -4) }}</span>
                                                        </span>
                                                    </div>
                                                </a>
                                            @endforeach

                                            {{-- If only departing on this day and afternoon is open, allow quick booking --}}
                                            @if($occupyingBookings->isEmpty() && $departingBookings->isNotEmpty())
                                                <a href="{{ route('room-booking.create', ['room_id' => $room->id, 'check_in' => $dayStr]) }}"
                                                   class="py-1 rounded bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200/70 flex items-center justify-center text-[9px] font-bold transition-colors"
                                                   title="Unit checks out by {{ Room::formatTimeLabel($onSched['check_out']) }}. Book afternoon check-in on {{ $date->format('M d') }}">
                                                    + Book {{ str_replace([' AM', ' PM', ':00'], ['A', 'P', ''], Room::formatTimeLabel($onSched['check_in'])) }}
                                                </a>
                                            @endif
                                        </div>
                                    @else
                                        <a href="{{ route('room-booking.create', ['room_id' => $room->id, 'check_in' => $dayStr]) }}"
                                           class="min-h-[52px] rounded-lg bg-emerald-50/80 hover:bg-emerald-100 text-emerald-600 flex items-center justify-center text-xs font-bold transition-colors"
                                           title="Book {{ $room->room_number }} on {{ $date->format('M d') }}">
                                            +
                                        </a>
                                    @endif
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
