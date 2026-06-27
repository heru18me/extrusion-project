import 'package:dio/dio.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../core/constants/app_colors.dart';
import '../../../data/models/machine_model.dart';
import '../../../providers/auth_provider.dart';
import '../../../providers/machine_provider.dart';

class SettingScreen extends ConsumerStatefulWidget {
  const SettingScreen({super.key});

  @override
  ConsumerState<SettingScreen> createState() => _SettingScreenState();
}

class _SettingScreenState extends ConsumerState<SettingScreen> {
  @override
  Widget build(BuildContext context) {
    final machinesAsync = ref.watch(allMachinesProvider);
    final isDark = Theme.of(context).brightness == Brightness.dark;

    return Scaffold(
      backgroundColor:
          isDark ? AppColors.darkBackground : AppColors.lightBackground,
      body: CustomScrollView(
        slivers: [
          _buildAppBar(isDark),
          SliverToBoxAdapter(
            child: Padding(
              padding: const EdgeInsets.fromLTRB(16, 16, 16, 4),
              child: Text(
                'Machines',
                style: Theme.of(context).textTheme.titleMedium?.copyWith(
                      fontWeight: FontWeight.bold,
                    ),
              ),
            ),
          ),
          ...machinesAsync.when(
            skipLoadingOnReload: true,
            data: (machines) => _buildMachineList(machines),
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
        'Settings',
        style: TextStyle(
          color: Colors.white,
          fontSize: 20,
          fontWeight: FontWeight.bold,
        ),
      ),
      actions: [
        IconButton(
          icon: const Icon(Icons.add_outlined, color: Colors.white),
          tooltip: 'Add machine',
          onPressed: _showAddSheet,
        ),
        const SizedBox(width: 4),
      ],
      flexibleSpace: _SettingsAppBarBg(isDark: isDark),
    );
  }

  List<Widget> _buildMachineList(List<MachineModel> machines) {
    if (machines.isEmpty) {
      return [
        const SliverFillRemaining(
          child: Center(child: Text('No machines found')),
        ),
      ];
    }
    return [
      SliverPadding(
        padding: const EdgeInsets.only(bottom: 100),
        sliver: SliverList(
          delegate: SliverChildBuilderDelegate(
            (_, index) => _MachineCard(
              machine: machines[index],
              onEdit: () => _showEditSheet(machines[index]),
            ),
            childCount: machines.length,
          ),
        ),
      ),
    ];
  }

  Widget _buildSkeleton() {
    return SliverList(
      delegate: SliverChildBuilderDelegate(
        (_, _) => const _MachineCardSkeleton(),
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
              onPressed: () => ref.invalidate(allMachinesProvider),
              child: const Text('Retry'),
            ),
          ],
        ),
      ),
    );
  }

  void _showAddSheet() {
    showModalBottomSheet<void>(
      context: context,
      isScrollControlled: true,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(20)),
      ),
      builder: (_) => _MachineFormSheet(
        onSaved: () {
          ref.invalidate(allMachinesProvider);
          if (mounted) {
            ScaffoldMessenger.of(context).showSnackBar(
              const SnackBar(content: Text('Machine added successfully')),
            );
          }
        },
      ),
    );
  }

  void _showEditSheet(MachineModel machine) {
    showModalBottomSheet<void>(
      context: context,
      isScrollControlled: true,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(20)),
      ),
      builder: (_) => _MachineFormSheet(
        machine: machine,
        onSaved: () {
          ref.invalidate(allMachinesProvider);
          if (mounted) {
            ScaffoldMessenger.of(context).showSnackBar(
              const SnackBar(content: Text('Settings updated')),
            );
          }
        },
      ),
    );
  }

  NavigationBar _buildBottomNav(BuildContext context) {
    return NavigationBar(
      height: 62,
      selectedIndex: 3,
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
            break;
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
              leading: const Icon(Icons.inventory_2),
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
              leading: const Icon(Icons.people_outline),
              title: const Text('Users'),
              onTap: () {
                Navigator.pop(sheetCtx);
                context.push('/admin/user');
              },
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

class _SettingsAppBarBg extends StatelessWidget {
  final bool isDark;

  const _SettingsAppBarBg({required this.isDark});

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
                Icons.settings_outlined,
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

// ─── Machine Card ─────────────────────────────────────────────────────────────

class _MachineCard extends ConsumerStatefulWidget {
  final MachineModel machine;
  final VoidCallback onEdit;

  const _MachineCard({
    required this.machine,
    required this.onEdit,
  });

  @override
  ConsumerState<_MachineCard> createState() => _MachineCardState();
}

class _MachineCardState extends ConsumerState<_MachineCard> {
  bool _toggleLoading = false;

  Future<void> _handleToggle(bool newValue) async {
    if (!newValue) {
      final confirmed = await showDialog<bool>(
        context: context,
        builder: (ctx) => AlertDialog(
          title: const Text('Deactivate machine?'),
          content: const Text(
            'Deactivate this machine? All heater zones will also be deactivated.',
          ),
          actions: [
            TextButton(
              onPressed: () => Navigator.pop(ctx, false),
              child: const Text('Cancel'),
            ),
            FilledButton(
              style: FilledButton.styleFrom(backgroundColor: AppColors.error),
              onPressed: () => Navigator.pop(ctx, true),
              child: const Text('Deactivate'),
            ),
          ],
        ),
      );
      if (confirmed != true) return;
    }

    setState(() => _toggleLoading = true);
    try {
      final repo = ref.read(machineRepositoryProvider);
      await repo.toggleMachine(widget.machine.id);
      ref.invalidate(allMachinesProvider);
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(
              newValue ? 'Machine activated' : 'Machine deactivated',
            ),
          ),
        );
      }
    } on DioException {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(
            content: Text('Connection error. Please try again'),
          ),
        );
      }
    } finally {
      if (mounted) setState(() => _toggleLoading = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final isDark = Theme.of(context).brightness == Brightness.dark;
    final machine = widget.machine;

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
        padding: const EdgeInsets.all(12),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            _buildHeader(isDark, machine),
            const SizedBox(height: 8),
            _buildInfoRow(isDark, machine),
            const SizedBox(height: 8),
            const Divider(height: 1),
            const SizedBox(height: 8),
            _buildActionRow(context, machine),
          ],
        ),
      ),
    );
  }

  Widget _buildHeader(bool isDark, MachineModel machine) {
    return Row(
      children: [
        Text(
          machine.machineNumber,
          style: TextStyle(
            fontSize: 16,
            fontWeight: FontWeight.bold,
            color:
                isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary,
          ),
        ),
        const SizedBox(width: 8),
        _InputModeChip(inputMode: machine.inputMode),
        const Spacer(),
        if (_toggleLoading)
          const SizedBox(
            width: 24,
            height: 24,
            child: CircularProgressIndicator(strokeWidth: 2),
          )
        else
          Transform.scale(
            scale: 0.8,
            child: Switch(
              value: machine.isActive,
              onChanged: _handleToggle,
            ),
          ),
      ],
    );
  }

  Widget _buildInfoRow(bool isDark, MachineModel machine) {
    if (!machine.isConfigured) {
      return Row(
        children: [
          const Icon(
            Icons.warning_amber_outlined,
            size: 14,
            color: AppColors.warning,
          ),
          const SizedBox(width: 6),
          const Text(
            'Not configured — tap to set up',
            style: TextStyle(fontSize: 12, color: AppColors.warning),
          ),
        ],
      );
    }

    return Wrap(
      spacing: 6,
      runSpacing: 4,
      children: [
        _InfoChip(label: 'Die ${machine.dieHeadSize.toInt()} mm'),
        _InfoChip(label: 'RPM ${machine.maxRpm.toInt()}'),
        _InfoChip(label: 'Speed ${machine.maxLineSpeed.toInt()} m/min'),
        _InfoChip(label: 'Blower ${machine.maxBlowerHz.toInt()} Hz'),
      ],
    );
  }

  Widget _buildActionRow(BuildContext context, MachineModel machine) {
    return Row(
      children: [
        SizedBox(
          height: 32,
          child: OutlinedButton(
            onPressed: () =>
                context.push('/admin/setting/heater/${machine.id}'),
            style: OutlinedButton.styleFrom(
              padding: const EdgeInsets.symmetric(horizontal: 10),
              textStyle: const TextStyle(fontSize: 12),
              side: BorderSide(
                color: AppColors.primary.withValues(alpha: 0.5),
              ),
            ),
            child: const Row(
              mainAxisSize: MainAxisSize.min,
              children: [
                Icon(
                  Icons.thermostat_outlined,
                  size: 14,
                  color: AppColors.primary,
                ),
                SizedBox(width: 4),
                Text(
                  'Heater zones',
                  style: TextStyle(color: AppColors.primary),
                ),
              ],
            ),
          ),
        ),
        const SizedBox(width: 6),
        SizedBox(
          height: 32,
          child: OutlinedButton(
            onPressed: () => context.push('/admin/setting/iot/${machine.id}'),
            style: OutlinedButton.styleFrom(
              padding: const EdgeInsets.symmetric(horizontal: 10),
              textStyle: const TextStyle(fontSize: 12),
              side: BorderSide(
                color: Colors.teal.withValues(alpha: 0.5),
              ),
            ),
            child: Row(
              mainAxisSize: MainAxisSize.min,
              children: [
                Icon(Icons.sensors, size: 14, color: Colors.teal.shade700),
                const SizedBox(width: 4),
                Text(
                  'IoT setup',
                  style: TextStyle(color: Colors.teal.shade700),
                ),
              ],
            ),
          ),
        ),
        const Spacer(),
        SizedBox(
          height: 32,
          width: 32,
          child: IconButton(
            padding: EdgeInsets.zero,
            iconSize: 18,
            tooltip: 'Edit',
            onPressed: widget.onEdit,
            icon: const Icon(
              Icons.edit_outlined,
              color: AppColors.lightTextSecondary,
            ),
          ),
        ),
      ],
    );
  }
}

// ─── Helper Chips ─────────────────────────────────────────────────────────────

class _InputModeChip extends StatelessWidget {
  final String inputMode;

  const _InputModeChip({required this.inputMode});

  @override
  Widget build(BuildContext context) {
    final isIot = inputMode == 'iot';
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
      decoration: BoxDecoration(
        color: isIot
            ? AppColors.primary.withValues(alpha: 0.12)
            : Colors.grey.withValues(alpha: 0.12),
        borderRadius: BorderRadius.circular(20),
        border: Border.all(
          color: isIot
              ? AppColors.primary.withValues(alpha: 0.3)
              : Colors.grey.withValues(alpha: 0.3),
        ),
      ),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          Icon(
            isIot ? Icons.sensors : Icons.touch_app_outlined,
            size: 12,
            color: isIot ? AppColors.primary : Colors.grey.shade600,
          ),
          const SizedBox(width: 4),
          Text(
            isIot ? 'IoT sensor' : 'Manual input',
            style: TextStyle(
              fontSize: 11,
              fontWeight: FontWeight.w600,
              color: isIot ? AppColors.primary : Colors.grey.shade600,
            ),
          ),
        ],
      ),
    );
  }
}

class _InfoChip extends StatelessWidget {
  final String label;

  const _InfoChip({required this.label});

  @override
  Widget build(BuildContext context) {
    final isDark = Theme.of(context).brightness == Brightness.dark;
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
      decoration: BoxDecoration(
        color: isDark ? AppColors.darkBorder : AppColors.lightBorder,
        borderRadius: BorderRadius.circular(8),
      ),
      child: Text(
        label,
        style: TextStyle(
          fontSize: 11,
          color: isDark
              ? AppColors.darkTextSecondary
              : AppColors.lightTextSecondary,
        ),
      ),
    );
  }
}

// ─── Machine Card Skeleton ────────────────────────────────────────────────────

class _MachineCardSkeleton extends StatelessWidget {
  const _MachineCardSkeleton();

  @override
  Widget build(BuildContext context) {
    final isDark = Theme.of(context).brightness == Brightness.dark;
    final shimmer = isDark ? AppColors.darkBorder : AppColors.lightBorder;

    return Card(
      margin: const EdgeInsets.fromLTRB(12, 0, 12, 8),
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
      elevation: 0,
      color: isDark ? AppColors.darkSurface : AppColors.lightSurface,
      child: Padding(
        padding: const EdgeInsets.all(12),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                Container(
                  height: 16,
                  width: 48,
                  decoration: BoxDecoration(
                    color: shimmer,
                    borderRadius: BorderRadius.circular(4),
                  ),
                ),
                const SizedBox(width: 8),
                Container(
                  height: 22,
                  width: 80,
                  decoration: BoxDecoration(
                    color: shimmer,
                    borderRadius: BorderRadius.circular(20),
                  ),
                ),
                const Spacer(),
                Container(
                  height: 24,
                  width: 44,
                  decoration: BoxDecoration(
                    color: shimmer,
                    borderRadius: BorderRadius.circular(12),
                  ),
                ),
              ],
            ),
            const SizedBox(height: 8),
            Wrap(
              spacing: 6,
              children: List.generate(
                4,
                (_) => Container(
                  height: 22,
                  width: 60,
                  margin: const EdgeInsets.only(bottom: 4),
                  decoration: BoxDecoration(
                    color: shimmer,
                    borderRadius: BorderRadius.circular(8),
                  ),
                ),
              ),
            ),
            const SizedBox(height: 8),
            const Divider(height: 1),
            const SizedBox(height: 8),
            Row(
              children: [
                Container(
                  height: 32,
                  width: 100,
                  decoration: BoxDecoration(
                    color: shimmer,
                    borderRadius: BorderRadius.circular(8),
                  ),
                ),
                const SizedBox(width: 6),
                Container(
                  height: 32,
                  width: 80,
                  decoration: BoxDecoration(
                    color: shimmer,
                    borderRadius: BorderRadius.circular(8),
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

// ─── Machine Form Sheet (Add / Edit) ─────────────────────────────────────────

class _MachineFormSheet extends ConsumerStatefulWidget {
  final MachineModel? machine;
  final VoidCallback onSaved;

  const _MachineFormSheet({this.machine, required this.onSaved});

  @override
  ConsumerState<_MachineFormSheet> createState() => _MachineFormSheetState();
}

class _MachineFormSheetState extends ConsumerState<_MachineFormSheet> {
  final _formKey = GlobalKey<FormState>();
  late final TextEditingController _machineNumberCtrl;
  late final TextEditingController _maxRpmCtrl;
  late final TextEditingController _maxLineSpeedCtrl;
  late final TextEditingController _maxBlowerHzCtrl;
  late final TextEditingController _dieHeadSizeCtrl;
  late String _inputMode;
  bool _isLoading = false;
  Map<String, String> _fieldErrors = {};

  bool get _isEdit => widget.machine != null;

  String _numText(double v) =>
      v.truncateToDouble() == v ? v.toInt().toString() : v.toString();

  @override
  void initState() {
    super.initState();
    final m = widget.machine;
    _machineNumberCtrl = TextEditingController(text: m?.machineNumber ?? '');
    _maxRpmCtrl = TextEditingController(
      text: m != null ? _numText(m.maxRpm) : '',
    );
    _maxLineSpeedCtrl = TextEditingController(
      text: m != null ? _numText(m.maxLineSpeed) : '',
    );
    _maxBlowerHzCtrl = TextEditingController(
      text: m != null ? _numText(m.maxBlowerHz) : '',
    );
    _dieHeadSizeCtrl = TextEditingController(
      text: m != null ? _numText(m.dieHeadSize) : '',
    );
    _inputMode = m?.inputMode ?? 'manual';
  }

  @override
  void dispose() {
    _machineNumberCtrl.dispose();
    _maxRpmCtrl.dispose();
    _maxLineSpeedCtrl.dispose();
    _maxBlowerHzCtrl.dispose();
    _dieHeadSizeCtrl.dispose();
    super.dispose();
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
                  _isEdit ? 'Edit machine' : 'Add machine',
                  style: Theme.of(context)
                      .textTheme
                      .titleLarge
                      ?.copyWith(fontWeight: FontWeight.bold),
                ),
                const SizedBox(height: 20),
                _buildField(
                  controller: _machineNumberCtrl,
                  label: 'Machine number',
                  hint: 'e.g. A3, B2, C6',
                  errorKey: 'machine_number',
                  readOnly: _isEdit,
                  validator: (v) => (v == null || v.trim().isEmpty)
                      ? 'This field is required'
                      : null,
                ),
                const SizedBox(height: 14),
                _buildNumericField(
                  controller: _maxRpmCtrl,
                  label: 'Max RPM',
                  hint: 'Enter max RPM',
                  errorKey: 'max_rpm',
                ),
                const SizedBox(height: 14),
                _buildNumericField(
                  controller: _maxLineSpeedCtrl,
                  label: 'Max line speed',
                  hint: 'Enter max line speed',
                  errorKey: 'max_line_speed',
                ),
                const SizedBox(height: 14),
                _buildNumericField(
                  controller: _maxBlowerHzCtrl,
                  label: 'Max blower (Hz)',
                  hint: 'Enter max blower frequency',
                  errorKey: 'max_blower_hz',
                ),
                const SizedBox(height: 14),
                _buildNumericField(
                  controller: _dieHeadSizeCtrl,
                  label: 'Die head size (mm)',
                  hint: 'Enter die head size',
                  errorKey: 'die_head_size',
                ),
                const SizedBox(height: 14),
                DropdownButtonFormField<String>(
                  initialValue: _inputMode,
                  decoration: InputDecoration(
                    labelText: 'Input mode',
                    border: const OutlineInputBorder(),
                    errorText: _fieldErrors['input_mode'],
                  ),
                  items: const [
                    DropdownMenuItem(
                      value: 'manual',
                      child: Text('Manual input'),
                    ),
                    DropdownMenuItem(
                      value: 'iot',
                      child: Text('IoT sensor'),
                    ),
                  ],
                  onChanged: (v) {
                    if (v != null) _inputMode = v;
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
                            : Text(_isEdit ? 'Save changes' : 'Save'),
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

  Widget _buildField({
    required TextEditingController controller,
    required String label,
    required String hint,
    required String errorKey,
    bool readOnly = false,
    String? Function(String?)? validator,
  }) {
    return TextFormField(
      controller: controller,
      readOnly: readOnly,
      decoration: InputDecoration(
        labelText: label,
        hintText: hint,
        errorText: _fieldErrors[errorKey],
        border: const OutlineInputBorder(),
        filled: readOnly,
      ),
      validator: validator,
    );
  }

  Widget _buildNumericField({
    required TextEditingController controller,
    required String label,
    required String hint,
    required String errorKey,
  }) {
    return TextFormField(
      controller: controller,
      decoration: InputDecoration(
        labelText: label,
        hintText: hint,
        errorText: _fieldErrors[errorKey],
        border: const OutlineInputBorder(),
      ),
      keyboardType: TextInputType.numberWithOptions(decimal: true),
      validator: (v) {
        if (v == null || v.trim().isEmpty) return 'This field is required';
        if (double.tryParse(v.trim()) == null) return 'Invalid format';
        return null;
      },
    );
  }

  Future<void> _submit() async {
    if (!_formKey.currentState!.validate()) return;
    setState(() {
      _isLoading = true;
      _fieldErrors = {};
    });

    try {
      final repo = ref.read(machineRepositoryProvider);
      final body = <String, dynamic>{
        'machine_number': _machineNumberCtrl.text.trim(),
        'max_rpm': double.parse(_maxRpmCtrl.text.trim()),
        'max_line_speed': double.parse(_maxLineSpeedCtrl.text.trim()),
        'max_blower_hz': double.parse(_maxBlowerHzCtrl.text.trim()),
        'die_head_size': double.parse(_dieHeadSizeCtrl.text.trim()),
        'input_mode': _inputMode,
      };

      if (_isEdit) {
        await repo.updateMachine(widget.machine!.id, body);
      } else {
        await repo.createMachine({...body, 'is_active': true});
      }

      if (mounted) {
        Navigator.pop(context);
        widget.onSaved();
      }
    } on DioException catch (e) {
      if (e.response?.statusCode == 422) {
        final errors = e.response?.data['errors'] as Map<String, dynamic>?;
        if (errors != null && mounted) {
          setState(() {
            _fieldErrors = errors.map(
              (k, v) => MapEntry(k, (v as List).first.toString()),
            );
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
