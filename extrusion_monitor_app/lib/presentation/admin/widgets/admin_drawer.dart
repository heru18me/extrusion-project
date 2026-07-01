import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../core/constants/app_colors.dart';
import '../../../providers/auth_provider.dart';
import '../../../providers/theme_provider.dart';

class AdminDrawer extends ConsumerWidget {
  final String currentRoute;

  const AdminDrawer({super.key, required this.currentRoute});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final isDark = Theme.of(context).brightness == Brightness.dark;
    final themeMode = ref.watch(themeProvider);

    return Drawer(
      width: 280,
      backgroundColor: isDark ? const Color(0xFF0D1420) : Colors.white,
      child: SafeArea(
        child: Column(
          children: [
            _buildHeader(context, isDark),
            Expanded(
              child: ListView(
                padding: EdgeInsets.zero,
                children: [
                  const SizedBox(height: 8),
                  // Group 1 — Main
                  _buildNavItem(
                    context,
                    icon: Icons.dashboard_outlined,
                    label: 'Home',
                    route: '/admin/home',
                    isDark: isDark,
                  ),
                  _buildNavItem(
                    context,
                    icon: Icons.show_chart_outlined,
                    label: 'Engineering',
                    route: '/admin/engineering',
                    isDark: isDark,
                  ),
                  _buildNavItem(
                    context,
                    icon: Icons.history_outlined,
                    label: 'History',
                    route: '/admin/history',
                    isDark: isDark,
                  ),
                  _buildNavItem(
                    context,
                    icon: Icons.tune_outlined,
                    label: 'Parameters',
                    route: '/admin/parameter',
                    isDark: isDark,
                  ),
                  _buildNavItem(
                    context,
                    icon: Icons.settings_outlined,
                    label: 'Settings',
                    route: '/admin/setting',
                    isDark: isDark,
                  ),
                  const Divider(height: 1, indent: 16, endIndent: 16),
                  const SizedBox(height: 8),
                  // Group 2 — Manage
                  _buildNavItem(
                    context,
                    icon: Icons.inventory_2_outlined,
                    label: 'Products',
                    route: '/admin/product',
                    isDark: isDark,
                  ),
                  _buildNavItem(
                    context,
                    icon: Icons.business_outlined,
                    label: 'Customers',
                    route: '/admin/customer',
                    isDark: isDark,
                  ),
                  _buildNavItem(
                    context,
                    icon: Icons.people_outline,
                    label: 'Users',
                    route: '/admin/user',
                    isDark: isDark,
                  ),
                  Padding(
                    padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 1),
                    child: ListTile(
                      dense: true,
                      leading: Icon(
                        Icons.info_outline,
                        size: 20,
                        color: currentRoute == '/about'
                            ? AppColors.primary
                            : (isDark
                                ? AppColors.darkTextSecondary
                                : AppColors.lightTextSecondary),
                      ),
                      title: Text(
                        'About',
                        style: TextStyle(
                          fontSize: 14,
                          fontWeight: currentRoute == '/about'
                              ? FontWeight.w600
                              : FontWeight.normal,
                          color: currentRoute == '/about'
                              ? AppColors.primary
                              : (isDark
                                  ? AppColors.darkTextPrimary
                                  : AppColors.lightTextPrimary),
                        ),
                      ),
                      tileColor: currentRoute == '/about'
                          ? AppColors.primary.withValues(alpha: 0.1)
                          : null,
                      shape: RoundedRectangleBorder(
                          borderRadius: BorderRadius.circular(8)),
                      contentPadding: const EdgeInsets.symmetric(
                          horizontal: 8, vertical: 0),
                      onTap: () {
                        Navigator.of(context).pop();
                        context.push('/about');
                      },
                    ),
                  ),
                  const Divider(height: 1, indent: 16, endIndent: 16),
                  const SizedBox(height: 8),
                  // Dark mode toggle
                  _buildDarkModeToggle(context, ref, themeMode, isDark),
                  const SizedBox(height: 4),
                  // Sign out
                  _buildSignOut(context, ref, isDark),
                  const SizedBox(height: 8),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildHeader(BuildContext context, bool isDark) {
    return Container(
      width: double.infinity,
      decoration: BoxDecoration(
        gradient: LinearGradient(
          begin: Alignment.topLeft,
          end: Alignment.bottomRight,
          colors: isDark
              ? [const Color(0xFF0D1B2A), const Color(0xFF1A3050)]
              : [AppColors.primary, const Color(0xFF0D47A1)],
        ),
      ),
      padding: const EdgeInsets.fromLTRB(20, 24, 8, 20),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                const Text(
                  'ExtruVision',
                  style: TextStyle(
                    color: Colors.white,
                    fontSize: 18,
                    fontWeight: FontWeight.bold,
                  ),
                ),
                const SizedBox(height: 2),
                Text(
                  'Admin Panel',
                  style: TextStyle(
                    color: Colors.white.withValues(alpha: 0.7),
                    fontSize: 12,
                  ),
                ),
              ],
            ),
          ),
          IconButton(
            icon: const Icon(Icons.close, color: Colors.white70, size: 20),
            onPressed: () => Navigator.of(context).pop(),
            padding: const EdgeInsets.all(8),
            constraints: const BoxConstraints(),
          ),
        ],
      ),
    );
  }

  Widget _buildNavItem(
    BuildContext context, {
    required IconData icon,
    required String label,
    required String route,
    required bool isDark,
  }) {
    final isActive = currentRoute == route;

    return Padding(
      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 1),
      child: ListTile(
        dense: true,
        leading: Icon(
          icon,
          size: 20,
          color: isActive
              ? AppColors.primary
              : (isDark
                  ? AppColors.darkTextSecondary
                  : AppColors.lightTextSecondary),
        ),
        title: Text(
          label,
          style: TextStyle(
            fontSize: 14,
            fontWeight: isActive ? FontWeight.w600 : FontWeight.normal,
            color: isActive
                ? AppColors.primary
                : (isDark
                    ? AppColors.darkTextPrimary
                    : AppColors.lightTextPrimary),
          ),
        ),
        tileColor:
            isActive ? AppColors.primary.withValues(alpha: 0.1) : null,
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(8)),
        contentPadding:
            const EdgeInsets.symmetric(horizontal: 8, vertical: 0),
        onTap: () {
          Navigator.of(context).pop();
          if (currentRoute != route) {
            context.go(route);
          }
        },
      ),
    );
  }

  Widget _buildDarkModeToggle(
    BuildContext context,
    WidgetRef ref,
    ThemeMode themeMode,
    bool isDark,
  ) {
    final isDarkMode = themeMode == ThemeMode.dark;
    return Padding(
      padding: const EdgeInsets.symmetric(horizontal: 8),
      child: ListTile(
        dense: true,
        leading: Icon(
          isDarkMode ? Icons.dark_mode_outlined : Icons.light_mode_outlined,
          size: 20,
          color: isDark
              ? AppColors.darkTextSecondary
              : AppColors.lightTextSecondary,
        ),
        title: Text(
          'Dark mode',
          style: TextStyle(
            fontSize: 14,
            color: isDark
                ? AppColors.darkTextPrimary
                : AppColors.lightTextPrimary,
          ),
        ),
        trailing: Switch(
          value: isDarkMode,
          onChanged: (_) => ref.read(themeProvider.notifier).toggle(),
        ),
        contentPadding:
            const EdgeInsets.symmetric(horizontal: 8, vertical: 0),
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(8)),
      ),
    );
  }

  Widget _buildSignOut(BuildContext context, WidgetRef ref, bool isDark) {
    return Padding(
      padding: const EdgeInsets.symmetric(horizontal: 8),
      child: ListTile(
        dense: true,
        leading: const Icon(
          Icons.logout,
          size: 20,
          color: AppColors.error,
        ),
        title: const Text(
          'Sign out',
          style: TextStyle(
            fontSize: 14,
            color: AppColors.error,
          ),
        ),
        contentPadding:
            const EdgeInsets.symmetric(horizontal: 8, vertical: 0),
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(8)),
        onTap: () async {
          Navigator.of(context).pop();
          await ref.read(authProvider.notifier).logout();
          if (context.mounted) {
            context.go('/');
          }
        },
      ),
    );
  }
}
