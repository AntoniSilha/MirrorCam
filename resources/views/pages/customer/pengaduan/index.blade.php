@extends('layouts.landing')

@section('title', 'Formulir Laporan & Pengaduan Pelanggan — MirrorCam')

@section('content')
<div
    class="min-h-screen bg-[#f9f9f9] text-[#000000] pb-16 font-['Montserrat',sans-serif]"
    x-data="{
        uploadedFiles: [],
        selectedBooking: '{{ old('nomor_booking', '') }}',
        selectedTenant: '{{ old('id_tenant', '') }}',
        selectedKategori: '{{ old('kategori_pelanggaran', 'Kondisi Barang Rusak') }}',
        bookingMap: {{ json_encode($userBookings->mapWithKeys(fn($b) => [$b->booking_code => $b->id_tenant])) }},
        init() {
            if (this.selectedBooking) {
                this.onBookingInput();
            }
        },
        onBookingInput() {
            const code = this.selectedBooking ? this.selectedBooking.trim() : '';
            if (this.bookingMap[code]) {
                this.selectedTenant = this.bookingMap[code];
            }
        },
        handleFileSelect(e) {
            const files = Array.from(e.target.files);
            this.uploadedFiles = files.map(f => f.name);
        }
    }"
>
    <!-- FLASH MESSAGES -->
    @if (session('status') || session('success'))
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 pt-6">
            <div class="bg-[#dcfce7] border border-[#bbf7d0] text-[#16a34a] rounded-[4px] p-4 flex items-start justify-between gap-3 shadow-xs">
                <div class="flex items-center gap-2.5">
                    <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <span class="text-xs font-bold">{{ session('status') ?? session('success') }}</span>
                </div>
                <button type="button" @click="$el.parentElement.remove()" class="text-[#16a34a] hover:opacity-75">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>
    @endif

    @if ($errors->any())
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 pt-6">
            <div class="bg-[#ffdad6] border border-[#fca5a5] text-[#ba1a1a] rounded-[4px] p-4 shadow-xs">
                <div class="flex items-center gap-2 mb-1.5">
                    <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                    </svg>
                    <span class="text-xs font-bold">Terdapat kesalahan pada input pengaduan:</span>
                </div>
                <ul class="list-disc list-inside text-xs space-y-0.5 pl-5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    @endif

    <!-- FORMULIR LAPORAN & PENGADUAN PELANGGAN (BATAS AKHIR: TOMBOL KIRIM LAPORAN) -->
    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 pt-8 pb-12">
        <div id="form-pengaduan-card" class="bg-[#ffffff] border border-neutral-200 rounded-[4px] shadow-xs overflow-hidden">
            <!-- Header Banner (Formulir Title & Shield Badge) -->
            <div class="bg-[#ffffff] p-6 sm:p-8 flex flex-col md:flex-row md:items-center justify-between gap-4 border-b border-neutral-200">
                <div class="max-w-2xl">
                    <h1 class="text-xl sm:text-2xl lg:text-[26px] font-black text-[#000000] tracking-tight leading-tight">
                        Formulir Laporan & Pengaduan Pelanggan
                    </h1>
                    <p class="mt-1.5 text-xs sm:text-[13px] text-neutral-500 font-medium leading-relaxed">
                        Menemukan unit tidak sesuai standard, penahanan deposit sepihak, atau pungutan liar di luar invoice resmi? Laporkan langsung ke MirrorCam.
                    </p>
                </div>

                <div class="flex items-center gap-3 shrink-0">
                    <div class="w-9 h-9 rounded-[4px] border border-neutral-300 bg-[#ffffff] flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5 text-[#000000]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z" />
                        </svg>
                    </div>
                    <div>
                        <span class="block text-[11px] font-extrabold uppercase tracking-wider text-[#000000]">
                            LAPORAN RAHASIA & TERENKRIPSI
                        </span>
                        <span class="block text-[11px] text-neutral-500 font-medium">
                            Respon investigasi tim maks 1x24 jam
                        </span>
                    </div>
                </div>
            </div>

            <!-- Form Submission Body -->
            <form action="{{ route('pengaduan.store') }}" method="POST" enctype="multipart/form-data" class="p-6 sm:p-8 space-y-6">
                @csrf
                <input type="hidden" name="waktu_kejadian" value="{{ old('waktu_kejadian', now()->format('Y-m-d\TH:i')) }}" />

                <!-- Baris 1: Nama Pelapor & Nomor Kontak -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-5 lg:gap-6">
                    <div class="space-y-1.5">
                        <label for="nama_pelapor" class="block text-xs font-bold text-[#000000]">
                            Nama Lengkap Pelapor (sesuai identitas booking) <span class="text-red-500">*</span>
                        </label>
                        <input
                            type="text"
                            id="nama_pelapor"
                            name="nama_pelapor"
                            value="{{ old('nama_pelapor', $user->nama_lengkap_ktp ?? $user->name) }}"
                            placeholder="Contoh: Raditya Pratama"
                            required
                            class="w-full px-4 py-3 text-xs bg-[#f9f9f9] border border-neutral-200 rounded-[4px] text-[#000000] placeholder-neutral-400 focus:bg-[#ffffff] focus:ring-1 focus:ring-black focus:border-black transition"
                        />
                    </div>

                    <div class="space-y-1.5">
                        <label for="nomor_kontak" class="block text-xs font-bold text-[#000000]">
                            Nomor Kontak Aktif / WhatsApp <span class="text-red-500">*</span>
                        </label>
                        <input
                            type="tel"
                            id="nomor_kontak"
                            name="nomor_kontak"
                            value="{{ old('nomor_kontak', $user->no_whatsapp) }}"
                            placeholder="0812-3456-7890"
                            required
                            class="w-full px-4 py-3 text-xs bg-[#f9f9f9] border border-neutral-200 rounded-[4px] text-[#000000] placeholder-neutral-400 focus:bg-[#ffffff] focus:ring-1 focus:ring-black focus:border-black transition"
                        />
                    </div>
                </div>

                <!-- Baris 2: Nomor Booking & Tenant Terlapor -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-5 lg:gap-6">
                    <div class="space-y-1.5">
                        <label for="nomor_booking" class="block text-xs font-bold text-[#000000]">
                            Nomor Booking / Kode Invoice <span class="text-red-500">*</span>
                        </label>
                        <input
                            type="text"
                            id="nomor_booking"
                            name="nomor_booking"
                            list="booking-options"
                            x-model="selectedBooking"
                            @input="onBookingInput()"
                            value="{{ old('nomor_booking') }}"
                            placeholder="CONTOH: MC-2025-0891-JKT"
                            required
                            class="w-full px-4 py-3 text-xs bg-[#f9f9f9] border border-neutral-200 rounded-[4px] text-[#000000] uppercase placeholder-neutral-400 focus:bg-[#ffffff] focus:ring-1 focus:ring-black focus:border-black transition"
                        />
                        <datalist id="booking-options">
                            @foreach ($userBookings as $b)
                                <option value="{{ $b->booking_code }}">{{ $b->product_name }} ({{ $b->tenant_name }})</option>
                            @endforeach
                        </datalist>
                    </div>

                    <div class="space-y-1.5">
                        <label for="id_tenant" class="block text-xs font-bold text-[#000000]">
                            Pilih Mitra Hub / Tenant Terlapor <span class="text-red-500">*</span>
                        </label>
                        <div class="relative">
                            <select
                                id="id_tenant"
                                name="id_tenant"
                                x-model="selectedTenant"
                                required
                                class="w-full px-4 py-3 pr-10 text-xs bg-[#f9f9f9] border border-neutral-200 rounded-[4px] text-[#000000] focus:bg-[#ffffff] focus:ring-1 focus:ring-black focus:border-black transition cursor-pointer appearance-none"
                            >
                                <option value="" disabled {{ old('id_tenant') ? '' : 'selected' }}>Pilih salah satu mitra hub yang bersangkutan...</option>
                                @foreach ($tenants as $tenant)
                                    <option value="{{ $tenant->id_tenant }}" {{ old('id_tenant') == $tenant->id_tenant ? 'selected' : '' }}>
                                        {{ $tenant->nama_toko }} ({{ $tenant->alamat_toko }})
                                    </option>
                                @endforeach
                            </select>
                            <svg class="pointer-events-none absolute right-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-neutral-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 9l4-4 4 4m0 6l-4 4-4-4" />
                            </svg>
                        </div>
                    </div>
                </div>

                <!-- Baris 3: Kategori Dugaan Pelanggaran (5 Kartu Radio) -->
                <div class="space-y-2.5">
                    <label class="block text-xs font-bold text-[#000000]">
                        Kategori Dugaan Pelanggaran <span class="text-red-500">*</span>
                    </label>
                    @php
                        $kategoriList = [
                            ['title' => 'Kondisi Barang Rusak', 'desc' => 'Tidak sesuai standard'],
                            ['title' => 'Pungutan Liar di Luar Invoice', 'desc' => 'Biaya fiktif di lokasi tenant'],
                            ['title' => 'Penahanan Deposit Sepihak', 'desc' => 'Klaim tanpa dasar bukti kuat'],
                            ['title' => 'Manipulasi Jam Pengembalian', 'desc' => 'Penalti over-hour yang tidak valid'],
                            ['title' => 'Perilaku Buruk / Intimidasi Petugas Hub', 'desc' => 'Pelanggaran etika atau ancaman non-profesional'],
                        ];
                    @endphp
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3">
                        @foreach ($kategoriList as $item)
                            <label
                                class="flex items-center gap-3 px-4 py-3 bg-[#f9f9f9] border border-neutral-200 rounded-[4px] cursor-pointer transition hover:bg-neutral-100"
                                :class="selectedKategori === '{{ $item['title'] }}' ? 'border-black ring-1 ring-black bg-[#ffffff]' : 'border-neutral-200'"
                            >
                                <input
                                    type="radio"
                                    name="kategori_pelanggaran"
                                    value="{{ $item['title'] }}"
                                    x-model="selectedKategori"
                                    required
                                    class="h-4 w-4 shrink-0 text-black focus:ring-black rounded-[4px] border-neutral-300"
                                />
                                <div class="min-w-0">
                                    <div class="text-xs font-bold text-black leading-snug">{{ $item['title'] }}</div>
                                    <div class="text-[11px] text-neutral-500 leading-snug mt-0.5">{{ $item['desc'] }}</div>
                                </div>
                            </label>
                        @endforeach
                    </div>
                </div>

                <!-- Baris 4: Kronologi Rinci Kejadian -->
                <div class="space-y-1.5">
                    <label for="kronologi_kejadian" class="block text-xs font-bold text-[#000000]">
                        Kronologi Rinci Kejadian <span class="text-red-500">*</span>
                    </label>
                    <textarea
                        id="kronologi_kejadian"
                        name="kronologi_kejadian"
                        rows="4"
                        placeholder="Isikan Keluhan Anda Disini"
                        required
                        class="w-full px-4 py-3 text-xs bg-[#f9f9f9] border border-neutral-200 rounded-[4px] text-[#000000] placeholder-neutral-400 focus:bg-[#ffffff] focus:ring-1 focus:ring-black focus:border-black transition resize-y"
                    >{{ old('kronologi_kejadian') }}</textarea>
                </div>

                <!-- Baris 5: Unggah Dokumen / Bukti Pendukung -->
                <div class="space-y-1.5">
                    <label class="block text-xs font-bold text-[#000000]">
                        Unggah Dokumen / Bukti Pendukung (Maksimal 10MB)
                    </label>
                    <div
                        class="bg-[#f9f9f9] border border-dashed border-neutral-300 rounded-[4px] p-8 text-center cursor-pointer hover:bg-neutral-100 transition relative"
                        @click="$refs.fileUploadInput.click()"
                    >
                        <input
                            type="file"
                            name="bukti_dokumen[]"
                            multiple
                            accept="image/*,video/mp4,video/quicktime,.raw,.pdf"
                            x-ref="fileUploadInput"
                            @change="handleFileSelect($event)"
                            class="hidden"
                        />

                        <div class="flex flex-col items-center justify-center">
                            <svg class="w-8 h-8 text-[#000000] mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12" />
                            </svg>
                            <span class="text-xs font-bold text-[#000000]">
                                Tarik file ke sini, atau klik untuk memilih file dari perangkat
                            </span>
                            <span class="text-[11px] text-neutral-500 mt-1">
                                Unggah foto bukti ke sini
                            </span>
                        </div>

                        <!-- Preview list file -->
                        <template x-if="uploadedFiles.length > 0">
                            <div class="mt-4 pt-3 border-t border-neutral-200 text-left space-y-1 max-w-md mx-auto" @click.stop>
                                <span class="text-[10px] font-bold text-neutral-500 uppercase">Berkas Terpilih:</span>
                                <template x-for="(file, idx) in uploadedFiles" :key="idx">
                                    <div class="flex items-center gap-1.5 text-xs text-neutral-800 font-medium">
                                        <svg class="w-3.5 h-3.5 text-[#16a34a] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                        </svg>
                                        <span class="truncate" x-text="file"></span>
                                    </div>
                                </template>
                            </div>
                        </template>
                    </div>
                </div>

                <!-- Baris 6: Checkbox Pernyataan Disclaimer -->
                <div class="bg-[#f9f9f9] border border-neutral-200 rounded-[4px] p-3.5 flex items-start gap-3">
                    <input
                        type="checkbox"
                        id="pernyataan_sah"
                        name="pernyataan_sah"
                        value="1"
                        required
                        class="mt-0.5 rounded-[4px] border-neutral-300 text-black focus:ring-black cursor-pointer"
                    />
                    <label for="pernyataan_sah" class="text-xs text-neutral-700 font-medium leading-relaxed cursor-pointer">
                        Saya menyatakan bahwa keterangan dan dokumen bukti yang saya sampaikan adalah sah, benar, dan sesuai fakta lapangan untuk ditindaklanjuti secara resmi oleh Tim Kepatuhan Mirror Cam Nusantara.
                    </label>
                </div>

                <!-- Baris 7: Tombol Submit (Batas Akhir Formulir) -->
                <div>
                    <button
                        type="submit"
                        class="px-8 py-3 bg-[#000000] hover:bg-neutral-800 text-[#ffffff] text-xs font-bold rounded-[4px] transition shadow-xs cursor-pointer tracking-wide"
                    >
                        Kirim Laporan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
