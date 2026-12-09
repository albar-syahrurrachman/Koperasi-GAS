import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:tabungan/controller/theme_controller.dart';
import 'package:tabungan/page/orange_header.dart';

void main() {
  test('light and dark themes align app bar titles to the start', () {
    for (final theme in [
      ThemeController.lightTheme,
      ThemeController.darkTheme,
    ]) {
      expect(theme.appBarTheme.centerTitle, isFalse);
      expect(theme.appBarTheme.titleSpacing, 16);
    }
  });

  testWidgets('orange header uses left-aligned title spacing', (tester) async {
    await tester.pumpWidget(
      MaterialApp(
        home: Scaffold(
          appBar: const OrangeHeader(title: 'Daftar'),
          body: const SizedBox.shrink(),
        ),
      ),
    );

    final appBar = tester.widget<AppBar>(find.byType(AppBar));
    expect(appBar.centerTitle, isFalse);
    expect(appBar.titleSpacing, 16);
  });
}
