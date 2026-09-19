import 'package:flutter/material.dart';

/// Helper responsif untuk memastikan UI Trolia konsisten di berbagai
/// ukuran layar, device iOS/Android, dan jenis navigasi (gesture vs tombol).
///
/// Nama-nama method DIPERTAHANKAN sama seperti versi sebelumnya supaya
/// tidak ada breaking change di screen yang sudah pakai class ini.
/// Ditambahkan beberapa method baru di bagian bawah untuk kebutuhan
/// layout profesional (max-width konten, grid adaptif, safe padding gabungan).
class ResponsiveHelper {
  // ── Layout dimensions ──────────────────────────────────────
  static double screenWidth(BuildContext context) {
    return MediaQuery.sizeOf(context).width;
  }

  static double screenHeight(BuildContext context) {
    return MediaQuery.sizeOf(context).height;
  }

  static double wp(BuildContext context, double percent) {
    return screenWidth(context) * (percent / 100);
  }

  static double hp(BuildContext context, double percent) {
    return screenHeight(context) * (percent / 100);
  }

  // ── Font scaling ────────────────────────────────────────────
  static double sp(BuildContext context, double size) {
    final widthScale = screenWidth(context) / 375;
    final systemTextScale = MediaQuery.textScalerOf(context).scale(1.0);
    final clampedSystemScale = systemTextScale.clamp(0.9, 1.3);

    final scaled = size * widthScale * clampedSystemScale;
    return scaled.clamp(size * 0.8, size * 1.3);
  }

  static double dpiScale(BuildContext context, double baseValue) {
    return baseValue * MediaQuery.devicePixelRatioOf(context);
  }

  // ── Safe area & device awareness ───────────────────────────
  static double statusBarHeight(BuildContext context) {
    return MediaQuery.paddingOf(context).top;
  }

  static double navigationBarHeight(BuildContext context) {
    return MediaQuery.paddingOf(context).bottom;
  }

  static double keyboardHeight(BuildContext context) {
    return MediaQuery.viewInsetsOf(context).bottom;
  }

  static double topSafeAreaPadding(BuildContext context) {
    return statusBarHeight(context);
  }

  static double bottomSafeAreaPadding(BuildContext context) {
    return navigationBarHeight(context);
  }

  static bool isPortrait(BuildContext context) {
    return MediaQuery.orientationOf(context) == Orientation.portrait;
  }

  static bool isLandscape(BuildContext context) => !isPortrait(context);

  // ── Breakpoints ─────────────────────────────────────────────
  static bool isSmallPhone(BuildContext context) => screenWidth(context) < 360;

  static bool isMediumPhone(BuildContext context) {
    final width = screenWidth(context);
    return width >= 360 && width < 414;
  }

  static bool isLargePhone(BuildContext context) {
    final width = screenWidth(context);
    return width >= 414 && width < 600;
  }

  static bool isTablet(BuildContext context) => screenWidth(context) >= 600;

  static bool isSmallScreen(BuildContext context) {
    return isSmallPhone(context) || isMediumPhone(context);
  }

  // ── BARU: Content width constraint ─────────────────────────
  /// Batas lebar maksimum untuk konten utama (form, artikel, card detail),
  /// supaya di tablet/layar besar teks tidak melebar penuh dan susah dibaca.
  /// Bungkus body dengan Center + ConstrainedBox pakai nilai ini.
  ///
  /// Contoh pakai:
  /// ```dart
  /// Center(
  ///   child: ConstrainedBox(
  ///     constraints: BoxConstraints(
  ///       maxWidth: ResponsiveHelper.maxContentWidth(context),
  ///     ),
  ///     child: yourContent,
  ///   ),
  /// )
  /// ```
  static double maxContentWidth(BuildContext context) {
    final width = screenWidth(context);
    if (width < 600) return width; // HP: full width, tidak dibatasi
    return 640; // tablet/desktop: cap supaya tetap enak dibaca
  }

  // ── BARU: Grid columns adaptif ──────────────────────────────
  /// Jumlah kolom untuk grid/list kartu (produk, dsb), menyesuaikan
  /// lebar layar dan orientasi. Dipakai bareng GridView.builder:
  /// `crossAxisCount: ResponsiveHelper.gridColumns(context)`
  static int gridColumns(BuildContext context) {
    final width = screenWidth(context);
    if (width >= 900) return isLandscape(context) ? 4 : 3;
    if (width >= 600) return isLandscape(context) ? 3 : 2;
    if (width >= 414) return 2;
    return 1;
  }

  // ── BARU: Combined safe padding ─────────────────────────────
  /// EdgeInsets gabungan (top + bottom + keyboard) untuk widget custom
  /// yang diletakkan DI LUAR SafeArea normal, misalnya overlay atau
  /// bottom sheet manual. Jangan pakai ini kalau body sudah dibungkus
  /// SafeArea (akan dobel padding).
  static EdgeInsets safeAreaPadding(BuildContext context) {
    return EdgeInsets.only(
      top: statusBarHeight(context),
      bottom: navigationBarHeight(context) + keyboardHeight(context),
    );
  }

  // ── BARU: Margin horizontal untuk card/form floating ───────
  /// Dipakai sebagai nilai `left`/`right` pada `Positioned` untuk card
  /// putih (login, register, forgot password, dsb) yang dibangun di atas
  /// `Stack`. Di HP, hasilnya sama seperti margin biasa (persentase kecil
  /// dari lebar layar). Di tablet/layar besar, margin otomatis membesar
  /// supaya card tetap dibatasi oleh `maxContentWidth()` dan ter-center —
  /// bukan melebar penuh sampai tepi layar.
  ///
  /// `phoneMarginPercent` — margin di HP dalam persen lebar layar (default
  /// 4.3%, samakan dengan margin yang sudah dipakai kalau screen kamu pakai
  /// nilai lain, misal 3.7).
  static double cardHorizontalMargin(
    BuildContext context, {
    double phoneMarginPercent = 4.3,
  }) {
    final width = screenWidth(context);
    final phoneMargin = wp(context, phoneMarginPercent);
    if (width < 600) return phoneMargin;
    final cappedMargin = (width - maxContentWidth(context)) / 2;
    return cappedMargin > phoneMargin ? cappedMargin : phoneMargin;
  }
}