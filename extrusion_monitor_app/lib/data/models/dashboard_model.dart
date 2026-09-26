/// Full dashboard payload returned by GET /api/v1/dashboard, mirroring the
/// web Dashboard (resources/views/dashboard/index.blade.php).
class DashboardModel {
  final ShiftInfo shift;
  final DashboardSummary summary;
  final List<TargetOutputEntry> targetOutputChart;
  final List<OutputTrendPoint> outputTrend;
  final MachineStatusToday machineStatusToday;
  final GroupOutput groupOutput;
  final List<ShiftLogEntry> shiftLogs;

  const DashboardModel({
    required this.shift,
    required this.summary,
    required this.targetOutputChart,
    required this.outputTrend,
    required this.machineStatusToday,
    required this.groupOutput,
    required this.shiftLogs,
  });

  factory DashboardModel.fromJson(Map<String, dynamic> json) {
    return DashboardModel(
      shift: ShiftInfo.fromJson(json['shift'] as Map<String, dynamic>),
      summary: DashboardSummary.fromJson(json['summary'] as Map<String, dynamic>),
      targetOutputChart: (json['target_output_chart'] as List<dynamic>)
          .map((e) => TargetOutputEntry.fromJson(e as Map<String, dynamic>))
          .toList(),
      outputTrend: (json['output_trend'] as List<dynamic>)
          .map((e) => OutputTrendPoint.fromJson(e as Map<String, dynamic>))
          .toList(),
      machineStatusToday: MachineStatusToday.fromJson(
        json['machine_status_today'] as Map<String, dynamic>,
      ),
      groupOutput:
          GroupOutput.fromJson(json['group_output'] as Map<String, dynamic>),
      shiftLogs: (json['shift_logs'] as List<dynamic>)
          .map((e) => ShiftLogEntry.fromJson(e as Map<String, dynamic>))
          .toList(),
    );
  }
}

class ShiftInfo {
  final int number;
  final String label;
  // Pre-formatted "H:i" strings from the API (server timezone,
  // Asia/Kuala_Lumpur) — never parsed as DateTime locally. Parsing these
  // as DateTime and reading .hour/.minute would silently convert to the
  // device's UTC-normalized time and desync the displayed shift window
  // from the web dashboard.
  final String start;
  final String end;
  final String serverTime;

  const ShiftInfo({
    required this.number,
    required this.label,
    required this.start,
    required this.end,
    required this.serverTime,
  });

  factory ShiftInfo.fromJson(Map<String, dynamic> json) {
    return ShiftInfo(
      number: json['number'] as int,
      label: json['label'] as String,
      start: json['start'] as String,
      end: json['end'] as String,
      serverTime: json['server_time'] as String,
    );
  }
}

class DashboardSummary {
  final int onlineCount;
  final int offlineCount;
  final int noDataCount;
  final double totalEstimatedOutput;

  const DashboardSummary({
    required this.onlineCount,
    required this.offlineCount,
    required this.noDataCount,
    required this.totalEstimatedOutput,
  });

  factory DashboardSummary.fromJson(Map<String, dynamic> json) {
    return DashboardSummary(
      onlineCount: json['online_count'] as int,
      offlineCount: json['offline_count'] as int,
      noDataCount: json['no_data_count'] as int,
      totalEstimatedOutput: (json['total_estimated_output'] as num).toDouble(),
    );
  }
}

class TargetOutputEntry {
  final String machineNumber;
  final int machineId;
  final double estimatedOutput;
  final double target;
  final double runningHours;
  final double downtimeHours;

  const TargetOutputEntry({
    required this.machineNumber,
    required this.machineId,
    required this.estimatedOutput,
    required this.target,
    required this.runningHours,
    required this.downtimeHours,
  });

  factory TargetOutputEntry.fromJson(Map<String, dynamic> json) {
    return TargetOutputEntry(
      machineNumber: json['machine_number'] as String,
      machineId: json['machine_id'] as int,
      estimatedOutput: (json['estimated_output'] as num).toDouble(),
      target: (json['target'] as num).toDouble(),
      runningHours: (json['running_hours'] as num).toDouble(),
      downtimeHours: (json['downtime_hours'] as num).toDouble(),
    );
  }
}

class OutputTrendPoint {
  final String date;
  final double output;

  const OutputTrendPoint({required this.date, required this.output});

  factory OutputTrendPoint.fromJson(Map<String, dynamic> json) {
    return OutputTrendPoint(
      date: json['date'] as String,
      output: (json['output'] as num).toDouble(),
    );
  }
}

class MachineStatusToday {
  final int online;
  final int offline;
  final int noData;
  final List<String> noDataMachines;

  const MachineStatusToday({
    required this.online,
    required this.offline,
    required this.noData,
    required this.noDataMachines,
  });

  factory MachineStatusToday.fromJson(Map<String, dynamic> json) {
    return MachineStatusToday(
      online: json['online'] as int,
      offline: json['offline'] as int,
      noData: json['no_data'] as int,
      noDataMachines: (json['no_data_machines'] as List<dynamic>)
          .map((e) => e as String)
          .toList(),
    );
  }
}

class GroupOutput {
  final List<String> labels;
  final List<double> values;

  const GroupOutput({required this.labels, required this.values});

  factory GroupOutput.fromJson(Map<String, dynamic> json) {
    return GroupOutput(
      labels: (json['labels'] as List<dynamic>).map((e) => e as String).toList(),
      values: (json['values'] as List<dynamic>)
          .map((e) => (e as num).toDouble())
          .toList(),
    );
  }
}

class ShiftLogEntry {
  final int id;
  final String? machineNumber;
  final String? operatorName;
  final String? customerName;
  final String? productName;
  final int shift;
  final bool machineStatus;
  final String? offNote;
  final double? rpm;
  final double? lineSpeed;
  final double? blowerHz;
  final double? outputKgHr;
  final double? yieldValue;
  final double? burValue;
  final DateTime loggedAt;

  const ShiftLogEntry({
    required this.id,
    this.machineNumber,
    this.operatorName,
    this.customerName,
    this.productName,
    required this.shift,
    required this.machineStatus,
    this.offNote,
    this.rpm,
    this.lineSpeed,
    this.blowerHz,
    this.outputKgHr,
    this.yieldValue,
    this.burValue,
    required this.loggedAt,
  });

  factory ShiftLogEntry.fromJson(Map<String, dynamic> json) {
    return ShiftLogEntry(
      id: json['id'] as int,
      machineNumber: json['machine_number'] as String?,
      operatorName: json['operator_name'] as String?,
      customerName: json['customer_name'] as String?,
      productName: json['product_name'] as String?,
      shift: json['shift'] as int,
      machineStatus: json['machine_status'] as bool,
      offNote: json['off_note'] as String?,
      rpm: (json['rpm'] as num?)?.toDouble(),
      lineSpeed: (json['line_speed'] as num?)?.toDouble(),
      blowerHz: (json['blower_hz'] as num?)?.toDouble(),
      outputKgHr: (json['output_kg_hr'] as num?)?.toDouble(),
      yieldValue: (json['yield_value'] as num?)?.toDouble(),
      burValue: (json['bur_value'] as num?)?.toDouble(),
      loggedAt: DateTime.parse(json['logged_at'] as String),
    );
  }
}
