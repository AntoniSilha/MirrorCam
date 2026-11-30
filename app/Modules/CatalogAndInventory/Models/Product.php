<?php

namespace App\Modules\CatalogAndInventory\Models;

use App\Models\DetailPemesananTenant;
use App\Models\DurasiProduk;
use App\Models\GaleriFotoProduk;
use App\Models\ReviewUlasanTenant;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * @property int $id_produk
 * @property int $id_tenant
 * @property int $id_kategori
 * @property string $nama_produk
 * @property string|null $color_produk
 * @property string $deskripsi_lengkap
 * @property float|null $lowest_duration_price
 * @property int $total_stock_unit
 * @property string|null $thumbnail_url
 * @property float|null $rating
 * @property int|null $review_count
 * @property-read Tenant|null $tenant
 * @property-read Category|null $category
 * @property-read string $formatted_price
 * @property-read string $primary_image
 */
class Product extends Model
{
    protected $table = 'produks';

    protected $primaryKey = 'id_produk';

    protected $fillable = [
        'id_tenant',
        'id_kategori',
        'nama_produk',
        'color_produk',
        'deskripsi_lengkap',
        'total_stock_unit',
        'thumbnail_url',
        'rating',
        'review_count',
    ];

    protected $casts = [
        'total_stock_unit' => 'integer',
        'rating' => 'float',
        'review_count' => 'integer',
    ];

    /**
     * Tenant relation
     *
     * @return BelongsTo<Tenant, $this>
     */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class, 'id_tenant', 'id_tenant');
    }

    /**
     * Category relation
     *
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'id_kategori', 'id_kategori');
    }

    /**
     * Photo gallery relation
     *
     * @return HasMany<GaleriFotoProduk, $this>
     */
    public function gallery(): HasMany
    {
        return $this->hasMany(GaleriFotoProduk::class, 'id_produk', 'id_produk');
    }

    public function durations(): HasMany
    {
        return $this->hasMany(DurasiProduk::class, 'id_produk', 'id_produk');
    }

    /**
     * Bookings that include this product.
     *
     * @return HasMany<DetailPemesananTenant, $this>
     */
    public function pemesanans(): HasMany
    {
        return $this->hasMany(DetailPemesananTenant::class, 'id_produk', 'id_produk');
    }

    /**
     * Reviews submitted for bookings of this product.
     *
     * @return HasManyThrough<ReviewUlasanTenant, DetailPemesananTenant, $this>
     */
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

    /**
     * Scope for products with stock
     *
     * @param  Builder<Product>  $query
     * @return Builder<Product>
     */
    public function scopeAvailable(Builder $query): Builder
    {
        return $query->where('total_stock_unit', '>', 0);
    }

    /**
     * Hitung sisa unit yang tersedia secara aktual dan dinamis (SRS UC-11).
     * Unit HANYA dianggap tidak tersedia jika sedang dalam rental aktif,
     * soft-hold aktif yang belum kedaluwarsa, maintenance, atau toko libur.
     */
    public function getAvailableStock(?Carbon $startDate = null, ?Carbon $endDate = null): int
    {
        $totalStock = (int) ($this->attributes['total_stock_unit'] ?? 0);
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
     * Formatted rental price (e.g. "Rp 550.000 / hari")
     */
    public function getFormattedPriceAttribute(): string
    {
        $price = $this->lowest_duration_price ?? $this->durations()->min('harga') ?? ($this->harga_sewa ?? 0);

        return 'Mulai Rp '.number_format((float) $price, 0, ',', '.');
    }

    /**
     * Primary image URL
     */
    public function getPrimaryImageAttribute(): string
    {
        if (! empty($this->thumbnail_url)) {
            return $this->thumbnail_url;
        }

        if ($this->relationLoaded('gallery') && $this->gallery->isNotEmpty()) {
            return $this->gallery->first()->url_foto_produk;
        }

        return '/images/gear/placeholder.jpg';
    }

    /**
     * Formatted rating string (e.g. "4.9")
     */
    public function getRatingDisplayAttribute(): string
    {
        $average = $this->attributes['avg_rating']
            ?? $this->attributes['reviews_avg_rating_nilai']
            ?? null;

        if ($average === null && $this->relationLoaded('reviews')) {
            $average = $this->reviews->avg('rating_nilai');
        }

        return number_format((float) ($average ?? 0), 1, '.', '');
    }

    /**
     * Review count display
     */
    public function getReviewCountDisplayAttribute(): int
    {
        return (int) ($this->reviews_count
            ?? ($this->relationLoaded('reviews') ? $this->reviews->count() : 0));
    }

    /**
     * Booking count display
     */
    public function getBookingCountDisplayAttribute(): int
    {
        return (int) ($this->pemesanans_count ?? 0);
    }
}
