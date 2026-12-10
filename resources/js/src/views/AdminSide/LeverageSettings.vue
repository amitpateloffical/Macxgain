<template>
  <div class="lev-page">
    <!-- Mobile Navigation Component -->
    <AdminMobileNav />

    <!-- Header -->
    <div class="lev-head">
      <button type="button" class="lev-back" @click="$router.push('/admin/dashboard')" title="Back to Dashboard">
        <i class="fa-solid fa-arrow-left"></i>
      </button>
      <div>
        <div class="lev-eyebrow">ADMIN • TRADING CONFIG</div>
        <h1 class="lev-title">Leverage Settings</h1>
        <p class="lev-sub">Trade par kitna leverage (x) milega, ye yahan se set hoga</p>
      </div>
    </div>

    <div class="lev-card">
      <!-- Current value (always visible) -->
      <div class="lev-current" :class="{ 'is-leveraged': savedValue > 1 }">
        <span class="lev-tag">Current Leverage</span>
        <div class="lev-value">{{ formatX(savedValue) }}</div>
        <span class="lev-hint">{{ savedValue > 1 ? 'Leverage active' : 'No leverage (1x)' }}</span>
      </div>

      <!-- VIEW MODE -->
      <div v-if="!isEditing" class="lev-view">
        <div class="lev-view-row">
          <div>
            <div class="lev-row-title">Leverage multiplier</div>
            <div class="lev-row-sub">Range {{ formatX(min) }} se {{ formatX(max) }}, {{ step }} ke step mein</div>
          </div>
          <div class="lev-view-value">{{ formatX(savedValue) }}</div>
        </div>

        <button
          type="button"
          class="lev-btn lev-btn-edit"
          :disabled="loading"
          @click="startEdit"
        >
          <i class="fa-solid fa-pen"></i>
          <span>Edit Leverage</span>
        </button>
      </div>

      <!-- EDIT MODE -->
      <form v-else class="lev-form" @submit.prevent="save" novalidate>
        <label class="lev-label" for="lev-input">New leverage multiplier</label>
        <div class="lev-input-wrap" :class="{ 'has-error': error }">
          <input
            id="lev-input"
            ref="levInput"
            v-model.number="draft"
            type="number"
            class="lev-input"
            :min="min"
            :max="max"
            :step="step"
            :disabled="loading"
            placeholder="e.g. 5"
            autocomplete="off"
          />
          <span class="lev-suffix">x</span>
        </div>
        <p v-if="error" class="lev-error">{{ error }}</p>

        <!-- Quick presets -->
        <div class="lev-chips">
          <button
            v-for="x in presets"
            :key="x"
            type="button"
            class="lev-chip"
            :class="{ 'is-on': Number(draft) === x }"
            :disabled="loading"
            @click="draft = x"
          >
            {{ x }}x
          </button>
        </div>

        <p class="lev-note">
          Range {{ formatX(min) }} se {{ formatX(max) }}, {{ step }} ke step mein. {{ formatX(min) }} matlab leverage nahi.
        </p>

        <div class="lev-actions">
          <button type="button" class="lev-btn lev-btn-cancel" :disabled="loading" @click="cancelEdit">
            Cancel
          </button>
          <button type="submit" class="lev-btn lev-btn-save" :disabled="loading || !isChanged">
            <span>{{ loading ? 'Saving...' : 'Save Leverage' }}</span>
          </button>
        </div>
      </form>
    </div>
  </div>
</template>

<script>
import axios from 'axios';
import AdminMobileNav from '../../components/AdminMobileNav.vue';

export default {
  name: 'LeverageSettings',
  components: {
    AdminMobileNav
  },
  data() {
    return {
      loading: false,
      isEditing: false,
      error: '',
      savedValue: 1,
      draft: 1,
      min: 1,
      max: 10,
      step: 0.5,
      presets: [1, 2, 3, 5, 10]
    };
  },
  computed: {
    isChanged() {
      return Number(this.draft) !== Number(this.savedValue);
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
      return `${Number.isInteger(n) ? n : n.toFixed(1)}x`;
    },

    validate(value) {
      const n = Number(value);
      if (value === '' || value === null || !Number.isFinite(n)) {
        return 'Leverage ki value daalo';
      }
      if (n < this.min || n > this.max) {
        return `Leverage ${this.formatX(this.min)} se ${this.formatX(this.max)} ke beech hona chahiye`;
      }
      if ((n * 2) % 1 !== 0) {
        return 'Leverage 0.5 ke step mein hona chahiye (jaise 1.5, 2, 3.5)';
      }
      return '';
    },

    startEdit() {
      this.error = '';
      this.draft = this.savedValue;
      this.isEditing = true;
      this.$nextTick(() => {
        if (this.$refs.levInput) this.$refs.levInput.focus();
      });
    },

    cancelEdit() {
      this.error = '';
      this.draft = this.savedValue;
      this.isEditing = false;
    },

    async loadLeverage() {
      this.loading = true;
      try {
        const response = await axios.get('/api/admin/leverage-settings', {
          headers: this.authHeaders()
        });
        if (response.data.success) {
          this.savedValue = Number(response.data.data.leverage_multiplier);
          this.draft = this.savedValue;
        }
      } catch (err) {
        console.error('Error loading leverage:', err);
        this.error = err.response?.data?.message || 'Leverage setting load nahi hui';
      } finally {
        this.loading = false;
      }
    },

    async save() {
      this.error = this.validate(this.draft);
      if (this.error) return;

      this.loading = true;
      try {
        const response = await axios.put(
          '/api/admin/leverage-settings',
          { leverage_multiplier: Number(this.draft) },
          {
            headers: {
              ...this.authHeaders(),
              'Content-Type': 'application/json'
            }
          }
        );
        if (response.data.success) {
          this.savedValue = Number(response.data.data.leverage_multiplier);
          this.draft = this.savedValue;
          this.isEditing = false;
          this.$toast?.success(response.data.message || 'Leverage saved');
        }
      } catch (err) {
        console.error('Error saving leverage:', err);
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
.lev-page {
  min-height: 100vh;
  background: #f4f6fb;
  color: #1d2438;
  font-family: "Plus Jakarta Sans", "Fira Sans", -apple-system, BlinkMacSystemFont, sans-serif;
  padding: 28px 32px 72px;
  box-sizing: border-box;
}

.lev-page *,
.lev-page *::before,
.lev-page *::after {
  box-sizing: border-box;
}

.lev-head {
  display: flex;
  align-items: flex-start;
  gap: 14px;
  margin-bottom: 26px;
}

.lev-back {
  width: 38px;
  height: 38px;
  margin-top: 4px;
  border-radius: 10px;
  background: #ffffff;
  border: 1px solid #e5e9f2;
  color: #475569;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
  transition: all 0.2s ease;
}

.lev-back:hover {
  border-color: #2563eb;
  color: #2563eb;
}

.lev-eyebrow {
  font-size: 11.5px;
  font-weight: 700;
  letter-spacing: 0.12em;
  color: #2563eb;
  margin-bottom: 6px;
}

.lev-title {
  font-size: clamp(24px, 3vw, 32px);
  font-weight: 800;
  letter-spacing: -0.03em;
  margin: 0 0 4px;
  color: #1d2438;
}

.lev-sub {
  font-size: 14.5px;
  color: #5c6478;
  margin: 0;
}

.lev-card {
  max-width: 560px;
  background: #ffffff;
  border: 1px solid #e5e9f2;
  border-radius: 16px;
  overflow: hidden;
  box-shadow: 0 4px 14px rgba(15, 23, 42, 0.04);
}

/* Current value banner */
.lev-current {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 4px;
  padding: 26px 20px 22px;
  background: linear-gradient(135deg, #64748b 0%, #475569 100%);
  color: #ffffff;
  text-align: center;
}

.lev-current.is-leveraged {
  background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%);
}

.lev-tag {
  font-size: 12px;
  font-weight: 700;
  letter-spacing: 0.08em;
  text-transform: uppercase;
  color: rgba(255, 255, 255, 0.85);
}

.lev-value {
  font-size: 48px;
  font-weight: 800;
  letter-spacing: -0.03em;
  line-height: 1.1;
  color: #ffffff;
}

.lev-hint {
  font-size: 12.5px;
  color: rgba(255, 255, 255, 0.85);
}

/* View mode */
.lev-view {
  padding: 20px 24px 24px;
  display: flex;
  flex-direction: column;
  gap: 18px;
}

.lev-view-row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
  padding-bottom: 16px;
  border-bottom: 1px dashed #e2e8f0;
}

.lev-row-title {
  font-size: 14.5px;
  font-weight: 700;
  color: #1d2438;
}

.lev-row-sub {
  font-size: 12.5px;
  color: #64748b;
  margin-top: 2px;
}

.lev-view-value {
  font-size: 22px;
  font-weight: 800;
  color: #1d4ed8;
  white-space: nowrap;
}

/* Edit mode */
.lev-form {
  padding: 22px 24px 24px;
  display: flex;
  flex-direction: column;
  gap: 10px;
}

.lev-label {
  font-size: 13px;
  font-weight: 600;
  color: #1d2438;
}

.lev-input-wrap {
  position: relative;
  display: flex;
  align-items: center;
}

.lev-input {
  width: 100%;
  padding: 12px 42px 12px 14px;
  background: #f8fafd;
  border: 1.5px solid #cbd5e1;
  border-radius: 10px;
  color: #1d2438;
  font-size: 16px;
  font-weight: 600;
  outline: none;
  transition: border-color 0.2s ease, box-shadow 0.2s ease;
}

.lev-input:focus {
  border-color: #2563eb;
  box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.14);
}

.lev-input-wrap.has-error .lev-input {
  border-color: #dc2626;
}

.lev-input:disabled {
  background: #f1f5f9;
}

.lev-suffix {
  position: absolute;
  right: 14px;
  font-size: 15px;
  font-weight: 700;
  color: #64748b;
  pointer-events: none;
}

.lev-error {
  margin: 0;
  font-size: 12.5px;
  font-weight: 600;
  color: #dc2626;
}

.lev-chips {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
  margin-top: 4px;
}

.lev-chip {
  padding: 7px 14px;
  border-radius: 999px;
  background: #eff6ff;
  border: 1px solid #bfdbfe;
  color: #1d4ed8;
  font-size: 13px;
  font-weight: 700;
  cursor: pointer;
  transition: all 0.16s ease;
}

.lev-chip:hover:not(:disabled) {
  background: #dbeafe;
}

.lev-chip.is-on {
  background: #2563eb;
  border-color: #2563eb;
  color: #ffffff;
}

.lev-chip:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

.lev-note {
  margin: 4px 0 0;
  font-size: 12.5px;
  color: #64748b;
}

/* Buttons */
.lev-actions {
  margin-top: 8px;
  display: flex;
  gap: 10px;
  justify-content: flex-end;
}

.lev-btn {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  padding: 11px 18px;
  border-radius: 10px;
  font-size: 14px;
  font-weight: 700;
  cursor: pointer;
  transition: all 0.2s ease;
}

.lev-btn:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

.lev-btn-edit {
  width: 100%;
  background: linear-gradient(135deg, #2563eb, #1d4ed8);
  border: none;
  color: #ffffff;
  box-shadow: 0 6px 16px rgba(37, 99, 235, 0.24);
}

.lev-btn-edit:hover:not(:disabled) {
  transform: translateY(-1px);
  box-shadow: 0 8px 20px rgba(37, 99, 235, 0.32);
}

.lev-btn-cancel {
  background: #ffffff;
  border: 1px solid #cbd5e1;
  color: #1d2438;
}

.lev-btn-cancel:hover:not(:disabled) {
  background: #f8fafc;
}

.lev-btn-save {
  background: linear-gradient(135deg, #2563eb, #1d4ed8);
  border: none;
  color: #ffffff;
  box-shadow: 0 6px 16px rgba(37, 99, 235, 0.24);
}

.lev-btn-save:hover:not(:disabled) {
  transform: translateY(-1px);
  box-shadow: 0 8px 20px rgba(37, 99, 235, 0.32);
}

@media (max-width: 768px) {
  .lev-page {
    padding: 18px 16px 88px;
  }

  .lev-actions {
    flex-direction: column-reverse;
  }

  .lev-actions .lev-btn {
    width: 100%;
  }
}
</style>
