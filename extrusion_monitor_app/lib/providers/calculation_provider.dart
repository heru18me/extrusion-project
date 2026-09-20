import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../core/utils/calculation_utils.dart';
import 'log_form_provider.dart';

/// Hasil kalkulasi real-time yang diekspos ke UI.
class CalculationResult {
  final double? rpmPct;
  final double? speedPct;
  final double? blowerPct;
  final double? outputKgHr;
  final double? outputPerShift;
  final double? yieldValue;
  final double? burValue;
  final bool hasError;
  final String? errorMessage;

  const CalculationResult({
    this.rpmPct,
    this.speedPct,
    this.blowerPct,
    this.outputKgHr,
    this.outputPerShift,
    this.yieldValue,
    this.burValue,
    this.hasError = false,
    this.errorMessage,
  });
}

/// Provider derived (sinkron) yang menghitung persentase kapasitas, output, yield, dan BUR secara real-time.
final calculationProvider = Provider<CalculationResult>((ref) {
  final form = ref.watch(logFormProvider);
  final machine = form.selectedMachine;
  final product = form.selectedProduct;

  // Jika mesin belum dipilih, tidak ada kalkulasi yang dilakukan
  if (machine == null) {
    return const CalculationResult();
  }

  // Hitung persentase kapasitas untuk RPM, Line Speed, dan Blower
  final rpmPct = CalculationUtils.calculateCapacity(form.rpm, machine.maxRpm);
  final speedPct = CalculationUtils.calculateCapacity(form.lineSpeed, machine.maxLineSpeed);
  final blowerPct = CalculationUtils.calculateCapacity(form.blowerHz, machine.maxBlowerHz);

  // Jika status mesin OFF, hentikan kalkulasi output, yield, dan BUR
  if (!form.machineStatus) {
    return CalculationResult(
      rpmPct: rpmPct,
      speedPct: speedPct,
      blowerPct: blowerPct,
    );
  }

  // Hitung output jika produk dan line speed telah ditentukan
  double? outputKgHr;
  if (product != null && form.lineSpeed != null && form.lineSpeed! > 0) {
    outputKgHr = CalculationUtils.calculateOutput(
      layer: product.layer,
      density: product.density,
      thickness: product.thickness,
      width: product.width,
      lineSpeed: form.lineSpeed!,
    );
  }

  // Output per shift dihitung di sisi klien saja (kg/shift), tidak dikirim ke API
  final double? outputPerShift = outputKgHr != null ? outputKgHr * 12 : null;

  // Hitung yield jika output dan RPM tersedia
  double? yieldValue;
  if (outputKgHr != null && form.rpm != null) {
    yieldValue = CalculationUtils.calculateYield(
      outputKgHr: outputKgHr,
      rpm: form.rpm!,
    );
  }

  // Hitung BUR jika produk tersedia (menggunakan die head mesin dan stabilizer opsional)
  double? burValue;
  if (product != null) {
    burValue = CalculationUtils.calculateBUR(
      width: product.width,
      stabilizerSize: form.stabilizerSize,
      dieHeadSize: machine.dieHeadSize,
    );
  }

  return CalculationResult(
    rpmPct: rpmPct,
    speedPct: speedPct,
    blowerPct: blowerPct,
    outputKgHr: outputKgHr,
    outputPerShift: outputPerShift,
    yieldValue: yieldValue,
    burValue: burValue,
  );
});
