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
  final Map<int, Map<String, dynamic>> _cart = {};
  bool _isLoading = true;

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

  void _updateCart(Map<String, dynamic> menu, int delta) {
    int id = menu['id'];
    setState(() {
      int current = _cart[id]?['quantity'] ?? 0;
      int next = current + delta;
      if (next <= 0) {
        _cart.remove(id);
      } else {
        _cart[id] = {
          'id': id,
          'name': menu['name'],
          'price': menu['price'],
          'quantity': next,
        };
      }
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
    int totalItems = _cart.values.fold(0, (sum, item) => sum + (item['quantity'] as int));

    return Scaffold(
      backgroundColor: const Color(0xFFF8F9FA),
      appBar: AppBar(
        backgroundColor: const Color(0xFF2C1E1A),
        title: const Text('Kedai Kopi Senja', style: TextStyle(color: Colors.white, fontSize: 18)),
        actions: [
          IconButton(icon: const Icon(Icons.refresh, color: Colors.white), onPressed: _fetchMenus),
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
      body: _isLoading
          ? const Center(child: CircularProgressIndicator(color: Color(0xFF3B2314)))
          : _menus.isEmpty
              ? const Center(child: Text('Tidak ada menu tersedia.'))
              : ListView.builder(
                  padding: const EdgeInsets.all(16),
                  itemCount: _menus.length,
                  itemBuilder: (_, i) {
                    var menu = _menus[i];
                    bool isAvailable = menu['is_available'] == 1 || menu['is_available'] == true;
                    int qty = _cart[menu['id']]?['quantity'] ?? 0;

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
                                  Text('Rp ${double.tryParse(menu['price'].toString())?.toStringAsFixed(0) ?? menu['price']}', style: const TextStyle(fontSize: 14, color: Colors.green, fontWeight: FontWeight.bold)),
                                  const SizedBox(height: 8),
                                  Container(
                                    padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
                                    decoration: BoxDecoration(
                                      color: isAvailable ? Colors.green.withValues(alpha: 0.1) : Colors.red.withValues(alpha: 0.1),
                                      borderRadius: BorderRadius.circular(6),
                                    ),
                                    child: Text(
                                      isAvailable ? 'Tersedia' : 'Habis / Nonaktif',
                                      style: TextStyle(fontSize: 12, color: isAvailable ? Colors.green : Colors.red, fontWeight: FontWeight.bold),
                                    ),
                                  ),
                                ],
                              ),
                            ),
                            if (!isAvailable)
                              const ElevatedButton(onPressed: null, child: Text('Habis'))
                            else if (qty == 0)
                              ElevatedButton(
                                onPressed: () => _updateCart(menu, 1),
                                style: ElevatedButton.styleFrom(shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(8))),
                                child: const Text('+ Pilih'),
                              )
                            else
                              Row(
                                children: [
                                  IconButton(icon: const Icon(Icons.remove_circle_outline, color: Color(0xFF3B2314)), onPressed: () => _updateCart(menu, -1)),
                                  Text('$qty', style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 16)),
                                  IconButton(icon: const Icon(Icons.add_circle, color: Color(0xFF3B2314)), onPressed: () => _updateCart(menu, 1)),
                                ],
                              ),
                          ],
                        ),
                      ),
                    );
                  },
                ),
      bottomNavigationBar: totalItems > 0
          ? SafeArea(
              child: Padding(
                padding: const EdgeInsets.all(16),
                child: ElevatedButton.icon(
                  onPressed: () async {
                    await Navigator.push(context, MaterialPageRoute(builder: (_) => CartView(cartItems: _cart.values.toList())));
                    setState(() => _cart.clear());
                    _fetchMenus();
                  },
                  icon: const Icon(Icons.shopping_cart_checkout),
                  label: Text('Lihat Keranjang ($totalItems Item)'),
                  style: ElevatedButton.styleFrom(padding: const EdgeInsets.symmetric(vertical: 16)),
                ),
              ),
            )
          : null,
    );
  }
}