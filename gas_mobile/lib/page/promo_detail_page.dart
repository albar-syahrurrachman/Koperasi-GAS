import 'package:flutter/material.dart';
import 'package:shimmer/shimmer.dart';
import 'package:tabungan/helper/responsive_helper.dart';
import 'package:tabungan/model/promo_item.dart';

class PromoDetailPage extends StatelessWidget {
  const PromoDetailPage({super.key, required this.promo});

  final PromoItem promo;

  @override
  Widget build(BuildContext context) {
    final String period = promo.displayPeriod.isNotEmpty
        ? promo.displayPeriod
        : '12 Mei - 25 Mei 2026';
    final String description = promo.description.trim().isNotEmpty
        ? promo.description.trim()
        : 'Tidak ada deskripsi';
    final String heroTag = 'promo-image-${promo.id}-${promo.title}';

    return Scaffold(
      backgroundColor: const Color(0xFFF5F5F5),
      appBar: AppBar(
        title: const Text('Detail Promo & penawaran'),
        centerTitle: true,
        backgroundColor: const Color(0xFFFF4C00),
        foregroundColor: Colors.white,
        elevation: 0,
      ),
      body: SingleChildScrollView(
        padding: EdgeInsets.only(bottom: ResponsiveHelper.navigationBarHeight(context)),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            // Gambar full tanpa terpotong - DIUBAH: hapus AspectRatio, pakai contain
            Hero(
              tag: heroTag,
              child: _buildImage(),
            ),

            Container(
              margin: const EdgeInsets.all(16),
              padding: const EdgeInsets.all(16),
              decoration: BoxDecoration(
                color: Colors.white,
                borderRadius: BorderRadius.circular(12),
              ),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  // Badge sejajar judul
                  Row(
                    crossAxisAlignment: CrossAxisAlignment.center,
                    children: [
                      if (promo.badge != null && promo.badge!.isNotEmpty) ...[
                        Container(
                          padding: const EdgeInsets.symmetric(
                            horizontal: 10,
                            vertical: 4,
                          ),
                          decoration: BoxDecoration(
                            color: promo.badgeBackgroundColor,
                            borderRadius: BorderRadius.circular(12),
                          ),
                          child: Text(
                            promo.badge!,
                            style: const TextStyle(
                              color: Colors.white,
                              fontSize: 11,
                              fontWeight: FontWeight.w700,
                            ),
                          ),
                        ),
                        const SizedBox(width: 8),
                      ],
                      Expanded(
                        child: Text(
                          promo.title,
                          style: const TextStyle(
                            fontSize: 20,
                            fontWeight: FontWeight.bold,
                            color: Colors.black,
                          ),
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 12),
                  Row(
                    children: [
                      const Icon(
                        Icons.calendar_today_outlined,
                        size: 16,
                        color: Color(0xFF8E8E93),
                      ),
                      const SizedBox(width: 6),
                      Expanded(
                        child: Text(
                          period,
                          style: const TextStyle(
                            fontSize: 13,
                            color: Color(0xFF8E8E93),
                          ),
                        ),
                      ),
                    ],
                  ),
                  const Divider(height: 24),
                  const Text(
                    'Deskripsi',
                    style: TextStyle(
                      fontSize: 14,
                      fontWeight: FontWeight.bold,
                      color: Colors.black,
                    ),
                  ),
                  const SizedBox(height: 8),
                  Text(
                    description,
                    style: const TextStyle(
                      fontSize: 14,
                      color: Color(0xFF666666),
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

  Widget _buildImage() {
    if (promo.imageUrl != null && promo.imageUrl!.isNotEmpty) {
      return Image.network(
        promo.imageUrl!,
        fit: BoxFit.contain, // DIUBAH: contain agar gambar tampil full tidak terpotong
        width: double.infinity,
        loadingBuilder: (context, child, loadingProgress) {
          if (loadingProgress == null) return child;
          return SizedBox(
            height: 200,
            child: Shimmer.fromColors(
              baseColor: Colors.grey.shade300,
              highlightColor: Colors.grey.shade100,
              child: Container(color: Colors.white),
            ),
          );
        },
        errorBuilder: (context, error, stackTrace) {
          return Container(
            height: 200,
            color: const Color(0xFFFFF1EB),
            alignment: Alignment.center,
            child: const Icon(
              Icons.image_not_supported,
              color: Color(0xFFFF4C00),
              size: 40,
            ),
          );
        },
      );
    }

    return Container(
      height: 200,
      color: const Color(0xFFFFF1EB),
      alignment: Alignment.center,
      child: const Icon(Icons.image, color: Color(0xFFFF4C00), size: 40),
    );
  }
}