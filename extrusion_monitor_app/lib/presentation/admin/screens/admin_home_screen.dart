import 'dart:async';

import 'package:fl_chart/fl_chart.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/constants/app_colors.dart';
import '../../../data/models/machine_status_model.dart';
import '../../../providers/auth_provider.dart';
import '../../../providers/connectivity_provider.dart';
import '../../../providers/machine_provider.dart';
import '../../shared/widgets/offline_badge.dart';
import '../widgets/admin_drawer.dart';

class AdminHomeScreen extends ConsumerStatefulWidget {
  const AdminHomeScreen({super.key});

  @override
  ConsumerState<AdminHomeScreen> createState() => _AdminHomeScreenState();
}

class _AdminHomeScreenState extends ConsumerState<AdminHomeScreen> {
  Timer? _pollingTimer;
  DateTime _lastRefreshed = DateTime.now();

  @override
  void initState() {
    super.initState();
    _pollingTimer = Timer.periodic(const Duration(seconds: 5), (_) {
      if (!mounted) return;
      ref.invalidate(machineStatusListProvider);
      setState(() => _lastRefreshed = DateTime.now());
    });
  }

  @override
  void dispose() {
    _pollingTimer?.cancel();
    super.dispose();
  }

  String _greeting() {
    final hour = DateTime.now().hour;
    if (hour < 12) return 'Good morning,';
    if (hour < 17) return 'Good afternoon,';
    return 'Good evening,';
  }

  String _firstName(String? fullName) {
    if (fullName == null || fullName.isEmpty) return '';
    return fullName.split(' ').first;
  }

  @override
  Widget build(BuildContext context) {
    final user = ref.watch(currentUserProvider);
    final offlineCount = ref.watch(offlineQueueCountProvider);
    final machineStatusAsync = ref.watch(machineStatusListProvider);
    final isDark = Theme.of(context).brightness == Brightness.dark;

    return Scaffold(
      backgroundColor:
          isDark ? AppColors.darkBackground : AppColors.lightBackground,
      drawer: const AdminDrawer(currentRoute: '/admin/home'),
      body: RefreshIndicator(
        onRefresh: () async {
          ref.invalidate(machineStatusListProvider);
          setState(() => _lastRefreshed = DateTime.now());
        },
        child: CustomScrollView(
          slivers: [
            _buildSliverAppBar(user?.name, offlineCount, isDark),
            ..._buildBody(context, machineStatusAsync, isDark),
          ],
        ),
      ),
    );
  }

  List<Widget> _buildBody(
    BuildContext context,
    AsyncValue<List<MachineStatusModel>> async,
    bool isDark,
  ) {
    // Keep stale data visible during background refresh
    final cached = async.valueOrNull;

    if (async.isLoading && cached == null) {
      return [
        SliverToBoxAdapter(
          child: Padding(
            padding: const EdgeInsets.fromLTRB(16, 16, 16, 8),
            child: _OutputChartCardSkeleton(isDark: isDark),
          ),
        ),
        SliverToBoxAdapter(
          child: Padding(
            padding: const EdgeInsets.fromLTRB(16, 8, 16, 100),
            child: _TodayMachineListSkeleton(isDark: isDark),
          ),
        ),
      ];
    }

    if (async.hasError && cached == null) {
      return [
        SliverFillRemaining(
          child: _buildErrorState(context),
        ),
      ];
    }

    final machines = cached ?? [];

    if (machines.isEmpty) {
      return [
        SliverFillRemaining(
          child: _buildEmptyState(context, isDark),
        ),
      ];
    }

    return [
      SliverToBoxAdapter(
        child: Padding(
          padding: const EdgeInsets.fromLTRB(16, 16, 16, 8),
          child: _OutputChartCard(machines: machines, isDark: isDark),
        ),
      ),
      SliverToBoxAdapter(
        child: Padding(
          padding: const EdgeInsets.fromLTRB(16, 8, 16, 4),
          child: Row(
            children: [
              Expanded(
                child: Text(
                  'Mesin Hari Ini',
                  style: Theme.of(context).textTheme.titleMedium?.copyWith(
                        fontWeight: FontWeight.bold,
                      ),
                ),
              ),
              _LiveIndicator(lastRefreshed: _lastRefreshed),
            ],
          ),
        ),
      ),
      SliverToBoxAdapter(
        child: Padding(
          padding: const EdgeInsets.fromLTRB(16, 0, 16, 100),
          child: _TodayMachineList(machines: machines, isDark: isDark),
        ),
      ),
    ];
  }

  Widget _buildSliverAppBar(
    String? fullName,
    int offlineCount,
    bool isDark,
  ) {
    return SliverAppBar(
      expandedHeight: 120,
      pinned: true,
      backgroundColor: Colors.transparent,
      surfaceTintColor: Colors.transparent,
      elevation: 0,
      titleSpacing: 0,
      leading: Builder(
        builder: (ctx) => IconButton(
          icon: const Icon(Icons.menu, color: Colors.white),
          onPressed: () => Scaffold.of(ctx).openDrawer(),
        ),
      ),
      title: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        mainAxisSize: MainAxisSize.min,
        children: [
          Text(
            _greeting(),
            style: const TextStyle(color: Colors.white60, fontSize: 11),
          ),
          Text(
            _firstName(fullName),
            style: const TextStyle(
              color: Colors.white,
              fontSize: 18,
              fontWeight: FontWeight.bold,
            ),
          ),
        ],
      ),
      actions: [
        if (offlineCount > 0)
          Padding(
            padding: const EdgeInsets.symmetric(vertical: 8, horizontal: 4),
            child: OfflineBadge(pendingCount: offlineCount),
          ),
        const SizedBox(width: 4),
      ],
      flexibleSpace: _AppBarBackground(isDark: isDark),
    );
  }

  Widget _buildEmptyState(BuildContext context, bool isDark) {
    return Center(
      child: Column(
        mainAxisAlignment: MainAxisAlignment.center,
        children: [
          Icon(
            Icons.precision_manufacturing,
            size: 64,
            color: AppColors.noData.withValues(alpha: 0.5),
          ),
          const SizedBox(height: 16),
          Text(
            'No machines found',
            style: Theme.of(context).textTheme.titleMedium,
          ),
          const SizedBox(height: 8),
          Text(
            'Add machines in Settings to get started',
            style: Theme.of(context).textTheme.bodyMedium?.copyWith(
                  color: isDark
                      ? AppColors.darkTextSecondary
                      : AppColors.lightTextSecondary,
                ),
            textAlign: TextAlign.center,
          ),
          const SizedBox(height: 24),
          FilledButton(
            onPressed: () {
              ref.invalidate(machineStatusListProvider);
              setState(() => _lastRefreshed = DateTime.now());
            },
            child: const Text('Refresh'),
          ),
        ],
      ),
    );
  }

  Widget _buildErrorState(BuildContext context) {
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
            onPressed: () {
              ref.invalidate(machineStatusListProvider);
              setState(() => _lastRefreshed = DateTime.now());
            },
            child: const Text('Retry'),
          ),
        ],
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
                Icons.precision_manufacturing_outlined,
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

// ─── Live Indicator ───────────────────────────────────────────────────────────

class _LiveIndicator extends StatefulWidget {
  final DateTime lastRefreshed;

  const _LiveIndicator({required this.lastRefreshed});

  @override
  State<_LiveIndicator> createState() => _LiveIndicatorState();
}

class _LiveIndicatorState extends State<_LiveIndicator>
    with SingleTickerProviderStateMixin {
  late AnimationController _controller;
  Timer? _textTimer;

  @override
  void initState() {
    super.initState();
    _controller = AnimationController(
      vsync: this,
      duration: const Duration(milliseconds: 1200),
    )..repeat(reverse: true);

    _textTimer = Timer.periodic(const Duration(seconds: 1), (_) {
      if (mounted) setState(() {});
    });
  }

  @override
  void dispose() {
    _controller.dispose();
    _textTimer?.cancel();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final seconds = DateTime.now().difference(widget.lastRefreshed).inSeconds;
    final isLive = seconds < 6;

    return AnimatedBuilder(
      animation: _controller,
      builder: (context, _) {
        final dotColor = Color.lerp(
          const Color(0xFF43A047),
          const Color(0xFF81C784),
          _controller.value,
        )!;

        return Row(
          mainAxisSize: MainAxisSize.min,
          children: [
            Container(
              width: 8,
              height: 8,
              decoration: BoxDecoration(
                color: dotColor,
                shape: BoxShape.circle,
              ),
            ),
            const SizedBox(width: 4),
            Text(
              isLive ? 'Live' : '${seconds}s ago',
              style: TextStyle(
                fontSize: 12,
                color: dotColor,
                fontWeight: FontWeight.w500,
              ),
            ),
          ],
        );
      },
    );
  }
}

// ─── Output Chart Card ─────────────────────────────────────────────────────────

class _OutputChartCard extends StatelessWidget {
  final List<MachineStatusModel> machines;
  final bool isDark;

  const _OutputChartCard({required this.machines, required this.isDark});

  @override
  Widget build(BuildContext context) {
    // Backend computes last_logged_date in UTC (config/app.php timezone),
    // so "today" must be compared in UTC too — device local time drifts a
    // day ahead of UTC during WIB midnight-07:00, hiding today's logs.
    final today = DateTime.now().toUtc().toIso8601String().substring(0, 10);

    final todayMachines =
        machines.where((m) => m.lastLoggedDate == today).toList();

    final totalActual = todayMachines
        .where((m) => m.outputPerShift != null)
        .fold(0.0, (sum, m) => sum + m.outputPerShift!);

    final totalTarget = todayMachines
        .where((m) => m.targetOutputPerShift != null)
        .fold(0.0, (sum, m) => sum + m.targetOutputPerShift!);

    final todayOnlineCount =
        todayMachines.where((m) => m.machineStatus == true).length;

    final pct =
        totalTarget > 0 ? (totalActual / totalTarget * 100).clamp(0, 100) : 0.0;
    final achieved = pct >= 100;

    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: isDark ? AppColors.darkSurface : AppColors.lightSurface,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(
          color: isDark ? AppColors.darkBorder : AppColors.lightBorder,
        ),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Expanded(
                child: Text(
                  'Output per Shift Hari Ini',
                  style: TextStyle(
                    fontSize: 15,
                    fontWeight: FontWeight.bold,
                    color: isDark
                        ? AppColors.darkTextPrimary
                        : AppColors.lightTextPrimary,
                  ),
                ),
              ),
              if (totalTarget > 0)
                Container(
                  padding: const EdgeInsets.symmetric(
                    horizontal: 10,
                    vertical: 4,
                  ),
                  decoration: BoxDecoration(
                    color: (achieved ? AppColors.success : AppColors.error)
                        .withValues(alpha: 0.12),
                    borderRadius: BorderRadius.circular(12),
                  ),
                  child: Text(
                    '${pct.toStringAsFixed(1)}%',
                    style: TextStyle(
                      fontSize: 12,
                      fontWeight: FontWeight.bold,
                      color: achieved ? AppColors.success : AppColors.error,
                    ),
                  ),
                ),
            ],
          ),
          const SizedBox(height: 16),
          if (totalActual == 0 && totalTarget == 0)
            _buildEmptyChart(context)
          else ...[
            SizedBox(
              height: 180,
              child: _buildBarChart(totalActual, totalTarget),
            ),
            if (totalTarget == 0) ...[
              const SizedBox(height: 8),
              Text(
                'Target belum diset',
                style: TextStyle(
                  fontSize: 12,
                  fontStyle: FontStyle.italic,
                  color: isDark
                      ? AppColors.darkTextSecondary
                      : AppColors.lightTextSecondary,
                ),
              ),
            ] else ...[
              const SizedBox(height: 12),
              ClipRRect(
                borderRadius: BorderRadius.circular(4),
                child: LinearProgressIndicator(
                  value: (totalActual / totalTarget).clamp(0.0, 1.0),
                  minHeight: 8,
                  backgroundColor:
                      isDark ? AppColors.darkSurfaceVariant : Colors.grey.shade200,
                  valueColor: AlwaysStoppedAnimation(
                    achieved ? AppColors.success : AppColors.primary,
                  ),
                ),
              ),
            ],
            const SizedBox(height: 10),
            Text(
              '$todayOnlineCount mesin online hari ini',
              style: TextStyle(
                fontSize: 11,
                color: isDark
                    ? AppColors.darkTextSecondary
                    : AppColors.lightTextSecondary,
              ),
            ),
          ],
        ],
      ),
    );
  }

  Widget _buildEmptyChart(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 24),
      child: Center(
        child: Text(
          'Belum ada data hari ini',
          style: TextStyle(
            fontSize: 13,
            color: isDark
                ? AppColors.darkTextSecondary
                : AppColors.lightTextSecondary,
          ),
        ),
      ),
    );
  }

  Widget _buildBarChart(double totalActual, double totalTarget) {
    final maxY = [totalActual, totalTarget, 1.0].reduce((a, b) => a > b ? a : b) * 1.3;
    final labelColor =
        isDark ? AppColors.darkTextSecondary : AppColors.lightTextSecondary;

    return BarChart(
      BarChartData(
        maxY: maxY,
        alignment: BarChartAlignment.spaceAround,
        gridData: const FlGridData(show: false),
        borderData: FlBorderData(show: false),
        barTouchData: BarTouchData(
          enabled: false,
          touchTooltipData: BarTouchTooltipData(
            getTooltipColor: (_) => Colors.transparent,
            tooltipPadding: EdgeInsets.zero,
            tooltipMargin: 8,
            getTooltipItem: (group, groupIndex, rod, rodIndex) {
              return BarTooltipItem(
                rod.toY.toStringAsFixed(1),
                TextStyle(
                  fontWeight: FontWeight.bold,
                  fontSize: 12,
                  color: isDark
                      ? AppColors.darkTextPrimary
                      : AppColors.lightTextPrimary,
                ),
              );
            },
          ),
        ),
        titlesData: FlTitlesData(
          leftTitles: const AxisTitles(
            sideTitles: SideTitles(showTitles: false),
          ),
          rightTitles: const AxisTitles(
            sideTitles: SideTitles(showTitles: false),
          ),
          topTitles: const AxisTitles(
            sideTitles: SideTitles(showTitles: false),
          ),
          bottomTitles: AxisTitles(
            sideTitles: SideTitles(
              showTitles: true,
              getTitlesWidget: (value, meta) {
                final label = value.toInt() == 0 ? 'Aktual' : 'Target';
                return Padding(
                  padding: const EdgeInsets.only(top: 8),
                  child: Text(
                    label,
                    style: TextStyle(fontSize: 12, color: labelColor),
                  ),
                );
              },
            ),
          ),
        ),
        barGroups: [
          BarChartGroupData(
            x: 0,
            showingTooltipIndicators: const [0],
            barRods: [
              BarChartRodData(
                toY: totalActual,
                gradient: LinearGradient(
                  begin: Alignment.bottomCenter,
                  end: Alignment.topCenter,
                  colors: [Colors.blue.shade700, Colors.blue.shade400],
                ),
                width: 40,
                borderRadius: BorderRadius.circular(8),
              ),
            ],
          ),
          BarChartGroupData(
            x: 1,
            showingTooltipIndicators: const [0],
            barRods: [
              BarChartRodData(
                toY: totalTarget,
                gradient: LinearGradient(
                  begin: Alignment.bottomCenter,
                  end: Alignment.topCenter,
                  colors: [Colors.green.shade700, Colors.green.shade400],
                ),
                width: 40,
                borderRadius: BorderRadius.circular(8),
              ),
            ],
          ),
        ],
      ),
    );
  }
}

class _OutputChartCardSkeleton extends StatelessWidget {
  final bool isDark;

  const _OutputChartCardSkeleton({required this.isDark});

  @override
  Widget build(BuildContext context) {
    final shimmer = isDark ? AppColors.darkBorder : AppColors.lightBorder;

    return Container(
      height: 280,
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: isDark ? AppColors.darkSurface : AppColors.lightSurface,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: shimmer),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Container(
            height: 14,
            width: 160,
            decoration: BoxDecoration(
              color: shimmer,
              borderRadius: BorderRadius.circular(4),
            ),
          ),
          const Expanded(child: SizedBox()),
          Container(
            height: 100,
            decoration: BoxDecoration(
              color: shimmer,
              borderRadius: BorderRadius.circular(8),
            ),
          ),
        ],
      ),
    );
  }
}

// ─── Today's Machine List ──────────────────────────────────────────────────────

class _TodayMachineList extends StatelessWidget {
  final List<MachineStatusModel> machines;
  final bool isDark;

  const _TodayMachineList({required this.machines, required this.isDark});

  @override
  Widget build(BuildContext context) {
    // Keep in sync with _OutputChartCard: compare in UTC to match the
    // backend's UTC-based last_logged_date.
    final today = DateTime.now().toUtc().toIso8601String().substring(0, 10);
    final todayMachines =
        machines.where((m) => m.lastLoggedDate == today).toList();

    if (todayMachines.isEmpty) {
      return Container(
        padding: const EdgeInsets.symmetric(vertical: 24),
        decoration: BoxDecoration(
          color: isDark ? AppColors.darkSurface : AppColors.lightSurface,
          borderRadius: BorderRadius.circular(16),
          border: Border.all(
            color: isDark ? AppColors.darkBorder : AppColors.lightBorder,
          ),
        ),
        child: Center(
          child: Text(
            'Belum ada data hari ini',
            style: TextStyle(
              fontSize: 13,
              color: isDark
                  ? AppColors.darkTextSecondary
                  : AppColors.lightTextSecondary,
            ),
          ),
        ),
      );
    }

    final onlineMachines =
        todayMachines.where((m) => m.machineStatus == true).toList();
    final offlineMachines =
        todayMachines.where((m) => m.machineStatus == false).toList();

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        if (onlineMachines.isNotEmpty) ...[
          Row(
            children: [
              const Icon(Icons.circle, color: AppColors.online, size: 10),
              const SizedBox(width: 4),
              Text(
                'Online (${onlineMachines.length})',
                style: const TextStyle(
                  color: AppColors.online,
                  fontSize: 12,
                  fontWeight: FontWeight.w600,
                ),
              ),
            ],
          ),
          const SizedBox(height: 6),
          SingleChildScrollView(
            scrollDirection: Axis.horizontal,
            child: Row(
              children: onlineMachines
                  .map(
                    (m) => Padding(
                      padding: const EdgeInsets.only(right: 12),
                      child: _buildMachineCard(m, isOnline: true),
                    ),
                  )
                  .toList(),
            ),
          ),
          const SizedBox(height: 12),
        ],
        if (offlineMachines.isNotEmpty) ...[
          Row(
            children: [
              const Icon(Icons.circle, color: AppColors.error, size: 10),
              const SizedBox(width: 4),
              Text(
                'Offline (${offlineMachines.length})',
                style: const TextStyle(
                  color: AppColors.error,
                  fontSize: 12,
                  fontWeight: FontWeight.w600,
                ),
              ),
            ],
          ),
          const SizedBox(height: 6),
          SingleChildScrollView(
            scrollDirection: Axis.horizontal,
            child: Row(
              children: offlineMachines
                  .map(
                    (m) => Padding(
                      padding: const EdgeInsets.only(right: 12),
                      child: _buildMachineCard(m, isOnline: false),
                    ),
                  )
                  .toList(),
            ),
          ),
        ],
      ],
    );
  }

  Widget _buildMachineCard(MachineStatusModel m, {required bool isOnline}) {
    String? productLabel;
    if (m.productName != null) {
      final parts = [m.productName!];
      if (m.productThickness != null) {
        parts.add('${m.productThickness!.toStringAsFixed(0)}µm');
      }
      if (m.productWidth != null) {
        parts.add('${m.productWidth!.toStringAsFixed(0)}mm');
      }
      productLabel = parts.join(' · ');
    }

    final statusColor = isOnline ? AppColors.online : AppColors.error;

    return Container(
      width: 200,
      padding: const EdgeInsets.all(12),
      decoration: BoxDecoration(
        color: isDark ? AppColors.darkSurface : AppColors.lightSurface,
        borderRadius: BorderRadius.circular(12),
        border: Border.all(
          color: isOnline
              ? AppColors.online.withValues(alpha: 0.4)
              : (isDark ? AppColors.darkBorder : Colors.grey.shade300),
          width: 1.5,
        ),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: 0.06),
            blurRadius: 8,
            offset: const Offset(0, 2),
          ),
        ],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        mainAxisSize: MainAxisSize.min,
        children: [
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Text(
                m.machineNumber,
                style: TextStyle(
                  fontWeight: FontWeight.bold,
                  fontSize: 16,
                  color: statusColor,
                ),
              ),
              Container(
                padding: const EdgeInsets.symmetric(
                  horizontal: 6,
                  vertical: 2,
                ),
                decoration: BoxDecoration(
                  color: statusColor.withValues(alpha: 0.12),
                  borderRadius: BorderRadius.circular(8),
                ),
                child: Text(
                  isOnline ? 'Online' : 'Offline',
                  style: TextStyle(
                    fontSize: 10,
                    fontWeight: FontWeight.w600,
                    color: statusColor,
                  ),
                ),
              ),
            ],
          ),
          if (isOnline) ...[
            const SizedBox(height: 6),
            if (m.customerName != null)
              Text(
                m.customerName!,
                style: TextStyle(
                  fontSize: 11,
                  color: isDark
                      ? AppColors.darkTextSecondary
                      : AppColors.lightTextSecondary,
                ),
                maxLines: 1,
                overflow: TextOverflow.ellipsis,
              ),
            if (productLabel != null) ...[
              const SizedBox(height: 2),
              Text(
                productLabel,
                style: TextStyle(
                  fontSize: 11,
                  fontWeight: FontWeight.w500,
                  color: isDark
                      ? AppColors.darkTextPrimary
                      : AppColors.lightTextPrimary,
                ),
                maxLines: 1,
                overflow: TextOverflow.ellipsis,
              ),
            ],
            if (m.outputKgHr != null) ...[
              const SizedBox(height: 8),
              Divider(
                height: 1,
                color: isDark ? AppColors.darkBorder : AppColors.lightBorder,
              ),
              const SizedBox(height: 8),
              Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  _buildMiniMetric(
                    'Output',
                    m.outputKgHr!.toStringAsFixed(1),
                    'kg/hr',
                  ),
                  if (m.yieldValue != null)
                    _buildMiniMetric(
                      'Yield',
                      m.yieldValue!.toStringAsFixed(3),
                      '',
                    ),
                  if (m.burValue != null)
                    _buildMiniMetric(
                      'BUR',
                      m.burValue!.toStringAsFixed(2),
                      '',
                    ),
                ],
              ),
            ],
          ],
        ],
      ),
    );
  }

  Widget _buildMiniMetric(String label, String value, String unit) {
    return Column(
      children: [
        Text(
          label,
          style: TextStyle(
            fontSize: 9,
            color: isDark
                ? AppColors.darkTextSecondary
                : AppColors.lightTextSecondary,
          ),
        ),
        Text(
          unit.isNotEmpty ? '$value\n$unit' : value,
          style: const TextStyle(
            fontSize: 11,
            fontWeight: FontWeight.bold,
            color: AppColors.primary,
            height: 1.2,
          ),
          textAlign: TextAlign.center,
        ),
      ],
    );
  }
}

class _TodayMachineListSkeleton extends StatelessWidget {
  final bool isDark;

  const _TodayMachineListSkeleton({required this.isDark});

  @override
  Widget build(BuildContext context) {
    final shimmer = isDark ? AppColors.darkBorder : AppColors.lightBorder;

    return Container(
      height: 120,
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: isDark ? AppColors.darkSurface : AppColors.lightSurface,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: shimmer),
      ),
      child: Row(
        children: List.generate(
          4,
          (_) => Padding(
            padding: const EdgeInsets.only(right: 8),
            child: Container(
              width: 56,
              height: 32,
              decoration: BoxDecoration(
                color: shimmer,
                borderRadius: BorderRadius.circular(20),
              ),
            ),
          ),
        ),
      ),
    );
  }
}

