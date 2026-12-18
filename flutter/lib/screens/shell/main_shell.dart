import 'package:flutter/material.dart';
import 'package:flutter/services.dart';

import '../../core/theme.dart';
import '../../widgets/gt_bottom_nav.dart';
import '../dashboard/dashboard_screen.dart';
import '../deposit/deposit_screen.dart';
import '../orders/orders_screen.dart';
import '../profile/profile_screen.dart';
import '../withdraw/withdraw_screen.dart';

class MainShell extends StatefulWidget {
  const MainShell({super.key});

  static void goTo(BuildContext context, int index) {
    context.findAncestorStateOfType<_MainShellState>()?.goTo(index);
  }

  @override
  State<MainShell> createState() => _MainShellState();
}

class _MainShellState extends State<MainShell> {
  int _index = 0;

  late final List<Widget> _pages = const [
    DashboardScreen(),
    OrdersScreen(),
    DepositScreen(),
    WithdrawScreen(),
    ProfileScreen(),
  ];

  void goTo(int index) {
    if (index < 0 || index >= _pages.length) return;
    setState(() => _index = index);
  }

  @override
  Widget build(BuildContext context) {
    return AnnotatedRegion(
      value: const SystemUiOverlayStyle(
        statusBarColor: Colors.transparent,
        statusBarIconBrightness: Brightness.dark,
        systemNavigationBarColor: GtColors.navBg,
        systemNavigationBarIconBrightness: Brightness.dark,
      ),
      child: Scaffold(
        backgroundColor: GtColors.bg,
        extendBody: false,
        body: IndexedStack(index: _index, children: _pages),
        bottomNavigationBar: GtBottomNav(
          index: _index,
          onTap: goTo,
        ),
      ),
    );
  }
}
