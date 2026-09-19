import 'package:flutter/material.dart';
import 'package:get/get.dart';
import 'package:http/http.dart' as http;
import 'dart:convert';
import 'dart:async';
import 'package:shimmer/shimmer.dart';
import 'package:tabungan/helper/responsive_helper.dart';
import 'package:tabungan/model/promo_item.dart';
import 'package:tabungan/page/all_promos_page.dart';
import 'package:tabungan/page/promo_detail_page.dart';

class PromoDeals extends StatefulWidget {
  const PromoDeals({super.key});

  @override
  PromoDealState createState() => PromoDealState();
}

class PromoDealState extends State<PromoDeals> with WidgetsBindingObserver {
  List<PromoItem> _promos = [];
  List<PromoItem> _cachedPromos = []; // ← TAMBAHAN: simpan data terakhir
  bool _isLoading = true;
  bool _hasError = false;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addObserver(this);
    _fetchPromos();
  }

  @override
  void dispose() {
    WidgetsBinding.instance.removeObserver(this);
    super.dispose();
  }

  @override
  void didChangeAppLifecycleState(AppLifecycleState state) {
    if (state == AppLifecycleState.resumed) {
      _fetchPromos();
    }
  }

  Future<void> refreshPromos() async {
    await _fetchPromos();
  }

  Future<void> _fetchPromos() async {
    const apiUrl = 'https://koperasi.coglinetech.com/gas_web/api/promos.php';
    try {
      final response = await http
          .get(Uri.parse(apiUrl))
          .timeout(const Duration(seconds: 10));

      if (response.statusCode == 200) {
        final data = json.decode(response.body);
        if (data['status'] == true && data['data'] != null) {
          final promos = (data['data'] as List)
              .map((item) => PromoItem.fromJson(item))
              .toList();
          setState(() {
            _promos = promos;
            _cachedPromos = promos; // ← simpan ke cache
            _isLoading = false;
            _hasError = false;
          });
        } else {
          setState(() {
            _isLoading = false;
            _hasError = true;
            // _promos tetap pakai _cachedPromos di bawah
          });
        }
      } else {
        setState(() {
          _isLoading = false;
          _hasError = true;
        });
      }
    } catch (e) {
      print('PromoDeals error: $e');
      setState(() {
        _isLoading = false;
        _hasError = true;
      });
    }
  }

  @override
  Widget build(BuildContext context) {
    // Tentukan data yang akan ditampilkan:
    // kalau ada data baru pakai itu, kalau error pakai cache
    final displayPromos = _promos.isNotEmpty ? _promos : _cachedPromos;

    if (_isLoading && displayPromos.isEmpty) {
      // Shimmer hanya muncul saat pertama kali load dan belum ada data sama sekali
      return Container(
        margin: EdgeInsets.symmetric(
          horizontal: ResponsiveHelper.wp(context, 4.3),
          vertical: ResponsiveHelper.hp(context, 1.0),
        ),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Shimmer.fromColors(
              baseColor: Colors.grey.shade300,
              highlightColor: Colors.grey.shade100,
              child: Container(
                width: ResponsiveHelper.wp(context, 40.0),
                height: ResponsiveHelper.hp(context, 2.5),
                decoration: BoxDecoration(
                  color: Colors.white,
                  borderRadius: BorderRadius.circular(8),
                ),
              ),
            ),
            SizedBox(height: ResponsiveHelper.hp(context, 1.5)),
            SizedBox(
              height: ResponsiveHelper.hp(context, 23.75),
              child: Shimmer.fromColors(
                baseColor: Colors.grey.shade300,
                highlightColor: Colors.grey.shade100,
                child: ListView.builder(
                  scrollDirection: Axis.horizontal,
                  itemCount: 3,
                  itemBuilder: (context, index) {
                    return Container(
                      width: ResponsiveHelper.wp(context, 48.0),
                      margin: EdgeInsets.only(
                        right: ResponsiveHelper.wp(context, 2.1),
                      ),
                      decoration: BoxDecoration(
                        color: Colors.white,
                        borderRadius: BorderRadius.circular(12),
                      ),
                    );
                  },
                ),
              ),
            ),
          ],
        ),
      );
    }

    // Kalau tidak ada data sama sekali (baru install, belum pernah berhasil load)
    if (displayPromos.isEmpty) {
      return const SizedBox.shrink();
    }

    // Tampilkan data (baru atau dari cache)
    return Container(
      margin: EdgeInsets.symmetric(
        horizontal: ResponsiveHelper.wp(context, 4.3),
        vertical: ResponsiveHelper.hp(context, 1.0),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Padding(
            padding: EdgeInsets.only(
              bottom: ResponsiveHelper.hp(context, 1.5),
            ),
            child: Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                Text(
                  'Promo & Penawaran',
                  style: TextStyle(
                    fontSize: ResponsiveHelper.sp(context, 16),
                    fontWeight: FontWeight.bold,
                    color: Color(0xFF222222),
                  ),
                ),
                GestureDetector(
                  onTap: () => Get.to(() => const AllPromosPage()),
                  child: Text(
                    'Lihat Semua',
                    style: TextStyle(
                      fontSize: ResponsiveHelper.sp(context, 12),
                      color: Color(0xFFFF4C00),
                      fontWeight: FontWeight.w500,
                    ),
                  ),
                ),
              ],
            ),
          ),
          SizedBox(
            height: ResponsiveHelper.hp(context, 23.75),
            child: ListView.builder(
              scrollDirection: Axis.horizontal,
              physics: const ClampingScrollPhysics(),
              itemCount: displayPromos.length,
              itemBuilder: (context, index) {
                return _buildPromoCard(context, displayPromos[index]);
              },
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildPromoCard(BuildContext context, PromoItem promo) {
    final String heroTag = 'promo-image-${promo.id}-${promo.title}';

    return GestureDetector(
      onTap: () => Get.to(() => PromoDetailPage(promo: promo)),
      child: Align(
        alignment: Alignment.topLeft,
        child: Container(
          width: ResponsiveHelper.wp(context, 48.0),
          margin: EdgeInsets.only(right: ResponsiveHelper.wp(context, 2.1)),
          decoration: BoxDecoration(
            color: Colors.white,
            borderRadius: BorderRadius.circular(12),
            boxShadow: [
              BoxShadow(
                color: Color.fromRGBO(0, 0, 0, 0.1),
                blurRadius: 4,
                offset: const Offset(0, 2),
              ),
            ],
          ),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              ClipRRect(
                borderRadius: const BorderRadius.only(
                  topLeft: Radius.circular(12),
                  topRight: Radius.circular(12),
                ),
                child: SizedBox(
                  height: ResponsiveHelper.hp(context, 13.75),
                  child: (promo.imageUrl != null && promo.imageUrl!.isNotEmpty)
                      ? Hero(
                          tag: heroTag,
                          child: Image.network(
                            promo.imageUrl!,
                            fit: BoxFit.cover,
                            loadingBuilder: (context, child, loadingProgress) {
                              if (loadingProgress == null) return child;
                              return Shimmer.fromColors(
                                baseColor: Colors.grey[300]!,
                                highlightColor: Colors.grey[100]!,
                                child: Container(color: Colors.white),
                              );
                            },
                            errorBuilder: (context, error, stackTrace) {
                              return Container(
                                color: Color.fromRGBO(255, 76, 0, 0.1),
                                child: Icon(
                                  Icons.image_not_supported,
                                  color: Color(0xFFFF4C00),
                                  size: ResponsiveHelper.sp(context, 32),
                                ),
                              );
                            },
                          ),
                        )
                      : Hero(
                          tag: heroTag,
                          child: Container(
                            color: Color.fromRGBO(255, 76, 0, 0.1),
                            child: Icon(
                              Icons.image,
                              color: Color(0xFFFF4C00),
                              size: ResponsiveHelper.sp(context, 32),
                            ),
                          ),
                        ),
                ),
              ),
              Padding(
                padding: EdgeInsets.all(ResponsiveHelper.wp(context, 2.1)),
                child: Column(
                  mainAxisSize: MainAxisSize.min,
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Row(
                      crossAxisAlignment: CrossAxisAlignment.center,
                      children: [
                        if (promo.badge != null && promo.badge!.isNotEmpty) ...[
                          Container(
                            padding: EdgeInsets.symmetric(
                              horizontal: ResponsiveHelper.wp(context, 1.6),
                              vertical: ResponsiveHelper.hp(context, 0.375),
                            ),
                            decoration: BoxDecoration(
                              color: promo.badgeBackgroundColor,
                              borderRadius: BorderRadius.circular(6),
                            ),
                            child: Text(
                              promo.badge!,
                              style: TextStyle(
                                color: Colors.white,
                                fontSize: ResponsiveHelper.sp(context, 9),
                                fontWeight: FontWeight.bold,
                              ),
                            ),
                          ),
                          SizedBox(width: ResponsiveHelper.wp(context, 1.3)),
                        ],
                        Expanded(
                          child: Text(
                            promo.title,
                            style: TextStyle(
                              fontSize: ResponsiveHelper.sp(context, 13),
                              fontWeight: FontWeight.bold,
                              color: Color(0xFF222222),
                            ),
                            maxLines: 2,
                            overflow: TextOverflow.ellipsis,
                          ),
                        ),
                      ],
                    ),
                    if (promo.displayPeriod.isNotEmpty)
                      Padding(
                        padding: EdgeInsets.only(
                          top: ResponsiveHelper.hp(context, 0.5),
                        ),
                        child: Text(
                          promo.displayPeriod,
                          style: TextStyle(
                            fontSize: ResponsiveHelper.sp(context, 11),
                            color: Color(0xFF999999),
                          ),
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                        ),
                      ),
                  ],
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}