<template>
  <div class="mg-ap-page">
    <AdminMobileNav />

    <!-- Header -->
    <div class="mg-ap-head">
      <div class="mg-ap-head-left">
        <button type="button" class="mg-ap-back" @click="$router.push('/admin/dashboard')" title="Back">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="m15 18-6-6 6-6"/></svg>
        </button>
        <div>
          <div class="mg-ap-eyebrow">ADMIN · SIGNAL DESK</div>
          <h1 class="mg-ap-title">AI Predictions</h1>
          <p class="mg-ap-sub">
            Live tips currently shown to enabled users
            <span v-if="sessionLabel"> · {{ sessionLabel }}</span>
          </p>
        </div>
      </div>
      <div class="mg-ap-actions">
        <button type="button" class="mg-ap-btn ghost" :disabled="loading || generating" @click="load">
          <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M21 12a9 9 0 1 1-2.64-6.36"/><polyline points="21 3 21 9 15 9"/></svg>
          <span>Refresh</span>
        </button>
        <button type="button" class="mg-ap-btn primary" :disabled="generating || !featureEnabled" @click="regenerate">
          <svg v-if="!generating" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M13 2 3 14h9l-1 8 10-12h-9l1-8z"/></svg>
          <span class="mg-ap-spin" v-else></span>
          <span>{{ generating ? 'Generating…' : 'Generate now' }}</span>
        </button>
      </div>
    </div>

    <!-- KPI strip -->
    <div class="mg-ap-kpis">
      <div class="mg-ap-kpi">
        <div class="mg-ap-kpi-top">
          <span>Market window</span>
          <span class="mg-ap-dot" :class="windowOpen ? 'on' : 'off'"></span>
        </div>
        <div class="mg-ap-kpi-val" :class="windowOpen ? 'ok' : 'bad'">
          {{ windowOpen ? 'Open' : 'Closed' }}
        </div>
        <div class="mg-ap-kpi-hint">Mon–Fri tip window</div>
      </div>
      <div class="mg-ap-kpi">
        <div class="mg-ap-kpi-top"><span>Active calls</span></div>
        <div class="mg-ap-kpi-val">{{ activeTips.length }}</div>
        <div class="mg-ap-kpi-hint">Shown on user feed</div>
      </div>
      <div class="mg-ap-kpi">
        <div class="mg-ap-kpi-top"><span>No-trade</span></div>
        <div class="mg-ap-kpi-val muted">{{ idleTips.length }}</div>
        <div class="mg-ap-kpi-hint">Waiting for setup</div>
      </div>
      <div class="mg-ap-kpi accent">
        <div class="mg-ap-kpi-top"><span>AI-enabled users</span></div>
        <div class="mg-ap-kpi-val accent">{{ enabledUsers.length }}</div>
        <div class="mg-ap-kpi-hint">Manual share targets</div>
      </div>
    </div>

    <div v-if="!loading && !featureEnabled" class="mg-ap-paused">
      <strong>AI Predictions paused on server</strong>
      <span>Cron + live tips are off until re-enabled.</span>
    </div>

    <div v-if="toast" class="mg-ap-toast">{{ toast }}</div>

    <div v-if="loading" class="mg-ap-state">
      <div class="mg-ap-spinner"></div>
      <p>Loading today’s predictions…</p>
    </div>

    <div v-else-if="error" class="mg-ap-state err">
      <p>{{ error }}</p>
      <button type="button" class="mg-ap-btn ghost" @click="load">Try again</button>
    </div>

    <template v-else>
      <!-- Tips -->
      <section class="mg-ap-panel">
        <div class="mg-ap-panel-head">
          <div>
            <h2>Today’s user feed</h2>
            <p>Identical signals users see on their AI Predictions screen</p>
          </div>
          <span class="mg-ap-count">{{ tips.length }} tip{{ tips.length === 1 ? '' : 's' }}</span>
        </div>

        <div v-if="!tips.length" class="mg-ap-empty">
          <div class="mg-ap-empty-ico">
            <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M13 2 3 14h9l-1 8 10-12h-9l1-8z"/></svg>
          </div>
          <h3>No tips yet</h3>
          <p>Generate now to create today’s NIFTY / BANKNIFTY calls.</p>
          <button type="button" class="mg-ap-btn primary" :disabled="generating" @click="regenerate">
            Generate now
          </button>
        </div>

        <div v-else class="mg-ap-grid">
          <article
            v-for="tip in tips"
            :key="tip.id || tip.underlying"
            class="mg-ap-card"
            :class="cardClass(tip)"
          >
            <div class="mg-ap-card-rail" aria-hidden="true"></div>

            <div class="mg-ap-card-body">
              <div class="mg-ap-card-top">
                <div class="mg-ap-sym">
                  <span class="mg-ap-sym-badge">{{ tip.underlying?.slice(0, 2) || 'AI' }}</span>
                  <div>
                    <strong>{{ tip.underlying }}</strong>
                    <small>
                      {{ tip.confidence || '—' }} confidence
                      <template v-if="tip.generated_at"> · {{ timeLabel(tip.generated_at) }}</template>
                    </small>
                  </div>
                </div>
                <span class="mg-ap-side" :class="tip.status === 'active' ? tip.side?.toLowerCase() : 'idle'">
                  {{ tip.status === 'active' ? tip.side : 'NO TRADE' }}
                </span>
              </div>

              <div v-if="tip.status === 'active'" class="mg-ap-call">
                <span class="mg-ap-buy">BUY</span>
                <span class="mg-ap-strike">{{ fmtStrike(tip.strike) }}</span>
                <span class="mg-ap-side-inline">{{ tip.side }}</span>
              </div>
              <div v-else class="mg-ap-call idle-call">Standing aside</div>

              <p class="mg-ap-reason">{{ tip.reason || tip.title || '—' }}</p>

              <div v-if="tip.status === 'active'" class="mg-ap-stats">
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

              <div class="mg-ap-meta-row">
                <span v-if="tip.spot != null">Spot {{ fmt(tip.spot) }}</span>
                <span v-if="tip.expiry">Exp {{ tip.expiry }}</span>
                <span v-if="tip.score != null">Score {{ Number(tip.score).toFixed(0) }}</span>
              </div>

              <div class="mg-ap-card-actions">
                <button type="button" class="mg-ap-copy" @click="copyTip(tip)">
                  <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><rect width="14" height="14" x="8" y="8" rx="2"/><path d="M4 16V4a2 2 0 0 1 2-2h12"/></svg>
                  <span>{{ copiedId === tip.id ? 'Copied' : 'Copy tip' }}</span>
                </button>
                <button
                  v-if="tip.status === 'active'"
                  type="button"
                  class="mg-ap-copy soft"
                  @click="copyTip(tip, true)"
                >
                  WhatsApp format
                </button>
              </div>
            </div>
          </article>
        </div>
      </section>

      <!-- Enabled users -->
      <section class="mg-ap-panel">
        <div class="mg-ap-panel-head">
          <div>
            <h2>AI-enabled users</h2>
            <p>Share a copied tip with these accounts manually if needed</p>
          </div>
          <span class="mg-ap-count">{{ enabledUsers.length }}</span>
        </div>

        <div v-if="!enabledUsers.length" class="mg-ap-empty compact">
          <p>No users have AI Prediction enabled. Turn it on from User Management.</p>
        </div>

        <div v-else class="mg-ap-table-wrap">
          <table class="mg-ap-table">
            <thead>
              <tr>
                <th>User</th>
                <th>Contact</th>
                <th></th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="u in enabledUsers" :key="u.id">
                <td>
                  <div class="mg-ap-user-cell">
                    <span class="mg-ap-avatar">{{ initials(u.name) }}</span>
                    <div>
                      <strong>{{ u.name || 'User' }}</strong>
                      <small>#{{ u.id }}</small>
                    </div>
                  </div>
                </td>
                <td>
                  <div class="mg-ap-contact">
                    <span>{{ u.email || '—' }}</span>
                    <small v-if="u.phone">{{ u.phone }}</small>
                  </div>
                </td>
                <td class="mg-ap-td-actions">
                  <button
                    v-if="u.phone"
                    type="button"
                    class="mg-ap-mini"
                    @click="copyText(u.phone, 'Phone copied')"
                  >
                    Copy phone
                  </button>
                  <button
                    v-if="u.email"
                    type="button"
                    class="mg-ap-mini"
                    @click="copyText(u.email, 'Email copied')"
                  >
                    Copy email
                  </button>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </section>

      <p class="mg-ap-note">{{ disclaimer }}</p>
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
const featureEnabled = ref(true);
const tips = ref([]);
const enabledUsers = ref([]);
const sessionDate = ref('');
const windowOpen = ref(false);
const disclaimer = ref('Informational only. Not investment advice. Markets involve risk.');
const copiedId = ref(null);
const toast = ref('');
let pollTimer = null;
let toastTimer = null;

const activeTips = computed(() => tips.value.filter((t) => t.status === 'active'));
const idleTips = computed(() => tips.value.filter((t) => t.status !== 'active'));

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

const cardClass = (tip) => {
  if (tip.status !== 'active') return 'is-idle';
  return tip.side === 'CE' ? 'is-ce' : 'is-pe';
};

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

const timeLabel = (iso) => {
  try {
    return new Date(iso).toLocaleTimeString('en-IN', {
      hour: '2-digit',
      minute: '2-digit',
      hour12: true,
    });
  } catch (_) {
    return '';
  }
};

const initials = (name) => {
  const parts = String(name || 'U').trim().split(/\s+/).slice(0, 2);
  return parts.map((p) => p[0]?.toUpperCase() || '').join('') || 'U';
};

const showToast = (msg) => {
  toast.value = msg;
  if (toastTimer) clearTimeout(toastTimer);
  toastTimer = setTimeout(() => {
    toast.value = '';
  }, 2200);
};

const tipMessage = (tip, whatsapp = false) => {
  const line = (s) => s;
  if (tip.status !== 'active') {
    const lines = [
      `AI Prediction · ${tip.underlying}`,
      `Status: NO TRADE`,
      tip.reason || tip.title || '',
      `Session: ${tip.market_session_date || sessionDate.value || 'today'}`,
      'Informational only. Not investment advice.',
    ].filter(Boolean);
    return whatsapp ? lines.join('\n') : lines.join('\n');
  }

  const lines = [
    `*AI Prediction · ${tip.underlying}*`,
    `BUY ${fmtStrike(tip.strike)} ${tip.side}`,
    `Entry: ${fmt(tip.entry_hint)}`,
    `Target: ${fmt(tip.target_hint)}`,
    `Stop: ${fmt(tip.stop_hint)}`,
    tip.expiry ? `Expiry: ${tip.expiry}` : null,
    tip.spot != null ? `Spot: ${fmt(tip.spot)}` : null,
    tip.confidence ? `Confidence: ${tip.confidence}` : null,
    tip.reason ? `Why: ${tip.reason}` : null,
    '_Informational only. Not investment advice._',
  ].filter(Boolean);

  if (!whatsapp) {
    return lines
      .map((l) => String(l).replace(/^\*|\*$/g, '').replace(/^_|_$/g, ''))
      .join('\n');
  }
  return lines.map(line).join('\n');
};

const copyText = async (text, okMsg = 'Copied') => {
  try {
    await navigator.clipboard.writeText(text);
    showToast(okMsg);
  } catch (_) {
    window.prompt('Copy:', text);
  }
};

const copyTip = async (tip, whatsapp = false) => {
  await copyText(tipMessage(tip, whatsapp), whatsapp ? 'WhatsApp text copied' : 'Tip copied');
  copiedId.value = tip.id;
  setTimeout(() => {
    if (copiedId.value === tip.id) copiedId.value = null;
  }, 2000);
};

const load = async () => {
  error.value = '';
  try {
    const res = await axios.get('/ai-predictions/admin');
    const data = res.data || {};
    featureEnabled.value = data.feature_enabled !== false;
    tips.value = Array.isArray(data.tips) ? data.tips : [];
    enabledUsers.value = Array.isArray(data.enabled_users) ? data.enabled_users : [];
    sessionDate.value = data.session_date || '';
    windowOpen.value = !!data.window_open;
    if (data.disclaimer) disclaimer.value = data.disclaimer;
    if (!featureEnabled.value && data.message) error.value = '';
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
    showToast('Predictions refreshed');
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
  if (toastTimer) clearTimeout(toastTimer);
});
</script>

<style scoped>
.mg-ap-page {
  --ink: #0f172a;
  --muted: #64748b;
  --line: #e2e8f0;
  --panel: #ffffff;
  --soft: #f8fafc;
  --blue: #2563eb;
  --blue-deep: #1d4ed8;
  --ce: #059669;
  --pe: #dc2626;
  max-width: 1120px;
  margin: 0 auto;
  padding: 22px 20px 110px;
  color: var(--ink);
  font-family: 'Plus Jakarta Sans', Inter, system-ui, sans-serif;
}

.mg-ap-head {
  display: flex;
  justify-content: space-between;
  gap: 16px;
  align-items: flex-start;
  flex-wrap: wrap;
  margin-bottom: 18px;
}

.mg-ap-head-left {
  display: flex;
  gap: 12px;
  align-items: flex-start;
}

.mg-ap-back {
  width: 40px;
  height: 40px;
  border-radius: 11px;
  border: 1px solid var(--line);
  background: #fff;
  color: #334155;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
  flex-shrink: 0;
  margin-top: 2px;
}

.mg-ap-back:hover {
  background: #eff6ff;
  border-color: #bfdbfe;
  color: var(--blue);
}

.mg-ap-eyebrow {
  font-size: 11px;
  font-weight: 800;
  letter-spacing: 0.09em;
  color: var(--muted);
}

.mg-ap-title {
  margin: 3px 0 5px;
  font-size: 28px;
  font-weight: 800;
  letter-spacing: -0.03em;
  line-height: 1.15;
}

.mg-ap-sub {
  margin: 0;
  color: var(--muted);
  font-size: 14px;
}

.mg-ap-actions {
  display: flex;
  gap: 8px;
  flex-wrap: wrap;
}

.mg-ap-btn {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  border-radius: 11px;
  padding: 10px 14px;
  font-size: 13px;
  font-weight: 700;
  cursor: pointer;
  border: 1px solid transparent;
}

.mg-ap-btn:disabled {
  opacity: 0.55;
  cursor: not-allowed;
}

.mg-ap-btn.ghost {
  background: #fff;
  border-color: var(--line);
  color: #334155;
}

.mg-ap-btn.ghost:hover:not(:disabled) {
  background: #f8fafc;
}

.mg-ap-btn.primary {
  background: linear-gradient(135deg, var(--blue), var(--blue-deep));
  color: #fff;
  box-shadow: 0 8px 18px rgba(37, 99, 235, 0.24);
}

.mg-ap-btn.primary:hover:not(:disabled) {
  filter: brightness(1.04);
}

.mg-ap-spin {
  width: 14px;
  height: 14px;
  border: 2px solid rgba(255, 255, 255, 0.35);
  border-top-color: #fff;
  border-radius: 50%;
  animation: ap-spin 0.7s linear infinite;
}

.mg-ap-kpis {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 12px;
  margin-bottom: 18px;
}

.mg-ap-kpi {
  background: var(--panel);
  border: 1px solid var(--line);
  border-radius: 16px;
  padding: 14px 16px;
  box-shadow: 0 8px 24px rgba(15, 23, 42, 0.03);
}

.mg-ap-kpi.accent {
  background: linear-gradient(160deg, #eff6ff 0%, #ffffff 70%);
  border-color: #bfdbfe;
}

.mg-ap-kpi-top {
  display: flex;
  justify-content: space-between;
  align-items: center;
  font-size: 12px;
  font-weight: 700;
  color: var(--muted);
  margin-bottom: 8px;
}

.mg-ap-dot {
  width: 8px;
  height: 8px;
  border-radius: 50%;
  background: #94a3b8;
}

.mg-ap-dot.on {
  background: #22c55e;
  box-shadow: 0 0 0 4px rgba(34, 197, 94, 0.15);
}

.mg-ap-dot.off {
  background: #ef4444;
  box-shadow: 0 0 0 4px rgba(239, 68, 68, 0.12);
}

.mg-ap-kpi-val {
  font-size: 26px;
  font-weight: 800;
  letter-spacing: -0.03em;
  line-height: 1;
}

.mg-ap-kpi-val.ok { color: #059669; }
.mg-ap-kpi-val.bad { color: #dc2626; }
.mg-ap-kpi-val.muted { color: #64748b; }
.mg-ap-kpi-val.accent { color: var(--blue-deep); }

.mg-ap-kpi-hint {
  margin-top: 6px;
  font-size: 12px;
  color: #94a3b8;
}

.mg-ap-paused {
  display: flex;
  flex-wrap: wrap;
  gap: 8px 14px;
  align-items: center;
  margin-bottom: 14px;
  padding: 12px 14px;
  border-radius: 12px;
  border: 1px solid #fde68a;
  background: #fffbeb;
  color: #92400e;
  font-size: 13px;
}

.mg-ap-paused strong {
  font-weight: 800;
}

.mg-ap-toast {
  position: fixed;
  right: 22px;
  bottom: 88px;
  z-index: 80;
  background: #0f172a;
  color: #fff;
  padding: 10px 14px;
  border-radius: 10px;
  font-size: 13px;
  font-weight: 650;
  box-shadow: 0 12px 30px rgba(15, 23, 42, 0.28);
  animation: ap-in 0.2s ease;
}

.mg-ap-state {
  padding: 48px 20px;
  border-radius: 16px;
  background: var(--soft);
  border: 1px dashed #cbd5e1;
  color: var(--muted);
  text-align: center;
  display: grid;
  place-items: center;
  gap: 12px;
}

.mg-ap-state.err {
  background: #fff1f2;
  border-color: #fecdd3;
  color: #be123c;
}

.mg-ap-spinner {
  width: 28px;
  height: 28px;
  border: 3px solid #e2e8f0;
  border-top-color: var(--blue);
  border-radius: 50%;
  animation: ap-spin 0.7s linear infinite;
}

.mg-ap-panel {
  background: var(--panel);
  border: 1px solid var(--line);
  border-radius: 18px;
  padding: 18px;
  margin-bottom: 16px;
  box-shadow: 0 10px 28px rgba(15, 23, 42, 0.03);
}

.mg-ap-panel-head {
  display: flex;
  justify-content: space-between;
  gap: 12px;
  align-items: flex-start;
  margin-bottom: 16px;
}

.mg-ap-panel-head h2 {
  margin: 0 0 4px;
  font-size: 16px;
  font-weight: 800;
}

.mg-ap-panel-head p {
  margin: 0;
  color: var(--muted);
  font-size: 13px;
}

.mg-ap-count {
  flex-shrink: 0;
  font-size: 12px;
  font-weight: 800;
  color: #475569;
  background: #f1f5f9;
  border-radius: 999px;
  padding: 6px 10px;
}

.mg-ap-empty {
  text-align: center;
  padding: 36px 16px;
  color: var(--muted);
}

.mg-ap-empty.compact {
  padding: 20px;
}

.mg-ap-empty-ico {
  width: 54px;
  height: 54px;
  margin: 0 auto 12px;
  border-radius: 14px;
  background: #eff6ff;
  color: var(--blue);
  display: grid;
  place-items: center;
}

.mg-ap-empty h3 {
  margin: 0 0 6px;
  color: var(--ink);
  font-size: 16px;
}

.mg-ap-empty p {
  margin: 0 0 14px;
  font-size: 13.5px;
}

.mg-ap-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 14px;
}

.mg-ap-card {
  position: relative;
  display: flex;
  border: 1px solid var(--line);
  border-radius: 16px;
  overflow: hidden;
  background: #fff;
  transition: transform 0.16s ease, box-shadow 0.16s ease;
}

.mg-ap-card:hover {
  transform: translateY(-1px);
  box-shadow: 0 14px 28px rgba(15, 23, 42, 0.06);
}

.mg-ap-card-rail {
  width: 5px;
  flex-shrink: 0;
  background: #94a3b8;
}

.mg-ap-card.is-ce .mg-ap-card-rail { background: var(--ce); }
.mg-ap-card.is-pe .mg-ap-card-rail { background: var(--pe); }
.mg-ap-card.is-idle .mg-ap-card-rail { background: #94a3b8; }
.mg-ap-card.is-idle { background: #fafbfc; }

.mg-ap-card-body {
  flex: 1;
  padding: 16px;
  min-width: 0;
}

.mg-ap-card-top {
  display: flex;
  justify-content: space-between;
  gap: 10px;
  margin-bottom: 12px;
}

.mg-ap-sym {
  display: flex;
  gap: 10px;
  align-items: center;
  min-width: 0;
}

.mg-ap-sym-badge {
  width: 36px;
  height: 36px;
  border-radius: 10px;
  background: #0f172a;
  color: #fff;
  font-size: 11px;
  font-weight: 800;
  display: grid;
  place-items: center;
  flex-shrink: 0;
}

.mg-ap-card.is-ce .mg-ap-sym-badge { background: #065f46; }
.mg-ap-card.is-pe .mg-ap-sym-badge { background: #991b1b; }

.mg-ap-sym strong {
  display: block;
  font-size: 15px;
  font-weight: 800;
}

.mg-ap-sym small {
  color: var(--muted);
  font-size: 12px;
}

.mg-ap-side {
  align-self: flex-start;
  font-size: 11px;
  font-weight: 800;
  letter-spacing: 0.04em;
  padding: 5px 9px;
  border-radius: 999px;
  background: #0f172a;
  color: #fff;
}

.mg-ap-side.ce { background: #059669; }
.mg-ap-side.pe { background: #dc2626; }
.mg-ap-side.idle { background: #64748b; }

.mg-ap-call {
  display: flex;
  align-items: baseline;
  gap: 8px;
  margin-bottom: 10px;
  flex-wrap: wrap;
}

.mg-ap-buy {
  font-size: 12px;
  font-weight: 800;
  letter-spacing: 0.06em;
  color: var(--muted);
}

.mg-ap-strike {
  font-size: 26px;
  font-weight: 800;
  letter-spacing: -0.03em;
  line-height: 1;
}

.mg-ap-side-inline {
  font-size: 14px;
  font-weight: 800;
  color: #334155;
}

.idle-call {
  font-size: 15px;
  font-weight: 700;
  color: #64748b;
}

.mg-ap-reason {
  margin: 0 0 14px;
  color: #334155;
  font-size: 13.5px;
  line-height: 1.5;
  min-height: 40px;
}

.mg-ap-stats {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 8px;
  margin-bottom: 12px;
}

.mg-ap-stats > div {
  background: var(--soft);
  border: 1px solid #eef2f7;
  border-radius: 12px;
  padding: 10px;
}

.mg-ap-stats .up {
  background: #ecfdf5;
  border-color: #a7f3d0;
}

.mg-ap-stats .dn {
  background: #fff1f2;
  border-color: #fecdd3;
}

.mg-ap-stats small {
  display: block;
  color: #94a3b8;
  font-size: 10.5px;
  font-weight: 800;
  letter-spacing: 0.04em;
  text-transform: uppercase;
  margin-bottom: 4px;
}

.mg-ap-stats b {
  font-size: 13.5px;
  font-weight: 800;
}

.mg-ap-meta-row {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
  margin-bottom: 14px;
}

.mg-ap-meta-row span {
  font-size: 11.5px;
  font-weight: 650;
  color: #64748b;
  background: #f1f5f9;
  border-radius: 999px;
  padding: 4px 8px;
}

.mg-ap-card-actions {
  display: flex;
  gap: 8px;
  flex-wrap: wrap;
}

.mg-ap-copy {
  display: inline-flex;
  align-items: center;
  gap: 7px;
  border: 1px solid #bfdbfe;
  background: #eff6ff;
  color: var(--blue-deep);
  border-radius: 10px;
  padding: 9px 12px;
  font-size: 12.5px;
  font-weight: 700;
  cursor: pointer;
}

.mg-ap-copy:hover {
  background: #dbeafe;
}

.mg-ap-copy.soft {
  background: #fff;
  border-color: var(--line);
  color: #334155;
}

.mg-ap-copy.soft:hover {
  background: #f8fafc;
}

.mg-ap-table-wrap {
  overflow-x: auto;
  border: 1px solid var(--line);
  border-radius: 14px;
}

.mg-ap-table {
  width: 100%;
  border-collapse: collapse;
  min-width: 520px;
}

.mg-ap-table th {
  text-align: left;
  font-size: 11px;
  font-weight: 800;
  letter-spacing: 0.06em;
  text-transform: uppercase;
  color: #94a3b8;
  background: #f8fafc;
  padding: 11px 14px;
  border-bottom: 1px solid var(--line);
}

.mg-ap-table td {
  padding: 12px 14px;
  border-bottom: 1px solid #f1f5f9;
  vertical-align: middle;
}

.mg-ap-table tr:last-child td {
  border-bottom: 0;
}

.mg-ap-user-cell {
  display: flex;
  align-items: center;
  gap: 10px;
}

.mg-ap-avatar {
  width: 34px;
  height: 34px;
  border-radius: 10px;
  background: linear-gradient(135deg, #1e3a8a, #2563eb);
  color: #fff;
  font-size: 11px;
  font-weight: 800;
  display: grid;
  place-items: center;
}

.mg-ap-user-cell strong {
  display: block;
  font-size: 13.5px;
}

.mg-ap-user-cell small,
.mg-ap-contact small {
  color: var(--muted);
  font-size: 12px;
}

.mg-ap-contact {
  display: flex;
  flex-direction: column;
  gap: 2px;
  font-size: 13px;
}

.mg-ap-td-actions {
  text-align: right;
  white-space: nowrap;
}

.mg-ap-mini {
  border: 1px solid var(--line);
  background: #fff;
  color: #334155;
  border-radius: 8px;
  padding: 6px 9px;
  font-size: 11.5px;
  font-weight: 700;
  cursor: pointer;
  margin-left: 6px;
}

.mg-ap-mini:hover {
  background: #eff6ff;
  border-color: #bfdbfe;
  color: var(--blue-deep);
}

.mg-ap-note {
  margin: 4px 2px 0;
  color: #94a3b8;
  font-size: 12px;
}

@keyframes ap-spin {
  to { transform: rotate(360deg); }
}

@keyframes ap-in {
  from { opacity: 0; transform: translateY(8px); }
  to { opacity: 1; transform: translateY(0); }
}

@media (max-width: 960px) {
  .mg-ap-kpis {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
  .mg-ap-grid {
    grid-template-columns: 1fr;
  }
}

@media (max-width: 720px) {
  .mg-ap-page {
    padding: 16px 14px 110px;
  }
  .mg-ap-title {
    font-size: 22px;
  }
  .mg-ap-kpis {
    grid-template-columns: 1fr 1fr;
  }
  .mg-ap-toast {
    left: 14px;
    right: 14px;
    bottom: 78px;
  }
}
</style>
