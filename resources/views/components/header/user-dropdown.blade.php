@php
    $user = auth()->user();
    $initials = 'ST';
    $roleName = 'Staf';
    $isAdmin = false;

    if ($user) {
        $words = explode(' ', trim($user->name));
        $initials = count($words) >= 2 
            ? strtoupper(substr($words[0], 0, 1) . substr($words[1], 0, 1))
            : strtoupper(substr($user->name, 0, 2));
            
        $isAdmin = $user->hasRole('Admin');
        $roleName = $isAdmin ? 'Admin' : 'Front Desk';
    }
@endphp

<x-ui.dropdown-menu>
    <x-ui.dropdown-menu.trigger class="dropdown-toggle flex items-center text-gray-700 dark:text-gray-400">
        <span class="me-3 flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-brand-50 font-semibold text-brand-600 border border-brand-200 dark:bg-brand-950/40 dark:border-brand-800 dark:text-brand-400">
            {{ $initials }}
        </span>

        <div class="text-left me-2 hidden sm:block">
            <span class="block text-sm font-medium text-gray-800 dark:text-white/90 leading-tight">
                {{ $user->name ?? 'Guest User' }}
            </span>
            <span class="block text-[11px] font-normal {{ $isAdmin ? 'text-blue-600 dark:text-blue-400' : 'text-amber-600 dark:text-amber-400' }}">
                {{ $roleName }}
            </span>
        </div>

        <x-svg.chevron-down class="size-4 text-gray-500 duration-200 dark:text-gray-400" x-bind:class="open ? 'rotate-180' : 'rotate-0'" />
    </x-ui.dropdown-menu.trigger>

    <x-ui.dropdown-menu.content align="end" :side-offset="12" class="w-64 p-3">
        <div class="px-3 py-2">
            <div class="flex items-center justify-between gap-2">
                <span class="block text-sm font-semibold text-gray-800 dark:text-white/90 truncate">
                    {{ $user->name ?? 'Guest User' }}
                </span>
                @if($isAdmin)
                    <span class="inline-flex items-center rounded bg-blue-50 px-1.5 py-0.5 text-[10px] font-medium text-blue-700 ring-1 ring-inset ring-blue-700/10 dark:bg-blue-900/30 dark:text-blue-400">
                        Admin
                    </span>
                @else
                    <span class="inline-flex items-center rounded bg-amber-50 px-1.5 py-0.5 text-[10px] font-medium text-amber-700 ring-1 ring-inset ring-amber-700/10 dark:bg-amber-900/30 dark:text-amber-400">
                        Front Desk
                    </span>
                @endif
            </div>
            <span class="mt-0.5 block text-xs text-gray-500 dark:text-gray-400 truncate">
                {{ $user->email ?? 'staff@primahomestay.com' }}
            </span>
        </div>

        <x-ui.dropdown-menu.separator />

        <form id="logout-form" method="POST" action="{{ route('logout') }}" class="hidden">
            @csrf
        </form>
        <x-ui.dropdown-menu.item variant="destructive" x-on:click.capture="document.getElementById('logout-form').submit()">
            <x-svg.log-out class="size-5" />
            Keluar (Sign Out)
        </x-ui.dropdown-menu.item>
    </x-ui.dropdown-menu.content>
</x-ui.dropdown-menu>
