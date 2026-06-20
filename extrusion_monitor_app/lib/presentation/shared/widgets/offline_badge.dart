import 'package:flutter/material.dart';

import '../../../core/constants/app_colors.dart';

/// Badge indikator ketika terdapat log yang tertunda dalam antrean offline ("Offline — {n} record(s) pending").
class OfflineBadge extends StatelessWidget {
  final int pendingCount;

  const OfflineBadge({
    super.key,
    required this.pendingCount,
  });

  @override
  Widget build(BuildContext context) {
    if (pendingCount <= 0) return const SizedBox.shrink();

    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
      decoration: BoxDecoration(
        color: AppColors.warning.withValues(alpha: 0.12),
        borderRadius: BorderRadius.circular(8),
        border: Border.all(color: AppColors.warning.withValues(alpha: 0.5), width: 1),
      ),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          const Icon(Icons.cloud_off, size: 16, color: AppColors.warning),
          const SizedBox(width: 8),
          Text(
            'Offline — $pendingCount record(s) pending',
            style: const TextStyle(
              color: AppColors.warning,
              fontSize: 13,
              fontWeight: FontWeight.w600,
            ),
          ),
        ],
      ),
    );
  }
}
