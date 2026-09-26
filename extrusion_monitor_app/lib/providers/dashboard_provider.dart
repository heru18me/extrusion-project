import 'dart:async';

import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../data/models/dashboard_model.dart';
import '../data/repositories/dashboard_repository.dart';

final dashboardRepositoryProvider = Provider<DashboardRepository>((ref) {
  return DashboardRepository();
});

// ─── Dashboard Provider (auto-refresh 15s) ────────────────────────────────────

class DashboardNotifier extends AsyncNotifier<DashboardModel> {
  Timer? _timer;

  @override
  Future<DashboardModel> build() async {
    ref.onDispose(() => _timer?.cancel());
    _startTimer();

    final repo = ref.read(dashboardRepositoryProvider);
    return repo.getDashboard();
  }

  void _startTimer() {
    _timer?.cancel();
    _timer = Timer.periodic(const Duration(seconds: 15), (_) async {
      if (state.isLoading) return;

      final repo = ref.read(dashboardRepositoryProvider);
      try {
        final data = await repo.getDashboard();
        state = AsyncValue.data(data);
      } catch (_) {
        // Keep last good data on background refresh failure.
      }
    });
  }

  Future<void> refresh() async {
    state = const AsyncValue.loading();
    state = await AsyncValue.guard(() async {
      final repo = ref.read(dashboardRepositoryProvider);
      return repo.getDashboard();
    });
  }
}

final dashboardProvider =
    AsyncNotifierProvider<DashboardNotifier, DashboardModel>(() {
  return DashboardNotifier();
});
