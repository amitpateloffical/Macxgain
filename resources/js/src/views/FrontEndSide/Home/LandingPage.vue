<template>
  <div class="ao-page">
    <!-- Sticky Header (Angel One inspired clean white navbar) -->
    <header class="ao-header" :class="{ 'is-scrolled': isScrolled }">
      <div class="ao-container ao-header-inner">
        <a href="/" class="ao-brand">
          <img :src="siteLogoUrl" :alt="siteName" class="ao-logo" />
          <span class="ao-brand-text">{{ siteName }}</span>
        </a>

        <nav class="ao-nav" :class="{ 'is-open': mobileMenuOpen }">
          <a href="#products" class="ao-nav-link" @click="mobileMenuOpen = false">Trade &amp; Invest</a>
          <a href="/markets" class="ao-nav-link" @click="mobileMenuOpen = false">Markets</a>
          <a href="#market-pulse" class="ao-nav-link" @click="mobileMenuOpen = false">Live Pulse</a>
          <a href="#pricing" class="ao-nav-link" @click="mobileMenuOpen = false">Pricing</a>
          <a href="#faq" class="ao-nav-link" @click="mobileMenuOpen = false">Support</a>
          <div class="ao-nav-mobile-actions">
            <a href="/login" class="ao-btn ao-btn-outline ao-btn-full">Login</a>
            <a href="/register" class="ao-btn ao-btn-primary ao-btn-full">Open Free Account</a>
          </div>
        </nav>

        <div class="ao-header-actions">
          <a href="/login" class="ao-btn ao-btn-outline">Login</a>
          <a href="/register" class="ao-btn ao-btn-primary">Open Free Account</a>
          <button
            class="ao-burger"
            :class="{ 'is-open': mobileMenuOpen }"
            @click="mobileMenuOpen = !mobileMenuOpen"
            aria-label="Toggle Menu"
          >
            <span></span><span></span><span></span>
          </button>
        </div>
      </div>
    </header>

    <!-- Live Market Ticker Strip -->
    <div class="ao-ticker">
      <div class="ao-ticker-track">
        <div class="ao-ticker-group" v-for="copy in 2" :key="copy">
          <div class="ao-ticker-item" v-for="item in tickerItems" :key="copy + '-' + item.symbol">
            <span class="ao-ticker-sym">{{ item.symbol }}</span>
            <span class="ao-ticker-price">₹{{ item.price }}</span>
            <span class="ao-ticker-chg" :class="item.positive ? 'is-up' : 'is-down'">
              {{ item.positive ? '▲' : '▼' }} {{ item.positive ? '+' : '' }}{{ item.change }}%
            </span>
          </div>
        </div>
      </div>
    </div>

    <!-- Hero Section -->
    <section class="ao-hero">
      <div class="ao-hero-ambient" aria-hidden="true">
        <span class="ao-orb ao-orb-blue"></span>
        <span class="ao-orb ao-orb-mint"></span>
        <span class="ao-grid-fade"></span>
      </div>
      <div class="ao-container ao-hero-grid">
        <!-- Left Copy + Quick Account Form -->
        <div class="ao-hero-left">
          <div class="ao-trust-pill">
            <span class="ao-live-dot"></span>
            <span>AI-Powered Indian Trading Platform</span>
          </div>

          <h1 class="ao-h1">
            Invest &amp; Trade Smarter in
            <span class="ao-highlight">Indian Markets</span>
          </h1>

          <p class="ao-lead">
            Trade Equities, NIFTY &amp; BANKNIFTY Options, and Commodities with real-time AI signals,
            instant UPI settlements, and ultra-low latency execution.
          </p>

          <!-- Angel One style Quick Mobile CTA Box -->
          <form class="ao-quick-form" @submit.prevent="goToRegister">
            <div class="ao-input-wrap">
              <span class="ao-prefix">+91</span>
              <input
                v-model="mobileNumber"
                type="tel"
                maxlength="10"
                placeholder="Enter your mobile number"
                class="ao-mobile-input"
              />
            </div>
            <button type="submit" class="ao-btn ao-btn-primary ao-btn-lg">
              Open Free Account
            </button>
          </form>

          <div class="ao-hero-note">
            Zero account opening charges • 100% paperless onboarding in 2 minutes
          </div>

          <!-- Trust Metrics -->
          <div class="ao-hero-stats">
            <div class="ao-stat">
              <strong>₹0</strong>
              <span>Account Opening</span>
            </div>
            <div class="ao-stat-sep"></div>
            <div class="ao-stat">
              <strong>95.8%</strong>
              <span>AI Signal Accuracy</span>
            </div>
            <div class="ao-stat-sep"></div>
            <div class="ao-stat">
              <strong>&lt;12ms</strong>
              <span>Order Execution</span>
            </div>
          </div>
        </div>

        <!-- Right Interactive Market Card -->
        <div class="ao-hero-right">
          <div class="ao-market-widget">
            <div class="ao-widget-top">
              <div class="ao-widget-tabs">
                <button
                  v-for="(asset, idx) in heroAssets"
                  :key="asset.symbol"
                  class="ao-wtab"
                  :class="{ 'is-active': activeAssetIndex === idx }"
                  @click="activeAssetIndex = idx"
                >
                  {{ asset.symbol }}
                </button>
              </div>
              <span class="ao-live-tag">
                <span class="ao-live-dot"></span> LIVE
              </span>
            </div>

            <div class="ao-widget-price-row">
              <div>
                <div class="ao-widget-sub">{{ currentAsset.exchange }} • {{ currentAsset.name }}</div>
                <div class="ao-widget-price">₹{{ currentAsset.price }}</div>
              </div>
              <div class="ao-widget-chg" :class="currentAsset.positive ? 'is-up' : 'is-down'">
                <span>{{ currentAsset.positive ? '▲' : '▼' }} {{ currentAsset.change }}%</span>
                <small>Today</small>
              </div>
            </div>

            <!-- Clean Light SVG Chart -->
            <div class="ao-chart-wrap">
              <svg viewBox="0 0 420 140" class="ao-chart-svg" preserveAspectRatio="none">
                <defs>
                  <linearGradient id="aoArea" x1="0" y1="0" x2="0" y2="1">
                    <stop offset="0%" stop-color="#059669" stop-opacity="0.28" />
                    <stop offset="100%" stop-color="#2563eb" stop-opacity="0.02" />
                  </linearGradient>
                </defs>
                <line x1="0" y1="35" x2="420" y2="35" stroke="#dbeafe" stroke-dasharray="4 4" />
                <line x1="0" y1="75" x2="420" y2="75" stroke="#dbeafe" stroke-dasharray="4 4" />
                <line x1="0" y1="115" x2="420" y2="115" stroke="#dbeafe" stroke-dasharray="4 4" />
                <path :d="currentAsset.areaPath" fill="url(#aoArea)" />
                <path
                  :d="currentAsset.linePath"
                  fill="none"
                  stroke="#059669"
                  stroke-width="2.6"
                  stroke-linecap="round"
                  stroke-linejoin="round"
                />
                <circle :cx="currentAsset.dotX" :cy="currentAsset.dotY" r="5" fill="#059669" />
                <circle :cx="currentAsset.dotX" :cy="currentAsset.dotY" r="10" fill="#059669" fill-opacity="0.18" />
              </svg>
              <div class="ao-chart-times">
                <span>09:15</span><span>10:30</span><span>12:00</span><span>13:30</span><span>15:30</span>
              </div>
            </div>

            <!-- AI Signal Strip -->
            <div class="ao-signal-box">
              <div class="ao-signal-head">
                <span class="ao-signal-badge">AI Signal: <strong>{{ currentAsset.signal }}</strong></span>
                <span class="ao-signal-conf">Confidence <strong>{{ currentAsset.confidence }}%</strong></span>
              </div>
              <div class="ao-levels">
                <div class="ao-level">
                  <span>Entry</span>
                  <strong>₹{{ currentAsset.entry }}</strong>
                </div>
                <div class="ao-level">
                  <span>Target</span>
                  <strong class="is-up">₹{{ currentAsset.target }}</strong>
                </div>
                <div class="ao-level">
                  <span>Stop Loss</span>
                  <strong class="is-down">₹{{ currentAsset.stopLoss }}</strong>
                </div>
              </div>
            </div>

            <div class="ao-widget-actions">
              <a href="/login" class="ao-btn-buy">Buy / Long</a>
              <a href="/login" class="ao-btn-sell">Sell / Short</a>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- Products / Segments Grid (Angel One "One Platform" style) -->
    <section id="products" class="ao-section ao-section-tint">
      <div class="ao-container">
        <div class="ao-sec-head">
          <span class="ao-eyebrow">ONE PLATFORM, EVERY OPPORTUNITY</span>
          <h2 class="ao-h2">Everything you need to invest &amp; trade</h2>
          <p class="ao-sec-sub">
            From long-term equity investing to high-speed F&amp;O and AI-assisted intraday setups — all in one clean workspace.
          </p>
        </div>

        <div class="ao-products-grid">
          <div class="ao-product-card" v-for="item in products" :key="item.title">
            <div class="ao-product-icon" :style="{ background: item.bg, color: item.color }">
              <i :class="item.icon"></i>
            </div>
            <h3>{{ item.title }}</h3>
            <p>{{ item.desc }}</p>
            <a :href="item.href" class="ao-card-link">Explore →</a>
          </div>
        </div>
      </div>
    </section>

    <!-- Live Market Pulse Table -->
    <section id="market-pulse" class="ao-section">
      <div class="ao-container">
        <div class="ao-market-header">
          <div>
            <span class="ao-eyebrow">LIVE MARKET PULSE</span>
            <h2 class="ao-h2">Track Indian markets in real time</h2>
          </div>
          <div class="ao-tabs">
            <button
              v-for="tab in marketTabs"
              :key="tab"
              class="ao-tab"
              :class="{ 'is-active': activeMarketTab === tab }"
              @click="activeMarketTab = tab"
            >
              {{ tab }}
            </button>
          </div>
        </div>

        <div class="ao-table-card">
          <div class="ao-table-wrap">
            <table class="ao-table">
              <thead>
                <tr>
                  <th>Instrument</th>
                  <th>Last Price (₹)</th>
                  <th>24h Change</th>
                  <th>Volume</th>
                  <th>AI Bias</th>
                  <th class="text-right">Action</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="row in currentMarketRows" :key="row.symbol">
                  <td>
                    <div class="ao-inst">
                      <span class="ao-inst-badge">{{ row.symbol.slice(0, 2) }}</span>
                      <div>
                        <div class="ao-inst-sym">{{ row.symbol }}</div>
                        <div class="ao-inst-name">{{ row.name }}</div>
                      </div>
                    </div>
                  </td>
                  <td class="ao-mono">₹{{ row.price }}</td>
                  <td>
                    <span class="ao-chg-pill" :class="row.positive ? 'is-up' : 'is-down'">
                      {{ row.positive ? '+' : '' }}{{ row.change }}%
                    </span>
                  </td>
                  <td class="ao-mono ao-muted">{{ row.volume }}</td>
                  <td>
                    <span class="ao-bias-pill" :class="row.sentimentClass">{{ row.sentiment }}</span>
                  </td>
                  <td class="text-right">
                    <a href="/login" class="ao-trade-btn">Trade</a>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
          <div class="ao-table-foot">
            <span>Live prices synced via WebSocket during NSE trading hours (9:00 AM – 3:45 PM IST)</span>
            <a href="/markets" class="ao-link">View All Markets →</a>
          </div>
        </div>
      </div>
    </section>

    <!-- 3 Simple Steps -->
    <section class="ao-section ao-section-tint">
      <div class="ao-container">
        <div class="ao-sec-head">
          <span class="ao-eyebrow">SIMPLE ONBOARDING</span>
          <h2 class="ao-h2">Start trading in 3 easy steps</h2>
        </div>

        <div class="ao-steps-grid">
          <div class="ao-step-card" v-for="(step, idx) in steps" :key="step.title">
            <div class="ao-step-num">0{{ idx + 1 }}</div>
            <h3>{{ step.title }}</h3>
            <p>{{ step.desc }}</p>
          </div>
        </div>
      </div>
    </section>

    <!-- Transparent Pricing -->
    <section id="pricing" class="ao-section">
      <div class="ao-container">
        <div class="ao-sec-head">
          <span class="ao-eyebrow">TRANSPARENT PRICING</span>
          <h2 class="ao-h2">Simple plans, zero hidden charges</h2>
          <p class="ao-sec-sub">Start free and upgrade anytime as your trading volume grows.</p>
        </div>

        <div class="ao-plans-grid">
          <div
            v-for="plan in plans"
            :key="plan.name"
            class="ao-plan-card"
            :class="{ 'is-featured': plan.featured }"
          >
            <div v-if="plan.featured" class="ao-plan-badge">Most Popular</div>
            <h3>{{ plan.name }}</h3>
            <p class="ao-plan-desc">{{ plan.desc }}</p>
            <div class="ao-plan-price">
              <strong>{{ plan.price }}</strong>
              <span>{{ plan.unit }}</span>
            </div>
            <ul class="ao-plan-list">
              <li v-for="feat in plan.features" :key="feat">
                <i class="fas fa-check-circle"></i>
                <span>{{ feat }}</span>
              </li>
            </ul>
            <a
              href="/register"
              class="ao-btn ao-btn-full"
              :class="plan.featured ? 'ao-btn-primary' : 'ao-btn-outline'"
            >
              {{ plan.cta }}
            </a>
          </div>
        </div>
      </div>
    </section>

    <!-- Trader Reviews -->
    <section class="ao-section ao-section-tint">
      <div class="ao-container">
        <div class="ao-sec-head">
          <span class="ao-eyebrow">TRADER STORIES</span>
          <h2 class="ao-h2">Trusted by active traders across India</h2>
        </div>

        <div class="ao-reviews-grid">
          <div class="ao-review-card" v-for="rev in reviews" :key="rev.name">
            <div class="ao-stars">★★★★★</div>
            <p class="ao-review-text">"{{ rev.text }}"</p>
            <div class="ao-review-author">
              <div class="ao-avatar">{{ rev.initials }}</div>
              <div>
                <div class="ao-author-name">{{ rev.name }}</div>
                <div class="ao-author-role">{{ rev.role }}</div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- FAQ -->
    <section id="faq" class="ao-section">
      <div class="ao-container ao-faq-wrap">
        <div class="ao-sec-head">
          <span class="ao-eyebrow">QUESTIONS &amp; ANSWERS</span>
          <h2 class="ao-h2">Frequently asked questions</h2>
        </div>

        <div class="ao-faq-list">
          <div
            v-for="(item, idx) in faqs"
            :key="item.q"
            class="ao-faq-item"
            :class="{ 'is-open': openFaq === idx }"
          >
            <button class="ao-faq-q" @click="openFaq = openFaq === idx ? -1 : idx">
              <span>{{ item.q }}</span>
              <span class="ao-faq-plus">{{ openFaq === idx ? '−' : '+' }}</span>
            </button>
            <div v-if="openFaq === idx" class="ao-faq-a">{{ item.a }}</div>
          </div>
        </div>
      </div>
    </section>

    <!-- Modern Light Institutional Footer -->
    <footer class="ao-footer">
      <div class="ao-container">
        <div class="ao-ft-top">
          <div class="ao-ft-status">
            <span class="ao-live-dot"></span>
            <strong>All Systems Operational</strong>
            <span class="ao-ft-sep">•</span>
            <span>NSE Equities, F&amp;O &amp; Commodities (IST)</span>
          </div>
          <div class="ao-ft-actions">
            <a href="/login" class="ao-btn ao-btn-outline">Trader Login</a>
            <a href="/register" class="ao-btn ao-btn-primary">Open Free Account →</a>
          </div>
        </div>

        <div class="ao-ft-grid">
          <div>
            <a href="/" class="ao-brand">
              <img :src="siteLogoUrl" :alt="siteName" class="ao-logo" />
              <span class="ao-brand-text">{{ siteName }}</span>
            </a>
            <p class="ao-ft-desc">
              Institutional-grade AI trading workspace built for speed, precision, and disciplined risk management across Indian financial markets.
            </p>
            <div class="ao-ft-chips">
              <span>256-bit SSL</span>
              <span>99.9% Uptime</span>
              <span>Real-time WS</span>
            </div>
          </div>

          <div class="ao-ft-col">
            <h4>Platform</h4>
            <a href="#products">AI Signal Engine</a>
            <a href="/markets">Live Markets</a>
            <a href="#pricing">Account Plans</a>
            <a href="/login">Web Terminal</a>
          </div>

          <div class="ao-ft-col">
            <h4>Account</h4>
            <a href="/register">Open Account</a>
            <a href="/login">Trader Login</a>
            <a href="#faq">Help &amp; FAQ</a>
          </div>

          <div class="ao-ft-col">
            <h4>Support &amp; Legal</h4>
            <a href="#faq">24/7 Desk Support</a>
            <a href="/terms-and-conditions">Terms &amp; Conditions</a>
            <a href="#pricing">Fee Structure</a>
          </div>
        </div>

        <div class="ao-ft-risk">
          <strong>Risk Disclosure:</strong> Trading in equities, futures, options, and derivatives involves substantial risk of loss and is not suitable for every investor. Past performance of AI models does not guarantee future results.
        </div>

        <div class="ao-ft-bottom">
          <div>© {{ currentYear }} {{ siteName }}. All rights reserved.</div>
          <div class="ao-ft-meta">
            <a href="/terms-and-conditions">Terms</a>
            <span>•</span>
            <a href="#faq">Support</a>
            <span>•</span>
            <span>Made for Indian Markets</span>
          </div>
        </div>
      </div>
    </footer>
  </div>
</template>

<script>
import { useBranding, loadBranding } from '../../../branding';

export default {
  name: "GoodTradeLandingPage",
  setup() {
    const { siteName, siteLogoUrl } = useBranding();
    return { siteName, siteLogoUrl };
  },
  data() {
    return {
      mobileMenuOpen: false,
      isScrolled: false,
      mobileNumber: "",
      activeAssetIndex: 0,
      activeMarketTab: "Indices",
      openFaq: 0,
      ws: null,
      wsReconnect: null,
      currentYear: new Date().getFullYear(),

      tickerItems: [
        { symbol: "NIFTY 50", price: "25,797.50", change: "-0.49", positive: false },
        { symbol: "NIFTY BANK", price: "64,104.35", change: "-0.16", positive: false },
        { symbol: "SENSEX", price: "84,159.77", change: "-0.23", positive: false },
        { symbol: "RELIANCE", price: "1,294.80", change: "+0.82", positive: true },
        { symbol: "TCS", price: "2,678.00", change: "+0.45", positive: true },
        { symbol: "HDFCBANK", price: "1,742.90", change: "+0.95", positive: true },
        { symbol: "ICICIBANK", price: "1,318.60", change: "+1.28", positive: true },
      ],

      heroAssets: [
        {
          symbol: "NIFTY 50",
          exchange: "NSE",
          name: "NIFTY 50 INDEX",
          price: "25,797.50",
          change: "0.84",
          positive: true,
          signal: "STRONG BUY",
          confidence: "94.7",
          entry: "25,740",
          target: "25,920",
          stopLoss: "25,660",
          linePath: "M0,115 C50,110 85,95 140,86 C200,76 245,56 300,48 C355,40 390,26 420,20",
          areaPath: "M0,115 C50,110 85,95 140,86 C200,76 245,56 300,48 C355,40 390,26 420,20 L420,140 L0,140 Z",
          dotX: 416,
          dotY: 20,
        },
        {
          symbol: "NIFTY BANK",
          exchange: "NSE",
          name: "NIFTY BANK INDEX",
          price: "64,104.35",
          change: "1.12",
          positive: true,
          signal: "BUY",
          confidence: "91.4",
          entry: "63,980",
          target: "64,450",
          stopLoss: "63,750",
          linePath: "M0,120 C60,108 110,98 170,84 C230,70 280,62 340,42 C380,30 400,24 420,18",
          areaPath: "M0,120 C60,108 110,98 170,84 C230,70 280,62 340,42 C380,30 400,24 420,18 L420,140 L0,140 Z",
          dotX: 416,
          dotY: 18,
        },
        {
          symbol: "SENSEX",
          exchange: "BSE",
          name: "BSE SENSEX",
          price: "84,159.77",
          change: "0.76",
          positive: true,
          signal: "STRONG BUY",
          confidence: "93.2",
          entry: "84,020",
          target: "84,580",
          stopLoss: "83,840",
          linePath: "M0,108 C55,104 105,88 165,80 C225,72 285,54 345,40 C385,32 405,28 420,22",
          areaPath: "M0,108 C55,104 105,88 165,80 C225,72 285,54 345,40 C385,32 405,28 420,22 L420,140 L0,140 Z",
          dotX: 416,
          dotY: 22,
        },
      ],

      products: [
        {
          title: "Stocks & Equity",
          desc: "Invest in NSE & BSE listed companies with real-time quotes, clean fundamentals, and instant order execution.",
          icon: "fas fa-chart-line",
          bg: "#eef2ff",
          color: "#3f5bd9",
          href: "/markets",
        },
        {
          title: "Futures & Options",
          desc: "Trade NIFTY, BANKNIFTY, and FINNIFTY contracts with live option chain, OI buildup, and Greeks.",
          icon: "fas fa-layer-group",
          bg: "#ecfdf5",
          color: "#059669",
          href: "/login",
        },
        {
          title: "AI Signal Engine",
          desc: "Machine-learning setups with clear entry, target, stop-loss, and live confidence scoring.",
          icon: "fas fa-robot",
          bg: "#fef3c7",
          color: "#d97706",
          href: "/login",
        },
        {
          title: "Commodities (MCX)",
          desc: "Diversify into Gold, Silver, Crude Oil, and Natural Gas with disciplined margin and risk controls.",
          icon: "fas fa-coins",
          bg: "#f3e8ff",
          color: "#7c3aed",
          href: "/login",
        },
        {
          title: "Automated Risk Guard",
          desc: "Protect capital with trailing stop-losses, daily drawdown caps, and one-click square-off.",
          icon: "fas fa-shield-alt",
          bg: "#fee2e2",
          color: "#dc2626",
          href: "/login",
        },
        {
          title: "Instant UPI Settlements",
          desc: "Add funds seamlessly via UPI or bank transfer and withdraw profits directly to your verified bank.",
          icon: "fas fa-bolt",
          bg: "#e0f2fe",
          color: "#0284c7",
          href: "/register",
        },
      ],

      marketTabs: ["Indices", "Top Gainers", "F&O Active"],
      marketData: {
        Indices: [
          { symbol: "NIFTY 50", name: "NSE Nifty 50 Index", price: "25,797.50", change: "-0.49", positive: false, volume: "184.2M", sentiment: "Bullish", sentimentClass: "is-bull" },
          { symbol: "NIFTY BANK", name: "NSE Bank Nifty", price: "64,104.35", change: "-0.16", positive: false, volume: "112.8M", sentiment: "Strong Buy", sentimentClass: "is-bull" },
          { symbol: "SENSEX", name: "BSE Sensex 30", price: "84,159.77", change: "-0.23", positive: false, volume: "94.1M", sentiment: "Bullish", sentimentClass: "is-bull" },
          { symbol: "NIFTY IT", name: "NSE Nifty IT Index", price: "42,180.20", change: "+0.62", positive: true, volume: "71.8M", sentiment: "Neutral", sentimentClass: "is-neutral" },
        ],
        "Top Gainers": [
          { symbol: "RELIANCE", name: "Reliance Industries", price: "1,294.80", change: "+1.45", positive: true, volume: "11.6M", sentiment: "Strong Buy", sentimentClass: "is-bull" },
          { symbol: "ICICIBANK", name: "ICICI Bank Ltd.", price: "1,318.60", change: "+1.28", positive: true, volume: "14.9M", sentiment: "Bullish", sentimentClass: "is-bull" },
          { symbol: "TCS", name: "Tata Consultancy Services", price: "2,678.00", change: "+0.92", positive: true, volume: "8.4M", sentiment: "Bullish", sentimentClass: "is-bull" },
          { symbol: "HDFCBANK", name: "HDFC Bank Ltd.", price: "1,742.90", change: "+0.85", positive: true, volume: "19.1M", sentiment: "Bullish", sentimentClass: "is-bull" },
        ],
        "F&O Active": [
          { symbol: "NIFTY 25800 CE", name: "Weekly Call Option", price: "142.50", change: "+14.20", positive: true, volume: "42.1M", sentiment: "Strong Buy", sentimentClass: "is-bull" },
          { symbol: "BANKNIFTY 64000 PE", name: "Weekly Put Option", price: "218.75", change: "-8.40", positive: false, volume: "29.6M", sentiment: "Neutral", sentimentClass: "is-neutral" },
          { symbol: "RELIANCE FUT", name: "Current Month Future", price: "1,299.40", change: "+1.52", positive: true, volume: "6.4M", sentiment: "Bullish", sentimentClass: "is-bull" },
        ],
      },

      steps: [
        { title: "Create Free Account", desc: "Register in under 2 minutes with instant digital verification and zero opening fee." },
        { title: "Add Funds via UPI", desc: "Deposit smoothly using UPI, IMPS, or NetBanking with real-time wallet credit." },
        { title: "Trade with AI Precision", desc: "Follow live market pulse, AI entry/target zones, and manage risk effortlessly." },
      ],

      plans: [
        {
          name: "Starter",
          desc: "Ideal for beginners exploring Indian markets.",
          price: "₹0",
          unit: "/ month",
          featured: false,
          cta: "Start Free",
          features: ["Live NSE & BSE Market Watch", "Basic AI Signal Alerts", "Instant UPI Deposits", "Email & Ticket Support"],
        },
        {
          name: "Pro Trader",
          desc: "Built for active intraday & F&O traders.",
          price: "₹999",
          unit: "/ month",
          featured: true,
          cta: "Open Pro Account",
          features: ["Real-time WebSocket Feeds", "Full AI Entry/Target/SL Signals", "Live Option Chain & Greeks", "Priority 24/7 Trade Desk"],
        },
        {
          name: "Institutional",
          desc: "For high-volume desks & portfolio managers.",
          price: "Custom",
          unit: "pricing",
          featured: false,
          cta: "Contact Desk",
          features: ["Dedicated Execution Cluster", "Custom Risk & Drawdown Rules", "API & Historical Data Access", "Dedicated Account Manager"],
        },
      ],

      reviewsBase: [
        { initials: "RK", name: "Rohan Kulkarni", role: "Options Trader • Mumbai", text: "The clean terminal and real-time NIFTY option chain completely replaced three separate tools I used to keep open." },
        { initials: "PS", name: "Priya Sharma", role: "Swing Trader • Bengaluru", textKey: "aiReview" },
        { initials: "AM", name: "Arjun Mehta", role: "Full-Time F&O Trader • Ahmedabad", text: "Finally a trading UI that feels fast and clean instead of cluttered. The risk guard alone has saved me on volatile expiry days." },
      ],

      faqsBase: [
        { qKey: "openAccount", a: "Account registration takes less than 2 minutes online. Once approved by our desk, you can add funds via UPI and start trading immediately." },
        { q: "Are live market prices updated in real time?", a: "Yes. Our platform streams live NSE & BSE prices over WebSockets during market hours (9:00 AM – 3:45 PM IST) with no manual page refresh required." },
        { q: "How do deposits and withdrawals work?", a: "You can deposit funds via UPI or bank transfer and request withdrawals anytime directly from your dashboard to your verified bank account." },
        { q: "Is my account and data secure?", a: "All sessions, transactions, and account details are protected with 256-bit SSL encryption and strict audit logging." },
      ],
    };
  },
  computed: {
    currentAsset() {
      return this.heroAssets[this.activeAssetIndex] || this.heroAssets[0];
    },
    currentMarketRows() {
      return this.marketData[this.activeMarketTab] || [];
    },
    reviews() {
      const name = this.siteName || 'Good Trade';
      return this.reviewsBase.map((r) => {
        if (r.textKey === 'aiReview') {
          return { ...r, text: `${name}'s AI entry and stop-loss levels keep my discipline intact. Withdrawals hit my bank smoothly with zero follow-ups.` };
        }
        return r;
      });
    },
    faqs() {
      const name = this.siteName || 'Good Trade';
      return this.faqsBase.map((f) => {
        if (f.qKey === 'openAccount') {
          return { ...f, q: `How fast can I open a ${name} account?` };
        }
        return f;
      });
    },
  },
  mounted() {
    loadBranding();
    window.addEventListener("scroll", this.handleScroll, { passive: true });
    this.connectLiveWebSocket();
  },
  beforeUnmount() {
    window.removeEventListener("scroll", this.handleScroll);
    if (this.wsReconnect) clearTimeout(this.wsReconnect);
    if (this.ws) {
      this.ws.onclose = null;
      this.ws.close();
    }
  },
  methods: {
    handleScroll() {
      this.isScrolled = window.scrollY > 12;
    },
    goToRegister() {
      const q = this.mobileNumber ? `?phone=${encodeURIComponent(this.mobileNumber)}` : "";
      window.location.href = `/register${q}`;
    },
    connectLiveWebSocket() {
      try {
        const url = window.location.protocol === "https:"
          ? `wss://${window.location.host}/ws`
          : `ws://${window.location.hostname}:6001`;
        this.ws = new WebSocket(url);
        this.ws.onmessage = (evt) => {
          try {
            const msg = JSON.parse(evt.data);
            if ((msg.type === "market_snapshot" || msg.type === "market_update") && msg.data) {
              this.applyLivePrices(msg.data);
            }
          } catch {}
        };
        this.ws.onclose = () => {
          this.wsReconnect = setTimeout(() => this.connectLiveWebSocket(), 5000);
        };
      } catch {}
    },
    applyLivePrices(liveData) {
      const fmt = (n) => Number(n || 0).toLocaleString("en-IN", { minimumFractionDigits: 2, maximumFractionDigits: 2 });
      this.tickerItems = this.tickerItems.map((item) => {
        const live = liveData[item.symbol];
        if (!live || !live.ltp) return item;
        const pct = Number(live.change_percent || 0);
        return { ...item, price: fmt(live.ltp), change: pct.toFixed(2), positive: pct >= 0 };
      });
      this.heroAssets = this.heroAssets.map((a) => {
        const live = liveData[a.symbol];
        if (!live || !live.ltp) return a;
        const pct = Number(live.change_percent || 0);
        return { ...a, price: fmt(live.ltp), change: Math.abs(pct).toFixed(2), positive: pct >= 0 };
      });
      ["Indices", "Top Gainers"].forEach((tab) => {
        this.marketData[tab] = this.marketData[tab].map((row) => {
          const live = liveData[row.symbol];
          if (!live || !live.ltp) return row;
          const pct = Number(live.change_percent || 0);
          return { ...row, price: fmt(live.ltp), change: pct.toFixed(2), positive: pct >= 0 };
        });
      });
    },
  },
};
</script>

<style scoped>
.ao-page {
  --ao-primary: #2563eb;
  --ao-primary-dark: #1d4ed8;
  --ao-green: #059669;
  --ao-green-soft: #ecfdf5;
  --ao-red: #dc2626;
  --ao-red-soft: #fef2f2;
  --ao-mint: #0d9488;
  --ao-ink: #0f172a;
  --ao-muted: #64748b;
  --ao-border: #e2e8f0;
  --ao-tint: #f0f7ff;
  --ao-surface: #ffffff;
  background:
    radial-gradient(1200px 520px at 8% -10%, rgba(37, 99, 235, 0.07), transparent 55%),
    radial-gradient(900px 480px at 92% 8%, rgba(13, 148, 136, 0.06), transparent 50%),
    linear-gradient(180deg, #f7fbff 0%, #ffffff 28%, #f8fafc 100%);
  color: var(--ao-ink);
  font-family: "Inter", -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
  overflow-x: clip;
}

.ao-container {
  max-width: 1200px;
  margin: 0 auto;
  padding: 0 24px;
}

/* Header */
.ao-header {
  position: sticky;
  top: 0;
  z-index: 100;
  background: rgba(255, 255, 255, 0.96);
  backdrop-filter: blur(12px);
  border-bottom: 1px solid var(--ao-border);
  transition: box-shadow 0.2s ease;
}

.ao-header.is-scrolled {
  box-shadow: 0 6px 24px rgba(29, 36, 56, 0.06);
}

.ao-header-inner {
  height: 70px;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 24px;
}

.ao-brand {
  display: inline-flex;
  align-items: center;
  gap: 10px;
  text-decoration: none;
}

.ao-logo {
  height: 44px;
  width: auto;
  object-fit: contain;
}

.ao-brand-text {
  font-size: 21px;
  font-weight: 800;
  color: var(--ao-ink);
  letter-spacing: -0.02em;
}

.ao-brand-text span {
  color: var(--ao-primary);
}

.ao-nav {
  display: flex;
  align-items: center;
  gap: 28px;
}

.ao-nav-link {
  font-size: 14.5px;
  font-weight: 600;
  color: var(--ao-muted);
  text-decoration: none;
  transition: color 0.18s ease;
}

.ao-nav-link:hover {
  color: var(--ao-primary);
}

.ao-nav-mobile-actions {
  display: none;
}

.ao-header-actions {
  display: flex;
  align-items: center;
  gap: 10px;
}

/* Buttons */
.ao-btn {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  padding: 10px 18px;
  border-radius: 8px;
  font-size: 14px;
  font-weight: 600;
  text-decoration: none;
  cursor: pointer;
  border: 1px solid transparent;
  transition: all 0.18s ease;
  white-space: nowrap;
}

.ao-btn-lg {
  padding: 13px 22px;
  font-size: 14.5px;
}

.ao-btn-full {
  width: 100%;
}

.ao-btn-primary {
  background: linear-gradient(135deg, #2563eb 0%, #0d9488 100%);
  color: #ffffff;
  border: none;
  box-shadow: 0 8px 20px rgba(37, 99, 235, 0.22);
}

.ao-btn-primary:hover {
  background: var(--ao-primary-dark);
  transform: translateY(-1px);
  color: #ffffff;
}

.ao-btn-outline {
  background: #ffffff;
  border-color: #d0d7e6;
  color: var(--ao-ink);
}

.ao-btn-outline:hover {
  border-color: var(--ao-primary);
  color: var(--ao-primary);
  background: #f8faff;
}

.ao-burger {
  display: none;
  flex-direction: column;
  gap: 5px;
  background: transparent;
  border: none;
  padding: 6px;
  cursor: pointer;
}

.ao-burger span {
  width: 22px;
  height: 2px;
  background: var(--ao-ink);
  border-radius: 2px;
}

/* Ticker */
.ao-ticker {
  background: linear-gradient(90deg, #ecfdf5 0%, #eff6ff 45%, #f0fdfa 100%);
  border-bottom: 1px solid #dbeafe;
  overflow: hidden;
  padding: 10px 0;
}

.ao-ticker-track {
  display: flex;
  width: max-content;
  animation: aoTicker 34s linear infinite;
}

.ao-ticker-group {
  display: flex;
  gap: 18px;
  padding-right: 18px;
}

.ao-ticker-item {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  font-size: 12.5px;
  padding: 5px 10px;
  border-radius: 999px;
  background: rgba(255, 255, 255, 0.82);
  border: 1px solid rgba(226, 232, 240, 0.95);
  box-shadow: 0 1px 2px rgba(15, 23, 42, 0.03);
}

.ao-ticker-sym {
  font-weight: 700;
  color: var(--ao-ink);
}

.ao-ticker-price {
  color: var(--ao-muted);
  font-variant-numeric: tabular-nums;
}

.ao-ticker-chg {
  font-weight: 700;
  font-variant-numeric: tabular-nums;
  font-size: 11.5px;
  padding: 2px 7px;
  border-radius: 999px;
}

.ao-ticker-chg.is-up {
  background: var(--ao-green-soft);
  color: var(--ao-green) !important;
}

.ao-ticker-chg.is-down {
  background: var(--ao-red-soft);
  color: var(--ao-red) !important;
}

.is-up {
  color: var(--ao-green) !important;
}

.is-down {
  color: var(--ao-red) !important;
}

@keyframes aoTicker {
  0% { transform: translateX(0); }
  100% { transform: translateX(-50%); }
}

/* Hero */
.ao-hero {
  position: relative;
  padding: 56px 0 64px;
  background: transparent;
  overflow: hidden;
}

.ao-hero-ambient {
  position: absolute;
  inset: 0;
  pointer-events: none;
  z-index: 0;
}

.ao-orb {
  position: absolute;
  border-radius: 50%;
  filter: blur(8px);
}

.ao-orb-blue {
  width: 420px;
  height: 420px;
  right: -40px;
  top: -80px;
  background: radial-gradient(circle, rgba(37, 99, 235, 0.16), transparent 68%);
}

.ao-orb-mint {
  width: 320px;
  height: 320px;
  left: -60px;
  bottom: -40px;
  background: radial-gradient(circle, rgba(13, 148, 136, 0.14), transparent 70%);
}

.ao-grid-fade {
  position: absolute;
  inset: 12% 6% 8% 42%;
  opacity: 0.35;
  background-image:
    linear-gradient(rgba(37, 99, 235, 0.06) 1px, transparent 1px),
    linear-gradient(90deg, rgba(37, 99, 235, 0.06) 1px, transparent 1px);
  background-size: 28px 28px;
  mask-image: radial-gradient(ellipse at 70% 40%, #000 20%, transparent 72%);
  -webkit-mask-image: radial-gradient(ellipse at 70% 40%, #000 20%, transparent 72%);
}

.ao-hero-grid {
  position: relative;
  z-index: 1;
  display: grid;
  grid-template-columns: 1.08fr 0.92fr;
  gap: 48px;
  align-items: center;
}

.ao-trust-pill {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  padding: 6px 14px;
  border-radius: 999px;
  background: linear-gradient(90deg, #ecfdf5, #eff6ff);
  border: 1px solid #bfdbfe;
  color: var(--ao-primary);
  font-size: 12.5px;
  font-weight: 600;
  margin-bottom: 18px;
}

.ao-live-dot {
  width: 8px;
  height: 8px;
  border-radius: 50%;
  background: var(--ao-green);
  display: inline-block;
  box-shadow: 0 0 0 4px rgba(5, 150, 105, 0.18);
}

.ao-h1 {
  font-size: clamp(34px, 4.4vw, 50px);
  font-weight: 800;
  line-height: 1.12;
  letter-spacing: -0.03em;
  color: var(--ao-ink);
  margin: 0 0 16px;
}

.ao-highlight {
  color: var(--ao-primary);
}

.ao-lead {
  font-size: 16.5px;
  line-height: 1.65;
  color: var(--ao-muted);
  margin: 0 0 26px;
  max-width: 520px;
}

.ao-quick-form {
  display: flex;
  gap: 10px;
  max-width: 490px;
  margin-bottom: 10px;
}

.ao-input-wrap {
  flex: 1;
  display: flex;
  align-items: center;
  background: #ffffff;
  border: 1.5px solid #cbd5e1;
  border-radius: 8px;
  padding: 0 12px;
  transition: border-color 0.18s ease, box-shadow 0.18s ease;
}

.ao-input-wrap:focus-within {
  border-color: var(--ao-primary);
  box-shadow: 0 0 0 3px rgba(63, 91, 217, 0.14);
}

.ao-prefix {
  font-size: 14px;
  font-weight: 700;
  color: var(--ao-ink);
  padding-right: 10px;
  border-right: 1px solid var(--ao-border);
  margin-right: 10px;
}

.ao-mobile-input {
  border: none !important;
  outline: none !important;
  box-shadow: none !important;
  background: transparent !important;
  width: 100%;
  height: 46px;
  font-size: 14.5px;
  color: var(--ao-ink);
}

.ao-hero-note {
  font-size: 12.5px;
  color: var(--ao-muted);
  margin-bottom: 28px;
}

.ao-hero-stats {
  display: inline-flex;
  align-items: center;
  gap: 24px;
  padding: 16px 24px;
  background: linear-gradient(135deg, rgba(255, 255, 255, 0.95), rgba(236, 253, 245, 0.65));
  border: 1px solid #dbeafe;
  border-radius: 12px;
  box-shadow: 0 8px 24px rgba(37, 99, 235, 0.06);
}

.ao-stat strong {
  display: block;
  font-size: 20px;
  font-weight: 800;
  color: var(--ao-primary);
}

.ao-stat span {
  font-size: 12px;
  color: var(--ao-muted);
}

.ao-stat-sep {
  width: 1px;
  height: 30px;
  background: #dbe1ee;
}

/* Right Market Widget */
.ao-market-widget {
  background: linear-gradient(180deg, #ffffff 0%, #f8fbff 100%);
  border: 1px solid #dbeafe;
  border-radius: 18px;
  padding: 20px;
  box-shadow:
    0 20px 50px rgba(37, 99, 235, 0.08),
    0 0 0 1px rgba(255, 255, 255, 0.8) inset;
}

.ao-widget-top {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 16px;
  gap: 10px;
}

.ao-widget-tabs {
  display: flex;
  gap: 6px;
  background: var(--ao-tint);
  padding: 4px;
  border-radius: 9px;
}

.ao-wtab {
  border: none;
  background: transparent;
  padding: 6px 12px;
  border-radius: 7px;
  font-size: 12.5px;
  font-weight: 700;
  color: var(--ao-muted);
  cursor: pointer;
}

.ao-wtab.is-active {
  background: #ffffff;
  color: var(--ao-primary);
  box-shadow: 0 2px 6px rgba(29, 36, 56, 0.08);
}

.ao-live-tag {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  font-size: 11.5px;
  font-weight: 700;
  color: var(--ao-green);
}

.ao-widget-price-row {
  display: flex;
  justify-content: space-between;
  align-items: flex-end;
  margin-bottom: 14px;
}

.ao-widget-sub {
  font-size: 11.5px;
  font-weight: 600;
  color: var(--ao-muted);
  letter-spacing: 0.04em;
}

.ao-widget-price {
  font-size: 28px;
  font-weight: 800;
  color: var(--ao-ink);
  font-variant-numeric: tabular-nums;
}

.ao-widget-chg {
  text-align: right;
  font-size: 14px;
  font-weight: 700;
}

.ao-widget-chg small {
  display: block;
  font-size: 11px;
  color: var(--ao-muted);
  font-weight: 500;
}

.ao-chart-wrap {
  background:
    linear-gradient(180deg, rgba(236, 253, 245, 0.45), rgba(239, 246, 255, 0.7)),
    #f8fafd;
  border: 1px solid #dbeafe;
  border-radius: 12px;
  padding: 12px 12px 8px;
  margin-bottom: 14px;
}

.ao-chart-svg {
  width: 100%;
  height: 125px;
  display: block;
}

.ao-chart-times {
  display: flex;
  justify-content: space-between;
  font-size: 11px;
  color: #8a94a6;
  margin-top: 4px;
}

.ao-signal-box {
  background: linear-gradient(90deg, #ecfdf5, #eff6ff);
  border: 1px solid #a7f3d0;
  border-radius: 12px;
  padding: 12px 14px;
  margin-bottom: 14px;
}

.ao-signal-head {
  display: flex;
  justify-content: space-between;
  align-items: center;
  font-size: 12.5px;
  margin-bottom: 10px;
}

.ao-signal-badge strong {
  color: var(--ao-green);
}

.ao-levels {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 8px;
}

.ao-level {
  background: #ffffff;
  border: 1px solid var(--ao-border);
  border-radius: 8px;
  padding: 8px 10px;
}

.ao-level span {
  display: block;
  font-size: 11px;
  color: var(--ao-muted);
}

.ao-level strong {
  font-size: 13.5px;
  color: var(--ao-ink);
}

.ao-widget-actions {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 10px;
}

.ao-btn-buy,
.ao-btn-sell {
  text-align: center;
  padding: 11px;
  border-radius: 9px;
  font-size: 13.5px;
  font-weight: 700;
  text-decoration: none;
  transition: transform 0.16s ease;
}

.ao-btn-buy {
  background: var(--ao-green);
  color: #ffffff;
}

.ao-btn-sell {
  background: #fef2f2;
  border: 1px solid #fecaca;
  color: var(--ao-red);
}

.ao-btn-buy:hover,
.ao-btn-sell:hover {
  transform: translateY(-1px);
}

/* Sections */
.ao-section {
  padding: 72px 0;
}

.ao-section-tint {
  background: linear-gradient(180deg, #f0f9ff 0%, #ecfdf5 100%);
  border-top: 1px solid #dbeafe;
  border-bottom: 1px solid #bbf7d0;
}

.ao-sec-head {
  text-align: center;
  max-width: 640px;
  margin: 0 auto 44px;
}

.ao-eyebrow {
  display: inline-block;
  font-size: 12px;
  font-weight: 700;
  letter-spacing: 0.08em;
  color: var(--ao-primary);
  margin-bottom: 8px;
}

.ao-h2 {
  font-size: clamp(26px, 3vw, 34px);
  font-weight: 800;
  letter-spacing: -0.02em;
  color: var(--ao-ink);
  margin: 0 0 12px;
}

.ao-sec-sub {
  font-size: 15.5px;
  color: var(--ao-muted);
  margin: 0;
  line-height: 1.6;
}

/* Products Grid */
.ao-products-grid {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 22px;
}

.ao-product-card {
  background: #ffffff;
  border: 1px solid var(--ao-border);
  border-radius: 16px;
  padding: 26px;
  transition: transform 0.2s ease, box-shadow 0.2s ease, border-color 0.2s ease;
}

.ao-product-card:hover {
  transform: translateY(-4px);
  box-shadow: 0 14px 32px rgba(37, 99, 235, 0.1);
  border-color: #93c5fd;
}

.ao-product-icon {
  width: 46px;
  height: 46px;
  border-radius: 12px;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 19px;
  margin-bottom: 16px;
}

.ao-product-card h3 {
  font-size: 17.5px;
  font-weight: 700;
  margin: 0 0 8px;
  color: var(--ao-ink);
}

.ao-product-card p {
  font-size: 14px;
  line-height: 1.6;
  color: var(--ao-muted);
  margin: 0 0 14px;
}

.ao-card-link {
  font-size: 13.5px;
  font-weight: 700;
  color: var(--ao-primary);
  text-decoration: none;
}

/* Market Pulse Table */
.ao-market-header {
  display: flex;
  justify-content: space-between;
  align-items: flex-end;
  flex-wrap: wrap;
  gap: 16px;
  margin-bottom: 24px;
}

.ao-tabs {
  display: flex;
  gap: 6px;
  background: var(--ao-tint);
  border: 1px solid var(--ao-border);
  padding: 4px;
  border-radius: 10px;
}

.ao-tab {
  border: none;
  background: transparent;
  padding: 8px 16px;
  border-radius: 7px;
  font-size: 13.5px;
  font-weight: 600;
  color: var(--ao-muted);
  cursor: pointer;
}

.ao-tab.is-active {
  background: var(--ao-primary);
  color: #ffffff;
}

.ao-table-card {
  background: #ffffff;
  border: 1px solid var(--ao-border);
  border-radius: 16px;
  overflow: hidden;
  box-shadow: 0 8px 24px rgba(29, 36, 56, 0.04);
}

.ao-table-wrap {
  overflow-x: auto;
}

.ao-table {
  width: 100%;
  border-collapse: collapse;
}

.ao-table th {
  text-align: left;
  padding: 14px 20px;
  font-size: 12px;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 0.05em;
  color: var(--ao-muted);
  background: #f8fafd;
  border-bottom: 1px solid var(--ao-border);
}

.ao-table td {
  padding: 15px 20px;
  font-size: 14px;
  border-bottom: 1px solid var(--ao-border);
  color: var(--ao-ink);
}

.ao-table tbody tr:hover {
  background: #f8faff;
}

.ao-inst {
  display: flex;
  align-items: center;
  gap: 12px;
}

.ao-inst-badge {
  width: 36px;
  height: 36px;
  border-radius: 10px;
  background: #eef2ff;
  color: var(--ao-primary);
  font-weight: 800;
  font-size: 12.5px;
  display: flex;
  align-items: center;
  justify-content: center;
}

.ao-inst-sym {
  font-weight: 700;
  color: var(--ao-ink);
}

.ao-inst-name {
  font-size: 12px;
  color: var(--ao-muted);
}

.ao-mono {
  font-variant-numeric: tabular-nums;
  font-weight: 600;
}

.ao-muted {
  color: var(--ao-muted);
}

.ao-chg-pill {
  display: inline-block;
  padding: 4px 10px;
  border-radius: 999px;
  font-size: 12.5px;
  font-weight: 700;
}

.ao-chg-pill.is-up {
  background: #ecfdf5;
}

.ao-chg-pill.is-down {
  background: #fef2f2;
}

.ao-bias-pill {
  display: inline-block;
  padding: 4px 10px;
  border-radius: 6px;
  font-size: 12px;
  font-weight: 700;
}

.ao-bias-pill.is-bull {
  background: #ecfdf5;
  color: var(--ao-green);
}

.ao-bias-pill.is-neutral {
  background: #f1f5f9;
  color: #475569;
}

.ao-trade-btn {
  display: inline-block;
  padding: 6px 14px;
  border-radius: 7px;
  border: 1px solid #c7d2fe;
  background: #eef2ff;
  color: var(--ao-primary);
  font-size: 13px;
  font-weight: 700;
  text-decoration: none;
}

.ao-trade-btn:hover {
  background: var(--ao-primary);
  color: #ffffff;
}

.text-right {
  text-align: right;
}

.ao-table-foot {
  display: flex;
  justify-content: space-between;
  align-items: center;
  flex-wrap: wrap;
  gap: 12px;
  padding: 14px 20px;
  background: #f8fafd;
  font-size: 13px;
  color: var(--ao-muted);
}

.ao-link {
  color: var(--ao-primary);
  font-weight: 700;
  text-decoration: none;
}

/* Steps */
.ao-steps-grid {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 22px;
}

.ao-step-card {
  background: #ffffff;
  border: 1px solid var(--ao-border);
  border-radius: 16px;
  padding: 28px;
}

.ao-step-num {
  width: 42px;
  height: 42px;
  border-radius: 10px;
  background: #eef2ff;
  color: var(--ao-primary);
  font-weight: 800;
  font-size: 15px;
  display: flex;
  align-items: center;
  justify-content: center;
  margin-bottom: 16px;
}

.ao-step-card h3 {
  font-size: 17.5px;
  font-weight: 700;
  margin: 0 0 8px;
}

.ao-step-card p {
  font-size: 14px;
  color: var(--ao-muted);
  margin: 0;
  line-height: 1.6;
}

/* Plans */
.ao-plans-grid {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 22px;
}

.ao-plan-card {
  position: relative;
  background: #ffffff;
  border: 1px solid var(--ao-border);
  border-radius: 18px;
  padding: 28px;
}

.ao-plan-card.is-featured {
  border: 2px solid var(--ao-primary);
  box-shadow: 0 18px 40px rgba(63, 91, 217, 0.12);
}

.ao-plan-badge {
  position: absolute;
  top: -12px;
  right: 20px;
  background: var(--ao-primary);
  color: #ffffff;
  font-size: 11.5px;
  font-weight: 700;
  padding: 4px 12px;
  border-radius: 999px;
}

.ao-plan-card h3 {
  font-size: 20px;
  font-weight: 800;
  margin: 0 0 6px;
}

.ao-plan-desc {
  font-size: 13.5px;
  color: var(--ao-muted);
  margin: 0 0 18px;
}

.ao-plan-price {
  margin-bottom: 20px;
}

.ao-plan-price strong {
  font-size: 32px;
  font-weight: 800;
  color: var(--ao-ink);
}

.ao-plan-price span {
  font-size: 14px;
  color: var(--ao-muted);
  margin-left: 4px;
}

.ao-plan-list {
  list-style: none;
  padding: 0;
  margin: 0 0 24px;
}

.ao-plan-list li {
  display: flex;
  align-items: center;
  gap: 10px;
  font-size: 14px;
  color: #334155;
  padding: 7px 0;
}

.ao-plan-list i {
  color: var(--ao-green);
}

/* Reviews */
.ao-reviews-grid {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 22px;
}

.ao-review-card {
  background: #ffffff;
  border: 1px solid var(--ao-border);
  border-radius: 16px;
  padding: 24px;
}

.ao-stars {
  color: #f59e0b;
  font-size: 15px;
  margin-bottom: 12px;
}

.ao-review-text {
  font-size: 14px;
  line-height: 1.65;
  color: #334155;
  margin: 0 0 18px;
}

.ao-review-author {
  display: flex;
  align-items: center;
  gap: 12px;
}

.ao-avatar {
  width: 38px;
  height: 38px;
  border-radius: 50%;
  background: #eef2ff;
  color: var(--ao-primary);
  font-weight: 800;
  font-size: 13px;
  display: flex;
  align-items: center;
  justify-content: center;
}

.ao-author-name {
  font-size: 14px;
  font-weight: 700;
}

.ao-author-role {
  font-size: 12px;
  color: var(--ao-muted);
}

/* FAQ */
.ao-faq-wrap {
  max-width: 780px;
}

.ao-faq-list {
  display: flex;
  flex-direction: column;
  gap: 12px;
}

.ao-faq-item {
  background: #ffffff;
  border: 1px solid var(--ao-border);
  border-radius: 12px;
  overflow: hidden;
}

.ao-faq-q {
  width: 100%;
  background: transparent;
  border: none;
  padding: 18px 20px;
  display: flex;
  justify-content: space-between;
  align-items: center;
  font-size: 15px;
  font-weight: 700;
  color: var(--ao-ink);
  cursor: pointer;
  text-align: left;
}

.ao-faq-plus {
  font-size: 20px;
  color: var(--ao-primary);
}

.ao-faq-a {
  padding: 0 20px 18px;
  font-size: 14px;
  line-height: 1.65;
  color: var(--ao-muted);
}

/* Footer */
.ao-footer {
  background: var(--ao-tint);
  border-top: 1px solid var(--ao-border);
  padding: 48px 0 32px;
}

.ao-ft-top {
  display: flex;
  justify-content: space-between;
  align-items: center;
  flex-wrap: wrap;
  gap: 16px;
  background: #ffffff;
  border: 1px solid var(--ao-border);
  border-radius: 14px;
  padding: 16px 22px;
  margin-bottom: 36px;
}

.ao-ft-status {
  display: flex;
  align-items: center;
  flex-wrap: wrap;
  gap: 10px;
  font-size: 13.5px;
  color: var(--ao-muted);
}

.ao-ft-status strong {
  color: var(--ao-green);
}

.ao-ft-sep {
  color: #cbd5e1;
}

.ao-ft-actions {
  display: flex;
  gap: 10px;
}

.ao-ft-grid {
  display: grid;
  grid-template-columns: 1.6fr 1fr 1fr 1fr;
  gap: 32px;
  padding-bottom: 32px;
  border-bottom: 1px solid var(--ao-border);
}

.ao-ft-desc {
  margin: 14px 0 16px;
  font-size: 13.5px;
  line-height: 1.65;
  color: var(--ao-muted);
  max-width: 330px;
}

.ao-ft-chips {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
}

.ao-ft-chips span {
  font-size: 11.5px;
  font-weight: 600;
  padding: 4px 10px;
  border-radius: 999px;
  background: #eef2ff;
  color: var(--ao-primary);
}

.ao-ft-col h4 {
  font-size: 12.5px;
  font-weight: 800;
  text-transform: uppercase;
  letter-spacing: 0.06em;
  color: var(--ao-ink);
  margin: 0 0 12px;
}

.ao-ft-col a {
  display: block;
  font-size: 14px;
  color: var(--ao-muted);
  text-decoration: none;
  padding: 5px 0;
}

.ao-ft-col a:hover {
  color: var(--ao-primary);
}

.ao-ft-risk {
  margin-top: 22px;
  padding: 14px 18px;
  background: #ffffff;
  border: 1px solid var(--ao-border);
  border-radius: 10px;
  font-size: 12px;
  line-height: 1.6;
  color: var(--ao-muted);
}

.ao-ft-bottom {
  margin-top: 18px;
  display: flex;
  justify-content: space-between;
  align-items: center;
  flex-wrap: wrap;
  gap: 12px;
  font-size: 13px;
  color: var(--ao-muted);
}

.ao-ft-meta {
  display: flex;
  gap: 10px;
}

.ao-ft-meta a {
  color: var(--ao-muted);
  text-decoration: none;
}

.ao-ft-meta a:hover {
  color: var(--ao-primary);
}

/* Responsive */
@media (max-width: 960px) {
  .ao-hero-grid,
  .ao-products-grid,
  .ao-steps-grid,
  .ao-plans-grid,
  .ao-reviews-grid {
    grid-template-columns: 1fr;
  }
  .ao-ft-grid {
    grid-template-columns: 1fr 1fr;
  }
}

@media (max-width: 768px) {
  .ao-nav {
    display: none;
    position: absolute;
    top: 70px;
    left: 0;
    right: 0;
    background: #ffffff;
    border-bottom: 1px solid var(--ao-border);
    flex-direction: column;
    padding: 20px 24px;
    gap: 14px;
    box-shadow: 0 12px 30px rgba(29, 36, 56, 0.08);
  }
  .ao-nav.is-open {
    display: flex;
  }
  .ao-nav-mobile-actions {
    display: flex;
    flex-direction: column;
    gap: 8px;
    width: 100%;
    padding-top: 10px;
    border-top: 1px solid var(--ao-border);
  }
  .ao-header-actions .ao-btn {
    display: none;
  }
  .ao-burger {
    display: flex;
  }
  .ao-quick-form {
    flex-direction: column;
  }
  .ao-ft-grid {
    grid-template-columns: 1fr;
  }
}
</style>
