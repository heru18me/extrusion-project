import 'dart:math' as math;

import 'package:fl_chart/fl_chart.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../core/constants/app_colors.dart';
import '../../../data/models/machine_model.dart';
import '../../../providers/auth_provider.dart';
import '../../../providers/log_provider.dart';
import '../../../providers/machine_provider.dart';

class EngineeringScreen extends ConsumerStatefulWidget {
  const EngineeringScreen({super.key});

  @override
  ConsumerState<EngineeringScreen> createState() => _EngineeringScreenState();
}

class _EngineeringScreenState extends ConsumerState<EngineeringScreen> {
  MachineModel? _selectedMachine;

  @override
  Widget build(BuildContext context) {
    final isDark = Theme.of(context).brightness == Brightness.dark;
    final machineListAsync = ref.watch(machineListProvider);

    // Auto-select first active machine when provider data first loads
    if (_selectedMachine == null) {
      machineListAsync.whenData((machines) {
        final active = machines.where((m) => m.isActive).toList();
        if (active.isNotEmpty) {
          WidgetsBinding.instance.addPostFrameCallback((_) {
            if (mounted && _selectedMachine == null) {
              setState(() => _selectedMachine = active.first);
            }
          });
        }
      });
    }

    AsyncValue<List<YieldPoint>>? chartAsync;
    if (_selectedMachine != null) {
      chartAsync = ref.watch(yieldChartProvider(_selectedMachine!.id));
    }

    return Scaffold(
      backgroundColor:
          isDark ? AppColors.darkBackground : AppColors.lightBackground,
      body: CustomScrollView(
        slivers: [
          _buildSliverAppBar(isDark),
          _buildMachineSelector(machineListAsync, isDark),
          _buildChartSection(chartAsync, isDark),
        ],
      ),
      bottomNavigationBar: _buildBottomNav(context),
    );
  }

  // ─── SliverAppBar ──────────────────────────────────────────────────────────

  SliverAppBar _buildSliverAppBar(bool isDark) {
    return SliverAppBar(
      expandedHeight: 100,
      pinned: true,
      backgroundColor: Colors.transparent,
      surfaceTintColor: Colors.transparent,
      elevation: 0,
      automaticallyImplyLeading: false,
      titleSpacing: 16,
      title: const Text(
        'Engineering',
        style: TextStyle(
          color: Colors.white,
          fontSize: 20,
          fontWeight: FontWeight.bold,
        ),
      ),
      flexibleSpace: _AppBarBackground(isDark: isDark),
    );
  }

  // ─── Machine Selector ──────────────────────────────────────────────────────

  Widget _buildMachineSelector(
    AsyncValue<List<MachineModel>> async,
    bool isDark,
  ) {
    return SliverToBoxAdapter(
      child: async.when(
        loading: () => _SelectorBarSkeleton(isDark: isDark),
        error: (_, _) => Padding(
          padding: const EdgeInsets.fromLTRB(16, 16, 16, 8),
          child: OutlinedButton.icon(
            onPressed: () => ref.invalidate(machineListProvider),
            icon: const Icon(Icons.refresh),
            label: const Text('Retry loading machines'),
          ),
        ),
        data: (machines) {
          final active = machines.where((m) => m.isActive).toList();
          final groups = _groupMachines(active);
          return Padding(
            padding: const EdgeInsets.fromLTRB(16, 16, 16, 4),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  'Select machine',
                  style: TextStyle(
                    fontSize: 12,
                    fontWeight: FontWeight.bold,
                    color: isDark ? Colors.white54 : Colors.black45,
                  ),
                ),
                const SizedBox(height: 8),
                ...groups.entries
                    .map((e) => _buildGroupRow(e.key, e.value, isDark)),
              ],
            ),
          );
        },
      ),
    );
  }

  Map<String, List<MachineModel>> _groupMachines(List<MachineModel> machines) {
    final groups = <String, List<MachineModel>>{};
    for (final machine in machines) {
      final upper = machine.machineNumber.replaceAll(RegExp(r'[^A-Z]'), '');
      final prefix = upper.isNotEmpty ? upper[0] : '?';
      groups.putIfAbsent(prefix, () => []).add(machine);
    }
    return Map.fromEntries(
      groups.entries.toList()..sort((a, b) => a.key.compareTo(b.key)),
    );
  }

  Widget _buildGroupRow(
    String groupLabel,
    List<MachineModel> machines,
    bool isDark,
  ) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 8),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.center,
        children: [
          SizedBox(
            width: 64,
            child: Text(
              'Group $groupLabel',
              style: TextStyle(
                fontSize: 10,
                fontWeight: FontWeight.bold,
                color: isDark
                    ? AppColors.darkTextSecondary
                    : AppColors.lightTextSecondary,
              ),
            ),
          ),
          Expanded(
            child: SingleChildScrollView(
              scrollDirection: Axis.horizontal,
              child: Row(
                children: machines
                    .map(
                      (m) => Padding(
                        padding: const EdgeInsets.only(right: 6),
                        child: _buildMachineChip(m, isDark),
                      ),
                    )
                    .toList(),
              ),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildMachineChip(MachineModel machine, bool isDark) {
    final isSelected = _selectedMachine?.id == machine.id;
    return AnimatedContainer(
      duration: const Duration(milliseconds: 200),
      child: GestureDetector(
        onTap: () {
          if (_selectedMachine?.id != machine.id) {
            setState(() => _selectedMachine = machine);
          }
        },
        child: Container(
          padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 6),
          decoration: BoxDecoration(
            color: isSelected
                ? AppColors.primary
                : (isDark
                    ? const Color(0xFF1A2535)
                    : const Color(0xFFF0F4FF)),
            border: Border.all(
              color: isSelected
                  ? AppColors.primary
                  : (isDark ? AppColors.darkBorder : AppColors.lightBorder),
            ),
            borderRadius: BorderRadius.circular(8),
          ),
          child: Text(
            machine.machineNumber,
            style: TextStyle(
              fontSize: 12,
              fontWeight:
                  isSelected ? FontWeight.bold : FontWeight.normal,
              color: isSelected
                  ? Colors.white
                  : (isDark
                      ? AppColors.darkTextPrimary
                      : AppColors.lightTextPrimary),
            ),
          ),
        ),
      ),
    );
  }

  // ─── Chart Section ─────────────────────────────────────────────────────────

  Widget _buildChartSection(
    AsyncValue<List<YieldPoint>>? chartAsync,
    bool isDark,
  ) {
    if (_selectedMachine == null) {
      return SliverToBoxAdapter(
        child: SizedBox(
          height: 300,
          child: Center(
            child: Column(
              mainAxisAlignment: MainAxisAlignment.center,
              children: [
                Icon(
                  Icons.show_chart_rounded,
                  size: 48,
                  color: (isDark
                          ? AppColors.darkTextSecondary
                          : AppColors.lightTextSecondary)
                      .withValues(alpha: 0.5),
                ),
                const SizedBox(height: 12),
                Text(
                  'Select a machine to view yield chart',
                  style: TextStyle(
                    fontSize: 14,
                    color: isDark
                        ? AppColors.darkTextSecondary
                        : AppColors.lightTextSecondary,
                  ),
                ),
              ],
            ),
          ),
        ),
      );
    }

    final machine = _selectedMachine!;

    return SliverToBoxAdapter(
      child: Padding(
        padding: const EdgeInsets.fromLTRB(16, 8, 16, 100),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            _buildChartHeader(machine, isDark),
            const SizedBox(height: 12),
            if (chartAsync != null)
              chartAsync.when(
                loading: () => _buildChartLoading(isDark),
                error: (_, _) => _buildChartError(machine, isDark),
                data: (points) => points.isEmpty
                    ? _buildChartEmptyState(isDark)
                    : _buildChartWithData(points, isDark),
              ),
            const SizedBox(height: 8),
            _buildOfflineNote(isDark),
          ],
        ),
      ),
    );
  }

  Widget _buildChartHeader(MachineModel machine, bool isDark) {
    return Row(
      children: [
        Expanded(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(
                'Yield over time',
                style: TextStyle(
                  fontSize: 16,
                  fontWeight: FontWeight.bold,
                  color: isDark
                      ? AppColors.darkTextPrimary
                      : AppColors.lightTextPrimary,
                ),
              ),
              const SizedBox(height: 2),
              Text(
                machine.machineNumber,
                style: TextStyle(
                  fontSize: 13,
                  color: isDark
                      ? AppColors.darkTextSecondary
                      : AppColors.lightTextSecondary,
                ),
              ),
            ],
          ),
        ),
        Container(
          padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
          decoration: BoxDecoration(
            color: AppColors.primary.withValues(alpha: isDark ? 0.2 : 0.1),
            borderRadius: BorderRadius.circular(8),
            border:
                Border.all(color: AppColors.primary.withValues(alpha: 0.3)),
          ),
          child: Row(
            mainAxisSize: MainAxisSize.min,
            children: [
              const Icon(Icons.settings, size: 13, color: AppColors.primary),
              const SizedBox(width: 4),
              Text(
                'Die ${machine.dieHeadSize.toInt()} mm',
                style: const TextStyle(
                  fontSize: 12,
                  fontWeight: FontWeight.w600,
                  color: AppColors.primary,
                ),
              ),
            ],
          ),
        ),
      ],
    );
  }

  Widget _buildChartLoading(bool isDark) {
    return Container(
      height: 300,
      decoration: BoxDecoration(
        color: isDark ? AppColors.darkSurface : AppColors.lightSurface,
        borderRadius: BorderRadius.circular(12),
        border: Border.all(
          color: isDark ? AppColors.darkBorder : AppColors.lightBorder,
        ),
      ),
      child: const Center(child: CircularProgressIndicator()),
    );
  }

  Widget _buildChartEmptyState(bool isDark) {
    return Container(
      height: 300,
      decoration: BoxDecoration(
        color: isDark ? AppColors.darkSurface : AppColors.lightSurface,
        borderRadius: BorderRadius.circular(12),
        border: Border.all(
          color: isDark ? AppColors.darkBorder : AppColors.lightBorder,
        ),
      ),
      child: Center(
        child: Column(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            Icon(
              Icons.bar_chart,
              size: 48,
              color: (isDark
                      ? AppColors.darkTextSecondary
                      : AppColors.lightTextSecondary)
                  .withValues(alpha: 0.5),
            ),
            const SizedBox(height: 12),
            Text(
              'No data available for this machine',
              style: TextStyle(
                fontSize: 14,
                color: isDark
                    ? AppColors.darkTextSecondary
                    : AppColors.lightTextSecondary,
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildChartError(MachineModel machine, bool isDark) {
    return Container(
      height: 300,
      decoration: BoxDecoration(
        color: isDark ? AppColors.darkSurface : AppColors.lightSurface,
        borderRadius: BorderRadius.circular(12),
        border: Border.all(
          color: isDark ? AppColors.darkBorder : AppColors.lightBorder,
        ),
      ),
      child: Center(
        child: Column(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            Icon(
              Icons.wifi_off,
              size: 48,
              color: (isDark
                      ? AppColors.darkTextSecondary
                      : AppColors.lightTextSecondary)
                  .withValues(alpha: 0.5),
            ),
            const SizedBox(height: 12),
            Text(
              'Connection error',
              style: TextStyle(
                fontSize: 14,
                color: isDark
                    ? AppColors.darkTextSecondary
                    : AppColors.lightTextSecondary,
              ),
            ),
            const SizedBox(height: 12),
            OutlinedButton(
              onPressed: () =>
                  ref.invalidate(yieldChartProvider(machine.id)),
              child: const Text('Retry'),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildChartWithData(List<YieldPoint> points, bool isDark) {
    final values = points.map((p) => p.yieldValue).toList();
    final avg = values.reduce((a, b) => a + b) / values.length;
    final maxVal = values.reduce(math.max);
    final minVal = values.reduce(math.min);

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        _StatsRow(
          avg: avg,
          max: maxVal,
          min: minVal,
          count: points.length,
          isDark: isDark,
        ),
        const SizedBox(height: 12),
        _YieldLineChart(
          points: points,
          avgYield: avg,
          maxYield: maxVal,
          minYield: minVal,
          isDark: isDark,
        ),
      ],
    );
  }

  Widget _buildOfflineNote(bool isDark) {
    final muted =
        isDark ? AppColors.darkTextHint : AppColors.lightTextHint;
    return Row(
      children: [
        Icon(Icons.info_outline, size: 14, color: muted),
        const SizedBox(width: 4),
        Text(
          'Offline periods are not shown',
          style: TextStyle(fontSize: 11, color: muted),
        ),
      ],
    );
  }

  // ─── Bottom Navigation ─────────────────────────────────────────────────────

  Widget _buildBottomNav(BuildContext context) {
    return NavigationBar(
      height: 62,
      selectedIndex: 1,
      indicatorColor: AppColors.primary.withValues(alpha: 0.15),
      onDestinationSelected: (index) {
        switch (index) {
          case 0:
            context.go('/admin/home');
            break;
          case 1:
            break;
          case 2:
            context.go('/admin/history');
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

// ─── App Bar Background ───────────────────────────────────────────────────────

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
                Icons.show_chart_rounded,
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

// ─── Selector Skeleton ────────────────────────────────────────────────────────

class _SelectorBarSkeleton extends StatelessWidget {
  final bool isDark;
  const _SelectorBarSkeleton({required this.isDark});

  @override
  Widget build(BuildContext context) {
    final shimmer =
        isDark ? AppColors.darkBorder : AppColors.lightBorder;
    return Container(
      height: 80,
      margin: const EdgeInsets.fromLTRB(16, 16, 16, 8),
      decoration: BoxDecoration(
        color: isDark ? AppColors.darkSurface : AppColors.lightSurface,
        borderRadius: BorderRadius.circular(8),
        border: Border.all(color: shimmer),
      ),
    );
  }
}

// ─── Stats Row ────────────────────────────────────────────────────────────────

class _StatsRow extends StatelessWidget {
  final double avg;
  final double max;
  final double min;
  final int count;
  final bool isDark;

  const _StatsRow({
    required this.avg,
    required this.max,
    required this.min,
    required this.count,
    required this.isDark,
  });

  @override
  Widget build(BuildContext context) {
    final border =
        isDark ? AppColors.darkBorder : AppColors.lightBorder;
    return Container(
      decoration: BoxDecoration(
        color: isDark ? AppColors.darkSurface : AppColors.lightSurface,
        borderRadius: BorderRadius.circular(10),
        border: Border.all(color: border),
      ),
      child: IntrinsicHeight(
        child: Row(
          children: [
            _StatCell(
              label: 'Avg yield',
              value: avg.toStringAsFixed(3),
              color: AppColors.primary,
              isDark: isDark,
            ),
            VerticalDivider(width: 1, thickness: 1, color: border),
            _StatCell(
              label: 'Max',
              value: max.toStringAsFixed(3),
              color: const Color(0xFF2E7D32),
              isDark: isDark,
            ),
            VerticalDivider(width: 1, thickness: 1, color: border),
            _StatCell(
              label: 'Min',
              value: min.toStringAsFixed(3),
              color: const Color(0xFFC62828),
              isDark: isDark,
            ),
            VerticalDivider(width: 1, thickness: 1, color: border),
            _StatCell(
              label: 'Data points',
              value: count.toString(),
              color: isDark
                  ? AppColors.darkTextSecondary
                  : AppColors.lightTextSecondary,
              isDark: isDark,
            ),
          ],
        ),
      ),
    );
  }
}

class _StatCell extends StatelessWidget {
  final String label;
  final String value;
  final Color color;
  final bool isDark;

  const _StatCell({
    required this.label,
    required this.value,
    required this.color,
    required this.isDark,
  });

  @override
  Widget build(BuildContext context) {
    return Expanded(
      child: Padding(
        padding: const EdgeInsets.symmetric(vertical: 10, horizontal: 6),
        child: Column(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            Text(
              value,
              style: TextStyle(
                fontSize: 14,
                fontWeight: FontWeight.bold,
                color: color,
              ),
            ),
            const SizedBox(height: 2),
            Text(
              label,
              style: TextStyle(
                fontSize: 10,
                color: isDark
                    ? AppColors.darkTextSecondary
                    : AppColors.lightTextSecondary,
              ),
              textAlign: TextAlign.center,
            ),
          ],
        ),
      ),
    );
  }
}

// ─── Yield Line Chart ─────────────────────────────────────────────────────────

class _YieldLineChart extends StatelessWidget {
  final List<YieldPoint> points;
  final double avgYield;
  final double maxYield;
  final double minYield;
  final bool isDark;

  const _YieldLineChart({
    required this.points,
    required this.avgYield,
    required this.maxYield,
    required this.minYield,
    required this.isDark,
  });

  @override
  Widget build(BuildContext context) {
    final yieldSpots = points
        .asMap()
        .entries
        .map((e) => FlSpot(e.key.toDouble(), e.value.yieldValue))
        .toList();

    final lastX = (points.length - 1).toDouble();
    final avgSpots = [FlSpot(0, avgYield), FlSpot(lastX, avgYield)];

    final minY = minYield * 0.95;
    final maxY = maxYield * 1.05;
    final yRange = maxY - minY;
    final yInterval = yRange > 0 ? yRange / 4 : 1.0;
    final xInterval =
        (points.length / 5.0).clamp(1.0, double.infinity);

    final textSecondary = isDark
        ? AppColors.darkTextSecondary
        : AppColors.lightTextSecondary;
    final gridColor = isDark
        ? Colors.white.withValues(alpha: 0.06)
        : Colors.black.withValues(alpha: 0.06);
    final tooltipBg =
        isDark ? const Color(0xFF1A3050) : Colors.white;
    final tooltipTextColor = isDark
        ? AppColors.darkTextPrimary
        : AppColors.lightTextPrimary;

    return Container(
      decoration: BoxDecoration(
        color: isDark ? AppColors.darkSurface : AppColors.lightSurface,
        borderRadius: BorderRadius.circular(12),
        border: Border.all(
          color: isDark ? AppColors.darkBorder : AppColors.lightBorder,
        ),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: isDark ? 0.2 : 0.04),
            blurRadius: 8,
            offset: const Offset(0, 2),
          ),
        ],
      ),
      padding: const EdgeInsets.fromLTRB(8, 20, 20, 12),
      child: SizedBox(
        height: 260,
        child: LineChart(
          LineChartData(
            minX: 0,
            maxX: lastX,
            minY: minY,
            maxY: maxY,
            lineBarsData: [
              // Main yield line
              LineChartBarData(
                spots: yieldSpots,
                isCurved: true,
                curveSmoothness: 0.3,
                color: AppColors.primary,
                barWidth: 2.5,
                dotData: FlDotData(
                  show: true,
                  getDotPainter: (spot, percent, barData, index) {
                    return FlDotCirclePainter(
                      radius: 3,
                      color: AppColors.primary,
                      strokeWidth: 0,
                      strokeColor: Colors.transparent,
                    );
                  },
                ),
                belowBarData: BarAreaData(
                  show: true,
                  gradient: LinearGradient(
                    begin: Alignment.topCenter,
                    end: Alignment.bottomCenter,
                    colors: [
                      AppColors.primary.withValues(alpha: 0.2),
                      AppColors.primary.withValues(alpha: 0.0),
                    ],
                  ),
                ),
              ),
              // Average dashed line
              LineChartBarData(
                spots: avgSpots,
                isCurved: false,
                color: AppColors.primary.withValues(alpha: 0.3),
                barWidth: 1,
                dashArray: [6, 4],
                dotData: const FlDotData(show: false),
                belowBarData: BarAreaData(show: false),
              ),
            ],
            lineTouchData: LineTouchData(
              handleBuiltInTouches: true,
              getTouchedSpotIndicator: (barData, spotIndexes) {
                return spotIndexes.map((index) {
                  return TouchedSpotIndicatorData(
                    FlLine(
                      color: AppColors.primary.withValues(alpha: 0.3),
                      strokeWidth: 1,
                    ),
                    FlDotData(
                      getDotPainter: (_, _, _, _) =>
                          FlDotCirclePainter(
                        radius: 5,
                        color: AppColors.primary,
                        strokeWidth: 2,
                        strokeColor: Colors.white,
                      ),
                    ),
                  );
                }).toList();
              },
              touchTooltipData: LineTouchTooltipData(
                getTooltipColor: (_) => tooltipBg,
                tooltipRoundedRadius: 8,
                getTooltipItems: (spots) {
                  return spots.map((spot) {
                    if (spot.barIndex != 0) return null;
                    final idx =
                        spot.spotIndex.clamp(0, points.length - 1);
                    final date = points[idx].loggedAt;
                    final dd =
                        date.day.toString().padLeft(2, '0');
                    final mm =
                        date.month.toString().padLeft(2, '0');
                    final hh =
                        date.hour.toString().padLeft(2, '0');
                    final min =
                        date.minute.toString().padLeft(2, '0');
                    return LineTooltipItem(
                      '${spot.y.toStringAsFixed(3)}\n',
                      TextStyle(
                        color: tooltipTextColor,
                        fontWeight: FontWeight.bold,
                        fontSize: 13,
                      ),
                      children: [
                        TextSpan(
                          text: '$dd/$mm $hh:$min',
                          style: TextStyle(
                            color: textSecondary,
                            fontSize: 11,
                            fontWeight: FontWeight.normal,
                          ),
                        ),
                      ],
                    );
                  }).toList();
                },
              ),
            ),
            gridData: FlGridData(
              show: true,
              drawVerticalLine: false,
              horizontalInterval: yInterval,
              getDrawingHorizontalLine: (value) =>
                  FlLine(color: gridColor, strokeWidth: 1),
            ),
            titlesData: FlTitlesData(
              topTitles: const AxisTitles(
                sideTitles: SideTitles(showTitles: false),
              ),
              rightTitles: const AxisTitles(
                sideTitles: SideTitles(showTitles: false),
              ),
              leftTitles: AxisTitles(
                sideTitles: SideTitles(
                  showTitles: true,
                  reservedSize: 44,
                  interval: yInterval,
                  getTitlesWidget: (value, meta) {
                    return SideTitleWidget(
                      axisSide: meta.axisSide,
                      space: 4,
                      child: Text(
                        value.toStringAsFixed(2),
                        style: TextStyle(
                          fontSize: 10,
                          color: textSecondary,
                        ),
                      ),
                    );
                  },
                ),
              ),
              bottomTitles: AxisTitles(
                sideTitles: SideTitles(
                  showTitles: true,
                  reservedSize: 28,
                  interval: xInterval,
                  getTitlesWidget: (value, meta) {
                    final index = value.toInt();
                    if (index < 0 || index >= points.length) {
                      return const SizedBox.shrink();
                    }
                    final date = points[index].loggedAt;
                    final dd =
                        date.day.toString().padLeft(2, '0');
                    final mm =
                        date.month.toString().padLeft(2, '0');
                    return SideTitleWidget(
                      axisSide: meta.axisSide,
                      space: 4,
                      child: Text(
                        '$dd/$mm',
                        style: TextStyle(
                          fontSize: 10,
                          color: textSecondary,
                        ),
                      ),
                    );
                  },
                ),
              ),
            ),
            borderData: FlBorderData(show: false),
          ),
        ),
      ),
    );
  }
}
