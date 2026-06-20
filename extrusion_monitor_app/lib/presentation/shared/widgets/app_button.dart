import 'package:flutter/material.dart';
import '../../../core/constants/app_sizes.dart';

/// Button size variants as defined in CONTEXT.md (3 varian tombol).
enum AppButtonSize { small, medium, large }

/// Primary app button with three sizes and a loading state.
///
/// When [isLoading] is true, shows a circular spinner and [loadingLabel].
/// The button is disabled during loading to prevent double-taps.
class AppButton extends StatelessWidget {
  const AppButton({
    super.key,
    required this.label,
    required this.onPressed,
    this.loadingLabel,
    this.isLoading = false,
    this.size = AppButtonSize.large,
    this.isOutlined = false,
    this.isDanger = false,
    this.width,
    this.icon,
  });

  final String label;
  final String? loadingLabel;
  final VoidCallback? onPressed;
  final bool isLoading;
  final AppButtonSize size;
  final bool isOutlined;
  final bool isDanger;
  final double? width;
  final IconData? icon;

  double get _height => switch (size) {
        AppButtonSize.small => AppSizes.buttonSmall,
        AppButtonSize.medium => AppSizes.buttonMedium,
        AppButtonSize.large => AppSizes.buttonLarge,
      };

  double get _fontSize => switch (size) {
        AppButtonSize.small => 13,
        AppButtonSize.medium => 14,
        AppButtonSize.large => 16,
      };

  @override
  Widget build(BuildContext context) {
    final colorScheme = Theme.of(context).colorScheme;
    final effectiveOnPressed = (isLoading || onPressed == null) ? null : onPressed;

    final content = isLoading
        ? Row(
            mainAxisSize: MainAxisSize.min,
            children: [
              SizedBox(
                width: 18,
                height: 18,
                child: CircularProgressIndicator(
                  strokeWidth: 2,
                  valueColor: AlwaysStoppedAnimation<Color>(
                    isOutlined ? colorScheme.primary : Colors.white,
                  ),
                ),
              ),
              const SizedBox(width: 10),
              Text(loadingLabel ?? label),
            ],
          )
        : Row(
            mainAxisSize: MainAxisSize.min,
            children: [
              if (icon != null) ...[Icon(icon, size: _fontSize + 2), const SizedBox(width: 8)],
              Text(label),
            ],
          );

    final style = isOutlined
        ? OutlinedButton.styleFrom(
            minimumSize: Size(width ?? double.infinity, _height),
            textStyle: TextStyle(fontSize: _fontSize, fontWeight: FontWeight.w600),
            side: BorderSide(
              color: isDanger ? colorScheme.error : colorScheme.primary,
            ),
            foregroundColor: isDanger ? colorScheme.error : colorScheme.primary,
            shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
          )
        : ElevatedButton.styleFrom(
            minimumSize: Size(width ?? double.infinity, _height),
            textStyle: TextStyle(fontSize: _fontSize, fontWeight: FontWeight.w600),
            backgroundColor: isDanger ? colorScheme.error : null,
            shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
          );

    return SizedBox(
      width: width ?? double.infinity,
      height: _height,
      child: isOutlined
          ? OutlinedButton(onPressed: effectiveOnPressed, style: style, child: content)
          : ElevatedButton(onPressed: effectiveOnPressed, style: style, child: content),
    );
  }
}
