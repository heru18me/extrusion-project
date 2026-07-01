@extends('layouts.auth')

@section('title', 'ExtruVision')
@section('subtitle', 'Sign in to your account')

@section('content')
    <form method="POST" action="{{ route('login.submit') }}" x-data="{ loading: false }" @submit="loading = true">
        @csrf

        <div class="space-y-5">

            {{-- Operator number --}}
            <div>
                <label for="operator_number"
                       class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                    Operator number
                </label>
                <input
                    id="operator_number"
                    name="operator_number"
                    type="text"
                    value="{{ old('operator_number') }}"
                    placeholder="Enter your operator number"
                    required
                    autocomplete="username"
                    class="w-full px-4 py-2.5 rounded-lg border text-sm
                           bg-white dark:bg-gray-700
                           text-gray-900 dark:text-gray-100
                           placeholder-gray-400 dark:placeholder-gray-500
                           focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-transparent
                           transition-colors duration-150
                           {{ $errors->has('operator_number') ? 'border-red-400 dark:border-red-500' : 'border-gray-300 dark:border-gray-600' }}"
                >
                @error('operator_number')
                    <p class="mt-1.5 text-xs text-red-500">{{ $message }}</p>
                @enderror
            </div>

            {{-- Password --}}
            <div>
                <label for="password"
                       class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                    Password
                </label>
                <input
                    id="password"
                    name="password"
                    type="password"
                    placeholder="Enter your password"
                    required
                    autocomplete="current-password"
                    class="w-full px-4 py-2.5 rounded-lg border text-sm
                           bg-white dark:bg-gray-700
                           text-gray-900 dark:text-gray-100
                           placeholder-gray-400 dark:placeholder-gray-500
                           focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-transparent
                           transition-colors duration-150
                           {{ $errors->has('password') ? 'border-red-400 dark:border-red-500' : 'border-gray-300 dark:border-gray-600' }}"
                >
                @error('password')
                    <p class="mt-1.5 text-xs text-red-500">{{ $message }}</p>
                @enderror
            </div>

            {{-- Submit --}}
            <button
                type="submit"
                :disabled="loading"
                class="w-full py-2.5 px-4 rounded-lg text-sm font-medium text-white
                       bg-primary-800 hover:bg-primary-900
                       focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-offset-2
                       disabled:opacity-60 disabled:cursor-not-allowed
                       transition-colors duration-150"
            >
                <span x-show="!loading">Sign in</span>
                <span x-show="loading" style="display:none">Signing in...</span>
            </button>

        </div>
    </form>
@endsection
