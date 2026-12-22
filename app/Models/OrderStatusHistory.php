<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderStatusHistory extends Model
{
    public $timestamps = false;

    protected $table = 'order_status_history';

    protected $fillable = [
        'order_id',
        'changed_by',
        'old_status',
        'new_status',
        'note',
        'created_at',
    ];

    protected $casts = [
        'order_id' => 'integer',
        'changed_by' => 'integer',
        'created_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (OrderStatusHistory $history) {
            if (is_null($history->created_at)) {
                $history->created_at = now();
            }
        });
    }

    public function order()
    {
        return $this->belongsTo(Order::class, 'order_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'changed_by');
    }

    public function getCreatedAtWibAttribute()
    {
        if (! $this->created_at) {
            return null;
        }

        return $this->created_at->copy()->setTimezone('Asia/Jakarta');
    }
}
