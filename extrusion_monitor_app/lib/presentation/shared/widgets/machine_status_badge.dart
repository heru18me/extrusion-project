import 'package:flutter/material.dart';

import '../../../core/constants/app_colors.dart';

/// Badge status untuk mesin (ONLINE / OFFLINE / NO DATA).
class MachineStatusBadge extends StatelessWidget {
  final bool? status;

  const MachineStatusBadge({
    super.key,
    required this.status,
  });

  @override
  Widget build(BuildContext context) {
    final String text;
    final Color color;

    switch (status) {
      case true:
        text = 'ONLINE';
        color = AppColors.online;
        break;
      case false:
        text = 'OFFLINE';
        color = AppColors.offline;
        break;
      default:
        text = 'NO DATA';
        color = AppColors.noData;
    }

    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
      decoration: BoxDecoration(
        color: color.withValues(alpha: 0.12),
        borderRadius: BorderRadius.circular(4),
        border: Border.all(color: color.withValues(alpha: 0.5), width: 1),
      ),
      child: Text(
        text,
        style: TextStyle(
          color: color,
          fontSize: 11,
          fontWeight: FontWeight.bold,
          letterSpacing: 0.5,
        ),
      ),
    );
  }
}
