import 'package:dio/dio.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../data/models/iot_sensor_model.dart';
import '../data/repositories/iot_repository.dart';

/// Provider untuk repositori IoT sensor.
final iotRepositoryProvider = Provider<IotRepository>((ref) {
  return IotRepository();
});

/// Notifier yang mengelola state data sensor IoT untuk satu mesin.
///
/// Menggunakan [FamilyAsyncNotifier] dengan parameter [machineId].
class IotSensorNotifier extends FamilyAsyncNotifier<IotSensorModel?, int> {
  @override
  Future<IotSensorModel?> build(int arg) async {
    return _fetchSensor(arg);
  }

  /// Memuat data sensor terbaru dari server.
  ///
  /// Mengembalikan null jika server merespons 404 (belum ada data ESP32).
  Future<IotSensorModel?> _fetchSensor(int machineId) async {
    final repo = ref.read(iotRepositoryProvider);
    try {
      return await repo.getLatestSensor(machineId);
    } on DioException catch (e) {
      // Status 404: belum ada data ESP32 untuk mesin ini
      if (e.response?.statusCode == 404) {
        return null;
      }
      // Kesalahan lain (network, server) diteruskan sebagai error state
      rethrow;
    }
  }

  /// Memuat ulang data sensor secara manual (dipanggil oleh UI atau timer).
  Future<void> refresh() async {
    state = const AsyncLoading();
    state = await AsyncValue.guard(() => _fetchSensor(arg));
  }
}

/// Provider family untuk data sensor IoT — satu instance per mesin.
///
/// Dipanggil saat operator memilih mesin dengan input_mode = 'iot'.
/// Contoh: ref.watch(iotSensorProvider(machineId))
final iotSensorProvider = AsyncNotifierProvider.family<IotSensorNotifier,
    IotSensorModel?, int>(
  IotSensorNotifier.new,
);
