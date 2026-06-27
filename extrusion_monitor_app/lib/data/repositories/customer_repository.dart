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

  Future<List<CustomerModel>> getAllCustomers() async {
    final response = await _dio.get(
      ApiEndpoints.customers,
      queryParameters: {'include_inactive': 1},
    );
    final data = response.data['data'] as List<dynamic>;
    return data
        .map((j) => CustomerModel.fromJson(j as Map<String, dynamic>))
        .toList();
  }

  Future<void> createCustomer(String name) async {
    await _dio.post(ApiEndpoints.customers, data: {'name': name});
  }

  Future<void> updateCustomer(int id, String name) async {
    await _dio.put(ApiEndpoints.customerById(id), data: {'name': name});
  }

  Future<void> toggleCustomer(int id) async {
    await _dio.patch(ApiEndpoints.customerToggle(id));
  }
}
