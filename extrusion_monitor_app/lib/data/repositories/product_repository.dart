import '../../core/constants/api_endpoints.dart';
import '../../core/network/dio_client.dart';
import '../models/product_model.dart';

/// Repositori untuk mengelola permintaan data produk dari API.
class ProductRepository {
  final DioClient _dio;

  ProductRepository({DioClient? dioClient}) : _dio = dioClient ?? DioClient();

  /// Mengambil daftar semua produk aktif.
  Future<List<ProductModel>> getProducts() async {
    final response = await _dio.get(ApiEndpoints.products);
    final list = response.data['data'] as List<dynamic>;
    return list
        .map((json) => ProductModel.fromJson(json as Map<String, dynamic>))
        .toList();
  }

  /// Mengambil produk aktif yang difilter berdasarkan customer.
  Future<List<ProductModel>> getProductsByCustomer(int customerId) async {
    final response = await _dio.get(
      ApiEndpoints.products,
      queryParameters: {'customer_id': customerId},
    );
    final list = response.data['data'] as List<dynamic>;
    return list
        .map((json) => ProductModel.fromJson(json as Map<String, dynamic>))
        .toList();
  }
}
