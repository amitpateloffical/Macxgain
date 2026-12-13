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

    <!-- Mobile-First Trading App UI -->
    <div class="gt-mobile-app">
      <!-- Top App Header -->
      <header class="gt-app-header">
        <!-- Horizontal Indices Strip -->
        <div class="gt-indices-strip" v-if="indexStocks.length">
          <div
            v-for="idx in indexStocks"
            :key="idx.symbol"
            class="gt-index-pill"
            style="cursor: pointer;"
            @click="openTradeSheet(idx)"
            :class="Number(idx.change_percent) >= 0 ? 'is-up' : 'is-down'"
          >
            <span class="gt-idx-name">{{ idx.symbol }}</span>
            <span class="gt-idx-ltp">₹{{ formatNumber(idx.ltp) }}</span>
            <span class="gt-idx-chg">
              {{ Number(idx.change_percent) >= 0 ? '+' : '' }}{{ Number(idx.change_percent || 0).toFixed(2) }}%
            </span>
          </div>
        </div>
      </header>

      <!-- Promo Banners Carousel (Auto-Scrolling Mobile App Style) -->
      <div
        ref="bannerStripRef"
        class="gt-banners-strip"
        @touchstart="pauseBannerAuto"
        @touchend="resumeBannerAuto"
        @mouseenter="pauseBannerAuto"
        @mouseleave="resumeBannerAuto"
        @scroll="onBannerScroll"
      >
        <router-link to="/MoneyRequest" class="gt-banner is-blue">
          <div class="gt-banner-body">
            <span class="gt-banner-tag">INSTANT WALLET</span>
            <h3 class="gt-banner-title">Zero-Delay UPI Deposits</h3>
            <p class="gt-banner-desc">Add funds in seconds &amp; withdraw anytime via IMPS.</p>
            <span class="gt-banner-cta">Add Funds <i class="fas fa-arrow-right"></i></span>
          </div>
          <div class="gt-banner-ico"><i class="fas fa-wallet"></i></div>
        </router-link>

        <router-link to="/user/orders" class="gt-banner is-indigo">
          <div class="gt-banner-body">
            <span class="gt-banner-tag">{{ siteName.toUpperCase() }} AI</span>
            <h3 class="gt-banner-title">Live NSE &amp; F&amp;O Desk</h3>
            <p class="gt-banner-desc">Track active positions, live P&amp;L &amp; instant exits.</p>
            <span class="gt-banner-cta">My Orders <i class="fas fa-arrow-right"></i></span>
          </div>
          <div class="gt-banner-ico"><i class="fas fa-chart-line"></i></div>
        </router-link>

        <router-link to="/profile" class="gt-banner is-emerald">
          <div class="gt-banner-body">
            <span class="gt-banner-tag">FAST VERIFICATION</span>
            <h3 class="gt-banner-title">Complete KYC in 60s</h3>
            <p class="gt-banner-desc">Upload Aadhaar &amp; PAN to unlock seamless trading.</p>
            <span class="gt-banner-cta">Verify Now <i class="fas fa-arrow-right"></i></span>
          </div>
          <div class="gt-banner-ico"><i class="fas fa-shield-alt"></i></div>
        </router-link>
      </div>
      <div class="gt-banner-dots">
        <button
          v-for="idx in 3"
          :key="idx"
          type="button"
          class="gt-banner-dot"
          :class="{ active: activeBanner === idx - 1 }"
          @click="scrollToBanner(idx - 1)"
          :aria-label="`Banner ${idx}`"
        ></button>
      </div>

      <!-- Search + Quick Filter Chips -->
      <div class="gt-search-wrap">
        <div class="gt-search-box">
          <i class="fas fa-search"></i>
          <input
            type="text"
            v-model="searchQuery"
            placeholder="Search NSE stocks, indices..."
            @input="filterStocks"
          />
          <button v-if="searchQuery" class="gt-clear-btn" @click="searchQuery = ''; filterStocks()">
            <i class="fas fa-times"></i>
          </button>
        </div>

        <div class="gt-filter-chips">
          <button class="gt-chip" :class="{ active: activeFilter === 'all' }" @click="setFilter('all')">
            All <span>{{ totalSymbols }}</span>
          </button>
          <button class="gt-chip is-green" :class="{ active: activeFilter === 'gainers' }" @click="setFilter('gainers')">
            Gainers <span>{{ gainersCount }}</span>
          </button>
          <button class="gt-chip is-red" :class="{ active: activeFilter === 'losers' }" @click="setFilter('losers')">
            Losers <span>{{ losersCount }}</span>
          </button>
        </div>
      </div>

      <!-- Watchlist Rows -->
      <section class="gt-watchlist-card">
        <div v-if="loading && !liveStocks.length" class="gt-empty">
          <div class="gt-spinner"></div>
          <p>Loading live prices...</p>
        </div>

        <div v-else-if="!displayStocks.length" class="gt-empty">
          <i class="fas fa-chart-line"></i>
          <p>No matching stocks found</p>
        </div>

        <div v-else class="gt-stock-list">
          <div
            v-for="(stock, i) in displayStocks"
            :key="stock.symbol || i"
            class="gt-stock-row"
            style="cursor: pointer;"
            @click="openTradeSheet(stock)"
          >
            <div class="gt-stock-left">
              <div class="gt-stock-avatar" :class="Number(stock.change_percent) >= 0 ? 'is-up' : 'is-down'">
                {{ (stock.symbol || 'ST').slice(0, 2) }}
              </div>
              <div class="gt-stock-meta">
                <span class="gt-stock-sym">{{ stock.symbol }}</span>
                <span class="gt-stock-ex">NSE • Vol {{ formatCompact(stock.volume) }}</span>
              </div>
            </div>

            <div class="gt-stock-right">
              <span class="gt-stock-ltp">₹{{ formatNumber(stock.ltp) }}</span>
              <span class="gt-stock-chg" :class="Number(stock.change_percent) >= 0 ? 'is-up' : 'is-down'">
                {{ Number(stock.change_percent) >= 0 ? '+' : '' }}{{ Number(stock.change_percent || 0).toFixed(2) }}%
              </span>
            </div>
          </div>
        </div>
      </section>
    </div>

    <!-- Angel One Style Trade & Option Chain Bottom-Sheet -->
    <div v-if="tradeStock" class="gt-ts-overlay" @click.self="closeTradeSheet">
      <div class="gt-ts-sheet">
        <div class="gt-ts-head">
          <div>
            <div class="gt-ts-sym">{{ tradeStock.symbol }} <span class="gt-ts-ex">NSE</span></div>
            <div class="gt-ts-price">
              ₹{{ formatNumber(tradeStock.ltp) }}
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
          <!-- BUY / SELL Toggle -->
          <div class="gt-ts-sides">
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
              :disabled="tradeSubmitting"
              @click="submitEquityOrder"
            >
              <i v-if="tradeSubmitting" class="fas fa-spinner fa-spin"></i>
              {{ tradeSubmitting ? 'Placing Order...' : `${tradeAction} ${tradeStock.symbol}` }}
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
                        :class="{
                          'is-itm': row.ceItm,
                          'is-selected': row.ce && selectedOption === row.ce
                        }"
                        :disabled="!row.ce"
                        @click="row.ce && (selectedOption = row.ce)"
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
                        :class="{
                          'is-itm': row.peItm,
                          'is-selected': row.pe && selectedOption === row.pe
                        }"
                        :disabled="!row.pe"
                        @click="row.pe && (selectedOption = row.pe)"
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

                  <div v-if="selectedOption" class="gt-moc-picked">
                    <span>
                      <strong>{{ Number(selectedOption.strike_price || selectedOption.strike || 0).toLocaleString('en-IN') }} {{ (selectedOption.option_type || selectedOption.type || 'CE').toUpperCase() }}</strong>
                    </span>
                    <strong class="gt-moc-picked-ltp">₹{{ Number(selectedOption.ltp || 0).toFixed(2) }}</strong>
                  </div>

                  <div v-if="selectedOption" class="gt-ts-field gt-ts-lots">
                    <label>No. of Lots <small class="gt-ts-lot-hint">1 Lot Size = {{ optionLotSize }}</small></label>
                    <div class="gt-ts-lot-stepper">
                      <button type="button" class="gt-ts-lot-btn" :disabled="Number(tradeLots) <= 1" @click="tradeLots = Math.max(1, Number(tradeLots) - 1)">−</button>
                      <input
                        v-model.number="tradeLots"
                        class="gt-ts-lot-input"
                        type="number"
                        min="1"
                        step="1"
                        inputmode="numeric"
                        aria-label="Lots"
                        @blur="tradeLots = Math.max(1, Number(tradeLots) || 1)"
                      />
                      <button type="button" class="gt-ts-lot-btn" @click="tradeLots = Math.max(1, Number(tradeLots) || 1) + 1">+</button>
                    </div>
                    <div class="gt-ts-chips is-lots">
                      <button
                        v-for="l in [1, 2, 4]"
                        :key="l"
                        type="button"
                        class="gt-ts-chip"
                        :class="{ active: Number(tradeLots) === l }"
                        @click="tradeLots = l"
                      >{{ l }}</button>
                    </div>
                  </div>

                  <div v-if="selectedOption" class="gt-ts-margin">
                    <div class="gt-ts-margin-row">
                      <div class="gt-ts-margin-col">
                        <span class="gt-ts-margin-label">Margin Required <small>({{ optionsLeverage }}x)</small></span>
                        <strong class="gt-ts-margin-val">₹{{ formatNumber(optionMarginRequired) }}</strong>
                      </div>
                      <div class="gt-ts-margin-col is-right">
                        <span class="gt-ts-margin-label">Available Margin</span>
                        <strong class="gt-ts-margin-val" :class="{ 'is-low': optionShortfall > 0 }">₹{{ formatNumber(availableMargin) }}</strong>
                      </div>
                    </div>
                    <div v-if="optionShortfall > 0" class="gt-ts-margin-warn">
                      <i class="fas fa-info-circle"></i>
                      <span>Order may get rejected due to insufficient margin. To {{ tradeAction.toLowerCase() }} <strong>{{ Number(tradeLots) || 1 }} lot</strong>, please add <strong>₹{{ formatNumber(Math.ceil(optionShortfall)) }}</strong></span>
                    </div>
                  </div>

                  <div v-if="tradeError" class="gt-ts-err">{{ tradeError }}</div>
                  <div v-if="tradeSuccess" class="gt-ts-ok">{{ tradeSuccess }}</div>

                  <button
                    v-if="selectedOption && optionShortfall > 0"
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
                    :disabled="tradeSubmitting || !selectedOption"
                    @click="submitOptionOrder"
                  >
                    <i v-if="tradeSubmitting" class="fas fa-spinner fa-spin"></i>
                    {{ tradeSubmitting ? 'Executing...' : `${tradeAction} Option` }}
                  </button>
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

/** Fixed leverage — Options 5x, Cash/Equity 10x (Angel One / Groww style) */
const OPTIONS_LEVERAGE = 5;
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
const tradeLots = ref(1);
const tradeSubmitting = ref(false);
const tradeError = ref('');
const tradeSuccess = ref('');
const optionsLoading = ref(false);
const optionChain = ref([]);
const selectedOption = ref(null);
const availableExpiries = ref([]);
const selectedExpiry = ref(null);
const expiriesLoading = ref(false);
const expiryScrollRef = ref(null);
const availableMargin = ref(0);
const optionsLeverage = ref(OPTIONS_LEVERAGE);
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

const defaultLotSizeForSymbol = (symbol) => {
  const s = String(symbol || '').toUpperCase();
  if (s.includes('SENSEX')) return 20;
  if (s.includes('BANK')) return 35;
  if (s.includes('FINNIFTY') || s.includes('FIN NIFTY')) return 65;
  if (s.includes('MIDCP') || s.includes('MIDCAP')) return 120;
  if (s.includes('NIFTY')) return 65;
  return 50;
};

const optionLotSize = computed(() => {
  const opt = selectedOption.value;
  const fromOpt = Number(opt?.lot_size || 0);
  if (fromOpt > 0) return fromOpt;
  return defaultLotSizeForSymbol(tradeStock.value?.symbol);
});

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

const optionOrderValue = computed(() => {
  const opt = selectedOption.value;
  if (!opt) return 0;
  const unit = Number(opt.ltp || opt.last_price || opt.price || 0);
  const lots = Number(tradeLots.value) || 1;
  return Math.round(unit * optionLotSize.value * lots * 100) / 100;
});

const optionMarginRequired = computed(() => {
  const lev = Number(optionsLeverage.value) || OPTIONS_LEVERAGE;
  return Math.round((optionOrderValue.value / lev) * 100) / 100;
});

const optionShortfall = computed(() => Math.max(0, optionMarginRequired.value - Number(availableMargin.value || 0)));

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
      if (res.data.options_leverage) optionsLeverage.value = Number(res.data.options_leverage);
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

const openTradeSheet = (stock) => {
  tradeStock.value = stock;
  tradeMode.value = 'equity';
  tradeAction.value = 'BUY';
  tradeQty.value = 1;
  tradeLots.value = 1;
  tradeError.value = '';
  tradeSuccess.value = '';
  optionChain.value = [];
  selectedOption.value = null;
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
  selectedOption.value = null;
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

    // Keep the user's currently selected contract (by strike + type) across refreshes
    const prev = selectedOption.value;
    const prevKey = prev ? `${prev.strike_price ?? prev.strike}-${(prev.option_type ?? prev.type ?? '').toUpperCase()}` : null;

    optionChain.value = list;
    optionsMarketOpen.value = (res.data?.market_status || '').toUpperCase() === 'OPEN';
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

    if (prevKey) {
      selectedOption.value = list.find(
        (o) => `${o.strike_price ?? o.strike}-${(o.option_type ?? o.type ?? '').toUpperCase()}` === prevKey
      ) || selectedOption.value;
    } else {
      const atmRow = optionChainRows.value.find((r) => r.isAtm) || optionChainRows.value[0];
      selectedOption.value = atmRow?.ce || atmRow?.pe || list[0] || null;
      scrollToAtm();
    }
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

const switchToOptions = async () => {
  tradeMode.value = 'options';
  tradeError.value = '';
  if (!tradeStock.value) return;
  selectedOption.value = null;
  await fetchExpiries();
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

const submitOptionOrder = async () => {
  const userId = getLoggedInUserId();
  if (!userId || !tradeStock.value || !selectedOption.value) return;
  tradeSubmitting.value = true;
  tradeError.value = '';
  tradeSuccess.value = '';
  try {
    const opt = selectedOption.value;
    const unitPrice = Number(opt.ltp || opt.last_price || opt.price || 0);
    const lotSize = optionLotSize.value;
    const lots = Number(tradeLots.value) || 1;
    // Backend accepts only CALL / PUT; option chain returns CE / PE
    const rawType = String(opt.option_type || opt.type || '').toUpperCase();
    const normalizedType = (rawType === 'CE' || rawType === 'CALL') ? 'CALL' : 'PUT';
    const res = await axios.post('/ai-trading/execute-trade', {
      user_id: userId,
      stock_symbol: tradeStock.value.symbol,
      option_type: normalizedType,
      action: tradeAction.value,
      strike_price: Number(opt.strike_price || opt.strike || 0),
      unit_price: unitPrice,
      lot_size: lotSize,
      quantity: lots,
      total_shares: lotSize * lots,
      total_amount: unitPrice * lotSize * lots,
      option_price: unitPrice
    });
    if (res.data?.success) {
      tradeSuccess.value = `Option order #${res.data.order_id || ''} executed!`;
      showToast('success', tradeSuccess.value);
      await fetchAvailableMargin();
      setTimeout(() => closeTradeSheet(), 1200);
    } else {
      tradeError.value = res.data?.message || 'Failed to execute option trade';
      showToast('error', tradeError.value);
      await fetchAvailableMargin();
    }
  } catch (err) {
    tradeError.value = err?.response?.data?.message || 'Failed to execute option trade';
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
  const keys = ['NIFTY 50', 'NIFTY BANK', 'SENSEX', 'INDIA VIX', 'NIFTY FIN SERVICE'];
  const picked = liveStocks.value.filter(s => keys.includes((s.symbol || '').toUpperCase()));
  return picked.length ? picked : liveStocks.value.slice(0, 4);
});

const displayStocks = computed(() => {
  const list = filteredStocks.value;
  if (activeFilter.value === 'gainers') return list.filter(s => Number(s.change_percent) > 0);
  if (activeFilter.value === 'losers') return list.filter(s => Number(s.change_percent) < 0);
  return list;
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

// Promo banner auto-scroll
const bannerStripRef = ref(null);
const activeBanner = ref(0);
let bannerTimer = null;
const BANNER_COUNT = 3;

const scrollToBanner = (index) => {
  activeBanner.value = index;
  const el = bannerStripRef.value;
  if (!el) return;
  const cards = el.querySelectorAll('.gt-banner');
  const target = cards[index];
  if (target) {
    // Position relative to the scroll container's content (independent of offsetParent)
    const targetLeft = target.getBoundingClientRect().left - el.getBoundingClientRect().left + el.scrollLeft;
    el.scrollTo({ left: targetLeft - 16, behavior: 'smooth' });
  }
};

const startBannerAuto = () => {
  if (bannerTimer) clearInterval(bannerTimer);
  bannerTimer = setInterval(() => {
    const next = (activeBanner.value + 1) % BANNER_COUNT;
    scrollToBanner(next);
  }, 3500);
};

const pauseBannerAuto = () => {
  if (bannerTimer) {
    clearInterval(bannerTimer);
    bannerTimer = null;
  }
};

const resumeBannerAuto = () => {
  startBannerAuto();
};

const onBannerScroll = () => {
  const el = bannerStripRef.value;
  if (!el) return;
  const cards = el.querySelectorAll('.gt-banner');
  if (!cards.length) return;
  const cardWidth = cards[0].offsetWidth + 12;
  if (cardWidth > 0) {
    const idx = Math.round(el.scrollLeft / cardWidth);
    activeBanner.value = Math.max(0, Math.min(BANNER_COUNT - 1, idx));
  }
};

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

  // Update current time every second for real-time clock
  clockInterval = setInterval(() => {
    currentTime.value = new Date();
  }, 1000);

  // Start promo banner auto-scroll every 3.5s
  startBannerAuto();
});

onUnmounted(() => {
  if (wsReconnectTimer) clearTimeout(wsReconnectTimer);
  if (clockInterval) clearInterval(clockInterval);
  if (bannerTimer) clearInterval(bannerTimer);
  if (marketWs) {
    marketWs.onclose = null;
    try { marketWs.close(); } catch (_) {}
    marketWs = null;
  }
});
</script>

<style scoped>
.modern-dashboard {
  min-height: 100vh;
  background: #f4f7fc !important;
  color: #0f172a !important;
  padding: 0 0 92px !important;
  font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
  box-sizing: border-box;
}

.gt-mobile-app {
  max-width: 520px;
  margin: 0 auto;
  min-height: 100vh;
  background: #f4f7fc;
}

.gt-app-header {
  background: linear-gradient(135deg, #1d4ed8 0%, #2563eb 55%, #3b82f6 100%);
  color: #ffffff;
  padding: 18px 16px 16px;
  border-radius: 0 0 24px 24px;
  box-shadow: 0 10px 26px rgba(37, 99, 235, 0.25);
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
  min-width: 124px;
  background: rgba(255, 255, 255, 0.96);
  border-radius: 14px;
  padding: 10px 12px;
  display: flex;
  flex-direction: column;
  gap: 2px;
  box-shadow: 0 4px 12px rgba(15, 23, 42, 0.1);
}
.gt-idx-name {
  font-size: 11px;
  font-weight: 700;
  color: #64748b;
  text-transform: uppercase;
}
.gt-idx-ltp {
  font-size: 15px;
  font-weight: 800;
  color: #0f172a;
}
.gt-idx-chg {
  font-size: 11.5px;
  font-weight: 700;
}
.gt-index-pill.is-up .gt-idx-chg { color: #059669; }
.gt-index-pill.is-down .gt-idx-chg { color: #dc2626; }

.gt-banners-strip {
  display: flex;
  gap: 12px;
  overflow-x: auto;
  padding: 14px 16px 2px;
  scroll-padding: 0 16px;
  scroll-snap-type: x mandatory;
  scrollbar-width: none;
}
.gt-banners-strip::-webkit-scrollbar { display: none; }

.gt-banner {
  flex: 0 0 100%;
  min-width: 100%;
  box-sizing: border-box;
  scroll-snap-align: start;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  padding: 16px 18px;
  min-height: 118px;
  border-radius: 18px;
  text-decoration: none !important;
  color: #ffffff !important;
  position: relative;
  overflow: hidden;
  box-shadow: 0 8px 20px rgba(37, 99, 235, 0.16);
}
.gt-banner.is-blue {
  background: linear-gradient(135deg, #1d4ed8 0%, #2563eb 55%, #0ea5e9 100%);
}
.gt-banner.is-indigo {
  background: linear-gradient(135deg, #3730a3 0%, #4f46e5 55%, #6366f1 100%);
}
.gt-banner.is-emerald {
  background: linear-gradient(135deg, #047857 0%, #059669 55%, #10b981 100%);
}

.gt-banner-body {
  display: flex;
  flex-direction: column;
  gap: 3px;
  min-width: 0;
}
.gt-banner-tag {
  display: inline-block;
  width: fit-content;
  font-size: 9.5px;
  font-weight: 800;
  letter-spacing: 0.6px;
  padding: 2px 7px;
  border-radius: 999px;
  background: rgba(255, 255, 255, 0.2);
  color: #ffffff;
}
.gt-banner-title {
  margin: 2px 0 0;
  font-size: 15.5px;
  font-weight: 800;
  color: #ffffff !important;
  -webkit-text-fill-color: #ffffff !important;
}
.gt-banner-desc {
  margin: 0;
  font-size: 11.5px;
  line-height: 1.35;
  color: rgba(255, 255, 255, 0.9) !important;
}
.gt-banner-cta {
  margin-top: 6px;
  display: inline-flex;
  align-items: center;
  gap: 5px;
  font-size: 11.5px;
  font-weight: 800;
  color: #ffffff;
}
.gt-banner-ico {
  width: 48px;
  height: 48px;
  border-radius: 14px;
  background: rgba(255, 255, 255, 0.18);
  border: 1px solid rgba(255, 255, 255, 0.28);
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 20px;
  color: #ffffff;
  flex-shrink: 0;
}

.gt-banner-dots {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 6px;
  padding-top: 8px;
}
.gt-banner-dot {
  width: 7px;
  height: 7px;
  border-radius: 999px;
  border: none;
  padding: 0;
  background: #cbd5e1;
  cursor: pointer;
  transition: width 0.25s ease, background 0.25s ease;
}
.gt-banner-dot.active {
  width: 22px;
  background: #2563eb;
}

.gt-search-wrap {
  padding: 14px 16px 10px;
}

.gt-search-box {
  display: flex;
  align-items: center;
  gap: 10px;
  background: #ffffff;
  border: 1px solid #dbeafe;
  border-radius: 14px;
  padding: 0 14px;
  height: 44px;
  box-shadow: 0 2px 10px rgba(37, 99, 235, 0.06);
}
.gt-search-box i {
  color: #64748b;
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

.gt-filter-chips {
  display: flex;
  gap: 8px;
  margin-top: 12px;
}
.gt-chip {
  flex: 1;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 6px;
  padding: 8px 10px;
  border-radius: 12px;
  border: 1px solid #e2e8f0;
  background: #ffffff;
  color: #475569;
  font-size: 12.5px;
  font-weight: 700;
  cursor: pointer;
  transition: all 0.18s ease;
}
.gt-chip span {
  font-size: 11px;
  padding: 1px 6px;
  border-radius: 999px;
  background: #f1f5f9;
  color: #475569;
}
.gt-chip.active {
  background: linear-gradient(135deg, #2563eb 0%, #3b82f6 100%);
  color: #ffffff;
  border-color: #2563eb;
  box-shadow: 0 6px 14px rgba(37, 99, 235, 0.24);
}
.gt-chip.active span {
  background: rgba(255, 255, 255, 0.22);
  color: #ffffff;
}
.gt-chip.is-green.active {
  background: linear-gradient(135deg, #10b981 0%, #059669 100%);
  border-color: #059669;
  box-shadow: 0 6px 14px rgba(16, 185, 129, 0.24);
}
.gt-chip.is-red.active {
  background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
  border-color: #dc2626;
  box-shadow: 0 6px 14px rgba(239, 68, 68, 0.24);
}

.gt-watchlist-card {
  margin: 4px 16px 0;
  background: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 18px;
  overflow: hidden;
  box-shadow: 0 4px 16px rgba(15, 23, 42, 0.04);
}

.gt-stock-list {
  display: flex;
  flex-direction: column;
}

.gt-stock-row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 13px 14px;
  border-bottom: 1px solid #f1f5f9;
  transition: background 0.15s ease;
}
.gt-stock-row:last-child { border-bottom: none; }
.gt-stock-row:active { background: #eff6ff; }

.gt-stock-left {
  display: flex;
  align-items: center;
  gap: 11px;
  min-width: 0;
}

.gt-stock-avatar {
  width: 38px;
  height: 38px;
  border-radius: 12px;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 12.5px;
  font-weight: 800;
  flex-shrink: 0;
}
.gt-stock-avatar.is-up {
  background: #ecfdf5;
  color: #059669;
  border: 1px solid #a7f3d0;
}
.gt-stock-avatar.is-down {
  background: #fef2f2;
  color: #dc2626;
  border: 1px solid #fecaca;
}

.gt-stock-meta {
  display: flex;
  flex-direction: column;
  min-width: 0;
}
.gt-stock-sym {
  font-size: 14px;
  font-weight: 800;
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
  font-weight: 800;
  color: #0f172a;
}
.gt-stock-chg {
  font-size: 11.5px;
  font-weight: 700;
  padding: 2px 8px;
  border-radius: 6px;
}
.gt-stock-chg.is-up {
  background: #dcfce7;
  color: #15803d;
}
.gt-stock-chg.is-down {
  background: #fee2e2;
  color: #b91c1c;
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

@keyframes gtShimmer {
  0% { transform: translateX(-120%) skewX(-20deg); }
  100% { transform: translateX(220%) skewX(-20deg); }
}

@keyframes gtFloat {
  0%, 100% { transform: translateY(0); }
  50% { transform: translateY(-4px); }
}

.gt-app-header {
  animation: gtSlideUp 0.35s ease-out both;
}

.gt-live-pill.is-live .gt-live-dot {
  animation: gtLivePulse 1.8s ease-in-out infinite;
}

.gt-index-pill {
  transition: transform 0.2s ease, box-shadow 0.2s ease;
}
.gt-index-pill:active,
.gt-index-pill:hover {
  transform: translateY(-2px);
  box-shadow: 0 8px 18px rgba(15, 23, 42, 0.16);
}

.gt-banner::after {
  content: "";
  position: absolute;
  top: 0;
  left: 0;
  width: 45%;
  height: 100%;
  background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.22), transparent);
  animation: gtShimmer 3.8s ease-in-out infinite;
  pointer-events: none;
}
.gt-banner {
  animation: gtSlideUp 0.45s ease-out both;
  transition: transform 0.2s ease, box-shadow 0.2s ease;
}
.gt-banner:hover {
  transform: translateY(-2px);
  box-shadow: 0 12px 26px rgba(37, 99, 235, 0.24);
}
.gt-banner:active {
  transform: scale(0.98);
}
.gt-banner-ico {
  animation: gtFloat 3.2s ease-in-out infinite;
}

.gt-search-box {
  transition: border-color 0.2s ease, box-shadow 0.2s ease;
}
.gt-search-box:focus-within {
  border-color: #2563eb;
  box-shadow: 0 0 0 4px rgba(37, 99, 235, 0.14);
}

.gt-chip:active {
  transform: scale(0.96);
}

.gt-watchlist-card {
  animation: gtSlideUp 0.55s ease-out both;
}

.gt-stock-row {
  transition: background 0.18s ease, transform 0.15s ease;
}
.gt-stock-row:hover {
  background: #f8fbff;
}
.gt-stock-row:active {
  background: #eff6ff;
  transform: scale(0.992);
}

@media (prefers-reduced-motion: reduce) {
  .gt-app-header,
  .gt-banner,
  .gt-banner::after,
  .gt-banner-ico,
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