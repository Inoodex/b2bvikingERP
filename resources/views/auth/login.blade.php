<x-guest-layout>
    <x-slot:heading>
        <img src="{{ asset(optional($settings)->site_logo ?: 'uploads/logo.png') }}" alt="Inventory System Logo"
            class="mx-auto mb-4 h-11 max-w-[124px] object-contain">
        <h1 class="text-lg font-semibold tracking-tight text-slate-950">
            Inventory Management System
        </h1>
        <p class="mx-auto mt-1.5 max-w-[290px] text-[11px] leading-[1.6] text-slate-500">
            Danish Souvenirs, Viking Souvenirs, Ducky Memories,<br class="hidden sm:block">
            Duck Haven &amp; Hygge Cotton
        </p>
    </x-slot:heading>

    <x-auth-session-status
        class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-2 text-sm text-emerald-700"
        :status="session('status')" />

    <style>
        @layer components {
            .admin-login-form input {
                border-color: #cbd5e1 !important;
            }

            .admin-login-form input:focus {
                border-color: #3b82f6 !important;
            }
        }
    </style>

    <form method="POST" action="{{ route('admin.login') }}" class="admin-login-form space-y-3.5">
        @csrf

        <div>
            <label for="email" class="mb-1.5 block text-[11px] font-medium text-slate-700">Email address</label>
            <input id="email" name="email" type="email" autocomplete="email" required
                value="{{ old('email') }}" placeholder="you@company.com"
                class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-[13px] text-slate-900 outline-none transition placeholder:text-slate-400 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/15">
            <x-input-error :messages="$errors->get('email')" class="mt-1.5 text-xs text-rose-600" />
        </div>

        <div x-data="{ showPassword: false }">
            <div class="mb-1.5 flex items-center justify-between gap-2">
                <label for="password" class="block text-[11px] font-medium text-slate-700">Password</label>
                @if (Route::has('password.request'))
                    <a href="{{ route('password.request') }}"
                        class="text-[11px] text-slate-600 transition hover:text-blue-700 hover:underline">Forgot
                        password?</a>
                @endif
            </div>
            <div class="relative">
                <input id="password" name="password" :type="showPassword ? 'text' : 'password'"
                    autocomplete="current-password" required placeholder="Enter your password"
                    class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 pr-10 text-[13px] text-slate-900 outline-none transition placeholder:text-slate-400 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/15">
                <button type="button" @click="showPassword = !showPassword"
                    class="absolute inset-y-0 right-0 flex items-center px-3 text-slate-400 transition hover:text-slate-700 focus-visible:outline-2 focus-visible:outline-blue-600"
                    :aria-label="showPassword ? 'Hide password' : 'Show password'">
                    <svg x-show="!showPassword" x-cloak class="h-4 w-4" fill="none" viewBox="0 0 24 24"
                        stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7"
                            d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7"
                            d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                    </svg>
                    <svg x-show="showPassword" x-cloak class="h-4 w-4" fill="none" viewBox="0 0 24 24"
                        stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7"
                            d="M3 3l18 18M10.58 10.58a3 3 0 004.24 4.24M9.88 4.24A9.94 9.94 0 0112 4c4.478 0 8.268 2.943 9.542 7a10.49 10.49 0 01-4.043 5.383M6.11 6.11C4.23 7.27 2.81 9.02 2.458 12c.58 1.85 1.75 3.44 3.315 4.59" />
                    </svg>
                </button>
            </div>
            <x-input-error :messages="$errors->get('password')" class="mt-1.5 text-xs text-rose-600" />
        </div>

        <div class="flex items-center gap-2 pt-0.5">
            <input id="remember_me" name="remember" type="checkbox"
                class="h-3.5 w-3.5 rounded border-slate-300 text-slate-900 focus:ring-slate-700">
            <label for="remember_me" class="text-[11px] text-slate-600">Remember me</label>
        </div>

        <button type="submit"
            class="flex w-full items-center justify-center rounded-lg bg-slate-900 px-3 py-2.5 text-[13px] font-semibold text-white transition hover:bg-slate-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-slate-900">
            Sign in
        </button>

        <div class="border-t border-slate-100 pt-4 text-center">
            <a href="{{ route('register') }}" class="text-xs text-slate-600 transition hover:text-blue-700">
                Need an account? <span class="font-medium text-blue-700">Register here</span>
            </a>
            <a href="https://danishsouvenir.dk/" target="_blank" rel="noopener noreferrer"
                class="mt-2 block text-[11px] text-slate-500 transition hover:text-blue-700">
                Visit danishsouvenir.dk
            </a>
        </div>
    </form>
</x-guest-layout>
