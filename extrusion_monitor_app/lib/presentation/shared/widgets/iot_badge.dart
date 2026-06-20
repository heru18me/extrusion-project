import 'package:flutter/material.dart';

import '../../../core/constants/app_colors.dart';

/// Badge indikator mode IoT aktif ("AUTO — IoT sensor active").
class IotBadge extends StatelessWidget {
  const IotBadge({super.key});

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
      decoration: BoxDecoration(
        color: AppColors.info.withValues(alpha: 0.12),
        borderRadius: BorderRadius.circular(4),
        border: Border.all(color: AppColors.info.withValues(alpha: 0.5), width: 1),
      ),
      child: const Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          Icon(Icons.sensors, size: 14, color: AppColors.info),
          SizedBox(width: 4),
          Text(
            'AUTO — IoT sensor active',
            style: TextStyle(
              color: AppColors.info,
              fontSize: 11,
              fontWeight: FontWeight.bold,
            ),
          ),
        ],
      ),
    );
  }
}
