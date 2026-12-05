@extends('layouts.frontend')

@section('title', 'Login - ' . config('app.name', 'Inventory B2B'))

@section('head')
    <style>
        .login-form input:not([type="checkbox"]) {
            transition: border-color 180ms ease, box-shadow 180ms ease;
        }

        .login-form input:not([type="checkbox"]):focus {
            outline: none;
            box-shadow: 0 0 0 3px rgba(225, 24, 53, 0.14) !important;
        }

        .login-form input:-webkit-autofill {
            -webkit-box-shadow: 0 0 0 1000px #fff inset !important;
            -webkit-text-fill-color: #1c1c1a !important;
            caret-color: #1c1c1a;
        }
    </style>
@endsection

@section('content')
    @php
        $currencyIcon = optional($settings)->currency_icon ?? 'Tk';
        $sliders = collect($sliders ?? []);
    @endphp

    <div class="login-hero">
        @include('frontend.partials.home-slider', [
            'sliders' => $sliders,
            'currencyIcon' => $currencyIcon,
            'compact' => true,
        ])
    </div>

    <section class="relative isolate overflow-hidden border-b border-slate-200 bg-[#f1efeb]">
        <div class="pointer-events-none absolute -left-20 top-1/2 hidden h-64 w-64 -translate-y-1/2 rounded-full border border-slate-900/[0.04] sm:block"></div>
        <div class="pointer-events-none absolute -right-20 top-1/2 hidden h-64 w-64 -translate-y-1/2 rounded-full border border-slate-900/[0.04] sm:block"></div>

        <div class="relative mx-auto max-w-6xl px-4 py-9 text-center sm:px-6 sm:py-12 lg:px-8">
            <nav aria-label="Breadcrumb">
                <ol class="inline-flex items-center gap-2 rounded-full border border-slate-300/70 bg-white/45 px-4 py-2 text-[10px] font-medium uppercase tracking-[0.18em] text-slate-500">
                    <li><a href="{{ route('home') }}" class="transition hover:text-slate-900">Home</a></li>
                    <li aria-hidden="true" class="text-slate-400">/</li>
                    <li aria-current="page" class="text-slate-700">My Account</li>
                </ol>
            </nav>

            <h1 class="mt-5 text-3xl font-semibold tracking-tight text-slate-900 sm:text-4xl">Welcome back</h1>
            <div class="mx-auto mt-3 h-px w-12 bg-slate-400/70"></div>
            <p class="mt-3 text-sm text-slate-500">Sign in to view your account and orders.</p>
        </div>
    </section>

    <section class="bg-slate-50 px-4 py-10 sm:px-6 sm:py-14 lg:px-8">
        <div class="mx-auto max-w-md">
            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-[0_18px_50px_-32px_rgba(15,23,42,0.28)] ring-1 ring-slate-900/[0.03] sm:p-9">
                <div class="mb-7">
                    <p class="text-[10px] font-semibold uppercase tracking-[0.18em] text-slate-500">Customer portal</p>
                    <h2 class="mt-1 text-xl font-semibold tracking-tight text-slate-900 sm:text-2xl">Sign in to your account</h2>
                    <p class="mt-1.5 text-sm text-slate-500">Enter your login details below.</p>
                </div>

                @if (session('error'))
                    <div role="alert" class="mb-6 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-600">
                        {{ session('error') }}
                    </div>
                @endif

                <form method="POST" action="{{ route('login') }}" class="login-form space-y-5">
                    @csrf

                    <div>
                        <label for="email" class="block text-sm font-medium text-slate-700">Email address</label>
                        <input type="email"
                            id="email"
                            name="email"
                            required
                            autofocus
                            value="{{ old('email') }}"
                            class="mt-2 w-full rounded-lg border border-slate-300 bg-white px-4 py-3 text-sm text-slate-900 outline-none"
                            placeholder="you@company.com">
                        @error('email')
                            <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div x-data="{ showPassword: false }">
                        <div class="flex flex-wrap items-center justify-between gap-1">
                            <label for="password" class="block text-sm font-medium text-slate-700">Password</label>
                            <a href="{{ route('password.request') }}" class="text-xs font-medium text-slate-600 hover:text-slate-900 hover:underline">Forgot password?</a>
                        </div>
                        <div class="relative mt-2">
                            <input :type="showPassword ? 'text' : 'password'"
                                id="password"
                                name="password"
                                autocomplete="current-password"
                                required
                                class="w-full rounded-lg border border-slate-300 bg-white px-4 py-3 pr-11 text-sm text-slate-900 outline-none"
                                placeholder="Enter your password">
                            <button type="button"
                                @click="showPassword = !showPassword"
                                class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 transition hover:text-slate-700"
                                :aria-label="showPassword ? 'Hide password' : 'Show password'">
                                <svg x-show="!showPassword" x-cloak class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                </svg>
                                <svg x-show="showPassword" x-cloak class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6" d="M3 3l18 18" />
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6" d="M10.58 10.58a3 3 0 004.24 4.24" />
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6" d="M9.88 4.24A9.94 9.94 0 0112 4c4.478 0 8.268 2.943 9.542 7a10.49 10.49 0 01-4.043 5.383" />
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6" d="M6.11 6.11C4.23 7.27 2.81 9.02 2.458 12c.58 1.85 1.75 3.44 3.315 4.59" />
                                </svg>
                            </button>
                        </div>
                        @error('password')
                            <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="flex items-center gap-2">
                        <input type="checkbox" name="remember" id="remember" class="h-4 w-4 rounded border-slate-300" @checked(old('remember'))>
                        <label for="remember" class="text-sm text-slate-600">Remember me</label>
                    </div>

                    <button type="submit" class="flex w-full items-center justify-center gap-2 rounded-lg bg-slate-900 py-3 text-sm font-semibold text-white transition hover:bg-black focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-slate-900">
                        Sign in
                    </button>
                </form>

                <div class="mt-6 border-t border-slate-100 pt-5 text-center">
                    <p class="text-sm text-slate-600">
                        New here?
                        <a href="{{ route('register') }}" class="font-semibold text-slate-900 hover:underline">Create an account</a>
                    </p>
                    <a href="{{ route('admin.login') }}" class="group mx-auto mt-5 flex w-full max-w-sm items-center justify-center gap-2.5 rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm font-medium text-slate-700 transition hover:border-slate-300 hover:bg-slate-100 hover:text-slate-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-slate-400">
                        <svg class="h-4 w-4 text-slate-500 transition group-hover:text-slate-700" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6" d="M3 21h18M5 21V7l8-4v18m6 0V11l-6-4M9 9v.01M9 12v.01M9 15v.01M9 18v.01m8-3v.01M17 18v.01" />
                        </svg>
                        <span>Administrative staff sign in</span>
                    </a>
                </div>
            </div>
        </div>
    </section>
@endsection

@section('scripts')
    @include('frontend.partials.home-slider-script')
@endsection