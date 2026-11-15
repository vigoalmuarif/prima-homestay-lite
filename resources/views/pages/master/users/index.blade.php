@extends('layouts.app')

@section('content')
    <div class="mx-auto max-w-(--breakpoint-2xl) p-4 md:p-6" x-data="{
        showCreateModal: false,
        showEditModal: false,
        showDeleteModal: false,
        currentUserId: {{ auth()->id() ?? 0 }},
        editUser: {
            id: null,
            name: '',
            email: '',
            role: 'Front Desk'
        },
        deleteUser: {
            id: null,
            name: '',
            email: '',
            role: ''
        },
        openEdit(user, roleName) {
            this.editUser = {
                id: user.id,
                name: user.name || '',
                email: user.email || '',
                role: roleName || 'Front Desk'
            };
            this.$dispatch('set-edit-user-role', roleName || 'Front Desk');
            this.showEditModal = true;
        },
        openDelete(user, roleName) {
            this.deleteUser = {
                id: user.id,
                name: user.name,
                email: user.email,
                role: roleName
            };
            this.showDeleteModal = true;
        }
    }">
        <!-- Breadcrumb & Header -->
        <div class="flex flex-wrap items-center justify-between gap-4 mb-6">
            <div>
                <h2 class="text-xl md:text-2xl font-bold text-gray-800 dark:text-white/90">
                    Pengguna Sistem (Staf Homestay)
                </h2>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
                    Kelola akun staf, petugas resepsionis, dan hak akses administrator operasional homestay.
                </p>
            </div>
            <div class="flex items-center gap-2.5">
                <button type="button" @click="showCreateModal = true"
                    class="px-4 py-2.5 text-xs font-semibold text-white bg-brand-500 hover:bg-brand-600 rounded-xl transition inline-flex items-center gap-1.5 shadow-theme-xs">
                    <x-svg.plus class="w-4 h-4" />
                    Tambah Staf Baru
                </button>
            </div>
        </div>

        <!-- Alert Notifikasi Flash -->
        @if (session('success'))
            <div
                class="mb-5 p-4 rounded-xl border border-emerald-200 bg-emerald-50 text-emerald-800 dark:bg-emerald-950/40 dark:border-emerald-900/50 dark:text-emerald-300 flex items-center gap-3">
                <x-svg.check-circle class="w-5 h-5 text-emerald-600 dark:text-emerald-400 shrink-0" />
                <span class="text-sm font-medium">{{ session('success') }}</span>
            </div>
        @endif

        @if (session('error'))
            <div
                class="mb-5 p-4 rounded-xl border border-red-200 bg-red-50 text-red-800 dark:bg-red-950/40 dark:border-red-900/50 dark:text-red-300 flex items-center gap-3">
                <x-svg.alert class="w-5 h-5 text-red-600 dark:text-red-400 shrink-0" />
                <span class="text-sm font-medium">{{ session('error') }}</span>
            </div>
        @endif

        @if ($errors->any())
            <div
                class="mb-5 p-4 rounded-xl border border-red-200 bg-red-50 text-red-800 dark:bg-red-950/40 dark:border-red-900/50 dark:text-red-300">
                <div class="flex items-center gap-2 font-semibold text-sm">
                    <x-svg.alert class="w-5 h-5 text-red-600 dark:text-red-400 shrink-0" />
                    <span>Terjadi kesalahan pengisian formulir:</span>
                </div>
                <ul class="mt-2 list-disc list-inside text-xs space-y-1">
                    @foreach ($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Summary KPI Cards -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
            <div
                class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03] shadow-theme-xs">
                <span class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Total
                    Pengguna</span>
                <h4 class="mt-2 text-2xl font-bold text-gray-800 dark:text-white/90">{{ $stats['total'] }}</h4>
                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Seluruh staf dengan akses sistem</p>
            </div>

            <div
                class="rounded-2xl border border-blue-100 bg-blue-50/50 p-5 dark:border-blue-950/50 dark:bg-blue-950/10 shadow-theme-xs">
                <span
                    class="text-xs font-semibold uppercase tracking-wider text-blue-700 dark:text-blue-400">Administrator</span>
                <h4 class="mt-2 text-2xl font-bold text-blue-700 dark:text-blue-400">{{ $stats['admin'] }}</h4>
                <p class="mt-1 text-xs text-blue-600/80 dark:text-blue-400/80">Akses penuh & void keuangan</p>
            </div>

            <div
                class="rounded-2xl border border-amber-100 bg-amber-50/50 p-5 dark:border-amber-950/50 dark:bg-amber-950/10 shadow-theme-xs">
                <span class="text-xs font-semibold uppercase tracking-wider text-amber-700 dark:text-amber-400">Front
                    Desk</span>
                <h4 class="mt-2 text-2xl font-bold text-amber-700 dark:text-amber-400">{{ $stats['frontdesk'] }}</h4>
                <p class="mt-1 text-xs text-amber-600/80 dark:text-amber-400/80">Operasional kasir & reservasi harian</p>
            </div>
        </div>

        <!-- Filter & Search Toolbar (Strictly using x-ui.select) -->
        <div
            class="rounded-2xl border border-gray-200 bg-white p-4 md:p-5 dark:border-gray-800 dark:bg-white/[0.03] shadow-theme-xs mb-6">
            <form method="GET" action="{{ route('master.users.index') }}"
                class="grid grid-cols-1 md:grid-cols-12 gap-3.5 items-end">
                <!-- Search Keyword -->
                <div class="md:col-span-5">
                    <label
                        class="block text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider mb-1.5">
                        Cari Nama atau Email
                    </label>
                    <div class="relative">
                        <span class="absolute inset-y-0 start-0 flex items-center ps-3.5 pointer-events-none text-gray-400">
                            <x-svg.search class="w-4 h-4" />
                        </span>
                        <input type="text" name="search" value="{{ $search }}"
                            placeholder="Cari nama staf atau email login..."
                            class="h-11 w-full rounded-xl border border-gray-300 bg-white ps-10 pe-4 text-xs text-gray-800 shadow-theme-xs outline-hidden transition focus:border-brand-500 focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white" />
                    </div>
                </div>

                <!-- Role Filter -->
                <div class="md:col-span-4">
                    <label
                        class="block text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider mb-1.5">
                        Filter Role
                    </label>
                    <x-ui.select name="role" :defaultValue="$roleFilter ?? ''">
                        <x-ui.select.trigger class="h-11 w-full rounded-xl">
                            <x-ui.select.value placeholder="Semua Role Staf" />
                        </x-ui.select.trigger>
                        <x-ui.select.content>
                            <x-ui.select.item value="">Semua Role Staf</x-ui.select.item>
                            <x-ui.select.item value="Admin">Administrator</x-ui.select.item>
                            <x-ui.select.item value="Front Desk">Front Desk</x-ui.select.item>
                        </x-ui.select.content>
                    </x-ui.select>
                </div>

                <!-- Action Buttons -->
                <div class="md:col-span-2 flex items-center gap-2">
                    @if ($search || $roleFilter)
                        <a href="{{ route('master.users.index') }}"
                            class="h-11 px-3.5 inline-flex items-center justify-center text-xs font-semibold text-gray-700 bg-white border border-gray-300 hover:bg-gray-50 dark:bg-gray-800 dark:text-gray-300 dark:border-gray-700 rounded-xl transition shadow-theme-xs"
                            title="Reset Filter">
                            <x-svg.x class="w-3.5 h-3.5" />
                            <span class="hidden sm:inline">Reset</span>
                        </a>
                    @endif
                    <button type="submit"
                        class="h-11 flex-1 px-4 inline-flex items-center justify-center gap-1.5 text-xs font-semibold text-white bg-brand-500 hover:bg-brand-600 rounded-xl transition shadow-theme-xs">
                        <x-svg.search class="w-4 h-4" />
                        <span>Filter</span>
                    </button>
                </div>
            </form>
        </div>

        <!-- Table Data Pengguna -->
        <div
            class="rounded-2xl border border-gray-200 bg-white overflow-hidden dark:border-gray-800 dark:bg-white/[0.03] shadow-theme-xs">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead>
                        <tr
                            class="border-b border-gray-200 bg-gray-50/50 dark:border-gray-800 dark:bg-gray-800/40 text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                            <th class="px-5 py-4">Nama Staf</th>
                            <th class="px-5 py-4">Email Login</th>
                            <th class="px-5 py-4 text-center">Peran (Role)</th>
                            <th class="px-5 py-4 text-center">Terdaftar Sejak</th>
                            <th class="px-5 py-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        @forelse ($users as $user)
                            @php
                                $roleName = $user->roles->first()?->name ?? 'Front Desk';
                                $isAdmin = $roleName === 'Admin';
                                $isSelf = $user->id === auth()->id();

                                $words = explode(' ', trim($user->name));
                                $initials =
                                    count($words) >= 2
                                        ? strtoupper(substr($words[0], 0, 1) . substr($words[1], 0, 1))
                                        : strtoupper(substr($user->name, 0, 2));
                            @endphp
                            <tr class="hover:bg-gray-50/50 dark:hover:bg-gray-800/20 transition">
                                <td class="px-5 py-4">
                                    <div class="flex items-center gap-3">
                                        <div
                                            class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-brand-50 font-bold text-xs text-brand-600 border border-brand-200 dark:bg-brand-950/40 dark:border-brand-800 dark:text-brand-400">
                                            {{ $initials }}
                                        </div>
                                        <div>
                                            <div
                                                class="font-semibold text-gray-900 dark:text-white flex items-center gap-2">
                                                <span>{{ $user->name }}</span>
                                                @if ($isSelf)
                                                    <span
                                                        class="inline-flex items-center rounded-md bg-emerald-50 px-1.5 py-0.5 text-[10px] font-medium text-emerald-700 ring-1 ring-inset ring-emerald-700/10 dark:bg-emerald-950/40 dark:text-emerald-400">
                                                        Akun Anda
                                                    </span>
                                                @endif
                                            </div>
                                            <span class="text-xs text-gray-400">ID: #{{ $user->id }}</span>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-5 py-4">
                                    <span class="font-mono text-xs text-gray-700 dark:text-gray-300">
                                        {{ $user->email }}
                                    </span>
                                </td>
                                <td class="px-5 py-4 text-center">
                                    @if ($isAdmin)
                                        <span
                                            class="inline-flex items-center gap-1.5 rounded-full bg-blue-50 px-2.5 py-1 text-xs font-medium text-blue-700 ring-1 ring-inset ring-blue-700/10 dark:bg-blue-900/30 dark:text-blue-400">
                                            <span class="size-1.5 rounded-full bg-blue-500"></span>
                                            Administrator
                                        </span>
                                    @else
                                        <span
                                            class="inline-flex items-center gap-1.5 rounded-full bg-amber-50 px-2.5 py-1 text-xs font-medium text-amber-700 ring-1 ring-inset ring-amber-700/10 dark:bg-amber-900/30 dark:text-amber-400">
                                            <span class="size-1.5 rounded-full bg-amber-500"></span>
                                            Front Desk
                                        </span>
                                    @endif
                                </td>
                                <td class="px-5 py-4 text-center text-xs text-gray-500 dark:text-gray-400">
                                    {{ $user->created_at ? $user->created_at->format('d M Y, H:i') : '-' }}
                                </td>
                                <td class="px-5 py-4 text-right">
                                    <div class="inline-flex items-center gap-1.5">
                                        <!-- Edit Button -->
                                        <button type="button"
                                            @click="openEdit({{ $user->toJson() }}, '{{ $roleName }}')"
                                            class="p-2 text-gray-500 hover:text-brand-600 hover:bg-brand-50 rounded-lg dark:text-gray-400 dark:hover:text-brand-400 dark:hover:bg-brand-950/50 transition"
                                            title="Edit Staf">
                                            <x-svg.pencil class="w-4 h-4" />
                                        </button>

                                        <!-- Delete Button -->
                                        @if (!$isSelf)
                                            <button type="button"
                                                @click="openDelete({{ $user->toJson() }}, '{{ $roleName }}')"
                                                class="p-2 text-gray-500 hover:text-rose-600 hover:bg-rose-50 rounded-lg dark:text-gray-400 dark:hover:text-rose-400 dark:hover:bg-rose-950/50 transition"
                                                title="Hapus Staf">
                                                <x-svg.trash-bin class="w-4 h-4" />
                                            </button>
                                        @else
                                            <span class="p-2 text-gray-300 dark:text-gray-700 cursor-not-allowed"
                                                title="Tidak dapat menghapus akun sendiri">
                                                <x-svg.trash-bin class="w-4 h-4" />
                                            </span>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-5 py-12 text-center text-gray-400">
                                    <div class="flex flex-col items-center justify-center">
                                        <x-svg.user-circle class="w-12 h-12 text-gray-300 dark:text-gray-600 mb-2" />
                                        <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Tidak ada data
                                            pengguna staf ditemukan.</p>
                                        <p class="text-xs text-gray-400 mt-0.5">Coba sesuaikan kata kunci pencarian atau
                                            filter role.</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            @if ($users->hasPages())
                <div class="p-4 border-t border-gray-100 dark:border-gray-800">
                    {{ $users->links() }}
                </div>
            @endif
        </div>

        <!-- Modal Tambah Staf Baru (Strictly using x-ui.select & @click.self) -->
        <div x-show="showCreateModal" x-cloak @click.self="showCreateModal = false"
            class="fixed inset-0 z-50 overflow-y-auto bg-gray-900/60 backdrop-blur-xs flex items-center justify-center p-4">
            <div
                class="w-full max-w-lg rounded-2xl bg-white p-6 shadow-theme-xl dark:bg-gray-900 border border-gray-200 dark:border-gray-800">
                <div class="flex items-center justify-between border-b border-gray-100 dark:border-gray-800 pb-3 mb-4">
                    <div class="flex items-center gap-2.5">
                        <div class="p-2 rounded-xl bg-brand-50 text-brand-600 dark:bg-brand-950/50 dark:text-brand-400">
                            <x-svg.plus class="size-5" />
                        </div>
                        <div>
                            <h3 class="text-base font-bold text-gray-900 dark:text-white">
                                Tambah Staf Homestay
                            </h3>
                            <p class="text-xs text-gray-500 dark:text-gray-400">Daftarkan akun staf baru untuk akses
                                operasional</p>
                        </div>
                    </div>
                    <button type="button" @click="showCreateModal = false"
                        class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200">
                        <x-svg.x class="size-5" />
                    </button>
                </div>

                <form action="{{ route('master.users.store') }}" method="POST" class="space-y-4">
                    @csrf

                    <div>
                        <label
                            class="block text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider mb-1.5">
                            Nama Lengkap Staf <span class="text-rose-500">*</span>
                        </label>
                        <input type="text" name="name" required value="{{ old('name') }}"
                            placeholder="Contoh: Rian Anggara"
                            class="h-11 w-full rounded-xl border border-gray-300 bg-white px-3.5 text-sm text-gray-800 shadow-theme-xs outline-hidden transition focus:border-brand-500 focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white" />
                    </div>

                    <div>
                        <label
                            class="block text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider mb-1.5">
                            Alamat Email (Login) <span class="text-rose-500">*</span>
                        </label>
                        <input type="email" name="email" required value="{{ old('email') }}"
                            placeholder="staf@primahomestay.com"
                            class="h-11 w-full rounded-xl border border-gray-300 bg-white px-3.5 text-sm text-gray-800 shadow-theme-xs outline-hidden transition focus:border-brand-500 focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white" />
                    </div>

                    <div>
                        <label
                            class="block text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider mb-1.5">
                            Peran / Hak Akses (Role) <span class="text-rose-500">*</span>
                        </label>
                        <x-ui.select name="role" :defaultValue="old('role', 'Front Desk')">
                            <x-ui.select.trigger class="h-11 w-full rounded-xl">
                                <x-ui.select.value placeholder="Pilih Role Staf" />
                            </x-ui.select.trigger>
                            <x-ui.select.content>
                                <x-ui.select.item value="Front Desk">Front Desk (Resepsionis & Kasir
                                    Harian)</x-ui.select.item>
                                <x-ui.select.item value="Admin">Administrator (Akses Penuh & Void)</x-ui.select.item>
                            </x-ui.select.content>
                        </x-ui.select>
                    </div>

                    <div>
                        <label
                            class="block text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider mb-1.5">
                            Kata Sandi Awal <span class="text-rose-500">*</span>
                        </label>
                        <input type="password" name="password" required minlength="6" placeholder="Minimal 6 karakter"
                            class="h-11 w-full rounded-xl border border-gray-300 bg-white px-3.5 text-sm text-gray-800 shadow-theme-xs outline-hidden transition focus:border-brand-500 focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white" />
                    </div>

                    <div class="pt-4 border-t border-gray-100 dark:border-gray-800 flex items-center justify-end gap-3">
                        <button type="button" @click="showCreateModal = false"
                            class="px-4 py-2.5 rounded-xl border border-gray-200 text-xs font-semibold text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-800 transition">
                            Batal
                        </button>
                        <button type="submit"
                            class="px-5 py-2.5 rounded-xl bg-brand-500 text-xs font-semibold text-white hover:bg-brand-600 transition shadow-theme-xs">
                            Simpan Staf
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Edit Staf (Strictly using x-ui.select & @click.self) -->
        <div x-show="showEditModal" x-cloak @click.self="showEditModal = false"
            class="fixed inset-0 z-50 overflow-y-auto bg-gray-900/60 backdrop-blur-xs flex items-center justify-center p-4">
            <div
                class="w-full max-w-lg rounded-2xl bg-white p-6 shadow-theme-xl dark:bg-gray-900 border border-gray-200 dark:border-gray-800">
                <div class="flex items-center justify-between border-b border-gray-100 dark:border-gray-800 pb-3 mb-4">
                    <div class="flex items-center gap-2.5">
                        <div class="p-2 rounded-xl bg-brand-50 text-brand-600 dark:bg-brand-950/50 dark:text-brand-400">
                            <x-svg.pencil class="size-5" />
                        </div>
                        <div>
                            <h3 class="text-base font-bold text-gray-900 dark:text-white">
                                Edit Data Pengguna Staf
                            </h3>
                            <p class="text-xs text-gray-500 dark:text-gray-400">Perbarui profil, role, atau kata sandi staf
                            </p>
                        </div>
                    </div>
                    <button type="button" @click="showEditModal = false"
                        class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200">
                        <x-svg.x class="size-5" />
                    </button>
                </div>

                <form :action="'/master/users/' + editUser.id" method="POST" class="space-y-4">
                    @csrf
                    @method('PUT')

                    <div>
                        <label
                            class="block text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider mb-1.5">
                            Nama Lengkap Staf <span class="text-rose-500">*</span>
                        </label>
                        <input type="text" name="name" x-model="editUser.name" required
                            class="h-11 w-full rounded-xl border border-gray-300 bg-white px-3.5 text-sm text-gray-800 shadow-theme-xs outline-hidden transition focus:border-brand-500 focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white" />
                    </div>

                    <div>
                        <label
                            class="block text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider mb-1.5">
                            Alamat Email (Login) <span class="text-rose-500">*</span>
                        </label>
                        <input type="email" name="email" x-model="editUser.email" required
                            class="h-11 w-full rounded-xl border border-gray-300 bg-white px-3.5 text-sm text-gray-800 shadow-theme-xs outline-hidden transition focus:border-brand-500 focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white" />
                    </div>

                    <div>
                        <label
                            class="block text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider mb-1.5">
                            Peran / Hak Akses (Role) <span class="text-rose-500">*</span>
                        </label>
                        <x-ui.select name="role" :defaultValue="'Front Desk'"
                            x-on:set-edit-user-role.window="value = String($event.detail)">
                            <x-ui.select.trigger class="h-11 w-full rounded-xl">
                                <x-ui.select.value placeholder="Pilih Role Staf" />
                            </x-ui.select.trigger>
                            <x-ui.select.content>
                                <x-ui.select.item value="Front Desk">Front Desk (Resepsionis & Kasir
                                    Harian)</x-ui.select.item>
                                <x-ui.select.item value="Admin">Administrator (Akses Penuh & Void)</x-ui.select.item>
                            </x-ui.select.content>
                        </x-ui.select>
                    </div>

                    <div>
                        <label
                            class="block text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider mb-1.5">
                            Ganti Kata Sandi (Opsional)
                        </label>
                        <input type="password" name="password" minlength="6"
                            placeholder="Kosongkan jika tidak ingin mengubah kata sandi"
                            class="h-11 w-full rounded-xl border border-gray-300 bg-white px-3.5 text-sm text-gray-800 shadow-theme-xs outline-hidden transition focus:border-brand-500 focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white" />
                        <p class="mt-1 text-[11px] text-gray-400">Minimal 6 karakter jika ingin mengganti sandi.</p>
                    </div>

                    <div class="pt-4 border-t border-gray-100 dark:border-gray-800 flex items-center justify-end gap-3">
                        <button type="button" @click="showEditModal = false"
                            class="px-4 py-2.5 rounded-xl border border-gray-200 text-xs font-semibold text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-800 transition">
                            Batal
                        </button>
                        <button type="submit"
                            class="px-5 py-2.5 rounded-xl bg-brand-500 text-xs font-semibold text-white hover:bg-brand-600 transition shadow-theme-xs">
                            Simpan Perubahan
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Konfirmasi Hapus Staf -->
        <div x-show="showDeleteModal" x-cloak @click.self="showDeleteModal = false"
            class="fixed inset-0 z-50 overflow-y-auto bg-gray-900/60 backdrop-blur-xs flex items-center justify-center p-4">
            <div
                class="w-full max-w-md rounded-2xl bg-white p-6 shadow-theme-xl dark:bg-gray-900 border border-gray-200 dark:border-gray-800">
                <div class="flex items-center justify-between border-b border-gray-100 dark:border-gray-800 pb-3 mb-4">
                    <div class="flex items-center gap-2.5">
                        <div class="p-2 rounded-xl bg-rose-50 text-rose-600 dark:bg-rose-950/50 dark:text-rose-400">
                            <x-svg.trash-bin class="size-5" />
                        </div>
                        <div>
                            <h3 class="text-base font-bold text-gray-900 dark:text-white">
                                Hapus Pengguna Staf
                            </h3>
                            <p class="text-xs text-gray-500 dark:text-gray-400">Konfirmasi pencabutan akses pengguna</p>
                        </div>
                    </div>
                    <button type="button" @click="showDeleteModal = false"
                        class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200">
                        <x-svg.x class="size-5" />
                    </button>
                </div>

                <div class="space-y-4">
                    <p class="text-sm text-gray-600 dark:text-gray-300">
                        Apakah Anda yakin ingin menghapus akun staf berikut dari sistem?
                    </p>

                    <div
                        class="p-3.5 rounded-xl border border-gray-200 bg-gray-50 dark:border-gray-800 dark:bg-gray-800/40">
                        <div class="font-semibold text-sm text-gray-900 dark:text-white" x-text="deleteUser.name"></div>
                        <div class="text-xs font-mono text-gray-500 dark:text-gray-400 mt-0.5" x-text="deleteUser.email">
                        </div>
                        <div class="mt-2">
                            <span
                                class="inline-flex items-center rounded-md bg-gray-200 dark:bg-gray-700 px-2 py-0.5 text-xs font-medium text-gray-700 dark:text-gray-300"
                                x-text="'Role: ' + deleteUser.role"></span>
                        </div>
                    </div>

                    <div
                        class="p-3 rounded-xl border border-amber-200 bg-amber-50 text-amber-800 dark:border-amber-900/50 dark:bg-amber-950/30 dark:text-amber-300 text-xs leading-relaxed">
                        Pengguna yang dihapus tidak akan dapat lagi masuk (*login*) ke sistem.
                    </div>

                    <form :action="'/master/users/' + deleteUser.id" method="POST"
                        class="pt-3 border-t border-gray-100 dark:border-gray-800 flex items-center justify-end gap-3">
                        @csrf
                        @method('DELETE')
                        <button type="button" @click="showDeleteModal = false"
                            class="px-4 py-2.5 rounded-xl border border-gray-200 text-xs font-semibold text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-800 transition">
                            Batal
                        </button>
                        <button type="submit"
                            class="px-5 py-2.5 rounded-xl bg-rose-600 text-xs font-semibold text-white hover:bg-rose-700 transition shadow-theme-xs">
                            Ya, Hapus Pengguna
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
