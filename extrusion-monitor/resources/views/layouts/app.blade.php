<!DOCTYPE html>
<html
    lang="{{ str_replace('_', '-', app()->getLocale()) }}"
    x-data="{ darkMode: localStorage.getItem('darkMode') === 'true', sidebarOpen: false }"
    x-init="$watch('darkMode', val => localStorage.setItem('darkMode', val))"
    :class="{ 'dark': darkMode }"
>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'ExtruVision') — ExtruVision</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;500;700&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-gray-100 dark:bg-gray-900 text-gray-900 dark:text-gray-100 font-sans antialiased">

    {{-- Mobile sidebar backdrop --}}
    <div
        x-show="sidebarOpen"
        x-transition:enter="transition-opacity ease-linear duration-300"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition-opacity ease-linear duration-300"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        @click="sidebarOpen = false"
        class="fixed inset-0 z-20 bg-black/50 lg:hidden"
        style="display: none"
    ></div>

    <div class="flex h-screen overflow-hidden">

        {{-- ── Sidebar ────────────────────────────────────────────────────────── --}}
        <aside
            :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
            class="fixed inset-y-0 left-0 z-30 flex flex-col w-64
                   bg-gradient-to-b from-[#050E1F] via-[#0A2472] to-[#1565C0]
                   transition-transform duration-300 ease-in-out
                   lg:relative lg:translate-x-0 lg:flex lg:flex-shrink-0"
        >
            {{-- Branding --}}
            <div class="flex-shrink-0 px-4 py-5 border-b border-blue-800 dark:border-blue-900 flex items-center gap-3">
                <img src="{{ asset('images/logo.png') }}" class="h-10 w-10 object-contain" alt="ExtruVision">
                <div>
                    <p class="font-bold text-lg text-white leading-tight">ExtruVision</p>
                    <p class="text-xs text-blue-200">Production Monitor</p>
                </div>
            </div>

            {{-- Navigation — flex col so user section is pinned to bottom --}}
            <nav class="flex-1 overflow-y-auto flex flex-col py-3">
                @include('components.sidebar-nav')
            </nav>
        </aside>

        {{-- ── Main content ───────────────────────────────────────────────────── --}}
        <div class="flex flex-col flex-1 min-w-0 overflow-hidden">

            {{-- Top bar --}}
            <header class="flex-shrink-0 flex items-center h-16 px-4
                           bg-white dark:bg-gray-800
                           border-b border-gray-200 dark:border-gray-700
                           shadow-sm gap-3">

                {{-- Hamburger — mobile only --}}
                <button
                    @click="sidebarOpen = !sidebarOpen"
                    class="lg:hidden p-2 rounded-md
                           text-gray-500 dark:text-gray-400
                           hover:bg-gray-100 dark:hover:bg-gray-700
                           focus:outline-none transition-colors"
                    aria-label="Toggle sidebar"
                >
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M4 6h16M4 12h16M4 18h16"/>
                    </svg>
                </button>

                {{-- Page title --}}
                <h1 class="flex-1 text-base font-semibold text-gray-800 dark:text-gray-100 truncate">
                    @yield('title', 'Dashboard')
                </h1>

                {{-- Dark mode toggle --}}
                <button
                    @click="darkMode = !darkMode"
                    class="p-2 rounded-md
                           text-gray-500 dark:text-gray-400
                           hover:bg-gray-100 dark:hover:bg-gray-700
                           focus:outline-none transition-colors"
                    :aria-label="darkMode ? 'Switch to light mode' : 'Switch to dark mode'"
                >
                    {{-- Moon — shown in light mode --}}
                    <svg x-show="!darkMode" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"/>
                    </svg>
                    {{-- Sun — shown in dark mode --}}
                    <svg x-show="darkMode" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="display:none">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M12 3v1m0 16v1m8.66-9h-1M4.34 12h-1m15.07-6.07-.71.71M6.34 17.66l-.71.71m12.73 0-.71-.71M6.34 6.34l-.71-.71M12 5a7 7 0 100 14A7 7 0 0012 5z"/>
                    </svg>
                </button>

                {{-- User info — hidden on small screens --}}
                @auth
                <div class="hidden sm:flex items-center gap-3 pl-3 border-l border-gray-200 dark:border-gray-700">
                    <div class="text-right min-w-0">
                        <p class="text-sm font-medium text-gray-800 dark:text-gray-100 leading-tight truncate max-w-[160px]">
                            {{ auth()->user()->name }}
                        </p>
                        <p class="text-xs text-gray-500 dark:text-gray-400 leading-tight">
                            {{ auth()->user()->position }}
                        </p>
                    </div>
                    <div class="w-8 h-8 flex-shrink-0 rounded-full
                                bg-primary-100 dark:bg-gray-700
                                flex items-center justify-center">
                        <span class="text-primary-800 dark:text-gray-300 text-xs font-bold leading-none select-none">
                            {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                        </span>
                    </div>
                </div>
                @endauth

            </header>

            {{-- Scrollable page content --}}
            <main class="flex-1 overflow-y-auto p-4 md:p-6">
                @yield('content')
            </main>

        </div>
    </div>

</body>
</html>
