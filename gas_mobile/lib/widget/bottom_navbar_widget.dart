import 'package:flutter/material.dart';
import 'package:curved_navigation_bar/curved_navigation_bar.dart';
import 'package:tabungan/helper/responsive_helper.dart';

class BottomNavBarWidget extends StatelessWidget {
  final int currentIndex;
  final Function(int) onItemTapped;

  const BottomNavBarWidget({
    Key? key,
    required this.currentIndex,
    required this.onItemTapped,
  }) : super(key: key);

  @override
  Widget build(BuildContext context) {
    final bottomPadding = ResponsiveHelper.navigationBarHeight(context);

    return Container(
      color: Colors.white,
      padding: EdgeInsets.only(bottom: bottomPadding),
      child: CurvedNavigationBar(
        color: const Color(0xFFFF4C00),
        buttonBackgroundColor: const Color(0xFFFF4C00),
        backgroundColor: Colors.white,
        height: ResponsiveHelper.hp(context, 6.875),
        animationCurve: Curves.easeInOut,
        index: currentIndex,
        items: [
          Icon(Icons.menu_rounded, size: ResponsiveHelper.sp(context, 24), color: Colors.white),
          Icon(Icons.history, size: ResponsiveHelper.sp(context, 24), color: Colors.white),
          Icon(Icons.home, size: ResponsiveHelper.sp(context, 24), color: Colors.white),
          Icon(Icons.account_balance_wallet, size: ResponsiveHelper.sp(context, 24), color: Colors.white),
          Icon(Icons.person_outline, size: ResponsiveHelper.sp(context, 24), color: Colors.white),
        ],
        onTap: onItemTapped,
      ),
    );
  }
}
