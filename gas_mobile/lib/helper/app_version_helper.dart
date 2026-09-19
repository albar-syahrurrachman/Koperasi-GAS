import 'package:package_info_plus/package_info_plus.dart';

class AppVersionHelper {
  static Future<String> getLabel() async {
    final packageInfo = await PackageInfo.fromPlatform();
    return 'Versi ${packageInfo.version}';
  }
}