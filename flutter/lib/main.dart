import 'dart:async';
import 'dart:math' as math;

import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:webview_flutter/webview_flutter.dart';

const String kAppUrl = 'https://good-trade.online/login';

void main() {
  WidgetsFlutterBinding.ensureInitialized();
  SystemChrome.setSystemUIOverlayStyle(
    const SystemUiOverlayStyle(
      statusBarColor: Colors.transparent,
      statusBarIconBrightness: Brightness.light,
      systemNavigationBarColor: Color(0xFF05080C),
      systemNavigationBarIconBrightness: Brightness.light,
    ),
  );
  runApp(const GoodTradeApp());
}

class GoodTradeApp extends StatelessWidget {
  const GoodTradeApp({super.key});

  @override
  Widget build(BuildContext context) {
    return MaterialApp(
      title: 'Good Trade',
      debugShowCheckedModeBanner: false,
      theme: ThemeData(
        colorScheme: ColorScheme.fromSeed(
          seedColor: const Color(0xFF16A34A),
          brightness: Brightness.light,
        ),
        textTheme: GoogleFonts.soraTextTheme(),
        useMaterial3: true,
      ),
      home: const SplashScreen(),
    );
  }
}

class SplashScreen extends StatefulWidget {
  const SplashScreen({super.key});

  @override
  State<SplashScreen> createState() => _SplashScreenState();
}

class _SplashScreenState extends State<SplashScreen>
    with TickerProviderStateMixin {
  late final AnimationController _intro;
  late final AnimationController _pulse;
  late final AnimationController _drift;
  late final AnimationController _loader;

  late final Animation<double> _logoFade;
  late final Animation<double> _logoScale;
  late final Animation<double> _logoLift;
  late final Animation<Offset> _titleSlide;
  late final Animation<double> _tagFade;
  late final Animation<double> _barFade;

  @override
  void initState() {
    super.initState();

    _intro = AnimationController(
      vsync: this,
      duration: const Duration(milliseconds: 1600),
    );
    _pulse = AnimationController(
      vsync: this,
      duration: const Duration(milliseconds: 2200),
    )..repeat(reverse: true);
    _drift = AnimationController(
      vsync: this,
      duration: const Duration(milliseconds: 9000),
    )..repeat(reverse: true);
    _loader = AnimationController(
      vsync: this,
      duration: const Duration(milliseconds: 2600),
    )..forward();

    _logoFade = CurvedAnimation(
      parent: _intro,
      curve: const Interval(0.0, 0.45, curve: Curves.easeOut),
    );
    _logoScale = Tween<double>(begin: 0.72, end: 1).animate(
      CurvedAnimation(
        parent: _intro,
        curve: const Interval(0.0, 0.55, curve: Curves.easeOutBack),
      ),
    );
    _logoLift = Tween<double>(begin: 28, end: 0).animate(
      CurvedAnimation(
        parent: _intro,
        curve: const Interval(0.0, 0.5, curve: Curves.easeOutCubic),
      ),
    );
    _titleSlide = Tween<Offset>(
      begin: const Offset(0, 0.35),
      end: Offset.zero,
    ).animate(
      CurvedAnimation(
        parent: _intro,
        curve: const Interval(0.35, 0.8, curve: Curves.easeOutCubic),
      ),
    );
    _tagFade = CurvedAnimation(
      parent: _intro,
      curve: const Interval(0.55, 0.95, curve: Curves.easeOut),
    );
    _barFade = CurvedAnimation(
      parent: _intro,
      curve: const Interval(0.65, 1.0, curve: Curves.easeOut),
    );

    _intro.forward();
    Timer(const Duration(milliseconds: 3000), _goToWeb);
  }

  void _goToWeb() {
    if (!mounted) return;
    Navigator.of(context).pushReplacement(
      PageRouteBuilder(
        pageBuilder: (context, animation, secondaryAnimation) =>
            const WebAppScreen(),
        transitionsBuilder: (context, animation, secondaryAnimation, child) {
          return FadeTransition(opacity: animation, child: child);
        },
        transitionDuration: const Duration(milliseconds: 420),
      ),
    );
  }

  @override
  void dispose() {
    _intro.dispose();
    _pulse.dispose();
    _drift.dispose();
    _loader.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final size = MediaQuery.sizeOf(context);

    return AnnotatedRegion<SystemUiOverlayStyle>(
      value: SystemUiOverlayStyle.light.copyWith(
        statusBarColor: Colors.transparent,
        systemNavigationBarColor: const Color(0xFF05080C),
      ),
      child: Scaffold(
        backgroundColor: const Color(0xFF05080C),
        body: AnimatedBuilder(
          animation: Listenable.merge([_intro, _pulse, _drift, _loader]),
          builder: (context, _) {
            final pulse = 0.96 + (_pulse.value * 0.04);
            final drift = _drift.value;

            return Stack(
              fit: StackFit.expand,
              children: [
                // Match logo bake color (#05080C) so PNG edges never show white matte
                const ColoredBox(color: Color(0xFF05080C)),
                Positioned(
                  top: -size.height * 0.1 + (drift * 16),
                  right: -size.width * 0.2,
                  child: _GlowOrb(
                    diameter: size.width * 0.75,
                    colors: const [Color(0x4422C55E), Color(0x0022C55E)],
                  ),
                ),
                Positioned(
                  bottom: -size.height * 0.14 - (drift * 12),
                  left: -size.width * 0.25,
                  child: _GlowOrb(
                    diameter: size.width * 0.85,
                    colors: const [Color(0x33256BFF), Color(0x00256BFF)],
                  ),
                ),
                Positioned(
                  bottom: size.height * 0.18,
                  left: 28,
                  right: 28,
                  child: Opacity(
                    opacity: 0.18 * _tagFade.value,
                    child: CustomPaint(
                      size: Size(size.width, 72),
                      painter: _SparklinePainter(
                        progress: _loader.value,
                        color: const Color(0xFF34D399),
                      ),
                    ),
                  ),
                ),
                SafeArea(
                  child: Padding(
                    padding: const EdgeInsets.symmetric(horizontal: 28),
                    child: Column(
                      children: [
                        const Spacer(flex: 4),
                        Transform.translate(
                          offset: Offset(0, _logoLift.value),
                          child: FadeTransition(
                            opacity: _logoFade,
                            child: ScaleTransition(
                              scale: _logoScale,
                              child: Transform.scale(
                                scale: pulse,
                                child: ColoredBox(
                                  color: const Color(0xFF05080C),
                                  child: Image.asset(
                                    'assets/logo.png',
                                    width: math.min(size.width * 0.78, 320),
                                    fit: BoxFit.contain,
                                    filterQuality: FilterQuality.high,
                                    gaplessPlayback: true,
                                  ),
                                ),
                              ),
                            ),
                          ),
                        ),
                        const SizedBox(height: 18),
                        FadeTransition(
                          opacity: _tagFade,
                          child: SlideTransition(
                            position: _titleSlide,
                            child: Text(
                              'Trading with AI · Gain Profit',
                              textAlign: TextAlign.center,
                              style: GoogleFonts.sora(
                                fontSize: 13.5,
                                fontWeight: FontWeight.w500,
                                color: const Color(0xFF94A3B8),
                                letterSpacing: 0.2,
                              ),
                            ),
                          ),
                        ),
                        const Spacer(flex: 3),
                        FadeTransition(
                          opacity: _barFade,
                          child: Column(
                            children: [
                              SizedBox(
                                width: math.min(size.width * 0.46, 180),
                                child: ClipRRect(
                                  borderRadius: BorderRadius.circular(999),
                                  child: LinearProgressIndicator(
                                    value: _loader.value,
                                    minHeight: 3.5,
                                    backgroundColor: const Color(0xFF1E293B),
                                    color: const Color(0xFF22C55E),
                                  ),
                                ),
                              ),
                              const SizedBox(height: 14),
                              Text(
                                'Preparing your desk…',
                                style: GoogleFonts.sora(
                                  fontSize: 12.5,
                                  fontWeight: FontWeight.w500,
                                  color: const Color(0xFF64748B),
                                ),
                              ),
                              const SizedBox(height: 28),
                            ],
                          ),
                        ),
                      ],
                    ),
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

class _GlowOrb extends StatelessWidget {
  const _GlowOrb({required this.diameter, required this.colors});

  final double diameter;
  final List<Color> colors;

  @override
  Widget build(BuildContext context) {
    return IgnorePointer(
      child: Container(
        width: diameter,
        height: diameter,
        decoration: BoxDecoration(
          shape: BoxShape.circle,
          gradient: RadialGradient(colors: colors),
        ),
      ),
    );
  }
}

class _SparklinePainter extends CustomPainter {
  _SparklinePainter({required this.progress, required this.color});

  final double progress;
  final Color color;

  @override
  void paint(Canvas canvas, Size size) {
    final path = Path();
    final points = <Offset>[
      Offset(0, size.height * 0.72),
      Offset(size.width * 0.12, size.height * 0.58),
      Offset(size.width * 0.24, size.height * 0.64),
      Offset(size.width * 0.38, size.height * 0.42),
      Offset(size.width * 0.52, size.height * 0.50),
      Offset(size.width * 0.66, size.height * 0.28),
      Offset(size.width * 0.80, size.height * 0.34),
      Offset(size.width * 0.92, size.height * 0.12),
      Offset(size.width, size.height * 0.18),
    ];

    path.moveTo(points.first.dx, points.first.dy);
    for (var i = 1; i < points.length; i++) {
      final p0 = points[i - 1];
      final p1 = points[i];
      final mid = Offset((p0.dx + p1.dx) / 2, (p0.dy + p1.dy) / 2);
      path.quadraticBezierTo(p0.dx, p0.dy, mid.dx, mid.dy);
    }
    path.lineTo(points.last.dx, points.last.dy);

    final metrics = path.computeMetrics().toList();
    if (metrics.isEmpty) return;
    final metric = metrics.first;
    final extract = metric.extractPath(0, metric.length * progress.clamp(0, 1));

    final glow = Paint()
      ..color = color.withValues(alpha: 0.22)
      ..style = PaintingStyle.stroke
      ..strokeWidth = 8
      ..strokeCap = StrokeCap.round
      ..maskFilter = const MaskFilter.blur(BlurStyle.normal, 6);

    final line = Paint()
      ..color = color
      ..style = PaintingStyle.stroke
      ..strokeWidth = 2.4
      ..strokeCap = StrokeCap.round
      ..strokeJoin = StrokeJoin.round;

    canvas.drawPath(extract, glow);
    canvas.drawPath(extract, line);
  }

  @override
  bool shouldRepaint(covariant _SparklinePainter oldDelegate) {
    return oldDelegate.progress != progress || oldDelegate.color != color;
  }
}

class WebAppScreen extends StatefulWidget {
  const WebAppScreen({super.key});

  @override
  State<WebAppScreen> createState() => _WebAppScreenState();
}

class _WebAppScreenState extends State<WebAppScreen> {
  late final WebViewController _controller;
  var _loading = true;
  var _progress = 0;
  String? _error;

  @override
  void initState() {
    super.initState();
    _controller = WebViewController()
      ..setJavaScriptMode(JavaScriptMode.unrestricted)
      ..setBackgroundColor(Colors.white)
      ..setNavigationDelegate(
        NavigationDelegate(
          onProgress: (progress) {
            if (!mounted) return;
            setState(() => _progress = progress);
          },
          onPageStarted: (_) {
            if (!mounted) return;
            setState(() {
              _loading = true;
              _error = null;
            });
          },
          onPageFinished: (_) {
            if (!mounted) return;
            setState(() => _loading = false);
          },
          onWebResourceError: (error) {
            if (!mounted) return;
            // Only surface main-frame failures
            if (error.isForMainFrame ?? true) {
              setState(() {
                _loading = false;
                _error = error.description;
              });
            }
          },
        ),
      )
      ..loadRequest(Uri.parse(kAppUrl));
  }

  Future<void> _reload() async {
    setState(() {
      _error = null;
      _loading = true;
    });
    await _controller.loadRequest(Uri.parse(kAppUrl));
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: Colors.white,
      body: SafeArea(
        child: Stack(
          children: [
            if (_error == null)
              WebViewWidget(controller: _controller)
            else
              _ErrorView(message: _error!, onRetry: _reload),
            if (_loading && _error == null)
              Positioned(
                top: 0,
                left: 0,
                right: 0,
                child: LinearProgressIndicator(
                  value: _progress > 0 && _progress < 100
                      ? _progress / 100
                      : null,
                  minHeight: 2.5,
                  backgroundColor: const Color(0xFFE2E8F0),
                  color: const Color(0xFF16A34A),
                ),
              ),
          ],
        ),
      ),
    );
  }
}

class _ErrorView extends StatelessWidget {
  const _ErrorView({required this.message, required this.onRetry});

  final String message;
  final VoidCallback onRetry;

  @override
  Widget build(BuildContext context) {
    return Center(
      child: Padding(
        padding: const EdgeInsets.all(24),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            const Icon(Icons.wifi_off_rounded, size: 48, color: Color(0xFF94A3B8)),
            const SizedBox(height: 16),
            const Text(
              'Could not load Good Trade',
              style: TextStyle(
                fontSize: 18,
                fontWeight: FontWeight.w700,
                color: Color(0xFF0F172A),
              ),
            ),
            const SizedBox(height: 8),
            Text(
              message,
              textAlign: TextAlign.center,
              style: const TextStyle(fontSize: 13, color: Color(0xFF64748B)),
            ),
            const SizedBox(height: 20),
            FilledButton(
              onPressed: onRetry,
              style: FilledButton.styleFrom(
                backgroundColor: const Color(0xFF16A34A),
              ),
              child: const Text('Try again'),
            ),
          ],
        ),
      ),
    );
  }
}
