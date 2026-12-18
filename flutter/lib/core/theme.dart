import 'package:flutter/material.dart';
import 'package:google_fonts/google_fonts.dart';

/// Single light fintech palette — high-contrast ink on white / soft grey.
class GtColors {
  static const bg = Color(0xFFF3F5F8);
  static const card = Color(0xFFFFFFFF);
  static const ink = Color(0xFF0F172A);
  static const muted = Color(0xFF475569);
  static const mutedSoft = Color(0xFF64748B);
  static const line = Color(0xFFE2E8F0);
  static const accent = Color(0xFF00C853);
  static const accentDeep = Color(0xFF008F3A);
  static const accentSoft = Color(0xFFE6F8EE);
  static const navBg = Color(0xFFFFFFFF);
  static const danger = Color(0xFFDC2626);
  static const dangerSoft = Color(0xFFFEE2E2);
  static const warn = Color(0xFFB45309);
  static const warnSoft = Color(0xFFFFF7ED);
  static const info = Color(0xFF1D4ED8);
  static const infoSoft = Color(0xFFEFF3FF);
}

ThemeData buildGtTheme() {
  final base = ThemeData(
    useMaterial3: true,
    brightness: Brightness.light,
    scaffoldBackgroundColor: GtColors.bg,
    colorScheme: const ColorScheme.light(
      primary: GtColors.accentDeep,
      onPrimary: Colors.white,
      secondary: GtColors.info,
      onSecondary: Colors.white,
      surface: GtColors.card,
      onSurface: GtColors.ink,
      onSurfaceVariant: GtColors.muted,
      error: GtColors.danger,
      onError: Colors.white,
      outline: GtColors.line,
    ),
  );

  final text = GoogleFonts.interTextTheme(base.textTheme).apply(
    bodyColor: GtColors.ink,
    displayColor: GtColors.ink,
  );

  return base.copyWith(
    textTheme: text.copyWith(
      bodyLarge: text.bodyLarge?.copyWith(color: GtColors.ink, fontWeight: FontWeight.w500),
      bodyMedium: text.bodyMedium?.copyWith(color: GtColors.ink),
      bodySmall: text.bodySmall?.copyWith(color: GtColors.muted),
      titleLarge: text.titleLarge?.copyWith(color: GtColors.ink, fontWeight: FontWeight.w800),
      titleMedium: text.titleMedium?.copyWith(color: GtColors.ink, fontWeight: FontWeight.w700),
      titleSmall: text.titleSmall?.copyWith(color: GtColors.ink, fontWeight: FontWeight.w700),
      labelLarge: text.labelLarge?.copyWith(color: GtColors.ink, fontWeight: FontWeight.w600),
      labelMedium: text.labelMedium?.copyWith(color: GtColors.muted, fontWeight: FontWeight.w600),
      labelSmall: text.labelSmall?.copyWith(color: GtColors.muted, fontWeight: FontWeight.w600),
    ),
    iconTheme: const IconThemeData(color: GtColors.ink),
    primaryIconTheme: const IconThemeData(color: GtColors.ink),
    dividerColor: GtColors.line,
    dividerTheme: const DividerThemeData(color: GtColors.line, thickness: 1, space: 1),
    listTileTheme: const ListTileThemeData(
      iconColor: GtColors.ink,
      textColor: GtColors.ink,
    ),
    appBarTheme: AppBarTheme(
      backgroundColor: GtColors.card,
      foregroundColor: GtColors.ink,
      surfaceTintColor: Colors.transparent,
      elevation: 0,
      scrolledUnderElevation: 0.5,
      centerTitle: false,
      iconTheme: const IconThemeData(color: GtColors.ink),
      actionsIconTheme: const IconThemeData(color: GtColors.ink),
      titleTextStyle: GoogleFonts.inter(
        fontSize: 18,
        fontWeight: FontWeight.w700,
        color: GtColors.ink,
        letterSpacing: -0.3,
      ),
    ),
    cardTheme: CardThemeData(
      color: GtColors.card,
      elevation: 0,
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(12),
        side: const BorderSide(color: GtColors.line),
      ),
    ),
    chipTheme: ChipThemeData(
      backgroundColor: GtColors.bg,
      selectedColor: GtColors.accentSoft,
      disabledColor: GtColors.bg,
      labelStyle: GoogleFonts.inter(color: GtColors.ink, fontWeight: FontWeight.w600, fontSize: 12.5),
      secondaryLabelStyle: GoogleFonts.inter(color: GtColors.ink, fontWeight: FontWeight.w600),
      side: const BorderSide(color: GtColors.line),
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(999)),
    ),
    disabledColor: GtColors.muted,
    inputDecorationTheme: InputDecorationTheme(
      filled: true,
      fillColor: GtColors.bg,
      hintStyle: GoogleFonts.inter(color: GtColors.mutedSoft, fontWeight: FontWeight.w500),
      labelStyle: GoogleFonts.inter(color: GtColors.muted, fontWeight: FontWeight.w600, fontSize: 13),
      floatingLabelStyle: GoogleFonts.inter(color: GtColors.muted, fontWeight: FontWeight.w700, fontSize: 13),
      helperStyle: GoogleFonts.inter(color: GtColors.muted, fontWeight: FontWeight.w500, fontSize: 12),
      prefixIconColor: GtColors.muted,
      suffixIconColor: GtColors.muted,
      contentPadding: const EdgeInsets.symmetric(horizontal: 14, vertical: 14),
      border: OutlineInputBorder(
        borderRadius: BorderRadius.circular(12),
        borderSide: BorderSide.none,
      ),
      enabledBorder: OutlineInputBorder(
        borderRadius: BorderRadius.circular(12),
        borderSide: BorderSide.none,
      ),
      disabledBorder: OutlineInputBorder(
        borderRadius: BorderRadius.circular(12),
        borderSide: BorderSide.none,
      ),
      focusedBorder: OutlineInputBorder(
        borderRadius: BorderRadius.circular(12),
        borderSide: const BorderSide(color: GtColors.accentDeep, width: 1.5),
      ),
    ),
    elevatedButtonTheme: ElevatedButtonThemeData(
      style: ElevatedButton.styleFrom(
        backgroundColor: GtColors.accentDeep,
        foregroundColor: Colors.white,
        disabledBackgroundColor: const Color(0xFFCBD5E1),
        disabledForegroundColor: Colors.white,
        elevation: 0,
        minimumSize: const Size.fromHeight(48),
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
        textStyle: GoogleFonts.inter(fontWeight: FontWeight.w700, fontSize: 15),
      ),
    ),
    textButtonTheme: TextButtonThemeData(
      style: TextButton.styleFrom(
        foregroundColor: GtColors.accentDeep,
        textStyle: GoogleFonts.inter(fontWeight: FontWeight.w700),
      ),
    ),
  );
}
