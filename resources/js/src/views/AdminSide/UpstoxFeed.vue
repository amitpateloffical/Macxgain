<template>
  <div class="gt-ux">
    <header class="gt-ux-head">
      <div class="gt-ux-head-left">
        <button type="button" class="gt-ux-back" @click="$router.push('/admin/dashboard')" title="Back">
          <i class="fa-solid fa-arrow-left"></i>
        </button>
        <div>
          <div class="gt-ux-eyebrow">ADMIN • MARKET DATA</div>
          <h1 class="gt-ux-title">Upstox Feed</h1>
          <p class="gt-ux-lead">
            Manual check only — click button jab testing karni ho. Auto refresh off hai.
          </p>
        </div>
      </div>
      <button type="button" class="gt-ux-btn is-primary" :disabled="loading" @click="checkConnectivity">
        <i class="fa-solid" :class="loading ? 'fa-spinner fa-spin' : 'fa-plug-circle-check'"></i>
        {{ loading ? 'Checking…' : 'Check Connectivity' }}
      </button>
    </header>

    <div v-if="error" class="gt-ux-banner is-err">
      <i class="fa-solid fa-triangle-exclamation"></i>
      {{ error }}
    </div>
    <div v-else-if="!hasChecked && !loading" class="gt-ux-banner is-idle">
      <i class="fa-solid fa-hand-pointer"></i>
      Abhi koi check nahi hua. <strong>Check Connectivity</strong> dabao jab status dekhna ho.
    </div>
    <div v-else-if="loading && !hasChecked" class="gt-ux-banner">
      <span class="gt-ux-live-dot is-checking"></span>
      Connectivity check chal raha hai…
    </div>
    <div v-else class="gt-ux-banner" :class="summaryClass">
      <span class="gt-ux-live-dot" :class="modeClass"></span>
      {{ feed.summary || 'Feed status ready' }}
      <span v-if="lastCheckedLabel" class="gt-ux-checked-at">· {{ lastCheckedLabel }}</span>
    </div>

    <div v-if="loading" class="gt-ux-checking-bar" aria-live="polite">
      <span class="gt-ux-checking-bar__spin"><i class="fa-solid fa-spinner fa-spin"></i></span>
      Checking API key, WebSocket, REST fallback…
    </div>

    <div class="gt-ux-body" :class="{ 'is-dimmed': loading }">
    <!-- Status tiles -->
    <section class="gt-ux-tiles gt-ux-tiles-4">
      <article class="gt-ux-tile" :class="apiKeyClass">
        <div class="gt-ux-tile-top">
          <span class="gt-ux-ico is-key"><i class="fa-solid fa-key"></i></span>
          <span class="gt-ux-pill" :class="apiKeyClass">API Key</span>
        </div>
        <h2>{{ hasChecked ? (feed.api_key?.label || '—') : 'Idle' }}</h2>
        <p>{{ hasChecked ? (feed.api_key?.message || '—') : 'Click Check Connectivity' }}</p>
        <div class="gt-ux-yesno" :class="hasChecked ? apiKeyClass : {}">
          Valid:
          <strong>{{ hasChecked ? (feed.api_key?.valid ? 'Yes' : 'No') : '—' }}</strong>
        </div>
      </article>

      <article class="gt-ux-tile" :class="hasChecked ? wsClass : {}">
        <div class="gt-ux-tile-top">
          <span class="gt-ux-ico is-ws"><i class="fa-solid fa-plug"></i></span>
          <span class="gt-ux-pill" :class="hasChecked ? wsClass : {}">WebSocket</span>
        </div>
        <h2>{{ hasChecked ? (feed.websocket?.label || 'Not connected') : 'Idle' }}</h2>
        <p>{{ hasChecked ? (feed.websocket?.hint || '—') : 'Click Check Connectivity' }}</p>
        <div class="gt-ux-yesno" :class="hasChecked ? wsClass : {}">
          Connected:
          <strong>{{ hasChecked ? (feed.websocket?.connected ? 'Yes' : 'No') : '—' }}</strong>
          <em v-if="hasChecked && feed.websocket?.retrying"> · retrying</em>
        </div>
      </article>

      <article class="gt-ux-tile" :class="hasChecked ? restClass : {}">
        <div class="gt-ux-tile-top">
          <span class="gt-ux-ico is-rest"><i class="fa-solid fa-cloud"></i></span>
          <span class="gt-ux-pill" :class="hasChecked ? restClass : {}">REST Fallback</span>
        </div>
        <h2>{{ hasChecked ? (feed.rest?.label || 'Not connected') : 'Idle' }}</h2>
        <p>{{ hasChecked ? (feed.rest?.hint || '—') : 'Click Check Connectivity' }}</p>
        <div class="gt-ux-yesno" :class="hasChecked ? restClass : {}">
          Connected:
          <strong>{{ hasChecked ? (feed.rest?.connected ? 'Yes' : 'No') : '—' }}</strong>
        </div>
      </article>

      <article class="gt-ux-tile is-center" :class="hasChecked ? modeClass : {}">
        <div class="gt-ux-tile-top">
          <span class="gt-ux-ico is-active"><i class="fa-solid fa-satellite-dish"></i></span>
          <span class="gt-ux-pill" :class="hasChecked ? modeClass : {}">Active path</span>
        </div>
        <h2>{{ hasChecked ? (feed.active_source_label || modeLabel) : 'Idle' }}</h2>
        <p>{{ hasChecked ? 'Users ke live prices abhi isi path se aa rahe hain' : 'Check ke baad path dikhega' }}</p>
      </article>
    </section>

    <!-- KPI strip -->
    <section class="gt-ux-kpis">
      <div class="gt-ux-kpi">
        <span class="gt-ux-kpi-label">Market</span>
        <strong :class="{ 'is-open': isMarketOpen }">{{ feed.market_status || '—' }}</strong>
      </div>
      <div class="gt-ux-kpi">
        <span class="gt-ux-kpi-label">Symbols</span>
        <strong>{{ feed.subscribed ?? 0 }}</strong>
      </div>
      <div class="gt-ux-kpi">
        <span class="gt-ux-kpi-label">Last tick</span>
        <strong>{{ lastTickLabel }}</strong>
      </div>
      <div class="gt-ux-kpi">
        <span class="gt-ux-kpi-label">Heartbeat</span>
        <strong>{{ heartbeatLabel }}</strong>
      </div>
    </section>

    <!-- Details card -->
    <section class="gt-ux-card">
      <div class="gt-ux-card-head">
        <div class="gt-ux-card-title">
          <span class="gt-ux-ico is-brand"><i class="fa-solid fa-circle-info"></i></span>
          <div>
            <h2>Connection details</h2>
            <p>API <code>/api/admin/feed-status</code> · manual check only</p>
          </div>
        </div>
        <span class="gt-ux-pill" :class="modeClass">{{ hasChecked ? (feed.label || modeLabel) : 'IDLE' }}</span>
      </div>
      <div v-if="!hasChecked" class="gt-ux-idle-note">
        Pehle <strong>Check Connectivity</strong> chalao — phir details yahan dikhengi.
      </div>
      <div v-else class="gt-ux-rows">
        <div class="gt-ux-row">
          <div>
            <span class="gt-ux-row-label">API key valid</span>
            <small>{{ feed.api_key?.message || '—' }}</small>
          </div>
          <strong :class="feed.api_key?.valid ? 'is-yes' : 'is-no'">
            {{ feed.api_key?.valid ? 'Yes' : 'No' }}
          </strong>
        </div>
        <div class="gt-ux-row">
          <div>
            <span class="gt-ux-row-label">WebSocket connected</span>
            <small>{{ feed.websocket?.hint || '—' }}</small>
          </div>
          <strong :class="feed.websocket?.connected ? 'is-yes' : (feed.websocket?.retrying ? 'is-retry' : 'is-no')">
            {{ feed.websocket?.connected ? 'Yes' : (feed.websocket?.retrying ? 'No · Retrying' : 'No') }}
          </strong>
        </div>
        <div class="gt-ux-row">
          <div>
            <span class="gt-ux-row-label">REST connected</span>
            <small>{{ feed.rest?.hint || '—' }}</small>
          </div>
          <strong :class="feed.rest?.connected ? 'is-yes' : 'is-no'">
            {{ feed.rest?.connected ? 'Yes' : 'No' }}
          </strong>
        </div>
        <div class="gt-ux-row">
          <div>
            <span class="gt-ux-row-label">Active path</span>
            <small>wss / rest / down</small>
          </div>
          <strong>{{ feed.mode || '—' }}</strong>
        </div>
        <div class="gt-ux-row">
          <div>
            <span class="gt-ux-row-label">Last tick at</span>
            <small>Latest Redis tick time</small>
          </div>
          <strong class="gt-ux-mono">{{ feed.last_tick_at || '—' }}</strong>
        </div>
        <div class="gt-ux-row">
          <div>
            <span class="gt-ux-row-label">Worker updated</span>
            <small>Heartbeat timestamp</small>
          </div>
          <strong class="gt-ux-mono">{{ feed.updated_at || '—' }}</strong>
        </div>
      </div>
    </section>

    <!-- Sample prices -->
    <section class="gt-ux-card">
      <div class="gt-ux-card-head">
        <div class="gt-ux-card-title">
          <span class="gt-ux-ico is-brand"><i class="fa-solid fa-chart-line"></i></span>
          <div>
            <h2>Sample live prices</h2>
            <p>Redis latest ticks — source column REST vs Live Feed</p>
          </div>
        </div>
      </div>

      <div v-if="!hasChecked" class="gt-ux-idle-note">
        Check ke baad sample prices yahan aayengi.
      </div>
      <div v-else class="gt-ux-table-wrap">
        <table class="gt-ux-table">
          <thead>
            <tr>
              <th>Symbol</th>
              <th>LTP</th>
              <th>Change</th>
              <th>Source</th>
              <th>Tick time</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="row in samples" :key="row.symbol">
              <td class="is-sym">{{ row.symbol }}</td>
              <td>{{ row.missing || row.ltp == null ? '—' : formatPrice(row.ltp) }}</td>
              <td :class="changeClass(row)">
                <template v-if="!row.missing && row.change != null">
                  {{ formatChange(row.change) }}
                  <small v-if="row.change_percent != null">({{ Number(row.change_percent).toFixed(2) }}%)</small>
                </template>
                <template v-else>—</template>
              </td>
              <td>
                <span class="gt-ux-src-tag">{{ shortSource(row.data_source) }}</span>
              </td>
              <td class="gt-ux-mono-cell">{{ row.timestamp || '—' }}</td>
            </tr>
            <tr v-if="!samples.length">
              <td colspan="5" class="is-empty">Abhi Redis mein ticks nahi — feed-worker start karo</td>
            </tr>
          </tbody>
        </table>
      </div>
    </section>
    </div>
  </div>
</template>

<script setup>
import { computed, ref } from 'vue';
import axios from '@axios';

const loading = ref(false);
const error = ref('');
const hasChecked = ref(false);
const lastCheckedAt = ref(null);
const feed = ref({});
const samples = ref([]);

const modeLabel = computed(() => {
  const mode = feed.value?.mode || 'down';
  if (mode === 'wss') return 'WS Live';
  if (mode === 'rest') return 'REST API';
  return 'DOWN';
});

const modeClass = computed(() => {
  const mode = feed.value?.mode || 'down';
  return {
    'is-wss': mode === 'wss',
    'is-rest': mode === 'rest',
    'is-down': mode === 'down',
  };
});

const summaryClass = computed(() => {
  const mode = feed.value?.mode || 'down';
  return {
    'is-ok': mode === 'wss',
    'is-warn': mode === 'rest',
    'is-err': mode === 'down',
  };
});

const apiKeyClass = computed(() => ({
  'is-on': !!feed.value?.api_key?.valid,
  'is-off': !feed.value?.api_key?.valid,
}));

const wsClass = computed(() => ({
  'is-on': !!feed.value?.websocket?.connected,
  'is-retry': !!feed.value?.websocket?.retrying && !feed.value?.websocket?.connected,
  'is-off': !feed.value?.websocket?.connected && !feed.value?.websocket?.retrying,
}));

const restClass = computed(() => ({
  'is-on': !!feed.value?.rest?.connected,
  'is-off': !feed.value?.rest?.connected,
}));

const isMarketOpen = computed(
  () => String(feed.value?.market_status || '').toUpperCase() === 'OPEN'
);

const lastTickLabel = computed(() => {
  if (!hasChecked.value) return '—';
  const age = feed.value?.tick_age_seconds;
  if (age == null) return '—';
  if (age < 60) return `${age}s ago`;
  return `${Math.floor(age / 60)}m ago`;
});

const heartbeatLabel = computed(() => {
  if (!hasChecked.value || !feed.value?.updated_at) return '—';
  const age = Math.max(0, Math.floor((Date.now() - new Date(feed.value.updated_at).getTime()) / 1000));
  if (Number.isNaN(age)) return '—';
  if (age < 60) return `${age}s ago`;
  return `${Math.floor(age / 60)}m ago`;
});

const lastCheckedLabel = computed(() => {
  if (!lastCheckedAt.value) return '';
  try {
    return `Checked ${lastCheckedAt.value.toLocaleTimeString('en-IN', {
      hour: '2-digit',
      minute: '2-digit',
      second: '2-digit',
    })}`;
  } catch {
    return '';
  }
});

const formatPrice = (n) =>
  Number(n).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

const formatChange = (n) => {
  const v = Number(n);
  const sign = v > 0 ? '+' : '';
  return `${sign}${v.toFixed(2)}`;
};

const changeClass = (row) => {
  const v = Number(row?.change);
  if (!Number.isFinite(v) || v === 0) return '';
  return v > 0 ? 'is-up' : 'is-dn';
};

const shortSource = (src) => {
  if (!src) return '—';
  if (String(src).toLowerCase().includes('rest')) return 'REST';
  if (String(src).toLowerCase().includes('live')) return 'WS';
  return String(src).slice(0, 14);
};

const checkConnectivity = async () => {
  if (loading.value) return;
  loading.value = true;
  error.value = '';
  try {
    const res = await axios.get('/admin/feed-status');
    if (!res.data?.success) {
      throw new Error(res.data?.message || 'Failed to load feed status');
    }
    feed.value = res.data.feed || {};
    samples.value = res.data.samples || [];
    hasChecked.value = true;
    lastCheckedAt.value = new Date();
  } catch (e) {
    error.value = e?.response?.data?.message || e?.message || 'Failed to check Upstox connectivity';
  } finally {
    loading.value = false;
  }
};
</script>

<style scoped>
.gt-ux {
  padding: 22px 24px 40px;
  width: 100%;
  max-width: none;
  box-sizing: border-box;
  color: #0f172a;
}

.gt-ux-head {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 16px;
  margin-bottom: 18px;
}

.gt-ux-head-left {
  display: flex;
  gap: 14px;
  align-items: flex-start;
  min-width: 0;
}

.gt-ux-back {
  width: 40px;
  height: 40px;
  border-radius: 12px;
  border: 1px solid #e5e9f2;
  background: #fff;
  color: #1d2438;
  cursor: pointer;
  flex-shrink: 0;
  transition: 0.16s ease;
}

.gt-ux-back:hover {
  background: #f8fafc;
  border-color: #cbd5e1;
}

.gt-ux-eyebrow {
  font-size: 11px;
  font-weight: 800;
  letter-spacing: 0.1em;
  color: #64748b;
}

.gt-ux-title {
  margin: 4px 0 0;
  font-size: 24px;
  font-weight: 800;
  letter-spacing: -0.02em;
  color: #0f172a;
}

.gt-ux-lead {
  margin: 6px 0 0;
  font-size: 14.5px;
  color: #64748b;
  line-height: 1.45;
}

.gt-ux-btn {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  padding: 11px 16px;
  border-radius: 12px;
  font-size: 14px;
  font-weight: 700;
  cursor: pointer;
  border: none;
  transition: 0.18s ease;
  flex-shrink: 0;
}

.gt-ux-btn:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

.gt-ux-btn.is-primary {
  background: linear-gradient(135deg, #2563eb, #1d4ed8);
  color: #fff;
  box-shadow: 0 8px 18px rgba(37, 99, 235, 0.25);
}

.gt-ux-btn.is-primary:hover:not(:disabled) {
  transform: translateY(-1px);
}

.gt-ux-banner {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 12px 14px;
  border-radius: 12px;
  margin-bottom: 16px;
  font-size: 13px;
  font-weight: 600;
  background: #eff6ff;
  border: 1px solid #bfdbfe;
  color: #1d4ed8;
}

.gt-ux-banner.is-ok {
  background: #ecfdf5;
  border-color: #a7f3d0;
  color: #047857;
}

.gt-ux-banner.is-warn {
  background: #fffbeb;
  border-color: #fde68a;
  color: #b45309;
}

.gt-ux-banner.is-err {
  background: #fef2f2;
  border-color: #fecaca;
  color: #b91c1c;
}

.gt-ux-banner.is-idle {
  background: #f8fafc;
  border-color: #e2e8f0;
  color: #475569;
}

.gt-ux-checked-at {
  margin-left: 4px;
  font-weight: 600;
  opacity: 0.85;
}

.gt-ux-checking-bar {
  display: flex;
  align-items: center;
  gap: 10px;
  margin-bottom: 14px;
  padding: 10px 14px;
  border-radius: 12px;
  background: #eff6ff;
  border: 1px solid #bfdbfe;
  color: #1d4ed8;
  font-size: 13px;
  font-weight: 700;
}

.gt-ux-checking-bar__spin {
  width: 22px;
  height: 22px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
}

.gt-ux-body.is-dimmed {
  opacity: 0.55;
  pointer-events: none;
  transition: opacity 0.15s ease;
}

.gt-ux-idle-note {
  padding: 22px 20px;
  font-size: 13.5px;
  color: #64748b;
  line-height: 1.45;
}

.gt-ux-live-dot {
  width: 8px;
  height: 8px;
  border-radius: 50%;
  background: #94a3b8;
  flex-shrink: 0;
}

.gt-ux-live-dot.is-checking {
  background: #2563eb;
  box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.2);
  animation: gt-ux-pulse 1s ease-in-out infinite;
}

@keyframes gt-ux-pulse {
  0%, 100% { opacity: 1; }
  50% { opacity: 0.35; }
}

.gt-ux-live-dot.is-wss {
  background: #10b981;
  box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.2);
}

.gt-ux-live-dot.is-rest {
  background: #f59e0b;
  box-shadow: 0 0 0 3px rgba(245, 158, 11, 0.2);
}

.gt-ux-live-dot.is-down {
  background: #ef4444;
  box-shadow: 0 0 0 3px rgba(239, 68, 68, 0.2);
}

.gt-ux-tiles {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 14px;
  margin-bottom: 16px;
}

.gt-ux-tiles-4 {
  grid-template-columns: repeat(4, minmax(0, 1fr));
}

.gt-ux-tile {
  position: relative;
  overflow: hidden;
  border-radius: 18px;
  padding: 18px 18px 16px;
  border: 1px solid #e5e9f2;
  background: #fff;
  box-shadow: 0 4px 14px rgba(15, 23, 42, 0.04);
}

.gt-ux-tile-top {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 12px;
}

.gt-ux-ico {
  width: 40px;
  height: 40px;
  border-radius: 12px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  font-size: 15px;
  background: #f1f5f9;
  color: #64748b;
}

.gt-ux-ico.is-key { background: #e0e7ff; color: #4338ca; }
.gt-ux-ico.is-ws { background: #dbeafe; color: #1d4ed8; }
.gt-ux-ico.is-rest { background: #fef3c7; color: #b45309; }
.gt-ux-ico.is-active { background: #e0e7ff; color: #4338ca; }
.gt-ux-ico.is-brand { background: #e0e7ff; color: #4338ca; }

.gt-ux-yesno {
  margin-top: 12px;
  padding-top: 10px;
  border-top: 1px dashed #e2e8f0;
  font-size: 12.5px;
  font-weight: 600;
  color: #64748b;
}

.gt-ux-yesno strong { font-weight: 800; color: #0f172a; }
.gt-ux-yesno.is-on strong { color: #047857; }
.gt-ux-yesno.is-off strong { color: #b91c1c; }
.gt-ux-yesno.is-retry strong { color: #b45309; }
.gt-ux-yesno em { font-style: normal; color: #b45309; font-weight: 700; }

.gt-ux-pill {
  font-size: 10.5px;
  font-weight: 800;
  letter-spacing: 0.06em;
  text-transform: uppercase;
  padding: 4px 8px;
  border-radius: 999px;
  background: #eff6ff;
  color: #1d4ed8;
}

.gt-ux-pill.is-on,
.gt-ux-pill.is-wss {
  background: #ecfdf5;
  color: #047857;
}

.gt-ux-pill.is-rest {
  background: #fef3c7;
  color: #b45309;
}

.gt-ux-pill.is-down,
.gt-ux-pill.is-off {
  background: #f1f5f9;
  color: #64748b;
}

.gt-ux-tile h2 {
  margin: 0 0 4px;
  font-size: 22px;
  font-weight: 800;
  letter-spacing: -0.02em;
  color: #0f172a;
}

.gt-ux-tile p {
  margin: 0;
  font-size: 12.5px;
  color: #64748b;
  line-height: 1.4;
}

.gt-ux-tile.is-on {
  border-color: #a7f3d0;
  background: linear-gradient(180deg, #ecfdf5 0%, #fff 70%);
}
.gt-ux-tile.is-on h2 { color: #047857; }
.gt-ux-tile.is-on .gt-ux-ico { background: #d1fae5; color: #047857; }

.gt-ux-tile.is-retry {
  border-color: #fde68a;
  background: linear-gradient(180deg, #fffbeb 0%, #fff 70%);
}
.gt-ux-tile.is-retry h2 { color: #b45309; }
.gt-ux-tile.is-retry .gt-ux-ico { background: #fef3c7; color: #b45309; }

.gt-ux-tile.is-center.is-wss {
  border-color: #93c5fd;
  background: linear-gradient(180deg, #eff6ff 0%, #fff 70%);
}
.gt-ux-tile.is-center.is-wss h2 { color: #1d4ed8; }

.gt-ux-tile.is-center.is-rest {
  border-color: #fde68a;
  background: linear-gradient(180deg, #fffbeb 0%, #fff 70%);
}
.gt-ux-tile.is-center.is-rest h2 { color: #b45309; }

.gt-ux-tile.is-center.is-down {
  border-color: #fecaca;
  background: linear-gradient(180deg, #fef2f2 0%, #fff 70%);
}
.gt-ux-tile.is-center.is-down h2 { color: #b91c1c; }

.gt-ux-kpis {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 12px;
  margin-bottom: 16px;
}

.gt-ux-kpi {
  background: #fff;
  border: 1px solid #e5e9f2;
  border-radius: 14px;
  padding: 14px 16px;
  box-shadow: 0 4px 14px rgba(15, 23, 42, 0.03);
}

.gt-ux-kpi-label {
  display: block;
  font-size: 11px;
  font-weight: 800;
  letter-spacing: 0.06em;
  text-transform: uppercase;
  color: #64748b;
}

.gt-ux-kpi strong {
  display: block;
  margin-top: 6px;
  font-size: 18px;
  font-weight: 800;
  color: #0f172a;
}

.gt-ux-kpi strong.is-open { color: #047857; }

.gt-ux-card {
  background: #fff;
  border: 1px solid #e5e9f2;
  border-radius: 18px;
  overflow: hidden;
  box-shadow: 0 4px 14px rgba(15, 23, 42, 0.04);
  margin-bottom: 14px;
}

.gt-ux-card-head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  padding: 18px 20px;
  border-bottom: 1px solid #eef2f7;
}

.gt-ux-card-title {
  display: flex;
  align-items: center;
  gap: 12px;
  min-width: 0;
}

.gt-ux-card-title h2 {
  margin: 0 0 2px;
  font-size: 16px;
  font-weight: 800;
  color: #0f172a;
}

.gt-ux-card-title p {
  margin: 0;
  font-size: 12.5px;
  color: #64748b;
}

.gt-ux-card-title code {
  font-size: 11.5px;
  background: #f1f5f9;
  padding: 1px 6px;
  border-radius: 6px;
  color: #334155;
}

.gt-ux-rows {
  padding: 6px 20px 10px;
}

.gt-ux-row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
  padding: 14px 0;
  border-bottom: 1px dashed #e2e8f0;
}

.gt-ux-row:last-child { border-bottom: none; }

.gt-ux-row-label {
  display: block;
  font-size: 13.5px;
  font-weight: 700;
  color: #0f172a;
}

.gt-ux-row small {
  display: block;
  margin-top: 2px;
  font-size: 12px;
  color: #64748b;
}

.gt-ux-row strong {
  font-size: 13.5px;
  font-weight: 800;
  color: #1d2438;
  text-align: right;
}

.gt-ux-row strong.is-yes { color: #047857; }
.gt-ux-row strong.is-no { color: #b91c1c; }
.gt-ux-row strong.is-retry { color: #b45309; }

.gt-ux-mono {
  font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
  font-size: 12px !important;
  font-weight: 600 !important;
  word-break: break-all;
  color: #475569 !important;
}

.gt-ux-table-wrap {
  overflow-x: auto;
}

.gt-ux-table {
  width: 100%;
  border-collapse: collapse;
  font-size: 13.5px;
}

.gt-ux-table th {
  text-align: left;
  padding: 12px 16px;
  background: #f8fafc;
  color: #64748b;
  font-size: 11px;
  font-weight: 700;
  letter-spacing: 0.06em;
  text-transform: uppercase;
  border-bottom: 1px solid #e2e8f0;
}

.gt-ux-table td {
  padding: 13px 16px;
  border-bottom: 1px solid #f1f5f9;
  color: #1e293b;
}

.gt-ux-table td.is-sym {
  font-weight: 800;
  color: #0f172a;
}

.gt-ux-table td.is-up { color: #059669; font-weight: 700; }
.gt-ux-table td.is-dn { color: #dc2626; font-weight: 700; }

.gt-ux-table td.is-empty {
  text-align: center;
  color: #64748b;
  padding: 28px 16px;
  font-weight: 600;
}

.gt-ux-src-tag {
  display: inline-flex;
  padding: 3px 8px;
  border-radius: 999px;
  background: #eff6ff;
  color: #1d4ed8;
  font-size: 11px;
  font-weight: 800;
}

.gt-ux-mono-cell {
  font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
  font-size: 11.5px;
  color: #64748b;
}

@media (max-width: 1100px) {
  .gt-ux-tiles-4 {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}

@media (max-width: 900px) {
  .gt-ux-tiles,
  .gt-ux-kpis {
    grid-template-columns: 1fr 1fr;
  }
}

@media (max-width: 640px) {
  .gt-ux {
    padding: 16px 14px 32px;
  }
  .gt-ux-head {
    flex-direction: column;
  }
  .gt-ux-tiles,
  .gt-ux-kpis {
    grid-template-columns: 1fr;
  }
}
</style>
