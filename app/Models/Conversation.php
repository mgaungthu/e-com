<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Conversation extends Model
{
    protected $fillable = [
        'user_id',
        'status',
        'last_message_at',
        'user_last_read_at',
        'admin_last_read_at',
    ];

    protected $casts = [
        'last_message_at' => 'datetime',
        'user_last_read_at' => 'datetime',
        'admin_last_read_at' => 'datetime',
    ];

    public static function forCustomer(User $customer, bool $customerIsReading = false): self
    {
        return \Illuminate\Support\Facades\DB::transaction(function () use ($customer, $customerIsReading) {
            User::query()->whereKey($customer->id)->lockForUpdate()->firstOrFail();

            return self::query()->orderBy('id')->firstOrCreate(
                ['user_id' => $customer->id],
                ['status' => 'open', 'user_last_read_at' => $customerIsReading ? now() : null],
            );
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class);
    }

    public function latestMessage(): HasOne
    {
        return $this
            ->hasOne(Message::class)
            ->latestOfMany();
    }

    public function stars(): HasMany
    {
        return $this->hasMany(
            ConversationStar::class
        );
    }
}