import 'dart:async';

import 'package:fl_chart/fl_chart.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/constants/app_colors.dart';
import '../../../data/models/dashboard_model.dart';
import '../../../providers/auth_provider.dart';
import '../../../providers/connectivity_provider.dart';
import '../../../providers/dashboard_provider.dart';
import '../../shared/widgets/offline_badge.dart';
import '../widgets/admin_drawer.dart';

/// Admin home screen — mirrors the web Dashboard
/// (resources/views/dashboard/index.blade.php): 4 stat cards, Target Output
/// Estimation chart, Output Rate Trend, Machine Status Today donut,
/// Estimated Output per Group, and the current-shift log list.
class AdminHomeScreen extends ConsumerStatefulWidget {
  const AdminHomeScreen({super.key});

  @override
  ConsumerState<AdminHomeScreen> createState() => _AdminHomeScreenState();
}

class _AdminHomeScreenState extends ConsumerState<AdminHomeScreen> {
  DateTime _lastRefreshed = DateTime.now();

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

  Future<void> _refresh() async {
    await ref.read(dashboardProvider.notifier).refresh();
    setState(() => _lastRefreshed = DateTime.now());
  }

  @override
  Widget build(BuildContext context) {
    final user = ref.watch(currentUserProvider);
    final offlineCount = ref.watch(offlineQueueCountProvider);
    final dashboardAsync = ref.watch(dashboardProvider);
    final isDark = Theme.of(context).brightness == Brightness.dark;

    // Keep the live indicator in sync whenever fresh data actually arrives
    // (auto-refresh timer included), not only on manual pull-to-refresh.
    ref.listen(dashboardProvider, (previous, next) {
      if (next.hasValue && !next.isLoading) {
        setState(() => _lastRefreshed = DateTime.now());
      }
    });

    return Scaffold(
      backgroundColor:
          isDark ? AppColors.darkBackground : AppColors.lightBackground,
      drawer: const AdminDrawer(currentRoute: '/admin/home'),
      body: RefreshIndicator(
        onRefresh: _refresh,
        child: CustomScrollView(
          slivers: [
            _buildSliverAppBar(user?.name, offlineCount, isDark),
            ..._buildBody(context, dashboardAsync, isDark),
          ],
        ),
      ),
    );
  }

  List<Widget> _buildBody(
    BuildContext context,
    AsyncValue<DashboardModel> async,
    bool isDark,
  ) {
    final cached = async.valueOrNull;

    if (async.isLoading && cached == null) {
      return [
        SliverToBoxAdapter(
          child: Padding(
            padding: const EdgeInsets.fromLTRB(16, 16, 16, 100),
            child: _DashboardSkeleton(isDark: isDark),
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

    final data = cached!;

    return [
      SliverToBoxAdapter(
        child: Padding(
          padding: const EdgeInsets.fromLTRB(16, 16, 16, 8),
          child: Row(
            children: [
              Expanded(
                child: Text(
                  data.shift.label,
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
          padding: const EdgeInsets.fromLTRB(16, 0, 16, 8),
          child: _StatCardsGrid(summary: data.summary, shift: data.shift, isDark: isDark),
        ),
      ),
      SliverToBoxAdapter(
        child: Padding(
          padding: const EdgeInsets.fromLTRB(16, 8, 16, 8),
          child: _TargetOutputCard(
            entries: data.targetOutputChart,
            shiftLabel: data.shift.label,
            isDark: isDark,
          ),
        ),
      ),
      SliverToBoxAdapter(
        child: Padding(
          padding: const EdgeInsets.fromLTRB(16, 8, 16, 8),
          child: _OutputTrendCard(points: data.outputTrend, isDark: isDark),
        ),
      ),
      SliverToBoxAdapter(
        child: Padding(
          padding: const EdgeInsets.fromLTRB(16, 8, 16, 8),
          child: _MachineStatusTodayCard(
            status: data.machineStatusToday,
            isDark: isDark,
          ),
        ),
      ),
      SliverToBoxAdapter(
        child: Padding(
          padding: const EdgeInsets.fromLTRB(16, 8, 16, 8),
          child: _GroupOutputCard(groupOutput: data.groupOutput, isDark: isDark),
        ),
      ),
      SliverToBoxAdapter(
        child: Padding(
          padding: const EdgeInsets.fromLTRB(16, 8, 16, 4),
          child: Text(
            'Current Shift Logs',
            style: Theme.of(context).textTheme.titleMedium?.copyWith(
                  fontWeight: FontWeight.bold,
                ),
          ),
        ),
      ),
      SliverToBoxAdapter(
        child: Padding(
          padding: const EdgeInsets.fromLTRB(16, 0, 16, 100),
          child: _ShiftLogsList(logs: data.shiftLogs, isDark: isDark),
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
            onPressed: _refresh,
            child: const Text('Retry'),
          ),
        ],
      ),
    );
  }
}

String _pad2(int n) => n.toString().padLeft(2, '0');

String _hhmm(DateTime dt) => '${_pad2(dt.hour)}:${_pad2(dt.minute)}';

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
    final isLive = seconds < 16;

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

// ─── Stat Cards Grid ───────────────────────────────────────────────────────────

class _StatCardsGrid extends StatelessWidget {
  final DashboardSummary summary;
  final ShiftInfo shift;
  final bool isDark;

  const _StatCardsGrid({
    required this.summary,
    required this.shift,
    required this.isDark,
  });

  @override
  Widget build(BuildContext context) {
    return GridView.count(
      crossAxisCount: 2,
      shrinkWrap: true,
      physics: const NeverScrollableScrollPhysics(),
      mainAxisSpacing: 10,
      crossAxisSpacing: 10,
      childAspectRatio: 1.5,
      children: [
        _StatCard(
          label: 'Online Machines',
          value: summary.onlineCount.toString(),
          icon: Icons.check_circle,
          color: AppColors.online,
          isDark: isDark,
        ),
        _StatCard(
          label: 'Offline Machines',
          value: summary.offlineCount.toString(),
          icon: Icons.cancel,
          color: AppColors.error,
          isDark: isDark,
        ),
        _StatCard(
          label: 'Estimate Total Output',
          value: '${summary.totalEstimatedOutput.toStringAsFixed(2)} kg',
          icon: Icons.swap_vert_circle,
          color: AppColors.primary,
          isDark: isDark,
        ),
        _StatCard(
          label: shift.label,
          value: '${_hhmm(shift.start)}–${_hhmm(shift.end)}',
          icon: Icons.access_time_filled,
          color: const Color(0xFF7C3AED),
          isDark: isDark,
        ),
      ],
    );
  }
}

class _StatCard extends StatelessWidget {
  final String label;
  final String value;
  final IconData icon;
  final Color color;
  final bool isDark;

  const _StatCard({
    required this.label,
    required this.value,
    required this.icon,
    required this.color,
    required this.isDark,
  });

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: isDark ? AppColors.darkSurface : AppColors.lightSurface,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(
          color: isDark ? AppColors.darkBorder : AppColors.lightBorder,
        ),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        mainAxisAlignment: MainAxisAlignment.spaceBetween,
        children: [
          Container(
            width: 32,
            height: 32,
            decoration: BoxDecoration(
              color: color.withValues(alpha: isDark ? 0.2 : 0.12),
              shape: BoxShape.circle,
            ),
            child: Icon(icon, size: 17, color: color),
          ),
          const Spacer(),
          Text(
            value,
            style: TextStyle(
              fontSize: 16,
              fontWeight: FontWeight.bold,
              color: isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary,
            ),
            maxLines: 1,
            overflow: TextOverflow.ellipsis,
          ),
          const SizedBox(height: 2),
          Text(
            label,
            style: TextStyle(
              fontSize: 11,
              color: isDark ? AppColors.darkTextSecondary : AppColors.lightTextSecondary,
            ),
            maxLines: 1,
            overflow: TextOverflow.ellipsis,
          ),
        ],
      ),
    );
  }
}

// ─── Card Shell ────────────────────────────────────────────────────────────────

class _ChartCardShell extends StatelessWidget {
  final String title;
  final String subtitle;
  final bool isDark;
  final Widget child;

  const _ChartCardShell({
    required this.title,
    required this.subtitle,
    required this.isDark,
    required this.child,
  });

  @override
  Widget build(BuildContext context) {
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
          Text(
            title,
            style: TextStyle(
              fontSize: 15,
              fontWeight: FontWeight.bold,
              color: isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary,
            ),
          ),
          const SizedBox(height: 2),
          Text(
            subtitle,
            style: TextStyle(
              fontSize: 12,
              color: isDark ? AppColors.darkTextSecondary : AppColors.lightTextSecondary,
            ),
          ),
          const SizedBox(height: 16),
          child,
        ],
      ),
    );
  }
}

Widget _emptyChartMessage(String message, bool isDark) {
  return Padding(
    padding: const EdgeInsets.symmetric(vertical: 32),
    child: Center(
      child: Text(
        message,
        style: TextStyle(
          fontSize: 13,
          color: isDark ? AppColors.darkTextSecondary : AppColors.lightTextSecondary,
        ),
      ),
    ),
  );
}

// ─── Target Output Estimation Chart ────────────────────────────────────────────

class _TargetOutputCard extends StatelessWidget {
  final List<TargetOutputEntry> entries;
  final String shiftLabel;
  final bool isDark;

  const _TargetOutputCard({
    required this.entries,
    required this.shiftLabel,
    required this.isDark,
  });

  @override
  Widget build(BuildContext context) {
    return _ChartCardShell(
      title: 'Target Output Estimation — $shiftLabel',
      subtitle: 'Estimated output vs target per machine (online only)',
      isDark: isDark,
      child: entries.isEmpty
          ? _emptyChartMessage('No online machines this shift', isDark)
          : SizedBox(
              height: 220,
              child: SingleChildScrollView(
                scrollDirection: Axis.horizontal,
                child: SizedBox(
                  width: (entries.length * 84).toDouble().clamp(
                    MediaQuery.of(context).size.width - 64,
                    double.infinity,
                  ),
                  child: _buildChart(),
                ),
              ),
            ),
    );
  }

  Widget _buildChart() {
    final maxY = entries
            .expand((e) => [e.estimatedOutput, e.target])
            .fold(1.0, (a, b) => a > b ? a : b) *
        1.25;

    final labelColor =
        isDark ? AppColors.darkTextSecondary : AppColors.lightTextSecondary;

    return BarChart(
      BarChartData(
        maxY: maxY,
        alignment: BarChartAlignment.spaceAround,
        gridData: FlGridData(
          show: true,
          drawVerticalLine: false,
          getDrawingHorizontalLine: (v) => FlLine(
            color: isDark
                ? Colors.white.withValues(alpha: 0.06)
                : Colors.black.withValues(alpha: 0.06),
            strokeWidth: 1,
          ),
        ),
        borderData: FlBorderData(show: false),
        barTouchData: BarTouchData(
          touchTooltipData: BarTouchTooltipData(
            getTooltipColor: (_) => isDark ? const Color(0xFF1A3050) : Colors.white,
            getTooltipItem: (group, groupIndex, rod, rodIndex) {
              final entry = entries[groupIndex];
              final label = rodIndex == 0 ? 'Estimated' : 'Target';
              return BarTooltipItem(
                '$label: ${rod.toY.toStringAsFixed(1)} kg\n',
                TextStyle(
                  fontWeight: FontWeight.bold,
                  fontSize: 12,
                  color: isDark
                      ? AppColors.darkTextPrimary
                      : AppColors.lightTextPrimary,
                ),
                children: [
                  TextSpan(
                    text: 'Running: ${entry.runningHours}h · Downtime: ${entry.downtimeHours}h',
                    style: TextStyle(fontSize: 10, color: labelColor, fontWeight: FontWeight.normal),
                  ),
                ],
              );
            },
          ),
        ),
        titlesData: FlTitlesData(
          leftTitles: const AxisTitles(sideTitles: SideTitles(showTitles: false)),
          rightTitles: const AxisTitles(sideTitles: SideTitles(showTitles: false)),
          topTitles: const AxisTitles(sideTitles: SideTitles(showTitles: false)),
          bottomTitles: AxisTitles(
            sideTitles: SideTitles(
              showTitles: true,
              getTitlesWidget: (value, meta) {
                final index = value.toInt();
                if (index < 0 || index >= entries.length) return const SizedBox.shrink();
                return Padding(
                  padding: const EdgeInsets.only(top: 8),
                  child: Text(
                    entries[index].machineNumber,
                    style: TextStyle(fontSize: 11, color: labelColor),
                  ),
                );
              },
            ),
          ),
        ),
        barGroups: entries.asMap().entries.map((e) {
          final entry = e.value;
          return BarChartGroupData(
            x: e.key,
            barRods: [
              BarChartRodData(
                toY: entry.estimatedOutput,
                width: 10,
                borderRadius: BorderRadius.circular(3),
                gradient: LinearGradient(
                  begin: Alignment.bottomCenter,
                  end: Alignment.topCenter,
                  colors: [Colors.blue.shade700, Colors.blue.shade400],
                ),
              ),
              BarChartRodData(
                toY: entry.target,
                width: 10,
                borderRadius: BorderRadius.circular(3),
                gradient: LinearGradient(
                  begin: Alignment.bottomCenter,
                  end: Alignment.topCenter,
                  colors: [Colors.green.shade700, Colors.green.shade400],
                ),
              ),
            ],
          );
        }).toList(),
      ),
    );
  }
}

// ─── Output Rate Trend Chart ────────────────────────────────────────────────────

class _OutputTrendCard extends StatelessWidget {
  final List<OutputTrendPoint> points;
  final bool isDark;

  const _OutputTrendCard({required this.points, required this.isDark});

  @override
  Widget build(BuildContext context) {
    return _ChartCardShell(
      title: 'Output Rate Trend',
      subtitle: 'Total estimated output per day (last 7 days)',
      isDark: isDark,
      child: SizedBox(height: 200, child: _buildChart()),
    );
  }

  Widget _buildChart() {
    final spots = points
        .asMap()
        .entries
        .map((e) => FlSpot(e.key.toDouble(), e.value.output))
        .toList();

    final maxVal = points.map((p) => p.output).fold(0.0, (a, b) => a > b ? a : b);
    final maxY = maxVal > 0 ? maxVal * 1.2 : 1.0;
    final labelColor =
        isDark ? AppColors.darkTextSecondary : AppColors.lightTextSecondary;

    return LineChart(
      LineChartData(
        minX: 0,
        maxX: (points.length - 1).toDouble(),
        minY: 0,
        maxY: maxY,
        gridData: FlGridData(
          show: true,
          drawVerticalLine: false,
          getDrawingHorizontalLine: (v) => FlLine(
            color: isDark
                ? Colors.white.withValues(alpha: 0.06)
                : Colors.black.withValues(alpha: 0.06),
            strokeWidth: 1,
          ),
        ),
        borderData: FlBorderData(show: false),
        titlesData: FlTitlesData(
          topTitles: const AxisTitles(sideTitles: SideTitles(showTitles: false)),
          rightTitles: const AxisTitles(sideTitles: SideTitles(showTitles: false)),
          leftTitles: AxisTitles(
            sideTitles: SideTitles(
              showTitles: true,
              reservedSize: 40,
              getTitlesWidget: (value, meta) => Text(
                value.toStringAsFixed(0),
                style: TextStyle(fontSize: 10, color: labelColor),
              ),
            ),
          ),
          bottomTitles: AxisTitles(
            sideTitles: SideTitles(
              showTitles: true,
              getTitlesWidget: (value, meta) {
                final index = value.toInt();
                if (index < 0 || index >= points.length) return const SizedBox.shrink();
                return Padding(
                  padding: const EdgeInsets.only(top: 6),
                  child: Text(
                    points[index].date,
                    style: TextStyle(fontSize: 10, color: labelColor),
                  ),
                );
              },
            ),
          ),
        ),
        lineTouchData: LineTouchData(
          touchTooltipData: LineTouchTooltipData(
            getTooltipColor: (_) => isDark ? const Color(0xFF1A3050) : Colors.white,
            getTooltipItems: (spots) => spots.map((spot) {
              final index = spot.spotIndex.clamp(0, points.length - 1);
              return LineTooltipItem(
                '${spot.y.toStringAsFixed(1)} kg\n${points[index].date}',
                TextStyle(
                  fontWeight: FontWeight.bold,
                  fontSize: 12,
                  color: isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary,
                ),
              );
            }).toList(),
          ),
        ),
        lineBarsData: [
          LineChartBarData(
            spots: spots,
            isCurved: true,
            curveSmoothness: 0.3,
            color: const Color(0xFF6366F1),
            barWidth: 2.5,
            dotData: FlDotData(
              show: true,
              getDotPainter: (spot, percent, barData, index) => FlDotCirclePainter(
                radius: 3,
                color: const Color(0xFF6366F1),
                strokeWidth: 0,
              ),
            ),
            belowBarData: BarAreaData(
              show: true,
              gradient: LinearGradient(
                begin: Alignment.topCenter,
                end: Alignment.bottomCenter,
                colors: [
                  const Color(0xFF6366F1).withValues(alpha: 0.2),
                  const Color(0xFF6366F1).withValues(alpha: 0.0),
                ],
              ),
            ),
          ),
        ],
      ),
    );
  }
}

// ─── Machine Status Today (Donut) ───────────────────────────────────────────────

class _MachineStatusTodayCard extends StatelessWidget {
  final MachineStatusToday status;
  final bool isDark;

  const _MachineStatusTodayCard({required this.status, required this.isDark});

  @override
  Widget build(BuildContext context) {
    final total = status.online + status.offline + status.noData;

    return _ChartCardShell(
      title: 'Machine Status Today',
      subtitle: 'Online / Offline / NO DATA distribution',
      isDark: isDark,
      child: Column(
        children: [
          if (total == 0)
            _emptyChartMessage('No data today', isDark)
          else ...[
            SizedBox(
              height: 180,
              child: PieChart(
                PieChartData(
                  sectionsSpace: 2,
                  centerSpaceRadius: 50,
                  sections: [
                    if (status.online > 0)
                      PieChartSectionData(
                        value: status.online.toDouble(),
                        color: const Color(0xFF22C55E),
                        title: '${status.online}',
                        radius: 40,
                        titleStyle: const TextStyle(
                          fontSize: 13,
                          fontWeight: FontWeight.bold,
                          color: Colors.white,
                        ),
                      ),
                    if (status.offline > 0)
                      PieChartSectionData(
                        value: status.offline.toDouble(),
                        color: const Color(0xFFEF4444),
                        title: '${status.offline}',
                        radius: 40,
                        titleStyle: const TextStyle(
                          fontSize: 13,
                          fontWeight: FontWeight.bold,
                          color: Colors.white,
                        ),
                      ),
                    if (status.noData > 0)
                      PieChartSectionData(
                        value: status.noData.toDouble(),
                        color: const Color(0xFF6B7280),
                        title: '${status.noData}',
                        radius: 40,
                        titleStyle: const TextStyle(
                          fontSize: 13,
                          fontWeight: FontWeight.bold,
                          color: Colors.white,
                        ),
                      ),
                  ],
                ),
              ),
            ),
            const SizedBox(height: 12),
            Row(
              mainAxisAlignment: MainAxisAlignment.center,
              children: [
                _legendDot('Online: ${status.online}', const Color(0xFF22C55E)),
                const SizedBox(width: 16),
                _legendDot('Offline: ${status.offline}', const Color(0xFFEF4444)),
                const SizedBox(width: 16),
                _legendDot('NO DATA: ${status.noData}', const Color(0xFF6B7280)),
              ],
            ),
            if (status.noDataMachines.isNotEmpty) ...[
              const SizedBox(height: 12),
              Wrap(
                spacing: 6,
                runSpacing: 6,
                children: status.noDataMachines
                    .map(
                      (m) => Container(
                        padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                        decoration: BoxDecoration(
                          color: (isDark ? AppColors.darkSurfaceVariant : Colors.grey.shade200),
                          borderRadius: BorderRadius.circular(6),
                        ),
                        child: Text(
                          m,
                          style: TextStyle(
                            fontSize: 10,
                            color: isDark
                                ? AppColors.darkTextSecondary
                                : AppColors.lightTextSecondary,
                          ),
                        ),
                      ),
                    )
                    .toList(),
              ),
            ],
          ],
        ],
      ),
    );
  }

  Widget _legendDot(String label, Color color) {
    return Row(
      mainAxisSize: MainAxisSize.min,
      children: [
        Container(
          width: 10,
          height: 10,
          decoration: BoxDecoration(color: color, shape: BoxShape.circle),
        ),
        const SizedBox(width: 4),
        Text(
          label,
          style: TextStyle(
            fontSize: 11,
            color: isDark ? AppColors.darkTextSecondary : AppColors.lightTextSecondary,
          ),
        ),
      ],
    );
  }
}

// ─── Output per Group ───────────────────────────────────────────────────────────

class _GroupOutputCard extends StatelessWidget {
  final GroupOutput groupOutput;
  final bool isDark;

  const _GroupOutputCard({required this.groupOutput, required this.isDark});

  @override
  Widget build(BuildContext context) {
    return _ChartCardShell(
      title: 'Estimated Output per Group',
      subtitle: 'Total estimated output this shift, grouped by extrusion line',
      isDark: isDark,
      child: groupOutput.labels.isEmpty
          ? _emptyChartMessage('No data this shift', isDark)
          : SizedBox(height: 200, child: _buildChart()),
    );
  }

  Widget _buildChart() {
    final maxY = groupOutput.values.fold(1.0, (a, b) => a > b ? a : b) * 1.25;
    final labelColor =
        isDark ? AppColors.darkTextSecondary : AppColors.lightTextSecondary;

    return BarChart(
      BarChartData(
        maxY: maxY,
        alignment: BarChartAlignment.spaceAround,
        gridData: FlGridData(
          show: true,
          drawVerticalLine: false,
          getDrawingHorizontalLine: (v) => FlLine(
            color: isDark
                ? Colors.white.withValues(alpha: 0.06)
                : Colors.black.withValues(alpha: 0.06),
            strokeWidth: 1,
          ),
        ),
        borderData: FlBorderData(show: false),
        barTouchData: BarTouchData(
          touchTooltipData: BarTouchTooltipData(
            getTooltipColor: (_) => isDark ? const Color(0xFF1A3050) : Colors.white,
            getTooltipItem: (group, groupIndex, rod, rodIndex) => BarTooltipItem(
              '${rod.toY.toStringAsFixed(1)} kg',
              TextStyle(
                fontWeight: FontWeight.bold,
                fontSize: 12,
                color: isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary,
              ),
            ),
          ),
        ),
        titlesData: FlTitlesData(
          leftTitles: const AxisTitles(sideTitles: SideTitles(showTitles: false)),
          rightTitles: const AxisTitles(sideTitles: SideTitles(showTitles: false)),
          topTitles: const AxisTitles(sideTitles: SideTitles(showTitles: false)),
          bottomTitles: AxisTitles(
            sideTitles: SideTitles(
              showTitles: true,
              getTitlesWidget: (value, meta) {
                final index = value.toInt();
                if (index < 0 || index >= groupOutput.labels.length) {
                  return const SizedBox.shrink();
                }
                return Padding(
                  padding: const EdgeInsets.only(top: 8),
                  child: Text(
                    groupOutput.labels[index],
                    style: TextStyle(fontSize: 11, color: labelColor),
                  ),
                );
              },
            ),
          ),
        ),
        barGroups: groupOutput.values.asMap().entries.map((e) {
          return BarChartGroupData(
            x: e.key,
            barRods: [
              BarChartRodData(
                toY: e.value,
                width: 32,
                borderRadius: BorderRadius.circular(6),
                gradient: LinearGradient(
                  begin: Alignment.bottomCenter,
                  end: Alignment.topCenter,
                  colors: [Colors.blue.shade700, Colors.blue.shade400],
                ),
              ),
            ],
          );
        }).toList(),
      ),
    );
  }
}

// ─── Current Shift Logs List ────────────────────────────────────────────────────

class _ShiftLogsList extends StatelessWidget {
  final List<ShiftLogEntry> logs;
  final bool isDark;

  const _ShiftLogsList({required this.logs, required this.isDark});

  @override
  Widget build(BuildContext context) {
    if (logs.isEmpty) {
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
            'No logs for this shift yet',
            style: TextStyle(
              fontSize: 13,
              color: isDark ? AppColors.darkTextSecondary : AppColors.lightTextSecondary,
            ),
          ),
        ),
      );
    }

    return Column(
      children: logs
          .map((log) => Padding(
                padding: const EdgeInsets.only(bottom: 10),
                child: _buildLogCard(log),
              ))
          .toList(),
    );
  }

  Widget _buildLogCard(ShiftLogEntry log) {
    final statusColor = log.machineStatus ? AppColors.online : AppColors.error;

    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(12),
      decoration: BoxDecoration(
        color: isDark ? AppColors.darkSurface : AppColors.lightSurface,
        borderRadius: BorderRadius.circular(12),
        border: Border.all(
          color: isDark ? AppColors.darkBorder : AppColors.lightBorder,
        ),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Text(
                log.machineNumber ?? '—',
                style: TextStyle(
                  fontWeight: FontWeight.bold,
                  fontSize: 15,
                  color: isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary,
                ),
              ),
              const SizedBox(width: 8),
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
                decoration: BoxDecoration(
                  color: statusColor.withValues(alpha: 0.12),
                  borderRadius: BorderRadius.circular(8),
                ),
                child: Text(
                  log.machineStatus ? 'ON' : 'OFF',
                  style: TextStyle(
                    fontSize: 10,
                    fontWeight: FontWeight.w600,
                    color: statusColor,
                  ),
                ),
              ),
              const Spacer(),
              Text(
                '${_pad2(log.loggedAt.hour)}:${_pad2(log.loggedAt.minute)}',
                style: TextStyle(
                  fontSize: 11,
                  color: isDark ? AppColors.darkTextSecondary : AppColors.lightTextSecondary,
                ),
              ),
            ],
          ),
          if (log.machineStatus) ...[
            const SizedBox(height: 6),
            if (log.customerName != null || log.productName != null)
              Text(
                [log.customerName, log.productName].where((s) => s != null).join(' · '),
                style: TextStyle(
                  fontSize: 12,
                  color: isDark ? AppColors.darkTextSecondary : AppColors.lightTextSecondary,
                ),
                maxLines: 1,
                overflow: TextOverflow.ellipsis,
              ),
            const SizedBox(height: 8),
            Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                _miniMetric('Output', log.outputKgHr, 'kg/hr'),
                _miniMetric('Yield', log.yieldValue, ''),
                _miniMetric('BUR', log.burValue, ''),
                _miniMetric('RPM', log.rpm, ''),
              ],
            ),
          ] else if (log.offNote != null) ...[
            const SizedBox(height: 4),
            Text(
              log.offNote!,
              style: TextStyle(
                fontSize: 12,
                fontStyle: FontStyle.italic,
                color: isDark ? AppColors.darkTextSecondary : AppColors.lightTextSecondary,
              ),
            ),
          ],
        ],
      ),
    );
  }

  Widget _miniMetric(String label, double? value, String unit) {
    return Column(
      children: [
        Text(
          label,
          style: TextStyle(
            fontSize: 9,
            color: isDark ? AppColors.darkTextSecondary : AppColors.lightTextSecondary,
          ),
        ),
        Text(
          value != null ? '${value.toStringAsFixed(value.abs() < 10 ? 3 : 1)}$unit' : '—',
          style: const TextStyle(
            fontSize: 11,
            fontWeight: FontWeight.bold,
            color: AppColors.primary,
          ),
        ),
      ],
    );
  }
}

// ─── Skeleton ───────────────────────────────────────────────────────────────────

class _DashboardSkeleton extends StatelessWidget {
  final bool isDark;

  const _DashboardSkeleton({required this.isDark});

  @override
  Widget build(BuildContext context) {
    final shimmer = isDark ? AppColors.darkBorder : AppColors.lightBorder;

    Widget block(double height) => Container(
          height: height,
          margin: const EdgeInsets.only(bottom: 12),
          decoration: BoxDecoration(
            color: isDark ? AppColors.darkSurface : AppColors.lightSurface,
            borderRadius: BorderRadius.circular(16),
            border: Border.all(color: shimmer),
          ),
        );

    return Column(
      children: [
        block(150),
        block(260),
        block(240),
        block(260),
      ],
    );
  }
}
