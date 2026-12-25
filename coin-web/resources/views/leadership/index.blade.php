<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    @include('partials.site-head', ['title' => 'Leadership Committee — AuditCore'])
</head>
<body class="relative overflow-x-hidden text-ink">
    <div class="bg-pattern"></div>

    @include('partials.site-nav', ['homePrefix' => '/'])

    <main class="pt-28 md:pt-36 pb-20 md:pb-24 px-5 sm:px-6">
        <div class="max-w-6xl mx-auto">
            <div class="max-w-2xl mx-auto text-center mb-12 md:mb-16 animate-fade-in-up">
                <span class="eyebrow" data-translate="team_badge">// LEADERSHIP COMMITTEE //</span>
                <h1 class="mt-3 text-3xl md:text-4xl font-extrabold text-ink tracking-tight" data-translate="team_title">Leadership Committee</h1>
                <p class="mt-3 text-muted" data-translate="team_desc">The team behind AuditCore — Computer Science students at Universitas Bumigora.</p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
                @foreach($members as $i => $member)
                    @php $socials = array_filter(['github' => $member['github'], 'linkedin' => $member['linkedin'], 'instagram' => $member['instagram']]); @endphp
                    <a href="/leadership/{{ $member['slug'] }}" class="card overflow-hidden flex flex-col hover:border-accent/60 hover:-translate-y-0.5 transition-all group" aria-label="Detail {{ $member['name'] }}">
                        <div class="relative aspect-[5/4] overflow-hidden border-b border-line bg-gradient-to-br from-base via-accent-soft/50 to-accent-soft flex items-center justify-center">
                            <span class="absolute left-4 top-4 z-10 font-mono text-[10px] font-bold tracking-widest text-muted/70">0{{ $i + 1 }}</span>
                            @if(\App\Support\Leadership::hasPhoto($member))
                                <img src="{{ asset($member['photo']) }}" alt="Foto {{ $member['name'] }}" class="h-full w-full object-cover">
                            @else
                                <div class="text-center">
                                    <span class="mx-auto flex h-24 w-24 items-center justify-center rounded-full bg-ink text-white text-3xl font-extrabold shadow-lift ring-4 ring-white/70">{{ \App\Support\Leadership::initials($member['name']) }}</span>
                                    <p class="mt-3 text-[10px] font-semibold uppercase tracking-wider text-muted" data-translate="team_photo_empty">Photo not added yet</p>
                                </div>
                            @endif
                        </div>

                        <div class="p-6 flex flex-col flex-1">
                            <h2 class="text-xl font-extrabold text-ink tracking-tight">{{ $member['name'] }}</h2>
                            <p class="mt-1 text-[11px] font-bold uppercase tracking-[0.14em] text-accent-strong" data-translate="team_role_{{ $member['slug'] }}">{{ $member['role']['en'] }}</p>

                            <dl class="mt-5 space-y-2.5 text-sm">
                                <div class="flex items-center gap-2.5">
                                    <i class="fa-solid fa-id-card w-4 text-center text-xs text-muted/70"></i>
                                    <dt class="text-[11px] font-bold uppercase tracking-wider text-muted" data-translate="lbl_nim">NIM</dt>
                                    <dd class="ml-auto font-mono text-xs font-bold text-ink">{{ $member['nim'] !== '' ? $member['nim'] : '—' }}</dd>
                                </div>
                                <div class="flex items-center gap-2.5">
                                    <i class="fa-solid fa-graduation-cap w-4 text-center text-xs text-muted/70"></i>
                                    <dt class="text-[11px] font-bold uppercase tracking-wider text-muted" data-translate="lbl_major">Major</dt>
                                    <dd class="ml-auto text-xs font-bold text-ink" data-translate="team_major_{{ $member['slug'] }}">{{ $member['jurusan']['en'] }}</dd>
                                </div>
                            </dl>

                            <div class="mt-auto pt-5">
                                <div class="pt-5 border-t border-line flex items-center justify-between gap-3">
                                    <span class="text-[10px] font-bold uppercase tracking-[0.14em] text-muted" data-translate="lbl_social">Links</span>
                                    @if(count($socials))
                                        <span class="flex items-center gap-2 text-sm text-accent-strong">
                                            @foreach($socials as $network => $url)
                                                <i class="fa-brands fa-{{ $network }}"></i>
                                            @endforeach
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1.5 text-xs text-muted/80">
                                            <i class="fa-solid fa-link-slash text-[10px]"></i><span data-translate="team_social_empty">No social links yet</span>
                                        </span>
                                    @endif
                                </div>
                            </div>
                        </div>

                        <div class="px-6 py-4 border-t border-line bg-base flex items-center justify-between gap-3">
                            <span class="text-sm font-bold text-accent-strong" data-translate="team_detail_btn">View details</span>
                            <i class="fa-solid fa-arrow-right text-xs text-accent-strong transition-transform group-hover:translate-x-1"></i>
                        </div>
                    </a>
                @endforeach
            </div>

            <div class="mt-10 text-center">
                <a href="/#contact" class="inline-flex items-center gap-2 rounded-full border border-line bg-surface px-5 py-2.5 text-sm font-bold text-ink-soft hover:border-accent hover:text-accent-strong transition">
                    <i class="fa-solid fa-arrow-left text-xs"></i><span data-translate="team_back">Back to Contact</span>
                </a>
            </div>
        </div>
    </main>

    @include('partials.site-footer')
    @include('partials.site-scripts')
</body>
</html>
