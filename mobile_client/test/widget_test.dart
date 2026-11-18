import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:mobile_client/views/login_view.dart';

void main() {
  testWidgets('Render LoginView test', (WidgetTester tester) async {
    await tester.pumpWidget(const MaterialApp(home: LoginView()));
    expect(find.text('Kedai Kopi Senja'), findsOneWidget);
  });
}