<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign in | {{ $systemSettings['system_name'] }}</title>
    <link rel="icon" type="image/png" href="{{ asset('basey-municipal-seal.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="login-page min-h-dvh bg-canvas font-sans antialiased">
    <x-page-loader class="mx-auto max-w-6xl px-4 pt-8 sm:px-8" />
    <main data-page-content class="flex min-h-dvh items-center justify-center px-4 py-8 sm:px-8">
        <div class="w-full max-w-6xl">
            <div class="grid overflow-hidden rounded-xl border border-line border-t-4 border-t-gold bg-surface shadow-sm lg:grid-cols-[0.95fr_1.05fr]">
                <aside aria-label="Payroll workspace" class="relative hidden flex-col justify-between overflow-hidden bg-navy p-10 text-white lg:flex xl:p-12">
                    <div class="relative flex items-start gap-3">
                        <x-basey-seal class="size-12" />
                        <div class="min-w-0 pt-0.5">
                            <p class="break-words text-base font-semibold">{{ $systemSettings['system_name'] }}</p>
                            <p class="mt-1 break-words text-sm text-on-navy">{{ $systemSettings['organization_name'] }}</p>
                        </div>
                    </div>

                    <div class="py-12">
                        <p class="border-l-2 border-gold pl-4 font-heading text-2xl font-semibold text-gold-soft">Municipal Accounting Office</p>
                        <p class="mt-3 pl-4 text-on-navy">LGU Basey, Samar</p>
                    </div>
                </aside>

                <section aria-labelledby="login-heading" class="flex min-w-0 items-center px-6 py-10 sm:px-12 sm:py-14 lg:px-12 xl:px-16">
                    <div class="mx-auto w-full max-w-sm">
                        <div class="mb-10 flex items-center gap-3 lg:hidden">
                            <x-basey-seal class="size-11" />
                            <div class="min-w-0">
                                <p class="break-words text-sm font-semibold">{{ $systemSettings['system_name'] }}</p>
                                <p class="break-words text-sm text-muted">Municipal Accounting Office · LGU Basey, Samar</p>
                            </div>
                        </div>

                        <p class="text-xs font-semibold uppercase tracking-[0.18em] text-brand">Account access</p>
                        <h1 id="login-heading" class="mt-3 text-3xl font-semibold tracking-tight text-navy sm:text-4xl">Welcome back</h1>
                        <p class="mt-3 text-base leading-7 text-muted">Sign in with your assigned username and password.</p>

                        @if ($errors->any())
                            <div id="error-summary" role="alert" tabindex="-1" aria-labelledby="error-summary-title" data-error-summary class="mt-6 rounded-xl border-2 border-danger bg-danger-soft p-4 text-danger-ink">
                                <h2 id="error-summary-title" class="text-base font-bold">Unable to sign in</h2>
                                <p class="mt-1 text-sm">Review the errors below. Select an error to go to its field.</p>
                                <ul class="mt-2 space-y-2 text-sm">
                                    @foreach ($errors->messages() as $field => $messages)
                                        <li><a href="#{{ $field }}" data-error-field="{{ $field }}" class="font-semibold underline underline-offset-4">{{ $messages[0] }}</a></li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        <form method="POST" action="{{ route('login.store') }}" novalidate class="mt-8 space-y-5" data-submit-feedback>
                            @csrf
                            <x-form.input name="username" label="Username" type="text" autocomplete="username" autocapitalize="none" spellcheck="false" placeholder="Enter your username" class="h-12" required />

                            <div>
                                <label for="password" class="mb-1.5 block text-sm font-semibold text-ink">Password <span class="text-danger-ink" aria-hidden="true">*</span><span class="sr-only"> (required)</span></label>
                                <div class="relative">
                                    <input id="password" name="password" type="password" autocomplete="current-password" required placeholder="Enter your password" aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}" @if ($errors->has('password')) aria-describedby="password-error" @endif class="ui-field h-12 pr-24">
                                    <button id="toggle-password" type="button" hidden aria-label="Show password" aria-controls="password" aria-pressed="false" class="ui-button ui-button-ghost absolute right-1 top-1 min-w-16">
                                        <x-action-icon name="view" />
                                        <span data-button-label>Show</span>
                                    </button>
                                </div>
                                <x-form.feedback name="password" id="password" />
                            </div>

                            <label for="remember" class="flex min-h-11 w-fit cursor-pointer items-center gap-3 text-sm text-muted">
                                <input id="remember" name="remember" type="checkbox" value="1" @checked(old('remember')) class="h-5 w-5 shrink-0 rounded border-muted accent-brand">
                                Remember me on this device
                            </label>

                            <x-button icon="login" type="submit" variant="primary" class="w-full" data-submitting-label="Signing in...">
                                Sign in
                            </x-button>
                            <p id="submission-status" role="status" class="sr-only"></p>
                        </form>

                        <div class="mt-8 border-t border-line pt-6 text-sm leading-6 text-muted">
                            <p class="font-medium text-ink">Need help signing in?</p>
                            @if ($systemSettings['support_email'])
                                <a href="mailto:{{ $systemSettings['support_email'] }}" class="inline-flex min-h-11 items-center break-all font-semibold text-brand underline underline-offset-4">Contact support</a>
                            @else
                                <p class="mt-1">Contact your system administrator for account access or a password reset.</p>
                            @endif
                        </div>
                    </div>
                </section>
            </div>
            <p class="mt-6 text-center text-xs text-muted">{{ $systemSettings['system_name'] }} &middot; Staff workspace</p>
        </div>
    </main>
    <x-ui.alert-container presentation="toast" />
</body>
</html>
