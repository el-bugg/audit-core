<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    @include('partials.site-head', ['title' => 'AuditCore - Enterprise Currency Audit'])
</head>
<body class="relative overflow-x-hidden text-ink">

    <div class="bg-pattern"></div>

    <div class="hidden">
        <audio id="sfx-scan" src="https://assets.mixkit.co/active_storage/sfx/2870/2870-preview.mp3"></audio>
        <audio id="sfx-success" src="https://assets.mixkit.co/active_storage/sfx/2000/2000-preview.mp3"></audio>
        <audio id="sfx-error" src="https://assets.mixkit.co/active_storage/sfx/2573/2573-preview.mp3"></audio>
    </div>

    <div id="loading-overlay" class="fixed inset-0 z-[100] hidden bg-surface/90 backdrop-blur-md flex-col items-center justify-center">
        <div class="w-16 h-16 rounded-full border-4 border-line border-t-accent animate-spin mb-6"></div>
        <h2 class="text-xl font-extrabold text-ink tracking-wide" id="loading-text" data-translate="loading_title">INITIALIZING CORE...</h2>
        <p class="text-accent-strong text-xs mt-2.5 font-mono" data-translate="loading_desc">Loading Neural Networks & Feature Matchers</p>
    </div>

    @include('partials.site-nav', ['homePrefix' => ''])

    <section id="home" class="relative pt-28 md:pt-36 pb-16 md:pb-24 px-5 sm:px-6 overflow-hidden">
        <div class="max-w-7xl mx-auto">
            <div class="max-w-3xl mx-auto text-center mb-10 md:mb-14 animate-fade-in-up">
                <span class="inline-flex items-center gap-2 rounded-full border border-line bg-surface px-3.5 py-1.5 text-[11px] font-bold uppercase tracking-wider text-accent-strong shadow-card">
                    <span class="relative flex h-2 w-2">
                        <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-accent opacity-70"></span>
                        <span class="relative inline-flex rounded-full h-2 w-2 bg-accent"></span>
                    </span>
                    <span data-translate="hero_badge">AuditCore Enterprise v2.0 Live</span>
                </span>
                <h1 class="mt-6 text-4xl sm:text-5xl lg:text-6xl font-extrabold text-ink tracking-tight leading-[1.08]">
                    <span data-translate="hero_title_1">Precision Currency Audit</span><br class="hidden sm:block">
                    <span class="text-accent-strong" data-translate="hero_title_2">Powered by Neural Networks</span>
                </h1>
                <p class="mt-5 text-base sm:text-lg text-muted max-w-2xl mx-auto leading-relaxed" data-translate="hero_desc">
                    Deploying advanced computer vision algorithms (ORB/Flann) to digitize and audit physical assets with estimated 72.5% experimental accuracy
                </p>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                <div class="lg:col-span-5 card p-5 sm:p-6">
                    @if(isset($error) || session('error'))
                        <div class="mb-5 flex items-start gap-2.5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-xs font-semibold text-red-700">
                            <i class="fa-solid fa-triangle-exclamation mt-0.5"></i>
                            <span>{{ $error ?? session('error') }}</span>
                        </div>
                    @endif

                    <div class="flex items-center gap-2 mb-3">
                        <span class="step-num">01</span>
                        <span class="text-[11px] font-bold uppercase tracking-wider text-muted" data-translate="step_1">Processing Engine</span>
                    </div>
                    <div class="grid grid-cols-2 gap-3 mb-6">
                        <label class="cursor-pointer">
                            <input type="radio" name="mode_scan_dummy" value="biasa" class="mode-radio sr-only" checked onchange="updateMode('biasa')">
                            <div class="h-full rounded-xl border border-line bg-base p-4 text-center transition-all hover:border-accent/60">
                                <span class="mode-icon mx-auto mb-2.5 flex h-10 w-10 items-center justify-center rounded-lg border border-line bg-surface text-muted transition-colors"><i class="fa-solid fa-bolt"></i></span>
                                <p class="text-sm font-bold text-ink" data-translate="mode_normal">Fast Scan</p>
                                <p class="text-[11px] text-muted mt-1" data-translate="mode_normal_sub">Contour + Shape Analysis</p>
                            </div>
                        </label>
                        <label class="cursor-pointer">
                            <input type="radio" name="mode_scan_dummy" value="premium" class="mode-radio sr-only" onchange="updateMode('premium')">
                            <div class="h-full rounded-xl border border-line bg-base p-4 text-center transition-all hover:border-accent/60">
                                <span class="mode-icon mx-auto mb-2.5 flex h-10 w-10 items-center justify-center rounded-lg border border-line bg-surface text-muted transition-colors"><i class="fa-solid fa-brain"></i></span>
                                <p class="text-sm font-bold text-ink" data-translate="mode_premium">Deep Scan</p>
                                <p class="text-[11px] text-muted mt-1" data-translate="mode_premium_sub">YOLO-seg + Embedding</p>
                            </div>
                        </label>
                    </div>

                    <form action="{{ route('proses.analisa') }}" method="POST" enctype="multipart/form-data" id="upload-form">
                        @csrf
                        <input type="hidden" name="mode" id="selected-mode" value="biasa">
                        <input type="hidden" name="camera_image" id="camera-input">

                        <div class="flex items-center gap-2 mb-3">
                            <span class="step-num">02</span>
                            <span class="text-[11px] font-bold uppercase tracking-wider text-muted" data-translate="step_2">Upload Asset Imagery</span>
                        </div>

                        <div class="relative w-full h-72 sm:h-80 rounded-2xl border-2 border-dashed border-line bg-base flex flex-col items-center justify-center overflow-hidden transition-colors hover:border-accent/70" id="drop-area">
                            @if(!isset($hasil_deteksi))
                                <input type="file" name="foto_koin" id="file-input" class="sr-only" accept="image/*" onchange="previewFile(this)">
                                <div id="placeholder" class="text-center px-6">
                                    <span class="mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-2xl border border-line bg-surface text-accent shadow-card">
                                        <i class="fa-solid fa-cloud-arrow-up text-xl"></i>
                                    </span>
                                    <div class="flex justify-center gap-2.5 mb-3">
                                        <button type="button" onclick="document.getElementById('file-input').click()" class="inline-flex items-center gap-2 rounded-xl border border-line bg-surface px-4 py-2.5 text-xs font-bold text-ink-soft hover:border-accent hover:text-accent-strong transition">
                                            <i class="fa-solid fa-folder-open"></i><span data-translate="btn_gallery">Gallery</span>
                                        </button>
                                        <button type="button" onclick="openCamera()" class="inline-flex items-center gap-2 rounded-xl border border-line bg-surface px-4 py-2.5 text-xs font-bold text-ink-soft hover:border-accent hover:text-accent-strong transition">
                                            <i class="fa-solid fa-camera"></i><span data-translate="btn_camera">Camera</span>
                                        </button>
                                    </div>
                                    <p class="text-[11px] text-muted" data-translate="drop_hint">Drag and drop or click to browse</p>
                                </div>
                                <img id="img-preview" alt="Pratinjau gambar" class="hidden absolute inset-0 w-full h-full object-contain bg-surface cursor-pointer z-10" onclick="document.getElementById('file-input').click()">
                            @else
                                <div class="absolute inset-0 w-full h-full bg-ink flex items-center justify-center p-2">
                                    <img src="{{ $hasil_deteksi['img_final'] }}" alt="Hasil deteksi" class="max-w-full max-h-full object-contain rounded-xl relative z-10">
                                    <div class="bounding-box z-20" style="top: 40%; left: 45%; width: 60px; height: 60px;"></div>
                                    <span class="absolute bottom-3 right-3 z-30 inline-flex items-center gap-2 rounded-full btn-accent px-3.5 py-1.5 text-[10px] font-bold">
                                        <i class="fa-solid fa-crosshairs animate-pulse"></i> AI TARGET LOCKED
                                    </span>
                                </div>
                            @endif
                            <div id="radar-effect" class="laser-line"></div>
                        </div>

                        <button type="submit" onclick="startScanAnim(event)" class="btn-accent w-full mt-5 rounded-2xl py-3.5 font-bold inline-flex items-center justify-center gap-2.5">
                            <i class="fa-solid fa-bolt"></i>
                            <span data-translate="{{ isset($hasil_deteksi) ? 'btn_rescan' : 'btn_scan' }}">
                                {{ isset($hasil_deteksi) ? 'Reset & Rescan System' : 'Initiate Audit Sequence' }}
                            </span>
                        </button>
                    </form>
                </div>

                <div class="lg:col-span-7 space-y-6">
                    <div class="relative overflow-hidden rounded-[1.25rem] bg-ink text-white p-6 sm:p-7 shadow-lift">
                        <div class="absolute -right-16 -top-16 w-56 h-56 rounded-full bg-accent/25 blur-3xl pointer-events-none"></div>
                        <div class="relative flex items-start justify-between gap-4">
                            <div>
                                <p class="flex items-center gap-2 text-[11px] font-bold uppercase tracking-[0.16em] text-white/60">
                                    <span data-translate="wealth_title">Real-time Valuation</span>
                                    <span class="relative flex h-2 w-2">
                                        <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-accent opacity-70"></span>
                                        <span class="relative inline-flex rounded-full h-2 w-2 bg-accent"></span>
                                    </span>
                                </p>
                                <p class="mt-3 font-mono font-extrabold tracking-tight text-white flex items-baseline gap-1.5">
                                    <span class="text-lg text-white/50">Rp</span>
                                    <span id="session-total" class="text-4xl sm:text-5xl">{{ isset($hasil_deteksi) ? number_format($hasil_deteksi['total_rupiah'], 0, ',', '.') : '0' }}</span>
                                </p>
                            </div>
                            <div class="shrink-0 text-center">
                                <span class="mx-auto flex h-11 w-11 items-center justify-center rounded-xl bg-white/10 border border-white/10 text-accent"><i class="fa-solid fa-shield-halved text-lg"></i></span>
                                <p class="mt-1.5 text-[9px] font-bold uppercase tracking-wider text-white/50" data-translate="secure_mode">SECURE ENCLAVE</p>
                            </div>
                        </div>
                        <div id="reset-alert" class="relative mt-5 flex items-center gap-2.5 rounded-xl bg-white/5 border border-white/10 px-3.5 py-2.5 text-xs text-white/65">
                            <i class="fa-solid fa-circle-info text-accent"></i>
                            <span data-translate="reset_alert">Session data is volatile and clears after each audit cycle for security.</span>
                        </div>
                    </div>

                    @if(isset($hasil_deteksi))
                        <div id="printable-report" class="card overflow-hidden animate-float-up">
                            <div class="flex flex-wrap justify-between items-start gap-3 p-5 sm:p-6 border-b border-line">
                                <div>
                                    <h2 class="font-bold text-lg text-ink flex items-center gap-2.5">
                                        <i class="fa-solid fa-file-contract text-accent"></i> Audit Report Generated
                                    </h2>
                                    <p class="mt-1.5 text-[11px] text-muted font-mono flex items-center gap-1.5"><i class="fa-solid fa-fingerprint"></i> ID: ADC-{{ rand(10000,99999) }} • {{ now()->format('Y-m-d H:i:s T') }}</p>
                                </div>
                                <div class="text-left sm:text-right">
                                    <span class="block text-[10px] font-bold uppercase tracking-wider text-muted" data-translate="mode_label">Algorithm Used</span>
                                    <span class="mt-1.5 inline-block rounded-full border border-accent/20 bg-accent-soft px-3 py-1 text-[11px] font-bold text-accent-strong">{{ $hasil_deteksi['metode'] ?? 'HYBRID AUTO' }}</span>
                                </div>
                            </div>

                            <div id="report-scroll-container" class="overflow-y-auto max-h-[420px] custom-scrollbar scroll-smooth">
                                <table class="w-full text-left text-sm">
                                    <thead class="sticky top-0 z-10 bg-base/95 backdrop-blur text-[10px] uppercase tracking-wider text-muted border-b border-line">
                                        <tr>
                                            <th class="px-5 py-3 font-bold" data-translate="th_object">Asset Class</th>
                                            <th class="px-5 py-3 font-bold" data-translate="th_meta">Technical Specs</th>
                                            <th class="px-5 py-3 font-bold text-right" data-translate="th_value">Valuation</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-line">
                                        @foreach($hasil_deteksi['data_rinci'] as $index => $item)
                                            <tr class="hover:bg-base/70 transition-colors">
                                                <td class="px-5 py-4">
                                                    <div class="flex items-center gap-3">
                                                        <span class="h-2 w-2 rounded-full {{ $item['nilai'] > 0 ? 'bg-accent' : 'bg-red-500' }}"></span>
                                                        <span class="font-bold text-ink">{{ $item['jenis'] }}</span>
                                                    </div>
                                                </td>
                                                <td class="px-5 py-4 text-muted text-[11px] font-mono">
                                                    <span class="block">YR: {{ $item['info']['tahun'] ?? 'N/A' }}</span>
                                                    <span class="block mt-0.5">MAT: {{ $item['info']['bahan'] ?? 'Unknown alloy' }}</span>
                                                </td>
                                                <td class="px-5 py-4 text-right">
                                                    <div class="flex items-center justify-end gap-3">
                                                        <span class="font-bold text-ink font-mono coin-value" data-value="{{ $item['nilai'] }}">Rp {{ number_format($item['nilai'], 0, ',', '.') }}</span>
                                                        <span class="no-print flex flex-col gap-1">
                                                            <button type="button" onclick="manualEdit(this, 100)" aria-label="Tambah nilai" class="rounded-md border border-line bg-base px-1.5 py-0.5 text-[10px] text-accent-strong hover:bg-accent hover:text-white hover:border-accent transition"><i class="fa-solid fa-angle-up"></i></button>
                                                            <button type="button" onclick="manualEdit(this, -100)" aria-label="Kurangi nilai" class="rounded-md border border-line bg-base px-1.5 py-0.5 text-[10px] text-muted hover:bg-ink hover:text-white hover:border-ink transition"><i class="fa-solid fa-angle-down"></i></button>
                                                        </span>
                                                    </div>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>

                            <div class="flex flex-wrap items-center justify-between gap-2 p-5 sm:p-6 bg-base border-t border-line">
                                <span class="text-[11px] font-bold uppercase tracking-[0.16em] text-muted" data-translate="total_asset">Total Audit Value</span>
                                <span class="font-mono text-2xl font-extrabold text-ink" id="receipt-total">Rp {{ number_format($hasil_deteksi['total_rupiah'], 0, ',', '.') }}</span>
                            </div>
                        </div>

                        <button type="button" onclick="window.print()" class="w-full inline-flex items-center justify-center gap-2.5 rounded-2xl border border-line bg-surface py-3.5 font-bold text-ink-soft hover:border-accent hover:text-accent-strong transition">
                            <i class="fa-solid fa-file-pdf"></i><span data-translate="btn_download">Export Official Audit (PDF)</span>
                        </button>
                    @else
                        <div class="card min-h-[280px] lg:min-h-[320px] flex flex-col items-center justify-center text-center p-8 border-dashed">
                            <span class="mb-5 flex h-16 w-16 items-center justify-center rounded-2xl border border-accent/20 bg-accent-soft text-accent-strong">
                                <i class="fa-solid fa-satellite-dish text-2xl"></i>
                            </span>
                            <h3 class="text-xl font-bold text-ink mb-2" data-translate="waiting_title">System Standby</h3>
                            <p class="text-muted text-sm max-w-sm leading-relaxed" data-translate="waiting_desc">
                                Awaiting data input. Please upload high-resolution imagery to initialize the valuation matrix.
                            </p>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </section>

    <section id="features" class="py-20 md:py-28 px-5 sm:px-6">
        <div class="max-w-7xl mx-auto">
            <div class="max-w-2xl mb-12 md:mb-16">
                <span class="eyebrow" data-translate="features_badge">// SYSTEM CAPABILITIES //</span>
                <h2 class="mt-3 text-3xl md:text-4xl font-extrabold text-ink tracking-tight" data-translate="features_title">Advanced Audit Features</h2>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                <article class="card p-7 hover:border-accent/60 hover:-translate-y-0.5 transition-all">
                    <div class="flex items-center justify-between mb-5">
                        <span class="flex h-11 w-11 items-center justify-center rounded-xl border border-accent/15 bg-accent-soft text-accent-strong"><i class="fa-solid fa-microchip"></i></span>
                        <span class="font-mono text-xs font-bold text-muted/60">01</span>
                    </div>
                    <h3 class="font-bold text-ink text-lg mb-2" data-translate="feat_1_t">Neural Processing</h3>
                    <p class="text-sm text-muted leading-relaxed" data-translate="feat_1_d">High-speed recognition using optimized ORB algorithms.</p>
                </article>
                <article class="card p-7 hover:border-accent/60 hover:-translate-y-0.5 transition-all">
                    <div class="flex items-center justify-between mb-5">
                        <span class="flex h-11 w-11 items-center justify-center rounded-xl border border-accent/15 bg-accent-soft text-accent-strong"><i class="fa-solid fa-shield-halved"></i></span>
                        <span class="font-mono text-xs font-bold text-muted/60">02</span>
                    </div>
                    <h3 class="font-bold text-ink text-lg mb-2" data-translate="feat_2_t">Secure Enclave</h3>
                    <p class="text-sm text-muted leading-relaxed" data-translate="feat_2_d">Data is processed locally in volatile memory for security.</p>
                </article>
                <article class="card p-7 hover:border-accent/60 hover:-translate-y-0.5 transition-all">
                    <div class="flex items-center justify-between mb-5">
                        <span class="flex h-11 w-11 items-center justify-center rounded-xl border border-accent/15 bg-accent-soft text-accent-strong"><i class="fa-solid fa-chart-line"></i></span>
                        <span class="font-mono text-xs font-bold text-muted/60">03</span>
                    </div>
                    <h3 class="font-bold text-ink text-lg mb-2" data-translate="feat_3_t">Real-time Valuation</h3>
                    <p class="text-sm text-muted leading-relaxed" data-translate="feat_3_d">Instant currency conversion and total asset valuation.</p>
                </article>
            </div>
        </div>
    </section>

    <section id="how-it-works" class="relative overflow-hidden bg-ink py-20 md:py-28 px-5 sm:px-6 text-white">
        <div class="absolute -left-24 top-1/3 w-72 h-72 rounded-full bg-accent/20 blur-3xl pointer-events-none"></div>
        <div class="max-w-7xl mx-auto relative">
            <div class="max-w-2xl mb-12 md:mb-16">
                <span class="text-[11px] font-bold uppercase tracking-[0.18em] text-accent" data-translate="how_badge">// SYSTEM WORKFLOW //</span>
                <h2 class="mt-3 text-3xl md:text-4xl font-extrabold tracking-tight" data-translate="how_title">The AuditCore Protocol</h2>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <article class="rounded-2xl border border-white/10 bg-white/[0.04] p-6 hover:bg-white/[0.07] hover:border-accent/50 transition-colors">
                    <div class="flex items-center justify-between mb-5">
                        <span class="flex h-11 w-11 items-center justify-center rounded-xl border border-white/10 bg-white/5 text-accent"><i class="fa-solid fa-cloud-arrow-up"></i></span>
                        <span class="font-mono text-xs font-bold text-white/35">01</span>
                    </div>
                    <h3 class="font-bold text-white text-base mb-2" data-translate="how_1_t">Data Ingestion</h3>
                    <p class="text-sm text-white/60 leading-relaxed" data-translate="how_1">Secure, encrypted image upload pipeline.</p>
                </article>
                <article class="rounded-2xl border border-white/10 bg-white/[0.04] p-6 hover:bg-white/[0.07] hover:border-accent/50 transition-colors">
                    <div class="flex items-center justify-between mb-5">
                        <span class="flex h-11 w-11 items-center justify-center rounded-xl border border-white/10 bg-white/5 text-accent"><i class="fa-solid fa-wand-magic-sparkles"></i></span>
                        <span class="font-mono text-xs font-bold text-white/35">02</span>
                    </div>
                    <h3 class="font-bold text-white text-base mb-2" data-translate="how_2_t">Pre-processing</h3>
                    <p class="text-sm text-white/60 leading-relaxed" data-translate="how_2">Adaptive Thresholding & Noise Reduction.</p>
                </article>
                <article class="rounded-2xl border border-white/10 bg-white/[0.04] p-6 hover:bg-white/[0.07] hover:border-accent/50 transition-colors">
                    <div class="flex items-center justify-between mb-5">
                        <span class="flex h-11 w-11 items-center justify-center rounded-xl border border-white/10 bg-white/5 text-accent"><i class="fa-solid fa-vector-square"></i></span>
                        <span class="font-mono text-xs font-bold text-white/35">03</span>
                    </div>
                    <h3 class="font-bold text-white text-base mb-2" data-translate="how_3_t">Segmentation</h3>
                    <p class="text-sm text-white/60 leading-relaxed" data-translate="how_3">Advanced Contour & Shape Extraction.</p>
                </article>
                <article class="rounded-2xl border border-white/10 bg-white/[0.04] p-6 hover:bg-white/[0.07] hover:border-accent/50 transition-colors">
                    <div class="flex items-center justify-between mb-5">
                        <span class="flex h-11 w-11 items-center justify-center rounded-xl border border-white/10 bg-white/5 text-accent"><i class="fa-solid fa-fingerprint"></i></span>
                        <span class="font-mono text-xs font-bold text-white/35">04</span>
                    </div>
                    <h3 class="font-bold text-white text-base mb-2" data-translate="how_4_t">Valuation</h3>
                    <p class="text-sm text-white/60 leading-relaxed" data-translate="how_4">MobileNetV3 Embedding Matching & Coin Catalog.</p>
                </article>
            </div>
        </div>
    </section>

    <section id="reviews" class="py-20 md:py-28 px-5 sm:px-6">
        <div class="max-w-4xl mx-auto">
            <div class="text-center mb-10">
                <span class="eyebrow" data-translate="reviews_badge">// FEEDBACK //</span>
                <h2 class="mt-3 text-3xl md:text-4xl font-extrabold text-ink tracking-tight" data-translate="review_title">User Testimonials</h2>
                <p class="mt-3 text-muted" data-translate="review_desc">What users say about AuditCore</p>
            </div>

            <div id="review-list" class="grid gap-4 mb-10"></div>

            <div class="card p-6 sm:p-8">
                <h3 class="font-bold text-lg text-ink mb-6 flex items-center gap-2.5">
                    <i class="fa-solid fa-comment-dots text-accent"></i>
                    <span data-translate="add_review">Submit Your Experience</span>
                </h3>
                <form id="review-form" onsubmit="submitReview(event)" class="space-y-5">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                        <div>
                            <label for="review-name" class="block text-[11px] font-bold uppercase tracking-wider text-muted mb-2" data-translate="lbl_identity">Identity</label>
                            <input id="review-name" type="text" placeholder="Name / Company" class="input-base" required>
                        </div>
                        <div>
                            <label for="review-rating" class="block text-[11px] font-bold uppercase tracking-wider text-muted mb-2" data-translate="lbl_rating">Satisfaction Rating</label>
                            <select id="review-rating" class="input-base appearance-none">
                                <option value="5">★★★★★ (Excellent)</option>
                                <option value="4">★★★★☆ (Very Good)</option>
                                <option value="3">★★★☆☆ (Average)</option>
                            </select>
                        </div>
                    </div>
                    <div>
                        <label for="review-text" class="block text-[11px] font-bold uppercase tracking-wider text-muted mb-2" data-translate="lbl_feedback">Feedback</label>
                        <textarea id="review-text" rows="4" placeholder="Share your operational experience..." class="input-base resize-none" required></textarea>
                    </div>
                    <button type="submit" class="btn-accent w-full sm:w-auto rounded-xl px-7 py-3.5 text-sm font-bold" data-translate="btn_post_review">Post Verified Review</button>
                </form>
            </div>
        </div>
    </section>

    <section id="contact" class="py-20 md:py-28 px-5 sm:px-6 bg-surface border-y border-line">
        <div class="max-w-5xl mx-auto text-center">
            <span class="eyebrow" data-translate="contact_badge">// CONTACT //</span>
            <h2 class="mt-3 text-3xl md:text-4xl font-extrabold text-ink tracking-tight" data-translate="contact_title">Contact Support Protocol</h2>
            <p class="mt-3 text-muted max-w-2xl mx-auto" data-translate="contact_desc">Encountered an anomaly? Reach the team through the GitHub repository.</p>

            <div class="mt-10 grid grid-cols-1 sm:grid-cols-3 gap-4 text-left">
                <a href="https://github.com/el-bugg/audit-core" target="_blank" rel="noopener noreferrer" class="card p-6 hover:border-accent/60 transition-colors group">
                    <span class="mb-4 inline-flex h-10 w-10 items-center justify-center rounded-xl border border-accent/15 bg-accent-soft text-accent-strong"><i class="fa-brands fa-github text-lg"></i></span>
                    <h3 class="font-bold text-ink" data-translate="contact_repo_t">Repository</h3>
                    <p class="mt-1 text-sm text-muted" data-translate="contact_repo_d">AuditCore source code on GitHub.</p>
                    <p class="mt-3 font-mono text-xs font-semibold text-accent-strong break-all">github.com/el-bugg/audit-core</p>
                </a>
                <div class="card p-6">
                    <span class="mb-4 inline-flex h-10 w-10 items-center justify-center rounded-xl border border-accent/15 bg-accent-soft text-accent-strong"><i class="fa-solid fa-graduation-cap text-lg"></i></span>
                    <h3 class="font-bold text-ink" data-translate="contact_inst_t">Institution</h3>
                    <p class="mt-1 text-sm text-muted">Universitas Bumigora</p>
                    <p class="mt-3 text-xs font-semibold text-ink-soft" data-translate="contact_inst_d">Computer Science Study Program</p>
                </div>
                <div class="card p-6">
                    <span class="mb-4 inline-flex h-10 w-10 items-center justify-center rounded-xl border border-accent/15 bg-accent-soft text-accent-strong"><i class="fa-solid fa-location-dot text-lg"></i></span>
                    <h3 class="font-bold text-ink" data-translate="contact_loc_t">Location</h3>
                    <p class="mt-1 text-sm text-muted">Mataram, Nusa Tenggara Barat</p>
                    <p class="mt-3 text-xs font-semibold text-ink-soft" data-translate="contact_loc_d">Indonesia</p>
                </div>
            </div>

            <div class="mt-4 card p-6 sm:p-7 text-left flex flex-col sm:flex-row sm:items-center gap-5 border-accent/25 bg-gradient-to-r from-accent-soft/60 via-surface to-surface">
                <span class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-xl border border-accent/15 bg-accent-soft text-accent-strong"><i class="fa-solid fa-users text-lg"></i></span>
                <div class="flex-1">
                    <p class="text-[10px] font-bold uppercase tracking-[0.14em] text-accent-strong" data-translate="team_badge">// LEADERSHIP COMMITTEE //</p>
                    <h3 class="mt-1 text-lg font-extrabold text-ink tracking-tight" data-translate="team_title">Leadership Committee</h3>
                    <p class="mt-1 text-sm text-muted leading-relaxed" data-translate="team_cta_desc">Meet the team behind AuditCore — see each member's profile and what they worked on.</p>
                </div>
                <a href="/leadership" class="btn-accent inline-flex items-center justify-center gap-2 rounded-xl px-5 py-3 text-sm font-bold shrink-0">
                    <span data-translate="team_cta_btn">See details</span>
                    <i class="fa-solid fa-arrow-right text-xs"></i>
                </a>
            </div>
        </div>
    </section>


    @include('partials.site-footer')

    <div id="camera-modal" class="fixed inset-0 z-[100] hidden flex-col items-center justify-center bg-ink/95 p-4 backdrop-blur-xl">
        <div class="relative w-full max-w-md bg-surface rounded-3xl overflow-hidden shadow-lift border border-line">
            <div class="relative aspect-[3/4] bg-ink">
                <video id="video-feed" class="w-full h-full object-cover" autoplay playsinline muted></video>
                <div class="absolute inset-0 border-2 border-accent/40 grid grid-cols-2 pointer-events-none"></div>
            </div>
            <canvas id="canvas-capture" class="hidden"></canvas>
            <div class="p-6 flex justify-between items-center bg-base border-t border-line">
                <button type="button" onclick="closeCamera()" class="p-3 text-muted hover:text-ink transition flex flex-col items-center gap-1 text-[11px] font-semibold"><i class="fa-solid fa-xmark text-lg"></i><span data-translate="btn_cancel">Cancel</span></button>
                <button type="button" onclick="capturePhoto()" aria-label="Ambil foto" class="w-16 h-16 rounded-full border-2 border-accent flex items-center justify-center hover:bg-accent-soft transition"><span class="w-11 h-11 rounded-full bg-accent"></span></button>
                <button type="button" onclick="switchCamera()" class="p-3 text-muted hover:text-ink transition flex flex-col items-center gap-1 text-[11px] font-semibold"><i class="fa-solid fa-rotate text-lg"></i><span data-translate="btn_flip">Flip</span></button>
            </div>
        </div>
    </div>

    <script>
        // --- 1. LANGUAGE CONFIGURATION ---
        let currentLang = 'en';
        const translations = {
            id: {
                nav_subtitle: "Solusi Audit Enterprise",
                nav_home: "Beranda", nav_features: "Fitur", nav_how: "Proses", nav_reviews: "Ulasan", nav_contact: "Kontak", nav_reset: "Reset Sistem",
                hero_badge: "AuditCore Enterprise v2.0 Live",
                hero_title_1: "Audit Aset Mata Uang", hero_title_2: "Otomatis & Presisi",
                hero_desc: "Terapkan algoritma computer vision canggih (ORB/Flann) untuk mendigitalkan dan mengaudit aset fisik dengan estimasi akurasi eksperimental ~70%.",
                step_1: "Mesin Pemrosesan", mode_normal: "Pindai Cepat", mode_normal_sub: "Analisis Kontur & Bentuk", mode_premium: "Pindai Mendalam", mode_premium_sub: "YOLO-seg + Embedding",
                step_2: "Unggah Citra Aset", btn_gallery: "Galeri", btn_camera: "Kamera", drop_hint: "Tarik dan lepas, atau pilih sumber gambar",
                btn_scan: "Inisiasi Sekuens Audit", btn_rescan: "Reset & Pindai Ulang Sistem",
                loading_title: "MEMULAI INTI...", loading_desc: "Memuat Jaringan Saraf & Pencocok Fitur",
                wealth_title: "Valuasi Real-time", secure_mode: "ENKLAVE AMAN", reset_alert: "Data sesi bersifat volatile dan dihapus setelah setiap siklus audit demi keamanan.",
                mode_label: "Algoritma Digunakan", th_object: "Kelas Aset", th_meta: "Spesifikasi Teknis", th_value: "Valuasi", total_asset: "Total Nilai Audit",
                btn_download: "Ekspor Audit Resmi (PDF)",
                waiting_title: "Sistem Siaga", waiting_desc: "Menunggu input data. Silakan unggah citra resolusi tinggi untuk menginisialisasi matriks valuasi.",
                features_badge: "// KEMAMPUAN SISTEM //", features_title: "Fitur Audit Lanjutan",
                feat_1_t: "Pemrosesan Neural", feat_1_d: "Deteksi koin memakai YOLOv8-seg ONNX dan pengenalan berbasis embedding MobileNetV3.",
                feat_2_t: "Enklave Aman", feat_2_d: "Data diproses lokal di memori volatile dan dihapus setelah setiap siklus.",
                feat_3_t: "Valuasi Real-time", feat_3_d: "Konversi mata uang instan dan valuasi total aset.",
                how_badge: "// ALUR KERJA SISTEM //", how_title: "Protokol AuditCore",
                how_1_t: "Penerimaan Data", how_1: "Saluran unggah citra terenkripsi dan aman.",
                how_2_t: "Pra-pemrosesan", how_2: "Adaptive Thresholding & Pengurangan Noise.",
                how_3_t: "Segmentasi", how_3: "Ekstraksi Kontur & Bentuk Tingkat Lanjut.",
                how_4_t: "Valuasi", how_4: "Pencocokan Embedding MobileNetV3 & Katalog Koin.",
                reviews_badge: "// MASUKAN //", review_title: "Testimoni Pengguna", review_desc: "Apa kata pengguna tentang AuditCore",
                add_review: "Kirim Pengalaman Anda", lbl_identity: "Identitas", lbl_rating: "Rating Kepuasan", lbl_feedback: "Umpan Balik", btn_post_review: "Kirim Ulasan Terverifikasi",
                review_empty_title: "Belum ada ulasan", review_empty_desc: "Jadilah yang pertama berbagi pengalaman setelah mencoba AuditCore.",
                verified_client: "Pengguna Terverifikasi", review_posted: "Ulasan berhasil dikirim.",
                contact_badge: "// KONTAK //", contact_title: "Kanal Informasi", contact_desc: "Ada pertanyaan, masukan, atau temuan bug? Hubungi kami lewat repositori GitHub.",
                contact_repo_t: "Repositori", contact_repo_d: "Kode sumber AuditCore di GitHub.",
                contact_inst_t: "Institusi", contact_inst_d: "Program Studi Ilmu Komputer",
                contact_loc_t: "Lokasi", contact_loc_d: "Indonesia",
                team_badge: "// KOMITE KEPEMIMPINAN //", team_title: "Leadership Committee", team_desc: "Tim di balik AuditCore — mahasiswa Ilmu Komputer Universitas Bumigora.",
                lbl_nim: "NIM", lbl_major: "Jurusan", lbl_work: "Yang dikerjakan", lbl_social: "Tautan",
                team_photo_empty: "Foto belum ditambahkan", team_social_empty: "Tautan sosial belum ditambahkan",
                team_cta_desc: "Kenali tim di balik AuditCore — lihat profil tiap anggota dan apa yang mereka kerjakan.", team_cta_btn: "Lihat selengkapnya",
                camera_denied: "Akses kamera ditolak", need_image: "Unggah gambar terlebih dahulu", btn_cancel: "Batal", btn_flip: "Balik",
                footer_engineered: "Dikembangkan oleh Ahmad, Anggil, & Haura."
            },
            en: {
                nav_subtitle: "Enterprise Audit Solution",
                nav_home: "Home", nav_features: "Features", nav_how: "Process", nav_reviews: "Reviews", nav_contact: "Contact", nav_reset: "Reset System",
                hero_badge: "AuditCore Enterprise v2.0 Live",
                hero_title_1: "Precision Currency Audit", hero_title_2: "Powered by Neural Networks",
                hero_desc: "Deploying advanced computer vision algorithms (ORB/Flann) to digitize and audit physical assets with estimated ~70% experimental accuracy.",
                step_1: "Processing Engine", mode_normal: "Fast Scan", mode_normal_sub: "Contour + Shape Analysis", mode_premium: "Deep Scan", mode_premium_sub: "YOLO-seg + Embedding",
                step_2: "Upload Asset Imagery", btn_gallery: "Gallery", btn_camera: "Camera", drop_hint: "Drag and drop or click to browse",
                btn_scan: "Initiate Audit Sequence", btn_rescan: "Reset & Rescan System",
                loading_title: "INITIALIZING CORE...", loading_desc: "Loading Neural Networks & Feature Matchers",
                wealth_title: "Real-time Valuation", secure_mode: "SECURE ENCLAVE", reset_alert: "Session data is volatile and clears after each audit cycle for security.",
                mode_label: "Algorithm Used", th_object: "Asset Class", th_meta: "Technical Specs", th_value: "Valuation", total_asset: "Total Audit Value",
                btn_download: "Export Official Audit (PDF)",
                waiting_title: "System Standby", waiting_desc: "Awaiting data input. Please upload high-resolution imagery to initialize the valuation matrix.",
                features_badge: "// SYSTEM CAPABILITIES //", features_title: "Advanced Audit Features",
                feat_1_t: "Neural Processing", feat_1_d: "Coin detection with YOLOv8-seg ONNX and MobileNetV3 embedding recognition.",
                feat_2_t: "Secure Enclave", feat_2_d: "Data is processed locally in volatile memory and cleared after each cycle.",
                feat_3_t: "Real-time Valuation", feat_3_d: "Instant currency conversion and total asset valuation.",
                how_badge: "// SYSTEM WORKFLOW //", how_title: "The AuditCore Protocol",
                how_1_t: "Data Ingestion", how_1: "Secure, encrypted image upload pipeline.",
                how_2_t: "Pre-processing", how_2: "Adaptive Thresholding & Noise Reduction.",
                how_3_t: "Segmentation", how_3: "Advanced Contour & Shape Extraction.",
                how_4_t: "Valuation", how_4: "MobileNetV3 Embedding Matching & Coin Catalog.",
                reviews_badge: "// FEEDBACK //", review_title: "User Testimonials", review_desc: "What users say about AuditCore",
                add_review: "Submit Your Experience", lbl_identity: "Identity", lbl_rating: "Satisfaction Rating", lbl_feedback: "Feedback", btn_post_review: "Post Verified Review",
                review_empty_title: "No reviews yet", review_empty_desc: "Be the first to share your experience after trying AuditCore.",
                verified_client: "Verified User", review_posted: "Review submitted successfully.",
                contact_badge: "// CONTACT //", contact_title: "Contact Support Protocol", contact_desc: "Encountered an anomaly? Reach the team through the GitHub repository.",
                contact_repo_t: "Repository", contact_repo_d: "AuditCore source code on GitHub.",
                contact_inst_t: "Institution", contact_inst_d: "Computer Science Study Program",
                contact_loc_t: "Location", contact_loc_d: "Indonesia",
                team_badge: "// LEADERSHIP COMMITTEE //", team_title: "Leadership Committee", team_desc: "The team behind AuditCore — Computer Science students at Universitas Bumigora.",
                lbl_nim: "NIM", lbl_major: "Major", lbl_work: "What they worked on", lbl_social: "Links",
                team_photo_empty: "Photo not added yet", team_social_empty: "No social links yet",
                team_cta_desc: "Meet the team behind AuditCore — see each member's profile and what they worked on.", team_cta_btn: "See details",
                camera_denied: "Camera access denied", need_image: "Please upload an image first", btn_cancel: "Cancel", btn_flip: "Flip",
                footer_engineered: "Engineered by Ahmad, Anggil, & Haura."
            }
        };

        function t(key) {
            return (translations[currentLang] && translations[currentLang][key]) || key;
        }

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
            loadReviews();
        }

        // --- 2. MOBILE MENU ---
        const mobileBtn = document.getElementById('mobile-menu-btn');
        const mobileMenu = document.getElementById('mobile-menu');

        function toggleMobileMenu() {
            mobileMenu.classList.toggle('hidden');
            mobileMenu.classList.toggle('flex');
        }

        if (mobileBtn) {
            mobileBtn.addEventListener('click', toggleMobileMenu);
        }

        // --- 3. CAMERA & UPLOAD LOGIC ---
        const modal = document.getElementById('camera-modal');
        const video = document.getElementById('video-feed');
        const canvas = document.getElementById('canvas-capture');
        let stream = null;
        let facingMode = 'environment';

        async function startStream() {
            if (stream) stream.getTracks().forEach(t => t.stop());
            stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: { ideal: facingMode } } });
            video.srcObject = stream;
        }

        async function openCamera() {
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            try {
                facingMode = 'environment';
                await startStream();
            } catch (err) {
                alert(t('camera_denied'));
                closeCamera();
            }
        }

        function closeCamera() {
            if (stream) stream.getTracks().forEach(t => t.stop());
            stream = null;
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }

        async function switchCamera() {
            facingMode = facingMode === 'environment' ? 'user' : 'environment';
            try {
                await startStream();
            } catch (err) {
                // kamera alternatif tidak tersedia, pertahankan stream sebelumnya bila masih ada
            }
        }

        function capturePhoto() {
            const width = video.videoWidth || 720;
            const height = video.videoHeight || 960;
            canvas.width = width;
            canvas.height = height;
            canvas.getContext('2d').drawImage(video, 0, 0, width, height);
            const dataUrl = canvas.toDataURL('image/jpeg', 0.92);
            const preview = document.getElementById('img-preview');
            const placeholder = document.getElementById('placeholder');
            const dropArea = document.getElementById('drop-area');
            if (preview) { preview.src = dataUrl; preview.classList.remove('hidden'); }
            if (placeholder) placeholder.classList.add('hidden');
            if (dropArea) dropArea.classList.add('border-accent');
            document.getElementById('camera-input').value = dataUrl;
            closeCamera();
        }

        function showPreview(dataUrl) {
            const preview = document.getElementById('img-preview');
            const placeholder = document.getElementById('placeholder');
            const dropArea = document.getElementById('drop-area');
            if (preview) { preview.src = dataUrl; preview.classList.remove('hidden'); }
            if (placeholder) placeholder.classList.add('hidden');
            if (dropArea) dropArea.classList.add('border-accent');
        }

        function previewFile(input) {
            const file = input.files && input.files[0];
            if (!file) return;
            const reader = new FileReader();
            reader.onload = function(e) { showPreview(e.target.result); };
            reader.readAsDataURL(file);
        }

        (function initDropZone() {
            const zone = document.getElementById('drop-area');
            const input = document.getElementById('file-input');
            if (!zone || !input) return;
            ['dragenter', 'dragover'].forEach(ev => zone.addEventListener(ev, e => {
                e.preventDefault();
                zone.classList.add('border-accent', 'bg-accent-soft/40');
            }));
            ['dragleave', 'drop'].forEach(ev => zone.addEventListener(ev, e => {
                e.preventDefault();
                zone.classList.remove('border-accent', 'bg-accent-soft/40');
            }));
            zone.addEventListener('drop', e => {
                const file = e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files[0];
                if (!file) return;
                const dt = new DataTransfer();
                dt.items.add(file);
                input.files = dt.files;
                previewFile(input);
            });
        })();

        function startScanAnim(e) {
            const fileInput = document.getElementById('file-input');
            const camInput = document.getElementById('camera-input');
            if (fileInput && !fileInput.value && !(camInput && camInput.value)) {
                alert(t('need_image'));
                e.preventDefault();
                return;
            }
            const overlay = document.getElementById('loading-overlay');
            if (overlay) overlay.classList.remove('hidden');
        }

        function updateMode(val) { document.getElementById('selected-mode').value = val; }

        // --- 4. VALUATION LOGIC (PERSISTENT) ---
        window.onload = function() {
            loadReviews();

            let serverVal = null;
            @if(isset($hasil_deteksi))
                serverVal = {{ $hasil_deteksi['total_rupiah'] }};
                sessionStorage.setItem('sessionWealth', serverVal);
                const sfx = document.getElementById('sfx-success');
                if (sfx) { const p = sfx.play(); if (p && p.catch) p.catch(function() {}); }
            @endif

            const savedWealth = sessionStorage.getItem('sessionWealth');
            let displayVal = 0;
            if (serverVal !== null) {
                displayVal = serverVal;
            } else if (savedWealth) {
                displayVal = savedWealth;
            }
            document.getElementById('session-total').innerText = new Intl.NumberFormat('id-ID').format(displayVal);
        };

        function formatRupiah(value) {
            return 'Rp ' + new Intl.NumberFormat('id-ID').format(value);
        }

        function manualEdit(btn, delta) {
            const row = btn.closest('tr');
            if (!row) return;
            const cell = row.querySelector('.coin-value');
            if (!cell) return;
            const next = Math.max(0, parseInt(cell.dataset.value || '0', 10) + delta);
            cell.dataset.value = next;
            cell.innerText = formatRupiah(next);

            const total = Array.from(document.querySelectorAll('.coin-value'))
                .reduce((sum, el) => sum + parseInt(el.dataset.value || '0', 10), 0);
            const receipt = document.getElementById('receipt-total');
            if (receipt) receipt.innerText = formatRupiah(total);
            document.getElementById('session-total').innerText = new Intl.NumberFormat('id-ID').format(total);
            sessionStorage.setItem('sessionWealth', total);
        }

        // --- 5. REVIEWS SYSTEM ---
        function escapeHtml(value) {
            return String(value).replace(/[&<>"']/g, ch => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ch]));
        }

        function loadReviews() {
            const list = document.getElementById('review-list');
            if (!list) return;
            const reviews = JSON.parse(localStorage.getItem('auditcore_reviews_light')) || [];

            if (reviews.length === 0) {
                list.innerHTML = `
                    <div class="card p-8 text-center">
                        <span class="mx-auto mb-4 flex h-12 w-12 items-center justify-center rounded-2xl border border-accent/15 bg-accent-soft text-accent-strong"><i class="fa-regular fa-comment-dots"></i></span>
                        <h3 class="font-bold text-ink">${escapeHtml(t('review_empty_title'))}</h3>
                        <p class="mt-1.5 text-sm text-muted">${escapeHtml(t('review_empty_desc'))}</p>
                    </div>`;
                return;
            }

            list.innerHTML = '';
            reviews.forEach(r => {
                const card = document.createElement('div');
                card.className = 'card p-6 animate-fade-in-up';
                const stars = Math.max(1, Math.min(5, parseInt(r.rating, 10) || 5));
                card.innerHTML = `
                    <div class="flex items-center gap-4 mb-4">
                        <span class="flex h-11 w-11 items-center justify-center rounded-full bg-ink text-white font-bold text-sm">${escapeHtml(String(r.name).substring(0, 2).toUpperCase())}</span>
                        <div>
                            <h4 class="font-bold text-ink">${escapeHtml(r.name)} <span class="text-muted text-xs font-medium ml-1.5">${escapeHtml(t('verified_client'))}</span></h4>
                            <div class="text-accent text-sm mt-0.5">${'★'.repeat(stars)}</div>
                        </div>
                    </div>
                    <p class="text-ink-soft text-sm leading-relaxed">"${escapeHtml(r.text)}"</p>`;
                list.prepend(card);
            });
        }

        function submitReview(e) {
            e.preventDefault();
            const name = document.getElementById('review-name').value.trim();
            const rating = document.getElementById('review-rating').value;
            const text = document.getElementById('review-text').value.trim();

            if (!name || !text) return;

            const review = { name, rating, text, date: new Date().toISOString() };
            const reviews = JSON.parse(localStorage.getItem('auditcore_reviews_light')) || [];
            reviews.push(review);
            localStorage.setItem('auditcore_reviews_light', JSON.stringify(reviews));

            document.getElementById('review-form').reset();
            loadReviews();
            alert(t('review_posted'));
        }

        // --- 6. SCROLL BACK TO TOP ---
        const globalScrollBtn = document.getElementById('global-back-to-top');
        window.addEventListener('scroll', () => {
            if (window.scrollY > 300) {
                globalScrollBtn.style.opacity = '1';
                globalScrollBtn.style.pointerEvents = 'auto';
            } else {
                globalScrollBtn.style.opacity = '0';
                globalScrollBtn.style.pointerEvents = 'none';
            }
        });
    </script>
</body>
</html>
