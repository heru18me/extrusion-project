import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../core/constants/app_colors.dart';
import '../../../data/models/user_model.dart';
import '../../../data/models/machine_model.dart';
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

  // Timer auto-refresh IoT — aktif saat mesin mode IoT dipilih.
  // TIDAK dihentikan saat mode view/edit/new — tetap berjalan di background.
  Timer? _iotRefreshTimer;

  // ── Sprint 9: saved banner state ─────────────────────────────────────────
  bool _showSavedBanner = false;
  Timer? _bannerTimer;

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
    // Hentikan timer banner
    _bannerTimer?.cancel();
    super.dispose();
  }

  // ── Sinkronisasi controller teks dengan nilai form (untuk View→Edit) ──────

  /// Memperbarui semua controller teks agar mencerminkan nilai [formState].
  /// Dipanggil saat beralih ke Edit mode agar field menampilkan nilai tersimpan.
  void _syncControllersFromState(LogFormState formState) {
    _rpmController.text =
        formState.rpm != null ? formState.rpm!.toStringAsFixed(2) : '';
    _lineSpeedController.text =
        formState.lineSpeed != null ? formState.lineSpeed!.toStringAsFixed(2) : '';
    _blowerController.text =
        formState.blowerHz != null ? formState.blowerHz!.toStringAsFixed(2) : '';
    _stabilizerController.text =
        formState.stabilizerSize != null
            ? formState.stabilizerSize!.toStringAsFixed(2)
            : '';
    _offNoteController.text = formState.offNote;

    // Sinkronkan semua controller heater dari map heaterValues.
    // _heaterControllers keyed by heater_config_id, sama dengan heaterValues.
    for (final entry in _heaterControllers.entries) {
      final temp = formState.heaterValues[entry.key];
      entry.value.text = temp != null ? temp.toStringAsFixed(1) : '';
    }
  }

  @override
  Widget build(BuildContext context) {
    final user = ref.watch(currentUserProvider);
    debugPrint('USER POSITION: ${user?.position}');
    debugPrint('USER NAME: ${user?.name}');
    debugPrint('USER DEPT: ${user?.department}');
    final formState = ref.watch(logFormProvider);
    final calcResult = ref.watch(calculationProvider);
    final offlineCount = ref.watch(offlineQueueCountProvider);
    final isDark = ref.watch(themeProvider) == ThemeMode.dark;

    // ── Listener utama: perubahan state form ──────────────────────────────
    ref.listen<LogFormState>(logFormProvider, (prev, next) {
      // ── Keberhasilan save ──
      if (next.isSuccess && !(prev?.isSuccess ?? false)) {
        // Tampilkan saved banner selama 5 detik; view mode diatur oleh provider
        _bannerTimer?.cancel();
        setState(() => _showSavedBanner = true);
        _bannerTimer = Timer(const Duration(seconds: 5), () {
          if (mounted) setState(() => _showSavedBanner = false);
        });

        // Reset hanya notifikasi snackbar lama (tidak reset controller —
        // nilai dipertahankan untuk view mode)
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(
            content: Text('Data saved successfully'),
            backgroundColor: AppColors.success,
            duration: Duration(seconds: 2),
          ),
        );
      }

      // ── Error submit ──
      if (next.submitError != null && next.submitError != prev?.submitError) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(next.submitError!),
            backgroundColor: AppColors.error,
          ),
        );
      }

      // ── Pergantian mesin ──
      if (next.selectedMachine?.id != prev?.selectedMachine?.id) {
        _rpmController.clear();
        _lineSpeedController.clear();
        _blowerController.clear();
        _stabilizerController.clear();
        for (var c in _heaterControllers.values) {
          c.dispose();
        }
        _heaterControllers.clear();

        // ── IoT timer: mulai/hentikan HANYA saat mesin berubah ──
        // Timer ini terus berjalan terlepas dari mode view/edit/new entry.
        _iotRefreshTimer?.cancel();
        _iotRefreshTimer = null;
        if (next.isIotMode && next.selectedMachine != null) {
          final machineId = next.selectedMachine!.id;
          // Refresh awal segera saat mesin dipilih
          WidgetsBinding.instance.addPostFrameCallback((_) {
            ref.read(iotSensorProvider(machineId).notifier).refresh();
          });
          // Auto-refresh setiap 30 detik — terus berjalan di semua mode
          _iotRefreshTimer = Timer.periodic(const Duration(seconds: 30), (_) {
            ref.read(iotSensorProvider(machineId).notifier).refresh();
          });
        }
      }

      // ── Transisi ke Edit mode: sinkronkan controller teks ──
      if ((prev?.isViewMode ?? false) && !next.isViewMode && !next.isSuccess) {
        // Beralih dari view → edit: isi controller dari state tersimpan
        _syncControllersFromState(next);
      }

      // ── New Entry: bersihkan controller teks (snapshot dipertahankan untuk Cancel)
      // Tidak ada deteksi via listener — controller dibersihkan langsung di onPressed.
    });

    // ── Listener data IoT: auto-fill form ─────────────────────────────────
    final selectedMachine = formState.selectedMachine;
    if (selectedMachine != null && formState.isIotMode) {
      ref.listen(iotSensorProvider(selectedMachine.id), (prev, next) {
        next.whenData((iot) {
          if (iot == null) return;

          // Dalam View Mode: IoT refresh berjalan di background tapi
          // TIDAK diterapkan ke form (form dilindungi dari perubahan)
          if (formState.isViewMode) return;

          // Terapkan data IoT ke state form (Edit / New Entry mode)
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
        currentIndex: 0, // Tab My Profile selalu aktif secara default saat di home
        selectedItemColor: AppColors.primary,
        unselectedItemColor:
            isDark ? AppColors.darkTextSecondary : AppColors.lightTextSecondary,
        backgroundColor:
            isDark ? AppColors.darkSurface : AppColors.lightSurface,
        type: BottomNavigationBarType.fixed,
        onTap: (index) async {
          if (index == 0) {
            context.push('/operator/profile');
          } else if (index == 1) {
            context.push('/about');
          } else if (index == 2) {
            await ref.read(authProvider.notifier).logout();
            if (context.mounted) context.go('/');
          }
        },
        items: const [
          BottomNavigationBarItem(
            icon: Icon(Icons.person_outline),
            activeIcon: Icon(Icons.person),
            label: 'My profile',
          ),
          BottomNavigationBarItem(
            icon: Icon(Icons.info_outline),
            activeIcon: Icon(Icons.info),
            label: 'About',
          ),
          BottomNavigationBarItem(
            icon: Icon(Icons.logout),
            activeIcon: Icon(Icons.logout),
            label: 'Sign out',
          ),
        ],
      ),
      body: LoadingOverlay(
        isLoading: formState.isSubmitting,
        loadingMessage: 'Saving...',
        child: GestureDetector(
          // Jika dalam View Mode, abaikan tap (tidak unfocus — form terkunci)
          onTap: formState.isViewMode
              ? null
              : () => FocusScope.of(context).unfocus(),
          child: SingleChildScrollView(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                _buildHeader(context, user, isDark),

                // ── Saved banner — muncul tepat di bawah header ──
                if (_showSavedBanner && formState.lastSavedAt != null)
                  _buildSavedBanner(formState, isDark),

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

                          // Form Bagian 5: Zona Heater
                          _buildHeatersCard(formState, isDark),
                          const SizedBox(height: 16),

                          // Form Bagian 4: Parameter Mesin
                          _buildParametersCard(formState, calcResult, isDark),
                          const SizedBox(height: 16),

                          // Hasil Kalkulasi
                          _buildResultsCard(calcResult, formState, isDark),
                          const SizedBox(height: 24),
                        ] else ...[
                          // Untuk status Stopped, tampilkan langsung hasil kosong/downtime
                          const SizedBox(height: 8),
                        ],

                        // ── Tombol bawah: kontekstual berdasarkan mode ──
                        if (formState.isViewMode)
                          _buildViewModeActions(formState, isDark)
                        else
                          _buildActionButtons(formState),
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
          begin: Alignment.topLeft,
          end: Alignment.bottomRight,
          colors: isDark
              ? [const Color(0xFF0D47A1), const Color(0xFF1565C0), const Color(0xFF1976D2)]
              : [const Color(0xFF1565C0), const Color(0xFF1E88E5), const Color(0xFF42A5F5)],
          stops: const [0.0, 0.6, 1.0],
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
                'ExtruVision',
                style: TextStyle(
                  color: Colors.white,
                  fontSize: 22,
                  fontWeight: FontWeight.bold,
                  letterSpacing: 0.5,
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
              user.operatorNumber.isNotEmpty
                  ? user.operatorNumber
                  : 'Role: ${user.role}',
              style: TextStyle(
                color: Colors.white.withValues(alpha: 0.8),
                fontSize: 13,
              ),
            ),
            const SizedBox(height: 2),
            Text(
              user.position,
              style: const TextStyle(
                color: Colors.white70,
                fontSize: 15,
                fontWeight: FontWeight.w500,
                letterSpacing: 0.3,
              ),
            ),
          ],
        ],
      ),
    );
  }

  // ─── Saved Banner ──────────────────────────────────────────────────────────

  /// Banner hijau yang muncul di bawah header setelah save berhasil.
  /// Auto-hide setelah 5 detik, tetapi View Mode tetap aktif.
  Widget _buildSavedBanner(LogFormState formState, bool isDark) {
    final at = formState.lastSavedAt!;
    final timeStr =
        '${at.hour.toString().padLeft(2, '0')}:${at.minute.toString().padLeft(2, '0')}';
    final machine = formState.selectedMachine?.machineNumber ?? '';
    final shift = formState.selectedShift == 1 ? 'Morning shift' : 'Night shift';

    return AnimatedContainer(
      duration: const Duration(milliseconds: 300),
      width: double.infinity,
      color: AppColors.success,
      padding: const EdgeInsets.symmetric(horizontal: 20, vertical: 10),
      child: Row(
        children: [
          const Icon(Icons.check_circle_outline, color: Colors.white, size: 18),
          const SizedBox(width: 8),
          Expanded(
            child: Text(
              'Saved at $timeStr — $machine $shift',
              style: const TextStyle(
                color: Colors.white,
                fontSize: 13,
                fontWeight: FontWeight.w600,
              ),
            ),
          ),
          GestureDetector(
            onTap: () => setState(() => _showSavedBanner = false),
            child: const Icon(Icons.close, color: Colors.white, size: 18),
          ),
        ],
      ),
    );
  }

  // ─── View Mode Action Buttons ──────────────────────────────────────────────

  /// Dua tombol yang muncul di bawah form saat View Mode aktif:
  /// [✏️ Edit] (outlined) dan [+ New Entry] (primary).
  Widget _buildViewModeActions(LogFormState formState, bool isDark) {
    return Row(
      children: [
        // Tombol Edit — outlined
        Expanded(
          child: SizedBox(
            height: 48,
            child: OutlinedButton.icon(
              icon: const Icon(Icons.edit_outlined, size: 18),
              label: const Text(
                'Edit',
                style: TextStyle(fontSize: 15, fontWeight: FontWeight.w600),
              ),
              style: OutlinedButton.styleFrom(
                foregroundColor: AppColors.primary,
                side: const BorderSide(color: AppColors.primary, width: 1.5),
                shape: RoundedRectangleBorder(
                  borderRadius: BorderRadius.circular(8),
                ),
              ),
              onPressed: () {
                ref.read(logFormProvider.notifier).enterEditMode();
                // Jika mesin IoT, re-fetch data terbaru saat masuk Edit Mode
                final machine = formState.selectedMachine;
                if (machine != null && formState.isIotMode) {
                  ref.read(iotSensorProvider(machine.id).notifier).refresh();
                }
              },
            ),
          ),
        ),
        const SizedBox(width: 12),
        // Tombol New Entry — primary
        Expanded(
          child: SizedBox(
            height: 48,
            child: ElevatedButton.icon(
              icon: const Icon(Icons.add, size: 18),
              label: const Text(
                'New entry',
                style: TextStyle(fontSize: 15, fontWeight: FontWeight.w600),
              ),
              style: ElevatedButton.styleFrom(
                backgroundColor: AppColors.primary,
                foregroundColor: Colors.white,
                shape: RoundedRectangleBorder(
                  borderRadius: BorderRadius.circular(8),
                ),
              ),
              onPressed: () {
                // Bersihkan controller sebelum startNewEntry() agar field
                // langsung tampak kosong saat entri baru dimulai
                _rpmController.clear();
                _lineSpeedController.clear();
                _blowerController.clear();
                _stabilizerController.clear();
                _offNoteController.clear();
                for (var c in _heaterControllers.values) {
                  c.clear();
                }
                // Sembunyikan banner (snapshot tetap disimpan untuk Cancel)
                _bannerTimer?.cancel();
                setState(() => _showSavedBanner = false);

                ref.read(logFormProvider.notifier).startNewEntry();
                // Jika mesin IoT, re-fetch data terbaru untuk entri baru
                final machine = formState.selectedMachine;
                if (machine != null && formState.isIotMode) {
                  WidgetsBinding.instance.addPostFrameCallback((_) {
                    ref.read(iotSensorProvider(machine.id).notifier).refresh();
                  });
                }
              },
            ),
          ),
        ),
      ],
    );
  }

  // ─── Action Buttons ────────────────────────────────────────────────────────

  /// New entry: full-width Save button.
  /// Edit mode (snapshot exists): Cancel (outlined, left) + Save data (filled, right).
  Widget _buildActionButtons(LogFormState formState) {
    final hasSnapshot = formState.lastSavedSnapshot != null;

    final saveButton = ElevatedButton(
      onPressed: formState.isSubmitting
          ? null
          : () => ref.read(logFormProvider.notifier).submit(),
      style: ElevatedButton.styleFrom(
        backgroundColor: AppColors.primary,
        foregroundColor: Colors.white,
        minimumSize: const Size(double.infinity, 56),
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
        disabledBackgroundColor: AppColors.primary.withValues(alpha: 0.6),
      ),
      child: formState.isSubmitting
          ? const SizedBox(
              width: 20,
              height: 20,
              child: CircularProgressIndicator(color: Colors.white, strokeWidth: 2),
            )
          : const Text(
              'Save data',
              style: TextStyle(fontWeight: FontWeight.w600, fontSize: 16),
            ),
    );

    if (!hasSnapshot) {
      return SizedBox(width: double.infinity, height: 56, child: saveButton);
    }

    return Row(
      children: [
        Expanded(
          child: OutlinedButton(
            onPressed: () {
              ref.read(logFormProvider.notifier).cancelEdit();
              final restored = ref.read(logFormProvider);
              _syncControllersFromState(restored);
            },
            style: OutlinedButton.styleFrom(
              side: BorderSide(color: Colors.red.shade400),
              foregroundColor: Colors.red.shade400,
              minimumSize: const Size(double.infinity, 56),
              shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
            ),
            child: const Text(
              'Cancel',
              style: TextStyle(fontWeight: FontWeight.w600, fontSize: 16),
            ),
          ),
        ),
        const SizedBox(width: 12),
        Expanded(flex: 2, child: saveButton),
      ],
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
            Row(
              children: [
                const Icon(Icons.settings_outlined, color: AppColors.primary, size: 20),
                const SizedBox(width: 8),
                const Text(
                  'Machine Setup',
                  style: TextStyle(fontSize: 16, fontWeight: FontWeight.bold),
                ),
                if (formState.isViewMode) ...[
                  const SizedBox(width: 8),
                  const Icon(Icons.lock_outline, size: 14, color: AppColors.primary),
                ],
              ],
            ),
            const SizedBox(height: 16),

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
                isViewMode: formState.isViewMode,
                isDark: isDark,
              ),
              loading: () => const Center(child: CircularProgressIndicator()),
              error: (err, st) => Text('Error loading operators: $err'),
            ),
            const SizedBox(height: 16),

            // Dropdown Shift — disabled dalam View Mode
            DropdownButtonFormField<int>(
              initialValue: formState.selectedShift,
              decoration: InputDecoration(
                labelText: 'Shift',
                hintText: 'Select shift',
                border: const OutlineInputBorder(),
                contentPadding: const EdgeInsets.symmetric(horizontal: 12, vertical: 12),
                filled: formState.isViewMode,
                fillColor: formState.isViewMode
                    ? (isDark ? AppColors.darkSurfaceVariant : Colors.grey.shade100)
                    : null,
              ),
              iconSize: formState.isViewMode ? 0 : 24,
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
              onChanged: formState.isViewMode
                  ? null
                  : (val) => ref.read(logFormProvider.notifier).setShift(val),
            ),
            const SizedBox(height: 16),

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
                isViewMode: formState.isViewMode,
                isDark: isDark,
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
            Opacity(
              opacity: formState.isViewMode ? 0.75 : 1.0,
              child: GestureDetector(
                onTap: formState.isViewMode
                    ? null
                    : () => ref
                        .read(logFormProvider.notifier)
                        .setMachineStatus(!formState.machineStatus),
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
                              blurRadius: 7,
                              spreadRadius: 2,
                            ),
                          ]
                        : [],
                  ),
                  child: Stack(
                    children: [
                      // OFF label (left side)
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
                      // ON label (right side)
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
                      // Sliding thumb with power icon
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
                                      color: const Color.fromARGB(177, 0, 255, 0).withValues(alpha: 0.5),
                                      blurRadius: 7,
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
            ),

            // Bidang Catatan Downtime (wajib jika Stopped)
            if (!formState.machineStatus) ...[
              const SizedBox(height: 8),
              SingleChildScrollView(
                scrollDirection: Axis.horizontal,
                child: Row(
                  children: [
                    const SizedBox(width: 4),
                    ...[
                      'Change mesh filter',
                      'Cleaning Mc',
                      'Cleaning the DieLips',
                      'Cleaning the AirRing',
                      'Cleaning the DieHead',
                      'Mc Under Repair',
                    ].map((remark) => Padding(
                      padding: const EdgeInsets.only(right: 8),
                      child: OutlinedButton(
                        onPressed: () {
                          final current = _offNoteController.text.trim();
                          final newText = current.isEmpty
                              ? remark
                              : '$current, $remark';
                          _offNoteController.text = newText;
                          ref.read(logFormProvider.notifier).setOffNote(newText);
                        },
                        style: OutlinedButton.styleFrom(
                          side: const BorderSide(color: AppColors.primary),
                          padding: const EdgeInsets.symmetric(
                              horizontal: 12, vertical: 6),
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
                    )),
                    const SizedBox(width: 4),
                  ],
                ),
              ),
              const SizedBox(height: 8),
              TextFormField(
                controller: _offNoteController,
                maxLines: 3,
                enabled: !formState.isViewMode,
                decoration: InputDecoration(
                  labelText: 'Downtime reason',
                  hintText: 'Describe why the machine is stopped',
                  border: const OutlineInputBorder(),
                  alignLabelWithHint: true,
                  filled: formState.isViewMode,
                  fillColor: formState.isViewMode
                      ? (isDark ? AppColors.darkSurfaceVariant : Colors.grey.shade100)
                      : null,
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

            productsVal.when(
              data: (list) => _SearchableDropdown<ProductModel>(
                label: 'Item name',
                hint: 'Select product',
                selectedText: formState.selectedProduct?.itemName,
                items: list,
                itemLabel: (p) => p.itemName,
                itemSearchKeys: (p) => [p.itemName],
                onSelected: (val) =>
                    ref.read(logFormProvider.notifier).setProduct(val),
                isViewMode: formState.isViewMode,
                isDark: isDark,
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
    // Field di-enabled jika: bukan View Mode DAN bukan IoT field
    final bool iotFieldEnabled = !formState.isViewMode && !formState.isIotMode;
    final bool manualFieldEnabled = !formState.isViewMode;

    // Warna latar IoT field saat Edit mode
    final iotFillColor = AppColors.primary.withValues(alpha: 0.07);
    // Warna latar saat View mode
    final viewFillColor = isDark ? AppColors.darkSurfaceVariant : Colors.grey.shade100;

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
            Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                const Row(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    Icon(Icons.tune_outlined, color: AppColors.primary, size: 20),
                    SizedBox(width: 8),
                    Text(
                      'Machine Parameters',
                      style: TextStyle(fontSize: 16, fontWeight: FontWeight.bold),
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

            // Input RPM — IoT: disabled, View: disabled + abu-abu
            TextFormField(
              controller: _rpmController,
              enabled: iotFieldEnabled,
              keyboardType: const TextInputType.numberWithOptions(decimal: true),
              decoration: InputDecoration(
                labelText: 'RPM',
                hintText: 'Enter RPM value',
                border: const OutlineInputBorder(),
                helperText: formState.isIotMode ? 'Auto-filled by IoT sensor' : null,
                filled: formState.isViewMode || formState.isIotMode,
                fillColor: formState.isViewMode
                    ? viewFillColor
                    : (formState.isIotMode ? iotFillColor : null),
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

            // Input Line Speed — IoT: disabled, View: disabled + abu-abu
            TextFormField(
              controller: _lineSpeedController,
              enabled: iotFieldEnabled,
              keyboardType: const TextInputType.numberWithOptions(decimal: true),
              decoration: InputDecoration(
                labelText: 'Line speed (m/min)',
                hintText: 'Enter line speed',
                border: const OutlineInputBorder(),
                helperText: formState.isIotMode ? 'Auto-filled by IoT sensor' : null,
                filled: formState.isViewMode || formState.isIotMode,
                fillColor: formState.isViewMode
                    ? viewFillColor
                    : (formState.isIotMode ? iotFillColor : null),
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

            // Input Blower Hz (Manual field — hanya View Mode yang disable)
            TextFormField(
              controller: _blowerController,
              enabled: manualFieldEnabled,
              keyboardType: const TextInputType.numberWithOptions(decimal: true),
              decoration: InputDecoration(
                labelText: 'Blower (Hz)',
                hintText: 'Enter blower frequency',
                border: const OutlineInputBorder(),
                filled: formState.isViewMode,
                fillColor: formState.isViewMode ? viewFillColor : null,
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

            // Input Stabilizer Size (Manual field)
            TextFormField(
              controller: _stabilizerController,
              enabled: manualFieldEnabled,
              keyboardType: const TextInputType.numberWithOptions(decimal: true),
              decoration: InputDecoration(
                labelText: 'Stabilizer size (mm)',
                hintText: 'Leave empty to use die head default',
                border: const OutlineInputBorder(),
                filled: formState.isViewMode,
                fillColor: formState.isViewMode ? viewFillColor : null,
              ),
              onChanged: (text) =>
                  ref.read(logFormProvider.notifier).setStabilizerSize(double.tryParse(text)),
            ),
            if (formState.selectedMachine != null &&
                formState.selectedMachine!.dieHeadSize > 0) ...[
              const SizedBox(height: 6),
              Text(
                'Default: ${formState.selectedMachine!.dieHeadSize.toInt()} mm die head'
                ' (used for BUR if stabilizer is empty)',
                style: TextStyle(
                  fontSize: 11,
                  fontStyle: FontStyle.italic,
                  color: isDark
                      ? AppColors.darkTextSecondary
                      : AppColors.lightTextSecondary,
                ),
              ),
            ],
          ],
        ),
      ),
    );
  }

  // ─── Heaters Card ──────────────────────────────────────────────────────────

  Widget _buildHeatersCard(LogFormState formState, bool isDark) {
    if (formState.selectedMachine == null) return const SizedBox.shrink();

    final heatersVal = ref.watch(activeHeatersProvider(formState.selectedMachine!.id));

    final bool heaterEnabled = !formState.isViewMode && !formState.isIotMode;
    final iotFillColor = AppColors.primary.withValues(alpha: 0.07);
    final viewFillColor = isDark ? AppColors.darkSurfaceVariant : Colors.grey.shade100;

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
                  mainAxisSize: MainAxisSize.min,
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
                      enabled: heaterEnabled,
                      keyboardType: const TextInputType.numberWithOptions(decimal: true),
                      decoration: InputDecoration(
                        labelText: h.zoneName,
                        hintText: 'Temp (°C)',
                        border: const OutlineInputBorder(),
                        contentPadding: const EdgeInsets.symmetric(horizontal: 10, vertical: 8),
                        helperText: formState.isIotMode ? 'Auto' : null,
                        filled: formState.isViewMode || formState.isIotMode,
                        fillColor: formState.isViewMode
                            ? viewFillColor
                            : (formState.isIotMode ? iotFillColor : null),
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

  Widget _buildResultsCard(CalculationResult calc, LogFormState formState, bool isDark) {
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
                    calc.outputKgHr != null ? '${calc.outputKgHr}' : '—',
                    isDark,
                    unit: 'Kg/Hr',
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
            if (hasAnyTarget) ...[
              const SizedBox(height: 8),
              const Divider(height: 1),
              const SizedBox(height: 8),
              Text(
                'Target Produksi',
                style: TextStyle(
                  fontSize: 12,
                  fontWeight: FontWeight.w600,
                  color: isDark ? AppColors.darkTextSecondary : AppColors.lightTextSecondary,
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
    // Sembunyikan baris jika actual dan target sama-sama kosong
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
                color: isDark ? AppColors.darkTextSecondary : AppColors.lightTextSecondary,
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
                    color: isDark ? AppColors.darkTextSecondary : AppColors.lightTextSecondary,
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
  State<_SearchableDropdown<T>> createState() => _SearchableDropdownState<T>();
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
            .where((item) => widget.itemSearchKeys(item)
                .any((key) => key.toLowerCase().contains(q)))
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
