import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../core/constants/app_colors.dart';
import '../../../data/models/machine_log_model.dart';
import '../../../providers/auth_provider.dart';
import '../../../providers/customer_provider.dart';
import '../../../providers/log_provider.dart';
import '../../../providers/machine_provider.dart';
import '../../shared/widgets/machine_status_badge.dart';

class HistoryScreen extends ConsumerStatefulWidget {
  const HistoryScreen({super.key});

  @override
  ConsumerState<HistoryScreen> createState() => _HistoryScreenState();
}

class _HistoryScreenState extends ConsumerState<HistoryScreen> {
  DateTime _dateFrom = DateTime.now().subtract(const Duration(days: 7));
  DateTime _dateTo = DateTime.now();
  int? _machineId;
  String? _machineNumber;
  int? _customerId;
  String? _customerName;
  int? _shift;
  bool _showFilter = false;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) => _applyFilter());
  }

  void _applyFilter() {
    ref.read(logHistoryProvider.notifier).applyFilter(
          machineId: _machineId,
          customerId: _customerId,
          shift: _shift,
          dateFrom: _dateFrom,
          dateTo: _dateTo,
        );
  }

  void _resetFilter() {
    setState(() {
      _machineId = null;
      _machineNumber = null;
      _customerId = null;
      _customerName = null;
      _shift = null;
      _dateFrom = DateTime.now().subtract(const Duration(days: 7));
      _dateTo = DateTime.now();
    });
    _applyFilter();
  }

  bool get _hasActiveFilter =>
      _machineId != null || _customerId != null || _shift != null;

  bool get _rangeExceeds31 =>
      _dateTo.difference(_dateFrom).inDays.abs() > 31;

  String _fmtDate(DateTime dt) {
    final d = dt.day.toString().padLeft(2, '0');
    final m = dt.month.toString().padLeft(2, '0');
    return '$d/$m/${dt.year}';
  }

  String _fmtDateForApi(DateTime dt) {
    final y = dt.year;
    final m = dt.month.toString().padLeft(2, '0');
    final d = dt.day.toString().padLeft(2, '0');
    return '$y-$m-$d';
  }

  Future<void> _pickDate({required bool isFrom}) async {
    final picked = await showDatePicker(
      context: context,
      initialDate: isFrom ? _dateFrom : _dateTo,
      firstDate: DateTime(2024),
      lastDate: DateTime.now(),
    );
    if (picked == null) return;
    setState(() {
      if (isFrom) {
        _dateFrom = picked;
        if (_dateTo.isBefore(_dateFrom)) _dateTo = _dateFrom;
      } else {
        _dateTo = picked;
        if (_dateFrom.isAfter(_dateTo)) _dateFrom = _dateTo;
      }
    });
  }

  void _handleExport(String type) {
    if (_rangeExceeds31) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(
          content: Text('Maximum export range is 31 days'),
          backgroundColor: AppColors.error,
        ),
      );
      return;
    }
    final params = <String, dynamic>{
      'date_from': _fmtDateForApi(_dateFrom),
      'date_to': _fmtDateForApi(_dateTo),
    };
    if (_machineId != null) params['machine_id'] = _machineId;
    if (_customerId != null) params['customer_id'] = _customerId;
    if (_shift != null) params['shift'] = _shift;

    ref.read(logHistoryProvider.notifier).export(
          type,
          params,
          onSuccess: () {
            if (!mounted) return;
            ScaffoldMessenger.of(context).showSnackBar(
              const SnackBar(
                content: Text('Export ready. Download will start shortly'),
              ),
            );
          },
          onError: () {
            if (!mounted) return;
            ScaffoldMessenger.of(context).showSnackBar(
              const SnackBar(
                content: Text('Connection error. Please try again'),
                backgroundColor: AppColors.error,
              ),
            );
          },
        );
  }

  @override
  Widget build(BuildContext context) {
    final isDark = Theme.of(context).brightness == Brightness.dark;
    final logHistoryAsync = ref.watch(logHistoryProvider);

    return Scaffold(
      backgroundColor:
          isDark ? AppColors.darkBackground : AppColors.lightBackground,
      body: CustomScrollView(
        slivers: [
          _buildSliverAppBar(isDark),
          if (_showFilter)
            SliverToBoxAdapter(child: _buildFilterPanel(isDark)),
          if (_hasActiveFilter)
            SliverToBoxAdapter(child: _buildActiveChips(isDark)),
          ..._buildContentSlivers(logHistoryAsync, isDark),
        ],
      ),
      bottomNavigationBar: _buildBottomNav(context),
    );
  }

  // ─── AppBar ────────────────────────────────────────────────────────────────

  Widget _buildSliverAppBar(bool isDark) {
    return SliverAppBar(
      expandedHeight: 100,
      pinned: true,
      backgroundColor: Colors.transparent,
      surfaceTintColor: Colors.transparent,
      elevation: 0,
      automaticallyImplyLeading: false,
      titleSpacing: 16,
      title: const Text(
        'History',
        style: TextStyle(
          color: Colors.white,
          fontSize: 20,
          fontWeight: FontWeight.bold,
        ),
      ),
      actions: [
        IconButton(
          icon: Icon(
            _showFilter ? Icons.filter_alt : Icons.filter_alt_outlined,
            color: Colors.white,
          ),
          onPressed: () => setState(() => _showFilter = !_showFilter),
        ),
        PopupMenuButton<String>(
          icon: const Icon(Icons.download_outlined, color: Colors.white),
          onSelected: _handleExport,
          itemBuilder: (_) => const [
            PopupMenuItem(value: 'pdf', child: Text('Export PDF')),
            PopupMenuItem(value: 'excel', child: Text('Export Excel')),
          ],
        ),
        const SizedBox(width: 4),
      ],
      flexibleSpace: _AppBarBackground(isDark: isDark),
    );
  }

  // ─── Filter Panel ──────────────────────────────────────────────────────────

  Widget _buildFilterPanel(bool isDark) {
    final borderColor =
        isDark ? AppColors.darkBorder : AppColors.lightBorder;
    final surfaceColor =
        isDark ? AppColors.darkSurface : AppColors.lightSurface;

    final machinesAsync = ref.watch(machineListProvider);
    final customersAsync = ref.watch(customerListProvider);

    return Padding(
      padding: const EdgeInsets.fromLTRB(12, 8, 12, 0),
      child: Container(
        padding: const EdgeInsets.all(16),
        decoration: BoxDecoration(
          color: surfaceColor,
          borderRadius: BorderRadius.circular(14),
          border: Border.all(color: borderColor),
        ),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            // Date row
            Row(
              children: [
                Expanded(child: _buildDateTile('From', _dateFrom, isFrom: true, isDark: isDark)),
                const SizedBox(width: 12),
                Expanded(child: _buildDateTile('To', _dateTo, isFrom: false, isDark: isDark)),
              ],
            ),
            if (_rangeExceeds31) ...[
              const SizedBox(height: 8),
              const Row(
                mainAxisSize: MainAxisSize.min,
                children: [
                  Icon(Icons.warning_amber, size: 14, color: AppColors.error),
                  SizedBox(width: 4),
                  Expanded(
                    child: Text(
                      'Maximum export range is 31 days',
                      style: TextStyle(fontSize: 12, color: AppColors.error),
                    ),
                  ),
                ],
              ),
            ],
            const SizedBox(height: 12),

            // Machine dropdown
            DropdownButtonFormField<int?>(
              key: ValueKey(_machineId),
              initialValue: _machineId,
              decoration: InputDecoration(
                labelText: 'Machine',
                isDense: true,
                border: OutlineInputBorder(
                  borderRadius: BorderRadius.circular(8),
                  borderSide: BorderSide(color: borderColor),
                ),
                enabledBorder: OutlineInputBorder(
                  borderRadius: BorderRadius.circular(8),
                  borderSide: BorderSide(color: borderColor),
                ),
                contentPadding:
                    const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
              ),
              items: [
                const DropdownMenuItem<int?>(
                  value: null,
                  child: Text('All machines'),
                ),
                ...machinesAsync.valueOrNull?.map((m) => DropdownMenuItem<int?>(
                          value: m.id,
                          child: Text(m.machineNumber),
                        )) ??
                    [],
              ],
              onChanged: (val) {
                final machine = machinesAsync.valueOrNull
                    ?.where((m) => m.id == val)
                    .firstOrNull;
                setState(() {
                  _machineId = val;
                  _machineNumber = machine?.machineNumber;
                });
              },
            ),
            const SizedBox(height: 12),

            // Customer dropdown
            DropdownButtonFormField<int?>(
              key: ValueKey(_customerId),
              initialValue: _customerId,
              decoration: InputDecoration(
                labelText: 'Customer',
                isDense: true,
                border: OutlineInputBorder(
                  borderRadius: BorderRadius.circular(8),
                  borderSide: BorderSide(color: borderColor),
                ),
                enabledBorder: OutlineInputBorder(
                  borderRadius: BorderRadius.circular(8),
                  borderSide: BorderSide(color: borderColor),
                ),
                contentPadding:
                    const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
              ),
              items: [
                const DropdownMenuItem<int?>(
                  value: null,
                  child: Text('All customers'),
                ),
                ...customersAsync.valueOrNull?.map((c) => DropdownMenuItem<int?>(
                          value: c.id,
                          child: Text(c.name),
                        )) ??
                    [],
              ],
              onChanged: (val) {
                final customer = customersAsync.valueOrNull
                    ?.where((c) => c.id == val)
                    .firstOrNull;
                setState(() {
                  _customerId = val;
                  _customerName = customer?.name;
                });
              },
            ),
            const SizedBox(height: 12),

            // Shift chips
            Text(
              'Shift',
              style: TextStyle(
                fontSize: 12,
                color: isDark
                    ? AppColors.darkTextSecondary
                    : AppColors.lightTextSecondary,
              ),
            ),
            const SizedBox(height: 6),
            Row(
              children: [
                _ShiftChip(
                  label: 'All shifts',
                  selected: _shift == null,
                  onTap: () => setState(() => _shift = null),
                ),
                const SizedBox(width: 8),
                _ShiftChip(
                  label: 'Morning',
                  selected: _shift == 1,
                  onTap: () => setState(() => _shift = 1),
                ),
                const SizedBox(width: 8),
                _ShiftChip(
                  label: 'Night',
                  selected: _shift == 2,
                  onTap: () => setState(() => _shift = 2),
                ),
              ],
            ),
            const SizedBox(height: 16),

            // Buttons
            Row(
              children: [
                Expanded(
                  child: OutlinedButton(
                    onPressed: _resetFilter,
                    child: const Text('Reset'),
                  ),
                ),
                const SizedBox(width: 12),
                Expanded(
                  child: FilledButton(
                    onPressed: () {
                      setState(() => _showFilter = false);
                      _applyFilter();
                    },
                    child: const Text('Apply'),
                  ),
                ),
              ],
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildDateTile(
    String label,
    DateTime date, {
    required bool isFrom,
    required bool isDark,
  }) {
    final borderColor =
        isDark ? AppColors.darkBorder : AppColors.lightBorder;
    return GestureDetector(
      onTap: () => _pickDate(isFrom: isFrom),
      child: Container(
        padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
        decoration: BoxDecoration(
          border: Border.all(color: borderColor),
          borderRadius: BorderRadius.circular(8),
        ),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          mainAxisSize: MainAxisSize.min,
          children: [
            Text(
              label,
              style: TextStyle(
                fontSize: 11,
                color: isDark
                    ? AppColors.darkTextSecondary
                    : AppColors.lightTextSecondary,
              ),
            ),
            const SizedBox(height: 2),
            Row(
              mainAxisSize: MainAxisSize.min,
              children: [
                Icon(
                  Icons.calendar_today_outlined,
                  size: 13,
                  color: AppColors.primary,
                ),
                const SizedBox(width: 4),
                Text(
                  _fmtDate(date),
                  style: TextStyle(
                    fontSize: 13,
                    fontWeight: FontWeight.w600,
                    color: isDark
                        ? AppColors.darkTextPrimary
                        : AppColors.lightTextPrimary,
                  ),
                ),
              ],
            ),
          ],
        ),
      ),
    );
  }

  // ─── Active filter chips ───────────────────────────────────────────────────

  Widget _buildActiveChips(bool isDark) {
    final chips = <Widget>[];

    if (_machineId != null && _machineNumber != null) {
      chips.add(_FilterChip(
        label: 'Machine: $_machineNumber',
        onRemove: () {
          setState(() {
            _machineId = null;
            _machineNumber = null;
          });
          _applyFilter();
        },
      ));
    }

    if (_customerId != null && _customerName != null) {
      chips.add(_FilterChip(
        label: _customerName!,
        onRemove: () {
          setState(() {
            _customerId = null;
            _customerName = null;
          });
          _applyFilter();
        },
      ));
    }

    if (_shift != null) {
      chips.add(_FilterChip(
        label: _shift == 1 ? 'Morning shift' : 'Night shift',
        onRemove: () {
          setState(() => _shift = null);
          _applyFilter();
        },
      ));
    }

    if (chips.isEmpty) return const SizedBox.shrink();

    return SizedBox(
      height: 44,
      child: ListView.separated(
        padding: const EdgeInsets.fromLTRB(12, 8, 12, 0),
        scrollDirection: Axis.horizontal,
        itemCount: chips.length,
        separatorBuilder: (_, _) => const SizedBox(width: 8),
        itemBuilder: (_, i) => chips[i],
      ),
    );
  }

  // ─── Content slivers ───────────────────────────────────────────────────────

  List<Widget> _buildContentSlivers(
    AsyncValue<LogHistoryState> async,
    bool isDark,
  ) {
    if (async.isLoading) {
      return [
        SliverPadding(
          padding: const EdgeInsets.fromLTRB(12, 12, 12, 100),
          sliver: SliverList(
            delegate: SliverChildBuilderDelegate(
              (_, _) => Padding(
                padding: const EdgeInsets.only(bottom: 10),
                child: _LogCardSkeleton(isDark: isDark),
              ),
              childCount: 8,
            ),
          ),
        ),
      ];
    }

    if (async.hasError) {
      return [
        SliverFillRemaining(child: _buildErrorState()),
      ];
    }

    final historyState = async.value!;

    if (historyState.logs.isEmpty) {
      return [
        SliverFillRemaining(child: _buildEmptyState(isDark)),
      ];
    }

    return [
      SliverPadding(
        padding: const EdgeInsets.fromLTRB(12, 12, 12, 100),
        sliver: SliverList(
          delegate: SliverChildBuilderDelegate(
            (context, index) {
              if (index < historyState.logs.length) {
                return Padding(
                  padding: const EdgeInsets.only(bottom: 10),
                  child: _LogCard(log: historyState.logs[index]),
                );
              }
              // Load more / end indicator
              return Padding(
                padding: const EdgeInsets.symmetric(vertical: 16),
                child: historyState.currentPage < historyState.totalPages
                    ? Center(
                        child: historyState.isLoadingMore
                            ? const SizedBox(
                                width: 24,
                                height: 24,
                                child: CircularProgressIndicator(strokeWidth: 2),
                              )
                            : OutlinedButton(
                                onPressed: () => ref
                                    .read(logHistoryProvider.notifier)
                                    .loadMore(),
                                child: const Text('Load more'),
                              ),
                      )
                    : Center(
                        child: Text(
                          '${historyState.logs.length} records loaded',
                          style: TextStyle(
                            fontSize: 12,
                            color: isDark
                                ? AppColors.darkTextSecondary
                                : AppColors.lightTextSecondary,
                          ),
                        ),
                      ),
              );
            },
            childCount: historyState.logs.length + 1,
          ),
        ),
      ),
    ];
  }

  Widget _buildEmptyState(bool isDark) {
    return Center(
      child: Column(
        mainAxisAlignment: MainAxisAlignment.center,
        children: [
          Icon(
            Icons.history_outlined,
            size: 64,
            color: AppColors.noData.withValues(alpha: 0.5),
          ),
          const SizedBox(height: 16),
          Text(
            'No records found for the selected period',
            style: Theme.of(context).textTheme.titleMedium,
            textAlign: TextAlign.center,
          ),
        ],
      ),
    );
  }

  Widget _buildErrorState() {
    return Center(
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
            onPressed: _applyFilter,
            child: const Text('Retry'),
          ),
        ],
      ),
    );
  }

  // ─── Bottom Navigation ─────────────────────────────────────────────────────

  Widget _buildBottomNav(BuildContext context) {
    return NavigationBar(
      height: 62,
      selectedIndex: 2,
      indicatorColor: AppColors.primary.withValues(alpha: 0.15),
      onDestinationSelected: (index) {
        switch (index) {
          case 0:
            context.go('/admin/home');
            break;
          case 1:
            context.go('/admin/engineering');
            break;
          case 2:
            break;
          case 3:
            context.go('/admin/setting');
            break;
          case 4:
            _showMoreMenu(context);
            break;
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
              leading: const Icon(Icons.inventory_2),
              title: const Text('Products'),
              onTap: () {
                Navigator.pop(sheetCtx);
                context.push('/admin/product');
              },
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

// ─── AppBar Background ────────────────────────────────────────────────────────

class _AppBarBackground extends StatelessWidget {
  final bool isDark;

  const _AppBarBackground({required this.isDark});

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
                Icons.history,
                size: 64,
                color: Colors.white.withValues(alpha: 0.07),
              ),
            ),
          ),
        ),
      ],
    );
  }
}

// ─── Shift Chip ───────────────────────────────────────────────────────────────

class _ShiftChip extends StatelessWidget {
  final String label;
  final bool selected;
  final VoidCallback onTap;

  const _ShiftChip({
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
        padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 7),
        decoration: BoxDecoration(
          color: selected
              ? AppColors.primary
              : AppColors.primary.withValues(alpha: 0.08),
          borderRadius: BorderRadius.circular(20),
          border: Border.all(
            color: selected
                ? AppColors.primary
                : AppColors.primary.withValues(alpha: 0.3),
          ),
        ),
        child: Text(
          label,
          style: TextStyle(
            fontSize: 13,
            fontWeight: FontWeight.w500,
            color: selected ? Colors.white : AppColors.primary,
          ),
        ),
      ),
    );
  }
}

// ─── Removable Filter Chip ────────────────────────────────────────────────────

class _FilterChip extends StatelessWidget {
  final String label;
  final VoidCallback onRemove;

  const _FilterChip({required this.label, required this.onRemove});

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.only(left: 10, right: 4, top: 4, bottom: 4),
      decoration: BoxDecoration(
        color: AppColors.primary.withValues(alpha: 0.1),
        borderRadius: BorderRadius.circular(20),
        border: Border.all(color: AppColors.primary.withValues(alpha: 0.4)),
      ),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          Text(
            label,
            style: const TextStyle(fontSize: 12, color: AppColors.primary),
          ),
          const SizedBox(width: 2),
          GestureDetector(
            onTap: onRemove,
            child: const Icon(Icons.close, size: 16, color: AppColors.primary),
          ),
        ],
      ),
    );
  }
}

// ─── Log Card ─────────────────────────────────────────────────────────────────

class _LogCard extends StatelessWidget {
  final MachineLogModel log;

  const _LogCard({required this.log});

  String _formatDateTime(DateTime dt) {
    final d = dt.day.toString().padLeft(2, '0');
    final m = dt.month.toString().padLeft(2, '0');
    final h = dt.hour.toString().padLeft(2, '0');
    final min = dt.minute.toString().padLeft(2, '0');
    return '$d/$m/${dt.year} $h:$min';
  }

  @override
  Widget build(BuildContext context) {
    final isDark = Theme.of(context).brightness == Brightness.dark;
    final isOnline = log.machineStatus;

    final statusColor = isOnline ? AppColors.online : AppColors.offline;
    final headerBg = statusColor.withValues(alpha: isDark ? 0.18 : 0.08);
    final borderColor = statusColor.withValues(alpha: isDark ? 0.35 : 0.2);

    final textPrimary =
        isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary;
    final textSecondary =
        isDark ? AppColors.darkTextSecondary : AppColors.lightTextSecondary;
    final surfaceColor =
        isDark ? AppColors.darkSurface : AppColors.lightSurface;

    return Container(
      decoration: BoxDecoration(
        color: surfaceColor,
        borderRadius: BorderRadius.circular(12),
        border: Border.all(color: borderColor, width: 1.2),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: isDark ? 0.2 : 0.04),
            blurRadius: 6,
            offset: const Offset(0, 2),
          ),
        ],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          _buildHeader(isDark, headerBg, statusColor, textPrimary),
          Padding(
            padding: const EdgeInsets.fromLTRB(12, 10, 12, 12),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                _buildOperatorCustomerRow(textPrimary, textSecondary),
                if (isOnline && log.productName != null) ...[
                  const SizedBox(height: 6),
                  _buildProductRow(textPrimary, textSecondary),
                ],
                if (!isOnline && log.offNote != null && log.offNote!.isNotEmpty) ...[
                  const SizedBox(height: 6),
                  _buildOffNote(isDark),
                ],
                if (isOnline) ...[
                  const SizedBox(height: 10),
                  _buildMetricsRow(isDark, textSecondary),
                ],
                const SizedBox(height: 8),
                Align(
                  alignment: Alignment.bottomRight,
                  child: Text(
                    _formatDateTime(log.loggedAt),
                    style: TextStyle(fontSize: 11, color: textSecondary),
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildHeader(
    bool isDark,
    Color headerBg,
    Color statusColor,
    Color textPrimary,
  ) {
    final shiftLabel = log.shift == 1 ? 'Morning' : 'Night';

    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 9),
      decoration: BoxDecoration(
        color: headerBg,
        borderRadius: const BorderRadius.only(
          topLeft: Radius.circular(10),
          topRight: Radius.circular(10),
        ),
      ),
      child: Row(
        children: [
          Container(
            width: 8,
            height: 8,
            margin: const EdgeInsets.only(right: 8),
            decoration: BoxDecoration(
              color: statusColor,
              shape: BoxShape.circle,
            ),
          ),
          Expanded(
            child: Text(
              log.machineNumber.isNotEmpty ? log.machineNumber : '—',
              style: TextStyle(
                fontSize: 15,
                fontWeight: FontWeight.w800,
                color: textPrimary,
              ),
              overflow: TextOverflow.ellipsis,
            ),
          ),
          const SizedBox(width: 6),
          MachineStatusBadge(status: log.machineStatus),
          const SizedBox(width: 6),
          Container(
            padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
            decoration: BoxDecoration(
              color: Colors.blue.withValues(alpha: isDark ? 0.2 : 0.1),
              borderRadius: BorderRadius.circular(10),
            ),
            child: Text(
              shiftLabel,
              style: const TextStyle(
                fontSize: 11,
                fontWeight: FontWeight.w600,
                color: Colors.blue,
              ),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildOperatorCustomerRow(Color textPrimary, Color textSecondary) {
    return Row(
      children: [
        Expanded(
          child: Row(
            mainAxisSize: MainAxisSize.min,
            children: [
              Icon(Icons.person_outline, size: 13, color: textSecondary),
              const SizedBox(width: 4),
              Expanded(
                child: Text(
                  log.operatorName ?? '—',
                  style: TextStyle(
                    fontSize: 12,
                    fontWeight: FontWeight.w600,
                    color: textPrimary,
                  ),
                  overflow: TextOverflow.ellipsis,
                ),
              ),
            ],
          ),
        ),
        const SizedBox(width: 8),
        Expanded(
          child: Row(
            mainAxisSize: MainAxisSize.min,
            children: [
              Icon(Icons.business_outlined, size: 13, color: textSecondary),
              const SizedBox(width: 4),
              Expanded(
                child: Text(
                  log.customerName ?? '—',
                  style: TextStyle(fontSize: 12, color: textSecondary),
                  overflow: TextOverflow.ellipsis,
                ),
              ),
            ],
          ),
        ),
      ],
    );
  }

  Widget _buildProductRow(Color textPrimary, Color textSecondary) {
    final revLabel =
        log.revision != null ? ' rev.${log.revision}' : '';
    return Row(
      mainAxisSize: MainAxisSize.min,
      children: [
        Icon(Icons.inventory_outlined, size: 13, color: textSecondary),
        const SizedBox(width: 4),
        Expanded(
          child: Text(
            '${log.productName}$revLabel',
            style: TextStyle(fontSize: 12, color: textPrimary),
            overflow: TextOverflow.ellipsis,
          ),
        ),
      ],
    );
  }

  Widget _buildOffNote(bool isDark) {
    return Container(
      padding: const EdgeInsets.all(8),
      decoration: BoxDecoration(
        color: AppColors.error.withValues(alpha: isDark ? 0.15 : 0.08),
        borderRadius: BorderRadius.circular(8),
        border: Border.all(
          color: AppColors.error.withValues(alpha: isDark ? 0.3 : 0.2),
        ),
      ),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          const Icon(Icons.warning_amber_rounded,
              size: 14, color: AppColors.error),
          const SizedBox(width: 6),
          Expanded(
            child: Text(
              log.offNote!,
              style: const TextStyle(fontSize: 12, color: AppColors.error),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildMetricsRow(bool isDark, Color textSecondary) {
    final surfaceVariant = isDark
        ? AppColors.darkSurfaceVariant
        : AppColors.lightBorder;

    String fmtMetric(double? v, {int decimals = 2}) {
      if (v == null) return '—';
      return v.toStringAsFixed(decimals);
    }

    return Row(
      children: [
        Expanded(
          child: _MetricPill(
            label: 'Output',
            value: '${fmtMetric(log.outputKgHr)} Kg/Hr',
            bg: surfaceVariant,
            textSecondary: textSecondary,
          ),
        ),
        const SizedBox(width: 6),
        Expanded(
          child: _MetricPill(
            label: 'Yield',
            value: fmtMetric(log.yieldValue, decimals: 3),
            bg: surfaceVariant,
            textSecondary: textSecondary,
          ),
        ),
        const SizedBox(width: 6),
        Expanded(
          child: _MetricPill(
            label: 'BUR',
            value: fmtMetric(log.burValue, decimals: 3),
            bg: surfaceVariant,
            textSecondary: textSecondary,
          ),
        ),
      ],
    );
  }
}

// ─── Metric Pill ──────────────────────────────────────────────────────────────

class _MetricPill extends StatelessWidget {
  final String label;
  final String value;
  final Color bg;
  final Color textSecondary;

  const _MetricPill({
    required this.label,
    required this.value,
    required this.bg,
    required this.textSecondary,
  });

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 6),
      decoration: BoxDecoration(
        color: bg,
        borderRadius: BorderRadius.circular(8),
      ),
      child: Column(
        mainAxisSize: MainAxisSize.min,
        children: [
          Text(
            label,
            style: TextStyle(fontSize: 10, color: textSecondary),
          ),
          const SizedBox(height: 2),
          Text(
            value,
            style: const TextStyle(
              fontSize: 12,
              fontWeight: FontWeight.w600,
            ),
            textAlign: TextAlign.center,
            overflow: TextOverflow.ellipsis,
          ),
        ],
      ),
    );
  }
}

// ─── Log Card Skeleton ────────────────────────────────────────────────────────

class _LogCardSkeleton extends StatelessWidget {
  final bool isDark;

  const _LogCardSkeleton({required this.isDark});

  @override
  Widget build(BuildContext context) {
    final shimmer = isDark ? AppColors.darkBorder : AppColors.lightBorder;
    final surfaceColor =
        isDark ? AppColors.darkSurface : AppColors.lightSurface;

    return Container(
      height: 130,
      decoration: BoxDecoration(
        color: surfaceColor,
        borderRadius: BorderRadius.circular(12),
        border: Border.all(color: shimmer),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Container(
            height: 40,
            decoration: BoxDecoration(
              color: shimmer,
              borderRadius: const BorderRadius.only(
                topLeft: Radius.circular(10),
                topRight: Radius.circular(10),
              ),
            ),
          ),
          Padding(
            padding: const EdgeInsets.all(12),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Container(
                  height: 12,
                  width: 160,
                  decoration: BoxDecoration(
                    color: shimmer,
                    borderRadius: BorderRadius.circular(4),
                  ),
                ),
                const SizedBox(height: 8),
                Container(
                  height: 10,
                  width: 120,
                  decoration: BoxDecoration(
                    color: shimmer,
                    borderRadius: BorderRadius.circular(4),
                  ),
                ),
                const SizedBox(height: 8),
                Row(
                  children: List.generate(
                    3,
                    (i) => Expanded(
                      child: Container(
                        height: 36,
                        margin: EdgeInsets.only(right: i < 2 ? 6 : 0),
                        decoration: BoxDecoration(
                          color: shimmer,
                          borderRadius: BorderRadius.circular(8),
                        ),
                      ),
                    ),
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }
}
