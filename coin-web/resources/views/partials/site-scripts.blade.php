    <script>
        // --- LANGUAGE + NAV SHELL (Leadership pages) ---
        let currentLang = 'en';
        const translations = {
            id: {
                nav_subtitle: "Solusi Audit Enterprise",
                nav_home: "Beranda", nav_features: "Fitur", nav_how: "Proses", nav_reviews: "Ulasan", nav_contact: "Kontak", nav_reset: "Reset Sistem",
                team_badge: "// KOMITE KEPEMIMPINAN //", team_title: "Leadership Committee", team_desc: "Tim di balik AuditCore — mahasiswa Ilmu Komputer Universitas Bumigora.",
                lbl_nim: "NIM", lbl_major: "Jurusan", lbl_work: "Yang dikerjakan", lbl_social: "Tautan",
                team_photo_empty: "Foto belum ditambahkan", team_social_empty: "Tautan sosial belum ditambahkan",
                team_detail_btn: "Lihat detail", team_others_title: "Anggota lain", team_all_btn: "Semua anggota",
                team_back: "Kembali ke Kontak",
                footer_engineered: "Dikembangkan oleh Ahmad, Anggil, & Haura."
            },
            en: {
                nav_subtitle: "Enterprise Audit Solution",
                nav_home: "Home", nav_features: "Features", nav_how: "Process", nav_reviews: "Reviews", nav_contact: "Contact", nav_reset: "Reset System",
                team_badge: "// LEADERSHIP COMMITTEE //", team_title: "Leadership Committee", team_desc: "The team behind AuditCore — Computer Science students at Universitas Bumigora.",
                lbl_nim: "NIM", lbl_major: "Major", lbl_work: "What they worked on", lbl_social: "Links",
                team_photo_empty: "Photo not added yet", team_social_empty: "No social links yet",
                team_detail_btn: "View details", team_others_title: "Other members", team_all_btn: "All members",
                team_back: "Back to Contact",
                footer_engineered: "Engineered by Ahmad, Anggil, & Haura."
            }
        };
        Object.assign(translations.id, @json($teamTranslations['id'] ?? []));
        Object.assign(translations.en, @json($teamTranslations['en'] ?? []));

        function toggleLanguage() {
            currentLang = currentLang === 'id' ? 'en' : 'id';
            document.documentElement.lang = currentLang;
            const icon = document.getElementById('lang-icon');
            const label = document.getElementById('lang-text');
            if (icon) icon.innerText = currentLang === 'id' ? '🇮🇩' : '🇬🇧';
            if (label) label.innerText = currentLang.toUpperCase();
            document.querySelectorAll('[data-translate]').forEach(el => {
                const key = el.getAttribute('data-translate');
                if (translations[currentLang][key] !== undefined) el.innerText = translations[currentLang][key];
            });
        }

        function toggleMobileMenu() {
            const menu = document.getElementById('mobile-menu');
            if (!menu) return;
            menu.classList.toggle('hidden');
            menu.classList.toggle('flex');
        }

        const mobileBtn = document.getElementById('mobile-menu-btn');
        if (mobileBtn) mobileBtn.addEventListener('click', toggleMobileMenu);

        const globalScrollBtn = document.getElementById('global-back-to-top');
        if (globalScrollBtn) {
            window.addEventListener('scroll', () => {
                if (window.scrollY > 300) {
                    globalScrollBtn.style.opacity = '1';
                    globalScrollBtn.style.pointerEvents = 'auto';
                } else {
                    globalScrollBtn.style.opacity = '0';
                    globalScrollBtn.style.pointerEvents = 'none';
                }
            });
        }
    </script>
