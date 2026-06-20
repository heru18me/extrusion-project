import 'package:flutter_test/flutter_test.dart';
import 'package:extrusion_monitor_app/core/utils/calculation_utils.dart';

void main() {
  group('CalculationUtils Unit Tests', () {
    test('calculateCapacity handles zero or invalid max', () {
      expect(CalculationUtils.calculateCapacity(75, 0), isNull);
      expect(CalculationUtils.calculateCapacity(75, -10), isNull);
      expect(CalculationUtils.calculateCapacity(null, 100), isNull);
      expect(CalculationUtils.calculateCapacity(75, null), isNull);
    });

    test('calculateCapacity calculates and rounds correct percentages', () {
      // RPM=75, max_rpm=100 -> capacity shows 75.00%
      expect(CalculationUtils.calculateCapacity(75, 100), equals(75.00));
      expect(CalculationUtils.calculateCapacity(75.5, 100), equals(75.50));
      expect(CalculationUtils.calculateCapacity(1, 3), equals(33.33));
    });

    test('calculateOutput calculates correct throughput', () {
      // Menggunakan lineSpeed=32 -> output = 85.32 Kg/Hr (sesuai dokumen kontrak & skenario pengujian)
      final output = CalculationUtils.calculateOutput(
        layer: 3,
        density: 0.923,
        thickness: 25,
        width: 1200,
        lineSpeed: 32,
      );
      expect(output, equals(85.32));
    });

    test('calculateYield handles zero rpm', () {
      expect(CalculationUtils.calculateYield(outputKgHr: 85.32, rpm: 0), isNull);
      expect(CalculationUtils.calculateYield(outputKgHr: 85.32, rpm: -5), isNull);
    });

    test('calculateYield calculates and rounds correct yield values', () {
      // Input output=85.32, rpm=75.5 -> yield = 1.130
      final y = CalculationUtils.calculateYield(outputKgHr: 85.32, rpm: 75.5);
      expect(y, equals(1.130));
    });

    test('calculateBUR handles zero effective size', () {
      expect(CalculationUtils.calculateBUR(width: 1200, dieHeadSize: 0, stabilizerSize: null), isNull);
      expect(CalculationUtils.calculateBUR(width: 1200, dieHeadSize: 0, stabilizerSize: 0), isNull);
    });

    test('calculateBUR calculates and rounds correct BUR values', () {
      // Input width=1200, dieHead=150, stabilizer=null -> BUR = 5.094
      final bur1 = CalculationUtils.calculateBUR(width: 1200, dieHeadSize: 150, stabilizerSize: null);
      expect(bur1, equals(5.094));

      // Input width=1200, stabilizer=160 -> BUR uses stabilizer not die head
      final bur2 = CalculationUtils.calculateBUR(width: 1200, dieHeadSize: 150, stabilizerSize: 160);
      expect(bur2, equals(4.776));
    });
  });
}
