@php
    $navigation = filament()->getNavigation();
@endphp

<style>
    /* Sembunyikan navigasi horizontal bawaan Filament di Desktop */
    .fi-topbar-nav-groups {
        display: none !important;
    }

    /* Sembunyikan tombol hamburger bawaan Filament di Mobile */
    .fi-topbar-open-sidebar-btn,
    .fi-topbar-close-sidebar-btn {
        display: none !important;
    }

    /* Berikan ruang ekstra di topbar karena hamburger kustom kita mengambang di pojok kiri (Fixed position) */
    .fi-topbar>.fi-topbar-start {
        margin-left: 3.5rem !important;
    }

    /* Kustom Hamburger Tombol Mutlak */
    .btn-burger {
        position: fixed;
        top: 0.75rem;
        left: 1rem;
        z-index: 60;
        display: flex;
        align-items: center;
        justify-content: center;
        width: 2.5rem;
        height: 2.5rem;
        background-color: white;
        border-radius: 0.5rem;
        box-shadow: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
        border: 1px solid #f3f4f6;
        cursor: pointer;
        transition: background-color 150ms ease-in-out;
    }

    .btn-burger:hover {
        background-color: #f3f4f6;
    }

    /* Overlay Kustom */
    .bg-overlay {
        position: fixed;
        inset: 0;
        background-color: rgba(17, 24, 39, 0.4);
        backdrop-filter: blur(4px);
        z-index: 50;
        transition: opacity 300ms;
    }

    /* Panel Kustom */
    .panel-menu {
        position: fixed;
        top: 0;
        bottom: 0;
        left: 0;
        width: 20rem;
        background-color: white;
        box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
        z-index: 55;
        overflow-y: auto;
        display: flex;
        flex-direction: column;
        border-top-right-radius: 1rem;
        border-bottom-right-radius: 1rem;
        transition: transform 300ms ease-in-out;
    }

    /* Tailwind animations replacer */
    .translate-x-full {
        transform: translateX(100%);
    }

    .-translate-x-full {
        transform: translateX(-100%);
    }

    .translate-x-0 {
        transform: translateX(0);
    }
</style>

<div x-data="{ open: false }" @keydown.window.escape="open = false" style="position: relative; z-index: 50;">

    <!-- Hamburger Button Kustom (Muncul di semua ukuran layar) -->
    <button @click="open = !open" type="button" class="btn-burger focus:outline-none">
        <!-- Icon Hamburger (muncul jika menu tertutup) -->
        <svg x-show="!open" style="width: 1.5rem; height: 1.5rem; color: #374151; transition: color 150ms;" fill="none"
            stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path>
        </svg>

        <!-- Icon X (muncul jika menu terbuka) -->
        <svg x-cloak x-show="open" style="width: 1.5rem; height: 1.5rem; color: #374151; transition: color 150ms;"
            fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
        </svg>
    </button>

    <!-- Overlay Latar Belakang Gelap -->
    <div x-cloak x-show="open" x-transition.opacity.duration.300ms @click="open = false" class="bg-overlay"></div>

    <!-- Panel Sidebar Sliding Mobile & Desktop -->
    <div x-cloak x-show="open" x-transition:enter="transition-transform ease-in-out duration-300"
        x-transition:enter-start="-translate-x-full" x-transition:enter-end="translate-x-0"
        x-transition:leave="transition-transform ease-in-out duration-300" x-transition:leave-start="translate-x-0"
        x-transition:leave-end="-translate-x-full" class="panel-menu">

        <!-- Header Sidebar -->
        <div
            style="padding: 1.5rem; padding-bottom: 1.25rem; padding-top: 3rem; border-bottom: 1px solid #f9fafb; display: flex; align-items: center; position: sticky; top: 0; z-index: 10; width: 100%; background: rgba(255,255,255,0.95); backdrop-filter: blur(12px);">
            <div style="display: flex; align-items: center; gap: 0.75rem;">
                <div
                    style="background-color: #111827; color: white; padding: 0.5rem; border-radius: 0.75rem; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);">
                    <svg style="width: 1.25rem; height: 1.25rem;" fill="none" stroke="currentColor"
                        viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M13 10V3L4 14h7v7l9-11h-7z"></path>
                    </svg>
                </div>
                <span style="font-size: 1.25rem; font-weight: 700; color: #111827; letter-spacing: -0.025em;">Main
                    Menu</span>
            </div>
        </div>

        <!-- Links Navigasi -->
        <div
            style="padding: 1.25rem; padding-top: 1.5rem; padding-bottom: 1.5rem; display: flex; flex-direction: column; gap: 2rem; flex: 1;">
            @foreach ($navigation as $group)
                <div style="display: flex; flex-direction: column; gap: 0.75rem;">
                    @if ($group->getLabel())
                        <h3
                            style="padding: 0 0.5rem; font-size: 0.65rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.1em; color: #9ca3af; margin-bottom: 0.5rem;">
                            {{ $group->getLabel() }}
                        </h3>
                    @endif

                    <ul style="display: flex; flex-direction: column; gap: 0.25rem;">
                        @foreach ($group->getItems() as $item)
                            <li>
                                <a href="{{ $item->getUrl() }}" @click="open = false"
                                    style="display: flex; align-items: center; gap: 0.75rem; padding: 0.75rem; border-radius: 0.75rem; font-weight: 500; transition: all 200ms; text-decoration: none; {{ $item->isActive() ? 'background-color: #f3f4f6; color: #111827; box-shadow: 0 1px 2px 0 rgba(0, 0, 0, 0.05);' : 'color: #6b7280;' }}"
                                    onmouseover="if(!{{ $item->isActive() ? 'true' : 'false' }}) { this.style.backgroundColor='#f3f4f6'; this.style.color='#111827'; }"
                                    onmouseout="if(!{{ $item->isActive() ? 'true' : 'false' }}) { this.style.backgroundColor='transparent'; this.style.color='#6b7280'; }">

                                    @if ($item->getIcon())
                                        <x-filament::icon :icon="$item->getIcon()"
                                            style="width: 1.25rem; height: 1.25rem; flex-shrink: 0; color: {{ $item->isActive() ? '#111827' : '#9ca3af' }};" />
                                    @endif

                                    <span
                                        style="flex: 1; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">{{ $item->getLabel() }}</span>

                                    @if ($item->getBadge())
                                        <span
                                            style="display: inline-flex; items-center: center; justify-content: center; padding: 0.125rem 0.5rem; font-size: 0.75rem; font-weight: 700; border-radius: 9999px; background-color: #ffedd5; color: #c2410c;">
                                            {{ $item->getBadge() }}
                                        </span>
                                    @endif
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endforeach
        </div>

        <!-- Footer -->
        <div
            style="padding: 1.5rem; border-top: 1px solid #f9fafb; background-color: rgba(249, 250, 251, 0.5); margin-top: auto;">
            <p
                style="font-size: 0.65rem; text-align: center; color: #9ca3af; text-transform: uppercase; letter-spacing: 0.1em; font-weight: 600;">
                {{ config('app.name', 'Filament Panel') }} &copy; {{ date('Y') }}
            </p>
        </div>
    </div>
</div>
