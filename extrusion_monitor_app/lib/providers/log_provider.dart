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
  final int? machineId;
  final int? customerId;
  final int? shift;
  final DateTime? dateFrom;
  final DateTime? dateTo;

  const LogHistoryState({
    this.logs = const [],
    this.currentPage = 1,
    this.totalPages = 1,
    this.isLoadingMore = false,
    this.machineId,
    this.customerId,
    this.shift,
    this.dateFrom,
    this.dateTo,
  });
}

class LogHistoryNotifier extends AsyncNotifier<LogHistoryState> {
  @override
  Future<LogHistoryState> build() async {
    return const LogHistoryState();
  }

  Future<void> applyFilter({
    int? machineId,
    int? customerId,
    int? shift,
    DateTime? dateFrom,
    DateTime? dateTo,
  }) async {
    state = const AsyncLoading();
    final repo = ref.read(logRepositoryProvider);
    try {
      final params = _buildParams(
        machineId: machineId,
        customerId: customerId,
        shift: shift,
        dateFrom: dateFrom,
        dateTo: dateTo,
        page: 1,
      );
      final result = await repo.getLogs(params);
      final logs = _parseLogs(result['data'] as List<dynamic>);
      final meta = result['meta'] as Map<String, dynamic>? ?? {};
      state = AsyncData(LogHistoryState(
        logs: logs,
        currentPage: (meta['current_page'] as int?) ?? 1,
        totalPages: (meta['last_page'] as int?) ?? 1,
        machineId: machineId,
        customerId: customerId,
        shift: shift,
        dateFrom: dateFrom,
        dateTo: dateTo,
      ));
    } catch (e, st) {
      state = AsyncError(e, st);
    }
  }

  Future<void> loadMore() async {
    final current = state.valueOrNull;
    if (current == null) return;
    if (current.isLoadingMore) return;
    if (current.currentPage >= current.totalPages) return;

    state = AsyncData(LogHistoryState(
      logs: current.logs,
      currentPage: current.currentPage,
      totalPages: current.totalPages,
      isLoadingMore: true,
      machineId: current.machineId,
      customerId: current.customerId,
      shift: current.shift,
      dateFrom: current.dateFrom,
      dateTo: current.dateTo,
    ));

    final repo = ref.read(logRepositoryProvider);
    try {
      final params = _buildParams(
        machineId: current.machineId,
        customerId: current.customerId,
        shift: current.shift,
        dateFrom: current.dateFrom,
        dateTo: current.dateTo,
        page: current.currentPage + 1,
      );
      final result = await repo.getLogs(params);
      final newLogs = _parseLogs(result['data'] as List<dynamic>);
      final meta = result['meta'] as Map<String, dynamic>? ?? {};
      state = AsyncData(LogHistoryState(
        logs: [...current.logs, ...newLogs],
        currentPage: (meta['current_page'] as int?) ?? current.currentPage + 1,
        totalPages: (meta['last_page'] as int?) ?? current.totalPages,
        isLoadingMore: false,
        machineId: current.machineId,
        customerId: current.customerId,
        shift: current.shift,
        dateFrom: current.dateFrom,
        dateTo: current.dateTo,
      ));
    } catch (_) {
      state = AsyncData(LogHistoryState(
        logs: current.logs,
        currentPage: current.currentPage,
        totalPages: current.totalPages,
        isLoadingMore: false,
        machineId: current.machineId,
        customerId: current.customerId,
        shift: current.shift,
        dateFrom: current.dateFrom,
        dateTo: current.dateTo,
      ));
    }
  }

  Future<void> export(
    String type,
    Map<String, dynamic> params, {
    required void Function() onSuccess,
    required void Function() onError,
  }) async {
    final repo = ref.read(logRepositoryProvider);
    try {
      await repo.exportLogs(type, params);
      onSuccess();
    } catch (_) {
      onError();
    }
  }

  List<MachineLogModel> _parseLogs(List<dynamic> raw) {
    return raw
        .map((j) => MachineLogModel.fromJson(j as Map<String, dynamic>))
        .toList();
  }

  Map<String, dynamic> _buildParams({
    int? machineId,
    int? customerId,
    int? shift,
    DateTime? dateFrom,
    DateTime? dateTo,
    required int page,
  }) {
    final params = <String, dynamic>{'page': page, 'per_page': 20};
    if (machineId != null) params['machine_id'] = machineId;
    if (customerId != null) params['customer_id'] = customerId;
    if (shift != null) params['shift'] = shift;
    if (dateFrom != null) params['date_from'] = _fmtDate(dateFrom);
    if (dateTo != null) params['date_to'] = _fmtDate(dateTo);
    return params;
  }

  String _fmtDate(DateTime dt) {
    final y = dt.year;
    final m = dt.month.toString().padLeft(2, '0');
    final d = dt.day.toString().padLeft(2, '0');
    return '$y-$m-$d';
  }
}

final logHistoryProvider =
    AsyncNotifierProvider<LogHistoryNotifier, LogHistoryState>(
  LogHistoryNotifier.new,
);
