    <nav class="fixed top-0 inset-x-0 z-50 bg-surface/85 backdrop-blur-xl border-b border-line/80" id="navbar">
        <div class="max-w-7xl mx-auto px-5 sm:px-6 h-16 md:h-[72px] flex items-center justify-between gap-4">
            <a href="{{ $homePrefix ?? '' }}#home" class="flex items-center gap-3 group">
                <span class="btn-accent w-10 h-10 rounded-xl flex items-center justify-center shrink-0 group-hover:scale-105 transition-transform">
                    <i class="fa-solid fa-microchip text-base"></i>
                </span>
                <span class="leading-none">
                    <span class="block text-lg font-extrabold tracking-tight text-ink">Audit<span class="text-accent-strong">Core</span></span>
                    <span class="block text-[10px] font-semibold tracking-[0.18em] uppercase text-muted mt-1" data-translate="nav_subtitle">Enterprise Audit Solution</span>
                </span>
            </a>

            <div class="hidden md:flex items-center gap-1">
                <a href="{{ $homePrefix ?? '' }}#home" class="nav-link" data-translate="nav_home">Home</a>
                <a href="{{ $homePrefix ?? '' }}#features" class="nav-link" data-translate="nav_features">Features</a>
                <a href="{{ $homePrefix ?? '' }}#how-it-works" class="nav-link" data-translate="nav_how">Process</a>
                <a href="{{ $homePrefix ?? '' }}#reviews" class="nav-link" data-translate="nav_reviews">Reviews</a>
                <a href="{{ $homePrefix ?? '' }}#contact" class="nav-link" data-translate="nav_contact">Contact</a>

                <button onclick="toggleLanguage()" class="ml-2 inline-flex items-center gap-1.5 rounded-full border border-line bg-base px-3 py-1.5 text-xs font-bold text-ink-soft hover:border-accent hover:text-accent-strong transition" aria-label="Ganti bahasa">
                    <span id="lang-icon">🇬🇧</span><span id="lang-text">EN</span>
                </button>

                <a href="/" class="ml-2 inline-flex items-center gap-2 rounded-full bg-ink px-4 py-2 text-sm font-bold text-white hover:bg-ink-soft transition">
                    <i class="fa-solid fa-rotate-right text-xs"></i><span data-translate="nav_reset">Reset</span>
                </a>
            </div>

            <button id="mobile-menu-btn" class="md:hidden text-ink text-xl p-2 rounded-lg hover:bg-base transition" aria-label="Buka menu">
                <i class="fa-solid fa-bars"></i>
            </button>
        </div>

        <div id="mobile-menu" class="hidden md:hidden absolute left-4 right-4 top-[68px] bg-surface border border-line rounded-2xl p-4 shadow-lift flex-col gap-1">
            <a href="{{ $homePrefix ?? '' }}#home" class="block px-3 py-2.5 rounded-lg text-ink-soft font-semibold hover:bg-base" onclick="toggleMobileMenu()" data-translate="nav_home">Home</a>
            <a href="{{ $homePrefix ?? '' }}#features" class="block px-3 py-2.5 rounded-lg text-ink-soft font-semibold hover:bg-base" onclick="toggleMobileMenu()" data-translate="nav_features">Features</a>
            <a href="{{ $homePrefix ?? '' }}#how-it-works" class="block px-3 py-2.5 rounded-lg text-ink-soft font-semibold hover:bg-base" onclick="toggleMobileMenu()" data-translate="nav_how">Process</a>
            <a href="{{ $homePrefix ?? '' }}#reviews" class="block px-3 py-2.5 rounded-lg text-ink-soft font-semibold hover:bg-base" onclick="toggleMobileMenu()" data-translate="nav_reviews">Reviews</a>
            <a href="{{ $homePrefix ?? '' }}#contact" class="block px-3 py-2.5 rounded-lg text-ink-soft font-semibold hover:bg-base" onclick="toggleMobileMenu()" data-translate="nav_contact">Contact</a>
            <div class="mt-2 pt-3 border-t border-line flex flex-col gap-2">
                <button onclick="toggleLanguage()" class="w-full inline-flex items-center justify-center gap-2 rounded-xl border border-line bg-base px-4 py-2.5 text-sm font-bold text-ink-soft">
                    <i class="fa-solid fa-globe text-accent-strong"></i> Language (ID/EN)
                </button>
                <a href="/" class="inline-flex items-center justify-center gap-2 rounded-xl bg-ink text-white px-4 py-2.5 text-sm font-bold">
                    <i class="fa-solid fa-rotate-right text-xs"></i><span data-translate="nav_reset">Reset</span>
                </a>
            </div>
        </div>
    </nav>
