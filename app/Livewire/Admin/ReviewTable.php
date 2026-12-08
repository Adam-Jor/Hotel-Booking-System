<?php

namespace App\Livewire\Admin;

use App\Models\Review;
use App\Livewire\Concerns\AuthorizesAdmin;
use Livewire\Component;
use Livewire\WithPagination;

class ReviewTable extends Component
{
    use WithPagination;
    use AuthorizesAdmin;

    public string $search = '';
    public string $visibility = '';
    public ?int $detailId = null;

    public function updatedSearch(): void { $this->resetPage(); }
    public function updatedVisibility(): void { $this->resetPage(); }

    public function openDetail(int $id): void
    {
        $this->detailId = $id;
    }

    /**
     * Toggle moderation flag. "archived" hides a review from the public hotel page.
     */
    public function toggleHidden(int $id): void
    {
        $review = Review::withArchived()->findOrFail($id);
        $review->update(['archived' => ! $review->archived]);

        $this->dispatch('toast', message: $review->archived ? 'Review hidden from guests.' : 'Review published again.');
    }

    public function render()
    {
        $reviews = Review::withArchived()
            ->with(['hotel', 'user', 'booking'])
            ->when($this->search, fn ($q) => $q->where(function ($q) {
                $q->where('comment', 'like', "%{$this->search}%")
                    ->orWhereHas('hotel', fn ($q) => $q->where('name', 'like', "%{$this->search}%"))
                    ->orWhereHas('user', fn ($q) => $q->where('name', 'like', "%{$this->search}%"));
            }))
            ->when($this->visibility === 'visible', fn ($q) => $q->where('archived', 0))
            ->when($this->visibility === 'hidden', fn ($q) => $q->where('archived', 1))
            ->latest()
            ->paginate(10);

        return view('livewire.admin.review-table', [
            'reviews' => $reviews,
            'detail' => $this->detailId ? Review::withArchived()->with(['hotel', 'user', 'booking'])->find($this->detailId) : null,
        ]);
    }
}
