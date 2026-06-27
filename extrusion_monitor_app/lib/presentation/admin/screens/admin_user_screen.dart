import 'package:dio/dio.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../core/constants/app_colors.dart';
import '../../../data/models/user_model.dart';
import '../../../providers/auth_provider.dart';
import '../../../providers/operator_provider.dart';

class AdminUserScreen extends ConsumerStatefulWidget {
  const AdminUserScreen({super.key});

  @override
  ConsumerState<AdminUserScreen> createState() => _AdminUserScreenState();
}

class _AdminUserScreenState extends ConsumerState<AdminUserScreen> {
  String _selectedFilter = 'All';

  static const _filters = [
    'All',
    'Engineer',
    'Supervisor',
    'Asst. Supervisor',
    'Operator Mix',
    'Operator',
  ];

  List<UserModel> _applyFilter(List<UserModel> users) {
    switch (_selectedFilter) {
      case 'Engineer':
        return users.where((u) => u.role == 'admin').toList();
      case 'Supervisor':
        return users.where((u) => u.position == 'Supervisor').toList();
      case 'Asst. Supervisor':
        return users.where((u) => u.position == 'Assistant Supervisor').toList();
      case 'Operator Mix':
        return users.where((u) => u.position == 'Operator Mix Material').toList();
      case 'Operator':
        return users.where((u) => u.position == 'Operator').toList();
      default:
        return users;
    }
  }

  @override
  Widget build(BuildContext context) {
    final usersAsync = ref.watch(allUsersProvider);
    final isDark = Theme.of(context).brightness == Brightness.dark;

    return Scaffold(
      backgroundColor:
          isDark ? AppColors.darkBackground : AppColors.lightBackground,
      body: CustomScrollView(
        slivers: [
          _buildAppBar(isDark),
          _buildFilterBar(isDark),
          ...usersAsync.when(
            skipLoadingOnReload: true,
            data: (users) => _buildList(_applyFilter(users)),
            loading: () => [_buildSkeleton()],
            error: (_, _) => [_buildError(context)],
          ),
        ],
      ),
      bottomNavigationBar: _buildBottomNav(context),
    );
  }

  SliverAppBar _buildAppBar(bool isDark) {
    return SliverAppBar(
      expandedHeight: 100,
      pinned: true,
      backgroundColor: Colors.transparent,
      surfaceTintColor: Colors.transparent,
      elevation: 0,
      automaticallyImplyLeading: false,
      titleSpacing: 16,
      title: const Text(
        'Users',
        style: TextStyle(
          color: Colors.white,
          fontSize: 20,
          fontWeight: FontWeight.bold,
        ),
      ),
      actions: [
        IconButton(
          icon: const Icon(Icons.add_outlined, color: Colors.white),
          tooltip: 'Add user',
          onPressed: () => _showUserForm(null),
        ),
        const SizedBox(width: 4),
      ],
      flexibleSpace: _UserAppBarBg(isDark: isDark),
    );
  }

  Widget _buildFilterBar(bool isDark) {
    return SliverToBoxAdapter(
      child: SizedBox(
        height: 48,
        child: ListView.separated(
          scrollDirection: Axis.horizontal,
          padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
          itemCount: _filters.length,
          separatorBuilder: (_, _) => const SizedBox(width: 8),
          itemBuilder: (_, index) {
            final filter = _filters[index];
            final isSelected = _selectedFilter == filter;
            return FilterChip(
              label: Text(filter),
              selected: isSelected,
              onSelected: (_) => setState(() => _selectedFilter = filter),
              selectedColor: AppColors.primary.withValues(alpha: 0.15),
              checkmarkColor: AppColors.primary,
              labelStyle: TextStyle(
                fontSize: 12,
                fontWeight: isSelected ? FontWeight.w600 : FontWeight.normal,
                color: isSelected
                    ? AppColors.primary
                    : (isDark
                        ? AppColors.darkTextSecondary
                        : AppColors.lightTextSecondary),
              ),
            );
          },
        ),
      ),
    );
  }

  List<Widget> _buildList(List<UserModel> users) {
    if (users.isEmpty) {
      return [
        SliverFillRemaining(
          child: Center(
            child: Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                Icon(
                  Icons.people_outline,
                  size: 64,
                  color: AppColors.lightTextHint,
                ),
                const SizedBox(height: 16),
                const Text('No users found'),
              ],
            ),
          ),
        ),
      ];
    }
    return [
      SliverPadding(
        padding: const EdgeInsets.fromLTRB(0, 8, 0, 100),
        sliver: SliverList(
          delegate: SliverChildBuilderDelegate(
            (_, index) => _UserCard(
              user: users[index],
              onEdit: () => _showUserForm(users[index]),
              onResetPassword: () => _showResetPasswordSheet(users[index]),
              onToggle: () => _handleToggle(users[index]),
              onDelete: () => _handleDelete(users[index]),
            ),
            childCount: users.length,
          ),
        ),
      ),
    ];
  }

  Widget _buildSkeleton() {
    return SliverList(
      delegate: SliverChildBuilderDelegate(
        (_, _) => const _UserCardSkeleton(),
        childCount: 6,
      ),
    );
  }

  Widget _buildError(BuildContext context) {
    return SliverFillRemaining(
      child: Center(
        child: Column(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            Icon(
              Icons.wifi_off,
              size: 64,
              color: AppColors.noData.withValues(alpha: 0.5),
            ),
            const SizedBox(height: 16),
            Text(
              'Connection error. Please try again',
              style: Theme.of(context).textTheme.titleMedium,
              textAlign: TextAlign.center,
            ),
            const SizedBox(height: 24),
            FilledButton(
              onPressed: () => ref.invalidate(allUsersProvider),
              child: const Text('Retry'),
            ),
          ],
        ),
      ),
    );
  }

  void _showUserForm(UserModel? user) {
    showModalBottomSheet<void>(
      context: context,
      isScrollControlled: true,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(20)),
      ),
      builder: (_) => _UserFormSheet(
        user: user,
        onSaved: (isEdit) {
          ref.invalidate(allUsersProvider);
          if (mounted) {
            ScaffoldMessenger.of(context).showSnackBar(
              SnackBar(
                content: Text(
                  isEdit
                      ? 'User updated successfully'
                      : 'User created successfully',
                ),
              ),
            );
          }
        },
      ),
    );
  }

  void _showResetPasswordSheet(UserModel user) {
    showModalBottomSheet<void>(
      context: context,
      isScrollControlled: true,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(20)),
      ),
      builder: (_) => _ResetPasswordSheet(
        user: user,
        onSaved: () {
          if (mounted) {
            ScaffoldMessenger.of(context).showSnackBar(
              const SnackBar(content: Text('Password has been reset')),
            );
          }
        },
      ),
    );
  }

  Future<void> _handleToggle(UserModel user) async {
    if (user.isActive) {
      final confirmed = await showDialog<bool>(
        context: context,
        builder: (ctx) => AlertDialog(
          title: const Text('Deactivate user?'),
          content: const Text('Deactivate this user?'),
          actions: [
            TextButton(
              onPressed: () => Navigator.pop(ctx, false),
              child: const Text('Cancel'),
            ),
            FilledButton(
              style: FilledButton.styleFrom(backgroundColor: AppColors.error),
              onPressed: () => Navigator.pop(ctx, true),
              child: const Text('Confirm'),
            ),
          ],
        ),
      );
      if (confirmed != true) return;
    }

    try {
      final repo = ref.read(operatorRepositoryProvider);
      await repo.toggleUser(user.id);
      ref.invalidate(allUsersProvider);
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(
              user.isActive ? 'User deactivated' : 'User activated',
            ),
          ),
        );
      }
    } on DioException {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(content: Text('Connection error. Please try again')),
        );
      }
    }
  }

  Future<void> _handleDelete(UserModel user) async {
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: const Text('Delete user?'),
        content: const Text('Delete this user? This cannot be undone.'),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(ctx, false),
            child: const Text('Cancel'),
          ),
          FilledButton(
            style: FilledButton.styleFrom(backgroundColor: AppColors.error),
            onPressed: () => Navigator.pop(ctx, true),
            child: const Text('Delete'),
          ),
        ],
      ),
    );
    if (confirmed != true) return;

    try {
      final repo = ref.read(operatorRepositoryProvider);
      await repo.deleteUser(user.id);
      ref.invalidate(allUsersProvider);
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(content: Text('User deleted')),
        );
      }
    } on DioException catch (e) {
      if (e.response?.statusCode == 422) {
        if (mounted) {
          ScaffoldMessenger.of(context).showSnackBar(
            const SnackBar(
              content: Text(
                'Cannot delete user with existing records. Deactivate instead.',
              ),
            ),
          );
        }
      } else {
        if (mounted) {
          ScaffoldMessenger.of(context).showSnackBar(
            const SnackBar(
                content: Text('Connection error. Please try again')),
          );
        }
      }
    }
  }

  NavigationBar _buildBottomNav(BuildContext context) {
    return NavigationBar(
      height: 62,
      selectedIndex: 4,
      indicatorColor: AppColors.primary.withValues(alpha: 0.15),
      onDestinationSelected: (index) {
        switch (index) {
          case 0:
            context.go('/admin/home');
          case 1:
            context.go('/admin/engineering');
          case 2:
            context.go('/admin/history');
          case 3:
            context.go('/admin/setting');
          case 4:
            _showMoreMenu(context);
        }
      },
      destinations: const [
        NavigationDestination(
          icon: Icon(Icons.home_outlined),
          selectedIcon: Icon(Icons.home),
          label: 'Home',
        ),
        NavigationDestination(
          icon: Icon(Icons.engineering_outlined),
          selectedIcon: Icon(Icons.engineering),
          label: 'Engineering',
        ),
        NavigationDestination(
          icon: Icon(Icons.history_outlined),
          selectedIcon: Icon(Icons.history),
          label: 'History',
        ),
        NavigationDestination(
          icon: Icon(Icons.settings_outlined),
          selectedIcon: Icon(Icons.settings),
          label: 'Settings',
        ),
        NavigationDestination(
          icon: Icon(Icons.more_horiz),
          label: 'More',
        ),
      ],
    );
  }

  void _showMoreMenu(BuildContext context) {
    showModalBottomSheet<void>(
      context: context,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(20)),
      ),
      builder: (sheetCtx) => SafeArea(
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            const SizedBox(height: 8),
            Container(
              width: 40,
              height: 4,
              decoration: BoxDecoration(
                color: Colors.grey.shade300,
                borderRadius: BorderRadius.circular(2),
              ),
            ),
            const SizedBox(height: 8),
            ListTile(
              leading: const Icon(Icons.tune_outlined),
              title: const Text('Parameters'),
              onTap: () {
                Navigator.pop(sheetCtx);
                context.push('/admin/parameter');
              },
            ),
            ListTile(
              leading: const Icon(Icons.inventory_2_outlined),
              title: const Text('Products'),
              onTap: () {
                Navigator.pop(sheetCtx);
                context.push('/admin/product');
              },
            ),
            ListTile(
              leading: const Icon(Icons.business_outlined),
              title: const Text('Customers'),
              onTap: () {
                Navigator.pop(sheetCtx);
                context.push('/admin/customer');
              },
            ),
            ListTile(
              leading: const Icon(
                Icons.people_outline,
                color: AppColors.primary,
              ),
              title: const Text(
                'Users',
                style: TextStyle(
                  fontWeight: FontWeight.w600,
                  color: AppColors.primary,
                ),
              ),
              onTap: () => Navigator.pop(sheetCtx),
            ),
            const Divider(),
            ListTile(
              leading: const Icon(Icons.logout, color: AppColors.error),
              title: const Text(
                'Sign out',
                style: TextStyle(color: AppColors.error),
              ),
              onTap: () async {
                Navigator.pop(sheetCtx);
                await ref.read(authProvider.notifier).logout();
                if (mounted && context.mounted) {
                  context.go('/');
                }
              },
            ),
            const SizedBox(height: 8),
          ],
        ),
      ),
    );
  }
}

// ─── App Bar Background ───────────────────────────────────────────────────────

class _UserAppBarBg extends StatelessWidget {
  final bool isDark;

  const _UserAppBarBg({required this.isDark});

  @override
  Widget build(BuildContext context) {
    return Stack(
      children: [
        Container(
          decoration: BoxDecoration(
            gradient: LinearGradient(
              begin: Alignment.topLeft,
              end: Alignment.bottomRight,
              colors: isDark
                  ? [const Color(0xFF0D1B2A), const Color(0xFF1A3050)]
                  : [AppColors.primary, const Color(0xFF0D47A1)],
            ),
          ),
        ),
        Positioned.fill(
          child: Align(
            alignment: Alignment.centerRight,
            child: Padding(
              padding: const EdgeInsets.only(right: 16),
              child: Icon(
                Icons.people_outline,
                size: 60,
                color: Colors.white.withValues(alpha: 0.07),
              ),
            ),
          ),
        ),
      ],
    );
  }
}

// ─── Avatar Initials Helper ───────────────────────────────────────────────────

String _initials(String name) {
  final parts = name.trim().split(RegExp(r'\s+'));
  if (parts.length >= 2 && parts[0].isNotEmpty && parts[1].isNotEmpty) {
    return '${parts[0][0]}${parts[1][0]}'.toUpperCase();
  }
  if (parts.isNotEmpty && parts[0].isNotEmpty) {
    return parts[0][0].toUpperCase();
  }
  return '?';
}

// ─── User Card ────────────────────────────────────────────────────────────────

class _UserCard extends StatelessWidget {
  final UserModel user;
  final VoidCallback onEdit;
  final VoidCallback onResetPassword;
  final VoidCallback onToggle;
  final VoidCallback onDelete;

  const _UserCard({
    required this.user,
    required this.onEdit,
    required this.onResetPassword,
    required this.onToggle,
    required this.onDelete,
  });

  @override
  Widget build(BuildContext context) {
    final isDark = Theme.of(context).brightness == Brightness.dark;
    final textPrimary =
        isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary;
    final textMuted =
        isDark ? AppColors.darkTextSecondary : AppColors.lightTextSecondary;

    return Card(
      margin: const EdgeInsets.fromLTRB(12, 0, 12, 8),
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(12),
        side: BorderSide(
          color: isDark ? AppColors.darkBorder : AppColors.lightBorder,
        ),
      ),
      elevation: 0,
      color: isDark ? AppColors.darkSurface : AppColors.lightSurface,
      child: Padding(
        padding: const EdgeInsets.fromLTRB(12, 10, 12, 10),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          mainAxisSize: MainAxisSize.min,
          children: [
            // Header row: avatar + name + badge
            Row(
              children: [
                CircleAvatar(
                  radius: 20,
                  backgroundColor: AppColors.primary,
                  child: Text(
                    _initials(user.name),
                    style: const TextStyle(
                      color: Colors.white,
                      fontSize: 13,
                      fontWeight: FontWeight.bold,
                    ),
                  ),
                ),
                const SizedBox(width: 10),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      Text(
                        user.name,
                        style: TextStyle(
                          fontSize: 15,
                          fontWeight: FontWeight.bold,
                          color: textPrimary,
                        ),
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                      ),
                      Text(
                        user.operatorNumber,
                        style: TextStyle(fontSize: 12, color: textMuted),
                      ),
                    ],
                  ),
                ),
                _ActiveBadge(isActive: user.isActive),
              ],
            ),
            const SizedBox(height: 8),
            // Info row: position chip + department chip + engineer badge
            Wrap(
              spacing: 6,
              runSpacing: 4,
              children: [
                if (user.position.isNotEmpty)
                  _InfoChip(label: user.position, tint: _ChipTint.grey),
                if (user.department != null && user.department!.isNotEmpty)
                  _InfoChip(label: user.department!, tint: _ChipTint.blue),
                if (user.isAdmin)
                  _InfoChip(label: 'Engineer', tint: _ChipTint.amber),
              ],
            ),
            const SizedBox(height: 10),
            // Actions row
            Wrap(
              spacing: 8,
              runSpacing: 6,
              children: [
                SizedBox(
                  height: 32,
                  child: OutlinedButton(
                    onPressed: onEdit,
                    style: OutlinedButton.styleFrom(
                      padding: const EdgeInsets.symmetric(horizontal: 12),
                      textStyle: const TextStyle(fontSize: 12),
                    ),
                    child: const Text('Edit'),
                  ),
                ),
                SizedBox(
                  height: 32,
                  child: OutlinedButton(
                    onPressed: onResetPassword,
                    style: OutlinedButton.styleFrom(
                      padding: const EdgeInsets.symmetric(horizontal: 12),
                      textStyle: const TextStyle(fontSize: 12),
                    ),
                    child: const Text('Reset password'),
                  ),
                ),
                SizedBox(
                  height: 32,
                  child: OutlinedButton(
                    onPressed: onToggle,
                    style: OutlinedButton.styleFrom(
                      padding: const EdgeInsets.symmetric(horizontal: 12),
                      textStyle: const TextStyle(fontSize: 12),
                      foregroundColor:
                          user.isActive ? AppColors.error : AppColors.success,
                      side: BorderSide(
                        color: user.isActive
                            ? AppColors.error
                            : AppColors.success,
                      ),
                    ),
                    child: Text(user.isActive ? 'Deactivate' : 'Activate'),
                  ),
                ),
                if (!user.isActive)
                  SizedBox(
                    height: 32,
                    child: IconButton.outlined(
                      onPressed: onDelete,
                      icon: const Icon(Icons.delete_outline, size: 18),
                      tooltip: 'Delete user',
                      style: IconButton.styleFrom(
                        foregroundColor: AppColors.error,
                        side: const BorderSide(color: AppColors.error),
                        padding: EdgeInsets.zero,
                      ),
                    ),
                  ),
              ],
            ),
          ],
        ),
      ),
    );
  }
}

// ─── Chip Tint Enum ───────────────────────────────────────────────────────────

enum _ChipTint { grey, blue, amber }

class _InfoChip extends StatelessWidget {
  final String label;
  final _ChipTint tint;

  const _InfoChip({required this.label, required this.tint});

  @override
  Widget build(BuildContext context) {
    final (bg, fg) = switch (tint) {
      _ChipTint.grey => (Colors.grey.withValues(alpha: 0.15), Colors.grey.shade700),
      _ChipTint.blue => (
          AppColors.primary.withValues(alpha: 0.12),
          AppColors.primary
        ),
      _ChipTint.amber => (
          Colors.amber.withValues(alpha: 0.15),
          Colors.amber.shade800
        ),
    };

    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
      decoration: BoxDecoration(
        color: bg,
        borderRadius: BorderRadius.circular(8),
      ),
      child: Text(
        label,
        style: TextStyle(fontSize: 11, fontWeight: FontWeight.w500, color: fg),
      ),
    );
  }
}

// ─── Active Badge ─────────────────────────────────────────────────────────────

class _ActiveBadge extends StatelessWidget {
  final bool isActive;

  const _ActiveBadge({required this.isActive});

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
      decoration: BoxDecoration(
        color: isActive
            ? AppColors.success.withValues(alpha: 0.12)
            : AppColors.error.withValues(alpha: 0.12),
        borderRadius: BorderRadius.circular(12),
      ),
      child: Text(
        isActive ? 'Active' : 'Inactive',
        style: TextStyle(
          fontSize: 11,
          fontWeight: FontWeight.w600,
          color: isActive ? AppColors.success : AppColors.error,
        ),
      ),
    );
  }
}

// ─── User Card Skeleton ───────────────────────────────────────────────────────

class _UserCardSkeleton extends StatelessWidget {
  const _UserCardSkeleton();

  @override
  Widget build(BuildContext context) {
    final isDark = Theme.of(context).brightness == Brightness.dark;
    final shimmer = isDark ? AppColors.darkBorder : AppColors.lightBorder;

    Widget box(double w, double h) => Container(
          width: w,
          height: h,
          decoration: BoxDecoration(
            color: shimmer,
            borderRadius: BorderRadius.circular(4),
          ),
        );

    return Card(
      margin: const EdgeInsets.fromLTRB(12, 0, 12, 8),
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
      elevation: 0,
      color: isDark ? AppColors.darkSurface : AppColors.lightSurface,
      child: Padding(
        padding: const EdgeInsets.fromLTRB(12, 10, 12, 12),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          mainAxisSize: MainAxisSize.min,
          children: [
            Row(
              children: [
                Container(
                  width: 40,
                  height: 40,
                  decoration: BoxDecoration(
                    color: shimmer,
                    shape: BoxShape.circle,
                  ),
                ),
                const SizedBox(width: 10),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      box(120, 14),
                      const SizedBox(height: 5),
                      box(60, 11),
                    ],
                  ),
                ),
                box(52, 22),
              ],
            ),
            const SizedBox(height: 8),
            Row(
              children: [
                box(80, 20),
                const SizedBox(width: 6),
                box(70, 20),
              ],
            ),
            const SizedBox(height: 10),
            Row(
              children: [
                box(50, 28),
                const SizedBox(width: 8),
                box(90, 28),
                const SizedBox(width: 8),
                box(72, 28),
              ],
            ),
          ],
        ),
      ),
    );
  }
}

// ─── User Form Sheet ──────────────────────────────────────────────────────────

class _UserFormSheet extends ConsumerStatefulWidget {
  final UserModel? user;
  final void Function(bool isEdit) onSaved;

  const _UserFormSheet({this.user, required this.onSaved});

  @override
  ConsumerState<_UserFormSheet> createState() => _UserFormSheetState();
}

class _UserFormSheetState extends ConsumerState<_UserFormSheet> {
  final _formKey = GlobalKey<FormState>();
  late final TextEditingController _nameCtrl;
  late final TextEditingController _opNumCtrl;
  late final TextEditingController _positionCtrl;
  late final TextEditingController _departmentCtrl;
  late final TextEditingController _passwordCtrl;

  String _selectedRole = 'operator';
  DateTime? _selectedDate;
  bool _isLoading = false;

  // Inline API errors per field
  String? _nameError;
  String? _opNumError;
  String? _positionError;
  String? _passwordError;

  bool get _isEdit => widget.user != null;

  @override
  void initState() {
    super.initState();
    final u = widget.user;
    _nameCtrl = TextEditingController(text: u?.name ?? '');
    _opNumCtrl = TextEditingController(text: u?.operatorNumber ?? '');
    _positionCtrl = TextEditingController(text: u?.position ?? '');
    _departmentCtrl = TextEditingController(text: u?.department ?? '');
    _passwordCtrl = TextEditingController();
    _selectedRole = u?.role ?? 'operator';
    if (u?.dateJoined != null) {
      _selectedDate = DateTime.tryParse(u!.dateJoined!);
    }
  }

  @override
  void dispose() {
    _nameCtrl.dispose();
    _opNumCtrl.dispose();
    _positionCtrl.dispose();
    _departmentCtrl.dispose();
    _passwordCtrl.dispose();
    super.dispose();
  }

  String _formatDate(DateTime date) {
    final y = date.year.toString().padLeft(4, '0');
    final m = date.month.toString().padLeft(2, '0');
    final d = date.day.toString().padLeft(2, '0');
    return '$y-$m-$d';
  }

  @override
  Widget build(BuildContext context) {
    final bottomInset = MediaQuery.viewInsetsOf(context).bottom;

    return Padding(
      padding: EdgeInsets.only(bottom: bottomInset),
      child: SingleChildScrollView(
        child: Padding(
          padding: const EdgeInsets.fromLTRB(20, 16, 20, 24),
          child: Form(
            key: _formKey,
            child: Column(
              mainAxisSize: MainAxisSize.min,
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Center(
                  child: Container(
                    width: 40,
                    height: 4,
                    margin: const EdgeInsets.only(bottom: 16),
                    decoration: BoxDecoration(
                      color: Colors.grey.shade300,
                      borderRadius: BorderRadius.circular(2),
                    ),
                  ),
                ),
                Text(
                  _isEdit ? 'Edit user' : 'Add user',
                  style: Theme.of(context)
                      .textTheme
                      .titleLarge
                      ?.copyWith(fontWeight: FontWeight.bold),
                ),
                const SizedBox(height: 20),
                // Full name
                TextFormField(
                  controller: _nameCtrl,
                  decoration: InputDecoration(
                    labelText: 'Full name',
                    hintText: 'Enter full name',
                    border: const OutlineInputBorder(),
                    errorText: _nameError,
                  ),
                  validator: (v) => (v == null || v.trim().isEmpty)
                      ? 'This field is required'
                      : null,
                  onChanged: (_) {
                    if (_nameError != null) setState(() => _nameError = null);
                  },
                ),
                const SizedBox(height: 14),
                // Operator number
                TextFormField(
                  controller: _opNumCtrl,
                  keyboardType: TextInputType.text,
                  decoration: InputDecoration(
                    labelText: 'Operator number',
                    hintText: 'e.g. 03948, 04065',
                    border: const OutlineInputBorder(),
                    errorText: _opNumError,
                  ),
                  validator: (v) => (v == null || v.trim().isEmpty)
                      ? 'This field is required'
                      : null,
                  onChanged: (_) {
                    if (_opNumError != null) setState(() => _opNumError = null);
                  },
                ),
                const SizedBox(height: 14),
                // Role dropdown
                DropdownButtonFormField<String>(
                  initialValue: _selectedRole,
                  decoration: const InputDecoration(
                    labelText: 'Role',
                    border: OutlineInputBorder(),
                  ),
                  items: const [
                    DropdownMenuItem(
                      value: 'operator',
                      child: Text('Operator'),
                    ),
                    DropdownMenuItem(
                      value: 'admin',
                      child: Text('Engineer (Admin)'),
                    ),
                  ],
                  onChanged: (v) {
                    if (v != null) setState(() => _selectedRole = v);
                  },
                ),
                const SizedBox(height: 14),
                // Position
                TextFormField(
                  controller: _positionCtrl,
                  decoration: InputDecoration(
                    labelText: 'Position',
                    hintText: 'e.g. Supervisor, Operator',
                    border: const OutlineInputBorder(),
                    errorText: _positionError,
                  ),
                  validator: (v) => (v == null || v.trim().isEmpty)
                      ? 'This field is required'
                      : null,
                  onChanged: (_) {
                    if (_positionError != null) {
                      setState(() => _positionError = null);
                    }
                  },
                ),
                const SizedBox(height: 14),
                // Department (optional)
                TextFormField(
                  controller: _departmentCtrl,
                  decoration: const InputDecoration(
                    labelText: 'Department',
                    hintText: 'e.g. Extrusion 1',
                    border: OutlineInputBorder(),
                  ),
                ),
                const SizedBox(height: 14),
                // Date joined (optional)
                GestureDetector(
                  onTap: _pickDate,
                  child: AbsorbPointer(
                    child: TextFormField(
                      decoration: const InputDecoration(
                        labelText: 'Date joined',
                        hintText: 'Select date',
                        border: OutlineInputBorder(),
                        suffixIcon: Icon(Icons.calendar_today_outlined),
                      ),
                      controller: TextEditingController(
                        text: _selectedDate != null
                            ? _formatDate(_selectedDate!)
                            : '',
                      ),
                    ),
                  ),
                ),
                // Password (add mode only)
                if (!_isEdit) ...[
                  const SizedBox(height: 14),
                  TextFormField(
                    controller: _passwordCtrl,
                    obscureText: true,
                    decoration: InputDecoration(
                      labelText: 'Password',
                      hintText: 'Min. 6 characters (default: ext123)',
                      border: const OutlineInputBorder(),
                      errorText: _passwordError,
                    ),
                    validator: (v) {
                      if (v == null || v.isEmpty) {
                        return 'This field is required';
                      }
                      if (v.length < 6) {
                        return 'Password must be at least 6 characters';
                      }
                      return null;
                    },
                    onChanged: (_) {
                      if (_passwordError != null) {
                        setState(() => _passwordError = null);
                      }
                    },
                  ),
                ],
                const SizedBox(height: 24),
                Row(
                  children: [
                    Expanded(
                      child: OutlinedButton(
                        onPressed:
                            _isLoading ? null : () => Navigator.pop(context),
                        child: const Text('Cancel'),
                      ),
                    ),
                    const SizedBox(width: 12),
                    Expanded(
                      child: FilledButton(
                        onPressed: _isLoading ? null : _submit,
                        style: FilledButton.styleFrom(
                          backgroundColor: AppColors.primary,
                        ),
                        child: _isLoading
                            ? const SizedBox(
                                width: 20,
                                height: 20,
                                child: CircularProgressIndicator(
                                  strokeWidth: 2,
                                  color: Colors.white,
                                ),
                              )
                            : Text(_isEdit ? 'Save' : 'Save user'),
                      ),
                    ),
                  ],
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }

  Future<void> _pickDate() async {
    final now = DateTime.now();
    final picked = await showDatePicker(
      context: context,
      initialDate: _selectedDate ?? now,
      firstDate: DateTime(1990),
      lastDate: now,
    );
    if (picked != null) setState(() => _selectedDate = picked);
  }

  Future<void> _submit() async {
    setState(() {
      _nameError = null;
      _opNumError = null;
      _positionError = null;
      _passwordError = null;
    });
    if (!_formKey.currentState!.validate()) return;
    setState(() => _isLoading = true);

    final body = <String, dynamic>{
      'name': _nameCtrl.text.trim(),
      'operator_number': _opNumCtrl.text.trim(),
      'role': _selectedRole,
      'position': _positionCtrl.text.trim(),
      'department': _departmentCtrl.text.trim().isEmpty
          ? null
          : _departmentCtrl.text.trim(),
      if (_selectedDate != null) 'date_joined': _formatDate(_selectedDate!),
      if (!_isEdit) 'password': _passwordCtrl.text,
    };

    try {
      final repo = ref.read(operatorRepositoryProvider);
      if (_isEdit) {
        await repo.updateUser(widget.user!.id, body);
      } else {
        await repo.createUser(body);
      }
      if (mounted) {
        Navigator.pop(context);
        widget.onSaved(_isEdit);
      }
    } on DioException catch (e) {
      if (e.response?.statusCode == 422) {
        final errors = e.response?.data['errors'] as Map<String, dynamic>?;
        if (errors != null && mounted) {
          setState(() {
            _nameError = (errors['name'] as List?)?.first?.toString();
            _opNumError =
                (errors['operator_number'] as List?)?.first?.toString();
            _positionError = (errors['position'] as List?)?.first?.toString();
            _passwordError = (errors['password'] as List?)?.first?.toString();
          });
        }
      } else {
        if (mounted) {
          ScaffoldMessenger.of(context).showSnackBar(
            const SnackBar(
              content: Text('Connection error. Please try again'),
            ),
          );
        }
      }
    } finally {
      if (mounted) setState(() => _isLoading = false);
    }
  }
}

// ─── Reset Password Sheet ─────────────────────────────────────────────────────

class _ResetPasswordSheet extends ConsumerStatefulWidget {
  final UserModel user;
  final VoidCallback onSaved;

  const _ResetPasswordSheet({required this.user, required this.onSaved});

  @override
  ConsumerState<_ResetPasswordSheet> createState() =>
      _ResetPasswordSheetState();
}

class _ResetPasswordSheetState extends ConsumerState<_ResetPasswordSheet> {
  final _formKey = GlobalKey<FormState>();
  final _passwordCtrl = TextEditingController();
  final _confirmCtrl = TextEditingController();
  bool _isLoading = false;
  String? _passwordError;

  @override
  void dispose() {
    _passwordCtrl.dispose();
    _confirmCtrl.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final isDark = Theme.of(context).brightness == Brightness.dark;
    final textMuted =
        isDark ? AppColors.darkTextSecondary : AppColors.lightTextSecondary;
    final bottomInset = MediaQuery.viewInsetsOf(context).bottom;

    return Padding(
      padding: EdgeInsets.only(bottom: bottomInset),
      child: SingleChildScrollView(
        child: Padding(
          padding: const EdgeInsets.fromLTRB(20, 16, 20, 24),
          child: Form(
            key: _formKey,
            child: Column(
              mainAxisSize: MainAxisSize.min,
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Center(
                  child: Container(
                    width: 40,
                    height: 4,
                    margin: const EdgeInsets.only(bottom: 16),
                    decoration: BoxDecoration(
                      color: Colors.grey.shade300,
                      borderRadius: BorderRadius.circular(2),
                    ),
                  ),
                ),
                Text(
                  'Reset password',
                  style: Theme.of(context)
                      .textTheme
                      .titleLarge
                      ?.copyWith(fontWeight: FontWeight.bold),
                ),
                const SizedBox(height: 4),
                Text(
                  '${widget.user.name} · ${widget.user.operatorNumber}',
                  style: TextStyle(fontSize: 13, color: textMuted),
                ),
                const SizedBox(height: 20),
                TextFormField(
                  controller: _passwordCtrl,
                  obscureText: true,
                  decoration: InputDecoration(
                    labelText: 'New password',
                    hintText: 'Min. 6 characters (default: ext123)',
                    border: const OutlineInputBorder(),
                    errorText: _passwordError,
                  ),
                  validator: (v) {
                    if (v == null || v.isEmpty) return 'This field is required';
                    if (v.length < 6) {
                      return 'Password must be at least 6 characters';
                    }
                    return null;
                  },
                  onChanged: (_) {
                    if (_passwordError != null) {
                      setState(() => _passwordError = null);
                    }
                  },
                ),
                const SizedBox(height: 14),
                TextFormField(
                  controller: _confirmCtrl,
                  obscureText: true,
                  decoration: const InputDecoration(
                    labelText: 'Confirm password',
                    hintText: 'Re-enter new password',
                    border: OutlineInputBorder(),
                  ),
                  validator: (v) {
                    if (v == null || v.isEmpty) return 'This field is required';
                    if (v != _passwordCtrl.text) return 'Passwords do not match';
                    return null;
                  },
                ),
                const SizedBox(height: 24),
                Row(
                  children: [
                    Expanded(
                      child: OutlinedButton(
                        onPressed:
                            _isLoading ? null : () => Navigator.pop(context),
                        child: const Text('Cancel'),
                      ),
                    ),
                    const SizedBox(width: 12),
                    Expanded(
                      child: FilledButton(
                        onPressed: _isLoading ? null : _submit,
                        style: FilledButton.styleFrom(
                          backgroundColor: AppColors.primary,
                        ),
                        child: _isLoading
                            ? const SizedBox(
                                width: 20,
                                height: 20,
                                child: CircularProgressIndicator(
                                  strokeWidth: 2,
                                  color: Colors.white,
                                ),
                              )
                            : const Text('Save'),
                      ),
                    ),
                  ],
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }

  Future<void> _submit() async {
    setState(() => _passwordError = null);
    if (!_formKey.currentState!.validate()) return;
    setState(() => _isLoading = true);

    try {
      final repo = ref.read(operatorRepositoryProvider);
      await repo.resetPassword(widget.user.id, {
        'password': _passwordCtrl.text,
        'password_confirmation': _confirmCtrl.text,
      });
      if (mounted) {
        Navigator.pop(context);
        widget.onSaved();
      }
    } on DioException catch (e) {
      if (e.response?.statusCode == 422) {
        final errors = e.response?.data['errors'] as Map<String, dynamic>?;
        if (errors != null && mounted) {
          setState(() {
            _passwordError = (errors['password'] as List?)?.first?.toString();
          });
        }
      } else {
        if (mounted) {
          ScaffoldMessenger.of(context).showSnackBar(
            const SnackBar(
              content: Text('Connection error. Please try again'),
            ),
          );
        }
      }
    } finally {
      if (mounted) setState(() => _isLoading = false);
    }
  }
}
