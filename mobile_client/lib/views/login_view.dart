import 'package:flutter/material.dart';
import '../services/auth_service.dart';
import 'menu_view.dart';
import 'register_view.dart';

class LoginView extends StatefulWidget {
  const LoginView({super.key});
  @override
  State<LoginView> createState() => _LoginViewState();
}

class _LoginViewState extends State<LoginView> {
  final _formKey = GlobalKey<FormState>();
  final _phoneCtrl = TextEditingController();
  final _passCtrl = TextEditingController();
  bool _loading = false;
  bool _obscure = true;

  @override
  void dispose() {
    _phoneCtrl.dispose();
    _passCtrl.dispose();
    super.dispose();
  }

  void _login() async {
    if (!_formKey.currentState!.validate()) return;
    setState(() => _loading = true);
    var res = await CustomerAuthService.login(_phoneCtrl.text.trim(), _passCtrl.text);
    if (!mounted) return;
    setState(() => _loading = false);

    if (res['success']) {
      bool mustChange = res['data']['must_change_password'] == true ||
          res['data']['user']?['must_change_password'] == true ||
          res['data']['user']?['must_change_password'] == 1;

      if (mustChange) {
        _showForceChangePasswordDialog(_passCtrl.text);
      } else {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(content: Text('Login berhasil!'), backgroundColor: Colors.green),
        );
        Navigator.pushReplacement(context, MaterialPageRoute(builder: (_) => const MenuView()));
      }
    } else {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(res['message'] ?? 'Login gagal'), backgroundColor: Colors.red),
      );
    }
  }

  void _showForceChangePasswordDialog(String tempPassword) {
    final newCtrl = TextEditingController();
    final confirmCtrl = TextEditingController();
    final dialogKey = GlobalKey<FormState>();

    showDialog(
      context: context,
      barrierDismissible: false,
      builder: (ctx) => AlertDialog(
        title: const Text('Wajib Ganti Password Baru'),
        content: SingleChildScrollView(
          child: Form(
            key: dialogKey,
            child: Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                const Text(
                  'Password Anda baru saja direset oleh Kasir. Silakan buat password baru minimal 8 karakter untuk melanjutkan.',
                  style: TextStyle(fontSize: 13, color: Colors.black87),
                ),
                const SizedBox(height: 12),
                TextFormField(
                  controller: newCtrl,
                  obscureText: true,
                  decoration: const InputDecoration(labelText: 'Password Baru (Min. 8)'),
                  validator: (v) {
                    if (v == null || v.length < 8) return 'Minimal 8 karakter';
                    if (v == tempPassword) return 'Tidak boleh sama dengan password sementara';
                    return null;
                  },
                ),
                const SizedBox(height: 12),
                TextFormField(
                  controller: confirmCtrl,
                  obscureText: true,
                  decoration: const InputDecoration(labelText: 'Konfirmasi Password Baru'),
                  validator: (v) => v != newCtrl.text ? 'Password tidak sama' : null,
                ),
              ],
            ),
          ),
        ),
        actions: [
          ElevatedButton(
            onPressed: () async {
              if (!dialogKey.currentState!.validate()) return;
              final nav = Navigator.of(context);
              final dialogNav = Navigator.of(ctx);
              final messenger = ScaffoldMessenger.of(context);
              var res = await CustomerAuthService.changePassword(tempPassword, newCtrl.text);
              if (res['success']) {
                dialogNav.pop();
                messenger.showSnackBar(
                  const SnackBar(content: Text('Password berhasil diperbarui!'), backgroundColor: Colors.green),
                );
                nav.pushReplacement(MaterialPageRoute(builder: (_) => const MenuView()));
              } else {
                messenger.showSnackBar(
                  SnackBar(content: Text(res['message'] ?? 'Gagal mengganti password'), backgroundColor: Colors.red),
                );
              }
            },
            child: const Text('Simpan & Masuk'),
          ),
        ],
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: const Color(0xFFF8F9FA),
      body: SafeArea(
        child: Center(
          child: SingleChildScrollView(
            padding: const EdgeInsets.all(24),
            child: Form(
              key: _formKey,
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  const Icon(Icons.coffee, size: 72, color: Color(0xFF3B2314)),
                  const SizedBox(height: 16),
                  const Text('Kedai Kopi Senja', textAlign: TextAlign.center, style: TextStyle(fontSize: 26, fontWeight: FontWeight.bold, color: Color(0xFF2C1E1A))),
                  const SizedBox(height: 8),
                  const Text('Silakan login dengan nomor HP Anda', textAlign: TextAlign.center, style: TextStyle(color: Colors.grey)),
                  const SizedBox(height: 36),
                  TextFormField(controller: _phoneCtrl, keyboardType: TextInputType.phone, decoration: const InputDecoration(labelText: 'Nomor HP', prefixIcon: Icon(Icons.phone_outlined)), validator: (v) => v!.isEmpty ? 'Nomor HP wajib diisi' : null),
                  const SizedBox(height: 16),
                  TextFormField(
                    controller: _passCtrl,
                    obscureText: _obscure,
                    decoration: InputDecoration(
                      labelText: 'Password',
                      prefixIcon: const Icon(Icons.lock_outline),
                      suffixIcon: IconButton(icon: Icon(_obscure ? Icons.visibility_off : Icons.visibility), onPressed: () => setState(() => _obscure = !_obscure)),
                    ),
                    validator: (v) => v!.isEmpty ? 'Password wajib diisi' : null,
                  ),
                  const SizedBox(height: 24),
                  ElevatedButton(
                    onPressed: _loading ? null : _login,
                    style: ElevatedButton.styleFrom(padding: const EdgeInsets.symmetric(vertical: 16)),
                    child: _loading ? const CircularProgressIndicator(color: Colors.white) : const Text('Login', style: TextStyle(fontSize: 16, fontWeight: FontWeight.bold)),
                  ),
                  const SizedBox(height: 16),
                  Row(
                    mainAxisAlignment: MainAxisAlignment.center,
                    children: [
                      const Text('Belum punya akun? '),
                      GestureDetector(
                        onTap: () => Navigator.pushReplacement(context, MaterialPageRoute(builder: (_) => const RegisterView())),
                        child: const Text('Daftar di sini', style: TextStyle(color: Color(0xFF3B2314), fontWeight: FontWeight.bold)),
                      ),
                    ],
                  ),
                ],
              ),
            ),
          ),
        ),
      ),
    );
  }
}