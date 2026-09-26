@php
    $navItems = [
        [
            'route' => 'dashboard',
            'label' => 'Dashboard',
            'icon'  => 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6',
        ],
        [
            'route' => 'parameter',
            'label' => 'Parameter input',
            'icon'  => 'M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z',
        ],
        [
            'route' => 'engineering',
            'label' => 'Engineering',
            'icon'  => 'M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z',
        ],
        [
            'route' => 'history',
            'label' => 'History',
            'icon'  => 'M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z',
        ],
        [
            'route' => 'preview',
            'label' => 'Live preview',
            'icon'  => 'M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z',
        ],
        [
            'route' => 'settings',
            'label' => 'Setting Machine',
            'icon'  => 'M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z M15 12a3 3 0 11-6 0 3 3 0 016 0z',
        ],
        [
            'route' => 'products',
            'label' => 'Products',
            'icon'  => 'M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4',
        ],
        [
            'route' => 'customers',
            'label' => 'Customers',
            'icon'  => 'M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-2 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4',
        ],
        [
            'route' => 'users',
            'label' => 'Users',
            'icon'  => 'M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z',
        ],
        [
            'route' => 'about',
            'label' => 'About',
            'icon'  => 'M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
        ],
    ];
@endphp

{{-- ── Navigation items ────────────────────────────────────────────────────── --}}
<ul class="space-y-0.5">
    @foreach ($navItems as $item)
        @php $isActive = request()->routeIs($item['route'] . '*'); @endphp
        <li>
            <a href="{{ route($item['route']) }}"
               class="flex items-center gap-3 py-2.5 pl-[9px] pr-4 text-sm font-medium
                      border-l-[3px] transition-colors duration-150
                      @if($isActive)
                          border-white bg-white/15 text-white
                      @else
                          border-transparent text-primary-100
                          hover:bg-white/10 hover:text-white
                          dark:text-gray-400 dark:hover:text-white
                      @endif"
            >
                <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                     aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75"
                          d="{{ $item['icon'] }}"/>
                </svg>
                {{ $item['label'] }}
            </a>
        </li>
    @endforeach
</ul>

{{-- ── Spacer — pushes user section to bottom of flex-col nav ──────────────── --}}
<div class="flex-1 min-h-0"></div>

{{-- ── User info + Sign out ────────────────────────────────────────────────── --}}
@auth
<div class="border-t border-primary-700 dark:border-gray-800 mt-2 pt-3">

    {{-- Operator number + department --}}
    <div class="px-4 pb-3">
        <p class="text-xs font-medium text-primary-200 dark:text-gray-400 truncate">
            #{{ auth()->user()->operator_number }}
        </p>
        @if(auth()->user()->department)
            <p class="text-xs text-primary-400 dark:text-gray-600 truncate mt-0.5">
                {{ auth()->user()->department }}
            </p>
        @endif
    </div>

    {{-- Sign out --}}
    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button
            type="submit"
            class="flex items-center gap-3 w-full py-2.5 pl-[9px] pr-4 text-sm font-medium
                   border-l-[3px] border-transparent
                   text-primary-100 hover:bg-white/10 hover:text-white
                   dark:text-gray-400 dark:hover:text-white
                   transition-colors duration-150"
        >
            <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                 aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75"
                      d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
            </svg>
            Sign out
        </button>
    </form>

</div>
@endauth
