<template>
  <div class="modern-dashboard">
    <!-- Dashboard Header -->
    <!-- <div class="dashboard-header">
      <div class="header-content">
        <h1 class="dashboard-title">📊 Live Market Data</h1>
        <p class="dashboard-subtitle">Real-time stock prices from database ({{ totalSymbols }} symbols)</p>
      </div>
      <div class="header-stats">
        <div class="stat-item">
          <span class="stat-label">Market Status</span>
          <span class="stat-value" :class="marketStatus.is_live ? 'market-open' : 'market-closed'">
            {{ marketStatus.status || 'Loading...' }}
          </span>
        </div>
        <div class="stat-item">
          <span class="stat-label">Last Updated</span>
          <span class="stat-value">
            {{ lastUpdated }}
            <span class="live-indicator" v-if="!loading">●</span>
          </span>
        </div>
        <div class="stat-item">
          <span class="stat-label">Current Time</span>
          <span class="stat-value">
            {{ realTimeClock }}
            <span class="live-indicator">●</span>
          </span>
        </div>
      </div>
    </div> -->

    <!-- Quick Stats Cards -->
    <!-- <div class="stats-grid quick-stats">
      <div class="stat-card">
        <div class="stat-icon">
          <i class="fas fa-chart-line"></i>
        </div>
        <div class="stat-content">
          <h3 class="stat-title">Total Symbols</h3>
          <p class="stat-value">{{ totalSymbols }}</p>
          <p class="stat-description">Live market data</p>
        </div>
      </div>

      <div class="stat-card">
        <div class="stat-icon">
          <i class="fas fa-arrow-up"></i>
        </div>
        <div class="stat-content">
          <h3 class="stat-title">Gainers</h3>
          <p class="stat-value">{{ gainersCount }}</p>
          <p class="stat-description">Stocks gaining today</p>
        </div>
      </div>

      <div class="stat-card">
        <div class="stat-icon">
          <i class="fas fa-arrow-down"></i>
        </div>
        <div class="stat-content">
          <h3 class="stat-title">Losers</h3>
          <p class="stat-value">{{ losersCount }}</p>
          <p class="stat-description">Stocks declining today</p>
        </div>
      </div>

      <div class="stat-card">
        <div class="stat-icon">
          <i class="fas fa-clock"></i>
        </div>
        <div class="stat-content">
          <h3 class="stat-title">Last Update</h3>
          <p class="stat-value">{{ lastUpdated }}</p>
          <p class="stat-description">Real-time data</p>
        </div>
      </div>
    </div> -->

    <!-- Light Upstox-style Markets Home (Good Trade brand) -->
    <div class="gt-mobile-app">
      <!-- Indices ticker -->
      <header class="gt-app-header">
        <div class="gt-indices-strip" v-if="indexStocks.length">
          <button
            v-for="idx in indexStocks"
            :key="idx.symbol"
            type="button"
            class="gt-index-pill"
            :class="Number(idx.change_percent) >= 0 ? 'is-up' : 'is-down'"
            @click="onIndexPillClick(idx)"
          >
            <span class="gt-idx-name">{{ shortSymbol(idx.symbol) }}</span>
            <span class="gt-idx-expiry" v-if="indexExpiryLabel(idx.symbol)">
              Exp {{ indexExpiryLabel(idx.symbol) }}
            </span>
            <span class="gt-idx-ltp">{{ formatNumber(idx.ltp) }}</span>
            <span class="gt-idx-chg">
              {{ Number(idx.change_percent) >= 0 ? '+' : '' }}{{ Number(idx.change_percent || 0).toFixed(2) }}%
            </span>
          </button>
        </div>
      </header>

      <!-- Search row -->
      <div class="gt-search-bar">
        <div class="gt-brand-mark" :title="siteName">{{ brandInitials }}</div>
        <div class="gt-search-box">
          <i class="fas fa-search"></i>
          <input
            type="text"
            v-model="searchQuery"
            placeholder="Search for a scrip"
            @input="filterStocks"
          />
          <button v-if="searchQuery" type="button" class="gt-clear-btn" @click="searchQuery = ''; filterStocks()">
            <i class="fas fa-times"></i>
          </button>
        </div>
        <button
          v-if="aiPredictionsEnabled"
          type="button"
          class="gt-ai-btn"
          title="AI Predictions"
          @click="$router.push('/user/ai-predictions')"
        >
          <i class="fas fa-robot"></i>
        </button>
        <router-link to="/MoneyRequest" class="gt-wallet-btn" title="Wallet">
          <i class="fas fa-wallet"></i>
        </router-link>
      </div>

      <!-- Slim promo -->
      <router-link to="/MoneyRequest" class="gt-slim-banner">
        <span>Add funds via UPI — trade on {{ siteName }}</span>
        <i class="fas fa-chevron-right"></i>
      </router-link>

      <!-- Primary tabs (Upstox Ideas-style) -->
      <div class="gt-primary-tabs">
        <button type="button" class="gt-ptab" :class="{ active: listTab === 'ideas' }" @click="listTab = 'ideas'">
          Ideas
        </button>
        <button type="button" class="gt-ptab" :class="{ active: listTab === 'watchlist' }" @click="listTab = 'watchlist'">
          Stocks
        </button>
        <button type="button" class="gt-ptab" :class="{ active: listTab === 'options' }" @click="listTab = 'options'">
          Options
        </button>
        <button type="button" class="gt-ptab" @click="$router.push('/user/orders')">
          Orders
        </button>
      </div>

      <!-- Ideas home: Top Movers + Trending Now -->
      <div v-if="listTab === 'ideas'" class="gt-ideas-home">
        <section class="gt-idea-sec">
          <div class="gt-idea-head">
            <h3>Top Movers</h3>
            <button type="button" class="gt-idea-link" @click="listTab = 'watchlist'">See all</button>
          </div>
          <div class="gt-sub-filters gt-sub-filters--flush">
            <button
              v-for="p in moversPills"
              :key="p.id"
              type="button"
              class="gt-pill"
              :class="{ active: moversFilter === p.id }"
              @click="moversFilter = p.id"
            >
              {{ p.label }}
            </button>
          </div>
          <div class="gt-stock-list">
            <button
              v-for="(stock, i) in topMoversStocks"
              :key="'m-' + (stock.symbol || i)"
              type="button"
              class="gt-stock-row gt-stock-row--logo"
              @click="openTradeSheet(stock)"
            >
              <div class="gt-stock-left">
                <div class="gt-logo-wrap">
                  <img
                    v-if="!logoFailed[stock.symbol]"
                    :src="stockLogoUrl(stock.symbol)"
                    :alt="stock.symbol"
                    class="gt-stock-logo"
                    loading="lazy"
                    @error="onLogoError(stock.symbol)"
                  />
                  <span v-else class="gt-stock-logo-fb">{{ logoInitials(stock.symbol) }}</span>
                </div>
                <div class="gt-stock-meta">
                  <span class="gt-stock-sym">{{ stock.symbol }}</span>
                  <span class="gt-stock-ex">NSE EQ</span>
                </div>
              </div>
              <div class="gt-stock-right">
                <span class="gt-stock-ltp" :class="Number(stock.change_percent) >= 0 ? 'is-up' : 'is-down'">
                  {{ formatNumber(stock.ltp) }}
                </span>
                <span class="gt-stock-chg" :class="Number(stock.change_percent) >= 0 ? 'is-up' : 'is-down'">
                  {{ Number(stock.change_percent) >= 0 ? '+' : '' }}{{ Number(stock.change_percent || 0).toFixed(2) }}%
                </span>
              </div>
            </button>
            <div v-if="!topMoversStocks.length" class="gt-empty gt-empty--sm">
              <p>Loading movers...</p>
            </div>
          </div>
        </section>

        <section class="gt-idea-sec">
          <div class="gt-idea-head">
            <h3>Trending Now</h3>
          </div>
          <div class="gt-sub-filters gt-sub-filters--flush">
            <button
              v-for="p in trendingPills"
              :key="p.id"
              type="button"
              class="gt-pill"
              :class="{ active: trendingFilter === p.id }"
              @click="trendingFilter = p.id"
            >
              {{ p.label }}
            </button>
          </div>
          <div class="gt-stock-list">
            <button
              v-for="(stock, i) in trendingStocks"
              :key="'t-' + (stock.symbol || i)"
              type="button"
              class="gt-stock-row gt-stock-row--logo"
              @click="openTradeSheet(stock)"
            >
              <div class="gt-stock-left">
                <div class="gt-logo-wrap">
                  <img
                    v-if="!logoFailed[stock.symbol]"
                    :src="stockLogoUrl(stock.symbol)"
                    :alt="stock.symbol"
                    class="gt-stock-logo"
                    loading="lazy"
                    @error="onLogoError(stock.symbol)"
                  />
                  <span v-else class="gt-stock-logo-fb">{{ logoInitials(stock.symbol) }}</span>
                </div>
                <div class="gt-stock-meta">
                  <span class="gt-stock-sym">{{ stock.symbol }}</span>
                  <span class="gt-stock-ex">NSE · Stocks</span>
                </div>
              </div>
              <div class="gt-stock-right">
                <span class="gt-stock-ltp" :class="Number(stock.change_percent) >= 0 ? 'is-up' : 'is-down'">
                  {{ formatNumber(stock.ltp) }}
                </span>
                <span class="gt-stock-chg" :class="Number(stock.change_percent) >= 0 ? 'is-up' : 'is-down'">
                  {{ Number(stock.change_percent) >= 0 ? '+' : '' }}{{ Number(stock.change_percent || 0).toFixed(2) }}%
                </span>
              </div>
            </button>
            <div v-if="!trendingStocks.length" class="gt-empty gt-empty--sm">
              <p>No trending stocks</p>
            </div>
          </div>
        </section>
      </div>

      <!-- Stocks filters -->
      <div v-else-if="listTab === 'watchlist'" class="gt-sub-filters">
        <button type="button" class="gt-pill" :class="{ active: activeFilter === 'all' }" @click="setFilter('all')">
          All
        </button>
        <button type="button" class="gt-pill" :class="{ active: activeFilter === 'gainers' }" @click="setFilter('gainers')">
          Top Gainers
        </button>
        <button type="button" class="gt-pill" :class="{ active: activeFilter === 'losers' }" @click="setFilter('losers')">
          Top Losers
        </button>
      </div>
      <div v-else-if="listTab === 'options'" class="gt-sub-filters">
        <button
          v-for="u in optionUnderlyings"
          :key="u.symbol"
          type="button"
          class="gt-pill"
          :class="{ active: selectedOptionsSymbol === u.symbol }"
          @click="selectedOptionsSymbol = u.symbol"
        >
          {{ shortSymbol(u.symbol) }}
        </button>
      </div>

      <!-- Stocks / Options lists -->
      <section v-if="listTab !== 'ideas'" class="gt-watchlist-card">
        <div v-if="loading && !liveStocks.length" class="gt-empty">
          <div class="gt-spinner"></div>
          <p>Loading live prices...</p>
        </div>

        <template v-else-if="listTab === 'options'">
          <div v-if="hubExpiriesLoading" class="gt-empty">
            <div class="gt-spinner"></div>
            <p>Loading expiries...</p>
          </div>
          <div v-else-if="!hubExpiries.length" class="gt-empty">
            <i class="fas fa-calendar-alt"></i>
            <p>No expiries available</p>
          </div>
          <div v-else class="gt-stock-list">
            <button
              v-for="(exp, i) in hubExpiries"
              :key="exp.value || i"
              type="button"
              class="gt-stock-row"
              @click="openUnderlyingOptions(selectedOptionsUnderlying, exp.value)"
            >
              <div class="gt-stock-left">
                <div class="gt-stock-meta">
                  <span class="gt-stock-sym">{{ shortSymbol(selectedOptionsSymbol) }}</span>
                  <span class="gt-stock-ex">NSE FO · Expiry {{ exp.short || exp.label }}</span>
                </div>
              </div>
              <div class="gt-stock-right" v-if="selectedOptionsUnderlying">
                <span
                  class="gt-stock-ltp"
                  :class="Number(selectedOptionsUnderlying.change_percent) >= 0 ? 'is-up' : 'is-down'"
                >
                  {{ formatNumber(selectedOptionsUnderlying.ltp) }}
                </span>
                <span
                  class="gt-stock-chg"
                  :class="Number(selectedOptionsUnderlying.change_percent) >= 0 ? 'is-up' : 'is-down'"
                >
                  {{ formatChangeLine(selectedOptionsUnderlying) }}
                </span>
              </div>
            </button>
          </div>
        </template>

        <template v-else>
          <div v-if="!displayStocks.length" class="gt-empty">
            <i class="fas fa-chart-line"></i>
            <p>No matching stocks found</p>
          </div>
          <div v-else class="gt-stock-list">
            <button
              v-for="(stock, i) in displayStocks"
              :key="stock.symbol || i"
              type="button"
              class="gt-stock-row gt-stock-row--logo"
              @click="openTradeSheet(stock)"
            >
              <div class="gt-stock-left">
                <div class="gt-logo-wrap">
                  <img
                    v-if="!logoFailed[stock.symbol]"
                    :src="stockLogoUrl(stock.symbol)"
                    :alt="stock.symbol"
                    class="gt-stock-logo"
                    loading="lazy"
                    @error="onLogoError(stock.symbol)"
                  />
                  <span v-else class="gt-stock-logo-fb">{{ logoInitials(stock.symbol) }}</span>
                </div>
                <div class="gt-stock-meta">
                  <span class="gt-stock-sym">{{ stock.symbol }}</span>
                  <span class="gt-stock-ex">NSE EQ</span>
                </div>
              </div>
              <div class="gt-stock-right">
                <span class="gt-stock-ltp" :class="Number(stock.change_percent) >= 0 ? 'is-up' : 'is-down'">
                  {{ formatNumber(stock.ltp) }}
                </span>
                <span class="gt-stock-chg" :class="Number(stock.change_percent) >= 0 ? 'is-up' : 'is-down'">
                  {{ formatChangeLine(stock) }}
                </span>
              </div>
            </button>
          </div>
        </template>
      </section>
    </div>

    <!-- Angel One Style Trade & Option Chain Bottom-Sheet -->
    <div v-if="tradeStock" class="gt-ts-overlay" @click.self="closeTradeSheet">
      <div class="gt-ts-sheet">
        <div class="gt-ts-head">
          <div>
            <div class="gt-ts-sym">{{ tradeStock.symbol }} <span class="gt-ts-ex">NSE</span></div>
            <div class="gt-ts-price">
              {{ formatNumber(tradeStock.ltp) }}
              <span :class="Number(tradeStock.change_percent) >= 0 ? 'is-up' : 'is-down'">
                {{ Number(tradeStock.change_percent) >= 0 ? '+' : '' }}{{ Number(tradeStock.change_percent || 0).toFixed(2) }}%
              </span>
            </div>
          </div>
          <button type="button" class="gt-ts-close" @click="closeTradeSheet">
            <i class="fas fa-times"></i>
          </button>
        </div>

        <!-- Mode Switcher: Equity vs Option Chain vs Chart -->
        <div class="gt-ts-modes">
          <button type="button" class="gt-ts-mode" :class="{ active: tradeMode === 'equity' }" @click="tradeMode = 'equity'">
            <i class="fas fa-chart-simple"></i> Equity
          </button>
          <button type="button" class="gt-ts-mode" :class="{ active: tradeMode === 'options' }" @click="switchToOptions">
            <i class="fas fa-layer-group"></i> Option Chain
          </button>
          <button type="button" class="gt-ts-mode" :class="{ active: tradeMode === 'chart' }" @click="tradeMode = 'chart'">
            <i class="fas fa-chart-line"></i> Chart
          </button>
        </div>

        <div class="gt-ts-body" :class="{ 'is-options': tradeMode === 'options', 'is-chart': tradeMode === 'chart' }">
          <!-- Chart Mode -->
          <template v-if="tradeMode === 'chart'">
            <CandlestickChart :symbol="tradeStock.symbol" />
          </template>

          <template v-else>
          <!-- BUY / SELL Toggle (equity only — options open a full order page) -->
          <div v-if="tradeMode === 'equity'" class="gt-ts-sides">
            <button type="button" class="gt-ts-side is-buy" :class="{ active: tradeAction === 'BUY' }" @click="tradeAction = 'BUY'">
              BUY
            </button>
            <button type="button" class="gt-ts-side is-sell" :class="{ active: tradeAction === 'SELL' }" @click="tradeAction = 'SELL'">
              SELL
            </button>
          </div>

          <!-- Equity Mode -->
          <template v-if="tradeMode === 'equity'">
            <div class="gt-ts-field">
              <label>Quantity (Shares)</label>
              <input type="number" v-model.number="tradeQty" min="1" class="gt-ts-input" />
              <div class="gt-ts-chips">
                <button v-for="q in [1, 5, 10, 25]" :key="q" type="button" class="gt-ts-chip" :class="{ active: tradeQty === q }" @click="tradeQty = q">{{ q }}</button>
              </div>
            </div>

            <div class="gt-ts-summary">
              <span>Order Value</span>
              <strong>₹{{ formatNumber(equityOrderValue) }}</strong>
            </div>

            <div class="gt-ts-margin">
              <div class="gt-ts-margin-row">
                <div class="gt-ts-margin-col">
                  <span class="gt-ts-margin-label">Margin Required <small>({{ cashLeverage }}x)</small></span>
                  <strong class="gt-ts-margin-val">₹{{ formatNumber(equityMarginRequired) }}</strong>
                </div>
                <div class="gt-ts-margin-col is-right">
                  <span class="gt-ts-margin-label">Available Margin</span>
                  <strong class="gt-ts-margin-val" :class="{ 'is-low': equityShortfall > 0 }">₹{{ formatNumber(availableMargin) }}</strong>
                </div>
              </div>
              <div v-if="equityShortfall > 0" class="gt-ts-margin-warn">
                <i class="fas fa-info-circle"></i>
                <span>Order may get rejected due to insufficient margin. To {{ tradeAction.toLowerCase() }} <strong>{{ Number(tradeQty) || 1 }} share(s)</strong>, please add <strong>₹{{ formatNumber(Math.ceil(equityShortfall)) }}</strong></span>
              </div>
            </div>

            <div v-if="tradeError" class="gt-ts-err">{{ tradeError }}</div>
            <div v-if="tradeSuccess" class="gt-ts-ok">{{ tradeSuccess }}</div>

            <button
              v-if="equityShortfall > 0"
              type="button"
              class="gt-ts-submit is-funds"
              @click="goAddFunds"
            >
              ADD FUNDS
            </button>
            <button
              v-else
              type="button"
              class="gt-ts-submit"
              :class="tradeAction === 'BUY' ? 'is-buy' : 'is-sell'"
              :disabled="tradeSubmitting || !isTradingSessionOpen"
              @click="submitEquityOrder"
            >
              <i v-if="tradeSubmitting" class="fas fa-spinner fa-spin"></i>
              {{ tradeSubmitting ? 'Placing Order...' : (!isTradingSessionOpen ? 'Market Closed' : `${tradeAction} ${tradeStock.symbol}`) }}
            </button>
          </template>

          <!-- Option Chain Mode -->
          <template v-else>
            <!-- Expiry chips (Angel One / Groww style) -->
            <div class="gt-moc-expiry" v-if="availableExpiries.length || expiriesLoading">
              <div class="gt-moc-expiry-label">Expiry</div>
              <div class="gt-moc-expiry-scroll" ref="expiryScrollRef">
                <span v-if="expiriesLoading" class="gt-moc-expiry-loading">
                  <i class="fas fa-spinner fa-spin"></i> Loading dates...
                </span>
                <button
                  v-for="exp in availableExpiries"
                  :key="exp.value"
                  type="button"
                  class="gt-moc-expiry-chip"
                  :class="{ active: selectedExpiry === exp.value }"
                  @click="selectExpiry(exp.value)"
                >
                  {{ exp.short || exp.label }}
                </button>
              </div>
            </div>

            <div v-if="optionsLoading" class="gt-ts-opt-empty">
              <i class="fas fa-spinner fa-spin"></i> Loading option chain...
            </div>
            <div v-else-if="!optionChain.length" class="gt-ts-opt-empty">
              No active option contracts for {{ tradeStock.symbol }}{{ selectedExpiry ? ` (${formatExpiryLabel(selectedExpiry)})` : '' }}. Switch to <strong>Equity</strong> to trade shares.
            </div>
            <template v-else>
              <div class="gt-moc-panel">
                <!-- Only the strike list scrolls; footer (lots + BUY) stays fixed -->
                <div class="gt-moc-wrap">
                  <div class="gt-moc-head">
                    <span class="is-call">CALL LTP</span>
                    <span class="is-strike">STRIKE</span>
                    <span class="is-put">PUT LTP</span>
                  </div>
                  <div class="gt-moc-body">
                    <div
                      v-for="row in optionChainRows"
                      :key="row.strike"
                      class="gt-moc-row"
                      :class="{ 'is-atm': row.isAtm }"
                    >
                      <button
                        type="button"
                        class="gt-moc-cell is-call"
                        :class="{ 'is-itm': row.ceItm }"
                        :disabled="!row.ce"
                        @click="row.ce && openOptionOrder(row.ce)"
                      >
                        <template v-if="row.ce">
                          <strong>{{ fmtLtp(row.ce) }}</strong>
                          <small :class="Number(row.ce.change_percent || 0) >= 0 ? 'is-up' : 'is-dn'">
                            {{ Number(row.ce.change_percent || 0) >= 0 ? '+' : '' }}{{ Number(row.ce.change_percent || 0).toFixed(1) }}%
                          </small>
                        </template>
                        <span v-else class="gt-moc-na">—</span>
                      </button>

                      <div class="gt-moc-strike">
                        <span>{{ Number(row.strike).toLocaleString('en-IN') }}</span>
                        <small v-if="row.isAtm" class="gt-moc-atm-tag">ATM</small>
                      </div>

                      <button
                        type="button"
                        class="gt-moc-cell is-put"
                        :class="{ 'is-itm': row.peItm }"
                        :disabled="!row.pe"
                        @click="row.pe && openOptionOrder(row.pe)"
                      >
                        <template v-if="row.pe">
                          <strong>{{ fmtLtp(row.pe) }}</strong>
                          <small :class="Number(row.pe.change_percent || 0) >= 0 ? 'is-up' : 'is-dn'">
                            {{ Number(row.pe.change_percent || 0) >= 0 ? '+' : '' }}{{ Number(row.pe.change_percent || 0).toFixed(1) }}%
                          </small>
                        </template>
                        <span v-else class="gt-moc-na">—</span>
                      </button>
                    </div>
                  </div>
                </div>

                <div class="gt-moc-foot">
                  <div class="gt-moc-live">
                    <span v-if="optionsMarketOpen" class="gt-moc-live-on"><i class="fas fa-circle"></i> LIVE · {{ optionsLastUpdated }}</span>
                    <span v-else class="gt-moc-live-off">Market closed · closing prices</span>
                  </div>
                </div>
              </div>
            </template>
          </template>
          </template>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, watch, nextTick, onMounted, onUnmounted } from "vue";
import { useRouter } from "vue-router";
import axios from "@axios";
import Swal from "sweetalert2";
import CandlestickChart from "@/components/CandlestickChart.vue";
import { useBranding, loadBranding } from "../../../branding";

const router = useRouter();
const { siteName } = useBranding();
loadBranding();

const listTab = ref('ideas');
const brandInitials = computed(() => {
  const parts = String(siteName.value || 'Good Trade').trim().split(/\s+/);
  return ((parts[0]?.[0] || 'G') + (parts[1]?.[0] || 'T')).toUpperCase();
});
const logoFailed = ref({});
const moversFilter = ref('gainers');
const trendingFilter = ref('bought');

const aiPredictionsEnabled = ref(false);
let aiTipsTimer = null;

const syncAiFlagFromStorage = () => {
  try {
    const raw = localStorage.getItem('userData');
    if (!raw) return;
    const u = JSON.parse(raw);
    aiPredictionsEnabled.value = !!u.ai_predictions_enabled;
  } catch (_) {
    aiPredictionsEnabled.value = false;
  }
};

const fetchAiTips = async () => {
  syncAiFlagFromStorage();
  try {
    const res = await axios.get('/ai-predictions/today');
    const data = res.data || {};
    // Hide entry when global feature is paused or per-user flag is off
    aiPredictionsEnabled.value = data.feature_enabled !== false && !!data.enabled;
    try {
      const raw = localStorage.getItem('userData');
      if (raw) {
        const u = JSON.parse(raw);
        u.ai_predictions_enabled = !!data.enabled;
        localStorage.setItem('userData', JSON.stringify(u));
      }
    } catch (_) {}
  } catch (e) {
    console.warn('AI tips flag check failed', e);
  }
};
const moversPills = [
  { id: 'gainers', label: 'Top Gainers' },
  { id: 'losers', label: 'Top Losers' },
  { id: 'active', label: 'Most Active' },
];
const trendingPills = [
  { id: 'bought', label: 'Most Bought' },
  { id: 'under500', label: 'Under 500' },
  { id: 'gainers', label: 'Top Gainers' },
  { id: 'volume', label: 'High Volume' },
];

const stockLogoUrl = (symbol) => {
  const sym = String(symbol || '')
    .toUpperCase()
    .replace(/\s+/g, '')
    .replace(/[^A-Z0-9]/g, '');
  if (!sym) return '';
  return `https://api.dharun.dev/v1/logos/NSE:${encodeURIComponent(sym)}?format=png&size=64`;
};

const logoInitials = (symbol) => {
  const s = String(symbol || '').replace(/[^A-Za-z0-9]/g, '');
  return (s.slice(0, 2) || 'GT').toUpperCase();
};

const onLogoError = (symbol) => {
  if (!symbol) return;
  logoFailed.value = { ...logoFailed.value, [symbol]: true };
};

const shortSymbol = (sym) => {
  const s = String(sym || '');
  const u = s.toUpperCase();
  if (u.includes('NIFTY 50')) return 'NIFTY 50';
  if (u.includes('BANK')) return 'BANKNIFTY';
  if (u.includes('SENSEX')) return 'SENSEX';
  if (u.includes('VIX')) return 'INDIA VIX';
  return s.length > 12 ? s.slice(0, 12) : s;
};

const formatChangeLine = (stock) => {
  const pct = Number(stock?.change_percent || 0);
  let abs = Number(stock?.change);
  if (!Number.isFinite(abs)) {
    const ltp = Number(stock?.ltp);
    const prev = Number(stock?.prev_close);
    abs = Number.isFinite(ltp) && Number.isFinite(prev) ? ltp - prev : 0;
  }
  const absStr = `${abs >= 0 ? '+' : '-'}${Math.abs(abs).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
  const pctStr = `${pct >= 0 ? '+' : ''}${pct.toFixed(2)}%`;
  return `${absStr} (${pctStr})`;
};

const selectedOptionsSymbol = ref('NIFTY 50');
const hubExpiries = ref([]);
const hubExpiriesLoading = ref(false);
/** Nearest expiry per index symbol for top strip cards */
const indexExpiryMap = ref({});

/** Default cash leverage (overridden from /ai-trading/user-balance) */
const CASH_LEVERAGE = 10;

const showToast = (icon, title) => {
  Swal.fire({
    toast: true,
    position: 'top-end',
    icon,
    title,
    showConfirmButton: false,
    timer: 3500,
    timerProgressBar: true,
  });
};

// Reactive data
const loading = ref(false);
const tradeStock = ref(null);
const tradeMode = ref('equity');
const tradeAction = ref('BUY');
const tradeQty = ref(1);
const tradeSubmitting = ref(false);
const tradeError = ref('');
const tradeSuccess = ref('');
const optionsLoading = ref(false);
const optionChain = ref([]);
const availableExpiries = ref([]);
const selectedExpiry = ref(null);
const expiriesLoading = ref(false);
const expiryScrollRef = ref(null);
const availableMargin = ref(0);
const cashLeverage = ref(CASH_LEVERAGE);
const balanceLoading = ref(false);

const getLoggedInUserId = () => {
  try {
    const u = JSON.parse(localStorage.getItem('userData') || '{}');
    return u.id || u.user_id || null;
  } catch (e) {
    return null;
  }
};

const equityOrderValue = computed(() => {
  const qty = Number(tradeQty.value) || 0;
  const ltp = Number(tradeStock.value?.ltp) || 0;
  return Math.round(qty * ltp * 100) / 100;
});

const equityMarginRequired = computed(() => {
  const lev = Number(cashLeverage.value) || CASH_LEVERAGE;
  return Math.round((equityOrderValue.value / lev) * 100) / 100;
});

const equityShortfall = computed(() => Math.max(0, equityMarginRequired.value - Number(availableMargin.value || 0)));

const fetchAvailableMargin = async () => {
  const userId = getLoggedInUserId();
  if (!userId) {
    availableMargin.value = 0;
    return;
  }
  balanceLoading.value = true;
  try {
    const res = await axios.get(`/ai-trading/user-balance/${userId}`);
    if (res.data?.success) {
      availableMargin.value = Number(res.data.balance || 0);
      if (res.data.cash_leverage) cashLeverage.value = Number(res.data.cash_leverage);
    }
  } catch (e) {
    console.error('Failed to load available margin', e);
  } finally {
    balanceLoading.value = false;
  }
};

const goAddFunds = () => {
  closeTradeSheet();
  router.push('/MoneyRequest');
};

const isTradingSessionOpen = computed(() => {
  if (optionsMarketOpen.value) return true;
  const ms = marketStatus.value || {};
  if (ms.is_live === true || ms.is_open === true) return true;
  const st = String(ms.status || ms.market_status || '').toUpperCase();
  return st === 'OPEN';
});

const openOptionOrder = (opt) => {
  if (!opt || !tradeStock.value) return;
  if (!isTradingSessionOpen.value) {
    showToast('error', 'Market closed. Orders only between 9:00 AM – 3:45 PM IST.');
    return;
  }
  const payload = {
    underlying: {
      symbol: tradeStock.value.symbol,
      ltp: Number(tradeStock.value.ltp) || 0,
      change_percent: Number(tradeStock.value.change_percent) || 0,
      exchange: 'NSE',
    },
    option: { ...opt },
    action: tradeAction.value === 'SELL' ? 'SELL' : 'BUY',
    expiry: selectedExpiry.value || opt.expiry || opt.expiry_date || null,
    lots: 1,
  };
  try {
    sessionStorage.setItem('gt_pending_option_order', JSON.stringify(payload));
  } catch (_) {}
  closeTradeSheet();
  router.push({ name: 'user-option-order' });
};

const openTradeSheet = (stock) => {
  tradeStock.value = stock;
  tradeMode.value = 'equity';
  tradeAction.value = 'BUY';
  tradeQty.value = 1;
  tradeError.value = '';
  tradeSuccess.value = '';
  optionChain.value = [];
  availableExpiries.value = [];
  selectedExpiry.value = null;
  fetchAvailableMargin();
};

const closeTradeSheet = () => {
  stopOptionsPoll();
  tradeStock.value = null;
  availableExpiries.value = [];
  selectedExpiry.value = null;
};

/* ---------- Live Option Chain (5s refresh while market is OPEN) ---------- */
const optionsMarketOpen = ref(false);
const optionsLastUpdated = ref('');
let optionsPollTimer = null;

const stopOptionsPoll = () => {
  if (optionsPollTimer) {
    clearInterval(optionsPollTimer);
    optionsPollTimer = null;
  }
};

const fmtLtp = (opt) => {
  const v = Number(opt?.ltp || 0);
  return v > 0 ? `₹${v.toFixed(2)}` : '—';
};

const scrollToAtm = async () => {
  await nextTick();
  const el = document.querySelector('.gt-moc-row.is-atm');
  if (el) el.scrollIntoView({ block: 'center', behavior: 'smooth' });
};

const formatExpiryLabel = (value) => {
  if (!value) return '';
  const hit = availableExpiries.value.find((e) => e.value === value);
  if (hit) return hit.short || hit.label;
  try {
    const d = new Date(value);
    if (!Number.isNaN(d.getTime())) {
      return d.toLocaleDateString('en-IN', { day: '2-digit', month: 'short' });
    }
  } catch (_) {}
  return String(value);
};

const fetchExpiries = async () => {
  if (!tradeStock.value) return;
  expiriesLoading.value = true;
  try {
    const res = await axios.get(`/truedata/options/expiries/${encodeURIComponent(tradeStock.value.symbol)}`);
    const list = Array.isArray(res.data?.data) ? res.data.data : [];
    availableExpiries.value = list.map((e) => ({
      value: e.value,
      label: e.label || e.value,
      short: e.short || e.label || e.value,
    }));
    if (!selectedExpiry.value && availableExpiries.value.length) {
      selectedExpiry.value = availableExpiries.value[0].value;
    }
    await nextTick();
    const active = expiryScrollRef.value?.querySelector('.gt-moc-expiry-chip.active');
    if (active) active.scrollIntoView({ inline: 'center', block: 'nearest', behavior: 'smooth' });
  } catch (_) {
    availableExpiries.value = [];
  } finally {
    expiriesLoading.value = false;
  }
};

const selectExpiry = async (value) => {
  if (!value || value === selectedExpiry.value) return;
  selectedExpiry.value = value;
  stopOptionsPoll();
  await fetchOptionChain();
  if (optionsMarketOpen.value) startOptionsPoll();
  await nextTick();
  const active = expiryScrollRef.value?.querySelector('.gt-moc-expiry-chip.active');
  if (active) active.scrollIntoView({ inline: 'center', block: 'nearest', behavior: 'smooth' });
};

const fetchOptionChain = async ({ silent = false } = {}) => {
  if (!tradeStock.value) return;
  if (!silent) optionsLoading.value = true;
  try {
    let url = `/truedata/options/chain/${encodeURIComponent(tradeStock.value.symbol)}`;
    if (selectedExpiry.value) {
      url += `?expiry=${encodeURIComponent(selectedExpiry.value)}`;
    }
    const res = await axios.get(url);
    const raw = res.data?.data || res.data?.options || res.data?.chain || [];
    const list = Array.isArray(raw) ? raw : [];

    optionChain.value = list;
    // Prefer boolean flag; fall back to status string/object so UI never stuck on "Market closed"
    const ms = res.data?.market_status;
    const msText = typeof ms === 'string'
      ? ms
      : (ms?.status || ms?.market_status || '');
    optionsMarketOpen.value = res.data?.is_market_open === true
      || String(msText).toUpperCase() === 'OPEN'
      || !!(marketStatus.value?.is_live || marketStatus.value?.is_open || marketStatus.value?.status === 'OPEN');
    optionsLastUpdated.value = new Date().toLocaleTimeString('en-IN', { hour: '2-digit', minute: '2-digit', second: '2-digit' });

    // If API returned a resolved expiry and we have no list yet, seed one chip
    const resolved = res.data?.expiry;
    if (resolved && !availableExpiries.value.length) {
      availableExpiries.value = [{
        value: resolved,
        label: formatExpiryLabel(resolved) || resolved,
        short: formatExpiryLabel(resolved) || resolved,
      }];
      selectedExpiry.value = resolved;
    }

    if (!silent) scrollToAtm();
  } catch (e) {
    if (!silent) optionChain.value = [];
  } finally {
    if (!silent) optionsLoading.value = false;
  }
};

const startOptionsPoll = () => {
  stopOptionsPoll();
  // Only poll during market hours; closed-market data is static
  optionsPollTimer = setInterval(() => {
    if (tradeMode.value === 'options' && optionsMarketOpen.value && tradeStock.value) {
      fetchOptionChain({ silent: true });
    }
  }, 5000);
};

const optionChainRows = computed(() => {
  const list = optionChain.value || [];
  if (!list.length) return [];

  const byStrike = new Map();
  for (const opt of list) {
    const strike = Number(opt.strike_price ?? opt.strike ?? 0);
    if (!strike) continue;
    if (!byStrike.has(strike)) {
      byStrike.set(strike, { strike, ce: null, pe: null });
    }
    const t = String(opt.option_type ?? opt.type ?? '').toUpperCase();
    if (t === 'CE' || t === 'CALL') byStrike.get(strike).ce = opt;
    else if (t === 'PE' || t === 'PUT') byStrike.get(strike).pe = opt;
  }

  const all = Array.from(byStrike.values()).sort((a, b) => a.strike - b.strike);
  const spot = Number(tradeStock.value?.ltp || 0);

  let atmIdx = Math.floor(all.length / 2);
  if (spot > 0 && all.length) {
    let bestDiff = Infinity;
    all.forEach((r, idx) => {
      const d = Math.abs(r.strike - spot);
      if (d < bestDiff) {
        bestDiff = d;
        atmIdx = idx;
      }
    });
  }

  const start = Math.max(0, atmIdx - 8);
  const end = Math.min(all.length, atmIdx + 9);
  const atmStrike = all[atmIdx]?.strike;

  return all.slice(start, end).map((r) => ({
    ...r,
    isAtm: r.strike === atmStrike,
    ceItm: spot > 0 && r.strike < spot,
    peItm: spot > 0 && r.strike > spot,
  }));
});

const switchToOptions = async ({ preferExpiry = null } = {}) => {
  tradeMode.value = 'options';
  tradeError.value = '';
  if (!tradeStock.value) return;
  if (preferExpiry) selectedExpiry.value = preferExpiry;
  await fetchExpiries();
  if (preferExpiry) selectedExpiry.value = preferExpiry;
  await fetchOptionChain();
  if (optionsMarketOpen.value) startOptionsPoll();
};

watch(tradeMode, (mode) => {
  if (mode !== 'options') stopOptionsPoll();
});

onUnmounted(() => stopOptionsPoll());

const submitEquityOrder = async () => {
  const userId = getLoggedInUserId();
  if (!userId || !tradeStock.value) {
    tradeError.value = 'Please login again to place an order.';
    return;
  }
  if (!isTradingSessionOpen.value) {
    tradeError.value = 'Market closed. Orders only between 9:00 AM – 3:45 PM IST.';
    showToast('error', tradeError.value);
    return;
  }
  tradeSubmitting.value = true;
  tradeError.value = '';
  tradeSuccess.value = '';
  try {
    const res = await axios.post('/ai-trading/place-stock-order', {
      stock_symbol: tradeStock.value.symbol,
      action: tradeAction.value,
      quantity: Number(tradeQty.value) || 1,
      unit_price: Number(tradeStock.value.ltp) || 0,
      user_id: userId
    });
    if (res.data?.success) {
      tradeSuccess.value = `${tradeAction.value} order placed for ${tradeStock.value.symbol}!`;
      showToast('success', tradeSuccess.value);
      await fetchAvailableMargin();
      setTimeout(() => closeTradeSheet(), 1200);
    } else {
      tradeError.value = res.data?.message || 'Failed to place order';
      showToast('error', tradeError.value);
      await fetchAvailableMargin();
    }
  } catch (err) {
    tradeError.value = err?.response?.data?.message || 'Failed to place order';
    showToast('error', tradeError.value);
    await fetchAvailableMargin();
  } finally {
    tradeSubmitting.value = false;
  }
};

const marketStatus = ref({});
const liveStocks = ref([]);
const filteredStocks = ref([]);
const lastUpdateTime = ref(null);
const currentTime = ref(new Date());
const searchQuery = ref('');
const activeFilter = ref('all');

const setFilter = (f) => {
  activeFilter.value = f;
};

const indexStocks = computed(() => {
  // Keep INDIA VIX last in the strip
  const keys = ['NIFTY 50', 'NIFTY BANK', 'SENSEX', 'NIFTY FIN SERVICE', 'INDIA VIX'];
  const bySym = new Map(
    liveStocks.value.map((s) => [String(s.symbol || '').toUpperCase(), s])
  );
  const picked = keys.map((k) => bySym.get(k)).filter(Boolean);
  return picked.length ? picked : liveStocks.value.slice(0, 4);
});

const optionUnderlyings = computed(() => {
  const preferred = ['NIFTY 50', 'NIFTY BANK', 'SENSEX', 'NIFTY FIN SERVICE'];
  const bySym = new Map(
    liveStocks.value.map((s) => [String(s.symbol || '').toUpperCase(), s])
  );
  const list = preferred.map((k) => bySym.get(k)).filter(Boolean);
  if (list.length) return list;
  return indexStocks.value.filter((s) => !String(s.symbol || '').toUpperCase().includes('VIX'));
});

const selectedOptionsUnderlying = computed(() => {
  const sym = String(selectedOptionsSymbol.value || '').toUpperCase();
  return (
    optionUnderlyings.value.find((s) => String(s.symbol || '').toUpperCase() === sym)
    || optionUnderlyings.value[0]
    || null
  );
});

const fetchHubExpiries = async (symbol) => {
  const sym = symbol || selectedOptionsSymbol.value;
  if (!sym) {
    hubExpiries.value = [];
    return;
  }
  hubExpiriesLoading.value = true;
  try {
    const res = await axios.get(`/truedata/options/expiries/${encodeURIComponent(sym)}`);
    const list = Array.isArray(res.data?.data) ? res.data.data : [];
    hubExpiries.value = list.map((e) => ({
      value: e.value,
      label: e.label || e.value,
      short: e.short || e.label || e.value,
    }));
  } catch (_) {
    hubExpiries.value = [];
  } finally {
    hubExpiriesLoading.value = false;
  }
};

const openUnderlyingOptions = async (stock, expiryValue = null) => {
  const underlying = stock || selectedOptionsUnderlying.value;
  if (!underlying) return;
  openTradeSheet(underlying);
  if (expiryValue) selectedExpiry.value = expiryValue;
  await nextTick();
  await switchToOptions({ preferExpiry: expiryValue });
};

const indexExpiryLabel = (symbol) => {
  const hit = indexExpiryMap.value[String(symbol || '').toUpperCase()];
  return hit?.short || '';
};

const indexExpiryValue = (symbol) => {
  const hit = indexExpiryMap.value[String(symbol || '').toUpperCase()];
  return hit?.value || null;
};

const isOptionableIndex = (symbol) => {
  const u = String(symbol || '').toUpperCase();
  return u.includes('NIFTY') || u.includes('SENSEX') || u.includes('BANK');
};

const onIndexPillClick = (idx) => {
  if (!idx) return;
  if (isOptionableIndex(idx.symbol) && indexExpiryValue(idx.symbol)) {
    selectedOptionsSymbol.value = idx.symbol;
    listTab.value = 'options';
    openUnderlyingOptions(idx, indexExpiryValue(idx.symbol));
    return;
  }
  openTradeSheet(idx);
};

const fetchIndexStripExpiries = async () => {
  const targets = optionUnderlyings.value.length
    ? optionUnderlyings.value
    : indexStocks.value.filter((s) => isOptionableIndex(s.symbol));
  await Promise.all(
    targets.map(async (s) => {
      const key = String(s.symbol || '').toUpperCase();
      if (!key || indexExpiryMap.value[key]) return;
      try {
        const res = await axios.get(`/truedata/options/expiries/${encodeURIComponent(s.symbol)}`);
        const first = Array.isArray(res.data?.data) ? res.data.data[0] : null;
        if (!first) return;
        indexExpiryMap.value = {
          ...indexExpiryMap.value,
          [key]: {
            value: first.value,
            short: first.short || first.label || first.value,
          },
        };
      } catch (_) {}
    })
  );
};

watch(listTab, (tab) => {
  if (tab === 'options') {
    if (!selectedOptionsSymbol.value && optionUnderlyings.value[0]) {
      selectedOptionsSymbol.value = optionUnderlyings.value[0].symbol;
    }
    fetchHubExpiries(selectedOptionsSymbol.value);
  }
});

watch(selectedOptionsSymbol, (sym) => {
  if (listTab.value === 'options' && sym) fetchHubExpiries(sym);
});

watch(optionUnderlyings, (list) => {
  if (!list.length) return;
  const exists = list.some((s) => s.symbol === selectedOptionsSymbol.value);
  if (!exists) selectedOptionsSymbol.value = list[0].symbol;
  fetchIndexStripExpiries();
});

const displayStocks = computed(() => {
  const list = filteredStocks.value;
  if (activeFilter.value === 'gainers') return list.filter(s => Number(s.change_percent) > 0);
  if (activeFilter.value === 'losers') return list.filter(s => Number(s.change_percent) < 0);
  return list;
});

const equityOnly = computed(() => {
  const skip = ['NIFTY 50', 'NIFTY BANK', 'SENSEX', 'INDIA VIX', 'NIFTY FIN SERVICE'];
  return liveStocks.value.filter((s) => {
    const u = String(s.symbol || '').toUpperCase();
    return u && !skip.includes(u) && !u.includes('NIFTY') && !u.includes('SENSEX') && !u.includes('VIX');
  });
});

const sortByAbsChange = (list) =>
  [...list].sort((a, b) => Math.abs(Number(b.change_percent || 0)) - Math.abs(Number(a.change_percent || 0)));

const topMoversStocks = computed(() => {
  const base = equityOnly.value;
  if (moversFilter.value === 'losers') {
    return [...base]
      .filter((s) => Number(s.change_percent) < 0)
      .sort((a, b) => Number(a.change_percent) - Number(b.change_percent))
      .slice(0, 5);
  }
  if (moversFilter.value === 'active') {
    return [...base]
      .sort((a, b) => Number(b.volume || 0) - Number(a.volume || 0))
      .slice(0, 5);
  }
  return [...base]
    .filter((s) => Number(s.change_percent) > 0)
    .sort((a, b) => Number(b.change_percent) - Number(a.change_percent))
    .slice(0, 5);
});

const trendingStocks = computed(() => {
  const base = equityOnly.value;
  if (trendingFilter.value === 'under500') {
    return [...base]
      .filter((s) => Number(s.ltp) > 0 && Number(s.ltp) < 500)
      .sort((a, b) => Math.abs(Number(b.change_percent || 0)) - Math.abs(Number(a.change_percent || 0)))
      .slice(0, 8);
  }
  if (trendingFilter.value === 'gainers') {
    return [...base]
      .filter((s) => Number(s.change_percent) > 0)
      .sort((a, b) => Number(b.change_percent) - Number(a.change_percent))
      .slice(0, 8);
  }
  if (trendingFilter.value === 'volume') {
    return [...base]
      .sort((a, b) => Number(b.volume || 0) - Number(a.volume || 0))
      .slice(0, 8);
  }
  // Most Bought ≈ high absolute move + some volume proxy
  return sortByAbsChange(base).slice(0, 8);
});

const formatCompact = (num) => {
  const n = Number(num || 0);
  if (n >= 1e7) return (n / 1e7).toFixed(2) + 'Cr';
  if (n >= 1e5) return (n / 1e5).toFixed(2) + 'L';
  if (n >= 1e3) return (n / 1e3).toFixed(1) + 'K';
  return String(n);
};

// Computed properties
const totalSymbols = computed(() => liveStocks.value.length);
const gainersCount = computed(() => liveStocks.value.filter(stock => stock.change_percent > 0).length);
const losersCount = computed(() => liveStocks.value.filter(stock => stock.change_percent < 0).length);

// Real-time last updated timestamp
const lastUpdated = computed(() => {
  if (lastUpdateTime.value) {
    return formatTime(lastUpdateTime.value);
  }
  return 'N/A';
});

// Real-time current time for live indicator
const realTimeClock = computed(() => {
  return formatTime(currentTime.value);
});

// Search functionality
const filterStocks = () => {
  if (!searchQuery.value.trim()) {
    filteredStocks.value = liveStocks.value;
  } else {
    const query = searchQuery.value.toLowerCase();
    filteredStocks.value = liveStocks.value.filter(stock =>
      stock.symbol.toLowerCase().includes(query)
    );
    if (listTab.value === 'ideas') listTab.value = 'watchlist';
  }
};

// Utility functions
const formatNumber = (num) => {
  if (!num) return '0';
  return parseFloat(num).toLocaleString('en-IN', {
    minimumFractionDigits: 2,
    maximumFractionDigits: 2
  });
};

const formatTime = (timestamp) => {
  if (!timestamp) return 'N/A';
  return new Date(timestamp).toLocaleTimeString('en-IN', {
    hour: '2-digit',
    minute: '2-digit',
    second: '2-digit'
  });
};

// Fetch live data from database
const fetchLiveData = async () => {
  // Only show loading on initial load, not on refresh
  if (liveStocks.value.length === 0) {
    loading.value = true;
  }
  
  try {
    const response = await axios.get('truedata/live-data');
    
    if (response.data.success) {
      const data = response.data.data;
      const newStocks = Object.values(data).map(stock => ({
        symbol: stock.symbol,
        ltp: stock.ltp,
        change: stock.change,
        change_percent: stock.change_percent,
        high: stock.high,
        low: stock.low,
        open: stock.open,
        prev_close: stock.prev_close,
        volume: stock.volume,
        timestamp: stock.timestamp,
        data_source: stock.data_source,
        is_live: stock.is_live,
        market_status: stock.market_status
      }));
      
      // Smooth update - preserve existing stocks and update prices
      if (liveStocks.value.length > 0) {
        // Update existing stocks with new prices
        newStocks.forEach(newStock => {
          const existingIndex = liveStocks.value.findIndex(existing => existing.symbol === newStock.symbol);
          if (existingIndex !== -1) {
            // Update price with smooth transition
            liveStocks.value[existingIndex] = {
              ...liveStocks.value[existingIndex],
              ltp: newStock.ltp,
              change: newStock.change,
              change_percent: newStock.change_percent,
              high: newStock.high,
              low: newStock.low,
              open: newStock.open,
              prev_close: newStock.prev_close,
              volume: newStock.volume,
              timestamp: newStock.timestamp
            };
          } else {
            // Add new stock if not exists
            liveStocks.value.push(newStock);
          }
        });
      } else {
        // Initial load
        liveStocks.value = newStocks;
      }
      
      lastUpdateTime.value = response.data.last_update;
      marketStatus.value = response.data.market_status || {};
      
      // Update filtered stocks
      filterStocks();
      
      console.log(`🔄 Live data updated: ${liveStocks.value.length} symbols from database at ${lastUpdated.value}`);
    } else {
      console.error('Failed to fetch live data:', response.data.message);
    }
  } catch (error) {
    console.error('Error fetching live data:', error);
  } finally {
    loading.value = false;
  }
};

// Fetch market status
const fetchMarketStatus = async () => {
  try {
    const response = await axios.get('truedata/market-status');
    if (response.data.success) {
      marketStatus.value = response.data.data;
    }
  } catch (error) {
    console.error('Error fetching market status:', error);
  }
};

// WebSocket connection for live market updates (replaces 5s HTTP polling)
let marketWs = null;
let wsReconnectTimer = null;
let clockInterval = null;

const applyMarketSnapshot = (data) => {
  if (!data || typeof data !== 'object') return;
  const incoming = Array.isArray(data) ? data : Object.values(data);
  const newStocks = incoming
    .filter(stock => stock && stock.symbol)
    .map(stock => ({
      symbol: stock.symbol,
      ltp: stock.ltp,
      change: stock.change,
      change_percent: stock.change_percent,
      high: stock.high,
      low: stock.low,
      open: stock.open,
      prev_close: stock.prev_close,
      volume: stock.volume,
      timestamp: stock.timestamp,
      data_source: stock.data_source,
      is_live: stock.is_live,
      market_status: stock.market_status
    }));

  if (newStocks.length === 0) return;

  if (liveStocks.value.length > 0) {
    newStocks.forEach(newStock => {
      const idx = liveStocks.value.findIndex(existing => existing.symbol === newStock.symbol);
      if (idx !== -1) {
        liveStocks.value[idx] = { ...liveStocks.value[idx], ...newStock };
      } else {
        liveStocks.value.push(newStock);
      }
    });
  } else {
    liveStocks.value = newStocks;
  }

  lastUpdateTime.value = new Date();
  filterStocks();
};

const connectMarketWebSocket = () => {
  if (marketWs) {
    try { marketWs.close(); } catch (_) {}
    marketWs = null;
  }
  const wsUrl = window.location.protocol === 'https:'
    ? `wss://${window.location.host}/ws`
    : `ws://${window.location.hostname}:6001`;
  try {
    marketWs = new WebSocket(wsUrl);
    marketWs.onmessage = (event) => {
      try {
        const payload = JSON.parse(event.data);
        if (payload?.data) {
          applyMarketSnapshot(payload.data);
        }
        if (payload?.market_status) {
          marketStatus.value = payload.market_status;
        }
      } catch (e) {
        console.error('WS parse error:', e);
      }
    };
    marketWs.onclose = () => {
      wsReconnectTimer = setTimeout(() => connectMarketWebSocket(), 3000);
    };
    marketWs.onerror = () => {
      try { marketWs?.close(); } catch (_) {}
    };
  } catch (e) {
    console.error('WS connect error:', e);
  }
};

// Initialize data on component mount
onMounted(() => {
  // Single initial fetch for immediate render, then live updates via WebSocket (zero HTTP polling)
  fetchMarketStatus();
  fetchLiveData();
  connectMarketWebSocket();
  fetchAiTips();
  aiTipsTimer = setInterval(fetchAiTips, 5 * 60 * 1000);

  // Update current time every second for real-time clock
  clockInterval = setInterval(() => {
    currentTime.value = new Date();
  }, 1000);
});

onUnmounted(() => {
  if (wsReconnectTimer) clearTimeout(wsReconnectTimer);
  if (clockInterval) clearInterval(clockInterval);
  if (aiTipsTimer) clearInterval(aiTipsTimer);
  if (marketWs) {
    marketWs.onclose = null;
    try { marketWs.close(); } catch (_) {}
    marketWs = null;
  }
});
</script>

<style scoped>
.modern-dashboard {
  --gt-blue: #2563eb;
  --gt-mint: #0d9488;
  --gt-green: #059669;
  --gt-green-soft: #ecfdf5;
  --gt-red: #dc2626;
  --gt-red-soft: #fef2f2;
  min-height: 100vh;
  background:
    radial-gradient(900px 420px at 12% -8%, rgba(37, 99, 235, 0.08), transparent 55%),
    radial-gradient(700px 380px at 92% 0%, rgba(13, 148, 136, 0.07), transparent 50%),
    linear-gradient(180deg, #f0f7ff 0%, #f7fbff 40%, #f8fafc 100%) !important;
  color: #0f172a !important;
  padding: 0 0 92px !important;
  font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
  box-sizing: border-box;
}

.gt-mobile-app {
  max-width: 520px;
  margin: 0 auto;
  min-height: 100vh;
  background: transparent;
}

.gt-app-header {
  background: linear-gradient(180deg, rgba(255, 255, 255, 0.96), rgba(240, 253, 244, 0.55));
  color: #0f172a;
  padding: 10px 12px 8px;
  border-bottom: 1px solid #dbeafe;
  border-radius: 0;
  box-shadow: none;
}

.gt-app-brand {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  margin-bottom: 14px;
}

.gt-app-title {
  margin: 0;
  font-size: 22px;
  font-weight: 800;
  color: #ffffff !important;
  -webkit-text-fill-color: #ffffff !important;
  letter-spacing: -0.02em;
}

.gt-app-sub {
  display: block;
  font-size: 12px;
  color: rgba(255, 255, 255, 0.85);
  margin-top: 2px;
}

.gt-app-right {
  display: flex;
  align-items: center;
  gap: 8px;
}

.gt-live-pill {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding: 5px 10px;
  border-radius: 999px;
  font-size: 11px;
  font-weight: 800;
  letter-spacing: 0.4px;
  background: rgba(255, 255, 255, 0.18);
  color: #ffffff;
  border: 1px solid rgba(255, 255, 255, 0.3);
}
.gt-live-pill.is-live .gt-live-dot {
  width: 7px;
  height: 7px;
  border-radius: 50%;
  background: #4ade80;
  box-shadow: 0 0 8px #4ade80;
}
.gt-live-pill.is-closed .gt-live-dot {
  width: 7px;
  height: 7px;
  border-radius: 50%;
  background: #fca5a5;
}

.gt-icon-btn {
  width: 34px;
  height: 34px;
  border-radius: 10px;
  border: 1px solid rgba(255, 255, 255, 0.28);
  background: rgba(255, 255, 255, 0.16);
  color: #ffffff;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
}

.gt-indices-strip {
  display: flex;
  gap: 10px;
  overflow-x: auto;
  padding-bottom: 2px;
  scrollbar-width: none;
}
.gt-indices-strip::-webkit-scrollbar { display: none; }

.gt-index-pill {
  flex: 0 0 auto;
  min-width: 108px;
  background: rgba(255, 255, 255, 0.92);
  border: 1px solid #e2e8f0;
  border-radius: 12px;
  padding: 8px 10px;
  display: flex;
  flex-direction: column;
  gap: 1px;
  box-shadow: 0 2px 8px rgba(37, 99, 235, 0.04);
  cursor: pointer;
  text-align: left;
}
.gt-index-pill.is-up {
  background: linear-gradient(180deg, #ffffff, #ecfdf5);
  border-color: #a7f3d0;
}
.gt-index-pill.is-down {
  background: linear-gradient(180deg, #ffffff, #fef2f2);
  border-color: #fecaca;
}
.gt-idx-name {
  font-size: 10.5px;
  font-weight: 700;
  color: #64748b;
  text-transform: uppercase;
  letter-spacing: 0.02em;
}
.gt-idx-expiry {
  font-size: 10px;
  font-weight: 700;
  color: var(--gt-blue);
  letter-spacing: 0.01em;
}
.gt-idx-ltp {
  font-size: 14px;
  font-weight: 800;
  color: #0f172a;
  font-variant-numeric: tabular-nums;
}
.gt-idx-chg {
  font-size: 11px;
  font-weight: 700;
  display: inline-flex;
  width: fit-content;
  padding: 1px 6px;
  border-radius: 999px;
}
.gt-index-pill.is-up .gt-idx-chg {
  color: var(--gt-green);
  background: var(--gt-green-soft);
}
.gt-index-pill.is-down .gt-idx-chg {
  color: var(--gt-red);
  background: var(--gt-red-soft);
}

.gt-search-bar {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 12px 14px 8px;
  background: linear-gradient(180deg, #ffffff, #f0f9ff);
}
.gt-brand-mark {
  width: 36px;
  height: 36px;
  border-radius: 10px;
  background: linear-gradient(135deg, #2563eb 0%, #0d9488 100%);
  color: #fff;
  font-size: 12px;
  font-weight: 800;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
  letter-spacing: -0.02em;
  box-shadow: 0 6px 14px rgba(37, 99, 235, 0.22);
}
.gt-wallet-btn {
  width: 36px;
  height: 36px;
  border-radius: 10px;
  border: 1px solid #bfdbfe;
  background: #eff6ff;
  color: #1d4ed8;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  text-decoration: none !important;
  flex-shrink: 0;
}
.gt-slim-banner {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 8px;
  margin: 0 14px 8px;
  padding: 9px 12px;
  border-radius: 10px;
  background: linear-gradient(90deg, #ecfdf5, #eff6ff);
  border: 1px solid #bfdbfe;
  color: #1d4ed8 !important;
  text-decoration: none !important;
  font-size: 12px;
  font-weight: 700;
}
.gt-primary-tabs {
  display: flex;
  gap: 0;
  padding: 0 8px;
  border-bottom: 1px solid #dbeafe;
  background: rgba(255, 255, 255, 0.92);
  overflow-x: auto;
  scrollbar-width: none;
}
.gt-primary-tabs::-webkit-scrollbar { display: none; }
.gt-ptab {
  flex: 0 0 auto;
  border: none;
  background: transparent;
  padding: 12px 14px 10px;
  font-size: 13.5px;
  font-weight: 700;
  color: #64748b;
  cursor: pointer;
  border-bottom: 2px solid transparent;
  margin-bottom: -1px;
}
.gt-ptab.active {
  color: var(--gt-blue);
  border-bottom-color: var(--gt-mint);
}
.gt-sub-filters {
  display: flex;
  gap: 8px;
  padding: 10px 14px;
  overflow-x: auto;
  scrollbar-width: none;
  background: linear-gradient(180deg, #ffffff, #f8fbff);
  align-items: center;
}
.gt-sub-filters::-webkit-scrollbar { display: none; }
.gt-pill {
  flex: 0 0 auto;
  border: 1px solid #e2e8f0;
  background: #fff;
  color: #475569;
  border-radius: 999px;
  padding: 6px 12px;
  font-size: 12px;
  font-weight: 700;
  cursor: pointer;
}
.gt-pill.active {
  border-color: #93c5fd;
  color: #1d4ed8;
  background: linear-gradient(90deg, #eff6ff, #ecfdf5);
}

.gt-search-bar .gt-search-box {
  flex: 1;
  min-width: 0;
}

.gt-search-box {
  display: flex;
  align-items: center;
  gap: 10px;
  background: linear-gradient(180deg, #ffffff, #f0fdfa);
  border: 1px solid #bfdbfe;
  border-radius: 12px;
  padding: 0 12px;
  height: 40px;
  box-shadow: 0 2px 8px rgba(37, 99, 235, 0.05);
}
.gt-search-box i {
  color: #2563eb;
  font-size: 14px;
}
.gt-search-box input {
  flex: 1;
  border: none !important;
  outline: none !important;
  background: transparent !important;
  font-size: 14px;
  color: #0f172a !important;
  padding: 0 !important;
}
.gt-clear-btn {
  border: none;
  background: #f1f5f9;
  color: #64748b;
  width: 24px;
  height: 24px;
  border-radius: 50%;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  font-size: 11px;
  cursor: pointer;
}

.gt-ai-btn {
  width: 36px;
  height: 36px;
  border: none;
  border-radius: 10px;
  background: #2563eb;
  color: #fff;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
  cursor: pointer;
  box-shadow: 0 1px 2px rgba(37, 99, 235, 0.25);
}
.gt-ai-btn:active {
  transform: scale(0.96);
}

.gt-ideas-home {
  padding: 4px 0 16px;
}
.gt-idea-sec {
  margin: 0 0 10px;
  background: rgba(255, 255, 255, 0.96);
  border-top: 1px solid #dbeafe;
  border-bottom: 1px solid #e2e8f0;
}
.gt-idea-head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 14px 16px 4px;
}
.gt-idea-head h3 {
  margin: 0;
  font-size: 16px;
  font-weight: 800;
  color: #0f172a;
  letter-spacing: -0.02em;
}
.gt-idea-link {
  border: none;
  background: transparent;
  color: #2563eb;
  font-size: 12.5px;
  font-weight: 700;
  cursor: pointer;
  padding: 0;
}
.gt-sub-filters--flush {
  padding-top: 8px;
  padding-bottom: 6px;
  background: transparent;
}
.gt-logo-wrap {
  width: 40px;
  height: 40px;
  border-radius: 10px;
  overflow: hidden;
  flex-shrink: 0;
  background: #f1f5f9;
  border: 1px solid #e2e8f0;
  display: inline-flex;
  align-items: center;
  justify-content: center;
}
.gt-stock-logo {
  width: 100%;
  height: 100%;
  object-fit: contain;
  background: #fff;
}
.gt-stock-logo-fb {
  font-size: 11px;
  font-weight: 800;
  color: #1d4ed8;
  letter-spacing: -0.02em;
}
.gt-stock-row--logo .gt-stock-left {
  gap: 12px;
}
.gt-empty--sm {
  padding: 20px 16px;
}
.gt-empty--sm p {
  margin: 0;
  font-size: 13px;
}

.gt-watchlist-card {
  margin: 0;
  background: rgba(255, 255, 255, 0.94);
  border: none;
  border-radius: 0;
  overflow: hidden;
  box-shadow: none;
  border-top: 1px solid #dbeafe;
}

.gt-stock-list {
  display: flex;
  flex-direction: column;
}

.gt-stock-row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  width: 100%;
  padding: 14px 16px;
  border: none;
  border-bottom: 1px solid #f1f5f9;
  background: #ffffff;
  transition: background 0.15s ease;
  cursor: pointer;
  text-align: left;
}
.gt-stock-row:last-child { border-bottom: none; }
.gt-stock-row:active { background: #f8fafc; }

.gt-stock-left {
  display: flex;
  align-items: center;
  gap: 11px;
  min-width: 0;
}

.gt-stock-meta {
  display: flex;
  flex-direction: column;
  min-width: 0;
  gap: 2px;
}
.gt-stock-sym {
  font-size: 14.5px;
  font-weight: 700;
  color: #0f172a;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}
.gt-stock-ex {
  font-size: 11.5px;
  color: #64748b;
  font-weight: 500;
  margin-top: 1px;
}

.gt-stock-right {
  display: flex;
  flex-direction: column;
  align-items: flex-end;
  gap: 3px;
  flex-shrink: 0;
}
.gt-stock-ltp {
  font-size: 14.5px;
  font-weight: 700;
  color: #0f172a;
  font-variant-numeric: tabular-nums;
}
.gt-stock-ltp.is-up { color: #16a34a; }
.gt-stock-ltp.is-down { color: #dc2626; }
.gt-stock-chg {
  font-size: 12px;
  font-weight: 600;
  padding: 0;
  border-radius: 0;
  font-variant-numeric: tabular-nums;
}
.gt-stock-chg.is-up {
  background: transparent;
  color: #16a34a;
}
.gt-stock-chg.is-down {
  background: transparent;
  color: #dc2626;
}

.gt-empty {
  padding: 44px 20px;
  text-align: center;
  color: #64748b;
}
.gt-empty i {
  font-size: 28px;
  color: #94a3b8;
  margin-bottom: 8px;
}
.gt-spinner {
  width: 30px;
  height: 30px;
  border: 3px solid #dbeafe;
  border-top-color: #2563eb;
  border-radius: 50%;
  margin: 0 auto 10px;
  animation: gtSpin 0.8s linear infinite;
}
@keyframes gtSpin { to { transform: rotate(360deg); } }

/* Smooth App Animations & Glow Effects */
@keyframes gtSlideUp {
  from { opacity: 0; transform: translateY(10px); }
  to { opacity: 1; transform: translateY(0); }
}

@keyframes gtLivePulse {
  0%, 100% { transform: scale(1); box-shadow: 0 0 0 0 rgba(74, 222, 128, 0.7); }
  50% { transform: scale(1.15); box-shadow: 0 0 0 6px rgba(74, 222, 128, 0); }
}

.gt-app-header {
  animation: gtSlideUp 0.35s ease-out both;
}

.gt-live-pill.is-live .gt-live-dot {
  animation: gtLivePulse 1.8s ease-in-out infinite;
}

.gt-index-pill {
  transition: background 0.15s ease, border-color 0.15s ease;
}
.gt-index-pill:active {
  background: #f1f5f9;
}

.gt-search-box {
  transition: border-color 0.2s ease, box-shadow 0.2s ease;
}
.gt-search-box:focus-within {
  border-color: #2563eb;
  box-shadow: 0 0 0 4px rgba(37, 99, 235, 0.14);
}

.gt-watchlist-card {
  animation: gtSlideUp 0.55s ease-out both;
}

.gt-stock-row {
  transition: background 0.18s ease, transform 0.15s ease;
}
.gt-stock-row:hover {
  background: linear-gradient(90deg, #f0f9ff, #ecfdf5);
}
.gt-stock-row:active {
  background: #eff6ff;
  transform: scale(0.992);
}

@media (prefers-reduced-motion: reduce) {
  .gt-app-header,
  .gt-live-pill.is-live .gt-live-dot,
  .gt-watchlist-card {
    animation: none !important;
  }
}

.dashboard-header {
  background: rgba(255, 255, 255, 0.05);
  backdrop-filter: blur(10px);
  border-radius: 20px;
  padding: 30px;
  margin-bottom: 30px;
  border: 1px solid rgba(255, 255, 255, 0.1);
  box-shadow: 0 8px 32px rgba(0, 0, 0, 0.3);
}

.header-content {
  margin-bottom: 20px;
}

.dashboard-title {
  font-size: 2.5rem;
  font-weight: 700;
  margin: 0 0 10px 0;
  background: linear-gradient(135deg, #00ff80, #00d4ff);
  -webkit-background-clip: text;
  -webkit-text-fill-color: transparent;
  background-clip: text;
}

.dashboard-subtitle {
  font-size: 1.1rem;
  color: #94a3b8;
  margin: 0;
}

.header-stats {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
  gap: 20px;
}

.stat-item {
  display: flex;
  flex-direction: column;
  gap: 5px;
}

.stat-label {
  font-size: 0.9rem;
  color: #94a3b8;
  font-weight: 500;
}

.stat-value {
  font-size: 1.1rem;
  font-weight: 600;
  color: white;
}

.market-open {
  color: #10b981;
}

.market-closed {
  color: #ef4444;
}

.live-indicator {
  color: #00ff80;
  animation: pulse 2s infinite;
  margin-left: 8px;
  font-size: 0.8rem;
}

@keyframes pulse {
  0%, 100% { opacity: 1; }
  50% { opacity: 0.5; }
}

.update-indicator {
  color: #00ff80;
  font-size: 0.8rem;
  margin-left: 8px;
  opacity: 0.8;
}

.stats-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
  gap: 20px;
  margin-bottom: 30px;
}

.stat-card {
  background: rgba(255, 255, 255, 0.05);
  backdrop-filter: blur(10px);
  border-radius: 16px;
  padding: 24px;
  border: 1px solid rgba(255, 255, 255, 0.1);
  transition: all 0.3s ease;
  position: relative;
  overflow: hidden;
}

.stat-card::before {
  content: '';
  position: absolute;
  top: 0;
  left: -100%;
  width: 100%;
  height: 100%;
  background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.1), transparent);
  transition: left 0.5s ease;
}

.stat-card:hover::before {
  left: 100%;
}

.stat-card:hover {
  transform: translateY(-5px);
  box-shadow: 0 20px 40px rgba(0, 0, 0, 0.3);
  border-color: rgba(0, 255, 128, 0.3);
}

.stat-icon {
  font-size: 2rem;
  margin-bottom: 16px;
  color: #00ff80;
}

.stat-content h3 {
  font-size: 1rem;
  color: #94a3b8;
  margin: 0 0 8px 0;
  font-weight: 500;
}

.stat-value {
  font-size: 2rem;
  font-weight: 700;
  color: white;
  margin: 0 0 8px 0;
}

.stat-description {
  font-size: 0.9rem;
  color: #64748b;
  margin: 0;
}

.section-container {
  margin: 0 auto 40px;
  max-width: 1600px;
  width: 100%;
}

.section-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 20px;
  flex-wrap: wrap;
  gap: 15px;
}

.header-actions {
  display: flex;
  align-items: center;
  gap: 15px;
  flex-wrap: wrap;
}

.search-container {
  position: relative;
  display: flex;
  align-items: center;
}

.search-input {
  background: rgba(255, 255, 255, 0.1);
  border: 1px solid rgba(255, 255, 255, 0.2);
  border-radius: 12px;
  padding: 12px 16px 12px 40px;
  color: white;
  font-size: 14px;
  width: 250px;
  transition: all 0.3s ease;
}

.search-input::placeholder {
  color: #94a3b8;
}

.search-input:focus {
  outline: none;
  border-color: #00ff80;
  background: rgba(255, 255, 255, 0.15);
  box-shadow: 0 0 0 3px rgba(0, 255, 128, 0.1);
}

.search-icon {
  position: absolute;
  left: 12px;
  color: #94a3b8;
  font-size: 14px;
}

.section-title {
  font-size: 1.8rem;
  font-weight: 700;
  margin: 0;
  color: white;
}

.refresh-btn {
  background: linear-gradient(135deg, #00ff80, #00d4ff);
  color: #0f0f23;
  border: none;
  padding: 12px 24px;
  border-radius: 12px;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.3s ease;
  display: flex;
  align-items: center;
  gap: 8px;
}

.refresh-btn:hover:not(:disabled) {
  transform: translateY(-2px);
  box-shadow: 0 8px 25px rgba(0, 255, 128, 0.3);
}

.refresh-btn:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}

.market-data-grid {
  display: grid;
  grid-template-columns: 1fr;
  gap: 20px;
}

.market-card {
  background: rgba(255, 255, 255, 0.05);
  backdrop-filter: blur(10px);
  border-radius: 20px;
  border: 1px solid rgba(255, 255, 255, 0.1);
  overflow: hidden;
  transition: all 0.3s ease;
}

.market-card:hover {
  transform: translateY(-5px);
  box-shadow: 0 20px 40px rgba(0, 0, 0, 0.3);
  border-color: rgba(0, 255, 128, 0.3);
}

.card-header {
  padding: 24px;
  border-bottom: 1px solid rgba(255, 255, 255, 0.1);
  display: flex;
  align-items: center;
  gap: 16px;
}

.card-icon {
  width: 48px;
  height: 48px;
  border-radius: 12px;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 1.5rem;
}

.card-icon.blue {
  background: rgba(59, 130, 246, 0.2);
  color: #3b82f6;
}

.card-title-section h3 {
  font-size: 1.3rem;
  font-weight: 600;
  margin: 0 0 4px 0;
  color: white;
}

.card-subtitle {
  font-size: 0.9rem;
  color: #94a3b8;
  margin: 0;
}

.card-content {
  padding: 24px;
}

.loading-state, .empty-state {
  text-align: center;
  padding: 40px 20px;
  color: #94a3b8;
}

.loading-spinner {
  width: 32px;
  height: 32px;
  border: 3px solid rgba(0, 255, 128, 0.2);
  border-top: 3px solid #00ff80;
  border-radius: 50%;
  animation: spin 1s linear infinite;
  margin: 0 auto 16px;
}

@keyframes spin {
  0% { transform: rotate(0deg); }
  100% { transform: rotate(360deg); }
}

.empty-icon {
  font-size: 48px;
  margin-bottom: 16px;
}

.stocks-list {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(260px, 1fr));
  gap: 12px;
  max-height: 60vh;
  overflow-y: auto;
  padding-right: 8px;
}

.stocks-list::-webkit-scrollbar {
  width: 6px;
}

.stocks-list::-webkit-scrollbar-track {
  background: rgba(0, 255, 128, 0.1);
  border-radius: 3px;
}

.stocks-list::-webkit-scrollbar-thumb {
  background: rgba(0, 255, 128, 0.3);
  border-radius: 3px;
}

.stocks-list::-webkit-scrollbar-thumb:hover {
  background: rgba(0, 255, 128, 0.5);
}

.stock-item {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 16px;
  background: rgba(0, 0, 0, 0.2);
  border-radius: 12px;
  border: 1px solid rgba(0, 255, 128, 0.1);
  transition: all 0.3s ease;
}

.stock-item:hover {
  background: rgba(0, 255, 128, 0.05);
  border-color: rgba(0, 255, 128, 0.2);
  transform: translateY(-2px);
}

.stock-info {
  display: flex;
  flex-direction: column;
  gap: 4px;
}

.stock-name {
  font-weight: 600;
  color: white;
  font-size: 1rem;
}

.stock-symbol {
  font-size: 0.85rem;
  color: #94a3b8;
}

.stock-metrics {
  display: flex;
  flex-direction: column;
  align-items: flex-end;
  gap: 4px;
}

.stock-price {
  font-weight: 600;
  color: white;
  font-size: 1rem;
  transition: all 0.3s ease;
}

.stock-change {
  font-size: 0.9rem;
  font-weight: 600;
  padding: 4px 8px;
  border-radius: 6px;
  transition: all 0.3s ease;
}

.stock-change.positive {
  color: #10b981;
  background: rgba(16, 185, 129, 0.1);
}

.stock-change.negative {
  color: #ef4444;
  background: rgba(239, 68, 68, 0.1);
}

@media (max-width: 768px) {
  .modern-dashboard {
    padding: 15px;
  }
  
  .dashboard-title {
    font-size: 2rem;
  }
  
  .dashboard-subtitle {
    font-size: 1rem;
  }
  
  .stats-grid {
    grid-template-columns: 1fr;
  }
  
  .stocks-list {
    grid-template-columns: 1fr;
    max-height: 60vh;
  }
  
  .header-stats {
    grid-template-columns: 1fr;
    gap: 15px;
  }
  
  .section-header {
    flex-direction: column;
    align-items: stretch;
    gap: 15px;
  }
  
  .header-actions {
    flex-direction: column;
    align-items: stretch;
    gap: 10px;
  }
  
  .search-input {
    width: 100%;
  }
  
  .refresh-btn {
    width: 100%;
    justify-content: center;
  }
  
  .dashboard-header {
    padding: 20px;
  }
  
  .stat-card {
    padding: 20px;
  }
  
  .card-content {
    padding: 20px;
  }
  
  .stocks-list {
    max-height: 400px;
  }
  
  .stock-item {
    padding: 12px;
  }
  
  .stock-name {
    font-size: 0.9rem;
  }
  
  .stock-price {
    font-size: 0.9rem;
  }
}

@media (max-width: 480px) {
  .modern-dashboard {
    padding: 10px;
  }
  
  .dashboard-title {
    font-size: 1.8rem;
  }
  
  .dashboard-header {
    padding: 15px;
  }
  
  .stat-card {
    padding: 15px;
  }
  
  .card-content {
    padding: 15px;
  }
  
  .stocks-list {
    max-height: 50vh;
  }
  
  .stock-item {
    padding: 10px;
    flex-direction: column;
    align-items: flex-start;
    gap: 8px;
  }
  
  .stock-metrics {
    align-items: flex-start;
  }
}

/* Expiry date chips — Angel One / Groww style */
.gt-moc-expiry {
  display: flex;
  align-items: center;
  gap: 10px;
  margin: 0 0 10px;
  min-width: 0;
}
.gt-moc-expiry-label {
  flex-shrink: 0;
  font-size: 11px;
  font-weight: 800;
  letter-spacing: 0.04em;
  text-transform: uppercase;
  color: #64748b;
}
.gt-moc-expiry-scroll {
  display: flex;
  gap: 8px;
  overflow-x: auto;
  -webkit-overflow-scrolling: touch;
  scrollbar-width: none;
  padding: 2px 2px 4px;
  min-width: 0;
  flex: 1;
}
.gt-moc-expiry-scroll::-webkit-scrollbar { display: none; }
.gt-moc-expiry-loading {
  font-size: 12px;
  color: #94a3b8;
  font-weight: 600;
  white-space: nowrap;
}
.gt-moc-expiry-chip {
  flex-shrink: 0;
  border: 1.5px solid #e2e8f0;
  background: #ffffff;
  color: #334155;
  border-radius: 999px;
  padding: 7px 14px;
  font-size: 12.5px;
  font-weight: 750;
  cursor: pointer;
  white-space: nowrap;
  transition: background 0.12s ease, border-color 0.12s ease, color 0.12s ease;
}
.gt-moc-expiry-chip:hover {
  border-color: #93c5fd;
  background: #eff6ff;
}
.gt-moc-expiry-chip.active {
  background: #2563eb;
  border-color: #2563eb;
  color: #ffffff;
  box-shadow: 0 4px 12px rgba(37, 99, 235, 0.28);
}

/* Angel One / Groww Mobile Style 3-Column Option Chain */
.gt-moc-panel {
  display: flex;
  flex-direction: column;
  flex: 1 1 auto;
  min-height: 0;
  gap: 8px;
}
.gt-moc-wrap {
  border: 1px solid #e2e8f0;
  border-radius: 12px;
  overflow: hidden;
  background: #ffffff;
  display: flex;
  flex-direction: column;
  flex: 1 1 auto;
  min-height: 180px;
}
.gt-moc-head {
  display: grid;
  grid-template-columns: 1fr 92px 1fr;
  background: #f8fafc;
  border-bottom: 1px solid #e2e8f0;
  font-size: 11px;
  font-weight: 800;
  letter-spacing: 0.03em;
  text-align: center;
  flex-shrink: 0;
}
.gt-moc-head span {
  padding: 8px 6px;
}
.gt-moc-head .is-call {
  color: #15803d;
  background: #f0fdf4;
}
.gt-moc-head .is-strike {
  color: #0f172a;
  background: #f1f5f9;
  border-left: 1px solid #e2e8f0;
  border-right: 1px solid #e2e8f0;
}
.gt-moc-head .is-put {
  color: #b91c1c;
  background: #fef2f2;
}
.gt-moc-body {
  flex: 1 1 auto;
  min-height: 0;
  max-height: none;
  overflow-y: auto;
  -webkit-overflow-scrolling: touch;
  overscroll-behavior: contain;
}
.gt-moc-foot {
  flex-shrink: 0;
  background: #ffffff;
  padding-top: 2px;
}
.gt-moc-row {
  display: grid;
  grid-template-columns: 1fr 92px 1fr;
  border-bottom: 1px solid #f1f5f9;
}
.gt-moc-row.is-atm {
  border-top: 1.5px solid #2563eb;
  border-bottom: 1.5px solid #2563eb;
}
.gt-moc-cell {
  border: none;
  background: #ffffff;
  padding: 8px 10px;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 1px;
  cursor: pointer;
  font-variant-numeric: tabular-nums;
  transition: background 0.12s ease;
}
.gt-moc-cell.is-itm {
  background: #fffbeb;
}
.gt-moc-cell:hover:not(:disabled) {
  background: #eff6ff;
}
.gt-moc-cell.is-selected {
  background: #2563eb !important;
  color: #ffffff !important;
}
.gt-moc-cell.is-selected strong,
.gt-moc-cell.is-selected small {
  color: #ffffff !important;
}
.gt-moc-cell strong {
  font-size: 13px;
  font-weight: 700;
  color: #0f172a;
}
.gt-moc-cell small {
  font-size: 10px;
  font-weight: 600;
}
.gt-moc-cell small.is-up {
  color: #16a34a;
}
.gt-moc-cell small.is-dn {
  color: #dc2626;
}
.gt-moc-na {
  color: #94a3b8;
  font-size: 12px;
}
.gt-moc-strike {
  background: #f8fafc;
  border-left: 1px solid #e2e8f0;
  border-right: 1px solid #e2e8f0;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  font-size: 12px;
  font-weight: 800;
  color: #0f172a;
  font-variant-numeric: tabular-nums;
}
.gt-moc-atm-tag {
  font-size: 9px;
  font-weight: 800;
  color: #2563eb;
  background: #dbeafe;
  padding: 1px 5px;
  border-radius: 4px;
  margin-top: 2px;
}
.gt-moc-picked {
  margin-top: 8px;
  padding: 8px 12px;
  border-radius: 10px;
  background: #eff6ff;
  border: 1px solid #bfdbfe;
  display: flex;
  align-items: center;
  justify-content: space-between;
  font-size: 13px;
  color: #1e3a8a;
}
.gt-moc-picked-ltp {
  font-size: 14px;
  color: #2563eb;
  font-variant-numeric: tabular-nums;
}
.gt-moc-live {
  margin-top: 6px;
  font-size: 11px;
  font-weight: 600;
  text-align: right;
}
.gt-moc-live-on {
  color: #15803d;
  display: inline-flex;
  align-items: center;
  gap: 5px;
}
.gt-moc-live-on i {
  font-size: 7px;
  color: #22c55e;
  animation: gtPulse 1.2s ease-in-out infinite;
}
.gt-moc-live-off {
  color: #64748b;
}
@keyframes gtPulse {
  0%, 100% { opacity: 1; }
  50% { opacity: 0.3; }
}
</style>