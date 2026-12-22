<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    public const STATUS_MENUNGGU_PRODUKSI = 'Menunggu Produksi';
    public const STATUS_SEDANG_DIPRODUKSI = 'Sedang Diproduksi';
    public const STATUS_MENUNGGU_QC = 'Menunggu QC';
    public const STATUS_SEDANG_DIPERIKSA_QC = 'Sedang Diperiksa QC';
    public const STATUS_PERLU_PERBAIKAN = 'Perlu Perbaikan';
    public const STATUS_SELESAI = 'Selesai';

    public const ALL_STATUSES = [
        self::STATUS_MENUNGGU_PRODUKSI,
        self::STATUS_SEDANG_DIPRODUKSI,
        self::STATUS_MENUNGGU_QC,
        self::STATUS_SEDANG_DIPERIKSA_QC,
        self::STATUS_PERLU_PERBAIKAN,
        self::STATUS_SELESAI,
    ];

    public const PRODUCT_SPANDUK = 'spanduk';
    public const PRODUCT_STIKER = 'stiker';
    public const PRODUCT_A3 = 'a3';
    public const PRODUCT_CUSTOM_SENTINEL = '__custom__';
    public const PRODUCT_CUSTOM_LABEL = 'Custom';

    public const PRODUCT_CHOICES = [
        self::PRODUCT_SPANDUK => 'Spanduk / Banner',
        self::PRODUCT_STIKER => 'Stiker Meteran',
        self::PRODUCT_A3 => 'Cetak A3+',
    ];

    public const PREDEFINED_PRODUCTS = [
        self::PRODUCT_SPANDUK,
        self::PRODUCT_STIKER,
        self::PRODUCT_A3,
    ];

    protected $fillable = [
        'order_code',
        'queue_number',
        'public_token',
        'customer_name',
        'customer_phone',
        'product_type',
        'specifications',
        'quantity',
        'notes',
        'status',
        'created_by',
        'created_at',
        'production_started_at',
        'updated_at',
    ];

    protected $casts = [
        'quantity' => 'integer',
        'created_by' => 'integer',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'production_started_at' => 'datetime',
    ];

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function statusHistory()
    {
        return $this->hasMany(OrderStatusHistory::class, 'order_id')
            ->orderByDesc('created_at')
            ->orderByDesc('id');
    }

    public function qcInspections()
    {
        return $this->hasMany(QCInspection::class, 'order_id')
            ->orderByDesc('inspected_at')
            ->orderByDesc('id');
    }

    public function getIsEditableAttribute(): bool
    {
        return $this->status === self::STATUS_MENUNGGU_PRODUKSI
            && $this->production_started_at === null;
    }

    public function getIsPredefinedProductAttribute(): bool
    {
        return in_array($this->product_type, self::PREDEFINED_PRODUCTS, true);
    }

    public function getIsCustomProductAttribute(): bool
    {
        return ! $this->is_predefined_product;
    }

    public function getProductTypeLabelAttribute(): string
    {
        return self::PRODUCT_CHOICES[$this->product_type] ?? (string) $this->product_type;
    }

    public function getProductionHandlerAttribute(): ?User
    {
        foreach ($this->statusHistory as $entry) {
            if ($entry->new_status === self::STATUS_SEDANG_DIPRODUKSI && $entry->user) {
                return $entry->user;
            }
        }

        return null;
    }

    public function getStatusBadgeClassAttribute(): string
    {
        $mapping = [
            self::STATUS_MENUNGGU_PRODUKSI => 'badge-status-menunggu-produksi',
            self::STATUS_SEDANG_DIPRODUKSI => 'badge-status-sedang-diproduksi',
            self::STATUS_MENUNGGU_QC => 'badge-status-menunggu-qc',
            self::STATUS_SEDANG_DIPERIKSA_QC => 'badge-status-sedang-diperiksa-qc',
            self::STATUS_PERLU_PERBAIKAN => 'badge-status-perlu-perbaikan',
            self::STATUS_SELESAI => 'badge-status-selesai',
        ];

        return $mapping[$this->status] ?? 'badge-secondary';
    }

    public function getQrFilenameAttribute(): string
    {
        return $this->public_token.'.png';
    }

    public function getCreatedAtWibAttribute()
    {
        if (! $this->created_at) {
            return null;
        }

        return $this->created_at->copy()->setTimezone('Asia/Jakarta');
    }
}
