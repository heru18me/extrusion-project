import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../data/models/machine_log_model.dart';
import '../data/repositories/log_repository.dart';

final logRepositoryProvider = Provider<LogRepository>((ref) => LogRepository());

// ─── YieldPoint ───────────────────────────────────────────────────────────────

class YieldPoint {
  final DateTime loggedAt;
  final double yieldValue;

  const YieldPoint({required this.loggedAt, required this.yieldValue});
}

// ─── Yield Chart Provider (family by machineId) ───────────────────────────────

class YieldChartNotifier extends FamilyAsyncNotifier<List<YieldPoint>, int> {
  @override
  Future<List<YieldPoint>> build(int arg) async {
    return _fetch(arg);
  }

  Future<List<YieldPoint>> _fetch(int machineId) async {
    final repo = ref.read(logRepositoryProvider);
    final raw = await repo.getYieldChart(machineId);
    return raw
        .map(
          (item) => YieldPoint(
            loggedAt: DateTime.parse(item['logged_at'] as String),
            yieldValue: (item['yield_value'] as num).toDouble(),
          ),
        )
        .toList();
  }

  Future<void> refresh() async {
    state = const AsyncLoading();
    state = await AsyncValue.guard(() => _fetch(arg));
  }
}

final yieldChartProvider =
    AsyncNotifierProvider.family<YieldChartNotifier, List<YieldPoint>, int>(
  YieldChartNotifier.new,
);

// ─── Log History Provider ─────────────────────────────────────────────────────

class LogHistoryState {
  final List<MachineLogModel> logs;
  final int currentPage;
  final int totalPages;
  final bool isLoadingMore;

  const LogHistoryState({
    this.logs = const [],
    this.currentPage = 1,
    this.totalPages = 1,
    this.isLoadingMore = false,
  });
}

class LogHistoryNotifier extends AsyncNotifier<LogHistoryState> {
  @override
  Future<LogHistoryState> build() async {
    return const LogHistoryState();
  }
}

final logHistoryProvider =
    AsyncNotifierProvider<LogHistoryNotifier, LogHistoryState>(
  LogHistoryNotifier.new,
);
