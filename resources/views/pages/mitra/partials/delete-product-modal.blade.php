    @if ($showDeleteProductModal)
        <div class="fixed inset-0 z-[80] flex items-center justify-center bg-black/55 px-3 py-4 sm:px-4 sm:py-6"
             wire:click.self="cancelDeleteProduct"
             wire:keydown.escape.window="cancelDeleteProduct">
            <div class="w-full max-w-md overflow-hidden rounded-xl bg-white shadow-2xl">
                <div class="flex items-start gap-3 border-b border-neutral-200 px-5 py-4">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-red-50 text-red-600">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 9v4m0 4h.01M10.29 3.86l-7.5 13A1 1 0 003.66 18h16.68a1 1 0 00.87-1.5l-7.5-13a1 1 0 00-1.74 0z" />
                        </svg>
                    </span>
                    <div class="min-w-0 flex-1">
                        <h3 class="text-sm font-bold text-black">Hapus Produk?</h3>
                        <p class="mt-0.5 text-[11px] text-neutral-500">Tindakan ini permanen dan tidak bisa dibatalkan.</p>
                    </div>
                    <button type="button" wire:click="cancelDeleteProduct" title="Tutup"
                            class="rounded-md p-1 text-neutral-400 transition hover:bg-neutral-100 hover:text-black">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <div class="px-5 py-4">
                    <p class="text-[10px] font-bold uppercase tracking-[0.12em] text-neutral-400">Produk yang akan dihapus</p>
                    <div class="mt-2 flex items-center gap-3 rounded-lg border border-neutral-200 bg-neutral-50 px-3 py-2.5">
                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-md bg-white text-neutral-500 ring-1 ring-neutral-200">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 7h18M6 7l1 13h10l1-13M10 11v6m4-6v6M9 7V4h6v3" />
                            </svg>
                        </span>
                        <p class="min-w-0 break-words text-xs font-semibold text-black">{{ $deletingProductName }}</p>
                    </div>

                    <ul class="mt-3 space-y-1.5 text-[11px] leading-relaxed text-neutral-600">
                        <li class="flex gap-2">
                            <span class="mt-1 h-1 w-1 shrink-0 rounded-full bg-neutral-400"></span>
                            Foto galeri, daftar durasi, dan harga sewa produk ikut terhapus.
                        </li>
                        <li class="flex gap-2">
                            <span class="mt-1 h-1 w-1 shrink-0 rounded-full bg-neutral-400"></span>
                            Produk yang sudah memiliki riwayat pesanan tidak akan dihapus.
                        </li>
                    </ul>
                </div>

                <div class="flex items-center justify-end gap-2 border-t border-neutral-200 bg-neutral-50 px-5 py-3">
                    <button type="button" wire:click="cancelDeleteProduct"
                            class="rounded-md border border-neutral-300 bg-white px-4 py-2.5 text-xs font-semibold text-black transition hover:bg-neutral-100">
                        Batal
                    </button>
                    <button type="button" wire:click="deleteProduct" wire:loading.attr="disabled" wire:target="deleteProduct"
                            class="rounded-md bg-red-600 px-4 py-2.5 text-xs font-semibold text-white transition hover:bg-red-700 disabled:opacity-60">
                        Ya, Hapus Produk
                    </button>
                </div>
            </div>
        </div>
    @endif
