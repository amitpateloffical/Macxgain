import 'dart:io';

import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:image_picker/image_picker.dart';
import 'package:intl/intl.dart';
import 'package:provider/provider.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../core/api_client.dart';
import '../../core/theme.dart';
import '../../providers/auth_provider.dart';
import '../../widgets/gt_ui.dart';

class DepositScreen extends StatefulWidget {
  const DepositScreen({super.key});

  @override
  State<DepositScreen> createState() => _DepositScreenState();
}

class _DepositScreenState extends State<DepositScreen> {
  final _amount = TextEditingController();
  final _picker = ImagePicker();
  final _inr = NumberFormat.currency(locale: 'en_IN', symbol: '₹');

  bool _loading = true;
  bool _submitting = false;
  String? _error;
  String? _upi;
  String? _holder;
  String? _barcodePath;
  String? _receiptPath;
  int? _chipAmount;
  List<Map<String, dynamic>> _requests = [];

  @override
  void initState() {
    super.initState();
    _boot();
  }

  @override
  void dispose() {
    _amount.dispose();
    super.dispose();
  }

  String? _storageUrl(String? path) {
    if (path == null || path.isEmpty) return null;
    if (path.startsWith('http')) return path;
    return 'https://good-trade.online/storage/$path';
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
        final primary = await auth.api.get('/payment-collector/primary');
        if (primary is Map) {
          final d = primary['data'] ?? primary;
          if (d is Map) {
            _upi = (d['qr_code'] ?? d['upi_id'] ?? d['upi'] ?? '').toString();
            _holder = (d['account_holder_name'] ?? d['account_holder'] ?? '').toString();
            _barcodePath = (d['barcode_image'] ?? d['qr_image'] ?? d['barcode'] ?? '').toString();
            if (_barcodePath!.isEmpty) _barcodePath = null;
          }
        }
      } catch (_) {}

      final list = await auth.api.get('/money-requests', query: {'page': '1'});
      _requests = _extractList(list);
    } on ApiException catch (e) {
      _error = e.message;
    } catch (e) {
      _error = e.toString();
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  List<Map<String, dynamic>> _extractList(dynamic raw) {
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
        for (final r in rows['data']) {
          if (r is Map) out.add(Map<String, dynamic>.from(r));
        }
      }
    }
    return out;
  }

  Future<void> _pickReceipt() async {
    final file = await _picker.pickImage(source: ImageSource.gallery, imageQuality: 85);
    if (file != null) setState(() => _receiptPath = file.path);
  }

  Future<void> _copy(String value, String label) async {
    await Clipboard.setData(ClipboardData(text: value));
    if (!mounted) return;
    ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text('$label copied')));
  }

  Future<void> _openUpi() async {
    final amt = num.tryParse(_amount.text.trim());
    final vpa = (_upi ?? '').trim();
    if (vpa.isEmpty) return;
    final params = <String, String>{
      'pa': vpa,
      'pn': (_holder?.isNotEmpty == true ? _holder! : 'Good Trade'),
      'cu': 'INR',
    };
    if (amt != null && amt > 0) params['am'] = amt.toStringAsFixed(2);
    final uri = Uri(scheme: 'upi', host: 'pay', queryParameters: params);
    if (!await launchUrl(uri, mode: LaunchMode.externalApplication) && mounted) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Could not open UPI app')),
      );
    }
  }

  Future<void> _submit() async {
    final amt = num.tryParse(_amount.text.trim());
    if (amt == null || amt <= 0) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Enter a valid amount')),
      );
      return;
    }
    if (_receiptPath == null) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Upload payment receipt')),
      );
      return;
    }

    setState(() => _submitting = true);
    final auth = context.read<AuthProvider>();
    try {
      await auth.api.postMultipart(
        '/money-requests',
        fields: {'amount': amt.toString()},
        fileField: 'image',
        filePath: _receiptPath!,
      );
      if (!mounted) return;
      _amount.clear();
      _receiptPath = null;
      _chipAmount = null;
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Deposit request submitted')),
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

  void _previewReceipt(String? path) {
    final url = _storageUrl(path);
    if (url == null) return;
    showDialog(
      context: context,
      barrierDismissible: true,
      builder: (ctx) {
        final maxW = MediaQuery.sizeOf(ctx).width - 48;
        final maxH = MediaQuery.sizeOf(ctx).height * 0.65;
        return Dialog(
          insetPadding: const EdgeInsets.symmetric(horizontal: 24, vertical: 40),
          backgroundColor: Colors.white,
          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
          child: SizedBox(
            width: maxW,
            height: maxH,
            child: Stack(
              children: [
                Positioned.fill(
                  child: Padding(
                    padding: const EdgeInsets.all(12),
                    child: InteractiveViewer(
                      minScale: 0.8,
                      maxScale: 4,
                      child: Center(
                        child: Image.network(
                          url,
                          fit: BoxFit.contain,
                          errorBuilder: (_, _, _) => Text(
                            'Could not load receipt',
                            style: GoogleFonts.inter(color: GtColors.muted),
                          ),
                        ),
                      ),
                    ),
                  ),
                ),
                Positioned(
                  top: 4,
                  right: 4,
                  child: IconButton(
                    onPressed: () => Navigator.of(ctx).pop(),
                    icon: const Icon(Icons.close_rounded),
                  ),
                ),
              ],
            ),
          ),
        );
      },
    );
  }

  Widget _boundedNetworkImage(String url, {double size = 180}) {
    return SizedBox(
      width: size,
      height: size,
      child: DecoratedBox(
        decoration: BoxDecoration(
          color: GtColors.bg,
          borderRadius: BorderRadius.circular(12),
          border: Border.all(color: GtColors.line),
        ),
        child: ClipRRect(
          borderRadius: BorderRadius.circular(12),
          child: Image.network(
            url,
            fit: BoxFit.contain,
            width: size,
            height: size,
            loadingBuilder: (context, child, progress) {
              if (progress == null) return child;
              return const Center(
                child: SizedBox(
                  width: 22,
                  height: 22,
                  child: CircularProgressIndicator(strokeWidth: 2),
                ),
              );
            },
            errorBuilder: (_, _, _) => Center(
              child: Text('QR unavailable', style: GoogleFonts.inter(color: GtColors.muted, fontSize: 12)),
            ),
          ),
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final bal = context.watch<AuthProvider>().user?.totalBalance;
    final qrUrl = _storageUrl(_barcodePath);

    return RefreshIndicator(
      onRefresh: _boot,
      color: GtColors.accentDeep,
      child: CustomScrollView(
        physics: const AlwaysScrollableScrollPhysics(),
        slivers: [
          SliverToBoxAdapter(
            child: GtPageHero(
              eyebrow: 'Trader Wallet',
              title: 'Add Funds',
              subtitle: 'Pay via UPI and submit receipt for credit',
              child: Text(
                'Balance ${_inr.format(bal ?? 0)}',
                style: GoogleFonts.inter(
                  fontSize: 15,
                  fontWeight: FontWeight.w800,
                  color: GtColors.accentDeep,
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
                  GtSectionCard(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text('Payment details', style: GoogleFonts.inter(fontWeight: FontWeight.w800, fontSize: 15)),
                        const SizedBox(height: 12),
                        if (qrUrl != null) ...[
                          Center(child: _boundedNetworkImage(qrUrl, size: 180)),
                          const SizedBox(height: 14),
                        ],
                        if (_holder?.isNotEmpty == true) ...[
                          Text('Account holder', style: GoogleFonts.inter(fontSize: 12, color: GtColors.muted)),
                          const SizedBox(height: 2),
                          Row(
                            children: [
                              Expanded(
                                child: Text(_holder!, style: GoogleFonts.inter(fontWeight: FontWeight.w700)),
                              ),
                              IconButton(
                                onPressed: () => _copy(_holder!, 'Account holder'),
                                icon: const Icon(Icons.copy_rounded, size: 18),
                              ),
                            ],
                          ),
                        ],
                        if (_upi?.isNotEmpty == true) ...[
                          const SizedBox(height: 6),
                          Text('UPI ID', style: GoogleFonts.inter(fontSize: 12, color: GtColors.muted)),
                          Row(
                            children: [
                              Expanded(
                                child: Text(
                                  _upi!,
                                  style: const TextStyle(
                                    fontFamily: 'monospace',
                                    fontWeight: FontWeight.w800,
                                    fontSize: 14,
                                  ),
                                ),
                              ),
                              IconButton(
                                onPressed: () => _copy(_upi!, 'UPI ID'),
                                icon: const Icon(Icons.copy_rounded, size: 18),
                              ),
                            ],
                          ),
                          const SizedBox(height: 8),
                          SizedBox(
                            width: double.infinity,
                            height: 46,
                            child: ElevatedButton.icon(
                              onPressed: _openUpi,
                              style: ElevatedButton.styleFrom(backgroundColor: GtColors.info),
                              icon: const Icon(Icons.account_balance_wallet_outlined),
                              label: const Text('Open UPI App'),
                            ),
                          ),
                        ],
                        if ((_upi == null || _upi!.isEmpty) && qrUrl == null)
                          Text('Payment details not configured yet.',
                              style: GoogleFonts.inter(color: GtColors.muted)),
                      ],
                    ),
                  ),
                  const SizedBox(height: 12),
                  GtSectionCard(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.stretch,
                      children: [
                        Text('Create money request', style: GoogleFonts.inter(fontWeight: FontWeight.w800, fontSize: 15)),
                        const SizedBox(height: 12),
                        GtField(
                          controller: _amount,
                          label: 'Amount (₹)',
                          keyboardType: const TextInputType.numberWithOptions(decimal: true),
                          onChanged: (_) => setState(() => _chipAmount = null),
                          prefixIcon: const Icon(Icons.currency_rupee),
                        ),
                        const SizedBox(height: 10),
                        GtAmountChips(
                          amounts: const [10000, 20000, 50000, 80000],
                          selected: _chipAmount,
                          onSelected: (a) {
                            setState(() {
                              _chipAmount = a;
                              _amount.text = '$a';
                            });
                          },
                        ),
                        const SizedBox(height: 12),
                        if (_receiptPath != null) ...[
                          SizedBox(
                            height: 140,
                            width: double.infinity,
                            child: DecoratedBox(
                              decoration: BoxDecoration(
                                color: GtColors.bg,
                                borderRadius: BorderRadius.circular(10),
                                border: Border.all(color: GtColors.line),
                              ),
                              child: ClipRRect(
                                borderRadius: BorderRadius.circular(10),
                                child: Image.file(
                                  File(_receiptPath!),
                                  fit: BoxFit.cover,
                                  width: double.infinity,
                                  height: 140,
                                  errorBuilder: (_, _, _) => Center(
                                    child: Text(
                                      'Receipt preview unavailable',
                                      style: GoogleFonts.inter(color: GtColors.muted, fontSize: 12),
                                    ),
                                  ),
                                ),
                              ),
                            ),
                          ),
                          const SizedBox(height: 8),
                        ],
                        OutlinedButton.icon(
                          onPressed: _pickReceipt,
                          icon: const Icon(Icons.receipt_long_outlined),
                          label: Text(_receiptPath == null ? 'Upload receipt' : 'Change receipt'),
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
                                : const Text('Submit request'),
                          ),
                        ),
                      ],
                    ),
                  ),
                  const SizedBox(height: 18),
                  Text('Deposit history', style: GoogleFonts.inter(fontWeight: FontWeight.w800, fontSize: 16)),
                  const SizedBox(height: 10),
                  if (_requests.isEmpty)
                    GtSectionCard(
                      child: Text('No requests yet.', style: GoogleFonts.inter(color: GtColors.muted)),
                    )
                  else
                    ..._requests.take(15).map((r) {
                      final amt = r['amount'];
                      final st = (r['status'] ?? '—').toString();
                      final date = (r['created_at'] ?? '').toString();
                      final img = r['image_path']?.toString();
                      return Container(
                        margin: const EdgeInsets.only(bottom: 8),
                        padding: const EdgeInsets.all(14),
                        decoration: BoxDecoration(
                          color: Colors.white,
                          borderRadius: BorderRadius.circular(14),
                          border: Border.all(color: GtColors.line),
                        ),
                        child: Row(
                          children: [
                            Expanded(
                              child: Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  Text(
                                    amt == null ? '—' : _inr.format(num.tryParse('$amt') ?? 0),
                                    style: GoogleFonts.inter(fontWeight: FontWeight.w800, fontSize: 16),
                                  ),
                                  if (date.isNotEmpty)
                                    Text(
                                      date.length > 16 ? date.substring(0, 16).replaceFirst('T', ' ') : date,
                                      style: GoogleFonts.inter(fontSize: 12, color: GtColors.muted),
                                    ),
                                ],
                              ),
                            ),
                            if (img != null && img.isNotEmpty)
                              IconButton(
                                onPressed: () => _previewReceipt(img),
                                icon: const Icon(Icons.image_outlined, size: 20),
                              ),
                            GtStatusPill(st),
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
}
