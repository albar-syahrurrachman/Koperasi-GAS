import 'package:flutter/material.dart';
import 'package:intl/intl.dart';

class PromoItem {
  final int id;
  final String title;
  final String description;
  final String? imageUrl;
  final String? badge;
  final String? badgeColor;
  final String? startDate;
  final String? endDate;

  PromoItem({
    required this.id,
    required this.title,
    required this.description,
    this.imageUrl,
    this.badge,
    this.badgeColor,
    this.startDate,
    this.endDate,
  });

  factory PromoItem.fromJson(Map<String, dynamic> json) {
    return PromoItem(
      id: int.tryParse(json['id']?.toString() ?? '') ?? 0,
      title: json['title'] ?? '',
      description: json['description'] ?? '',
      imageUrl: json['image_url'] ?? '',
      badge: json['badge'] ?? '',
      badgeColor: json['badge_color'] ?? 'orange',
      startDate: json['start_date'] ?? '',
      endDate: json['end_date'] ?? '',
    );
  }

  String get displayPeriod {
    if ((startDate == null || startDate!.isEmpty) &&
        (endDate == null || endDate!.isEmpty)) {
      return '';
    }

    try {
      final DateTime? start = startDate != null && startDate!.isNotEmpty
          ? DateTime.parse(startDate!)
          : null;
      final DateTime? end = endDate != null && endDate!.isNotEmpty
          ? DateTime.parse(endDate!)
          : null;

      if (start == null && end != null) {
        return DateFormat('dd MMM yyyy', 'id_ID').format(end);
      } else if (start != null && end == null) {
        return DateFormat('dd MMM yyyy', 'id_ID').format(start);
      } else if (start != null && end != null) {
        final startStr = DateFormat('dd MMM', 'id_ID').format(start);
        final endStr = DateFormat('dd MMM yyyy', 'id_ID').format(end);
        return '$startStr - $endStr';
      }
    } catch (_) {
      return '';
    }

    return '';
  }

  Color get badgeBackgroundColor {
    switch (badgeColor?.toLowerCase()) {
      case 'red':
        return const Color(0xFFDC3545);
      case 'green':
        return const Color(0xFF198754);
      case 'blue':
        return const Color(0xFF0D6EFD);
      case 'orange':
      default:
        return const Color(0xFFFF9500);
    }
  }
}
