import 'package:flutter/material.dart';

import '../../../core/constants/app_colors.dart';

/// Widget indikator kapasitas parameter dengan bar warna dinamis berdasarkan persentase.
class CapacityIndicator extends StatelessWidget {
  final double? percentage;
  final String label;

  const CapacityIndicator({
    super.key,
    required this.percentage,
    required this.label,
  });

  @override
  Widget build(BuildContext context) {
    final isDark = Theme.of(context).brightness == Brightness.dark;
    
    // Format label persentase
    final displayPct = percentage != null ? '${percentage!.toStringAsFixed(2)}%' : '—';
    final progressVal = percentage != null ? (percentage! / 100).clamp(0.0, 1.0) : 0.0;

    // Warna progress bar dinamis: Hijau (<85%), Oranye (85%-95%), Merah (>95%)
    Color barColor = AppColors.success;
    if (percentage != null) {
      if (percentage! > 95) {
        barColor = AppColors.error;
      } else if (percentage! > 85) {
        barColor = AppColors.warning;
      }
    }

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Row(
          mainAxisAlignment: MainAxisAlignment.spaceBetween,
          children: [
            Text(
              label,
              style: TextStyle(
                fontSize: 12,
                color: isDark ? AppColors.darkTextSecondary : AppColors.lightTextSecondary,
                fontWeight: FontWeight.w500,
              ),
            ),
            Text(
              displayPct,
              style: TextStyle(
                fontSize: 12,
                color: percentage != null ? barColor : (isDark ? AppColors.darkTextHint : AppColors.lightTextHint),
                fontWeight: FontWeight.bold,
              ),
            ),
          ],
        ),
        const SizedBox(height: 6),
        ClipRRect(
          borderRadius: BorderRadius.circular(4),
          child: LinearProgressIndicator(
            value: progressVal,
            backgroundColor: isDark ? AppColors.darkBorder : AppColors.lightBorder,
            valueColor: AlwaysStoppedAnimation<Color>(percentage != null ? barColor : Colors.transparent),
            minHeight: 8,
          ),
        ),
      ],
    );
  }
}
