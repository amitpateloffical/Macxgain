import 'package:flutter/material.dart';

import '../core/config.dart';

/// Shared PNG brand mark (`assets/logo.png`).
class BrandLogo extends StatelessWidget {
  const BrandLogo({
    super.key,
    this.size = 88,
    this.padding = 14,
    this.radius = 24,
    this.elevated = true,
    this.flat = false,
  });

  final double size;
  final double padding;
  final double radius;
  final bool elevated;

  /// Transparent PNG only — no white tile (Groww / Angel One style).
  final bool flat;

  @override
  Widget build(BuildContext context) {
    final image = Image.asset(
      AppConfig.logoAsset,
      fit: BoxFit.contain,
      filterQuality: FilterQuality.high,
      gaplessPlayback: true,
      errorBuilder: (context, error, stackTrace) => const Icon(
        Icons.trending_up_rounded,
        color: Color(0xFF16A34A),
        size: 36,
      ),
    );

    if (flat) {
      return SizedBox(width: size, height: size, child: image);
    }

    return Container(
      width: size,
      height: size,
      padding: EdgeInsets.all(padding),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(radius),
        border: Border.all(color: const Color(0xFFE8EEF5)),
        boxShadow: elevated
            ? [
                BoxShadow(
                  color: const Color(0xFF16A34A).withValues(alpha: 0.14),
                  blurRadius: 28,
                  offset: const Offset(0, 12),
                ),
                BoxShadow(
                  color: Colors.black.withValues(alpha: 0.05),
                  blurRadius: 16,
                  offset: const Offset(0, 6),
                ),
              ]
            : null,
      ),
      child: image,
    );
  }
}
