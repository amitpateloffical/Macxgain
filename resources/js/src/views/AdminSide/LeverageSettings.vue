<template>
  <div class="gt-lev">
    <AdminMobileNav />

    <header class="gt-lev-head">
      <div class="gt-lev-head-left">
        <button type="button" class="gt-lev-back" @click="$router.push('/admin/dashboard')" title="Back">
          <i class="fa-solid fa-arrow-left"></i>
        </button>
        <div>
          <div class="gt-lev-eyebrow">ADMIN • TRADING CONFIG</div>
          <h1 class="gt-lev-title">Leverage Settings</h1>
          <p class="gt-lev-lead">
            Options aur Cash ke liye alag leverage. Margin = order value ÷ leverage.
          </p>
        </div>
      </div>
      <div class="gt-lev-head-actions">
        <template v-if="!isEditing">
          <button type="button" class="gt-lev-btn is-primary" :disabled="loading" @click="startEdit">
            <i class="fa-solid fa-pen"></i>
            Edit
          </button>
        </template>
        <template v-else>
          <button type="button" class="gt-lev-btn is-ghost" :disabled="loading" @click="cancelEdit">
            Cancel
          </button>
          <button type="button" class="gt-lev-btn is-primary" :disabled="loading || !isChanged" @click="save">
            <i class="fa-solid" :class="loading ? 'fa-spinner fa-spin' : 'fa-check'"></i>
            {{ loading ? 'Saving...' : 'Save Changes' }}
          </button>
        </template>
      </div>
    </header>

    <div v-if="isEditing && isChanged" class="gt-lev-dirty">
      <i class="fa-solid fa-circle-info"></i>
      Unsaved changes — Save dabao warna Cancel pe gayab ho jayenge.
    </div>

    <div v-if="error && !isEditing" class="gt-lev-banner is-err">{{ error }}</div>

    <div v-if="loading && !savedOptions" class="gt-lev-state">
      <i class="fa-solid fa-spinner fa-spin"></i>
      <p>Loading leverage settings...</p>
    </div>

    <div v-else class="gt-lev-layout">
      <!-- Live preview tiles -->
      <section class="gt-lev-tiles">
        <article class="gt-lev-tile is-options">
          <div class="gt-lev-tile-top">
            <span class="gt-lev-ico is-opt"><i class="fa-solid fa-layer-group"></i></span>
            <span class="gt-lev-pill">F&amp;O</span>
          </div>
          <h2>Options</h2>
          <p>Option chain / CALL · PUT</p>
          <div class="gt-lev-x">{{ formatX(displayOptions) }}</div>
          <div class="gt-lev-example">
            ₹1,00,000 order → margin
            <strong>₹{{ formatInr(exampleMargin(100000, displayOptions)) }}</strong>
          </div>
        </article>

        <article class="gt-lev-tile is-cash">
          <div class="gt-lev-tile-top">
            <span class="gt-lev-ico is-cash"><i class="fa-solid fa-chart-simple"></i></span>
            <span class="gt-lev-pill is-cash">EQUITY</span>
          </div>
          <h2>Cash / Equity</h2>
          <p>Delivery &amp; share trades</p>
          <div class="gt-lev-x">{{ formatX(displayCash) }}</div>
          <div class="gt-lev-example">
            ₹1,00,000 order → margin
            <strong>₹{{ formatInr(exampleMargin(100000, displayCash)) }}</strong>
          </div>
        </article>
      </section>

      <!-- Detail card -->
      <section class="gt-lev-card">
        <div class="gt-lev-card-head">
          <div class="gt-lev-card-title">
            <span class="gt-lev-ico is-brand"><i class="fa-solid fa-scale-balanced"></i></span>
            <div>
              <h2>{{ isEditing ? 'Edit leverage' : 'Current leverage' }}</h2>
              <p>{{ isEditing ? 'Presets ya custom value — 0.5 ke step mein' : 'Abhi live values — Edit se change karo' }}</p>
            </div>
          </div>
          <span class="gt-lev-pill" :class="isEditing ? 'is-edit' : ''">{{ isEditing ? 'Editing' : 'View only' }}</span>
        </div>

        <!-- VIEW -->
        <div v-if="!isEditing" class="gt-lev-rows">
          <div class="gt-lev-row">
            <div>
              <span class="gt-lev-row-label">Options leverage</span>
              <small>Default {{ formatX(defaultOptions) }}</small>
            </div>
            <strong>{{ formatX(savedOptions) }}</strong>
          </div>
          <div class="gt-lev-row">
            <div>
              <span class="gt-lev-row-label">Cash / Equity leverage</span>
              <small>Default {{ formatX(defaultCash) }}</small>
            </div>
            <strong>{{ formatX(savedCash) }}</strong>
          </div>
          <div class="gt-lev-note">
            <i class="fa-solid fa-bolt"></i>
            Naye trades pe turant apply. Open positions pe pehle wala margin hi locked rehta hai.
          </div>
        </div>

        <!-- EDIT -->
        <form v-else class="gt-lev-form" @submit.prevent="save" novalidate>
          <div class="gt-lev-field">
            <label for="lev-options">Options leverage</label>
            <div class="gt-lev-input-wrap" :class="{ 'has-error': !!error }">
              <input
                id="lev-options"
                ref="levOptions"
                v-model.number="draftOptions"
                type="number"
                :min="min"
                :max="max"
                :step="step"
                :disabled="loading"
                placeholder="e.g. 5"
                autocomplete="off"
              />
              <span>x</span>
            </div>
            <div class="gt-lev-chips">
              <button
                v-for="x in presets"
                :key="'o-' + x"
                type="button"
                class="gt-lev-chip"
                :class="{ 'is-on': Number(draftOptions) === x }"
                :disabled="loading"
                @click="draftOptions = x"
              >{{ x }}x</button>
            </div>
          </div>

          <div class="gt-lev-field">
            <label for="lev-cash">Cash / Equity leverage</label>
            <div class="gt-lev-input-wrap" :class="{ 'has-error': !!error }">
              <input
                id="lev-cash"
                v-model.number="draftCash"
                type="number"
                :min="min"
                :max="max"
                :step="step"
                :disabled="loading"
                placeholder="e.g. 10"
                autocomplete="off"
              />
              <span>x</span>
            </div>
            <div class="gt-lev-chips">
              <button
                v-for="x in presets"
                :key="'c-' + x"
                type="button"
                class="gt-lev-chip is-cash"
                :class="{ 'is-on': Number(draftCash) === x }"
                :disabled="loading"
                @click="draftCash = x"
              >{{ x }}x</button>
            </div>
          </div>

          <p v-if="error" class="gt-lev-err">{{ error }}</p>
          <p class="gt-lev-help">
            Range {{ formatX(min) }}–{{ formatX(max) }}, step {{ step }}.
            Example: Options {{ formatX(draftOptions) }} pe ₹50,000 premium → margin ₹{{ formatInr(exampleMargin(50000, draftOptions)) }}.
          </p>
        </form>
      </section>
    </div>
  </div>
</template>

<script>
import axios from 'axios';
import AdminMobileNav from '../../components/AdminMobileNav.vue';

export default {
  name: 'LeverageSettings',
  components: { AdminMobileNav },
  data() {
    return {
      loading: false,
      isEditing: false,
      error: '',
      savedOptions: 5,
      savedCash: 10,
      draftOptions: 5,
      draftCash: 10,
      defaultOptions: 5,
      defaultCash: 10,
      min: 1,
      max: 20,
      step: 0.5,
      presets: [1, 2, 3, 5, 10, 15, 20]
    };
  },
  computed: {
    isChanged() {
      return Number(this.draftOptions) !== Number(this.savedOptions)
        || Number(this.draftCash) !== Number(this.savedCash);
    },
    displayOptions() {
      return this.isEditing ? this.draftOptions : this.savedOptions;
    },
    displayCash() {
      return this.isEditing ? this.draftCash : this.savedCash;
    }
  },
  mounted() {
    this.loadLeverage();
  },
  methods: {
    authHeaders() {
      return {
        Authorization: `Bearer ${localStorage.getItem('access_token')}`,
        Accept: 'application/json'
      };
    },
    formatX(value) {
      const n = Number(value);
      if (!Number.isFinite(n)) return '—';
      return `${Number.isInteger(n) ? n : n.toFixed(1)}x`;
    },
    formatInr(value) {
      return Number(value || 0).toLocaleString('en-IN', {
        maximumFractionDigits: 0
      });
    },
    exampleMargin(orderValue, leverage) {
      const lev = Math.max(1, Number(leverage) || 1);
      return Math.round(Number(orderValue) / lev);
    },
    validate(value, label) {
      const n = Number(value);
      if (value === '' || value === null || !Number.isFinite(n)) {
        return `${label} ki value daalo`;
      }
      if (n < this.min || n > this.max) {
        return `${label} ${this.formatX(this.min)} se ${this.formatX(this.max)} ke beech hona chahiye`;
      }
      if ((n * 2) % 1 !== 0) {
        return `${label} 0.5 ke step mein hona chahiye`;
      }
      return '';
    },
    startEdit() {
      this.error = '';
      this.draftOptions = this.savedOptions;
      this.draftCash = this.savedCash;
      this.isEditing = true;
      this.$nextTick(() => this.$refs.levOptions?.focus());
    },
    cancelEdit() {
      this.error = '';
      this.draftOptions = this.savedOptions;
      this.draftCash = this.savedCash;
      this.isEditing = false;
    },
    applyPayload(data) {
      this.savedOptions = Number(data.options_leverage ?? 5);
      this.savedCash = Number(data.cash_leverage ?? 10);
      this.draftOptions = this.savedOptions;
      this.draftCash = this.savedCash;
      if (data.defaults) {
        this.defaultOptions = Number(data.defaults.options_leverage ?? 5);
        this.defaultCash = Number(data.defaults.cash_leverage ?? 10);
      }
      if (data.min != null) this.min = Number(data.min);
      if (data.max != null) this.max = Number(data.max);
      if (data.step != null) this.step = Number(data.step);
    },
    async loadLeverage() {
      this.loading = true;
      try {
        const response = await axios.get('/api/admin/leverage-settings', {
          headers: this.authHeaders()
        });
        if (response.data.success) this.applyPayload(response.data.data);
      } catch (err) {
        this.error = err.response?.data?.message || 'Leverage setting load nahi hui';
      } finally {
        this.loading = false;
      }
    },
    async save() {
      this.error = this.validate(this.draftOptions, 'Options leverage')
        || this.validate(this.draftCash, 'Cash leverage');
      if (this.error) return;

      this.loading = true;
      try {
        const response = await axios.put(
          '/api/admin/leverage-settings',
          {
            options_leverage: Number(this.draftOptions),
            cash_leverage: Number(this.draftCash)
          },
          {
            headers: {
              ...this.authHeaders(),
              'Content-Type': 'application/json'
            }
          }
        );
        if (response.data.success) {
          this.applyPayload(response.data.data);
          this.isEditing = false;
          this.$toast?.success(response.data.message || 'Leverage saved');
        }
      } catch (err) {
        const serverMsg = err.response?.data?.message;
        const firstValidation = err.response?.data?.errors
          ? Object.values(err.response.data.errors)[0]?.[0]
          : null;
        this.error = firstValidation || serverMsg || 'Leverage save nahi hua';
      } finally {
        this.loading = false;
      }
    }
  }
};
</script>

<style scoped>
.gt-lev {
  min-height: 100vh;
  background:
    radial-gradient(900px 420px at 0% -10%, rgba(37, 99, 235, 0.08), transparent 55%),
    radial-gradient(700px 380px at 100% 0%, rgba(16, 185, 129, 0.07), transparent 50%),
    #f4f6fb;
  color: #1d2438;
  font-family: "Plus Jakarta Sans", "Fira Sans", -apple-system, BlinkMacSystemFont, sans-serif;
  padding: 28px 32px 88px;
  box-sizing: border-box;
}
.gt-lev *,
.gt-lev *::before,
.gt-lev *::after { box-sizing: border-box; }

.gt-lev-head {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 18px;
  margin-bottom: 18px;
}
.gt-lev-head-left {
  display: flex;
  align-items: flex-start;
  gap: 14px;
  min-width: 0;
}
.gt-lev-back {
  width: 40px;
  height: 40px;
  margin-top: 2px;
  border-radius: 12px;
  border: 1px solid #e5e9f2;
  background: #fff;
  color: #475569;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
  flex-shrink: 0;
  transition: 0.18s ease;
}
.gt-lev-back:hover { border-color: #2563eb; color: #2563eb; }
.gt-lev-eyebrow {
  font-size: 11.5px;
  font-weight: 700;
  letter-spacing: 0.12em;
  color: #2563eb;
  margin-bottom: 6px;
}
.gt-lev-title {
  margin: 0 0 4px;
  font-size: clamp(24px, 3vw, 32px);
  font-weight: 800;
  letter-spacing: -0.03em;
  color: #0f172a;
}
.gt-lev-lead {
  margin: 0;
  font-size: 14.5px;
  color: #64748b;
  max-width: 520px;
  line-height: 1.45;
}
.gt-lev-head-actions {
  display: flex;
  gap: 10px;
  flex-shrink: 0;
}
.gt-lev-btn {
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
}
.gt-lev-btn:disabled { opacity: 0.5; cursor: not-allowed; }
.gt-lev-btn.is-primary {
  background: linear-gradient(135deg, #2563eb, #1d4ed8);
  color: #fff;
  box-shadow: 0 8px 18px rgba(37, 99, 235, 0.25);
}
.gt-lev-btn.is-primary:hover:not(:disabled) { transform: translateY(-1px); }
.gt-lev-btn.is-ghost {
  background: #fff;
  border: 1px solid #cbd5e1;
  color: #1d2438;
}

.gt-lev-dirty,
.gt-lev-banner {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 12px 14px;
  border-radius: 12px;
  margin-bottom: 16px;
  font-size: 13px;
  font-weight: 600;
}
.gt-lev-dirty {
  background: #eff6ff;
  border: 1px solid #bfdbfe;
  color: #1d4ed8;
}
.gt-lev-banner.is-err {
  background: #fef2f2;
  border: 1px solid #fecaca;
  color: #b91c1c;
}
.gt-lev-state {
  padding: 48px 20px;
  text-align: center;
  color: #64748b;
  font-weight: 600;
}
.gt-lev-state i { font-size: 22px; margin-bottom: 10px; color: #2563eb; }

.gt-lev-layout {
  display: flex;
  flex-direction: column;
  gap: 18px;
  max-width: 860px;
}
.gt-lev-tiles {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 14px;
}
.gt-lev-tile {
  position: relative;
  overflow: hidden;
  border-radius: 18px;
  padding: 20px 20px 18px;
  border: 1px solid #e5e9f2;
  background: #fff;
  box-shadow: 0 4px 14px rgba(15, 23, 42, 0.04);
}
.gt-lev-tile::after {
  content: "";
  position: absolute;
  inset: auto -20% -40% 40%;
  height: 120px;
  border-radius: 50%;
  opacity: 0.35;
  pointer-events: none;
}
.gt-lev-tile.is-options::after { background: #93c5fd; }
.gt-lev-tile.is-cash::after { background: #6ee7b7; }
.gt-lev-tile-top {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 12px;
}
.gt-lev-ico {
  width: 40px;
  height: 40px;
  border-radius: 12px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  font-size: 15px;
}
.gt-lev-ico.is-opt { background: #dbeafe; color: #1d4ed8; }
.gt-lev-ico.is-cash { background: #d1fae5; color: #047857; }
.gt-lev-ico.is-brand { background: #e0e7ff; color: #4338ca; }
.gt-lev-pill {
  font-size: 10.5px;
  font-weight: 800;
  letter-spacing: 0.06em;
  text-transform: uppercase;
  padding: 4px 8px;
  border-radius: 999px;
  background: #eff6ff;
  color: #1d4ed8;
}
.gt-lev-pill.is-cash { background: #ecfdf5; color: #047857; }
.gt-lev-pill.is-edit { background: #fef3c7; color: #b45309; }
.gt-lev-tile h2 {
  margin: 0 0 2px;
  font-size: 16px;
  font-weight: 800;
  color: #0f172a;
}
.gt-lev-tile p {
  margin: 0 0 14px;
  font-size: 12.5px;
  color: #64748b;
}
.gt-lev-x {
  font-size: clamp(36px, 5vw, 48px);
  font-weight: 800;
  letter-spacing: -0.04em;
  line-height: 1;
  color: #0f172a;
  margin-bottom: 12px;
}
.gt-lev-tile.is-options .gt-lev-x { color: #1d4ed8; }
.gt-lev-tile.is-cash .gt-lev-x { color: #047857; }
.gt-lev-example {
  font-size: 12.5px;
  color: #64748b;
  padding-top: 12px;
  border-top: 1px dashed #e2e8f0;
}
.gt-lev-example strong {
  display: inline-block;
  margin-left: 4px;
  color: #0f172a;
  font-weight: 800;
}

.gt-lev-card {
  background: #fff;
  border: 1px solid #e5e9f2;
  border-radius: 18px;
  overflow: hidden;
  box-shadow: 0 4px 14px rgba(15, 23, 42, 0.04);
}
.gt-lev-card-head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  padding: 18px 20px;
  border-bottom: 1px solid #eef2f7;
}
.gt-lev-card-title {
  display: flex;
  align-items: center;
  gap: 12px;
  min-width: 0;
}
.gt-lev-card-title h2 {
  margin: 0 0 2px;
  font-size: 16px;
  font-weight: 800;
  color: #0f172a;
}
.gt-lev-card-title p {
  margin: 0;
  font-size: 12.5px;
  color: #64748b;
}

.gt-lev-rows { padding: 6px 20px 18px; }
.gt-lev-row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
  padding: 16px 0;
  border-bottom: 1px dashed #e2e8f0;
}
.gt-lev-row:last-of-type { border-bottom: none; }
.gt-lev-row-label {
  display: block;
  font-size: 14.5px;
  font-weight: 700;
  color: #0f172a;
}
.gt-lev-row small {
  font-size: 12px;
  color: #94a3b8;
}
.gt-lev-row strong {
  font-size: 22px;
  font-weight: 800;
  color: #1d4ed8;
}
.gt-lev-note {
  display: flex;
  align-items: flex-start;
  gap: 10px;
  margin-top: 8px;
  padding: 12px 14px;
  border-radius: 12px;
  background: #f8fafc;
  border: 1px solid #e2e8f0;
  color: #475569;
  font-size: 12.5px;
  line-height: 1.45;
}
.gt-lev-note i { color: #2563eb; margin-top: 2px; }

.gt-lev-form {
  padding: 18px 20px 22px;
  display: flex;
  flex-direction: column;
  gap: 18px;
}
.gt-lev-field label {
  display: block;
  font-size: 13px;
  font-weight: 700;
  color: #0f172a;
  margin-bottom: 8px;
}
.gt-lev-input-wrap {
  position: relative;
  display: flex;
  align-items: center;
}
.gt-lev-input-wrap input {
  width: 100%;
  padding: 13px 42px 13px 14px;
  border-radius: 12px;
  border: 1.5px solid #cbd5e1;
  background: #f8fafd;
  font-size: 16px;
  font-weight: 700;
  color: #0f172a;
  outline: none;
  transition: 0.18s ease;
}
.gt-lev-input-wrap input:focus {
  border-color: #2563eb;
  box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.14);
  background: #fff;
}
.gt-lev-input-wrap.has-error input { border-color: #dc2626; }
.gt-lev-input-wrap span {
  position: absolute;
  right: 14px;
  font-weight: 800;
  color: #64748b;
  pointer-events: none;
}
.gt-lev-chips {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
  margin-top: 10px;
}
.gt-lev-chip {
  padding: 7px 13px;
  border-radius: 999px;
  border: 1px solid #bfdbfe;
  background: #eff6ff;
  color: #1d4ed8;
  font-size: 13px;
  font-weight: 700;
  cursor: pointer;
  transition: 0.15s ease;
}
.gt-lev-chip.is-cash {
  border-color: #a7f3d0;
  background: #ecfdf5;
  color: #047857;
}
.gt-lev-chip.is-on {
  background: #2563eb;
  border-color: #2563eb;
  color: #fff;
}
.gt-lev-chip.is-cash.is-on {
  background: #059669;
  border-color: #059669;
}
.gt-lev-chip:disabled { opacity: 0.5; cursor: not-allowed; }
.gt-lev-err {
  margin: 0;
  color: #dc2626;
  font-size: 13px;
  font-weight: 700;
}
.gt-lev-help {
  margin: 0;
  font-size: 12.5px;
  color: #64748b;
  line-height: 1.45;
}

@media (max-width: 768px) {
  .gt-lev { padding: 16px 14px 96px; }
  .gt-lev-head { flex-direction: column; }
  .gt-lev-head-actions { width: 100%; }
  .gt-lev-head-actions .gt-lev-btn { flex: 1; justify-content: center; }
  .gt-lev-tiles { grid-template-columns: 1fr; }
}
</style>
