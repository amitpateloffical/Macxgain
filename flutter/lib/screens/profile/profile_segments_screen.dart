import 'package:flutter/material.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:provider/provider.dart';

import '../../core/api_client.dart';
import '../../core/theme.dart';
import '../../providers/auth_provider.dart';
import '../../widgets/gt_ui.dart';
import 'profile_widgets.dart';

class ProfileSegmentsScreen extends StatefulWidget {
  const ProfileSegmentsScreen({super.key});

  @override
  State<ProfileSegmentsScreen> createState() => _ProfileSegmentsScreenState();
}

class _ProfileSegmentsScreenState extends State<ProfileSegmentsScreen> {
  bool _loading = true;
  String? _error;
  String? _requesting;
  final Map<String, Map<String, dynamic>> _map = {};

  static const _defs = [
    (
      'EQUITY',
      'NSE / BSE Equity',
      'Cash delivery & intraday stocks',
      Icons.show_chart_rounded,
      Color(0xFFEEF1FF),
      GtColors.info,
    ),
    (
      'FNO',
      'F&O (Futures & Options)',
      'NIFTY, BANKNIFTY & stock options',
      Icons.bolt_rounded,
      Color(0xFFEEF2FF),
      Color(0xFF4F46E5),
    ),
    (
      'COMMODITY',
      'Commodity (MCX)',
      'Gold, Silver, Crude Oil & Natural Gas',
      Icons.monetization_on_outlined,
      Color(0xFFFFF7ED),
      GtColors.warn,
    ),
    (
      'CURRENCY',
      'Currency (CDS)',
      'USDINR, EURINR & GBPINR pairs',
      Icons.public_rounded,
      GtColors.accentSoft,
      GtColors.accentDeep,
    ),
  ];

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
      final raw = await context.read<AuthProvider>().api.get('/segment-requests/my');
      _map.clear();
      final list = raw is Map ? raw['data'] : raw;
      if (list is List) {
        for (final r in list) {
          if (r is Map) {
            final seg = '${r['segment']}'.toUpperCase();
            _map[seg] = Map<String, dynamic>.from(r);
          }
        }
      }
    } on ApiException catch (e) {
      _error = e.message;
    } catch (e) {
      _error = e.toString();
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  Future<void> _request(String key, String title) async {
    final ok = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: Text('Activate $title?'),
        content: Text('Request activation for $title?'),
        actions: [
          TextButton(onPressed: () => Navigator.pop(ctx, false), child: const Text('Cancel')),
          TextButton(onPressed: () => Navigator.pop(ctx, true), child: const Text('Yes, Activate')),
        ],
      ),
    );
    if (ok != true) return;
    if (!mounted) return;

    final api = context.read<AuthProvider>().api;
    setState(() => _requesting = key);
    try {
      await api.post('/segment-requests', body: {'segment': key});
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text('$title request submitted')),
      );
      await _load();
    } on ApiException catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(e.message)));
    } finally {
      if (mounted) setState(() => _requesting = null);
    }
  }

  @override
  Widget build(BuildContext context) {
    return ProfileSubScaffold(
      title: 'Trading Segments',
      child: _loading
          ? const Center(child: CircularProgressIndicator())
          : ListView(
              padding: const EdgeInsets.fromLTRB(16, 12, 16, 28),
              children: [
                GtSectionCard(
                  child: Row(
                    children: [
                      Container(
                        width: 40,
                        height: 40,
                        decoration: BoxDecoration(
                          color: GtColors.infoSoft,
                          borderRadius: BorderRadius.circular(11),
                        ),
                        child: const Icon(Icons.layers_outlined, color: GtColors.info),
                      ),
                      const SizedBox(width: 12),
                      Expanded(
                        child: Text(
                          'Request activation for the segments you want to trade. Once approved, trading is enabled.',
                          style: GoogleFonts.inter(fontSize: 13, color: GtColors.ink, height: 1.4),
                        ),
                      ),
                    ],
                  ),
                ),
                if (_error != null) ...[
                  const SizedBox(height: 10),
                  Text(_error!, style: const TextStyle(color: GtColors.danger)),
                ],
                const SizedBox(height: 12),
                for (final d in _defs) ...[
                  _SegCard(
                    title: d.$2,
                    desc: d.$3,
                    icon: d.$4,
                    iconBg: d.$5,
                    iconColor: d.$6,
                    status: '${_map[d.$1]?['status'] ?? 'inactive'}'.toLowerCase(),
                    rejectReason: _map[d.$1]?['reject_reason']?.toString(),
                    busy: _requesting == d.$1,
                    onActivate: () => _request(d.$1, d.$2),
                  ),
                  const SizedBox(height: 10),
                ],
              ],
            ),
    );
  }
}

class _SegCard extends StatelessWidget {
  const _SegCard({
    required this.title,
    required this.desc,
    required this.icon,
    required this.iconBg,
    required this.iconColor,
    required this.status,
    required this.rejectReason,
    required this.busy,
    required this.onActivate,
  });

  final String title;
  final String desc;
  final IconData icon;
  final Color iconBg;
  final Color iconColor;
  final String status;
  final String? rejectReason;
  final bool busy;
  final VoidCallback onActivate;

  @override
  Widget build(BuildContext context) {
    final approved = status == 'approved' || status == 'active';
    final pending = status == 'pending';
    final rejected = status == 'rejected';

    return Container(
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: GtColors.line),
      ),
      child: Row(
        children: [
          Container(
            width: 42,
            height: 42,
            decoration: BoxDecoration(color: iconBg, borderRadius: BorderRadius.circular(12)),
            child: Icon(icon, color: iconColor, size: 20),
          ),
          const SizedBox(width: 12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(title, style: GoogleFonts.inter(fontWeight: FontWeight.w800, fontSize: 14)),
                const SizedBox(height: 2),
                Text(desc, style: GoogleFonts.inter(fontSize: 11.5, color: GtColors.muted)),
                if (rejected && (rejectReason?.isNotEmpty ?? false))
                  Padding(
                    padding: const EdgeInsets.only(top: 4),
                    child: Text(rejectReason!, style: const TextStyle(color: GtColors.danger, fontSize: 11)),
                  ),
              ],
            ),
          ),
          if (approved)
            _pill('ACTIVE', GtColors.accentSoft, GtColors.accentDeep)
          else if (pending)
            _pill('PENDING', const Color(0xFFFEF3C7), const Color(0xFFB45309))
          else
            TextButton(
              onPressed: busy ? null : onActivate,
              child: Text(
                busy ? '…' : (rejected ? 'Re-apply' : 'Activate'),
                style: GoogleFonts.inter(fontWeight: FontWeight.w700, color: GtColors.info),
              ),
            ),
        ],
      ),
    );
  }

  Widget _pill(String t, Color bg, Color fg) => Container(
        padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
        decoration: BoxDecoration(color: bg, borderRadius: BorderRadius.circular(999)),
        child: Text(t, style: GoogleFonts.inter(fontSize: 11, fontWeight: FontWeight.w800, color: fg)),
      );
}
