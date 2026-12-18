import 'package:flutter/material.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:intl/intl.dart';
import 'package:provider/provider.dart';

import '../../core/api_client.dart';
import '../../core/theme.dart';
import '../../providers/auth_provider.dart';
import '../../widgets/gt_ui.dart';

class WithdrawScreen extends StatefulWidget {
  const WithdrawScreen({super.key});

  @override
  State<WithdrawScreen> createState() => _WithdrawScreenState();
}

class _WithdrawScreenState extends State<WithdrawScreen> {
  final _amount = TextEditingController();
  final _amountFocus = FocusNode();
  final _formKey = GlobalKey<FormState>();
  final _formKeyScroll = GlobalKey();
  final _inr = NumberFormat.currency(locale: 'en_IN', symbol: '₹');

  bool _loading = true;
  bool _submitting = false;
  String? _error;
  num? _withdrawable;
  List<Map<String, dynamic>> _requests = [];

  @override
  void initState() {
    super.initState();
    _boot();
  }

  @override
  void dispose() {
    _amount.dispose();
    _amountFocus.dispose();
    super.dispose();
  }

  Future<void> _boot() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    final auth = context.read<AuthProvider>();
    try {
      await auth.refreshBalance();
      try {
        final bal = await auth.api.get('/withdrawal-balance');
        if (bal is Map) {
          _withdrawable = bal['withdrawable_balance'] is num
              ? bal['withdrawable_balance'] as num
              : num.tryParse('${bal['withdrawable_balance'] ?? bal['balance'] ?? bal['data']}');
          if (_withdrawable == null && bal['data'] is Map) {
            final d = bal['data'] as Map;
            _withdrawable = d['withdrawable_balance'] is num
                ? d['withdrawable_balance'] as num
                : num.tryParse('${d['withdrawable_balance'] ?? d['balance']}');
          }
        }
      } catch (_) {}

      final list = await auth.api.get('/withdrawal-request', query: {'page': '1'});
      _requests = _extract(list);
    } on ApiException catch (e) {
      _error = e.message;
    } catch (e) {
      _error = e.toString();
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  List<Map<String, dynamic>> _extract(dynamic raw) {
    final out = <Map<String, dynamic>>[];
    if (raw is List) {
      for (final r in raw) {
        if (r is Map) out.add(Map<String, dynamic>.from(r));
      }
    } else if (raw is Map) {
      final rows = raw['data'] ?? raw['requests'];
      if (rows is List) {
        for (final r in rows) {
          if (r is Map) out.add(Map<String, dynamic>.from(r));
        }
      } else if (rows is Map && rows['data'] is List) {
        for (final r in (rows['data'] as List)) {
          if (r is Map) out.add(Map<String, dynamic>.from(r));
        }
      }
    }
    return out;
  }

  Future<void> _submit() async {
    if (!(_formKey.currentState?.validate() ?? false)) return;
    final amt = num.tryParse(_amount.text.trim());
    if (amt == null || amt < 100) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Minimum withdrawal is ₹100')),
      );
      return;
    }
    setState(() => _submitting = true);
    final auth = context.read<AuthProvider>();
    try {
      await auth.api.post('/withdrawal-request', body: {'amount': amt});
      if (!mounted) return;
      _amount.clear();
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Withdrawal request submitted')),
      );
      await _boot();
    } on ApiException catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(e.message), backgroundColor: GtColors.danger),
      );
    } finally {
      if (mounted) setState(() => _submitting = false);
    }
  }

  void _scrollToForm() {
    final ctx = _formKeyScroll.currentContext;
    if (ctx != null) {
      Scrollable.ensureVisible(
        ctx,
        duration: const Duration(milliseconds: 280),
        curve: Curves.easeOut,
        alignment: 0.1,
      );
    }
    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (mounted) _amountFocus.requestFocus();
    });
  }

  @override
  Widget build(BuildContext context) {
    final wallet = context.watch<AuthProvider>().user?.totalBalance;
    final available = _withdrawable ?? wallet ?? 0;

    return RefreshIndicator(
      onRefresh: _boot,
      color: GtColors.accentDeep,
      child: CustomScrollView(
        physics: const AlwaysScrollableScrollPhysics(),
        slivers: [
          SliverToBoxAdapter(
            child: GtPageHero(
              eyebrow: 'Trader Wallet',
              title: 'Withdrawal Requests',
              subtitle: 'Withdraw funds & track your payout status',
              child: SizedBox(
                height: 44,
                child: ElevatedButton.icon(
                  onPressed: _scrollToForm,
                  style: ElevatedButton.styleFrom(backgroundColor: GtColors.info),
                  icon: const Icon(Icons.south_west_rounded, size: 18),
                  label: const Text('New withdrawal'),
                ),
              ),
            ),
          ),
          SliverPadding(
            padding: const EdgeInsets.fromLTRB(16, 14, 16, 28),
            sliver: SliverList.list(
              children: [
                if (_loading)
                  const Padding(
                    padding: EdgeInsets.all(32),
                    child: Center(child: CircularProgressIndicator()),
                  )
                else ...[
                  if (_error != null)
                    Padding(
                      padding: const EdgeInsets.only(bottom: 10),
                      child: Text(_error!, style: const TextStyle(color: GtColors.danger)),
                    ),
                  Row(
                    children: [
                      Expanded(
                        child: _balTile(
                          'Total Balance',
                          _inr.format(wallet ?? 0),
                          Icons.account_balance_wallet_outlined,
                          const Color(0xFFF1F5F9),
                          GtColors.ink,
                        ),
                      ),
                      const SizedBox(width: 10),
                      Expanded(
                        child: _balTile(
                          'Available',
                          _inr.format(available),
                          Icons.check_circle_outline,
                          GtColors.accentSoft,
                          GtColors.accentDeep,
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 12),
                  GtSectionCard(
                    key: _formKeyScroll,
                    child: Form(
                      key: _formKey,
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.stretch,
                        children: [
                          Text(
                            'New withdrawal',
                            style: GoogleFonts.inter(fontWeight: FontWeight.w800, fontSize: 15, color: GtColors.ink),
                          ),
                          const SizedBox(height: 12),
                          TextFormField(
                            controller: _amount,
                            focusNode: _amountFocus,
                            keyboardType: const TextInputType.numberWithOptions(decimal: true),
                            textInputAction: TextInputAction.done,
                            enableInteractiveSelection: true,
                            style: GtField.valueStyle,
                            cursorColor: GtColors.accentDeep,
                            onFieldSubmitted: (_) => _submit(),
                            validator: (v) {
                              final n = num.tryParse((v ?? '').trim());
                              if (n == null || n < 100) return 'Minimum ₹100';
                              return null;
                            },
                            decoration: GtField.decoration(
                              label: 'Amount (₹)',
                              helperText: 'Minimum ₹100 · credited to linked bank',
                              prefixIcon: const Icon(Icons.currency_rupee_rounded, size: 20),
                            ),
                          ),
                          const SizedBox(height: 12),
                          SizedBox(
                            height: 48,
                            child: ElevatedButton(
                              onPressed: _submitting ? null : _submit,
                              child: _submitting
                                  ? const SizedBox(
                                      width: 20,
                                      height: 20,
                                      child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white),
                                    )
                                  : const Text('Request withdrawal'),
                            ),
                          ),
                        ],
                      ),
                    ),
                  ),
                  const SizedBox(height: 18),
                  Text('Payout history', style: GoogleFonts.inter(fontWeight: FontWeight.w800, fontSize: 16)),
                  const SizedBox(height: 10),
                  if (_requests.isEmpty)
                    GtSectionCard(
                      child: Text('No withdrawal requests.', style: GoogleFonts.inter(color: GtColors.muted)),
                    )
                  else
                    ..._requests.take(15).map((r) {
                      final amt = r['amount'];
                      final st = (r['status'] ?? '—').toString();
                      final date = (r['created_at'] ?? '').toString();
                      final tx = (r['transaction_id'] ?? r['txn_id'] ?? '').toString();
                      final reason = (r['reject_reason'] ?? r['raject_reason'] ?? '').toString();
                      return Container(
                        margin: const EdgeInsets.only(bottom: 8),
                        padding: const EdgeInsets.all(14),
                        decoration: BoxDecoration(
                          color: Colors.white,
                          borderRadius: BorderRadius.circular(14),
                          border: Border.all(color: GtColors.line),
                        ),
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Row(
                              children: [
                                Expanded(
                                  child: Text(
                                    amt == null ? '—' : _inr.format(num.tryParse('$amt') ?? 0),
                                    style: GoogleFonts.inter(fontWeight: FontWeight.w800, fontSize: 16),
                                  ),
                                ),
                                GtStatusPill(st),
                              ],
                            ),
                            const SizedBox(height: 6),
                            if (tx.isNotEmpty)
                              Text('TX: $tx', style: GoogleFonts.inter(fontSize: 12, color: GtColors.muted))
                            else if (date.isNotEmpty)
                              Text(
                                date.length > 16 ? date.substring(0, 16).replaceFirst('T', ' ') : date,
                                style: GoogleFonts.inter(fontSize: 12, color: GtColors.muted),
                              ),
                            if (reason.isNotEmpty && reason != 'null') ...[
                              const SizedBox(height: 6),
                              Text(reason, style: GoogleFonts.inter(fontSize: 12.5, color: GtColors.danger)),
                            ],
                          ],
                        ),
                      );
                    }),
                ],
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _balTile(String label, String value, IconData icon, Color bg, Color fg) {
    return Container(
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: bg,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: GtColors.line),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Icon(icon, size: 16, color: fg),
              const SizedBox(width: 6),
              Text(label, style: GoogleFonts.inter(fontSize: 12, fontWeight: FontWeight.w600, color: GtColors.muted)),
            ],
          ),
          const SizedBox(height: 8),
          Text(value, style: GoogleFonts.inter(fontSize: 16, fontWeight: FontWeight.w800, color: fg)),
        ],
      ),
    );
  }
}
