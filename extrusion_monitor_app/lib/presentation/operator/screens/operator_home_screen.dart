import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../core/constants/app_colors.dart';
import '../../../data/models/user_model.dart';
import '../../../data/models/machine_model.dart';
import '../../../data/models/product_model.dart';
import '../../../providers/auth_provider.dart';
import '../../../providers/theme_provider.dart';
import '../../../providers/machine_provider.dart';
import '../../../providers/product_provider.dart';
import '../../../providers/operator_provider.dart';
import '../../../providers/log_form_provider.dart';
import '../../../providers/calculation_provider.dart';
import '../../../providers/connectivity_provider.dart';
import '../../../providers/iot_provider.dart';
import '../../shared/widgets/capacity_indicator.dart';
import '../../shared/widgets/iot_badge.dart';
import '../../shared/widgets/loading_overlay.dart';
import '../../shared/widgets/offline_badge.dart';

/// Halaman utama untuk Operator menginput data log produksi.
class OperatorHomeScreen extends ConsumerStatefulWidget {
  const OperatorHomeScreen({super.key});

  @override
  ConsumerState<OperatorHomeScreen> createState() => _OperatorHomeScreenState();
}

class _OperatorHomeScreenState extends ConsumerState<OperatorHomeScreen> {
  // Controller untuk input teks agar sinkron saat reset form
  final _rpmController = TextEditingController();
  final _lineSpeedController = TextEditingController();
  final _blowerController = TextEditingController();
  final _stabilizerController = TextEditingController();
  final _offNoteController = TextEditingController();

  // Menyimpan controller heater dinamis secara instansiasi malas (lazy)
  final Map<int, TextEditingController> _heaterControllers = {};

  // Timer auto-refresh IoT — aktif saat mesin mode IoT dipilih
  Timer? _iotRefreshTimer;

  @override
  void dispose() {
    _rpmController.dispose();
    _lineSpeedController.dispose();
    _blowerController.dispose();
    _stabilizerController.dispose();
    _offNoteController.dispose();
    for (var controller in _heaterControllers.values) {
      controller.dispose();
    }
    // Hentikan timer IoT saat widget di-dispose
    _iotRefreshTimer?.cancel();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final user = ref.watch(currentUserProvider);
    final formState = ref.watch(logFormProvider);
    final calcResult = ref.watch(calculationProvider);
    final offlineCount = ref.watch(offlineQueueCountProvider);
    final isDark = ref.watch(themeProvider) == ThemeMode.dark;

    // Mendengarkan perubahan state form untuk notifikasi sukses, error, atau reset
    ref.listen<LogFormState>(logFormProvider, (prev, next) {
      if (next.isSuccess && !(prev?.isSuccess ?? false)) {
        // Reset controller lokal setelah data berhasil dikirim
        _rpmController.clear();
        _lineSpeedController.clear();
        _blowerController.clear();
        _stabilizerController.clear();
        _offNoteController.clear();
        for (var c in _heaterControllers.values) {
          c.clear();
        }

        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(
            content: Text('Data saved successfully'),
            backgroundColor: AppColors.success,
          ),
        );
      }

      if (next.submitError != null && next.submitError != prev?.submitError) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(next.submitError!),
            backgroundColor: AppColors.error,
          ),
        );
      }

      // Reset parameter lokal jika memilih mesin yang berbeda
      if (next.selectedMachine?.id != prev?.selectedMachine?.id) {
        _rpmController.clear();
        _lineSpeedController.clear();
        _blowerController.clear();
        _stabilizerController.clear();
        for (var c in _heaterControllers.values) {
          c.dispose();
        }
        _heaterControllers.clear();

        // Mulai/hentikan timer IoT berdasarkan mode mesin
        _iotRefreshTimer?.cancel();
        _iotRefreshTimer = null;
        if (next.isIotMode && next.selectedMachine != null) {
          final machineId = next.selectedMachine!.id;
          // Refresh awal segera saat mesin dipilih
          WidgetsBinding.instance.addPostFrameCallback((_) {
            ref.read(iotSensorProvider(machineId).notifier).refresh();
          });
          // Auto-refresh setiap 30 detik untuk mesin IoT
          _iotRefreshTimer = Timer.periodic(const Duration(seconds: 30), (_) {
            ref.read(iotSensorProvider(machineId).notifier).refresh();
          });
        }
      }
    });

    // Dengarkan perubahan data IoT untuk auto-fill form
    final selectedMachine = formState.selectedMachine;
    if (selectedMachine != null && formState.isIotMode) {
      ref.listen(iotSensorProvider(selectedMachine.id), (prev, next) {
        next.whenData((iot) {
          if (iot == null) return;
          // Terapkan data IoT ke state form
          ref.read(logFormProvider.notifier).applyIotData(iot);

          // Sinkronkan controller teks RPM dan Line Speed
          if (iot.rpm != null) {
            _rpmController.text = iot.rpm!.toStringAsFixed(2);
          }
          if (iot.lineSpeed != null) {
            _lineSpeedController.text = iot.lineSpeed!.toStringAsFixed(2);
          }

          // Sinkronkan controller heater berdasarkan nama zona
          for (final heaterReading in iot.heaterData) {
            // Cari controller heater yang cocok berdasarkan nama zona
            final heatersAsync = ref.read(activeHeatersProvider(selectedMachine.id));
            heatersAsync.whenData((heaters) {
              for (final config in heaters) {
                if (config.zoneName == heaterReading.zone) {
                  final ctrl = _heaterControllers[config.id];
                  ctrl?.text = heaterReading.temp.toStringAsFixed(1);
                  break;
                }
              }
            });
          }
        });
      });
    }

    return Scaffold(
      backgroundColor: isDark ? AppColors.darkBackground : AppColors.lightBackground,
      // Bottom navigation bar untuk navigasi operator
      bottomNavigationBar: BottomNavigationBar(
        currentIndex: 0, // Tab Home selalu aktif di halaman ini
        selectedItemColor: AppColors.primary,
        unselectedItemColor:
            isDark ? AppColors.darkTextSecondary : AppColors.lightTextSecondary,
        backgroundColor:
            isDark ? AppColors.darkSurface : AppColors.lightSurface,
        type: BottomNavigationBarType.fixed,
        onTap: (index) {
          if (index == 1) {
            // Navigasi ke halaman profil operator
            context.push('/operator/profile');
          }
        },
        items: const [
          BottomNavigationBarItem(
            icon: Icon(Icons.home_outlined),
            activeIcon: Icon(Icons.home),
            label: 'Home',
          ),
          BottomNavigationBarItem(
            icon: Icon(Icons.person_outline),
            activeIcon: Icon(Icons.person),
            label: 'My profile',
          ),
        ],
      ),
      body: LoadingOverlay(
        isLoading: formState.isSubmitting,
        loadingMessage: 'Saving...',
        child: GestureDetector(
          onTap: () => FocusScope.of(context).unfocus(),
          child: SingleChildScrollView(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                _buildHeader(context, user, isDark),
                Padding(
                  padding: const EdgeInsets.all(16.0),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.stretch,
                    children: [
                      // Badge informasi antrean offline
                      if (offlineCount > 0) ...[
                        OfflineBadge(pendingCount: offlineCount),
                        const SizedBox(height: 16),
                      ],

                      // Form Bagian 1: Machine Setup
                      _buildMachineSetupCard(context, formState, isDark),
                      const SizedBox(height: 16),

                      // Jika mesin belum dikonfigurasi, hentikan render sisa form
                      if (formState.selectedMachine != null &&
                          !formState.selectedMachine!.isConfigured) ...[
                        _buildWarningBox('This machine has not been configured yet. Contact admin.'),
                      ] else if (formState.selectedMachine != null) ...[
                        // Form Bagian 2: Status Mesin
                        _buildStatusCard(formState, isDark),
                        const SizedBox(height: 16),

                        // Render sisa parameter input jika mesin Running (status = true)
                        if (formState.machineStatus) ...[
                          // Form Bagian 3: Spesifikasi Produk
                          _buildProductCard(context, formState, isDark),
                          const SizedBox(height: 16),

                          // Form Bagian 4: Parameter Mesin
                          _buildParametersCard(formState, calcResult, isDark),
                          const SizedBox(height: 16),

                          // Form Bagian 5: Zona Heater
                          _buildHeatersCard(formState, isDark),
                          const SizedBox(height: 16),

                          // Hasil Kalkulasi
                          _buildResultsCard(calcResult, isDark),
                          const SizedBox(height: 24),
                        ] else ...[
                          // Untuk status Stopped, tampilkan langsung hasil kosong/downtime
                          const SizedBox(height: 8),
                        ],

                        // Tombol submit log
                        _buildSubmitButton(formState),
                      ],
                    ],
                  ),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }

  // ─── Header dengan Gradient ────────────────────────────────────────────────

  Widget _buildHeader(BuildContext context, UserModel? user, bool isDark) {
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
        bottom: 24,
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              const Text(
                'Extrusion Monitor',
                style: TextStyle(
                  color: Colors.white,
                  fontSize: 22,
                  fontWeight: FontWeight.bold,
                  letterSpacing: 0.5,
                ),
              ),
              Row(
                children: [
                  IconButton(
                    icon: Icon(
                      isDark ? Icons.light_mode_outlined : Icons.dark_mode_outlined,
                      color: Colors.white,
                    ),
                    tooltip: 'Toggle theme',
                    onPressed: () => ref.read(themeProvider.notifier).toggle(),
                  ),
                  IconButton(
                    icon: const Icon(Icons.logout, color: Colors.white),
                    tooltip: 'Sign out',
                    onPressed: () => ref.read(authProvider.notifier).logout(),
                  ),
                ],
              ),
            ],
          ),
          const SizedBox(height: 16),
          if (user != null) ...[
            Text(
              'Welcome, ${user.name}',
              style: const TextStyle(
                color: Colors.white,
                fontSize: 18,
                fontWeight: FontWeight.w600,
              ),
            ),
            const SizedBox(height: 4),
            Text(
              user.operatorNumber != null
                  ? 'Operator ID: ${user.operatorNumber}'
                  : 'Role: ${user.role}',
              style: TextStyle(
                color: Colors.white.withValues(alpha: 0.8),
                fontSize: 13,
              ),
            ),
          ],
        ],
      ),
    );
  }

  // ─── Machine Setup Card ────────────────────────────────────────────────────

  Widget _buildMachineSetupCard(BuildContext context, LogFormState formState, bool isDark) {
    final operatorsVal = ref.watch(operatorListProvider);
    final machinesVal = ref.watch(machineListProvider);

    return Card(
      elevation: 0,
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(16),
        side: BorderSide(color: isDark ? AppColors.darkBorder : AppColors.lightBorder),
      ),
      color: isDark ? AppColors.darkSurface : AppColors.lightSurface,
      child: Padding(
        padding: const EdgeInsets.all(16.0),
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

            // Dropdown Operator
            operatorsVal.when(
              data: (list) => DropdownButtonFormField<UserModel>(
                initialValue: formState.selectedOperator,
                decoration: const InputDecoration(
                  labelText: 'Operator',
                  hintText: 'Select operator',
                  border: OutlineInputBorder(),
                  contentPadding: EdgeInsets.symmetric(horizontal: 12, vertical: 12),
                ),
                items: list.map((op) {
                  return DropdownMenuItem<UserModel>(
                    value: op,
                    child: Text(op.name),
                  );
                }).toList(),
                onChanged: (val) => ref.read(logFormProvider.notifier).setOperator(val),
              ),
              loading: () => const Center(child: CircularProgressIndicator()),
              error: (err, st) => Text('Error loading operators: $err'),
            ),
            const SizedBox(height: 16),

            // Dropdown Shift
            DropdownButtonFormField<int>(
              initialValue: formState.selectedShift,
              decoration: const InputDecoration(
                labelText: 'Shift',
                hintText: 'Select shift',
                border: OutlineInputBorder(),
                contentPadding: EdgeInsets.symmetric(horizontal: 12, vertical: 12),
              ),
              items: const [
                DropdownMenuItem<int>(
                  value: 1,
                  child: Text('Morning shift'),
                ),
                DropdownMenuItem<int>(
                  value: 2,
                  child: Text('Night shift'),
                ),
              ],
              onChanged: (val) => ref.read(logFormProvider.notifier).setShift(val),
            ),
            const SizedBox(height: 16),

            // Dropdown Mesin
            machinesVal.when(
              data: (list) => DropdownButtonFormField<MachineModel>(
                initialValue: formState.selectedMachine,
                decoration: const InputDecoration(
                  labelText: 'Machine',
                  hintText: 'Select machine',
                  border: OutlineInputBorder(),
                  contentPadding: EdgeInsets.symmetric(horizontal: 12, vertical: 12),
                ),
                items: list.map((m) {
                  return DropdownMenuItem<MachineModel>(
                    value: m,
                    child: Text(m.machineNumber),
                  );
                }).toList(),
                onChanged: (val) => ref.read(logFormProvider.notifier).setMachine(val),
              ),
              loading: () => const Center(child: CircularProgressIndicator()),
              error: (err, st) => Text('Error loading machines: $err'),
            ),
          ],
        ),
      ),
    );
  }

  // ─── Status Mesin Card ─────────────────────────────────────────────────────

  Widget _buildStatusCard(LogFormState formState, bool isDark) {
    return Card(
      elevation: 0,
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(16),
        side: BorderSide(color: isDark ? AppColors.darkBorder : AppColors.lightBorder),
      ),
      color: isDark ? AppColors.darkSurface : AppColors.lightSurface,
      child: Padding(
        padding: const EdgeInsets.all(16.0),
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
                Expanded(
                  child: GestureDetector(
                    onTap: () => ref.read(logFormProvider.notifier).setMachineStatus(true),
                    child: Container(
                      padding: const EdgeInsets.symmetric(vertical: 12),
                      decoration: BoxDecoration(
                        color: formState.machineStatus
                            ? AppColors.success.withValues(alpha: 0.15)
                            : Colors.transparent,
                        border: Border.all(
                          color: formState.machineStatus
                              ? AppColors.success
                              : (isDark ? AppColors.darkBorder : AppColors.lightBorder),
                          width: 2,
                        ),
                        borderRadius: BorderRadius.circular(8),
                      ),
                      child: Center(
                        child: Text(
                          'Running',
                          style: TextStyle(
                            color: formState.machineStatus
                                ? AppColors.success
                                : (isDark ? AppColors.darkTextSecondary : AppColors.lightTextSecondary),
                            fontWeight: FontWeight.bold,
                          ),
                        ),
                      ),
                    ),
                  ),
                ),
                const SizedBox(width: 12),
                Expanded(
                  child: GestureDetector(
                    onTap: () => ref.read(logFormProvider.notifier).setMachineStatus(false),
                    child: Container(
                      padding: const EdgeInsets.symmetric(vertical: 12),
                      decoration: BoxDecoration(
                        color: !formState.machineStatus
                            ? AppColors.error.withValues(alpha: 0.15)
                            : Colors.transparent,
                        border: Border.all(
                          color: !formState.machineStatus
                              ? AppColors.error
                              : (isDark ? AppColors.darkBorder : AppColors.lightBorder),
                          width: 2,
                        ),
                        borderRadius: BorderRadius.circular(8),
                      ),
                      child: Center(
                        child: Text(
                          'Stopped',
                          style: TextStyle(
                            color: !formState.machineStatus
                                ? AppColors.error
                                : (isDark ? AppColors.darkTextSecondary : AppColors.lightTextSecondary),
                            fontWeight: FontWeight.bold,
                          ),
                        ),
                      ),
                    ),
                  ),
                ),
              ],
            ),

            // Bidang Catatan Downtime (wajib jika Stopped)
            if (!formState.machineStatus) ...[
              const SizedBox(height: 16),
              TextFormField(
                controller: _offNoteController,
                maxLines: 3,
                decoration: const InputDecoration(
                  labelText: 'Downtime reason',
                  hintText: 'Describe why the machine is stopped',
                  border: OutlineInputBorder(),
                  alignLabelWithHint: true,
                ),
                onChanged: (text) => ref.read(logFormProvider.notifier).setOffNote(text),
              ),
            ],
          ],
        ),
      ),
    );
  }

  // ─── Product Card ──────────────────────────────────────────────────────────

  Widget _buildProductCard(BuildContext context, LogFormState formState, bool isDark) {
    final productsVal = ref.watch(productListProvider);

    return Card(
      elevation: 0,
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(16),
        side: BorderSide(color: isDark ? AppColors.darkBorder : AppColors.lightBorder),
      ),
      color: isDark ? AppColors.darkSurface : AppColors.lightSurface,
      child: Padding(
        padding: const EdgeInsets.all(16.0),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            const Row(
              children: [
                Icon(Icons.inventory_2_outlined, color: AppColors.primary, size: 20),
                SizedBox(width: 8),
                Text(
                  'Product',
                  style: TextStyle(fontSize: 16, fontWeight: FontWeight.bold),
                ),
              ],
            ),
            const SizedBox(height: 16),

            // Dropdown Produk
            productsVal.when(
              data: (list) => DropdownButtonFormField<ProductModel>(
                initialValue: formState.selectedProduct,
                decoration: const InputDecoration(
                  labelText: 'Item name',
                  hintText: 'Select product',
                  border: OutlineInputBorder(),
                  contentPadding: EdgeInsets.symmetric(horizontal: 12, vertical: 12),
                ),
                items: list.map((p) {
                  return DropdownMenuItem<ProductModel>(
                    value: p,
                    child: Text(p.itemName),
                  );
                }).toList(),
                onChanged: (val) => ref.read(logFormProvider.notifier).setProduct(val),
              ),
              loading: () => const Center(child: CircularProgressIndicator()),
              error: (err, st) => Text('Error loading products: $err'),
            ),

            // Tampilkan Spesifikasi Produk secara detail jika terpilih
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
              color: isDark ? AppColors.darkTextSecondary : AppColors.lightTextSecondary,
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

  // ─── Parameters Card ───────────────────────────────────────────────────────

  Widget _buildParametersCard(LogFormState formState, CalculationResult calc, bool isDark) {
    return Card(
      elevation: 0,
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(16),
        side: BorderSide(color: isDark ? AppColors.darkBorder : AppColors.lightBorder),
      ),
      color: isDark ? AppColors.darkSurface : AppColors.lightSurface,
      child: Padding(
        padding: const EdgeInsets.all(16.0),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                const Row(
                  children: [
                    Icon(Icons.tune_outlined, color: AppColors.primary, size: 20),
                    SizedBox(width: 8),
                    Text(
                      'Machine Parameters',
                      style: TextStyle(fontSize: 16, fontWeight: FontWeight.bold),
                    ),
                  ],
                ),
                if (formState.isIotMode) const IotBadge(),
              ],
            ),
            const SizedBox(height: 16),

            // Input RPM
            TextFormField(
              controller: _rpmController,
              enabled: !formState.isIotMode,
              keyboardType: const TextInputType.numberWithOptions(decimal: true),
              decoration: InputDecoration(
                labelText: 'RPM',
                hintText: 'Enter RPM value',
                border: const OutlineInputBorder(),
                helperText: formState.isIotMode ? 'Auto-filled by IoT sensor' : null,
              ),
              onChanged: (text) =>
                  ref.read(logFormProvider.notifier).setRpm(double.tryParse(text)),
            ),
            const SizedBox(height: 8),
            CapacityIndicator(
              percentage: calc.rpmPct,
              label: 'RPM capacity',
            ),
            const SizedBox(height: 16),

            // Input Line Speed
            TextFormField(
              controller: _lineSpeedController,
              enabled: !formState.isIotMode,
              keyboardType: const TextInputType.numberWithOptions(decimal: true),
              decoration: InputDecoration(
                labelText: 'Line speed (m/min)',
                hintText: 'Enter line speed',
                border: const OutlineInputBorder(),
                helperText: formState.isIotMode ? 'Auto-filled by IoT sensor' : null,
              ),
              onChanged: (text) =>
                  ref.read(logFormProvider.notifier).setLineSpeed(double.tryParse(text)),
            ),
            const SizedBox(height: 8),
            CapacityIndicator(
              percentage: calc.speedPct,
              label: 'Speed capacity',
            ),
            const SizedBox(height: 16),

            // Input Blower Hz (Selalu aktif / diisi manual)
            TextFormField(
              controller: _blowerController,
              keyboardType: const TextInputType.numberWithOptions(decimal: true),
              decoration: const InputDecoration(
                labelText: 'Blower (Hz)',
                hintText: 'Enter blower frequency',
                border: OutlineInputBorder(),
              ),
              onChanged: (text) =>
                  ref.read(logFormProvider.notifier).setBlowerHz(double.tryParse(text)),
            ),
            const SizedBox(height: 8),
            CapacityIndicator(
              percentage: calc.blowerPct,
              label: 'Blower capacity',
            ),
            const SizedBox(height: 16),

            // Input Stabilizer Size
            TextFormField(
              controller: _stabilizerController,
              keyboardType: const TextInputType.numberWithOptions(decimal: true),
              decoration: const InputDecoration(
                labelText: 'Stabilizer size (mm)',
                hintText: 'Leave empty to use die head default',
                border: OutlineInputBorder(),
              ),
              onChanged: (text) =>
                  ref.read(logFormProvider.notifier).setStabilizerSize(double.tryParse(text)),
            ),
          ],
        ),
      ),
    );
  }

  // ─── Heaters Card ──────────────────────────────────────────────────────────

  Widget _buildHeatersCard(LogFormState formState, bool isDark) {
    if (formState.selectedMachine == null) return const SizedBox.shrink();

    final heatersVal = ref.watch(activeHeatersProvider(formState.selectedMachine!.id));

    return Card(
      elevation: 0,
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(16),
        side: BorderSide(color: isDark ? AppColors.darkBorder : AppColors.lightBorder),
      ),
      color: isDark ? AppColors.darkSurface : AppColors.lightSurface,
      child: Padding(
        padding: const EdgeInsets.all(16.0),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                const Row(
                  children: [
                    Icon(Icons.thermostat_outlined, color: AppColors.primary, size: 20),
                    SizedBox(width: 8),
                    Text(
                      'Heater Zones',
                      style: TextStyle(fontSize: 16, fontWeight: FontWeight.bold),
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
                    padding: EdgeInsets.symmetric(vertical: 8.0),
                    child: Text('No active heater zones configured for this machine.'),
                  );
                }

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
                      enabled: !formState.isIotMode,
                      keyboardType: const TextInputType.numberWithOptions(decimal: true),
                      decoration: InputDecoration(
                        labelText: h.zoneName,
                        hintText: 'Temp (°C)',
                        border: const OutlineInputBorder(),
                        contentPadding: const EdgeInsets.symmetric(horizontal: 10, vertical: 8),
                        helperText: formState.isIotMode ? 'Auto' : null,
                      ),
                      onChanged: (text) {
                        final val = double.tryParse(text);
                        if (val != null) {
                          ref.read(logFormProvider.notifier).setHeaterValue(h.id, val);
                        }
                      },
                    );
                  },
                );
              },
              loading: () => const Center(
                child: Padding(
                  padding: EdgeInsets.symmetric(vertical: 16.0),
                  child: CircularProgressIndicator(),
                ),
              ),
              error: (err, st) => Text('Error loading heaters: $err'),
            ),
          ],
        ),
      ),
    );
  }

  // ─── Results Card ──────────────────────────────────────────────────────────

  Widget _buildResultsCard(CalculationResult calc, bool isDark) {
    return Card(
      elevation: 0,
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(16),
        side: BorderSide(color: isDark ? AppColors.darkBorder : AppColors.lightBorder),
      ),
      color: isDark ? AppColors.darkSurface : AppColors.lightSurface,
      child: Padding(
        padding: const EdgeInsets.all(16.0),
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
                    calc.outputKgHr != null ? '${calc.outputKgHr} Kg/Hr' : '—',
                    isDark,
                  ),
                ),
                const SizedBox(width: 8),
                Expanded(
                  child: _buildResultTile(
                    'Yield',
                    calc.yieldValue != null ? '${calc.yieldValue}' : '—',
                    isDark,
                  ),
                ),
                const SizedBox(width: 8),
                Expanded(
                  child: _buildResultTile(
                    'BUR',
                    calc.burValue != null ? '${calc.burValue}' : '—',
                    isDark,
                  ),
                ),
              ],
            ),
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
        border: Border.all(color: isDark ? AppColors.darkBorder : AppColors.lightBorder),
      ),
      child: Column(
        children: [
          Text(
            label,
            style: TextStyle(
              fontSize: 11,
              fontWeight: FontWeight.w500,
              color: isDark ? AppColors.darkTextSecondary : AppColors.lightTextSecondary,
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

  // ─── Submit Button ─────────────────────────────────────────────────────────

  Widget _buildSubmitButton(LogFormState formState) {
    return SizedBox(
      width: double.infinity,
      height: 56, // Large size per app_sizes (h=56)
      child: ElevatedButton(
        style: ElevatedButton.styleFrom(
          backgroundColor: AppColors.primary,
          foregroundColor: Colors.white,
          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(8)),
          disabledBackgroundColor: AppColors.primary.withValues(alpha: 0.6),
        ),
        onPressed: formState.isSubmitting ? null : () => ref.read(logFormProvider.notifier).submit(),
        child: Text(
          formState.isSubmitting ? 'Saving...' : 'Save data',
          style: const TextStyle(fontSize: 16, fontWeight: FontWeight.bold),
        ),
      ),
    );
  }

  // ─── Warning / Alert Box ───────────────────────────────────────────────────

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
