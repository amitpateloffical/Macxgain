<template>
  <div class="gt-oo" v-if="ready">
    <header class="gt-oo-head" :class="action === 'BUY' ? 'is-buy' : 'is-sell'">
      <button type="button" class="gt-oo-back" @click="goBack" aria-label="Back">
        <i class="fas fa-arrow-left"></i>
      </button>
      <div class="gt-oo-head-main">
        <div class="gt-oo-sym">
          {{ underlying.symbol }}
          <span class="gt-oo-ex">{{ underlying.exchange || 'NSE' }} FO</span>
        </div>
        <div class="gt-oo-contract">
          {{ expiryLabel }} {{ strikeLabel }} {{ typeLabel }}
        </div>
        <div class="gt-oo-ltp">
          {{ formatNumber(ltp) }}
          <span v-if="changePct != null" :class="Number(changePct) >= 0 ? 'is-up' : 'is-dn'">
            {{ Number(changePct) >= 0 ? '+' : '' }}{{ Number(changePct).toFixed(2) }}%
          </span>
        </div>
      </div>
    </header>

    <div class="gt-oo-body">
      <div class="gt-oo-sides">
        <button type="button" class="gt-oo-side is-buy" :class="{ active: action === 'BUY' }" @click="action = 'BUY'">
          BUY
        </button>
        <button type="button" class="gt-oo-side is-sell" :class="{ active: action === 'SELL' }" @click="action = 'SELL'">
          SELL
        </button>
      </div>

      <div class="gt-oo-card">
        <div class="gt-oo-field">
          <label>No. of Lots <small>1 Lot Size = {{ lotSize }}</small></label>
          <div class="gt-oo-stepper">
            <button type="button" :disabled="lots <= 1" @click="lots = Math.max(1, lots - 1)">−</button>
            <input
              v-model.number="lots"
              type="number"
              min="1"
              step="1"
              inputmode="numeric"
              @blur="lots = Math.max(1, Number(lots) || 1)"
            />
            <button type="button" @click="lots = Math.max(1, Number(lots) || 1) + 1">+</button>
          </div>
          <div class="gt-oo-chips">
            <button
              v-for="l in [1, 2, 4, 5]"
              :key="l"
              type="button"
              :class="{ active: Number(lots) === l }"
              @click="lots = l"
            >{{ l }}</button>
          </div>
        </div>

        <div class="gt-oo-field">
          <label>Limit Price</label>
          <div class="gt-oo-stepper">
            <button type="button" @click="nudgePrice(-0.05)">−</button>
            <input
              v-model.number="limitPrice"
              type="number"
              min="0.05"
              step="0.05"
              inputmode="decimal"
              @blur="limitPrice = Math.max(0.05, Number(limitPrice) || ltp)"
            />
            <button type="button" @click="nudgePrice(0.05)">+</button>
          </div>
          <div class="gt-oo-exec">
            <button type="button" class="active">LIMIT</button>
            <button type="button" class="is-muted" disabled title="Coming soon">MARKET</button>
          </div>
        </div>
      </div>

      <div class="gt-oo-summary">
        <span>Order Value</span>
        <strong>{{ formatNumber(orderValue) }}</strong>
      </div>

      <div class="gt-oo-margin">
        <div class="gt-oo-margin-row">
          <div>
            <span class="gt-oo-m-label">Margin Required <small>({{ optionsLeverage }}x)</small></span>
            <strong>{{ formatNumber(marginRequired) }}</strong>
          </div>
          <div class="is-right">
            <span class="gt-oo-m-label">Available Margin</span>
            <strong :class="{ 'is-low': shortfall > 0 }">{{ formatNumber(availableMargin) }}</strong>
          </div>
        </div>
        <div v-if="shortfall > 0" class="gt-oo-warn">
          <i class="fas fa-info-circle"></i>
          <span>
            Order may get rejected due to insufficient margin. To {{ action.toLowerCase() }}
            <strong>{{ lots }} lot</strong>, please add
            <strong>{{ formatNumber(Math.ceil(shortfall)) }}</strong>
          </span>
        </div>
      </div>

      <div v-if="!isMarketOpen" class="gt-oo-err">
        Market closed. Orders only between 9:00 AM – 3:45 PM IST (Mon–Fri).
      </div>
      <div v-if="error" class="gt-oo-err">{{ error }}</div>
      <div v-if="success" class="gt-oo-ok">{{ success }}</div>
    </div>

    <div class="gt-oo-foot">
      <button
        v-if="shortfall > 0 && isMarketOpen"
        type="button"
        class="gt-oo-cta is-funds"
        @click="goAddFunds"
      >
        ADD FUNDS
      </button>
      <button
        v-else
        type="button"
        class="gt-oo-cta"
        :class="action === 'BUY' ? 'is-buy' : 'is-sell'"
        :disabled="submitting || !isMarketOpen"
        @click="submit"
      >
        <i v-if="submitting" class="fas fa-spinner fa-spin"></i>
        {{ submitting ? 'Placing...' : (!isMarketOpen ? 'Market Closed' : `${action} Option`) }}
      </button>
    </div>
  </div>

  <div v-else class="gt-oo-empty">
    <p>Order details missing.</p>
    <button type="button" @click="goBack">Back to Markets</button>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue';
import { useRouter } from 'vue-router';
import axios from '@axios';
import Swal from 'sweetalert2';

const STORAGE_KEY = 'gt_pending_option_order';

const router = useRouter();
const ready = ref(false);
const underlying = ref({ symbol: '', ltp: 0, change_percent: 0, exchange: 'NSE' });
const option = ref(null);
const action = ref('BUY');
const expiry = ref(null);
const lots = ref(1);
const limitPrice = ref(0);
const availableMargin = ref(0);
const optionsLeverage = ref(5);
const submitting = ref(false);
const isMarketOpen = ref(false);
const error = ref('');
const success = ref('');

const getLoggedInUserId = () => {
  try {
    const u = JSON.parse(localStorage.getItem('userData') || '{}');
    return u.id || u.user_id || null;
  } catch (_) {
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

const lotSize = computed(() => {
  const fromOpt = Number(option.value?.lot_size || 0);
  if (fromOpt > 0) return fromOpt;
  return defaultLotSizeForSymbol(underlying.value.symbol);
});

const ltp = computed(() => Number(option.value?.ltp || option.value?.last_price || limitPrice.value || 0));
const changePct = computed(() => {
  const v = option.value?.change_percent;
  return v == null || v === '' ? null : Number(v);
});

const strikeLabel = computed(() =>
  Number(option.value?.strike_price || option.value?.strike || 0).toLocaleString('en-IN')
);

const typeLabel = computed(() => {
  const raw = String(option.value?.option_type || option.value?.type || 'CE').toUpperCase();
  if (raw === 'CALL') return 'CE';
  if (raw === 'PUT') return 'PE';
  return raw || 'CE';
});

const expiryLabel = computed(() => {
  const raw = expiry.value || option.value?.expiry || option.value?.expiry_date;
  if (!raw) return '';
  try {
    const d = new Date(raw);
    if (!Number.isNaN(d.getTime())) {
      return d.toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: '2-digit' }).toUpperCase().replace(/ /g, '-');
    }
  } catch (_) {}
  return String(raw);
});

const orderValue = computed(() => {
  const unit = Number(limitPrice.value) || ltp.value;
  return Math.round(unit * lotSize.value * (Number(lots.value) || 1) * 100) / 100;
});

const marginRequired = computed(() => {
  const lev = Math.max(1, Number(optionsLeverage.value) || 5);
  return Math.round((orderValue.value / lev) * 100) / 100;
});

const shortfall = computed(() => Math.max(0, marginRequired.value - Number(availableMargin.value || 0)));

const formatNumber = (num) => {
  const n = Number(num);
  if (!Number.isFinite(n)) return '0.00';
  // ASCII digits only — avoid ₹ glyph overlap on some Android fonts
  return n.toLocaleString('en-IN', {
    useGrouping: true,
    minimumFractionDigits: 2,
    maximumFractionDigits: 2
  });
};

const nudgePrice = (delta) => {
  const next = Math.round(((Number(limitPrice.value) || ltp.value) + delta) * 100) / 100;
  limitPrice.value = Math.max(0.05, next);
};

const showToast = (icon, title) => {
  Swal.fire({
    toast: true,
    position: 'top-end',
    icon,
    title,
    showConfirmButton: false,
    timer: 3500,
    timerProgressBar: true
  });
};

const goBack = () => {
  if (window.history.length > 1) router.back();
  else router.push('/user/dashboard');
};

const goAddFunds = () => router.push('/MoneyRequest');

const fetchAvailableMargin = async () => {
  const userId = getLoggedInUserId();
  if (!userId) {
    availableMargin.value = 0;
    return;
  }
  try {
    const res = await axios.get(`/ai-trading/user-balance/${userId}`);
    if (res.data?.success) {
      availableMargin.value = Number(res.data.balance || 0);
      if (res.data.options_leverage) optionsLeverage.value = Number(res.data.options_leverage);
    }
  } catch (e) {
    console.error(e);
  }
};

const pickMarketOpen = (payload) => {
  if (!payload || typeof payload !== 'object') return null;
  if (typeof payload.is_open === 'boolean') return payload.is_open;
  if (typeof payload.is_live === 'boolean') return payload.is_live;
  const st = String(payload.status || payload.market_status || '').toUpperCase();
  if (st === 'OPEN') return true;
  if (st === 'CLOSED' || st === 'POST_CLOSE') return false;
  return null;
};

const fetchMarketStatus = async () => {
  try {
    const res = await axios.get('ai-trading/market-status');
    const open = pickMarketOpen(res.data?.data) ?? pickMarketOpen(res.data);
    if (open !== null) {
      isMarketOpen.value = open;
      return;
    }
  } catch (_) { /* fall through */ }
  try {
    const res2 = await axios.get('truedata/market-status');
    const open2 = pickMarketOpen(res2.data?.data) ?? pickMarketOpen(res2.data);
    if (open2 !== null) {
      isMarketOpen.value = open2;
      return;
    }
  } catch (_) { /* fall through */ }
  try {
    const now = new Date(new Date().toLocaleString('en-US', { timeZone: 'Asia/Kolkata' }));
    const mins = now.getHours() * 60 + now.getMinutes();
    const day = now.getDay();
    isMarketOpen.value = day >= 1 && day <= 5 && mins >= 9 * 60 && mins <= 15 * 60 + 45;
  } catch (_) {
    isMarketOpen.value = false;
  }
};

const submit = async () => {
  const userId = getLoggedInUserId();
  if (!userId || !option.value || !underlying.value?.symbol) {
    error.value = 'Please login again to place an order.';
    return;
  }
  await fetchMarketStatus();
  if (!isMarketOpen.value) {
    error.value = 'Market closed. Orders only between 9:00 AM – 3:45 PM IST.';
    showToast('error', error.value);
    return;
  }
  submitting.value = true;
  error.value = '';
  success.value = '';
  try {
    const unitPrice = Number(limitPrice.value) || ltp.value;
    const qtyLots = Number(lots.value) || 1;
    const rawType = String(option.value.option_type || option.value.type || '').toUpperCase();
    const normalizedType = (rawType === 'CE' || rawType === 'CALL') ? 'CALL' : 'PUT';
    const res = await axios.post('/ai-trading/execute-trade', {
      user_id: userId,
      stock_symbol: underlying.value.symbol,
      option_type: normalizedType,
      action: action.value,
      strike_price: Number(option.value.strike_price || option.value.strike || 0),
      unit_price: unitPrice,
      lot_size: lotSize.value,
      quantity: qtyLots,
      total_shares: lotSize.value * qtyLots,
      total_amount: unitPrice * lotSize.value * qtyLots,
      option_price: unitPrice
    });
    if (res.data?.success) {
      success.value = `Option order #${res.data.order_id || ''} executed!`;
      showToast('success', success.value);
      sessionStorage.removeItem(STORAGE_KEY);
      setTimeout(() => router.push('/user/orders'), 900);
    } else {
      error.value = res.data?.message || 'Failed to execute option trade';
      showToast('error', error.value);
      await fetchAvailableMargin();
    }
  } catch (err) {
    error.value = err?.response?.data?.message || 'Failed to execute option trade';
    showToast('error', error.value);
    await fetchAvailableMargin();
  } finally {
    submitting.value = false;
  }
};

onMounted(async () => {
  try {
    const raw = sessionStorage.getItem(STORAGE_KEY);
    if (!raw) {
      ready.value = false;
      return;
    }
    const payload = JSON.parse(raw);
    underlying.value = payload.underlying || { symbol: payload.symbol };
    option.value = payload.option;
    action.value = payload.action === 'SELL' ? 'SELL' : 'BUY';
    expiry.value = payload.expiry || option.value?.expiry || option.value?.expiry_date || null;
    lots.value = Math.max(1, Number(payload.lots) || 1);
    limitPrice.value = Number(option.value?.ltp || option.value?.last_price || 0);
    ready.value = !!(option.value && underlying.value?.symbol);
  } catch (_) {
    ready.value = false;
  }
  if (ready.value) {
    await Promise.all([fetchAvailableMargin(), fetchMarketStatus()]);
  }
});
</script>

<style scoped>
.gt-oo {
  min-height: 100vh;
  min-height: 100dvh;
  background: #f4f6fb;
  display: flex;
  flex-direction: column;
  font-family: "Plus Jakarta Sans", "Fira Sans", -apple-system, BlinkMacSystemFont, sans-serif;
  color: #0f172a;
}
.gt-oo-head {
  padding: 14px 16px 18px;
  color: #fff;
  background: linear-gradient(135deg, #059669 0%, #10b981 100%);
}
.gt-oo-head.is-sell {
  background: linear-gradient(135deg, #dc2626 0%, #ef4444 100%);
}
.gt-oo-back {
  width: 36px;
  height: 36px;
  border: none;
  border-radius: 10px;
  background: rgba(255, 255, 255, 0.18);
  color: #fff;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
  margin-bottom: 10px;
}
.gt-oo-sym {
  font-size: 13px;
  font-weight: 700;
  opacity: 0.92;
}
.gt-oo-ex {
  margin-left: 6px;
  font-size: 11px;
  font-weight: 700;
  opacity: 0.8;
}
.gt-oo-contract {
  margin-top: 4px;
  font-size: 20px;
  font-weight: 800;
  letter-spacing: -0.02em;
}
.gt-oo-ltp {
  margin-top: 6px;
  font-size: 16px;
  font-weight: 800;
  font-variant-numeric: tabular-nums;
  letter-spacing: 0.01em;
  display: flex;
  align-items: baseline;
  gap: 8px;
  flex-wrap: wrap;
}
.gt-oo-ltp .is-up { color: #bbf7d0; }
.gt-oo-ltp .is-dn { color: #fecaca; }

.gt-oo-body {
  flex: 1;
  padding: 16px 16px 110px;
  max-width: 560px;
  width: 100%;
  margin: 0 auto;
  box-sizing: border-box;
}
.gt-oo-sides {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 8px;
  margin-bottom: 14px;
}
.gt-oo-side {
  border: 1.5px solid #e2e8f0;
  background: #fff;
  border-radius: 12px;
  padding: 12px;
  font-weight: 800;
  font-size: 14px;
  color: #64748b;
  cursor: pointer;
}
.gt-oo-side.is-buy.active {
  background: #059669;
  border-color: #059669;
  color: #fff;
}
.gt-oo-side.is-sell.active {
  background: #dc2626;
  border-color: #dc2626;
  color: #fff;
}

.gt-oo-card {
  background: #fff;
  border: 1px solid #e5e9f2;
  border-radius: 16px;
  padding: 16px;
  display: flex;
  flex-direction: column;
  gap: 16px;
  box-shadow: 0 4px 14px rgba(15, 23, 42, 0.04);
}
.gt-oo-field label {
  display: flex;
  align-items: baseline;
  gap: 8px;
  font-size: 13px;
  font-weight: 700;
  margin-bottom: 8px;
}
.gt-oo-field label small {
  font-size: 11px;
  font-weight: 600;
  color: #64748b;
}
.gt-oo-stepper {
  display: grid;
  grid-template-columns: 44px 1fr 44px;
  gap: 8px;
  align-items: center;
}
.gt-oo-stepper button {
  height: 44px;
  border-radius: 12px;
  border: 1px solid #e2e8f0;
  background: #f8fafc;
  font-size: 20px;
  font-weight: 700;
  color: #0f172a;
  cursor: pointer;
}
.gt-oo-stepper button:disabled { opacity: 0.4; }
.gt-oo-stepper input {
  height: 44px;
  border-radius: 12px;
  border: 1.5px solid #cbd5e1;
  text-align: center;
  font-size: 18px;
  font-weight: 800;
  outline: none;
  background: #fff;
}
.gt-oo-stepper input:focus {
  border-color: #2563eb;
  box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
}
.gt-oo-chips {
  display: flex;
  gap: 8px;
  margin-top: 10px;
}
.gt-oo-chips button {
  min-width: 42px;
  padding: 7px 12px;
  border-radius: 999px;
  border: 1px solid #e2e8f0;
  background: #f8fafc;
  font-weight: 700;
  font-size: 13px;
  color: #475569;
  cursor: pointer;
}
.gt-oo-chips button.active {
  background: #2563eb;
  border-color: #2563eb;
  color: #fff;
}
.gt-oo-exec {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 8px;
  margin-top: 10px;
}
.gt-oo-exec button {
  padding: 10px;
  border-radius: 10px;
  border: 1px solid #e2e8f0;
  background: #f8fafc;
  font-weight: 800;
  font-size: 12px;
  color: #64748b;
}
.gt-oo-exec button.active {
  background: #ecfdf5;
  border-color: #6ee7b7;
  color: #047857;
}
.gt-oo-exec button.is-muted { opacity: 0.55; cursor: not-allowed; }

.gt-oo-summary {
  margin-top: 14px;
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 12px 14px;
  border-radius: 12px;
  background: #fff;
  border: 1px solid #e5e9f2;
  font-size: 13px;
  color: #64748b;
  font-weight: 600;
}
.gt-oo-summary strong {
  font-size: 16px;
  color: #0f172a;
  font-weight: 800;
}

.gt-oo-margin {
  margin-top: 12px;
  padding: 14px;
  border-radius: 14px;
  background: #fff;
  border: 1px solid #e5e9f2;
}
.gt-oo-margin-row {
  display: flex;
  justify-content: space-between;
  gap: 12px;
}
.gt-oo-margin-row > div {
  display: flex;
  flex-direction: column;
  gap: 3px;
}
.gt-oo-margin-row .is-right { text-align: right; align-items: flex-end; }
.gt-oo-m-label {
  font-size: 11.5px;
  font-weight: 600;
  color: #64748b;
}
.gt-oo-m-label small { color: #2563eb; font-weight: 700; }
.gt-oo-margin strong {
  font-size: 15px;
  font-weight: 800;
}
.gt-oo-margin strong.is-low { color: #dc2626; }
.gt-oo-warn {
  display: flex;
  gap: 8px;
  margin-top: 10px;
  padding: 10px 12px;
  border-radius: 10px;
  background: #f1f5f9;
  border: 1px solid #e2e8f0;
  color: #475569;
  font-size: 12px;
  line-height: 1.45;
}
.gt-oo-warn i { margin-top: 2px; color: #64748b; }
.gt-oo-err, .gt-oo-ok {
  margin-top: 12px;
  padding: 10px 12px;
  border-radius: 10px;
  font-size: 13px;
  font-weight: 700;
}
.gt-oo-err { background: #fef2f2; border: 1px solid #fecaca; color: #b91c1c; }
.gt-oo-ok { background: #ecfdf5; border: 1px solid #a7f3d0; color: #047857; }

.gt-oo-foot {
  position: fixed;
  left: 0;
  right: 0;
  bottom: 0;
  padding: 12px 16px calc(12px + env(safe-area-inset-bottom));
  background: rgba(255, 255, 255, 0.92);
  backdrop-filter: blur(10px);
  border-top: 1px solid #e2e8f0;
}
.gt-oo-cta {
  width: 100%;
  max-width: 560px;
  margin: 0 auto;
  display: block;
  padding: 15px;
  border: none;
  border-radius: 14px;
  font-size: 15px;
  font-weight: 800;
  color: #fff;
  cursor: pointer;
}
.gt-oo-cta.is-buy {
  background: linear-gradient(135deg, #059669, #10b981);
  box-shadow: 0 8px 20px rgba(16, 185, 129, 0.28);
}
.gt-oo-cta.is-sell {
  background: linear-gradient(135deg, #dc2626, #ef4444);
  box-shadow: 0 8px 20px rgba(220, 38, 38, 0.28);
}
.gt-oo-cta.is-funds {
  background: linear-gradient(135deg, #1d4ed8, #2563eb);
  box-shadow: 0 8px 20px rgba(37, 99, 235, 0.28);
}
.gt-oo-cta:disabled { opacity: 0.6; cursor: not-allowed; }

.gt-oo-empty {
  min-height: 60vh;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 12px;
  color: #64748b;
  font-weight: 600;
}
.gt-oo-empty button {
  padding: 10px 16px;
  border-radius: 10px;
  border: none;
  background: #2563eb;
  color: #fff;
  font-weight: 700;
  cursor: pointer;
}
</style>
