<template>
  <div class="ap-page">
    <AdminMobileNav />

    <div class="ap-head">
      <div>
        <div class="ap-eyebrow">ADMIN · LIVE DESK</div>
        <h1 class="ap-title">AI Predictions</h1>
        <p class="ap-sub">
          Same tips users receive today — copy &amp; share manually when needed
          <span v-if="sessionDate"> · {{ sessionLabel }}</span>
        </p>
      </div>
      <div class="ap-actions">
        <button type="button" class="ap-btn ghost" :disabled="loading" @click="load">
          Refresh
        </button>
        <button type="button" class="ap-btn primary" :disabled="generating" @click="regenerate">
          {{ generating ? 'Generating…' : 'Generate now' }}
        </button>
      </div>
    </div>

    <div class="ap-meta">
      <span class="ap-chip" :class="windowOpen ? 'on' : 'off'">
        Window {{ windowOpen ? 'open' : 'closed' }}
      </span>
      <span class="ap-chip">{{ activeTips.length }} active</span>
      <span class="ap-chip">{{ enabledUsers.length }} users AI-on</span>
    </div>

    <div v-if="loading" class="ap-state">Loading today’s predictions…</div>
    <div v-else-if="error" class="ap-state err">{{ error }}</div>

    <template v-else>
      <section class="ap-section">
        <h2>Today’s tips (user feed)</h2>
        <p v-if="!tips.length" class="ap-empty">No tips generated for this session yet.</p>

        <div v-else class="ap-grid">
          <article
            v-for="tip in tips"
            :key="tip.id || tip.underlying"
            class="ap-card"
            :class="[
              tip.status === 'active' ? (tip.side === 'CE' ? 'ce' : 'pe') : 'idle',
            ]"
          >
            <div class="ap-card-top">
              <div>
                <strong>{{ tip.underlying }}</strong>
                <small>{{ tip.confidence || '—' }} · {{ tip.status || '—' }}</small>
              </div>
              <span class="ap-pill">{{ tip.status === 'active' ? tip.side : 'NO TRADE' }}</span>
            </div>

            <div v-if="tip.status === 'active'" class="ap-call">
              BUY <b>{{ fmtStrike(tip.strike) }}</b> {{ tip.side }}
            </div>
            <p class="ap-reason">{{ tip.reason || tip.title || '—' }}</p>

            <div v-if="tip.status === 'active'" class="ap-stats">
              <div><small>Entry</small><b>{{ fmt(tip.entry_hint) }}</b></div>
              <div><small>Target</small><b>{{ fmt(tip.target_hint) }}</b></div>
              <div><small>Stop</small><b>{{ fmt(tip.stop_hint) }}</b></div>
            </div>

            <div class="ap-foot">
              <span v-if="tip.spot">Spot {{ fmt(tip.spot) }}</span>
              <span v-if="tip.expiry">Exp {{ tip.expiry }}</span>
              <span v-if="tip.score != null">Score {{ Number(tip.score).toFixed(0) }}</span>
            </div>

            <button type="button" class="ap-copy" @click="copyTip(tip)">
              {{ copiedId === tip.id ? 'Copied' : 'Copy for WhatsApp / manual share' }}
            </button>
          </article>
        </div>
      </section>

      <section class="ap-section">
        <h2>Users with AI Prediction On</h2>
        <p class="ap-hint">Share the copied tip with these accounts manually if needed.</p>
        <p v-if="!enabledUsers.length" class="ap-empty">No users have AI Prediction enabled.</p>
        <div v-else class="ap-users">
          <div v-for="u in enabledUsers" :key="u.id" class="ap-user">
            <div>
              <strong>{{ u.name || 'User' }}</strong>
              <small>#{{ u.id }} · {{ u.email || '—' }}</small>
            </div>
            <span v-if="u.phone" class="ap-phone">{{ u.phone }}</span>
          </div>
        </div>
      </section>

      <p class="ap-note">{{ disclaimer }}</p>
    </template>
  </div>
</template>

<script setup>
import { computed, onMounted, onUnmounted, ref } from 'vue';
import axios from '@axios';
import AdminMobileNav from '../../components/AdminMobileNav.vue';

const loading = ref(true);
const generating = ref(false);
const error = ref('');
const tips = ref([]);
const enabledUsers = ref([]);
const sessionDate = ref('');
const windowOpen = ref(false);
const disclaimer = ref('Informational only. Not investment advice. Markets involve risk.');
const copiedId = ref(null);
let pollTimer = null;

const activeTips = computed(() => tips.value.filter((t) => t.status === 'active'));

const sessionLabel = computed(() => {
  if (!sessionDate.value) return '';
  try {
    return new Date(`${sessionDate.value}T00:00:00`).toLocaleDateString('en-IN', {
      weekday: 'short',
      day: 'numeric',
      month: 'short',
      year: 'numeric',
    });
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

const tipMessage = (tip) => {
  if (tip.status !== 'active') {
    return [
      `AI Prediction · ${tip.underlying}`,
      `Status: NO TRADE`,
      tip.reason || tip.title || '',
      `Session: ${tip.market_session_date || sessionDate.value || 'today'}`,
      'Informational only. Not investment advice.',
    ]
      .filter(Boolean)
      .join('\n');
  }

  return [
    `AI Prediction · ${tip.underlying}`,
    `BUY ${fmtStrike(tip.strike)} ${tip.side}`,
    `Entry: ${fmt(tip.entry_hint)} | Target: ${fmt(tip.target_hint)} | Stop: ${fmt(tip.stop_hint)}`,
    tip.expiry ? `Expiry: ${tip.expiry}` : null,
    tip.spot != null ? `Spot: ${fmt(tip.spot)}` : null,
    tip.confidence ? `Confidence: ${tip.confidence}` : null,
    tip.reason ? `Why: ${tip.reason}` : null,
    'Informational only. Not investment advice.',
  ]
    .filter(Boolean)
    .join('\n');
};

const copyTip = async (tip) => {
  const text = tipMessage(tip);
  try {
    await navigator.clipboard.writeText(text);
    copiedId.value = tip.id;
    setTimeout(() => {
      if (copiedId.value === tip.id) copiedId.value = null;
    }, 2000);
  } catch (_) {
    window.prompt('Copy this tip:', text);
  }
};

const load = async () => {
  error.value = '';
  try {
    const res = await axios.get('/ai-predictions/admin');
    const data = res.data || {};
    tips.value = Array.isArray(data.tips) ? data.tips : [];
    enabledUsers.value = Array.isArray(data.enabled_users) ? data.enabled_users : [];
    sessionDate.value = data.session_date || '';
    windowOpen.value = !!data.window_open;
    if (data.disclaimer) disclaimer.value = data.disclaimer;
  } catch (e) {
    error.value = e?.response?.data?.message || 'Failed to load AI predictions';
    tips.value = [];
    enabledUsers.value = [];
  } finally {
    loading.value = false;
  }
};

const regenerate = async () => {
  generating.value = true;
  error.value = '';
  try {
    await axios.post('/ai-predictions/generate', { force: true });
    await load();
  } catch (e) {
    error.value = e?.response?.data?.message || 'Generate failed';
  } finally {
    generating.value = false;
  }
};

onMounted(() => {
  load();
  pollTimer = setInterval(load, 5 * 60 * 1000);
});

onUnmounted(() => {
  if (pollTimer) clearInterval(pollTimer);
});
</script>

<style scoped>
.ap-page {
  max-width: 1100px;
  margin: 0 auto;
  padding: 22px 20px 100px;
  color: #0f172a;
  font-family: 'Plus Jakarta Sans', Inter, system-ui, sans-serif;
}

.ap-head {
  display: flex;
  justify-content: space-between;
  gap: 16px;
  align-items: flex-start;
  flex-wrap: wrap;
  margin-bottom: 14px;
}

.ap-eyebrow {
  font-size: 11px;
  font-weight: 800;
  letter-spacing: 0.08em;
  color: #64748b;
}

.ap-title {
  margin: 4px 0 6px;
  font-size: 28px;
  font-weight: 800;
  letter-spacing: -0.03em;
}

.ap-sub {
  margin: 0;
  color: #64748b;
  font-size: 14px;
}

.ap-actions {
  display: flex;
  gap: 8px;
  flex-wrap: wrap;
}

.ap-btn {
  border-radius: 10px;
  padding: 10px 14px;
  font-size: 13px;
  font-weight: 700;
  cursor: pointer;
  border: 1px solid transparent;
}

.ap-btn:disabled {
  opacity: 0.55;
  cursor: not-allowed;
}

.ap-btn.ghost {
  background: #fff;
  border-color: #e2e8f0;
  color: #334155;
}

.ap-btn.primary {
  background: linear-gradient(135deg, #2563eb, #1d4ed8);
  color: #fff;
  box-shadow: 0 8px 18px rgba(37, 99, 235, 0.25);
}

.ap-meta {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
  margin-bottom: 18px;
}

.ap-chip {
  font-size: 12px;
  font-weight: 700;
  padding: 6px 10px;
  border-radius: 999px;
  background: #f1f5f9;
  color: #475569;
}

.ap-chip.on {
  background: #dcfce7;
  color: #166534;
}

.ap-chip.off {
  background: #fee2e2;
  color: #991b1b;
}

.ap-section {
  margin-bottom: 28px;
}

.ap-section h2 {
  margin: 0 0 8px;
  font-size: 16px;
  font-weight: 800;
}

.ap-hint {
  margin: 0 0 12px;
  color: #64748b;
  font-size: 13px;
}

.ap-empty,
.ap-state {
  padding: 28px;
  border-radius: 14px;
  background: #f8fafc;
  border: 1px dashed #cbd5e1;
  color: #64748b;
  text-align: center;
}

.ap-state.err {
  background: #fff1f2;
  border-color: #fecdd3;
  color: #be123c;
}

.ap-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
  gap: 14px;
}

.ap-card {
  background: #fff;
  border: 1px solid #e2e8f0;
  border-radius: 16px;
  padding: 16px;
  box-shadow: 0 10px 28px rgba(15, 23, 42, 0.04);
}

.ap-card.ce {
  border-top: 3px solid #16a34a;
}

.ap-card.pe {
  border-top: 3px solid #dc2626;
}

.ap-card.idle {
  border-top: 3px solid #94a3b8;
  opacity: 0.92;
}

.ap-card-top {
  display: flex;
  justify-content: space-between;
  gap: 10px;
  margin-bottom: 10px;
}

.ap-card-top strong {
  display: block;
  font-size: 15px;
}

.ap-card-top small {
  color: #64748b;
  font-size: 12px;
}

.ap-pill {
  align-self: flex-start;
  font-size: 11px;
  font-weight: 800;
  letter-spacing: 0.04em;
  padding: 4px 8px;
  border-radius: 999px;
  background: #0f172a;
  color: #fff;
}

.ap-call {
  font-size: 18px;
  font-weight: 800;
  margin-bottom: 8px;
}

.ap-reason {
  margin: 0 0 12px;
  color: #334155;
  font-size: 13.5px;
  line-height: 1.45;
}

.ap-stats {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 8px;
  margin-bottom: 10px;
}

.ap-stats small {
  display: block;
  color: #94a3b8;
  font-size: 11px;
  font-weight: 700;
}

.ap-stats b {
  font-size: 13px;
}

.ap-foot {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
  color: #64748b;
  font-size: 11.5px;
  margin-bottom: 12px;
}

.ap-copy {
  width: 100%;
  border: 1px solid #bfdbfe;
  background: #eff6ff;
  color: #1d4ed8;
  border-radius: 10px;
  padding: 9px 12px;
  font-size: 12.5px;
  font-weight: 700;
  cursor: pointer;
}

.ap-copy:hover {
  background: #dbeafe;
}

.ap-users {
  display: flex;
  flex-direction: column;
  gap: 8px;
}

.ap-user {
  display: flex;
  justify-content: space-between;
  gap: 12px;
  align-items: center;
  padding: 12px 14px;
  border-radius: 12px;
  background: #fff;
  border: 1px solid #e2e8f0;
}

.ap-user strong {
  display: block;
  font-size: 14px;
}

.ap-user small {
  color: #64748b;
  font-size: 12px;
}

.ap-phone {
  font-size: 13px;
  font-weight: 700;
  color: #0f172a;
}

.ap-note {
  margin-top: 8px;
  color: #94a3b8;
  font-size: 12px;
}

@media (max-width: 720px) {
  .ap-page {
    padding: 16px 14px 110px;
  }
  .ap-title {
    font-size: 22px;
  }
}
</style>
