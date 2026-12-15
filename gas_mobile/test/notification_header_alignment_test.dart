import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:tabungan/page/notifikasi.dart';

void main() {
  testWidgets('notification page title is left aligned', (tester) async {
    SharedPreferences.setMockInitialValues({});
    await tester.pumpWidget(const MaterialApp(home: NotifikasiPage()));
    await tester.pumpAndSettle();

    final title = tester.widget<Text>(find.text('Notifikasi'));
    expect(title.textAlign, TextAlign.left);
  });
}
