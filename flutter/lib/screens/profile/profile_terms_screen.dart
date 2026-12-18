import 'package:flutter/material.dart';
import 'package:google_fonts/google_fonts.dart';

import '../../core/config.dart';
import '../../core/theme.dart';
import '../../widgets/gt_ui.dart';
import 'profile_widgets.dart';

class ProfileTermsScreen extends StatelessWidget {
  const ProfileTermsScreen({super.key});

  static const _sections = [
    (
      '01',
      'Eligibility & Account Registration',
      'To open and operate a Good Trade account, you must be at least 18 years of age, an Indian resident legally competent to enter into a binding contract, and hold a valid bank account in your own name.',
      [
        'Each user is permitted to maintain only one active trading account.',
        'All registration details including full name, email address, and mobile number must be accurate and up to date.',
        'Accounts created with false or misleading information may be suspended without prior notice.',
      ],
    ),
    (
      '02',
      'KYC Verification & Bank Linking',
      'In compliance with regulatory and anti-money-laundering standards, users are required to complete Know Your Customer (KYC) verification by uploading clear copies of their Aadhar Card and PAN Card.',
      [
        'Bank account holder name must match the registered KYC name on your profile.',
        'Incorrect IFSC codes or mismatched bank details may lead to payout delays or rejection.',
        'Good Trade reserves the right to request re-verification if any document appears unclear or expired.',
      ],
    ),
    (
      '03',
      'Wallet Deposits & Verification',
      'Funds added via UPI, IMPS, NEFT, or RTGS must originate from your own bank account. Third-party transfers are strictly discouraged and may be held for manual review.',
      [
        'Every deposit request must include the exact paid amount and a clear payment receipt or screenshot.',
        'Wallet balance is credited after administrative verification of the transaction reference.',
        'Duplicate, edited, or fraudulent receipts will result in immediate rejection and account review.',
      ],
    ),
    (
      '04',
      'Withdrawals & Blocked Margin',
      'Users may request withdrawals up to their Available for Withdrawal balance. Funds deployed in open positions remain blocked until the trade is exited and settled.',
      [
        'Approved withdrawals are transferred directly to your registered bank account.',
        'Processing times depend on bank settlement windows and verification queues.',
        'Pending withdrawal requests can be edited or cancelled before approval.',
      ],
    ),
    (
      '05',
      'Trading Hours & Order Execution',
      'Live Indian equity and derivatives market sessions operate from 9:00 AM to 3:45 PM IST (Monday to Friday, excluding exchange holidays).',
      [
        'Live prices, P&L, and option chain values update via real-time market feeds during active hours.',
        'Orders executed or exited are logged with timestamp, lot size, unit price, and realized P&L.',
        'Network latency, exchange halts, or feed interruptions may affect execution prices.',
      ],
    ),
    (
      '06',
      'Market Risk & AI Trading Disclosure',
      'Trading in equities, futures, and options involves substantial risk of financial loss and is not suitable for every investor. Past performance does not guarantee future returns.',
      [
        'You are solely responsible for understanding the risks associated with leveraged and options products.',
        'Only allocate capital that you can afford to risk without affecting essential financial obligations.',
      ],
    ),
    (
      '07',
      'Prohibited Activities',
      'Users must not engage in wash trading, spoofing, automated scraping of platform APIs, chargeback abuse, or any activity that violates applicable Indian laws or exchange regulations.',
      <String>[],
    ),
    (
      '08',
      'Account Security & Privacy',
      'You are responsible for safeguarding your password, OTPs, and device access. Good Trade encrypts sensitive credentials and never asks for your password over phone or chat.',
      [
        'Update your password periodically from the Change Password section.',
        'Immediately log out from shared devices and report any suspicious activity to support.',
      ],
    ),
    (
      '09',
      'Amendments & Governing Law',
      'These terms may be updated periodically. Continued use of the platform after changes constitutes acceptance. These terms are governed by the laws of India.',
      <String>[],
    ),
  ];

  @override
  Widget build(BuildContext context) {
    return ProfileSubScaffold(
      title: 'Terms & Conditions',
      child: ListView(
        padding: const EdgeInsets.fromLTRB(16, 12, 16, 28),
        children: [
          GtPageHero(
            eyebrow: 'USER AGREEMENT',
            title: '${AppConfig.siteName} — Terms & Conditions',
            subtitle:
                'Please read these terms carefully before using our trading, wallet, and AI execution services.\nEffective: Dec 2026 · Version 2.4',
            safeTop: false,
          ),
          const SizedBox(height: 14),
          for (final s in _sections) ...[
            Padding(
              padding: const EdgeInsets.only(bottom: 10),
              child: GtSectionCard(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Row(
                      children: [
                        Container(
                          width: 28,
                          height: 28,
                          alignment: Alignment.center,
                          decoration: BoxDecoration(
                            color: GtColors.infoSoft,
                            borderRadius: BorderRadius.circular(8),
                          ),
                          child: Text(
                            s.$1,
                            style: GoogleFonts.inter(
                              fontSize: 11,
                              fontWeight: FontWeight.w800,
                              color: GtColors.info,
                            ),
                          ),
                        ),
                        const SizedBox(width: 10),
                        Expanded(
                          child: Text(
                            s.$2,
                            style: GoogleFonts.inter(fontWeight: FontWeight.w800, fontSize: 14.5),
                          ),
                        ),
                      ],
                    ),
                    const SizedBox(height: 8),
                    Text(s.$3, style: GoogleFonts.inter(fontSize: 13, height: 1.45, color: GtColors.ink)),
                    for (final bullet in s.$4) ...[
                      const SizedBox(height: 6),
                      Row(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          const Text('•  ', style: TextStyle(color: GtColors.muted)),
                          Expanded(
                            child: Text(
                              bullet,
                              style: GoogleFonts.inter(fontSize: 12.5, height: 1.4, color: GtColors.muted),
                            ),
                          ),
                        ],
                      ),
                    ],
                  ],
                ),
              ),
            ),
          ],
        ],
      ),
    );
  }
}
