import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

class AboutScreen extends ConsumerWidget {
  const AboutScreen({super.key});

  static const _gradient = LinearGradient(
    colors: [Color(0xFF1565C0), Color(0xFF0A1628)],
    begin: Alignment.topCenter,
    end: Alignment.bottomCenter,
  );

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    return PopScope(
      canPop: false,
      onPopInvokedWithResult: (didPop, result) {
        if (!didPop) {
          if (context.canPop()) {
            context.pop();
          } else {
            context.go('/admin/home');
          }
        }
      },
      child: Scaffold(
      extendBodyBehindAppBar: true,
      appBar: AppBar(
        backgroundColor: Colors.transparent,
        elevation: 0,
        leading: IconButton(
          icon: const Icon(Icons.arrow_back, color: Colors.white),
          onPressed: () {
            if (context.canPop()) {
              context.pop();
            } else {
              context.go('/admin/home');
            }
          },
        ),
        title: const Text(
          'About ExtruVision',
          style: TextStyle(color: Colors.white, fontWeight: FontWeight.w600),
        ),
        iconTheme: const IconThemeData(color: Colors.white),
      ),
      body: Container(
        width: double.infinity,
        height: double.infinity,
        decoration: const BoxDecoration(gradient: _gradient),
        child: SafeArea(
          child: SingleChildScrollView(
            padding: const EdgeInsets.symmetric(horizontal: 24),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                const SizedBox(height: 32),
                _buildStekomSection(),
                _buildDivider(),
                _buildAppInfoSection(),
                _buildDivider(),
                _buildDeveloperSection(),
                _buildDivider(),
                _buildDescriptionSection(),
                _buildDivider(),
                _buildApresiasSection(),
                _buildDivider(),
                _buildFooter(),
                const SizedBox(height: 32),
              ],
            ),
          ),
        ),
      ),
    ),
  );
  }

  Widget _buildStekomSection() {
    return Column(
      children: [
        Image.asset(
          'assets/images/logo_stekom.png',
          width: 100,
          height: 100,
          errorBuilder: (context, error, stackTrace) =>
              const Icon(Icons.school, size: 60, color: Colors.white70),
        ),
        const SizedBox(height: 12),
        const Text(
          'Universitas STEKOM',
          textAlign: TextAlign.center,
          style: TextStyle(
            color: Colors.white,
            fontSize: 16,
            fontWeight: FontWeight.bold,
          ),
        ),
        const SizedBox(height: 4),
        const Text(
          'Semarang, Indonesia',
          textAlign: TextAlign.center,
          style: TextStyle(color: Colors.white70, fontSize: 13),
        ),
        const SizedBox(height: 24),
      ],
    );
  }

  Widget _buildAppInfoSection() {
    return Column(
      children: [
        const SizedBox(height: 24),
        Image.asset(
          'assets/images/logo.png',
          width: 80,
          height: 80,
        ),
        const SizedBox(height: 8),
        const Text(
          'ExtruVision',
          textAlign: TextAlign.center,
          style: TextStyle(
            color: Colors.white,
            fontSize: 22,
            fontWeight: FontWeight.bold,
          ),
        ),
        const SizedBox(height: 4),
        Text(
          'v1.0.0 — Thesis Project',
          textAlign: TextAlign.center,
          style: TextStyle(
            color: Colors.white.withValues(alpha: 0.6),
            fontSize: 13,
          ),
        ),
        const SizedBox(height: 24),
      ],
    );
  }

  Widget _buildDeveloperSection() {
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 24),
      child: Center(
        child: Row(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.center,
          children: [
            ClipRRect(
              borderRadius: BorderRadius.circular(16),
              child: Image.asset(
                'assets/images/developer_photo.jpg',
                width: 90,
                height: 120,
                fit: BoxFit.cover,
              ),
            ),
            const SizedBox(width: 16),
            const Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              mainAxisSize: MainAxisSize.min,
              children: [
                Text(
                  'Heru Gunawan',
                  style: TextStyle(
                    color: Colors.white,
                    fontSize: 16,
                    fontWeight: FontWeight.w700,
                  ),
                ),
                SizedBox(height: 4),
                Text(
                  'NIM: 1122100070',
                  style: TextStyle(color: Colors.white70, fontSize: 13),
                ),
                SizedBox(height: 2),
                Text(
                  'S1 Teknik Informatika',
                  style: TextStyle(color: Colors.white70, fontSize: 13),
                ),
                SizedBox(height: 2),
                Text(
                  'Universitas STEKOM',
                  style: TextStyle(color: Colors.white60, fontSize: 12),
                ),
              ],
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildDescriptionSection() {
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 24),
      child: const Text(
        'ExtruVision adalah inovasi solusi digital terintegrasi yang dirancang khusus untuk mengoptimalkan pemantauan proses produksi pada mesin Blown Film Extrusion. Aplikasi ini hadir sebagai proyek tugas akhir (Skripsi) program sarjana sekaligus bentuk kontribusi nyata penulis dalam mendorong digitalisasi manufaktur di industri plastik.\n\nDikembangkan dengan arsitektur hybrid cerdas, ExtruVision menjembatani pencatatan manual operasional dan otomatisasi berbasis IoT secara real-time. Melalui pemantauan parameter yang presisi, aplikasi ini diharapkan mampu meminimalkan downtime, mempermudah analisis performa, serta mendongkrak efektivitas dan produktivitas tim produksi di lapangan.',
        style: TextStyle(
          color: Colors.white70,
          fontSize: 14,
          height: 1.6,
        ),
      ),
    );
  }

  Widget _buildApresiasSection() {
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 24),
      child: const Text(
        'Penulis menyampaikan rasa terima kasih yang sebesar-besarnya kepada Bapak Budi Hartono, M.Kom. selaku Ketua Program Studi S1 Teknik Informatika, serta seluruh civitas akademika Universitas STEKOM dan tim manajemen produksi atas dukungan, bimbingan, dan kesempatan yang diberikan dalam realisasi sistem ini.\n\nSalam hangat, mari maju bersama teknologi! 🚀',
        style: TextStyle(
          color: Colors.white70,
          fontSize: 14,
          height: 1.6,
        ),
      ),
    );
  }

  Widget _buildFooter() {
    return Padding(
      padding: const EdgeInsets.only(top: 8),
      child: Text(
        '© 2026 Heru Gunawan — Universitas STEKOM',
        textAlign: TextAlign.center,
        style: TextStyle(
          color: Colors.white.withValues(alpha: 0.54),
          fontSize: 12,
        ),
      ),
    );
  }

  Widget _buildDivider() {
    return Divider(
      color: Colors.white.withValues(alpha: 0.15),
      height: 32,
    );
  }
}
