import 'package:flutter/material.dart';
import 'package:http/http.dart' as http;
import 'dart:convert';
import 'dart:async';
import 'package:carousel_slider/carousel_slider.dart' as carousel_slider;
import 'package:shimmer/shimmer.dart';
import 'package:cached_network_image/cached_network_image.dart';
import 'package:tabungan/helper/responsive_helper.dart';

class BannerItem {
  final int id;
  final String title;
  final String description;
  final String? imageUrl;
  final int sortOrder;

  BannerItem({
    required this.id,
    required this.title,
    required this.description,
    this.imageUrl,
    required this.sortOrder,
  });

  factory BannerItem.fromJson(Map<String, dynamic> json) {
    return BannerItem(
      id: int.tryParse(json['id']?.toString() ?? '') ?? 0,
      title: json['title'] ?? '',
      description: json['description'] ?? '',
      imageUrl: json['image_url'] ?? '',
      sortOrder: int.tryParse(json['sort_order']?.toString() ?? '') ?? 0,
    );
  }
}

class BannerSlider extends StatefulWidget {
  const BannerSlider({super.key});

  @override
  BannerSliderState createState() => BannerSliderState();
}

class BannerSliderState extends State<BannerSlider> with WidgetsBindingObserver {
  List<BannerItem> _banners = [];
  bool _isLoading = true;
  bool _hasError = false;
  int _currentIndex = 0;
  DateTime? _lastFetchTime;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addObserver(this);
    print('BannerSlider: initState called');
    _fetchBanners();
  }

  @override
  void dispose() {
    WidgetsBinding.instance.removeObserver(this);
    super.dispose();
  }

  @override
  void didChangeAppLifecycleState(AppLifecycleState state) {
    if (state == AppLifecycleState.resumed) {
      final now = DateTime.now();
      if (_lastFetchTime == null || now.difference(_lastFetchTime!) > const Duration(minutes: 5)) {
        _fetchBanners();
      }
    }
  }

  Future<void> refreshBanners() async {
    await _fetchBanners();
  }

  Future<void> _fetchBanners() async {
    print('BannerSlider: _fetchBanners started');
    if (_banners.isEmpty) {
      setState(() {
        _isLoading = true;
        _hasError = false;
      });
    }

    const apiUrl = 'https://koperasi.coglinetech.com/gas_web/api/banners.php';
    try {
      print('BannerSlider: about to call http.get');
      final response = await http.get(Uri.parse(apiUrl)).timeout(
        const Duration(seconds: 10),
        onTimeout: () {
          print('BannerSlider: REQUEST TIMED OUT');
          throw Exception('Timeout');
        },
      );
      print('BannerSlider: statusCode => ${response.statusCode}');
      print('BannerSlider: raw response => ${response.body}');

      if (response.statusCode == 200) {
        final data = json.decode(response.body);
        if (data['status'] == true && data['data'] != null) {
          final banners = (data['data'] as List)
              .map((item) => BannerItem.fromJson(item))
              .toList();
          setState(() {
            _banners = banners;
            _isLoading = false;
            _hasError = false;
          });
          _lastFetchTime = DateTime.now();
        } else {
          setState(() {
            _isLoading = false;
            if (_banners.isEmpty) {
              _hasError = true;
            }
          });
        }
      } else {
        setState(() {
          _isLoading = false;
          if (_banners.isEmpty) {
            _hasError = true;
          }
        });
      }
    } catch (e, st) {
      print('BannerSlider error: $e');
      print('BannerSlider stackTrace: $st');
      setState(() {
        _isLoading = false;
        if (_banners.isEmpty) {
          _hasError = true;
        }
      });
    }
  }

  @override
  Widget build(BuildContext context) {
    if (_isLoading) {
      return Container(
        margin: EdgeInsets.symmetric(
          horizontal: ResponsiveHelper.wp(context, 5.3),
          vertical: ResponsiveHelper.hp(context, 2.0),
        ),
        child: Shimmer.fromColors(
          baseColor: Colors.grey.shade300,
          highlightColor: Colors.grey.shade100,
          child: Container(
            height: ResponsiveHelper.hp(context, 20.0),
            decoration: BoxDecoration(
              color: Colors.white,
              borderRadius: BorderRadius.circular(12),
            ),
          ),
        ),
      );
    }

    if (_hasError || _banners.isEmpty) {
      return const SizedBox.shrink();
    }

    return Container(
      margin: EdgeInsets.only(
        left: ResponsiveHelper.wp(context, 4.3),
        right: ResponsiveHelper.wp(context, 4.3),
        top: 0,
        bottom: ResponsiveHelper.hp(context, 2.0),
      ),
      child: Column(
        children: [
          carousel_slider.CarouselSlider(
            options: carousel_slider.CarouselOptions(
              height: ResponsiveHelper.hp(context, 22.5),
              autoPlay: true,
              autoPlayInterval: const Duration(seconds: 4),
              autoPlayAnimationDuration: const Duration(milliseconds: 800),
              autoPlayCurve: Curves.fastOutSlowIn,
              enlargeCenterPage: false,
              viewportFraction: 1.0,
              onPageChanged: (index, reason) {
                setState(() {
                  _currentIndex = index;
                });
              },
            ),
            items: _banners.map((banner) {
              return Builder(
                builder: (BuildContext context) {
                  return Container(
                    width: MediaQuery.of(context).size.width,
                    margin: const EdgeInsets.symmetric(horizontal: 2.0),
                    decoration: BoxDecoration(
                      borderRadius: BorderRadius.circular(12),
                      boxShadow: [
                        BoxShadow(
                          color: Color.fromRGBO(0, 0, 0, 0.1),
                          blurRadius: 8,
                          offset: const Offset(0, 4),
                        ),
                      ],
                    ),
                    child: ClipRRect(
                      borderRadius: BorderRadius.circular(12),
                      child: Stack(
                        fit: StackFit.expand,
                        children: [
                          // Banner Image
                          if (banner.imageUrl != null && banner.imageUrl!.isNotEmpty)
                            CachedNetworkImage(
                              imageUrl: banner.imageUrl!,
                              fit: BoxFit.cover,
                              placeholder: (context, url) => Shimmer.fromColors(
                                baseColor: Colors.grey[300]!,
                                highlightColor: Colors.grey[100]!,
                                child: Container(color: Colors.white),
                              ),
                              errorWidget: (context, url, error) => Container(
                                color: Color.fromRGBO(255, 76, 0, 0.1),
                                child: Icon(
                                  Icons.image_not_supported,
                                  color: Color(0xFFFF4C00),
                                  size: ResponsiveHelper.sp(context, 40),
                                ),
                              ),
                            )
                          else
                            Container(
                              color: Color.fromRGBO(255, 76, 0, 0.1),
                              child: Icon(
                                Icons.image,
                                color: Color(0xFFFF4C00),
                                size: ResponsiveHelper.sp(context, 40),
                              ),
                            ),

                        ],
                      ),
                    ),
                  );
                },
              );
            }).toList(),
          ),

          // Dot Indicators
          SizedBox(height: ResponsiveHelper.hp(context, 1.0)),
          Row(
            mainAxisAlignment: MainAxisAlignment.center,
            children: _banners.asMap().entries.map((entry) {
              return Container(
                width: ResponsiveHelper.wp(context, 2.1),
                height: ResponsiveHelper.wp(context, 2.1),
                margin: EdgeInsets.symmetric(horizontal: ResponsiveHelper.wp(context, 1.1)),
                decoration: BoxDecoration(
                  shape: BoxShape.circle,
                  color: _currentIndex == entry.key
                      ? const Color(0xFFFF4C00)
                      : Color.fromRGBO(158, 158, 158, 0.3),
                ),
              );
            }).toList(),
          ),
        ],
      ),
    );
  }
}