import '../models/customer_model.dart';
import '../../core/constants/api_endpoints.dart';
import '../../core/network/dio_client.dart';

class CustomerRepository {
  final DioClient _dio;

  CustomerRepository({DioClient? dioClient}) : _dio = dioClient ?? DioClient();

  Future<List<CustomerModel>> getCustomers() async {
    final response = await _dio.get(ApiEndpoints.customers);
    final data = response.data['data'] as List<dynamic>;
    return data
        .map((j) => CustomerModel.fromJson(j as Map<String, dynamic>))
        .toList();
  }
}
