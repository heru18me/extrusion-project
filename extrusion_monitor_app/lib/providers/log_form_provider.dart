import 'package:dio/dio.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:hive_flutter/hive_flutter.dart';

import '../data/models/iot_sensor_model.dart';
import '../data/models/machine_model.dart';
import '../data/models/product_model.dart';
import '../data/models/user_model.dart';
import '../data/repositories/log_repository.dart';
import '../core/utils/calculation_utils.dart';
import 'machine_provider.dart';

/// Provider untuk repositori log.
final logRepositoryProvider = Provider<LogRepository>((ref) {
  return LogRepository();
});

/// Menyimpan state form input operator.
class LogFormState {
  final MachineModel? selectedMachine;
  final UserModel? selectedOperator;
  final int? selectedShift;
  final bool machineStatus;
  final String offNote;
  final ProductModel? selectedProduct;
  final double? rpm;
  final double? lineSpeed;
  final double? blowerHz;
  final double? stabilizerSize;
  final Map<int, double> heaterValues; // {heater_config_id: temperature}
  final bool isSubmitting;
  final String? submitError;
  final bool isIotMode;
  final bool isSuccess;

  const LogFormState({
    this.selectedMachine,
    this.selectedOperator,
    this.selectedShift,
    this.machineStatus = true, // Default: Running (true)
    this.offNote = '',
    this.selectedProduct,
    this.rpm,
    this.lineSpeed,
    this.blowerHz,
    this.stabilizerSize,
    this.heaterValues = const {},
    this.isSubmitting = false,
    this.submitError,
    this.isIotMode = false,
    this.isSuccess = false,
  });

  LogFormState copyWith({
    MachineModel? Function()? selectedMachine,
    UserModel? Function()? selectedOperator,
    int? Function()? selectedShift,
    bool? machineStatus,
    String? offNote,
    ProductModel? Function()? selectedProduct,
    double? Function()? rpm,
    double? Function()? lineSpeed,
    double? Function()? blowerHz,
    double? Function()? stabilizerSize,
    Map<int, double>? heaterValues,
    bool? isSubmitting,
    String? Function()? submitError,
    bool? isIotMode,
    bool? isSuccess,
  }) {
    return LogFormState(
      selectedMachine:
          selectedMachine != null ? selectedMachine() : this.selectedMachine,
      selectedOperator:
          selectedOperator != null ? selectedOperator() : this.selectedOperator,
      selectedShift:
          selectedShift != null ? selectedShift() : this.selectedShift,
      machineStatus: machineStatus ?? this.machineStatus,
      offNote: offNote ?? this.offNote,
      selectedProduct:
          selectedProduct != null ? selectedProduct() : this.selectedProduct,
      rpm: rpm != null ? rpm() : this.rpm,
      lineSpeed: lineSpeed != null ? lineSpeed() : this.lineSpeed,
      blowerHz: blowerHz != null ? blowerHz() : this.blowerHz,
      stabilizerSize:
          stabilizerSize != null ? stabilizerSize() : this.stabilizerSize,
      heaterValues: heaterValues ?? this.heaterValues,
      isSubmitting: isSubmitting ?? this.isSubmitting,
      submitError: submitError != null ? submitError() : this.submitError,
      isIotMode: isIotMode ?? this.isIotMode,
      isSuccess: isSuccess ?? this.isSuccess,
    );
  }
}

/// Mengatur logika dan mutasi state form log operator.
class LogFormNotifier extends StateNotifier<LogFormState> {
  LogFormNotifier(this._ref) : super(const LogFormState());

  final Ref _ref;

  /// Memilih mesin dan mengatur mode IoT secara dinamis.
  void setMachine(MachineModel? machine) {
    if (machine == null) {
      state = state.copyWith(
        selectedMachine: () => null,
        isIotMode: false,
        rpm: () => null,
        lineSpeed: () => null,
        blowerHz: () => null,
        heaterValues: const {},
      );
      return;
    }

    state = state.copyWith(
      selectedMachine: () => machine,
      isIotMode: machine.inputMode == 'iot',
      // Reset parameter dinamis jika berganti mesin
      rpm: () => null,
      lineSpeed: () => null,
      blowerHz: () => null,
      heaterValues: const {},
    );
  }

  /// Memilih operator.
  void setOperator(UserModel? operator) {
    state = state.copyWith(selectedOperator: () => operator);
  }

  /// Memilih shift.
  void setShift(int? shift) {
    state = state.copyWith(selectedShift: () => shift);
  }

  /// Mengubah status mesin (Running/Stopped).
  void setMachineStatus(bool status) {
    state = state.copyWith(
      machineStatus: status,
      // Reset catatan downtime jika kembali Running
      offNote: status ? '' : state.offNote,
    );
  }

  /// Mengatur catatan downtime.
  void setOffNote(String note) {
    state = state.copyWith(offNote: note);
  }

  /// Memilih produk.
  void setProduct(ProductModel? product) {
    state = state.copyWith(selectedProduct: () => product);
  }

  /// Mengatur RPM (diabaikan jika dalam mode IoT).
  void setRpm(double? value) {
    if (state.isIotMode) return;
    state = state.copyWith(rpm: () => value);
  }

  /// Mengatur line speed (diabaikan jika dalam mode IoT).
  void setLineSpeed(double? value) {
    if (state.isIotMode) return;
    state = state.copyWith(lineSpeed: () => value);
  }

  /// Mengatur frekuensi blower.
  void setBlowerHz(double? value) {
    state = state.copyWith(blowerHz: () => value);
  }

  /// Mengatur ukuran stabilizer.
  void setStabilizerSize(double? value) {
    state = state.copyWith(stabilizerSize: () => value);
  }

  /// Mengatur temperatur zona heater tertentu.
  void setHeaterValue(int configId, double temp) {
    final updated = Map<int, double>.from(state.heaterValues);
    updated[configId] = temp;
    state = state.copyWith(heaterValues: updated);
  }

  /// Sinkronisasi data otomatis dari sensor IoT ke state form.
  ///
  /// Mengisi RPM, line speed dari ESP32, dan memetakan zona heater
  /// berdasarkan nama zona ke heater_config_id yang sesuai.
  void applyIotData(IotSensorModel iot) {
    // Hanya berlaku jika dalam mode IoT
    if (!state.isIotMode) return;

    // Perbarui nilai parameter utama dari ESP32
    state = state.copyWith(
      rpm: () => iot.rpm,
        lineSpeed: () => iot.lineSpeed,
    );

    // Cocokkan zona heater dari IoT dengan heater config aktif berdasarkan nama zona
    final machineId = state.selectedMachine?.id;
    if (machineId == null || iot.heaterData.isEmpty) return;

    // Baca daftar heater config aktif dari provider (synchronous)
    final heatersAsync = _ref.read(activeHeatersProvider(machineId));
    final heaters = heatersAsync.valueOrNull;
    if (heaters == null || heaters.isEmpty) return;

    // Buat map zona → temp dari data IoT
    final Map<String, double> zoneToTemp = {
      for (final h in iot.heaterData) h.zone: h.temp,
    };

    // Petakan ke heater_config_id berdasarkan nama zona
    final Map<int, double> updatedHeaters = Map.from(state.heaterValues);
    for (final config in heaters) {
      final temp = zoneToTemp[config.zoneName];
      if (temp != null) {
        updatedHeaters[config.id] = temp;
      }
    }

    state = state.copyWith(heaterValues: updatedHeaters);
  }

  /// Mengirimkan data form ke API dengan validasi lengkap.
  Future<bool> submit() async {
    state = state.copyWith(
      isSubmitting: true,
      submitError: () => null,
      isSuccess: false,
    );

    // 1. Validasi umum
    if (state.selectedMachine == null ||
        state.selectedOperator == null ||
        state.selectedShift == null) {
      state = state.copyWith(
        isSubmitting: false,
        submitError: () => 'Please check all required fields',
      );
      return false;
    }

    // Blokir jika mesin belum dikonfigurasi oleh admin
    if (!state.selectedMachine!.isConfigured) {
      state = state.copyWith(
        isSubmitting: false,
        submitError: () => 'This machine has not been configured yet. Contact admin.',
      );
      return false;
    }

    // 2. Validasi berdasarkan status mesin
    if (!state.machineStatus) {
      // Jika stopped, off_note harus diisi
      if (state.offNote.trim().isEmpty) {
        state = state.copyWith(
          isSubmitting: false,
          submitError: () => 'Downtime reason is required when machine is stopped',
        );
        return false;
      }
    } else {
      // Jika running, produk harus dipilih
      if (state.selectedProduct == null) {
        state = state.copyWith(
          isSubmitting: false,
          submitError: () => 'Please check all required fields',
        );
        return false;
      }

      // Validasi parameter manual jika bukan mode IoT
      if (!state.isIotMode) {
        if (state.rpm == null || state.lineSpeed == null || state.blowerHz == null) {
          state = state.copyWith(
            isSubmitting: false,
            submitError: () => 'Please check all required fields',
          );
          return false;
        }
      }
    }

    // Kalkulasi langsung tanpa membaca calculationProvider (hindari circular dependency)
    double? outputKgHr;
    double? yieldValue;
    double? burValue;
    if (state.machineStatus && state.selectedProduct != null && state.lineSpeed != null) {
      final p = state.selectedProduct!;
      final m = state.selectedMachine!;
      outputKgHr = CalculationUtils.calculateOutput(
        layer: p.layer,
        density: p.density,
        thickness: p.thickness,
        width: p.width,
        lineSpeed: state.lineSpeed!,
      );
      if (state.rpm != null && state.rpm! > 0) {
        yieldValue = CalculationUtils.calculateYield(
          outputKgHr: outputKgHr,
          rpm: state.rpm!,
        );
      }
      burValue = CalculationUtils.calculateBUR(
        width: p.width,
        stabilizerSize: state.stabilizerSize,
        dieHeadSize: m.dieHeadSize,
      );
    }

    // Siapkan list heater values untuk payload
    final List<Map<String, dynamic>> heaterPayload = [];
    state.heaterValues.forEach((key, val) {
      heaterPayload.add({
        'heater_config_id': key,
        'temperature_celsius': val,
      });
    });

    // Buat payload
    final Map<String, dynamic> payload = {
      'machine_id': state.selectedMachine!.id,
      'operator_id': state.selectedOperator!.id,
      'product_id': state.machineStatus ? state.selectedProduct?.id : null,
      'shift': state.selectedShift,
      'machine_status': state.machineStatus,
      'off_note': state.machineStatus ? null : state.offNote,
      'rpm': state.machineStatus ? state.rpm : null,
      'line_speed': state.machineStatus ? state.lineSpeed : null,
      'blower_hz': state.machineStatus ? state.blowerHz : null,
      'stabilizer_size': state.machineStatus ? state.stabilizerSize : null,
      'output_kg_hr': state.machineStatus ? outputKgHr : null,
      'yield_value': state.machineStatus ? yieldValue : null,
      'bur_value': state.machineStatus ? burValue : null,
      'heater_values': state.machineStatus ? heaterPayload : [],
      'logged_at': DateTime.now().toUtc().toIso8601String(),
    };

    try {
      final repo = _ref.read(logRepositoryProvider);
      await repo.submitLog(payload);

      state = state.copyWith(
        isSubmitting: false,
        isSuccess: true,
      );
      resetFormInputs();
      return true;
    } on DioException catch (e) {
      // Jika terjadi kesalahan jaringan / timeout, masukkan ke pending queue Hive
      final isNetworkError = e.type == DioExceptionType.connectionTimeout ||
          e.type == DioExceptionType.sendTimeout ||
          e.type == DioExceptionType.receiveTimeout ||
          e.type == DioExceptionType.connectionError ||
          e.error != null; // Cek general socket/network error

      if (isNetworkError) {
        try {
          final box = Hive.box('pending_logs');
          await box.add(payload);
          state = state.copyWith(
            isSubmitting: false,
            submitError: () => 'Failed to save. Data queued for retry',
          );
        } catch (queueErr) {
          state = state.copyWith(
            isSubmitting: false,
            submitError: () => 'Connection error. Please try again',
          );
        }
      } else {
        // Kesalahan validasi API / respon non-200 lainnya
        final msg = e.response?.data?['message'] as String? ??
            'Something went wrong. Please try again';
        state = state.copyWith(
          isSubmitting: false,
          submitError: () => msg,
        );
      }
      return false;
    } catch (e) {
      state = state.copyWith(
        isSubmitting: false,
        submitError: () => 'Something went wrong. Please try again',
      );
      return false;
    }
  }

  /// Mengatur ulang form input parameter tetapi mempertahankan data umum (operator/shift/mesin).
  void resetFormInputs() {
    state = state.copyWith(
      machineStatus: true,
      offNote: '',
      selectedProduct: () => null,
      rpm: () => null,
      lineSpeed: () => null,
      blowerHz: () => null,
      stabilizerSize: () => null,
      heaterValues: const {},
    );
  }

  /// Reset form sepenuhnya.
  void reset() {
    state = const LogFormState();
  }
}

/// Provider logFormProvider untuk interaksi UI dengan form log.
final logFormProvider =
    StateNotifierProvider<LogFormNotifier, LogFormState>((ref) {
  return LogFormNotifier(ref);
});
