import 'dart:async';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../data/models/heater_config_model.dart';
import '../data/models/machine_model.dart';
import '../data/models/machine_status_model.dart';
import '../data/repositories/heater_config_repository.dart';
import '../data/repositories/machine_repository.dart';

/// Provider untuk repositori mesin.
final machineRepositoryProvider = Provider<MachineRepository>((ref) {
  return MachineRepository();
});

// ─── Machine List Provider ───────────────────────────────────────────────────

class MachineListNotifier extends AsyncNotifier<List<MachineModel>> {
  @override
  Future<List<MachineModel>> build() async {
    final repo = ref.read(machineRepositoryProvider);
    return repo.getMachines();
  }

  Future<void> refresh() async {
    state = const AsyncValue.loading();
    state = await AsyncValue.guard(() async {
      final repo = ref.read(machineRepositoryProvider);
      return repo.getMachines();
    });
  }
}

/// Provider untuk mengambil daftar konfigurasi mesin.
final machineListProvider =
    AsyncNotifierProvider<MachineListNotifier, List<MachineModel>>(() {
  return MachineListNotifier();
});

// ─── Machine Status Provider (Auto-refresh 5s) ───────────────────────────────

class MachineStatusListNotifier extends AsyncNotifier<List<MachineStatusModel>> {
  Timer? _timer;

  @override
  Future<List<MachineStatusModel>> build() async {
    ref.onDispose(() {
      _timer?.cancel();
    });

    _startTimer();

    final repo = ref.read(machineRepositoryProvider);
    return repo.getMachineStatus();
  }

  void _startTimer() {
    _timer?.cancel();
    _timer = Timer.periodic(const Duration(seconds: 5), (_) async {
      // Hindari memperbarui jika data sedang dimuat secara eksplisit oleh user
      if (state.isLoading) return;

      final repo = ref.read(machineRepositoryProvider);
      try {
        final data = await repo.getMachineStatus();
        state = AsyncValue.data(data);
      } catch (err) {
        // Jangan timpa data lama jika terjadi kesalahan pada background fetch
      }
    });
  }

  Future<void> refresh() async {
    state = const AsyncValue.loading();
    state = await AsyncValue.guard(() async {
      final repo = ref.read(machineRepositoryProvider);
      return repo.getMachineStatus();
    });
  }
}

/// Provider status runtime untuk semua mesin yang diperbarui secara periodik.
final machineStatusListProvider =
    AsyncNotifierProvider<MachineStatusListNotifier, List<MachineStatusModel>>(() {
  return MachineStatusListNotifier();
});

// ─── Active Heaters Provider (Family) ────────────────────────────────────────

class ActiveHeatersNotifier
    extends FamilyAsyncNotifier<List<HeaterConfigModel>, int> {
  @override
  Future<List<HeaterConfigModel>> build(int arg) async {
    final repo = ref.read(machineRepositoryProvider);
    return repo.getHeaters(arg);
  }

  Future<void> refresh() async {
    state = const AsyncValue.loading();
    state = await AsyncValue.guard(() async {
      final repo = ref.read(machineRepositoryProvider);
      return repo.getHeaters(arg);
    });
  }
}

/// Provider zona pemanas aktif per mesin.
final activeHeatersProvider = AsyncNotifierProvider.family<
    ActiveHeatersNotifier, List<HeaterConfigModel>, int>(
  ActiveHeatersNotifier.new,
);

// ─── All Machines Provider (Settings — active + inactive) ────────────────────

class AllMachinesNotifier extends AsyncNotifier<List<MachineModel>> {
  @override
  Future<List<MachineModel>> build() async {
    final repo = ref.read(machineRepositoryProvider);
    return repo.getAllMachines();
  }
}

/// Provider untuk semua mesin (aktif dan tidak aktif) — digunakan di SettingScreen.
final allMachinesProvider =
    AsyncNotifierProvider<AllMachinesNotifier, List<MachineModel>>(() {
  return AllMachinesNotifier();
});

// ─── Heater Config Repository Provider ───────────────────────────────────────

final heaterConfigRepositoryProvider = Provider<HeaterConfigRepository>((ref) {
  return HeaterConfigRepository();
});

// ─── All Heaters Provider (Family — active + inactive) ───────────────────────

class AllHeatersNotifier
    extends FamilyAsyncNotifier<List<HeaterConfigModel>, int> {
  @override
  Future<List<HeaterConfigModel>> build(int arg) async {
    final repo = ref.read(heaterConfigRepositoryProvider);
    return repo.getAllHeaters(arg);
  }

  Future<void> refresh() async {
    state = const AsyncValue.loading();
    state = await AsyncValue.guard(() async {
      final repo = ref.read(heaterConfigRepositoryProvider);
      return repo.getAllHeaters(arg);
    });
  }
}

/// Provider semua zona heater (aktif + nonaktif) per mesin — untuk SettingHeaterScreen.
final allHeatersProvider = AsyncNotifierProvider.family<
    AllHeatersNotifier, List<HeaterConfigModel>, int>(
  AllHeatersNotifier.new,
);
