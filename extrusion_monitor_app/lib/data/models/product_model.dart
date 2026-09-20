/// Merepresentasikan model data spesifikasi produk dari API.
class ProductModel {
  final int id;
  final int customerId;
  final String? customerName;
  final String itemName;
  final String revision;
  final int layer;
  final double density;
  final double thickness;
  final double width;
  final double? lengthPerRoll;
  final String plasticType;
  final bool isActive;
  final double? targetBurMin;

  const ProductModel({
    required this.id,
    required this.customerId,
    this.customerName,
    required this.itemName,
    required this.revision,
    required this.layer,
    required this.density,
    required this.thickness,
    required this.width,
    this.lengthPerRoll,
    required this.plasticType,
    required this.isActive,
    this.targetBurMin,
  });

  factory ProductModel.fromJson(Map<String, dynamic> json) {
    return ProductModel(
      id: json['id'] as int,
      customerId: json['customer_id'] as int? ?? 0,
      customerName: json['customer']?['name'] as String? ??
          json['customer_name'] as String?,
      itemName: json['item_name'] as String,
      revision: json['revision'] as String? ?? '',
      layer: json['layer'] as int,
      density: (json['density'] as num).toDouble(),
      thickness: (json['thickness'] as num).toDouble(),
      width: (json['width'] as num).toDouble(),
      lengthPerRoll: (json['length_per_roll'] as num?)?.toDouble(),
      plasticType: json['plastic_type'] as String? ?? 'PE',
      isActive: json['is_active'] == true || json['is_active'] == 1,
      targetBurMin: json['target_bur_min'] != null
          ? (json['target_bur_min'] as num).toDouble()
          : null,
    );
  }

  Map<String, dynamic> toJson() => {
        'id': id,
        'customer_id': customerId,
        'item_name': itemName,
        'revision': revision,
        'layer': layer,
        'density': density,
        'thickness': thickness,
        'width': width,
        'length_per_roll': lengthPerRoll,
        'plastic_type': plasticType,
        'is_active': isActive,
        'target_bur_min': targetBurMin,
      };

  @override
  String toString() => 'ProductModel(id: $id, itemName: $itemName)';
}
