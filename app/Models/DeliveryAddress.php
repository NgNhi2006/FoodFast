<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class DeliveryAddress extends Model
{
    protected $fillable = ['recipient', 'phone', 'detail', 'area', 'label', 'latitude', 'longitude'];
    protected $casts = ['is_default' => 'boolean'];

    public function scopeForAccount(Builder $query, string $id): Builder
    {
        return $query->where('account_id', $id)->orderByDesc('is_default')->orderByDesc('id');
    }

    public function getFullAddressAttribute(): string
    {
        return $this->detail.($this->area ? ', '.$this->area : '');
    }

    // Call with the owner locked in a transaction, including for legacy profile forms.
    public static function selectDefault(Account $owner, ?self $selected): void
    {
        static::where('account_id', $owner->getKey())->when($selected?->id, fn ($q, $id) => $q->where('id', '<>', $id))
            ->where('is_default', true)->update(['is_default' => false]);
        if ($selected) {
            $selected->is_default = true;
            $selected->save();
        }
        $owner->default_address = $selected?->full_address;
        $owner->save();
    }

    public static function syncLegacyDefault(Account $owner, ?string $text): void
    {
        $book = static::forAccount($owner->getKey());
        if (!$book->exists() && $text) {
            $address = new static(['recipient' => $owner->hoten, 'phone' => $owner->phone, 'detail' => $text]);
            $address->account_id = $owner->getKey();
            static::selectDefault($owner, $address);
        } elseif (!$book->exists()) {
            static::selectDefault($owner, null);
        }
    }
}
