<template>
    <div class="profile-tabs-container gt-profile-mobile">
      <div class="gt-prof-shell">
        <!-- Main Mobile App Account Menu -->
        <template v-if="activeView === 'menu'">
          <div class="gt-prof-hero">
            <div class="gt-prof-user-row">
              <div class="gt-prof-avatar">
                {{ userInitials }}
              </div>
              <div class="gt-prof-user-info">
                <div class="gt-prof-eyebrow">{{ siteName.toUpperCase() }} ACCOUNT</div>
                <h1 class="gt-prof-title">{{ userName }}</h1>
                <p class="gt-prof-sub">{{ userEmail }}</p>
              </div>
            </div>
          </div>

          <!-- Account & KYC Group -->
          <div class="gt-pm-group-label">ACCOUNT &amp; VERIFICATION</div>
          <div class="gt-pm-card">
            <button type="button" class="gt-pm-item" @click="$router.push('/profile/details')">
              <span class="gt-pm-icon is-blue"><i class="fas fa-user"></i></span>
              <span class="gt-pm-text">
                <strong>Profile &amp; Bank Details</strong>
                <small>Personal info, bank account &amp; IFSC</small>
              </span>
              <i class="fas fa-chevron-right gt-pm-chev"></i>
            </button>

            <button type="button" class="gt-pm-item" @click="$router.push('/profile/kyc')">
              <span class="gt-pm-icon is-emerald"><i class="fas fa-id-card"></i></span>
              <span class="gt-pm-text">
                <strong>KYC Documents</strong>
                <small>Aadhar, PAN &amp; verification status</small>
              </span>
              <i class="fas fa-chevron-right gt-pm-chev"></i>
            </button>

            <button type="button" class="gt-pm-item" @click="$router.push('/profile/segments')">
              <span class="gt-pm-icon is-indigo"><i class="fas fa-layer-group"></i></span>
              <span class="gt-pm-text">
                <strong>Trading Segments</strong>
                <small>Activate Equity, F&amp;O, Commodity &amp; Currency</small>
              </span>
              <i class="fas fa-chevron-right gt-pm-chev"></i>
            </button>
          </div>

          <!-- Activity & Statements Group -->
          <div class="gt-pm-group-label">ACTIVITY &amp; STATEMENTS</div>
          <div class="gt-pm-card">
            <button type="button" class="gt-pm-item" @click="$router.push('/user/orders')">
              <span class="gt-pm-icon is-indigo"><i class="fas fa-chart-line"></i></span>
              <span class="gt-pm-text">
                <strong>Orders &amp; Trade Statement</strong>
                <small>Active positions, history &amp; P&amp;L</small>
              </span>
              <i class="fas fa-chevron-right gt-pm-chev"></i>
            </button>

            <button type="button" class="gt-pm-item" @click="$router.push('/MoneyRequest')">
              <span class="gt-pm-icon is-cyan"><i class="fas fa-wallet"></i></span>
              <span class="gt-pm-text">
                <strong>Deposit History</strong>
                <small>Add funds &amp; deposit ledger</small>
              </span>
              <i class="fas fa-chevron-right gt-pm-chev"></i>
            </button>

            <button type="button" class="gt-pm-item" @click="$router.push('/Withdrawal/Request')">
              <span class="gt-pm-icon is-amber"><i class="fas fa-money-bill-transfer"></i></span>
              <span class="gt-pm-text">
                <strong>Withdrawal History</strong>
                <small>Payout requests &amp; status</small>
              </span>
              <i class="fas fa-chevron-right gt-pm-chev"></i>
            </button>
          </div>

          <!-- Help & Support -->
          <div class="gt-pm-group-label">HELP &amp; SUPPORT</div>
          <div class="gt-pm-card">
            <button type="button" class="gt-pm-item" @click="$router.push('/profile/support')">
              <span class="gt-pm-icon is-emerald"><i class="fas fa-headset"></i></span>
              <span class="gt-pm-text">
                <strong>Support</strong>
                <small>Email, call &amp; WhatsApp helpdesk</small>
              </span>
              <i class="fas fa-chevron-right gt-pm-chev"></i>
            </button>
          </div>

          <!-- Security & Legal Group -->
          <div class="gt-pm-group-label">SECURITY &amp; LEGAL</div>
          <div class="gt-pm-card">
            <button type="button" class="gt-pm-item" @click="$router.push('/profile/password')">
              <span class="gt-pm-icon is-purple"><i class="fas fa-lock"></i></span>
              <span class="gt-pm-text">
                <strong>Change Password</strong>
                <small>Update your login password</small>
              </span>
              <i class="fas fa-chevron-right gt-pm-chev"></i>
            </button>

            <button type="button" class="gt-pm-item" @click="$router.push('/profile/terms')">
              <span class="gt-pm-icon is-blue"><i class="fas fa-file-contract"></i></span>
              <span class="gt-pm-text">
                <strong>Terms &amp; Conditions</strong>
                <small>Platform rules, trading &amp; risk policy</small>
              </span>
              <i class="fas fa-chevron-right gt-pm-chev"></i>
            </button>

            <a
              class="gt-pm-item"
              href="/downloads/Good-Trade.apk"
              download="Good-Trade.apk"
            >
              <span class="gt-pm-icon is-emerald"><i class="fas fa-mobile-screen-button"></i></span>
              <span class="gt-pm-text">
                <strong>Download Mobile App</strong>
                <small>Android APK — Good Trade</small>
              </span>
              <i class="fas fa-download gt-pm-chev"></i>
            </a>

            <button type="button" class="gt-pm-item is-danger" @click="logout">
              <span class="gt-pm-icon is-red"><i class="fas fa-right-from-bracket"></i></span>
              <span class="gt-pm-text">
                <strong>Logout</strong>
                <small>Sign out of this device</small>
              </span>
              <i class="fas fa-chevron-right gt-pm-chev"></i>
            </button>
          </div>
        </template>

        <!-- Sub-page View with Back Bar -->
        <template v-else>
          <div class="gt-pm-subbar">
            <button type="button" class="gt-pm-back" @click="$router.push('/profile')">
              <i class="fas fa-arrow-left"></i>
            </button>
            <div class="gt-pm-subbar-title">
              {{ activeViewTitle }}
            </div>
          </div>

          <div class="gt-prof-body">
            <GeneralTab v-if="activeView === 'details' || activeView === 'kyc'" :userId="resolvedUserId" :section="activeView" />
            <ChangePasswordTab v-else-if="activeView === 'password'" :userId="resolvedUserId" />
            <div v-else-if="activeView === 'segments'" class="gt-terms-wrap">
              <div class="gt-terms-banner">
                <div class="gt-terms-badge"><i class="fas fa-layer-group"></i> TRADING SEGMENTS</div>
                <h4>Activate Market Segments</h4>
                <p>Request activation for the segments you want to trade in. Once approved, trading is enabled immediately.</p>
              </div>

              <div v-if="segmentsLoading" class="profile-card" style="text-align:center;color:#64748b;">
                <i class="fas fa-spinner fa-spin"></i> Loading segments...
              </div>
              <div v-else v-for="seg in segmentCards" :key="seg.key" class="gt-terms-card" style="display:flex;align-items:center;justify-content:space-between;gap:12px;">
                <div style="display:flex;align-items:center;gap:12px;min-width:0;">
                  <span class="gt-pm-icon" :class="seg.color"><i :class="seg.icon"></i></span>
                  <div style="min-width:0;">
                    <div style="font-size:14.5px;font-weight:800;color:#0f172a;">{{ seg.title }}</div>
                    <div style="font-size:11.5px;color:#64748b;">{{ seg.desc }}</div>
                    <div v-if="seg.status === 'rejected' && seg.reject_reason" style="font-size:11px;color:#dc2626;margin-top:2px;">
                      {{ seg.reject_reason }}
                    </div>
                  </div>
                </div>
                <div style="flex-shrink:0;">
                  <span v-if="seg.status === 'approved'" style="display:inline-block;padding:5px 10px;border-radius:999px;background:#d1fae5;color:#047857;font-size:11px;font-weight:800;">
                    ACTIVE
                  </span>
                  <span v-else-if="seg.status === 'pending'" style="display:inline-block;padding:5px 10px;border-radius:999px;background:#fef3c7;color:#b45309;font-size:11px;font-weight:800;">
                    PENDING
                  </span>
                  <button
                    v-else
                    type="button"
                    class="gt-kyc-edit-btn"
                    :disabled="requestingSeg === seg.key"
                    @click="submitSegmentRequest(seg.key)"
                  >
                    {{ requestingSeg === seg.key ? '...' : (seg.status === 'rejected' ? 'Re-apply' : 'Activate') }}
                  </button>
                </div>
              </div>
            </div>
            <div v-else-if="activeView === 'support'" class="gt-sup-app">
              <div v-if="supportLoading" class="gt-sup-app-loading">
                <i class="fas fa-spinner fa-spin"></i>
                <span>Loading...</span>
              </div>
              <SupportTicketsPanel
                v-else
                :emails="supportEmails"
                :phones="supportPhones"
                :whatsapp="supportWhatsapp"
              />
            </div>

            <div v-else-if="activeView === 'terms'" class="gt-terms-wrap">
              <!-- Legal Hero Banner -->
              <div class="gt-terms-banner">
                <div class="gt-terms-badge"><i class="fas fa-shield-check"></i> USER AGREEMENT</div>
                <h4>{{ siteName }} — Terms &amp; Conditions</h4>
                <p>Please read these terms carefully before using our trading, wallet, and AI execution services.</p>
                <div class="gt-terms-meta">
                  <span><i class="fas fa-calendar"></i> Effective: Dec 2026</span>
                  <span><i class="fas fa-file-signature"></i> Version 2.4</span>
                </div>
              </div>

              <!-- Detailed Sections -->
              <div class="gt-terms-card">
                <div class="gt-terms-head">
                  <span class="gt-terms-num">01</span>
                  <h5>Eligibility &amp; Account Registration</h5>
                </div>
                <p>To open and operate a {{ siteName }} account, you must be at least 18 years of age, an Indian resident legally competent to enter into a binding contract, and hold a valid bank account in your own name.</p>
                <ul>
                  <li>Each user is permitted to maintain only one active trading account.</li>
                  <li>All registration details including full name, email address, and mobile number must be accurate and up to date.</li>
                  <li>Accounts created with false or misleading information may be suspended without prior notice.</li>
                </ul>
              </div>

              <div class="gt-terms-card">
                <div class="gt-terms-head">
                  <span class="gt-terms-num">02</span>
                  <h5>KYC Verification &amp; Bank Linking</h5>
                </div>
                <p>In compliance with regulatory and anti-money-laundering standards, users are required to complete Know Your Customer (KYC) verification by uploading clear copies of their Aadhar Card and PAN Card.</p>
                <ul>
                  <li>Bank account holder name must match the registered KYC name on your {{ siteName }} profile.</li>
                  <li>Incorrect IFSC codes or mismatched bank details may lead to payout delays or rejection.</li>
                  <li>{{ siteName }} reserves the right to request re-verification if any document appears unclear or expired.</li>
                </ul>
              </div>

              <div class="gt-terms-card">
                <div class="gt-terms-head">
                  <span class="gt-terms-num">03</span>
                  <h5>Wallet Deposits &amp; Verification</h5>
                </div>
                <p>Funds added via UPI, IMPS, NEFT, or RTGS must originate from your own bank account. Third-party transfers are strictly discouraged and may be held for manual review.</p>
                <ul>
                  <li>Every deposit request must include the exact paid amount and a clear payment receipt or screenshot.</li>
                  <li>Wallet balance is credited after administrative verification of the transaction reference.</li>
                  <li>Duplicate, edited, or fraudulent receipts will result in immediate rejection and account review.</li>
                </ul>
              </div>

              <div class="gt-terms-card">
                <div class="gt-terms-head">
                  <span class="gt-terms-num">04</span>
                  <h5>Withdrawals &amp; Blocked Margin</h5>
                </div>
                <p>Users may request withdrawals up to their <strong>Available for Withdrawal</strong> balance at any time. Funds currently deployed in open positions remain blocked until the trade is exited and settled.</p>
                <ul>
                  <li>Approved withdrawals are transferred directly to your registered bank account.</li>
                  <li>Processing times depend on bank settlement windows and verification queues.</li>
                  <li>Pending withdrawal requests can be edited or cancelled before approval.</li>
                </ul>
              </div>

              <div class="gt-terms-card">
                <div class="gt-terms-head">
                  <span class="gt-terms-num">05</span>
                  <h5>Trading Hours &amp; Order Execution</h5>
                </div>
                <p>Live Indian equity and derivatives market sessions operate from <strong>9:00 AM to 3:45 PM IST</strong> (Monday to Friday, excluding exchange holidays).</p>
                <ul>
                  <li>Live prices, P&amp;L, and option chain values update via real-time market feeds during active hours.</li>
                  <li>Orders executed or exited are logged with timestamp, lot size, unit price, and realized P&amp;L.</li>
                  <li>Network latency, exchange halts, or feed interruptions may affect execution prices.</li>
                </ul>
              </div>

              <div class="gt-terms-card is-warn">
                <div class="gt-terms-head">
                  <span class="gt-terms-num">06</span>
                  <h5>Market Risk &amp; AI Trading Disclosure</h5>
                </div>
                <p>Trading in equities, futures, and options involves substantial risk of financial loss and is not suitable for every investor. Past performance of any strategy or AI-assisted trade does not guarantee future returns.</p>
                <ul>
                  <li>You are solely responsible for understanding the risks associated with leveraged and options products.</li>
                  <li>Only allocate capital that you can afford to risk without affecting essential financial obligations.</li>
                </ul>
              </div>

              <div class="gt-terms-card">
                <div class="gt-terms-head">
                  <span class="gt-terms-num">07</span>
                  <h5>Prohibited Activities</h5>
                </div>
                <p>Users must not engage in wash trading, spoofing, automated scraping of platform APIs, chargeback abuse, or any activity that violates applicable Indian laws or exchange regulations.</p>
              </div>

              <div class="gt-terms-card">
                <div class="gt-terms-head">
                  <span class="gt-terms-num">08</span>
                  <h5>Account Security &amp; Privacy</h5>
                </div>
                <p>You are responsible for safeguarding your password, OTPs, and device access. {{ siteName }} encrypts sensitive credentials and never asks for your password over phone or chat.</p>
                <ul>
                  <li>Update your password periodically from the <strong>Change Password</strong> section.</li>
                  <li>Immediately log out from shared devices and report any suspicious activity to support.</li>
                </ul>
              </div>

              <div class="gt-terms-card">
                <div class="gt-terms-head">
                  <span class="gt-terms-num">09</span>
                  <h5>Amendments &amp; Governing Law</h5>
                </div>
                <p>{{ siteName }} may update these Terms &amp; Conditions from time to time to reflect regulatory or product changes. Continued use of the platform constitutes acceptance of the revised terms. All disputes are governed by the laws of India.</p>
              </div>

              <a
                class="gt-terms-card gt-apk-card"
                href="/downloads/Good-Trade.apk"
                download="Good-Trade.apk"
              >
                <div class="gt-terms-head">
                  <span class="gt-terms-num"><i class="fas fa-mobile-screen-button"></i></span>
                  <h5>Download Mobile App</h5>
                </div>
                <p>Get the {{ siteName }} Android app (APK). Tap to download and install on your phone.</p>
                <span class="gt-apk-btn"><i class="fas fa-download"></i> Download Good-Trade.apk</span>
              </a>
            </div>
          </div>
        </template>
      </div>
    </div>
  </template>
  
  <script>
  import axios from '@axios';
  import Swal from 'sweetalert2';
  import GeneralTab from './GeneralTab.vue'; 
  import ChangePasswordTab from './ChangePasswordTab.vue';
  import SupportTicketsPanel from '../../components/SupportTicketsPanel.vue';
  import { useBranding, loadBranding } from '../../branding';
  
  export default {
    props: {
      // Optional when used as a route page — falls back to logged-in user from localStorage
      userId: {
        type: [String, Number],
        required: false,
        default: null
      }
    },
    components: {
      GeneralTab,
      ChangePasswordTab,
      SupportTicketsPanel
    },
    setup() {
      const { siteName, siteLogoUrl } = useBranding();
      loadBranding();
      return { siteName, siteLogoUrl };
    },
    data() {
      let parsed = {};
      try {
        parsed = JSON.parse(localStorage.getItem('userData') || '{}') || {};
      } catch (e) {
        parsed = {};
      }
      return {
        userName: parsed.name || 'Trader',
        userEmail: parsed.email || '',
        segmentsLoading: false,
        requestingSeg: null,
        segmentMap: {},
        supportLoading: false,
        supportEmails: [],
        supportPhones: [],
        supportWhatsapp: []
      };
    },
    watch: {
      activeView: {
        immediate: true,
        handler(val) {
          this.$nextTick(() => {
            window.scrollTo({ top: 0, left: 0, behavior: 'auto' });
            document.documentElement.scrollTop = 0;
            document.body.scrollTop = 0;
            document.querySelectorAll('.main_content_screen, .gt-prof-shell, .profile-tabs-container').forEach((el) => {
              el.scrollTop = 0;
            });
          });
          if (val === 'segments') {
            this.loadMySegments();
          }
          if (val === 'support') {
            this.loadSupportContacts();
          }
        }
      }
    },
    computed: {
      /** Prop when parent passes it; otherwise logged-in user id (route usage). */
      resolvedUserId() {
        if (this.userId != null && this.userId !== '') {
          return String(this.userId);
        }
        try {
          const u = JSON.parse(localStorage.getItem('userData') || '{}') || {};
          const id = u.id || u.user_id || null;
          return id != null ? String(id) : '';
        } catch (e) {
          return '';
        }
      },
      activeView() {
        return (this.$route && this.$route.meta && this.$route.meta.profileSection) || 'menu';
      },
      userInitials() {
        const parts = (this.userName || 'T').trim().split(/\s+/);
        return ((parts[0]?.[0] || '') + (parts[1]?.[0] || '')).toUpperCase() || 'T';
      },
      hasSupportContacts() {
        return this.supportEmails.length || this.supportPhones.length || this.supportWhatsapp.length;
      },
      activeViewTitle() {
        if (this.activeView === 'details') return 'Profile & Bank Details';
        if (this.activeView === 'kyc') return 'KYC Documents';
        if (this.activeView === 'segments') return 'Trading Segments';
        if (this.activeView === 'support') return 'Support';
        if (this.activeView === 'password') return 'Change Password';
        if (this.activeView === 'terms') return 'Terms & Conditions';
        return 'Account';
      },
      segmentCards() {
        const defs = [
          { key: 'EQUITY', title: 'NSE / BSE Equity', desc: 'Cash delivery & intraday stocks', icon: 'fas fa-chart-line', color: 'is-blue' },
          { key: 'FNO', title: 'F&O (Futures & Options)', desc: 'NIFTY, BANKNIFTY & stock options', icon: 'fas fa-bolt', color: 'is-indigo' },
          { key: 'COMMODITY', title: 'Commodity (MCX)', desc: 'Gold, Silver, Crude Oil & Natural Gas', icon: 'fas fa-coins', color: 'is-amber' },
          { key: 'CURRENCY', title: 'Currency (CDS)', desc: 'USDINR, EURINR & GBPINR pairs', icon: 'fas fa-globe', color: 'is-emerald' }
        ];
        return defs.map(d => ({
          ...d,
          status: (this.segmentMap[d.key] && this.segmentMap[d.key].status) || 'inactive',
          reject_reason: (this.segmentMap[d.key] && this.segmentMap[d.key].reject_reason) || null
        }));
      }
    },
    methods: {
      whatsappLink(phone) {
        const digits = String(phone || '').replace(/\D/g, '');
        return `https://wa.me/${digits}`;
      },
      async loadSupportContacts() {
        this.supportLoading = true;
        try {
          const res = await axios.get('/support-contacts');
          const data = res.data?.data || {};
          this.supportEmails = Array.isArray(data.emails) ? data.emails : [];
          this.supportPhones = Array.isArray(data.phones) ? data.phones : [];
          this.supportWhatsapp = Array.isArray(data.whatsapp) ? data.whatsapp : [];
        } catch (e) {
          this.supportEmails = [];
          this.supportPhones = [];
          this.supportWhatsapp = [];
        } finally {
          this.supportLoading = false;
        }
      },
      async loadMySegments() {
        this.segmentsLoading = true;
        try {
          const res = await axios.get('/segment-requests/my');
          const map = {};
          (res.data?.data || []).forEach(r => { map[r.segment] = r; });
          this.segmentMap = map;
        } catch (e) {
          // ignore
        } finally {
          this.segmentsLoading = false;
        }
      },
      async submitSegmentRequest(segment) {
        const segObj = this.segmentCards.find(s => s.key === segment);
        const label = segObj ? segObj.title : segment;
        const confirm = await Swal.fire({
          title: `Activate ${label}?`,
          text: `Are you sure you want to request activation for ${label}?`,
          icon: 'question',
          showCancelButton: true,
          confirmButtonText: 'Yes, Activate',
          confirmButtonColor: '#2563eb',
          cancelButtonText: 'Cancel'
        });
        if (!confirm.isConfirmed) return;

        this.requestingSeg = segment;
        try {
          const res = await axios.post('/segment-requests', { segment });
          if (res.data?.success) {
            await this.loadMySegments();
            Swal.fire({
              icon: 'success',
              title: 'Request Submitted!',
              text: `${label} activation request has been sent for verification.`,
              timer: 2000,
              showConfirmButton: false
            });
          } else {
            Swal.fire('Error', res.data?.message || 'Failed to submit request', 'error');
          }
        } catch (e) {
          Swal.fire('Error', e?.response?.data?.message || 'Failed to submit request', 'error');
        } finally {
          this.requestingSeg = null;
        }
      },
      logout() {
        // Direct logout without confirmation
        localStorage.removeItem("userData");
        localStorage.removeItem("access_token");
        localStorage.removeItem("token");
        localStorage.removeItem("auth_token");
        localStorage.removeItem("user");
        
        // Clear session storage
        sessionStorage.clear();
        
        // Redirect using router
        this.$router.push({ name: "login" });
      }
    }
  };
  </script>
  
  <style scoped>
  /* Modern Profile Tabs Container */
  .profile-tabs-container {
    background: linear-gradient(135deg, #0d0d1a 0%, #1a1a2e 100%);
    min-height: 100vh;
    padding: 0;
  }
  
  .tabs-wrapper {
    max-width: 1200px;
    margin: 0 auto;
    padding: 20px;
  }
  
  /* Tabs Header Layout */
  .tabs-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 20px;
    margin-bottom: 20px;
  }
  
  /* Modern Tab Navigation */
  .modern-nav-tabs {
    justify-content: center !important;
    border-bottom: 1px solid rgba(255, 255, 255, 0.1) !important;
    margin-bottom: 0 !important;
    padding-bottom: 20px;
    flex: 1;
  }
  
  /* Logout Section */
  .logout-section {
    display: flex;
    align-items: flex-start;
    padding-top: 8px;
  }
  
  .logout-btn {
    display: flex;
    align-items: center;
    gap: 8px;
    background: linear-gradient(135deg, #ff4757, #ff3742) !important;
    border: none;
    color: white;
    font-weight: 600;
    padding: 12px 20px;
    border-radius: 12px;
    cursor: pointer;
    transition: all 0.3s ease;
    font-size: 14px;
    white-space: nowrap;
  }
  
  .logout-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 25px rgba(255, 71, 87, 0.4);
    background: linear-gradient(135deg, #ff3742, #ff2d3a) !important;
  }
  
  .logout-btn:active {
    transform: translateY(0);
  }
  
  .logout-btn svg {
    transition: transform 0.3s ease;
  }
  
  .logout-btn:hover svg {
    transform: translateX(2px);
  }
  
  /* Tab Pills Styling */
  :deep(.nav-pills .nav-link) {
    background: rgba(255, 255, 255, 0.1) !important;
    border: 1px solid rgba(255, 255, 255, 0.2) !important;
    color: #9ca3af !important;
    font-weight: 600 !important;
    padding: 12px 24px !important;
    margin: 0 8px !important;
    border-radius: 12px !important;
    transition: all 0.3s ease !important;
  }
  
  :deep(.nav-pills .nav-link:hover) {
    background: rgba(0, 255, 128, 0.1) !important;
    border-color: rgba(0, 255, 128, 0.3) !important;
    color: #00ff80 !important;
    transform: translateY(-2px);
  }
  
  :deep(.nav-pills .nav-link.active) {
    background: linear-gradient(135deg, #00ff80, #00cc66) !important;
    border-color: transparent !important;
    color: #0d0d1a !important;
    box-shadow: 0 4px 15px rgba(0, 255, 128, 0.3) !important;
  }
  
  /* Tab Content */
  :deep(.tab-content) {
    background: transparent !important;
    border: none !important;
    padding: 0 !important;
    margin-top: 0 !important;
  }
  
  /* Enhanced Responsive Design */
  
  /* Large Tablets and Small Desktops */
  @media (max-width: 1024px) {
    .tabs-wrapper {
      padding: 18px;
    }
  }
  
  /* Tablets */
  @media (max-width: 768px) {
    .tabs-wrapper {
      padding: 15px;
    }
    
    .tabs-header {
      flex-direction: column;
      align-items: center;
      gap: 15px;
    }
    
    .modern-nav-tabs {
      flex-direction: column !important;
      align-items: center !important;
      width: 100%;
    }
    
    .logout-section {
      width: 100%;
      justify-content: center;
      padding-top: 0;
    }
    
    .logout-btn {
      width: 100%;
      max-width: 300px;
      justify-content: center;
      padding: 14px 20px;
      font-size: 16px;
    }
    
    :deep(.nav-pills .nav-link) {
      width: 100% !important;
      max-width: 300px !important;
      margin: 5px 0 !important;
      text-align: center !important;
      padding: 14px 20px !important;
      font-size: 16px !important;
    }
  }
  
  /* Mobile Phones */
  @media (max-width: 480px) {
    .tabs-wrapper {
      padding: 10px;
    }
    
    .logout-btn {
      max-width: 100%;
      padding: 12px 16px;
      font-size: 15px;
      border-radius: 10px;
    }
    
    :deep(.nav-pills .nav-link) {
      max-width: 100% !important;
      padding: 12px 16px !important;
      font-size: 15px !important;
      border-radius: 10px !important;
    }
  }
  
  /* Extra Small Phones */
  @media (max-width: 360px) {
    .tabs-wrapper {
      padding: 8px;
    }
    
    .logout-btn {
      padding: 10px 14px;
      font-size: 14px;
    }
    
    :deep(.nav-pills .nav-link) {
      padding: 10px 14px !important;
      font-size: 14px !important;
    }
  }
  
  /* Touch Device Optimizations */
  @media (hover: none) and (pointer: coarse) {
    .logout-btn {
      min-height: 44px !important;
      -webkit-tap-highlight-color: rgba(255, 71, 87, 0.2);
    }
    
    :deep(.nav-pills .nav-link) {
      min-height: 44px !important;
      display: flex !important;
      align-items: center !important;
      justify-content: center !important;
      -webkit-tap-highlight-color: rgba(0, 255, 128, 0.2);
    }
  }
  
  /* High DPI Displays */
  @media (-webkit-min-device-pixel-ratio: 2), (min-resolution: 192dpi) {
    :deep(.nav-pills .nav-link) {
      -webkit-font-smoothing: antialiased;
      -moz-osx-font-smoothing: grayscale;
    }
  }

  .gt-sup-app {
    padding: 8px 0 24px;
  }
  .gt-sup-app-hero {
    text-align: center;
    padding: 8px 12px 18px;
  }
  .gt-sup-app-avatar {
    width: 64px;
    height: 64px;
    margin: 0 auto 12px;
    border-radius: 20px;
    background: linear-gradient(145deg, #2563eb, #1d4ed8);
    color: #fff;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 26px;
    box-shadow: 0 10px 24px rgba(37, 99, 235, 0.28);
  }
  .gt-sup-app-hero h4 {
    margin: 0 0 4px;
    font-size: 18px;
    font-weight: 800;
    color: #0f172a;
  }
  .gt-sup-app-hero p {
    margin: 0;
    font-size: 12.5px;
    color: #64748b;
    font-weight: 600;
  }
  .gt-sup-app-loading,
  .gt-sup-app-empty {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 6px;
    padding: 28px 16px;
    color: #64748b;
    text-align: center;
  }
  .gt-sup-app-empty i {
    font-size: 28px;
    margin-bottom: 4px;
    color: #94a3b8;
  }
  .gt-sup-app-empty strong {
    color: #0f172a;
    font-size: 15px;
  }
  .gt-sup-app-empty span {
    font-size: 12.5px;
  }
  .gt-sup-quick {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 10px;
    margin: 0 0 18px;
  }
  .gt-sup-quick-btn {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 8px;
    min-height: 84px;
    border-radius: 16px;
    text-decoration: none;
    font-size: 12.5px;
    font-weight: 800;
    border: 1px solid #e2e8f0;
    background: #fff;
    box-shadow: 0 4px 14px rgba(15, 23, 42, 0.04);
  }
  .gt-sup-quick-btn i {
    width: 40px;
    height: 40px;
    border-radius: 12px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 18px;
  }
  .gt-sup-quick-btn.is-call { color: #047857; }
  .gt-sup-quick-btn.is-call i { background: #ecfdf5; color: #059669; }
  .gt-sup-quick-btn.is-wa { color: #166534; }
  .gt-sup-quick-btn.is-wa i { background: #f0fdf4; color: #16a34a; }
  .gt-sup-quick-btn.is-mail { color: #1d4ed8; }
  .gt-sup-quick-btn.is-mail i { background: #eff6ff; color: #2563eb; }
  .gt-sup-quick-btn:active {
    transform: scale(0.97);
  }
  .gt-sup-app-group {
    margin-bottom: 14px;
  }
  .gt-sup-app-label {
    font-size: 11px;
    font-weight: 800;
    letter-spacing: 0.08em;
    color: #94a3b8;
    margin: 0 4px 8px;
  }
  .gt-sup-app-list .gt-pm-item {
    text-decoration: none;
    color: inherit;
  }
  .gt-sup-app-list .gt-pm-text strong {
    word-break: break-all;
  }
  .gt-sup-quick:has(> :only-child) {
    grid-template-columns: 1fr;
  }
  .gt-sup-quick:has(> :nth-child(2):last-child) {
    grid-template-columns: 1fr 1fr;
  }

  a.gt-pm-item {
    text-decoration: none;
    color: inherit;
    display: flex;
    width: 100%;
    box-sizing: border-box;
  }

  a.gt-apk-card {
    display: block;
    text-decoration: none;
    color: inherit;
    border: 1px solid #bbf7d0;
    background: linear-gradient(180deg, #f0fdf4 0%, #ffffff 55%);
  }
  a.gt-apk-card:active {
    transform: scale(0.99);
  }
  .gt-apk-btn {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    margin-top: 10px;
    padding: 10px 14px;
    border-radius: 12px;
    background: #16a34a;
    color: #fff;
    font-size: 13px;
    font-weight: 800;
  }
  </style>
  