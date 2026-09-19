import 'package:flutter/material.dart';
import 'package:get/get.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:tabungan/helper/responsive_helper.dart';
import 'package:tabungan/page/pinjaman_biasa.dart';
import 'package:tabungan/page/pinjaman_kredit.dart';

class PinjamanPage extends StatefulWidget {
  const PinjamanPage({Key? key}) : super(key: key);

  @override
  State<PinjamanPage> createState() => _PinjamanPageState();
}

class _PinjamanPageState extends State<PinjamanPage> {
  bool showPinjamanBiasa = true;
  int _kreditWarningTrigger = 0;
  String? _kreditWarningMessage;

  void _switchToKreditWithWarning(String message) {
    setState(() {
      showPinjamanBiasa = false;
      _kreditWarningMessage = message;
      _kreditWarningTrigger++;
    });
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: const Color(0xFFF6F6F6),
      appBar: AppBar(
        backgroundColor: const Color(0xFFFF4C00),
        elevation: 0,
        centerTitle: true,
        leading: IconButton(
          icon: const Icon(Icons.arrow_back, color: Colors.white),
          onPressed: () => Get.back(),
        ),
        title: Text(
          'GAS Pinjam',
          style: GoogleFonts.roboto(
            fontWeight: FontWeight.w700,
            color: Colors.white,
            fontSize: ResponsiveHelper.sp(context, 20),
          ),
        ),
      ),
      body: SafeArea(
        child: Column(
        children: [
          // Custom Tab Switcher
          Container(
            margin: EdgeInsets.all(ResponsiveHelper.wp(context, 4.3)),
            decoration: BoxDecoration(
              color: const Color(0xFFFF4C00),
              borderRadius: BorderRadius.circular(24),
            ),
            padding: EdgeInsets.all(ResponsiveHelper.wp(context, 1.1)),
            child: Row(
              children: [
                Expanded(
                  child: InkWell(
                    onTap: () => setState(() => showPinjamanBiasa = true),
                    child: Container(
                      padding: EdgeInsets.symmetric(vertical: ResponsiveHelper.hp(context, 1.0)),
                      decoration: BoxDecoration(
                        color: showPinjamanBiasa
                            ? Colors.white
                            : Colors.transparent,
                        borderRadius: BorderRadius.circular(20),
                      ),
                      alignment: Alignment.center,
                      child: Text(
                        'Pinjaman Biasa',
                        style: GoogleFonts.roboto(
                          fontWeight: FontWeight.w700,
                          color: showPinjamanBiasa
                              ? const Color(0xFFFF4C00)
                              : Colors.white,
                        ),
                      ),
                    ),
                  ),
                ),
                Container(width: ResponsiveHelper.wp(context, 0.27), height: ResponsiveHelper.hp(context, 4.5), color: Colors.white24),
                Expanded(
                  child: InkWell(
                    onTap: () => setState(() => showPinjamanBiasa = false),
                    child: Container(
                      padding: EdgeInsets.symmetric(vertical: ResponsiveHelper.hp(context, 1.0)),
                      decoration: BoxDecoration(
                        color: !showPinjamanBiasa
                            ? Colors.white
                            : Colors.transparent,
                        borderRadius: BorderRadius.circular(20),
                      ),
                      alignment: Alignment.center,
                      child: Text(
                        'Pinjaman Kredit',
                        style: GoogleFonts.roboto(
                          fontWeight: FontWeight.w700,
                          color: !showPinjamanBiasa
                              ? const Color(0xFFFF4C00)
                              : Colors.white,
                        ),
                      ),
                    ),
                  ),
                ),
              ],
            ),
          ),
          // Content
          Expanded(
            child: showPinjamanBiasa
                ? PinjamanBiasaPage(
                    onBlockedContinue: () {
                      _switchToKreditWithWarning(
                        'Anda masih memiliki pinjaman biasa yang belum lunas. Silakan lunasi terlebih dahulu sebelum mengajukan pinjaman kredit baru.',
                      );
                    },
                  )
                : PinjamanKreditPage(
                    externalWarningTrigger: _kreditWarningTrigger,
                    externalWarningMessage: _kreditWarningMessage,
                  ),
          ),
        ],
      ),
      ),
    );
  }
}
