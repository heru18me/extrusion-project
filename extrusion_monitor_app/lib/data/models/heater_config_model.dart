/// Merepresentasikan model konfigurasi zona pemanas (heater zone).
class HeaterConfigModel {
  final int id;
  final int machineId; // Default 0 jika tidak dikirim oleh API
  final String? screwName; // null = single screw; 'A-OUT'/'B-MID'/'C-INNER' = multi-screw
  final String zoneName;
  final int orderPosition;
  final bool isActive;

  const HeaterConfigModel({
    required this.id,
    this.machineId = 0,
    this.screwName,
    required this.zoneName,
    required this.orderPosition,
    required this.isActive,
  });

  bool get isMultiScrew => screwName != null;

  factory HeaterConfigModel.fromJson(Map<String, dynamic> json) {
    return HeaterConfigModel(
      id: (json['id'] as num?)?.toInt() ?? 0,
      machineId: (json['machine_id'] as num?)?.toInt() ?? 0,
      screwName: json['screw_name'] as String?,
      zoneName: json['zone_name'] as String? ?? '',
      orderPosition: (json['order_position'] as num?)?.toInt() ?? 0,
      isActive: json['is_active'] == true || json['is_active'] == 1,
    );
  }

  Map<String, dynamic> toJson() => {
        'id': id,
        'machine_id': machineId,
        'screw_name': screwName,
        'zone_name': zoneName,
        'order_position': orderPosition,
        'is_active': isActive,
      };

  @override
  String toString() =>
      'HeaterConfigModel(id: $id, machineId: $machineId, screwName: $screwName, zoneName: $zoneName)';
}
