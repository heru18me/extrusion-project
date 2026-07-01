<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>@yield('title', 'Sign in') — ExtruVision</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;500;700&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="font-sans antialiased min-h-screen flex flex-col"
      style="background: linear-gradient(135deg, #0d47a1 0%, #1565c0 45%, #1976d2 100%);">

    <div class="flex-1 flex items-center justify-center px-4 py-12">

        <div class="w-full max-w-md">

            {{-- App name --}}
            <div class="text-center mb-8">
                <h1 class="text-3xl font-bold text-white tracking-wide">ExtruVision</h1>
                <p class="mt-1 text-blue-200 text-sm">@yield('subtitle', 'Sign in to your account')</p>
            </div>

            {{-- Card --}}
            <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-2xl px-8 py-10">
                @yield('content')
            </div>

        </div>

    </div>

    {{-- Footer --}}
    <footer class="py-4 text-center">
        <p class="text-blue-200/70 text-xs">Developed by Heru Gunawan</p>
    </footer>

</body>
</html>
