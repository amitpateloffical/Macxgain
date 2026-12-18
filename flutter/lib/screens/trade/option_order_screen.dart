import 'package:flutter/material.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:intl/intl.dart';
import 'package:provider/provider.dart';

import '../../core/api_client.dart';
import '../../core/theme.dart';
import '../../providers/auth_provider.dart';
import '../shell/main_shell.dart';

class OptionOrderScreen extends StatefulWidget {
  const OptionOrderScreen({
    super.key,
    required this.underlying,
    required this.option,
    required this.action,
    this.expiry,
  });

  final Map<String, dynamic> underlying;
  final Map<String, dynamic> option;
  final String action;
  final String? expiry;

  @override
  State<OptionOrderScreen> createState() => _OptionOrderScreenState();
}

class _OptionOrderScreenState extends State<OptionOrderScreen> {
  int _lots = 1;
  bool _submitting = false;
  String? _error;
  String? _success;
  double _available = 0;
  double _optionsLeverage = 5;

  final _fmt = NumberFormat.currency(locale: 'en_IN', symbol: '₹', decimalDigits: 2);

  String get _sym => '${widget.underlying['symbol'] ?? ''}';
  double get _ltp {
    final v = widget.option['ltp'] ?? widget.option['last_price'] ?? widget.option['option_price'];
    return double.tryParse('$v') ?? 0;
  }

  double get _strike {
    final v = widget.option['strike_price'] ?? widget.option['strike'];
    return double.tryParse('$v') ?? 0;
  }

  int get _lotSize {
    final v = widget.option['lot_size'] ?? widget.option['lotSize'] ?? widget.option['lot'];
    return int.tryParse('$v') ?? _defaultLotSize(_sym);
  }

  String get _optionType {
    final raw = '${widget.option['option_type'] ?? widget.option['type'] ?? ''}'.toUpperCase();
    if (raw == 'CE' || raw == 'CALL') return 'CALL';
    return 'PUT';
  }

  double get _orderValue => (_ltp * _lotSize * _lots * 100).roundToDouble() / 100;
  double get _margin => (_orderValue / (_optionsLeverage <= 0 ? 5 : _optionsLeverage) * 100).roundToDouble() / 100;
  double get _shortfall => (_margin - _available).clamp(0, double.infinity);

  int _defaultLotSize(String symbol) {
    final u = symbol.toUpperCase();
    if (u.contains('BANK') || u == 'BANKNIFTY' || u == 'NIFTY BANK') return 35;
    if (u.contains('FINNIFTY') || u.contains('FIN SERVICE')) return 65;
    if (u.contains('SENSEX')) return 20;
    if (u.contains('NIFTY')) return 75;
    return 50;
  }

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
    if (uid == null) return;
    try {
      final raw = await context.read<AuthProvider>().api.get('/ai-trading/user-balance/$uid');
      if (raw is Map) {
        _available = double.tryParse('${raw['balance'] ?? raw['available_balance'] ?? 0}') ?? 0;
        final lev = double.tryParse('${raw['options_leverage'] ?? raw['option_leverage'] ?? ''}');
        if (lev != null && lev > 0) _optionsLeverage = lev;
      }
    } catch (_) {}
    if (mounted) setState(() {});
  }

  Future<void> _submit() async {
    final auth = context.read<AuthProvider>();
    final uid = auth.user?.id;
    if (uid == null) {
      setState(() => _error = 'Please login again.');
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
      final res = await auth.api.post('/ai-trading/execute-trade', body: {
        'user_id': uid,
        'stock_symbol': _sym,
        'option_type': _optionType,
        'action': widget.action == 'SELL' ? 'SELL' : 'BUY',
        'strike_price': _strike,
        'unit_price': _ltp,
        'lot_size': _lotSize,
        'quantity': _lots,
        'total_shares': _lotSize * _lots,
        'total_amount': _orderValue,
        'option_price': _ltp,
      });
      if (res is Map && res['success'] == true) {
        setState(() => _success = 'Option order #${res['order_id'] ?? ''} executed!');
        await auth.refreshBalance();
        await Future<void>.delayed(const Duration(milliseconds: 800));
        if (!mounted) return;
        Navigator.pop(context);
        MainShell.goTo(context, 1);
      } else {
        setState(() => _error = (res is Map ? res['message'] : null)?.toString() ?? 'Failed');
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

  @override
  Widget build(BuildContext context) {
    final isBuy = widget.action != 'SELL';
    return Scaffold(
      backgroundColor: GtColors.bg,
      appBar: AppBar(
        backgroundColor: Colors.white,
        surfaceTintColor: Colors.white,
        title: Text('Option Order', style: GoogleFonts.inter(fontWeight: FontWeight.w700, fontSize: 16)),
      ),
      body: ListView(
        padding: const EdgeInsets.fromLTRB(16, 12, 16, 28),
        children: [
          Container(
            padding: const EdgeInsets.all(14),
            decoration: BoxDecoration(
              color: Colors.white,
              borderRadius: BorderRadius.circular(14),
              border: Border.all(color: GtColors.line),
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(_sym, style: GoogleFonts.inter(fontWeight: FontWeight.w800, fontSize: 16)),
                const SizedBox(height: 4),
                Text(
                  '$_optionType · Strike ${_strike.toStringAsFixed(_strike % 1 == 0 ? 0 : 2)}'
                  '${widget.expiry != null ? ' · Exp ${widget.expiry}' : ''}',
                  style: GoogleFonts.inter(fontSize: 13, color: GtColors.muted),
                ),
                const SizedBox(height: 8),
                Text('LTP ${_fmt.format(_ltp)}', style: GoogleFonts.inter(fontWeight: FontWeight.w700, fontSize: 18)),
              ],
            ),
          ),
          const SizedBox(height: 14),
          Text('Lots', style: GoogleFonts.inter(fontWeight: FontWeight.w600, color: GtColors.muted)),
          const SizedBox(height: 8),
          Row(
            children: [
              IconButton.filledTonal(
                onPressed: () => setState(() => _lots = (_lots - 1).clamp(1, 1000)),
                icon: const Icon(Icons.remove),
              ),
              Expanded(
                child: Text(
                  '$_lots',
                  textAlign: TextAlign.center,
                  style: GoogleFonts.inter(fontSize: 22, fontWeight: FontWeight.w800),
                ),
              ),
              IconButton.filledTonal(
                onPressed: () => setState(() => _lots = (_lots + 1).clamp(1, 1000)),
                icon: const Icon(Icons.add),
              ),
            ],
          ),
          Wrap(
            spacing: 8,
            children: [1, 2, 5, 10].map((l) {
              return ChoiceChip(
                label: Text('$l'),
                selected: _lots == l,
                onSelected: (_) => setState(() => _lots = l),
              );
            }).toList(),
          ),
          const SizedBox(height: 8),
          Text('Lot size: $_lotSize', style: GoogleFonts.inter(fontSize: 12, color: GtColors.muted)),
          const SizedBox(height: 16),
          _row('Order value', _fmt.format(_orderValue)),
          _row('Margin (~${_optionsLeverage.toStringAsFixed(0)}x)', _fmt.format(_margin)),
          _row('Available', _fmt.format(_available), color: _shortfall > 0 ? GtColors.danger : null),
          if (_shortfall > 0) ...[
            const SizedBox(height: 10),
            Text(
              'Add ₹${_shortfall.ceil()} to place $_lots lot(s).',
              style: GoogleFonts.inter(color: GtColors.warn, fontSize: 13),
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
          const SizedBox(height: 20),
          SizedBox(
            height: 52,
            child: ElevatedButton(
              style: ElevatedButton.styleFrom(
                backgroundColor: _shortfall > 0
                    ? GtColors.info
                    : (isBuy ? const Color(0xFF28C76F) : const Color(0xFFEA5455)),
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
                      _submit();
                    },
              child: Text(
                _submitting
                    ? 'Placing…'
                    : (_shortfall > 0 ? 'ADD FUNDS' : '${widget.action} Option'),
                style: GoogleFonts.inter(fontWeight: FontWeight.w700, fontSize: 15),
              ),
            ),
          ),
        ],
      ),
    );
  }

  Widget _row(String k, String v, {Color? color}) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 8),
      child: Row(
        children: [
          Text(k, style: GoogleFonts.inter(color: GtColors.muted, fontSize: 13)),
          const Spacer(),
          Text(v, style: GoogleFonts.inter(fontWeight: FontWeight.w800, color: color ?? GtColors.ink)),
        ],
      ),
    );
  }
}
