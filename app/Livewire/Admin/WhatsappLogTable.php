<?php

namespace App\Livewire\Admin;

use App\Models\WhatsappLog;
use App\Livewire\Concerns\AuthorizesAdmin;
use Livewire\Component;
use Livewire\WithPagination;

class WhatsappLogTable extends Component
{
    use WithPagination;
    use AuthorizesAdmin;

    public string $search = '';
    public string $status = '';

    public function updatedSearch(): void { $this->resetPage(); }
    public function updatedStatus(): void { $this->resetPage(); }

    public function render()
    {
        $logs = WhatsappLog::with(['booking' => fn ($q) => $q->withoutGlobalScope('archived')])
            ->when($this->search, fn ($q) => $q->where(function ($q) {
                $q->where('phone', 'like', "%{$this->search}%")
                    ->orWhereHas('booking', fn ($q) => $q->withoutGlobalScope('archived')->where('booking_code', 'like', "%{$this->search}%"));
            }))
            ->when($this->status, fn ($q) => $q->where('status', $this->status))
            ->latest()
            ->paginate(15);

        return view('livewire.admin.whatsapp-log-table', compact('logs'));
    }
}
