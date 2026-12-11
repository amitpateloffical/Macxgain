<template>
  <div class="mg-sm-page">
    <!-- Header -->
    <div class="mg-sm-head">
      <div class="mg-sm-head-left">
        <button type="button" class="mg-back-btn" @click="navigateTo('/admin/dashboard')" title="Back to Dashboard">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="m15 18-6-6 6-6"/></svg>
        </button>
        <div>
          <div class="mg-eyebrow">ADMIN • LIVE MARKET FEED</div>
          <h1 class="mg-title">Stock Market</h1>
          <p class="mg-subtitle">
            {{ dataSourceMessage || (marketStatus === 'OPEN' ? 'Live market feed powered by TrueData' : 'Last available market snapshot (Market Closed)') }}
          </p>
        </div>
      </div>

      <div class="mg-sm-head-right">
        <div class="mg-status-chip" :class="marketStatus === 'OPEN' ? 'is-live' : 'is-closed'">
          <span class="mg-pulse-dot"></span>
          <span>{{ marketStatusText }}</span>
        </div>

        <button
          type="button"
          @click="triggerDataFetch"
          :disabled="loading"
          class="mg-btn-primary"
          :title="isMarketLive ? 'Fetch fresh live data' : 'Market closed - Historical data cached'"
        >
          <span>{{ loading ? 'Fetching...' : (isMarketLive ? 'Fetch Live Data' : 'Historical Data') }}</span>
        </button>

        <button
          type="button"
          @click="refreshData"
          :disabled="loading"
          class="mg-btn-ghost"
          title="Refresh current data"
        >
          <svg :class="{ 'is-spinning': isRefreshing }" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M21 12a9 9 0 1 1-9-9c2.52 0 4.93 1 6.74 2.74L21 8"/><path d="M21 3v5h-5"/></svg>
          <span>{{ isRefreshing ? 'Refreshing...' : 'Refresh' }}</span>
        </button>
      </div>
    </div>

    <!-- Session & Connection Strip -->
    <div class="mg-meta-strip">
      <div class="mg-meta-item">
        <span class="mg-conn-dot" :class="isConnected ? 'is-online' : 'is-offline'"></span>
        <span>{{ connectionStatusText }}</span>
        <button v-if="!isConnected" type="button" class="mg-mini-btn" @click="reconnect" :disabled="reconnecting">
          {{ reconnecting ? 'Reconnecting...' : 'Reconnect' }}
        </button>
      </div>
      <div class="mg-meta-sep"></div>
      <div class="mg-meta-item" v-if="marketInfo.trading_hours">
        <span class="mg-meta-lbl">Hours:</span>
        <strong class="mg-mono">{{ marketInfo.trading_hours }}</strong>
      </div>
      <div class="mg-meta-item" v-if="marketInfo.trading_days">
        <span class="mg-meta-lbl">Days:</span>
        <strong>{{ marketInfo.trading_days }}</strong>
      </div>
      <div class="mg-meta-item" v-if="marketInfo.next_session && marketStatus === 'CLOSED'">
        <span class="mg-meta-lbl">Next:</span>
        <strong class="mg-amber">{{ marketInfo.next_session }}</strong>
      </div>
      <div class="mg-meta-item mg-ml-auto">
        <span class="mg-meta-lbl" v-if="marketStatus !== 'OPEN'">Closing price • 3:30 PM &nbsp;|&nbsp;</span>
        <span class="mg-meta-lbl">Last updated:</span>
        <strong class="mg-mono">{{ lastUpdated || '—' }}</strong>
      </div>
    </div>

    <!-- Market Indices -->
    <div v-if="marketIndices.length > 0" class="mg-section">
      <div class="mg-section-title">
        Market Indices
        <span v-if="marketStatus !== 'OPEN'" style="margin-left:8px;font-size:12px;font-weight:600;color:#64748b;">(Closing price • 3:30 PM)</span>
      </div>
      <div class="mg-indices-grid">
        <div
          v-for="index in marketIndices"
          :key="index.symbol"
          class="mg-index-card"
          :class="{ 'is-up': index.change > 0, 'is-down': index.change < 0 }"
        >
          <div class="mg-idx-name">{{ index.symbol }}</div>
          <div class="mg-idx-price mg-mono">₹{{ formatNumber(index.last) }}</div>
          <div class="mg-idx-change mg-mono" :class="{ 'is-up': index.change > 0, 'is-down': index.change < 0 }">
            <span>{{ index.change > 0 ? '+' : '' }}{{ formatNumber(index.change) }}</span>
            <span>({{ index.change_percent > 0 ? '+' : '' }}{{ index.change_percent?.toFixed(2) }}%)</span>
          </div>
        </div>
      </div>
    </div>

    <!-- Live Stocks Panel -->
    <div class="mg-panel">
      <div class="mg-panel-head">
        <div class="mg-panel-title-wrap">
          <h2>Live Stock Prices</h2>
          <span class="mg-count-pill">{{ filteredStocks.length }} stocks</span>
        </div>

        <div class="mg-toolbar">
          <div class="mg-search-wrap">
            <svg class="mg-search-ic" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
            <input
              v-model="searchQuery"
              type="text"
              placeholder="Search or add symbol (e.g. RELIANCE)..."
              class="mg-search-input"
              @keyup.enter="searchAndAddStock"
            />
            <button
              type="button"
              class="mg-add-sym-btn"
              @click="searchAndAddStock"
              :disabled="loading || !searchQuery.trim()"
              title="Search and add stock"
            >
              +
            </button>
          </div>

          <select v-model="sortBy" class="mg-select">
            <option value="symbol">Sort: Symbol</option>
            <option value="last">Sort: Price</option>
            <option value="change_percent">Sort: Change %</option>
            <option value="volume">Sort: Volume</option>
          </select>

          <button type="button" class="mg-btn-ghost is-sm" @click="refreshStockData" :disabled="loading">
            Refresh
          </button>
        </div>
      </div>

      <!-- Stocks Grid -->
      <div v-if="filteredStocks.length > 0" class="mg-stocks-grid">
        <div
          v-for="stock in filteredStocks"
          :key="stock.symbol"
          class="mg-stock-card"
          :class="{
            'is-up': stock.change > 0,
            'is-down': stock.change < 0,
            'is-clickable': hasOptions(stock.symbol)
          }"
          @click="showOptionsModal(stock.symbol, stock)"
        >
          <div class="mg-sc-top">
            <div>
              <div class="mg-sc-symbol">{{ stock.symbol }}</div>
              <div class="mg-sc-vol mg-mono">Vol: {{ formatNumber(stock.volume) }}</div>
            </div>
            <div class="mg-sc-price-col">
              <div class="mg-sc-price mg-mono">₹{{ formatNumber(stock.last) }}</div>
              <div class="mg-sc-chg mg-mono" :class="{ 'is-up': stock.change > 0, 'is-down': stock.change < 0 }">
                {{ stock.change > 0 ? '+' : '' }}{{ formatNumber(stock.change) }}
                ({{ stock.change_percent > 0 ? '+' : '' }}{{ stock.change_percent?.toFixed(2) }}%)
              </div>
            </div>
          </div>

          <div class="mg-sc-ohlc mg-mono">
            <div><span>O</span><strong>₹{{ formatNumber(stock.open) }}</strong></div>
            <div><span>H</span><strong>₹{{ formatNumber(stock.high) }}</strong></div>
            <div><span>L</span><strong>₹{{ formatNumber(stock.low) }}</strong></div>
          </div>
        </div>
      </div>

      <!-- Empty State -->
      <div v-else class="mg-empty-state">
        <div class="mg-empty-icon">
          <svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><polyline points="22 7 13.5 15.5 8.5 10.5 2 17"/><polyline points="16 7 22 7 22 13"/></svg>
        </div>
        <h3>No Market Data Available</h3>
        <p>
          Market is currently closed. Real-time data is available during trading hours:
          <strong>9:00 AM – 3:45 PM IST (Mon–Fri)</strong>
        </p>
        <button type="button" @click="loadMarketData" class="mg-btn-primary">
          Try Again
        </button>
      </div>
    </div>
  </div>

  <!-- Toast Notifications -->
  <div class="mg-toast-stack">
    <div
      v-for="toast in toasts"
      :key="toast.id"
      :class="['mg-toast', toast.type]"
      @click="removeToast(toast.id)"
    >
      <div>
        <div class="mg-toast-title">{{ toast.title }}</div>
        <div class="mg-toast-msg">{{ toast.message }}</div>
      </div>
      <button type="button" class="mg-toast-x" @click.stop="removeToast(toast.id)">&times;</button>
    </div>
  </div>

  <!-- Options Chain & Chart Modal (Broker-Style Light UI) -->
  <div v-if="showOptions" class="mg-modal-overlay" style="z-index: 99999;" @click.self="closeOptionsModal">
    <div class="mg-modal-card">
      <div class="mg-modal-head">
        <div>
          <span class="mg-modal-eyebrow">NSE MARKET</span>
          <div class="mg-modal-title-row">
            <h3>{{ selectedStock?.symbol }}</h3>
            <strong v-if="selectedStock?.ltp" class="mg-mono" style="font-size:16px;color:#0f172a;">₹{{ Number(selectedStock.ltp).toFixed(2) }}</strong>
            <span v-if="dataSource" class="mg-source-pill">{{ dataSource }}</span>
          </div>
        </div>

        <div class="mg-modal-controls">
          <div class="mg-sm-tabs">
            <button type="button" class="mg-sm-tab" :class="{ active: optionsModalTab === 'chain' }" @click="optionsModalTab = 'chain'">
              <i class="fas fa-layer-group"></i> Option Chain
            </button>
            <button type="button" class="mg-sm-tab" :class="{ active: optionsModalTab === 'chart' }" @click="optionsModalTab = 'chart'">
              <i class="fas fa-chart-line"></i> Chart
            </button>
          </div>

          <select
            v-if="optionsModalTab === 'chain' && availableExpiries.length > 1"
            v-model="selectedExpiry"
            @change="loadOptionsWithNewExpiry"
            class="mg-select is-sm"
          >
            <option v-for="expiry in availableExpiries" :key="expiry.value" :value="expiry.value">
              {{ expiry.label }}
            </option>
          </select>

          <input
            v-if="optionsModalTab === 'chain'"
            v-model="optionsSearchQuery"
            type="text"
            placeholder="Search strike..."
            class="mg-strike-search"
            @input="filterOptions"
          />

          <button type="button" @click="closeOptionsModal" class="mg-modal-close">&times;</button>
        </div>
      </div>

      <div class="mg-modal-body">
        <div v-if="optionsModalTab === 'chart'" style="padding: 16px;">
          <CandlestickChart v-if="selectedStock?.symbol" :symbol="selectedStock.symbol" />
        </div>

        <template v-else>
        <div v-if="loadingOptions" class="mg-opt-loading">
          <div class="mg-spinner"></div>
          <p>Loading options chain...</p>
        </div>

        <div v-else class="mg-chain-wrap">
          <div class="mg-chain-head">
            <div class="mg-ch-call">CALL (Chng% / LTP)</div>
            <div class="mg-ch-strike">STRIKE</div>
            <div class="mg-ch-put">PUT (LTP / Chng%)</div>
          </div>

          <div class="mg-chain-body">
            <div v-for="strike in filteredStrikes" :key="strike" class="mg-chain-row">
              <!-- Call -->
              <div class="mg-ch-cell is-call">
                <div class="mg-ch-nums mg-mono">
                  <span class="mg-ch-chg" :class="getChangeClass(getCallChange(strike))">{{ getCallChange(strike) }}</span>
                  <strong class="mg-ch-ltp">₹{{ getCallLTP(strike) }}</strong>
                </div>
                <div class="mg-ch-btns" v-if="getCallOption(strike)">
                  <button type="button" class="mg-ord-btn is-buy" @click="openTradeModal(selectedStock, 'CALL', 'BUY', getCallOption(strike))" title="Buy Call">B</button>
                  <button type="button" class="mg-ord-btn is-sell" @click="openTradeModal(selectedStock, 'CALL', 'SELL', getCallOption(strike))" title="Sell Call">S</button>
                </div>
              </div>

              <!-- Strike -->
              <div class="mg-ch-cell is-strike mg-mono">{{ strike }}</div>

              <!-- Put -->
              <div class="mg-ch-cell is-put">
                <div class="mg-ch-btns" v-if="getPutOption(strike)">
                  <button type="button" class="mg-ord-btn is-buy" @click="openTradeModal(selectedStock, 'PUT', 'BUY', getPutOption(strike))" title="Buy Put">B</button>
                  <button type="button" class="mg-ord-btn is-sell" @click="openTradeModal(selectedStock, 'PUT', 'SELL', getPutOption(strike))" title="Sell Put">S</button>
                </div>
                <div class="mg-ch-nums mg-mono">
                  <strong class="mg-ch-ltp">₹{{ getPutLTP(strike) }}</strong>
                  <span class="mg-ch-chg" :class="getChangeClass(getPutChange(strike))">{{ getPutChange(strike) }}</span>
                </div>
              </div>
            </div>
          </div>
        </div>
        </template>
      </div>
    </div>
  </div>
</template>

<script>
import axios from 'axios';
import CandlestickChart from '@/components/CandlestickChart.vue';

export default {
  name: 'TrueDataStockMarket',
  components: {
    CandlestickChart,
  },
  data() {
    return {
      optionsModalTab: 'chain',
      loading: false,
      reconnecting: false,
      isRefreshing: false,
      marketStatus: 'CLOSED',
      isMarketLive: false,
      dataType: 'UNKNOWN',
      dataSourceMessage: '',
      marketInfo: {
        trading_hours: '9:00 AM - 3:45 PM IST',
        trading_days: 'Monday to Friday',
        next_session: ''
      },
      lastUpdated: '',
      liveStocks: [],
      marketIndices: [],

      connectionStatus: {
        is_connected: false,
        reconnect_attempts: 0,
        subscribed_symbols_count: 0,
        cached_data_count: 0
      },
      searchQuery: '',
      sortBy: 'symbol',
      toasts: [],
      toastId: 0,
      // Options Modal Data
      showOptions: false,
      selectedStock: null,
      callOptions: [],
      putOptions: [],
      optionsSearchQuery: '',
      filteredCallOptions: [],
      filteredPutOptions: [],
      filteredStrikes: [],
      loadingOptions: false,
      dataSource: null,
      availableExpiries: [],
      selectedExpiry: null,
      loadingExpiries: false,
      validOptionSymbols: [], // List of symbols that have options trading
      loadingValidSymbols: false
    };
  },
  computed: {
    marketStatusClass() {
      return this.marketStatus === 'OPEN' ? 'open' : 'closed';
    },
    
    // Check if a symbol has options trading available
    hasOptions() {
      return (symbol) => {
        if (!symbol) return false;
        
        // Map symbol names to TrueData format for checking
        const symbolMap = {
          'NIFTY 50': 'NIFTY',
          'NIFTY': 'NIFTY',
          'NIFTY BANK': 'BANKNIFTY',
          'BANKNIFTY': 'BANKNIFTY',
          'BANK NIFTY': 'BANKNIFTY'
        };
        
        const mappedSymbol = symbolMap[symbol] || symbol;
        return this.validOptionSymbols.includes(symbol) || this.validOptionSymbols.includes(mappedSymbol);
      };
    },
    marketStatusText() {
      return this.marketStatus === 'OPEN' ? 'Market Open' : 'Market Closed';
    },
    connectionStatusClass() {
      // Always show connected class if API is working
      return 'connected';
    },
    connectionStatusText() {
      if (this.marketStatus === 'OPEN') {
        return this.connectionStatus.cached_data_count > 0 ? 
          `🔥 Live Data (${this.connectionStatus.cached_data_count} symbols)` : 
          'Connected (Fetching Live Data...)';
      } else {
        return this.connectionStatus.cached_data_count > 0 ? 
          `📊 Historical Data (${this.connectionStatus.cached_data_count} symbols)` : 
          'Connected (API Ready)';
      }
    },
    isConnected() {
      // Always show connected if we have data, regardless of market status
      // Also show connected if market is open (even without data)
      return this.connectionStatus.is_connected || this.marketStatus === 'OPEN';
    },
    subscribedSymbolsCount() {
      return this.connectionStatus.subscribed_symbols_count;
    },
    cachedDataCount() {
      return this.connectionStatus.cached_data_count;
    },
    reconnectAttempts() {
      return this.connectionStatus.reconnect_attempts;
    },
    filteredStocks() {
      let stocks = [...this.liveStocks];
      
      // Filter by search query
      if (this.searchQuery) {
        stocks = stocks.filter(stock => 
          stock.symbol.toLowerCase().includes(this.searchQuery.toLowerCase())
        );
      }
      
      // Sort stocks
      stocks.sort((a, b) => {
        switch (this.sortBy) {
          case 'symbol':
            return a.symbol.localeCompare(b.symbol);
          case 'last':
            return b.last - a.last;
          case 'change_percent':
            return b.change_percent - a.change_percent;
          case 'volume':
            return b.volume - a.volume;
          default:
            return 0;
        }
      });
      
      return stocks;
    }
  },
  mounted() {
    // Initialize with closed status
    this.marketStatus = 'CLOSED';
    // Connect to live WebSocket feed (no HTTP polling!)
    this.connectMarketWebSocket();
    // Fetch valid option symbols
    this.fetchValidOptionSymbols();
    
    // Add ESC key listener for options modal
    document.addEventListener('keydown', this.handleKeyPress);
  },
  beforeUnmount() {
    this.stopAutoRefresh();
    this.disconnectMarketWebSocket();
    // Remove ESC key listener
    document.removeEventListener('keydown', this.handleKeyPress);
  },
  methods: {
    connectMarketWebSocket() {
      this.disconnectMarketWebSocket();
      const wsUrl = window.location.protocol === 'https:'
        ? `wss://${window.location.host}/ws`
        : `ws://${window.location.hostname}:6001`;
      this.loading = this.liveStocks.length === 0;

      try {
        const ws = new WebSocket(wsUrl);
        this.marketWs = ws;

        ws.onopen = () => {
          this.connectionStatus.is_connected = true;
          this.reconnecting = false;
          this.loading = false;
          this.isRefreshing = false;
          // Request a fresh snapshot from Laravel so market_status is never stale
          try {
            ws.send(JSON.stringify({ type: 'refresh' }));
          } catch (e) {
            // ignore
          }
        };

        ws.onmessage = (event) => {
          try {
            const payload = JSON.parse(event.data);
            if ((payload.type === 'market_snapshot' || payload.type === 'market_update') && payload.data) {
              this.applyMarketPayload(payload);
            }
          } catch (err) {
            console.error('[WS] Failed to parse message:', err);
          }
        };

        ws.onclose = () => {
          this.connectionStatus.is_connected = false;
          // Auto-reconnect after 3 seconds
          this.wsReconnectTimer = setTimeout(() => {
            this.connectMarketWebSocket();
          }, 3000);
        };

        ws.onerror = () => {
          this.connectionStatus.is_connected = false;
        };
      } catch (err) {
        console.error('[WS] Connection error:', err);
        this.loadMarketData();
      }
    },

    disconnectMarketWebSocket() {
      if (this.wsReconnectTimer) {
        clearTimeout(this.wsReconnectTimer);
        this.wsReconnectTimer = null;
      }
      if (this.marketWs) {
        this.marketWs.onclose = null;
        this.marketWs.close();
        this.marketWs = null;
      }
    },

    applyMarketPayload(payload) {
      const liveData = payload.data || {};
      if (!Object.keys(liveData).length) return;

      const firstItem = Object.values(liveData)[0];
      if (payload.market_status?.status) {
        this.marketStatus = payload.market_status.status;
      } else if (firstItem?.market_status) {
        this.marketStatus = firstItem.market_status;
      }
      if (typeof payload.is_market_live === 'boolean') {
        this.isMarketLive = payload.is_market_live;
      } else if (typeof firstItem?.is_live === 'boolean') {
        this.isMarketLive = firstItem.is_live;
      }
      if (payload.data_type) {
        this.dataType = payload.data_type;
      }
      if (payload.data_source) {
        this.dataSourceMessage = payload.data_source;
      }

      this.marketInfo = {
        trading_hours: '9:00 AM - 3:45 PM IST',
        trading_days: 'Monday to Friday',
        next_session: payload.market_status?.next_open || ''
      };

      this.liveStocks = this.formatStockData(liveData);
      this.connectionStatus.cached_data_count = Object.keys(liveData).length;
      this.connectionStatus.is_connected = true;

      this.marketIndices = this.extractIndices(liveData);

      this.lastUpdated = payload.last_update
        ? new Date(payload.last_update).toLocaleTimeString('en-IN')
        : new Date().toLocaleTimeString('en-IN');
      this.loading = false;
      this.isRefreshing = false;
    },
    extractIndices(liveData) {
      const mainIndices = [
        'NIFTY 50',
        'NIFTY BANK',
        'SENSEX',
        'INDIA VIX',
        'NIFTY FINANCIAL SERVICES',
        'NIFTY NEXT 50',
        'NIFTY MIDCAP 100',
        'NIFTY IT'
      ];

      return mainIndices
        .filter(symbol => liveData[symbol])
        .map(symbol => {
          const index = liveData[symbol];
          return {
            symbol: index.symbol || symbol,
            last: index.ltp || 0,
            change: index.change || 0,
            change_percent: index.change_percent || 0,
            volume: index.volume || 0,
            high: index.high || 0,
            low: index.low || 0,
            open: index.open || 0,
            prev_close: index.prev_close || 0,
            timestamp: index.timestamp || new Date().toISOString()
          };
        });
    },
    async loadMarketData(silent = false) {
      // Silent = background auto-refresh: no spinner, no toast every 5 seconds
      if (!silent) {
        this.loading = true;
        this.isRefreshing = true;
      }
      
      try {
        const token = localStorage.getItem('access_token');
        console.log('Token:', token ? 'Present' : 'Missing');
        
        // First try to get live data from Python script
        console.log('🔄 Loading live data from Python script...');
        
                 const liveResponse = await axios.get('/api/truedata/live-data', {
           headers: {
             'Accept': 'application/json'
           },
           params: { _t: Date.now() } // Cache busting parameter
         });

         console.log('✅ Live Data API Response:', liveResponse.data);
         console.log('📈 Response status:', liveResponse.status);
         console.log('🔢 Data keys count:', Object.keys(liveResponse.data.data || {}).length);

                 // Handle both success and failure cases
         if (liveResponse.data.success && liveResponse.data.data && Object.keys(liveResponse.data.data).length > 0) {
           // Live data available
           const liveData = liveResponse.data.data;
           console.log('🎯 Live data received:', Object.keys(liveData).length, 'symbols');
           console.log('Processing Live Data:', liveData);
           console.log('Data count:', liveResponse.data.data_count);
           console.log('Last update:', liveResponse.data.last_update);
           
           // Set market status and data type from API response
           this.marketStatus = liveResponse.data.market_status?.status || 'CLOSED';
           this.isMarketLive = liveResponse.data.is_market_live || false;
           this.dataType = liveResponse.data.data_type || 'UNKNOWN';
           this.dataSourceMessage = liveResponse.data.data_source || '';
           
           this.marketInfo = {
             trading_hours: '9:00 AM - 3:45 PM IST',
             trading_days: 'Monday to Friday',
             next_session: ''
           };
           
           this.liveStocks = this.formatStockData(liveData);
           this.connectionStatus.cached_data_count = Object.keys(liveData).length;
           this.connectionStatus.is_connected = true;
           console.log('Live stocks processed:', this.liveStocks);
           
           // Extract all available indices in priority order
           this.marketIndices = this.extractIndices(liveData);
           console.log('Market indices processed:', this.marketIndices);
           
           this.lastUpdated = liveResponse.data.last_update || new Date().toLocaleTimeString();
           if (!silent) {
             this.showSuccess(`Live market data loaded! ${Object.keys(liveData).length} symbols updated`);
           }
           
         } else {
           // No live data available (market closed or API issue)
           console.log('No live data available, trying dashboard fallback for historical data...');
           
           // Update market status from response
           if (liveResponse.data.market_status) {
             this.marketStatus = liveResponse.data.market_status.status || 'CLOSED';
             this.marketInfo = {
               trading_hours: liveResponse.data.market_status.trading_hours || '9:00 AM - 3:45 PM IST',
               trading_days: 'Monday to Friday',
               next_session: liveResponse.data.market_status.next_open || 'Next session: Tomorrow 9:00 AM'
             };
           } else {
             // If no market status in response, assume market is closed
             this.marketStatus = 'CLOSED';
           }
           
           // Try to get historical data from dashboard
           await this.loadDashboardFallback();
           
           // If still no data, show message to user
           if (this.liveStocks.length === 0) {
             this.showWarning('Market data is being fetched. Please wait a moment and refresh the page.');
           }
         }

      } catch (error) {
        console.error('Error loading TrueData market data:', error);
        // Only set disconnected if there's an actual API error
        this.connectionStatus.is_connected = false;
        this.showError('Failed to load market data. Please try again.');
      } finally {
        this.loading = false;
        this.isRefreshing = false;
      }
    },

    async loadMarketStatus() {
      try {
        const token = localStorage.getItem('access_token');
        const response = await axios.get('/api/truedata/market-status', {
          headers: {
            'Authorization': `Bearer ${token}`,
            'Accept': 'application/json'
          }
        });

        if (response.data.success) {
          const statusData = response.data.data;
          this.marketStatus = statusData.market_status || 'CLOSED';
          this.marketInfo = {
            trading_hours: statusData.trading_hours || '9:00 AM - 3:45 PM IST',
            trading_days: statusData.trading_days || 'Monday to Friday',
            next_session: statusData.next_session || ''
          };
        }
      } catch (error) {
        console.error('Error loading market status:', error);
      }
    },

    async loadTopGainers() {
      try {
        const token = localStorage.getItem('access_token');
        const response = await axios.get('/api/truedata/top-gainers', {
          headers: {
            'Authorization': `Bearer ${token}`,
            'Accept': 'application/json'
          }
        });

        if (response.data.success) {
          this.topGainers = response.data.data || [];
        }
      } catch (error) {
        console.error('Error loading top gainers:', error);
      }
    },

    async loadTopLosers() {
      try {
        const token = localStorage.getItem('access_token');
        const response = await axios.get('/api/truedata/top-losers', {
          headers: {
            'Authorization': `Bearer ${token}`,
            'Accept': 'application/json'
          }
        });

        if (response.data.success) {
          this.topLosers = response.data.data || [];
        }
      } catch (error) {
        console.error('Error loading top losers:', error);
      }
    },

    formatStockData(data) {
      if (!data || typeof data !== 'object') return [];
      
      return Object.values(data).map(stock => ({
        symbol: stock.symbol || '',
        last: stock.ltp || stock.last || 0, // Use ltp first, then last
        open: stock.open || 0,
        high: stock.high || 0,
        low: stock.low || 0,
        prev_close: stock.prev_close || 0,
        change: stock.change || 0,
        change_percent: stock.change_percent || 0,
        volume: stock.volume || 0,
        bid: stock.bid || 0,
        ask: stock.ask || 0,
        last_time: stock.last_time || stock.timestamp || ''
      }));
    },

    updateStockData(newData) {
      const existingIndex = this.liveStocks.findIndex(stock => stock.symbol === newData.symbol);
      if (existingIndex !== -1) {
        this.liveStocks[existingIndex] = {
          ...this.liveStocks[existingIndex],
          ...newData,
          last_time: new Date().toISOString()
        };
      } else {
        this.liveStocks.push({
          symbol: newData.symbol,
          last: newData.last || 0,
          open: newData.open || 0,
          high: newData.high || 0,
          low: newData.low || 0,
          prev_close: newData.prev || 0,
          change: (newData.last || 0) - (newData.prev || 0),
          change_percent: newData.prev > 0 ? (((newData.last || 0) - (newData.prev || 0)) / newData.prev) * 100 : 0,
          volume: newData.volume || 0,
          bid: newData.bid || 0,
          ask: newData.ask || 0,
          last_time: new Date().toISOString()
        });
      }
    },

    async refreshStockData() {
      await this.loadMarketData();
    },

    async refreshGainers() {
      await this.loadTopGainers();
    },

    async refreshLosers() {
      await this.loadTopLosers();
    },

    async refreshStatus() {
      await this.loadMarketStatus();
    },

    async reconnect() {
      this.reconnecting = true;
      try {
        // Simply reload market data instead of testing connection
        await this.loadMarketData();
        this.showSuccess('Data refreshed successfully!');
      } catch (error) {
        console.error('Reconnection error:', error);
        this.connectionStatus.is_connected = false;
        this.showError('Failed to refresh data. Please try again.');
      } finally {
        this.reconnecting = false;
      }
    },

    startAutoRefresh() {
      this.autoRefreshInterval = setInterval(() => {
        this.loadMarketData(true);
      }, 5000); // 5 seconds for real-time updates
    },

    stopAutoRefresh() {
      if (this.autoRefreshInterval) {
        clearInterval(this.autoRefreshInterval);
      }
    },

    formatNumber(num) {
      if (num === null || num === undefined) return '0';
      return new Intl.NumberFormat('en-IN', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2
      }).format(num);
    },

    navigateTo(path) {
      this.$router.push(path);
    },

    showError(message) {
      this.addToast('error', 'Error', message, 'fas fa-exclamation-circle');
    },

    showSuccess(message) {
      this.addToast('success', 'Success', message, 'fas fa-check-circle');
    },

    showInfo(message) {
      this.addToast('info', 'Info', message, 'fas fa-info-circle');
    },

    showWarning(message) {
      this.addToast('warning', 'Warning', message, 'fas fa-exclamation-triangle');
    },

    addToast(type, title, message, icon) {
      const toast = {
        id: ++this.toastId,
        type,
        title,
        message,
        icon
      };
      
      this.toasts.push(toast);
      
      // Auto remove after 5 seconds
      setTimeout(() => {
        this.removeToast(toast.id);
      }, 5000);
    },

    removeToast(id) {
      const index = this.toasts.findIndex(toast => toast.id === id);
      if (index > -1) {
        this.toasts.splice(index, 1);
      }
    },

    async refreshData() {
      this.loading = true;
      try {
        await this.loadMarketData();
        this.showSuccess('Market data refreshed successfully!');
      } catch (error) {
        this.showError('Failed to refresh data. Please try again.');
      } finally {
        this.loading = false;
      }
    },

    async searchAndAddStock() {
      if (!this.searchQuery.trim()) {
        this.showWarning('Please enter a stock symbol to search');
        return;
      }

      try {
        this.loading = true;
        console.log('Searching for stock:', this.searchQuery);
        
        const token = localStorage.getItem('access_token');
        const response = await axios.post('/api/truedata/search-stock', {
          symbol: this.searchQuery.trim().toUpperCase()
        }, {
          headers: {
            'Authorization': `Bearer ${token}`,
            'Accept': 'application/json',
            'Content-Type': 'application/json'
          }
        });

        console.log('Search stock response:', response.data);

        if (response.data.success && response.data.data) {
          const stockData = response.data.data;
          
          // Check if stock already exists
          const existingStock = this.liveStocks.find(stock => 
            stock.symbol === stockData.symbol
          );

          if (existingStock) {
            this.showInfo(`Stock ${stockData.symbol} is already in the list`);
            this.searchQuery = '';
            return;
          }

          // Add new stock to the list
          const newStock = {
            symbol: stockData.symbol,
            price: stockData.ltp || stockData.last || 0,
            change: stockData.change || 0,
            change_percent: stockData.change_percent || 0,
            volume: stockData.volume || 0,
            high: stockData.high || 0,
            low: stockData.low || 0,
            open: stockData.open || 0,
            prev_close: stockData.prev_close || 0,
            timestamp: stockData.timestamp || new Date().toISOString()
          };

          this.liveStocks.unshift(newStock); // Add to beginning of list
          this.connectionStatus.cached_data_count = this.liveStocks.length;
          
          this.showSuccess(`Stock ${stockData.symbol} added successfully!`);
          this.searchQuery = '';
          
        } else {
          this.showError(response.data.message || 'Stock not found or data unavailable');
        }

      } catch (error) {
        console.error('Error searching for stock:', error);
        this.showError('Failed to search for stock. Please try again.');
      } finally {
        this.loading = false;
      }
    },

    async triggerDataFetch() {
      try {
        if (!this.isMarketLive) {
          this.showError('Market is closed. Historical data is already cached and will not refresh.');
          return;
        }
        
        const response = await axios.post('/api/truedata/trigger-fetch', {}, {
          headers: {
            'Accept': 'application/json'
          }
        });

        if (response.data.success) {
          console.log('Live data fetch triggered successfully');
          this.showSuccess('Live data fetch triggered successfully');
          // Wait a moment for the job to complete
          setTimeout(() => {
            this.loadMarketData();
          }, 3000);
        }
      } catch (error) {
        console.error('Error triggering data fetch:', error);
        this.showError('Failed to trigger data fetch');
      }
    },

         async loadDashboardFallback() {
       try {
         console.log('Loading dashboard fallback data...');
         const response = await axios.get('/api/truedata/dashboard', {
           headers: {
             'Accept': 'application/json'
           },
           params: { _t: Date.now() }
         });

         console.log('Dashboard fallback response:', response.data);

         if (response.data.success) {
           const data = response.data.data;
           
           // Process quotes data
           if (data.quotes && Object.keys(data.quotes).length > 0) {
             this.liveStocks = this.formatStockData(data.quotes);
             this.connectionStatus.cached_data_count = Object.keys(data.quotes).length;
             this.connectionStatus.is_connected = true;
             console.log('Dashboard stocks processed:', this.liveStocks.length);
           }
           
           // Process market indices - show only major indices
           if (data.indices && Object.keys(data.indices).length > 0) {
             const majorIndices = ['NIFTY 50', 'NIFTY BANK', 'SENSEX', 'FINNIFTY', 'NIFTY MIDCAP'];
             this.marketIndices = majorIndices
               .filter(symbol => data.indices[symbol]) // Only include if data exists
               .map(symbol => {
                 const index = data.indices[symbol];
                 return {
                   symbol: index.symbol,
                   last: index.ltp || index.last || 0,
                   change: index.change || 0,
                   change_percent: index.change_percent || 0,
                   volume: index.volume || 0,
                   high: index.high || 0,
                   low: index.low || 0,
                   open: index.open || 0,
                   prev_close: index.prev_close || 0,
                   timestamp: index.timestamp || new Date().toISOString()
                 };
               });
             console.log('Dashboard indices processed:', this.marketIndices.length);
           }
           
           this.lastUpdated = new Date().toLocaleTimeString();
           this.showInfo('Using historical data (Market closed)');
           
         } else {
           console.log('Dashboard fallback also failed, showing empty state');
           this.connectionStatus.is_connected = false;
           this.connectionStatus.cached_data_count = 0;
           this.showWarning('No market data available. Market is closed and no historical data found.');
         }
       } catch (error) {
         console.error('Dashboard fallback failed:', error);
         this.connectionStatus.is_connected = false;
         this.connectionStatus.cached_data_count = 0;
         this.showError('Failed to load market data from both live and historical sources.');
       }
     },

    // Market Status Methods
    async loadMarketStatus() {
      try {
        const response = await axios.get('/api/truedata/market-status', {
          headers: {
            'Accept': 'application/json'
          }
        });

        if (response.data.success) {
          this.marketStatus = response.data.data.status;
          this.marketInfo = {
            trading_hours: response.data.data.trading_hours || '9:00 AM - 3:45 PM IST',
            trading_days: 'Monday to Friday',
            next_session: response.data.data.next_open || response.data.data.next_change || ''
          };
        }
      } catch (error) {
        console.error('Error loading market status:', error);
        // Fallback to default values
        this.marketStatus = 'UNKNOWN';
        this.marketInfo = {
          trading_hours: '9:00 AM - 3:45 PM IST',
          trading_days: 'Monday to Friday',
          next_session: ''
        };
      }
    },

    getMarketStatusText() {
      switch (this.marketStatus) {
        case 'OPEN':
          return '🟢 Market LIVE';
        case 'PRE_OPEN':
          return '🟡 Pre-Market';
        case 'POST_CLOSE':
          return '🟡 Post-Market';
        case 'CLOSED':
          return '🔴 Market CLOSED';
        default:
          return '⚪ Status Unknown';
      }
    },

    getMarketStatusClass() {
      switch (this.marketStatus) {
        case 'OPEN':
          return 'live';
        case 'PRE_OPEN':
        case 'POST_CLOSE':
          return 'pre-open';
        case 'CLOSED':
          return 'closed';
        default:
          return 'unknown';
      }
    },

    showNoOptionsMessage(symbol) {
      this.showError(`${symbol} does not have options trading available. Only ${this.validOptionSymbols.length} symbols have options trading.`);
    },

    // Options Modal Methods
    async showOptionsModal(symbol, stock) {
      console.log('🎯 showOptionsModal called with:', symbol, stock);
      this.selectedStock = { symbol, ...stock };
      this.showOptions = true;
      this.loadingOptions = true;
      
      try {
        // Load options data for this symbol
        console.log('🔄 About to call loadOptionsData for:', symbol);
        await this.loadOptionsData(symbol);
        console.log('✅ loadOptionsData completed for:', symbol);
      } catch (error) {
        console.error('❌ Error in showOptionsModal:', error);
      } finally {
        this.loadingOptions = false;
      }
    },

    closeOptionsModal() {
      this.showOptions = false;
      this.selectedStock = null;
      this.callOptions = [];
      this.putOptions = [];
    },

    async loadOptionsData(symbol) {
      try {
        console.log(`🔄 Loading options data for ${symbol}`);
        this.loadingOptions = true;
        
        // Map symbol names to TrueData format
        const symbolMap = {
          'NIFTY 50': 'NIFTY',
          'NIFTY': 'NIFTY',
          'NIFTY BANK': 'BANKNIFTY',
          'BANKNIFTY': 'BANKNIFTY',
          'BANK NIFTY': 'BANKNIFTY'
        };
        
        const mappedSymbol = symbolMap[symbol] || symbol;
        console.log(`📊 Mapped symbol: ${symbol} → ${mappedSymbol}`);
        
        // Check if symbol has options trading
        if (symbol === 'SENSEX') {
          this.showError('SENSEX options are not actively traded. Please try NIFTY 50 or BANK NIFTY for options trading.');
          this.closeOptionsModal();
          return;
        }
        
        // First, fetch available expiry dates
        console.log('🔄 Fetching available expiry dates...');
        this.loadingExpiries = true;
        
        try {
          const expiryResponse = await axios.get(`/api/truedata/options/expiries/${encodeURIComponent(mappedSymbol)}`);
          console.log('📅 Expiry dates response:', expiryResponse.data);
          
          if (expiryResponse.data.success && expiryResponse.data.data.length > 0) {
            this.availableExpiries = expiryResponse.data.data;
            this.selectedExpiry = this.selectedExpiry || this.availableExpiries[0].value; // Use first expiry if none selected
            console.log(`✅ Found ${this.availableExpiries.length} expiry dates`);
          } else {
            console.log('⚠️ No expiry dates found, using fallback');
            this.availableExpiries = [];
            this.selectedExpiry = null;
          }
        } catch (expiryError) {
          console.error('❌ Error fetching expiry dates:', expiryError);
          this.availableExpiries = [];
          this.selectedExpiry = null;
        } finally {
          this.loadingExpiries = false;
        }
        
        // Build API URL with selected expiry (or let backend choose default)
        let apiUrl = `/api/truedata/options/chain/${encodeURIComponent(mappedSymbol)}`;
        if (this.selectedExpiry) {
          apiUrl += `?expiry=${this.selectedExpiry}`;
        }
        
        console.log(`🌐 API URL: ${apiUrl}`);
        
        // Call the market data options API
        const response = await axios.get(apiUrl);
        console.log('📡 Market Data API response:', response);
        console.log('📊 Response data:', response.data);
        console.log('✅ Response status:', response.status);
        
        if (response.data.success && response.data.data && response.data.data.length > 0) {
          console.log('🎯 Processing live market data...');
          console.log(`📈 Data source: ${response.data.data_source || 'Free API'}`);
          console.log(`📊 Total options: ${response.data.data.length}`);
          this.dataSource = response.data.data_source || 'Free API';
          this.processOptionsData(response.data.data);
        } else {
          console.log('⚠️ No options data available from market API');
          console.log('Response success:', response.data.success);
          console.log('Response data length:', response.data.data?.length || 0);
          this.showError(`No options data available for ${symbol}. This might be due to market hours or symbol not having active options.`);
          this.closeOptionsModal();
        }
      } catch (error) {
        console.error('❌ Error loading options data:', error);
        console.error('Error details:', error.response?.data || error.message);
        
        if (error.response?.status === 404) {
          this.showError(`Options data not found for ${symbol}. Please try NIFTY 50 or BANK NIFTY.`);
        } else if (error.response?.status === 500) {
          this.showError('Server error while fetching options data. Please try again later.');
        } else {
          this.showError('Failed to load options data. Please check your connection and try again.');
        }
        this.closeOptionsModal();
      } finally {
        this.loadingOptions = false;
      }
    },

    async loadOptionsWithNewExpiry() {
      if (!this.selectedStock || !this.selectedExpiry) return;
      
      console.log(`🔄 Loading options with new expiry: ${this.selectedExpiry}`);
      
      try {
        this.loadingOptions = true;
        
        // Map symbol names to TrueData format
        const symbolMap = {
          'NIFTY 50': 'NIFTY',
          'NIFTY': 'NIFTY',
          'NIFTY BANK': 'BANKNIFTY',
          'BANKNIFTY': 'BANKNIFTY',
          'BANK NIFTY': 'BANKNIFTY'
        };
        
        const mappedSymbol = symbolMap[this.selectedStock.symbol] || this.selectedStock.symbol;
        const apiUrl = `/api/truedata/options/chain/${encodeURIComponent(mappedSymbol)}?expiry=${this.selectedExpiry}`;
        
        console.log(`🌐 API URL: ${apiUrl}`);
        
        const response = await axios.get(apiUrl);
        console.log('📡 TrueData API response:', response);
        
        if (response.data.success && response.data.data && response.data.data.length > 0) {
          console.log('🎯 Processing live TrueData API data...');
          this.dataSource = response.data.data_source || 'TrueData';
          this.processOptionsData(response.data.data);
        } else {
          this.showError(`No options data available for selected expiry.`);
        }
      } catch (error) {
        console.error('❌ Error loading options with new expiry:', error);
        this.showError('Failed to load options data for selected expiry.');
      } finally {
        this.loadingOptions = false;
      }
    },

    async fetchValidOptionSymbols() {
      try {
        console.log('🔄 Fetching valid option symbols...');
        this.loadingValidSymbols = true;
        
        const response = await axios.get('/api/truedata/options/valid-symbols');
        console.log('📋 Valid symbols response:', response.data);
        
        if (response.data.success) {
          this.validOptionSymbols = response.data.data;
          console.log(`✅ Loaded ${this.validOptionSymbols.length} valid option symbols`);
        } else {
          console.error('❌ Failed to fetch valid symbols:', response.data.error);
        }
      } catch (error) {
        console.error('❌ Error fetching valid option symbols:', error);
      } finally {
        this.loadingValidSymbols = false;
      }
    },

    processOptionsData(apiData) {
      console.log('🔄 Processing options data:', apiData);
      console.log('📊 Data length:', apiData.length);
      
      // Separate CALL and PUT options
      const callOptions = [];
      const putOptions = [];
      
      apiData.forEach((option, index) => {
        console.log(`Processing option ${index + 1}:`, option);
        
        const optionData = {
          strike: option.strike_price,
          ltp: option.ltp,
          price: option.ltp,
          prev_close: option.prev_close || 0,
          volume: option.volume,
          oi: option.oi,
          bid: option.bid,
          ask: option.ask,
          bid_qty: option.bid_qty,
          ask_qty: option.ask_qty,
          change_percent: this.calculateChangePercent(option.ltp, option.prev_close),
          greeks: {
            delta: option.delta || 0,
            gamma: option.gamma || 0,
            theta: option.theta || 0,
            vega: option.vega || 0
          }
        };
        
        if (option.option_type === 'CALL') {
          callOptions.push(optionData);
          console.log('✅ Added CALL option:', optionData);
        } else if (option.option_type === 'PUT') {
          putOptions.push(optionData);
          console.log('✅ Added PUT option:', optionData);
        } else {
          console.log('⚠️ Unknown option type:', option.option_type);
        }
      });
      
      // Sort by strike price
      callOptions.sort((a, b) => a.strike - b.strike);
      putOptions.sort((a, b) => a.strike - b.strike);
      
      this.callOptions = callOptions;
      this.putOptions = putOptions;
      
      // Initialize filtered arrays
      this.filteredCallOptions = [...this.callOptions];
      this.filteredPutOptions = [...this.putOptions];
      this.filteredStrikes = [...new Set([...callOptions.map(opt => opt.strike), ...putOptions.map(opt => opt.strike)])].sort((a, b) => a - b);
      this.optionsSearchQuery = '';
      
      console.log(`🎯 Processed ${callOptions.length} CALL options and ${putOptions.length} PUT options`);
      console.log('📈 Final callOptions:', this.callOptions);
      console.log('📉 Final putOptions:', this.putOptions);
    },


    // Helper methods for Angel One style display
    getCallLTP(strike) {
      const option = this.callOptions.find(opt => opt.strike === strike);
      return option ? option.ltp?.toFixed(2) || '0.00' : '--';
    },

    getPutLTP(strike) {
      const option = this.putOptions.find(opt => opt.strike === strike);
      return option ? option.ltp?.toFixed(2) || '0.00' : '--';
    },

    getCallChange(strike) {
      const option = this.callOptions.find(opt => opt.strike === strike);
      return option ? option.change_percent : '--';
    },

    getPutChange(strike) {
      const option = this.putOptions.find(opt => opt.strike === strike);
      return option ? option.change_percent : '--';
    },

    getChangeClass(change) {
      if (change === '--') return '';
      const num = parseFloat(change);
      if (num > 0) return 'positive';
      if (num < 0) return 'negative';
      return '';
    },

    calculateChangePercent(ltp, prevClose) {
      if (!ltp || !prevClose || prevClose === 0) return '--';
      const change = ((ltp - prevClose) / prevClose) * 100;
      return change.toFixed(2) + '%';
    },

    getCallOption(strike) {
      return this.callOptions.find(opt => opt.strike === strike);
    },

    getPutOption(strike) {
      return this.putOptions.find(opt => opt.strike === strike);
    },

    // Handle keyboard events
    handleKeyPress(event) {
      // Close options modal on ESC key press
      if (event.key === 'Escape' && this.showOptions) {
        this.closeOptionsModal();
      }
    },

    // Filter options based on search query
    filterOptions() {
      if (!this.optionsSearchQuery) {
        this.filteredCallOptions = [...this.callOptions];
        this.filteredPutOptions = [...this.putOptions];
        this.filteredStrikes = this.callOptions.map(opt => opt.strike);
        return;
      }

      const searchTerm = this.optionsSearchQuery.toLowerCase();
      
      this.filteredCallOptions = this.callOptions.filter(option => 
        option.strike.toString().includes(searchTerm)
      );
      
      this.filteredPutOptions = this.putOptions.filter(option => 
        option.strike.toString().includes(searchTerm)
      );
      
      // Get common strikes from filtered options
      const callStrikes = this.filteredCallOptions.map(opt => opt.strike);
      const putStrikes = this.filteredPutOptions.map(opt => opt.strike);
      this.filteredStrikes = [...new Set([...callStrikes, ...putStrikes])].sort((a, b) => a - b);
    },

    // Get strike indicator class based on current price
    getStrikeIndicatorClass(strike) {
      const currentPrice = this.selectedStock?.last || 0;
      if (strike < currentPrice) return 'itm'; // In The Money
      if (strike > currentPrice) return 'otm'; // Out The Money
      return 'atm'; // At The Money
    },

    // Get strike indicator text
    getStrikeIndicatorText(strike) {
      const currentPrice = this.selectedStock?.last || 0;
      if (strike < currentPrice) return 'ITM';
      if (strike > currentPrice) return 'OTM';
      return 'ATM';
    }
  }
};
</script>

<style scoped>
/* ===== Obsidian Institutional Trading Terminal ===== */
.mg-sm-page {
  --bg-base: #06080d;
  --bg-surface: #0c1018;
  --bg-deep: #080b12;
  --border-subtle: rgba(255, 255, 255, 0.08);
  --border-strong: rgba(255, 255, 255, 0.16);
  --text-primary: #f8fafc;
  --text-secondary: #94a3b8;
  --text-muted: #64748b;
  --accent: #00e599;
  --cyan: #38bdf8;
  --amber: #b45309;
  --rose: #fb7185;

  min-height: 100vh;
  background: var(--bg-base);
  color: var(--text-primary);
  font-family: "Plus Jakarta Sans", "Fira Sans", -apple-system, BlinkMacSystemFont, sans-serif;
  padding: 26px 32px 72px;
  box-sizing: border-box;
  -webkit-font-smoothing: antialiased;
}

.mg-sm-page *,
.mg-sm-page *::before,
.mg-sm-page *::after {
  box-sizing: border-box;
}

.mg-mono {
  font-family: "JetBrains Mono", ui-monospace, monospace;
  font-variant-numeric: tabular-nums;
}

.mg-amber { color: var(--amber); }
.mg-ml-auto { margin-left: auto; }

/* Header */
.mg-sm-head {
  display: flex;
  justify-content: space-between;
  align-items: flex-end;
  flex-wrap: wrap;
  gap: 16px;
  margin-bottom: 18px;
}

.mg-sm-head-left {
  display: flex;
  align-items: flex-start;
  gap: 14px;
}

.mg-back-btn {
  width: 38px;
  height: 38px;
  margin-top: 4px;
  border-radius: 10px;
  background: var(--bg-surface);
  border: 1px solid var(--border-subtle);
  color: var(--text-secondary);
  display: inline-flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
}

.mg-back-btn:hover {
  border-color: var(--accent);
  color: var(--accent);
}

.mg-eyebrow {
  font-size: 11.5px;
  font-weight: 700;
  letter-spacing: 0.12em;
  color: var(--accent);
  margin-bottom: 5px;
}

.mg-title {
  font-size: clamp(24px, 3vw, 32px);
  font-weight: 800;
  letter-spacing: -0.03em;
  margin: 0 0 4px;
  color: #1d2438;
}

.mg-subtitle {
  font-size: 14px;
  color: var(--text-secondary);
  margin: 0;
}

.mg-sm-head-right {
  display: flex;
  align-items: center;
  gap: 10px;
  flex-wrap: wrap;
}

.mg-status-chip {
  display: inline-flex;
  align-items: center;
  gap: 7px;
  padding: 8px 13px;
  border-radius: 999px;
  font-size: 12px;
  font-weight: 700;
}

.mg-status-chip.is-live {
  background: rgba(0, 229, 153, 0.14);
  border: 1px solid rgba(0, 229, 153, 0.35);
  color: var(--accent);
}

.mg-status-chip.is-closed {
  background: rgba(245, 158, 11, 0.14);
  border: 1px solid rgba(245, 158, 11, 0.35);
  color: var(--amber);
}

.mg-pulse-dot {
  width: 7px;
  height: 7px;
  border-radius: 50%;
  background: currentColor;
}

.mg-btn-primary {
  padding: 10px 16px;
  border-radius: 10px;
  background: var(--accent);
  color: #03150e;
  border: none;
  font-size: 13px;
  font-weight: 700;
  cursor: pointer;
}

.mg-btn-primary:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

.mg-btn-ghost {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding: 9px 14px;
  border-radius: 10px;
  background: #ffffff;
  border: 1px solid var(--border-strong);
  color: #1d2438;
  font-size: 13px;
  font-weight: 600;
  cursor: pointer;
}

.mg-btn-ghost:hover:not(:disabled) {
  border-color: var(--accent);
  color: var(--accent);
}

.mg-btn-ghost.is-sm {
  padding: 8px 12px;
  font-size: 12.5px;
}

.is-spinning {
  animation: mgSpin 0.8s linear infinite;
}

@keyframes mgSpin {
  to { transform: rotate(360deg); }
}

/* Meta Strip */
.mg-meta-strip {
  display: flex;
  align-items: center;
  flex-wrap: wrap;
  gap: 14px;
  padding: 11px 16px;
  background: var(--bg-surface);
  border: 1px solid var(--border-subtle);
  border-radius: 12px;
  font-size: 12.5px;
  color: var(--text-secondary);
  margin-bottom: 22px;
}

.mg-meta-item {
  display: inline-flex;
  align-items: center;
  gap: 6px;
}

.mg-meta-lbl {
  color: var(--text-muted);
}

.mg-meta-sep {
  width: 1px;
  height: 16px;
  background: var(--border-subtle);
}

.mg-conn-dot {
  width: 8px;
  height: 8px;
  border-radius: 50%;
}

.mg-conn-dot.is-online { background: var(--accent); box-shadow: 0 0 8px rgba(0, 229, 153, 0.6); }
.mg-conn-dot.is-offline { background: var(--rose); }

.mg-mini-btn {
  padding: 3px 9px;
  border-radius: 6px;
  background: rgba(244, 63, 94, 0.14);
  border: 1px solid rgba(244, 63, 94, 0.35);
  color: #fda4af;
  font-size: 11.5px;
  font-weight: 700;
  cursor: pointer;
}

/* Indices */
.mg-section {
  margin-bottom: 24px;
}

.mg-section-title {
  font-size: 13px;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 0.08em;
  color: var(--text-muted);
  margin-bottom: 12px;
}

.mg-indices-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
  gap: 14px;
}

.mg-index-card {
  background: var(--bg-surface);
  border: 1px solid var(--border-subtle);
  border-left: 3px solid var(--text-muted);
  border-radius: 12px;
  padding: 15px 18px;
}

.mg-index-card.is-up { border-left-color: #059669 !important; }
.mg-index-card.is-down { border-left-color: #dc2626 !important; }

.mg-idx-name {
  font-size: 12.5px;
  font-weight: 700;
  color: var(--text-secondary);
  margin-bottom: 6px;
}

.mg-idx-price {
  font-size: 22px;
  font-weight: 700;
  color: #1d2438;
  margin-bottom: 4px;
}

.mg-idx-change {
  font-size: 12.5px;
  font-weight: 600;
  display: flex;
  gap: 6px;
  color: var(--text-secondary);
}

.mg-idx-change.is-up,
.mg-sc-chg.is-up {
  color: #059669 !important;
  font-weight: 700;
}
.mg-idx-change.is-down,
.mg-sc-chg.is-down {
  color: #dc2626 !important;
  font-weight: 700;
}
.mg-stock-card.is-up {
  border-left: 3px solid #059669 !important;
}
.mg-stock-card.is-down {
  border-left: 3px solid #dc2626 !important;
}

/* Main Panel */
.mg-panel {
  background: var(--bg-surface);
  border: 1px solid var(--border-subtle);
  border-radius: 16px;
  overflow: hidden;
}

.mg-panel-head {
  padding: 18px 22px;
  border-bottom: 1px solid var(--border-subtle);
  display: flex;
  justify-content: space-between;
  align-items: center;
  flex-wrap: wrap;
  gap: 14px;
}

.mg-panel-title-wrap {
  display: flex;
  align-items: center;
  gap: 10px;
}

.mg-panel-title-wrap h2 {
  font-size: 16.5px;
  font-weight: 700;
  color: #1d2438;
  margin: 0;
}

.mg-count-pill {
  font-size: 11.5px;
  font-weight: 700;
  padding: 3px 9px;
  border-radius: 999px;
  background: rgba(0, 229, 153, 0.12);
  color: var(--accent);
}

.mg-toolbar {
  display: flex;
  align-items: center;
  gap: 10px;
  flex-wrap: wrap;
}

.mg-search-wrap {
  position: relative;
  display: flex;
  align-items: center;
}

.mg-search-ic {
  position: absolute;
  left: 12px;
  color: var(--text-muted);
  pointer-events: none;
}

.mg-search-input {
  width: 260px;
  padding: 8px 36px 8px 34px;
  background: var(--bg-deep);
  border: 1px solid var(--border-strong);
  border-radius: 9px;
  color: #1d2438;
  font-size: 13px;
  outline: none;
}

.mg-search-input:focus {
  border-color: var(--accent);
}

.mg-add-sym-btn {
  position: absolute;
  right: 4px;
  width: 26px;
  height: 26px;
  border-radius: 6px;
  background: var(--accent);
  color: #03150e;
  border: none;
  font-size: 16px;
  font-weight: 800;
  cursor: pointer;
}

.mg-add-sym-btn:disabled {
  opacity: 0.35;
  cursor: not-allowed;
}

.mg-select {
  padding: 8px 12px;
  background: var(--bg-deep);
  border: 1px solid var(--border-strong);
  border-radius: 9px;
  color: #1d2438;
  font-size: 12.5px;
  outline: none;
}

/* Stocks Grid */
.mg-stocks-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(290px, 1fr));
  gap: 14px;
  padding: 20px;
}

.mg-stock-card {
  background: var(--bg-deep);
  border: 1px solid var(--border-subtle);
  border-radius: 13px;
  padding: 15px 16px;
  display: flex;
  flex-direction: column;
  gap: 12px;
  transition: border-color 0.2s ease, transform 0.2s ease;
}

.mg-stock-card.is-clickable {
  cursor: pointer;
}

.mg-stock-card.is-clickable:hover {
  border-color: rgba(0, 229, 153, 0.45);
  transform: translateY(-2px);
}

.mg-sc-top {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  gap: 10px;
}

.mg-sc-symbol {
  font-size: 15px;
  font-weight: 800;
  color: #1d2438;
}

.mg-sc-vol {
  font-size: 11.5px;
  color: var(--text-muted);
  margin-top: 2px;
}

.mg-sc-price-col {
  text-align: right;
}

.mg-sc-price {
  font-size: 16.5px;
  font-weight: 700;
  color: #1d2438;
}

.mg-sc-chg {
  font-size: 11.5px;
  font-weight: 600;
  color: var(--text-secondary);
}

.mg-sc-ohlc {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 8px;
  padding-top: 10px;
  border-top: 1px solid rgba(15, 23, 42, 0.08);
  font-size: 11.5px;
}

.mg-sc-ohlc span {
  color: var(--text-muted);
  margin-right: 4px;
}

.mg-sc-ohlc strong {
  color: #1d2438;
  font-weight: 600;
}

/* Empty State */
.mg-empty-state {
  padding: 64px 24px;
  text-align: center;
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 10px;
}

.mg-empty-icon {
  width: 54px;
  height: 54px;
  border-radius: 14px;
  background: #ffffff;
  border: 1px solid var(--border-subtle);
  color: var(--text-muted);
  display: inline-flex;
  align-items: center;
  justify-content: center;
}

.mg-empty-state h3 {
  font-size: 18px;
  font-weight: 700;
  color: #1d2438;
  margin: 0;
}

.mg-empty-state p {
  font-size: 13.5px;
  color: var(--text-secondary);
  margin: 0 0 8px;
  max-width: 440px;
  line-height: 1.6;
}

/* Options Chain Modal */
.mg-modal-overlay {
  position: fixed;
  inset: 0;
  z-index: 2000;
  background: rgba(2, 4, 8, 0.85);
  backdrop-filter: blur(10px);
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 20px;
}

.mg-modal-card {
  width: 100%;
  max-width: 920px;
  max-height: 88vh;
  background: #ffffff;
  border: 1px solid rgba(15, 23, 42, 0.08);
  border-radius: 18px;
  box-shadow: 0 28px 80px rgba(0, 0, 0, 0.78);
  display: flex;
  flex-direction: column;
  overflow: hidden;
  color: #1d2438;
}

.mg-modal-head {
  padding: 16px 22px;
  border-bottom: 1px solid rgba(15, 23, 42, 0.08);
  display: flex;
  justify-content: space-between;
  align-items: center;
  flex-wrap: wrap;
  gap: 12px;
}

.mg-modal-eyebrow {
  display: block;
  font-size: 10.5px;
  font-weight: 700;
  letter-spacing: 0.12em;
  color: #059669;
  margin-bottom: 2px;
}

.mg-modal-title-row {
  display: flex;
  align-items: center;
  gap: 10px;
}

.mg-modal-title-row h3 {
  font-size: 18px;
  font-weight: 800;
  margin: 0;
}

.mg-source-pill {
  font-size: 11px;
  font-weight: 700;
  padding: 2px 8px;
  border-radius: 999px;
  background: rgba(56, 189, 248, 0.14);
  color: #0284c7;
}

.mg-modal-controls {
  display: flex;
  align-items: center;
  gap: 10px;
}

.mg-strike-search {
  width: 150px;
  padding: 7px 10px;
  background: #ffffff;
  border: 1px solid rgba(15, 23, 42, 0.08);
  border-radius: 8px;
  color: #1d2438;
  font-size: 12.5px;
  outline: none;
}

.mg-esc-hint {
  font-size: 11px;
  font-weight: 700;
  padding: 4px 7px;
  border-radius: 6px;
  background: #ffffff;
  color: #64748b;
}

.mg-modal-close {
  width: 32px;
  height: 32px;
  border-radius: 8px;
  background: #ffffff;
  border: 1px solid rgba(15, 23, 42, 0.08);
  color: #64748b;
  font-size: 20px;
  cursor: pointer;
}

.mg-modal-body {
  overflow-y: auto;
  flex: 1;
}

.mg-opt-loading {
  padding: 60px 24px;
  text-align: center;
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 12px;
  color: #64748b;
}

.mg-spinner {
  width: 32px;
  height: 32px;
  border: 3px solid rgba(15, 23, 42, 0.08);
  border-top-color: #059669;
  border-radius: 50%;
  animation: mgSpin 0.75s linear infinite;
}

.mg-chain-head {
  display: grid;
  grid-template-columns: 1fr 120px 1fr;
  padding: 11px 18px;
  background: #ffffff;
  border-bottom: 1px solid rgba(15, 23, 42, 0.08);
  font-size: 11.5px;
  font-weight: 700;
  color: #64748b;
  text-transform: uppercase;
  letter-spacing: 0.06em;
}

.mg-ch-strike { text-align: center; }
.mg-ch-put { text-align: right; }

.mg-chain-row {
  display: grid;
  grid-template-columns: 1fr 120px 1fr;
  align-items: center;
  padding: 10px 18px;
  border-bottom: 1px solid rgba(15, 23, 42, 0.08);
}

.mg-chain-row:hover {
  background: #ffffff;
}

.mg-ch-cell {
  display: flex;
  align-items: center;
  gap: 12px;
}

.mg-ch-cell.is-call { justify-content: space-between; }
.mg-ch-cell.is-strike { justify-content: center; font-weight: 800; color: #b45309; font-size: 13.5px; }
.mg-ch-cell.is-put { justify-content: space-between; }

.mg-ch-nums {
  display: flex;
  align-items: center;
  gap: 12px;
  font-size: 13px;
}

.mg-ch-ltp { color: #1d2438; }
.mg-ch-chg { font-size: 12px; color: #94a3b8; }

.mg-ch-btns {
  display: flex;
  gap: 5px;
}

.mg-ord-btn {
  width: 26px;
  height: 26px;
  border-radius: 6px;
  border: none;
  font-size: 11.5px;
  font-weight: 800;
  cursor: pointer;
}

.mg-ord-btn.is-buy { background: #059669; color: #03150e; }
.mg-ord-btn.is-sell { background: #f43f5e; color: #ffffff; }

/* Toasts */
.mg-toast-stack {
  position: fixed;
  top: 22px;
  right: 22px;
  z-index: 3000;
  display: flex;
  flex-direction: column;
  gap: 10px;
}

.mg-toast {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  min-width: 260px;
  max-width: 380px;
  padding: 12px 16px;
  border-radius: 12px;
  background: #ffffff;
  border: 1px solid rgba(15, 23, 42, 0.08);
  color: #1d2438;
  box-shadow: 0 16px 40px rgba(0, 0, 0, 0.55);
  cursor: pointer;
}

.mg-toast-title { font-size: 13px; font-weight: 700; }
.mg-toast-msg { font-size: 12px; color: #94a3b8; }
.mg-toast-x { background: transparent; border: none; color: #94a3b8; font-size: 18px; cursor: pointer; }

@media (max-width: 768px) {
  .mg-sm-page { padding: 18px 16px 88px; }
  .mg-search-input { width: 100%; }
  .mg-stocks-grid { grid-template-columns: 1fr; }
}
</style>
<!-- Legacy styles below -->
<style scoped>
/* Modern Stock Market UI - Matching Withdrawal Request Style */
.stock-market-screen {
  padding: 24px;
  max-width: 1400px;
  margin: 0 auto;
  min-height: 100vh;
  background: linear-gradient(135deg, #ffffff 0%, #ffffff 100%);
  color: #1d2438;
}

.refresh-indicator {
  display: flex;
  align-items: center;
  gap: 8px;
  color: #4CAF50;
  font-size: 14px;
  font-weight: 500;
  background: rgba(76, 175, 80, 0.1);
  padding: 8px 12px;
  border-radius: 6px;
  border: 1px solid rgba(76, 175, 80, 0.3);
}

.refresh-indicator i {
  color: #4CAF50;
}

/* Page Header - Matching Withdrawal Request Style */
.page-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 32px;
  padding: 24px;
  background: #ffffff;
  border-radius: 16px;
  border: 1px solid rgba(63, 91, 217, 0.2);
}

.header-content {
  display: flex;
  justify-content: space-between;
  align-items: center;
  flex-wrap: wrap;
  gap: 20px;
}

.header-left {
  display: flex;
  align-items: center;
  gap: 20px;
}

.back-btn {
  background: #ffffff;
  border: none;
  border-radius: 12px;
  padding: 12px;
  color: #1d2438;
  cursor: pointer;
  transition: all 0.3s ease;
  backdrop-filter: blur(10px);
}

.back-btn:hover {
  background: #ffffff;
  transform: translateX(-2px);
}

.page-title {
  font-size: 2.5rem;
  font-weight: bold;
  color: #059669;
  margin: 0 0 8px 0;
}

.page-subtitle {
  font-size: 1.1rem;
  color: #a1a1a1;
  margin: 0;
}

.header-right {
  display: flex;
  flex-direction: column;
  align-items: flex-end;
  gap: 15px;
  text-align: right;
  width: 100%;
  max-width: 300px;
  margin-left: auto;
}

.market-status {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 10px 20px;
  border-radius: 25px;
  font-weight: 600;
  backdrop-filter: blur(10px);
}

.market-status.open {
  background: rgba(63, 91, 217, 0.2);
  color: #059669;
  border: 1px solid rgba(63, 91, 217, 0.3);
}

.market-status.closed {
  background: rgba(255, 68, 68, 0.2);
  color: #ff4444;
  border: 1px solid rgba(255, 68, 68, 0.3);
}

.status-indicator {
  width: 10px;
  height: 10px;
  border-radius: 50%;
  background: currentColor;
  animation: pulse 2s infinite;
}

.fetch-btn {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 12px 20px;
  background: linear-gradient(135deg, #ff6b35, #f7931e);
  color: #1d2438;
  border: none;
  border-radius: 25px;
  font-weight: 600;
  font-size: 14px;
  cursor: pointer;
  transition: all 0.3s ease;
  backdrop-filter: blur(10px);
  align-self: flex-end;
  width: fit-content;
}

.fetch-btn:hover:not(:disabled) {
  transform: translateY(-2px);
  box-shadow: 0 8px 25px rgba(255, 107, 53, 0.4);
}

.fetch-btn:disabled {
  background: rgba(108, 117, 125, 0.3);
  color: #5c6478;
  cursor: not-allowed;
  transform: none;
}

.refresh-btn {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 12px 20px;
  background: linear-gradient(135deg, #3f5bd9, #00d4ff);
  color: #000000;
  border: none;
  border-radius: 25px;
  align-self: flex-end;
  width: fit-content;
  font-weight: 600;
  font-size: 14px;
  cursor: pointer;
  transition: all 0.3s ease;
  backdrop-filter: blur(10px);
}

.refresh-btn:hover:not(:disabled) {
  transform: translateY(-2px);
  box-shadow: 0 8px 25px rgba(63, 91, 217, 0.4);
}

.refresh-btn:disabled {
  background: rgba(108, 117, 125, 0.3);
  color: #5c6478;
  cursor: not-allowed;
  transform: none;
}

.refresh-btn i.fa-spin {
  animation: spin 1s linear infinite;
}

@keyframes spin {
  from { transform: rotate(0deg); }
  to { transform: rotate(360deg); }
}

@keyframes pulse {
  0%, 100% { opacity: 1; }
  50% { opacity: 0.5; }
}

/* Connection Status */
.connection-status {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 12px 20px;
  border-radius: 15px;
  margin-bottom: 25px;
  font-weight: 500;
  backdrop-filter: blur(10px);
  border: 1px solid rgba(15, 23, 42, 0.08);
}

.connection-status.connected {
  background: rgba(63, 91, 217, 0.1);
  color: #059669;
  border-color: rgba(63, 91, 217, 0.2);
}

.connection-status.disconnected {
  background: rgba(255, 68, 68, 0.1);
  color: #ff4444;
  border-color: rgba(255, 68, 68, 0.2);
}

.reconnect-btn {
  background: linear-gradient(135deg, #3f5bd9, #00d4ff);
  color: #000000;
  border: none;
  border-radius: 8px;
  padding: 8px 16px;
  cursor: pointer;
  font-size: 12px;
  font-weight: 600;
  transition: all 0.3s ease;
}

.reconnect-btn:hover:not(:disabled) {
  transform: translateY(-1px);
  box-shadow: 0 4px 15px rgba(63, 91, 217, 0.3);
}

.reconnect-btn:disabled {
  background: rgba(108, 117, 125, 0.3);
  color: #5c6478;
  cursor: not-allowed;
}

/* Market Indices */
.indices-section {
  background: #ffffff;
  backdrop-filter: blur(10px);
  border-radius: 20px;
  padding: 25px;
  margin-bottom: 30px;
  border: 1px solid rgba(15, 23, 42, 0.08);
  box-shadow: 0 8px 32px rgba(0, 0, 0, 0.3);
}

.section-title {
  font-size: 1.5rem;
  font-weight: 600;
  margin-bottom: 20px;
  color: #1d2438;
}

.indices-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
  gap: 15px;
}

.index-card {
  background: #ffffff;
  backdrop-filter: blur(10px);
  border-radius: 15px;
  padding: 20px;
  border: 1px solid rgba(15, 23, 42, 0.08);
  transition: all 0.3s ease;
}

.index-card:hover {
  transform: translateY(-5px);
  box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
}

.index-card.positive {
  border-left: 4px solid #00ff88;
}

.index-card.negative {
  border-left: 4px solid #ff4444;
}

.index-name {
  font-size: 0.9rem;
  color: #5c6478;
  margin-bottom: 8px;
}

.index-price {
  font-size: 1.5rem;
  font-weight: 700;
  margin-bottom: 8px;
}

.index-change {
  display: flex;
  gap: 8px;
  font-size: 0.9rem;
}

.positive .change-value,
.positive .change-percent {
  color: #059669;
}

.negative .change-value,
.negative .change-percent {
  color: #ff4444;
}

/* Main Content - Matching Withdrawal Request Style */
.main-content {
  background: #ffffff;
  backdrop-filter: blur(10px);
  border-radius: 16px;
  border: 1px solid rgba(15, 23, 42, 0.08);
  transition: all 0.3s ease;
  box-shadow: 0 8px 32px rgba(0, 0, 0, 0.3);
}

.stocks-section {
  padding: 30px;
}

.section-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 25px;
  flex-wrap: wrap;
  gap: 15px;
  background: #ffffff;
  padding: 20px;
  border-radius: 12px;
  border: 1px solid rgba(15, 23, 42, 0.08);
  backdrop-filter: blur(10px);
}

.section-title {
  display: flex;
  align-items: center;
  gap: 12px;
  margin: 0;
}

.section-title h3 {
  font-size: 1.5rem;
  font-weight: 600;
  margin: 0;
  color: #1d2438 !important;
}

.section-title i {
  color: #059669;
  font-size: 1.2rem;
}

.stock-count {
  color: #5c6478 !important;
  font-size: 0.9rem;
  font-weight: 400;
}

/* Filters Section */
.filters-section {
  background: #ffffff;
  border-radius: 15px;
  padding: 20px;
  margin-bottom: 25px;
  display: flex;
  gap: 20px;
  flex-wrap: wrap;
  align-items: center;
  border: 1px solid rgba(15, 23, 42, 0.08);
}

.filter-group {
  display: flex;
  flex-direction: column;
  gap: 8px;
  min-width: 200px;
}

.filter-label {
  font-size: 0.9rem;
  font-weight: 500;
  color: #5c6478 !important;
}

.search-input-wrapper {
  position: relative;
  display: flex;
  align-items: center;
  width: 100%;
  gap: 8px;
}

.search-icon {
  position: absolute;
  left: 12px;
  color: #5c6478;
  z-index: 0;
  pointer-events: none;
}

.filter-input,
.filter-select {
  background: #ffffff !important;
  border: 1px solid rgba(15, 23, 42, 0.08) !important;
  border-radius: 10px;
  padding: 12px 15px;
  color: #1d2438 !important;
  font-size: 0.9rem;
  transition: all 0.3s ease;
  width: 100%;
}

.filter-input {
  padding-left: 40px;
  position: relative;
  z-index: 1;
  cursor: text;
}

.filter-input:focus,
.filter-select:focus {
  outline: none;
  border-color: #059669 !important;
  box-shadow: 0 0 0 3px rgba(63, 91, 217, 0.1);
  background: #ffffff !important;
  color: #1d2438 !important;
}

.filter-input::placeholder {
  color: #5c6478 !important;
}

.search-btn {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 40px;
  height: 40px;
  background: linear-gradient(135deg, #3f5bd9, #00d4ff);
  color: #000000;
  border: none;
  border-radius: 10px;
  cursor: pointer;
  transition: all 0.3s ease;
  font-size: 14px;
  flex-shrink: 0;
}

.search-btn:hover:not(:disabled) {
  transform: translateY(-2px);
  box-shadow: 0 8px 25px rgba(63, 91, 217, 0.4);
}

.search-btn:disabled {
  background: rgba(108, 117, 125, 0.3);
  color: #5c6478;
  cursor: not-allowed;
  transform: none;
}

.filter-select option {
  background: #ffffff !important;
  color: #1d2438 !important;
}

/* Stocks Grid */
.stocks-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
  gap: 20px;
}

.stock-card {
  background: #ffffff;
  border-radius: 16px;
  padding: 24px;
  border: 1px solid rgba(15, 23, 42, 0.08);
  transition: all 0.3s ease;
  backdrop-filter: blur(10px);
}

.stock-card:hover {
  transform: translateY(-4px);
  box-shadow: 0 12px 40px rgba(0, 0, 0, 0.3);
  border-color: rgba(63, 91, 217, 0.3);
}

.stock-card.positive {
  border-left: 4px solid #00ff88;
}

.stock-card.negative {
  border-left: 4px solid #ff4444;
}

.stock-card.no-options {
  opacity: 0.7;
  border-left: 4px solid #888888;
}

.stock-card.no-options:hover {
  opacity: 0.8;
  transform: none;
}

.stock-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 15px;
}

.stock-symbol {
  font-size: 1.1rem;
  font-weight: 600;
  color: #1d2438;
}

.stock-price {
  font-size: 1.3rem;
  font-weight: 700;
  color: #1d2438;
}

.stock-details {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 15px;
}

.stock-change {
  font-size: 0.9rem;
}

.stock-volume {
  font-size: 0.8rem;
  color: #5c6478;
}

.positive .stock-change {
  color: #059669;
}

.negative .stock-change {
  color: #ff4444;
}

.stock-ohlc {
  display: flex;
  justify-content: space-between;
  font-size: 0.8rem;
  color: #5c6478;
}

.ohlc-item {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 4px;
}

.ohlc-label {
  font-weight: 500;
  color: #5c6478;
}

.ohlc-value {
  font-weight: 600;
  color: #1d2438;
}

/* Empty State - Matching Withdrawal Request Style */
.empty-state {
  text-align: center;
  padding: 60px 20px;
  color: #a1a1a1;
}

.empty-state-icon {
  font-size: 4rem;
  margin-bottom: 16px;
}

.empty-state-title {
  margin: 0 0 8px 0;
  color: #e0e0e0;
  font-size: 1.5rem;
}

.empty-state-message {
  margin: 0;
  font-size: 1.1rem;
  color: #a1a1a1;
}

.empty-state-message strong {
  color: #059669 !important;
  font-weight: 600;
}

.empty-state-actions {
  display: flex;
  gap: 12px;
}

.retry-btn {
  background: linear-gradient(135deg, #3f5bd9, #00cc66);
  color: #0d0d1a;
  border: none;
  padding: 12px 24px;
  border-radius: 8px;
  font-size: 1rem;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.3s ease;
  display: flex;
  align-items: center;
  gap: 8px;
}

.retry-btn:hover {
  transform: translateY(-2px);
  box-shadow: 0 8px 25px rgba(63, 91, 217, 0.3);
}

/* Market Info */
.market-info {
  text-align: right;
  font-size: 0.8rem;
  color: #5c6478;
  display: flex;
  flex-direction: column;
  align-items: flex-end;
  gap: 5px;
  width: 100%;
  min-width: 200px;
}

.market-status {
  display: flex;
  align-items: center;
  justify-content: flex-end;
  gap: 8px;
  margin-bottom: 4px;
}

.status-dot {
  width: 8px;
  height: 8px;
  border-radius: 50%;
  display: inline-block;
}

.status-dot.live {
  background: #3f5bd9;
  box-shadow: 0 0 10px rgba(63, 91, 217, 0.5);
  animation: pulse-live 2s infinite;
}

.status-dot.pre-open {
  background: #ffaa00;
  box-shadow: 0 0 10px rgba(255, 170, 0, 0.5);
}

.status-dot.closed {
  background: #ff4444;
  box-shadow: 0 0 10px rgba(255, 68, 68, 0.5);
}

.status-dot.unknown {
  background: #888;
  box-shadow: 0 0 10px rgba(136, 136, 136, 0.5);
}

.status-text {
  font-weight: 600;
  font-size: 0.9rem;
}

@keyframes pulse-live {
  0% { opacity: 1; }
  50% { opacity: 0.5; }
  100% { opacity: 1; }
}

.trading-hours {
  font-weight: 600;
  color: #059669;
  text-align: right;
  width: 100%;
}

.trading-days {
  color: #5c6478;
  text-align: right;
  width: 100%;
}

.next-session {
  color: #ffaa00;
  font-style: italic;
  margin-top: 2px;
}

.last-updated {
  color: #5c6478;
  font-size: 0.8rem;
  margin-top: 5px;
  text-align: right;
  width: 100%;
}

/* Toast Notifications */
.toast-container {
  position: fixed;
  top: 20px;
  right: 20px;
  z-index: 9999;
  display: flex;
  flex-direction: column;
  gap: 10px;
}

.toast {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 16px 20px;
  background: rgba(15, 15, 35, 0.95);
  backdrop-filter: blur(15px);
  border-radius: 12px;
  box-shadow: 0 8px 32px rgba(0, 0, 0, 0.3);
  min-width: 300px;
  max-width: 400px;
  cursor: pointer;
  transition: all 0.3s ease;
  border-left: 4px solid;
  animation: slideIn 0.3s ease;
  border: 1px solid rgba(15, 23, 42, 0.08);
}

.toast:hover {
  transform: translateX(-5px);
  box-shadow: 0 12px 40px rgba(0, 0, 0, 0.4);
}

.toast.success {
  border-left-color: #059669;
}

.toast.error {
  border-left-color: #ff4444;
}

.toast.warning {
  border-left-color: #ffaa00;
}

.toast.info {
  border-left-color: #00d4ff;
}

.toast-icon {
  font-size: 20px;
  flex-shrink: 0;
}

.toast.success .toast-icon {
  color: #059669;
}

.toast.error .toast-icon {
  color: #ff4444;
}

.toast.warning .toast-icon {
  color: #ffaa00;
}

.toast.info .toast-icon {
  color: #00d4ff;
}

.toast-content {
  flex: 1;
}

.toast-title {
  font-weight: 600;
  font-size: 14px;
  margin-bottom: 4px;
  color: #1d2438;
}

.toast-message {
  font-size: 13px;
  color: #5c6478;
  line-height: 1.4;
}

.toast-close {
  background: none;
  border: none;
  color: #5c6478;
  cursor: pointer;
  padding: 4px;
  border-radius: 4px;
  transition: all 0.2s ease;
  flex-shrink: 0;
}

.toast-close:hover {
  background: #ffffff;
  color: #1d2438;
}

@keyframes slideIn {
  from {
    transform: translateX(100%);
    opacity: 0;
  }
  to {
    transform: translateX(0);
    opacity: 1;
  }
}

/* Responsive Design */
@media (max-width: 768px) {
  .stock-market-screen {
    padding: 15px;
  }
  
  .header-content {
    flex-direction: column;
    gap: 20px;
    text-align: center;
  }
  
  .header-right {
    align-items: center;
  }
  
  .indices-grid {
    grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
    gap: 15px;
  }
  
  .stocks-grid {
    grid-template-columns: 1fr;
  }
  
  .section-header {
    flex-direction: column;
    align-items: stretch;
  }
  
  .filters-section {
    flex-direction: column;
    align-items: stretch;
  }
  
  .filter-group {
    min-width: auto;
  }
}

@media (max-width: 480px) {
  .page-title {
    font-size: 1.5rem;
  }
  
  .indices-grid {
    grid-template-columns: 1fr;
  }
  
  .stock-ohlc {
    flex-direction: column;
    gap: 8px;
  }
}

/* Empty State */
.empty-state {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  padding: 60px 20px;
  text-align: center;
  background: white;
  border-radius: 12px;
  box-shadow: 0 2px 10px rgba(0,0,0,0.1);
}

.empty-state-icon {
  font-size: 64px;
  color: #6c757d;
  margin-bottom: 20px;
}

.empty-state-title {
  font-size: 24px;
  font-weight: 600;
  color: #333;
  margin-bottom: 12px;
}

.empty-state-message {
  font-size: 16px;
  color: #666;
  line-height: 1.6;
  margin-bottom: 30px;
  max-width: 500px;
}

.empty-state-actions {
  display: flex;
  gap: 12px;
}

.retry-btn {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 12px 24px;
  background: #007bff;
  color: #1d2438;
  border: none;
  border-radius: 8px;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.3s ease;
}

.retry-btn:hover {
  background: #0056b3;
  transform: translateY(-1px);
}

.connection-status {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 10px 20px;
  border-radius: 8px;
  margin-bottom: 20px;
  font-weight: 500;
}

.connection-status.connected {
  background: #d4edda;
  color: #155724;
}

.connection-status.disconnected {
  background: #f8d7da;
  color: #721c24;
}

.reconnect-btn {
  background: #007bff;
  color: #1d2438;
  border: none;
  border-radius: 4px;
  padding: 5px 10px;
  cursor: pointer;
  font-size: 12px;
}

.reconnect-btn:hover:not(:disabled) {
  background: #0056b3;
}

.reconnect-btn:disabled {
  background: #6c757d;
  cursor: not-allowed;
}

/* Removed conflicting light background CSS for indices section */

.indices-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
  gap: 15px;
}

/* Removed conflicting light background CSS for index cards */

.index-change {
  font-size: 14px;
}

.change-value {
  font-weight: 600;
}

.change-percent {
  margin-left: 5px;
}

.content-tabs {
  background: white;
  border-radius: 12px;
  box-shadow: 0 2px 10px rgba(0,0,0,0.1);
}

.tab-buttons {
  display: flex;
  border-bottom: 1px solid #dee2e6;
}

.tab-btn {
  background: none;
  border: none;
  padding: 15px 20px;
  cursor: pointer;
  color: #666;
  font-weight: 500;
  transition: all 0.3s;
  border-bottom: 3px solid transparent;
}

.tab-btn:hover {
  background: #f8f9fa;
  color: #333;
}

.tab-btn.active {
  color: #007bff;
  border-bottom-color: #007bff;
  background: #f8f9fa;
}

.tab-content {
  padding: 20px;
}

.panel-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 20px;
}

.panel-header h3 {
  margin: 0;
  color: #333;
}

.refresh-btn {
  background: #007bff;
  color: #1d2438;
  border: none;
  border-radius: 6px;
  padding: 8px 16px;
  cursor: pointer;
  font-size: 14px;
  transition: background 0.3s;
}

.refresh-btn:hover:not(:disabled) {
  background: #0056b3;
}

.refresh-btn:disabled {
  background: #6c757d;
  cursor: not-allowed;
}

/* Removed conflicting light background CSS */

.filter-group {
  display: flex;
  align-items: center;
  gap: 10px;
}

.filter-label {
  font-weight: 500;
  color: #333;
  white-space: nowrap;
}

/* Removed conflicting CSS rules */

.stocks-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
  gap: 15px;
}

/* Removed conflicting light background CSS for stock cards */

.stock-details {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 10px;
}

/* Removed conflicting CSS for stock change and volume */

.stock-ohlc {
  display: flex;
  justify-content: space-between;
  font-size: 12px;
  color: #666;
}

.ohlc-item {
  display: flex;
  flex-direction: column;
  align-items: center;
}

.ohlc-label {
  font-weight: 500;
  margin-bottom: 2px;
}

.ohlc-value {
  font-weight: 600;
}

.gainers-list,
.losers-list {
  display: flex;
  flex-direction: column;
  gap: 10px;
}

.gainer-item,
.loser-item {
  display: flex;
  align-items: center;
  gap: 15px;
  padding: 15px;
  background: #f8f9fa;
  border-radius: 8px;
  border-left: 4px solid #dee2e6;
}

.gainer-item {
  border-left-color: #28a745;
}

.loser-item {
  border-left-color: #dc3545;
}

.gainer-rank,
.loser-rank {
  background: #007bff;
  color: #1d2438;
  border-radius: 50%;
  width: 30px;
  height: 30px;
  display: flex;
  align-items: center;
  justify-content: center;
  font-weight: 600;
  font-size: 14px;
}

.gainer-symbol,
.loser-symbol {
  font-weight: 600;
  color: #333;
  flex: 1;
}

.gainer-price,
.loser-price {
  font-weight: 600;
  color: #333;
  margin-right: 20px;
}

.gainer-change {
  color: #28a745;
  font-weight: 600;
}

.loser-change {
  color: #dc3545;
  font-weight: 600;
}

.status-info {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
  gap: 20px;
}

.status-card {
  background: #f8f9fa;
  border-radius: 8px;
  padding: 20px;
}

.status-card h4 {
  margin: 0 0 15px 0;
  color: #333;
  font-size: 18px;
}

.status-details {
  display: flex;
  flex-direction: column;
  gap: 10px;
}

.status-item {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 8px 0;
  border-bottom: 1px solid #dee2e6;
}

.status-item:last-child {
  border-bottom: none;
}

.status-label {
  font-weight: 500;
  color: #666;
}

.status-value {
  font-weight: 600;
  color: #333;
}

.status-value.connected {
  color: #28a745;
}

.status-value.disconnected {
  color: #dc3545;
}

.status-value.open {
  color: #28a745;
}

.status-value.closed {
  color: #dc3545;
}

.last-updated {
  font-size: 12px;
  color: #666;
  margin-top: 5px;
}

/* Removed conflicting CSS for market-info alignment */

.next-session {
  margin-top: 5px;
  color: #007bff;
}

.fa-spin {
  animation: fa-spin 1s infinite linear;
}

@keyframes fa-spin {
  0% { transform: rotate(0deg); }
  100% { transform: rotate(360deg); }
}

/* Options Modal Styles */
.options-modal-overlay {
  position: fixed;
  top: 0;
  left: 0;
  width: 100%;
  height: 100%;
  background: rgba(0, 0, 0, 0.8);
  display: flex;
  justify-content: center;
  align-items: center;
  z-index: 9999;
  backdrop-filter: blur(4px);
}

.options-loading {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  padding: 2rem;
  color: #059669;
}

.loading-spinner {
  font-size: 2rem;
  margin-bottom: 1rem;
}

.options-loading p {
  font-size: 1.1rem;
  margin: 0;
}

/* Search Container */
.search-container {
  position: relative;
  display: flex;
  align-items: center;
}

.options-search {
  background: #ffffff;
  border: 1px solid rgba(15, 23, 42, 0.08);
  border-radius: 8px;
  padding: 8px 35px 8px 12px;
  color: #1d2438;
  font-size: 0.9rem;
  width: 200px;
  transition: all 0.3s ease;
}

.options-search:focus {
  outline: none;
  border-color: #00d4ff;
  box-shadow: 0 0 10px rgba(0, 212, 255, 0.3);
  background: #ffffff;
}

.options-search::placeholder {
  color: #5c6478;
}

.search-icon {
  position: absolute;
  right: 10px;
  color: #5c6478;
  font-size: 0.9rem;
}

.options-modal {
  background: linear-gradient(135deg, #ffffff 0%, #ffffff 100%);
  border-radius: 20px;
  width: 90%;
  max-width: 1200px;
  max-height: 80vh;
  overflow: hidden;
  box-shadow: 0 20px 60px rgba(0, 0, 0, 0.5);
  border: 1px solid rgba(15, 23, 42, 0.08);
}

.options-header {
  background: #ffffff;
  padding: 20px 30px;
  display: flex;
  justify-content: space-between;
  align-items: center;
  border-bottom: 1px solid rgba(15, 23, 42, 0.08);
}

.header-actions {
  display: flex;
  align-items: center;
  gap: 15px;
}

.expiry-selector {
  display: flex;
  align-items: center;
  gap: 8px;
}

.expiry-selector label {
  color: #5c6478;
  font-size: 0.9rem;
  font-weight: 500;
}

.expiry-dropdown {
  background: #ffffff;
  border: 1px solid rgba(63, 91, 217, 0.3);
  border-radius: 6px;
  color: #1d2438;
  padding: 6px 10px;
  font-size: 0.9rem;
  cursor: pointer;
  transition: all 0.3s ease;
}

.expiry-dropdown:hover {
  border-color: rgba(63, 91, 217, 0.5);
  background: #ffffff;
}

.expiry-dropdown:focus {
  outline: none;
  border-color: #059669;
  box-shadow: 0 0 8px rgba(63, 91, 217, 0.3);
}

.expiry-dropdown option {
  background: #ffffff;
  color: #1d2438;
}

.esc-hint {
  color: #5c6478;
  font-size: 0.85rem;
  font-style: italic;
  background: #ffffff;
  padding: 4px 8px;
  border-radius: 6px;
  border: 1px solid rgba(15, 23, 42, 0.08);
}

.options-title {
  display: flex;
  align-items: center;
  gap: 12px;
}

.options-header h3 {
  color: #1d2438;
  margin: 0;
  font-size: 1.5rem;
  font-weight: 600;
}

.data-source-badge {
  background: linear-gradient(135deg, #3f5bd9 0%, #00cc66 100%);
  color: #000;
  padding: 4px 10px;
  border-radius: 12px;
  font-size: 0.75rem;
  font-weight: 600;
  text-transform: uppercase;
  letter-spacing: 0.5px;
  box-shadow: 0 2px 8px rgba(63, 91, 217, 0.3);
}

.close-btn {
  background: none;
  border: none;
  color: #1d2438;
  font-size: 1.5rem;
  cursor: pointer;
  padding: 5px;
  border-radius: 50%;
  transition: all 0.3s ease;
}

.close-btn:hover {
  background: #ffffff;
  transform: rotate(90deg);
}

.options-content {
  padding: 30px;
  max-height: 60vh;
  overflow-y: auto;
}

/* Side-by-Side Options Layout */
.options-comparison {
  display: grid;
  grid-template-columns: 1fr 120px 1fr;
  gap: 20px;
  align-items: start;
}

.options-column {
  display: flex;
  flex-direction: column;
}

.options-list {
  display: flex;
  flex-direction: column;
  gap: 8px;
  max-height: 50vh;
  overflow-y: auto;
}

.option-row {
  background: #ffffff;
  border-radius: 8px;
  padding: 12px;
  border: 1px solid rgba(15, 23, 42, 0.08);
  transition: all 0.3s ease;
  cursor: pointer;
}

.option-row:hover {
  transform: translateY(-1px);
  box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2);
}

.option-row.call-option {
  border-left: 3px solid #00ff88;
}

.option-row.call-option:hover {
  border-color: #059669;
  box-shadow: 0 4px 15px rgba(63, 91, 217, 0.2);
}

.option-row.put-option {
  border-left: 3px solid #ff4444;
}

.option-row.put-option:hover {
  border-color: #ff4444;
  box-shadow: 0 4px 15px rgba(255, 68, 68, 0.2);
}

/* Strike Column */
.strike-column {
  display: flex;
  flex-direction: column;
  align-items: center;
}

.strike-list {
  display: flex;
  flex-direction: column;
  gap: 8px;
  max-height: 50vh;
  overflow-y: auto;
  width: 100%;
}

.strike-row {
  background: #ffffff;
  border-radius: 8px;
  padding: 12px 8px;
  border: 1px solid rgba(15, 23, 42, 0.08);
  text-align: center;
  transition: all 0.3s ease;
}

.strike-price {
  font-size: 1rem;
  font-weight: 600;
  color: #1d2438;
  margin-bottom: 4px;
}

.strike-indicator {
  font-size: 0.7rem;
  font-weight: 500;
  padding: 2px 6px;
  border-radius: 4px;
  text-transform: uppercase;
}

.strike-indicator.itm {
  background: rgba(63, 91, 217, 0.2);
  color: #059669;
  border: 1px solid rgba(63, 91, 217, 0.3);
}

.strike-indicator.otm {
  background: rgba(255, 68, 68, 0.2);
  color: #ff4444;
  border: 1px solid rgba(255, 68, 68, 0.3);
}

.strike-indicator.atm {
  background: rgba(0, 212, 255, 0.2);
  color: #00d4ff;
  border: 1px solid rgba(0, 212, 255, 0.3);
}

/* Section Titles */
.strike-title {
  color: #00d4ff;
  border-color: #00d4ff;
}

.options-section {
  margin-bottom: 40px;
}

.section-title {
  display: flex;
  align-items: center;
  gap: 10px;
  font-size: 1.2rem;
  font-weight: 600;
  margin-bottom: 20px;
  padding-bottom: 10px;
  border-bottom: 2px solid;
}

.call-title {
  color: #059669;
  border-color: #059669;
}

.put-title {
  color: #ff4444;
  border-color: #ff4444;
}

.options-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
  gap: 15px;
}

.option-card {
  background: #ffffff;
  border-radius: 12px;
  padding: 20px;
  border: 1px solid rgba(15, 23, 42, 0.08);
  transition: all 0.3s ease;
  cursor: pointer;
}

.option-card:hover {
  transform: translateY(-2px);
  box-shadow: 0 8px 25px rgba(0, 0, 0, 0.3);
}

.call-option {
  border-left: 4px solid #00ff88;
}

.call-option:hover {
  border-color: #059669;
  box-shadow: 0 8px 25px rgba(63, 91, 217, 0.2);
}

.put-option {
  border-left: 4px solid #ff4444;
}

.put-option:hover {
  border-color: #ff4444;
  box-shadow: 0 8px 25px rgba(255, 68, 68, 0.2);
}

.option-strike {
  font-size: 1.1rem;
  font-weight: 600;
  color: #1d2438;
  margin-bottom: 8px;
}

.option-price {
  font-size: 1.3rem;
  font-weight: 700;
  color: #00d4ff;
  margin-bottom: 12px;
}

.option-details {
  display: flex;
  justify-content: space-between;
  margin-bottom: 12px;
  font-size: 0.9rem;
  color: #5c6478;
}

.option-greeks {
  font-size: 0.8rem;
  color: #5c6478;
}

.greeks-row {
  display: flex;
  justify-content: space-between;
  margin-bottom: 4px;
}

.greek {
  padding: 2px 6px;
  background: #ffffff;
  border-radius: 4px;
  font-family: 'Courier New', monospace;
}

/* Scrollbar styling */
.options-content::-webkit-scrollbar {
  width: 8px;
}

.options-content::-webkit-scrollbar-track {
  background: #ffffff;
  border-radius: 4px;
}

.options-content::-webkit-scrollbar-thumb {
  background: #ffffff;
  border-radius: 4px;
}

.options-content::-webkit-scrollbar-thumb:hover {
  background: #ffffff;
}

/* Mobile Responsive */
@media (max-width: 768px) {
  .options-modal {
    width: 95%;
    max-height: 85vh;
  }
  
  .options-header {
    padding: 15px 20px;
  }
  
  .options-content {
    padding: 20px;
  }
  
  .options-grid {
    grid-template-columns: 1fr;
    gap: 12px;
  }
  
  .option-card {
    padding: 15px;
  }
  
  .header-actions {
    gap: 10px;
  }
  
  .esc-hint {
    font-size: 0.75rem;
    padding: 3px 6px;
  }
  
  .options-search {
    width: 150px;
    font-size: 0.8rem;
  }
  
  .options-comparison {
    grid-template-columns: 1fr;
    gap: 15px;
  }
  
  .strike-column {
    order: -1;
  }
  
  .strike-list {
    flex-direction: row;
    overflow-x: auto;
    overflow-y: hidden;
    max-height: none;
    padding-bottom: 10px;
  }
  
  .strike-row {
    min-width: 80px;
    flex-shrink: 0;
  }
}

/* Angel One Style Options Table */
.angel-options-container {
  width: 100%;
  overflow-x: auto;
}

.options-table {
  width: 100%;
  border-collapse: collapse;
  background: #1f2937;
  border-radius: 0.5rem;
  overflow: hidden;
  box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
}

.options-header {
  display: grid;
  grid-template-columns: 1fr 120px 1fr;
  background: #374151;
  border-bottom: 2px solid #4b5563;
}

.header-cell {
  padding: 1rem 0.75rem;
  text-align: center;
  border-right: 1px solid #4b5563;
}

.header-cell:last-child {
  border-right: none;
}

.section-label {
  font-weight: 600;
  font-size: 0.875rem;
  color: #f3f4f6;
  margin-bottom: 0.5rem;
}

.sub-headers {
  display: flex;
  justify-content: space-between;
  gap: 0.5rem;
}

.sub-header {
  font-size: 0.75rem;
  color: #9ca3af;
  font-weight: 500;
}

.strike-section .section-label {
  color: #b45309;
}

.options-body {
  display: flex;
  flex-direction: column;
}

.option-row {
  display: grid;
  grid-template-columns: 1fr 120px 1fr;
  border-bottom: 1px solid #374151;
  transition: background-color 0.2s ease;
}

.option-row:hover {
  background: #374151;
}

.option-row:last-child {
  border-bottom: none;
}

.cell {
  padding: 0.75rem;
  text-align: center;
  border-right: 1px solid #374151;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 0.25rem;
}

.cell:last-child {
  border-right: none;
}

.strike-section {
  background: #1f2937;
}

.strike-price {
  font-weight: 600;
  color: #b45309;
  font-size: 0.875rem;
}

.call-section, .put-section {
  display: flex;
  flex-direction: column;
  gap: 0.25rem;
}

.call-change, .put-change {
  font-weight: 500;
  font-size: 0.8rem;
}

.call-change.positive, .put-change.positive {
  color: #10b981;
}

.call-change.negative, .put-change.negative {
  color: #ef4444;
}

.call-change:not(.positive):not(.negative), 
.put-change:not(.positive):not(.negative) {
  color: #9ca3af;
}

.call-ltp, .put-ltp {
  color: #f3f4f6;
  font-weight: 500;
  font-size: 0.875rem;
}

.call-ltp-with-actions, .put-ltp-with-actions {
  display: flex;
  flex-direction: column;
  gap: 0.25rem;
  width: 100%;
}

.action-buttons {
  display: flex;
  gap: 4px;
  justify-content: center;
  margin-top: 0.25rem;
}

.action-btn {
  width: 20px;
  height: 20px;
  border-radius: 3px;
  border: none;
  cursor: pointer;
  font-size: 0.7rem;
  font-weight: 600;
  display: flex;
  align-items: center;
  justify-content: center;
  transition: all 0.2s ease;
}

.action-btn.buy-btn {
  background: #10b981;
  color: #1d2438;
}

.action-btn.buy-btn:hover {
  background: #059669;
}

.action-btn.sell-btn {
  background: #ef4444;
  color: #1d2438;
}

.action-btn.sell-btn:hover {
  background: #dc2626;
}
.mg-sm-tabs {
  display: inline-flex;
  background: #e2e8f0;
  padding: 3px;
  border-radius: 10px;
  gap: 3px;
}
.mg-sm-tab {
  border: none;
  background: transparent;
  color: #475569;
  font-size: 12px;
  font-weight: 700;
  padding: 6px 11px;
  border-radius: 8px;
  cursor: pointer;
  display: inline-flex;
  align-items: center;
  gap: 5px;
}
.mg-sm-tab.active {
  background: #ffffff;
  color: #2563eb;
  box-shadow: 0 1px 4px rgba(15, 23, 42, 0.1);
}
</style>
