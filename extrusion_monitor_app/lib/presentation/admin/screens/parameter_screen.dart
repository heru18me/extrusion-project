import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../core/constants/app_colors.dart';
import '../../../data/models/machine_model.dart';
import '../../../data/models/user_model.dart';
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
import '../widgets/admin_drawer.dart';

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
      drawer: const AdminDrawer(currentRoute: '/admin/parameter'),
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

                          // Section E — Heater Zones
                          _buildHeatersCard(formState, isDark),
                          const SizedBox(height: 16),

                          // Section D — Machine Parameters
                          _buildParametersCard(formState, calcResult, isDark),
                          const SizedBox(height: 16),

                          // Section F — Calculated Results
                          _buildResultsCard(calcResult, formState, isDark),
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
      leading: Builder(
        builder: (ctx) => IconButton(
          icon: const Icon(Icons.menu, color: Colors.white),
          onPressed: () => Scaffold.of(ctx).openDrawer(),
        ),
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
            GestureDetector(
              onTap: () {
                ref.read(logFormProvider.notifier)
                   .setMachineStatus(!formState.machineStatus);
              },
              child: AnimatedContainer(
                duration: const Duration(milliseconds: 300),
                width: 200,
                height: 56,
                decoration: BoxDecoration(
                  color: const Color(0xFF1A1A2E),
                  borderRadius: BorderRadius.circular(28),
                  border: Border.all(
                    color: formState.machineStatus
                        ? const Color(0xFF00FF00).withValues(alpha: 0.4)
                        : Colors.white.withValues(alpha: 0.1),
                    width: 1.5,
                  ),
                  boxShadow: formState.machineStatus
                      ? [
                          BoxShadow(
                            color: const Color(0xFF00AA00).withValues(alpha: 0.4),
                            blurRadius: 16,
                            spreadRadius: 2,
                          ),
                        ]
                      : [],
                ),
                child: Stack(
                  children: [
                    Positioned(
                      left: 16,
                      top: 0,
                      bottom: 0,
                      child: Center(
                        child: Text(
                          'OFF',
                          style: TextStyle(
                            color: !formState.machineStatus
                                ? Colors.white70
                                : Colors.white24,
                            fontSize: 13,
                            fontWeight: FontWeight.w600,
                            letterSpacing: 1,
                          ),
                        ),
                      ),
                    ),
                    Positioned(
                      right: 16,
                      top: 0,
                      bottom: 0,
                      child: Center(
                        child: Text(
                          'ON',
                          style: TextStyle(
                            color: formState.machineStatus
                                ? Colors.white
                                : Colors.white24,
                            fontSize: 13,
                            fontWeight: FontWeight.w600,
                            letterSpacing: 1,
                          ),
                        ),
                      ),
                    ),
                    AnimatedPositioned(
                      duration: const Duration(milliseconds: 300),
                      curve: Curves.easeInOut,
                      left: formState.machineStatus ? 200 - 52 : 4,
                      top: 4,
                      bottom: 4,
                      child: Container(
                        width: 48,
                        decoration: BoxDecoration(
                          shape: BoxShape.circle,
                          color: formState.machineStatus
                              ? const Color(0xFF00AA00)
                              : const Color(0xFF444444),
                          boxShadow: formState.machineStatus
                              ? [
                                  BoxShadow(
                                    color: const Color.fromARGB(164, 0, 255, 0)
                                        .withValues(alpha: 0.5),
                                    blurRadius: 12,
                                    spreadRadius: 1,
                                  ),
                                ]
                              : [],
                        ),
                        child: const Icon(
                          Icons.power_settings_new,
                          color: Colors.white,
                          size: 22,
                        ),
                      ),
                    ),
                  ],
                ),
              ),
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

  Widget _buildResultsCard(
    CalculationResult calc,
    LogFormState formState,
    bool isDark,
  ) {
    final targetOutputPerShift = formState.selectedMachine?.targetOutputPerShift;
    final targetYield = formState.selectedMachine?.targetYield;
    final targetBurMin = formState.selectedProduct?.targetBurMin;

    final hasAnyTarget = targetOutputPerShift != null ||
        targetYield != null ||
        targetBurMin != null;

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
                        ? calc.outputKgHr!.toStringAsFixed(2)
                        : '—',
                    isDark,
                    unit: 'Kg/Hr',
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
            if (hasAnyTarget) ...[
              const SizedBox(height: 8),
              const Divider(height: 1),
              const SizedBox(height: 8),
              Text(
                'Target Produksi',
                style: TextStyle(
                  fontSize: 12,
                  fontWeight: FontWeight.w600,
                  color: isDark
                      ? AppColors.darkTextSecondary
                      : AppColors.lightTextSecondary,
                  letterSpacing: 0.3,
                ),
              ),
              const SizedBox(height: 6),
              _buildTargetRow(
                label: 'Output/Shift',
                actual: calc.outputPerShift,
                target: targetOutputPerShift,
                unit: 'kg',
                decimals: 1,
                isDark: isDark,
              ),
              _buildTargetRow(
                label: 'Yield',
                actual: calc.yieldValue,
                target: targetYield,
                unit: '',
                decimals: 2,
                isDark: isDark,
              ),
              _buildTargetRow(
                label: 'BUR',
                actual: calc.burValue,
                target: targetBurMin,
                unit: '',
                decimals: 2,
                isDark: isDark,
              ),
            ],
          ],
        ),
      ),
    );
  }

  Widget _buildTargetRow({
    required String label,
    required double? actual,
    required double? target,
    required String unit,
    required int decimals,
    required bool isDark,
  }) {
    if (actual == null && target == null) return const SizedBox.shrink();

    final actualStr = actual != null
        ? '${actual.toStringAsFixed(decimals)}${unit.isNotEmpty ? ' $unit' : ''}'
        : '—';

    final targetStr = target != null
        ? '≥ ${target.toStringAsFixed(decimals)}${unit.isNotEmpty ? ' $unit' : ''}'
        : '—';

    Widget? badge;
    if (actual != null && target != null) {
      final achieved = actual >= target;
      final badgeColor = achieved ? AppColors.success : AppColors.error;
      badge = Container(
        padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 2),
        decoration: BoxDecoration(
          color: badgeColor.withValues(alpha: isDark ? 0.2 : 0.12),
          borderRadius: BorderRadius.circular(12),
        ),
        child: Text(
          achieved ? 'OK' : 'Low',
          style: TextStyle(
            fontSize: 11,
            fontWeight: FontWeight.w600,
            color: badgeColor,
          ),
        ),
      );
    }

    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 3),
      child: Row(
        children: [
          SizedBox(
            width: 110,
            child: Text(
              label,
              style: TextStyle(
                fontSize: 13,
                color: isDark
                    ? AppColors.darkTextSecondary
                    : AppColors.lightTextSecondary,
              ),
            ),
          ),
          Expanded(
            child: Text(
              actualStr,
              style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w500),
            ),
          ),
          Text(
            targetStr,
            style: TextStyle(
              fontSize: 12,
              color: isDark ? AppColors.darkTextHint : AppColors.lightTextHint,
            ),
          ),
          const SizedBox(width: 8),
          SizedBox(width: 42, child: badge ?? const SizedBox()),
        ],
      ),
    );
  }

  Widget _buildResultTile(
    String label,
    String value,
    bool isDark, {
    String? unit,
  }) {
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
          if (unit != null)
            Column(
              crossAxisAlignment: CrossAxisAlignment.center,
              mainAxisSize: MainAxisSize.min,
              children: [
                Text(
                  value,
                  style: const TextStyle(
                    fontSize: 15,
                    fontWeight: FontWeight.bold,
                    color: AppColors.primary,
                  ),
                  textAlign: TextAlign.center,
                ),
                Text(
                  unit,
                  style: TextStyle(
                    fontSize: 11,
                    color: isDark
                        ? AppColors.darkTextSecondary
                        : AppColors.lightTextSecondary,
                  ),
                ),
              ],
            )
          else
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
