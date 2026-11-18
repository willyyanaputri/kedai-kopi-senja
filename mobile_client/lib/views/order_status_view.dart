import 'package:flutter/material.dart';
import '../services/order_service.dart';

class OrderStatusView extends StatefulWidget {
  const OrderStatusView({super.key});
  @override
  State<OrderStatusView> createState() => _OrderStatusViewState();
}

class _OrderStatusViewState extends State<OrderStatusView> {
  List<dynamic> _orders = [];
  bool _isLoading = true;

  @override
  void initState() {
    super.initState();
    _fetchMyOrders();
  }

  void _fetchMyOrders() async {
    setState(() => _isLoading = true);
    var res = await CustomerOrderService.getMyOrders();
    if (!mounted) return;
    setState(() {
      _isLoading = false;
      if (res['success']) _orders = res['data']['data'] ?? res['data'];
    });
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: const Color(0xFFF8F9FA),
      appBar: AppBar(
        backgroundColor: const Color(0xFF2C1E1A),
        iconTheme: const IconThemeData(color: Colors.white),
        title: const Text('Status & Struk Pesanan Saya', style: TextStyle(color: Colors.white, fontSize: 18)),
        actions: [IconButton(icon: const Icon(Icons.refresh, color: Colors.white), onPressed: _fetchMyOrders)],
      ),
      body: _isLoading
          ? const Center(child: CircularProgressIndicator(color: Color(0xFF3B2314)))
          : _orders.isEmpty
              ? const Center(child: Text('Belum ada pesanan aktif.', style: TextStyle(fontSize: 16, color: Colors.grey)))
              : ListView.builder(
                  padding: const EdgeInsets.all(16),
                  itemCount: _orders.length,
                  itemBuilder: (_, i) {
                    var o = _orders[i];
                    String status = o['status'] ?? 'Baru';
                    Color color = status == 'Diproses' ? Colors.blue : (status == 'Selesai' ? Colors.green : Colors.orange);

                    return Card(
                      margin: const EdgeInsets.only(bottom: 16),
                      child: Padding(
                        padding: const EdgeInsets.all(16),
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Row(
                              mainAxisAlignment: MainAxisAlignment.spaceBetween,
                              children: [
                                Text('Meja Nomor: ${o['table_number']}', style: const TextStyle(fontSize: 16, fontWeight: FontWeight.bold, color: Color(0xFF2C1E1A))),
                                Container(
                                  padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                                  decoration: BoxDecoration(color: color.withValues(alpha: 0.1), borderRadius: BorderRadius.circular(6)),
                                  child: Text(status.toUpperCase(), style: TextStyle(color: color, fontWeight: FontWeight.bold, fontSize: 12)),
                                ),
                              ],
                            ),
                            const Divider(height: 24),
                            const Text('Rincian Struk:', style: TextStyle(fontWeight: FontWeight.bold)),
                            const SizedBox(height: 8),
                            ...(o['items'] as List<dynamic>? ?? []).map((item) => Padding(
                                  padding: const EdgeInsets.symmetric(vertical: 2),
                                  child: Row(
                                    mainAxisAlignment: MainAxisAlignment.spaceBetween,
                                    children: [Text('${item['menu_name']} (${item['quantity']}x)'), Text('Rp ${item['subtotal']}')],
                                  ),
                                )),
                            const Divider(height: 20),
                            Row(mainAxisAlignment: MainAxisAlignment.spaceBetween, children: [const Text('Subtotal'), Text('Rp ${o['subtotal']}')]),
                            const SizedBox(height: 4),
                            Row(mainAxisAlignment: MainAxisAlignment.spaceBetween, children: [const Text('Service (5%)'), Text('Rp ${o['service_charge']}')]),
                            const SizedBox(height: 4),
                            Row(mainAxisAlignment: MainAxisAlignment.spaceBetween, children: [const Text('Pajak (10%)'), Text('Rp ${o['tax']}')]),
                            const Divider(height: 20),
                            Row(
                              mainAxisAlignment: MainAxisAlignment.spaceBetween,
                              children: [
                                const Text('Total Pembayaran', style: TextStyle(fontWeight: FontWeight.bold, fontSize: 16)),
                                Text('Rp ${o['total']}', style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 16, color: Colors.green)),
                              ],
                            ),
                            const SizedBox(height: 8),
                            Text('Metode Bayar: ${o['payment_method']}', style: const TextStyle(color: Colors.grey, fontSize: 12)),
                          ],
                        ),
                      ),
                    );
                  },
                ),
    );
  }
}