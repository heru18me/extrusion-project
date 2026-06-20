/// Merepresentasikan data user (admin atau operator) dari API.
class UserModel {
  final int id;
  final String name;
  final String email;
  final String role; // 'admin' | 'operator'
  final String? operatorNumber;
  final String? dateJoined;
  final String? workingDuration;
  final bool isActive;

  const UserModel({
    required this.id,
    required this.name,
    required this.email,
    required this.role,
    this.operatorNumber,
    this.dateJoined,
    this.workingDuration,
    required this.isActive,
  });

  factory UserModel.fromJson(Map<String, dynamic> json) {
    return UserModel(
      id: json['id'] as int,
      name: json['name'] as String? ?? '',
      email: json['email'] as String? ?? '',
      role: json['role'] as String? ?? 'operator',
      operatorNumber: json['operator_number'] as String?,
      dateJoined: json['date_joined'] as String?,
      workingDuration: json['working_duration'] as String?,
      isActive: json['is_active'] == true || json['is_active'] == 1,
    );
  }

  Map<String, dynamic> toJson() => {
        'id': id,
        'name': name,
        'email': email,
        'role': role,
        'operator_number': operatorNumber,
        'date_joined': dateJoined,
        'working_duration': workingDuration,
        'is_active': isActive,
      };

  bool get isAdmin => role == 'admin';
  bool get isOperator => role == 'operator';

  UserModel copyWith({
    int? id,
    String? name,
    String? email,
    String? role,
    String? operatorNumber,
    String? dateJoined,
    String? workingDuration,
    bool? isActive,
  }) {
    return UserModel(
      id: id ?? this.id,
      name: name ?? this.name,
      email: email ?? this.email,
      role: role ?? this.role,
      operatorNumber: operatorNumber ?? this.operatorNumber,
      dateJoined: dateJoined ?? this.dateJoined,
      workingDuration: workingDuration ?? this.workingDuration,
      isActive: isActive ?? this.isActive,
    );
  }

  @override
  String toString() => 'UserModel(id: $id, name: $name, role: $role)';
}
