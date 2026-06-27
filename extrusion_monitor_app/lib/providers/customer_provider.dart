import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../data/models/customer_model.dart';
import '../data/repositories/customer_repository.dart';

export '../data/models/customer_model.dart';

final customerRepositoryProvider = Provider<CustomerRepository>(
  (ref) => CustomerRepository(),
);

class CustomerListNotifier extends AsyncNotifier<List<CustomerModel>> {
  @override
  Future<List<CustomerModel>> build() async {
    final repo = ref.read(customerRepositoryProvider);
    return repo.getCustomers();
  }

  Future<void> refresh() async {
    state = const AsyncValue.loading();
    state = await AsyncValue.guard(() async {
      final repo = ref.read(customerRepositoryProvider);
      return repo.getCustomers();
    });
  }
}

final customerListProvider =
    AsyncNotifierProvider<CustomerListNotifier, List<CustomerModel>>(
  CustomerListNotifier.new,
);

/// Returns all customers including inactive — used by CustomerScreen management.
final allCustomersProvider = FutureProvider<List<CustomerModel>>((ref) async {
  final repo = ref.read(customerRepositoryProvider);
  return repo.getAllCustomers();
});
