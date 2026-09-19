import 'dart:async';
import 'dart:convert';
import 'package:flutter/material.dart';
import 'package:get/get.dart';
import 'package:http/http.dart' as http;

/// Centralized notification service that uses a custom [Overlay] to display
/// notifications at the **top** of the screen **without** requiring
/// a [BuildContext].
///
/// Usage:
/// ```dart
/// NotificationService.showSuccess('Berhasil!');
/// NotificationService.showError('Gagal!');
/// NotificationService.showWarning('Perhatian!');
/// NotificationService.showInfo('Informasi');
/// ```
class NotificationHelper {
  NotificationHelper._();

  static OverlayEntry? _currentEntry;
  static Timer? _dismissTimer;

  // ───────────────────── public API ─────────────────────

  static void showSuccess(String message) {
    _show(
      message,
      backgroundColor: const Color(0xFF4CAF50),
      icon: Icons.check_circle_outline,
    );
  }

  static void showError(String message) {
    _show(
      message,
      backgroundColor: const Color(0xFFE53935),
      icon: Icons.error_outline,
    );
  }

  static void showErrorSoft(String message) {
    _show(
      message,
      backgroundColor: const Color(0xFFFFEBEE),
      icon: Icons.error_outline,
      textColor: const Color(0xFFB71C1C),
      iconColor: const Color(0xFFB71C1C),
    );
  }

  static void showWarning(String message) {
    _show(
      message,
      backgroundColor: const Color(0xFFFB8C00),
      icon: Icons.warning_amber_rounded,
    );
  }

  static void showWarningYellow(String message) {
    _show(
      message,
      backgroundColor: const Color(0xFFFFC107),
      icon: Icons.warning_amber_rounded,
    );
  }

  static void showInfo(String message) {
    _show(
      message,
      backgroundColor: const Color(0xFFFB8C00),
      icon: Icons.info_outline,
    );
  }

  // ───────────────────── internal ─────────────────────

  static void _dismiss() {
    _dismissTimer?.cancel();
    _dismissTimer = null;
    try {
      _currentEntry?.remove();
    } catch (_) {
      // Entry might already be removed (e.g., after navigation).
    }
    _currentEntry = null;
  }

  static void _show(
    String message, {
    required Color backgroundColor,
    required IconData icon,
    Color textColor = Colors.white,
    Color iconColor = Colors.white,
    Duration duration = const Duration(seconds: 3),
  }) {
    // Find the overlay — try GetX's navigator key first, then fallback.
    OverlayState? overlay;
    try {
      overlay = Get.key.currentState?.overlay;
    } catch (_) {}
    // Fallback: use Get.overlayContext if available.
    if (overlay == null) {
      try {
        final ctx = Get.overlayContext;
        if (ctx != null) {
          overlay = Overlay.of(ctx);
        }
      } catch (_) {}
    }
    if (overlay == null) {
      debugPrint('[NotificationService] overlay is null — skipping "$message"');
      return;
    }

    // Dismiss any currently visible notification.
    _dismiss();

    final entry = OverlayEntry(
      builder: (context) => _TopNotification(
        message: message,
        backgroundColor: backgroundColor,
        icon: icon,
        textColor: textColor,
        iconColor: iconColor,
        onDismiss: _dismiss,
      ),
    );

    _currentEntry = entry;
    overlay.insert(entry);

    // Auto-dismiss after duration.
    _dismissTimer = Timer(duration, _dismiss);
  }
}

/// The animated widget rendered inside the [Overlay].
class _TopNotification extends StatefulWidget {
  final String message;
  final Color backgroundColor;
  final IconData icon;
  final Color textColor;
  final Color iconColor;
  final VoidCallback onDismiss;

  const _TopNotification({
    required this.message,
    required this.backgroundColor,
    required this.icon,
    required this.textColor,
    required this.iconColor,
    required this.onDismiss,
  });

  @override
  State<_TopNotification> createState() => _TopNotificationState();
}

class _TopNotificationState extends State<_TopNotification>
    with SingleTickerProviderStateMixin {
  late final AnimationController _controller;
  late final Animation<Offset> _slideAnimation;
  late final Animation<double> _fadeAnimation;

  @override
  void initState() {
    super.initState();
    _controller = AnimationController(
      vsync: this,
      duration: const Duration(milliseconds: 350),
    );
    _slideAnimation = Tween<Offset>(
      begin: const Offset(0, -1),
      end: Offset.zero,
    ).animate(CurvedAnimation(parent: _controller, curve: Curves.easeOutCubic));
    _fadeAnimation = Tween<double>(begin: 0, end: 1).animate(
      CurvedAnimation(parent: _controller, curve: Curves.easeOut),
    );
    _controller.forward();
  }

  @override
  void dispose() {
    _controller.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final topPadding = MediaQuery.of(context).padding.top;
    return Positioned(
      top: topPadding + 6,
      left: 14,
      right: 14,
      child: SlideTransition(
        position: _slideAnimation,
        child: FadeTransition(
          opacity: _fadeAnimation,
          child: Dismissible(
            key: UniqueKey(),
            direction: DismissDirection.up,
            onDismissed: (_) => widget.onDismiss(),
            child: GestureDetector(
              onTap: widget.onDismiss,
              child: Material(
                color: Colors.transparent,
                child: Container(
                  width: double.infinity,
                  padding: const EdgeInsets.symmetric(
                    horizontal: 14,
                    vertical: 11,
                  ),
                  decoration: BoxDecoration(
                    color: widget.backgroundColor,
                    borderRadius: BorderRadius.circular(12),
                    boxShadow: [
                      BoxShadow(
                        color: widget.backgroundColor.withAlpha(60),
                        blurRadius: 8,
                        spreadRadius: 0,
                        offset: const Offset(0, 3),
                      ),
                    ],
                  ),
                  child: Row(
                    crossAxisAlignment: CrossAxisAlignment.center,
                    children: [
                      Icon(widget.icon, color: widget.iconColor, size: 20),
                      const SizedBox(width: 10),
                      Expanded(
                        child: Text(
                          widget.message,
                          style: TextStyle(
                            color: widget.textColor,
                            fontSize: 13.5,
                            fontWeight: FontWeight.w500,
                            height: 1.3,
                            decoration: TextDecoration.none,
                          ),
                        ),
                      ),
                    ],
                  ),
                ),
              ),
            ),
          ),
        ),
      ),
    );
  }
}

class NotificationService extends ChangeNotifier {
  int unreadCount = 0;
  Timer? _timer;
  final String baseUrl;
  final int userId;

  NotificationService({required this.baseUrl, required this.userId});

  void start() {
    fetchUnreadCount();
    _timer = Timer.periodic(Duration(seconds: 5), (_) {
      fetchUnreadCount();
    });
  }

  void stop() {
    _timer?.cancel();
  }

Future<void> fetchUnreadCount() async {
  try {
    final response = await http.get(
      Uri.parse("$baseUrl/unread_count.php?id_pengguna=$userId"),
    );

    final data = json.decode(response.body);

    if (data['success']) {
      unreadCount = data['total'];
      notifyListeners();
    }
  } catch (e) {
    print("Notification fetch error: $e");
  }
}

  void resetCount() {
    unreadCount = 0;
    notifyListeners();
  }
}