/// Merepresentasikan model status runtime mesin (Running / Stopped / No Data).
class MachineStatusModel {
  final int machineId;
  final String machineNumber;
  final bool? machineStatus; // null jika belum ada log terkirim
  final String inputMode;
  final DateTime? lastLoggedAt;
  final String? operatorName;
  final String? offNote;
  final double? outputKgHr;
  final double? outputPerShift;
  final double? targetOutputPerShift;
  final String? lastLoggedDate;

  const MachineStatusModel({
    required this.machineId,
    required this.machineNumber,
    this.machineStatus,
    required this.inputMode,
    this.lastLoggedAt,
    this.operatorName,
    this.offNote,
    this.outputKgHr,
    this.outputPerShift,
    this.targetOutputPerShift,
    this.lastLoggedDate,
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
        'output_kg_hr': outputKgHr,
        'output_per_shift': outputPerShift,
        'target_output_per_shift': targetOutputPerShift,
        'last_logged_date': lastLoggedDate,
      };

  @override
  String toString() =>
      'MachineStatusModel(machineId: $machineId, machineNumber: $machineNumber, machineStatus: $machineStatus)';
}
