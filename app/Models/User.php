<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Hash;

class User extends Authenticatable
{
    use Notifiable;

    public $timestamps = false;

    protected $fillable = [
        'name',
        'username',
        'password_hash',
        'role',
        'product_type',
        'is_active',
        'is_deleted',
        'created_at',
    ];

    protected $hidden = [
        'password_hash',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'is_deleted' => 'boolean',
        'created_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (User $user) {
            if (is_null($user->created_at)) {
                $user->created_at = now();
            }
        });
    }

    public function setPassword(string $password): void
    {
        $this->password_hash = Hash::make($password);
    }

    public function checkPassword(string $password): bool
    {
        return Hash::check($password, $this->password_hash);
    }

    public function getAuthPassword()
    {
        return $this->password_hash;
    }

    public function getRoleLabelAttribute(): string
    {
        $labels = [
            'admin' => 'Administrator',
            'online' => 'Tim Online',
            'qc' => 'Operator QC',
            'operator' => 'Operator '.$this->product_type_label,
            'custom' => 'Karyawan Custom',
        ];

        return $labels[$this->role] ?? ucwords(str_replace('_', ' ', (string) $this->role));
    }

    public function getIsCustomRoleAttribute(): bool
    {
        return $this->role === 'custom';
    }

    public function getProductTypeLabelAttribute(): string
    {
        $labels = [
            'spanduk' => 'Spanduk / Banner',
            'stiker' => 'Stiker Meteran',
            'a3' => 'Cetak A3+',
        ];

        return $labels[$this->product_type] ?? ($this->product_type ?: '-');
    }

    public function createdOrders()
    {
        return $this->hasMany(Order::class, 'created_by');
    }

    public function statusChanges()
    {
        return $this->hasMany(OrderStatusHistory::class, 'changed_by');
    }

    public function inspections()
    {
        return $this->hasMany(QCInspection::class, 'inspected_by');
    }
}
