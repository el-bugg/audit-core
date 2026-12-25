    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ?? 'AuditCore' }}</title>

    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@500;700&display=swap" rel="stylesheet">

    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        base: 'rgb(var(--base) / <alpha-value>)',
                        surface: 'rgb(var(--surface) / <alpha-value>)',
                        ink: 'rgb(var(--ink) / <alpha-value>)',
                        'ink-soft': 'rgb(var(--ink-soft) / <alpha-value>)',
                        muted: 'rgb(var(--muted) / <alpha-value>)',
                        line: 'rgb(var(--line) / <alpha-value>)',
                        accent: {
                            DEFAULT: 'rgb(var(--accent) / <alpha-value>)',
                            strong: 'rgb(var(--accent-strong) / <alpha-value>)',
                            soft: 'rgb(var(--accent-soft) / <alpha-value>)',
                        },
                    },
                    fontFamily: {
                        sans: ['"Plus Jakarta Sans"', 'ui-sans-serif', 'system-ui', 'sans-serif'],
                        mono: ['"JetBrains Mono"', 'ui-monospace', 'SFMono-Regular', 'monospace'],
                    },
                    boxShadow: {
                        card: '0 1px 2px rgb(var(--ink) / 0.04), 0 18px 40px -24px rgb(var(--ink) / 0.18)',
                        lift: '0 24px 48px -20px rgb(var(--ink) / 0.40)',
                        accent: '0 14px 30px -12px rgb(var(--accent) / 0.60)',
                    },
                }
            }
        }
    </script>

    <style>
        /* Token warna 60/30/10: base (60%) : ink (30%) : accent (10%) */
        :root {
            --base: 246 248 251;
            --surface: 255 255 255;
            --ink: 9 23 38;
            --ink-soft: 51 65 85;
            --muted: 100 116 139;
            --line: 226 232 240;
            --accent: 14 165 233;
            --accent-strong: 3 105 161;
            --accent-soft: 224 242 254;
        }

        body {
            font-family: 'Plus Jakarta Sans', ui-sans-serif, system-ui, sans-serif;
            background-color: rgb(var(--base));
            color: rgb(var(--ink));
            -webkit-font-smoothing: antialiased;
        }

        section[id] { scroll-margin-top: 84px; }

        .bg-pattern {
            position: fixed;
            inset: 0;
            z-index: -1;
            pointer-events: none;
            background-image:
                linear-gradient(rgb(var(--line) / .55) 1px, transparent 1px),
                linear-gradient(90deg, rgb(var(--line) / .55) 1px, transparent 1px),
                radial-gradient(46rem 30rem at 88% -8%, rgb(var(--accent) / .12), transparent 60%),
                radial-gradient(40rem 28rem at -8% 22%, rgb(var(--ink) / .05), transparent 60%);
            background-size: 72px 72px, 72px 72px, 100% 100%, 100% 100%;
        }

        .card {
            background-color: rgb(var(--surface));
            border: 1px solid rgb(var(--line));
            border-radius: 1.25rem;
            box-shadow: 0 1px 2px rgb(var(--ink) / .04), 0 18px 40px -24px rgb(var(--ink) / .18);
        }

        .btn-accent {
            background-image: linear-gradient(135deg, rgb(var(--accent)) 0%, rgb(var(--accent-strong)) 100%);
            color: #fff;
            box-shadow: 0 14px 30px -12px rgb(var(--accent) / .60);
            transition: transform .2s ease, filter .2s ease, box-shadow .2s ease;
        }
        .btn-accent:hover { filter: brightness(1.06); transform: translateY(-1px); }

        .nav-link {
            padding: .5rem .75rem;
            border-radius: .6rem;
            font-size: .875rem;
            font-weight: 600;
            color: rgb(var(--ink-soft));
            transition: color .2s, background-color .2s;
        }
        .nav-link:hover { color: rgb(var(--ink)); background: rgb(var(--base)); }

        .eyebrow {
            display: inline-block;
            font-size: .7rem;
            font-weight: 700;
            letter-spacing: .18em;
            text-transform: uppercase;
            color: rgb(var(--accent-strong));
        }

        .step-num {
            display: inline-flex;
            width: 1.5rem;
            height: 1.5rem;
            align-items: center;
            justify-content: center;
            border-radius: .5rem;
            background: rgb(var(--accent-soft));
            border: 1px solid rgb(var(--accent) / .25);
            color: rgb(var(--accent-strong));
            font-family: 'JetBrains Mono', ui-monospace, monospace;
            font-size: .65rem;
            font-weight: 700;
        }

        .input-base {
            width: 100%;
            border-radius: .75rem;
            border: 1px solid rgb(var(--line));
            background: rgb(var(--base));
            padding: .8rem 1rem;
            font-size: .875rem;
            color: rgb(var(--ink));
            transition: border-color .2s, box-shadow .2s, background-color .2s;
        }
        .input-base:focus {
            outline: none;
            border-color: rgb(var(--accent));
            box-shadow: 0 0 0 3px rgb(var(--accent) / .15);
            background: rgb(var(--surface));
        }
        .input-base::placeholder { color: rgb(var(--muted) / .7); }

        .mode-radio:checked + div {
            border-color: rgb(var(--accent));
            background: rgb(var(--accent-soft) / .55);
            box-shadow: 0 0 0 3px rgb(var(--accent) / .15);
        }
        .mode-radio:checked + div .mode-icon {
            background: rgb(var(--accent));
            color: #fff;
            border-color: transparent;
        }

        .laser-line {
            position: absolute;
            width: 100%;
            height: 2px;
            background: rgb(var(--accent));
            box-shadow: 0 0 18px rgb(var(--accent));
            z-index: 50;
            display: none;
            animation: laserScan 1.5s ease-in-out infinite;
        }
        @keyframes laserScan { 0% { top: 0%; opacity: 0; } 50% { opacity: 1; } 100% { top: 100%; opacity: 0; } }

        @keyframes rise { from { opacity: 0; transform: translateY(14px); } to { opacity: 1; transform: translateY(0); } }
        .animate-fade-in-up, .animate-float-up { animation: rise .6s cubic-bezier(.22,.68,.32,1) both; }

        @keyframes floaty { 0%, 100% { transform: translateY(0); } 50% { transform: translateY(-10px); } }
        .animate-float { animation: floaty 7s ease-in-out infinite; }

        ::-webkit-scrollbar { width: 8px; }
        ::-webkit-scrollbar-track { background: rgb(var(--base)); }
        ::-webkit-scrollbar-thumb { background: rgb(var(--line)); border-radius: 4px; }
        ::-webkit-scrollbar-thumb:hover { background: rgb(var(--muted) / .5); }

        .custom-scrollbar::-webkit-scrollbar { width: 6px; }
        .custom-scrollbar::-webkit-scrollbar-track { background: rgb(var(--base)); }
        .custom-scrollbar::-webkit-scrollbar-thumb { background: rgb(var(--accent) / .6); border-radius: 10px; }

        @media print {
            body { background: white; color: black; }
            #printable-report { position: absolute; left: 0; top: 0; width: 100%; border: none; box-shadow: none; overflow: visible !important; max-height: none !important; }
            .no-print, #global-back-to-top { display: none !important; }
            .custom-scrollbar { overflow: visible !important; max-height: none !important; }
        }
    </style>
