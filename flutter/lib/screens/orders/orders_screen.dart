import 'package:flutter/material.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:intl/intl.dart';
import 'package:provider/provider.dart';

import '../../core/api_client.dart';
import '../../core/theme.dart';
import '../../providers/auth_provider.dart';
import '../../widgets/gt_ui.dart';

class OrdersScreen extends StatefulWidget {
  const OrdersScreen({super.key});

  @override
  State<OrdersScreen> createState() => _OrdersScreenState();
}

class _OrdersScreenState extends State<OrdersScreen> {
  bool _loading = true;
  String? _error;
  List<Map<String, dynamic>> _orders = [];
  String _tab = 'open';
  final _inr = NumberFormat.currency(locale: 'en_IN', symbol: '₹', decimalDigits: 2);
  final _num = NumberFormat('#,##0.00', 'en_IN');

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
    final auth = context.read<AuthProvider>();
    final uid = auth.user?.id;
    if (uid == null) {
      setState(() {
        _loading = false;
        _error = 'Not logged in';
      });
      return;
    }
    try {
      final data = await auth.api.get('ai-trading/user-orders/$uid');
      final list = <Map<String, dynamic>>[];
      if (data is List) {
        for (final row in data) {
          if (row is Map) list.add(Map<String, dynamic>.from(row));
        }
      } else if (data is Map) {
        final rows = data['data'] ?? data['orders'] ?? data['user_orders'];
        if (rows is List) {
          for (final row in rows) {
            if (row is Map) list.add(Map<String, dynamic>.from(row));
          }
        }
      }
      _orders = list;
    } on ApiException catch (e) {
      _error = e.message;
    } catch (e) {
      _error = e.toString();
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  String _symbol(Map<String, dynamic> o) =>
      (o['symbol'] ?? o['stock_symbol'] ?? o['instrument'] ?? 'Order').toString();

  String _side(Map<String, dynamic> o) =>
      (o['action'] ?? o['type'] ?? o['side'] ?? 'BUY').toString().toUpperCase();

  String _status(Map<String, dynamic> o) =>
      (o['status'] ?? o['order_status'] ?? '—').toString().toUpperCase();

  String? _optionType(Map<String, dynamic> o) {
    final t = (o['option_type'] ?? o['optionType'] ?? '').toString().toUpperCase();
    if (t.isEmpty || t == 'STOCK' || t == 'EQ') return null;
    if (t == 'CALL') return 'CE';
    if (t == 'PUT') return 'PE';
    return t;
  }

  bool _isActive(Map<String, dynamic> o) {
    final s = _status(o);
    return s.contains('OPEN') ||
        s.contains('ACTIVE') ||
        s.contains('RUNNING') ||
        s.contains('EXECUT') ||
        s == 'COMPLETED'; // web treats completed as live until exited
  }

  bool _isClosed(Map<String, dynamic> o) {
    final s = _status(o);
    return s.contains('CLOSED') || s.contains('EXIT') || s.contains('SQUARE');
  }

  bool _isToday(Map<String, dynamic> o) {
    final raw = o['created_at'] ?? o['createdAt'] ?? o['date'];
    if (raw == null) return false;
    final dt = DateTime.tryParse(raw.toString());
    if (dt == null) return false;
    final now = DateTime.now();
    return dt.year == now.year && dt.month == now.month && dt.day == now.day;
  }

  num _pnl(Map<String, dynamic> o) {
    final v = o['pnl'] ??
        o['live_pnl'] ??
        o['profit_loss'] ??
        o['realized_pnl'] ??
        o['unrealized_pnl'];
    return num.tryParse('$v') ?? 0;
  }

  num _invested(Map<String, dynamic> o) {
    final v = o['total_amount'] ?? o['totalAmount'] ?? o['invested'];
    if (v != null) return num.tryParse('$v') ?? 0;
    final qty = num.tryParse('${o['quantity'] ?? o['qty'] ?? 0}') ?? 0;
    final price = num.tryParse('${o['unit_price'] ?? o['price'] ?? 0}') ?? 0;
    final lot = num.tryParse('${o['lot_size'] ?? 1}') ?? 1;
    return qty * price * lot;
  }

  List<Map<String, dynamic>> get _filtered {
    switch (_tab) {
      case 'today':
        return _orders.where(_isToday).toList();
      case 'open':
        return _orders.where((o) => _isActive(o) && !_isClosed(o)).toList();
      case 'history':
        return _orders.where(_isClosed).toList();
      case 'profit':
        return _orders.where((o) => _pnl(o) > 0).toList();
      case 'loss':
        return _orders.where((o) => _pnl(o) < 0).toList();
      default:
        return _orders;
    }
  }

  num get _totalPnl => _orders.fold<num>(0, (a, o) => a + _pnl(o));
  num get _profitSum =>
      _orders.fold<num>(0, (a, o) => a + (_pnl(o) > 0 ? _pnl(o) : 0));
  num get _lossSum =>
      _orders.fold<num>(0, (a, o) => a + (_pnl(o) < 0 ? _pnl(o) : 0));
  num get _livePnl => _orders
      .where((o) => _isActive(o) && !_isClosed(o))
      .fold<num>(0, (a, o) => a + _pnl(o));

  Future<void> _exit(Map<String, dynamic> order) async {
    final id = order['id'];
    if (id == null) return;
    final auth = context.read<AuthProvider>();
    try {
      await auth.api.post('ai-trading/orders/$id/exit', body: {});
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Exit request sent')),
      );
      await _load();
    } on ApiException catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(e.message), backgroundColor: GtColors.danger),
      );
    }
  }

  void _showDetail(Map<String, dynamic> o) {
    showModalBottomSheet(
      context: context,
      backgroundColor: Colors.white,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(18)),
      ),
      builder: (ctx) {
        return Padding(
          padding: const EdgeInsets.fromLTRB(20, 12, 20, 28),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Center(
                child: Container(
                  width: 40,
                  height: 4,
                  decoration: BoxDecoration(
                    color: Colors.grey.shade300,
                    borderRadius: BorderRadius.circular(99),
                  ),
                ),
              ),
              const SizedBox(height: 14),
              Text(_symbol(o), style: GoogleFonts.inter(fontSize: 18, fontWeight: FontWeight.w800)),
              const SizedBox(height: 8),
              GtStatusPill(_status(o)),
              const SizedBox(height: 12),
              _detailRow('Side', _side(o)),
              if (_optionType(o) != null) _detailRow('Option', _optionType(o)!),
              _detailRow('Qty', '${o['lot_size'] ?? 1} × ${o['quantity'] ?? o['qty'] ?? '—'}'),
              _detailRow('Entry', _num.format(num.tryParse('${o['unit_price'] ?? o['price'] ?? 0}') ?? 0)),
              _detailRow('Invested', _inr.format(_invested(o))),
              _detailRow('P&L', _inr.format(_pnl(o))),
              if (o['created_at'] != null) _detailRow('Placed', '${o['created_at']}'),
              if (_isActive(o) && !_isClosed(o)) ...[
                const SizedBox(height: 16),
                SizedBox(
                  width: double.infinity,
                  height: 48,
                  child: ElevatedButton(
                    style: ElevatedButton.styleFrom(backgroundColor: GtColors.danger),
                    onPressed: () {
                      Navigator.pop(ctx);
                      _exit(o);
                    },
                    child: const Text('Exit position'),
                  ),
                ),
              ],
            ],
          ),
        );
      },
    );
  }

  Widget _detailRow(String k, String v) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 8),
      child: Row(
        children: [
          Text(k, style: GoogleFonts.inter(color: GtColors.muted, fontSize: 13)),
          const Spacer(),
          Text(v, style: GoogleFonts.inter(fontWeight: FontWeight.w700, fontSize: 13.5)),
        ],
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final filtered = _filtered;
    final overall = _totalPnl;
    final up = overall >= 0;

    final tabs = [
      ('today', 'Today (${_orders.where(_isToday).length})'),
      ('open', 'Active'),
      ('history', 'History'),
      ('profit', 'Profit'),
      ('loss', 'Loss'),
    ];

    return RefreshIndicator(
      onRefresh: _load,
      color: GtColors.accentDeep,
      child: CustomScrollView(
        physics: const AlwaysScrollableScrollPhysics(),
        slivers: [
          SliverToBoxAdapter(
            child: GtPageHero(
              eyebrow: 'Portfolio & Orders',
              title: 'Orders',
              subtitle: 'Overall P&L (Realized + Live)',
              trailing: IconButton(
                onPressed: _loading ? null : _load,
                icon: _loading
                    ? const SizedBox(
                        width: 18,
                        height: 18,
                        child: CircularProgressIndicator(strokeWidth: 2),
                      )
                    : const Icon(Icons.refresh_rounded),
              ),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    '${up ? '+' : '-'}${_num.format(overall.abs())}',
                    style: GoogleFonts.inter(
                      fontSize: 28,
                      fontWeight: FontWeight.w800,
                      letterSpacing: -0.6,
                      color: up ? const Color(0xFF28C76F) : const Color(0xFFEA5455),
                    ),
                  ),
                  const SizedBox(height: 12),
                  GtKpiRow(
                    tiles: [
                      GtKpiTile(label: 'Orders', value: '${_orders.length}'),
                      GtKpiTile(
                        label: 'Profit',
                        value: '+${_num.format(_profitSum)}',
                        valueColor: const Color(0xFF28C76F),
                      ),
                      GtKpiTile(
                        label: 'Loss',
                        value: '-${_num.format(_lossSum.abs())}',
                        valueColor: const Color(0xFFEA5455),
                      ),
                      GtKpiTile(
                        label: 'Live P&L',
                        value: '${_livePnl >= 0 ? '+' : '-'}${_num.format(_livePnl.abs())}',
                        valueColor: _livePnl >= 0 ? const Color(0xFF28C76F) : const Color(0xFFEA5455),
                      ),
                    ],
                  ),
                ],
              ),
            ),
          ),
          SliverToBoxAdapter(
            child: SizedBox(
              height: 48,
              child: ListView.separated(
                padding: const EdgeInsets.fromLTRB(16, 12, 16, 4),
                scrollDirection: Axis.horizontal,
                itemCount: tabs.length,
                separatorBuilder: (_, _) => const SizedBox(width: 8),
                itemBuilder: (context, i) {
                  final id = tabs[i].$1;
                  final label = tabs[i].$2;
                  final active = _tab == id;
                  return ChoiceChip(
                    label: Text(label),
                    selected: active,
                    onSelected: (_) => setState(() => _tab = id),
                    selectedColor: GtColors.ink,
                    labelStyle: GoogleFonts.inter(
                      fontWeight: FontWeight.w700,
                      fontSize: 12.5,
                      color: active ? Colors.white : GtColors.muted,
                    ),
                    backgroundColor: const Color(0xFFF1F5F9),
                    side: BorderSide.none,
                  );
                },
              ),
            ),
          ),
          if (_loading)
            const SliverFillRemaining(
              hasScrollBody: false,
              child: Center(child: CircularProgressIndicator()),
            )
          else if (_error != null)
            SliverFillRemaining(
              hasScrollBody: false,
              child: Center(child: Text(_error!, style: const TextStyle(color: GtColors.danger))),
            )
          else if (filtered.isEmpty)
            SliverFillRemaining(
              hasScrollBody: false,
              child: Column(
                mainAxisAlignment: MainAxisAlignment.center,
                children: [
                  Icon(Icons.show_chart_rounded, size: 40, color: Colors.grey.shade300),
                  const SizedBox(height: 10),
                  Text('No orders found', style: GoogleFonts.inter(fontWeight: FontWeight.w700)),
                  const SizedBox(height: 4),
                  Text('Orders matching this filter will appear here',
                      style: GoogleFonts.inter(color: GtColors.muted, fontSize: 13)),
                ],
              ),
            )
          else
            SliverPadding(
              padding: const EdgeInsets.fromLTRB(16, 8, 16, 28),
              sliver: SliverList.separated(
                itemCount: filtered.length,
                separatorBuilder: (_, _) => const SizedBox(height: 10),
                itemBuilder: (context, i) {
                  final o = filtered[i];
                  final pnl = _pnl(o);
                  final pnlUp = pnl >= 0;
                  final side = _side(o);
                  final isBuy = side == 'BUY';
                  final opt = _optionType(o);
                  final active = _isActive(o) && !_isClosed(o);

                  return Material(
                    color: Colors.white,
                    borderRadius: BorderRadius.circular(14),
                    child: InkWell(
                      onTap: () => _showDetail(o),
                      borderRadius: BorderRadius.circular(14),
                      child: Container(
                        padding: const EdgeInsets.all(14),
                        decoration: BoxDecoration(
                          borderRadius: BorderRadius.circular(14),
                          border: Border.all(
                            color: _isClosed(o)
                                ? (pnlUp ? const Color(0xFFA7F3D0) : const Color(0xFFFECACA))
                                : GtColors.line,
                          ),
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
                                      Wrap(
                                        spacing: 6,
                                        runSpacing: 6,
                                        children: [
                                          _badge(side, isBuy ? const Color(0xFF28C76F) : const Color(0xFFEA5455)),
                                          if (opt != null)
                                            _badge(opt, opt == 'CE' ? GtColors.info : const Color(0xFF7C3AED)),
                                          _badge('NSE', GtColors.muted, soft: true),
                                        ],
                                      ),
                                      const SizedBox(height: 8),
                                      Text(
                                        _symbol(o),
                                        style: GoogleFonts.inter(fontWeight: FontWeight.w800, fontSize: 16),
                                      ),
                                    ],
                                  ),
                                ),
                                Column(
                                  crossAxisAlignment: CrossAxisAlignment.end,
                                  children: [
                                    Text(
                                      '${pnlUp ? '+' : '-'}${_num.format(pnl.abs())}',
                                      style: GoogleFonts.inter(
                                        fontWeight: FontWeight.w800,
                                        fontSize: 15,
                                        color: pnlUp ? const Color(0xFF28C76F) : const Color(0xFFEA5455),
                                      ),
                                    ),
                                    const SizedBox(height: 4),
                                    GtStatusPill(_status(o)),
                                  ],
                                ),
                              ],
                            ),
                            const SizedBox(height: 12),
                            Row(
                              children: [
                                Expanded(
                                  child: _metric(
                                    'Qty (Lots)',
                                    '${o['lot_size'] ?? 1} × ${o['quantity'] ?? o['qty'] ?? '—'}',
                                  ),
                                ),
                                Expanded(
                                  child: _metric(
                                    'Entry',
                                    _num.format(num.tryParse('${o['unit_price'] ?? o['price'] ?? 0}') ?? 0),
                                  ),
                                ),
                                Expanded(
                                  child: _metric('Invested', _num.format(_invested(o))),
                                ),
                              ],
                            ),
                            if (active) ...[
                              const SizedBox(height: 10),
                              Align(
                                alignment: Alignment.centerRight,
                                child: TextButton(
                                  onPressed: () => _exit(o),
                                  style: TextButton.styleFrom(foregroundColor: GtColors.danger),
                                  child: Text('Exit', style: GoogleFonts.inter(fontWeight: FontWeight.w700)),
                                ),
                              ),
                            ],
                          ],
                        ),
                      ),
                    ),
                  );
                },
              ),
            ),
        ],
      ),
    );
  }

  Widget _badge(String text, Color color, {bool soft = false}) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
      decoration: BoxDecoration(
        color: soft ? const Color(0xFFF1F5F9) : color.withValues(alpha: 0.12),
        borderRadius: BorderRadius.circular(6),
      ),
      child: Text(
        text,
        style: GoogleFonts.inter(
          fontSize: 10.5,
          fontWeight: FontWeight.w800,
          color: soft ? GtColors.muted : color,
        ),
      ),
    );
  }

  Widget _metric(String label, String value) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(label, style: GoogleFonts.inter(fontSize: 11, color: GtColors.muted)),
        const SizedBox(height: 2),
        Text(value, style: GoogleFonts.inter(fontWeight: FontWeight.w700, fontSize: 13)),
      ],
    );
  }
}
