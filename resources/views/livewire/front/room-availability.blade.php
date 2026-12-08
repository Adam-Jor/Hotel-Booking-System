<div class="space-y-5">
    <div class="grid gap-4 md:grid-cols-[minmax(0,1fr)_340px] md:items-start lg:grid-cols-[minmax(0,1fr)_360px]">
    <div class="rounded-card border border-line bg-white p-4">
        <div class="mb-3 flex items-center justify-between gap-2">
            <p class="text-sm font-bold">Select your dates</p>
            <span class="shrink-0 rounded-control bg-surface px-2.5 py-1 text-xs text-muted"><span class="font-bold text-ink">{{ $nights }}</span> {{ $nights === 1 ? 'night' : 'nights' }}</span>
        </div>
        <div class="grid grid-cols-2 gap-3">
            <div class="min-w-0">
                <p class="label">Check-in</p>
                <input wire:model.live="check_in" type="date" min="{{ now()->toDateString() }}" class="field w-full">
            </div>
            <div class="min-w-0">
                <p class="label">Check-out</p>
                <input wire:model.live="check_out" type="date" min="{{ now()->addDay()->toDateString() }}" class="field w-full">
            </div>
            <div class="col-span-2 min-w-0">
                <p class="label">Guests</p>
                <select wire:model.live="guests" class="field w-full">
                    @for ($i = 1; $i <= 6; $i++)
                        <option value="{{ $i }}">{{ $i }} {{ $i === 1 ? 'guest' : 'guests' }}</option>
                    @endfor
                </select>
            </div>
        </div>
        <p class="mt-2 text-xs text-muted" wire:loading>Checking availability…</p>
        <p class="mt-3 border-t border-line pt-3 text-xs text-muted">Room prices and the calendar update automatically when you change a date.</p>
    </div>

    @php
        $calStart = $calendar['start'];
        $calDays = $calendar['days'];
        $capacity = $calendar['capacity'];
        $blanks = $calStart->dayOfWeekIso - 1;
        $today = now()->startOfDay();
        $weekdays = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'];
    @endphp
    <div class="overflow-hidden rounded-card border border-line bg-white">
        <div class="flex items-center justify-between gap-3 border-b border-line px-4 py-3">
            <div class="min-w-0">
                <p class="text-sm font-bold leading-tight">Availability</p>
                <p class="text-xs text-muted">{{ $calStart->translatedFormat('F Y') }}</p>
            </div>
            <div class="flex shrink-0 items-center gap-1">
                <button type="button" wire:click="changeMonth(-1)"
                        class="rounded-control border border-line p-1.5 text-muted transition-colors hover:bg-surface disabled:opacity-40"
                        @disabled($calStart->isSameMonth($today)) aria-label="Previous month">
                    <x-icon name="chevron-down" class="h-4 w-4 rotate-90" />
                </button>
                <button type="button" wire:click="changeMonth(1)"
                        class="rounded-control border border-line p-1.5 text-muted transition-colors hover:bg-surface"
                        aria-label="Next month">
                    <x-icon name="chevron-down" class="h-4 w-4 -rotate-90" />
                </button>
            </div>
        </div>

        <div class="px-3 pb-3 pt-2 sm:px-4">
            <div class="grid grid-cols-7 gap-1 text-center text-[10px] font-semibold uppercase tracking-wide text-muted">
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
                    @php($inRange = $date > $check_in && $date < $check_out)
                    <button type="button"
                            wire:click="pickDay('{{ $date }}')"
                            @disabled($past || $full)
                            aria-label="{{ $day->translatedFormat('j F Y') }}"
                            aria-pressed="{{ $selected ? 'true' : 'false' }}"
                            title="{{ $past ? 'Past date' : ($full ? 'Fully booked' : $free.' of '.$capacity.' rooms free') }}"
                            class="relative flex h-9 items-center justify-center rounded-control text-[11px] font-semibold transition-colors sm:h-10
                                {{ $selected
                                    ? 'bg-brand-600 text-white shadow-sm'
                                    : ($past
                                        ? 'cursor-not-allowed text-line'
                                        : ($full
                                            ? 'cursor-not-allowed bg-red-50 text-red-300'
                                            : ($inRange ? 'bg-brand-50 text-brand-700' : 'hover:bg-surface'))) }}
                                {{ $day->isToday() && ! $selected && ! $past ? 'ring-1 ring-inset ring-brand-300' : '' }}">
                        {{ $day->day }}
                        @unless ($past)
                            <span class="absolute bottom-1 h-1 w-1 rounded-full {{ $full ? 'bg-red-400' : ($free < $capacity ? 'bg-amber-400' : 'bg-emerald-500') }}"></span>
                        @endunless
                    </button>
                @endforeach
            </div>

            <div class="mt-3 flex flex-wrap items-center gap-x-3 gap-y-1 border-t border-line pt-2 text-[10px] text-muted">
                <span class="inline-flex items-center gap-1"><span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span> Free</span>
                <span class="inline-flex items-center gap-1"><span class="h-1.5 w-1.5 rounded-full bg-amber-400"></span> Limited</span>
                <span class="inline-flex items-center gap-1"><span class="h-1.5 w-1.5 rounded-full bg-red-400"></span> Full</span>
                <span class="ml-auto hidden sm:inline">Tap a date to search</span>
            </div>
        </div>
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
