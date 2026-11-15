@extends('layouts.fullscreen-layout')

@section('content')
    <div class="relative z-1 bg-white p-6 sm:p-0 dark:bg-gray-900 min-h-screen">
        <div class="relative flex min-h-screen w-full flex-col justify-center sm:p-0 lg:flex-row dark:bg-gray-900">
            <!-- Form Section -->
            <div class="flex w-full flex-1 flex-col justify-center px-4 py-12 sm:px-6 lg:w-1/2 lg:px-12 xl:px-20">
                <div class="mx-auto w-full max-w-md">
                    <!-- Brand Header -->
                    <div class="mb-8">
                        <div class="flex items-center gap-3 mb-4">
                            <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-brand-500 text-white font-bold text-xl shadow-md">
                                PH
                            </div>
                            <div>
                                <h2 class="text-xl font-bold tracking-tight text-gray-900 dark:text-white">
                                    Prima Homestay
                                </h2>
                                <p class="text-xs text-gray-500 dark:text-gray-400">
                                    Homestay Management System
                                </p>
                            </div>
                        </div>
                        <h1 class="text-title-sm sm:text-title-md font-semibold text-gray-800 dark:text-white/90">
                            Masuk ke Sistem
                        </h1>
                        <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                            Gunakan kredensial staf Anda untuk mengakses modul operasional homestay.
                        </p>
                    </div>

                    <!-- Alerts -->
                    @if (session('status'))
                        <div class="mb-5 rounded-lg border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800 dark:border-emerald-800/40 dark:bg-emerald-950/20 dark:text-emerald-300">
                            {{ session('status') }}
                        </div>
                    @endif

                    @if ($errors->any())
                        <div class="mb-5 rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-800 dark:border-red-800/40 dark:bg-red-950/20 dark:text-red-300">
                            <div class="font-medium">Gagal Masuk:</div>
                            <ul class="mt-1 list-disc list-inside text-xs space-y-0.5">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <!-- Sign In Form -->
                    <form method="POST" action="{{ route('signin.submit') }}" id="signin-form">
                        @csrf
                        <div class="space-y-5">
                            <!-- Email -->
                            <div>
                                <label for="email" class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
                                    Alamat Email Staf <span class="text-error-500">*</span>
                                </label>
                                <input type="email" id="email" name="email" value="{{ old('email') }}" required autofocus
                                    placeholder="staf@primahomestay.com"
                                    class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 dark:focus:border-brand-800 h-11 w-full rounded-lg border {{ $errors->has('email') ? 'border-error-500' : 'border-gray-300' }} bg-transparent px-4 py-2.5 text-sm text-gray-800 placeholder:text-gray-400 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30" />
                            </div>

                            <!-- Password -->
                            <div>
                                <label for="password" class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
                                    Kata Sandi <span class="text-error-500">*</span>
                                </label>
                                <div x-data="{ showPassword: false }" class="relative">
                                    <input :type="showPassword ? 'text' : 'password'" id="password" name="password" required
                                        placeholder="Masukkan kata sandi"
                                        class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 dark:focus:border-brand-800 h-11 w-full rounded-lg border {{ $errors->has('password') ? 'border-error-500' : 'border-gray-300' }} bg-transparent py-2.5 pr-11 pl-4 text-sm text-gray-800 placeholder:text-gray-400 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30" />
                                    <button type="button" @click="showPassword = !showPassword"
                                        class="absolute top-1/2 right-4 z-30 -translate-y-1/2 cursor-pointer text-gray-500 dark:text-gray-400 focus:outline-none"
                                        tabindex="-1">
                                        <svg x-show="!showPassword" class="fill-current" width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
                                            <path fill-rule="evenodd" clip-rule="evenodd" d="M10.0002 13.8619C7.23361 13.8619 4.86803 12.1372 3.92328 9.70241C4.86804 7.26761 7.23361 5.54297 10.0002 5.54297C12.7667 5.54297 15.1323 7.26762 16.0771 9.70243C15.1323 12.1372 12.7667 13.8619 10.0002 13.8619ZM10.0002 4.04297C6.48191 4.04297 3.49489 6.30917 2.4155 9.4593C2.3615 9.61687 2.3615 9.78794 2.41549 9.94552C3.49488 13.0957 6.48191 15.3619 10.0002 15.3619C13.5184 15.3619 16.5055 13.0957 17.5849 9.94555C17.6389 9.78797 17.6389 9.6169 17.5849 9.45932C16.5055 6.30919 13.5184 4.04297 10.0002 4.04297ZM9.99151 7.84413C8.96527 7.84413 8.13333 8.67606 8.13333 9.70231C8.13333 10.7286 8.96527 11.5605 9.99151 11.5605H10.0064C11.0326 11.5605 11.8646 10.7286 11.8646 9.70231C11.8646 8.67606 11.0326 7.84413 10.0064 7.84413H9.99151Z" fill="#98A2B3" />
                                        </svg>
                                        <svg x-show="showPassword" class="fill-current" width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
                                            <path fill-rule="evenodd" clip-rule="evenodd"
                                                d="M4.63803 3.57709C4.34513 3.2842 3.87026 3.2842 3.57737 3.57709C3.28447 3.86999 3.28447 4.34486 3.57737 4.63775L4.85323 5.91362C3.74609 6.84199 2.89363 8.06395 2.4155 9.45936C2.3615 9.61694 2.3615 9.78801 2.41549 9.94558C3.49488 13.0957 6.48191 15.3619 10.0002 15.3619C11.255 15.3619 12.4422 15.0737 13.4994 14.5598L15.3625 16.4229C15.6554 16.7158 16.1302 16.7158 16.4231 16.4229C16.716 16.13 16.716 15.6551 16.4231 15.3622L4.63803 3.57709ZM12.3608 13.4212L10.4475 11.5079C10.3061 11.5423 10.1584 11.5606 10.0064 11.5606H9.99151C8.96527 11.5606 8.13333 10.7286 8.13333 9.70237C8.13333 9.5461 8.15262 9.39434 8.18895 9.24933L5.91885 6.97923C5.03505 7.69015 4.34057 8.62704 3.92328 9.70247C4.86803 12.1373 7.23361 13.8619 10.0002 13.8619C10.8326 13.8619 11.6287 13.7058 12.3608 13.4212ZM16.0771 9.70249C15.7843 10.4569 15.3552 11.1432 14.8199 11.7311L15.8813 12.7925C16.6329 11.9813 17.2187 11.0143 17.5849 9.94561C17.6389 9.78803 17.6389 9.61696 17.5849 9.45938C16.5055 6.30925 13.5184 4.04303 10.0002 4.04303C9.13525 4.04303 8.30244 4.17999 7.52218 4.43338L8.75139 5.66259C9.1556 5.58413 9.57311 5.54303 10.0002 5.54303C12.7667 5.54303 15.1323 7.26768 16.0771 9.70249Z" fill="#98A2B3" />
                                        </svg>
                                    </button>
                                </div>
                            </div>

                            <!-- Keep me logged in -->
                            <div class="flex items-center justify-between">
                                <label for="remember" class="flex cursor-pointer items-center text-sm font-normal text-gray-700 select-none dark:text-gray-400">
                                    <input type="checkbox" id="remember" name="remember" value="1" {{ old('remember') ? 'checked' : '' }}
                                        class="h-4 w-4 rounded border-gray-300 text-brand-600 focus:ring-brand-500 dark:border-gray-700 dark:bg-gray-800" />
                                    <span class="ml-2">Ingat sesi login saya</span>
                                </label>
                            </div>

                            <!-- Button -->
                            <div>
                                <button type="submit"
                                    class="bg-brand-500 shadow-theme-xs hover:bg-brand-600 focus:ring-brand-500/20 flex w-full items-center justify-center rounded-lg px-4 py-3 text-sm font-medium text-white transition focus:ring-3">
                                    Masuk ke Sistem
                                </button>
                            </div>
                        </div>
                    </form>

                    <!-- Quick Credential Helper -->
                    <div class="mt-8 rounded-xl border border-gray-200 bg-gray-50/70 p-4 dark:border-gray-800 dark:bg-gray-800/40">
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-xs font-semibold text-gray-700 dark:text-gray-300">
                                Akun Staf Siap Pakai:
                            </span>
                            <span class="text-[10px] text-gray-400">Klik untuk isi otomatis</span>
                        </div>
                        <div class="grid grid-cols-2 gap-2">
                            <button type="button" onclick="fillCredentials('admin@primahomestay.com', 'password123')"
                                class="flex flex-col text-left rounded-lg border border-gray-200 bg-white p-2.5 transition hover:border-brand-300 hover:bg-brand-50/30 dark:border-gray-700 dark:bg-gray-800 dark:hover:border-brand-700">
                                <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-blue-700 dark:text-blue-400">
                                    <span class="size-1.5 rounded-full bg-blue-500"></span>
                                    Administrator
                                </span>
                                <span class="text-[11px] text-gray-500 dark:text-gray-400 font-mono mt-0.5 truncate">admin@primahomestay.com</span>
                            </button>
                            <button type="button" onclick="fillCredentials('frontdesk@primahomestay.com', 'password123')"
                                class="flex flex-col text-left rounded-lg border border-gray-200 bg-white p-2.5 transition hover:border-amber-300 hover:bg-amber-50/30 dark:border-gray-700 dark:bg-gray-800 dark:hover:border-amber-700">
                                <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-amber-700 dark:text-amber-400">
                                    <span class="size-1.5 rounded-full bg-amber-500"></span>
                                    Front Desk
                                </span>
                                <span class="text-[11px] text-gray-500 dark:text-gray-400 font-mono mt-0.5 truncate">frontdesk@primahomestay.com</span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Illustration & Showcase Column -->
            <div class="bg-brand-950 relative hidden h-full w-full items-center justify-center lg:flex lg:w-1/2 dark:bg-white/5">
                <div class="z-1 flex flex-col items-center max-w-md px-8 text-center text-white">
                    <x-common.common-grid-shape/>
                    <div class="mb-6 flex h-16 w-16 items-center justify-center rounded-2xl bg-brand-500 text-white font-extrabold text-2xl shadow-xl ring-4 ring-white/10">
                        PH
                    </div>
                    <h2 class="text-2xl font-bold tracking-tight text-white mb-2">
                        Prima Homestay
                    </h2>
                    <p class="text-sm text-gray-300 leading-relaxed mb-6">
                        Solusi terpadu manajemen reservasi kamar, pelacakan jatah makan & layanan tamu, kas operasional, penagihan invoice, dan laporan keuangan homestay.
                    </p>
                    <div class="grid grid-cols-3 gap-3 w-full text-center">
                        <div class="rounded-lg bg-white/10 p-3 backdrop-blur-sm">
                            <div class="text-lg font-bold">100%</div>
                            <div class="text-[11px] text-gray-300">Akurat & Rapi</div>
                        </div>
                        <div class="rounded-lg bg-white/10 p-3 backdrop-blur-sm">
                            <div class="text-lg font-bold">RBAC</div>
                            <div class="text-[11px] text-gray-300">Admin & Frontdesk</div>
                        </div>
                        <div class="rounded-lg bg-white/10 p-3 backdrop-blur-sm">
                            <div class="text-lg font-bold">Realtime</div>
                            <div class="text-[11px] text-gray-300">Status Hunian</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        function fillCredentials(email, password) {
            document.getElementById('email').value = email;
            document.getElementById('password').value = password;
        }
    </script>
@endsection
