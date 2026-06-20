/// Merepresentasikan model status runtime mesin (Running / Stopped / No Data).
class MachineStatusModel {
  final int machineId;
  final String machineNumber;
  final bool? machineStatus; // null jika belum ada log terkirim
  final String inputMode;
  final DateTime? lastLoggedAt;
  final String? operatorName;
  final String? offNote;

  const MachineStatusModel({
    required this.machineId,
    required this.machineNumber,
    this.machineStatus,
    required this.inputMode,
    this.lastLoggedAt,
    this.operatorName,
    this.offNote,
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
      };

  @override
  String toString() =>
      'MachineStatusModel(machineId: $machineId, machineNumber: $machineNumber, machineStatus: $machineStatus)';
}
