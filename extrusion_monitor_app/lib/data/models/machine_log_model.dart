/// Merepresentasikan model log mesin untuk pencatatan riwayat produksi.
class MachineLogModel {
  final int id;
  final int machineId;
  final String machineNumber;
  final int operatorId;
  final String? operatorName;
  final int? productId;
  final int? customerId;
  final String? customerName;
  final String? productName;
  final String? revision;
  final int shift;
  final bool machineStatus;
  final String? offNote;
  final double? rpm;
  final double? lineSpeed;
  final double? blowerHz;
  final double? stabilizerSize;
  final double? outputKgHr;
  final double? yieldValue;
  final double? burValue;
  final double snapshotMaxRpm;
  final double snapshotMaxSpeed;
  final double snapshotMaxBlower;
  final double snapshotDieHead;
  final DateTime loggedAt;

  const MachineLogModel({
    required this.id,
    required this.machineId,
    required this.machineNumber,
    required this.operatorId,
    this.operatorName,
    this.productId,
    this.customerId,
    this.customerName,
    this.productName,
    this.revision,
    required this.shift,
    required this.machineStatus,
    this.offNote,
    this.rpm,
    this.lineSpeed,
    this.blowerHz,
    this.stabilizerSize,
    this.outputKgHr,
    this.yieldValue,
    this.burValue,
    required this.snapshotMaxRpm,
    required this.snapshotMaxSpeed,
    required this.snapshotMaxBlower,
    required this.snapshotDieHead,
    required this.loggedAt,
  });

  factory MachineLogModel.fromJson(Map<String, dynamic> json) {
    return MachineLogModel(
      id: json['id'] as int,
      machineId: json['machine_id'] as int? ?? 0,
      machineNumber: json['machine_number'] as String? ?? '',
      operatorId: json['operator_id'] as int? ?? 0,
      operatorName: json['operator_name'] as String?,
      productId: json['product_id'] as int?,
      customerId: json['customer_id'] as int?,
      customerName: json['customer_name'] as String?,
      productName: json['product_name'] as String?,
      revision: json['revision'] as String?,
      shift: json['shift'] as int,
      machineStatus: json['machine_status'] == true || json['machine_status'] == 1,
      offNote: json['off_note'] as String?,
      rpm: json['rpm'] != null ? (json['rpm'] as num).toDouble() : null,
      lineSpeed: json['line_speed'] != null ? (json['line_speed'] as num).toDouble() : null,
      blowerHz: json['blower_hz'] != null ? (json['blower_hz'] as num).toDouble() : null,
      stabilizerSize: json['stabilizer_size'] != null ? (json['stabilizer_size'] as num).toDouble() : null,
      outputKgHr: json['output_kg_hr'] != null ? (json['output_kg_hr'] as num).toDouble() : null,
      yieldValue: json['yield_value'] != null ? (json['yield_value'] as num).toDouble() : null,
      burValue: json['bur_value'] != null ? (json['bur_value'] as num).toDouble() : null,
      snapshotMaxRpm: ((json['snapshot_max_rpm'] ?? 0.0) as num).toDouble(),
      snapshotMaxSpeed: ((json['snapshot_max_speed'] ?? 0.0) as num).toDouble(),
      snapshotMaxBlower: ((json['snapshot_max_blower'] ?? 0.0) as num).toDouble(),
      snapshotDieHead: ((json['snapshot_die_head'] ?? 0.0) as num).toDouble(),
      loggedAt: DateTime.parse(json['logged_at'] as String),
    );
  }

  Map<String, dynamic> toJson() => {
        'id': id,
        'machine_id': machineId,
        'machine_number': machineNumber,
        'operator_id': operatorId,
        'operator_name': operatorName,
        'product_id': productId,
        'customer_id': customerId,
        'customer_name': customerName,
        'product_name': productName,
        'revision': revision,
        'shift': shift,
        'machine_status': machineStatus,
        'off_note': offNote,
        'rpm': rpm,
        'line_speed': lineSpeed,
        'blower_hz': blowerHz,
        'stabilizer_size': stabilizerSize,
        'output_kg_hr': outputKgHr,
        'yield_value': yieldValue,
        'bur_value': burValue,
        'snapshot_max_rpm': snapshotMaxRpm,
        'snapshot_max_speed': snapshotMaxSpeed,
        'snapshot_max_blower': snapshotMaxBlower,
        'snapshot_die_head': snapshotDieHead,
        'logged_at': loggedAt.toIso8601String(),
      };
}
