@extends('layouts.app')

@section('title', 'About')

@section('content')

    <div class="max-w-2xl mx-auto space-y-6">

        {{-- ── App info ─────────────────────────────────────────────────────────── --}}
        <div class="rounded-xl shadow-sm bg-primary-700 dark:bg-primary-900 text-center p-8">
            <div class="mx-auto mb-4 w-16 h-16 rounded-full bg-white/15 flex items-center justify-center">
                <svg class="w-9 h-9 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75"
                          d="M9 3v2m6-2v2M9 19v2m6-2v2M5 9H3m2 6H3m18-6h-2m2 6h-2M7 19h10a2 2 0 002-2V7a2 2 0 00-2-2H7a2 2 0 00-2 2v10a2 2 0 002 2zM9 9h6v6H9V9z"/>
                </svg>
            </div>
            <h2 class="text-xl font-bold text-white">ExtruVision</h2>
            <p class="text-sm text-primary-100 dark:text-gray-400 mt-1">Version 1.0.0</p>
            <p class="text-sm text-primary-100 dark:text-gray-300 mt-3">
                Machine monitoring system for blown film plastic extrusion
            </p>
        </div>

        {{-- ── Developer info ───────────────────────────────────────────────────── --}}
        <div class="rounded-xl shadow-sm bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 p-6">
            <h3 class="text-sm font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide mb-4">
                Developer
            </h3>
            <dl class="space-y-2 text-sm">
                <div class="flex justify-between">
                    <dt class="text-gray-500 dark:text-gray-400">Name</dt>
                    <dd class="font-medium text-gray-900 dark:text-gray-100">Heru Gunawan</dd>
                </div>
                <div class="flex justify-between">
                    <dt class="text-gray-500 dark:text-gray-400">NIM</dt>
                    <dd class="font-medium text-gray-900 dark:text-gray-100">1122100070</dd>
                </div>
                <div class="flex justify-between">
                    <dt class="text-gray-500 dark:text-gray-400">Program</dt>
                    <dd class="font-medium text-gray-900 dark:text-gray-100">S1 Teknik Informatika</dd>
                </div>
                <div class="flex justify-between">
                    <dt class="text-gray-500 dark:text-gray-400">University</dt>
                    <dd class="font-medium text-gray-900 dark:text-gray-100">Universitas STEKOM</dd>
                </div>
            </dl>
            <p class="mt-4 text-center text-xs font-medium text-primary-700 dark:text-primary-400">
                Thesis Project 2026
            </p>
        </div>

        {{-- ── Tech stack ───────────────────────────────────────────────────────── --}}
        <div class="rounded-xl shadow-sm bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 p-6">
            <h3 class="text-sm font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide mb-4">
                Tech stack
            </h3>
            <dl class="space-y-2 text-sm">
                <div class="flex justify-between">
                    <dt class="text-gray-500 dark:text-gray-400">Backend</dt>
                    <dd class="font-medium text-gray-900 dark:text-gray-100">Laravel 12 + MySQL 8</dd>
                </div>
                <div class="flex justify-between">
                    <dt class="text-gray-500 dark:text-gray-400">Mobile</dt>
                    <dd class="font-medium text-gray-900 dark:text-gray-100">Flutter 3.29</dd>
                </div>
                <div class="flex justify-between">
                    <dt class="text-gray-500 dark:text-gray-400">Web</dt>
                    <dd class="font-medium text-gray-900 dark:text-gray-100">Tailwind CSS + Alpine.js</dd>
                </div>
                <div class="flex justify-between">
                    <dt class="text-gray-500 dark:text-gray-400">Real-time</dt>
                    <dd class="font-medium text-gray-900 dark:text-gray-100">Laravel Reverb</dd>
                </div>
            </dl>
        </div>

        {{-- ── Footer ───────────────────────────────────────────────────────────── --}}
        <div class="text-center text-xs text-gray-500 dark:text-gray-400 pb-4">
            <p>Developed by Heru Gunawan</p>
            <p class="mt-0.5">&copy; 2026 Universitas STEKOM</p>
        </div>

    </div>

@endsection
