import 'package:flutter/material.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:intl/intl.dart';
import 'package:provider/provider.dart';

import '../../core/theme.dart';
import '../../providers/auth_provider.dart';
import '../shell/main_shell.dart';
import '../trade/trade_sheet.dart';

class DashboardScreen extends StatefulWidget {
  const DashboardScreen({super.key});

  @override
  State<DashboardScreen> createState() => _DashboardScreenState();
}

class _DashboardScreenState extends State<DashboardScreen> {
  bool _loading = true;
  String? _error;
  List<Map<String, dynamic>> _ticks = [];
  List<Map<String, dynamic>> _indices = [];
  int _tab = 0;
  String _query = '';
  final _search = TextEditingController();
  final _tabs = const ['All', 'Indices', 'Stocks', 'Futures', 'Options'];

  /// Same order as web UserDashboard + Angel One / Groww strip.
  static const _indexKeys = [
    'NIFTY 50',
    'NIFTY BANK',
    'SENSEX',
    'FINNIFTY',
    'NIFTY FINANCIAL SERVICES',
    'INDIA VIX',
  ];

  final _priceFmt = NumberFormat('#,##0.00', 'en_IN');

  static const _pastel = [
    Color(0xFFE8F1FF),
    Color(0xFFFFF0E6),
    Color(0xFFE8F8EF),
    Color(0xFFF3E8FF),
    Color(0xFFFFEBEE),
    Color(0xFFE0F7FA),
  ];
  static const _pastelInk = [
    Color(0xFF3F5BD9),
    Color(0xFFE67E22),
    Color(0xFF00A844),
    Color(0xFF7C3AED),
    Color(0xFFE11D48),
    Color(0xFF0891B2),
  ];

  @override
  void initState() {
    super.initState();
    _load();
  }

  @override
  void dispose() {
    _search.dispose();
    super.dispose();
  }

  Future<void> _load() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    final auth = context.read<AuthProvider>();
    try {
      await auth.refreshBalance();
      try {
        final live = await auth.api.get('truedata/live-data');
        final bySym = <String, Map<String, dynamic>>{};
        if (live is Map) {
          final data = live['data'] ?? live;
          if (data is List) {
            for (final row in data) {
              if (row is Map) {
                final m = Map<String, dynamic>.from(row);
                final s = (m['symbol'] ?? m['name'] ?? '').toString().toUpperCase();
                if (s.isNotEmpty) bySym[s] = m;
              }
            }
          } else if (data is Map) {
            data.forEach((k, v) {
              if (v is Map) {
                final m = {'symbol': k.toString(), ...Map<String, dynamic>.from(v)};
                bySym[k.toString().toUpperCase()] = m;
              }
            });
          }
        }

        // Prefer exact index names; fall back aliases (BANKNIFTY, NIFTY, …)
        final indices = <Map<String, dynamic>>[];
        final seen = <String>{};
        for (final key in _indexKeys) {
          final hit = bySym[key] ??
              bySym[_aliasKey(key)] ??
              _fuzzyIndex(bySym, key);
          if (hit == null) continue;
          final sym = (hit['symbol'] ?? key).toString().toUpperCase();
          if (seen.contains(sym)) continue;
          seen.add(sym);
          indices.add(hit);
        }
        // Cap strip like brokers: Nifty, Bank, Sensex, Finnifty, VIX
        _indices = indices.take(5).toList();

        // Watchlist: skip major indices already on strip; prefer liquid names
        final skip = {
          'NIFTY 50',
          'NIFTY BANK',
          'SENSEX',
          'FINNIFTY',
          'INDIA VIX',
          'NIFTY FINANCIAL SERVICES',
          'NIFTY FIN SERVICE',
          'BANKNIFTY',
          'NIFTY',
        };
        final stocks = <Map<String, dynamic>>[];
        for (final e in bySym.entries) {
          if (skip.contains(e.key)) continue;
          // skip long sector index names cluttering All tab
          if (e.key.startsWith('NIFTY ') && e.key != 'NIFTY IT') continue;
          stocks.add(e.value);
          if (stocks.length >= 40) break;
        }
        _ticks = stocks;
      } catch (_) {}
    } catch (e) {
      _error = e.toString();
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  String? _aliasKey(String key) {
    switch (key) {
      case 'NIFTY 50':
        return 'NIFTY';
      case 'NIFTY BANK':
        return 'BANKNIFTY';
      case 'NIFTY FINANCIAL SERVICES':
        return 'FINNIFTY';
      default:
        return null;
    }
  }

  Map<String, dynamic>? _fuzzyIndex(
    Map<String, Map<String, dynamic>> bySym,
    String key,
  ) {
    if (key == 'NIFTY FINANCIAL SERVICES') {
      return bySym['NIFTY FIN SERVICE'] ?? bySym['FINNIFTY'];
    }
    return null;
  }

  String _sym(Map<String, dynamic> t) =>
      (t['symbol'] ?? t['name'] ?? '—').toString();

  /// Angel One / Groww short labels
  String _shortIndex(String symbol) {
    final u = symbol.toUpperCase().trim();
    if (u == 'NIFTY 50' || u == 'NIFTY') return 'NIFTY';
    if (u == 'NIFTY BANK' || u == 'BANKNIFTY') return 'BANKNIFTY';
    if (u == 'SENSEX') return 'SENSEX';
    if (u == 'FINNIFTY' || u.contains('FINANCIAL SERVICES')) return 'FINNIFTY';
    if (u == 'INDIA VIX') return 'INDIA VIX';
    return u;
  }

  num? _ltp(Map<String, dynamic> t) {
    final v = t['ltp'] ?? t['last_price'] ?? t['LTP'];
    return num.tryParse('$v');
  }

  ({num change, num? pct, bool up}) _move(Map<String, dynamic> t) {
    final pct = num.tryParse(
      '${t['change_percent'] ?? t['percent_change'] ?? t['pChange'] ?? ''}',
    );
    final chg = num.tryParse('${t['change'] ?? t['net_change'] ?? 0}') ?? 0;
    final up = (pct ?? chg) >= 0;
    return (change: chg, pct: pct, up: up);
  }

  bool _isIndex(String s) {
    final u = s.toUpperCase();
    return u.contains('NIFTY') ||
        u.contains('SENSEX') ||
        u.contains('BANKNIFTY') ||
        u.contains('FINNIFTY') ||
        u == 'INDIA VIX' ||
        u == 'BANKEX';
  }

  List<Map<String, dynamic>> get _filtered {
    List<Map<String, dynamic>> base;
    if (_tab == 1) {
      base = _indices;
    } else if (_tab == 2) {
      base = _ticks.where((t) {
        final s = _sym(t).toUpperCase();
        return !_isIndex(s) && !s.contains('FUT') && !s.contains('CE') && !s.contains('PE');
      }).toList();
    } else if (_tab == 3) {
      base = _ticks.where((t) => _sym(t).toUpperCase().contains('FUT')).toList();
    } else if (_tab == 4) {
      base = _ticks.where((t) {
        final s = _sym(t).toUpperCase();
        return s.contains('CE') || s.contains('PE');
      }).toList();
    } else {
      base = _ticks;
    }
    final q = _query.trim().toUpperCase();
    if (q.isEmpty) return base;
    return base.where((t) => _sym(t).toUpperCase().contains(q)).toList();
  }

  @override
  Widget build(BuildContext context) {
    final list = _filtered;

    return RefreshIndicator(
      onRefresh: _load,
      color: GtColors.accentDeep,
      backgroundColor: Colors.white,
      child: CustomScrollView(
        physics: const AlwaysScrollableScrollPhysics(),
        slivers: [
          // —— Header: Watchlist + actions ——
          SliverToBoxAdapter(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                SizedBox(height: MediaQuery.paddingOf(context).top + 4),
                // —— Indices strip (NIFTY / BANKNIFTY / SENSEX) ——
                if (_indices.isNotEmpty)
                  SizedBox(
                    height: 86,
                    child: ListView.separated(
                      padding: const EdgeInsets.fromLTRB(16, 6, 16, 4),
                      scrollDirection: Axis.horizontal,
                      itemCount: _indices.length,
                      separatorBuilder: (_, _) => const SizedBox(width: 10),
                      itemBuilder: (context, i) {
                        final t = _indices[i];
                        final move = _move(t);
                        return _IndexPill(
                          name: _shortIndex(_sym(t)),
                          ltp: _ltp(t),
                          pct: move.pct ?? move.change,
                          up: move.up,
                          format: _priceFmt,
                          onTap: () => openTradeSheet(context, t),
                        );
                      },
                    ),
                  ),

                // —— Search row (web mobile home) ——
                Padding(
                  padding: const EdgeInsets.fromLTRB(16, 8, 16, 0),
                  child: Row(
                    children: [
                      Container(
                        width: 40,
                        height: 40,
                        alignment: Alignment.center,
                        decoration: BoxDecoration(
                          borderRadius: BorderRadius.circular(10),
                          gradient: const LinearGradient(
                            colors: [Color(0xFF2563EB), Color(0xFF0D9488)],
                          ),
                        ),
                        child: Text(
                          'GT',
                          style: GoogleFonts.inter(
                            color: Colors.white,
                            fontWeight: FontWeight.w800,
                            fontSize: 12,
                          ),
                        ),
                      ),
                      const SizedBox(width: 8),
                      Expanded(
                        child: TextField(
                          controller: _search,
                          onChanged: (v) => setState(() => _query = v),
                          decoration: InputDecoration(
                            hintText: 'Search for a scrip',
                            prefixIcon: const Icon(Icons.search_rounded, size: 20),
                            isDense: true,
                            contentPadding: const EdgeInsets.symmetric(vertical: 10),
                            filled: true,
                            fillColor: const Color(0xFFF1F5F9),
                            border: OutlineInputBorder(
                              borderRadius: BorderRadius.circular(12),
                              borderSide: BorderSide.none,
                            ),
                          ),
                        ),
                      ),
                      const SizedBox(width: 8),
                      Material(
                        color: GtColors.info,
                        borderRadius: BorderRadius.circular(10),
                        child: InkWell(
                          onTap: () => MainShell.goTo(context, 2),
                          borderRadius: BorderRadius.circular(10),
                          child: const SizedBox(
                            width: 40,
                            height: 40,
                            child: Icon(Icons.account_balance_wallet_rounded, color: Colors.white, size: 20),
                          ),
                        ),
                      ),
                    ],
                  ),
                ),
                Padding(
                  padding: const EdgeInsets.fromLTRB(16, 10, 16, 0),
                  child: Material(
                    color: const Color(0xFFEFF6FF),
                    borderRadius: BorderRadius.circular(12),
                    child: InkWell(
                      onTap: () => MainShell.goTo(context, 2),
                      borderRadius: BorderRadius.circular(12),
                      child: Padding(
                        padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 11),
                        child: Row(
                          children: [
                            Expanded(
                              child: Text(
                                'Add funds via UPI — trade on Good Trade',
                                style: GoogleFonts.inter(
                                  fontSize: 12.5,
                                  fontWeight: FontWeight.w600,
                                  color: GtColors.info,
                                ),
                              ),
                            ),
                            const Icon(Icons.chevron_right_rounded, color: GtColors.info, size: 18),
                          ],
                        ),
                      ),
                    ),
                  ),
                ),

                // —— Category chips ——
                const SizedBox(height: 12),
                SizedBox(
                  height: 38,
                  child: ListView.separated(
                    padding: const EdgeInsets.symmetric(horizontal: 16),
                    scrollDirection: Axis.horizontal,
                    itemCount: _tabs.length,
                    separatorBuilder: (_, _) => const SizedBox(width: 8),
                    itemBuilder: (context, i) {
                      final active = _tab == i;
                      return GestureDetector(
                        onTap: () => setState(() => _tab = i),
                        child: AnimatedContainer(
                          duration: const Duration(milliseconds: 160),
                          padding: const EdgeInsets.symmetric(horizontal: 16),
                          alignment: Alignment.center,
                          decoration: BoxDecoration(
                            color: active ? GtColors.ink : const Color(0xFFF1F5F9),
                            borderRadius: BorderRadius.circular(20),
                          ),
                          child: Text(
                            _tabs[i],
                            style: GoogleFonts.inter(
                              fontSize: 13,
                              fontWeight: FontWeight.w600,
                              color: active ? Colors.white : GtColors.muted,
                            ),
                          ),
                        ),
                      );
                    },
                  ),
                ),

                if (_error != null)
                  Padding(
                    padding: const EdgeInsets.fromLTRB(16, 12, 16, 0),
                    child: Text(
                      _error!,
                      style: GoogleFonts.inter(color: GtColors.danger, fontSize: 13),
                    ),
                  ),

                // —— Section title ——
                Padding(
                  padding: const EdgeInsets.fromLTRB(16, 20, 16, 6),
                  child: Row(
                    children: [
                      Text(
                        _tabs[_tab],
                        style: GoogleFonts.inter(
                          fontSize: 15,
                          fontWeight: FontWeight.w700,
                          color: GtColors.ink,
                        ),
                      ),
                      const Spacer(),
                      Text(
                        'See more',
                        style: GoogleFonts.inter(
                          fontSize: 12.5,
                          fontWeight: FontWeight.w500,
                          color: GtColors.muted,
                        ),
                      ),
                      const Icon(Icons.chevron_right_rounded, size: 16, color: GtColors.muted),
                    ],
                  ),
                ),
              ],
            ),
          ),

          if (_loading && _ticks.isEmpty && _indices.isEmpty)
            const SliverFillRemaining(
              hasScrollBody: false,
              child: Center(child: CircularProgressIndicator(strokeWidth: 2.4)),
            )
          else if (list.isEmpty)
            const _EmptySliver()
          else
            SliverPadding(
              padding: const EdgeInsets.fromLTRB(0, 0, 0, 28),
              sliver: SliverList.separated(
                itemCount: list.length,
                separatorBuilder: (_, _) => const Divider(
                  height: 1,
                  thickness: 1,
                  indent: 72,
                  color: Color(0xFFF1F5F9),
                ),
                itemBuilder: (context, i) {
                  final t = list[i];
                  final move = _move(t);
                  final color = _pastelInk[i % _pastelInk.length];
                  final bg = _pastel[i % _pastel.length];
                  return _WatchRow(
                    symbol: _sym(t),
                    price: _ltp(t),
                    up: move.up,
                    pct: move.pct,
                    change: move.change,
                    format: _priceFmt,
                    avatarBg: bg,
                    avatarInk: color,
                    onTap: () => openTradeSheet(context, t),
                  );
                },
              ),
            ),
        ],
      ),
    );
  }
}

class _EmptySliver extends StatelessWidget {
  const _EmptySliver();

  @override
  Widget build(BuildContext context) {
    return SliverFillRemaining(
      hasScrollBody: false,
      child: Padding(
        padding: const EdgeInsets.all(32),
        child: Column(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            Icon(Icons.show_chart_rounded, size: 40, color: Colors.grey.shade300),
            const SizedBox(height: 12),
            Text(
              'No scripts in this list',
              style: GoogleFonts.inter(fontWeight: FontWeight.w600, color: GtColors.ink),
            ),
            const SizedBox(height: 4),
            Text(
              'Pull down to refresh',
              style: GoogleFonts.inter(fontSize: 13, color: GtColors.muted),
            ),
          ],
        ),
      ),
    );
  }
}

class _IndexPill extends StatelessWidget {
  const _IndexPill({
    required this.name,
    required this.ltp,
    required this.pct,
    required this.up,
    required this.format,
    this.onTap,
  });

  final String name;
  final num? ltp;
  final num pct;
  final bool up;
  final NumberFormat format;
  final VoidCallback? onTap;

  @override
  Widget build(BuildContext context) {
    const green = Color(0xFF28C76F);
    const red = Color(0xFFEA5455);
    final move = up ? green : red;

    return Material(
      color: Colors.transparent,
      child: InkWell(
        onTap: onTap,
        borderRadius: BorderRadius.circular(12),
        child: Ink(
          width: 118,
          padding: const EdgeInsets.fromLTRB(10, 8, 10, 8),
          decoration: BoxDecoration(
            gradient: LinearGradient(
              begin: Alignment.topCenter,
              end: Alignment.bottomCenter,
              colors: up
                  ? const [Colors.white, Color(0xFFECFDF5)]
                  : const [Colors.white, Color(0xFFFEF2F2)],
            ),
            borderRadius: BorderRadius.circular(12),
            border: Border.all(
              color: up ? const Color(0xFFA7F3D0) : const Color(0xFFFECACA),
            ),
          ),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(
                name,
                maxLines: 1,
                overflow: TextOverflow.ellipsis,
                style: GoogleFonts.inter(
                  fontSize: 10.5,
                  fontWeight: FontWeight.w700,
                  color: GtColors.muted,
                  letterSpacing: 0.2,
                ),
              ),
              const SizedBox(height: 2),
              Text(
                ltp == null ? '—' : format.format(ltp),
                style: GoogleFonts.inter(
                  fontSize: 14,
                  fontWeight: FontWeight.w800,
                  color: GtColors.ink,
                  height: 1.15,
                ),
              ),
              const SizedBox(height: 4),
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 1),
                decoration: BoxDecoration(
                  color: up ? const Color(0xFFD1FAE5) : const Color(0xFFFEE2E2),
                  borderRadius: BorderRadius.circular(999),
                ),
                child: Text(
                  '${up ? '+' : ''}${pct.toStringAsFixed(2)}%',
                  style: GoogleFonts.inter(
                    fontSize: 11,
                    fontWeight: FontWeight.w700,
                    color: move,
                  ),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

class _WatchRow extends StatelessWidget {
  const _WatchRow({
    required this.symbol,
    required this.price,
    required this.up,
    required this.pct,
    required this.change,
    required this.format,
    required this.avatarBg,
    required this.avatarInk,
    this.onTap,
  });

  final String symbol;
  final num? price;
  final bool up;
  final num? pct;
  final num change;
  final NumberFormat format;
  final Color avatarBg;
  final Color avatarInk;
  final VoidCallback? onTap;

  @override
  Widget build(BuildContext context) {
    final moveColor = up ? const Color(0xFF28C76F) : const Color(0xFFEA5455);
    final initials = symbol.length >= 2 ? symbol.substring(0, 2).toUpperCase() : symbol;
    final pctLabel = pct != null
        ? '${up ? '+' : ''}${pct!.toStringAsFixed(2)}%'
        : '${up ? '+' : ''}${change.toStringAsFixed(2)}';

    return InkWell(
      onTap: onTap,
      child: Padding(
        padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
        child: Row(
          children: [
            Container(
              width: 44,
              height: 44,
              decoration: BoxDecoration(
                color: avatarBg,
                shape: BoxShape.circle,
              ),
              alignment: Alignment.center,
              child: Text(
                initials,
                style: GoogleFonts.inter(
                  fontSize: 13,
                  fontWeight: FontWeight.w800,
                  color: avatarInk,
                ),
              ),
            ),
            const SizedBox(width: 12),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    symbol,
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                    style: GoogleFonts.inter(
                      fontSize: 15,
                      fontWeight: FontWeight.w600,
                      color: GtColors.ink,
                    ),
                  ),
                  const SizedBox(height: 2),
                  Text(
                    'NSE',
                    style: GoogleFonts.inter(
                      fontSize: 12,
                      fontWeight: FontWeight.w500,
                      color: GtColors.muted,
                    ),
                  ),
                ],
              ),
            ),
            Column(
              crossAxisAlignment: CrossAxisAlignment.end,
              children: [
                Text(
                  price == null ? '—' : format.format(price),
                  style: GoogleFonts.inter(
                    fontSize: 15,
                    fontWeight: FontWeight.w700,
                    color: GtColors.ink,
                  ),
                ),
                const SizedBox(height: 3),
                Text(
                  pctLabel,
                  style: GoogleFonts.inter(
                    fontSize: 12.5,
                    fontWeight: FontWeight.w600,
                    color: moveColor,
                  ),
                ),
              ],
            ),
          ],
        ),
      ),
    );
  }
}
