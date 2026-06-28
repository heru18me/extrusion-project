import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/constants/app_colors.dart';
import '../../../core/constants/app_sizes.dart';
import '../../../providers/theme_provider.dart';

class AboutScreen extends ConsumerWidget {
  const AboutScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final isDark = ref.watch(themeProvider) == ThemeMode.dark;
    
    return Scaffold(
      backgroundColor: isDark ? AppColors.darkBackground : AppColors.lightBackground,
      appBar: AppBar(
        title: const Text('About ExtruVision'),
        centerTitle: true,
      ),
      body: SingleChildScrollView(
        padding: const EdgeInsets.all(AppSizes.spaceL),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            _buildHeader(isDark),
            const SizedBox(height: AppSizes.spaceXL),
            _buildAboutAppSection(isDark),
            const SizedBox(height: AppSizes.spaceXL),
            _buildDeveloperProfileSection(isDark),
            const SizedBox(height: AppSizes.spaceXL),
            _buildAcknowledgementSection(isDark),
            const SizedBox(height: AppSizes.spaceXXL),
            _buildFooter(isDark),
          ],
        ),
      ),
    );
  }

  Widget _buildHeader(bool isDark) {
    return Column(
      children: [
        Image.asset(
          'assets/images/logo.png',
          width: 100,
          height: 100,
        ),
        const SizedBox(height: AppSizes.spaceM),
        const Text(
          'ExtruVision',
          style: TextStyle(
            color: Color(0xFF1565C0),
            fontSize: 28,
            fontWeight: FontWeight.bold,
            letterSpacing: 0.5,
          ),
        ),
        const SizedBox(height: AppSizes.spaceXS),
        Text(
          'Smart Blown Film Extrusion Monitor',
          style: TextStyle(
            color: isDark ? AppColors.darkTextSecondary : AppColors.lightTextSecondary,
            fontSize: 14,
          ),
        ),
      ],
    );
  }

  Widget _buildAboutAppSection(bool isDark) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          'Tentang ExtruVision',
          style: TextStyle(
            color: isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary,
            fontSize: 18,
            fontWeight: FontWeight.bold,
          ),
        ),
        const SizedBox(height: AppSizes.spaceM),
        Text(
          'ExtruVision adalah inovasi solusi digital terintegrasi yang dirancang khusus untuk mengoptimalkan pemantauan proses produksi pada mesin Blown Film Extrusion. Aplikasi ini hadir sebagai proyek tugas akhir (Skripsi) program sarjana sekaligus bentuk kontribusi nyata penulis dalam mendorong digitalisasi manufaktur di industri plastik.\n\nDikembangkan dengan arsitektur hybrid cerdas, ExtruVision menjembatani pencatatan manual operasional dan otomatisasi berbasis IoT secara real-time. Melalui pemantauan parameter yang presisi, aplikasi ini diharapkan mampu meminimalkan downtime, mempermudah analisis performa, serta mendongkrak efektivitas dan produktivitas tim produksi di lapangan.',
          style: TextStyle(
            color: isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary,
            fontSize: 14,
            height: 1.5,
          ),
        ),
      ],
    );
  }

  Widget _buildDeveloperProfileSection(bool isDark) {
    final cardColor = isDark ? AppColors.darkSurface : AppColors.lightSurface;
    final borderColor = isDark ? AppColors.darkBorder : AppColors.lightBorder;
    final textColor = isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary;
    final subtitleColor = isDark ? AppColors.darkTextSecondary : AppColors.lightTextSecondary;

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          'Profil Pengembang',
          style: TextStyle(
            color: textColor,
            fontSize: 18,
            fontWeight: FontWeight.bold,
          ),
        ),
        const SizedBox(height: AppSizes.spaceM),
        Card(
          elevation: 0,
          color: cardColor,
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(12),
            side: BorderSide(color: borderColor),
          ),
          child: Padding(
            padding: const EdgeInsets.all(AppSizes.spaceL),
            child: Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                ClipOval(
                  child: Container(
                    width: 80,
                    height: 80,
                    color: AppColors.primary.withValues(alpha: 0.1),
                    child: Image.asset(
                      'assets/images/developer_photo.jpg',
                      fit: BoxFit.cover,
                      errorBuilder: (context, error, stackTrace) =>
                          const Icon(Icons.person, size: 40, color: AppColors.primary),
                    ),
                  ),
                ),
                const SizedBox(width: AppSizes.spaceL),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        'Heru Gunawan',
                        style: TextStyle(
                          color: textColor,
                          fontSize: 16,
                          fontWeight: FontWeight.bold,
                        ),
                      ),
                      const SizedBox(height: 4),
                      Text('NIM: 1122100070', style: TextStyle(color: subtitleColor, fontSize: 13)),
                      Text('S1 Teknik Informatika (S.Kom)', style: TextStyle(color: subtitleColor, fontSize: 13)),
                      Text('Fakultas Studi Akademik', style: TextStyle(color: subtitleColor, fontSize: 13)),
                      Text('Universitas STEKOM', style: TextStyle(color: subtitleColor, fontSize: 13)),
                    ],
                  ),
                ),
              ],
            ),
          ),
        ),
        const SizedBox(height: AppSizes.spaceM),
        Card(
          elevation: 0,
          color: cardColor,
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(12),
            side: BorderSide(color: borderColor),
          ),
          child: Padding(
            padding: const EdgeInsets.all(AppSizes.spaceL),
            child: Center(
              child: Container(
                width: 120,
                height: 60,
                decoration: BoxDecoration(
                  color: AppColors.primary.withValues(alpha: 0.05),
                  borderRadius: BorderRadius.circular(8),
                ),
                child: Image.asset(
                  'assets/images/logo_stekom.png',
                  fit: BoxFit.contain,
                  errorBuilder: (context, error, stackTrace) =>
                      const Icon(Icons.school, size: 32, color: AppColors.primary),
                ),
              ),
            ),
          ),
        ),
      ],
    );
  }

  Widget _buildAcknowledgementSection(bool isDark) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          'Apresiasi & Terima Kasih',
          style: TextStyle(
            color: isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary,
            fontSize: 18,
            fontWeight: FontWeight.bold,
          ),
        ),
        const SizedBox(height: AppSizes.spaceM),
        Text(
          'Penulis menyampaikan rasa terima kasih yang sebesar-besarnya kepada Bapak Budi Hartono, M.Kom. selaku Ketua Program Studi S1 Teknik Informatika, serta seluruh civitas akademika Universitas STEKOM dan tim manajemen produksi atas dukungan, bimbingan, dan kesempatan yang diberikan dalam realisasi sistem ini.\n\nSalam hangat, mari maju bersama teknologi! 🚀',
          style: TextStyle(
            color: isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary,
            fontSize: 14,
            height: 1.5,
          ),
        ),
      ],
    );
  }

  Widget _buildFooter(bool isDark) {
    return Text(
      '© 2025 Heru Gunawan — Universitas STEKOM',
      textAlign: TextAlign.center,
      style: TextStyle(
        color: isDark ? AppColors.darkTextSecondary : AppColors.lightTextSecondary,
        fontSize: 12,
      ),
    );
  }
}
