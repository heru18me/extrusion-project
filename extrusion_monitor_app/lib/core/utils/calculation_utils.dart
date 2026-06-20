/// Utility class for performing all production calculations on the Flutter side.
///
/// Mirrors the logic in Laravel's `CalculationService.php` exactly.
/// Used by [calculationProvider] — Sprint 8.
class CalculationUtils {
  CalculationUtils._();

  /// Returns percentage (0–100). Returns null if [max] <= 0.
  static double? capacity(double? value, double? max) {
    if (value == null || max == null || max <= 0) return null;
    return (value / max) * 100;
  }

  /// Output in Kg/Hr. Rounded to 2 decimal places.
  static double output({
    required int layer,
    required double density,
    required double thickness,
    required double width,
    required double lineSpeed,
  }) {
    final raw = (layer * density * thickness * width * 60 * lineSpeed) / 1000000;
    return double.parse(raw.toStringAsFixed(2));
  }

  /// Yield = output / rpm. Returns null if rpm <= 0. Rounded to 3 dp.
  static double? yield_({
    required double outputKgHr,
    required double rpm,
  }) {
    if (rpm <= 0) return null;
    final raw = outputKgHr / rpm;
    return double.parse(raw.toStringAsFixed(3));
  }

  /// BUR = (width / effectiveSize) * 0.6368.
  /// effectiveSize = stabilizerSize if > 0, else dieHeadSize.
  /// Returns null if effectiveSize <= 0. Rounded to 3 dp.
  static double? bur({
    required double width,
    double? stabilizerSize,
    required double dieHeadSize,
  }) {
    final effectiveSize = (stabilizerSize != null && stabilizerSize > 0)
        ? stabilizerSize
        : dieHeadSize;
    if (effectiveSize <= 0) return null;
    final raw = (width / effectiveSize) * 0.6368;
    return double.parse(raw.toStringAsFixed(3));
  }
}
