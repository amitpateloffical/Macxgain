import 'package:flutter/material.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:intl/intl.dart';
import 'package:provider/provider.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../core/config.dart';
import '../../core/theme.dart';
import '../../providers/auth_provider.dart';
import '../auth/login_screen.dart';
import '../shell/main_shell.dart';
import 'profile_details_screen.dart';
import 'profile_kyc_screen.dart';
import 'profile_password_screen.dart';
import 'profile_segments_screen.dart';
import 'profile_support_screen.dart';
import 'profile_terms_screen.dart';
import 'profile_widgets.dart';

class ProfileScreen extends StatelessWidget {
  const ProfileScreen({super.key});

  void _push(BuildContext context, Widget page) {
    Navigator.of(context).push(MaterialPageRoute(builder: (_) => page));
  }

  String _initials(String? name) {
    final parts = (name ?? 'T').trim().split(RegExp(r'\s+'));
    final a = parts.isNotEmpty && parts[0].isNotEmpty ? parts[0][0] : 'T';
    final b = parts.length > 1 && parts[1].isNotEmpty ? parts[1][0] : '';
    return ('$a$b').toUpperCase();
  }

  @override
  Widget build(BuildContext context) {
    final auth = context.watch<AuthProvider>();
    final user = auth.user;
    final inr = NumberFormat.currency(locale: 'en_IN', symbol: '₹');

    return RefreshIndicator(
      onRefresh: () => auth.refreshBalance(),
      color: GtColors.accentDeep,
      child: CustomScrollView(
        physics: const AlwaysScrollableScrollPhysics(),
        slivers: [
          SliverAppBar(
            pinned: true,
            backgroundColor: GtColors.card,
            surfaceTintColor: Colors.transparent,
            foregroundColor: GtColors.ink,
            title: Text(
              'Account',
              style: GoogleFonts.inter(
                fontWeight: FontWeight.w800,
                fontSize: 18,
                color: GtColors.ink,
              ),
            ),
          ),
          SliverPadding(
            padding: const EdgeInsets.fromLTRB(16, 8, 16, 28),
            sliver: SliverList.list(
              children: [
                Container(
                  padding: const EdgeInsets.all(16),
                  decoration: BoxDecoration(
                    color: GtColors.card,
                    borderRadius: BorderRadius.circular(16),
                    border: Border.all(color: GtColors.line),
                  ),
                  child: Row(
                    children: [
                      Container(
                        width: 56,
                        height: 56,
                        alignment: Alignment.center,
                        decoration: const BoxDecoration(
                          shape: BoxShape.circle,
                          color: GtColors.accentDeep,
                        ),
                        child: Text(
                          _initials(user?.name),
                          style: GoogleFonts.inter(
                            color: Colors.white,
                            fontWeight: FontWeight.w800,
                            fontSize: 18,
                          ),
                        ),
                      ),
                      const SizedBox(width: 14),
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(
                              '${AppConfig.siteName.toUpperCase()} ACCOUNT',
                              style: GoogleFonts.inter(
                                fontSize: 11,
                                fontWeight: FontWeight.w800,
                                letterSpacing: 0.4,
                                color: GtColors.muted,
                              ),
                            ),
                            const SizedBox(height: 4),
                            Text(
                              user?.name ?? 'User',
                              style: GoogleFonts.inter(
                                fontSize: 18,
                                fontWeight: FontWeight.w800,
                                color: GtColors.ink,
                              ),
                            ),
                            const SizedBox(height: 3),
                            Text(
                              user?.email ?? '',
                              style: GoogleFonts.inter(
                                fontSize: 13.5,
                                fontWeight: FontWeight.w500,
                                color: GtColors.muted,
                              ),
                            ),
                            const SizedBox(height: 8),
                            Text(
                              'Wallet · ${inr.format(user?.totalBalance ?? 0)}',
                              style: GoogleFonts.inter(
                                fontSize: 13.5,
                                fontWeight: FontWeight.w800,
                                color: GtColors.accentDeep,
                              ),
                            ),
                          ],
                        ),
                      ),
                    ],
                  ),
                ),

                const ProfileGroupLabel('ACCOUNT & VERIFICATION'),
                ProfileMenuCard(
                  children: [
                    ProfileMenuItem(
                      icon: Icons.person_rounded,
                      iconBg: GtColors.infoSoft,
                      iconColor: GtColors.info,
                      title: 'Profile & Bank Details',
                      subtitle: 'Personal info, bank account & IFSC',
                      onTap: () => _push(context, const ProfileDetailsScreen()),
                    ),
                    ProfileMenuItem(
                      icon: Icons.badge_outlined,
                      iconBg: GtColors.accentSoft,
                      iconColor: GtColors.accentDeep,
                      title: 'KYC Documents',
                      subtitle: 'Aadhar, PAN & verification status',
                      onTap: () => _push(context, const ProfileKycScreen()),
                    ),
                    ProfileMenuItem(
                      icon: Icons.layers_outlined,
                      iconBg: GtColors.infoSoft,
                      iconColor: GtColors.info,
                      title: 'Trading Segments',
                      subtitle: 'Activate Equity, F&O, Commodity & Currency',
                      onTap: () => _push(context, const ProfileSegmentsScreen()),
                    ),
                  ],
                ),

                const ProfileGroupLabel('ACTIVITY & STATEMENTS'),
                ProfileMenuCard(
                  children: [
                    ProfileMenuItem(
                      icon: Icons.show_chart_rounded,
                      iconBg: GtColors.accentSoft,
                      iconColor: GtColors.accentDeep,
                      title: 'Orders & Trade Statement',
                      subtitle: 'Active positions, history & P&L',
                      onTap: () => MainShell.goTo(context, 1),
                    ),
                    ProfileMenuItem(
                      icon: Icons.account_balance_wallet_outlined,
                      iconBg: GtColors.infoSoft,
                      iconColor: GtColors.info,
                      title: 'Deposit History',
                      subtitle: 'Add funds & deposit ledger',
                      onTap: () => MainShell.goTo(context, 2),
                    ),
                    ProfileMenuItem(
                      icon: Icons.money_outlined,
                      iconBg: GtColors.warnSoft,
                      iconColor: GtColors.warn,
                      title: 'Withdrawal History',
                      subtitle: 'Payout requests & status',
                      onTap: () => MainShell.goTo(context, 3),
                    ),
                  ],
                ),

                const ProfileGroupLabel('HELP & SUPPORT'),
                ProfileMenuCard(
                  children: [
                    ProfileMenuItem(
                      icon: Icons.headset_mic_outlined,
                      iconBg: GtColors.accentSoft,
                      iconColor: GtColors.accentDeep,
                      title: 'Support',
                      subtitle: 'Email, call & WhatsApp helpdesk',
                      onTap: () => _push(context, const ProfileSupportScreen()),
                    ),
                  ],
                ),

                const ProfileGroupLabel('SECURITY & LEGAL'),
                ProfileMenuCard(
                  children: [
                    ProfileMenuItem(
                      icon: Icons.lock_outline_rounded,
                      iconBg: GtColors.infoSoft,
                      iconColor: GtColors.info,
                      title: 'Change Password',
                      subtitle: 'Update your login password',
                      onTap: () => _push(context, const ProfilePasswordScreen()),
                    ),
                    ProfileMenuItem(
                      icon: Icons.description_outlined,
                      iconBg: GtColors.accentSoft,
                      iconColor: GtColors.accentDeep,
                      title: 'Terms & Conditions',
                      subtitle: 'Platform rules, trading & risk policy',
                      onTap: () => _push(context, const ProfileTermsScreen()),
                    ),
                    ProfileMenuItem(
                      icon: Icons.phone_android_rounded,
                      iconBg: GtColors.infoSoft,
                      iconColor: GtColors.info,
                      title: 'Download Mobile App',
                      subtitle: 'Android APK — Good Trade',
                      trailing: const Icon(Icons.download_rounded, color: GtColors.muted, size: 20),
                      onTap: () async {
                        final uri = Uri.parse('https://good-trade.online/downloads/Good-Trade.apk');
                        await launchUrl(uri, mode: LaunchMode.externalApplication);
                      },
                    ),
                    ProfileMenuItem(
                      icon: Icons.logout_rounded,
                      iconBg: GtColors.dangerSoft,
                      iconColor: GtColors.danger,
                      title: 'Logout',
                      subtitle: 'Sign out of this device',
                      danger: true,
                      onTap: () async {
                        await auth.logout();
                        if (!context.mounted) return;
                        Navigator.of(context).pushAndRemoveUntil(
                          MaterialPageRoute(builder: (_) => const LoginScreen()),
                          (_) => false,
                        );
                      },
                    ),
                  ],
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }
}
