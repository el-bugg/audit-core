<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    @include('partials.site-head', ['title' => $member['name'] . ' — AuditCore Leadership'])
</head>
<body class="relative overflow-x-hidden text-ink">
    <div class="bg-pattern"></div>

    @include('partials.site-nav', ['homePrefix' => '/'])

    @php
        $hasPhoto = \App\Support\Leadership::hasPhoto($member);
        $initials = \App\Support\Leadership::initials($member['name']);
        $socials = array_filter(['github' => $member['github'], 'linkedin' => $member['linkedin'], 'instagram' => $member['instagram']]);
    @endphp

    <main class="pt-28 md:pt-36 pb-20 md:pb-24 px-5 sm:px-6">
        <div class="max-w-5xl mx-auto">
            <nav class="flex flex-wrap items-center gap-2 text-xs font-semibold text-muted" aria-label="Breadcrumb">
                <a href="/#contact" class="hover:text-accent-strong transition" data-translate="nav_contact">Contact</a>
                <i class="fa-solid fa-chevron-right text-[9px]"></i>
                <a href="/leadership" class="hover:text-accent-strong transition" data-translate="team_title">Leadership Committee</a>
                <i class="fa-solid fa-chevron-right text-[9px]"></i>
                <span class="text-ink">{{ $member['name'] }}</span>
            </nav>

            <article class="mt-6 card overflow-hidden grid grid-cols-1 md:grid-cols-[minmax(0,0.9fr)_minmax(0,1.1fr)] animate-fade-in-up">
                <div class="relative aspect-[5/4] md:aspect-auto md:min-h-[440px] overflow-hidden border-b md:border-b-0 md:border-r border-line bg-gradient-to-br from-base via-accent-soft/50 to-accent-soft flex items-center justify-center">
                    <span class="absolute left-5 top-5 z-10 font-mono text-[10px] font-bold tracking-widest text-muted/70">0{{ $number }}</span>
                    @if($hasPhoto)
                        <img src="{{ asset($member['photo']) }}" alt="Foto {{ $member['name'] }}" class="h-full w-full object-cover">
                    @else
                        <div class="text-center">
                            <span class="mx-auto flex h-28 w-28 items-center justify-center rounded-full bg-ink text-white text-4xl font-extrabold shadow-lift ring-4 ring-white/70">{{ $initials }}</span>
                            <p class="mt-3 text-[10px] font-semibold uppercase tracking-wider text-muted" data-translate="team_photo_empty">Photo not added yet</p>
                        </div>
                    @endif
                </div>

                <div class="p-6 sm:p-8 md:p-10 flex flex-col">
                    <p class="text-[11px] font-bold uppercase tracking-[0.14em] text-accent-strong" data-translate="team_role_{{ $member['slug'] }}">{{ $member['role']['en'] }}</p>
                    <h1 class="mt-2 text-3xl md:text-4xl font-extrabold text-ink tracking-tight">{{ $member['name'] }}</h1>

                    <dl class="mt-6 grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div class="rounded-xl border border-line bg-base p-4">
                            <dt class="flex items-center gap-2 text-[10px] font-bold uppercase tracking-[0.14em] text-muted">
                                <i class="fa-solid fa-id-card text-xs"></i><span data-translate="lbl_nim">NIM</span>
                            </dt>
                            <dd class="mt-1.5 font-mono text-sm font-bold text-ink">{{ $member['nim'] !== '' ? $member['nim'] : '—' }}</dd>
                        </div>
                        <div class="rounded-xl border border-line bg-base p-4">
                            <dt class="flex items-center gap-2 text-[10px] font-bold uppercase tracking-[0.14em] text-muted">
                                <i class="fa-solid fa-graduation-cap text-xs"></i><span data-translate="lbl_major">Major</span>
                            </dt>
                            <dd class="mt-1.5 text-sm font-bold text-ink" data-translate="team_major_{{ $member['slug'] }}">{{ $member['jurusan']['en'] }}</dd>
                        </div>
                    </dl>

                    <div class="mt-6 rounded-xl border border-line bg-base p-5">
                        <p class="mb-2 text-[10px] font-bold uppercase tracking-[0.14em] text-muted" data-translate="lbl_work">What they worked on</p>
                        <p class="text-sm sm:text-[15px] leading-relaxed text-ink-soft" data-translate="team_work_{{ $member['slug'] }}">{{ $member['work']['en'] }}</p>
                    </div>

                    <div class="mt-auto pt-6">
                        <div class="pt-5 border-t border-line flex flex-wrap items-center justify-between gap-3">
                            <span class="text-[10px] font-bold uppercase tracking-[0.14em] text-muted" data-translate="lbl_social">Links</span>
                            @if(count($socials))
                                <div class="flex flex-wrap items-center gap-2">
                                    @foreach($socials as $network => $url)
                                        <a href="{{ $url }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-2 rounded-lg border border-line bg-surface px-3.5 py-2 text-xs font-bold text-ink-soft hover:border-accent hover:bg-accent-soft hover:text-accent-strong transition">
                                            <i class="fa-brands fa-{{ $network }} text-sm"></i>{{ ucfirst($network) }}
                                        </a>
                                    @endforeach
                                </div>
                            @else
                                <span class="inline-flex items-center gap-1.5 text-xs text-muted/80">
                                    <i class="fa-solid fa-link-slash text-[10px]"></i><span data-translate="team_social_empty">No social links yet</span>
                                </span>
                            @endif
                        </div>
                    </div>
                </div>
            </article>

            <section class="mt-12">
                <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                    <h2 class="text-xl font-extrabold text-ink tracking-tight" data-translate="team_others_title">Other members</h2>
                    <a href="/leadership" class="inline-flex items-center gap-1.5 text-sm font-bold text-accent-strong transition-all hover:gap-2.5">
                        <span data-translate="team_all_btn">All members</span><i class="fa-solid fa-arrow-right text-xs"></i>
                    </a>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    @foreach($others as $other)
                        <a href="/leadership/{{ $other['slug'] }}" class="card p-4 flex items-center gap-4 hover:border-accent/60 hover:-translate-y-0.5 transition-all group" aria-label="Detail {{ $other['name'] }}">
                            @if(\App\Support\Leadership::hasPhoto($other))
                                <img src="{{ asset($other['photo']) }}" alt="Foto {{ $other['name'] }}" class="h-12 w-12 shrink-0 rounded-full object-cover ring-2 ring-line">
                            @else
                                <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-ink text-sm font-extrabold text-white ring-2 ring-line">{{ \App\Support\Leadership::initials($other['name']) }}</span>
                            @endif
                            <div class="min-w-0">
                                <p class="truncate font-bold text-ink">{{ $other['name'] }}</p>
                                <p class="truncate text-[11px] font-bold uppercase tracking-[0.14em] text-accent-strong" data-translate="team_role_{{ $other['slug'] }}">{{ $other['role']['en'] }}</p>
                            </div>
                            <i class="fa-solid fa-arrow-right ml-auto text-xs text-muted transition-colors group-hover:text-accent-strong"></i>
                        </a>
                    @endforeach
                </div>
            </section>

            <div class="mt-10">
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
