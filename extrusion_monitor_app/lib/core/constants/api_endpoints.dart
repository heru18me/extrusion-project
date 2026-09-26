/// All API endpoint paths. Combine with [baseUrl] for full URL.
class ApiEndpoints {
  ApiEndpoints._();

  /// Base URL for development. Android emulator: 10.0.2.2 → host machine.
  /// Change to your actual server URL before production.
  static const String baseUrl = 'https://extruvision.my.id/api/v1';

  // ─── Auth ─────────────────────────────────────────────────────────────────
  static const String login = '/auth/login';
  static const String logout = '/auth/logout';
  static const String me = '/auth/me';
  static const String verifyPassword = '/auth/verify-password';

  // ─── Dashboard ────────────────────────────────────────────────────────────
  static const String dashboard = '/dashboard';

  // ─── Machines ─────────────────────────────────────────────────────────────
  static const String machines = '/machines';
  static const String machinesStatus = '/machines/status';
  static String machine(int id) => '/machines/$id';
  static String machineToggle(int id) => '/machines/$id/toggle';
  static String machineHeaters(int id) => '/machines/$id/heaters';
  static String machineHeater(int machineId, int configId) =>
      '/machines/$machineId/heaters/$configId';
  static String machineHeaterToggle(int machineId, int configId) =>
      '/machines/$machineId/heaters/$configId/toggle';
  static String machineDeviceToken(int id) => '/machines/$id/device-token';

  // ─── Customers ────────────────────────────────────────────────────────────
  static const String customers = '/customers';
  static String customerById(int id) => '/customers/$id';
  static String customerToggle(int id) => '/customers/$id/toggle';

  // ─── Products ─────────────────────────────────────────────────────────────
  static const String products = '/products';
  static String productById(int id) => '/products/$id';
  static String productToggle(int id) => '/products/$id/toggle';

  // ─── Operators ────────────────────────────────────────────────────────────
  static const String operators = '/operators';

  // ─── Users (CRUD) ─────────────────────────────────────────────────────────
  static const String users = '/users';
  static String user(int id) => '/users/$id';
  static String userToggle(int id) => '/users/$id/toggle';
  static String userPassword(int id) => '/users/$id/password';

  // ─── Logs ─────────────────────────────────────────────────────────────────
  static const String logs = '/logs';
  static String logsYield(int machineId) => '/logs/yield/$machineId';
  static String logsExport(String type) => '/logs/export/$type';

  // ─── IoT ──────────────────────────────────────────────────────────────────
  static String iotLatest(int machineId) => '/iot/readings/latest/$machineId';
}
