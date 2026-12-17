<?php

namespace Database\Seeders;

use App\Models\AccountGoogle;
use App\Models\DetailOperasionalTenant;
use App\Models\DetailPemesananTenant;
use App\Models\DurasiProduk;
use App\Models\GaleriFotoProduk;
use App\Models\KategoriProduk;
use App\Models\KomisiPlatform;
use App\Models\Produk;
use App\Models\RekeningSettlementTenant;
use App\Models\ReviewUlasanTenant;
use App\Models\Tenant;
use App\Models\User;
use App\Models\VerifikasiKtp;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

class DemoAccountSeeder extends Seeder
{
    /**
     * Seed akun demo fresh (1 akun per role) beserta isi datanya.
     * Aman dijalankan berulang (updateOrCreate), tidak menyentuh akun asli.
     */
    public function run(): void
    {
        $demoAccountIds = config('mirrorcam.demo_accounts');

        $accounts = [
            'user' => [
                'id_user_google' => $demoAccountIds['user'],
                'role' => 'user',
                'nama_lengkap_ktp' => 'Budi Santoso',
                'nik_ktp' => '3201010101900001',
                'no_whatsapp' => '081211110001',
                'foto_ktp' => 'ktp/demo-penyewa-ktp.png',
                'email' => 'penyewa@mirrorcam.test',
            ],
            'mitra' => [
                'id_user_google' => $demoAccountIds['mitra'],
                'role' => 'mitra',
                'nama_lengkap_ktp' => 'Sari Dewi Lestari',
                'nik_ktp' => '3201010101900002',
                'no_whatsapp' => '081211110002',
                'foto_ktp' => 'ktp/demo-mitra-ktp.png',
                'email' => 'mitra@mirrorcam.test',
            ],
            'superadmin' => [
                'id_user_google' => $demoAccountIds['superadmin'],
                'role' => 'superadmin',
                'nama_lengkap_ktp' => 'Admin MirrorCam',
                'nik_ktp' => '3201010101900003',
                'no_whatsapp' => '081211110003',
                'foto_ktp' => 'ktp/demo-superadmin-ktp.png',
                'email' => 'superadmin@mirrorcam.test',
            ],
        ];

        $this->ensurePlaceholderImages();

        $users = [];
        foreach ($accounts as $role => $data) {
            $user = User::query()->updateOrCreate(
                ['id_user_google' => $data['id_user_google']],
                [
                    'role' => $data['role'],
                    'nama_lengkap_ktp' => $data['nama_lengkap_ktp'],
                    'nik_ktp' => $data['nik_ktp'],
                    'no_whatsapp' => $data['no_whatsapp'],
                    'foto_ktp' => $data['foto_ktp'],
                ]
            );

            AccountGoogle::query()->updateOrCreate(
                ['id_user_google' => $data['id_user_google']],
                ['email' => $data['email']]
            );

            $users[$role] = $user;
        }

        $ktpPenyewa = VerifikasiKtp::query()->updateOrCreate(
            ['id_akun' => $users['user']->id_akun],
            [
                'nik_ktp' => $accounts['user']['nik_ktp'],
                'url_foto_ktp' => 'ktp/demo-penyewa-ktp.png',
                'status_verifikasi' => 'Terverifikasi',
                'waktu_verifikasi' => now(),
            ]
        );

        VerifikasiKtp::query()->updateOrCreate(
            ['id_akun' => $users['mitra']->id_akun],
            [
                'nik_ktp' => $accounts['mitra']['nik_ktp'],
                'url_foto_ktp' => 'ktp/demo-mitra-ktp.png',
                'status_verifikasi' => 'Terverifikasi',
                'waktu_verifikasi' => now(),
            ]
        );

        $tenant = Tenant::query()->updateOrCreate(
            ['google_id_token' => $accounts['mitra']['id_user_google']],
            [
                'id_akun_pemilik' => $users['mitra']->id_akun,
                'nama_toko' => 'Demo Camera Rental',
                'kategori_bisnis' => 'Rental Kamera, Lensa & Lighting Studio',
                'slogan' => 'Sewa kamera mudah untuk kebutuhan konten.',
                'bio_deskripsi' => 'Toko demo MirrorCam dengan produk dan data dummy untuk keperluan presentasi.',
                'whatsapp_resmi' => '081211110002',
                'nama_penanggungjawab' => 'Sari Dewi Lestari',
                'jabatan_penanggungjawab' => 'Pemilik',
                'email_resmi' => 'mitra@mirrorcam.test',
                'alamat_toko' => 'Jl. Demo Raya No. 10, Jakarta Selatan',
                'status_mitra' => 'verified',
                'mode_libur' => false,
            ]
        );

        DetailOperasionalTenant::query()->updateOrCreate(
            ['id_tenant' => $tenant->id_tenant],
            [
                'jam_buka' => '09:00:00',
                'jam_tutup' => '21:00:00',
                'hari_operasional' => 'Senin - Minggu',
            ]
        );

        RekeningSettlementTenant::query()->updateOrCreate(
            ['id_tenant' => $tenant->id_tenant],
            [
                'nama_bank' => 'BCA',
                'nomor_rekening' => '1234567890',
                'nama_pemilik_rekening' => 'Sari Dewi Lestari',
            ]
        );

        $kategori = KategoriProduk::query()->where('nama_kategori', 'Camera')->first()
            ?? KategoriProduk::query()->firstOrCreate(
                ['id_kategori' => 1],
                ['nama_kategori' => 'Camera']
            );

        $productsData = [
            [
                'nama_produk' => 'Kamera Demo X1',
                'color_produk' => 'Hitam',
                'deskripsi_lengkap' => 'Kamera mirrorless demo dengan lensa kit untuk kebutuhan konten dan dokumentasi.',
                'total_stock_unit' => 3,
                'durasi' => [
                    ['durasi' => '1_hari', 'nama_durasi' => '1 Hari', 'harga' => 100000],
                    ['durasi' => '3_hari', 'nama_durasi' => '3 Hari', 'harga' => 270000],
                ],
                'galeri' => ['produk/demo-kamera-x1-1.png', 'produk/demo-kamera-x1-2.png'],
            ],
            [
                'nama_produk' => 'Lensa Demo 35mm',
                'color_produk' => 'Hitam',
                'deskripsi_lengkap' => 'Lensa prime demo 35mm f/1.8 untuk foto dan video.',
                'total_stock_unit' => 2,
                'durasi' => [
                    ['durasi' => '1_hari', 'nama_durasi' => '1 Hari', 'harga' => 50000],
                ],
                'galeri' => ['produk/demo-lensa-35mm-1.png'],
            ],
        ];

        $products = [];
        foreach ($productsData as $item) {
            $product = Produk::query()->updateOrCreate(
                ['id_tenant' => $tenant->id_tenant, 'nama_produk' => $item['nama_produk']],
                [
                    'id_kategori' => $kategori->id_kategori,
                    'color_produk' => $item['color_produk'],
                    'deskripsi_lengkap' => $item['deskripsi_lengkap'],
                    'total_stock_unit' => $item['total_stock_unit'],
                ]
            );

            foreach ($item['durasi'] as $durasi) {
                DurasiProduk::query()->updateOrCreate(
                    ['id_produk' => $product->id_produk, 'durasi' => $durasi['durasi']],
                    [
                        'nama_durasi' => $durasi['nama_durasi'],
                        'harga' => $durasi['harga'],
                    ]
                );
            }

            foreach ($item['galeri'] as $foto) {
                GaleriFotoProduk::query()->firstOrCreate(
                    ['id_produk' => $product->id_produk, 'url_foto_produk' => $foto]
                );
            }

            $products[] = $product;
        }

        $booking = DetailPemesananTenant::query()->firstOrCreate(
            ['sub_order_eksternal' => 'DEMO-ORDER-0001'],
            [
                'id_tenant' => $tenant->id_tenant,
                'id_produk' => $products[0]->id_produk,
                'id_ktp' => $ktpPenyewa->id_ktp,
                'url_foto_ktp' => 'ktp/demo-penyewa-ktp.png',
                'waktu_ambil_booking' => now()->subDays(4),
                'waktu_kembali_booking' => now()->subDays(2),
                'actual_handover_at' => now()->subDays(4),
                'return_deadline' => now()->subDays(2),
                'actual_returned_at' => now()->subDays(2),
                'durasi_sewa_hari' => 2,
                'harga_sewa_booking' => 100000,
                'total_harga' => 200000,
                'status_harga' => 'Lunas',
                'nominal_dp' => 0,
                'sisa_tagihan' => 0,
                'is_payment_verified' => 1,
                'payment_verified_at' => now()->subDays(4),
                'status_sewa' => 'Selesai',
                'kondisi_barang_kembali' => 'baik',
            ]
        );

        ReviewUlasanTenant::query()->updateOrCreate(
            ['id_pemesanan' => $booking->id_pemesanan],
            [
                'id_akun_penyewa' => $users['user']->id_akun,
                'id_tenant' => $tenant->id_tenant,
                'rating_nilai' => 5,
                'komentar_text' => 'Kamera demo bersih, proses serah terima cepat dan ramah.',
            ]
        );

        KomisiPlatform::query()->updateOrCreate(
            ['id_pemesanan' => $booking->id_pemesanan],
            [
                'persentase_komisi_platform' => 10,
                'total_komisi' => 20000,
                'status_komisi' => 'Menunggu',
            ]
        );
    }

    private function ensurePlaceholderImages(): void
    {
        // Salin gambar placeholder yang dibundel di repo agar tidak bergantung
        // pada ekstensi GD dan selalu menimpa file lama yang mungkin rusak/kosong.
        $map = [
            'ktp/demo-penyewa-ktp.png' => 'demo-penyewa-ktp.png',
            'ktp/demo-mitra-ktp.png' => 'demo-mitra-ktp.png',
            'ktp/demo-superadmin-ktp.png' => 'demo-superadmin-ktp.png',
            'produk/demo-kamera-x1-1.png' => 'demo-kamera-x1-1.png',
            'produk/demo-kamera-x1-2.png' => 'demo-kamera-x1-2.png',
            'produk/demo-lensa-35mm-1.png' => 'demo-lensa-35mm-1.png',
        ];

        $disk = Storage::disk('public');
        foreach ($map as $target => $asset) {
            $source = database_path('seeders/assets/'.$asset);
            if (is_file($source)) {
                $disk->put($target, file_get_contents($source));
            }
        }
    }
}
