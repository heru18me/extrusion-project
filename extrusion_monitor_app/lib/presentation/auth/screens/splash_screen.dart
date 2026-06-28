import 'dart:async';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:hive_flutter/hive_flutter.dart';

import '../../../providers/auth_provider.dart';

/// Ditampilkan saat aplikasi dimulai (/). Memeriksa penyimpanan Hive lokal
/// dan mencocokkannya ke server dengan batas waktu maksimal 3 detik.
class SplashScreen extends ConsumerStatefulWidget {
  const SplashScreen({super.key});

  @override
  ConsumerState<SplashScreen> createState() => _SplashScreenState();
}

class _SplashScreenState extends ConsumerState<SplashScreen>
    with SingleTickerProviderStateMixin {
  late AnimationController _controller;
  late Animation<double> _fadeAnimation;

  @override
  void initState() {
    super.initState();

    _controller = AnimationController(
      vsync: this,
      duration: const Duration(milliseconds: 800),
    );
    _fadeAnimation = Tween<double>(
      begin: 0,
      end: 1,
    ).animate(CurvedAnimation(parent: _controller, curve: Curves.easeOut));
    _controller.forward();

    // Jalankan pengecekan token dengan pembatasan waktu tunggu (timeout)
    WidgetsBinding.instance.addPostFrameCallback((_) {
      _checkAuth();
    });
  }

  Future<void> _checkAuth() async {
    // BUG 2: Ensure splash stays visible for at least 3 seconds
    await Future.delayed(const Duration(seconds: 3));

    final box = Hive.box('auth_data');
    final String? token = box.get('token') as String?;

    // 1. Cek token lokal di Hive terlebih dahulu
    // 2. Jika token kosong, langsung arahkan ke halaman login (tanpa panggil API)
    if (token == null || token.isEmpty) {
      if (mounted) context.go('/login');
      return;
    }

    // 3. Jika token ditemukan, panggil API /auth/me dengan pembatasan waktu
    try {
      final repo = ref.read(authRepositoryProvider);

      // Batasi waktu tunggu maksimal 3 detik, jika terlampaui batalkan dengan TimeoutException
      final user = await Future.any([
        repo.getMe(),
        Future.delayed(
          const Duration(seconds: 3),
        ).then((_) => throw TimeoutException('Splash check timeout')),
      ]);

      if (user == null) {
        // API ditolak oleh server
        await box.delete('token');
        await box.delete('user');
        if (mounted) context.go('/login');
      } else {
        // Jika sukses, perbarui state provider dan arahkan sesuai role user
        ref.read(authProvider.notifier).setSession(user, token);
        if (mounted) {
          if (user.role == 'admin') {
            context.go('/admin/home');
          } else {
            context.go('/operator/home');
          }
        }
      }
    } catch (e) {
      // 5. Jika API gagal atau terjadi timeout, hapus data token dan arahkan ke login
      await box.delete('token');
      await box.delete('user');
      ref.read(authProvider.notifier).clearSession();
      if (mounted) context.go('/login');
    }
  }

  @override
  void dispose() {
    _controller.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      body: Container(
        width: double.infinity,
        height: double.infinity,
        decoration: const BoxDecoration(
          gradient: LinearGradient(
            colors: [Color(0xFF1565C0), Color(0xFF0A1628)],
            begin: Alignment.topCenter,
            end: Alignment.bottomCenter,
          ),
        ),
        child: Stack(
          children: [
            // ── Centered content ────────────────────────────────────────
            FadeTransition(
              opacity: _fadeAnimation,
              child: Center(
                child: Column(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    Image.asset(
                      'assets/images/logo.png',
                      width: 280,
                      height: 280,
                      errorBuilder: (context, error, stackTrace) {
                        return const Icon(
                          Icons.precision_manufacturing_outlined,
                          size: 120,
                          color: Colors.white,
                        );
                      },
                    ),
                    const SizedBox(height: 40),
                    const SizedBox(
                      width: 24,
                      height: 24,
                      child: CircularProgressIndicator(
                        color: Colors.white,
                        strokeWidth: 2,
                      ),
                    ),
                  ],
                ),
              ),
            ),

            // ── Footer ──────────────────────────────────────────────────
            const Positioned(
              bottom: 0,
              left: 0,
              right: 0,
              child: SafeArea(
                child: Padding(
                  padding: EdgeInsets.only(bottom: 16.0),
                  child: Text(
                    'Developed by Heru Gunawan',
                    textAlign: TextAlign.center,
                    style: TextStyle(
                      color: Colors.white54,
                      fontSize: 12.0,
                      letterSpacing: 0.3,
                    ),
                  ),
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }
}
