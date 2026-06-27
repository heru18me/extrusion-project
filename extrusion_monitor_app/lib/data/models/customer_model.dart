class CustomerModel {
  final int id;
  final String name;
  final bool isActive;

  const CustomerModel({
    required this.id,
    required this.name,
    required this.isActive,
  });

  factory CustomerModel.fromJson(Map<String, dynamic> json) {
    return CustomerModel(
      id: json['id'] as int,
      name: json['name'] as String,
      isActive: json['is_active'] == true || json['is_active'] == 1,
    );
  }
}
