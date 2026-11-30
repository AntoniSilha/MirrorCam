@props(['categories' => []])

@php
    $categoriesCollection = collect($categories);

    // 6 Kategori Peralatan Populer sesuai spesifikasi & mockup MirrorCam:
    // 1. Camera, 2. Mic, 3. Handphone, 4. Sound, 5. Studio, 6. Lighting
    $presetCategories = [
        [
            'type' => 'camera',
            'name' => 'Camera',
            'keywords' => ['camera', 'kamera', 'cinema', 'mirrorless', 'dslr'],
            'search_params' => ['type' => 'camera'],
        ],
        [
            'type' => 'mic',
            'name' => 'Mic',
            'keywords' => ['mic', 'mikrofon', 'microphone'],
            'search_params' => ['keyword' => 'Mic'],
        ],
        [
            'type' => 'handphone',
            'name' => 'Handphone',
            'keywords' => ['handphone', 'hp', 'smartphone', 'phone', 'iphone', 'android'],
            'search_params' => ['keyword' => 'Handphone'],
        ],
        [
            'type' => 'sound',
            'name' => 'Sound',
            'keywords' => ['sound', 'speaker', 'audio', 'soundbox'],
            'search_params' => ['keyword' => 'Sound'],
        ],
        [
            'type' => 'studio',
            'name' => 'Studio',
            'keywords' => ['studio', 'ruang syuting'],
            'search_params' => ['type' => 'studio'],
        ],
        [
            'type' => 'lighting',
            'name' => 'Lighting',
            'keywords' => ['lighting', 'light', 'lampu', 'strobe', 'flash'],
            'search_params' => ['keyword' => 'Lighting'],
        ],
    ];

    $items = [];
    foreach ($presetCategories as $preset) {
        $matched = $categoriesCollection->first(function ($cat) use ($preset) {
            $catName = strtolower($cat['name'] ?? '');
            if ($catName === strtolower($preset['name'])) {
                return true;
            }
            foreach ($preset['keywords'] as $kw) {
                if (str_contains($catName, $kw)) {
                    return true;
                }
            }
            return false;
        });

        $url = $matched && !empty($matched['id'])
            ? route('home', ['category_id' => $matched['id']]) . '#katalog'
            : route('home', $preset['search_params']) . '#katalog';

        $items[] = [
            'type' => $preset['type'],
            'name' => $preset['name'],
            'url' => $url,
            'id' => $matched['id'] ?? null,
            'product_count' => $matched['product_count'] ?? null,
        ];
    }
@endphp

<section id="kategori" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 font-['Montserrat',sans-serif]">
    <!-- Section Header (Figma: Section - Daftar Kategori Populer) -->
    <div class="mb-5 sm:mb-6 flex items-end justify-between gap-4">
        <div>
            <span class="text-[11px] font-bold text-[#000000] uppercase tracking-widest block mb-1 font-['Montserrat',sans-serif]">Eksplorasi Kategori</span>
            <h2 class="text-xl sm:text-2xl font-extrabold text-[#000000] tracking-tight font-['Montserrat',sans-serif]">Kategori Peralatan Populer</h2>
        </div>
        <span class="text-xs text-[#000000] font-semibold hidden sm:inline-block font-['Montserrat',sans-serif]">6 Kategori Populer</span>
    </div>

    <!-- Category Grid (6 Cards Row matching UI Mockup) -->
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3.5 sm:gap-4 lg:gap-5">
        @foreach ($items as $item)
            <a
                href="{{ $item['url'] }}"
                class="group bg-[#ffffff] border border-[#e5e5e5] rounded-[4px] p-5 sm:p-6 flex flex-col items-center justify-center text-center transition-all duration-200 ease-out transform hover:scale-[1.03] hover:-translate-y-0.5 hover:border-[#000000] hover:shadow-sm cursor-pointer"
                title="Lihat kategori {{ $item['name'] }}"
            >
                <!-- Soft Icon Container (Figma Soft Square) with Hover Contrast & Inverted Icon -->
                <div class="category-icon-box w-12 h-12 sm:w-14 sm:h-14 rounded-[4px] bg-[#f9f9f9] group-hover:bg-[#000000] text-[#000000] group-hover:text-[#ffffff] flex items-center justify-center mb-3 sm:mb-3.5 transition-all duration-200 shrink-0 shadow-2xs">
                    @if ($item['type'] === 'camera')
                        <!-- 1. Camera Icon -->
                        <svg class="w-6 h-6 text-[#000000] group-hover:text-[#ffffff] transition-colors duration-200" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 9a2 2 0 012-2h1.5a1 1 0 00.8-.4l.9-1.2A1 1 0 019 5h6a1 1 0 01.8.4l.9 1.2a1 1 0 00.8.4H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z" />
                            <circle cx="12" cy="13" r="3.5" />
                            <circle cx="12" cy="13" r="1" fill="currentColor" />
                        </svg>
                    @elseif ($item['type'] === 'mic')
                        <!-- 2. Mic Icon -->
                        <svg class="w-6 h-6 text-[#000000] group-hover:text-[#ffffff] transition-colors duration-200" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <rect x="9" y="3" width="6" height="11" rx="3" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 10a7 7 0 0014 0" />
                            <line x1="12" y1="17" x2="12" y2="21" stroke-linecap="round" />
                            <line x1="8" y1="21" x2="16" y2="21" stroke-linecap="round" />
                        </svg>
                    @elseif ($item['type'] === 'handphone')
                        <!-- 3. Handphone Icon -->
                        <svg class="w-6 h-6 text-[#000000] group-hover:text-[#ffffff] transition-colors duration-200" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <rect x="6.5" y="2.5" width="11" height="19" rx="2.5" />
                            <line x1="10.5" y1="5.5" x2="13.5" y2="5.5" stroke-linecap="round" />
                            <circle cx="12" cy="18" r="0.9" fill="currentColor" />
                        </svg>
                    @elseif ($item['type'] === 'sound')
                        <!-- 4. Sound Icon -->
                        <svg class="w-6 h-6 text-[#000000] group-hover:text-[#ffffff] transition-colors duration-200" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <rect x="5.5" y="2.5" width="13" height="19" rx="2.5" />
                            <circle cx="12" cy="7.5" r="2" />
                            <circle cx="12" cy="7.5" r="0.75" fill="currentColor" />
                            <circle cx="12" cy="15" r="3.5" />
                            <circle cx="12" cy="15" r="1.25" />
                        </svg>
                    @elseif ($item['type'] === 'studio')
                        <!-- 5. Studio Icon -->
                        <svg class="w-6 h-6 text-[#000000] group-hover:text-[#ffffff] transition-colors duration-200" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <rect x="4.5" y="3" width="15" height="18" rx="2" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M10 21v-4h4v4" />
                            <rect x="7" y="6" width="3" height="3" rx="0.5" />
                            <rect x="14" y="6" width="3" height="3" rx="0.5" />
                            <rect x="7" y="11" width="3" height="3" rx="0.5" />
                            <rect x="14" y="11" width="3" height="3" rx="0.5" />
                        </svg>
                    @elseif ($item['type'] === 'lighting')
                        <!-- 6. Lighting Icon -->
                        <svg class="w-6 h-6 text-[#000000] group-hover:text-[#ffffff] transition-colors duration-200" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13 2.5L5.5 13H12l-1 8.5L19.5 10H13l1-7.5z" />
                        </svg>
                    @endif
                </div>

                <!-- Category Name Label -->
                <span class="text-xs sm:text-sm font-bold text-[#000000] group-hover:text-[#000000] leading-snug tracking-tight font-['Montserrat',sans-serif]">
                    {{ $item['name'] }}
                </span>
            </a>
        @endforeach
    </div>
</section>
