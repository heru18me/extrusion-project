import 'package:dio/dio.dart';
import 'package:hive_flutter/hive_flutter.dart';

import '../../core/constants/api_endpoints.dart';
import '../../core/network/dio_client.dart';
import '../models/user_model.dart';

/// Handles all authentication-related API calls and Hive persistence.
///
/// Hive box `auth_data` keys:
///   - `token`  : String — Sanctum Bearer token
///   - `user`   : Map    — Serialised UserModel
class AuthRepository {
  AuthRepository({DioClient? dioClient})
      : _dio = dioClient ?? DioClient(),
        _box = Hive.box('auth_data');

  final DioClient _dio;
  final Box _box;

  // ─── Login ────────────────────────────────────────────────────────────────

  /// POST /api/v1/auth/login
  ///
  /// On success, persists [token] and [user] to Hive and returns the user.
  /// Throws [DioException] on network or server errors (caller handles 401/429).
  ///
  /// IMPORTANT: [operatorNumber] is passed as String — never parse to int.
  /// Leading zeros must be preserved (e.g. '0000' stays '0000').
  Future<UserModel> login(String operatorNumber, String password) async {
    final response = await _dio.post(
      ApiEndpoints.login,
      data: {'operator_number': operatorNumber, 'password': password},
    );

    final responseData = response.data as Map<String, dynamic>;
    final innerData = responseData['data'] as Map<String, dynamic>;
    final token = innerData['token'] as String? ?? '';
    final userJson = innerData['user'] as Map<String, dynamic>;
    final user = UserModel.fromJson(userJson);

    // Persist to Hive
    await _box.put('token', token);
    await _box.put('user', user.toJson());

    return user;
  }

  // ─── Logout ───────────────────────────────────────────────────────────────

  /// POST /api/v1/auth/logout
  ///
  /// Revokes the Sanctum token on the server, then clears local Hive data.
  /// Safe to call even if the server request fails (still clears Hive).
  Future<void> logout() async {
    try {
      await _dio.post(ApiEndpoints.logout);
    } on DioException {
      // Best-effort — clear local state regardless of server response
    } finally {
      await _box.delete('token');
      await _box.delete('user');
    }
  }

  // ─── Get current user ─────────────────────────────────────────────────────

  /// GET /api/v1/auth/me
  ///
  /// Returns the current authenticated user or null if token is invalid.
  Future<UserModel?> getMe() async {
    try {
      final response = await _dio.get(ApiEndpoints.me);
      final data = response.data as Map<String, dynamic>;
      final user = UserModel.fromJson(data['data'] as Map<String, dynamic>);

      // Refresh local user cache
      await _box.put('user', user.toJson());
      return user;
    } on DioException catch (e) {
      if (e.response?.statusCode == 401) return null;
      rethrow;
    }
  }

  // ─── Verify password (session lock) ──────────────────────────────────────

  /// POST /api/v1/auth/verify-password
  ///
  /// Returns [true] if the password matches the currently logged-in user.
  /// Returns [false] on 401 (wrong password).
  Future<bool> verifyPassword(String password) async {
    try {
      await _dio.post(
        ApiEndpoints.verifyPassword,
        data: {'password': password},
      );
      return true;
    } on DioException catch (e) {
      if (e.response?.statusCode == 401) return false;
      rethrow;
    }
  }

  // ─── Hive helpers ─────────────────────────────────────────────────────────

  /// Returns token from Hive, or null if not stored.
  String? get cachedToken => _box.get('token') as String?;

  /// Returns the cached user from Hive (used on cold start before API call).
  UserModel? get cachedUser {
    final raw = _box.get('user');
    if (raw == null) return null;
    return UserModel.fromJson(Map<String, dynamic>.from(raw as Map));
  }
}
