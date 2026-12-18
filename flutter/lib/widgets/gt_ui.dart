import 'package:flutter/material.dart';
import 'package:google_fonts/google_fonts.dart';

import '../core/theme.dart';

class GtStatusPill extends StatelessWidget {
  const GtStatusPill(this.status, {super.key});

  final String status;

  @override
  Widget build(BuildContext context) {
    final s = status.toLowerCase().trim();
    Color bg = const Color(0xFFF1F5F9);
    Color fg = GtColors.muted;

    if (s.contains('approv') || s == 'verified' || s == 'success' || s == 'credited') {
      bg = GtColors.accentSoft;
      fg = GtColors.accentDeep;
    } else if (s.contains('pend') || s.contains('process') || s.contains('submit')) {
      bg = const Color(0xFFFEF3C7);
      fg = const Color(0xFFB45309);
    } else if (s.contains('reject') || s.contains('fail') || s.contains('cancel')) {
      bg = GtColors.dangerSoft;
      fg = GtColors.danger;
    } else if (s.contains('open') || s.contains('active') || s.contains('running') || s.contains('execut')) {
      bg = GtColors.infoSoft;
      fg = GtColors.info;
    } else if (s.contains('closed') || s.contains('exit')) {
      bg = const Color(0xFFF1F5F9);
      fg = GtColors.ink;
    }

    final label = status.isEmpty ? '—' : status.toUpperCase();

    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
      decoration: BoxDecoration(color: bg, borderRadius: BorderRadius.circular(999)),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          Container(
            width: 6,
            height: 6,
            decoration: BoxDecoration(color: fg, shape: BoxShape.circle),
          ),
          const SizedBox(width: 6),
          Text(
            label,
            style: GoogleFonts.inter(fontSize: 11, fontWeight: FontWeight.w800, color: fg),
          ),
        ],
      ),
    );
  }
}

class GtPageHero extends StatelessWidget {
  const GtPageHero({
    super.key,
    required this.eyebrow,
    required this.title,
    this.subtitle,
    this.trailing,
    this.child,
    this.safeTop = true,
  });

  final String eyebrow;
  final String title;
  final String? subtitle;
  final Widget? trailing;
  final Widget? child;

  /// When true (default), clears the status-bar / notch so titles aren't crushed.
  /// Set false when already under an AppBar / SafeArea.
  final bool safeTop;

  @override
  Widget build(BuildContext context) {
    final topInset = safeTop ? MediaQuery.paddingOf(context).top : 0.0;

    return Container(
      width: double.infinity,
      padding: EdgeInsets.fromLTRB(16, topInset + 12, 16, 16),
      decoration: const BoxDecoration(
        color: Colors.white,
        border: Border(bottom: BorderSide(color: GtColors.line)),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      eyebrow.toUpperCase(),
                      style: GoogleFonts.inter(
                        fontSize: 11,
                        fontWeight: FontWeight.w700,
                        letterSpacing: 0.55,
                        color: GtColors.muted,
                      ),
                    ),
                    const SizedBox(height: 6),
                    Text(
                      title,
                      style: GoogleFonts.inter(
                        fontSize: 22,
                        fontWeight: FontWeight.w800,
                        letterSpacing: -0.4,
                        height: 1.15,
                        color: GtColors.ink,
                      ),
                    ),
                    if (subtitle != null) ...[
                      const SizedBox(height: 6),
                      Text(
                        subtitle!,
                        style: GoogleFonts.inter(fontSize: 13, color: GtColors.muted, height: 1.4),
                      ),
                    ],
                  ],
                ),
              ),
              if (trailing != null) ...[
                const SizedBox(width: 8),
                trailing!,
              ],
            ],
          ),
          if (child != null) ...[
            const SizedBox(height: 14),
            child!,
          ],
        ],
      ),
    );
  }
}

class GtKpiTile {
  const GtKpiTile({required this.label, required this.value, this.valueColor});
  final String label;
  final String value;
  final Color? valueColor;
}

class GtKpiRow extends StatelessWidget {
  const GtKpiRow({super.key, required this.tiles});
  final List<GtKpiTile> tiles;

  @override
  Widget build(BuildContext context) {
    return Row(
      children: [
        for (var i = 0; i < tiles.length; i++) ...[
          if (i > 0) const SizedBox(width: 8),
          Expanded(
            child: Container(
              padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 10),
              decoration: BoxDecoration(
                color: const Color(0xFFF8FAFC),
                borderRadius: BorderRadius.circular(12),
                border: Border.all(color: GtColors.line),
              ),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    tiles[i].label,
                    style: GoogleFonts.inter(fontSize: 11, fontWeight: FontWeight.w600, color: GtColors.muted),
                  ),
                  const SizedBox(height: 4),
                  Text(
                    tiles[i].value,
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                    style: GoogleFonts.inter(
                      fontSize: 14,
                      fontWeight: FontWeight.w800,
                      color: tiles[i].valueColor ?? GtColors.ink,
                    ),
                  ),
                ],
              ),
            ),
          ),
        ],
      ],
    );
  }
}

class GtAmountChips extends StatelessWidget {
  const GtAmountChips({
    super.key,
    required this.amounts,
    required this.selected,
    required this.onSelected,
  });

  final List<int> amounts;
  final int? selected;
  final ValueChanged<int> onSelected;

  @override
  Widget build(BuildContext context) {
    return Wrap(
      spacing: 8,
      runSpacing: 8,
      children: amounts.map((a) {
        final active = selected == a;
        return ChoiceChip(
          label: Text('₹$a'),
          selected: active,
          onSelected: (_) => onSelected(a),
          selectedColor: GtColors.infoSoft,
          labelStyle: GoogleFonts.inter(
            fontWeight: FontWeight.w700,
            fontSize: 13,
            color: active ? GtColors.info : GtColors.ink,
          ),
          side: BorderSide(color: active ? GtColors.info.withValues(alpha: 0.35) : GtColors.line),
          backgroundColor: Colors.white,
        );
      }).toList(),
    );
  }
}

class GtSectionCard extends StatelessWidget {
  const GtSectionCard({super.key, required this.child, this.padding, this.margin});
  final Widget child;
  final EdgeInsetsGeometry? padding;
  final EdgeInsetsGeometry? margin;

  @override
  Widget build(BuildContext context) {
    return Container(
      width: double.infinity,
      margin: margin,
      padding: padding ?? const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: GtColors.line),
      ),
      child: child,
    );
  }
}

/// High-contrast app field — uses [readOnly] (not disabled) so values stay readable.
class GtField extends StatelessWidget {
  const GtField({
    super.key,
    this.controller,
    this.focusNode,
    required this.label,
    this.readOnly = false,
    this.maxLines = 1,
    this.keyboardType,
    this.textCapitalization = TextCapitalization.none,
    this.textInputAction,
    this.obscureText = false,
    this.prefixIcon,
    this.suffixIcon,
    this.helperText,
    this.onChanged,
    this.validator,
    this.autofillHints,
    this.autofocus = false,
  });

  final TextEditingController? controller;
  final FocusNode? focusNode;
  final String label;
  final bool readOnly;
  final int maxLines;
  final TextInputType? keyboardType;
  final TextCapitalization textCapitalization;
  final TextInputAction? textInputAction;
  final bool obscureText;
  final Widget? prefixIcon;
  final Widget? suffixIcon;
  final String? helperText;
  final ValueChanged<String>? onChanged;
  final String? Function(String?)? validator;
  final Iterable<String>? autofillHints;
  final bool autofocus;

  static TextStyle get valueStyle => GoogleFonts.inter(
        fontSize: 15,
        fontWeight: FontWeight.w600,
        color: GtColors.ink,
        height: 1.3,
      );

  static InputDecoration decoration({
    required String label,
    Widget? prefixIcon,
    Widget? suffixIcon,
    String? helperText,
  }) {
    return InputDecoration(
      labelText: label,
      helperText: helperText,
      helperStyle: GoogleFonts.inter(fontSize: 12, color: GtColors.muted, fontWeight: FontWeight.w500),
      labelStyle: GoogleFonts.inter(fontSize: 13, color: GtColors.muted, fontWeight: FontWeight.w600),
      floatingLabelStyle: GoogleFonts.inter(fontSize: 13, color: GtColors.muted, fontWeight: FontWeight.w700),
      filled: true,
      fillColor: GtColors.bg,
      prefixIcon: prefixIcon,
      suffixIcon: suffixIcon,
      prefixIconColor: GtColors.muted,
      suffixIconColor: GtColors.muted,
      prefixIconConstraints: const BoxConstraints(minWidth: 44, minHeight: 44),
      contentPadding: const EdgeInsets.symmetric(horizontal: 14, vertical: 14),
      border: OutlineInputBorder(borderRadius: BorderRadius.circular(12), borderSide: BorderSide.none),
      enabledBorder: OutlineInputBorder(borderRadius: BorderRadius.circular(12), borderSide: BorderSide.none),
      disabledBorder: OutlineInputBorder(borderRadius: BorderRadius.circular(12), borderSide: BorderSide.none),
      focusedBorder: OutlineInputBorder(
        borderRadius: BorderRadius.circular(12),
        borderSide: const BorderSide(color: GtColors.accentDeep, width: 1.5),
      ),
      errorBorder: OutlineInputBorder(
        borderRadius: BorderRadius.circular(12),
        borderSide: const BorderSide(color: GtColors.danger, width: 1),
      ),
      focusedErrorBorder: OutlineInputBorder(
        borderRadius: BorderRadius.circular(12),
        borderSide: const BorderSide(color: GtColors.danger, width: 1.5),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    return TextFormField(
      controller: controller,
      focusNode: focusNode,
      autofocus: autofocus,
      readOnly: readOnly,
      // Keep enabled so Material doesn't fade value text to ~38% opacity.
      enabled: true,
      showCursor: !readOnly,
      enableInteractiveSelection: true,
      maxLines: obscureText ? 1 : maxLines,
      keyboardType: keyboardType,
      textCapitalization: textCapitalization,
      textInputAction: textInputAction,
      obscureText: obscureText,
      onChanged: onChanged,
      validator: validator,
      autofillHints: autofillHints,
      style: valueStyle,
      cursorColor: GtColors.accentDeep,
      decoration: decoration(
        label: label,
        prefixIcon: prefixIcon,
        suffixIcon: suffixIcon,
        helperText: helperText,
      ),
    );
  }
}
