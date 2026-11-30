<?php

namespace App\Portals\Customer\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CatalogItemResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $isModel = ! is_array($this->resource);

        $id = $isModel
            ? ($this->resource->id_produk ?? $this->resource->id ?? 1)
            : ($this->resource['id_produk'] ?? $this->resource['id'] ?? 1);

        $name = $isModel
            ? ($this->resource->nama_produk ?? $this->resource->name ?? 'Gear Kamera')
            : ($this->resource['nama_produk'] ?? $this->resource['name'] ?? 'Gear Kamera');

        $tenantName = $isModel
            ? ($this->resource->tenant?->nama_toko ?? $this->resource->tenant_name ?? 'Mitra Resmi')
            : ($this->resource['tenant_name'] ?? 'Mitra Resmi');

        $categoryName = $isModel
            ? ($this->resource->category?->nama_kategori ?? $this->resource->category_name ?? 'Kamera')
            : ($this->resource['category_name'] ?? 'Kamera');

        $price = $isModel
            ? (float) ($this->resource->lowest_duration_price ?? 0)
            : (float) ($this->resource['lowest_duration_price'] ?? 0);

        $priceUnit = $isModel
            ? ($this->resource->price_unit ?? 'durasi')
            : ($this->resource['price_unit'] ?? 'durasi');

        $formattedPrice = $isModel
            ? ($this->resource->formatted_price ?? ('Rp '.number_format($price, 0, ',', '.').' / '.$priceUnit))
            : ($this->resource['formatted_price'] ?? ('Rp '.number_format($price, 0, ',', '.').' / '.$priceUnit));

        $image = $isModel
            ? ($this->resource->primary_image ?? $this->resource->thumbnail_url ?? '/images/gear/placeholder.jpg')
            : ($this->resource['image'] ?? $this->resource['thumbnail_url'] ?? '/images/gear/placeholder.jpg');

        $rating = $isModel
            ? (float) ($this->resource->avg_rating ?? $this->resource->reviews_avg_rating_nilai ?? 0.0)
            : (float) ($this->resource['rating'] ?? 0.0);

        $reviews = $isModel
            ? (int) ($this->resource->reviews_count ?? 0)
            : (int) ($this->resource['review_count'] ?? $this->resource['reviews'] ?? 0);

        $bookingCount = $isModel
            ? (int) ($this->resource->pemesanans_count ?? 0)
            : (int) ($this->resource['booking_count'] ?? 0);

        $stock = $isModel
            ? (int) ($this->resource->total_stock_unit ?? 0)
            : (int) ($this->resource['total_stock_unit'] ?? $this->resource['stock'] ?? 0);

        $isAvailable = $isModel && method_exists($this->resource, 'isAvailable')
            ? $this->resource->isAvailable()
            : ($stock > 0);

        $availableStock = $isModel && method_exists($this->resource, 'getAvailableStock')
            ? $this->resource->getAvailableStock()
            : ($isAvailable ? $stock : 0);

        return [
            'id' => $id,
            'name' => $name,
            'image' => $image,
            'tenant_name' => $tenantName,
            'category_name' => $categoryName,
            'price' => $price,
            'price_unit' => $priceUnit,
            'formatted_price' => $formattedPrice,
            'rating' => number_format($rating, 1, '.', ''),
            'review_count' => $reviews,
            'booking_count' => $bookingCount,
            'rating_text' => $reviews > 0
                ? number_format($rating, 1, '.', '')." ({$reviews} ulasan)"
                : 'Belum ada ulasan',
            'stock' => $availableStock,
            'is_available' => $isAvailable,
            'status_label' => $isAvailable ? 'Tersedia' : 'Tidak Tersedia',
            'status_style' => $isAvailable
                ? ['bg' => '#dcfce7', 'text' => '#16a34a', 'label' => 'Tersedia']
                : ['bg' => '#ffdad6', 'text' => '#ba1a1a', 'label' => 'Tidak Tersedia'],
        ];
    }
}
