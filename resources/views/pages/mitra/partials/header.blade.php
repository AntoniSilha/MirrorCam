        <header class="sticky top-0 z-30 flex h-14 items-center justify-between border-b border-neutral-200 bg-[#f9f9f9]/95 px-4 backdrop-blur sm:px-5 md:h-16 md:justify-end md:px-8">
            <button type="button" wire:click="toggleSidebar" class="rounded-md p-1.5 text-neutral-600 hover:bg-neutral-200 md:hidden">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                </svg>
            </button>

            <a href="{{ route('home') }}" class="flex items-center gap-2 text-xs font-semibold text-neutral-700 transition hover:text-black md:text-sm">
               <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
    <path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
</svg>
                <span>Kembali ke Beranda</span>
            </a>
        </header>
