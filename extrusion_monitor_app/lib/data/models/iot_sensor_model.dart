/// Model untuk satu pembacaan zona heater dari ESP32.
class IotHeaterReading {
  final String zone;
  final double temp;

  const IotHeaterReading({
    required this.zone,
    required this.temp,
  });

  /// Membuat [IotHeaterReading] dari response JSON API.
  factory IotHeaterReading.fromJson(Map<String, dynamic> json) {
    return IotHeaterReading(
      zone: json['zone'] as String? ?? '',
      temp: (json['temp'] as num?)?.toDouble() ?? 0.0,
    );
  }

  /// Mengonversi model ke format JSON.
  Map<String, dynamic> toJson() => {
        'zone': zone,
        'temp': temp,
      };
}

/// Model utama untuk data sensor IoT (ESP32) terbaru per mesin.
///
/// Digunakan untuk auto-fill form operator saat input_mode = 'iot'.
/// Referensi endpoint: GET /api/v1/iot/readings/latest/{machine_id}
class IotSensorModel {
  final int machineId;
  final String machineNumber;

  /// RPM dari ESP32. Bisa null jika sensor tidak mengirimkan nilai.
  final double? rpm;

  /// Kecepatan lini dari ESP32 dalam m/min. Bisa null.
  final double? lineSpeed;

  /// Frekuensi blower dari ESP32 dalam Hz. Bisa null.
  final double? blowerHz;

  /// Daftar pembacaan suhu zona heater.
  final List<IotHeaterReading> heaterData;

  /// Waktu perekaman data dari ESP32.
  final DateTime recordedAt;

  const IotSensorModel({
    required this.machineId,
    required this.machineNumber,
    this.rpm,
    this.lineSpeed,
    this.blowerHz,
    required this.heaterData,
    required this.recordedAt,
  });

  /// Membuat [IotSensorModel] dari response JSON API.
  ///
  /// Semua field numerik nullable untuk mengantisipasi data parsial dari ESP32.
  factory IotSensorModel.fromJson(Map<String, dynamic> json) {
    // Parse daftar heater_data dari array JSON
    final rawHeaters = json['heater_data'];
    final List<IotHeaterReading> parsedHeaters = [];
    if (rawHeaters is List) {
      for (final item in rawHeaters) {
        if (item is Map<String, dynamic>) {
          parsedHeaters.add(IotHeaterReading.fromJson(item));
        }
      }
    }

    return IotSensorModel(
      machineId: (json['machine_id'] as num?)?.toInt() ?? 0,
      machineNumber: json['machine_number'] as String? ?? '',
      rpm: (json['rpm'] as num?)?.toDouble(),
      lineSpeed: (json['line_speed'] as num?)?.toDouble(),
      blowerHz: (json['blower_hz'] as num?)?.toDouble(),
      heaterData: parsedHeaters,
      recordedAt: json['recorded_at'] != null
          ? DateTime.tryParse(json['recorded_at'] as String) ?? DateTime.now()
          : DateTime.now(),
    );
  }

  /// Mengonversi model ke format Map untuk kebutuhan debugging/logging.
  Map<String, dynamic> toJson() => {
        'machine_id': machineId,
        'machine_number': machineNumber,
        'rpm': rpm,
        'line_speed': lineSpeed,
        'blower_hz': blowerHz,
        'heater_data': heaterData.map((h) => h.toJson()).toList(),
        'recorded_at': recordedAt.toIso8601String(),
      };
}
