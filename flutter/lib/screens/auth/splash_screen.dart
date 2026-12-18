import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:provider/provider.dart';

import '../../core/config.dart';
import '../../core/theme.dart';
import '../../providers/auth_provider.dart';
import '../../widgets/brand_logo.dart';
import '../shell/main_shell.dart';
import 'login_screen.dart';

class SplashScreen extends StatefulWidget {
  const SplashScreen({super.key});

  @override
  State<SplashScreen> createState() => _SplashScreenState();
}

class _SplashScreenState extends State<SplashScreen> with TickerProviderStateMixin {
  late final AnimationController _intro;
  late final AnimationController _breathe;
  late final AnimationController _loader;

  late final Animation<double> _logoOpacity;
  late final Animation<double> _logoScale;
  late final Animation<double> _logoY;
  late final Animation<double> _copyOpacity;
  late final Animation<Offset> _copySlide;
  late final Animation<double> _footerOpacity;

  @override
  void initState() {
    super.initState();

    _intro = AnimationController(vsync: this, duration: const Duration(milliseconds: 1200));
    _breathe = AnimationController(vsync: this, duration: const Duration(milliseconds: 3800))
      ..repeat(reverse: true);
    _loader = AnimationController(vsync: this, duration: const Duration(milliseconds: 2100))
      ..forward();

    _logoOpacity = CurvedAnimation(
      parent: _intro,
      curve: const Interval(0.0, 0.4, curve: Curves.easeOut),
    );
    _logoScale = Tween<double>(begin: 0.86, end: 1).animate(
      CurvedAnimation(parent: _intro, curve: const Interval(0.0, 0.5, curve: Curves.easeOutCubic)),
    );
    _logoY = Tween<double>(begin: 22, end: 0).animate(
      CurvedAnimation(parent: _intro, curve: const Interval(0.0, 0.45, curve: Curves.easeOutCubic)),
    );
    _copyOpacity = CurvedAnimation(
      parent: _intro,
      curve: const Interval(0.28, 0.8, curve: Curves.easeOut),
    );
    _copySlide = Tween<Offset>(begin: const Offset(0, 0.18), end: Offset.zero).animate(
      CurvedAnimation(parent: _intro, curve: const Interval(0.28, 0.85, curve: Curves.easeOutCubic)),
    );
    _footerOpacity = CurvedAnimation(
      parent: _intro,
      curve: const Interval(0.5, 1.0, curve: Curves.easeOut),
    );

    _intro.forward();
    Timer(const Duration(milliseconds: 2600), _goNext);
  }

  void _goNext() {
    if (!mounted) return;
    final auth = context.read<AuthProvider>();

    void route() {
      if (!mounted) return;
      final next = auth.isLoggedIn ? const MainShell() : const LoginScreen();
      Navigator.of(context).pushReplacement(
        PageRouteBuilder(
          pageBuilder: (context, animation, secondaryAnimation) => next,
          transitionsBuilder: (context, animation, secondaryAnimation, child) =>
              FadeTransition(opacity: animation, child: child),
          transitionDuration: const Duration(milliseconds: 400),
        ),
      );
    }

    if (auth.ready) {
      route();
      return;
    }

    void listener() {
      if (auth.ready) {
        auth.removeListener(listener);
        route();
      }
    }

    auth.addListener(listener);
    Timer(const Duration(seconds: 2), () {
      auth.removeListener(listener);
      route();
    });
  }

  @override
  void dispose() {
    _intro.dispose();
    _breathe.dispose();
    _loader.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final size = MediaQuery.sizeOf(context);

    return AnnotatedRegion(
      value: const SystemUiOverlayStyle(
        statusBarColor: Colors.transparent,
        statusBarIconBrightness: Brightness.dark,
        systemNavigationBarColor: Colors.white,
        systemNavigationBarIconBrightness: Brightness.dark,
      ),
      child: Scaffold(
        backgroundColor: Colors.white,
        body: AnimatedBuilder(
          animation: Listenable.merge([_intro, _breathe, _loader]),
          builder: (context, _) {
            final pulse = 1 + (_breathe.value * 0.04);

            return Stack(
              children: [
                // Clean light wash — minimal, professional
                Positioned(
                  top: -size.width * 0.35,
                  left: -size.width * 0.2,
                  child: Transform.scale(
                    scale: pulse,
                    child: Container(
                      width: size.width * 0.9,
                      height: size.width * 0.9,
                      decoration: BoxDecoration(
                        shape: BoxShape.circle,
                        gradient: RadialGradient(
                          colors: [
                            const Color(0xFFECFDF5).withValues(alpha: 0.95),
                            Colors.white.withValues(alpha: 0),
                          ],
                        ),
                      ),
                    ),
                  ),
                ),
                Positioned(
                  bottom: -size.width * 0.4,
                  right: -size.width * 0.25,
                  child: Container(
                    width: size.width * 0.85,
                    height: size.width * 0.85,
                    decoration: BoxDecoration(
                      shape: BoxShape.circle,
                      gradient: RadialGradient(
                        colors: [
                          const Color(0xFFF1F5F9).withValues(alpha: 0.9),
                          Colors.white.withValues(alpha: 0),
                        ],
                      ),
                    ),
                  ),
                ),

                SafeArea(
                  child: Column(
                    children: [
                      const Spacer(flex: 5),
                      Opacity(
                        opacity: _logoOpacity.value,
                        child: Transform.translate(
                          offset: Offset(0, _logoY.value),
                          child: Transform.scale(
                            scale: _logoScale.value,
                            child: const BrandLogo(
                              size: 112,
                              padding: 16,
                              radius: 28,
                            ),
                          ),
                        ),
                      ),
                      const SizedBox(height: 26),
                      SlideTransition(
                        position: _copySlide,
                        child: FadeTransition(
                          opacity: _copyOpacity,
                          child: Column(
                            children: [
                              Text(
                                AppConfig.siteName,
                                textAlign: TextAlign.center,
                                style: GoogleFonts.sora(
                                  fontSize: 32,
                                  fontWeight: FontWeight.w800,
                                  letterSpacing: -1.0,
                                  color: GtColors.ink,
                                  height: 1.05,
                                ),
                              ),
                              const SizedBox(height: 10),
                              Text(
                                'Trade smart. Gain more.',
                                textAlign: TextAlign.center,
                                style: GoogleFonts.sora(
                                  fontSize: 14.5,
                                  fontWeight: FontWeight.w500,
                                  color: GtColors.muted,
                                  letterSpacing: 0.15,
                                ),
                              ),
                            ],
                          ),
                        ),
                      ),
                      const Spacer(flex: 6),
                      FadeTransition(
                        opacity: _footerOpacity,
                        child: Padding(
                          padding: const EdgeInsets.fromLTRB(56, 0, 56, 36),
                          child: Column(
                            children: [
                              ClipRRect(
                                borderRadius: BorderRadius.circular(999),
                                child: LinearProgressIndicator(
                                  value: Curves.easeInOut.transform(_loader.value).clamp(0.06, 1.0),
                                  minHeight: 3.5,
                                  backgroundColor: const Color(0xFFE8EEF5),
                                  color: GtColors.accentDeep,
                                ),
                              ),
                            ],
                          ),
                        ),
                      ),
                    ],
                  ),
                ),
              ],
            );
          },
        ),
      ),
    );
  }
}
