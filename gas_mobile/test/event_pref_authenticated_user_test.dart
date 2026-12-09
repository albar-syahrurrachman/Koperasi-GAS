import 'package:flutter_test/flutter_test.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:tabungan/event/event_pref.dart';

void main() {
  TestWidgetsFlutterBinding.ensureInitialized();

  setUp(() {
    SharedPreferences.setMockInitialValues({});
  });

  test('returns the saved user when an authentication token exists', () async {
    SharedPreferences.setMockInitialValues({
      'api_token': 'valid-token',
      'user': '{"id":"42","no_hp":"08123456789"}',
    });

    final user = await EventPref.getAuthenticatedUser();

    expect(user?.id, '42');
    expect(user?.no_hp, '08123456789');
  });

  test(
    'does not treat a saved user without a token as an active session',
    () async {
      SharedPreferences.setMockInitialValues({
        'user': '{"id":"42","no_hp":"08123456789"}',
      });

      expect(await EventPref.getAuthenticatedUser(), isNull);
    },
  );

  test('clears malformed saved session data', () async {
    SharedPreferences.setMockInitialValues({
      'api_token': 'valid-token',
      'user': '{invalid',
    });

    expect(await EventPref.getAuthenticatedUser(), isNull);
    final prefs = await SharedPreferences.getInstance();
    expect(prefs.getString('api_token'), isNull);
    expect(prefs.getString('user'), isNull);
  });
}
