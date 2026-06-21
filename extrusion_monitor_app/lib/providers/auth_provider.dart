import 'package:dio/dio.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:hive_flutter/hive_flutter.dart';

import '../data/models/user_model.dart';
import '../data/repositories/auth_repository.dart';

// ─── Repository provider ─────────────────────────────────────────────────────

final authRepositoryProvider = Provider<AuthRepository>((ref) {
  return AuthRepository();
});

// ─── Auth State ───────────────────────────────────────────────────────────────

class AuthState {
  final bool isLoading;
  final UserModel? user;
  final String? token;
  final String? errorMessage;

  const AuthState({
    this.isLoading = false,
    this.user,
    this.token,
    this.errorMessage,
  });

  bool get isAuthenticated => token != null && token!.isNotEmpty;

  AuthState copyWith({
    bool? isLoading,
    UserModel? user,
    String? token,
    String? errorMessage,
    bool clearError = false,
    bool clearUser = false,
    bool clearToken = false,
  }) {
    return AuthState(
      isLoading: isLoading ?? this.isLoading,
      user: clearUser ? null : (user ?? this.user),
      token: clearToken ? null : (token ?? this.token),
      errorMessage: clearError ? null : (errorMessage ?? this.errorMessage),
    );
  }
}

// ─── Auth Notifier ────────────────────────────────────────────────────────────

class AuthNotifier extends StateNotifier<AuthState> {
  AuthNotifier(this._repo) : super(const AuthState());

  final AuthRepository _repo;

  /// Called on app boot — check Hive for a stored token and validate it.
  Future<void> checkToken() async {
    final cachedToken = _repo.cachedToken;
    if (cachedToken == null) {
      state = state.copyWith(clearUser: true, clearToken: true);
      return;
    }

    // Optimistically restore from cache then confirm with server
    final cachedUser = _repo.cachedUser;
    state = state.copyWith(token: cachedToken, user: cachedUser);

    try {
      final freshUser = await _repo.getMe();
      if (freshUser == null) {
        // Token rejected by server
        state = state.copyWith(clearUser: true, clearToken: true);
      } else {
        state = state.copyWith(user: freshUser, token: cachedToken);
      }
    } on DioException {
      // Network unavailable — keep cached state (offline mode)
    }
  }

  /// POST /api/v1/auth/login
  Future<void> login(String operatorNumber, String password) async {
    state = state.copyWith(isLoading: true, clearError: true);

    try {
      final user = await _repo.login(operatorNumber, password);
      final token = _repo.cachedToken!;
      state = state.copyWith(isLoading: false, user: user, token: token);
    } on DioException catch (e) {
      final statusCode = e.response?.statusCode;
      String message;

      if (statusCode == 401 || statusCode == 422) {
        message = 'Invalid operator number or password';
      } else if (statusCode == 429) {
        message = 'Too many attempts. Try again in 60 seconds';
      } else if (e.type == DioExceptionType.connectionError ||
          e.type == DioExceptionType.connectionTimeout) {
        message = 'Unable to connect. Check your connection';
      } else {
        message = 'Unable to connect. Check your connection';
      }

      state = state.copyWith(isLoading: false, errorMessage: message);
    }
  }

  /// POST /api/v1/auth/logout
  Future<void> logout() async {
    await _repo.logout();
    state = const AuthState();
  }

  void clearError() {
    state = state.copyWith(clearError: true);
  }

  /// Mengatur sesi autentikasi secara manual dari luar kelas.
  void setSession(UserModel user, String token) {
    state = state.copyWith(user: user, token: token);
  }

  /// Menghapus sesi autentikasi secara manual dari luar kelas.
  void clearSession() {
    state = const AuthState();
  }
}

// ─── Auth Providers ───────────────────────────────────────────────────────────

final authProvider = StateNotifierProvider<AuthNotifier, AuthState>((ref) {
  return AuthNotifier(ref.watch(authRepositoryProvider));
});

/// Derived provider — the currently authenticated user (or null).
final currentUserProvider = Provider<UserModel?>((ref) {
  return ref.watch(authProvider).user;
});

// ─── Session Lock State ───────────────────────────────────────────────────────

class SessionLockState {
  final bool isLocked;
  final bool isVerifying;
  final String? errorMessage;

  const SessionLockState({
    this.isLocked = false,
    this.isVerifying = false,
    this.errorMessage,
  });

  SessionLockState copyWith({
    bool? isLocked,
    bool? isVerifying,
    String? errorMessage,
    bool clearError = false,
  }) {
    return SessionLockState(
      isLocked: isLocked ?? this.isLocked,
      isVerifying: isVerifying ?? this.isVerifying,
      errorMessage: clearError ? null : (errorMessage ?? this.errorMessage),
    );
  }
}

// ─── Session Lock Notifier ────────────────────────────────────────────────────

class SessionLockNotifier extends StateNotifier<SessionLockState> {
  SessionLockNotifier(this._repo) : super(const SessionLockState());

  final AuthRepository _repo;

  /// Lock the app — called by [SessionLockService] timer.
  void lock() {
    if (!state.isLocked) {
      state = state.copyWith(isLocked: true, clearError: true);
    }
  }

  /// Unlock — POST /api/v1/auth/verify-password.
  /// Returns [true] on success, [false] on wrong password.
  Future<bool> unlock(String password) async {
    state = state.copyWith(isVerifying: true, clearError: true);

    try {
      final success = await _repo.verifyPassword(password);
      if (success) {
        state = const SessionLockState(isLocked: false);
      } else {
        state = state.copyWith(
          isVerifying: false,
          errorMessage: 'Incorrect password. Try again',
        );
      }
      return success;
    } on DioException {
      state = state.copyWith(
        isVerifying: false,
        errorMessage: 'Connection error. Please try again',
      );
      return false;
    }
  }

  void clearError() => state = state.copyWith(clearError: true);
}

// ─── Session Lock Providers ───────────────────────────────────────────────────

final sessionLockProvider =
    StateNotifierProvider<SessionLockNotifier, SessionLockState>((ref) {
  return SessionLockNotifier(ref.watch(authRepositoryProvider));
});

/// Lock duration in minutes — read from Hive app_settings (default: 5 min).
final lockDurationProvider = Provider<int>((ref) {
  final box = Hive.box('app_settings');
  return box.get('lock_minutes', defaultValue: 5) as int;
});
