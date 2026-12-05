<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Address extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'is_default' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function governorate(): BelongsTo
    {
        return $this->belongsTo(Governorate::class);
    }

    public function getSingleLineAttribute(): string
    {
        return collect([
            $this->street_address,
            $this->building ? __('checkout.building').' '.$this->building : null,
            $this->apartment ? __('checkout.apartment').' '.$this->apartment : null,
            $this->city,
            $this->governorate?->name,
        ])->filter()->implode(', ');
    }}
