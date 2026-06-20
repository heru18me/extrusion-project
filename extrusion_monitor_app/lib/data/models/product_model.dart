/// Merepresentasikan model data spesifikasi produk dari API.
class ProductModel {
  final int id;
  final String itemName;
  final int layer;
  final double density;
  final double thickness;
  final double width;
  final bool isActive;

  const ProductModel({
    required this.id,
    required this.itemName,
    required this.layer,
    required this.density,
    required this.thickness,
    required this.width,
    required this.isActive,
  });

  factory ProductModel.fromJson(Map<String, dynamic> json) {
    return ProductModel(
      id: json['id'] as int,
      itemName: json['item_name'] as String,
      layer: json['layer'] as int,
      density: (json['density'] as num).toDouble(),
      thickness: (json['thickness'] as num).toDouble(),
      width: (json['width'] as num).toDouble(),
      isActive: json['is_active'] == true || json['is_active'] == 1,
    );
  }

  Map<String, dynamic> toJson() => {
        'id': id,
        'item_name': itemName,
        'layer': layer,
        'density': density,
        'thickness': thickness,
        'width': width,
        'is_active': isActive,
      };

  @override
  String toString() => 'ProductModel(id: $id, itemName: $itemName)';
}
