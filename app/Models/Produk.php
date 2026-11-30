<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class Produk extends Model
{
    protected $table = 'produks';

    protected $primaryKey = 'id_produk';

    protected $guarded = ['id_produk'];

    protected $appends = ['primary_image'];

    protected static function booted(): void
    {
        static::saving(function (Produk $produk) {
            $val = $produk->attributes['total_stock_unit'] ?? $produk->attributes['total_stok_unit'] ?? 1;
            if (\Illuminate\Support\Facades\Schema::hasColumn('produks', 'total_stok_unit')) {
                $produk->attributes['total_stok_unit'] = $val;
            }
            if (\Illuminate\Support\Facades\Schema::hasColumn('produks', 'total_stock_unit')) {
                $produk->attributes['total_stock_unit'] = $val;
            }
        });
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class, 'id_tenant', 'id_tenant');
    }

    public function kategori(): BelongsTo
    {
        return $this->belongsTo(KategoriProduk::class, 'id_kategori', 'id_kategori');
    }

    public function galeri(): HasMany
    {
        return $this->hasMany(GaleriFotoProduk::class, 'id_produk', 'id_produk');
    }

    public function durasi(): HasMany
    {
        return $this->hasMany(DurasiProduk::class, 'id_produk', 'id_produk');
    }

    public function pemesanans(): HasMany
    {
        return $this->hasMany(DetailPemesananTenant::class, 'id_produk', 'id_produk');
    }

    public function reviews(): HasManyThrough
    {
        return $this->hasManyThrough(
            ReviewUlasanTenant::class,
            DetailPemesananTenant::class,
            'id_produk',
            'id_pemesanan',
            'id_produk',
            'id_pemesanan'
        );
    }

    public function getHargaMulaiAttribute(): float
    {
        if ($this->relationLoaded('durasi')) {
            return (float) ($this->durasi->min('harga') ?? 0);
        }

        return (float) $this->durasi()->min('harga');
    }

    public function getFormattedRatingAttribute(): string
    {
        $average = $this->attributes['avg_rating']
            ?? $this->attributes['reviews_avg_rating_nilai']
            ?? null;

        if ($average === null && $this->relationLoaded('reviews')) {
            $average = $this->reviews->avg('rating_nilai');
        }

        return number_format((float) ($average ?? 0), 1, '.', '');
    }

    public function getReviewCountTextAttribute(): string
    {
        $count = (int) ($this->reviews_count
            ?? ($this->relationLoaded('reviews') ? $this->reviews->count() : 0));

        return $count > 0 ? "{$count} ulasan" : 'Belum ada ulasan';
    }

    public function getBookingCountAttribute(): int
    {
        return (int) ($this->pemesanans_count ?? 0);
    }

    public function getPrimaryImageAttribute(): string
    {
        $foto = $this->galeri->first()?->url_foto_produk;

        if (! $foto) {
            return 'https://images.unsplash.com/photo-1516035069371-29a1b244cc32?auto=format&fit=crop&w=800&q=80';
        }

        if (str_starts_with($foto, 'http://') || str_starts_with($foto, 'https://')) {
            return $foto;
        }

        return asset('storage/'.ltrim($foto, '/'));
    }

    public function getTotalStokUnitAttribute(): int
    {
        return (int) ($this->attributes['total_stok_unit'] ?? $this->attributes['total_stock_unit'] ?? 0);
    }

    public function getTotalStockUnitAttribute(): int
    {
        return (int) ($this->attributes['total_stock_unit'] ?? $this->attributes['total_stok_unit'] ?? 0);
    }

    /**
     * Hitung sisa unit yang tersedia secara aktual dan dinamis (SRS UC-11).
     * Unit HANYA dianggap tidak tersedia jika sedang dalam rental aktif,
     * soft-hold aktif yang belum kedaluwarsa, maintenance, atau toko libur.
     */
    public function getAvailableStock(?Carbon $startDate = null, ?Carbon $endDate = null): int
    {
        $totalStock = (int) ($this->attributes['total_stock_unit'] ?? $this->attributes['total_stok_unit'] ?? 0);
        if ($totalStock <= 0) {
            return 0;
        }

        // Cek mode libur tenant
        if ($this->relationLoaded('tenant')) {
            if ($this->tenant?->mode_libur) {
                return 0;
            }
        } elseif ($this->tenant()->where('mode_libur', true)->exists()) {
            return 0;
        }

        // Cek status fisik unit jika ada kolom status atau status_ketersediaan
        $statusFisik = strtolower((string) ($this->attributes['status'] ?? $this->attributes['status_ketersediaan'] ?? ''));
        if (in_array($statusFisik, ['maintenance', 'perbaikan', 'rusak'], true)) {
            return 0;
        }

        if (! Schema::hasTable('detail_pemesanan_tenants')) {
            return $totalStock;
        }

        $now = Carbon::now();
        $start = $startDate ? $startDate->copy() : $now->copy();
        $end = $endDate ? $endDate->copy() : $start->copy()->addDay();

        // Status pesanan yang dianggap AKTIF memblokir jadwal unit (SRS UC-11)
        $activeStatuses = [
            'pending_payment', 'menunggu pembayaran', 'menunggu_pembayaran',
            'confirmed', 'terkonfirmasi', 'booking aktif', 'booking_aktif', 'active',
            'ready_for_pickup', 'siap diambil', 'siap_diambil', 'menunggu_serah_terima',
            'shipped', 'dikirim',
            'in_use', 'sedang disewa', 'sedang_disewa', 'disewa',
            'terlambat', 'overdue',
        ];

        // Status pesanan yang SUDAH SELESAI dan TIDAK LAGI memblokir unit
        $completedStatuses = [
            'selesai', 'completed', 'returned', 'dikembalikan',
            'cancelled', 'dibatalkan', 'batal', 'expired', 'kadaluarsa',
        ];

        $activeBookingCount = DetailPemesananTenant::query()
            ->where('id_produk', $this->id_produk)
            ->where(function ($q) use ($start, $end) {
                // Rentang tanggal tumpang tindih
                $q->where('waktu_ambil_booking', '<', $end)
                  ->where('waktu_kembali_booking', '>', $start);
            })
            ->where(function ($q) use ($activeStatuses, $now) {
                $q->where(function ($sub) use ($activeStatuses) {
                    foreach ($activeStatuses as $st) {
                        $sub->orWhereRaw('LOWER(status_sewa) = ?', [strtolower($st)]);
                    }
                });

                // Soft-hold 15 menit: status menunggu pembayaran hanya memblokir jika belum kedaluwarsa
                $q->where(function ($sub) use ($now) {
                    $sub->whereNotIn(DB::raw('LOWER(status_sewa)'), ['menunggu pembayaran', 'menunggu_pembayaran', 'pending_payment'])
                        ->orWhere('created_at', '>=', $now->copy()->subMinutes(15));
                });
            })
            ->whereNotIn(DB::raw('LOWER(status_sewa)'), $completedStatuses)
            ->count();

        return max(0, $totalStock - $activeBookingCount);
    }

    /**
     * Periksa apakah produk tersedia untuk disewa pada rentang tanggal tertentu (SRS UC-11).
     */
    public function isAvailable(?Carbon $startDate = null, ?Carbon $endDate = null): bool
    {
        return $this->getAvailableStock($startDate, $endDate) > 0;
    }

    /**
     * Scope untuk produk yang memiliki ketersediaan unit.
     */
    public function scopeAvailable(Builder $query): Builder
    {
        return $query->where(function ($q) {
            $col = Schema::hasColumn('produks', 'total_stock_unit') ? 'total_stock_unit' : 'total_stok_unit';
            $q->where($col, '>', 0);
        });
    }
}
