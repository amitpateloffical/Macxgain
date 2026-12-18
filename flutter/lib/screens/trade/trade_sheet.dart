import 'package:flutter/material.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:intl/intl.dart';
import 'package:provider/provider.dart';

import '../../core/api_client.dart';
import '../../core/theme.dart';
import '../../providers/auth_provider.dart';
import '../shell/main_shell.dart';
import 'option_order_screen.dart';

Future<void> openTradeSheet(BuildContext context, Map<String, dynamic> stock) {
  return showModalBottomSheet(
    context: context,
    isScrollControlled: true,
    backgroundColor: Colors.transparent,
    builder: (_) => TradeSheet(stock: Map<String, dynamic>.from(stock)),
  );
}

class TradeSheet extends StatefulWidget {
  const TradeSheet({super.key, required this.stock});
  final Map<String, dynamic> stock;

  @override
  State<TradeSheet> createState() => _TradeSheetState();
}

class _TradeSheetState extends State<TradeSheet> {
  String _mode = 'equity'; // equity | options
  String _action = 'BUY';
  int _qty = 1;
  bool _submitting = false;
  String? _error;
  String? _success;

  double _availableMargin = 0;
  double _cashLeverage = 10;
  bool _balanceLoading = true;

  bool _expiriesLoading = false;
  bool _optionsLoading = false;
  List<Map<String, dynamic>> _expiries = [];
  String? _selectedExpiry;
  List<_StrikeRow> _rows = [];

  final _fmt = NumberFormat.currency(locale: 'en_IN', symbol: '₹', decimalDigits: 2);

  String get _symbol => (widget.stock['symbol'] ?? widget.stock['name'] ?? '—').toString();
  double get _ltp {
    final v = widget.stock['ltp'] ?? widget.stock['last_price'] ?? widget.stock['LTP'];
    return double.tryParse('$v') ?? 0;
  }

  double get _pct {
    final v = widget.stock['change_percent'] ?? widget.stock['percent_change'] ?? widget.stock['pChange'];
    return double.tryParse('$v') ?? 0;
  }

  double get _orderValue => (_qty * _ltp * 100).roundToDouble() / 100;
  double get _marginRequired => (_orderValue / (_cashLeverage <= 0 ? 10 : _cashLeverage) * 100).roundToDouble() / 100;
  double get _shortfall => (_marginRequired - _availableMargin).clamp(0, double.infinity);

  bool get _sessionOpen {
    final now = DateTime.now().toUtc().add(const Duration(hours: 5, minutes: 30));
    if (now.weekday > 5) return false;
    final mins = now.hour * 60 + now.minute;
    return mins >= 9 * 60 && mins <= 15 * 60 + 45;
  }

  @override
  void initState() {
    super.initState();
    _loadMargin();
  }

  Future<void> _loadMargin() async {
    final uid = context.read<AuthProvider>().user?.id;
    if (uid == null) {
      setState(() => _balanceLoading = false);
      return;
    }
    try {
      final raw = await context.read<AuthProvider>().api.get('/ai-trading/user-balance/$uid');
      if (raw is Map && (raw['success'] == true || raw['balance'] != null)) {
        _availableMargin = double.tryParse('${raw['balance'] ?? raw['available_balance'] ?? 0}') ?? 0;
        final lev = double.tryParse('${raw['cash_leverage'] ?? ''}');
        if (lev != null && lev > 0) _cashLeverage = lev;
      }
    } catch (_) {}
    if (mounted) setState(() => _balanceLoading = false);
  }

  Future<void> _switchOptions() async {
    setState(() {
      _mode = 'options';
      _error = null;
    });
    await _fetchExpiries();
    await _fetchChain();
  }

  Future<void> _fetchExpiries() async {
    setState(() => _expiriesLoading = true);
    try {
      final raw = await context.read<AuthProvider>().api.get(
        '/truedata/options/expiries/${Uri.encodeComponent(_symbol)}',
      );
      final list = <Map<String, dynamic>>[];
      final data = raw is Map ? raw['data'] : raw;
      if (data is List) {
        for (final e in data) {
          if (e is Map) {
            list.add({
              'value': e['value'] ?? e['expiry'] ?? e['date'],
              'label': e['label'] ?? e['value'],
              'short': e['short'] ?? e['label'] ?? e['value'],
            });
          }
        }
      }
      _expiries = list;
      if (_selectedExpiry == null && list.isNotEmpty) {
        _selectedExpiry = '${list.first['value']}';
      }
    } catch (_) {
      _expiries = [];
    } finally {
      if (mounted) setState(() => _expiriesLoading = false);
    }
  }

  Future<void> _fetchChain() async {
    setState(() => _optionsLoading = true);
    try {
      var path = '/truedata/options/chain/${Uri.encodeComponent(_symbol)}';
      final query = <String, String>{};
      if (_selectedExpiry != null) query['expiry'] = _selectedExpiry!;
      final raw = await context.read<AuthProvider>().api.get(path, query: query.isEmpty ? null : query);
      final data = raw is Map ? (raw['data'] ?? raw['options'] ?? raw['chain']) : raw;
      final list = <Map<String, dynamic>>[];
      if (data is List) {
        for (final e in data) {
          if (e is Map) list.add(Map<String, dynamic>.from(e));
        }
      }
      _rows = _buildRows(list, _ltp);
      final resolved = raw is Map ? raw['expiry'] : null;
      if (resolved != null && _expiries.isEmpty) {
        _expiries = [
          {'value': resolved, 'label': '$resolved', 'short': '$resolved'},
        ];
        _selectedExpiry = '$resolved';
      }
    } catch (_) {
      _rows = [];
    } finally {
      if (mounted) setState(() => _optionsLoading = false);
    }
  }

  List<_StrikeRow> _buildRows(List<Map<String, dynamic>> list, double spot) {
    final byStrike = <double, _StrikeRow>{};
    for (final opt in list) {
      final strike = double.tryParse('${opt['strike_price'] ?? opt['strike'] ?? 0}') ?? 0;
      if (strike <= 0) continue;
      final row = byStrike.putIfAbsent(strike, () => _StrikeRow(strike: strike));
      final t = '${opt['option_type'] ?? opt['type'] ?? ''}'.toUpperCase();
      if (t == 'CE' || t == 'CALL') {
        row.ce = opt;
      } else if (t == 'PE' || t == 'PUT') {
        row.pe = opt;
      }
    }
    final all = byStrike.values.toList()..sort((a, b) => a.strike.compareTo(b.strike));
    if (all.isEmpty) return [];
    var atmIdx = all.length ~/ 2;
    if (spot > 0) {
      var best = double.infinity;
      for (var i = 0; i < all.length; i++) {
        final d = (all[i].strike - spot).abs();
        if (d < best) {
          best = d;
          atmIdx = i;
        }
      }
    }
    final start = (atmIdx - 8).clamp(0, all.length);
    final end = (atmIdx + 9).clamp(0, all.length);
    final atmStrike = all[atmIdx].strike;
    return all.sublist(start, end).map((r) {
      r.isAtm = r.strike == atmStrike;
      return r;
    }).toList();
  }

  Future<void> _submitEquity() async {
    final auth = context.read<AuthProvider>();
    final uid = auth.user?.id;
    if (uid == null) {
      setState(() => _error = 'Please login again to place an order.');
      return;
    }
    if (!_sessionOpen) {
      setState(() => _error = 'Orders only between 9:00 AM – 3:45 PM IST.');
      return;
    }
    setState(() {
      _submitting = true;
      _error = null;
      _success = null;
    });
    try {
      final res = await auth.api.post('/ai-trading/place-stock-order', body: {
        'stock_symbol': _symbol,
        'action': _action,
        'quantity': _qty,
        'unit_price': _ltp,
        'user_id': uid,
      });
      if (res is Map && res['success'] == true) {
        setState(() => _success = '$_action order placed for $_symbol!');
        await auth.refreshBalance();
        await _loadMargin();
        await Future<void>.delayed(const Duration(milliseconds: 900));
        if (mounted) Navigator.pop(context);
      } else {
        setState(() => _error = (res is Map ? res['message'] : null)?.toString() ?? 'Failed to place order');
        await _loadMargin();
      }
    } on ApiException catch (e) {
      setState(() => _error = e.message);
      await _loadMargin();
    } catch (e) {
      setState(() => _error = e.toString());
    } finally {
      if (mounted) setState(() => _submitting = false);
    }
  }

  void _openOption(Map<String, dynamic> opt) {
    if (!_sessionOpen) {
      setState(() => _error = 'Orders only between 9:00 AM – 3:45 PM IST.');
      return;
    }
    final nav = Navigator.of(context);
    final page = OptionOrderScreen(
      underlying: {
        'symbol': _symbol,
        'ltp': _ltp,
        'change_percent': _pct,
        'exchange': 'NSE',
      },
      option: opt,
      action: _action,
      expiry: _selectedExpiry ?? opt['expiry']?.toString() ?? opt['expiry_date']?.toString(),
    );
    nav.pop();
    nav.push(MaterialPageRoute(builder: (_) => page));
  }

  @override
  Widget build(BuildContext context) {
    final up = _pct >= 0;
    final h = MediaQuery.sizeOf(context).height * 0.88;

    return Container(
      height: h,
      decoration: const BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.vertical(top: Radius.circular(20)),
      ),
      child: Column(
        children: [
          const SizedBox(height: 8),
          Container(
            width: 40,
            height: 4,
            decoration: BoxDecoration(color: Colors.grey.shade300, borderRadius: BorderRadius.circular(99)),
          ),
          Padding(
            padding: const EdgeInsets.fromLTRB(16, 12, 8, 8),
            child: Row(
              children: [
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(_symbol, style: GoogleFonts.inter(fontSize: 18, fontWeight: FontWeight.w800)),
                      const SizedBox(height: 2),
                      Row(
                        children: [
                          Text(_fmt.format(_ltp), style: GoogleFonts.inter(fontWeight: FontWeight.w700, fontSize: 15)),
                          const SizedBox(width: 8),
                          Text(
                            '${up ? '+' : ''}${_pct.toStringAsFixed(2)}%',
                            style: GoogleFonts.inter(
                              fontWeight: FontWeight.w600,
                              fontSize: 13,
                              color: up ? const Color(0xFF28C76F) : const Color(0xFFEA5455),
                            ),
                          ),
                        ],
                      ),
                    ],
                  ),
                ),
                IconButton(onPressed: () => Navigator.pop(context), icon: const Icon(Icons.close_rounded)),
              ],
            ),
          ),

          // Mode tabs
          Padding(
            padding: const EdgeInsets.symmetric(horizontal: 16),
            child: Row(
              children: [
                _modeChip('Equity', 'equity', Icons.candlestick_chart_outlined),
                const SizedBox(width: 8),
                _modeChip('Option Chain', 'options', Icons.layers_outlined),
              ],
            ),
          ),
          const SizedBox(height: 8),
          const Divider(height: 1),

          Expanded(
            child: _mode == 'equity' ? _equityBody() : _optionsBody(),
          ),
        ],
      ),
    );
  }

  Widget _modeChip(String label, String mode, IconData icon) {
    final active = _mode == mode;
    return Expanded(
      child: Material(
        color: active ? GtColors.infoSoft : const Color(0xFFF1F5F9),
        borderRadius: BorderRadius.circular(10),
        child: InkWell(
          onTap: () {
            if (mode == 'options') {
              _switchOptions();
            } else {
              setState(() => _mode = 'equity');
            }
          },
          borderRadius: BorderRadius.circular(10),
          child: Padding(
            padding: const EdgeInsets.symmetric(vertical: 10),
            child: Row(
              mainAxisAlignment: MainAxisAlignment.center,
              children: [
                Icon(icon, size: 16, color: active ? GtColors.info : GtColors.muted),
                const SizedBox(width: 6),
                Text(
                  label,
                  style: GoogleFonts.inter(
                    fontWeight: FontWeight.w700,
                    fontSize: 13,
                    color: active ? GtColors.info : GtColors.muted,
                  ),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }

  Widget _equityBody() {
    return ListView(
      padding: const EdgeInsets.fromLTRB(16, 14, 16, 24),
      children: [
        Row(
          children: [
            Expanded(child: _sideBtn('BUY', true)),
            const SizedBox(width: 10),
            Expanded(child: _sideBtn('SELL', false)),
          ],
        ),
        const SizedBox(height: 16),
        Text('Quantity (Shares)', style: GoogleFonts.inter(fontWeight: FontWeight.w600, fontSize: 13, color: GtColors.muted)),
        const SizedBox(height: 8),
        TextFormField(
          initialValue: '$_qty',
          keyboardType: TextInputType.number,
          onChanged: (v) => setState(() => _qty = int.tryParse(v) ?? 1),
          decoration: const InputDecoration(hintText: '1'),
        ),
        const SizedBox(height: 8),
        Wrap(
          spacing: 8,
          children: [1, 5, 10, 25].map((q) {
            final active = _qty == q;
            return ChoiceChip(
              label: Text('$q'),
              selected: active,
              onSelected: (_) => setState(() => _qty = q),
              selectedColor: GtColors.infoSoft,
              labelStyle: GoogleFonts.inter(
                fontWeight: FontWeight.w700,
                color: active ? GtColors.info : GtColors.ink,
              ),
            );
          }).toList(),
        ),
        const SizedBox(height: 16),
        _kv('Order Value', _fmt.format(_orderValue)),
        const SizedBox(height: 8),
        _kv('Margin Required (${_cashLeverage.toStringAsFixed(0)}x)', _fmt.format(_marginRequired)),
        const SizedBox(height: 4),
        _kv(
          'Available Margin',
          _balanceLoading ? '…' : _fmt.format(_availableMargin),
          valueColor: _shortfall > 0 ? GtColors.danger : GtColors.ink,
        ),
        if (_shortfall > 0) ...[
          const SizedBox(height: 10),
          Container(
            padding: const EdgeInsets.all(12),
            decoration: BoxDecoration(
              color: const Color(0xFFFFF7ED),
              borderRadius: BorderRadius.circular(10),
            ),
            child: Text(
              'Insufficient margin. Add ₹${_shortfall.ceil()} to $_action $_qty share(s).',
              style: GoogleFonts.inter(fontSize: 12.5, color: GtColors.warn, height: 1.35),
            ),
          ),
        ],
        if (_error != null) ...[
          const SizedBox(height: 10),
          Text(_error!, style: const TextStyle(color: GtColors.danger, fontWeight: FontWeight.w600)),
        ],
        if (_success != null) ...[
          const SizedBox(height: 10),
          Text(_success!, style: const TextStyle(color: GtColors.accentDeep, fontWeight: FontWeight.w600)),
        ],
        const SizedBox(height: 18),
        SizedBox(
          height: 52,
          child: ElevatedButton(
            style: ElevatedButton.styleFrom(
              backgroundColor: _shortfall > 0
                  ? GtColors.info
                  : (_action == 'BUY' ? const Color(0xFF28C76F) : const Color(0xFFEA5455)),
              foregroundColor: Colors.white,
            ),
            onPressed: _submitting
                ? null
                : () {
                    if (_shortfall > 0) {
                      Navigator.pop(context);
                      MainShell.goTo(context, 2);
                      return;
                    }
                    _submitEquity();
                  },
            child: Text(
              _submitting
                  ? 'Placing…'
                  : (_shortfall > 0 ? 'ADD FUNDS' : '$_action $_symbol'),
              style: GoogleFonts.inter(fontWeight: FontWeight.w700, fontSize: 15),
            ),
          ),
        ),
      ],
    );
  }

  Widget _sideBtn(String label, bool buy) {
    final active = _action == label;
    final color = buy ? const Color(0xFF28C76F) : const Color(0xFFEA5455);
    return Material(
      color: active ? color : const Color(0xFFF1F5F9),
      borderRadius: BorderRadius.circular(10),
      child: InkWell(
        onTap: () => setState(() => _action = label),
        borderRadius: BorderRadius.circular(10),
        child: Padding(
          padding: const EdgeInsets.symmetric(vertical: 12),
          child: Center(
            child: Text(
              label,
              style: GoogleFonts.inter(
                fontWeight: FontWeight.w800,
                color: active ? Colors.white : GtColors.muted,
              ),
            ),
          ),
        ),
      ),
    );
  }

  Widget _kv(String k, String v, {Color? valueColor}) {
    return Row(
      children: [
        Text(k, style: GoogleFonts.inter(fontSize: 13, color: GtColors.muted)),
        const Spacer(),
        Text(
          v,
          style: GoogleFonts.inter(fontWeight: FontWeight.w800, fontSize: 14, color: valueColor ?? GtColors.ink),
        ),
      ],
    );
  }

  Widget _optionsBody() {
    return Column(
      children: [
        // Buy/Sell for options target action
        Padding(
          padding: const EdgeInsets.fromLTRB(16, 10, 16, 0),
          child: Row(
            children: [
              Expanded(child: _sideBtn('BUY', true)),
              const SizedBox(width: 10),
              Expanded(child: _sideBtn('SELL', false)),
            ],
          ),
        ),
        if (_expiriesLoading || _expiries.isNotEmpty)
          SizedBox(
            height: 52,
            child: _expiriesLoading
                ? const Center(child: SizedBox(width: 20, height: 20, child: CircularProgressIndicator(strokeWidth: 2)))
                : ListView.separated(
                    padding: const EdgeInsets.fromLTRB(16, 10, 16, 6),
                    scrollDirection: Axis.horizontal,
                    itemCount: _expiries.length,
                    separatorBuilder: (_, _) => const SizedBox(width: 8),
                    itemBuilder: (context, i) {
                      final e = _expiries[i];
                      final val = '${e['value']}';
                      final active = _selectedExpiry == val;
                      return ChoiceChip(
                        label: Text('${e['short'] ?? e['label'] ?? val}'),
                        selected: active,
                        onSelected: (_) async {
                          setState(() => _selectedExpiry = val);
                          await _fetchChain();
                        },
                        selectedColor: GtColors.infoSoft,
                        labelStyle: GoogleFonts.inter(
                          fontWeight: FontWeight.w700,
                          fontSize: 12,
                          color: active ? GtColors.info : GtColors.ink,
                        ),
                      );
                    },
                  ),
          ),
        if (_error != null)
          Padding(
            padding: const EdgeInsets.symmetric(horizontal: 16),
            child: Text(_error!, style: const TextStyle(color: GtColors.danger, fontSize: 12.5)),
          ),
        Expanded(
          child: _optionsLoading
              ? const Center(child: CircularProgressIndicator())
              : _rows.isEmpty
                  ? Center(
                      child: Padding(
                        padding: const EdgeInsets.all(24),
                        child: Text(
                          'No option contracts for $_symbol.\nSwitch to Equity to trade shares.',
                          textAlign: TextAlign.center,
                          style: GoogleFonts.inter(color: GtColors.muted, height: 1.4),
                        ),
                      ),
                    )
                  : Column(
                      children: [
                        Padding(
                          padding: const EdgeInsets.fromLTRB(12, 4, 12, 4),
                          child: Row(
                            children: [
                              Expanded(child: Text('CE', textAlign: TextAlign.center, style: GoogleFonts.inter(fontWeight: FontWeight.w800, color: const Color(0xFF28C76F), fontSize: 12))),
                              SizedBox(width: 72, child: Text('Strike', textAlign: TextAlign.center, style: GoogleFonts.inter(fontWeight: FontWeight.w700, color: GtColors.muted, fontSize: 11))),
                              Expanded(child: Text('PE', textAlign: TextAlign.center, style: GoogleFonts.inter(fontWeight: FontWeight.w800, color: const Color(0xFFEA5455), fontSize: 12))),
                            ],
                          ),
                        ),
                        const Divider(height: 1),
                        Expanded(
                          child: ListView.builder(
                            itemCount: _rows.length,
                            itemBuilder: (context, i) {
                              final r = _rows[i];
                              return Container(
                                color: r.isAtm ? GtColors.infoSoft.withValues(alpha: 0.45) : null,
                                padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 6),
                                child: Row(
                                  children: [
                                    Expanded(child: _optCell(r.ce, buySide: true)),
                                    SizedBox(
                                      width: 72,
                                      child: Text(
                                        r.strike.toStringAsFixed(r.strike % 1 == 0 ? 0 : 2),
                                        textAlign: TextAlign.center,
                                        style: GoogleFonts.inter(
                                          fontWeight: r.isAtm ? FontWeight.w800 : FontWeight.w600,
                                          fontSize: 13,
                                        ),
                                      ),
                                    ),
                                    Expanded(child: _optCell(r.pe, buySide: false)),
                                  ],
                                ),
                              );
                            },
                          ),
                        ),
                      ],
                    ),
        ),
      ],
    );
  }

  Widget _optCell(Map<String, dynamic>? opt, {required bool buySide}) {
    if (opt == null) {
      return const SizedBox(height: 36, child: Center(child: Text('—')));
    }
    final ltp = double.tryParse('${opt['ltp'] ?? opt['last_price'] ?? 0}') ?? 0;
    return Material(
      color: buySide ? const Color(0xFFE8F8EF) : const Color(0xFFFEE2E2),
      borderRadius: BorderRadius.circular(8),
      child: InkWell(
        onTap: () => _openOption(opt),
        borderRadius: BorderRadius.circular(8),
        child: Padding(
          padding: const EdgeInsets.symmetric(vertical: 8),
          child: Text(
            ltp > 0 ? ltp.toStringAsFixed(2) : '—',
            textAlign: TextAlign.center,
            style: GoogleFonts.inter(fontWeight: FontWeight.w700, fontSize: 12.5),
          ),
        ),
      ),
    );
  }
}

class _StrikeRow {
  _StrikeRow({required this.strike});
  final double strike;
  Map<String, dynamic>? ce;
  Map<String, dynamic>? pe;
  bool isAtm = false;
}
