<template>
  <div class="mg-page">
    <!-- Subtle Ambient Background -->
    <div class="mg-bg" aria-hidden="true">
      <div class="mg-grid"></div>
      <div class="mg-glow mg-glow-1"></div>
      <div class="mg-glow mg-glow-2"></div>
    </div>

    <!-- Live Market Ticker Strip -->
    <div class="mg-ticker-bar">
      <div class="mg-ticker-track">
        <div class="mg-ticker-group" v-for="copy in 2" :key="copy">
          <div class="mg-ticker-item" v-for="item in tickerItems" :key="copy + '-' + item.symbol">
            <span class="mg-ticker-sym">{{ item.symbol }}</span>
            <span class="mg-ticker-price">{{ item.price }}</span>
            <span class="mg-ticker-chg" :class="item.positive ? 'is-up' : 'is-down'">
              {{ item.positive ? '+' : '' }}{{ item.change }}%
            </span>
          </div>
        </div>
      </div>
    </div>

    <!-- Sticky Glass Header -->
    <header class="mg-header" :class="{ 'is-scrolled': isScrolled }">
      <div class="mg-container mg-header-inner">
        <a href="/" class="mg-brand">
          <img src="../logo.png" alt="Macxgain" class="mg-logo" />
          <span class="mg-brand-text">Macx<span>gain</span></span>
        </a>

        <nav class="mg-nav" :class="{ 'is-open': mobileMenuOpen }">
          <a href="#top" class="mg-nav-link is-active" @click="mobileMenuOpen = false">Home</a>
          <a href="#features" class="mg-nav-link" @click="mobileMenuOpen = false">Features</a>
          <a href="#plans" class="mg-nav-link" @click="mobileMenuOpen = false">Plans</a>
          <a href="#faq" class="mg-nav-link" @click="mobileMenuOpen = false">FAQ</a>

          <div class="mg-nav-mobile-actions">
            <a href="/login" class="mg-btn mg-btn-ghost mg-btn-full">Login</a>
            <a href="/register" class="mg-btn mg-btn-primary mg-btn-full">Get Started</a>
          </div>
        </nav>

        <div class="mg-header-actions">
          <a href="/login" class="mg-btn mg-btn-ghost">Login</a>
          <a href="/register" class="mg-btn mg-btn-primary">
            Get Started
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
          </a>
        </div>

        <button
          class="mg-burger"
          :class="{ 'is-open': mobileMenuOpen }"
          @click.stop="mobileMenuOpen = !mobileMenuOpen"
          aria-label="Toggle menu"
        >
          <span></span>
          <span></span>
          <span></span>
        </button>
      </div>
    </header>

    <!-- Hero Section -->
    <section id="top" class="mg-hero">
      <div class="mg-container mg-hero-grid">
        <!-- Hero Left -->
        <div class="mg-hero-copy">
          <div class="mg-pill">
            <span class="mg-pulse-dot"></span>
            <span>AI Execution Engine v3.2</span>
            <span class="mg-pill-sep">•</span>
            <span class="mg-pill-muted">NSE, F&amp;O &amp; Commodities</span>
          </div>

          <h1 class="mg-h1">
            Trade Indian Markets with
            <span class="mg-gradient-text">Institutional AI Precision</span>
          </h1>

          <p class="mg-lead">
            Decode real-time option chains, capture high-probability breakouts, and execute orders in milliseconds—built for active Indian traders who demand clarity over clutter.
          </p>

          <div class="mg-hero-cta">
            <a href="/register" class="mg-btn mg-btn-primary mg-btn-lg">
              Start Trading Free
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
            </a>
            <a href="/markets" class="mg-btn mg-btn-secondary mg-btn-lg">
              Explore Live Markets
            </a>
          </div>

          <div class="mg-hero-metrics">
            <div class="mg-metric">
              <div class="mg-metric-val">₹2.5Cr+</div>
              <div class="mg-metric-lbl">Daily Volume</div>
            </div>
            <div class="mg-metric-div"></div>
            <div class="mg-metric">
              <div class="mg-metric-val">95.8%</div>
              <div class="mg-metric-lbl">Signal Accuracy</div>
            </div>
            <div class="mg-metric-div"></div>
            <div class="mg-metric">
              <div class="mg-metric-val">&lt;12ms</div>
              <div class="mg-metric-lbl">Order Latency</div>
            </div>
          </div>
        </div>

        <!-- Hero Right: Interactive Live Terminal Preview -->
        <div class="mg-terminal-wrap">
          <div class="mg-terminal">
            <div class="mg-terminal-bar">
              <div class="mg-terminal-dots">
                <span></span><span></span><span></span>
              </div>
              <div class="mg-terminal-tabs">
                <button
                  v-for="(asset, idx) in terminalAssets"
                  :key="asset.symbol"
                  class="mg-term-tab"
                  :class="{ 'is-active': activeAssetIndex === idx }"
                  @click="activeAssetIndex = idx"
                >
                  {{ asset.symbol }}
                </button>
              </div>
              <div class="mg-live-badge">
                <span class="mg-pulse-dot"></span> LIVE
              </div>
            </div>

            <div class="mg-terminal-body">
              <!-- Price Header -->
              <div class="mg-term-price-row">
                <div>
                  <div class="mg-term-sym-name">{{ currentAsset.name }}</div>
                  <div class="mg-term-price">
                    ₹{{ currentAsset.price.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) }}
                  </div>
                </div>
                <div class="mg-term-delta" :class="currentAsset.change >= 0 ? 'is-up' : 'is-down'">
                  <span>{{ currentAsset.change >= 0 ? '▲' : '▼' }} {{ Math.abs(currentAsset.change).toFixed(2) }}%</span>
                  <small>Today</small>
                </div>
              </div>

              <!-- SVG Interactive Area Chart -->
              <div class="mg-chart-box">
                <svg viewBox="0 0 420 150" class="mg-chart-svg" preserveAspectRatio="none">
                  <defs>
                    <linearGradient id="mgAreaGrad" x1="0" y1="0" x2="0" y2="1">
                      <stop offset="0%" stop-color="#00e599" stop-opacity="0.32" />
                      <stop offset="100%" stop-color="#00e599" stop-opacity="0.0" />
                    </linearGradient>
                  </defs>
                  <!-- Subtle grid lines -->
                  <line x1="0" y1="30" x2="420" y2="30" stroke="rgba(255,255,255,0.05)" stroke-dasharray="4 4" />
                  <line x1="0" y1="75" x2="420" y2="75" stroke="rgba(255,255,255,0.05)" stroke-dasharray="4 4" />
                  <line x1="0" y1="120" x2="420" y2="120" stroke="rgba(255,255,255,0.05)" stroke-dasharray="4 4" />
                  <!-- Area fill -->
                  <path :d="currentAsset.areaPath" fill="url(#mgAreaGrad)" />
                  <!-- Line stroke -->
                  <path :d="currentAsset.linePath" fill="none" stroke="#00e599" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" />
                  <!-- Active end point -->
                  <circle :cx="currentAsset.endX" :cy="currentAsset.endY" r="4.5" fill="#00e599" />
                  <circle :cx="currentAsset.endX" :cy="currentAsset.endY" r="10" fill="rgba(0,229,153,0.22)" />
                </svg>
                <div class="mg-chart-times">
                  <span>09:15</span>
                  <span>10:30</span>
                  <span>12:00</span>
                  <span>13:30</span>
                  <span>15:30</span>
                </div>
              </div>

              <!-- AI Signal Card inside Terminal -->
              <div class="mg-ai-signal-box">
                <div class="mg-ai-signal-top">
                  <div class="mg-ai-tag">
                    <span class="mg-ai-spark">✦</span> AI Signal: <strong>{{ currentAsset.signal }}</strong>
                  </div>
                  <div class="mg-ai-conf">
                    Confidence <span>{{ currentAsset.confidence }}%</span>
                  </div>
                </div>
                <div class="mg-conf-bar">
                  <div class="mg-conf-fill" :style="{ width: currentAsset.confidence + '%' }"></div>
                </div>
                <div class="mg-trade-levels">
                  <div class="mg-level">
                    <span>Entry</span>
                    <strong>₹{{ currentAsset.entry }}</strong>
                  </div>
                  <div class="mg-level is-target">
                    <span>Target</span>
                    <strong>₹{{ currentAsset.target }}</strong>
                  </div>
                  <div class="mg-level is-sl">
                    <span>Stop Loss</span>
                    <strong>₹{{ currentAsset.sl }}</strong>
                  </div>
                </div>
              </div>

              <!-- Quick Order Footer -->
              <div class="mg-term-actions">
                <a href="/login" class="mg-order-btn is-buy">Buy / Long</a>
                <a href="/login" class="mg-order-btn is-sell">Sell / Short</a>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- Trust Metrics Strip -->
    <section class="mg-stats-strip">
      <div class="mg-container">
        <div class="mg-stats-grid">
          <div class="mg-stat-card" v-for="stat in platformStats" :key="stat.label">
            <div class="mg-stat-value">{{ stat.value }}</div>
            <div class="mg-stat-label">{{ stat.label }}</div>
          </div>
        </div>
      </div>
    </section>

    <!-- Bento Features Section -->
    <section id="features" class="mg-section">
      <div class="mg-container">
        <div class="mg-section-head">
          <span class="mg-eyebrow">BUILT FOR SPEED &amp; CLARITY</span>
          <h2 class="mg-h2">Everything you need to trade with an edge</h2>
          <p class="mg-section-sub">
            Institutional-grade tooling stripped of bloat—engineered to help you spot setups faster and protect capital automatically.
          </p>
        </div>

        <div class="mg-bento">
          <!-- Large Feature Card 1 -->
          <div class="mg-bento-card mg-bento-wide">
            <div class="mg-bento-icon">
              <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2v4m0 12v4M4.93 4.93l2.83 2.83m8.48 8.48 2.83 2.83M2 12h4m12 0h4M4.93 19.07l2.83-2.83m8.48-8.48 2.83-2.83"/></svg>
            </div>
            <h3>Neural Signal Engine</h3>
            <p>Scans 10,000+ price, volume, and open-interest ticks per second to surface clean directional setups with exact entry, target, and stop-loss zones.</p>
            <div class="mg-tf-pills">
              <span class="mg-tf-pill is-on">5m • Bullish</span>
              <span class="mg-tf-pill is-on">15m • Breakout</span>
              <span class="mg-tf-pill is-on">1H • Strong Buy</span>
              <span class="mg-tf-pill">1D • Uptrend</span>
            </div>
          </div>

          <!-- Feature Card 2 -->
          <div class="mg-bento-card">
            <div class="mg-bento-icon is-cyan">
              <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 3v18h18"/><path d="m19 9-5 5-4-4-3 3"/></svg>
            </div>
            <h3>Live Option Chain &amp; Greeks</h3>
            <p>Track real-time OI buildup, PCR shifts, IV percentile, and live Delta/Theta across NIFTY &amp; BANKNIFTY strikes.</p>
            <div class="mg-mini-greeks">
              <div><span>Δ Delta</span><strong>0.62</strong></div>
              <div><span>Θ Theta</span><strong>-14.2</strong></div>
              <div><span>IV</span><strong>13.8%</strong></div>
            </div>
          </div>

          <!-- Feature Card 3 -->
          <div class="mg-bento-card">
            <div class="mg-bento-icon is-amber">
              <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
            </div>
            <h3>Automated Risk Guard</h3>
            <p>Lock in profits with trailing stop-losses, daily drawdown caps, and instant one-click square-off protection.</p>
          </div>

          <!-- Feature Card 4 -->
          <div class="mg-bento-card">
            <div class="mg-bento-icon">
              <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect width="20" height="14" x="2" y="5" rx="2"/><line x1="2" x2="22" y1="10" y2="10"/></svg>
            </div>
            <h3>Instant UPI &amp; Bank Settlements</h3>
            <p>Deposit funds seamlessly and withdraw profits straight to your verified bank account with full transaction audit logs.</p>
          </div>

          <!-- Large Feature Card 5 -->
          <div class="mg-bento-card mg-bento-wide">
            <div class="mg-bento-icon is-cyan">
              <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/></svg>
            </div>
            <h3>Multi-Segment Execution in One Workspace</h3>
            <p>Switch effortlessly between NSE Equities, Index Futures &amp; Options, and MCX Commodities without juggling multiple tabs or terminals.</p>
            <div class="mg-segment-row">
              <span>NSE Equity</span>
              <span>Index F&amp;O</span>
              <span>Stock Options</span>
              <span>MCX Gold &amp; Crude</span>
              <span>Currency</span>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- Live Market Snapshot Table -->
    <section class="mg-section mg-section-alt">
      <div class="mg-container">
        <div class="mg-market-head">
          <div>
            <span class="mg-eyebrow">MARKET PULSE</span>
            <h2 class="mg-h2">Track live momentum at a glance</h2>
          </div>
          <div class="mg-filter-tabs">
            <button
              v-for="tab in marketTabs"
              :key="tab"
              class="mg-filter-btn"
              :class="{ 'is-active': activeMarketTab === tab }"
              @click="activeMarketTab = tab"
            >
              {{ tab }}
            </button>
          </div>
        </div>

        <div class="mg-table-card">
          <div class="mg-table-wrap">
            <table class="mg-table">
              <thead>
                <tr>
                  <th>Instrument</th>
                  <th>Last Price (LTP)</th>
                  <th>24h Change</th>
                  <th>Volume</th>
                  <th>AI Sentiment</th>
                  <th class="text-right">Action</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="row in filteredMarketRows" :key="row.symbol">
                  <td>
                    <div class="mg-inst-cell">
                      <span class="mg-inst-avatar">{{ row.symbol.slice(0, 2) }}</span>
                      <div>
                        <div class="mg-inst-sym">{{ row.symbol }}</div>
                        <div class="mg-inst-name">{{ row.name }}</div>
                      </div>
                    </div>
                  </td>
                  <td class="mg-mono">₹{{ row.price }}</td>
                  <td>
                    <span class="mg-chg-pill" :class="row.positive ? 'is-up' : 'is-down'">
                      {{ row.positive ? '+' : '' }}{{ row.change }}%
                    </span>
                  </td>
                  <td class="mg-mono mg-muted">{{ row.volume }}</td>
                  <td>
                    <span class="mg-sent-pill" :class="row.sentimentClass">{{ row.sentiment }}</span>
                  </td>
                  <td class="text-right">
                    <a href="/markets" class="mg-table-action">Trade →</a>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
          <div class="mg-table-footer">
            <span>Showing snapshot of top NSE &amp; F&amp;O instruments</span>
            <a href="/markets" class="mg-link-inline">View all markets →</a>
          </div>
        </div>
      </div>
    </section>

    <!-- How It Works -->
    <section class="mg-section">
      <div class="mg-container">
        <div class="mg-section-head">
          <span class="mg-eyebrow">GET STARTED IN MINUTES</span>
          <h2 class="mg-h2">From signup to your first trade in 3 steps</h2>
        </div>

        <div class="mg-steps">
          <div class="mg-step-card" v-for="step in steps" :key="step.num">
            <div class="mg-step-num">{{ step.num }}</div>
            <h3>{{ step.title }}</h3>
            <p>{{ step.desc }}</p>
          </div>
        </div>
      </div>
    </section>

    <!-- Pricing / Account Tiers -->
    <section id="plans" class="mg-section mg-section-alt">
      <div class="mg-container">
        <div class="mg-section-head">
          <span class="mg-eyebrow">TRANSPARENT PLANS</span>
          <h2 class="mg-h2">Choose the desk that fits your style</h2>
          <p class="mg-section-sub">Start free with zero hidden platform charges. Upgrade anytime as your volume grows.</p>
        </div>

        <div class="mg-plans-grid">
          <div
            class="mg-plan-card"
            v-for="plan in plans"
            :key="plan.name"
            :class="{ 'is-featured': plan.featured }"
          >
            <div v-if="plan.featured" class="mg-plan-badge">Most Popular</div>
            <div class="mg-plan-top">
              <h3>{{ plan.name }}</h3>
              <p class="mg-plan-desc">{{ plan.desc }}</p>
              <div class="mg-plan-price">
                <span class="mg-price-num">{{ plan.price }}</span>
                <span class="mg-price-unit">{{ plan.period }}</span>
              </div>
            </div>
            <ul class="mg-plan-list">
              <li v-for="feat in plan.features" :key="feat">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#00e599" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                <span>{{ feat }}</span>
              </li>
            </ul>
            <a
              href="/register"
              class="mg-btn mg-btn-full"
              :class="plan.featured ? 'mg-btn-primary' : 'mg-btn-secondary'"
            >
              {{ plan.cta }}
            </a>
          </div>
        </div>
      </div>
    </section>

    <!-- Trader Testimonials -->
    <section class="mg-section">
      <div class="mg-container">
        <div class="mg-section-head">
          <span class="mg-eyebrow">TRADER STORIES</span>
          <h2 class="mg-h2">Trusted by active traders across India</h2>
        </div>

        <div class="mg-reviews-grid">
          <div class="mg-review-card" v-for="rev in reviews" :key="rev.name">
            <div class="mg-stars">★★★★★</div>
            <p class="mg-review-text">"{{ rev.quote }}"</p>
            <div class="mg-review-author">
              <div class="mg-avatar">{{ rev.initials }}</div>
              <div>
                <div class="mg-author-name">{{ rev.name }}</div>
                <div class="mg-author-role">{{ rev.role }}</div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- FAQ Accordion -->
    <section id="faq" class="mg-section mg-section-alt">
      <div class="mg-container mg-faq-container">
        <div class="mg-section-head">
          <span class="mg-eyebrow">QUESTIONS &amp; ANSWERS</span>
          <h2 class="mg-h2">Frequently asked questions</h2>
        </div>

        <div class="mg-faq-list">
          <div
            class="mg-faq-item"
            v-for="(faq, idx) in faqs"
            :key="faq.q"
            :class="{ 'is-open': openFaq === idx }"
          >
            <button class="mg-faq-q" @click="openFaq = openFaq === idx ? null : idx">
              <span>{{ faq.q }}</span>
              <span class="mg-faq-icon">{{ openFaq === idx ? '−' : '+' }}</span>
            </button>
            <div class="mg-faq-a" v-show="openFaq === idx">
              <p>{{ faq.a }}</p>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- Final CTA Banner -->
    <section class="mg-cta-section">
      <div class="mg-container">
        <div class="mg-cta-box">
          <div class="mg-cta-copy">
            <h2>Ready to upgrade your trading edge?</h2>
            <p>Open your Macxgain account in under 2 minutes and experience real-time AI market intelligence.</p>
          </div>
          <div class="mg-cta-actions">
            <a href="/register" class="mg-btn mg-btn-primary mg-btn-lg">Create Free Account</a>
            <a href="/login" class="mg-btn mg-btn-secondary mg-btn-lg">Login to Terminal</a>
          </div>
        </div>
      </div>
    </section>

    <!-- Clean Footer -->
    <footer class="mg-footer">
      <div class="mg-container">
        <div class="mg-footer-grid">
          <div class="mg-footer-brand">
            <a href="/" class="mg-brand">
              <img src="../logo.png" alt="Macxgain" class="mg-logo" />
              <span class="mg-brand-text">Macx<span>gain</span></span>
            </a>
            <p class="mg-footer-desc">
              Next-generation AI trading workspace built for speed, precision, and disciplined risk management across Indian financial markets.
            </p>
          </div>

          <div class="mg-footer-col">
            <h4>Platform</h4>
            <a href="#features">AI Signal Engine</a>
            <a href="/markets">Live Markets</a>
            <a href="#plans">Account Plans</a>
            <a href="/login">Web Terminal</a>
          </div>

          <div class="mg-footer-col">
            <h4>Account</h4>
            <a href="/register">Open Account</a>
            <a href="/login">Trader Login</a>
            <a href="#faq">Help &amp; FAQ</a>
          </div>

          <div class="mg-footer-col">
            <h4>Support</h4>
            <a href="#faq">24/7 Desk Support</a>
            <a href="/terms-and-conditions">Terms &amp; Conditions</a>
            <a href="#plans">Fee Structure</a>
          </div>
        </div>

        <div class="mg-footer-bottom">
          <p class="mg-disclaimer">
            Risk Disclosure: Trading in equities, futures, options, and derivatives involves substantial risk of loss and is not suitable for every investor. Past performance of AI models does not guarantee future results.
          </p>
          <div class="mg-copyright">
            © {{ currentYear }} Macxgain. All rights reserved.
          </div>
        </div>
      </div>
    </footer>
  </div>
</template>

<script>
export default {
  name: "MacxgainLandingPage",
  data() {
    return {
      mobileMenuOpen: false,
      isScrolled: false,
      activeAssetIndex: 0,
      activeMarketTab: "Indices",
      openFaq: 0,
      tickInterval: null,
      currentYear: new Date().getFullYear(),

      tickerItems: [
        { symbol: "NIFTY 50", price: "24,685.40", change: "0.84", positive: true },
        { symbol: "BANKNIFTY", price: "52,410.15", change: "1.12", positive: true },
        { symbol: "SENSEX", price: "81,245.80", change: "0.76", positive: true },
        { symbol: "RELIANCE", price: "2,984.50", change: "1.45", positive: true },
        { symbol: "TCS", price: "4,128.20", change: "-0.32", positive: false },
        { symbol: "HDFCBANK", price: "1,742.90", change: "0.95", positive: true },
        { symbol: "INFY", price: "1,896.10", change: "-0.18", positive: false },
        { symbol: "ICICIBANK", price: "1,318.60", change: "1.28", positive: true },
        { symbol: "GOLD MCX", price: "76,840.00", change: "0.61", positive: true },
      ],

      terminalAssets: [
        {
          symbol: "NIFTY 50",
          name: "NSE • NIFTY 50 INDEX",
          price: 24685.4,
          change: 0.84,
          signal: "STRONG BUY",
          confidence: 94.7,
          entry: "24,640",
          target: "24,820",
          sl: "24,565",
          linePath: "M0,122 C40,118 70,104 110,96 C150,88 180,102 220,76 C260,50 300,62 340,40 C375,22 395,28 416,18",
          areaPath: "M0,122 C40,118 70,104 110,96 C150,88 180,102 220,76 C260,50 300,62 340,40 C375,22 395,28 416,18 L416,150 L0,150 Z",
          endX: 416,
          endY: 18,
        },
        {
          symbol: "BANKNIFTY",
          name: "NSE • NIFTY BANK INDEX",
          price: 52410.15,
          change: 1.12,
          signal: "BULLISH BREAKOUT",
          confidence: 92.3,
          entry: "52,250",
          target: "52,780",
          sl: "52,040",
          linePath: "M0,128 C45,115 80,122 125,92 C170,62 210,80 255,58 C300,36 340,46 380,26 C398,18 408,22 416,16",
          areaPath: "M0,128 C45,115 80,122 125,92 C170,62 210,80 255,58 C300,36 340,46 380,26 C398,18 408,22 416,16 L416,150 L0,150 Z",
          endX: 416,
          endY: 16,
        },
        {
          symbol: "RELIANCE",
          name: "NSE • RELIANCE INDUSTRIES",
          price: 2984.5,
          change: 1.45,
          signal: "MOMENTUM BUY",
          confidence: 96.1,
          entry: "2,968",
          target: "3,045",
          sl: "2,940",
          linePath: "M0,130 C50,126 90,110 135,105 C180,100 220,72 265,64 C310,56 355,34 416,20",
          areaPath: "M0,130 C50,126 90,110 135,105 C180,100 220,72 265,64 C310,56 355,34 416,20 L416,150 L0,150 Z",
          endX: 416,
          endY: 20,
        },
      ],

      platformStats: [
        { value: "50,000+", label: "Active Indian Traders" },
        { value: "12M+", label: "Orders Executed" },
        { value: "99.98%", label: "Platform Uptime" },
        { value: "24/7", label: "Dedicated Trade Desk" },
      ],

      marketTabs: ["Indices", "Top Gainers", "F&O Active"],

      marketData: {
        Indices: [
          { symbol: "NIFTY 50", name: "NSE Benchmark Index", price: "24,685.40", change: "0.84", positive: true, volume: "248.4M", sentiment: "Strong Buy", sentimentClass: "is-bull" },
          { symbol: "BANKNIFTY", name: "Nifty Bank Index", price: "52,410.15", change: "1.12", positive: true, volume: "162.9M", sentiment: "Bullish", sentimentClass: "is-bull" },
          { symbol: "FINNIFTY", name: "Nifty Financial Services", price: "23,890.65", change: "0.62", positive: true, volume: "94.1M", sentiment: "Bullish", sentimentClass: "is-bull" },
          { symbol: "MIDCPNIFTY", name: "Nifty Midcap Select", price: "12,945.20", change: "-0.24", positive: false, volume: "71.8M", sentiment: "Neutral", sentimentClass: "is-neutral" },
        ],
        "Top Gainers": [
          { symbol: "TATAMOTORS", name: "Tata Motors Ltd.", price: "986.40", change: "3.42", positive: true, volume: "18.2M", sentiment: "Strong Buy", sentimentClass: "is-bull" },
          { symbol: "RELIANCE", name: "Reliance Industries", price: "2,984.50", change: "1.45", positive: true, volume: "11.6M", sentiment: "Bullish", sentimentClass: "is-bull" },
          { symbol: "ICICIBANK", name: "ICICI Bank Ltd.", price: "1,318.60", change: "1.28", positive: true, volume: "14.9M", sentiment: "Bullish", sentimentClass: "is-bull" },
          { symbol: "SBIN", name: "State Bank of India", price: "842.15", change: "1.09", positive: true, volume: "19.5M", sentiment: "Buy", sentimentClass: "is-bull" },
        ],
        "F&O Active": [
          { symbol: "NIFTY 24700 CE", name: "Weekly Call Option", price: "148.60", change: "24.80", positive: true, volume: "42.1M OI", sentiment: "High Momentum", sentimentClass: "is-bull" },
          { symbol: "BANKNIFTY 52500 CE", name: "Weekly Call Option", price: "312.40", change: "18.40", positive: true, volume: "29.4M OI", sentiment: "Bullish", sentimentClass: "is-bull" },
          { symbol: "NIFTY 24600 PE", name: "Weekly Put Option", price: "84.25", change: "-16.20", positive: false, volume: "38.7M OI", sentiment: "Unwinding", sentimentClass: "is-bear" },
          { symbol: "RELIANCE FUT", name: "Current Month Future", price: "2,992.80", change: "1.51", positive: true, volume: "6.4M OI", sentiment: "Long Buildup", sentimentClass: "is-bull" },
        ],
      },

      steps: [
        {
          num: "01",
          title: "Create Account & Verify KYC",
          desc: "Sign up in 60 seconds and complete fast digital KYC verification straight from your dashboard.",
        },
        {
          num: "02",
          title: "Fund Your Trading Wallet",
          desc: "Add funds securely via UPI or bank transfer with instant balance reflection and transparent ledgers.",
        },
        {
          num: "03",
          title: "Trade with AI Signals",
          desc: "Access live option chains, AI breakout alerts, and one-click execution with automated stop-loss protection.",
        },
      ],

      plans: [
        {
          name: "Starter",
          desc: "For new traders getting started with live markets.",
          price: "₹0",
          period: "/ forever",
          featured: false,
          cta: "Start Free",
          features: [
            "Real-time NSE & Index market watch",
            "Standard charting & indicators",
            "Instant wallet deposits & withdrawals",
            "Basic daily AI market summary",
          ],
        },
        {
          name: "Pro Trader",
          desc: "Built for active intraday & F&O traders.",
          price: "₹999",
          period: "/ month",
          featured: true,
          cta: "Upgrade to Pro",
          features: [
            "Real-time AI Buy/Sell signals (95.8% accuracy)",
            "Full Option Chain with live Greeks & OI",
            "Automated Trailing Stop-Loss & Risk Guard",
            "Priority order routing & 24/7 support",
          ],
        },
        {
          name: "VIP Desk",
          desc: "For high-volume & institutional desks.",
          price: "₹2,999",
          period: "/ month",
          featured: false,
          cta: "Go VIP",
          features: [
            "Everything in Pro Trader included",
            "Dedicated relationship & strategy desk",
            "Custom AI multi-leg F&O alerts",
            "Zero-delay institutional data feed",
          ],
        },
      ],

      reviews: [
        {
          initials: "RK",
          name: "Rohan Kulkarni",
          role: "Options Trader • Mumbai",
          quote: "The clean terminal and real-time NIFTY option chain completely replaced three separate tools I used to keep open. Execution is razor sharp.",
        },
        {
          initials: "PS",
          name: "Priya Sharma",
          role: "Swing Trader • Bengaluru",
          quote: "Macxgain's AI entry and stop-loss levels keep my discipline intact. Withdrawals hit my bank smoothly with zero follow-ups.",
        },
        {
          initials: "AM",
          name: "Arjun Mehta",
          role: "Full-Time F&O Trader • Ahmedabad",
          quote: "Finally a trading UI that feels modern and fast instead of cluttered. The risk guard alone has saved me multiple times on volatile expiry days.",
        },
      ],

      faqs: [
        {
          q: "How quickly can I start trading on Macxgain?",
          a: "Registration takes under 2 minutes. Once your digital KYC is verified and you add funds to your wallet, you can immediately place trades across Equities, F&O, and Commodities.",
        },
        {
          q: "How do the AI Trading Signals work?",
          a: "Our models continuously evaluate price action, volume clusters, open interest changes, and volatility across multiple timeframes to surface directional setups with clear entry, target, and stop-loss levels.",
        },
        {
          q: "Are deposits and withdrawals fast?",
          a: "Yes. Deposits reflect quickly in your trading wallet, and withdrawal requests are processed directly to your verified bank account with full transaction history inside your dashboard.",
        },
        {
          q: "Can I use Macxgain on both desktop and mobile browsers?",
          a: "Yes, Macxgain is fully responsive and engineered for both widescreen desktop terminals and mobile screens so you can monitor positions anywhere.",
        },
      ],
    };
  },

  computed: {
    currentAsset() {
      return this.terminalAssets[this.activeAssetIndex];
    },
    filteredMarketRows() {
      return this.marketData[this.activeMarketTab] || [];
    },
  },

  mounted() {
    window.addEventListener("scroll", this.handleScroll, { passive: true });
    document.addEventListener("click", this.handleOutsideClick);

    // Subtle live price tick simulation for the hero terminal
    this.tickInterval = setInterval(() => {
      const asset = this.terminalAssets[this.activeAssetIndex];
      const delta = (Math.random() - 0.48) * (asset.price * 0.0004);
      asset.price = Number((asset.price + delta).toFixed(2));
    }, 2400);
  },

  beforeUnmount() {
    window.removeEventListener("scroll", this.handleScroll);
    document.removeEventListener("click", this.handleOutsideClick);
    if (this.tickInterval) clearInterval(this.tickInterval);
  },

  methods: {
    handleScroll() {
      this.isScrolled = window.scrollY > 24;
    },
    handleOutsideClick(e) {
      if (this.mobileMenuOpen && !e.target.closest(".mg-nav") && !e.target.closest(".mg-burger")) {
        this.mobileMenuOpen = false;
      }
    },
  },
};
</script>

<style scoped>
/* =========================================================
   MACXGAIN — OBSIDIAN INSTITUTIONAL REDESIGN (A TO Z)
   ========================================================= */

.mg-page {
  --bg-base: #06080d;
  --bg-surface: #0c1018;
  --bg-elevated: #121826;
  --border-subtle: rgba(255, 255, 255, 0.08);
  --border-strong: rgba(255, 255, 255, 0.16);
  --text-primary: #f8fafc;
  --text-secondary: #94a3b8;
  --text-muted: #64748b;
  --accent: #00e599;
  --accent-dim: rgba(0, 229, 153, 0.12);
  --cyan: #38bdf8;
  --danger: #f43f5e;
  --amber: #f59e0b;

  min-height: 100vh;
  background-color: var(--bg-base);
  color: var(--text-primary);
  font-family: "Plus Jakarta Sans", "Fira Sans", -apple-system, BlinkMacSystemFont, sans-serif;
  position: relative;
  overflow-x: hidden;
  -webkit-font-smoothing: antialiased;
}

.mg-page *,
.mg-page *::before,
.mg-page *::after {
  box-sizing: border-box;
}

.mg-mono {
  font-family: "JetBrains Mono", ui-monospace, SFMono-Regular, monospace;
  font-variant-numeric: tabular-nums;
}

.mg-muted {
  color: var(--text-secondary);
}

.text-right {
  text-align: right;
}

/* Ambient Background */
.mg-bg {
  position: fixed;
  inset: 0;
  pointer-events: none;
  z-index: 0;
  overflow: hidden;
}

.mg-grid {
  position: absolute;
  inset: 0;
  background-image:
    linear-gradient(rgba(255, 255, 255, 0.03) 1px, transparent 1px),
    linear-gradient(90deg, rgba(255, 255, 255, 0.03) 1px, transparent 1px);
  background-size: 56px 56px;
  mask-image: radial-gradient(ellipse 80% 55% at 50% 0%, #000 40%, transparent 100%);
}

.mg-glow {
  position: absolute;
  border-radius: 50%;
  filter: blur(120px);
  opacity: 0.22;
}

.mg-glow-1 {
  width: 620px;
  height: 620px;
  background: radial-gradient(circle, #00e599 0%, transparent 70%);
  top: -240px;
  left: -120px;
}

.mg-glow-2 {
  width: 540px;
  height: 540px;
  background: radial-gradient(circle, #38bdf8 0%, transparent 70%);
  top: 120px;
  right: -160px;
  opacity: 0.16;
}

.mg-container {
  width: 100%;
  max-width: 1200px;
  margin: 0 auto;
  padding: 0 24px;
  position: relative;
  z-index: 2;
}

/* Ticker Bar */
.mg-ticker-bar {
  background: #04060a;
  border-bottom: 1px solid var(--border-subtle);
  overflow: hidden;
  white-space: nowrap;
  position: relative;
  z-index: 50;
  height: 36px;
  display: flex;
  align-items: center;
}

.mg-ticker-track {
  display: flex;
  width: max-content;
  animation: mgTicker 38s linear infinite;
}

.mg-ticker-track:hover {
  animation-play-state: paused;
}

.mg-ticker-group {
  display: flex;
  align-items: center;
}

.mg-ticker-item {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  padding: 0 22px;
  font-size: 12px;
  border-right: 1px solid rgba(255, 255, 255, 0.06);
}

.mg-ticker-sym {
  font-weight: 700;
  color: #e2e8f0;
  letter-spacing: 0.02em;
}

.mg-ticker-price {
  font-family: "JetBrains Mono", monospace;
  color: #cbd5e1;
}

.mg-ticker-chg {
  font-family: "JetBrains Mono", monospace;
  font-weight: 600;
}

.is-up {
  color: var(--accent);
}

.is-down {
  color: var(--danger);
}

@keyframes mgTicker {
  0% { transform: translateX(0); }
  100% { transform: translateX(-50%); }
}

/* Sticky Header */
.mg-header {
  position: sticky;
  top: 0;
  z-index: 40;
  background: rgba(6, 8, 13, 0.72);
  backdrop-filter: blur(18px);
  border-bottom: 1px solid transparent;
  transition: border-color 0.25s ease, background 0.25s ease;
}

.mg-header.is-scrolled {
  background: rgba(6, 8, 13, 0.92);
  border-bottom-color: var(--border-subtle);
}

.mg-header-inner {
  height: 74px;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 24px;
}

.mg-brand {
  display: inline-flex;
  align-items: center;
  gap: 10px;
  text-decoration: none;
  color: var(--text-primary);
}

.mg-logo {
  width: 34px;
  height: 34px;
  object-fit: contain;
  border-radius: 8px;
}

.mg-brand-text {
  font-size: 20px;
  font-weight: 800;
  letter-spacing: -0.03em;
}

.mg-brand-text span {
  color: var(--accent);
}

.mg-nav {
  display: flex;
  align-items: center;
  gap: 8px;
}

.mg-nav-link {
  color: var(--text-secondary);
  text-decoration: none;
  font-size: 14px;
  font-weight: 500;
  padding: 8px 14px;
  border-radius: 8px;
  transition: color 0.2s ease, background 0.2s ease;
}

.mg-nav-link:hover,
.mg-nav-link.is-active {
  color: var(--text-primary);
  background: rgba(255, 255, 255, 0.05);
}

.mg-nav-mobile-actions {
  display: none;
}

.mg-header-actions {
  display: flex;
  align-items: center;
  gap: 10px;
}

/* Buttons */
.mg-btn {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  font-size: 14px;
  font-weight: 600;
  padding: 10px 18px;
  border-radius: 10px;
  text-decoration: none;
  cursor: pointer;
  border: 1px solid transparent;
  transition: all 0.2s ease;
  white-space: nowrap;
}

.mg-btn-lg {
  font-size: 15px;
  padding: 13px 24px;
  border-radius: 12px;
}

.mg-btn-full {
  width: 100%;
}

.mg-btn-primary {
  background: var(--accent);
  color: #03150e;
  box-shadow: 0 0 24px rgba(0, 229, 153, 0.24);
}

.mg-btn-primary:hover {
  background: #1ff0a8;
  transform: translateY(-1px);
  box-shadow: 0 6px 28px rgba(0, 229, 153, 0.36);
}

.mg-btn-secondary {
  background: rgba(255, 255, 255, 0.04);
  color: var(--text-primary);
  border-color: var(--border-strong);
}

.mg-btn-secondary:hover {
  background: rgba(255, 255, 255, 0.09);
  border-color: rgba(255, 255, 255, 0.28);
}

.mg-btn-ghost {
  background: transparent;
  color: var(--text-secondary);
}

.mg-btn-ghost:hover {
  color: var(--text-primary);
  background: rgba(255, 255, 255, 0.05);
}

.mg-burger {
  display: none;
  flex-direction: column;
  gap: 5px;
  background: transparent;
  border: none;
  padding: 6px;
  cursor: pointer;
}

.mg-burger span {
  width: 22px;
  height: 2px;
  background: var(--text-primary);
  border-radius: 2px;
  transition: transform 0.25s ease, opacity 0.25s ease;
}

/* Hero */
.mg-hero {
  padding: 72px 0 88px;
  position: relative;
  z-index: 2;
}

.mg-hero-grid {
  display: grid;
  grid-template-columns: 1.05fr 0.95fr;
  gap: 56px;
  align-items: center;
}

.mg-pill {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  padding: 6px 14px;
  border-radius: 999px;
  background: rgba(0, 229, 153, 0.08);
  border: 1px solid rgba(0, 229, 153, 0.24);
  font-size: 12.5px;
  font-weight: 600;
  color: var(--accent);
  margin-bottom: 24px;
}

.mg-pill-sep {
  opacity: 0.4;
}

.mg-pill-muted {
  color: #cbd5e1;
  font-weight: 500;
}

.mg-pulse-dot {
  width: 8px;
  height: 8px;
  border-radius: 50%;
  background: var(--accent);
  box-shadow: 0 0 0 0 rgba(0, 229, 153, 0.7);
  animation: mgPulse 2s infinite;
  display: inline-block;
}

@keyframes mgPulse {
  0% { box-shadow: 0 0 0 0 rgba(0, 229, 153, 0.65); }
  70% { box-shadow: 0 0 0 8px rgba(0, 229, 153, 0); }
  100% { box-shadow: 0 0 0 0 rgba(0, 229, 153, 0); }
}

.mg-h1 {
  font-size: clamp(36px, 4.6vw, 56px);
  font-weight: 800;
  line-height: 1.08;
  letter-spacing: -0.035em;
  margin: 0 0 22px;
  color: #ffffff;
}

.mg-gradient-text {
  display: block;
  background: linear-gradient(95deg, #00e599 0%, #38bdf8 100%);
  -webkit-background-clip: text;
  -webkit-text-fill-color: transparent;
}

.mg-lead {
  font-size: 17px;
  line-height: 1.65;
  color: var(--text-secondary);
  margin: 0 0 32px;
  max-width: 540px;
}

.mg-hero-cta {
  display: flex;
  flex-wrap: wrap;
  gap: 14px;
  margin-bottom: 40px;
}

.mg-hero-metrics {
  display: flex;
  align-items: center;
  gap: 28px;
  padding-top: 24px;
  border-top: 1px solid var(--border-subtle);
}

.mg-metric-val {
  font-family: "JetBrains Mono", monospace;
  font-size: 22px;
  font-weight: 700;
  color: #ffffff;
}

.mg-metric-lbl {
  font-size: 12.5px;
  color: var(--text-muted);
  margin-top: 2px;
}

.mg-metric-div {
  width: 1px;
  height: 34px;
  background: var(--border-subtle);
}

/* Hero Terminal Preview */
.mg-terminal {
  background: linear-gradient(180deg, #101624 0%, #0a0e17 100%);
  border: 1px solid rgba(255, 255, 255, 0.11);
  border-radius: 18px;
  box-shadow:
    0 24px 70px rgba(0, 0, 0, 0.65),
    0 0 0 1px rgba(0, 229, 153, 0.08);
  overflow: hidden;
}

.mg-terminal-bar {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 12px 16px;
  background: rgba(255, 255, 255, 0.025);
  border-bottom: 1px solid var(--border-subtle);
  gap: 12px;
}

.mg-terminal-dots {
  display: flex;
  gap: 6px;
}

.mg-terminal-dots span {
  width: 10px;
  height: 10px;
  border-radius: 50%;
  background: rgba(255, 255, 255, 0.15);
}

.mg-terminal-tabs {
  display: flex;
  gap: 4px;
  background: rgba(0, 0, 0, 0.35);
  padding: 3px;
  border-radius: 8px;
}

.mg-term-tab {
  border: none;
  background: transparent;
  color: var(--text-secondary);
  font-size: 11.5px;
  font-weight: 600;
  padding: 5px 10px;
  border-radius: 6px;
  cursor: pointer;
  transition: all 0.2s ease;
}

.mg-term-tab.is-active {
  background: rgba(255, 255, 255, 0.1);
  color: #ffffff;
}

.mg-live-badge {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  font-size: 11px;
  font-weight: 700;
  color: var(--accent);
  letter-spacing: 0.06em;
}

.mg-terminal-body {
  padding: 20px;
}

.mg-term-price-row {
  display: flex;
  justify-content: space-between;
  align-items: flex-end;
  margin-bottom: 14px;
}

.mg-term-sym-name {
  font-size: 11.5px;
  font-weight: 600;
  letter-spacing: 0.06em;
  color: var(--text-muted);
  margin-bottom: 4px;
}

.mg-term-price {
  font-family: "JetBrains Mono", monospace;
  font-size: 28px;
  font-weight: 700;
  color: #ffffff;
  letter-spacing: -0.02em;
}

.mg-term-delta {
  text-align: right;
  font-family: "JetBrains Mono", monospace;
  font-size: 13.5px;
  font-weight: 700;
}

.mg-term-delta small {
  display: block;
  font-family: "Plus Jakarta Sans", sans-serif;
  font-size: 11px;
  font-weight: 500;
  color: var(--text-muted);
}

.mg-chart-box {
  background: rgba(0, 0, 0, 0.28);
  border: 1px solid rgba(255, 255, 255, 0.05);
  border-radius: 12px;
  padding: 12px 12px 8px;
  margin-bottom: 16px;
}

.mg-chart-svg {
  width: 100%;
  height: 145px;
  display: block;
}

.mg-chart-times {
  display: flex;
  justify-content: space-between;
  font-family: "JetBrains Mono", monospace;
  font-size: 10.5px;
  color: var(--text-muted);
  margin-top: 6px;
}

.mg-ai-signal-box {
  background: rgba(0, 229, 153, 0.05);
  border: 1px solid rgba(0, 229, 153, 0.18);
  border-radius: 12px;
  padding: 14px;
  margin-bottom: 16px;
}

.mg-ai-signal-top {
  display: flex;
  justify-content: space-between;
  align-items: center;
  font-size: 12.5px;
  margin-bottom: 8px;
}

.mg-ai-tag {
  color: #e2e8f0;
}

.mg-ai-tag strong {
  color: var(--accent);
}

.mg-ai-spark {
  color: var(--accent);
  margin-right: 4px;
}

.mg-ai-conf {
  color: var(--text-secondary);
}

.mg-ai-conf span {
  font-family: "JetBrains Mono", monospace;
  font-weight: 700;
  color: #ffffff;
}

.mg-conf-bar {
  height: 5px;
  background: rgba(255, 255, 255, 0.08);
  border-radius: 999px;
  overflow: hidden;
  margin-bottom: 12px;
}

.mg-conf-fill {
  height: 100%;
  background: linear-gradient(90deg, #00e599, #38bdf8);
  border-radius: 999px;
  transition: width 0.35s ease;
}

.mg-trade-levels {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 8px;
}

.mg-level {
  background: rgba(0, 0, 0, 0.32);
  border-radius: 8px;
  padding: 8px 10px;
}

.mg-level span {
  display: block;
  font-size: 11px;
  color: var(--text-muted);
  margin-bottom: 2px;
}

.mg-level strong {
  font-family: "JetBrains Mono", monospace;
  font-size: 13px;
  color: #ffffff;
}

.mg-level.is-target strong {
  color: var(--accent);
}

.mg-level.is-sl strong {
  color: var(--danger);
}

.mg-term-actions {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 10px;
}

.mg-order-btn {
  text-align: center;
  padding: 11px;
  border-radius: 10px;
  font-size: 13.5px;
  font-weight: 700;
  text-decoration: none;
  transition: transform 0.15s ease, opacity 0.2s ease;
}

.mg-order-btn:hover {
  transform: translateY(-1px);
  opacity: 0.92;
}

.mg-order-btn.is-buy {
  background: var(--accent);
  color: #03150e;
}

.mg-order-btn.is-sell {
  background: rgba(244, 63, 94, 0.16);
  color: #fb7185;
  border: 1px solid rgba(244, 63, 94, 0.35);
}

/* Stats Strip */
.mg-stats-strip {
  padding: 24px 0 40px;
}

.mg-stats-grid {
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  gap: 16px;
}

.mg-stat-card {
  background: var(--bg-surface);
  border: 1px solid var(--border-subtle);
  border-radius: 14px;
  padding: 22px 24px;
}

.mg-stat-value {
  font-family: "JetBrains Mono", monospace;
  font-size: 26px;
  font-weight: 700;
  color: #ffffff;
  margin-bottom: 4px;
}

.mg-stat-label {
  font-size: 13px;
  color: var(--text-secondary);
}

/* Sections */
.mg-section {
  padding: 88px 0;
  position: relative;
  z-index: 2;
}

.mg-section-alt {
  background: rgba(255, 255, 255, 0.015);
  border-top: 1px solid var(--border-subtle);
  border-bottom: 1px solid var(--border-subtle);
}

.mg-section-head {
  text-align: center;
  max-width: 640px;
  margin: 0 auto 52px;
}

.mg-eyebrow {
  display: inline-block;
  font-size: 12px;
  font-weight: 700;
  letter-spacing: 0.12em;
  color: var(--accent);
  margin-bottom: 12px;
}

.mg-h2 {
  font-size: clamp(28px, 3.4vw, 40px);
  font-weight: 800;
  letter-spacing: -0.03em;
  line-height: 1.15;
  margin: 0 0 14px;
  color: #ffffff;
}

.mg-section-sub {
  font-size: 16px;
  line-height: 1.6;
  color: var(--text-secondary);
  margin: 0;
}

/* Bento Grid */
.mg-bento {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 18px;
}

.mg-bento-card {
  background: var(--bg-surface);
  border: 1px solid var(--border-subtle);
  border-radius: 16px;
  padding: 28px;
  transition: border-color 0.25s ease, transform 0.25s ease;
}

.mg-bento-card:hover {
  border-color: rgba(0, 229, 153, 0.3);
  transform: translateY(-2px);
}

.mg-bento-wide {
  grid-column: span 2;
}

.mg-bento-icon {
  width: 44px;
  height: 44px;
  border-radius: 11px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  background: var(--accent-dim);
  color: var(--accent);
  margin-bottom: 18px;
}

.mg-bento-icon.is-cyan {
  background: rgba(56, 189, 248, 0.12);
  color: var(--cyan);
}

.mg-bento-icon.is-amber {
  background: rgba(245, 158, 11, 0.12);
  color: var(--amber);
}

.mg-bento-card h3 {
  font-size: 19px;
  font-weight: 700;
  margin: 0 0 10px;
  color: #ffffff;
}

.mg-bento-card p {
  font-size: 14.5px;
  line-height: 1.6;
  color: var(--text-secondary);
  margin: 0;
}

.mg-tf-pills,
.mg-segment-row {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
  margin-top: 20px;
}

.mg-tf-pill {
  font-family: "JetBrains Mono", monospace;
  font-size: 12px;
  padding: 6px 12px;
  border-radius: 8px;
  background: rgba(255, 255, 255, 0.04);
  border: 1px solid var(--border-subtle);
  color: var(--text-secondary);
}

.mg-tf-pill.is-on {
  background: rgba(0, 229, 153, 0.09);
  border-color: rgba(0, 229, 153, 0.25);
  color: var(--accent);
}

.mg-segment-row span {
  font-size: 12.5px;
  font-weight: 600;
  padding: 6px 12px;
  border-radius: 999px;
  background: rgba(56, 189, 248, 0.08);
  border: 1px solid rgba(56, 189, 248, 0.22);
  color: #bae6fd;
}

.mg-mini-greeks {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 8px;
  margin-top: 18px;
}

.mg-mini-greeks div {
  background: rgba(0, 0, 0, 0.35);
  border: 1px solid var(--border-subtle);
  border-radius: 8px;
  padding: 8px;
  text-align: center;
}

.mg-mini-greeks span {
  display: block;
  font-size: 11px;
  color: var(--text-muted);
}

.mg-mini-greeks strong {
  font-family: "JetBrains Mono", monospace;
  font-size: 13px;
  color: #ffffff;
}

/* Market Table */
.mg-market-head {
  display: flex;
  justify-content: space-between;
  align-items: flex-end;
  flex-wrap: wrap;
  gap: 20px;
  margin-bottom: 28px;
}

.mg-filter-tabs {
  display: flex;
  gap: 6px;
  background: var(--bg-surface);
  border: 1px solid var(--border-subtle);
  padding: 4px;
  border-radius: 10px;
}

.mg-filter-btn {
  border: none;
  background: transparent;
  color: var(--text-secondary);
  font-size: 13px;
  font-weight: 600;
  padding: 8px 16px;
  border-radius: 7px;
  cursor: pointer;
  transition: all 0.2s ease;
}

.mg-filter-btn.is-active {
  background: var(--accent);
  color: #03150e;
}

.mg-table-card {
  background: var(--bg-surface);
  border: 1px solid var(--border-subtle);
  border-radius: 16px;
  overflow: hidden;
}

.mg-table-wrap {
  overflow-x: auto;
}

.mg-table {
  width: 100%;
  border-collapse: collapse;
  min-width: 680px;
}

.mg-table th {
  text-align: left;
  font-size: 12px;
  font-weight: 600;
  text-transform: uppercase;
  letter-spacing: 0.06em;
  color: var(--text-muted);
  padding: 15px 22px;
  border-bottom: 1px solid var(--border-subtle);
}

.mg-table td {
  padding: 16px 22px;
  border-bottom: 1px solid rgba(255, 255, 255, 0.04);
  font-size: 14.5px;
  color: #e2e8f0;
}

.mg-table tbody tr:hover {
  background: rgba(255, 255, 255, 0.02);
}

.mg-inst-cell {
  display: flex;
  align-items: center;
  gap: 12px;
}

.mg-inst-avatar {
  width: 36px;
  height: 36px;
  border-radius: 10px;
  background: rgba(255, 255, 255, 0.06);
  border: 1px solid var(--border-subtle);
  display: inline-flex;
  align-items: center;
  justify-content: center;
  font-size: 12px;
  font-weight: 700;
  color: var(--accent);
}

.mg-inst-sym {
  font-weight: 700;
  color: #ffffff;
}

.mg-inst-name {
  font-size: 12.5px;
  color: var(--text-muted);
}

.mg-chg-pill {
  display: inline-block;
  font-family: "JetBrains Mono", monospace;
  font-size: 12.5px;
  font-weight: 600;
  padding: 4px 9px;
  border-radius: 6px;
}

.mg-chg-pill.is-up {
  background: rgba(0, 229, 153, 0.12);
  color: var(--accent);
}

.mg-chg-pill.is-down {
  background: rgba(244, 63, 94, 0.12);
  color: #fb7185;
}

.mg-sent-pill {
  font-size: 12px;
  font-weight: 600;
  padding: 4px 10px;
  border-radius: 999px;
}

.mg-sent-pill.is-bull {
  background: rgba(0, 229, 153, 0.1);
  color: var(--accent);
}

.mg-sent-pill.is-neutral {
  background: rgba(148, 163, 184, 0.12);
  color: #cbd5e1;
}

.mg-sent-pill.is-bear {
  background: rgba(244, 63, 94, 0.12);
  color: #fb7185;
}

.mg-table-action {
  color: var(--accent);
  text-decoration: none;
  font-weight: 600;
  font-size: 13.5px;
}

.mg-table-action:hover {
  text-decoration: underline;
}

.mg-table-footer {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 14px 22px;
  font-size: 13px;
  color: var(--text-muted);
  background: rgba(0, 0, 0, 0.22);
}

.mg-link-inline {
  color: var(--accent);
  text-decoration: none;
  font-weight: 600;
}

/* Steps */
.mg-steps {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 20px;
}

.mg-step-card {
  background: var(--bg-surface);
  border: 1px solid var(--border-subtle);
  border-radius: 16px;
  padding: 30px;
}

.mg-step-num {
  font-family: "JetBrains Mono", monospace;
  font-size: 13px;
  font-weight: 700;
  color: var(--accent);
  background: var(--accent-dim);
  display: inline-block;
  padding: 5px 11px;
  border-radius: 8px;
  margin-bottom: 18px;
}

.mg-step-card h3 {
  font-size: 19px;
  font-weight: 700;
  margin: 0 0 10px;
  color: #ffffff;
}

.mg-step-card p {
  font-size: 14.5px;
  line-height: 1.6;
  color: var(--text-secondary);
  margin: 0;
}

/* Plans */
.mg-plans-grid {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 20px;
  align-items: stretch;
}

.mg-plan-card {
  background: var(--bg-surface);
  border: 1px solid var(--border-subtle);
  border-radius: 18px;
  padding: 32px 28px;
  display: flex;
  flex-direction: column;
  position: relative;
}

.mg-plan-card.is-featured {
  background: linear-gradient(180deg, rgba(0, 229, 153, 0.08) 0%, var(--bg-surface) 55%);
  border-color: rgba(0, 229, 153, 0.42);
  box-shadow: 0 20px 50px rgba(0, 229, 153, 0.08);
}

.mg-plan-badge {
  position: absolute;
  top: -12px;
  right: 24px;
  background: var(--accent);
  color: #03150e;
  font-size: 11.5px;
  font-weight: 700;
  padding: 4px 12px;
  border-radius: 999px;
}

.mg-plan-top h3 {
  font-size: 20px;
  font-weight: 700;
  margin: 0 0 6px;
  color: #ffffff;
}

.mg-plan-desc {
  font-size: 13.5px;
  color: var(--text-secondary);
  margin: 0 0 20px;
}

.mg-plan-price {
  display: flex;
  align-items: baseline;
  gap: 6px;
  padding-bottom: 22px;
  margin-bottom: 22px;
  border-bottom: 1px solid var(--border-subtle);
}

.mg-price-num {
  font-family: "JetBrains Mono", monospace;
  font-size: 36px;
  font-weight: 700;
  color: #ffffff;
}

.mg-price-unit {
  font-size: 13.5px;
  color: var(--text-muted);
}

.mg-plan-list {
  list-style: none;
  padding: 0;
  margin: 0 0 28px;
  display: flex;
  flex-direction: column;
  gap: 12px;
  flex: 1;
}

.mg-plan-list li {
  display: flex;
  align-items: flex-start;
  gap: 10px;
  font-size: 14px;
  color: #cbd5e1;
  line-height: 1.45;
}

.mg-plan-list svg {
  flex-shrink: 0;
  margin-top: 2px;
}

/* Reviews */
.mg-reviews-grid {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 20px;
}

.mg-review-card {
  background: var(--bg-surface);
  border: 1px solid var(--border-subtle);
  border-radius: 16px;
  padding: 28px;
  display: flex;
  flex-direction: column;
  justify-content: space-between;
}

.mg-stars {
  color: #fbbf24;
  font-size: 14px;
  letter-spacing: 2px;
  margin-bottom: 14px;
}

.mg-review-text {
  font-size: 14.5px;
  line-height: 1.65;
  color: #cbd5e1;
  margin: 0 0 22px;
}

.mg-review-author {
  display: flex;
  align-items: center;
  gap: 12px;
}

.mg-avatar {
  width: 40px;
  height: 40px;
  border-radius: 50%;
  background: var(--accent-dim);
  color: var(--accent);
  font-weight: 700;
  font-size: 13.5px;
  display: flex;
  align-items: center;
  justify-content: center;
}

.mg-author-name {
  font-size: 14.5px;
  font-weight: 700;
  color: #ffffff;
}

.mg-author-role {
  font-size: 12.5px;
  color: var(--text-muted);
}

/* FAQ */
.mg-faq-container {
  max-width: 820px;
}

.mg-faq-list {
  display: flex;
  flex-direction: column;
  gap: 12px;
}

.mg-faq-item {
  background: var(--bg-surface);
  border: 1px solid var(--border-subtle);
  border-radius: 14px;
  overflow: hidden;
  transition: border-color 0.2s ease;
}

.mg-faq-item.is-open {
  border-color: rgba(0, 229, 153, 0.32);
}

.mg-faq-q {
  width: 100%;
  background: transparent;
  border: none;
  padding: 20px 24px;
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 16px;
  text-align: left;
  font-size: 16px;
  font-weight: 600;
  color: #ffffff;
  cursor: pointer;
}

.mg-faq-icon {
  font-family: "JetBrains Mono", monospace;
  font-size: 20px;
  color: var(--accent);
}

.mg-faq-a {
  padding: 0 24px 20px;
}

.mg-faq-a p {
  margin: 0;
  font-size: 14.5px;
  line-height: 1.65;
  color: var(--text-secondary);
}

/* Final CTA */
.mg-cta-section {
  padding: 72px 0;
}

.mg-cta-box {
  background: linear-gradient(135deg, rgba(0, 229, 153, 0.12) 0%, rgba(56, 189, 248, 0.08) 100%);
  border: 1px solid rgba(0, 229, 153, 0.28);
  border-radius: 22px;
  padding: 48px;
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 32px;
  flex-wrap: wrap;
}

.mg-cta-copy h2 {
  font-size: clamp(24px, 3vw, 34px);
  font-weight: 800;
  letter-spacing: -0.025em;
  margin: 0 0 10px;
  color: #ffffff;
}

.mg-cta-copy p {
  font-size: 15.5px;
  color: #cbd5e1;
  margin: 0;
}

.mg-cta-actions {
  display: flex;
  flex-wrap: wrap;
  gap: 12px;
}

/* Footer */
.mg-footer {
  border-top: 1px solid var(--border-subtle);
  background: #04060a;
  padding: 64px 0 36px;
}

.mg-footer-grid {
  display: grid;
  grid-template-columns: 1.6fr 1fr 1fr 1fr;
  gap: 40px;
  margin-bottom: 48px;
}

.mg-footer-desc {
  margin: 14px 0 0;
  font-size: 14px;
  line-height: 1.65;
  color: var(--text-muted);
  max-width: 320px;
}

.mg-footer-col {
  display: flex;
  flex-direction: column;
  gap: 10px;
}

.mg-footer-col h4 {
  font-size: 13px;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 0.08em;
  color: #ffffff;
  margin: 0 0 6px;
}

.mg-footer-col a {
  font-size: 14px;
  color: var(--text-secondary);
  text-decoration: none;
  transition: color 0.2s ease;
}

.mg-footer-col a:hover {
  color: var(--accent);
}

.mg-footer-bottom {
  padding-top: 24px;
  border-top: 1px solid var(--border-subtle);
  display: flex;
  flex-direction: column;
  gap: 14px;
}

.mg-disclaimer {
  font-size: 12px;
  line-height: 1.6;
  color: var(--text-muted);
  margin: 0;
}

.mg-copyright {
  font-size: 13px;
  color: var(--text-secondary);
}

/* Responsive */
@media (max-width: 1024px) {
  .mg-hero-grid {
    grid-template-columns: 1fr;
    gap: 40px;
  }

  .mg-bento {
    grid-template-columns: repeat(2, 1fr);
  }

  .mg-bento-wide {
    grid-column: span 2;
  }

  .mg-plans-grid,
  .mg-reviews-grid,
  .mg-steps {
    grid-template-columns: 1fr;
  }

  .mg-stats-grid {
    grid-template-columns: repeat(2, 1fr);
  }

  .mg-footer-grid {
    grid-template-columns: 1fr 1fr;
  }
}

@media (max-width: 768px) {
  .mg-header-actions {
    display: none;
  }

  .mg-burger {
    display: flex;
  }

  .mg-nav {
    position: fixed;
    top: 110px;
    left: 16px;
    right: 16px;
    background: #0d121d;
    border: 1px solid var(--border-strong);
    border-radius: 16px;
    padding: 18px;
    flex-direction: column;
    align-items: stretch;
    gap: 6px;
    opacity: 0;
    pointer-events: none;
    transform: translateY(-10px);
    transition: all 0.2s ease;
    box-shadow: 0 20px 50px rgba(0, 0, 0, 0.7);
  }

  .mg-nav.is-open {
    opacity: 1;
    pointer-events: auto;
    transform: translateY(0);
  }

  .mg-nav-mobile-actions {
    display: flex;
    flex-direction: column;
    gap: 8px;
    margin-top: 12px;
    padding-top: 12px;
    border-top: 1px solid var(--border-subtle);
  }

  .mg-hero {
    padding: 44px 0 64px;
  }

  .mg-hero-metrics {
    gap: 16px;
    flex-wrap: wrap;
  }

  .mg-bento {
    grid-template-columns: 1fr;
  }

  .mg-bento-wide {
    grid-column: span 1;
  }

  .mg-cta-box {
    padding: 32px 24px;
  }

  .mg-footer-grid {
    grid-template-columns: 1fr;
  }
}
</style>
