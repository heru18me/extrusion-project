/// Merepresentasikan model data mesin dari API.
class MachineModel {
  final int id;
  final String machineNumber;
  final double maxRpm;
  final double maxLineSpeed;
  final double maxBlowerHz;
  final double dieHeadSize;
  final String inputMode; // 'manual' atau 'iot'
  final bool isActive;

  const MachineModel({
    required this.id,
    required this.machineNumber,
    required this.maxRpm,
    required this.maxLineSpeed,
    required this.maxBlowerHz,
    required this.dieHeadSize,
    required this.inputMode,
    required this.isActive,
  });

  factory MachineModel.fromJson(Map<String, dynamic> json) {
    return MachineModel(
      id: json['id'] as int,
      machineNumber: json['machine_number'] as String,
      maxRpm: (json['max_rpm'] as num).toDouble(),
      maxLineSpeed: (json['max_line_speed'] as num).toDouble(),
      maxBlowerHz: (json['max_blower_hz'] as num).toDouble(),
      dieHeadSize: (json['die_head_size'] as num).toDouble(),
      inputMode: json['input_mode'] as String,
      isActive: json['is_active'] == true || json['is_active'] == 1,
    );
  }

  Map<String, dynamic> toJson() => {
        'id': id,
        'machine_number': machineNumber,
        'max_rpm': maxRpm,
        'max_line_speed': maxLineSpeed,
        'max_blower_hz': maxBlowerHz,
        'die_head_size': dieHeadSize,
        'input_mode': inputMode,
        'is_active': isActive,
      };

  /// Mengembalikan true jika mesin telah dikonfigurasi (semua batas maksimum dan ukuran die head > 0).
  bool get isConfigured =>
      maxRpm > 0 && maxLineSpeed > 0 && maxBlowerHz > 0 && dieHeadSize > 0;

  @override
  String toString() =>
      'MachineModel(id: $id, machineNumber: $machineNumber, inputMode: $inputMode, isConfigured: $isConfigured)';
}
