import 'api_service.dart';
import 'package:shared_preferences/shared_preferences.dart';

class CustomerAuthService {
  // 1. Registrasi Akun Pelanggan Baru
  static Future<Map<String, dynamic>> register(
      String name, String phone, String password) async {
    return await ApiService.post('customer/register', {
      'name': name,
      'phone': phone,
      'password': password,
      'password_confirmation': password,
    });
  }

  // 2. Login Pelanggan dengan Nomor HP
  static Future<Map<String, dynamic>> login(
      String phone, String password) async {
    var result = await ApiService.post('customer/login', {
      'phone': phone,
      'password': password,
    });

    if (result['success']) {
      // Simpan token autentikasi lokal
      String token = result['data']['token'];
      SharedPreferences prefs = await SharedPreferences.getInstance();
      await prefs.setString('auth_token', token);
    }
    return result;
  }

  // 3. Ganti Password Pelanggan
  static Future<Map<String, dynamic>> changePassword(
      String currentPassword, String newPassword) async {
    return await ApiService.post('customer/change-password', {
      'current_password': currentPassword,
      'new_password': newPassword,
      'new_password_confirmation': newPassword,
    });
  }

  // 4. Logout Pelanggan
  static Future<void> logout() async {
    SharedPreferences prefs = await SharedPreferences.getInstance();
    await prefs.remove('auth_token');
  }
}