import '../../core/constants/api_endpoints.dart';
import '../../core/network/dio_client.dart';
import '../models/user_model.dart';

/// Repositori untuk mengelola permintaan data operator dari API.
class OperatorRepository {
  final DioClient _dio;

  OperatorRepository({DioClient? dioClient}) : _dio = dioClient ?? DioClient();

  /// Mengambil daftar semua operator aktif.
  Future<List<UserModel>> getOperators() async {
    final response = await _dio.get(ApiEndpoints.operators);
    final list = response.data['data'] as List<dynamic>;
    return list
        .map((json) => UserModel.fromJson(json as Map<String, dynamic>))
        .toList();
  }

  /// Mengambil data detail operator berdasarkan [id].
  Future<UserModel> getOperatorDetail(int id) async {
    final response = await _dio.get('${ApiEndpoints.operators}/$id');
    return UserModel.fromJson(response.data['data'] as Map<String, dynamic>);
  }

  /// Mengambil semua user (admin + operator) dari GET /api/v1/operators.
  Future<List<UserModel>> getAllUsers() async {
    final response = await _dio.get(ApiEndpoints.operators);
    final list = response.data['data'] as List<dynamic>;
    return list
        .map((json) => UserModel.fromJson(json as Map<String, dynamic>))
        .toList();
  }

  /// Membuat user baru — POST /api/v1/users.
  Future<void> createUser(Map<String, dynamic> body) async {
    await _dio.post(ApiEndpoints.users, data: body);
  }

  /// Memperbarui user — PUT /api/v1/users/{id}.
  Future<void> updateUser(int id, Map<String, dynamic> body) async {
    await _dio.put(ApiEndpoints.user(id), data: body);
  }

  /// Toggle active/inactive user — PATCH /api/v1/users/{id}/toggle.
  Future<void> toggleUser(int id) async {
    await _dio.patch(ApiEndpoints.userToggle(id));
  }

  /// Hapus user — DELETE /api/v1/users/{id}.
  Future<void> deleteUser(int id) async {
    await _dio.delete(ApiEndpoints.user(id));
  }

  /// Reset password user — PUT /api/v1/users/{id}/password.
  Future<void> resetPassword(int id, Map<String, dynamic> body) async {
    await _dio.put(ApiEndpoints.userPassword(id), data: body);
  }
}
