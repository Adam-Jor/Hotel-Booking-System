<div class="space-y-5">
    <div class="rounded-card border border-line bg-white p-4">
        <div class="grid gap-3 sm:grid-cols-[1fr_1fr_auto_auto] sm:items-end">
            <div>
                <p class="label">Check-in</p>
                <input wire:model.live="check_in" type="date" min="{{ now()->toDateString() }}" class="field">
            </div>
            <div>
                <p class="label">Check-out</p>
                <input wire:model.live="check_out" type="date" min="{{ now()->addDay()->toDateString() }}" class="field">
            </div>
            <div>
                <p class="label">Guests</p>
                <select wire:model.live="guests" class="field">
                    @for ($i = 1; $i <= 6; $i++)
                        <option value="{{ $i }}">{{ $i }}</option>
                    @endfor
                </select>
            </div>
            <div class="rounded-control bg-surface px-3 py-2.5 text-sm">
                <span class="font-bold">{{ $nights }}</span> <span class="text-muted">{{ $nights === 1 ? 'night' : 'nights' }}</span>
            </div>
        </div>
        <p class="mt-2 text-xs text-muted" wire:loading>Checking availability…</p>
    </div>

    @php
        $calStart = $calendar['start'];
        $calDays = $calendar['days'];
        $capacity = $calendar['capacity'];
        $blanks = $calStart->dayOfWeekIso - 1;
        $today = now()->startOfDay();
        $weekdays = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'];
    @endphp
    <div class="rounded-card border border-line bg-white p-4">
        <div class="flex items-center justify-between">
            <p class="text-sm font-bold">Availability · {{ $calStart->translatedFormat('F Y') }}</p>
            <div class="flex items-center gap-1">
                <button type="button" wire:click="changeMonth(-1)" class="rounded-control p-1.5 text-muted hover:bg-surface disabled:opacity-40"
                        @disabled($calStart->isSameMonth($today)) aria-label="Previous month">
                    <x-icon name="chevron-down" class="h-4 w-4 rotate-90" />
                </button>
                <button type="button" wire:click="changeMonth(1)" class="rounded-control p-1.5 text-muted hover:bg-surface" aria-label="Next month">
                    <x-icon name="chevron-down" class="h-4 w-4 -rotate-90" />
                </button>
            </div>
        </div>

        <div class="mt-3 grid grid-cols-7 gap-1 text-center text-[11px] font-semibold uppercase tracking-wide text-muted">
            @foreach ($weekdays as $label)
                <span class="py-1">{{ $label }}</span>
            @endforeach
        </div>
        <div class="grid grid-cols-7 gap-1 text-center text-xs">
            @for ($i = 0; $i < $blanks; $i++)
                <span></span>
            @endfor
            @foreach ($calDays as $date => $free)
                @php($day = \Illuminate\Support\Carbon::parse($date))
                @php($past = $day->lt($today))
                @php($full = ! $past && $free === 0)
                @php($selected = $date === $check_in)
                <button type="button"
                        wire:click="pickDay('{{ $date }}')"
                        @disabled($past || $full)
                        title="{{ $past ? 'Past date' : ($full ? 'Fully booked' : $free.' of '.$capacity.' rooms free') }}"
                        class="flex h-9 items-center justify-center rounded-control border text-[11px] font-semibold transition-colors
                            {{ $selected ? 'border-brand-600 bg-brand-600 text-white' :
                                ($past ? 'cursor-not-allowed border-transparent text-line' :
                                    ($full ? 'cursor-not-allowed border-red-100 bg-red-50 text-red-400' :
                                        'border-line hover:border-brand-300 hover:bg-brand-50 '.($free < $capacity ? 'text-amber-700' : 'text-emerald-700'))) }}">
                    {{ $day->day }}
                </button>
            @endforeach
        </div>

        <div class="mt-3 flex flex-wrap items-center gap-3 text-[11px] text-muted">
            <span class="inline-flex items-center gap-1"><span class="h-2 w-2 rounded-full bg-emerald-500"></span> All rooms free</span>
            <span class="inline-flex items-center gap-1"><span class="h-2 w-2 rounded-full bg-amber-400"></span> Almost full</span>
            <span class="inline-flex items-center gap-1"><span class="h-2 w-2 rounded-full bg-red-400"></span> Fully booked</span>
            <span class="ml-auto">Tap a date to start a new search.</span>
        </div>
    </div>

    @if ($rooms->isEmpty())
        <div class="rounded-card border border-line bg-white p-8 text-center">
            <p class="text-base font-bold">No rooms left for these dates</p>
            <p class="mt-1 text-sm text-muted">Try shifting your dates by a day or two.</p>
        </div>
    @else
        <div class="space-y-3" wire:loading.class="opacity-60">
            @foreach ($rooms as $room)
                @php($total = (float) $room->price * $nights)
                @php($fits = $guests <= $room->roomType->capacity)
                <div class="flex flex-col gap-4 rounded-card border border-line bg-white p-4 sm:flex-row sm:items-center">
                    <img src="{{ $room->image }}" alt="{{ $room->roomType->name }}" loading="lazy" width="200" height="140"
                         class="h-28 w-full rounded-control object-cover sm:w-40">
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <h3 class="text-base font-bold">{{ $room->roomType->name }}</h3>
                            <span class="rounded-full bg-surface px-2 py-0.5 text-[11px] font-semibold text-muted">Room {{ $room->room_number }}</span>
                        </div>
                        <p class="mt-1 line-clamp-2 text-sm text-muted">{{ $room->description ?? $room->roomType->description }}</p>
                        <div class="mt-2 flex flex-wrap items-center gap-3 text-xs text-muted">
                            <span class="inline-flex items-center gap-1"><x-icon name="users" class="h-3.5 w-3.5" /> Up to {{ $room->roomType->capacity }} guests</span>
                            <span class="inline-flex items-center gap-1"><x-icon name="check" class="h-3.5 w-3.5 text-emerald-600" /> Free cancellation while pending</span>
                        </div>
                        @unless ($fits)
                            <p class="mt-2 text-xs font-semibold text-red-600">Room capacity is {{ $room->roomType->capacity }} guests.</p>
                        @endunless
                    </div>
                    <div class="shrink-0 text-left sm:text-right">
                        <p class="text-lg font-extrabold text-accent">Rp {{ number_format((float) $room->price, 0, ',', '.') }}</p>
                        <p class="text-xs text-muted">per night · Rp {{ number_format($total, 0, ',', '.') }} total</p>
                        @if ($fits)
                            <a href="{{ route('checkout', ['room_id' => $room->id, 'check_in' => $check_in, 'check_out' => $check_out, 'guests' => $guests]) }}"
                               wire:navigate class="btn-primary mt-2 w-full sm:w-auto">Select room</a>
                        @else
                            <button type="button" disabled class="btn-primary mt-2 w-full opacity-50 sm:w-auto">Too many guests</button>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
