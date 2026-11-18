import 'api_service.dart';

class CustomerOrderService {
  // 1. Mengambil Daftar Menu yang Aktif
  static Future<Map<String, dynamic>> getMenus() async {
    return await ApiService.get('customer/menus');
  }

  // 2. Membuat Pesanan Baru dari APK
  static Future<Map<String, dynamic>> createOrder(
      int tableNumber, String paymentMethod, List<Map<String, dynamic>> items) async {
    return await ApiService.post('customer/orders', {
      'table_number': tableNumber,
      'payment_method': paymentMethod,
      'items': items, // Format: [{'menu_id': 1, 'quantity': 2}]
    });
  }

  // 3. Memantau Status & Struk Pesanan Sendiri
  static Future<Map<String, dynamic>> getMyOrders() async {
    return await ApiService.get('customer/orders');
  }
}