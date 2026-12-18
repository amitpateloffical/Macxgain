import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:provider/provider.dart';

import 'core/config.dart';
import 'core/theme.dart';
import 'providers/auth_provider.dart';
import 'screens/auth/splash_screen.dart';

void main() {
  WidgetsFlutterBinding.ensureInitialized();
  SystemChrome.setSystemUIOverlayStyle(
    const SystemUiOverlayStyle(
      statusBarColor: Colors.transparent,
      statusBarIconBrightness: Brightness.dark,
      systemNavigationBarColor: Color(0xFFF7FAFC),
      systemNavigationBarIconBrightness: Brightness.dark,
    ),
  );
  runApp(const GoodTradeApp());
}

class GoodTradeApp extends StatelessWidget {
  const GoodTradeApp({super.key});

  @override
  Widget build(BuildContext context) {
    return ChangeNotifierProvider(
      create: (_) => AuthProvider(),
      child: MaterialApp(
        title: AppConfig.siteName,
        debugShowCheckedModeBanner: false,
        theme: buildGtTheme(),
        home: const SplashScreen(),
      ),
    );
  }
}
