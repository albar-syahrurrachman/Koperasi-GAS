import 'package:flutter/material.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:tabungan/helper/responsive_helper.dart';

import 'login.dart';

class IntroductionPage extends StatefulWidget {
  const IntroductionPage({super.key});

  @override
  State<IntroductionPage> createState() => _IntroductionPageState();
}

class _IntroductionPageState extends State<IntroductionPage> {
  final PageController _controller = PageController();
  int currentPage = 0;

  final List<Map<String, dynamic>> pages = [
    { 
      "title": "Daftar Akun Koperasi GAS",
      "body":
          "Pendaftaran akun Koperasi GAS dapat dilakukan melalui kantor Koperasi atau secara langsung melalui aplikasi ini.",
      "image": 'assets/slide1.png',
    },
    {
      "title": "Menabung Menjadi Mudah",
      "body":
          "Menabung menjadi lebih mudah dengan layanan setoran yang dapat diakses melalui aplikasi setiap saat.",
      "image": 'assets/slide2.png',
    },
    {
      "title": "Keamanan Tabungan",
      "body":
          "Setiap dana tabungan Anda dijaga dengan aman dalam sistem Koperasi GAS yang terpercaya dan terverifikasi.",
      "image": 'assets/slide4.png',
    },
    {
      "title": "Bisa Transfer Saldo",
      "body":
          "Transfer saldo tabungan ke sesama anggota Koperasi GAS dapat dilakukan secara cepat dan aman melalui aplikasi.",
      "image": 'assets/slide3.png',
    },
  ];

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      body: SafeArea(
        child: Column(
          children: [
            // SKIP → hanya di halaman 0
            Container(
              alignment: Alignment.centerRight,
              padding: EdgeInsets.symmetric(
                horizontal: ResponsiveHelper.wp(context, 5.3),
                vertical: ResponsiveHelper.hp(context, 1.5),
              ),
              child: currentPage == 0
                  ? GestureDetector(
                      onTap: () => _controller.jumpToPage(pages.length - 1),
                      child: Text(
                        "Lewati",
                        style: GoogleFonts.poppins(
                          fontSize: ResponsiveHelper.sp(context, 13),
                          fontWeight: FontWeight.w500,
                          color: const Color(0xFFFF4C00),
                        ),
                      ),
                    )
                  : const SizedBox(),
            ),

            // PAGE VIEW
            Expanded(
              child: PageView.builder(
                controller: _controller,
                itemCount: pages.length,
                onPageChanged: (index) {
                  setState(() => currentPage = index);
                },
                itemBuilder: (_, index) {
                  return Column(
                    mainAxisAlignment: MainAxisAlignment.center,
                    children: [
                      Image.asset(
                        pages[index]["image"],
                        height: ResponsiveHelper.hp(context, 32),
                        width: ResponsiveHelper.wp(context, 65),
                        fit: BoxFit.contain,
                      ),
                      SizedBox(height: ResponsiveHelper.hp(context, 3.1)),
                      Text(
                        pages[index]["title"],
                        textAlign: TextAlign.center,
                        style: GoogleFonts.poppins(
                          fontSize: ResponsiveHelper.sp(context, 20),
                          fontWeight: FontWeight.w600,
                          color: const Color(0xFFFF4C00),
                        ),
                      ),
                      SizedBox(height: ResponsiveHelper.hp(context, 1.5)),
                      Padding(
                        padding: EdgeInsets.symmetric(
                          horizontal: ResponsiveHelper.wp(context, 8.0),
                        ),
                        child: Text(
                          pages[index]["body"],
                          textAlign: TextAlign.center,
                          style: GoogleFonts.poppins(
                            fontSize: ResponsiveHelper.sp(context, 13),
                            fontWeight: FontWeight.w400,
                            color: Colors.black87,
                          ),
                        ),
                      ),
                    ],
                  );
                },
              ),
            ),

            SizedBox(height: ResponsiveHelper.hp(context, 2.5)),

            // NAVIGATION BUTTONS
            Padding(
              padding: EdgeInsets.symmetric(
                horizontal: ResponsiveHelper.wp(context, 6.7),
                vertical: ResponsiveHelper.hp(context, 1.9),
              ),
              child: Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  // BACK tombol kecuali halaman 0
                  currentPage > 0
                      ? SizedBox(
                          width: ResponsiveHelper.wp(context, 10.7),
                          height: ResponsiveHelper.wp(context, 10.7),
                          child: IconButton(
                            icon: const Icon(Icons.arrow_back_ios_new),
                            iconSize: ResponsiveHelper.wp(context, 5.3),
                            color: const Color(0xFFFF4C00),
                            onPressed: () {
                              _controller.previousPage(
                                duration: const Duration(milliseconds: 300),
                                curve: Curves.easeInOut,
                              );
                            },
                          ),
                        )
                      : SizedBox(width: ResponsiveHelper.wp(context, 10.7)),

                  // DOT INDICATOR
                  Row(
                    children: List.generate(
                      pages.length,
                      (index) => Container(
                        margin: EdgeInsets.symmetric(
                          horizontal: ResponsiveHelper.wp(context, 1.1),
                        ),
                        width: currentPage == index
                            ? ResponsiveHelper.wp(context, 3.7)
                            : ResponsiveHelper.wp(context, 2.1),
                        height: ResponsiveHelper.wp(context, 2.1),
                        decoration: BoxDecoration(
                          color: currentPage == index
                              ? const Color(0xFFFF4C00)
                              : Colors.grey.shade400,
                          borderRadius: BorderRadius.circular(
                            ResponsiveHelper.wp(context, 5.0),
                          ),
                        ),
                      ),
                    ),
                  ),

                  // NEXT / DONE
                  currentPage == pages.length - 1
                      ? GestureDetector(
                          onTap: () => onDone(context),
                          child: Text(
                            "Selesai",
                            style: GoogleFonts.poppins(
                              fontSize: ResponsiveHelper.sp(context, 13),
                              fontWeight: FontWeight.w600,
                              color: const Color(0xFFFF4C00),
                            ),
                          ),
                        )
                      : SizedBox(
                          width: ResponsiveHelper.wp(context, 10.7),
                          height: ResponsiveHelper.wp(context, 10.7),
                          child: IconButton(
                            icon: const Icon(Icons.arrow_forward_ios),
                            iconSize: ResponsiveHelper.wp(context, 5.3),
                            color: const Color(0xFFFF4C00),
                            onPressed: () {
                              _controller.nextPage(
                                duration: const Duration(milliseconds: 300),
                                curve: Curves.easeInOut,
                              );
                            },
                          ),
                        ),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }

  // selesai onboarding
  void onDone(context) async {
    final prefs = await SharedPreferences.getInstance();
    // mark onboarding as completed
    await prefs.setBool('ON_BOARDING', true);

    Navigator.pushReplacement(
      context,
      MaterialPageRoute(builder: (context) => const LoginPage()),
    );
  }
}
