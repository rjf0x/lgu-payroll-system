<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Dashboard') | {{ $systemSettings['system_name'] }}</title>
    <link rel="icon" type="image/png" href="{{ asset('basey-municipal-seal.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('print-styles')
</head>
<body class="h-full bg-canvas font-sans antialiased">
<a href="#main-content" class="sr-only focus:not-sr-only focus:absolute focus:z-50 focus:bg-surface focus:p-3 focus:text-brand">Skip to content</a>
<div class="flex min-h-dvh flex-col bg-canvas lg:flex-row">
    <div id="navigation-backdrop" hidden aria-hidden="true" class="no-print fixed inset-0 z-40 bg-navy-deep/50 lg:hidden"></div>
    <details id="app-navigation" open data-navigation-user="{{ auth()->id() }}" class="w-full shrink-0 bg-navy text-surface lg:sticky lg:top-0 lg:z-30 lg:h-dvh lg:w-72">
        <summary class="min-h-14 cursor-pointer px-5 py-4 text-sm font-semibold lg:hidden">Navigation <span class="text-on-navy">&middot; Menu</span></summary>
        <div id="navigation-panel" class="flex h-full min-h-0 flex-col" tabindex="-1">
            <div class="flex min-h-20 shrink-0 items-center gap-3 border-b border-white/10 px-5 py-4">
                <a href="{{ route('dashboard') }}" class="group flex min-w-0 flex-1 items-center gap-3 rounded-xl">
                    <x-basey-seal class="size-11" />
                    <div class="min-w-0">
                        <p id="navigation-title" class="break-words text-sm font-semibold leading-5">{{ $systemSettings['system_name'] }}</p>
                        <p class="mt-1 break-words text-xs font-medium uppercase tracking-[0.12em] text-gold-soft">{{ $systemSettings['organization_name'] }}</p>
                    </div>
                </a>
                <button id="navigation-close" type="button" hidden aria-label="Close navigation" class="ui-button ui-button-ghost w-10 px-0 text-white hover:bg-surface/10 lg:hidden">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18" /></svg>
                </button>
            </div>
            <div id="navigation-search-container" hidden class="shrink-0 px-4 pb-1 pt-3">
                <label for="navigation-search" class="sr-only">Find a section</label>
                <div class="relative">
                    <svg class="pointer-events-none absolute left-2.5 top-1/2 h-3.5 w-3.5 -translate-y-1/2 text-on-navy" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><circle cx="8.5" cy="8.5" r="5.5" /><path d="m13 13 4 4" /></svg>
                    <input id="navigation-search" type="search" autocomplete="off" spellcheck="false" placeholder="Search navigation" aria-controls="navigation-links" aria-keyshortcuts="/" class="h-11 w-full min-w-0 rounded-lg border border-on-navy/60 bg-surface/10 py-1.5 pl-8 pr-11 text-sm text-white lg:h-9 lg:pr-9">
                    <button id="navigation-search-clear" type="button" hidden aria-label="Clear navigation search" class="ui-button ui-button-compact ui-button-ghost absolute right-0 top-1/2 w-9 -translate-y-1/2 px-0 text-white hover:bg-surface/10">
                        <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="m6 6 8 8M14 6l-8 8" /></svg>
                    </button>
                </div>
                <p id="navigation-search-status" role="status" aria-live="polite" class="sr-only"></p>
            </div>
            <x-sidebar-navigation />
            <div class="flex shrink-0 items-start gap-3 border-t border-white/10 px-5 py-4 text-sm">
                <span class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-brand-soft/10 font-semibold text-white ring-1 ring-inset ring-white/10" aria-hidden="true">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr(auth()->user()->username, 0, 1)) }}</span>
                <div class="min-w-0">
                    <p class="break-words font-semibold leading-5">{{ auth()->user()->username }}</p>
                    <p class="mt-1 break-words text-xs leading-5 text-on-navy">{{ auth()->user()->roles->pluck('role_name')->implode(', ') ?: 'No role' }}</p>
                    @if ($systemSettings['support_email'])
                        <a href="mailto:{{ $systemSettings['support_email'] }}" class="mt-1 inline-flex min-h-11 items-center text-on-navy underline underline-offset-4">Contact support</a>
                    @endif
                </div>
            </div>
        </div>
    </details>
    <div id="app-workspace" class="flex min-w-0 flex-1 flex-col">
        <header class="app-header sticky top-0 z-20 flex min-h-16 items-center gap-2 border-b border-line bg-surface px-3 py-2 sm:gap-4 sm:px-6 lg:min-h-20 lg:flex-wrap lg:px-8 lg:py-3">
            <button id="navigation-open" type="button" hidden aria-label="Open navigation" aria-controls="navigation-panel" aria-expanded="false" class="ui-button ui-button-secondary no-print px-3 lg:hidden">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16" /></svg>
                <span class="sr-only sm:not-sr-only">Menu</span>
            </button>
            <div class="min-w-0 flex-1 lg:min-w-48 lg:basis-0">
                <p class="hidden text-xs font-semibold uppercase tracking-[0.16em] text-brand lg:block">Municipal Accounting Office<span class="lg:hidden"> · {{ $systemSettings['organization_name'] }}</span></p>
                <h1 class="line-clamp-2 break-words text-base font-semibold leading-tight tracking-tight sm:text-xl xl:line-clamp-none xl:text-2xl xl:leading-normal">@yield('heading', 'Dashboard')</h1>
            </div>
            <div id="besu-status" data-status-url="{{ route('blockchain.status') }}" role="status" aria-live="polite" aria-atomic="true" title="Node connection only. Check a payroll registration for confirmation and integrity." class="ui-status-chip no-print shrink-0">
                <span data-besu-dot aria-hidden="true" class="h-2 w-2 shrink-0 rounded-full bg-muted"></span>
                <span class="sr-only xl:not-sr-only"><span class="hidden 2xl:inline">Hyperledger </span>Besu: <span data-besu-label>Node status unavailable</span></span>
                <span aria-hidden="true" class="ui-besu-short xl:hidden"></span>
            </div>
            <div class="no-print flex shrink-0 items-center justify-end gap-2 sm:gap-3">
                <details id="header-activity" class="relative shrink-0">
                    <summary aria-label="Activity shortcuts" title="Activity shortcuts" class="ui-button ui-button-ghost w-10 list-none px-0 [&::-webkit-details-marker]:hidden">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 6h11M9 12h11M9 18h11M4 6h.01M4 12h.01M4 18h.01" /></svg>
                    </summary>
                    <div class="absolute right-0 top-full z-30 mt-2 w-64 max-w-[calc(100vw-2rem)] rounded-xl border border-line bg-surface p-4 shadow-lg">
                        <p class="mb-3 break-words border-b border-line pb-3 text-sm text-ink xl:hidden">Signed in as <strong>{{ auth()->user()->username }}</strong><span class="block text-xs text-muted">{{ auth()->user()->roles->pluck('role_name')->implode(', ') ?: 'No role assigned' }}</span></p>
                        <h2 class="text-sm font-semibold text-navy">Activity shortcuts</h2>
                        <p class="mb-2 mt-1 text-xs text-muted">Open a queue to see its current status.</p>
                        <nav aria-label="Activity shortcuts" class="flex flex-col gap-1 text-sm">
                            @canany(['payroll.prepare', 'payroll.approve', 'payroll.review', 'payroll.finalize'])
                                <a href="{{ route('dashboard') }}#next-actions-heading" class="flex min-h-11 items-center rounded-lg px-3 font-semibold text-brand hover:bg-brand-soft">View next actions</a>
                            @endcanany
                            @can('payroll.view')
                                <a href="{{ route('payroll-runs.index') }}" class="flex min-h-11 items-center rounded-lg px-3 font-semibold text-brand hover:bg-brand-soft">Payroll history</a>
                            @endcan
                            <a href="{{ route('dashboard') }}" class="flex min-h-11 items-center rounded-lg px-3 font-semibold text-brand hover:bg-brand-soft">Dashboard overview</a>
                        </nav>
                        <form method="POST" action="{{ route('logout') }}" class="mt-3 border-t border-line pt-3 sm:hidden">
                            @csrf
                            <x-button icon="logout" type="submit" class="w-full">Logout</x-button>
                        </form>
                    </div>
                </details>
                <div id="header-profile" class="hidden min-w-0 items-center gap-3 border-l border-line pl-3 sm:flex">
                    <span class="grid h-10 w-10 shrink-0 place-items-center rounded-full bg-brand-soft text-sm font-semibold text-navy ring-1 ring-inset ring-brand-border" aria-hidden="true">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr(auth()->user()->username, 0, 1)) }}</span>
                    <div class="hidden min-w-0 max-w-48 xl:block">
                        <p class="truncate text-sm font-semibold text-ink" title="{{ auth()->user()->username }}">{{ auth()->user()->username }}</p>
                        <p class="truncate text-xs text-muted" title="{{ auth()->user()->roles->pluck('role_name')->implode(', ') ?: 'No role assigned' }}">{{ auth()->user()->roles->pluck('role_name')->implode(', ') ?: 'No role assigned' }}</p>
                    </div>
                </div>
                <form method="POST" action="{{ route('logout') }}" class="hidden shrink-0 sm:block">
                    @csrf
                    <x-button icon="logout" type="submit" aria-label="Logout" class="gap-2 px-3">
                        <span class="hidden lg:inline">Logout</span>
                    </x-button>
                </form>
            </div>
        </header>
        <main id="main-content" tabindex="-1" class="mx-auto w-full min-w-0 max-w-[1600px] flex-1 px-4 py-6 sm:px-6 lg:px-8 lg:py-9">
            <x-page-loader />
            <div data-page-content>
                <x-breadcrumbs />
                <x-form.error-summary />
                <p id="submission-status" role="status" class="sr-only"></p>
                @yield('content')
            </div>
        </main>
    </div>
</div>
<x-confirmation-dialog />
<x-ui.alert-container presentation="toast" />
</body>
</html>
