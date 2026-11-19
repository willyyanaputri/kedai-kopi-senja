import 'package:flutter/material.dart';
import '../services/order_service.dart';
import 'order_status_view.dart';

class CartView extends StatefulWidget {
  final List<Map<String, dynamic>> cartItems;
  const CartView({super.key, required this.cartItems});
  @override
  State<CartView> createState() => _CartViewState();
}

class _CartViewState extends State<CartView> {
  final _formKey = GlobalKey<FormState>();
  final _tableCtrl = TextEditingController(text: '1');
  String _paymentMethod = 'Tunai';
  bool _isLoading = false;

  @override
  void dispose() {
    _tableCtrl.dispose();
    super.dispose();
  }

  double _parseNum(dynamic val) => double.tryParse(val.toString()) ?? 0.0;

  void _submitOrder() async {
    if (!_formKey.currentState!.validate()) return;
    setState(() => _isLoading = true);

    var items = widget.cartItems.map((e) => {'menu_id': e['id'], 'quantity': e['quantity']}).toList();
    var res = await CustomerOrderService.createOrder(int.parse(_tableCtrl.text), _paymentMethod, items);

    if (!mounted) return;
    setState(() => _isLoading = false);

    if (res['success'] == true) {
      ScaffoldMessenger.of(context).showSnackBar(const SnackBar(content: Text('Pesanan berhasil dibuat!'), backgroundColor: Colors.green));
      Navigator.pushReplacement(context, MaterialPageRoute(builder: (_) => const OrderStatusView()));
    } else {
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(res['message'] ?? 'Gagal membuat pesanan.'), backgroundColor: Colors.red));
    }
  }

  @override
  Widget build(BuildContext context) {
    double subtotal = widget.cartItems.fold(0.0, (sum, e) => sum + (_parseNum(e['price']) * _parseNum(e['quantity'])));

    return Scaffold(
      backgroundColor: const Color(0xFFF8F9FA),
      appBar: AppBar(
        backgroundColor: const Color(0xFF2C1E1A),
        iconTheme: const IconThemeData(color: Colors.white),
        title: const Text('Konfirmasi Pesanan & Meja', style: TextStyle(color: Colors.white, fontSize: 18)),
      ),
      body: SingleChildScrollView(
        padding: const EdgeInsets.all(16),
        child: Form(
          key: _formKey,
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              const Text('Rincian Item', style: TextStyle(fontSize: 16, fontWeight: FontWeight.bold, color: Color(0xFF2C1E1A))),
              const SizedBox(height: 8),
              Card(
                child: Column(
                  children: [
                    ...widget.cartItems.map((item) {
                      double price = _parseNum(item['price']);
                      double qty = _parseNum(item['quantity']);
                      return ListTile(
                        title: Text(item['name'].toString(), style: const TextStyle(fontWeight: FontWeight.bold)),
                        subtitle: Text('${qty.toStringAsFixed(0)}x @ Rp ${price.toStringAsFixed(0)}'),
                        trailing: Text('Rp ${(price * qty).toStringAsFixed(0)}', style: const TextStyle(fontWeight: FontWeight.bold)),
                      );
                    }),
                    const Divider(height: 1),
                    Padding(
                      padding: const EdgeInsets.all(16),
                      child: Row(
                        mainAxisAlignment: MainAxisAlignment.spaceBetween,
                        children: [
                          const Text('Subtotal', style: TextStyle(fontSize: 16, fontWeight: FontWeight.bold)),
                          Text('Rp ${subtotal.toStringAsFixed(0)}', style: const TextStyle(fontSize: 16, fontWeight: FontWeight.bold, color: Color(0xFF3B2314))),
                        ],
                      ),
                    ),
                  ],
                ),
              ),
              const SizedBox(height: 24),
              const Text('Nomor Meja', style: TextStyle(fontSize: 16, fontWeight: FontWeight.bold, color: Color(0xFF2C1E1A))),
              const SizedBox(height: 8),
              TextFormField(
                controller: _tableCtrl,
                keyboardType: TextInputType.number,
                decoration: const InputDecoration(labelText: 'Masukkan Nomor Meja (1 - 10)', prefixIcon: Icon(Icons.table_restaurant)),
                validator: (v) {
                  int? n = int.tryParse(v ?? '');
                  return (n == null || n < 1 || n > 10) ? 'Nomor meja harus di antara 1 sampai 10' : null;
                },
              ),
              const SizedBox(height: 24),
              const Text('Metode Pembayaran', style: TextStyle(fontSize: 16, fontWeight: FontWeight.bold, color: Color(0xFF2C1E1A))),
              const SizedBox(height: 8),
              DropdownButtonFormField<String>(
                initialValue: _paymentMethod,
                items: ['Tunai', 'QRIS'].map((m) => DropdownMenuItem(value: m, child: Text(m))).toList(),
                onChanged: (v) => setState(() => _paymentMethod = v!),
              ),
              const SizedBox(height: 32),
              ElevatedButton(
                onPressed: _isLoading ? null : _submitOrder,
                style: ElevatedButton.styleFrom(padding: const EdgeInsets.symmetric(vertical: 16)),
                child: _isLoading
                    ? const SizedBox(height: 20, width: 20, child: CircularProgressIndicator(color: Colors.white, strokeWidth: 2))
                    : const Text('Proses Pesanan', style: TextStyle(fontSize: 16, fontWeight: FontWeight.bold)),
              ),
            ],
          ),
        ),
      ),
    );
  }
}