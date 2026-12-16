<template>
  <div class="orders-container gt-ord-app">
    <div class="gt-ord-shell">
      <!-- Angel One / Groww Portfolio Hero -->
      <div class="gt-ord-hero">
        <div class="gt-ord-hero-top">
          <div>
            <div class="gt-ord-eyebrow">
              PORTFOLIO &amp; ORDERS
              <span v-if="wsConnected" class="gt-ord-live-dot">● LIVE WS</span>
              <span v-else class="gt-ord-live-dot gt-ord-live-dot--poll">● POLL</span>
            </div>
            <div class="gt-ord-net-label">Overall P&amp;L (Realized + Live)</div>
            <div class="gt-ord-net-val" :class="totalCombinedPnL >= 0 ? 'is-up' : 'is-down'">
              {{ totalCombinedPnL >= 0 ? '+' : '-' }}{{ Math.abs(totalCombinedPnL || 0).toLocaleString('en-IN', { maximumFractionDigits: 2 }) }}
            </div>
          </div>
          <button type="button" class="gt-ord-refresh" @click="loadOrders(false)" :disabled="loading || initialLoading" title="Refresh orders">
            <i class="fas fa-rotate" :class="{ 'fa-spin': loading || initialLoading }"></i>
          </button>
        </div>

        <div class="gt-ord-kpis">
          <div class="gt-ord-kpi">
            <span>Orders</span>
            <strong>{{ totalOrders }}</strong>
          </div>
          <div class="gt-ord-kpi">
            <span>Profit</span>
            <strong class="is-up">+{{ (displayTotalProfit || 0).toLocaleString('en-IN', { maximumFractionDigits: 2 }) }}</strong>
          </div>
          <div class="gt-ord-kpi">
            <span>Loss</span>
            <strong class="is-down">-{{ Math.abs(displayTotalLoss || 0).toLocaleString('en-IN', { maximumFractionDigits: 2 }) }}</strong>
          </div>
          <div class="gt-ord-kpi">
            <span>Live P&amp;L</span>
            <strong :class="totalLiveUnrealizedPnL >= 0 ? 'is-up' : 'is-down'">
              {{ totalLiveUnrealizedPnL >= 0 ? '+' : '-' }}{{ Math.abs(totalLiveUnrealizedPnL || 0).toLocaleString('en-IN', { maximumFractionDigits: 2 }) }}
            </strong>
          </div>
        </div>
      </div>

      <!-- Filter Chips (Groww / Angel One style) -->
      <div class="gt-ord-tabs">
        <button
          v-for="tab in [
            { id: 'today', label: 'Today (' + todayOrdersCount + ')' },
            { id: 'open', label: 'Active' },
            { id: 'history', label: 'History' },
            { id: 'profit', label: 'Profit' },
            { id: 'loss', label: 'Loss' }
          ]"
          :key="tab.id"
          type="button"
          class="gt-ord-tab"
          :class="{ active: selectedTab === tab.id }"
          @click="selectedTab = tab.id"
        >
          {{ tab.label }}
        </button>
      </div>

      <!-- Initial load only — never blank the list on live P&L ticks -->
      <div v-if="initialLoading" class="gt-ord-empty">
        <i class="fas fa-spinner fa-spin"></i>
        <p>Loading your orders...</p>
      </div>

      <!-- Empty State -->
      <div v-else-if="tabFilteredOrders.length === 0" class="gt-ord-empty">
        <i class="fas fa-chart-line"></i>
        <h4>No orders found</h4>
        <p>Orders matching this filter will appear here</p>
      </div>

      <!-- Angel One / Groww Order Cards — stay mounted; P&L/LTP update in place -->
      <div v-else class="gt-ord-list">
        <div
          v-for="order in tabFilteredOrders"
          :key="order.id"
          class="gt-ord-card"
          style="cursor: pointer;"
          @click="selectedOrder = order"
          :class="{
            'is-profit': order.status === 'CLOSED' && calculateTradePnL(order) > 0,
            'is-loss': order.status === 'CLOSED' && calculateTradePnL(order) < 0
          }"
        >
          <!-- Row 1: Badges + Symbol + P&L / Status -->
          <div class="gt-ord-card-top">
            <div class="gt-ord-left">
              <div class="gt-ord-badges">
                <span class="gt-ord-side" :class="order.type.toLowerCase()">{{ order.type }}</span>
                <span v-if="order.optionType" class="gt-ord-opt" :class="order.optionType.toLowerCase()">{{ order.optionType }}</span>
                <span class="gt-ord-exch">{{ order.exchange }}</span>
                <span v-if="isAiManagedOrder(order)" class="gt-ord-ai">AI</span>
              </div>
              <div class="gt-ord-sym">{{ order.symbol }}</div>
            </div>

            <div class="gt-ord-right">
              <div
                v-if="order.status === 'CLOSED' && order.executedPrice && order.totalAmount"
                class="gt-ord-pnl"
                :class="calculateTradePnL(order) >= 0 ? 'is-up' : 'is-down'"
              >
                {{ calculateTradePnL(order) >= 0 ? '+' : '-' }}{{ Math.abs(calculateTradePnL(order)).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) }}
              </div>
              <div
                v-else-if="(order.status === 'COMPLETED' || order.status === 'EXECUTED') && getLiveOrderPnL(order) !== null"
                class="gt-ord-pnl"
                :class="getLiveOrderPnL(order) >= 0 ? 'is-up' : 'is-down'"
              >
                {{ getLiveOrderPnL(order) >= 0 ? '+' : '-' }}{{ Math.abs(getLiveOrderPnL(order)).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) }}
              </div>
              <span class="gt-ord-status" :class="order.status.toLowerCase()">
                {{ order.status }}
              </span>
            </div>
          </div>

          <!-- Row 2: Compact 3-col Metrics -->
          <div class="gt-ord-metrics">
            <div class="gt-ord-m">
              <span>Qty (Lots)</span>
              <strong>{{ order.lot_size }} × {{ order.quantity }}</strong>
            </div>
            <div class="gt-ord-m">
              <span>Buy Price</span>
              <strong>{{ Number(order.unit_price || 0).toFixed(2) }}</strong>
            </div>
            <div class="gt-ord-m">
              <span>Invested</span>
              <strong>{{ Number(order.totalAmount || (order.quantity * order.price) || 0).toLocaleString('en-IN', { maximumFractionDigits: 0 }) }}</strong>
            </div>
          </div>

          <!-- Row 3: Footer (LTP/Exit + Quick Exit button for active orders) -->
          <div class="gt-ord-foot">
            <span v-if="order.status === 'CLOSED' && order.exit_unit_price">
              Exit: <strong>{{ order.exit_unit_price }}</strong>
            </span>
            <span v-else-if="getOrderMarkPrice(order) !== null">
              LTP: <strong>{{ Number(getOrderMarkPrice(order)).toFixed(2) }}</strong>
            </span>
            <span v-else>
              Strike: <strong>{{ Number(order.price || 0).toFixed(2) }}</strong>
            </span>
            <button
              v-if="canUserExitOrder(order)"
              type="button"
              class="gt-ord-card-exit"
              :disabled="exitingOrder || !isMarketOpen"
              @click.stop="exitUserOrder(order)"
            >
              <i class="fas" :class="!isMarketOpen ? 'fa-lock' : (exitingOrder ? 'fa-spinner fa-spin' : 'fa-right-from-bracket')"></i>
              {{ !isMarketOpen ? 'Market Closed' : (exitingOrder ? 'Exiting...' : 'Exit') }}
            </button>
            <span v-else-if="isAiManagedOpenOrder(order)" class="gt-ord-ai-note">
              Managed by AI
            </span>
            <span v-else><i class="fas fa-clock"></i> {{ formatTime(order.executedAt || order.timestamp) }}</span>
          </div>
          <div v-if="isAiManagedOpenOrder(order)" class="gt-ord-ai-banner">
            This order was placed by AI. Manual exit is unavailable. The position will be closed automatically once the AI strategy books a profit.
          </div>
        </div>
      </div>
    </div>

    <!-- Mobile App Order Details Sheet -->
    <div v-if="selectedOrder" class="gt-od-overlay" @click.self="selectedOrder = null">
      <div class="gt-od-sheet">
        <div class="gt-od-head">
          <div>
            <div class="gt-od-badges">
              <span class="gt-ord-side" :class="selectedOrder.type.toLowerCase()">{{ selectedOrder.type }}</span>
              <span v-if="selectedOrder.optionType" class="gt-ord-opt" :class="selectedOrder.optionType.toLowerCase()">{{ selectedOrder.optionType }}</span>
              <span class="gt-od-exch">{{ selectedOrder.exchange }}</span>
              <span v-if="isAiManagedOrder(selectedOrder)" class="gt-ord-ai">AI</span>
            </div>
            <h3 class="gt-od-sym">{{ selectedOrder.symbol }}</h3>
          </div>
          <button type="button" class="gt-od-close" @click="selectedOrder = null">
            <i class="fas fa-times"></i>
          </button>
        </div>

        <div class="gt-od-body">
          <!-- Highlight Banner: realized (closed) or live P&L (open) -->
          <div
            v-if="selectedOrder.status === 'CLOSED' && selectedOrder.executedPrice && selectedOrder.totalAmount"
            class="gt-od-pnl-box"
            :class="calculateTradePnL(selectedOrder) >= 0 ? 'is-up' : 'is-down'"
          >
            <span>Realized P&amp;L</span>
            <strong>
              {{ calculateTradePnL(selectedOrder) >= 0 ? '+' : '-' }}{{ Math.abs(calculateTradePnL(selectedOrder)).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) }}
            </strong>
          </div>
          <div
            v-else-if="(selectedOrder.status === 'COMPLETED' || selectedOrder.status === 'EXECUTED') && getLiveOrderPnL(selectedOrder) !== null"
            class="gt-od-pnl-box"
            :class="getLiveOrderPnL(selectedOrder) >= 0 ? 'is-up' : 'is-down'"
          >
            <span>Live P&amp;L</span>
            <strong>
              {{ getLiveOrderPnL(selectedOrder) >= 0 ? '+' : '-' }}{{ Math.abs(getLiveOrderPnL(selectedOrder)).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) }}
            </strong>
          </div>
          <div v-else class="gt-od-pnl-box is-blue">
            <span>Total Invested</span>
            <strong>{{ Number(selectedOrder.totalAmount || (selectedOrder.quantity * selectedOrder.price) || 0).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) }}</strong>
          </div>

          <!-- Detail Rows -->
          <div class="gt-od-rows">
            <div class="gt-od-row">
              <span>Order ID</span>
              <strong>#{{ selectedOrder.id }}</strong>
            </div>
            <div class="gt-od-row">
              <span>Status</span>
              <span class="gt-ord-status" :class="selectedOrder.status.toLowerCase()">{{ selectedOrder.status }}</span>
            </div>
            <div class="gt-od-row">
              <span>Lots × Qty</span>
              <strong>{{ selectedOrder.lot_size }} × {{ selectedOrder.quantity }}</strong>
            </div>
            <div class="gt-od-row">
              <span>Buying Price</span>
              <strong>{{ Number(selectedOrder.unit_price || 0).toFixed(2) }}</strong>
            </div>
            <div
              v-if="(selectedOrder.status === 'COMPLETED' || selectedOrder.status === 'EXECUTED') && getOrderMarkPrice(selectedOrder) !== null"
              class="gt-od-row"
            >
              <span>LTP (Mark)</span>
              <strong>{{ Number(getOrderMarkPrice(selectedOrder)).toFixed(2) }}</strong>
            </div>
            <div
              v-if="(selectedOrder.status === 'COMPLETED' || selectedOrder.status === 'EXECUTED') && getLiveOrderPnL(selectedOrder) !== null"
              class="gt-od-row"
            >
              <span>Live P&amp;L</span>
              <strong :class="getLiveOrderPnL(selectedOrder) >= 0 ? 'is-up' : 'is-down'">
                {{ getLiveOrderPnL(selectedOrder) >= 0 ? '+' : '-' }}{{ Math.abs(getLiveOrderPnL(selectedOrder)).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) }}
              </strong>
            </div>
            <div class="gt-od-row">
              <span>Strike Price</span>
              <strong>{{ Number(selectedOrder.price || 0).toFixed(2) }}</strong>
            </div>
            <div class="gt-od-row">
              <span>Total Amount</span>
              <strong>{{ Number(selectedOrder.totalAmount || (selectedOrder.quantity * selectedOrder.price) || 0).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) }}</strong>
            </div>
            <div v-if="selectedOrder.status === 'CLOSED' && selectedOrder.exit_unit_price" class="gt-od-row">
              <span>Selling / Exit Price</span>
              <strong>{{ selectedOrder.exit_unit_price }}</strong>
            </div>
            <div class="gt-od-row">
              <span>Placed At</span>
              <strong>{{ formatTime(selectedOrder.timestamp) }}</strong>
            </div>
            <div v-if="selectedOrder.status === 'CLOSED' && selectedOrder.executedAt" class="gt-od-row">
              <span>Closed At</span>
              <strong>{{ formatTime(selectedOrder.executedAt) }}</strong>
            </div>
          </div>

          <div v-if="isAiManagedOpenOrder(selectedOrder)" class="gt-od-ai-banner">
            This order was placed by AI. Manual exit is unavailable. The position will be closed automatically once the AI strategy books a profit.
          </div>

          <div v-else-if="canUserExitOrder(selectedOrder)" class="gt-od-exit-box">
            <button
              type="button"
              class="gt-od-exit-btn"
              :disabled="exitingOrder || !isMarketOpen"
              @click="exitUserOrder(selectedOrder)"
            >
              <i class="fas" :class="!isMarketOpen ? 'fa-lock' : (exitingOrder ? 'fa-spinner fa-spin' : 'fa-right-from-bracket')"></i>
              {{ !isMarketOpen ? 'Market Closed' : (exitingOrder ? 'Exiting Trade...' : 'Exit Trade Now') }}
            </button>
          </div>

          <button type="button" class="gt-od-done" @click="selectedOrder = null">
            Close
          </button>
        </div>
      </div>
    </div>

    <!-- Place Order Modal -->
    <b-modal
      v-model="showPlaceOrderModal"
      title="Place Order"
      centered
      size="lg"
      hide-footer
      modal-class="place-order-modal"
    >
      <div class="place-order-content">
        <div class="order-form">
          <!-- Stock Selection -->
          <div class="form-group">
            <label class="form-label">Select Stock</label>
            <div class="stock-search-wrapper">
              <i class="fas fa-search search-icon"></i>
              <input
                type="text"
                v-model="orderForm.stockSearch"
                placeholder="Search stock symbol or name..."
                class="stock-search-input"
                @input="searchStocks"
              />
            </div>
            <div v-if="stockSearchResults.length > 0" class="search-results">
              <div 
                v-for="stock in stockSearchResults" 
                :key="stock.symbol"
                class="search-result-item"
                @click="selectStock(stock)"
              >
                <div class="result-info">
                  <div class="result-symbol">{{ stock.symbol }}</div>
                  <div class="result-name">{{ stock.name }}</div>
                </div>
                <div class="result-price">{{ stock.price.toFixed(2) }}</div>
              </div>
            </div>
          </div>

          <!-- Order Type -->
          <div class="form-row">
            <div class="form-group">
              <label class="form-label">Order Type</label>
              <div class="radio-group">
                <label class="radio-option">
                  <input type="radio" v-model="orderForm.type" value="BUY" />
                  <span class="radio-label buy">BUY</span>
                </label>
                <label class="radio-option">
                  <input type="radio" v-model="orderForm.type" value="SELL" />
                  <span class="radio-label sell">SELL</span>
                </label>
              </div>
            </div>
            <div class="form-group">
              <label class="form-label">Product Type</label>
              <select v-model="orderForm.product" class="form-select">
                <option value="CNC">CNC (Cash & Carry)</option>
                <option value="MIS">MIS (Intraday)</option>
                <option value="NRML">NRML (Normal)</option>
              </select>
            </div>
          </div>

          <!-- Quantity and Price -->
          <div class="form-row">
            <div class="form-group">
              <label class="form-label">Quantity</label>
              <input
                type="number"
                v-model="orderForm.quantity"
                placeholder="Enter quantity"
                class="form-input"
                min="1"
              />
            </div>
            <div class="form-group">
              <label class="form-label">Price</label>
              <input
                type="number"
                v-model="orderForm.price"
                placeholder="Enter price"
                class="form-input"
                step="0.01"
              />
            </div>
          </div>

          <!-- Order Value -->
          <div class="order-summary">
            <div class="summary-row">
              <span class="summary-label">Order Value:</span>
              <span class="summary-value">{{ orderValue.toFixed(2) }}</span>
            </div>
            <div class="summary-row">
              <span class="summary-label">Brokerage (20):</span>
              <span class="summary-value">20.00</span>
            </div>
            <div class="summary-row total">
              <span class="summary-label">Total Amount:</span>
              <span class="summary-value">{{ (orderValue + 20).toFixed(2) }}</span>
            </div>
          </div>
        </div>

        <!-- Modal Actions -->
        <div class="modal-actions">
          <button class="btn-cancel" @click="closeOrderModal">
            <i class="fas fa-times"></i>
            Cancel
          </button>
          <button class="btn-place-order" @click="placeOrder" :disabled="!canPlaceOrder">
            <i class="fas fa-check"></i>
            Place Order
          </button>
        </div>
      </div>
    </b-modal>

    <!-- Bottom App Bar -->
    <BottomAppBar />
  </div>
</template>

<script>
import axios from '@/axios';
import Swal from 'sweetalert2';

export default {
  name: 'UserOrders',
  data() {
    return {
      selectedTab: 'today',
      selectedOrder: null,
      exitingOrder: false,
      isMarketOpen: false,
      livePriceMap: {},
      // Option premium + P&L from backend (never use index spot for options)
      livePnLByOrderId: {},
      optionLtpByOrderId: {},
      livePnLInterval: null,
      orderSyncInterval: null,
      wsPingInterval: null,
      livePnLFetchInFlight: false,
      livePnLLastFetchAt: 0,
      wsConnected: false,
      marketWs: null,
      wsReconnectTimer: null,
      loading: false,
      initialLoading: true,

      showPlaceOrderModal: false,
      showDetailedAnalysis: false,
      orders: [],
      orderForm: {
        stockSearch: '',
        selectedStock: null,
        type: 'BUY',
        product: 'CNC',
        quantity: 1,
        price: 0
      },
      stockSearchResults: [],
      availableStocks: [
        { symbol: 'RELIANCE', name: 'Reliance Industries Ltd', price: 2456.75 },
        { symbol: 'TCS', name: 'Tata Consultancy Services', price: 3678.45 },
        { symbol: 'INFY', name: 'Infosys Limited', price: 1567.80 },
        { symbol: 'HDFC', name: 'HDFC Bank Limited', price: 1678.90 },
        { symbol: 'WIPRO', name: 'Wipro Limited', price: 456.78 },
        { symbol: 'MARUTI', name: 'Maruti Suzuki India Ltd', price: 9876.54 },
        { symbol: 'ICICIBANK', name: 'ICICI Bank Ltd', price: 987.65 }
      ],
      autoRefreshInterval: null
    };
  },
  computed: {
    totalLiveUnrealizedPnL() {
      return (this.orders || []).reduce((sum, o) => {
        if (o.status !== 'COMPLETED' && o.status !== 'EXECUTED') return sum;
        const p = this.getLiveOrderPnL(o);
        return sum + (p !== null ? p : 0);
      }, 0);
    },
    totalCombinedPnL() {
      return Number(this.overallPnL || 0) + Number(this.totalLiveUnrealizedPnL || 0);
    },
    todayOrdersCount() {
      const todayKey = new Date().toDateString();
      return (this.filteredOrders || []).filter((o) => {
        const st = (o.status || '').toUpperCase();
        if (st !== 'CLOSED' && st !== 'CANCELLED') return true;
        const dt = new Date(o.executedAt || o.timestamp || 0);
        return dt.toDateString() === todayKey;
      }).length;
    },
    tabFilteredOrders() {
      const list = [...(this.filteredOrders || [])];
      const todayKey = new Date().toDateString();
      const rank = (s) => {
        const st = (s || '').toUpperCase();
        if (st === 'EXECUTED' || st === 'COMPLETED' || st === 'PENDING') return 0;
        if (st === 'CLOSED') return 1;
        return 2;
      };
      list.sort((a, b) => {
        const diff = rank(a.status) - rank(b.status);
        if (diff !== 0) return diff;
        return new Date(b.timestamp || 0) - new Date(a.timestamp || 0);
      });
      if (this.selectedTab === 'today') {
        return list.filter((o) => {
          const st = (o.status || '').toUpperCase();
          if (st !== 'CLOSED' && st !== 'CANCELLED') return true;
          const dt = new Date(o.executedAt || o.timestamp || 0);
          return dt.toDateString() === todayKey;
        });
      }
      if (this.selectedTab === 'open') {
        return list.filter(o => o.status !== 'CLOSED' && o.status !== 'CANCELLED');
      }
      if (this.selectedTab === 'history') {
        return list.filter(o => o.status === 'CLOSED' || o.status === 'CANCELLED');
      }
      if (this.selectedTab === 'profit') {
        return list.filter(o => o.status === 'CLOSED' && this.calculateTradePnL(o) > 0);
      }
      if (this.selectedTab === 'loss') {
        return list.filter(o => o.status === 'CLOSED' && this.calculateTradePnL(o) < 0);
      }
      return list;
    },
        filteredOrders() {
      return this.orders;
    },
    totalOrders() {
      return this.orders.length;
    },
    pendingOrders() {
      return this.orders.filter(order => order.status === 'PENDING').length;
    },
    executedOrders() {
      return this.orders.filter(order => order.status === 'CLOSED').length;
    },
    cancelledOrders() {
      return this.orders.filter(order => order.status === 'CANCELLED').length;
    },
    
    // P&L Analysis Computed Properties
    closedTrades() {
      return this.orders.filter(order => order.status === 'CLOSED' && order.executedPrice && order.totalAmount);
    },
    
    profitableTrades() {
      return this.closedTrades.filter(trade => this.calculateTradePnL(trade) > 0);
    },
    
    lossTrades() {
      return this.closedTrades.filter(trade => this.calculateTradePnL(trade) < 0);
    },
    
    totalProfit() {
      return this.profitableTrades.reduce((sum, trade) => sum + this.calculateTradePnL(trade), 0);
    },
    
    totalLoss() {
      return this.lossTrades.reduce((sum, trade) => sum + this.calculateTradePnL(trade), 0);
    },

    // Include open-trade live P&L so BANKNIFTY etc. show in Profit/Loss chips
    displayTotalProfit() {
      const liveUp = Math.max(0, Number(this.totalLiveUnrealizedPnL || 0));
      return Number(this.totalProfit || 0) + liveUp;
    },
    displayTotalLoss() {
      const liveDown = Math.min(0, Number(this.totalLiveUnrealizedPnL || 0));
      return Number(this.totalLoss || 0) + liveDown;
    },
    
    overallPnL() {
      return this.totalProfit + this.totalLoss;
    },
    
    totalInvested() {
      return this.orders.filter(order => order.status === 'CLOSED').reduce((sum, order) => sum + (order.totalAmount || 0), 0);
    },
    
    totalReturn() {
      return this.totalInvested + this.overallPnL;
    },
    
    winRate() {
      if (this.closedTrades.length === 0) return 0;
      return Math.round((this.profitableTrades.length / this.closedTrades.length) * 100);
    },
    
    avgProfitPerTrade() {
      if (this.closedTrades.length === 0) return 0;
      return this.overallPnL / this.closedTrades.length;
    },

    orderValue() {
      return (this.orderForm.quantity || 0) * (this.orderForm.price || 0);
    },
    canPlaceOrder() {
      return this.orderForm.selectedStock && 
             this.orderForm.quantity > 0 && 
             this.orderForm.price > 0 &&
             this.orderForm.type;
    }
  },
  mounted() {
    this.loadOrders(false);
    this.checkMarketStatus();
    this.fetchInitialLivePrices();
    this.connectOrdersWebSocket();
    // WS-first live updates; HTTP poll only as fallback when socket is down
    this.startLiveUpdates();
  },
  beforeUnmount() {
    this.stopLiveUpdates();
    this.disconnectOrdersWebSocket();
  },
  methods: {
    async checkMarketStatus() {
      const pickOpen = (payload) => {
        if (!payload || typeof payload !== 'object') return null;
        if (typeof payload.is_open === 'boolean') return payload.is_open;
        if (typeof payload.is_live === 'boolean') return payload.is_live;
        const st = String(payload.status || payload.market_status || '').toUpperCase();
        if (st === 'OPEN') return true;
        if (st === 'CLOSED' || st === 'POST_CLOSE') return false;
        return null;
      };
      try {
        // Relative to axios baseURL (/api/) — do NOT prefix /api again
        const res = await axios.get('ai-trading/market-status');
        const open = pickOpen(res.data?.data) ?? pickOpen(res.data);
        if (open !== null) {
          this.isMarketOpen = open;
          return;
        }
      } catch (_) { /* fall through */ }
      try {
        const res2 = await axios.get('truedata/market-status');
        const open2 = pickOpen(res2.data?.data) ?? pickOpen(res2.data?.market_status) ?? pickOpen(res2.data);
        if (open2 !== null) {
          this.isMarketOpen = open2;
          return;
        }
      } catch (_) { /* fall through */ }
      // Last resort: IST weekday 9:00–15:45
      try {
        const now = new Date(new Date().toLocaleString('en-US', { timeZone: 'Asia/Kolkata' }));
        const mins = now.getHours() * 60 + now.getMinutes();
        const day = now.getDay();
        this.isMarketOpen = day >= 1 && day <= 5 && mins >= 9 * 60 && mins <= 15 * 60 + 45;
      } catch (_) {
        this.isMarketOpen = false;
      }
    },

    isOptionOrder(order) {
      const t = String(order?.optionType || '').toUpperCase();
      return t && t !== 'STOCK' && t !== 'EQ';
    },

    getLivePrice(symbol) {
      if (!symbol) return null;
      const key = String(symbol).toUpperCase().trim();
      const val = this.livePriceMap[key];
      return val !== undefined && val !== null ? Number(val) : null;
    },

    /** Mark-to-market unit price: option premium for options, spot for stocks */
    getOrderMarkPrice(order) {
      if (!order) return null;
      if (this.isOptionOrder(order)) {
        const fromApi = this.optionLtpByOrderId[order.id] ?? this.optionLtpByOrderId[String(order.id)];
        return fromApi !== undefined && fromApi !== null ? Number(fromApi) : null;
      }
      return this.getLivePrice(order.symbol);
    },

    getLiveOrderPnL(order) {
      if (!order) return null;

      // Prefer server-calculated option P&L (uses option_chains premium, not index)
      if (this.isOptionOrder(order)) {
        const fromApi = this.livePnLByOrderId[order.id] ?? this.livePnLByOrderId[String(order.id)];
        if (fromApi !== undefined && fromApi !== null) {
          return Number(fromApi);
        }
        const optLtp = this.getOrderMarkPrice(order);
        if (optLtp === null) return null;
        const buyPrice = Number(order.unit_price || 0);
        if (!buyPrice) return null;
        const totalQty = (Number(order.lot_size) || 1) * (Number(order.quantity) || 1);
        const diff = (order.type || '').toUpperCase() === 'SELL' ? (buyPrice - optLtp) : (optLtp - buyPrice);
        return Number((diff * totalQty).toFixed(2));
      }

      const ltp = this.getLivePrice(order.symbol);
      if (ltp === null) return null;
      const buyPrice = Number(order.unit_price || order.price || 0);
      if (!buyPrice) return null;
      const totalQty = (Number(order.lot_size) || 1) * (Number(order.quantity) || 1);
      const diff = (order.type || '').toUpperCase() === 'SELL' ? (buyPrice - ltp) : (ltp - buyPrice);
      return Number((diff * totalQty).toFixed(2));
    },

    async fetchLiveOptionPnL(force = false) {
      const now = Date.now();
      // Throttle WS-triggered fetches; interval/force always allowed
      if (!force && this.livePnLFetchInFlight) return;
      if (!force && now - this.livePnLLastFetchAt < 1500) return;
      try {
        const user = JSON.parse(localStorage.getItem('userData') || '{}');
        if (!user.id) return;
        this.livePnLFetchInFlight = true;
        this.livePnLLastFetchAt = now;
        const res = await axios.get(`ai-trading/users/${user.id}/live-pnl`);
        const trades = res.data?.data?.trades || res.data?.trades || [];
        const pnlMap = { ...this.livePnLByOrderId };
        const ltpMap = { ...this.optionLtpByOrderId };
        trades.forEach((t) => {
          if (t?.order_id == null) return;
          const oid = String(t.order_id);
          if (t.live_pnl !== undefined && t.live_pnl !== null) {
            pnlMap[oid] = Number(t.live_pnl);
          }
          if (t.current_option_price !== undefined && t.current_option_price !== null) {
            ltpMap[oid] = Number(t.current_option_price);
          }
        });
        this.livePnLByOrderId = pnlMap;
        this.optionLtpByOrderId = ltpMap;
      } catch (e) {
        // keep last known values — never blank the UI
      } finally {
        this.livePnLFetchInFlight = false;
      }
    },

    applyLiveMarketMap(raw) {
      if (!raw) return;
      const next = { ...this.livePriceMap };
      if (Array.isArray(raw)) {
        raw.forEach((s) => {
          const sym = (s.symbol || s.Symbol || '').toUpperCase().trim();
          const ltp = Number(s.ltp ?? s.LTP ?? s.price ?? 0);
          if (sym && ltp > 0) next[sym] = ltp;
        });
      } else if (typeof raw === 'object') {
        Object.entries(raw).forEach(([k, v]) => {
          const sym = String(v?.symbol || k || '').toUpperCase().trim();
          const ltp = Number(v?.ltp ?? v?.LTP ?? v?.price ?? 0);
          if (sym && ltp > 0) next[sym] = ltp;
        });
      }
      this.livePriceMap = next;
    },

    async fetchInitialLivePrices() {
      try {
        const res = await axios.get('/api/truedata/live-data');
        this.applyLiveMarketMap(res.data?.data || res.data?.stocks || res.data);
      } catch (e) {
        // silent fallback
      }
    },

    optionContractKey(symbol, strike, optionType) {
      const map = {
        'NIFTY 50': 'NIFTY',
        NIFTY50: 'NIFTY',
        'NIFTY BANK': 'BANKNIFTY',
        'BANK NIFTY': 'BANKNIFTY',
      };
      let sym = String(symbol || '').toUpperCase().trim();
      sym = map[sym] || sym;
      let typ = String(optionType || '').toUpperCase().trim();
      if (['CALL', 'C'].includes(typ)) typ = 'CE';
      if (['PUT', 'P'].includes(typ)) typ = 'PE';
      return `${sym}:${Number(strike)}:${typ}`;
    },

    openOptionContracts() {
      return (this.orders || [])
        .filter((o) => {
          const st = String(o.status || '').toUpperCase();
          return (st === 'COMPLETED' || st === 'EXECUTED') && this.isOptionOrder(o);
        })
        .map((o) => this.optionContractKey(o.symbol, o.price, o.optionType));
    },

    subscribeWsOptions() {
      const ws = this.marketWs;
      if (!ws || ws.readyState !== WebSocket.OPEN) return;
      const contracts = this.openOptionContracts();
      const symbols = [...new Set(
        (this.orders || [])
          .filter((o) => {
            const st = String(o.status || '').toUpperCase();
            return st === 'COMPLETED' || st === 'EXECUTED';
          })
          .map((o) => String(o.symbol || '').toUpperCase().trim())
          .filter(Boolean)
      )];
      try {
        if (symbols.length) {
          ws.send(JSON.stringify({ type: 'subscribe', symbols }));
        }
        if (contracts.length) {
          ws.send(JSON.stringify({ type: 'subscribe_options', contracts }));
        }
      } catch (_) { /* ignore */ }
    },

    applyOptionPremiumsFromWs(data) {
      if (!data || typeof data !== 'object') return;
      const ltpMap = { ...this.optionLtpByOrderId };
      const pnlMap = { ...this.livePnLByOrderId };
      (this.orders || []).forEach((order) => {
        if (!this.isOptionOrder(order)) return;
        const st = String(order.status || '').toUpperCase();
        if (st !== 'COMPLETED' && st !== 'EXECUTED') return;
        const key = this.optionContractKey(order.symbol, order.price, order.optionType);
        const row = data[key];
        const ltp = Number(row?.ltp ?? 0);
        if (!ltp || ltp <= 0) return;
        const oid = String(order.id);
        ltpMap[oid] = ltp;
        const buyPrice = Number(order.unit_price || 0);
        if (!buyPrice) return;
        const totalQty = (Number(order.lot_size) || 1) * (Number(order.quantity) || 1);
        const diff = String(order.type || '').toUpperCase() === 'SELL'
          ? (buyPrice - ltp)
          : (ltp - buyPrice);
        pnlMap[oid] = Number((diff * totalQty).toFixed(2));
      });
      this.optionLtpByOrderId = ltpMap;
      this.livePnLByOrderId = pnlMap;
    },

    connectOrdersWebSocket() {
      this.disconnectOrdersWebSocket(false);
      try {
        const wsUrl = window.location.protocol === 'https:'
          ? `wss://${window.location.host}/ws`
          : `ws://${window.location.hostname}:6001`;
        const ws = new WebSocket(wsUrl);
        this.marketWs = ws;
        ws.onopen = () => {
          this.wsConnected = true;
          this.subscribeWsOptions();
          // One seed fetch, then WS owns live option premiums
          this.fetchLiveOptionPnL(true);
        };
        ws.onmessage = (event) => {
          try {
            const payload = JSON.parse(event.data);
            const type = payload?.type || '';

            if (type === 'option_premiums' && payload.data) {
              this.applyOptionPremiumsFromWs(payload.data);
              return;
            }

            if (payload && payload.data && (type === 'market_update' || type === 'market_snapshot' || !type)) {
              // Spot ticks → stock P&L updates instantly (computed from livePriceMap)
              this.applyLiveMarketMap(payload.data);
            }
            if (payload && payload.market_status) {
              const ms = payload.market_status;
              if (typeof ms.is_open === 'boolean') {
                this.isMarketOpen = ms.is_open;
              } else if (typeof ms.is_live === 'boolean') {
                this.isMarketOpen = ms.is_live;
              } else if (ms.status) {
                this.isMarketOpen = String(ms.status).toUpperCase() === 'OPEN';
              }
            }
            if (type === 'pong') return;
          } catch (e) {
            // ignore non-json frames
          }
        };
        ws.onclose = () => {
          this.wsConnected = false;
          if (this.wsReconnectTimer) clearTimeout(this.wsReconnectTimer);
          this.wsReconnectTimer = setTimeout(() => this.connectOrdersWebSocket(), 3500);
        };
        ws.onerror = () => {
          this.wsConnected = false;
        };
      } catch (e) {
        this.wsConnected = false;
      }
    },

    disconnectOrdersWebSocket(clearReconnect = true) {
      if (clearReconnect && this.wsReconnectTimer) {
        clearTimeout(this.wsReconnectTimer);
        this.wsReconnectTimer = null;
      }
      if (this.wsPingInterval) {
        clearInterval(this.wsPingInterval);
        this.wsPingInterval = null;
      }
      if (this.marketWs) {
        try {
          this.marketWs.onclose = null;
          this.marketWs.close();
        } catch (_) { /* ignore */ }
        this.marketWs = null;
      }
      this.wsConnected = false;
    },

    isAiManagedOrder(order) {
      return String(order?.placed_by || '').toLowerCase() === 'ai';
    },
    isAiManagedOpenOrder(order) {
      if (!order || !this.isAiManagedOrder(order)) return false;
      const st = String(order.status || '').toUpperCase();
      return st === 'COMPLETED' || st === 'EXECUTED';
    },
    canUserExitOrder(order) {
      if (!order) return false;
      const st = String(order.status || '').toUpperCase();
      if (st !== 'COMPLETED' && st !== 'EXECUTED') return false;
      return !this.isAiManagedOrder(order);
    },
    async exitUserOrder(order) {
      if (!order || this.exitingOrder) return;
      if (!this.canUserExitOrder(order)) {
        Swal.fire({
          icon: 'info',
          title: 'Managed by AI',
          text: 'This order was placed by AI. Manual exit is unavailable. The position will be closed automatically once the AI strategy books a profit.',
        });
        return;
      }
      if (!this.isMarketOpen) {
        Swal.fire({
          icon: 'info',
          title: 'Market Closed',
          text: 'Exit is only allowed during market hours (9:00 AM – 3:45 PM IST).',
        });
        return;
      }
      const confirm = await Swal.fire({
        title: `Exit ${order.symbol}?`,
        text: `Are you sure you want to exit Order #${order.id} at current market price?`,
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Yes, Exit Trade',
        confirmButtonColor: '#dc2626',
        cancelButtonText: 'Cancel'
      });
      if (!confirm.isConfirmed) return;

      this.exitingOrder = true;
      try {
        const token = localStorage.getItem('access_token');
        // Exit at current option premium (or spot for stocks) — never reuse entry price alone
        await this.fetchLiveOptionPnL();
        const mark = this.getOrderMarkPrice(order);
        const unitPrice = Number(mark ?? order.unit_price ?? 0);
        if (!unitPrice || unitPrice <= 0) {
          Swal.fire('Exit Failed', 'Live option price not available yet. Try again.', 'error');
          return;
        }
        const lotSize = Number(order.lot_size || 1);
        // Backend expects exit_price = unit × lot_size (per qty), then multiplies by quantity
        const res = await axios.post(`ai-trading/orders/${order.id}/exit`, {
          exit_unit_price: unitPrice,
          exit_price: unitPrice * lotSize
        }, {
          headers: { Authorization: `Bearer ${token}` }
        });
        if (res.data && res.data.success) {
          this.selectedOrder = null;
          Swal.fire({
            icon: 'success',
            title: 'Trade Exited!',
            text: res.data.message || 'Order closed successfully.',
            timer: 2000,
            showConfirmButton: false
          });
          await this.loadOrders();
        } else {
          Swal.fire('Exit Failed', res.data?.message || 'Could not exit trade', 'error');
        }
      } catch (err) {
        Swal.fire('Exit Failed', err?.response?.data?.message || 'Could not exit trade', 'error');
      } finally {
        this.exitingOrder = false;
      }
    },
    async loadOrders(showSpinner = true) {
      const isFirstPaint = !this.orders.length;
      try {
        if (showSpinner) {
          this.loading = true;
          if (isFirstPaint) this.initialLoading = true;
        }
        const token = localStorage.getItem('access_token');
        const user = JSON.parse(localStorage.getItem('userData') || '{}');
        
        if (!user.id) {
          if (showSpinner) this.showError('User not found. Please login again.');
          return;
        }
        
        if (!token) {
          if (showSpinner) this.showError('Authentication token not found. Please login again.');
          return;
        }
        
        const response = await axios.get(`ai-trading/user-orders/${user.id}`);

        if (response.data.success) {
          // Transform AI trading orders to match the expected format
          this.orders = response.data.orders.map(order => ({
            id: order.id,
            symbol: order.stock_symbol,
            exchange: 'NSE',
            type: order.action,
            status: order.status === 'COMPLETED' ? 'EXECUTED' : (order.status === 'CLOSED' ? 'CLOSED' : order.status),
            quantity: parseInt(order.quantity),
            lot_size: parseInt(order.lot_size),
            price: parseFloat(order.strike_price),
            executedPrice: order.exit_price ? parseFloat(order.exit_price) : null,
            exit_unit_price: order.exit_unit_price ? parseFloat(order.exit_unit_price) : null,
            unit_price: order.unit_price ? parseFloat(order.unit_price) : null,
            timestamp: new Date(order.created_at),
            executedAt: order.closed_at ? new Date(order.closed_at) : null,
            optionType: order.option_type,
            totalAmount: parseFloat(order.total_amount),
            placed_by: order.placed_by || 'user'
          }));
          await this.fetchLiveOptionPnL(true);
          this.subscribeWsOptions();
        } else if (showSpinner) {
          this.showError(response.data.message || 'Failed to load orders');
        }
      } catch (error) {
        console.error('Error loading orders:', error);
        if (!showSpinner) return;
        
        if (error.response?.status === 401) {
          this.showError('Authentication failed. Please login again.');
        } else if (error.response?.status === 403) {
          this.showError('Access denied. You do not have permission to view orders.');
        } else {
          this.showError('Failed to load orders. Please try again.');
        }
      } finally {
        this.loading = false;
        this.initialLoading = false;
      }
    },

    startLiveUpdates() {
      this.stopLiveUpdates();
      // Keepalive ping so proxies don't drop the socket
      this.wsPingInterval = setInterval(() => {
        const ws = this.marketWs;
        if (ws && ws.readyState === WebSocket.OPEN) {
          try { ws.send(JSON.stringify({ type: 'ping' })); } catch (_) { /* ignore */ }
        }
      }, 20000);
      // HTTP poll ONLY when WebSocket is down (fallback) — ~3s
      this.livePnLInterval = setInterval(() => {
        if (!this.wsConnected) {
          this.fetchLiveOptionPnL(true);
        }
      }, 3000);
      // Silent order list sync (status/new/closed) — no spinner
      this.orderSyncInterval = setInterval(() => this.loadOrders(false), 45000);
    },

    stopLiveUpdates() {
      if (this.livePnLInterval) {
        clearInterval(this.livePnLInterval);
        this.livePnLInterval = null;
      }
      if (this.orderSyncInterval) {
        clearInterval(this.orderSyncInterval);
        this.orderSyncInterval = null;
      }
      if (this.autoRefreshInterval) {
        clearInterval(this.autoRefreshInterval);
        this.autoRefreshInterval = null;
      }
      if (this.wsPingInterval) {
        clearInterval(this.wsPingInterval);
        this.wsPingInterval = null;
      }
    },
    
    showError(message) {
      // Simple error notification - you can enhance this with a proper notification system
      alert(message);
    },

    calculateTradePnL(trade) {
      // Calculate P&L using the same formula as admin: exit_price * quantity - total_amount
      if (!trade.executedPrice || !trade.totalAmount) {
        return 0;
      }
      return (trade.executedPrice * trade.quantity) - trade.totalAmount;
    },

    getStatusIcon(status) {
      switch (status) {
        case 'PENDING': return 'fas fa-clock';
        case 'EXECUTED': return 'fas fa-check-circle';
        case 'CANCELLED': return 'fas fa-times-circle';
        default: return 'fas fa-question-circle';
      }
    },
    formatTime(timestamp) {
      if (!timestamp) return '-';
      return new Date(timestamp).toLocaleString('en-IN', {
        day: '2-digit',
        month: 'short',
      });
    },
    searchStocks() {
      if (this.orderForm.stockSearch.length < 2) {
        this.stockSearchResults = [];
        return;
      }
      
      this.stockSearchResults = this.availableStocks.filter(stock => 
        stock.symbol.toLowerCase().includes(this.orderForm.stockSearch.toLowerCase()) ||
        stock.name.toLowerCase().includes(this.orderForm.stockSearch.toLowerCase())
      ).slice(0, 5);
    },
    selectStock(stock) {
      this.orderForm.selectedStock = stock;
      this.orderForm.stockSearch = stock.symbol;
      this.orderForm.price = stock.price;
      this.stockSearchResults = [];
    },
    placeOrder() {
      if (!this.canPlaceOrder) return;
      
      const newOrder = {
        id: this.orders.length + 1,
        symbol: this.orderForm.selectedStock.symbol,
        exchange: 'NSE',
        type: this.orderForm.type,
        status: 'PENDING',
        quantity: parseInt(this.orderForm.quantity),
        price: parseFloat(this.orderForm.price),
        executedPrice: 0,
        pnl: 0,
        timestamp: new Date(),
        executedAt: null
      };
      
      this.orders.unshift(newOrder);
      this.closeOrderModal();
      
      this.$bvToast.toast(`${this.orderForm.type} order for ${this.orderForm.quantity} ${this.orderForm.selectedStock.symbol} placed successfully`, {
        title: 'Order Placed',
        variant: 'success',
        solid: true
      });
    },
    closeOrderModal() {
      this.showPlaceOrderModal = false;
      this.orderForm = {
        stockSearch: '',
        selectedStock: null,
        type: 'BUY',
        product: 'CNC',
        quantity: 1,
        price: 0
      };
      this.stockSearchResults = [];
    },

  }
};
</script>

<style scoped>
.orders-container {
  min-height: 100vh;
  background: linear-gradient(135deg, #0f0f23 0%, #1a1a2e 50%, #16213e 100%);
  color: white;
  padding-bottom: 100px; /* Space for app bar */
}

/* Header Section */
.orders-header {
  padding: 20px;
  border-bottom: 1px solid rgba(0, 255, 128, 0.2);
}

.header-content {
  display: flex;
  justify-content: space-between;
  align-items: center;
  max-width: 1200px;
  margin: 0 auto;
}

.header-left {
  display: flex;
  align-items: center;
  gap: 16px;
}

.header-icon {
  width: 60px;
  height: 60px;
  background: linear-gradient(135deg, #00ff80 0%, #00d4aa 100%);
  border-radius: 16px;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 24px;
  color: #0f0f23;
}

.page-title {
  font-size: 2rem;
  font-weight: 700;
  margin: 0;
  background: linear-gradient(135deg, #00ff80 0%, #00d4aa 100%);
  -webkit-background-clip: text;
  -webkit-text-fill-color: transparent;
  background-clip: text;
}

.page-subtitle {
  color: #a1a1a1;
  margin: 4px 0 0 0;
  font-size: 1rem;
}

.btn-refresh {
  background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
  color: white;
  border: none;
  padding: 12px 20px;
  border-radius: 12px;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.3s ease;
  display: flex;
  align-items: center;
  gap: 8px;
  margin-right: 12px;
}

.btn-refresh:hover:not(:disabled) {
  transform: translateY(-2px);
  box-shadow: 0 8px 25px rgba(40, 167, 69, 0.3);
}

.btn-refresh:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}

.btn-place-order {
  background: linear-gradient(135deg, #00ff80 0%, #00d4aa 100%);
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

.btn-place-order:hover {
  transform: translateY(-2px);
  box-shadow: 0 8px 25px rgba(0, 255, 128, 0.3);
}



/* Stats Section */
.stats-section {
  padding: 20px;
}

.stats-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
  gap: 16px;
  max-width: 1200px;
  margin: 0 auto;
}

.stat-card {
  background: rgba(255, 255, 255, 0.05);
  border: 1px solid rgba(255, 255, 255, 0.1);
  border-radius: 16px;
  padding: 20px;
  display: flex;
  align-items: center;
  gap: 16px;
  transition: all 0.3s ease;
}

.stat-card:hover {
  background: rgba(255, 255, 255, 0.08);
  transform: translateY(-2px);
}

.stat-icon {
  width: 48px;
  height: 48px;
  background: rgba(0, 255, 128, 0.2);
  border-radius: 12px;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 20px;
  color: #00ff80;
}

.stat-icon.pending {
  background: rgba(255, 193, 7, 0.2);
  color: #ffc107;
}

.stat-icon.executed {
  background: rgba(34, 197, 94, 0.2);
  color: #22c55e;
}

.stat-icon.cancelled {
  background: rgba(239, 68, 68, 0.2);
  color: #ef4444;
}

.stat-value {
  font-size: 1.5rem;
  font-weight: 700;
  color: white;
}

.stat-label {
  color: #a1a1a1;
  font-size: 0.875rem;
}

/* Orders Content */
.orders-content {
  padding: 20px;
  max-width: 1200px;
  margin: 0 auto;
}

/* Empty State */
.empty-state {
  text-align: center;
  padding: 60px 20px;
}

.empty-icon {
  font-size: 4rem;
  color: #a1a1a1;
  margin-bottom: 20px;
}

.empty-title {
  font-size: 1.5rem;
  font-weight: 600;
  margin-bottom: 8px;
  color: white;
}

.empty-subtitle {
  color: #a1a1a1;
  margin-bottom: 24px;
}

.btn-primary {
  background: linear-gradient(135deg, #00ff80 0%, #00d4aa 100%);
  color: #0f0f23;
  border: none;
  padding: 12px 24px;
  border-radius: 12px;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.3s ease;
  display: inline-flex;
  align-items: center;
  gap: 8px;
}

.btn-primary:hover {
  transform: translateY(-2px);
  box-shadow: 0 8px 25px rgba(0, 255, 128, 0.3);
}

/* Loading State */
.loading-state {
  text-align: center;
  padding: 60px 20px;
  color: #a1a1a1;
}

.loading-spinner {
  font-size: 2rem;
  margin-bottom: 16px;
}

/* Orders List */
.orders-list {
  display: flex;
  flex-direction: column;
  gap: 16px;
}

.order-card {
  background: rgba(255, 255, 255, 0.05);
  border: 1px solid rgba(255, 255, 255, 0.1);
  border-radius: 16px;
  padding: 20px;
  transition: all 0.3s ease;
  position: relative;
  overflow: hidden;
}

.order-card:hover {
  background: rgba(255, 255, 255, 0.08);
  transform: translateY(-2px);
  box-shadow: 0 8px 32px rgba(0, 0, 0, 0.2);
}

.order-card.buy {
  border-left: 4px solid #22c55e;
}

.order-card.sell {
  border-left: 4px solid #ef4444;
}

.order-header {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  margin-bottom: 16px;
}

.order-main-info {
  display: flex;
  align-items: center;
  gap: 16px;
}

.stock-symbol {
  font-size: 1.25rem;
  font-weight: 700;
  margin: 0;
  color: white;
}

.stock-exchange {
  background: rgba(0, 255, 128, 0.2);
  color: #00ff80;
  padding: 2px 8px;
  border-radius: 4px;
  font-size: 0.75rem;
  font-weight: 500;
}

.order-type-badge {
  padding: 4px 12px;
  border-radius: 8px;
  font-size: 0.875rem;
  font-weight: 600;
}

.order-type-badge.buy {
  background: rgba(34, 197, 94, 0.2);
  color: #22c55e;
}

.order-type-badge.sell {
  background: rgba(239, 68, 68, 0.2);
  color: #ef4444;
}

.order-status {
  text-align: right;
}

.status-badge {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding: 6px 12px;
  border-radius: 8px;
  font-size: 0.875rem;
  font-weight: 600;
  margin-bottom: 4px;
}

.status-badge.pending {
  background: rgba(255, 193, 7, 0.2);
  color: #ffc107;
}

.status-badge.executed {
  background: rgba(34, 197, 94, 0.2);
  color: #22c55e;
}

.status-badge.cancelled {
  background: rgba(239, 68, 68, 0.2);
  color: #ef4444;
}

.order-time {
  color: #a1a1a1;
  font-size: 0.75rem;
}

.order-details {
  margin-bottom: 16px;
}

.detail-row {
  display: flex;
  justify-content: space-between;
  margin-bottom: 12px;
}

.detail-group {
  display: flex;
  flex-direction: column;
  gap: 4px;
}

.detail-label {
  color: #a1a1a1;
  font-size: 0.75rem;
  font-weight: 500;
}

.detail-value {
  color: white;
  font-size: 0.875rem;
  font-weight: 600;
}

.detail-value.profit {
  color: #22c55e;
}

.detail-value.loss {
  color: #ef4444;
}

.option-type {
  display: flex;
  align-items: center;
  gap: 4px;
  font-weight: 600;
}

.option-type.call {
  color: #28a745;
}

.option-type.put {
  color: #dc3545;
}

/* P&L Analysis Section */
.pnl-analysis-section {
  background: linear-gradient(135deg, #1a1a2e 0%, #16213e 100%);
  border-radius: 16px;
  padding: 24px;
  margin: 20px;
  border: 1px solid rgba(255, 255, 255, 0.1);
}

.section-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 20px;
}

.section-header h3 {
  color: #ffffff;
  font-size: 1.5rem;
  font-weight: 600;
  margin: 0;
}

.toggle-btn {
  background: rgba(255, 255, 255, 0.1);
  border: 1px solid rgba(255, 255, 255, 0.2);
  color: #ffffff;
  padding: 8px 16px;
  border-radius: 8px;
  cursor: pointer;
  display: flex;
  align-items: center;
  gap: 8px;
  font-size: 14px;
  transition: all 0.3s ease;
}

.toggle-btn:hover {
  background: rgba(255, 255, 255, 0.2);
}

.pnl-summary {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
  gap: 16px;
  margin-bottom: 20px;
}

.pnl-card {
  background: rgba(255, 255, 255, 0.05);
  border-radius: 12px;
  padding: 20px;
  display: flex;
  align-items: center;
  gap: 16px;
  border: 1px solid rgba(255, 255, 255, 0.1);
  transition: all 0.3s ease;
}

.pnl-card:hover {
  background: rgba(255, 255, 255, 0.08);
  transform: translateY(-2px);
}

.pnl-card.profit {
  border-color: rgba(40, 167, 69, 0.3);
  background: rgba(40, 167, 69, 0.1);
}

.pnl-card.loss {
  border-color: rgba(220, 53, 69, 0.3);
  background: rgba(220, 53, 69, 0.1);
}

.pnl-icon {
  width: 48px;
  height: 48px;
  border-radius: 12px;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 20px;
}

.pnl-card.profit .pnl-icon {
  background: rgba(40, 167, 69, 0.2);
  color: #28a745;
}

.pnl-card.loss .pnl-icon {
  background: rgba(220, 53, 69, 0.2);
  color: #dc3545;
}

.pnl-content {
  flex: 1;
}

.pnl-value {
  font-size: 1.5rem;
  font-weight: 700;
  margin-bottom: 4px;
}

.pnl-card.profit .pnl-value {
  color: #28a745;
}

.pnl-card.loss .pnl-value {
  color: #dc3545;
}

.pnl-label {
  color: #a0a0a0;
  font-size: 14px;
  margin-bottom: 2px;
}

.pnl-count {
  color: #666;
  font-size: 12px;
}

.detailed-analysis {
  background: rgba(255, 255, 255, 0.03);
  border-radius: 12px;
  padding: 20px;
  border: 1px solid rgba(255, 255, 255, 0.1);
}

.analysis-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
  gap: 16px;
}

.analysis-item {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 12px 0;
  border-bottom: 1px solid rgba(255, 255, 255, 0.1);
}

.analysis-item:last-child {
  border-bottom: none;
}

.analysis-label {
  color: #a0a0a0;
  font-size: 14px;
}

.analysis-value {
  color: #ffffff;
  font-weight: 600;
  font-size: 14px;
}

/* Stats Icons */
.stat-icon.profit {
  color: #28a745;
}

.stat-icon.loss {
  color: #dc3545;
}

/* Stats Cards */
.stat-card.profit {
  border-color: rgba(40, 167, 69, 0.3);
  background: rgba(40, 167, 69, 0.1);
}

.stat-card.loss {
  border-color: rgba(220, 53, 69, 0.3);
  background: rgba(220, 53, 69, 0.1);
}

.stat-value.profit {
  color: #28a745;
}

.stat-value.loss {
  color: #dc3545;
}



/* Place Order Modal - Force Dark Theme */
.place-order-modal .modal-dialog {
  max-width: 600px;
  margin: 1.75rem auto;
}

.place-order-modal .modal-content {
  background: #1a1a2e !important;
  border: 1px solid rgba(0, 255, 128, 0.3) !important;
  border-radius: 20px;
  box-shadow: 0 20px 60px rgba(0, 0, 0, 0.8) !important;
  overflow: hidden;
}

.place-order-modal .modal-header {
  background: #1a1a2e !important;
  border-bottom: 1px solid rgba(0, 255, 128, 0.2) !important;
  color: white !important;
  padding: 20px 24px;
  border: none !important;
}

.place-order-modal .modal-body {
  background: #1a1a2e !important;
  color: white !important;
  padding: 0 24px 24px 24px;
  border: none !important;
}

.place-order-modal .modal-title {
  color: white !important;
  font-weight: 600;
  font-size: 1.25rem;
}

.place-order-modal .btn-close {
  background: none !important;
  border: none !important;
  color: white !important;
  opacity: 0.8;
  font-size: 1.5rem;
  box-shadow: none !important;
}

.place-order-modal .btn-close:hover {
  opacity: 1;
  color: #00ff80 !important;
  box-shadow: none !important;
}

.place-order-modal .btn-close:focus {
  box-shadow: none !important;
  outline: none !important;
}

.place-order-content {
  padding: 20px 0;
  background: #1a1a2e !important;
  color: white !important;
}

/* Force all form elements to dark theme */
.place-order-modal input,
.place-order-modal select,
.place-order-modal textarea {
  background: rgba(0, 0, 0, 0.4) !important;
  border: 1px solid rgba(0, 255, 128, 0.4) !important;
  color: white !important;
  border-radius: 8px !important;
}

.place-order-modal input:focus,
.place-order-modal select:focus,
.place-order-modal textarea:focus {
  background: rgba(0, 0, 0, 0.5) !important;
  border-color: #00ff80 !important;
  box-shadow: 0 0 0 2px rgba(0, 255, 128, 0.3) !important;
  outline: none !important;
}

.place-order-modal input::placeholder {
  color: #a1a1a1 !important;
  opacity: 1 !important;
}

.place-order-modal label {
  color: white !important;
  font-weight: 500;
}

.place-order-modal .form-group {
  margin-bottom: 20px;
}

.place-order-modal .form-row {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 20px;
}

/* Radio buttons styling */
.place-order-modal .radio-group {
  display: flex;
  gap: 16px;
}

.place-order-modal .radio-option {
  display: flex;
  align-items: center;
  cursor: pointer;
}

.place-order-modal .radio-label {
  padding: 8px 16px;
  border-radius: 8px;
  font-weight: 600;
  transition: all 0.3s ease;
  border: 2px solid transparent;
  background: rgba(0, 0, 0, 0.2) !important;
  color: white !important;
}

.place-order-modal .radio-label.buy {
  border-color: #22c55e;
  color: #22c55e !important;
}

.place-order-modal .radio-label.sell {
  border-color: #ef4444;
  color: #ef4444 !important;
}

.place-order-modal .radio-option input[type="radio"]:checked + .radio-label {
  background: rgba(0, 255, 128, 0.2) !important;
}

/* Search results dropdown */
.place-order-modal .search-results {
  background: rgba(0, 0, 0, 0.9) !important;
  border: 1px solid rgba(0, 255, 128, 0.4) !important;
  border-radius: 8px;
  backdrop-filter: blur(10px);
}

.place-order-modal .search-result-item {
  background: transparent !important;
  color: white !important;
  border-bottom: 1px solid rgba(255, 255, 255, 0.1) !important;
}

.place-order-modal .search-result-item:hover {
  background: rgba(0, 255, 128, 0.1) !important;
}

.place-order-modal .result-symbol {
  color: white !important;
}

.place-order-modal .result-name {
  color: #a1a1a1 !important;
}

.place-order-modal .result-price {
  color: #00ff80 !important;
}

/* Order summary styling */
.place-order-modal .order-summary {
  background: rgba(0, 0, 0, 0.3) !important;
  border: 1px solid rgba(0, 255, 128, 0.3) !important;
  border-radius: 12px;
  padding: 16px;
  margin-top: 20px;
}

.place-order-modal .summary-row {
  display: flex;
  justify-content: space-between;
  margin-bottom: 8px;
  color: white !important;
}

.place-order-modal .summary-label {
  color: #a1a1a1 !important;
}

.place-order-modal .summary-value {
  color: white !important;
  font-weight: 600;
}

.place-order-modal .summary-row.total {
  border-top: 1px solid rgba(255, 255, 255, 0.2);
  padding-top: 8px;
  margin-top: 8px;
  font-weight: 700;
}

/* Modal action buttons */
.place-order-modal .modal-actions {
  border-top: 1px solid rgba(255, 255, 255, 0.1);
  padding-top: 20px;
  display: flex;
  justify-content: flex-end;
  gap: 12px;
}

.place-order-modal .btn-cancel {
  background: rgba(239, 68, 68, 0.2) !important;
  color: #ef4444 !important;
  border: 1px solid rgba(239, 68, 68, 0.4) !important;
  padding: 10px 20px;
  border-radius: 8px;
  cursor: pointer;
  transition: all 0.3s ease;
}

.place-order-modal .btn-cancel:hover {
  background: rgba(239, 68, 68, 0.3) !important;
}

.place-order-modal .btn-place-order {
  background: linear-gradient(135deg, #00ff80 0%, #00d4aa 100%) !important;
  color: #0f0f23 !important;
  border: none !important;
  padding: 10px 20px;
  border-radius: 8px;
  cursor: pointer;
  font-weight: 600;
  transition: all 0.3s ease;
}

.place-order-modal .btn-place-order:hover {
  transform: translateY(-1px);
  box-shadow: 0 4px 15px rgba(0, 255, 128, 0.3);
}

.place-order-modal .btn-place-order:disabled {
  opacity: 0.5;
  cursor: not-allowed;
  transform: none;
  box-shadow: none;
}

/* Remove all white borders and backgrounds */
.place-order-modal * {
  border-color: rgba(0, 255, 128, 0.3) !important;
}

.place-order-modal .modal-content,
.place-order-modal .modal-header,
.place-order-modal .modal-body,
.place-order-modal .modal-footer {
  background: #1a1a2e !important;
  border: none !important;
}

.place-order-modal .form-control,
.place-order-modal .form-select {
  background: rgba(0, 0, 0, 0.4) !important;
  border: 1px solid rgba(0, 255, 128, 0.4) !important;
  color: white !important;
}

.place-order-modal .form-control:focus,
.place-order-modal .form-select:focus {
  background: rgba(0, 0, 0, 0.5) !important;
  border-color: #00ff80 !important;
  box-shadow: 0 0 0 2px rgba(0, 255, 128, 0.3) !important;
}

/* Responsive Design */
@media (max-width: 768px) {
  .place-order-modal .modal-dialog {
    max-width: 95%;
    margin: 1rem auto;
  }
  
  .place-order-modal .modal-header {
    padding: 16px 20px;
  }
  
  .place-order-modal .modal-body {
    padding: 0 20px 20px 20px;
  }
  
  .place-order-modal .form-row {
    grid-template-columns: 1fr !important;
    gap: 16px;
  }
  
  .place-order-modal .modal-actions {
    flex-direction: column;
    gap: 12px;
  }
  
  .place-order-modal .btn-cancel,
  .place-order-modal .btn-place-order {
    width: 100%;
    justify-content: center;
  }
  
  /* P&L Analysis Responsive */
  .pnl-analysis-section {
    margin: 16px;
    padding: 16px;
  }
  
  .section-header {
    flex-direction: column;
    gap: 12px;
    align-items: flex-start;
  }
  
  .section-header h3 {
    font-size: 1.25rem;
  }
  
  .pnl-summary {
    grid-template-columns: 1fr;
    gap: 12px;
  }
  
  .pnl-card {
    padding: 16px;
  }
  
  .analysis-grid {
    grid-template-columns: 1fr;
    gap: 12px;
  }
}

@media (max-width: 480px) {
  .place-order-modal .modal-dialog {
    max-width: 100%;
    margin: 0.5rem;
  }
  
  .place-order-modal .modal-header {
    padding: 12px 16px;
  }
  
  .place-order-modal .modal-body {
    padding: 0 16px 16px 16px;
  }
  
  .place-order-modal .modal-title {
    font-size: 1.1rem;
  }
  
  .place-order-modal .form-group {
    margin-bottom: 16px;
  }
  
  .place-order-modal .radio-group {
    flex-direction: column;
    gap: 8px;
  }
  
  .place-order-modal .radio-label {
    text-align: center;
    width: 100%;
  }
  
  .place-order-modal .order-summary {
    padding: 12px;
    margin-top: 16px;
  }
}

/* Additional overrides for stubborn elements */
.place-order-modal .modal-backdrop {
  background-color: rgba(0, 0, 0, 0.8) !important;
}

.place-order-modal input[type="text"],
.place-order-modal input[type="number"],
.place-order-modal select,
.place-order-modal textarea {
  background-color: rgba(0, 0, 0, 0.4) !important;
  border: 1px solid rgba(0, 255, 128, 0.4) !important;
  color: white !important;
}

.place-order-modal input[type="text"]:focus,
.place-order-modal input[type="number"]:focus,
.place-order-modal select:focus,
.place-order-modal textarea:focus {
  background-color: rgba(0, 0, 0, 0.5) !important;
  border-color: #00ff80 !important;
  box-shadow: 0 0 0 2px rgba(0, 255, 128, 0.3) !important;
  outline: none !important;
}

.order-form {
  margin-bottom: 24px;
}

.form-group {
  margin-bottom: 20px;
}

.form-row {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 20px;
  margin-bottom: 20px;
}

.form-label {
  display: block;
  margin-bottom: 8px;
  font-weight: 600;
  color: white !important;
  font-size: 0.875rem;
}

.stock-search-wrapper {
  position: relative;
}

.search-icon {
  position: absolute;
  left: 16px;
  top: 50%;
  transform: translateY(-50%);
  color: #a1a1a1;
}

.stock-search-input,
.form-input {
  width: 100%;
  padding: 12px 16px 12px 48px;
  background: rgba(0, 0, 0, 0.3) !important;
  border: 1px solid rgba(0, 255, 128, 0.3) !important;
  border-radius: 12px;
  color: white !important;
  font-size: 1rem;
  transition: all 0.3s ease;
}

.form-input {
  padding-left: 16px !important;
}

.stock-search-input:focus,
.form-input:focus,
.form-select:focus {
  outline: none !important;
  border-color: #00ff80 !important;
  box-shadow: 0 0 0 3px rgba(0, 255, 128, 0.2) !important;
  background: rgba(0, 0, 0, 0.4) !important;
}

.form-select {
  width: 100%;
  padding: 12px 16px;
  background: rgba(0, 0, 0, 0.3) !important;
  border: 1px solid rgba(0, 255, 128, 0.3) !important;
  border-radius: 12px;
  color: white !important;
  font-size: 1rem;
  transition: all 0.3s ease;
}

.stock-search-input::placeholder,
.form-input::placeholder {
  color: #a1a1a1 !important;
  opacity: 1 !important;
}

.search-results {
  position: absolute;
  top: 100%;
  left: 0;
  right: 0;
  background: rgba(26, 26, 46, 0.95);
  backdrop-filter: blur(10px);
  border: 1px solid rgba(0, 255, 128, 0.3);
  border-radius: 12px;
  margin-top: 8px;
  max-height: 200px;
  overflow-y: auto;
  z-index: 1000;
}

.search-result-item {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 12px 16px;
  cursor: pointer;
  transition: all 0.3s ease;
  border-bottom: 1px solid rgba(255, 255, 255, 0.05);
}

.search-result-item:last-child {
  border-bottom: none;
}

.search-result-item:hover {
  background: rgba(0, 255, 128, 0.1);
}

.result-symbol {
  font-weight: 600;
  color: white;
  font-size: 0.875rem;
}

.result-name {
  font-size: 0.75rem;
  color: #a1a1a1;
  margin-top: 2px;
}

.result-price {
  font-weight: 600;
  color: #00ff80;
  font-size: 0.875rem;
}

.radio-group {
  display: flex;
  gap: 16px;
}

.radio-option {
  display: flex;
  align-items: center;
  cursor: pointer;
}

.radio-option input[type="radio"] {
  display: none;
}

.radio-label {
  padding: 8px 16px;
  border-radius: 8px;
  font-weight: 600;
  transition: all 0.3s ease;
  border: 2px solid transparent;
}

.radio-label.buy {
  background: rgba(34, 197, 94, 0.1);
  color: #22c55e;
}

.radio-label.sell {
  background: rgba(239, 68, 68, 0.1);
  color: #ef4444;
}

.radio-option input[type="radio"]:checked + .radio-label {
  border-color: currentColor;
}

.order-summary {
  background: rgba(0, 0, 0, 0.2) !important;
  border: 1px solid rgba(0, 255, 128, 0.2) !important;
  border-radius: 12px;
  padding: 16px;
  margin-top: 20px;
}

.summary-row {
  display: flex;
  justify-content: space-between;
  margin-bottom: 8px;
}

.summary-row.total {
  border-top: 1px solid rgba(255, 255, 255, 0.1);
  padding-top: 8px;
  margin-top: 8px;
  font-weight: 600;
}

.summary-label {
  color: #a1a1a1 !important;
}

.summary-value {
  color: white !important;
  font-weight: 500;
}

.modal-actions {
  display: flex;
  justify-content: flex-end;
  gap: 12px;
  padding-top: 20px;
  border-top: 1px solid rgba(255, 255, 255, 0.1);
}

.btn-cancel {
  background: rgba(239, 68, 68, 0.2);
  color: #ef4444;
  border: 1px solid rgba(239, 68, 68, 0.3);
  padding: 10px 20px;
  border-radius: 8px;
  cursor: pointer;
  transition: all 0.3s ease;
  display: flex;
  align-items: center;
  gap: 8px;
}

.btn-cancel:hover {
  background: rgba(239, 68, 68, 0.3);
}

.btn-place-order:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

/* Responsive Design */
@media (max-width: 768px) {
  .header-content {
    flex-direction: column;
    gap: 16px;
    text-align: center;
  }
  

  
  .stats-grid {
    grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
  }
  
  .detail-row {
    flex-direction: column;
    gap: 12px;
  }
  
  .form-row {
    grid-template-columns: 1fr;
  }
  
  .order-header {
    flex-direction: column;
    gap: 12px;
  }
  
  .order-main-info {
    flex-direction: column;
    align-items: flex-start;
    gap: 8px;
  }
}

@media (max-width: 480px) {
  .orders-container {
    padding-bottom: 80px;
  }
  
  .orders-header,
  .stats-section,
  .orders-content {
    padding: 16px;
  }
  
  .page-title {
    font-size: 1.5rem;
  }
  
  .stats-grid {
    grid-template-columns: 1fr;
  }
  
  .stat-card {
    padding: 16px;
  }
  
  .order-card {
    padding: 16px;
  }
}
</style>
