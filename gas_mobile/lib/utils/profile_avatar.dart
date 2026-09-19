import 'package:flutter/material.dart';

class ProfileAvatar extends StatefulWidget {
  final String? imageUrl;
  final String? initialName;
  final double radius;
  final Color? backgroundColor;
  final Color? textColor;
  final IconData fallbackIcon;

  const ProfileAvatar({
    super.key,
    this.imageUrl,
    this.initialName,
    this.radius = 30,
    this.backgroundColor,
    this.textColor,
    this.fallbackIcon = Icons.person,
  });

  @override
  State<ProfileAvatar> createState() => _ProfileAvatarState();
}

class _ProfileAvatarState extends State<ProfileAvatar> {
  bool _hasImageError = false;

  @override
  void didUpdateWidget(covariant ProfileAvatar oldWidget) {
    super.didUpdateWidget(oldWidget);
    if (oldWidget.imageUrl != widget.imageUrl && _hasImageError) {
      _hasImageError = false;
    }
  }

  String? get _normalizedImageUrl {
    if (_hasImageError) return null;
    final trimmed = widget.imageUrl?.trim();
    if (trimmed == null || trimmed.isEmpty) return null;
    return trimmed;
  }

  String _getInitials(String name) {
    final cleaned = name.trim();
    if (cleaned.isEmpty) return '?';

    final parts = cleaned
        .split(RegExp(r'\s+'))
        .where((part) => part.isNotEmpty)
        .take(2)
        .toList();
    if (parts.isEmpty) return '?';
    if (parts.length == 1) {
      return parts.first.substring(0, 1).toUpperCase();
    }

    return (parts[0].substring(0, 1) + parts[1].substring(0, 1))
        .toUpperCase();
  }

  Widget _buildFallback() {
    final name = widget.initialName?.trim() ?? '';
    final color = widget.textColor ?? Colors.white;

    if (name.isNotEmpty) {
      return Text(
        _getInitials(name),
        style: TextStyle(
          fontSize: widget.radius * 0.6,
          fontWeight: FontWeight.w700,
          color: color,
        ),
      );
    }

    return Icon(
      widget.fallbackIcon,
      size: widget.radius * 1.1,
      color: color,
    );
  }

  @override
  Widget build(BuildContext context) {
    final imageUrl = _normalizedImageUrl;

    return CircleAvatar(
      radius: widget.radius,
      backgroundColor: widget.backgroundColor ?? Colors.grey.shade300,
      backgroundImage: imageUrl != null ? NetworkImage(imageUrl) : null,
      onBackgroundImageError: imageUrl != null
          ? (_, __) {
              if (mounted) {
                setState(() => _hasImageError = true);
              }
            }
          : null,
      child: imageUrl == null ? _buildFallback() : null,
    );
  }
}