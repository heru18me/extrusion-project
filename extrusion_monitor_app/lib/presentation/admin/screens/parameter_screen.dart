import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../core/constants/app_colors.dart';
import '../../../data/models/machine_model.dart';
import '../../../data/models/user_model.dart';
import '../../../providers/auth_provider.dart';
import '../../../providers/calculation_provider.dart';
import '../../../providers/customer_provider.dart';
import '../../../providers/iot_provider.dart';
import '../../../providers/log_form_provider.dart';
import '../../../providers/machine_provider.dart';
import '../../../providers/operator_provider.dart';
import '../../../providers/product_provider.dart';
import '../../shared/widgets/capacity_indicator.dart';
import '../../shared/widgets/iot_badge.dart';
import '../../shared/widgets/loading_overlay.dart';

class ParameterScreen extends ConsumerStatefulWidget {
  const ParameterScreen({super.key});

  @override
  ConsumerState<ParameterScreen> createState() => _ParameterScreenState();
}

class _ParameterScreenState extends ConsumerState<ParameterScreen> {
  final _rpmController = TextEditingController();
  final _lineSpeedController = TextEditingController();
  final _blowerController = TextEditingController();
  final _stabilizerController = TextEditingController();
  final _offNoteController = TextEditingController();
  final Map<int, TextEditingController> _heaterControllers = {};

  CustomerModel? _selectedCustomer;
  Timer? _iotRefreshTimer;

  static const _quickRemarks = [
    'Change mesh filter',
    'Cleaning Mc',
    'DieLips',
    'No material',
    'Change barrel filter',
    'Maintenance',
  ];

  static const _screwOrder = ['A-OUT', 'B-MID', 'C-INNER'];

  void _resetAllControllers() {
    _rpmController.clear();
    _lineSpeedController.clear();
    _blowerController.clear();
    _stabilizerController.clear();
    _offNoteController.clear();
    for (final c in _heaterControllers.values) {
      c.clear();
    }
  }

  @override
  void dispose() {
    _rpmController.dispose();
    _lineSpeedController.dispose();
    _blowerController.dispose();
    _stabilizerController.dispose();
    _offNoteController.dispose();
    for (final c in _heaterControllers.values) {
      c.dispose();
    }
    _iotRefreshTimer?.cancel();
    ref.read(logFormProvider.notifier).reset();
    super.dispose();
  }

  String _screwGroupHeader(String screwName) {
    switch (screwName) {
      case 'A-OUT':
        return 'Screw A — Outer';
      case 'B-MID':
        return 'Screw B — Middle';
      case 'C-INNER':
        return 'Screw C — Inner';
      default:
        return screwName;
    }
  }

  @override
  Widget build(BuildContext context) {
    final formState = ref.watch(logFormProvider);
    final calcResult = ref.watch(calculationProvider);
    final isDark = Theme.of(context).brightness == Brightness.dark;

    // ── Form state listener ───────────────────────────────────────────────────
    ref.listen<LogFormState>(logFormProvider, (prev, next) {
      if (next.isSuccess && !(prev?.isSuccess ?? false)) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(
            content: Text('Data saved successfully'),
            backgroundColor: AppColors.success,
            duration: Duration(seconds: 2),
          ),
        );
        _resetAllControllers();
        setState(() => _selectedCustomer = null);
        ref.read(logFormProvider.notifier).reset();
      }

      if (next.submitError != null && next.submitError != prev?.submitError) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(next.submitError!),
            backgroundColor: AppColors.error,
          ),
        );
      }

      if (next.selectedMachine?.id != prev?.selectedMachine?.id) {
        _rpmController.clear();
        _lineSpeedController.clear();
        _blowerController.clear();
        _stabilizerController.clear();
        for (final c in _heaterControllers.values) {
          c.dispose();
        }
        _heaterControllers.clear();

        _iotRefreshTimer?.cancel();
        _iotRefreshTimer = null;
        if (next.isIotMode && next.selectedMachine != null) {
          final machineId = next.selectedMachine!.id;
          WidgetsBinding.instance.addPostFrameCallback((_) {
            if (mounted) {
              ref.read(iotSensorProvider(machineId).notifier).refresh();
            }
          });
          _iotRefreshTimer = Timer.periodic(const Duration(seconds: 30), (_) {
            if (mounted) {
              ref.read(iotSensorProvider(machineId).notifier).refresh();
            }
          });
        }
      }
    });

    // ── IoT auto-fill listener ────────────────────────────────────────────────
    final selectedMachine = formState.selectedMachine;
    if (selectedMachine != null && formState.isIotMode) {
      ref.listen(iotSensorProvider(selectedMachine.id), (prev, next) {
        next.whenData((iot) {
          if (iot == null) return;
          ref.read(logFormProvider.notifier).applyIotData(iot);
          if (iot.rpm != null) {
            _rpmController.text = iot.rpm!.toStringAsFixed(2);
          }
          if (iot.lineSpeed != null) {
            _lineSpeedController.text = iot.lineSpeed!.toStringAsFixed(2);
          }
          for (final heaterReading in iot.heaterData) {
            final heatersAsync =
                ref.read(activeHeatersProvider(selectedMachine.id));
            heatersAsync.whenData((heaters) {
              for (final config in heaters) {
                if (config.zoneName == heaterReading.zone) {
                  _heaterControllers[config.id]
                      ?.text = heaterReading.temp.toStringAsFixed(1);
                  break;
                }
              }
            });
          }
        });
      });
    }

    return Scaffold(
      backgroundColor:
          isDark ? AppColors.darkBackground : AppColors.lightBackground,
      bottomNavigationBar: _buildBottomNav(context),
      body: LoadingOverlay(
        isLoading: formState.isSubmitting,
        loadingMessage: 'Saving...',
        child: GestureDetector(
          onTap: () => FocusScope.of(context).unfocus(),
          child: CustomScrollView(
            slivers: [
              _buildSliverAppBar(isDark),
              SliverToBoxAdapter(
                child: Padding(
                  padding: const EdgeInsets.all(16),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.stretch,
                    children: [
                      // Section A — Machine Setup
                      _buildMachineSetupCard(context, formState, isDark),
                      const SizedBox(height: 16),

                      if (formState.selectedMachine != null &&
                          !formState.selectedMachine!.isConfigured)
                        _buildWarningBox(
                          'This machine has not been configured yet. Contact admin.',
                        )
                      else if (formState.selectedMachine != null) ...[
                        // Section B — Machine Status
                        _buildStatusCard(formState, isDark),
                        const SizedBox(height: 16),

                        if (formState.machineStatus) ...[
                          // Section C — Product
                          _buildProductCard(context, formState, isDark),
                          const SizedBox(height: 16),

                          // Section D — Machine Parameters
                          _buildParametersCard(formState, calcResult, isDark),
                          const SizedBox(height: 16),

                          // Section E — Heater Zones
                          _buildHeatersCard(formState, isDark),
                          const SizedBox(height: 16),

                          // Section F — Calculated Results
                          _buildResultsCard(calcResult, isDark),
                          const SizedBox(height: 24),
                        ] else
                          const SizedBox(height: 8),

                        // Section G — Action Buttons
                        _buildActionButtons(context, formState),
                      ],
                      const SizedBox(height: 32),
                    ],
                  ),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }

  // ─── Sliver App Bar ────────────────────────────────────────────────────────

  Widget _buildSliverAppBar(bool isDark) {
    return SliverAppBar(
      expandedHeight: 100,
      pinned: true,
      backgroundColor: Colors.transparent,
      surfaceTintColor: Colors.transparent,
      elevation: 0,
      leading: IconButton(
        icon: const Icon(Icons.arrow_back, color: Colors.white),
        onPressed: () => context.pop(),
      ),
      title: const Text(
        'Parameters',
        style: TextStyle(
          color: Colors.white,
          fontWeight: FontWeight.bold,
          fontSize: 18,
        ),
      ),
      flexibleSpace: _buildAppBarBackground(isDark),
    );
  }

  Widget _buildAppBarBackground(bool isDark) {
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
                Icons.tune_outlined,
                size: 60,
                color: Colors.white.withValues(alpha: 0.07),
              ),
            ),
          ),
        ),
      ],
    );
  }

  // ─── Section A: Machine Setup ──────────────────────────────────────────────

  Widget _buildMachineSetupCard(
    BuildContext context,
    LogFormState formState,
    bool isDark,
  ) {
    final operatorsVal = ref.watch(operatorListProvider);
    final machinesVal = ref.watch(machineListProvider);

    return Card(
      elevation: 0,
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(16),
        side: BorderSide(
          color: isDark ? AppColors.darkBorder : AppColors.lightBorder,
        ),
      ),
      color: isDark ? AppColors.darkSurface : AppColors.lightSurface,
      child: Padding(
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            const Row(
              children: [
                Icon(Icons.settings_outlined, color: AppColors.primary, size: 20),
                SizedBox(width: 8),
                Text(
                  'Machine Setup',
                  style: TextStyle(fontSize: 16, fontWeight: FontWeight.bold),
                ),
              ],
            ),
            const SizedBox(height: 16),

            // Operator dropdown
            operatorsVal.when(
              data: (list) => _SearchableDropdown<UserModel>(
                label: 'Operator',
                hint: 'Select operator',
                selectedText: formState.selectedOperator?.name,
                items: list,
                itemLabel: (op) => op.name,
                itemSearchKeys: (op) => [op.name, op.operatorNumber],
                itemSubtitle: (op) => op.operatorNumber,
                onSelected: (val) =>
                    ref.read(logFormProvider.notifier).setOperator(val),
                isDark: isDark,
              ),
              loading: () =>
                  const Center(child: CircularProgressIndicator()),
              error: (err, _) => Text('Error loading operators: $err'),
            ),
            const SizedBox(height: 16),

            // Shift dropdown
            DropdownButtonFormField<int>(
              initialValue: formState.selectedShift,
              decoration: InputDecoration(
                labelText: 'Shift',
                hintText: 'Select shift',
                border: const OutlineInputBorder(),
                contentPadding:
                    const EdgeInsets.symmetric(horizontal: 12, vertical: 12),
              ),
              items: const [
                DropdownMenuItem<int>(value: 1, child: Text('Morning shift')),
                DropdownMenuItem<int>(value: 2, child: Text('Night shift')),
              ],
              onChanged: (val) =>
                  ref.read(logFormProvider.notifier).setShift(val),
            ),
            const SizedBox(height: 16),

            // Machine dropdown
            machinesVal.when(
              data: (list) => _SearchableDropdown<MachineModel>(
                label: 'Machine',
                hint: 'Select machine',
                selectedText: formState.selectedMachine?.machineNumber,
                items: list,
                itemLabel: (m) => m.machineNumber,
                itemSearchKeys: (m) => [m.machineNumber],
                onSelected: (val) =>
                    ref.read(logFormProvider.notifier).setMachine(val),
                isDark: isDark,
              ),
              loading: () =>
                  const Center(child: CircularProgressIndicator()),
              error: (err, _) => Text('Error loading machines: $err'),
            ),

            // IoT badge shown next to machine if IoT mode
            if (formState.isIotMode) ...[
              const SizedBox(height: 8),
              const IotBadge(),
            ],
          ],
        ),
      ),
    );
  }

  // ─── Section B: Machine Status ─────────────────────────────────────────────

  Widget _buildStatusCard(LogFormState formState, bool isDark) {
    return Card(
      elevation: 0,
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(16),
        side: BorderSide(
          color: isDark ? AppColors.darkBorder : AppColors.lightBorder,
        ),
      ),
      color: isDark ? AppColors.darkSurface : AppColors.lightSurface,
      child: Padding(
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            const Text(
              'Machine status',
              style: TextStyle(fontSize: 14, fontWeight: FontWeight.w500),
            ),
            const SizedBox(height: 12),
            Row(
              children: [
                SizedBox(
                  width: 160,
                  height: 100,
                  child: FittedBox(
                    fit: BoxFit.fill,
                    child: Switch(
                      value: formState.machineStatus,
                      onChanged: (val) =>
                          ref.read(logFormProvider.notifier).setMachineStatus(val),
                      activeThumbColor: Colors.green,
                      inactiveThumbColor: Colors.red,
                      activeTrackColor: Colors.green.shade200,
                      inactiveTrackColor: Colors.red.shade200,
                      trackOutlineColor:
                          WidgetStateProperty.resolveWith((states) {
                        if (states.contains(WidgetState.selected)) {
                          return Colors.green.shade700;
                        }
                        return Colors.red.shade700;
                      }),
                      trackOutlineWidth: WidgetStateProperty.all(2.0),
                      thumbIcon: WidgetStateProperty.resolveWith(
                        (_) => const Icon(
                          Icons.power_settings_new,
                          color: Colors.white,
                          size: 18,
                        ),
                      ),
                    ),
                  ),
                ),
                const SizedBox(width: 16),
                Text(
                  formState.machineStatus ? 'ON' : 'OFF',
                  style: TextStyle(
                    color: formState.machineStatus
                        ? Colors.green.shade700
                        : Colors.red.shade700,
                    fontWeight: FontWeight.w900,
                    fontSize: 23,
                    letterSpacing: 1.2,
                  ),
                ),
              ],
            ),

            if (!formState.machineStatus) ...[
              const SizedBox(height: 8),
              SingleChildScrollView(
                scrollDirection: Axis.horizontal,
                child: Row(
                  children: [
                    const SizedBox(width: 4),
                    ..._quickRemarks.map(
                      (remark) => Padding(
                        padding: const EdgeInsets.only(right: 8),
                        child: OutlinedButton(
                          onPressed: () {
                            final current = _offNoteController.text.trim();
                            final newText = current.isEmpty
                                ? remark
                                : '$current, $remark';
                            _offNoteController.text = newText;
                            ref
                                .read(logFormProvider.notifier)
                                .setOffNote(newText);
                          },
                          style: OutlinedButton.styleFrom(
                            side: const BorderSide(color: AppColors.primary),
                            padding: const EdgeInsets.symmetric(
                              horizontal: 12,
                              vertical: 6,
                            ),
                            shape: RoundedRectangleBorder(
                              borderRadius: BorderRadius.circular(20),
                            ),
                            minimumSize: Size.zero,
                            tapTargetSize: MaterialTapTargetSize.shrinkWrap,
                          ),
                          child: Text(
                            remark,
                            style: const TextStyle(
                              fontSize: 12,
                              color: AppColors.primary,
                            ),
                          ),
                        ),
                      ),
                    ),
                    const SizedBox(width: 4),
                  ],
                ),
              ),
              const SizedBox(height: 8),
              TextFormField(
                controller: _offNoteController,
                maxLines: 3,
                decoration: const InputDecoration(
                  labelText: 'Downtime reason',
                  hintText: 'Describe why the machine is stopped',
                  border: OutlineInputBorder(),
                  alignLabelWithHint: true,
                ),
                onChanged: (text) =>
                    ref.read(logFormProvider.notifier).setOffNote(text),
              ),
            ],
          ],
        ),
      ),
    );
  }

  // ─── Section C: Product ────────────────────────────────────────────────────

  Widget _buildProductCard(
    BuildContext context,
    LogFormState formState,
    bool isDark,
  ) {
    final customersVal = ref.watch(customerListProvider);

    return Card(
      elevation: 0,
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(16),
        side: BorderSide(
          color: isDark ? AppColors.darkBorder : AppColors.lightBorder,
        ),
      ),
      color: isDark ? AppColors.darkSurface : AppColors.lightSurface,
      child: Padding(
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            const Row(
              children: [
                Icon(Icons.inventory_2_outlined,
                    color: AppColors.primary, size: 20),
                SizedBox(width: 8),
                Text(
                  'Product',
                  style: TextStyle(fontSize: 16, fontWeight: FontWeight.bold),
                ),
              ],
            ),
            const SizedBox(height: 16),

            // Customer dropdown
            customersVal.when(
              data: (list) => _SearchableDropdown<CustomerModel>(
                label: 'Customer',
                hint: 'Select customer',
                selectedText: _selectedCustomer?.name,
                items: list,
                itemLabel: (c) => c.name,
                itemSearchKeys: (c) => [c.name],
                onSelected: (val) {
                  setState(() => _selectedCustomer = val);
                  ref.read(logFormProvider.notifier).setProduct(null);
                },
                isDark: isDark,
              ),
              loading: () =>
                  const Center(child: CircularProgressIndicator()),
              error: (err, _) => Text('Error loading customers: $err'),
            ),
            const SizedBox(height: 16),

            // Product dropdown — filtered by selected customer
            if (_selectedCustomer == null)
              InputDecorator(
                decoration: InputDecoration(
                  labelText: 'Item name',
                  hintText: 'Select a customer first',
                  border: const OutlineInputBorder(),
                  contentPadding:
                      const EdgeInsets.symmetric(horizontal: 12, vertical: 14),
                  filled: true,
                  fillColor: isDark
                      ? AppColors.darkSurfaceVariant
                      : Colors.grey.shade100,
                ),
                isEmpty: true,
                child: const SizedBox.shrink(),
              )
            else
              ref.watch(productByCustomerProvider(_selectedCustomer!.id)).when(
                    data: (list) {
                      if (list.isEmpty) {
                        return InputDecorator(
                          decoration: InputDecoration(
                            labelText: 'Item name',
                            hintText: 'No products found for this customer',
                            border: const OutlineInputBorder(),
                            contentPadding: const EdgeInsets.symmetric(
                              horizontal: 12,
                              vertical: 14,
                            ),
                            filled: true,
                            fillColor: isDark
                                ? AppColors.darkSurfaceVariant
                                : Colors.grey.shade100,
                          ),
                          isEmpty: true,
                          child: const SizedBox.shrink(),
                        );
                      }
                      return _SearchableDropdown<ProductModel>(
                        label: 'Item name',
                        hint: 'Select product',
                        selectedText: formState.selectedProduct?.itemName,
                        items: list,
                        itemLabel: (p) => p.itemName,
                        itemSearchKeys: (p) => [p.itemName],
                        onSelected: (val) =>
                            ref.read(logFormProvider.notifier).setProduct(val),
                        isDark: isDark,
                      );
                    },
                    loading: () =>
                        const Center(child: CircularProgressIndicator()),
                    error: (err, _) =>
                        Text('Error loading products: $err'),
                  ),

            // Product spec tiles when product selected
            if (formState.selectedProduct != null) ...[
              const SizedBox(height: 16),
              Row(
                children: [
                  Expanded(
                    child: _buildSpecTile(
                      'Layers',
                      '${formState.selectedProduct!.layer}',
                      isDark,
                    ),
                  ),
                  const SizedBox(width: 8),
                  Expanded(
                    child: _buildSpecTile(
                      'Density',
                      '${formState.selectedProduct!.density}',
                      isDark,
                    ),
                  ),
                  const SizedBox(width: 8),
                  Expanded(
                    child: _buildSpecTile(
                      'Thickness',
                      '${formState.selectedProduct!.thickness} µm',
                      isDark,
                    ),
                  ),
                  const SizedBox(width: 8),
                  Expanded(
                    child: _buildSpecTile(
                      'Width',
                      '${formState.selectedProduct!.width} mm',
                      isDark,
                    ),
                  ),
                ],
              ),
            ],
          ],
        ),
      ),
    );
  }

  Widget _buildSpecTile(String label, String value, bool isDark) {
    return Container(
      padding: const EdgeInsets.symmetric(vertical: 8, horizontal: 4),
      decoration: BoxDecoration(
        color: isDark ? AppColors.darkSurfaceVariant : Colors.grey.shade100,
        borderRadius: BorderRadius.circular(8),
      ),
      child: Column(
        children: [
          Text(
            label,
            style: TextStyle(
              fontSize: 10,
              color: isDark
                  ? AppColors.darkTextSecondary
                  : AppColors.lightTextSecondary,
            ),
          ),
          const SizedBox(height: 4),
          Text(
            value,
            style: const TextStyle(fontSize: 12, fontWeight: FontWeight.bold),
            textAlign: TextAlign.center,
          ),
        ],
      ),
    );
  }

  // ─── Section D: Machine Parameters ────────────────────────────────────────

  Widget _buildParametersCard(
    LogFormState formState,
    CalculationResult calc,
    bool isDark,
  ) {
    final bool iotFieldEnabled = !formState.isIotMode;
    final iotFillColor = AppColors.primary.withValues(alpha: 0.07);

    return Card(
      elevation: 0,
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(16),
        side: BorderSide(
          color: isDark ? AppColors.darkBorder : AppColors.lightBorder,
        ),
      ),
      color: isDark ? AppColors.darkSurface : AppColors.lightSurface,
      child: Padding(
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                const Row(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    Icon(Icons.tune_outlined,
                        color: AppColors.primary, size: 20),
                    SizedBox(width: 8),
                    Text(
                      'Machine Parameters',
                      style: TextStyle(
                          fontSize: 16, fontWeight: FontWeight.bold),
                    ),
                  ],
                ),
                if (formState.isIotMode) ...[
                  const SizedBox(height: 6),
                  const IotBadge(),
                ],
              ],
            ),
            const SizedBox(height: 16),

            // RPM
            TextFormField(
              controller: _rpmController,
              enabled: iotFieldEnabled,
              keyboardType:
                  const TextInputType.numberWithOptions(decimal: true),
              decoration: InputDecoration(
                labelText: 'RPM',
                hintText: 'Enter RPM value',
                border: const OutlineInputBorder(),
                helperText:
                    formState.isIotMode ? 'Auto-filled by IoT sensor' : null,
                filled: formState.isIotMode,
                fillColor: formState.isIotMode ? iotFillColor : null,
              ),
              onChanged: (text) =>
                  ref.read(logFormProvider.notifier).setRpm(double.tryParse(text)),
            ),
            const SizedBox(height: 8),
            CapacityIndicator(percentage: calc.rpmPct, label: 'RPM capacity'),
            const SizedBox(height: 16),

            // Line Speed
            TextFormField(
              controller: _lineSpeedController,
              enabled: iotFieldEnabled,
              keyboardType:
                  const TextInputType.numberWithOptions(decimal: true),
              decoration: InputDecoration(
                labelText: 'Line speed (m/min)',
                hintText: 'Enter line speed',
                border: const OutlineInputBorder(),
                helperText:
                    formState.isIotMode ? 'Auto-filled by IoT sensor' : null,
                filled: formState.isIotMode,
                fillColor: formState.isIotMode ? iotFillColor : null,
              ),
              onChanged: (text) => ref
                  .read(logFormProvider.notifier)
                  .setLineSpeed(double.tryParse(text)),
            ),
            const SizedBox(height: 8),
            CapacityIndicator(
                percentage: calc.speedPct, label: 'Speed capacity'),
            const SizedBox(height: 16),

            // Blower Hz
            TextFormField(
              controller: _blowerController,
              keyboardType:
                  const TextInputType.numberWithOptions(decimal: true),
              decoration: const InputDecoration(
                labelText: 'Blower (Hz)',
                hintText: 'Enter blower frequency',
                border: OutlineInputBorder(),
              ),
              onChanged: (text) => ref
                  .read(logFormProvider.notifier)
                  .setBlowerHz(double.tryParse(text)),
            ),
            const SizedBox(height: 8),
            CapacityIndicator(
                percentage: calc.blowerPct, label: 'Blower capacity'),
            const SizedBox(height: 16),

            // Stabilizer Size
            TextFormField(
              controller: _stabilizerController,
              keyboardType:
                  const TextInputType.numberWithOptions(decimal: true),
              decoration: const InputDecoration(
                labelText: 'Stabilizer size (mm)',
                hintText: 'Leave empty to use die head default',
                border: OutlineInputBorder(),
              ),
              onChanged: (text) => ref
                  .read(logFormProvider.notifier)
                  .setStabilizerSize(double.tryParse(text)),
            ),
          ],
        ),
      ),
    );
  }

  // ─── Section E: Heater Zones ───────────────────────────────────────────────

  Widget _buildHeatersCard(LogFormState formState, bool isDark) {
    if (formState.selectedMachine == null) return const SizedBox.shrink();

    final heatersVal =
        ref.watch(activeHeatersProvider(formState.selectedMachine!.id));
    final bool heaterEnabled = !formState.isIotMode;
    final iotFillColor = AppColors.primary.withValues(alpha: 0.07);

    return Card(
      elevation: 0,
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(16),
        side: BorderSide(
          color: isDark ? AppColors.darkBorder : AppColors.lightBorder,
        ),
      ),
      color: isDark ? AppColors.darkSurface : AppColors.lightSurface,
      child: Padding(
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                const Row(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    Icon(Icons.thermostat_outlined,
                        color: AppColors.primary, size: 20),
                    SizedBox(width: 8),
                    Text(
                      'Heater Zones',
                      style: TextStyle(
                          fontSize: 16, fontWeight: FontWeight.bold),
                    ),
                  ],
                ),
                if (formState.isIotMode) const IotBadge(),
              ],
            ),
            const SizedBox(height: 16),

            heatersVal.when(
              data: (heaters) {
                if (heaters.isEmpty) {
                  return const Padding(
                    padding: EdgeInsets.symmetric(vertical: 8),
                    child: Text(
                        'No active heater zones configured for this machine.'),
                  );
                }

                final hasMultiScrew =
                    heaters.any((h) => h.screwName != null);

                if (!hasMultiScrew) {
                  // Single screw — flat grid, no headers
                  return _buildHeaterGrid(
                    heaters,
                    heaterEnabled,
                    formState.isIotMode,
                    iotFillColor,
                  );
                }

                // Multi-screw — group by screwName with headers
                final screwNamesOrdered = _screwOrder
                    .where((sn) => heaters.any((h) => h.screwName == sn))
                    .toList();

                return Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: screwNamesOrdered.map((screwName) {
                    final group = heaters
                        .where((h) => h.screwName == screwName)
                        .toList();
                    return Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Container(
                          margin: const EdgeInsets.only(bottom: 8),
                          padding: const EdgeInsets.symmetric(
                              horizontal: 10, vertical: 4),
                          decoration: BoxDecoration(
                            color:
                                AppColors.primary.withValues(alpha: 0.10),
                            borderRadius: BorderRadius.circular(8),
                          ),
                          child: Text(
                            _screwGroupHeader(screwName),
                            style: const TextStyle(
                              fontSize: 12,
                              fontWeight: FontWeight.w700,
                              color: AppColors.primary,
                            ),
                          ),
                        ),
                        _buildHeaterGrid(
                          group,
                          heaterEnabled,
                          formState.isIotMode,
                          iotFillColor,
                        ),
                        const SizedBox(height: 16),
                      ],
                    );
                  }).toList(),
                );
              },
              loading: () => const Center(
                child: Padding(
                  padding: EdgeInsets.symmetric(vertical: 16),
                  child: CircularProgressIndicator(),
                ),
              ),
              error: (err, _) => Text('Error loading heaters: $err'),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildHeaterGrid(
    List<dynamic> heaters,
    bool enabled,
    bool isIotMode,
    Color iotFillColor,
  ) {
    return GridView.builder(
      shrinkWrap: true,
      physics: const NeverScrollableScrollPhysics(),
      gridDelegate: const SliverGridDelegateWithFixedCrossAxisCount(
        crossAxisCount: 3,
        crossAxisSpacing: 12,
        mainAxisSpacing: 12,
        childAspectRatio: 1.25,
      ),
      itemCount: heaters.length,
      itemBuilder: (context, index) {
        final h = heaters[index];
        final controller = _heaterControllers.putIfAbsent(
          h.id,
          () => TextEditingController(),
        );
        return TextFormField(
          controller: controller,
          enabled: enabled,
          keyboardType:
              const TextInputType.numberWithOptions(decimal: true),
          decoration: InputDecoration(
            labelText: h.zoneName as String,
            hintText: 'Temp (°C)',
            border: const OutlineInputBorder(),
            contentPadding:
                const EdgeInsets.symmetric(horizontal: 10, vertical: 8),
            helperText: isIotMode ? 'Auto' : null,
            filled: isIotMode,
            fillColor: isIotMode ? iotFillColor : null,
          ),
          onChanged: (text) {
            final val = double.tryParse(text);
            if (val != null) {
              ref.read(logFormProvider.notifier).setHeaterValue(h.id as int, val);
            }
          },
        );
      },
    );
  }

  // ─── Section F: Calculated Results ────────────────────────────────────────

  Widget _buildResultsCard(CalculationResult calc, bool isDark) {
    return Card(
      elevation: 0,
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(16),
        side: BorderSide(
          color: isDark ? AppColors.darkBorder : AppColors.lightBorder,
        ),
      ),
      color: isDark ? AppColors.darkSurface : AppColors.lightSurface,
      child: Padding(
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            const Text(
              'Calculated Results',
              style: TextStyle(fontSize: 16, fontWeight: FontWeight.bold),
            ),
            const SizedBox(height: 16),
            Row(
              children: [
                Expanded(
                  child: _buildResultTile(
                    'Output',
                    calc.outputKgHr != null
                        ? '${calc.outputKgHr!.toStringAsFixed(2)} Kg/Hr'
                        : '—',
                    isDark,
                  ),
                ),
                const SizedBox(width: 8),
                Expanded(
                  child: _buildResultTile(
                    'Yield',
                    calc.yieldValue != null
                        ? calc.yieldValue!.toStringAsFixed(3)
                        : '—',
                    isDark,
                  ),
                ),
                const SizedBox(width: 8),
                Expanded(
                  child: _buildResultTile(
                    'BUR',
                    calc.burValue != null
                        ? calc.burValue!.toStringAsFixed(3)
                        : '—',
                    isDark,
                  ),
                ),
              ],
            ),
            if (calc.hasError && calc.errorMessage != null) ...[
              const SizedBox(height: 8),
              Text(
                'Cannot calculate (check RPM / die head value)',
                style: TextStyle(
                  fontSize: 12,
                  color: AppColors.error.withValues(alpha: 0.8),
                ),
              ),
            ],
          ],
        ),
      ),
    );
  }

  Widget _buildResultTile(String label, String value, bool isDark) {
    return Container(
      padding: const EdgeInsets.all(12),
      decoration: BoxDecoration(
        color: isDark ? AppColors.darkSurfaceVariant : Colors.grey.shade50,
        borderRadius: BorderRadius.circular(12),
        border: Border.all(
          color: isDark ? AppColors.darkBorder : AppColors.lightBorder,
        ),
      ),
      child: Column(
        children: [
          Text(
            label,
            style: TextStyle(
              fontSize: 11,
              fontWeight: FontWeight.w500,
              color: isDark
                  ? AppColors.darkTextSecondary
                  : AppColors.lightTextSecondary,
            ),
          ),
          const SizedBox(height: 8),
          Text(
            value,
            style: const TextStyle(
              fontSize: 15,
              fontWeight: FontWeight.bold,
              color: AppColors.primary,
            ),
            textAlign: TextAlign.center,
          ),
        ],
      ),
    );
  }

  // ─── Section G: Action Buttons ─────────────────────────────────────────────

  Widget _buildActionButtons(BuildContext context, LogFormState formState) {
    return Row(
      children: [
        Expanded(
          child: SizedBox(
            height: 56,
            child: OutlinedButton(
              onPressed: () {
                ref.read(logFormProvider.notifier).reset();
                _resetAllControllers();
                setState(() => _selectedCustomer = null);
                context.pop();
              },
              style: OutlinedButton.styleFrom(
                side: BorderSide(color: Colors.red.shade400),
                foregroundColor: Colors.red.shade400,
                shape: RoundedRectangleBorder(
                    borderRadius: BorderRadius.circular(12)),
              ),
              child: const Text(
                'Cancel',
                style: TextStyle(fontWeight: FontWeight.w600, fontSize: 16),
              ),
            ),
          ),
        ),
        const SizedBox(width: 12),
        Expanded(
          flex: 2,
          child: SizedBox(
            height: 56,
            child: FilledButton(
              onPressed: formState.isSubmitting
                  ? null
                  : () => ref.read(logFormProvider.notifier).submit(),
              style: FilledButton.styleFrom(
                backgroundColor: AppColors.primary,
                foregroundColor: Colors.white,
                disabledBackgroundColor:
                    AppColors.primary.withValues(alpha: 0.6),
                shape: RoundedRectangleBorder(
                    borderRadius: BorderRadius.circular(12)),
              ),
              child: formState.isSubmitting
                  ? const SizedBox(
                      width: 20,
                      height: 20,
                      child: CircularProgressIndicator(
                          color: Colors.white, strokeWidth: 2),
                    )
                  : const Text(
                      'Save data',
                      style: TextStyle(
                          fontWeight: FontWeight.w600, fontSize: 16),
                    ),
            ),
          ),
        ),
      ],
    );
  }

  // ─── Warning Box ───────────────────────────────────────────────────────────

  Widget _buildWarningBox(String message) {
    return Container(
      padding: const EdgeInsets.all(12),
      decoration: BoxDecoration(
        color: AppColors.error.withValues(alpha: 0.12),
        borderRadius: BorderRadius.circular(8),
        border: Border.all(color: AppColors.error.withValues(alpha: 0.4)),
      ),
      child: Row(
        children: [
          const Icon(Icons.error_outline, color: AppColors.error, size: 20),
          const SizedBox(width: 12),
          Expanded(
            child: Text(
              message,
              style: const TextStyle(
                color: AppColors.error,
                fontSize: 13,
                fontWeight: FontWeight.w500,
              ),
            ),
          ),
        ],
      ),
    );
  }

  // ─── Bottom Navigation ─────────────────────────────────────────────────────

  Widget _buildBottomNav(BuildContext context) {
    return NavigationBar(
      height: 62,
      selectedIndex: 4, // "More" tab — Parameters lives under More menu
      indicatorColor: AppColors.primary.withValues(alpha: 0.15),
      onDestinationSelected: (index) {
        switch (index) {
          case 0:
            context.go('/admin/home');
            break;
          case 1:
            context.go('/admin/engineering');
            break;
          case 2:
            context.go('/admin/history');
            break;
          case 3:
            context.go('/admin/setting');
            break;
          case 4:
            _showMoreMenu(context);
            break;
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
              leading: const Icon(Icons.tune_outlined,
                  color: AppColors.primary),
              title: const Text(
                'Parameters',
                style: TextStyle(
                    fontWeight: FontWeight.w600, color: AppColors.primary),
              ),
              onTap: () => Navigator.pop(sheetCtx),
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

// ─── Searchable Dropdown Widget ───────────────────────────────────────────────

class _SearchableDropdown<T> extends StatefulWidget {
  const _SearchableDropdown({
    super.key,
    required this.label,
    required this.hint,
    required this.selectedText,
    required this.items,
    required this.itemLabel,
    required this.itemSearchKeys,
    required this.onSelected,
    this.isViewMode = false,
    this.isDark = false,
    this.itemSubtitle,
  });

  final String label;
  final String hint;
  final String? selectedText;
  final List<T> items;
  final String Function(T) itemLabel;
  final List<String> Function(T) itemSearchKeys;
  final void Function(T) onSelected;
  final bool isViewMode;
  final bool isDark;
  final String Function(T)? itemSubtitle;

  @override
  State<_SearchableDropdown<T>> createState() =>
      _SearchableDropdownState<T>();
}

class _SearchableDropdownState<T> extends State<_SearchableDropdown<T>> {
  Future<void> _openDropdown() async {
    final renderBox = context.findRenderObject()! as RenderBox;
    final offset = renderBox.localToGlobal(Offset.zero);
    final size = renderBox.size;
    final screenWidth = MediaQuery.of(context).size.width;

    final result = await showMenu<T>(
      context: context,
      position: RelativeRect.fromLTRB(
        offset.dx,
        offset.dy + size.height,
        screenWidth - offset.dx - size.width,
        0,
      ),
      constraints: BoxConstraints(
        minWidth: size.width,
        maxWidth: size.width,
        maxHeight: 320,
      ),
      items: [
        _SearchMenuEntry<T>(
          items: widget.items,
          itemLabel: widget.itemLabel,
          itemSearchKeys: widget.itemSearchKeys,
          itemSubtitle: widget.itemSubtitle,
        ),
      ],
    );

    if (result != null && mounted) {
      widget.onSelected(result);
    }
  }

  @override
  Widget build(BuildContext context) {
    final viewFillColor = widget.isDark
        ? AppColors.darkSurfaceVariant
        : Colors.grey.shade100;

    return GestureDetector(
      onTap: widget.isViewMode ? null : _openDropdown,
      child: InputDecorator(
        decoration: InputDecoration(
          labelText: widget.label,
          hintText: widget.hint,
          border: const OutlineInputBorder(),
          contentPadding:
              const EdgeInsets.symmetric(horizontal: 12, vertical: 14),
          filled: widget.isViewMode,
          fillColor: widget.isViewMode ? viewFillColor : null,
          suffixIcon: widget.isViewMode
              ? null
              : const Icon(Icons.arrow_drop_down, color: Colors.grey),
        ),
        isEmpty: widget.selectedText == null,
        child: Text(
          widget.selectedText ?? '',
          overflow: TextOverflow.ellipsis,
          style: const TextStyle(fontSize: 16),
        ),
      ),
    );
  }
}

// ─── Search Menu Entry ────────────────────────────────────────────────────────

class _SearchMenuEntry<T> extends PopupMenuEntry<T> {
  const _SearchMenuEntry({
    super.key,
    required this.items,
    required this.itemLabel,
    required this.itemSearchKeys,
    this.itemSubtitle,
  });

  final List<T> items;
  final String Function(T) itemLabel;
  final List<String> Function(T) itemSearchKeys;
  final String Function(T)? itemSubtitle;

  @override
  double get height => 320;

  @override
  bool represents(T? value) => false;

  @override
  State<_SearchMenuEntry<T>> createState() => _SearchMenuEntryState<T>();
}

class _SearchMenuEntryState<T> extends State<_SearchMenuEntry<T>> {
  String _query = '';

  @override
  Widget build(BuildContext context) {
    final q = _query.toLowerCase();
    final filtered = _query.isEmpty
        ? widget.items
        : widget.items
            .where(
              (item) => widget.itemSearchKeys(item).any(
                (key) => key.toLowerCase().contains(q),
              ),
            )
            .toList();

    return SizedBox(
      height: 320,
      child: Column(
        children: [
          Padding(
            padding: const EdgeInsets.fromLTRB(8, 8, 8, 4),
            child: TextField(
              autofocus: true,
              decoration: InputDecoration(
                hintText: 'Search...',
                prefixIcon: const Icon(Icons.search, size: 20),
                border: OutlineInputBorder(
                  borderRadius: BorderRadius.circular(8),
                ),
                contentPadding:
                    const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
                isDense: true,
              ),
              onChanged: (v) => setState(() => _query = v),
            ),
          ),
          const Divider(height: 1),
          Expanded(
            child: filtered.isEmpty
                ? const Center(child: Text('No results'))
                : ListView.builder(
                    itemCount: filtered.length,
                    itemBuilder: (ctx, i) {
                      final item = filtered[i];
                      return ListTile(
                        dense: true,
                        title: Text(widget.itemLabel(item)),
                        subtitle: widget.itemSubtitle != null
                            ? Text(
                                widget.itemSubtitle!(item),
                                style: const TextStyle(fontSize: 12),
                              )
                            : null,
                        onTap: () => Navigator.of(ctx).pop(item),
                      );
                    },
                  ),
          ),
        ],
      ),
    );
  }
}
