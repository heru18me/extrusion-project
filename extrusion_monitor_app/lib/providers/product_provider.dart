import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../data/models/product_model.dart';
import '../data/repositories/product_repository.dart';

export '../data/models/product_model.dart';

/// Provider untuk repositori produk.
final productRepositoryProvider = Provider<ProductRepository>((ref) {
  return ProductRepository();
});

class ProductListNotifier extends AsyncNotifier<List<ProductModel>> {
  @override
  Future<List<ProductModel>> build() async {
    final repo = ref.read(productRepositoryProvider);
    return repo.getProducts();
  }

  Future<void> refresh() async {
    state = const AsyncValue.loading();
    state = await AsyncValue.guard(() async {
      final repo = ref.read(productRepositoryProvider);
      return repo.getProducts();
    });
  }
}

/// Provider untuk mengambil daftar produk aktif.
final productListProvider =
    AsyncNotifierProvider<ProductListNotifier, List<ProductModel>>(() {
  return ProductListNotifier();
});

// ─── Product by Customer (Family) ────────────────────────────────────────────

class ProductByCustomerNotifier
    extends FamilyAsyncNotifier<List<ProductModel>, int> {
  @override
  Future<List<ProductModel>> build(int arg) async {
    final repo = ref.read(productRepositoryProvider);
    return repo.getProductsByCustomer(arg);
  }

  Future<void> refresh() async {
    state = const AsyncValue.loading();
    state = await AsyncValue.guard(() async {
      final repo = ref.read(productRepositoryProvider);
      return repo.getProductsByCustomer(arg);
    });
  }
}

/// Provider produk difilter by customer — digunakan di form admin (ParameterScreen).
final productByCustomerProvider = AsyncNotifierProvider.family<
    ProductByCustomerNotifier, List<ProductModel>, int>(
  ProductByCustomerNotifier.new,
);
