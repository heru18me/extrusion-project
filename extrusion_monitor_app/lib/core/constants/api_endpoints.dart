/// All API endpoint paths. Combine with [baseUrl] for full URL.
class ApiEndpoints {
  ApiEndpoints._();

  /// Base URL for development. Android emulator: 10.0.2.2 → host machine.
  /// Change to your actual server URL before production.
  static const String baseUrl = 'http://10.0.2.2:8000/api/v1';

  // ─── Auth ─────────────────────────────────────────────────────────────────
  static const String login = '/auth/login';
  static const String logout = '/auth/logout';
  static const String me = '/auth/me';
  static const String verifyPassword = '/auth/verify-password';

  // ─── Machines ─────────────────────────────────────────────────────────────
  static const String machines = '/machines';
  static const String machinesStatus = '/machines/status';
  static String machine(int id) => '/machines/$id';
  static String machineToggle(int id) => '/machines/$id/toggle';

  // ─── Customers ────────────────────────────────────────────────────────────
  static const String customers = '/customers';

  // ─── Products ─────────────────────────────────────────────────────────────
  static const String products = '/products';

  // ─── Operators ────────────────────────────────────────────────────────────
  static const String operators = '/operators';

  // ─── Logs ─────────────────────────────────────────────────────────────────
  static const String logs = '/logs';
  static String logsYield(int machineId) => '/logs/yield/$machineId';
  static String logsExport(String type) => '/logs/export/$type';

  // ─── IoT ──────────────────────────────────────────────────────────────────
  static String iotLatest(int machineId) => '/iot/readings/latest/$machineId';
}
