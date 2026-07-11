@extends('layouts.app')

@section('title', 'About')

@section('content')

    <div class="-m-4 md:-m-6 min-h-full bg-gradient-to-b from-[#050E1F] via-[#071A3E] to-[#0D47A1] p-6 md:p-10">
    <div class="max-w-2xl mx-auto">
        <div class="bg-white/10 backdrop-blur-sm border border-white/15 rounded-2xl shadow p-8">

            {{-- ── STEKOM ────────────────────────────────────────────────────────── --}}
            <div>
                <img src="{{ asset('images/logo_stekom.png') }}" class="h-24 w-24 object-contain mx-auto" alt="Universitas STEKOM">
                <p class="text-lg font-bold text-center text-white mt-3">Universitas STEKOM</p>
                <p class="text-sm text-center text-blue-200 mt-1">Semarang, Indonesia</p>
            </div>

            <hr class="border-white/15 my-6">

            {{-- ── App info ──────────────────────────────────────────────────────── --}}
            <div>
                <img src="{{ asset('images/logo.png') }}" class="h-20 w-20 object-contain mx-auto" alt="ExtruVision">
                <p class="text-sm text-center text-blue-300 mt-2">v1.0.0 — Thesis Project</p>
            </div>

            <hr class="border-white/15 my-6">

            {{-- ── Developer ─────────────────────────────────────────────────────── --}}
            <div class="flex items-center justify-center gap-4">
                <img src="{{ asset('images/developer_photo.jpg') }}" class="rounded-2xl w-[90px] h-[120px] object-cover" alt="Heru Gunawan">
                <div>
                    <p class="font-bold text-white text-base">Heru Gunawan</p>
                    <p class="text-sm text-blue-200 mt-1">NIM: 1122100070</p>
                    <p class="text-sm text-blue-200">S1 Teknik Informatika</p>
                    <p class="text-xs text-blue-300">Universitas STEKOM</p>
                </div>
            </div>

            <hr class="border-white/15 my-6">

            {{-- ── Tech stack ────────────────────────────────────────────────────── --}}
            <div>
                <h3 class="text-sm font-semibold text-white uppercase tracking-wide mb-4">
                    Tech stack
                </h3>
                <dl class="space-y-2 text-sm">
                    <div class="flex justify-between">
                        <dt class="text-blue-200">Backend</dt>
                        <dd class="font-medium text-white">Laravel 12 + MySQL 8</dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-blue-200">Mobile</dt>
                        <dd class="font-medium text-white">Flutter 3.29</dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-blue-200">Web</dt>
                        <dd class="font-medium text-white">Tailwind CSS + Alpine.js</dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-blue-200">Real-time</dt>
                        <dd class="font-medium text-white">Laravel Reverb</dd>
                    </div>
                </dl>
            </div>

            <hr class="border-white/15 my-6">

            {{-- ── Description ───────────────────────────────────────────────────── --}}
            <p class="text-sm text-blue-100 leading-relaxed">
                ExtruVision adalah inovasi solusi digital terintegrasi yang dirancang khusus
                untuk mengoptimalkan pemantauan proses produksi pada mesin Blown Film Extrusion.
                Aplikasi ini hadir sebagai proyek tugas akhir (Skripsi) program sarjana sekaligus
                bentuk kontribusi nyata penulis dalam mendorong digitalisasi manufaktur di industri
                plastik.
                <br><br>
                Dikembangkan dengan arsitektur hybrid cerdas, ExtruVision menjembatani pencatatan
                manual operasional dan otomatisasi berbasis IoT secara real-time. Melalui pemantauan
                parameter yang presisi, aplikasi ini diharapkan mampu meminimalkan downtime,
                mempermudah analisis performa, serta mendongkrak efektivitas dan produktivitas tim
                produksi di lapangan.
            </p>

            <hr class="border-white/15 my-6">

            {{-- ── Apresiasi ─────────────────────────────────────────────────────── --}}
            <p class="text-sm text-blue-100 leading-relaxed">
                Penulis menyampaikan rasa terima kasih yang sebesar-besarnya kepada Bapak Budi
                Hartono, M.Kom. selaku Ketua Program Studi S1 Teknik Informatika, serta seluruh
                civitas akademika Universitas STEKOM dan tim manajemen produksi atas dukungan,
                bimbingan, dan kesempatan yang diberikan dalam realisasi sistem ini.
                <br><br>
                Salam hangat, mari maju bersama teknologi! 🚀
            </p>

            <hr class="border-white/15 my-6">

            {{-- ── Footer ────────────────────────────────────────────────────────── --}}
            <p class="text-xs text-center text-blue-300">
                &copy; 2026 Heru Gunawan — Universitas STEKOM
            </p>

        </div>
    </div>
    </div>

@endsection
