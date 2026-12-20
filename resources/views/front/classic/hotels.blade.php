@extends('layouts.front')

@section('title', 'Search hotels (Classic Blade) — NusaStay')

@section('content')
    <div class="border-b border-line bg-surface">
        <div class="mx-auto max-w-[1240px] px-4 py-5 sm:px-6">
            <nav class="flex items-center gap-1.5 text-xs text-muted">
                <a href="{{ route('home') }}" class="hover:text-ink">Home</a>
                <span>/</span>
                <span class="font-semibold text-ink">Hotels (Classic MPA)</span>
            </nav>
            <div class="mt-2 flex flex-wrap items-end justify-between gap-3">
                <div>
                    <h1 class="text-xl font-bold sm:text-2xl">Hotels{{ $city ? ' in '.$city : ' across Indonesia' }}</h1>
                    <p class="mt-1 text-sm text-muted">Compare rooms with full-page Blade rendering.</p>
                </div>
                <div class="flex items-center gap-2 text-xs text-muted">
                    <x-icon name="shield" class="h-4 w-4 text-brand-600" /> Classic Blade comparison mode
                </div>
            </div>
        </div>
    </div>

    <div class="mx-auto max-w-[1240px] px-4 py-6 sm:px-6">
        <form id="classic-filter-form" method="GET" action="{{ route('classic.hotels.index') }}">
            <div class="mb-4 flex items-center justify-between gap-2 rounded-card border border-line bg-white px-3 py-2.5 sm:px-4">
                <div class="min-w-0">
                    <p class="truncate text-sm font-bold">
                        {{ $hotels->total() }} {{ $hotels->total() === 1 ? 'hotel' : 'hotels' }}
                    </p>
                    <p class="truncate text-xs text-muted">{{ \Illuminate\Support\Carbon::parse($check_in)->translatedFormat('j M') }} – {{ \Illuminate\Support\Carbon::parse($check_out)->translatedFormat('j M') }} · {{ $nights }} {{ $nights === 1 ? 'night' : 'nights' }} · {{ $guests }} {{ $guests === 1 ? 'guest' : 'guests' }}</p>
                </div>

                <div class="relative shrink-0">
                    <select name="sort" onchange="this.form.submit()"
                            class="h-10 appearance-none rounded-control border border-line bg-white pl-3 pr-8 text-sm font-semibold text-ink focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-200">
                        <option value="recommended" @selected($sort === 'recommended')>Recommended</option>
                        <option value="price_asc" @selected($sort === 'price_asc')>Price: low to high</option>
                        <option value="price_desc" @selected($sort === 'price_desc')>Price: high to low</option>
                        <option value="rating" @selected($sort === 'rating')>Guest rating</option>
                    </select>
                    <x-icon name="chevron-down" class="pointer-events-none absolute right-2.5 top-1/2 h-4 w-4 -translate-y-1/2 text-muted" />
                </div>
            </div>

            <div class="grid gap-6 lg:grid-cols-[260px_1fr]">
                <aside>
                    <div class="sticky top-20 space-y-5 rounded-card border border-line bg-white p-4">
                        <div>
                            <label class="label">Destination</label>
                            <input type="text" name="city" value="{{ $city }}" list="classic-cities" placeholder="City or hotel name" class="field">
                            <datalist id="classic-cities">
                                @foreach ($cities as $c)
                                    <option value="{{ $c }}"></option>
                                @endforeach
                            </datalist>
                        </div>

                        <div class="grid grid-cols-2 gap-2">
                            <div>
                                <label class="label">Check-in</label>
                                <input name="check_in" type="date" value="{{ $check_in }}" min="{{ now()->toDateString() }}" class="field px-2">
                            </div>
                            <div>
                                <label class="label">Check-out</label>
                                <input name="check_out" type="date" value="{{ $check_out }}" min="{{ now()->addDay()->toDateString() }}" class="field px-2">
                            </div>
                        </div>

                        <div>
                            <label class="label">Guests</label>
                            <select name="guests" class="field">
                                @for ($i = 1; $i <= 6; $i++)
                                    <option value="{{ $i }}" @selected($guests === $i)>{{ $i }} {{ $i === 1 ? 'guest' : 'guests' }}</option>
                                @endfor
                            </select>
                        </div>

                        <div class="border-t border-line pt-4">
                            <label class="label">Price per night</label>
                            <div class="grid grid-cols-2 gap-2">
                                <input name="min_price" type="number" value="{{ $min_price }}" min="0" step="50000" placeholder="Min (IDR)" class="field px-2">
                                <input name="max_price" type="number" value="{{ $max_price }}" min="0" step="50000" placeholder="Max (IDR)" class="field px-2">
                            </div>
                        </div>

                        <div class="border-t border-line pt-4">
                            <label class="label">Star rating</label>
                            <div class="flex flex-wrap gap-1.5">
                                @foreach ([5, 4, 3] as $s)
                                    <button type="submit" name="star" value="{{ $star === $s ? '' : $s }}"
                                            class="rounded-control border px-3 py-1.5 text-xs font-semibold
                                                   {{ $star === $s ? 'border-brand-500 bg-brand-50 text-brand-700' : 'border-line text-muted hover:border-brand-300' }}">
                                        {{ $s }}★
                                    </button>
                                @endforeach
                            </div>
                        </div>

                        <div class="border-t border-line pt-4">
                            <label class="label">Facilities</label>
                            <div class="max-h-40 space-y-1.5 overflow-y-auto">
                                @foreach ($facilities as $item)
                                    <label class="flex cursor-pointer items-center gap-2 text-sm">
                                        <input type="radio" name="facility" value="{{ $item->id }}" @checked($facility === $item->id) onchange="this.form.submit()" class="h-4 w-4 border-line text-brand-500 focus:ring-brand-500">
                                        <span class="text-muted">{{ $item->name }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>

                        <div class="flex gap-2 border-t border-line pt-4">
                            <button type="submit" class="btn-primary flex-1">Apply</button>
                            <a href="{{ route('classic.hotels.index') }}" class="btn-secondary">Reset</a>
                        </div>
                    </div>
                </aside>

                <div class="min-w-0">
                    @if ($hotels->isEmpty())
                        <div class="rounded-card border border-line bg-white p-10 text-center">
                            <p class="text-base font-bold">No hotels match these filters</p>
                            <p class="mt-1 text-sm text-muted">Try different dates, raise the price limit, or clear the filters.</p>
                            <a href="{{ route('classic.hotels.index') }}" class="btn-primary mt-5 inline-flex">Clear filters</a>
                        </div>
                    @else
                        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                            @foreach ($hotels as $hotel)
                                @php($price = $hotel->rooms_min_price ?? 0)
                                @php($rating = round((float) ($hotel->reviews_avg_rating ?? 0), 1))
                                <a href="{{ route('classic.hotels.show', ['hotel' => $hotel->slug, 'check_in' => $check_in, 'check_out' => $check_out, 'guests' => $guests]) }}"
                                   class="group overflow-hidden rounded-card border border-line bg-white transition-shadow hover:shadow-card">
                                    <div class="relative aspect-[16/10] overflow-hidden bg-surface">
                                        <img src="{{ $hotel->image }}" alt="{{ $hotel->name }}" loading="lazy" width="640" height="400"
                                             class="h-full w-full object-cover transition-transform duration-300 group-hover:scale-[1.02]">
                                        @if ($hotel->star_rating)
                                            <span class="absolute left-3 top-3 rounded bg-white/95 px-2 py-1 text-[11px] font-bold text-ink shadow-sm">
                                                {{ $hotel->star_rating }}-star hotel
                                            </span>
                                        @endif
                                    </div>
                                    <div class="p-4">
                                        <div class="flex items-start justify-between gap-3">
                                            <div class="min-w-0">
                                                <p class="text-xs font-medium text-muted">{{ $hotel->city }}</p>
                                                <h3 class="mt-0.5 truncate text-[15px] font-bold text-ink">{{ $hotel->name }}</h3>
                                            </div>
                                            @if ($rating > 0)
                                                <span class="flex shrink-0 items-center gap-1 rounded-control bg-brand-50 px-2 py-1 text-xs font-bold text-brand-700">
                                                    <x-icon name="star" class="h-3.5 w-3.5 fill-brand-500 text-brand-500" /> {{ number_format($rating, 1) }}
                                                </span>
                                            @endif
                                        </div>
                                        <div class="mt-2 flex flex-wrap items-center gap-1.5">
                                            @foreach ($hotel->facilities->take(3) as $f)
                                                <span class="rounded-full bg-surface px-2 py-0.5 text-[11px] font-medium text-muted">{{ $f->name }}</span>
                                            @endforeach
                                        </div>
                                        <div class="mt-4 flex items-end justify-between border-t border-line pt-3">
                                            <div>
                                                <p class="text-[11px] text-muted">Starting from</p>
                                                <p class="text-base font-extrabold text-accent">
                                                    Rp {{ number_format((float) $price, 0, ',', '.') }}
                                                    <span class="text-[11px] font-medium text-muted">/night</span>
                                                </p>
                                            </div>
                                            <span class="text-xs font-semibold text-brand-600 group-hover:text-brand-700">View rooms</span>
                                        </div>
                                    </div>
                                </a>
                            @endforeach
                        </div>
                        <div class="mt-6">{{ $hotels->links() }}</div>
                    @endif
                </div>
            </div>
        </form>
    </div>
@endsection
