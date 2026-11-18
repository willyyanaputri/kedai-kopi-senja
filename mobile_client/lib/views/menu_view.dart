import 'package:flutter/material.dart';
import '../services/auth_service.dart';
import '../services/order_service.dart';
import 'cart_view.dart';
import 'login_view.dart';
import 'order_status_view.dart';

class MenuView extends StatefulWidget {
  const MenuView({super.key});
  @override
  State<MenuView> createState() => _MenuViewState();
}

class _MenuViewState extends State<MenuView> {
  List<dynamic> _menus = [];
  bool _isLoading = true;
  String _selectedCategory = 'Semua';
  final _categories = ['Semua', 'Kopi', 'Non-Kopi', 'Makanan Ringan'];

  @override
  void initState() {
    super.initState();
    _fetchMenus();
  }

  void _fetchMenus() async {
    setState(() => _isLoading = true);
    var res = await CustomerOrderService.getMenus();
    if (!mounted) return;
    setState(() {
      _isLoading = false;
      if (res['success']) _menus = res['data']['data'] ?? res['data'];
    });
  }

  void _showChangePasswordDialog() {
    final oldCtrl = TextEditingController();
    final newCtrl = TextEditingController();
    final formKey = GlobalKey<FormState>();

    showDialog(
      context: context,
      builder: (ctx) => AlertDialog(
        title: const Text('Ganti Password'),
        content: Form(
          key: formKey,
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              TextFormField(controller: oldCtrl, obscureText: true, decoration: const InputDecoration(labelText: 'Password Lama'), validator: (v) => v!.isEmpty ? 'Wajib diisi' : null),
              const SizedBox(height: 12),
              TextFormField(controller: newCtrl, obscureText: true, decoration: const InputDecoration(labelText: 'Password Baru (Min. 8)'), validator: (v) => v!.length < 8 ? 'Minimal 8 karakter' : null),
            ],
          ),
        ),
        actions: [
          TextButton(onPressed: () => Navigator.pop(ctx), child: const Text('Batal')),
          ElevatedButton(
            onPressed: () async {
              if (!formKey.currentState!.validate()) return;
              final messenger = ScaffoldMessenger.of(context);
              Navigator.pop(ctx);
              var res = await CustomerAuthService.changePassword(oldCtrl.text, newCtrl.text);
              messenger.showSnackBar(SnackBar(
                content: Text(res['success'] ? 'Password berhasil diganti!' : (res['message'] ?? 'Gagal')),
                backgroundColor: res['success'] ? Colors.green : Colors.red,
              ));
            },
            child: const Text('Simpan'),
          ),
        ],
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    var filtered = _selectedCategory == 'Semua'
        ? _menus
        : _menus.where((m) => m['category'].toString().toLowerCase() == _selectedCategory.toLowerCase()).toList();

    return Scaffold(
      backgroundColor: const Color(0xFFF8F9FA),
      appBar: AppBar(
        backgroundColor: const Color(0xFF2C1E1A),
        title: const Text('Kedai Kopi Senja - Katalog', style: TextStyle(color: Colors.white, fontSize: 18)),
        actions: [
          IconButton(icon: const Icon(Icons.receipt_long, color: Colors.white), onPressed: () => Navigator.push(context, MaterialPageRoute(builder: (_) => const OrderStatusView()))),
          IconButton(icon: const Icon(Icons.lock_reset, color: Colors.white), onPressed: _showChangePasswordDialog),
          IconButton(
            icon: const Icon(Icons.logout, color: Colors.white),
            onPressed: () async {
              final navigator = Navigator.of(context);
              await CustomerAuthService.logout();
              navigator.pushReplacement(MaterialPageRoute(builder: (_) => const LoginView()));
            },
          ),
        ],
      ),
      body: Column(
        children: [
          SizedBox(
            height: 60,
            child: ListView.builder(
              scrollDirection: Axis.horizontal,
              padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
              itemCount: _categories.length,
              itemBuilder: (_, i) {
                String cat = _categories[i];
                bool selected = _selectedCategory == cat;
                return Padding(
                  padding: const EdgeInsets.symmetric(horizontal: 4),
                  child: ChoiceChip(
                    label: Text(cat),
                    selected: selected,
                    selectedColor: const Color(0xFF3B2314),
                    labelStyle: TextStyle(color: selected ? Colors.white : Colors.black87, fontWeight: FontWeight.bold),
                    onSelected: (_) => setState(() => _selectedCategory = cat),
                  ),
                );
              },
            ),
          ),
          Expanded(
            child: _isLoading
                ? const Center(child: CircularProgressIndicator(color: Color(0xFF3B2314)))
                : filtered.isEmpty
                    ? const Center(child: Text('Tidak ada menu tersedia dalam kategori ini.'))
                    : ListView.builder(
                        padding: const EdgeInsets.all(16),
                        itemCount: filtered.length,
                        itemBuilder: (_, i) {
                          var menu = filtered[i];
                          bool isActive = menu['is_active'] == 1 || menu['is_active'] == true;
                          return Card(
                            margin: const EdgeInsets.only(bottom: 16),
                            child: Padding(
                              padding: const EdgeInsets.all(16),
                              child: Row(
                                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                                children: [
                                  Expanded(
                                    child: Column(
                                      crossAxisAlignment: CrossAxisAlignment.start,
                                      children: [
                                        Text(menu['name'], style: const TextStyle(fontSize: 16, fontWeight: FontWeight.bold, color: Color(0xFF2C1E1A))),
                                        const SizedBox(height: 4),
                                        Text('Rp ${menu['price'] ?? 0}', style: const TextStyle(fontSize: 14, color: Colors.green, fontWeight: FontWeight.bold)),
                                        const SizedBox(height: 8),
                                        Container(
                                          padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
                                          decoration: BoxDecoration(
                                            color: isActive ? Colors.green.withValues(alpha: 0.1) : Colors.red.withValues(alpha: 0.1),
                                            borderRadius: BorderRadius.circular(6),
                                          ),
                                          child: Text(
                                            isActive ? 'Tersedia' : 'Habis / Nonaktif',
                                            style: TextStyle(fontSize: 12, color: isActive ? Colors.green : Colors.red, fontWeight: FontWeight.bold),
                                          ),
                                        ),
                                      ],
                                    ),
                                  ),
                                  ElevatedButton(
                                    onPressed: isActive
                                        ? () => Navigator.push(context, MaterialPageRoute(builder: (_) => CartView(cartItems: [
                                              {'id': menu['id'], 'name': menu['name'], 'price': menu['price'], 'quantity': 1}
                                            ])))
                                        : null,
                                    style: ElevatedButton.styleFrom(shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(8))),
                                    child: const Text('Pilih'),
                                  ),
                                ],
                              ),
                            ),
                          );
                        },
                      ),
          ),
        ],
      ),
    );
  }
}