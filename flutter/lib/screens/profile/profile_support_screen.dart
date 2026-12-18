import 'package:flutter/material.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:provider/provider.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../core/api_client.dart';
import '../../core/theme.dart';
import '../../providers/auth_provider.dart';
import '../../widgets/gt_ui.dart';
import 'profile_widgets.dart';

class ProfileSupportScreen extends StatefulWidget {
  const ProfileSupportScreen({super.key});

  @override
  State<ProfileSupportScreen> createState() => _ProfileSupportScreenState();
}

class _ProfileSupportScreenState extends State<ProfileSupportScreen> {
  bool _loading = true;
  String? _error;
  List<String> _emails = [];
  List<String> _phones = [];
  List<String> _whatsapp = [];

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final raw = await context.read<AuthProvider>().api.get('/support-contacts');
      final data = raw is Map ? (raw['data'] ?? {}) : {};
      if (data is Map) {
        _emails = _asStrings(data['emails']);
        _phones = _asStrings(data['phones']);
        _whatsapp = _asStrings(data['whatsapp']);
      }
    } on ApiException catch (e) {
      _error = e.message;
    } catch (e) {
      _error = e.toString();
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  List<String> _asStrings(dynamic v) {
    if (v is! List) return [];
    return v.map((e) => e.toString()).where((e) => e.trim().isNotEmpty).toList();
  }

  Future<void> _open(Uri uri) async {
    if (!await launchUrl(uri, mode: LaunchMode.externalApplication) && mounted) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Could not open link')),
      );
    }
  }

  @override
  Widget build(BuildContext context) {
    final empty = _emails.isEmpty && _phones.isEmpty && _whatsapp.isEmpty;

    return ProfileSubScaffold(
      title: 'Support',
      child: _loading
          ? const Center(child: CircularProgressIndicator())
          : ListView(
              padding: const EdgeInsets.fromLTRB(16, 12, 16, 28),
              children: [
                const GtPageHero(
                  eyebrow: 'HELP DESK',
                  title: 'Support',
                  subtitle: 'Reach us by email, phone, or WhatsApp.',
                  safeTop: false,
                ),
                const SizedBox(height: 14),
                if (_error != null)
                  Padding(
                    padding: const EdgeInsets.only(bottom: 10),
                    child: Text(_error!, style: const TextStyle(color: GtColors.danger)),
                  ),
                if (empty && _error == null)
                  GtSectionCard(
                    child: Text(
                      'Support contacts will appear here once configured.',
                      style: GoogleFonts.inter(color: GtColors.muted),
                    ),
                  ),
                if (_emails.isNotEmpty) ...[
                  const ProfileGroupLabel('EMAIL'),
                  ProfileMenuCard(
                    children: [
                      for (final e in _emails)
                        ProfileMenuItem(
                          icon: Icons.mail_outline_rounded,
                          iconBg: GtColors.infoSoft,
                          iconColor: GtColors.info,
                          title: e,
                          subtitle: 'Tap to email support',
                          onTap: () => _open(Uri(scheme: 'mailto', path: e)),
                        ),
                    ],
                  ),
                ],
                if (_phones.isNotEmpty) ...[
                  const ProfileGroupLabel('CALL'),
                  ProfileMenuCard(
                    children: [
                      for (final p in _phones)
                        ProfileMenuItem(
                          icon: Icons.phone_outlined,
                          iconBg: GtColors.accentSoft,
                          iconColor: GtColors.accentDeep,
                          title: p,
                          subtitle: 'Tap to call helpdesk',
                          onTap: () => _open(Uri(scheme: 'tel', path: p.replaceAll(RegExp(r'[^\d+]'), ''))),
                        ),
                    ],
                  ),
                ],
                if (_whatsapp.isNotEmpty) ...[
                  const ProfileGroupLabel('WHATSAPP'),
                  ProfileMenuCard(
                    children: [
                      for (final w in _whatsapp)
                        ProfileMenuItem(
                          icon: Icons.chat_bubble_outline_rounded,
                          iconBg: const Color(0xFFD1FAE5),
                          iconColor: const Color(0xFF059669),
                          title: w,
                          subtitle: 'Chat on WhatsApp',
                          onTap: () {
                            final digits = w.replaceAll(RegExp(r'\D'), '');
                            _open(Uri.parse('https://wa.me/$digits'));
                          },
                        ),
                    ],
                  ),
                ],
              ],
            ),
    );
  }
}
