@php
    $stars = fn (int $rating) => str_repeat('★', $rating).str_repeat('☆', 5 - $rating);
@endphp

<div class="space-y-4">
    <div class="flex flex-wrap items-center gap-2">
        <div class="relative">
            <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-muted"><x-icon name="search" class="h-4 w-4" /></span>
            <input wire:model.live.debounce.300ms="search" type="search" placeholder="Search comment, hotel or guest" class="field w-64 pl-9">
        </div>
        <select wire:model.live="visibility" class="field w-40">
            <option value="">All reviews</option>
            <option value="visible">Visible</option>
            <option value="hidden">Hidden</option>
        </select>
    </div>

    <div class="overflow-hidden rounded-card border border-line bg-white">
        <div class="overflow-x-auto">
            <table class="table">
                <thead class="table-head">
                    <tr>
                        <th class="table-th">Guest</th>
                        <th class="table-th">Hotel</th>
                        <th class="table-th">Rating</th>
                        <th class="table-th">Comment</th>
                        <th class="table-th">Visibility</th>
                        <th class="table-th text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="table-body">
                    @forelse ($reviews as $review)
                        <tr class="table-row cursor-pointer" wire:click="openDetail({{ $review->id }})">
                            <td class="table-td">
                                <p class="font-medium">{{ $review->user?->name ?? 'Deleted user' }}</p>
                                <p class="text-xs text-muted">{{ $review->created_at->translatedFormat('j M Y') }}</p>
                            </td>
                            <td class="table-td">{{ $review->hotel?->name ?? '—' }}</td>
                            <td class="table-td"><span class="text-amber-500">{{ $stars($review->rating) }}</span></td>
                            <td class="table-td max-w-[280px]">
                                <p class="truncate text-muted">{{ $review->comment ?: 'No comment' }}</p>
                            </td>
                            <td class="table-td">
                                <span class="badge {{ $review->archived ? 'bg-slate-100 text-slate-600' : 'bg-emerald-50 text-emerald-700' }}">
                                    {{ $review->archived ? 'Hidden' : 'Visible' }}
                                </span>
                            </td>
                            <td class="table-td text-right" wire:click.stop>
                                <button type="button" wire:click="toggleHidden({{ $review->id }})"
                                        class="rounded p-1.5 text-muted hover:bg-surface {{ $review->archived ? 'hover:text-emerald-700' : 'hover:text-red-600' }}"
                                        title="{{ $review->archived ? 'Publish again' : 'Hide from guests' }}">
                                    <x-icon name="{{ $review->archived ? 'eye' : 'eye-off' }}" class="h-4 w-4" />
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="table-td text-center text-muted">No reviews found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-line p-4">{{ $reviews->links() }}</div>
    </div>

    @if ($detail)
        <div class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-ink/40 p-4 sm:items-center">
            <div class="w-full max-w-lg rounded-card bg-white shadow-float">
                <div class="flex items-center justify-between border-b border-line px-5 py-4">
                    <div>
                        <h2 class="text-base font-bold">Review #{{ $detail->id }}</h2>
                        <p class="text-xs text-muted">{{ $detail->created_at->translatedFormat('j M Y H:i') }}</p>
                    </div>
                    <button type="button" wire:click="$set('detailId', null)" class="rounded p-1 text-muted hover:bg-surface"><x-icon name="x" class="h-5 w-5" /></button>
                </div>
                <div class="space-y-4 p-5 text-sm">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="rounded-control bg-surface p-3">
                            <p class="text-[11px] font-semibold uppercase tracking-wide text-muted">Guest</p>
                            <p class="mt-1 font-semibold">{{ $detail->user?->name ?? 'Deleted user' }}</p>
                            <p class="text-xs text-muted">{{ $detail->user?->email }}</p>
                        </div>
                        <div class="rounded-control bg-surface p-3">
                            <p class="text-[11px] font-semibold uppercase tracking-wide text-muted">Hotel</p>
                            <p class="mt-1 font-semibold">{{ $detail->hotel?->name ?? '—' }}</p>
                            <p class="text-xs text-muted">Booking {{ $detail->booking?->booking_code }}</p>
                        </div>
                    </div>
                    <div>
                        <p class="text-[11px] font-semibold uppercase tracking-wide text-muted">Rating</p>
                        <p class="mt-1 text-lg text-amber-500">{{ $stars($detail->rating) }} <span class="text-sm font-semibold text-ink">{{ $detail->rating }}/5</span></p>
                    </div>
                    <div>
                        <p class="text-[11px] font-semibold uppercase tracking-wide text-muted">Comment</p>
                        <p class="mt-1 leading-relaxed">{{ $detail->comment ?: 'No comment.' }}</p>
                    </div>
                </div>
                <div class="flex justify-end gap-2 border-t border-line px-5 py-4">
                    <button type="button" wire:click="$set('detailId', null)" class="btn-ghost border border-line">Close</button>
                    <button type="button" wire:click="toggleHidden({{ $detail->id }})" class="btn-primary">
                        {{ $detail->archived ? 'Publish again' : 'Hide from guests' }}
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>
