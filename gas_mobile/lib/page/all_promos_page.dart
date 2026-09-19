import 'package:flutter/material.dart';
import 'package:get/get.dart';
import 'package:http/http.dart' as http;
import 'dart:convert';
import 'dart:async';
import 'package:shimmer/shimmer.dart';
import 'package:tabungan/helper/responsive_helper.dart';
import 'package:tabungan/model/promo_item.dart';
import 'package:tabungan/page/promo_detail_page.dart';

class AllPromosPage extends StatefulWidget {
  const AllPromosPage({Key? key}) : super(key: key);

  @override
  State<AllPromosPage> createState() => _AllPromosPageState();
}

class _AllPromosPageState extends State<AllPromosPage> {
  List<PromoItem> _promos = [];
  bool _isLoading = true;
  bool _hasError = false;

  @override
  void initState() {
    super.initState();
    _fetchPromos();
  }

  Future<void> _fetchPromos() async {
    setState(() {
      _isLoading = true;
      _hasError = false;
    });

    const apiUrl = 'https://koperasi.coglinetech.com/gas_web/api/promos.php';
    try {
      final response = await http
          .get(Uri.parse(apiUrl))
          .timeout(
            const Duration(seconds: 10),
            onTimeout: () {
              throw Exception('Timeout');
            },
          );

      if (response.statusCode == 200) {
        final data = json.decode(response.body);
        if (data['status'] == true && data['data'] != null) {
          final promos = (data['data'] as List)
              .map((item) => PromoItem.fromJson(item))
              .toList();
          setState(() {
            _promos = promos;
            _isLoading = false;
          });
          return;
        }
      }

      setState(() {
        _hasError = true;
        _isLoading = false;
      });
    } catch (_) {
      setState(() {
        _hasError = true;
        _isLoading = false;
      });
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: const Text('Promo & Penawaran'),
        backgroundColor: const Color(0xFFFF4C00),
        elevation: 0,
        centerTitle: true,
      ),
      body: RefreshIndicator(
        onRefresh: _fetchPromos,
        child: _isLoading
            ? ListView(
                padding: EdgeInsets.fromLTRB(
                  16,
                  12,
                  16,
                  12 + ResponsiveHelper.navigationBarHeight(context),
                ),
                children: List.generate(
                  4,
                  (index) => Container(
                    margin: const EdgeInsets.only(bottom: 12),
                    height: 230,
                    child: Shimmer.fromColors(
                      baseColor: Colors.grey.shade300,
                      highlightColor: Colors.grey.shade100,
                      child: Container(
                        decoration: BoxDecoration(
                          color: Colors.white,
                          borderRadius: BorderRadius.circular(12),
                        ),
                      ),
                    ),
                  ),
                ),
              )
            : (_promos.isEmpty || _hasError)
            ? ListView(
                padding: EdgeInsets.fromLTRB(
                  16,
                  32,
                  16,
                  32 + ResponsiveHelper.navigationBarHeight(context),
                ),
                children: [
                  const Icon(
                    Icons.local_offer_outlined,
                    size: 72,
                    color: Color(0xFFFF4C00),
                  ),
                  const SizedBox(height: 16),
                  Text(
                    _hasError
                        ? 'Gagal memuat promo.'
                        : 'Belum ada promo tersedia.',
                    textAlign: TextAlign.center,
                    style: const TextStyle(
                      fontSize: 16,
                      fontWeight: FontWeight.w600,
                      color: Color(0xFF222222),
                    ),
                  ),
                  const SizedBox(height: 8),
                  Text(
                    _hasError
                        ? 'Coba tarik untuk memuat ulang atau periksa koneksi Anda.'
                        : 'Coba tarik untuk memuat ulang atau kembali lagi nanti.',
                    textAlign: TextAlign.center,
                    style: const TextStyle(
                      fontSize: 14,
                      color: Color(0xFF666666),
                    ),
                  ),
                ],
              )
            : GridView.builder(
                padding: EdgeInsets.fromLTRB(
                  16,
                  12,
                  16,
                  12 + ResponsiveHelper.navigationBarHeight(context),
                ),
                gridDelegate: const SliverGridDelegateWithFixedCrossAxisCount(
                  crossAxisCount: 2,
                  crossAxisSpacing: 12,
                  mainAxisSpacing: 12,
                  childAspectRatio: 0.95, // Disesuaikan agar card cukup tinggi
                ),
                itemCount: _promos.length,
                itemBuilder: (context, index) {
                  return _buildPromoCard(_promos[index]);
                },
              ),
      ),
    );
  }

  Widget _buildPromoCard(PromoItem promo) {
    final String heroTag = 'promo-image-${promo.id}-${promo.title}';

    return GestureDetector(
      onTap: () => Get.to(() => PromoDetailPage(promo: promo)),
      child: Container(
        decoration: BoxDecoration(
          color: Colors.white,
          borderRadius: BorderRadius.circular(12),
          boxShadow: [
            BoxShadow(
              color: Colors.black.withOpacity(0.08),
              blurRadius: 4,
              offset: const Offset(0, 2),
            ),
          ],
        ),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            // Gambar full tanpa terpotong
            ClipRRect(
              borderRadius: const BorderRadius.only(
                topLeft: Radius.circular(12),
                topRight: Radius.circular(12),
              ),
              child: promo.imageUrl != null && promo.imageUrl!.isNotEmpty
                  ? Hero(
                      tag: heroTag,
                      child: Image.network(
                        promo.imageUrl!,
                        fit: BoxFit.contain, // DIUBAH: contain agar tidak terpotong
                        width: double.infinity,
                        loadingBuilder: (context, child, loadingProgress) {
                          if (loadingProgress == null) return child;
                          return SizedBox(
                            height: 100,
                            child: Shimmer.fromColors(
                              baseColor: Colors.grey.shade300,
                              highlightColor: Colors.grey.shade100,
                              child: Container(color: Colors.white),
                            ),
                          );
                        },
                        errorBuilder: (context, error, stackTrace) {
                          return Container(
                            height: 100,
                            color: const Color(0xFFFFF1EB),
                            child: const Icon(
                              Icons.image_not_supported,
                              color: Color(0xFFFF4C00),
                              size: 32,
                            ),
                          );
                        },
                      ),
                    )
                  : Hero(
                      tag: heroTag,
                      child: Container(
                        height: 100,
                        color: const Color(0xFFFFF1EB),
                        child: const Icon(
                          Icons.image,
                          color: Color(0xFFFF4C00),
                          size: 32,
                        ),
                      ),
                    ),
            ),

            // Area teks: badge sejajar judul
            Padding(
              padding: const EdgeInsets.fromLTRB(4, 4, 4, 4),
              child: Column(
                mainAxisSize: MainAxisSize.min,
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    crossAxisAlignment: CrossAxisAlignment.center,
                    children: [
                      if (promo.badge != null && promo.badge!.isNotEmpty) ...[
                        Container(
                          padding: const EdgeInsets.symmetric(
                            horizontal: 6,
                            vertical: 2,
                          ),
                          decoration: BoxDecoration(
                            color: promo.badgeBackgroundColor,
                            borderRadius: BorderRadius.circular(8),
                          ),
                          child: Text(
                            promo.badge!,
                            style: const TextStyle(
                              color: Colors.white,
                              fontSize: 9,
                              fontWeight: FontWeight.bold,
                            ),
                          ),
                        ),
                        const SizedBox(width: 4),
                      ],
                      Expanded(
                        child: Text(
                          promo.title,
                          style: const TextStyle(
                            fontSize: 12,
                            fontWeight: FontWeight.bold,
                            color: Color(0xFF222222),
                          ),
                          maxLines: 2,
                          overflow: TextOverflow.ellipsis,
                        ),
                      ),
                    ],
                  ),
                  if (promo.displayPeriod.isNotEmpty) ...[
                    const SizedBox(height: 4),
                    Text(
                      promo.displayPeriod,
                      style: const TextStyle(
                        fontSize: 10,
                        color: Color(0xFF999999),
                      ),
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                    ),
                  ],
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }
}