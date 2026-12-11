<template>
  <div class="gt-candle-wrap">
    <div class="gt-candle-bar">
      <div class="gt-candle-tfs">
        <button
          v-for="tf in timeframes"
          :key="tf"
          type="button"
          class="gt-candle-tf"
          :class="{ active: activeTf === tf }"
          @click="selectTf(tf)"
        >
          {{ tf }}
        </button>
      </div>
      <div v-if="activeBar" class="gt-candle-ohlc">
        <span>O <strong>{{ fmt(activeBar.open) }}</strong></span>
        <span>H <strong class="is-up">{{ fmt(activeBar.high) }}</strong></span>
        <span>L <strong class="is-dn">{{ fmt(activeBar.low) }}</strong></span>
        <span>C <strong :class="activeBar.close >= activeBar.open ? 'is-up' : 'is-dn'">{{ fmt(activeBar.close) }}</strong></span>
      </div>
    </div>

    <div v-if="loading" class="gt-candle-state">
      <i class="fas fa-spinner fa-spin"></i> Loading candles...
    </div>
    <div v-else-if="!visibleCandles.length" class="gt-candle-state">
      No candle data available for {{ symbol }}.
    </div>
    <div v-else class="gt-candle-svg-box">
      <svg :viewBox="`0 0 ${svgW} ${svgH}`" class="gt-candle-svg" preserveAspectRatio="none">
        <!-- Horizontal price gridlines -->
        <g v-for="(g, i) in gridLines" :key="'g-' + i">
          <line :x1="padL" :x2="svgW - padR" :y1="g.y" :y2="g.y" stroke="#e2e8f0" stroke-dasharray="3,3" stroke-width="1" />
          <text :x="svgW - padR + 4" :y="g.y + 3" font-size="9" fill="#64748b">{{ fmt(g.price) }}</text>
        </g>

        <!-- Candlesticks -->
        <g
          v-for="(c, idx) in plotCandles"
          :key="idx"
          @mouseenter="hoveredBar = c.raw"
          @mouseleave="hoveredBar = null"
          style="cursor: crosshair"
        >
          <line
            :x1="c.cx"
            :x2="c.cx"
            :y1="c.yHigh"
            :y2="c.yLow"
            :stroke="c.isUp ? '#10b981' : '#ef4444'"
            stroke-width="1.3"
          />
          <rect
            :x="c.x"
            :y="c.yTop"
            :width="c.w"
            :height="c.h"
            :fill="c.isUp ? '#10b981' : '#ef4444'"
            rx="1"
          />
        </g>
      </svg>

      <div class="gt-candle-foot">
        <span>{{ firstTime }}</span>
        <span>{{ visibleCandles.length }} candles ({{ activeTf }})</span>
        <span>{{ lastTime }}</span>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, watch, onMounted } from 'vue';
import axios from '@axios';

const props = defineProps({
  symbol: { type: String, required: true },
  initialTimeframe: { type: String, default: '5m' },
});

const timeframes = ['1m', '5m', '15m', '1h', '1D'];
const activeTf = ref(props.initialTimeframe);
const loading = ref(false);
const candles = ref([]);
const hoveredBar = ref(null);

const svgW = 540;
const svgH = 220;
const padL = 8;
const padR = 54;
const padT = 12;
const padB = 12;

const visibleCandles = computed(() => candles.value.slice(-60));

const activeBar = computed(() => hoveredBar.value || visibleCandles.value[visibleCandles.value.length - 1] || null);

const priceRange = computed(() => {
  if (!visibleCandles.value.length) return { min: 0, max: 1 };
  let min = Infinity;
  let max = -Infinity;
  for (const c of visibleCandles.value) {
    if (c.low < min) min = c.low;
    if (c.high > max) max = c.high;
  }
  const pad = (max - min) * 0.08 || max * 0.01 || 1;
  return { min: min - pad, max: max + pad };
});

const yFor = (price) => {
  const { min, max } = priceRange.value;
  const usableH = svgH - padT - padB;
  return padT + ((max - price) / (max - min)) * usableH;
};

const gridLines = computed(() => {
  const { min, max } = priceRange.value;
  const steps = 4;
  const lines = [];
  for (let i = 0; i <= steps; i++) {
    const price = max - ((max - min) * i) / steps;
    lines.push({ price, y: yFor(price) });
  }
  return lines;
});

const plotCandles = computed(() => {
  const list = visibleCandles.value;
  if (!list.length) return [];
  const usableW = svgW - padL - padR;
  const step = usableW / list.length;
  const bodyW = Math.max(2, Math.min(8, step * 0.65));

  return list.map((raw, i) => {
    const cx = padL + step * i + step / 2;
    const isUp = raw.close >= raw.open;
    const yOpen = yFor(raw.open);
    const yClose = yFor(raw.close);
    const yTop = Math.min(yOpen, yClose);
    const h = Math.max(1.5, Math.abs(yClose - yOpen));
    return {
      raw,
      cx,
      x: cx - bodyW / 2,
      w: bodyW,
      yHigh: yFor(raw.high),
      yLow: yFor(raw.low),
      yTop,
      h,
      isUp,
    };
  });
});

const formatTs = (ts) => {
  if (!ts) return '';
  const d = new Date(ts);
  if (Number.isNaN(d.getTime())) return String(ts).slice(0, 16);
  if (activeTf.value === '1D' || activeTf.value === '1W') {
    return d.toLocaleDateString('en-IN', { day: '2-digit', month: 'short' });
  }
  return d.toLocaleTimeString('en-IN', { hour: '2-digit', minute: '2-digit', hour12: false });
};

const firstTime = computed(() => formatTs(visibleCandles.value[0]?.timestamp));
const lastTime = computed(() => formatTs(visibleCandles.value[visibleCandles.value.length - 1]?.timestamp));

const fmt = (v) => {
  const n = Number(v);
  if (!Number.isFinite(n)) return '0.00';
  return n.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
};

const loadCandles = async () => {
  if (!props.symbol) return;
  loading.value = true;
  hoveredBar.value = null;
  try {
    const res = await axios.get(`/market-data/candles/${encodeURIComponent(props.symbol)}`, {
      params: { timeframe: activeTf.value },
    });
    candles.value = Array.isArray(res.data?.data) ? res.data.data : [];
  } catch {
    candles.value = [];
  } finally {
    loading.value = false;
  }
};

const selectTf = (tf) => {
  if (activeTf.value === tf) return;
  activeTf.value = tf;
  loadCandles();
};

watch(() => props.symbol, () => loadCandles());
onMounted(() => loadCandles());
</script>

<style scoped>
.gt-candle-wrap {
  background: #f8fafc;
  border: 1px solid #e2e8f0;
  border-radius: 12px;
  padding: 10px 12px;
}
.gt-candle-bar {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: space-between;
  gap: 8px;
  margin-bottom: 8px;
}
.gt-candle-tfs {
  display: flex;
  gap: 4px;
}
.gt-candle-tf {
  border: 1px solid #cbd5e1;
  background: #fff;
  color: #475569;
  font-size: 11px;
  font-weight: 600;
  padding: 3px 8px;
  border-radius: 6px;
  cursor: pointer;
}
.gt-candle-tf.active {
  background: #0d6efd;
  border-color: #0d6efd;
  color: #fff;
}
.gt-candle-ohlc {
  display: flex;
  gap: 8px;
  font-size: 11px;
  color: #64748b;
  font-variant-numeric: tabular-nums;
}
.gt-candle-ohlc strong {
  color: #0f172a;
}
.gt-candle-ohlc strong.is-up {
  color: #10b981;
}
.gt-candle-ohlc strong.is-dn {
  color: #ef4444;
}
.gt-candle-state {
  height: 190px;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  font-size: 13px;
  color: #64748b;
}
.gt-candle-svg-box {
  width: 100%;
}
.gt-candle-svg {
  width: 100%;
  height: 205px;
  display: block;
}
.gt-candle-foot {
  display: flex;
  justify-content: space-between;
  font-size: 10px;
  color: #64748b;
  margin-top: 4px;
}
</style>
