<x-layouts.auth>
    <div class="mt-2 w-full min-w-0 max-w-5xl overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm sm:mt-8">
        <div class="grid w-full min-w-0 grid-cols-1 md:grid-cols-2">
            {{-- Panel utama: Google OAuth (konsep asli) --}}
            <div class="flex min-w-0 flex-col justify-between bg-black p-5 text-white sm:p-8">
                <div>
                    <span class="inline-flex items-center gap-2 rounded-full border border-white/15 bg-white/5 px-3 py-1 text-[10px] font-semibold uppercase tracking-[0.18em] text-white/70">
                        <span class="h-1.5 w-1.5 rounded-full bg-[#22c55e]"></span>
                        MirrorCam
                    </span>

                    <h1 class="mt-6 text-xl font-bold leading-snug sm:text-2xl">Masuk ke Akun</h1>
                    <p class="mt-3 break-words text-xs leading-relaxed text-white/60">
                        Akses fitur lengkap MirrorCam. Gunakan akun Google untuk masuk sebagai penyewa, mitra, maupun pengelola platform.
                    </p>

                    @if (session('error'))
                        <div class="mt-5 flex items-start gap-2.5 rounded-md border border-red-400/30 bg-red-500/10 px-3 py-2.5 text-[11px] text-red-100">
                            <svg class="mt-0.5 h-4 w-4 shrink-0 text-red-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M10.29 3.86l-7.5 13A1 1 0 003.66 18h16.68a1 1 0 00.87-1.5l-7.5-13a1 1 0 00-1.74 0z" />
                            </svg>
                            <p class="font-semibold leading-relaxed">{{ session('error') }}</p>
                        </div>
                    @endif

                    @if (session('status'))
                        <div class="mt-5 rounded-md border border-green-400/30 bg-green-500/10 px-3 py-2.5 text-[11px] font-semibold text-green-100">
                            {{ session('status') }}
                        </div>
                    @endif
                </div>

                <div class="mt-8">
                    <a href="{{ route('google.redirect') }}"
                       class="inline-flex w-full items-center justify-center rounded-md bg-white px-4 py-3 text-xs font-semibold text-neutral-900 transition hover:bg-neutral-200 focus:outline-none focus:ring-2 focus:ring-white focus:ring-offset-2 focus:ring-offset-black">
                        <img src="https://www.svgrepo.com/show/475656/google-color.svg" alt="Google" class="mr-2.5 h-4 w-4">
                        Lanjutkan dengan Google
                    </a>

                    <p class="mt-3 text-center text-[10px] leading-relaxed text-white/45">
                        Akun Google dipakai untuk verifikasi identitas dan sinkronisasi email.
                    </p>

                    <p class="mt-5 text-center text-[11px] text-white/50">
                        Belum punya akun?
                        <a href="{{ route('register') }}" class="font-semibold text-white underline underline-offset-2 hover:text-white/80">Daftar dengan Google</a>
                    </p>
                </div>
            </div>

            {{-- Panel kanan: daftar akun dummy per role --}}
            <div class="flex min-w-0 flex-col p-5 sm:p-8">
                @if ($dummyLoginEnabled && $dummyAccounts->isNotEmpty())
                    <div class="flex min-w-0 items-start justify-between gap-3">
                        <div class="min-w-0">
                            <h2 class="text-base font-bold text-gray-900">Akun Demo</h2>
                            <p class="mt-1 break-words text-[11px] leading-relaxed text-gray-500">
                                Pilih salah satu akun dummy di bawah untuk langsung masuk sebagai role tersebut.
                            </p>
                        </div>
                        <span class="shrink-0 rounded-full border border-amber-200 bg-amber-50 px-2.5 py-1 text-[9px] font-bold uppercase tracking-wider text-amber-700">
                            Demo
                        </span>
                    </div>

                    <div class="mt-5 space-y-2.5">
                        @foreach ($dummyAccounts as $account)
                            @php
                                $roleBadge = match ($account['role']) {
                                    'mitra' => 'border-emerald-200 bg-emerald-50 text-emerald-700',
                                    'superadmin' => 'border-amber-200 bg-amber-50 text-amber-700',
                                    default => 'border-blue-200 bg-blue-50 text-blue-700',
                                };
                            @endphp

                            <form action="{{ route('login.demo') }}" method="POST" class="min-w-0">
                                @csrf
                                <input type="hidden" name="id_akun" value="{{ $account['id_akun'] }}">

                                <button type="submit"
                                        class="group flex w-full min-w-0 items-center gap-2.5 overflow-hidden rounded-lg border border-neutral-200 bg-white p-3 text-left transition hover:border-black hover:bg-neutral-50 focus:outline-none focus:ring-2 focus:ring-black focus:ring-offset-1 sm:gap-3">
                                    <span class="flex h-10 w-10 shrink-0 items-center justify-center overflow-hidden rounded-full bg-black text-[11px] font-bold text-white">
                                        @if ($account['avatar_url'])
                                            <img src="{{ $account['avatar_url'] }}" alt="{{ $account['name'] }}" class="h-full w-full object-cover">
                                        @else
                                            {{ $account['initials'] }}
                                        @endif
                                    </span>

                                    <span class="min-w-0 flex-1">
                                        <span class="flex flex-wrap items-center gap-1.5">
                                            <span class="truncate text-xs font-semibold text-gray-900">{{ $account['name'] }}</span>
                                            <span class="rounded-full border px-2 py-0.5 text-[9px] font-bold uppercase tracking-wider {{ $roleBadge }}">
                                                {{ $account['role_label'] }}
                                            </span>
                                        </span>
                                        <span class="mt-0.5 block truncate text-[11px] text-gray-500">
                                            {{ $account['email'] ?? 'Email belum tersinkron' }}
                                        </span>
                                        @if ($account['tenant_name'])
                                            <span class="mt-0.5 block truncate text-[10px] font-medium text-gray-400">
                                                Toko: {{ $account['tenant_name'] }}
                                            </span>
                                        @else
                                            <span class="mt-0.5 block truncate text-[10px] text-gray-400">
                                                {{ $account['role_description'] }}
                                            </span>
                                        @endif
                                    </span>

                                    <svg class="h-4 w-4 shrink-0 text-neutral-300 transition group-hover:translate-x-0.5 group-hover:text-black" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                                    </svg>
                                </button>
                            </form>
                        @endforeach
                    </div>

                    <p class="mt-4 text-[10px] leading-relaxed text-gray-400">
                        Akun demo disediakan untuk kebutuhan pengujian dan presentasi aplikasi. Untuk penggunaan nyata, gunakan tombol Google.
                    </p>
                @else
                    <div class="flex flex-1 flex-col items-center justify-center rounded-lg border border-dashed border-neutral-200 bg-neutral-50 p-8 text-center">
                        <div class="flex h-11 w-11 items-center justify-center rounded-full bg-black text-white">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                            </svg>
                        </div>
                        <h2 class="mt-4 text-sm font-bold text-gray-900">Masuk dengan Google</h2>
                        <p class="mt-1.5 max-w-xs text-[11px] leading-relaxed text-gray-500">
                            Gunakan tombol <span class="font-semibold text-gray-700">Lanjutkan dengan Google</span> di sebelah kiri untuk mengakses akun Anda.
                        </p>
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-layouts.auth>
