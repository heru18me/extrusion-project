import 'package:dio/dio.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../core/constants/app_colors.dart';
import '../../../providers/auth_provider.dart';
import '../../../providers/customer_provider.dart';
import '../../../providers/product_provider.dart';

class ProductScreen extends ConsumerStatefulWidget {
  const ProductScreen({super.key});

  @override
  ConsumerState<ProductScreen> createState() => _ProductScreenState();
}

class _ProductScreenState extends ConsumerState<ProductScreen> {
  int? _selectedCustomerId;

  @override
  Widget build(BuildContext context) {
    final isDark = Theme.of(context).brightness == Brightness.dark;

    final productsAsync = _selectedCustomerId == null
        ? ref.watch(productListProvider)
        : ref.watch(productByCustomerProvider(_selectedCustomerId!));

    return Scaffold(
      backgroundColor:
          isDark ? AppColors.darkBackground : AppColors.lightBackground,
      body: CustomScrollView(
        slivers: [
          _buildAppBar(isDark),
          _buildFilterBar(),
          ...productsAsync.when(
            skipLoadingOnReload: true,
            data: (products) => _buildList(products),
            loading: () => [_buildSkeleton()],
            error: (_, _) => [_buildError(context)],
          ),
        ],
      ),
      bottomNavigationBar: _buildBottomNav(context),
    );
  }

  SliverAppBar _buildAppBar(bool isDark) {
    return SliverAppBar(
      expandedHeight: 100,
      pinned: true,
      backgroundColor: Colors.transparent,
      surfaceTintColor: Colors.transparent,
      elevation: 0,
      automaticallyImplyLeading: false,
      titleSpacing: 16,
      title: const Text(
        'Products',
        style: TextStyle(
          color: Colors.white,
          fontSize: 20,
          fontWeight: FontWeight.bold,
        ),
      ),
      actions: [
        IconButton(
          icon: const Icon(Icons.upload_file_outlined, color: Colors.white),
          tooltip: 'Import from Excel',
          onPressed: _handleImport,
        ),
        IconButton(
          icon: const Icon(Icons.add_outlined, color: Colors.white),
          tooltip: 'Add product',
          onPressed: _showAddSheet,
        ),
        const SizedBox(width: 4),
      ],
      flexibleSpace: _ProductAppBarBg(isDark: isDark),
    );
  }

  Widget _buildFilterBar() {
    final customersAsync = ref.watch(customerListProvider);

    return SliverToBoxAdapter(
      child: customersAsync.when(
        data: (customers) => SizedBox(
          height: 48,
          child: ListView(
            scrollDirection: Axis.horizontal,
            padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 6),
            children: [
              _FilterChip(
                label: 'All',
                selected: _selectedCustomerId == null,
                onTap: () => setState(() => _selectedCustomerId = null),
              ),
              const SizedBox(width: 6),
              ...customers.map(
                (c) => Padding(
                  padding: const EdgeInsets.only(right: 6),
                  child: _FilterChip(
                    label: c.name,
                    selected: _selectedCustomerId == c.id,
                    onTap: () => setState(() => _selectedCustomerId = c.id),
                  ),
                ),
              ),
            ],
          ),
        ),
        loading: () => const SizedBox(height: 48),
        error: (_, _) => const SizedBox(height: 48),
      ),
    );
  }

  List<Widget> _buildList(List<ProductModel> products) {
    if (products.isEmpty) {
      return [
        SliverFillRemaining(
          child: Center(
            child: Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                Icon(
                  Icons.inventory_2_outlined,
                  size: 64,
                  color: AppColors.lightTextHint,
                ),
                const SizedBox(height: 16),
                const Text('No products found'),
                if (_selectedCustomerId == null) ...[
                  const SizedBox(height: 8),
                  const Text(
                    'Import from Excel to add products',
                    style: TextStyle(
                      fontSize: 13,
                      color: AppColors.lightTextSecondary,
                    ),
                  ),
                ] else ...[
                  const SizedBox(height: 8),
                  const Text(
                    'No products for this customer',
                    style: TextStyle(
                      fontSize: 13,
                      color: AppColors.lightTextSecondary,
                    ),
                  ),
                ],
              ],
            ),
          ),
        ),
      ];
    }
    return [
      SliverPadding(
        padding: const EdgeInsets.fromLTRB(0, 4, 0, 100),
        sliver: SliverList(
          delegate: SliverChildBuilderDelegate(
            (_, index) => _ProductCard(
              product: products[index],
              onEdit: () => _showEditSheet(products[index]),
              onToggle: () => _handleToggle(products[index]),
            ),
            childCount: products.length,
          ),
        ),
      ),
    ];
  }

  Widget _buildSkeleton() {
    return SliverList(
      delegate: SliverChildBuilderDelegate(
        (_, _) => const _ProductCardSkeleton(),
        childCount: 6,
      ),
    );
  }

  Widget _buildError(BuildContext context) {
    return SliverFillRemaining(
      child: Center(
        child: Column(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            Icon(
              Icons.wifi_off,
              size: 64,
              color: AppColors.noData.withValues(alpha: 0.5),
            ),
            const SizedBox(height: 16),
            Text(
              'Connection error. Please try again',
              style: Theme.of(context).textTheme.titleMedium,
              textAlign: TextAlign.center,
            ),
            const SizedBox(height: 24),
            FilledButton(
              onPressed: () {
                ref.invalidate(productListProvider);
                if (_selectedCustomerId != null) {
                  ref.invalidate(
                    productByCustomerProvider(_selectedCustomerId!),
                  );
                }
              },
              child: const Text('Retry'),
            ),
          ],
        ),
      ),
    );
  }

  void _showAddSheet() {
    showModalBottomSheet<void>(
      context: context,
      isScrollControlled: true,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(20)),
      ),
      builder: (_) => _ProductFormSheet(
        onSaved: () {
          ref.invalidate(productListProvider);
          ref.invalidate(productByCustomerProvider);
          if (mounted) {
            ScaffoldMessenger.of(context).showSnackBar(
              const SnackBar(content: Text('Data saved successfully')),
            );
          }
        },
      ),
    );
  }

  void _showEditSheet(ProductModel product) {
    showModalBottomSheet<void>(
      context: context,
      isScrollControlled: true,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(20)),
      ),
      builder: (_) => _ProductFormSheet(
        product: product,
        onSaved: () {
          ref.invalidate(productListProvider);
          ref.invalidate(productByCustomerProvider);
          if (mounted) {
            ScaffoldMessenger.of(context).showSnackBar(
              const SnackBar(content: Text('Data saved successfully')),
            );
          }
        },
      ),
    );
  }

  Future<void> _handleToggle(ProductModel product) async {
    try {
      final repo = ref.read(productRepositoryProvider);
      await repo.toggleProduct(product.id);
      ref.invalidate(productListProvider);
      ref.invalidate(productByCustomerProvider);
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(
              product.isActive ? 'Product deactivated' : 'Product activated',
            ),
          ),
        );
      }
    } on DioException {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(content: Text('Connection error. Please try again')),
        );
      }
    }
  }

  void _handleImport() {
    ScaffoldMessenger.of(context).showSnackBar(
      const SnackBar(
        content: Text(
          'File import not supported on this device. Use the web dashboard to import products.',
        ),
        duration: Duration(seconds: 4),
      ),
    );
  }

  NavigationBar _buildBottomNav(BuildContext context) {
    return NavigationBar(
      height: 62,
      selectedIndex: 4,
      indicatorColor: AppColors.primary.withValues(alpha: 0.15),
      onDestinationSelected: (index) {
        switch (index) {
          case 0:
            context.go('/admin/home');
          case 1:
            context.go('/admin/engineering');
          case 2:
            context.go('/admin/history');
          case 3:
            context.go('/admin/setting');
          case 4:
            _showMoreMenu(context);
        }
      },
      destinations: const [
        NavigationDestination(
          icon: Icon(Icons.home_outlined),
          selectedIcon: Icon(Icons.home),
          label: 'Home',
        ),
        NavigationDestination(
          icon: Icon(Icons.engineering_outlined),
          selectedIcon: Icon(Icons.engineering),
          label: 'Engineering',
        ),
        NavigationDestination(
          icon: Icon(Icons.history_outlined),
          selectedIcon: Icon(Icons.history),
          label: 'History',
        ),
        NavigationDestination(
          icon: Icon(Icons.settings_outlined),
          selectedIcon: Icon(Icons.settings),
          label: 'Settings',
        ),
        NavigationDestination(
          icon: Icon(Icons.more_horiz),
          label: 'More',
        ),
      ],
    );
  }

  void _showMoreMenu(BuildContext context) {
    showModalBottomSheet<void>(
      context: context,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(20)),
      ),
      builder: (sheetCtx) => SafeArea(
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            const SizedBox(height: 8),
            Container(
              width: 40,
              height: 4,
              decoration: BoxDecoration(
                color: Colors.grey.shade300,
                borderRadius: BorderRadius.circular(2),
              ),
            ),
            const SizedBox(height: 8),
            ListTile(
              leading: const Icon(Icons.tune_outlined),
              title: const Text('Parameters'),
              onTap: () {
                Navigator.pop(sheetCtx);
                context.push('/admin/parameter');
              },
            ),
            ListTile(
              leading: const Icon(
                Icons.inventory_2,
                color: AppColors.primary,
              ),
              title: const Text(
                'Products',
                style: TextStyle(
                  fontWeight: FontWeight.w600,
                  color: AppColors.primary,
                ),
              ),
              onTap: () => Navigator.pop(sheetCtx),
            ),
            ListTile(
              leading: const Icon(Icons.business_outlined),
              title: const Text('Customers'),
              onTap: () {
                Navigator.pop(sheetCtx);
                context.push('/admin/customer');
              },
            ),
            ListTile(
              leading: const Icon(Icons.people_outline),
              title: const Text('Users'),
              onTap: () {
                Navigator.pop(sheetCtx);
                context.push('/admin/user');
              },
            ),
            const Divider(),
            ListTile(
              leading: const Icon(Icons.logout, color: AppColors.error),
              title: const Text(
                'Sign out',
                style: TextStyle(color: AppColors.error),
              ),
              onTap: () async {
                Navigator.pop(sheetCtx);
                await ref.read(authProvider.notifier).logout();
                if (mounted && context.mounted) {
                  context.go('/');
                }
              },
            ),
            const SizedBox(height: 8),
          ],
        ),
      ),
    );
  }
}

// ─── App Bar Background ───────────────────────────────────────────────────────

class _ProductAppBarBg extends StatelessWidget {
  final bool isDark;

  const _ProductAppBarBg({required this.isDark});

  @override
  Widget build(BuildContext context) {
    return Stack(
      children: [
        Container(
          decoration: BoxDecoration(
            gradient: LinearGradient(
              begin: Alignment.topLeft,
              end: Alignment.bottomRight,
              colors: isDark
                  ? [const Color(0xFF0D1B2A), const Color(0xFF1A3050)]
                  : [AppColors.primary, const Color(0xFF0D47A1)],
            ),
          ),
        ),
        Positioned.fill(
          child: Align(
            alignment: Alignment.centerRight,
            child: Padding(
              padding: const EdgeInsets.only(right: 16),
              child: Icon(
                Icons.inventory_2_outlined,
                size: 60,
                color: Colors.white.withValues(alpha: 0.07),
              ),
            ),
          ),
        ),
      ],
    );
  }
}

// ─── Filter Chip ──────────────────────────────────────────────────────────────

class _FilterChip extends StatelessWidget {
  final String label;
  final bool selected;
  final VoidCallback onTap;

  const _FilterChip({
    required this.label,
    required this.selected,
    required this.onTap,
  });

  @override
  Widget build(BuildContext context) {
    return GestureDetector(
      onTap: onTap,
      child: AnimatedContainer(
        duration: const Duration(milliseconds: 150),
        padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 6),
        decoration: BoxDecoration(
          color: selected ? AppColors.primary : Colors.transparent,
          border: Border.all(
            color: selected
                ? AppColors.primary
                : AppColors.lightBorder,
          ),
          borderRadius: BorderRadius.circular(20),
        ),
        child: Text(
          label,
          style: TextStyle(
            fontSize: 13,
            fontWeight: selected ? FontWeight.w600 : FontWeight.normal,
            color: selected ? Colors.white : null,
          ),
        ),
      ),
    );
  }
}

// ─── Product Card ─────────────────────────────────────────────────────────────

class _ProductCard extends StatelessWidget {
  final ProductModel product;
  final VoidCallback onEdit;
  final VoidCallback onToggle;

  const _ProductCard({
    required this.product,
    required this.onEdit,
    required this.onToggle,
  });

  @override
  Widget build(BuildContext context) {
    final isDark = Theme.of(context).brightness == Brightness.dark;

    return Card(
      margin: const EdgeInsets.fromLTRB(12, 0, 12, 8),
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(12),
        side: BorderSide(
          color: isDark ? AppColors.darkBorder : AppColors.lightBorder,
        ),
      ),
      elevation: 0,
      color: isDark ? AppColors.darkSurface : AppColors.lightSurface,
      child: Padding(
        padding: const EdgeInsets.fromLTRB(12, 10, 4, 10),
        child: Row(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                mainAxisSize: MainAxisSize.min,
                children: [
                  _buildHeader(isDark),
                  const SizedBox(height: 4),
                  if (product.customerName != null) _buildCustomerRow(isDark),
                  const SizedBox(height: 6),
                  _buildSpecsRow(isDark),
                  if (product.lengthPerRoll != null) ...[
                    const SizedBox(height: 4),
                    Text(
                      '${product.lengthPerRoll!.toStringAsFixed(0)} m/roll',
                      style: TextStyle(
                        fontSize: 12,
                        color: isDark
                            ? AppColors.darkTextSecondary
                            : AppColors.lightTextSecondary,
                      ),
                    ),
                  ],
                ],
              ),
            ),
            PopupMenuButton<String>(
              icon: Icon(
                Icons.more_vert,
                color: isDark
                    ? AppColors.darkTextSecondary
                    : AppColors.lightTextSecondary,
              ),
              itemBuilder: (_) => [
                const PopupMenuItem(value: 'edit', child: Text('Edit')),
                PopupMenuItem(
                  value: 'toggle',
                  child: Text(product.isActive ? 'Deactivate' : 'Activate'),
                ),
              ],
              onSelected: (value) {
                if (value == 'edit') onEdit();
                if (value == 'toggle') onToggle();
              },
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildHeader(bool isDark) {
    return Row(
      children: [
        Expanded(
          child: Text(
            product.itemName,
            style: TextStyle(
              fontSize: 15,
              fontWeight: FontWeight.bold,
              color:
                  isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary,
            ),
          ),
        ),
        const SizedBox(width: 6),
        if (product.revision.isNotEmpty)
          Container(
            padding: const EdgeInsets.symmetric(horizontal: 7, vertical: 2),
            decoration: BoxDecoration(
              color: AppColors.primary.withValues(alpha: 0.12),
              borderRadius: BorderRadius.circular(8),
              border: Border.all(
                color: AppColors.primary.withValues(alpha: 0.3),
              ),
            ),
            child: Text(
              'Rev. ${product.revision}',
              style: const TextStyle(
                fontSize: 10,
                fontWeight: FontWeight.w600,
                color: AppColors.primary,
              ),
            ),
          ),
        const SizedBox(width: 4),
        _ActiveBadge(isActive: product.isActive),
        const SizedBox(width: 4),
      ],
    );
  }

  Widget _buildCustomerRow(bool isDark) {
    return Row(
      children: [
        Icon(
          Icons.business_outlined,
          size: 12,
          color:
              isDark ? AppColors.darkTextSecondary : AppColors.lightTextSecondary,
        ),
        const SizedBox(width: 4),
        Flexible(
          child: Text(
            product.customerName!,
            style: TextStyle(
              fontSize: 12,
              color: isDark
                  ? AppColors.darkTextSecondary
                  : AppColors.lightTextSecondary,
            ),
            overflow: TextOverflow.ellipsis,
          ),
        ),
      ],
    );
  }

  Widget _buildSpecsRow(bool isDark) {
    final specs = [
      '${product.layer}L',
      '${product.thickness.toStringAsFixed(0)}µm',
      '${product.width.toStringAsFixed(0)}mm',
      product.plasticType,
    ];

    return Wrap(
      spacing: 4,
      runSpacing: 4,
      children: specs
          .map(
            (s) => Container(
              padding: const EdgeInsets.symmetric(horizontal: 7, vertical: 2),
              decoration: BoxDecoration(
                color: isDark ? AppColors.darkBorder : AppColors.lightBorder,
                borderRadius: BorderRadius.circular(6),
              ),
              child: Text(
                s,
                style: TextStyle(
                  fontSize: 11,
                  color: isDark
                      ? AppColors.darkTextSecondary
                      : AppColors.lightTextSecondary,
                ),
              ),
            ),
          )
          .toList(),
    );
  }
}

// ─── Active Badge ─────────────────────────────────────────────────────────────

class _ActiveBadge extends StatelessWidget {
  final bool isActive;

  const _ActiveBadge({required this.isActive});

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 7, vertical: 2),
      decoration: BoxDecoration(
        color: isActive
            ? AppColors.success.withValues(alpha: 0.12)
            : AppColors.error.withValues(alpha: 0.12),
        borderRadius: BorderRadius.circular(10),
      ),
      child: Text(
        isActive ? 'Active' : 'Inactive',
        style: TextStyle(
          fontSize: 10,
          fontWeight: FontWeight.w600,
          color: isActive ? AppColors.success : AppColors.error,
        ),
      ),
    );
  }
}

// ─── Product Card Skeleton ────────────────────────────────────────────────────

class _ProductCardSkeleton extends StatelessWidget {
  const _ProductCardSkeleton();

  @override
  Widget build(BuildContext context) {
    final isDark = Theme.of(context).brightness == Brightness.dark;
    final shimmer = isDark ? AppColors.darkBorder : AppColors.lightBorder;

    return Card(
      margin: const EdgeInsets.fromLTRB(12, 0, 12, 8),
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
      elevation: 0,
      color: isDark ? AppColors.darkSurface : AppColors.lightSurface,
      child: Padding(
        padding: const EdgeInsets.all(12),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          mainAxisSize: MainAxisSize.min,
          children: [
            Row(
              children: [
                Container(
                  height: 15,
                  width: 140,
                  decoration: BoxDecoration(
                    color: shimmer,
                    borderRadius: BorderRadius.circular(4),
                  ),
                ),
                const Spacer(),
                Container(
                  height: 20,
                  width: 48,
                  decoration: BoxDecoration(
                    color: shimmer,
                    borderRadius: BorderRadius.circular(8),
                  ),
                ),
                const SizedBox(width: 4),
                Container(
                  height: 20,
                  width: 48,
                  decoration: BoxDecoration(
                    color: shimmer,
                    borderRadius: BorderRadius.circular(10),
                  ),
                ),
              ],
            ),
            const SizedBox(height: 6),
            Container(
              height: 12,
              width: 100,
              decoration: BoxDecoration(
                color: shimmer,
                borderRadius: BorderRadius.circular(4),
              ),
            ),
            const SizedBox(height: 6),
            Wrap(
              spacing: 4,
              children: List.generate(
                4,
                (_) => Container(
                  height: 20,
                  width: 44,
                  margin: const EdgeInsets.only(bottom: 4),
                  decoration: BoxDecoration(
                    color: shimmer,
                    borderRadius: BorderRadius.circular(6),
                  ),
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }
}

// ─── Product Form Sheet ───────────────────────────────────────────────────────

class _ProductFormSheet extends ConsumerStatefulWidget {
  final ProductModel? product;
  final VoidCallback onSaved;

  const _ProductFormSheet({this.product, required this.onSaved});

  @override
  ConsumerState<_ProductFormSheet> createState() => _ProductFormSheetState();
}

class _ProductFormSheetState extends ConsumerState<_ProductFormSheet> {
  final _formKey = GlobalKey<FormState>();
  int? _selectedCustomerId;
  late final TextEditingController _itemNameCtrl;
  late final TextEditingController _revisionCtrl;
  late final TextEditingController _layerCtrl;
  late final TextEditingController _densityCtrl;
  late final TextEditingController _thicknessCtrl;
  late final TextEditingController _widthCtrl;
  late final TextEditingController _lengthCtrl;
  late final TextEditingController _plasticTypeCtrl;
  bool _isLoading = false;
  Map<String, String> _fieldErrors = {};

  bool get _isEdit => widget.product != null;

  @override
  void initState() {
    super.initState();
    final p = widget.product;
    _selectedCustomerId = p?.customerId;
    _itemNameCtrl = TextEditingController(text: p?.itemName ?? '');
    _revisionCtrl = TextEditingController(text: p?.revision ?? '');
    _layerCtrl =
        TextEditingController(text: p != null ? p.layer.toString() : '');
    _densityCtrl = TextEditingController(
      text: p != null ? p.density.toStringAsFixed(2) : '',
    );
    _thicknessCtrl = TextEditingController(
      text: p != null ? p.thickness.toStringAsFixed(0) : '',
    );
    _widthCtrl = TextEditingController(
      text: p != null ? p.width.toStringAsFixed(0) : '',
    );
    _lengthCtrl = TextEditingController(
      text: p?.lengthPerRoll != null
          ? p!.lengthPerRoll!.toStringAsFixed(0)
          : '',
    );
    _plasticTypeCtrl = TextEditingController(text: p?.plasticType ?? 'PE');
  }

  @override
  void dispose() {
    _itemNameCtrl.dispose();
    _revisionCtrl.dispose();
    _layerCtrl.dispose();
    _densityCtrl.dispose();
    _thicknessCtrl.dispose();
    _widthCtrl.dispose();
    _lengthCtrl.dispose();
    _plasticTypeCtrl.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final bottomInset = MediaQuery.viewInsetsOf(context).bottom;
    final customersAsync = ref.watch(customerListProvider);

    return Padding(
      padding: EdgeInsets.only(bottom: bottomInset),
      child: SingleChildScrollView(
        child: Padding(
          padding: const EdgeInsets.fromLTRB(20, 16, 20, 24),
          child: Form(
            key: _formKey,
            child: Column(
              mainAxisSize: MainAxisSize.min,
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Center(
                  child: Container(
                    width: 40,
                    height: 4,
                    margin: const EdgeInsets.only(bottom: 16),
                    decoration: BoxDecoration(
                      color: Colors.grey.shade300,
                      borderRadius: BorderRadius.circular(2),
                    ),
                  ),
                ),
                Text(
                  _isEdit ? 'Edit product' : 'Add product',
                  style: Theme.of(context)
                      .textTheme
                      .titleLarge
                      ?.copyWith(fontWeight: FontWeight.bold),
                ),
                const SizedBox(height: 20),

                // Customer dropdown
                customersAsync.when(
                  data: (customers) => DropdownButtonFormField<int>(
                    initialValue: customers.any((c) => c.id == _selectedCustomerId)
                        ? _selectedCustomerId
                        : null,
                    decoration: InputDecoration(
                      labelText: 'Customer',
                      hintText: 'Select customer',
                      border: const OutlineInputBorder(),
                      errorText: _fieldErrors['customer_id'],
                    ),
                    items: customers
                        .map(
                          (c) => DropdownMenuItem(
                            value: c.id,
                            child: Text(c.name),
                          ),
                        )
                        .toList(),
                    onChanged: (v) => setState(() => _selectedCustomerId = v),
                    validator: (_) => _selectedCustomerId == null
                        ? 'This field is required'
                        : null,
                  ),
                  loading: () => const LinearProgressIndicator(),
                  error: (_, _) => const Text('Failed to load customers'),
                ),
                const SizedBox(height: 14),

                _buildTextField(
                  controller: _itemNameCtrl,
                  label: 'Item name',
                  hint: 'Enter product name',
                  errorKey: 'item_name',
                ),
                const SizedBox(height: 14),
                _buildTextField(
                  controller: _revisionCtrl,
                  label: 'Revision',
                  hint: 'e.g. A, B, 1, 2',
                  errorKey: 'revision',
                ),
                const SizedBox(height: 14),
                _buildNumericField(
                  controller: _layerCtrl,
                  label: 'Layers',
                  errorKey: 'layer',
                  isDecimal: false,
                ),
                const SizedBox(height: 14),
                _buildNumericField(
                  controller: _densityCtrl,
                  label: 'Density (g/cm³)',
                  errorKey: 'density',
                  isDecimal: true,
                ),
                const SizedBox(height: 14),
                _buildNumericField(
                  controller: _thicknessCtrl,
                  label: 'Thickness (µm)',
                  errorKey: 'thickness',
                  isDecimal: true,
                ),
                const SizedBox(height: 14),
                _buildNumericField(
                  controller: _widthCtrl,
                  label: 'Width (mm)',
                  errorKey: 'width',
                  isDecimal: true,
                ),
                const SizedBox(height: 14),
                _buildNumericField(
                  controller: _lengthCtrl,
                  label: 'Length per roll (m)',
                  errorKey: 'length_per_roll',
                  isDecimal: true,
                  required: false,
                ),
                const SizedBox(height: 14),
                _buildTextField(
                  controller: _plasticTypeCtrl,
                  label: 'Plastic type',
                  hint: 'e.g. PE, PP',
                  errorKey: 'plastic_type',
                ),
                const SizedBox(height: 24),
                Row(
                  children: [
                    Expanded(
                      child: OutlinedButton(
                        onPressed:
                            _isLoading ? null : () => Navigator.pop(context),
                        child: const Text('Cancel'),
                      ),
                    ),
                    const SizedBox(width: 12),
                    Expanded(
                      child: FilledButton(
                        onPressed: _isLoading ? null : _submit,
                        style: FilledButton.styleFrom(
                          backgroundColor: AppColors.primary,
                        ),
                        child: _isLoading
                            ? const SizedBox(
                                width: 20,
                                height: 20,
                                child: CircularProgressIndicator(
                                  strokeWidth: 2,
                                  color: Colors.white,
                                ),
                              )
                            : const Text('Save product'),
                      ),
                    ),
                  ],
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }

  Widget _buildTextField({
    required TextEditingController controller,
    required String label,
    required String hint,
    required String errorKey,
    bool required = true,
  }) {
    return TextFormField(
      controller: controller,
      decoration: InputDecoration(
        labelText: label,
        hintText: hint,
        border: const OutlineInputBorder(),
        errorText: _fieldErrors[errorKey],
      ),
      validator: required
          ? (v) => (v == null || v.trim().isEmpty)
              ? 'This field is required'
              : null
          : null,
      onChanged: (_) {
        if (_fieldErrors.containsKey(errorKey)) {
          setState(() => _fieldErrors.remove(errorKey));
        }
      },
    );
  }

  Widget _buildNumericField({
    required TextEditingController controller,
    required String label,
    required String errorKey,
    required bool isDecimal,
    bool required = true,
  }) {
    return TextFormField(
      controller: controller,
      decoration: InputDecoration(
        labelText: label,
        border: const OutlineInputBorder(),
        errorText: _fieldErrors[errorKey],
      ),
      keyboardType: isDecimal
          ? const TextInputType.numberWithOptions(decimal: true)
          : TextInputType.number,
      validator: (v) {
        if (required && (v == null || v.trim().isEmpty)) {
          return 'This field is required';
        }
        if (v != null && v.trim().isNotEmpty) {
          final parsed = double.tryParse(v.trim());
          if (parsed == null) return 'Invalid format';
        }
        return null;
      },
      onChanged: (_) {
        if (_fieldErrors.containsKey(errorKey)) {
          setState(() => _fieldErrors.remove(errorKey));
        }
      },
    );
  }

  Future<void> _submit() async {
    if (!_formKey.currentState!.validate()) return;
    setState(() {
      _isLoading = true;
      _fieldErrors = {};
    });

    try {
      final repo = ref.read(productRepositoryProvider);
      final body = <String, dynamic>{
        'customer_id': _selectedCustomerId,
        'item_name': _itemNameCtrl.text.trim(),
        'revision': _revisionCtrl.text.trim(),
        'layer': int.parse(_layerCtrl.text.trim()),
        'density': double.parse(_densityCtrl.text.trim()),
        'thickness': double.parse(_thicknessCtrl.text.trim()),
        'width': double.parse(_widthCtrl.text.trim()),
        'plastic_type': _plasticTypeCtrl.text.trim(),
        if (_lengthCtrl.text.trim().isNotEmpty)
          'length_per_roll': double.parse(_lengthCtrl.text.trim()),
      };

      if (_isEdit) {
        await repo.updateProduct(widget.product!.id, body);
      } else {
        await repo.createProduct(body);
      }

      if (mounted) {
        Navigator.pop(context);
        widget.onSaved();
      }
    } on DioException catch (e) {
      if (e.response?.statusCode == 422) {
        final errors = e.response?.data['errors'] as Map<String, dynamic>?;
        if (errors != null && mounted) {
          setState(() {
            _fieldErrors = errors.map(
              (k, v) => MapEntry(k, (v as List).first.toString()),
            );
          });
        }
      } else {
        if (mounted) {
          ScaffoldMessenger.of(context).showSnackBar(
            const SnackBar(
              content: Text('Connection error. Please try again'),
            ),
          );
        }
      }
    } finally {
      if (mounted) setState(() => _isLoading = false);
    }
  }
}
