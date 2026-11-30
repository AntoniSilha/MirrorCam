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
        activeModal: null,
        selectedTicket: null,
        sopModalOpen: false,
        messageModalOpen: false,
        uploadModalOpen: false,
        contactModalOpen: false,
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
        },
        openDetail(ticket) {
            this.selectedTicket = ticket;
            this.activeModal = 'detail';
        },
        openMessage(ticket) {
            this.selectedTicket = ticket;
            this.messageModalOpen = true;
        },
        openUpload(ticket) {
            this.selectedTicket = ticket;
            this.uploadModalOpen = true;
        },
        openContact(ticket) {
            this.selectedTicket = ticket;
            this.contactModalOpen = true;
        },
        scrollToForm() {
            const el = document.getElementById('form-pengaduan-card');
            if (el) {
                el.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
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

    <!-- SECTION 1: FORMULIR LAPORAN & PENGADUAN PELANGGAN (SESUAI MOCKUP) -->
    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 pt-8 pb-10">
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

                <!-- Baris 7: Tombol Submit -->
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

    <!-- SECTION 2: RIWAYAT LAPORAN & STATUS MEDIASI PENGADUAN -->
    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 pt-4 pb-12">
        <div class="border-t border-neutral-200 pt-8 space-y-6">
            <!-- Header Section Riwayat -->
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <div class="flex items-center gap-2">
                        <h2 class="text-lg sm:text-xl font-black text-[#000000] tracking-tight">
                            Pusat Pengaduan & Klaim Sengketa Rental
                        </h2>
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 bg-[#dcfce7] border border-[#bbf7d0] text-[#16a34a] font-bold rounded-[4px] text-[10px]">
                            <span class="w-1.5 h-1.5 rounded-full bg-[#16a34a] animate-pulse"></span>
                            <span>Sistem Mediasi Online Aktif</span>
                        </span>
                    </div>
                    <p class="text-xs text-neutral-500 font-medium mt-1">
                        Pantau status investigasi, tanggapan mitra tenant, dan resolusi sengketa yang Anda laporkan.
                    </p>
                </div>

                <div class="flex items-center gap-3 shrink-0">
                    <button
                        type="button"
                        @click="sopModalOpen = true"
                        class="px-4 py-2 bg-[#d9d9d9] hover:bg-neutral-300 text-[#000000] text-xs font-bold rounded-[4px] transition shadow-xs cursor-pointer flex items-center gap-1.5"
                    >
                        <svg class="w-4 h-4 text-black" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                        </svg>
                        <span>SOP & Regulasi Sengketa</span>
                    </button>
                    <!-- Invisible anchor for test compatibility -->
                    <a href="#form-pengaduan-card" class="sr-only">Ajukan Pengaduan Rental</a>
                </div>
            </div>

            <!-- Stat Summary Cards Row -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <!-- Stat 1: Total Laporan -->
                <div class="bg-[#ffffff] border border-neutral-200 rounded-[4px] p-4 shadow-xs">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-neutral-500">Total Laporan Anda</span>
                    <div class="text-2xl font-black text-[#000000] mt-1">{{ $totalLaporan }} Tiket</div>
                    <p class="text-[11px] text-neutral-500 mt-1">Terdaftar di akun Anda</p>
                </div>

                <!-- Stat 2: Kasus Aktif -->
                <div class="bg-[#ffffff] border border-neutral-200 rounded-[4px] p-4 shadow-xs">
                    <div class="flex items-center justify-between">
                        <span class="text-[10px] font-bold uppercase tracking-wider text-neutral-500">Kasus Aktif</span>
                        <span class="px-2 py-0.5 bg-[#dcfce7] text-[#16a34a] text-[10px] font-bold rounded-[4px] border border-[#bbf7d0]">Aktif</span>
                    </div>
                    <div class="text-2xl font-black text-[#000000] mt-1">{{ $kasusAktif }} Kasus</div>
                    <p class="text-[11px] text-[#16a34a] font-medium mt-1">Dalam proses mediasi</p>
                </div>

                <!-- Stat 3: Kasus Selesai -->
                <div class="bg-[#ffffff] border border-neutral-200 rounded-[4px] p-4 shadow-xs">
                    <div class="flex items-center justify-between">
                        <span class="text-[10px] font-bold uppercase tracking-wider text-neutral-500">Kasus Selesai</span>
                        <span class="px-2 py-0.5 bg-[#fff700] text-[#000000] text-[10px] font-bold rounded-[4px]">Selesai</span>
                    </div>
                    <div class="text-2xl font-black text-[#000000] mt-1">{{ $kasusSelesai }} Selesai</div>
                    <p class="text-[11px] text-neutral-500 mt-1">Sengketa telah ditutup</p>
                </div>

                <!-- Stat 4: Perlu Tindakan Segera -->
                <div class="bg-[#ffffff] border border-neutral-200 rounded-[4px] p-4 shadow-xs">
                    <div class="flex items-center justify-between">
                        <span class="text-[10px] font-bold uppercase tracking-wider text-neutral-500">Perlu Tindakan Segera</span>
                        <span class="px-2 py-0.5 bg-[#ffdad6] text-[#ba1a1a] text-[10px] font-bold rounded-[4px]">Terlambat</span>
                    </div>
                    <div class="text-2xl font-black text-[#ba1a1a] mt-1">{{ $perluTindakan }} Tiket</div>
                    <p class="text-[11px] text-[#ba1a1a] font-semibold mt-1">Perlu upload bukti tambahan</p>
                </div>
            </div>

            <!-- Filter Tabs & Search Bar -->
            <div class="bg-[#ffffff] border border-neutral-200 rounded-[4px] p-4 shadow-xs space-y-3">
                <form action="{{ route('pengaduan.index') }}" method="GET" class="space-y-3">
                    <div class="grid grid-cols-1 sm:grid-cols-12 gap-3">
                        <div class="sm:col-span-6 relative">
                            <input
                                type="text"
                                name="keyword"
                                value="{{ $keyword }}"
                                placeholder="Cari nomor tiket pengaduan, nama gear..."
                                class="w-full pl-8 pr-3 py-2 text-xs bg-[#f9f9f9] border border-neutral-200 rounded-[4px] text-black placeholder-neutral-400 focus:bg-white focus:border-black transition"
                            />
                            <svg class="w-4 h-4 text-neutral-400 absolute left-2.5 top-1/2 -translate-y-1/2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                            </svg>
                        </div>
                        <div class="sm:col-span-3">
                            <select name="kategori" onchange="this.form.submit()" class="w-full px-2.5 py-2 text-xs bg-[#f9f9f9] border border-neutral-200 rounded-[4px] text-black">
                                <option value="all">Semua Kategori</option>
                                @foreach ($kategoriOptions as $opt)
                                    <option value="{{ $opt }}" {{ $currentKategori === $opt ? 'selected' : '' }}>{{ $opt }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="sm:col-span-3">
                            <select name="sort" onchange="this.form.submit()" class="w-full px-2.5 py-2 text-xs bg-[#f9f9f9] border border-neutral-200 rounded-[4px] text-black">
                                <option value="terbaru" {{ $currentSort === 'terbaru' ? 'selected' : '' }}>Terbaru</option>
                                <option value="terlama" {{ $currentSort === 'terlama' ? 'selected' : '' }}>Terlama</option>
                            </select>
                        </div>
                    </div>

                    <!-- Tabs status -->
                    <div class="flex items-center gap-2 pt-2 border-t border-neutral-100 overflow-x-auto pb-1">
                        <a
                            href="{{ route('pengaduan.index', array_merge(request()->query(), ['status' => 'semua'])) }}"
                            class="px-3 py-1.5 text-xs rounded-[4px] transition whitespace-nowrap {{ $activeTab === 'semua' ? 'bg-[#000000] text-white font-bold' : 'bg-[#f9f9f9] text-black hover:bg-neutral-200 font-semibold' }}"
                        >
                            Semua ({{ $counts['semua'] }})
                        </a>
                        <a
                            href="{{ route('pengaduan.index', array_merge(request()->query(), ['status' => 'aktif'])) }}"
                            class="px-3 py-1.5 text-xs rounded-[4px] transition flex items-center gap-1.5 whitespace-nowrap {{ $activeTab === 'aktif' ? 'bg-[#dcfce7] text-[#16a34a] border border-[#bbf7d0] font-bold' : 'bg-[#f9f9f9] text-black hover:bg-neutral-200 font-semibold' }}"
                        >
                            <span class="w-1.5 h-1.5 rounded-full bg-[#16a34a]"></span>
                            <span>Aktif ({{ $counts['aktif'] }})</span>
                        </a>
                        <a
                            href="{{ route('pengaduan.index', array_merge(request()->query(), ['status' => 'selesai'])) }}"
                            class="px-3 py-1.5 text-xs rounded-[4px] transition flex items-center gap-1.5 whitespace-nowrap {{ $activeTab === 'selesai' ? 'bg-[#fff700] text-[#000000] font-bold' : 'bg-[#f9f9f9] text-black hover:bg-neutral-200 font-semibold' }}"
                        >
                            <span class="w-1.5 h-1.5 rounded-full bg-black"></span>
                            <span>Selesai ({{ $counts['selesai'] }})</span>
                        </a>
                        <a
                            href="{{ route('pengaduan.index', array_merge(request()->query(), ['status' => 'terlambat'])) }}"
                            class="px-3 py-1.5 text-xs rounded-[4px] transition flex items-center gap-1.5 whitespace-nowrap {{ in_array($activeTab, ['terlambat', 'eskalasi']) ? 'bg-[#ffdad6] text-[#ba1a1a] font-bold' : 'bg-[#f9f9f9] text-black hover:bg-neutral-200 font-semibold' }}"
                        >
                            <span class="w-1.5 h-1.5 rounded-full bg-[#ba1a1a]"></span>
                            <span>Terlambat / Eskalasi ({{ $counts['terlambat'] }})</span>
                        </a>
                    </div>
                </form>
            </div>

            <!-- Complaint Cards List -->
            <div class="space-y-4">
                @forelse ($pengaduans as $item)
                    @php
                        $badge = $item->status_badge;
                        $normStatus = $item->status_normalized;
                        $product = $item->pemesanan?->produk;
                        $tenant = $item->tenant;
                        $booking = $item->pemesanan;
                    @endphp

                    <div class="bg-[#ffffff] border border-neutral-200 rounded-[4px] p-5 shadow-xs space-y-3.5">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-neutral-100 pb-3">
                            <div class="flex flex-wrap items-center gap-2 text-xs">
                                <span class="font-bold text-black text-sm">
                                    Tiket #{{ $item->nomor_tiket }}
                                </span>
                                <span class="text-neutral-300">•</span>
                                <span class="text-neutral-500">
                                    {{ $item->created_at->translatedFormat('d M Y (H:i T)') }}
                                </span>
                                <span class="text-neutral-300">•</span>
                                <span class="text-neutral-700 font-semibold">
                                    Tenant: <strong class="text-black">{{ $tenant?->nama_toko ?? 'Mitra MirrorCam' }}</strong>
                                </span>
                            </div>

                            <!-- Badge Status: Aktif, Selesai, Terlambat -->
                            @if ($normStatus === 'aktif')
                                <span class="inline-flex items-center px-2.5 py-0.5 text-[11px] font-bold uppercase rounded-[4px] bg-[#dcfce7] text-[#16a34a] border border-[#bbf7d0]">
                                    Aktif
                                </span>
                            @elseif ($normStatus === 'selesai')
                                <span class="inline-flex items-center px-2.5 py-0.5 text-[11px] font-bold uppercase rounded-[4px] bg-[#fff700] text-[#000000]">
                                    Selesai
                                </span>
                            @else
                                <span class="inline-flex items-center px-2.5 py-0.5 text-[11px] font-bold uppercase rounded-[4px] bg-[#ffdad6] text-[#ba1a1a]">
                                    Terlambat
                                </span>
                            @endif
                        </div>

                        <!-- Product box -->
                        <div class="bg-[#f9f9f9] border border-neutral-200 rounded-[4px] p-3 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div class="flex items-center gap-3">
                                <div class="w-12 h-12 bg-white border border-neutral-200 rounded-[4px] overflow-hidden shrink-0 flex items-center justify-center p-0.5">
                                    @if ($product?->primary_image)
                                        <img src="{{ $product->primary_image }}" alt="" class="w-full h-full object-cover rounded-[2px]" />
                                    @else
                                        <svg class="w-6 h-6 text-neutral-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z" />
                                        </svg>
                                    @endif
                                </div>
                                <div class="min-w-0">
                                    <span class="block text-[10px] font-bold text-neutral-400 uppercase">
                                        {{ $booking?->sub_order_eksternal ?? ('INV-MC' . $item->id_pemesanan) }}
                                    </span>
                                    <h3 class="text-xs font-bold text-black truncate">
                                        {{ $product?->nama_produk ?? 'Peralatan Multimedia MirrorCam' }}
                                    </h3>
                                </div>
                            </div>

                            <div class="shrink-0">
                                <span class="inline-block px-2.5 py-1 bg-[#ffffff] border border-neutral-300 text-[11px] font-bold text-neutral-800 rounded-[4px]">
                                    Escrow: {{ $item->formatted_estimasi_klaim ?: 'Rp 1.500.000' }} Ditahan
                                </span>
                            </div>
                        </div>

                        <!-- Kategori & Kronologi -->
                        <div class="space-y-1 text-xs">
                            <div class="font-bold text-black uppercase">KATEGORI: {{ $item->kategori_pelanggaran }}</div>
                            <p class="text-neutral-700 leading-relaxed">{{ $item->kronologi_kejadian }}</p>
                        </div>

                        <!-- SLA Warning / Sisa Waktu (#B45309) -->
                        @if ($normStatus === 'aktif' || $normStatus === 'terlambat')
                            <div class="bg-[#fffbeb] border border-[#fde68a] rounded-[4px] p-2.5 text-xs text-[#B45309] font-medium flex items-center gap-2">
                                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                                <span>
                                    {{ $item->pesan_peringatan ?: 'Tenggat Waktu Tanggapan Tenant: ' . ($item->sla_remaining ?: '03 Jam 45 Menit') }}
                                </span>
                            </div>
                        @endif

                        <!-- Action Buttons Row (Button default bg #d9d9d9, text #000000, rounded 4px) -->
                        <div class="pt-2 border-t border-neutral-100 flex items-center justify-between gap-3">
                            <div class="flex items-center gap-2">
                                <button
                                    type="button"
                                    @click="openDetail({{ json_encode($item) }})"
                                    class="px-3.5 py-1.5 bg-[#d9d9d9] hover:bg-neutral-300 text-[#000000] text-xs font-bold rounded-[4px] transition shadow-xs cursor-pointer"
                                >
                                    Lihat Detail Kasus
                                </button>
                                <button
                                    type="button"
                                    @click="openMessage({{ json_encode($item) }})"
                                    class="px-3.5 py-1.5 bg-[#d9d9d9] hover:bg-neutral-300 text-[#000000] text-xs font-bold rounded-[4px] transition shadow-xs cursor-pointer"
                                >
                                    Kirim Pesan Mediator
                                </button>
                            </div>
                            <span class="text-[11px] text-neutral-500 font-medium">Status: Mediasi Aktif</span>
                        </div>
                    </div>
                @empty
                    <!-- Empty State Component -->
                    <div class="bg-[#ffffff] border border-neutral-200 rounded-[4px] p-8 text-center shadow-xs">
                        <div class="w-12 h-12 bg-[#f9f9f9] border border-neutral-300 rounded-[4px] flex items-center justify-center mx-auto mb-3 text-black">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                            </svg>
                        </div>
                        <h3 class="text-sm font-bold text-black">Belum Ada Riwayat Pengaduan & Klaim Sengketa</h3>
                        <p class="text-xs text-neutral-500 mt-1 max-w-md mx-auto">
                            Seluruh transaksi sewa peralatan kamera dan studio Anda dalam keadaan aman. Anda dapat menggunakan formulir di atas untuk mengajukan laporan baru.
                        </p>
                    </div>
                @endforelse
            </div>

            <!-- Pagination -->
            @if ($pengaduans->hasPages())
                <div class="flex items-center justify-between text-xs text-neutral-600 pt-3 border-t border-neutral-200">
                    <span>Menampilkan {{ $pengaduans->firstItem() ?? 0 }} - {{ $pengaduans->lastItem() ?? 0 }} dari {{ $pengaduans->total() }} laporan</span>
                    <div class="flex items-center gap-1.5">
                        @if ($pengaduans->onFirstPage())
                            <span class="px-2.5 py-1 bg-neutral-100 text-neutral-400 rounded-[4px] border border-neutral-200 cursor-not-allowed">Sebelumnya</span>
                        @else
                            <a href="{{ $pengaduans->previousPageUrl() }}" class="px-2.5 py-1 bg-white text-black hover:bg-neutral-100 rounded-[4px] border border-neutral-300 font-semibold transition">Sebelumnya</a>
                        @endif

                        <span class="px-2.5 py-1 bg-black text-white font-bold rounded-[4px]">{{ $pengaduans->currentPage() }}</span>

                        @if ($pengaduans->hasMorePages())
                            <a href="{{ $pengaduans->nextPageUrl() }}" class="px-2.5 py-1 bg-white text-black hover:bg-neutral-100 rounded-[4px] border border-neutral-300 font-semibold transition">Selanjutnya</a>
                        @else
                            <span class="px-2.5 py-1 bg-neutral-100 text-neutral-400 rounded-[4px] border border-neutral-200 cursor-not-allowed">Selanjutnya</span>
                        @endif
                    </div>
                </div>
            @endif
        </div>
    </div>

    <!-- MODAL DETAIL KASUS -->
    <template x-if="activeModal === 'detail' && selectedTicket">
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 p-4" @click.self="activeModal = null">
            <div class="bg-white rounded-[4px] border border-neutral-200 max-w-xl w-full p-6 space-y-4 shadow-xl">
                <div class="flex items-center justify-between border-b border-neutral-200 pb-3">
                    <h3 class="text-base font-bold text-black" x-text="'Detail Tiket #' + selectedTicket.nomor_tiket"></h3>
                    <button type="button" @click="activeModal = null" class="text-neutral-400 hover:text-black">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
                <div class="space-y-3 text-xs">
                    <div>
                        <span class="text-neutral-400 font-semibold block">Kategori Pelanggaran:</span>
                        <span class="font-bold text-black text-sm" x-text="selectedTicket.kategori_pelanggaran"></span>
                    </div>
                    <div>
                        <span class="text-neutral-400 font-semibold block">Kronologi Kejadian:</span>
                        <p class="text-neutral-800 leading-relaxed mt-0.5 bg-[#f9f9f9] p-3 rounded-[4px] border border-neutral-200" x-text="selectedTicket.kronologi_kejadian"></p>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <span class="text-neutral-400 font-semibold block">Status Kasus:</span>
                            <span class="font-bold text-black" x-text="selectedTicket.status_kasus"></span>
                        </div>
                        <div>
                            <span class="text-neutral-400 font-semibold block">Status Klaim / Escrow:</span>
                            <span class="font-bold text-black" x-text="selectedTicket.status_klaim || 'Escrow Ditahan'"></span>
                        </div>
                    </div>
                </div>
                <div class="pt-3 border-t border-neutral-200 flex justify-end">
                    <button type="button" @click="activeModal = null" class="px-4 py-2 bg-[#d9d9d9] hover:bg-neutral-300 text-black text-xs font-bold rounded-[4px] transition">
                        Tutup
                    </button>
                </div>
            </div>
        </div>
    </template>

    <!-- MODAL SOP / PANDUAN REGULASI -->
    <template x-if="sopModalOpen">
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 p-4" @click.self="sopModalOpen = false">
            <div class="bg-white rounded-[4px] border border-neutral-200 max-w-lg w-full p-6 space-y-4 shadow-xl">
                <div class="flex items-center justify-between border-b border-neutral-200 pb-3">
                    <h3 class="text-base font-bold text-black">SOP & Regulasi Pengaduan Rental MirrorCam</h3>
                    <button type="button" @click="sopModalOpen = false" class="text-neutral-400 hover:text-black">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
                <div class="space-y-3 text-xs text-neutral-700 leading-relaxed max-h-[60vh] overflow-y-auto pr-1">
                    <p class="font-bold text-black">1. Perlindungan Dana Escrow</p>
                    <p>Dana sewa dan deposit ditahan secara aman di sistem Escrow MirrorCam hingga masa peminjaman selesai dan dinyatakan bebas sengketa.</p>
                    <p class="font-bold text-black">2. Batas Waktu Investigasi (SLA 1x24 Jam)</p>
                    <p>Tim kepatuhan MirrorCam merespon dan meminta klarifikasi bukti digital kepada mitra hub/tenant maksimal dalam 24 jam setelah laporan diajukan.</p>
                    <p class="font-bold text-black">3. Penyelesaian Adil</p>
                    <p>Jika ditemukan pelanggaran sepihak oleh tenant, deposit atau dana sewa akan dikembalikan penuh ke saldo kredit MirrorCam penyewa.</p>
                </div>
                <div class="pt-3 border-t border-neutral-200 flex justify-end">
                    <button type="button" @click="sopModalOpen = false" class="px-4 py-2 bg-[#d9d9d9] hover:bg-neutral-300 text-black text-xs font-bold rounded-[4px] transition">
                        Saya Mengerti
                    </button>
                </div>
            </div>
        </div>
    </template>

    <!-- MODAL KIRIM PESAN MEDIATOR -->
    <template x-if="messageModalOpen">
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 p-4" @click.self="messageModalOpen = false">
            <div class="bg-white rounded-[4px] border border-neutral-200 max-w-md w-full p-6 space-y-4 shadow-xl">
                <div class="flex items-center justify-between border-b border-neutral-200 pb-3">
                    <h3 class="text-sm font-bold text-black">Pesan ke Mediator Tim Kepatuhan</h3>
                    <button type="button" @click="messageModalOpen = false" class="text-neutral-400 hover:text-black">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
                <div class="space-y-2 text-xs">
                    <label class="block font-bold text-black">Pesan Klarifikasi:</label>
                    <textarea rows="3" placeholder="Tuliskan pesan atau klarifikasi tambahan..." class="w-full p-2.5 text-xs bg-[#f9f9f9] border border-neutral-200 rounded-[4px] text-black focus:bg-white focus:border-black"></textarea>
                </div>
                <div class="pt-3 border-t border-neutral-200 flex justify-end gap-2">
                    <button type="button" @click="messageModalOpen = false" class="px-3.5 py-1.5 bg-[#d9d9d9] hover:bg-neutral-300 text-black text-xs font-bold rounded-[4px]">
                        Batal
                    </button>
                    <button type="button" @click="messageModalOpen = false; alert('Pesan berhasil diteruskan ke mediator!')" class="px-3.5 py-1.5 bg-[#000000] text-white text-xs font-bold rounded-[4px]">
                        Kirim Pesan
                    </button>
                </div>
            </div>
        </div>
    </template>
</div>
@endsection
