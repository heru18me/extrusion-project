import 'package:dio/dio.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/constants/app_colors.dart';
import '../../../data/models/heater_config_model.dart';
import '../../../data/repositories/heater_config_repository.dart';
import '../../../providers/machine_provider.dart';

class SettingHeaterScreen extends ConsumerStatefulWidget {
  final int machineId;

  const SettingHeaterScreen({super.key, required this.machineId});

  @override
  ConsumerState<SettingHeaterScreen> createState() =>
      _SettingHeaterScreenState();
}

class _SettingHeaterScreenState extends ConsumerState<SettingHeaterScreen> {
  @override
  Widget build(BuildContext context) {
    final machinesAsync = ref.watch(allMachinesProvider);
    final isDark = Theme.of(context).brightness == Brightness.dark;

    final machineNumber = machinesAsync
            .whenData((machines) {
              try {
                return machines
                    .firstWhere((m) => m.id == widget.machineId)
                    .machineNumber;
              } catch (_) {
                return '';
              }
            })
            .valueOrNull ??
        '';

    return Scaffold(
      backgroundColor:
          isDark ? AppColors.darkBackground : AppColors.lightBackground,
      appBar: AppBar(
        backgroundColor: Colors.transparent,
        surfaceTintColor: Colors.transparent,
        elevation: 0,
        leading: const BackButton(color: Colors.white),
        title: Text(
          machineNumber.isNotEmpty
              ? 'Heater zones — $machineNumber'
              : 'Heater zones',
          style: const TextStyle(
            color: Colors.white,
            fontSize: 18,
            fontWeight: FontWeight.bold,
          ),
        ),
        actions: [
          IconButton(
            icon: const Icon(Icons.add_outlined, color: Colors.white),
            tooltip: 'Add zone',
            onPressed: _showAddSheet,
          ),
          const SizedBox(width: 4),
        ],
        flexibleSpace: _AppBarGradient(isDark: isDark),
      ),
      body: _HeaterContent(
        machineId: widget.machineId,
        onEdit: _showEditSheet,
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
      builder: (_) => _ZoneFormSheet(
        machineId: widget.machineId,
        onSaved: () {
          ref.invalidate(allHeatersProvider(widget.machineId));
          if (mounted) {
            ScaffoldMessenger.of(context).showSnackBar(
              const SnackBar(content: Text('Heater zone added')),
            );
          }
        },
      ),
    );
  }

  void _showEditSheet(HeaterConfigModel config) {
    showModalBottomSheet<void>(
      context: context,
      isScrollControlled: true,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(20)),
      ),
      builder: (_) => _ZoneFormSheet(
        machineId: widget.machineId,
        existing: config,
        onSaved: () {
          ref.invalidate(allHeatersProvider(widget.machineId));
          if (mounted) {
            ScaffoldMessenger.of(context).showSnackBar(
              const SnackBar(content: Text('Heater zone updated')),
            );
          }
        },
      ),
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

// ─── Heater Content ───────────────────────────────────────────────────────────

class _HeaterContent extends ConsumerWidget {
  final int machineId;
  final void Function(HeaterConfigModel) onEdit;

  const _HeaterContent({required this.machineId, required this.onEdit});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final heatersAsync = ref.watch(allHeatersProvider(machineId));

    return heatersAsync.when(
      skipLoadingOnReload: true,
      data: (heaters) {
        if (heaters.isEmpty) {
          return _EmptyState(machineId: machineId);
        }
        return _HeaterList(
          heaters: heaters,
          machineId: machineId,
          onEdit: onEdit,
        );
      },
      loading: () => const _SkeletonList(),
      error: (_, _) => _ErrorState(machineId: machineId),
    );
  }
}

// ─── Heater List (grouped / flat) ────────────────────────────────────────────

class _HeaterList extends StatelessWidget {
  final List<HeaterConfigModel> heaters;
  final int machineId;
  final void Function(HeaterConfigModel) onEdit;

  const _HeaterList({
    required this.heaters,
    required this.machineId,
    required this.onEdit,
  });

  @override
  Widget build(BuildContext context) {
    final hasMultiScrew = heaters.any((h) => h.screwName != null);

    if (!hasMultiScrew) {
      return ListView.separated(
        padding: const EdgeInsets.fromLTRB(12, 12, 12, 100),
        itemCount: heaters.length,
        separatorBuilder: (_, _) => const SizedBox(height: 6),
        itemBuilder: (_, i) => _HeaterZoneTile(
          config: heaters[i],
          machineId: machineId,
          onEdit: () => onEdit(heaters[i]),
        ),
      );
    }

    // Build grouped list
    final groups = <String, List<HeaterConfigModel>>{};
    for (final h in heaters) {
      final key = h.screwName ?? '__none__';
      (groups[key] ??= []).add(h);
    }

    final orderedKeys = <String>[];
    for (final k in ['A-OUT', 'B-MID', 'C-INNER', '__none__']) {
      if (groups.containsKey(k)) orderedKeys.add(k);
    }
    for (final k in groups.keys) {
      if (!orderedKeys.contains(k)) orderedKeys.add(k);
    }

    final children = <Widget>[];
    for (final key in orderedKeys) {
      final group = groups[key]!;
      children.add(_ScrewGroupHeader(title: _screwHeader(key)));
      for (final config in group) {
        children.add(
          _HeaterZoneTile(
            config: config,
            machineId: machineId,
            onEdit: () => onEdit(config),
          ),
        );
        children.add(const SizedBox(height: 6));
      }
      children.add(const SizedBox(height: 8));
    }

    return ListView(
      padding: const EdgeInsets.fromLTRB(12, 12, 12, 100),
      children: children,
    );
  }

  String _screwHeader(String key) {
    switch (key) {
      case 'A-OUT':
        return 'Screw A — Outer';
      case 'B-MID':
        return 'Screw B — Middle';
      case 'C-INNER':
        return 'Screw C — Inner';
      default:
        return 'No screw';
    }
  }
}

// ─── Screw Group Header ───────────────────────────────────────────────────────

class _ScrewGroupHeader extends StatelessWidget {
  final String title;

  const _ScrewGroupHeader({required this.title});

  @override
  Widget build(BuildContext context) {
    final isDark = Theme.of(context).brightness == Brightness.dark;
    return Padding(
      padding: const EdgeInsets.fromLTRB(4, 8, 4, 6),
      child: Text(
        title,
        style: TextStyle(
          fontSize: 12,
          fontWeight: FontWeight.w700,
          letterSpacing: 0.5,
          color: isDark ? AppColors.darkTextSecondary : AppColors.lightTextSecondary,
        ),
      ),
    );
  }
}

// ─── Heater Zone Tile ─────────────────────────────────────────────────────────

class _HeaterZoneTile extends ConsumerStatefulWidget {
  final HeaterConfigModel config;
  final int machineId;
  final VoidCallback onEdit;

  const _HeaterZoneTile({
    required this.config,
    required this.machineId,
    required this.onEdit,
  });

  @override
  ConsumerState<_HeaterZoneTile> createState() => _HeaterZoneTileState();
}

class _HeaterZoneTileState extends ConsumerState<_HeaterZoneTile> {
  late bool _isActive;
  bool _isLoading = false;

  @override
  void initState() {
    super.initState();
    _isActive = widget.config.isActive;
  }

  @override
  void didUpdateWidget(_HeaterZoneTile oldWidget) {
    super.didUpdateWidget(oldWidget);
    if (oldWidget.config.isActive != widget.config.isActive) {
      _isActive = widget.config.isActive;
    }
  }

  Future<void> _handleToggle(bool value) async {
    setState(() => _isLoading = true);
    try {
      await HeaterConfigRepository().toggleHeater(
        widget.machineId,
        widget.config.id,
      );
      if (mounted) setState(() => _isActive = value);
      ref.invalidate(allHeatersProvider(widget.machineId));
    } on DioException {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(content: Text('Connection error. Please try again')),
        );
      }
    } finally {
      if (mounted) setState(() => _isLoading = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final isDark = Theme.of(context).brightness == Brightness.dark;
    final config = widget.config;

    return Container(
      decoration: BoxDecoration(
        color: isDark ? AppColors.darkSurface : AppColors.lightSurface,
        borderRadius: BorderRadius.circular(12),
        border: Border.all(
          color: isDark ? AppColors.darkBorder : AppColors.lightBorder,
        ),
      ),
      child: ListTile(
        contentPadding:
            const EdgeInsets.symmetric(horizontal: 12, vertical: 2),
        leading: SizedBox(
          width: 40,
          child: Text(
            config.zoneName,
            style: TextStyle(
              fontSize: 14,
              fontWeight: FontWeight.bold,
              color: isDark
                  ? AppColors.darkTextPrimary
                  : AppColors.lightTextPrimary,
            ),
          ),
        ),
        subtitle: Row(
          mainAxisSize: MainAxisSize.min,
          children: [
            Text(
              'Order: ${config.orderPosition}',
              style: TextStyle(
                fontSize: 12,
                color: isDark
                    ? AppColors.darkTextSecondary
                    : AppColors.lightTextSecondary,
              ),
            ),
            if (config.screwName != null) ...[
              const SizedBox(width: 8),
              _ScrewChip(screwName: config.screwName!),
            ],
          ],
        ),
        trailing: Row(
          mainAxisSize: MainAxisSize.min,
          children: [
            if (_isLoading)
              const SizedBox(
                width: 20,
                height: 20,
                child: CircularProgressIndicator(strokeWidth: 2),
              )
            else
              Transform.scale(
                scale: 0.78,
                child: Switch(
                  value: _isActive,
                  onChanged: _handleToggle,
                ),
              ),
            SizedBox(
              width: 36,
              height: 36,
              child: IconButton(
                padding: EdgeInsets.zero,
                iconSize: 18,
                icon: Icon(
                  Icons.edit_outlined,
                  color: isDark
                      ? AppColors.darkTextSecondary
                      : AppColors.lightTextSecondary,
                ),
                onPressed: widget.onEdit,
              ),
            ),
          ],
        ),
      ),
    );
  }
}

// ─── Screw Chip ───────────────────────────────────────────────────────────────

class _ScrewChip extends StatelessWidget {
  final String screwName;

  const _ScrewChip({required this.screwName});

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
      decoration: BoxDecoration(
        color: AppColors.primary.withValues(alpha: 0.1),
        borderRadius: BorderRadius.circular(8),
        border: Border.all(color: AppColors.primary.withValues(alpha: 0.3)),
      ),
      child: Text(
        screwName,
        style: const TextStyle(
          fontSize: 10,
          fontWeight: FontWeight.w600,
          color: AppColors.primary,
        ),
      ),
    );
  }
}

// ─── Zone Form Sheet (Add / Edit) ────────────────────────────────────────────

class _ZoneFormSheet extends ConsumerStatefulWidget {
  final int machineId;
  final HeaterConfigModel? existing;
  final VoidCallback onSaved;

  const _ZoneFormSheet({
    required this.machineId,
    this.existing,
    required this.onSaved,
  });

  @override
  ConsumerState<_ZoneFormSheet> createState() => _ZoneFormSheetState();
}

class _ZoneFormSheetState extends ConsumerState<_ZoneFormSheet> {
  final _formKey = GlobalKey<FormState>();
  String? _zoneName;
  String? _screwName;
  late TextEditingController _orderCtrl;
  bool _isLoading = false;

  static const _zoneOptions = [
    'C1', 'C2', 'C3', 'C4', 'C5', 'SC', 'AD', 'J', 'CF',
    'D1', 'D2', 'D3', 'D4', 'D5', 'DHR', 'DHL', 'DR1', 'DR2', 'DL1', 'DL2',
  ];

  bool get _isEdit => widget.existing != null;

  @override
  void initState() {
    super.initState();
    final e = widget.existing;
    _zoneName = e?.zoneName;
    _screwName = e?.screwName;
    _orderCtrl = TextEditingController(
      text: e != null ? e.orderPosition.toString() : '1',
    );
  }

  @override
  void dispose() {
    _orderCtrl.dispose();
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
                  _isEdit ? 'Edit heater zone' : 'Add heater zone',
                  style: Theme.of(context)
                      .textTheme
                      .titleLarge
                      ?.copyWith(fontWeight: FontWeight.bold),
                ),
                const SizedBox(height: 20),
                DropdownButtonFormField<String>(
                  initialValue: _zoneName,
                  decoration: const InputDecoration(
                    labelText: 'Zone name',
                    hintText: 'Select zone (C1, C2, AD, CF, etc.)',
                    border: OutlineInputBorder(),
                  ),
                  items: _zoneOptions
                      .map(
                        (zone) => DropdownMenuItem(
                          value: zone,
                          child: Text(zone),
                        ),
                      )
                      .toList(),
                  onChanged: (v) => setState(() => _zoneName = v),
                  validator: (v) => (v == null || v.isEmpty)
                      ? 'This field is required'
                      : null,
                ),
                const SizedBox(height: 14),
                DropdownButtonFormField<String?>(
                  initialValue: _screwName,
                  decoration: const InputDecoration(
                    labelText: 'Screw',
                    hintText: 'Select screw (leave empty for single screw)',
                    border: OutlineInputBorder(),
                  ),
                  items: const [
                    DropdownMenuItem<String?>(
                      value: null,
                      child: Text('Single screw (no grouping)'),
                    ),
                    DropdownMenuItem<String?>(
                      value: 'A-OUT',
                      child: Text('A-OUT (Outer screw)'),
                    ),
                    DropdownMenuItem<String?>(
                      value: 'B-MID',
                      child: Text('B-MID (Middle screw)'),
                    ),
                    DropdownMenuItem<String?>(
                      value: 'C-INNER',
                      child: Text('C-INNER (Inner screw)'),
                    ),
                  ],
                  onChanged: (v) => setState(() => _screwName = v),
                ),
                const SizedBox(height: 14),
                TextFormField(
                  controller: _orderCtrl,
                  decoration: const InputDecoration(
                    labelText: 'Display order',
                    border: OutlineInputBorder(),
                  ),
                  keyboardType: TextInputType.number,
                  validator: (v) {
                    if (v == null || v.trim().isEmpty) {
                      return 'This field is required';
                    }
                    if (int.tryParse(v.trim()) == null) return 'Invalid format';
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

  Future<void> _submit() async {
    if (!_formKey.currentState!.validate()) return;
    setState(() => _isLoading = true);

    try {
      final repo = HeaterConfigRepository();
      final body = <String, dynamic>{
        'zone_name': _zoneName!,
        'screw_name': _screwName,
        'order_position': int.parse(_orderCtrl.text.trim()),
        if (!_isEdit) 'is_active': true,
      };

      if (_isEdit) {
        await repo.updateHeater(widget.machineId, widget.existing!.id, body);
      } else {
        await repo.createHeater(widget.machineId, body);
      }

      if (mounted) {
        Navigator.pop(context);
        widget.onSaved();
      }
    } on DioException catch (e) {
      if (e.response?.statusCode == 422) {
        final errors = e.response?.data['errors'] as Map<String, dynamic>?;
        if (errors != null && mounted) {
          final first = errors.values.first;
          final msg = first is List ? first.first.toString() : first.toString();
          ScaffoldMessenger.of(context).showSnackBar(
            SnackBar(content: Text(msg)),
          );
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

// ─── Empty State ──────────────────────────────────────────────────────────────

class _EmptyState extends ConsumerWidget {
  final int machineId;

  const _EmptyState({required this.machineId});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    return Center(
      child: Padding(
        padding: const EdgeInsets.all(32),
        child: Column(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            Icon(
              Icons.thermostat_outlined,
              size: 64,
              color: AppColors.noData.withValues(alpha: 0.5),
            ),
            const SizedBox(height: 16),
            Text(
              'No heater zones configured for this machine',
              style: Theme.of(context).textTheme.titleMedium,
              textAlign: TextAlign.center,
            ),
          ],
        ),
      ),
    );
  }
}

// ─── Skeleton List ────────────────────────────────────────────────────────────

class _SkeletonList extends StatelessWidget {
  const _SkeletonList();

  @override
  Widget build(BuildContext context) {
    final isDark = Theme.of(context).brightness == Brightness.dark;
    final shimmer = isDark ? AppColors.darkBorder : AppColors.lightBorder;

    return ListView.separated(
      padding: const EdgeInsets.fromLTRB(12, 12, 12, 100),
      itemCount: 4,
      separatorBuilder: (_, _) => const SizedBox(height: 6),
      itemBuilder: (_, _) => Container(
        height: 72,
        padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 14),
        decoration: BoxDecoration(
          color: isDark ? AppColors.darkSurface : AppColors.lightSurface,
          borderRadius: BorderRadius.circular(12),
          border: Border.all(
            color: isDark ? AppColors.darkBorder : AppColors.lightBorder,
          ),
        ),
        child: Row(
          children: [
            Container(
              height: 16,
              width: 32,
              decoration: BoxDecoration(
                color: shimmer,
                borderRadius: BorderRadius.circular(4),
              ),
            ),
            const SizedBox(width: 16),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                mainAxisAlignment: MainAxisAlignment.center,
                children: [
                  Container(
                    height: 11,
                    width: 72,
                    decoration: BoxDecoration(
                      color: shimmer,
                      borderRadius: BorderRadius.circular(4),
                    ),
                  ),
                ],
              ),
            ),
            Container(
              height: 28,
              width: 52,
              decoration: BoxDecoration(
                color: shimmer,
                borderRadius: BorderRadius.circular(8),
              ),
            ),
          ],
        ),
      ),
    );
  }
}

// ─── Error State ──────────────────────────────────────────────────────────────

class _ErrorState extends ConsumerWidget {
  final int machineId;

  const _ErrorState({required this.machineId});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    return Center(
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
              onPressed: () => ref.invalidate(allHeatersProvider(machineId)),
              child: const Text('Retry'),
            ),
          ],
        ),
      ),
    );
  }
}
