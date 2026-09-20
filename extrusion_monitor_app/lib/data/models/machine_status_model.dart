/// Merepresentasikan model status runtime mesin (Running / Stopped / No Data).
class MachineStatusModel {
  final int machineId;
  final String machineNumber;
  final bool? machineStatus; // null jika belum ada log terkirim
  final String inputMode;
  final DateTime? lastLoggedAt;
  final String? operatorName;
  final String? offNote;
  final double? rpm;
  final double? lineSpeed;
  final double? blower;
  final double? outputKgHr;
  final double? outputPerShift;
  final double? targetOutputPerShift;
  final String? lastLoggedDate;
  final String? customerName;
  final String? productName;
  final double? productThickness;
  final double? productWidth;
  final double? yieldValue;
  final double? burValue;

  const MachineStatusModel({
    required this.machineId,
    required this.machineNumber,
    this.machineStatus,
    required this.inputMode,
    this.lastLoggedAt,
    this.operatorName,
    this.offNote,
    this.rpm,
    this.lineSpeed,
    this.blower,
    this.outputKgHr,
    this.outputPerShift,
    this.targetOutputPerShift,
    this.lastLoggedDate,
    this.customerName,
    this.productName,
    this.productThickness,
    this.productWidth,
    this.yieldValue,
    this.burValue,
  });

  factory MachineStatusModel.fromJson(Map<String, dynamic> json) {
    return MachineStatusModel(
      machineId: json['machine_id'] as int,
      machineNumber: json['machine_number'] as String,
      machineStatus: json['machine_status'] as bool?,
      inputMode: json['input_mode'] as String,
      lastLoggedAt: json['last_logged_at'] != null
          ? DateTime.parse(json['last_logged_at'] as String)
          : null,
      operatorName: json['operator_name'] as String?,
      offNote: json['off_note'] as String?,
      rpm: json['rpm'] != null ? (json['rpm'] as num).toDouble() : null,
      lineSpeed: json['line_speed'] != null
          ? (json['line_speed'] as num).toDouble()
          : null,
      blower: json['blower_hz'] != null
          ? (json['blower_hz'] as num).toDouble()
          : null,
      outputKgHr: json['output_kg_hr'] != null
          ? (json['output_kg_hr'] as num).toDouble()
          : null,
      outputPerShift: json['output_per_shift'] != null
          ? (json['output_per_shift'] as num).toDouble()
          : null,
      targetOutputPerShift: json['target_output_per_shift'] != null
          ? (json['target_output_per_shift'] as num).toDouble()
          : null,
      lastLoggedDate: json['last_logged_date'] as String?,
      customerName: json['customer_name'] as String?,
      productName: json['product_name'] as String?,
      productThickness: json['product_thickness'] != null
          ? (json['product_thickness'] as num).toDouble()
          : null,
      productWidth: json['product_width'] != null
          ? (json['product_width'] as num).toDouble()
          : null,
      yieldValue: json['yield_value'] != null
          ? (json['yield_value'] as num).toDouble()
          : null,
      burValue: json['bur_value'] != null
          ? (json['bur_value'] as num).toDouble()
          : null,
    );
  }

  Map<String, dynamic> toJson() => {
        'machine_id': machineId,
        'machine_number': machineNumber,
        'machine_status': machineStatus,
        'input_mode': inputMode,
        'last_logged_at': lastLoggedAt?.toIso8601String(),
        'operator_name': operatorName,
        'off_note': offNote,
        'rpm': rpm,
        'line_speed': lineSpeed,
        'blower_hz': blower,
        'output_kg_hr': outputKgHr,
        'output_per_shift': outputPerShift,
        'target_output_per_shift': targetOutputPerShift,
        'last_logged_date': lastLoggedDate,
        'customer_name': customerName,
        'product_name': productName,
        'product_thickness': productThickness,
        'product_width': productWidth,
        'yield_value': yieldValue,
        'bur_value': burValue,
      };

  @override
  String toString() =>
      'MachineStatusModel(machineId: $machineId, machineNumber: $machineNumber, machineStatus: $machineStatus)';
}
