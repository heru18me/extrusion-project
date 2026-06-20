import 'package:dio/dio.dart';
import 'package:hive_flutter/hive_flutter.dart';

/// Injects the Bearer token from Hive [auth_data] into every request.
/// On 401, clears stored token (router redirect handles navigation).
class AuthInterceptor extends Interceptor {
  @override
  void onRequest(RequestOptions options, RequestInterceptorHandler handler) {
    final box = Hive.box('auth_data');
    final token = box.get('token') as String?;

    if (token != null && token.isNotEmpty) {
      options.headers['Authorization'] = 'Bearer $token';
    }

    super.onRequest(options, handler);
  }

  @override
  void onError(DioException err, ErrorInterceptorHandler handler) {
    if (err.response?.statusCode == 401) {
      // Clear stale token — go_router redirect will push /login
      final box = Hive.box('auth_data');
      box.delete('token');
      box.delete('user');
    }
    super.onError(err, handler);
  }
}
