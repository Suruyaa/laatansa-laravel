<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class QCInspection extends Model
{
    public const RESULT_PASS = 'Lolos QC';
    public const RESULT_REVISE = 'Perlu Perbaikan';

    public $timestamps = false;

    protected $table = 'qc_inspections';

    protected $fillable = [
        'order_id',
        'inspected_by',
        'result',
        'notes',
        'inspected_at',
    ];

    protected $casts = [
        'order_id' => 'integer',
        'inspected_by' => 'integer',
        'inspected_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (QCInspection $inspection) {
            if (is_null($inspection->inspected_at)) {
                $inspection->inspected_at = now();
            }
        });
    }

    public function order()
    {
        return $this->belongsTo(Order::class, 'order_id');
    }

    public function inspector()
    {
        return $this->belongsTo(User::class, 'inspected_by');
    }
}
