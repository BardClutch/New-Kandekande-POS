<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DiskonPromo extends Model
{
    use HasFactory;

    protected $primaryKey = 'id_promo';

    protected $fillable = [
        'id_produk',
        'nama_promo',
        'persentase',
        'berlaku_selamanya',
        'tgl_mulai',
        'tgl_akhir',
    ];

    protected $casts = [
        'berlaku_selamanya' => 'boolean',
        'persentase' => 'float',
    ];

    public function isSemuaProduk(): bool
    {
        return is_null($this->id_produk);
    }

    public function isSelamanya(): bool
    {
        return (bool) $this->berlaku_selamanya || is_null($this->tgl_akhir);
    }

    public function scopeAktifHariIni($query, ?string $today = null)
    {
        $today = $today ?? now()->format('Y-m-d');

        return $query->where(function ($q) use ($today) {
            $q->where('berlaku_selamanya', true)
              ->orWhere(function ($q2) use ($today) {
                  $q2->where(function ($qMulai) use ($today) {
                      $qMulai->whereNull('tgl_mulai')
                             ->orWhereDate('tgl_mulai', '<=', $today);
                  })->where(function ($qAkhir) use ($today) {
                      $qAkhir->whereNull('tgl_akhir')
                            ->orWhereDate('tgl_akhir', '>=', $today);
                  });
              });
        });
    }

    public function produk()
    {
        return $this->belongsTo(Produk::class, 'id_produk', 'id_produk');
    }
}
