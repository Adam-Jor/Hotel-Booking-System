@php
    $badge = fn (string $status) => match ($status) {
        'sent' => 'bg-emerald-50 text-emerald-700',
        'failed' => 'bg-red-50 text-red-700',
        default => 'bg-amber-50 text-amber-700',
    };
@endphp

<div class="space-y-4">
    <div class="flex flex-wrap items-center gap-2">
        <div class="relative">
            <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-muted"><x-icon name="search" class="h-4 w-4" /></span>
            <input wire:model.live.debounce.300ms="search" type="search" placeholder="Search phone or booking code" class="field w-64 pl-9">
        </div>
        <select wire:model.live="status" class="field w-40">
            <option value="">All status</option>
            @foreach (['sent', 'failed', 'queued'] as $item)
                <option value="{{ $item }}">{{ ucfirst($item) }}</option>
            @endforeach
        </select>
    </div>

    <div class="overflow-hidden rounded-card border border-line bg-white">
        <div class="overflow-x-auto">
            <table class="table">
                <thead class="table-head">
                    <tr>
                        <th class="table-th">Sent</th>
                        <th class="table-th">Booking</th>
                        <th class="table-th">Phone</th>
                        <th class="table-th">Message</th>
                        <th class="table-th">Status</th>
                    </tr>
                </thead>
                <tbody class="table-body">
                    @forelse ($logs as $log)
                        <tr class="table-row">
                            <td class="table-td whitespace-nowrap text-muted">{{ $log->created_at->translatedFormat('j M Y H:i') }}</td>
                            <td class="table-td whitespace-nowrap">
                                @if ($log->booking)
                                    <span class="font-medium">{{ $log->booking->booking_code }}</span>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td class="table-td whitespace-nowrap">{{ $log->phone }}</td>
                            <td class="table-td max-w-[420px]">
                                <p class="line-clamp-2 text-muted" title="{{ $log->message }}">{{ $log->message }}</p>
                                @if ($log->response)
                                    <p class="mt-1 truncate text-[11px] text-muted" title="{{ $log->response }}">Response: {{ $log->response }}</p>
                                @endif
                            </td>
                            <td class="table-td">
                                <span class="badge {{ $badge($log->status) }}">{{ ucfirst($log->status) }}</span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="table-td text-center text-muted">No WhatsApp messages logged yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-line p-4">{{ $logs->links() }}</div>
    </div>
</div>
