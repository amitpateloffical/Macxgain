<template>
  <div class="mg-terms-page">
    <!-- Ambient Background -->
    <div class="mg-bg" aria-hidden="true">
      <div class="mg-grid"></div>
      <div class="mg-glow mg-glow-1"></div>
      <div class="mg-glow mg-glow-2"></div>
    </div>

    <!-- Sticky Header (Matches Home Page) -->
    <header class="mg-header ao-shared-header">
      <div class="mg-container mg-header-inner">
        <a href="/" class="mg-brand">
          <img :src="siteLogoUrl" :alt="siteName" class="mg-logo" />
          <span class="mg-brand-text">{{ siteName }}</span>
        </a>

        <nav class="ao-shared-nav">
          <a href="/#products" class="ao-shared-link">Trade &amp; Invest</a>
          <a href="/markets" class="ao-shared-link">Markets</a>
          <a href="/#market-pulse" class="ao-shared-link">Live Pulse</a>
          <a href="/#pricing" class="ao-shared-link">Pricing</a>
          <a href="/#faq" class="ao-shared-link">Support</a>
        </nav>

        <div class="mg-header-actions">
          <router-link to="/login" class="mg-btn mg-btn-ghost">Login</router-link>
          <router-link to="/register" class="mg-btn mg-btn-primary">Open Free Account</router-link>
        </div>
      </div>
    </header>

    <!-- Hero Title -->
    <section class="mg-hero">
      <div class="mg-container">
        <div class="mg-pill">
          <span class="mg-dot"></span>
          <span>Legal &amp; Risk Disclosure</span>
        </div>
        <h1 class="mg-h1">Terms &amp; Conditions</h1>
        <p class="mg-lead">
          Please read these Terms &amp; Conditions, AI Trading Disclaimer, and Market Risk Disclosure carefully before using the {{ siteName }} platform. By creating an account or placing trades, you acknowledge and accept all terms below.
        </p>
        <div class="mg-meta-row">
          <span>Effective Date: December 2026</span>
          <span>•</span>
          <span>Applies to: Web Terminal, AI Signals &amp; Wallet Services</span>
        </div>
      </div>
    </section>

    <!-- Prominent Risk Warning Callout -->
    <section class="mg-container">
      <div class="mg-risk-banner">
        <div class="mg-risk-icon">
          <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"/><line x1="12" x2="12" y1="9" y2="13"/><line x1="12" x2="12.01" y1="17" y2="17"/></svg>
        </div>
        <div>
          <h3>Important Market Risk &amp; No-Liability Notice</h3>
          <p>
            Trading in Equities, Futures, Options (F&amp;O), Commodities, and Derivatives involves substantial risk of financial loss and may not be suitable for all investors. <strong>{{ siteName }}, its owners, affiliates, and AI systems are NOT responsible or liable for any trading losses, capital drawdown, or missed profits</strong> incurred by users. All trading decisions are made solely at your own risk and discretion.
          </p>
        </div>
      </div>
    </section>

    <!-- Main Content + Sticky Sidebar TOC -->
    <section class="mg-content-section">
      <div class="mg-container mg-layout">
        <!-- Sticky TOC -->
        <aside class="mg-toc">
          <div class="mg-toc-card">
            <div class="mg-toc-title">On this page</div>
            <nav class="mg-toc-nav">
              <a v-for="sec in sections" :key="sec.id" :href="'#' + sec.id" class="mg-toc-link">
                <span class="mg-toc-num">{{ sec.num }}</span>
                <span>{{ sec.short }}</span>
              </a>
            </nav>
          </div>
        </aside>

        <!-- Legal Clauses -->
        <main class="mg-clauses">
          <article id="risk-disclosure" class="mg-clause-card">
            <div class="mg-clause-head">
              <span class="mg-clause-num">01</span>
              <h2>Market Risk Disclosure &amp; Zero Loss Liability</h2>
            </div>
            <p>
              Financial markets—especially leveraged segments such as Index Futures, Stock Options, Intraday Equities, and Commodities—are inherently volatile. Prices can move rapidly against your open positions due to macroeconomic events, liquidity gaps, news shocks, or sudden volatility spikes.
            </p>
            <ul>
              <li>You expressly acknowledge that you may lose part or all of your invested capital while trading on {{ siteName }}.</li>
              <li><strong>{{ siteName }} does not guarantee profits</strong>, fixed returns, or capital protection under any plan (Starter, Pro Trader, or VIP Desk).</li>
              <li>Under no circumstances shall {{ siteName }}, its directors, employees, or technology partners be held legally or financially liable for any direct, indirect, or consequential trading losses.</li>
            </ul>
          </article>

          <article id="ai-disclaimer" class="mg-clause-card">
            <div class="mg-clause-head">
              <span class="mg-clause-num">02</span>
              <h2>AI Signals &amp; Algorithmic Engine Disclaimer</h2>
            </div>
            <p>
              {{ siteName }} provides Artificial Intelligence (AI) powered market analytics, automated signal alerts, confidence scores, and suggested Entry, Target, and Stop-Loss levels.
            </p>
            <ul>
              <li>All AI outputs are generated using statistical models, historical price patterns, volume clusters, and live market feeds for <strong>informational and analytical purposes only</strong>.</li>
              <li>Historical accuracy metrics or backtested win rates (e.g., 95.8% model accuracy) do not guarantee future performance in live market conditions.</li>
              <li>AI models can produce false signals, delayed triggers, or unexpected outcomes during abnormal market volatility. You are solely responsible for verifying every trade before execution and managing your own position sizing.</li>
            </ul>
          </article>

          <article id="no-advice" class="mg-clause-card">
            <div class="mg-clause-head">
              <span class="mg-clause-num">03</span>
              <h2>Not Financial or Investment Advice</h2>
            </div>
            <p>
              Nothing displayed on {{ siteName }}—including charts, AI sentiment tags ("Strong Buy", "Bullish", "Breakout"), option chain analytics, or educational content—constitutes personalized financial, legal, tax, or investment advice. You should consult a qualified, registered financial advisor before making investment decisions if you are unsure about market risks.
            </p>
          </article>

          <article id="account-kyc" class="mg-clause-card">
            <div class="mg-clause-head">
              <span class="mg-clause-num">04</span>
              <h2>Account Registration, Eligibility &amp; KYC</h2>
            </div>
            <ul>
              <li>You must be at least 18 years of age and legally competent to enter into a binding agreement to open a {{ siteName }} account.</li>
              <li>You agree to provide accurate personal, banking, and KYC documentation. Accounts found with forged, mismatched, or third-party credentials may be suspended or terminated without prior notice.</li>
              <li>You are solely responsible for maintaining the confidentiality of your login password and session credentials. Any order placed from your authenticated account is deemed authorized by you.</li>
            </ul>
          </article>

          <article id="wallet-settlements" class="mg-clause-card">
            <div class="mg-clause-head">
              <span class="mg-clause-num">05</span>
              <h2>Deposits, Withdrawals &amp; Wallet Rules</h2>
            </div>
            <ul>
              <li>Funds deposited into your {{ siteName }} wallet must originate from a bank account or UPI ID legally owned by you. Third-party deposits are strictly prohibited.</li>
              <li>Withdrawal requests are processed to your verified bank account subject to standard compliance, settlement checks, and available withdrawable balance (excluding margin blocked in open positions).</li>
              <li>{{ siteName }} is not responsible for delays caused by banking networks, payment gateways, or incorrect bank details submitted by the user.</li>
            </ul>
          </article>

          <article id="technical-risks" class="mg-clause-card">
            <div class="mg-clause-head">
              <span class="mg-clause-num">06</span>
              <h2>Technical, Latency &amp; Data Feed Risks</h2>
            </div>
            <p>
              While {{ siteName }} strives for 99.98% uptime and sub-second execution, electronic trading systems are subject to internet outages, third-party data feed interruptions, exchange halts, slippage, and hardware/software failures.
            </p>
            <p>
              {{ siteName }} shall not be liable for losses arising from order execution delays, price slippage, stop-loss gaps, or temporary platform unavailability.
            </p>
          </article>

          <article id="liability" class="mg-clause-card">
            <div class="mg-clause-head">
              <span class="mg-clause-num">07</span>
              <h2>Limitation of Liability &amp; Indemnification</h2>
            </div>
            <p>
              To the maximum extent permitted by applicable law, you agree to indemnify, defend, and hold harmless {{ siteName }} and its affiliates from any claims, losses, liabilities, damages, or legal expenses arising out of your trading activities, violation of these Terms, or misuse of the platform.
            </p>
          </article>

          <article id="updates" class="mg-clause-card">
            <div class="mg-clause-head">
              <span class="mg-clause-num">08</span>
              <h2>Amendments &amp; Governing Law</h2>
            </div>
            <p>
              {{ siteName }} reserves the right to modify or update these Terms &amp; Conditions at any time. Continued use of the platform after updates constitutes your acceptance of the revised Terms. These Terms are governed by and construed in accordance with the applicable laws of India.
            </p>
          </article>

          <!-- Bottom Action Bar -->
          <div class="mg-bottom-cta">
            <div>
              <h3>Ready to continue?</h3>
              <p>By proceeding, you confirm that you understand the market risks and agree to these Terms.</p>
            </div>
            <div class="mg-bottom-btns">
              <router-link to="/register" class="mg-btn mg-btn-primary">Back to Register</router-link>
              <router-link to="/" class="mg-btn mg-btn-secondary">Back to Home</router-link>
            </div>
          </div>
        </main>
      </div>
    </section>

    <!-- Footer -->
    <footer class="mg-footer">
      <div class="mg-container mg-footer-inner">
        <span>© {{ new Date().getFullYear() }} {{ siteName }}. All rights reserved.</span>
        <div class="mg-footer-links">
          <router-link to="/">Home</router-link>
          <router-link to="/login">Login</router-link>
          <router-link to="/register">Register</router-link>
        </div>
      </div>
    </footer>
  </div>
</template>

<script setup>
import { onMounted } from 'vue'
import { useBranding, loadBranding } from '../../../branding'

const { siteName, siteLogoUrl } = useBranding()
onMounted(() => loadBranding())

const sections = [
  { id: "risk-disclosure", num: "01", short: "Market Risk & No Liability" },
  { id: "ai-disclaimer", num: "02", short: "AI Signals Disclaimer" },
  { id: "no-advice", num: "03", short: "Not Financial Advice" },
  { id: "account-kyc", num: "04", short: "Account & KYC" },
  { id: "wallet-settlements", num: "05", short: "Deposits & Withdrawals" },
  { id: "technical-risks", num: "06", short: "Technical & Latency Risks" },
  { id: "liability", num: "07", short: "Limitation of Liability" },
  { id: "updates", num: "08", short: "Amendments & Law" },
];
</script>

<style scoped>
.mg-terms-page {
  --bg-base: #06080d;
  --bg-surface: #0c1018;
  --border-subtle: rgba(255, 255, 255, 0.08);
  --border-strong: rgba(255, 255, 255, 0.16);
  --text-primary: #f8fafc;
  --text-secondary: #94a3b8;
  --text-muted: #64748b;
  --accent: #00e599;
  --amber: #f59e0b;

  min-height: 100vh;
  background: var(--bg-base);
  color: var(--text-primary);
  font-family: "Plus Jakarta Sans", "Fira Sans", -apple-system, BlinkMacSystemFont, sans-serif;
  position: relative;
  overflow-x: hidden;
  -webkit-font-smoothing: antialiased;
}

.mg-terms-page *,
.mg-terms-page *::before,
.mg-terms-page *::after {
  box-sizing: border-box;
}

.mg-bg {
  position: fixed;
  inset: 0;
  pointer-events: none;
  z-index: 0;
}

.mg-grid {
  position: absolute;
  inset: 0;
  background-image:
    linear-gradient(rgba(255, 255, 255, 0.03) 1px, transparent 1px),
    linear-gradient(90deg, rgba(255, 255, 255, 0.03) 1px, transparent 1px);
  background-size: 56px 56px;
  mask-image: radial-gradient(ellipse 80% 55% at 50% 0%, #000 35%, transparent 100%);
}

.mg-glow {
  position: absolute;
  border-radius: 50%;
  filter: blur(120px);
  opacity: 0.18;
}

.mg-glow-1 {
  width: 520px;
  height: 520px;
  background: radial-gradient(circle, #00e599 0%, transparent 70%);
  top: -200px;
  left: -120px;
}

.mg-glow-2 {
  width: 460px;
  height: 460px;
  background: radial-gradient(circle, #f59e0b 0%, transparent 70%);
  top: 120px;
  right: -160px;
  opacity: 0.12;
}

.mg-container {
  width: 100%;
  max-width: 1160px;
  margin: 0 auto;
  padding: 0 24px;
  position: relative;
  z-index: 2;
}

/* Header */
.mg-header {
  position: sticky;
  top: 0;
  z-index: 40;
  background: rgba(6, 8, 13, 0.85);
  backdrop-filter: blur(18px);
  border-bottom: 1px solid var(--border-subtle);
}

.mg-header-inner {
  height: 72px;
  display: flex;
  align-items: center;
  justify-content: space-between;
}

.mg-brand {
  display: inline-flex;
  align-items: center;
  gap: 10px;
  text-decoration: none;
  color: var(--text-primary);
}

.mg-logo {
  height: 44px;
  width: auto;
  object-fit: contain;
}

.mg-brand-text {
  font-size: 20px;
  font-weight: 800;
  letter-spacing: -0.03em;
}

.mg-brand-text span {
  color: var(--accent);
}

.mg-header-actions {
  display: flex;
  align-items: center;
  gap: 10px;
}

.mg-btn {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  font-size: 14px;
  font-weight: 600;
  padding: 9px 18px;
  border-radius: 10px;
  text-decoration: none;
  border: 1px solid transparent;
  transition: all 0.2s ease;
}

.mg-btn-primary {
  background: var(--accent);
  color: #03150e;
}

.mg-btn-primary:hover {
  background: #1ff0a8;
  transform: translateY(-1px);
}

.mg-btn-secondary {
  background: rgba(255, 255, 255, 0.05);
  color: var(--text-primary);
  border-color: var(--border-strong);
}

.mg-btn-secondary:hover {
  background: rgba(255, 255, 255, 0.1);
}

.mg-btn-ghost {
  color: var(--text-secondary);
}

.mg-btn-ghost:hover {
  color: var(--text-primary);
  background: rgba(255, 255, 255, 0.05);
}

/* Hero */
.mg-hero {
  padding: 56px 0 36px;
}

.mg-pill {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  padding: 5px 13px;
  border-radius: 999px;
  background: rgba(0, 229, 153, 0.08);
  border: 1px solid rgba(0, 229, 153, 0.24);
  font-size: 12px;
  font-weight: 600;
  color: var(--accent);
  margin-bottom: 18px;
}

.mg-dot {
  width: 7px;
  height: 7px;
  border-radius: 50%;
  background: var(--accent);
}

.mg-h1 {
  font-size: clamp(32px, 4vw, 48px);
  font-weight: 800;
  letter-spacing: -0.03em;
  margin: 0 0 14px;
  color: #ffffff;
}

.mg-lead {
  font-size: 16px;
  line-height: 1.65;
  color: var(--text-secondary);
  max-width: 740px;
  margin: 0 0 20px;
}

.mg-meta-row {
  display: flex;
  flex-wrap: wrap;
  gap: 10px;
  font-size: 13px;
  color: var(--text-muted);
  font-family: "JetBrains Mono", monospace;
}

/* Risk Warning Banner */
.mg-risk-banner {
  display: flex;
  align-items: flex-start;
  gap: 16px;
  background: rgba(245, 158, 11, 0.08);
  border: 1px solid rgba(245, 158, 11, 0.35);
  border-radius: 16px;
  padding: 22px 24px;
  margin-bottom: 40px;
}

.mg-risk-icon {
  width: 42px;
  height: 42px;
  border-radius: 11px;
  background: rgba(245, 158, 11, 0.16);
  color: #fbbf24;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}

.mg-risk-banner h3 {
  font-size: 16px;
  font-weight: 700;
  color: #fde68a;
  margin: 0 0 6px;
}

.mg-risk-banner p {
  font-size: 14px;
  line-height: 1.65;
  color: #fef3c7;
  margin: 0;
  opacity: 0.92;
}

/* Layout */
.mg-content-section {
  padding-bottom: 80px;
}

.mg-layout {
  display: grid;
  grid-template-columns: 260px 1fr;
  gap: 32px;
  align-items: start;
}

/* TOC */
.mg-toc {
  position: sticky;
  top: 96px;
}

.mg-toc-card {
  background: var(--bg-surface);
  border: 1px solid var(--border-subtle);
  border-radius: 16px;
  padding: 20px;
}

.mg-toc-title {
  font-size: 11.5px;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 0.1em;
  color: var(--text-muted);
  margin-bottom: 14px;
}

.mg-toc-nav {
  display: flex;
  flex-direction: column;
  gap: 4px;
}

.mg-toc-link {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 8px 10px;
  border-radius: 8px;
  text-decoration: none;
  font-size: 13.5px;
  color: var(--text-secondary);
  transition: all 0.2s ease;
}

.mg-toc-link:hover {
  background: rgba(255, 255, 255, 0.05);
  color: var(--accent);
}

.mg-toc-num {
  font-family: "JetBrains Mono", monospace;
  font-size: 11.5px;
  color: var(--accent);
  opacity: 0.85;
}

/* Clauses */
.mg-clauses {
  display: flex;
  flex-direction: column;
  gap: 20px;
}

.mg-clause-card {
  background: var(--bg-surface);
  border: 1px solid var(--border-subtle);
  border-radius: 16px;
  padding: 28px 30px;
  scroll-margin-top: 96px;
}

.mg-clause-head {
  display: flex;
  align-items: center;
  gap: 12px;
  margin-bottom: 14px;
}

.mg-clause-num {
  font-family: "JetBrains Mono", monospace;
  font-size: 12.5px;
  font-weight: 700;
  color: var(--accent);
  background: rgba(0, 229, 153, 0.12);
  padding: 4px 9px;
  border-radius: 7px;
}

.mg-clause-card h2 {
  font-size: 20px;
  font-weight: 700;
  color: #ffffff;
  margin: 0;
}

.mg-clause-card p {
  font-size: 14.5px;
  line-height: 1.7;
  color: var(--text-secondary);
  margin: 0 0 12px;
}

.mg-clause-card p:last-child {
  margin-bottom: 0;
}

.mg-clause-card ul {
  margin: 10px 0 0;
  padding-left: 20px;
  display: flex;
  flex-direction: column;
  gap: 10px;
}

.mg-clause-card li {
  font-size: 14.5px;
  line-height: 1.65;
  color: #cbd5e1;
}

.mg-clause-card strong {
  color: #ffffff;
}

/* Bottom CTA */
.mg-bottom-cta {
  background: linear-gradient(135deg, rgba(0, 229, 153, 0.1) 0%, rgba(56, 189, 248, 0.06) 100%);
  border: 1px solid rgba(0, 229, 153, 0.25);
  border-radius: 18px;
  padding: 28px 30px;
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 20px;
  flex-wrap: wrap;
}

.mg-bottom-cta h3 {
  font-size: 19px;
  font-weight: 700;
  margin: 0 0 4px;
  color: #ffffff;
}

.mg-bottom-cta p {
  font-size: 14px;
  color: var(--text-secondary);
  margin: 0;
}

.mg-bottom-btns {
  display: flex;
  gap: 10px;
  flex-wrap: wrap;
}

/* Footer */
.mg-footer {
  border-top: 1px solid var(--border-subtle);
  background: #04060a;
  padding: 26px 0;
}

.mg-footer-inner {
  display: flex;
  justify-content: space-between;
  align-items: center;
  flex-wrap: wrap;
  gap: 12px;
  font-size: 13px;
  color: var(--text-muted);
}

.mg-footer-links {
  display: flex;
  gap: 18px;
}

.mg-footer-links a {
  color: var(--text-secondary);
  text-decoration: none;
}

.mg-footer-links a:hover {
  color: var(--accent);
}

@media (max-width: 900px) {
  .mg-layout {
    grid-template-columns: 1fr;
  }

  .mg-toc {
    position: static;
  }

  .mg-clause-card {
    padding: 22px 20px;
  }
}
</style>
