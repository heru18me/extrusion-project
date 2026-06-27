import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../data/models/user_model.dart';
import '../data/repositories/operator_repository.dart';

/// Provider untuk repositori operator.
final operatorRepositoryProvider = Provider<OperatorRepository>((ref) {
  return OperatorRepository();
});

class OperatorListNotifier extends AsyncNotifier<List<UserModel>> {
  @override
  Future<List<UserModel>> build() async {
    final repo = ref.read(operatorRepositoryProvider);
    return repo.getOperators();
  }

  Future<void> refresh() async {
    state = const AsyncValue.loading();
    state = await AsyncValue.guard(() async {
      final repo = ref.read(operatorRepositoryProvider);
      return repo.getOperators();
    });
  }
}

/// Provider untuk mengambil daftar operator aktif.
final operatorListProvider =
    AsyncNotifierProvider<OperatorListNotifier, List<UserModel>>(() {
  return OperatorListNotifier();
});

class OperatorDetailNotifier extends FamilyAsyncNotifier<UserModel, int> {
  @override
  Future<UserModel> build(int arg) async {
    final repo = ref.read(operatorRepositoryProvider);
    return repo.getOperatorDetail(arg);
  }

  Future<void> refresh() async {
    state = const AsyncValue.loading();
    state = await AsyncValue.guard(() async {
      final repo = ref.read(operatorRepositoryProvider);
      return repo.getOperatorDetail(arg);
    });
  }
}

/// Provider untuk mengambil detail operator tertentu.
final operatorDetailProvider = AsyncNotifierProvider.family<
    OperatorDetailNotifier, UserModel, int>(
  OperatorDetailNotifier.new,
);

class AllUsersNotifier extends AsyncNotifier<List<UserModel>> {
  @override
  Future<List<UserModel>> build() async {
    final repo = ref.read(operatorRepositoryProvider);
    return repo.getAllUsers();
  }

  Future<void> refresh() async {
    state = const AsyncValue.loading();
    state = await AsyncValue.guard(() async {
      final repo = ref.read(operatorRepositoryProvider);
      return repo.getAllUsers();
    });
  }
}

/// Provider untuk semua user (admin + operator), aktif maupun tidak.
final allUsersProvider =
    AsyncNotifierProvider<AllUsersNotifier, List<UserModel>>(() {
  return AllUsersNotifier();
});
