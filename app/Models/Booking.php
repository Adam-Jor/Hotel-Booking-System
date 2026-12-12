<?php

namespace App\Models;

use App\Models\Concerns\Archivable;
use Illuminate\Database\Eloquent\Model;

class Booking extends Model
{
    use Archivable;

    protected $table = 'tbl_bookings';

    protected $fillable = [
        'booking_code', 'id_user', 'id_room', 'customer_name', 'guest_count',
        'check_in_date', 'check_out_date', 'total_nights', 'total_price',
        'status', 'notes', 'price_per_night', 'expires_at', 'cancelled_at',
        'cancel_reason', 'archived',
    ];

    protected $casts = [
        'check_in_date' => 'date',
        'check_out_date' => 'date',
        'expires_at' => 'datetime',
        'cancelled_at' => 'datetime',
        'archived' => 'boolean',
        'total_price' => 'decimal:0',
        'price_per_night' => 'decimal:0',
    ];

    public function setCheckInDateAttribute($value): void
    {
        $this->attributes['check_in_date'] = $value ? \Illuminate\Support\Carbon::parse($value)->toDateString() : null;
    }

    public function setCheckOutDateAttribute($value): void
    {
        $this->attributes['check_out_date'] = $value ? \Illuminate\Support\Carbon::parse($value)->toDateString() : null;
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'id_user')->withoutGlobalScope('archived');
    }

    public function room()
    {
        return $this->belongsTo(Room::class, 'id_room')->withoutGlobalScope('archived');
    }

    public function payments()
    {
        return $this->hasMany(Payment::class, 'id_booking');
    }

    public function review()
    {
        return $this->hasOne(Review::class, 'id_booking');
    }

    public function latestPayment()
    {
        return $this->hasOne(Payment::class, 'id_booking')->latestOfMany();
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    public function isExpired(): bool
    {
        return $this->isPending() && $this->expires_at && $this->expires_at->isPast();
    }

    public function getStatusColorAttribute(): string
    {
        return match ($this->status) {
            'paid' => 'green',
            'pending' => 'amber',
            'completed' => 'blue',
            'cancelled' => 'red',
            default => 'slate',
        };
    }

    public function getStatusLabelAttribute(): string
    {
        return ucfirst($this->status);
    }

    /**
     * Derived status timeline: created -> payment -> stay -> closed.
     *
     * @return array<int, array{label: string, at: ?\Illuminate\Support\Carbon, done: bool, note: ?string}>
     */
    public function getTimelineAttribute(): array
    {
        $paid = $this->payments->firstWhere('status', 'paid');

        return [
            [
                'label' => 'Booking created',
                'at' => $this->created_at,
                'done' => true,
                'note' => $this->expires_at && $this->status === 'pending' ? 'Pay before '.$this->expires_at->translatedFormat('j M Y H:i').' WIB' : null,
            ],
            [
                'label' => 'Payment verified',
                'at' => $paid?->verified_at,
                'done' => $paid !== null,
                'note' => $paid?->method_label,
            ],
            [
                'label' => 'Stay completed',
                'at' => $this->status === 'completed' ? $this->check_out_date->endOfDay() : null,
                'done' => $this->status === 'completed',
                'note' => 'Check-out '.$this->check_out_date->translatedFormat('j M Y'),
            ],
            $this->status === 'cancelled'
                ? [
                    'label' => 'Booking cancelled',
                    'at' => $this->cancelled_at,
                    'done' => true,
                    'note' => $this->cancel_reason ? ucfirst(str_replace('_', ' ', $this->cancel_reason)) : null,
                ]
                : [
                    'label' => 'Booking cancelled',
                    'at' => null,
                    'done' => false,
                    'note' => null,
                ],
        ];
    }
}
