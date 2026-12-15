<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Position extends Model
{
    protected $fillable = [
        'code',
        'name',
        'level',
        'description',
        'status',
    ];

    protected $appends = ['display_name'];

    /**
     * Nama tampilan dengan level (jika ada)
     */
    public function getDisplayNameAttribute(): string
    {
        if ($this->level) {
            return $this->name . ' Level ' . $this->level;
        }
        return $this->name;
    }

    /**
     * Data baju hanya untuk jabatan pengawas ke atas.
     */
    public function isBajuEligible(): bool
    {
        $name = strtolower(trim((string) $this->name));
        $name = preg_replace('/\s+/', ' ', $name);

        return preg_match('/\bpengawas\b/', $name)
            || preg_match('/\bsupervisor\b/', $name)
            || preg_match('/\bkabag\b/', $name) || str_contains($name, 'kepala bagian')
            || str_contains($name, 'assisten manager') || str_contains($name, 'asisten manager') || str_contains($name, 'assistant manager')
            || preg_match('/\bmanager\b/', $name);
    }

    /**
     * Relasi ke Employees (Karyawans)
     */
    public function employees(): HasMany
    {
        return $this->hasMany(Karyawans::class, 'position_id');
    }
}
