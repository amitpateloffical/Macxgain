<template>
  <div class="app">
    <header class="nav">
      <button type="button" class="nav-back" @click="$router.push('/user/dashboard')" aria-label="Back">
        <i class="fas fa-chevron-left"></i>
      </button>
      <div class="nav-title">AI Predictions</div>
      <div class="nav-date">{{ sessionLabel }}</div>
    </header>

    <div class="scroll">
      <div v-if="loading" class="empty">
        <div class="spin"></div>
        <p>Loading today’s calls…</p>
      </div>

      <div v-else-if="!featureEnabled" class="empty">
        <div class="empty-ico"><i class="fas fa-pause-circle"></i></div>
        <h2>Paused</h2>
        <p>AI Predictions are temporarily unavailable. Check back later.</p>
      </div>

      <div v-else-if="!enabled" class="empty">
        <div class="empty-ico"><i class="fas fa-lock"></i></div>
        <h2>Locked</h2>
        <p>Ask admin to turn on AI Prediction for your account.</p>
      </div>

      <div v-else-if="!tips.length" class="empty">
        <div class="empty-ico"><i class="fas fa-robot"></i></div>
        <h2>No call yet</h2>
        <p>{{ windowOpen ? 'Waiting for a clear setup.' : 'New calls drop next market open.' }}</p>
      </div>

      <template v-else>
        <p class="hint">Today’s index option calls · refreshes every hour</p>

        <article
          v-for="tip in tips"
          :key="tip.id || tip.underlying"
          class="sheet"
          :class="tip.side === 'CE' ? 'ce' : 'pe'"
        >
          <div class="sheet-row">
            <div class="sym">
              <span class="sym-ico"><i class="fas fa-robot"></i></span>
              <div>
                <strong>{{ tip.underlying }}</strong>
                <small>{{ tip.confidence || 'Medium' }} confidence</small>
              </div>
            </div>
            <span class="pill">{{ tip.side }}</span>
          </div>

          <div class="call-line">
            <span>BUY</span>
            <b>{{ fmtStrike(tip.strike) }}</b>
            <em>{{ tip.side }}</em>
          </div>

          <p class="why">{{ tip.reason }}</p>

          <div class="stats">
            <div>
              <small>Entry</small>
              <b>{{ fmt(tip.entry_hint) }}</b>
            </div>
            <div class="up">
              <small>Target</small>
              <b>{{ fmt(tip.target_hint) }}</b>
            </div>
            <div class="dn">
              <small>Stop</small>
              <b>{{ fmt(tip.stop_hint) }}</b>
            </div>
          </div>

          <div class="sheet-foot">
            <span v-if="tip.expiry">Exp {{ tip.expiry }}</span>
            <span v-if="tip.spot">Spot {{ fmt(tip.spot) }}</span>
            <span v-if="tip.score != null">Score {{ Number(tip.score).toFixed(0) }}</span>
          </div>
        </article>

        <p class="note">{{ disclaimer }}</p>
      </template>
    </div>
  </div>
</template>

<script setup>
import { computed, ref, onMounted, onUnmounted } from 'vue';
import axios from '@axios';

const loading = ref(true);
const featureEnabled = ref(true);
const enabled = ref(false);
const tips = ref([]);
const sessionDate = ref('');
const windowOpen = ref(false);
const disclaimer = ref('Informational only. Not investment advice. Markets involve risk.');
let pollTimer = null;

const sessionLabel = computed(() => {
  if (!sessionDate.value) return 'Today';
  try {
    const d = new Date(`${sessionDate.value}T00:00:00`);
    return d.toLocaleDateString('en-IN', { day: 'numeric', month: 'short' });
  } catch (_) {
    return sessionDate.value;
  }
});

const fmt = (n) => {
  const v = Number(n);
  if (!Number.isFinite(v)) return '—';
  return v.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
};

const fmtStrike = (n) => {
  const v = Number(n);
  if (!Number.isFinite(v)) return '—';
  return Math.abs(v - Math.round(v)) < 0.001
    ? Math.round(v).toLocaleString('en-IN')
    : v.toLocaleString('en-IN', { maximumFractionDigits: 2 });
};

const loadTips = async () => {
  try {
    const res = await axios.get('/ai-predictions/today');
    const data = res.data || {};
    featureEnabled.value = data.feature_enabled !== false;
    enabled.value = !!data.enabled && featureEnabled.value;
    tips.value = Array.isArray(data.tips) ? data.tips : [];
    sessionDate.value = data.session_date || '';
    windowOpen.value = !!data.window_open;
    if (data.disclaimer) disclaimer.value = data.disclaimer;
    try {
      const raw = localStorage.getItem('userData');
      if (raw) {
        const u = JSON.parse(raw);
        u.ai_predictions_enabled = !!data.enabled && featureEnabled.value;
        localStorage.setItem('userData', JSON.stringify(u));
      }
    } catch (_) {}
  } catch (e) {
    featureEnabled.value = false;
    enabled.value = false;
    tips.value = [];
  } finally {
    loading.value = false;
  }
};

onMounted(() => {
  loadTips();
  pollTimer = setInterval(loadTips, 5 * 60 * 1000);
});

onUnmounted(() => {
  if (pollTimer) clearInterval(pollTimer);
});
</script>

<style scoped>
.app {
  min-height: 100vh;
  max-width: 430px;
  margin: 0 auto;
  background: #f2f4f7;
  color: #0f172a;
  font-family: -apple-system, BlinkMacSystemFont, 'Plus Jakarta Sans', 'Inter', sans-serif;
  display: flex;
  flex-direction: column;
  box-sizing: border-box;
}

.nav {
  position: sticky;
  top: 0;
  z-index: 20;
  display: flex;
  align-items: center;
  justify-content: space-between;
  height: 56px;
  padding: 0 12px;
  padding-top: env(safe-area-inset-top);
  background: rgba(255, 255, 255, 0.92);
  backdrop-filter: saturate(180%) blur(16px);
  -webkit-backdrop-filter: saturate(180%) blur(16px);
  border-bottom: 0.5px solid rgba(15, 23, 42, 0.08);
}

.nav-back {
  width: 36px;
  height: 36px;
  border: 0;
  border-radius: 50%;
  background: #eef2f6;
  color: #0f172a;
  display: grid;
  place-items: center;
  cursor: pointer;
}

.nav-title {
  position: absolute;
  left: 50%;
  transform: translateX(-50%);
  font-size: 17px;
  font-weight: 700;
  letter-spacing: -0.02em;
  pointer-events: none;
}

.nav-date {
  font-size: 12px;
  font-weight: 700;
  color: #2563eb;
  background: #eff6ff;
  border-radius: 999px;
  padding: 5px 10px;
}

.scroll {
  flex: 1;
  padding: 14px 14px calc(108px + env(safe-area-inset-bottom));
}

.hint {
  margin: 0 4px 12px;
  font-size: 13px;
  color: #64748b;
  font-weight: 500;
}

.sheet {
  background: #fff;
  border-radius: 18px;
  padding: 14px;
  margin-bottom: 12px;
  box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04), 0 8px 24px rgba(15, 23, 42, 0.04);
}

.sheet-row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 10px;
}

.sym {
  display: flex;
  align-items: center;
  gap: 10px;
  min-width: 0;
}

.sym-ico {
  width: 40px;
  height: 40px;
  border-radius: 12px;
  display: grid;
  place-items: center;
  background: #eff6ff;
  color: #2563eb;
  flex-shrink: 0;
}

.sym strong {
  display: block;
  font-size: 15px;
  letter-spacing: 0.02em;
}

.sym small {
  display: block;
  margin-top: 1px;
  font-size: 12px;
  color: #64748b;
  font-weight: 600;
}

.pill {
  font-size: 12px;
  font-weight: 800;
  letter-spacing: 0.04em;
  padding: 6px 10px;
  border-radius: 999px;
  color: #fff;
  background: #059669;
}

.sheet.pe .pill { background: #dc2626; }
.sheet.pe .sym-ico { background: #fef2f2; color: #dc2626; }

.call-line {
  display: flex;
  align-items: baseline;
  gap: 8px;
  margin: 14px 0 8px;
}

.call-line span {
  font-size: 12px;
  font-weight: 800;
  letter-spacing: 0.08em;
  color: #059669;
}

.sheet.pe .call-line span,
.sheet.pe .call-line em { color: #dc2626; }

.call-line b {
  font-family: 'JetBrains Mono', ui-monospace, SFMono-Regular, Menlo, monospace;
  font-size: 28px;
  letter-spacing: -0.04em;
  line-height: 1;
}

.call-line em {
  font-style: normal;
  font-size: 16px;
  font-weight: 800;
  color: #059669;
}

.why {
  margin: 0 0 12px;
  font-size: 13px;
  line-height: 1.4;
  color: #64748b;
}

.stats {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 8px;
}

.stats > div {
  background: #f8fafc;
  border-radius: 12px;
  padding: 8px 6px;
  text-align: center;
}

.stats small {
  display: block;
  font-size: 10px;
  font-weight: 700;
  letter-spacing: 0.04em;
  text-transform: uppercase;
  color: #94a3b8;
  margin-bottom: 3px;
}

.stats b {
  font-family: 'JetBrains Mono', ui-monospace, SFMono-Regular, Menlo, monospace;
  font-size: 12px;
}

.stats .up { background: #ecfdf5; }
.stats .up b { color: #059669; }
.stats .dn { background: #fef2f2; }
.stats .dn b { color: #dc2626; }

.sheet-foot {
  display: flex;
  flex-wrap: wrap;
  gap: 8px 12px;
  margin-top: 12px;
  padding-top: 10px;
  border-top: 0.5px solid #e2e8f0;
  font-size: 11px;
  font-weight: 600;
  color: #94a3b8;
}

.note {
  margin: 4px 6px 0;
  font-size: 11px;
  line-height: 1.4;
  color: #94a3b8;
  text-align: center;
}

.empty {
  text-align: center;
  padding: 72px 20px;
  color: #64748b;
}

.empty-ico {
  width: 64px;
  height: 64px;
  margin: 0 auto 14px;
  border-radius: 20px;
  background: #fff;
  display: grid;
  place-items: center;
  font-size: 22px;
  color: #2563eb;
  box-shadow: 0 8px 20px rgba(15, 23, 42, 0.06);
}

.empty h2 {
  margin: 0 0 6px;
  color: #0f172a;
  font-size: 18px;
}

.empty p { margin: 0; font-size: 14px; }

.spin {
  width: 28px;
  height: 28px;
  margin: 0 auto 12px;
  border-radius: 50%;
  border: 3px solid #e2e8f0;
  border-top-color: #2563eb;
  animation: spin 0.7s linear infinite;
}

@keyframes spin { to { transform: rotate(360deg); } }
</style>
