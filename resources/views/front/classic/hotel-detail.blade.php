@extends('layouts.front')

@section('title', $hotel->name.' (Classic Blade) — NusaStay')

@section('content')
    <div class="border-b border-line bg-surface">
        <div class="mx-auto max-w-[1240px] px-4 py-4 sm:px-6">
            <nav class="flex flex-wrap items-center gap-1.5 text-xs text-muted">
                <a href="{{ route('home') }}" class="hover:text-ink">Home</a>
                <span>/</span>
                <a href="{{ route('classic.hotels.index') }}" class="hover:text-ink">Hotels (Classic MPA)</a>
                <span>/</span>
                <span class="font-semibold text-ink">{{ $hotel->name }}</span>
            </nav>
        </div>
    </div>

    <div class="mx-auto max-w-[1240px] px-4 py-6 sm:px-6">
        <div class="grid gap-2 overflow-hidden rounded-card sm:grid-cols-[1.6fr_1fr]">
            <img src="{{ $hotel->image }}" alt="{{ $hotel->name }}" width="1200" height="700" class="h-64 w-full object-cover sm:h-[380px]">
            <div class="hidden grid-rows-2 gap-2 sm:grid">
                @foreach ($hotel->images->skip(1)->take(2) as $image)
                    <img src="{{ $image->img_url }}" alt="{{ $hotel->name }} photo {{ $loop->iteration }}" loading="lazy" width="600" height="350" class="h-full w-full object-cover">
                @endforeach
            </div>
        </div>

        <div class="mt-6 grid gap-8 lg:grid-cols-[1fr_360px]">
            <div class="min-w-0">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <div class="flex items-center gap-1.5 text-accent">
                            @for ($i = 0; $i < ($hotel->star_rating ?? 0); $i++)
                                <x-icon name="star" class="h-4 w-4 fill-accent text-accent" />
                            @endfor
                            <span class="ml-1 text-xs font-semibold text-muted">{{ $hotel->star_rating }}-star hotel</span>
                        </div>
                        <h1 class="mt-1.5 text-2xl font-extrabold sm:text-3xl">{{ $hotel->name }}</h1>
                        <p class="mt-1 flex items-center gap-1.5 text-sm text-muted">
                            <x-icon name="map-pin" class="h-4 w-4 text-brand-600" />
                            {{ $hotel->address }}
                        </p>
                    </div>
                    @if ($rating > 0)
                        <div class="rounded-card bg-brand-50 px-3 py-2 text-right">
                            <p class="text-lg font-extrabold text-brand-700">{{ number_format($rating, 1) }}</p>
                            <p class="text-[11px] font-semibold text-brand-700/80">{{ $hotel->reviews->count() }} reviews</p>
                        </div>
                    @endif
                </div>

                @if ($hotel->facilities->isNotEmpty())
                    <div class="mt-5 flex flex-wrap gap-2">
                        @foreach ($hotel->facilities as $facility)
                            <span class="inline-flex items-center gap-1.5 rounded-full border border-line bg-white px-3 py-1.5 text-xs font-medium text-muted">
                                <x-icon :name="$facility->icon ?: 'check'" class="h-3.5 w-3.5 text-brand-600" />
                                {{ $facility->name }}
                            </span>
                        @endforeach
                    </div>
                @endif

                <div class="mt-6 border-t border-line pt-5">
                    <h2 class="text-base font-bold">About this hotel</h2>
                    <p class="mt-2 text-sm leading-relaxed text-muted">{{ $hotel->description }}</p>
                </div>

                <div class="mt-8 space-y-5" id="rooms">
                    <div>
                        <h2 class="text-lg font-bold">Available rooms</h2>
                        <p class="mt-1 text-sm text-muted">Prices are per night and update after full page reload.</p>
                    </div>

                    <div class="grid gap-4 md:grid-cols-[minmax(0,1fr)_340px] md:items-start lg:grid-cols-[minmax(0,1fr)_360px]">
                        <form method="GET" action="{{ route('classic.hotels.show', $hotel->slug) }}#rooms" class="rounded-card border border-line bg-white p-4">
                            <div class="mb-3 flex items-center justify-between gap-2">
                                <p class="text-sm font-bold">Select your dates</p>
                                <span class="shrink-0 rounded-control bg-surface px-2.5 py-1 text-xs text-muted"><span class="font-bold text-ink">{{ $nights }}</span> {{ $nights === 1 ? 'night' : 'nights' }}</span>
                            </div>
                            <div class="grid grid-cols-2 gap-3">
                                <div class="min-w-0">
                                    <p class="label">Check-in</p>
                                    <input name="check_in" value="{{ $check_in }}" type="date" min="{{ now()->toDateString() }}" class="field w-full">
                                </div>
                                <div class="min-w-0">
                                    <p class="label">Check-out</p>
                                    <input name="check_out" value="{{ $check_out }}" type="date" min="{{ now()->addDay()->toDateString() }}" class="field w-full">
                                </div>
                                <div class="col-span-2 min-w-0">
                                    <p class="label">Guests</p>
                                    <select name="guests" class="field w-full">
                                        @for ($i = 1; $i <= 6; $i++)
                                            <option value="{{ $i }}" @selected($guests === $i)>{{ $i }} {{ $i === 1 ? 'guest' : 'guests' }}</option>
                                        @endfor
                                    </select>
                                </div>
                            </div>
                            <button type="submit" class="btn-primary mt-3 w-full">Check availability</button>
                        </form>

                        @php
                            $calStart = $calendar['start'];
                            $calDays = $calendar['days'];
                            $capacity = $calendar['capacity'];
                            $blanks = $calStart->dayOfWeekIso - 1;
                            $today = now()->startOfDay();
                            $weekdays = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'];
                            $prevMonth = $calStart->copy()->subMonthNoOverflow()->format('Y-m');
                            $nextMonth = $calStart->copy()->addMonthNoOverflow()->format('Y-m');
                        @endphp
                        <div class="overflow-hidden rounded-card border border-line bg-white">
                            <div class="flex items-center justify-between gap-3 border-b border-line px-4 py-3">
                                <div class="min-w-0">
                                    <p class="text-sm font-bold leading-tight">Availability</p>
                                    <p class="text-xs text-muted">{{ $calStart->translatedFormat('F Y') }}</p>
                                </div>
                                <div class="flex shrink-0 items-center gap-1">
                                    @if ($calStart->isSameMonth($today))
                                        <span class="rounded-control border border-line p-1.5 text-muted opacity-40" aria-disabled="true">
                                            <x-icon name="chevron-down" class="h-4 w-4 rotate-90" />
                                        </span>
                                    @else
                                        <a href="{{ route('classic.hotels.show', ['hotel' => $hotel->slug, 'check_in' => $check_in, 'check_out' => $check_out, 'guests' => $guests, 'month' => $prevMonth]) }}#rooms"
                                           class="rounded-control border border-line p-1.5 text-muted transition-colors hover:bg-surface" aria-label="Previous month">
                                            <x-icon name="chevron-down" class="h-4 w-4 rotate-90" />
                                        </a>
                                    @endif
                                    <a href="{{ route('classic.hotels.show', ['hotel' => $hotel->slug, 'check_in' => $check_in, 'check_out' => $check_out, 'guests' => $guests, 'month' => $nextMonth]) }}#rooms"
                                       class="rounded-control border border-line p-1.5 text-muted transition-colors hover:bg-surface" aria-label="Next month">
                                        <x-icon name="chevron-down" class="h-4 w-4 -rotate-90" />
                                    </a>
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
                                        @if ($past || $full)
                                            <span class="relative flex h-9 items-center justify-center rounded-control text-[11px] font-semibold sm:h-10 {{ $past ? 'cursor-not-allowed text-line' : 'cursor-not-allowed bg-red-50 text-red-300' }}">
                                                {{ $day->day }}
                                            </span>
                                        @else
                                            <a href="{{ route('classic.hotels.show', ['hotel' => $hotel->slug, 'check_in' => $date, 'check_out' => $day->copy()->addDay()->toDateString(), 'guests' => $guests, 'month' => $calStart->format('Y-m')]) }}#rooms"
                                               aria-label="{{ $day->translatedFormat('j F Y') }}"
                                               class="relative flex h-9 items-center justify-center rounded-control text-[11px] font-semibold transition-colors sm:h-10
                                                   {{ $selected ? 'bg-brand-600 text-white shadow-sm' : ($inRange ? 'bg-brand-50 text-brand-700' : 'hover:bg-surface') }}
                                                   {{ $day->isToday() && ! $selected ? 'ring-1 ring-inset ring-brand-300' : '' }}">
                                                {{ $day->day }}
                                                <span class="absolute bottom-1 h-1 w-1 rounded-full {{ $free < $capacity ? 'bg-amber-400' : 'bg-emerald-500' }}"></span>
                                            </a>
                                        @endif
                                    @endforeach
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
                        <div class="space-y-3">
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
                                        </div>
                                    </div>
                                    <div class="shrink-0 text-left sm:text-right">
                                        <p class="text-lg font-extrabold text-accent">Rp {{ number_format((float) $room->price, 0, ',', '.') }}</p>
                                        <p class="text-xs text-muted">per night · Rp {{ number_format($total, 0, ',', '.') }} total</p>
                                        @if ($fits)
                                            <a href="{{ route('classic.checkout', ['room_id' => $room->id, 'check_in' => $check_in, 'check_out' => $check_out, 'guests' => $guests]) }}"
                                               class="btn-primary mt-2 w-full sm:w-auto">Select room</a>
                                        @else
                                            <button type="button" disabled class="btn-primary mt-2 w-full opacity-50 sm:w-auto">Too many guests</button>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>

                <div class="mt-10 border-t border-line pt-6">
                    <h2 class="text-lg font-bold">Guest reviews</h2>
                    @forelse ($hotel->reviews as $review)
                        <div class="mt-4 rounded-card border border-line bg-white p-4">
                            <div class="flex items-center justify-between gap-3">
                                <div class="flex items-center gap-2">
                                    <img src="{{ $review->user?->avatar_url }}" alt="" class="h-8 w-8 rounded-full object-cover">
                                    <div>
                                        <p class="text-sm font-semibold">{{ $review->user?->name }}</p>
                                        <p class="text-[11px] text-muted">{{ $review->created_at->translatedFormat('j M Y') }}</p>
                                    </div>
                                </div>
                                <div class="flex items-center gap-0.5 text-accent">
                                    @for ($i = 0; $i < $review->rating; $i++)
                                        <x-icon name="star" class="h-3.5 w-3.5 fill-accent text-accent" />
                                    @endfor
                                </div>
                            </div>
                            @if ($review->comment)
                                <p class="mt-2 text-sm text-muted">{{ $review->comment }}</p>
                            @endif
                        </div>
                    @empty
                        <p class="mt-3 text-sm text-muted">No reviews yet. Be the first to stay here.</p>
                    @endforelse
                </div>
            </div>

            <aside class="hidden lg:block">
                <div class="sticky top-4 space-y-4">
                    <div class="rounded-card border border-line bg-white p-5">
                        <p class="text-xs font-semibold uppercase tracking-wide text-muted">Why book here</p>
                        <ul class="mt-3 space-y-3 text-sm">
                            <li class="flex items-start gap-2"><x-icon name="check" class="mt-0.5 h-4 w-4 shrink-0 text-emerald-600" /> Live availability for your dates</li>
                            <li class="flex items-start gap-2"><x-icon name="check" class="mt-0.5 h-4 w-4 shrink-0 text-emerald-600" /> Room held for 60 minutes after booking</li>
                            <li class="flex items-start gap-2"><x-icon name="check" class="mt-0.5 h-4 w-4 shrink-0 text-emerald-600" /> Invoice PDF after payment</li>
                        </ul>
                        <a href="#rooms" class="btn-primary mt-5 w-full">See rooms</a>
                    </div>
                </div>
            </aside>
        </div>
    </div>
@endsection
