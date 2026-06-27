import 'package:dio/dio.dart';
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/constants/app_colors.dart';
import '../../../data/models/machine_model.dart';
import '../../../providers/machine_provider.dart';

class SettingIotScreen extends ConsumerStatefulWidget {
  final int machineId;

  const SettingIotScreen({super.key, required this.machineId});

  @override
  ConsumerState<SettingIotScreen> createState() => _SettingIotScreenState();
}

class _SettingIotScreenState extends ConsumerState<SettingIotScreen> {
  bool _hasToken = false;
  String? _lastUsed;
  bool _inputModeLoading = false;
  bool _tokenLoading = false;

  @override
  Widget build(BuildContext context) {
    final machinesAsync = ref.watch(allMachinesProvider);
    final isDark = Theme.of(context).brightness == Brightness.dark;

    return machinesAsync.when(
      skipLoadingOnReload: true,
      data: (machines) {
        final index = machines.indexWhere((m) => m.id == widget.machineId);
        if (index == -1) {
          return _buildErrorScaffold(isDark);
        }
        return _buildScaffold(context, isDark, machines[index]);
      },
      loading: () => _buildLoadingScaffold(isDark),
      error: (_, _) => _buildErrorScaffold(isDark),
    );
  }

  // ─── Scaffolds ─────────────────────────────────────────────────────────────

  Scaffold _buildScaffold(
    BuildContext context,
    bool isDark,
    MachineModel machine,
  ) {
    return Scaffold(
      backgroundColor:
          isDark ? AppColors.darkBackground : AppColors.lightBackground,
      appBar: _buildAppBar(isDark, 'IoT configuration — ${machine.machineNumber}'),
      body: SingleChildScrollView(
        padding: const EdgeInsets.fromLTRB(16, 16, 16, 100),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            _buildMachineInfoCard(isDark, machine),
            const SizedBox(height: 12),
            _buildInputModeCard(isDark, machine),
            const SizedBox(height: 12),
            _buildTokenCard(isDark, machine),
          ],
        ),
      ),
    );
  }

  Scaffold _buildLoadingScaffold(bool isDark) {
    return Scaffold(
      backgroundColor:
          isDark ? AppColors.darkBackground : AppColors.lightBackground,
      appBar: _buildAppBar(isDark, 'IoT configuration'),
      body: const Center(child: CircularProgressIndicator()),
    );
  }

  Scaffold _buildErrorScaffold(bool isDark) {
    return Scaffold(
      backgroundColor:
          isDark ? AppColors.darkBackground : AppColors.lightBackground,
      appBar: _buildAppBar(isDark, 'IoT configuration'),
      body: Center(
        child: Padding(
          padding: const EdgeInsets.all(32),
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
      ),
    );
  }

  AppBar _buildAppBar(bool isDark, String title) {
    return AppBar(
      backgroundColor: Colors.transparent,
      surfaceTintColor: Colors.transparent,
      elevation: 0,
      leading: const BackButton(color: Colors.white),
      title: Text(
        title,
        style: const TextStyle(
          color: Colors.white,
          fontSize: 18,
          fontWeight: FontWeight.bold,
        ),
      ),
      flexibleSpace: _AppBarGradient(isDark: isDark),
    );
  }

  // ─── Section 1 — Machine Info Card ─────────────────────────────────────────

  Widget _buildMachineInfoCard(bool isDark, MachineModel machine) {
    return _SectionCard(
      isDark: isDark,
      child: Row(
        children: [
          Text(
            machine.machineNumber,
            style: TextStyle(
              fontSize: 20,
              fontWeight: FontWeight.bold,
              color:
                  isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary,
            ),
          ),
          const SizedBox(width: 8),
          _InputModeChip(inputMode: machine.inputMode),
          const Spacer(),
          _StatusChip(isConfigured: machine.isConfigured),
        ],
      ),
    );
  }

  // ─── Section 2 — Input Mode Card ───────────────────────────────────────────

  Widget _buildInputModeCard(bool isDark, MachineModel machine) {
    return _SectionCard(
      isDark: isDark,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            'Input mode',
            style: Theme.of(context)
                .textTheme
                .titleMedium
                ?.copyWith(fontWeight: FontWeight.bold),
          ),
          const SizedBox(height: 12),
          _InputModeOption(
            isDark: isDark,
            value: 'manual',
            title: 'Manual input',
            subtitle: 'Operator inputs manually',
            groupValue: machine.inputMode,
            isLoading: _inputModeLoading,
            onTap: () => _changeInputMode(machine, 'manual'),
          ),
          const SizedBox(height: 8),
          _InputModeOption(
            isDark: isDark,
            value: 'iot',
            title: 'IoT sensor',
            subtitle: 'ESP32 auto-fills RPM, speed, heater',
            groupValue: machine.inputMode,
            isLoading: _inputModeLoading,
            onTap: () => _changeInputMode(machine, 'iot'),
          ),
        ],
      ),
    );
  }

  Future<void> _changeInputMode(MachineModel machine, String newMode) async {
    if (machine.inputMode == newMode || _inputModeLoading) return;
    setState(() => _inputModeLoading = true);
    try {
      final repo = ref.read(machineRepositoryProvider);
      await repo.updateMachine(machine.id, {'input_mode': newMode});
      ref.invalidate(allMachinesProvider);
      ref.invalidate(machineListProvider);
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(content: Text('Settings updated')),
        );
      }
    } on DioException {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(content: Text('Connection error. Please try again')),
        );
      }
    } finally {
      if (mounted) setState(() => _inputModeLoading = false);
    }
  }

  // ─── Section 3 — Device Token Card ─────────────────────────────────────────

  Widget _buildTokenCard(bool isDark, MachineModel machine) {
    return _SectionCard(
      isDark: isDark,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            'Device token',
            style: Theme.of(context)
                .textTheme
                .titleMedium
                ?.copyWith(fontWeight: FontWeight.bold),
          ),
          const SizedBox(height: 12),
          if (!_hasToken)
            _buildNoTokenState(machine)
          else
            _buildHasTokenState(isDark, machine),
        ],
      ),
    );
  }

  Widget _buildNoTokenState(MachineModel machine) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          'No active token. Generate one to connect an ESP32 device.',
          style: TextStyle(
            fontSize: 13,
            color: AppColors.lightTextSecondary,
          ),
        ),
        const SizedBox(height: 16),
        SizedBox(
          width: double.infinity,
          height: 44,
          child: FilledButton(
            onPressed: _tokenLoading ? null : () => _generateToken(machine),
            style: FilledButton.styleFrom(backgroundColor: AppColors.primary),
            child: _tokenLoading
                ? const SizedBox(
                    width: 20,
                    height: 20,
                    child: CircularProgressIndicator(
                      strokeWidth: 2,
                      color: Colors.white,
                    ),
                  )
                : const Text('Generate token'),
          ),
        ),
      ],
    );
  }

  Widget _buildHasTokenState(bool isDark, MachineModel machine) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Row(
          children: [
            const Icon(
              Icons.check_circle_outlined,
              size: 16,
              color: AppColors.success,
            ),
            const SizedBox(width: 6),
            Expanded(
              child: Text(
                'Active token — last used: ${_lastUsed ?? 'Never used'}',
                style: TextStyle(
                  fontSize: 13,
                  color: isDark
                      ? AppColors.darkTextSecondary
                      : AppColors.lightTextSecondary,
                ),
              ),
            ),
          ],
        ),
        const SizedBox(height: 16),
        Row(
          children: [
            Expanded(
              child: SizedBox(
                height: 44,
                child: OutlinedButton(
                  onPressed:
                      _tokenLoading ? null : () => _generateToken(machine),
                  child: _tokenLoading
                      ? const SizedBox(
                          width: 16,
                          height: 16,
                          child: CircularProgressIndicator(strokeWidth: 2),
                        )
                      : const Text('Regenerate token'),
                ),
              ),
            ),
            const SizedBox(width: 8),
            Expanded(
              child: SizedBox(
                height: 44,
                child: OutlinedButton(
                  onPressed:
                      _tokenLoading ? null : () => _revokeToken(machine),
                  style: OutlinedButton.styleFrom(
                    foregroundColor: AppColors.error,
                    side: const BorderSide(color: AppColors.error),
                  ),
                  child: const Text('Revoke token'),
                ),
              ),
            ),
          ],
        ),
      ],
    );
  }

  Future<void> _generateToken(MachineModel machine) async {
    setState(() => _tokenLoading = true);
    try {
      final repo = ref.read(machineRepositoryProvider);
      final data = await repo.generateToken(machine.id);
      final token = data['token'] as String? ?? '';
      if (mounted) {
        setState(() {
          _hasToken = true;
          _lastUsed = null;
        });
        _showTokenDialog(token);
      }
    } on DioException {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(content: Text('Connection error. Please try again')),
        );
      }
    } finally {
      if (mounted) setState(() => _tokenLoading = false);
    }
  }

  Future<void> _revokeToken(MachineModel machine) async {
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: const Text('Revoke token?'),
        content: const Text(
          'The ESP32 device will no longer be able to connect.',
        ),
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

    setState(() => _tokenLoading = true);
    try {
      final repo = ref.read(machineRepositoryProvider);
      await repo.revokeToken(machine.id);
      if (mounted) {
        setState(() {
          _hasToken = false;
          _lastUsed = null;
        });
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(content: Text('Device token revoked')),
        );
      }
    } on DioException {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(content: Text('Connection error. Please try again')),
        );
      }
    } finally {
      if (mounted) setState(() => _tokenLoading = false);
    }
  }

  void _showTokenDialog(String token) {
    showDialog<void>(
      context: context,
      builder: (_) => _TokenDisplayDialog(token: token),
    );
  }
}

// ─── App Bar Gradient ─────────────────────────────────────────────────────────

class _AppBarGradient extends StatelessWidget {
  final bool isDark;

  const _AppBarGradient({required this.isDark});

  @override
  Widget build(BuildContext context) {
    return Container(
      decoration: BoxDecoration(
        gradient: LinearGradient(
          begin: Alignment.topLeft,
          end: Alignment.bottomRight,
          colors: isDark
              ? [const Color(0xFF0D1B2A), const Color(0xFF1A3050)]
              : [AppColors.primary, const Color(0xFF0D47A1)],
        ),
      ),
    );
  }
}

// ─── Section Card ─────────────────────────────────────────────────────────────

class _SectionCard extends StatelessWidget {
  final bool isDark;
  final Widget child;

  const _SectionCard({required this.isDark, required this.child});

  @override
  Widget build(BuildContext context) {
    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: isDark ? AppColors.darkSurface : AppColors.lightSurface,
        borderRadius: BorderRadius.circular(12),
        border: Border.all(
          color: isDark ? AppColors.darkBorder : AppColors.lightBorder,
        ),
      ),
      child: child,
    );
  }
}

// ─── Input Mode Chip ──────────────────────────────────────────────────────────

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

// ─── Status Chip ──────────────────────────────────────────────────────────────

class _StatusChip extends StatelessWidget {
  final bool isConfigured;

  const _StatusChip({required this.isConfigured});

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
      decoration: BoxDecoration(
        color: isConfigured
            ? AppColors.success.withValues(alpha: 0.1)
            : AppColors.warning.withValues(alpha: 0.1),
        borderRadius: BorderRadius.circular(12),
        border: Border.all(
          color: isConfigured
              ? AppColors.success.withValues(alpha: 0.3)
              : AppColors.warning.withValues(alpha: 0.3),
        ),
      ),
      child: Text(
        isConfigured ? 'Configured' : 'Not configured',
        style: TextStyle(
          fontSize: 11,
          fontWeight: FontWeight.w600,
          color: isConfigured ? AppColors.success : AppColors.warning,
        ),
      ),
    );
  }
}

// ─── Input Mode Option ────────────────────────────────────────────────────────

class _InputModeOption extends StatelessWidget {
  final bool isDark;
  final String value;
  final String title;
  final String subtitle;
  final String groupValue;
  final bool isLoading;
  final VoidCallback onTap;

  const _InputModeOption({
    required this.isDark,
    required this.value,
    required this.title,
    required this.subtitle,
    required this.groupValue,
    required this.isLoading,
    required this.onTap,
  });

  @override
  Widget build(BuildContext context) {
    final isSelected = groupValue == value;
    return InkWell(
      borderRadius: BorderRadius.circular(8),
      onTap: isLoading ? null : onTap,
      child: AnimatedContainer(
        duration: const Duration(milliseconds: 150),
        padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
        decoration: BoxDecoration(
          borderRadius: BorderRadius.circular(8),
          border: Border.all(
            color: isSelected
                ? AppColors.primary.withValues(alpha: 0.5)
                : (isDark ? AppColors.darkBorder : AppColors.lightBorder),
            width: isSelected ? 1.5 : 1,
          ),
          color: isSelected
              ? AppColors.primary.withValues(alpha: 0.07)
              : Colors.transparent,
        ),
        child: Row(
          children: [
            _RadioIndicator(isSelected: isSelected),
            const SizedBox(width: 12),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    title,
                    style: TextStyle(
                      fontWeight: FontWeight.w600,
                      color: isDark
                          ? AppColors.darkTextPrimary
                          : AppColors.lightTextPrimary,
                    ),
                  ),
                  Text(
                    subtitle,
                    style: TextStyle(
                      fontSize: 12,
                      color: isDark
                          ? AppColors.darkTextSecondary
                          : AppColors.lightTextSecondary,
                    ),
                  ),
                ],
              ),
            ),
            if (isLoading && isSelected)
              const SizedBox(
                width: 16,
                height: 16,
                child: CircularProgressIndicator(strokeWidth: 2),
              ),
          ],
        ),
      ),
    );
  }
}

// ─── Radio Indicator ──────────────────────────────────────────────────────────

class _RadioIndicator extends StatelessWidget {
  final bool isSelected;

  const _RadioIndicator({required this.isSelected});

  @override
  Widget build(BuildContext context) {
    return AnimatedContainer(
      duration: const Duration(milliseconds: 150),
      width: 20,
      height: 20,
      decoration: BoxDecoration(
        shape: BoxShape.circle,
        border: Border.all(
          color: isSelected ? AppColors.primary : Colors.grey.shade400,
          width: 2,
        ),
      ),
      child: isSelected
          ? Center(
              child: Container(
                width: 10,
                height: 10,
                decoration: const BoxDecoration(
                  shape: BoxShape.circle,
                  color: AppColors.primary,
                ),
              ),
            )
          : null,
    );
  }
}

// ─── Token Display Dialog ─────────────────────────────────────────────────────

class _TokenDisplayDialog extends StatefulWidget {
  final String token;

  const _TokenDisplayDialog({required this.token});

  @override
  State<_TokenDisplayDialog> createState() => _TokenDisplayDialogState();
}

class _TokenDisplayDialogState extends State<_TokenDisplayDialog> {
  bool _copied = false;

  Future<void> _copyToken() async {
    await Clipboard.setData(ClipboardData(text: widget.token));
    if (!mounted) return;
    setState(() => _copied = true);
    ScaffoldMessenger.of(context).showSnackBar(
      const SnackBar(content: Text('Token copied to clipboard')),
    );
  }

  @override
  Widget build(BuildContext context) {
    final isDark = Theme.of(context).brightness == Brightness.dark;

    return AlertDialog(
      title: const Text('Device token'),
      content: Column(
        mainAxisSize: MainAxisSize.min,
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Container(
            width: double.infinity,
            padding: const EdgeInsets.all(12),
            decoration: BoxDecoration(
              color: isDark ? AppColors.darkSurfaceVariant : AppColors.lightBorder,
              borderRadius: BorderRadius.circular(8),
            ),
            child: Row(
              children: [
                Expanded(
                  child: Text(
                    widget.token,
                    style: const TextStyle(
                      fontFamily: 'monospace',
                      fontSize: 13,
                      letterSpacing: 0.5,
                    ),
                  ),
                ),
                const SizedBox(width: 8),
                IconButton(
                  icon: Icon(
                    _copied ? Icons.check : Icons.copy_outlined,
                    size: 18,
                    color: _copied ? AppColors.success : AppColors.primary,
                  ),
                  onPressed: _copyToken,
                  tooltip: 'Copy',
                  padding: EdgeInsets.zero,
                  constraints: const BoxConstraints(minWidth: 32, minHeight: 32),
                ),
              ],
            ),
          ),
          const SizedBox(height: 12),
          Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              const Icon(
                Icons.warning_amber_outlined,
                size: 14,
                color: AppColors.warning,
              ),
              const SizedBox(width: 6),
              Expanded(
                child: Text(
                  'Copy this token now. It will not be shown again.',
                  style: TextStyle(
                    fontSize: 12,
                    color: isDark
                        ? AppColors.darkTextSecondary
                        : AppColors.lightTextSecondary,
                  ),
                ),
              ),
            ],
          ),
        ],
      ),
      actions: [
        TextButton(
          onPressed: () => Navigator.pop(context),
          child: const Text('Close'),
        ),
      ],
    );
  }
}
