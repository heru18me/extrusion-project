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
}
