import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:hive_flutter/hive_flutter.dart';

import '../../../core/constants/app_colors.dart';
import '../../../providers/auth_provider.dart';
import '../../../providers/theme_provider.dart';

/// Halaman profil dan pengaturan sesi untuk operator yang sedang login.
///
/// Menampilkan informasi profil pengguna, pengaturan auto-lock,
/// dan opsi sign out.
class OperatorUserScreen extends ConsumerStatefulWidget {
  const OperatorUserScreen({super.key});

  @override
  ConsumerState<OperatorUserScreen> createState() => _OperatorUserScreenState();
}

class _OperatorUserScreenState extends ConsumerState<OperatorUserScreen> {
  // Nilai slider durasi auto-lock dalam menit (1–30)
  late double _lockMinutes;

  @override
  void initState() {
    super.initState();
    // Baca pengaturan yang tersimpan di Hive, default 5 menit
    final box = Hive.box('app_settings');
    _lockMinutes = (box.get('lock_minutes', defaultValue: 5) as int).toDouble();
  }

  /// Menyimpan durasi lock ke Hive dan memperbarui tampilan.
  Future<void> _saveLockDuration(double value) async {
    setState(() => _lockMinutes = value);
    final box = Hive.box('app_settings');
    await box.put('lock_minutes', value.round());
  }

  @override
  Widget build(BuildContext context) {
    final user = ref.watch(currentUserProvider);
    final isDark = ref.watch(themeProvider) == ThemeMode.dark;

    return Scaffold(
      backgroundColor:
          isDark ? AppColors.darkBackground : AppColors.lightBackground,
      body: SingleChildScrollView(
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            // Header bergaya gradient dengan avatar
            _buildHeader(context, isDark),

            // Konten profil dan pengaturan
            Padding(
              padding: const EdgeInsets.all(16.0),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  // Informasi akun
                  _buildProfileCard(user, isDark),
                  const SizedBox(height: 16),

                  // Pengaturan auto-lock
                  _buildLockSettingsCard(isDark),
                  const SizedBox(height: 16),

                  // Tombol sign out
                  _buildSignOutButton(),
                  const SizedBox(height: 24),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }

  // ─── Header ──────────────────────────────────────────────────────────────────

  Widget _buildHeader(BuildContext context, bool isDark) {
    final user = ref.watch(currentUserProvider);

    return Container(
      width: double.infinity,
      decoration: BoxDecoration(
        gradient: LinearGradient(
          colors: isDark
              ? [AppColors.primaryDark, const Color(0xFF0D47A1)]
              : [AppColors.primary, AppColors.primaryLight],
          begin: Alignment.topLeft,
          end: Alignment.bottomRight,
        ),
        borderRadius: const BorderRadius.only(
          bottomLeft: Radius.circular(24),
          bottomRight: Radius.circular(24),
        ),
      ),
      padding: EdgeInsets.only(
        top: MediaQuery.of(context).padding.top + 16,
        left: 20,
        right: 20,
        bottom: 32,
      ),
      child: Column(
        children: [
          // Baris atas: tombol kembali dan toggle tema
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              const Text(
                'My profile',
                style: TextStyle(
                  color: Colors.white,
                  fontSize: 22,
                  fontWeight: FontWeight.bold,
                ),
              ),
              IconButton(
                icon: Icon(
                  isDark ? Icons.light_mode_outlined : Icons.dark_mode_outlined,
                  color: Colors.white,
                ),
                tooltip: 'Toggle theme',
                onPressed: () => ref.read(themeProvider.notifier).toggle(),
              ),
            ],
          ),
          const SizedBox(height: 24),

          // Avatar lingkaran dengan inisial nama
          CircleAvatar(
            radius: 40,
            backgroundColor: Colors.white.withValues(alpha: 0.25),
            child: Text(
              user?.name.isNotEmpty == true
                  ? user!.name[0].toUpperCase()
                  : '?',
              style: const TextStyle(
                color: Colors.white,
                fontSize: 32,
                fontWeight: FontWeight.bold,
              ),
            ),
          ),
          const SizedBox(height: 12),

          // Nama lengkap operator
          Text(
            user?.name ?? '',
            style: const TextStyle(
              color: Colors.white,
              fontSize: 20,
              fontWeight: FontWeight.w600,
            ),
          ),
          const SizedBox(height: 4),

          // Badge operator number atau role
          Container(
            padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 4),
            decoration: BoxDecoration(
              color: Colors.white.withValues(alpha: 0.2),
              borderRadius: BorderRadius.circular(20),
            ),
            child: Text(
              user?.operatorNumber != null
                  ? 'Operator ID: ${user!.operatorNumber}'
                  : user?.role.toUpperCase() ?? '',
              style: const TextStyle(
                color: Colors.white,
                fontSize: 13,
              ),
            ),
          ),
        ],
      ),
    );
  }

  // ─── Kartu Profil ─────────────────────────────────────────────────────────────

  Widget _buildProfileCard(dynamic user, bool isDark) {
    return Card(
      elevation: 0,
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(16),
        side: BorderSide(
            color: isDark ? AppColors.darkBorder : AppColors.lightBorder),
      ),
      color: isDark ? AppColors.darkSurface : AppColors.lightSurface,
      child: Padding(
        padding: const EdgeInsets.all(20.0),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            const Text(
              'Account',
              style: TextStyle(fontSize: 16, fontWeight: FontWeight.bold),
            ),
            const SizedBox(height: 16),
            _buildInfoRow(
              isDark,
              icon: Icons.person_outline,
              label: 'Full name',
              value: user?.name ?? '—',
            ),
            const Divider(height: 24),
            _buildInfoRow(
              isDark,
              icon: Icons.email_outlined,
              label: 'Email',
              value: user?.email ?? '—',
            ),
            if (user?.operatorNumber != null) ...[
              const Divider(height: 24),
              _buildInfoRow(
                isDark,
                icon: Icons.badge_outlined,
                label: 'Operator number',
                value: user.operatorNumber,
              ),
            ],
            if (user?.dateJoined != null) ...[
              const Divider(height: 24),
              _buildInfoRow(
                isDark,
                icon: Icons.calendar_today_outlined,
                label: 'Date joined',
                value: user.dateJoined,
              ),
            ],
            if (user?.workingDuration != null) ...[
              const Divider(height: 24),
              _buildInfoRow(
                isDark,
                icon: Icons.work_history_outlined,
                label: 'Working duration',
                value: user.workingDuration,
              ),
            ],
          ],
        ),
      ),
    );
  }

  Widget _buildInfoRow(
    bool isDark, {
    required IconData icon,
    required String label,
    required String value,
  }) {
    return Row(
      children: [
        Icon(
          icon,
          size: 20,
          color: AppColors.primary,
        ),
        const SizedBox(width: 12),
        Expanded(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(
                label,
                style: TextStyle(
                  fontSize: 12,
                  color: isDark
                      ? AppColors.darkTextSecondary
                      : AppColors.lightTextSecondary,
                ),
              ),
              const SizedBox(height: 2),
              Text(
                value,
                style: const TextStyle(
                  fontSize: 15,
                  fontWeight: FontWeight.w500,
                ),
              ),
            ],
          ),
        ),
      ],
    );
  }

  // ─── Kartu Pengaturan Auto-Lock ───────────────────────────────────────────────

  Widget _buildLockSettingsCard(bool isDark) {
    return Card(
      elevation: 0,
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(16),
        side: BorderSide(
            color: isDark ? AppColors.darkBorder : AppColors.lightBorder),
      ),
      color: isDark ? AppColors.darkSurface : AppColors.lightSurface,
      child: Padding(
        padding: const EdgeInsets.all(20.0),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            const Row(
              children: [
                Icon(Icons.lock_clock_outlined, color: AppColors.primary, size: 20),
                SizedBox(width: 8),
                Text(
                  'Session lock',
                  style: TextStyle(fontSize: 16, fontWeight: FontWeight.bold),
                ),
              ],
            ),
            const SizedBox(height: 8),
            Text(
              'App will lock automatically after ${_lockMinutes.round()} minute${_lockMinutes.round() == 1 ? '' : 's'} in background',
              style: TextStyle(
                fontSize: 13,
                color: isDark
                    ? AppColors.darkTextSecondary
                    : AppColors.lightTextSecondary,
              ),
            ),
            const SizedBox(height: 16),

            // Slider untuk memilih durasi lock
            Slider(
              value: _lockMinutes,
              min: 1,
              max: 30,
              divisions: 29,
              activeColor: AppColors.primary,
              label: '${_lockMinutes.round()} min',
              onChanged: _saveLockDuration,
            ),

            // Label min dan max
            const Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                Text('1 min', style: TextStyle(fontSize: 11)),
                Text('30 min', style: TextStyle(fontSize: 11)),
              ],
            ),
          ],
        ),
      ),
    );
  }

  // ─── Tombol Sign Out ──────────────────────────────────────────────────────────

  Widget _buildSignOutButton() {
    return OutlinedButton.icon(
      onPressed: () {
        // Konfirmasi sebelum logout
        showDialog<bool>(
          context: context,
          builder: (ctx) => AlertDialog(
            title: const Text('Sign out'),
            content: const Text('Are you sure you want to sign out?'),
            actions: [
              TextButton(
                onPressed: () => Navigator.of(ctx).pop(false),
                child: const Text('Cancel'),
              ),
              TextButton(
                onPressed: () => Navigator.of(ctx).pop(true),
                style: TextButton.styleFrom(
                  foregroundColor: AppColors.error,
                ),
                child: const Text('Sign out'),
              ),
            ],
          ),
        ).then((confirmed) {
          if (confirmed == true && mounted) {
            ref.read(authProvider.notifier).logout();
          }
        });
      },
      icon: const Icon(Icons.logout, color: AppColors.error),
      label: const Text(
        'Sign out',
        style: TextStyle(color: AppColors.error),
      ),
      style: OutlinedButton.styleFrom(
        padding: const EdgeInsets.symmetric(vertical: 14),
        side: const BorderSide(color: AppColors.error),
        shape: RoundedRectangleBorder(
          borderRadius: BorderRadius.circular(12),
        ),
      ),
    );
  }
}
