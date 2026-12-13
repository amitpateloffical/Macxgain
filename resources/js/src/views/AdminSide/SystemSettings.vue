<template>
  <div class="gt-sys">
    <header class="gt-sys-head">
      <div>
        <div class="gt-sys-eyebrow">ADMIN • BRANDING</div>
        <h1>System Settings</h1>
        <p>Site name, browser title aur logo yahan se set karo — poori app pe update ho jayega.</p>
      </div>
      <div class="gt-sys-head-actions">
        <button type="button" class="gt-sys-btn is-ghost" :disabled="loading || saving || !isDirty" @click="resetDraft">
          Reset
        </button>
        <button type="button" class="gt-sys-btn is-primary" :disabled="loading || saving || !isDirty" @click="save">
          {{ saving ? 'Saving...' : 'Save Changes' }}
        </button>
      </div>
    </header>

    <div v-if="loading" class="gt-sys-state">
      <i class="fas fa-spinner fa-spin"></i>
      <span>Loading settings...</span>
    </div>

    <div v-else class="gt-sys-grid">
      <section class="gt-sys-card">
        <label class="gt-sys-label" for="site-name">Site name</label>
        <input
          id="site-name"
          v-model.trim="draftName"
          type="text"
          maxlength="80"
          class="gt-sys-input"
          placeholder="Good Trade"
        />
        <p class="gt-sys-hint">Default: Good Trade. Login, sidebar, headers isi naam se chalenge.</p>

        <label class="gt-sys-label" for="site-title" style="margin-top:18px;">Browser title</label>
        <input
          id="site-title"
          v-model.trim="draftTitle"
          type="text"
          maxlength="120"
          class="gt-sys-input"
          placeholder="Good Trade - Trading with AI and Gain Profit"
        />
        <p class="gt-sys-hint">Browser tab pe ye title dikhega (document.title).</p>

        <label class="gt-sys-label" style="margin-top:18px;">Site logo</label>
        <div class="gt-sys-logo-row">
          <div class="gt-sys-logo-preview">
            <img :src="previewLogo" :alt="draftName || 'Logo'" />
          </div>
          <div class="gt-sys-logo-actions">
            <label class="gt-sys-btn is-add">
              <i class="fas fa-upload"></i>
              <span>{{ logoFile ? 'Change file' : 'Upload logo' }}</span>
              <input type="file" accept="image/*" hidden @change="onLogoPick" />
            </label>
            <button
              v-if="hasCustomLogo || logoFile"
              type="button"
              class="gt-sys-btn is-ghost"
              @click="clearLogo"
            >
              Use default logo
            </button>
            <p class="gt-sys-hint">PNG / JPG / WEBP, max 2MB. Empty = default `/logo.png`.</p>
          </div>
        </div>
      </section>

      <aside class="gt-sys-card gt-sys-preview">
        <div class="gt-sys-preview-label">Live preview</div>
        <div class="gt-sys-preview-brand">
          <img :src="previewLogo" alt="" />
          <div>
            <strong>{{ draftName || 'Good Trade' }}</strong>
            <span>ADMIN PANEL</span>
          </div>
        </div>
        <div class="gt-sys-preview-title">Browser title</div>
        <code>{{ draftTitle || 'Good Trade - Trading with AI and Gain Profit' }}</code>
      </aside>
    </div>
  </div>
</template>

<script>
import axios from '@axios';
import Swal from 'sweetalert2';
import { applyBranding, loadBranding } from '../../branding';

export default {
  name: 'SystemSettings',
  data() {
    return {
      loading: true,
      saving: false,
      savedName: 'Good Trade',
      savedTitle: 'Good Trade - Trading with AI and Gain Profit',
      savedLogoUrl: '/logo.png',
      hasCustomLogo: false,
      draftName: 'Good Trade',
      draftTitle: 'Good Trade - Trading with AI and Gain Profit',
      logoFile: null,
      logoPreviewLocal: '',
      removeLogo: false,
    };
  },
  computed: {
    previewLogo() {
      if (this.logoPreviewLocal) return this.logoPreviewLocal;
      if (this.removeLogo) return '/logo.png';
      return this.savedLogoUrl || '/logo.png';
    },
    isDirty() {
      return (
        this.draftName !== this.savedName ||
        this.draftTitle !== this.savedTitle ||
        !!this.logoFile ||
        this.removeLogo
      );
    },
  },
  mounted() {
    this.fetchSettings();
  },
  beforeUnmount() {
    if (this.logoPreviewLocal) URL.revokeObjectURL(this.logoPreviewLocal);
  },
  methods: {
    async fetchSettings() {
      this.loading = true;
      try {
        const res = await axios.get('/admin/system-settings');
        const data = res.data?.data || {};
        this.savedName = data.site_name || 'Good Trade';
        this.savedTitle = data.site_title || 'Good Trade - Trading with AI and Gain Profit';
        this.savedLogoUrl = data.site_logo_url || '/logo.png';
        this.hasCustomLogo = !!(data.site_logo);
        this.draftName = this.savedName;
        this.draftTitle = this.savedTitle;
        this.logoFile = null;
        this.removeLogo = false;
        this.clearLocalPreview();
        applyBranding(data);
      } catch (e) {
        Swal.fire('Error', e?.response?.data?.message || 'Failed to load settings', 'error');
      } finally {
        this.loading = false;
      }
    },
    onLogoPick(e) {
      const file = e.target.files?.[0];
      e.target.value = '';
      if (!file) return;
      if (file.size > 2 * 1024 * 1024) {
        Swal.fire('Too large', 'Logo max 2MB', 'warning');
        return;
      }
      this.clearLocalPreview();
      this.logoFile = file;
      this.removeLogo = false;
      this.logoPreviewLocal = URL.createObjectURL(file);
    },
    clearLogo() {
      this.clearLocalPreview();
      this.logoFile = null;
      this.removeLogo = true;
    },
    clearLocalPreview() {
      if (this.logoPreviewLocal) URL.revokeObjectURL(this.logoPreviewLocal);
      this.logoPreviewLocal = '';
    },
    resetDraft() {
      this.draftName = this.savedName;
      this.draftTitle = this.savedTitle;
      this.logoFile = null;
      this.removeLogo = false;
      this.clearLocalPreview();
    },
    async save() {
      if (!this.draftName) {
        Swal.fire('Required', 'Site name cannot be empty', 'warning');
        return;
      }
      if (!this.draftTitle) {
        Swal.fire('Required', 'Browser title cannot be empty', 'warning');
        return;
      }
      this.saving = true;
      try {
        const fd = new FormData();
        fd.append('site_name', this.draftName);
        fd.append('site_title', this.draftTitle);
        if (this.removeLogo) fd.append('remove_logo', '1');
        if (this.logoFile) fd.append('logo', this.logoFile);

        const res = await axios.post('/admin/system-settings', fd, {
          headers: { 'Content-Type': 'multipart/form-data' },
        });
        if (!res.data?.success) {
          Swal.fire('Error', res.data?.message || 'Save failed', 'error');
          return;
        }
        const data = res.data.data;
        this.savedName = data.site_name;
        this.savedTitle = data.site_title;
        this.savedLogoUrl = data.site_logo_url;
        this.hasCustomLogo = !!data.site_logo;
        this.draftName = this.savedName;
        this.draftTitle = this.savedTitle;
        this.logoFile = null;
        this.removeLogo = false;
        this.clearLocalPreview();
        applyBranding(data);
        await loadBranding(true);
        Swal.fire({ icon: 'success', title: 'Saved', timer: 1400, showConfirmButton: false });
      } catch (e) {
        Swal.fire('Error', e?.response?.data?.message || 'Save failed', 'error');
      } finally {
        this.saving = false;
      }
    },
  },
};
</script>

<style scoped>
.gt-sys {
  max-width: 980px;
  margin: 0 auto;
  padding: 20px 16px 40px;
  color: #0f172a;
}
.gt-sys-head {
  display: flex;
  justify-content: space-between;
  gap: 16px;
  align-items: flex-start;
  margin-bottom: 18px;
}
.gt-sys-eyebrow {
  font-size: 11px;
  font-weight: 700;
  letter-spacing: 0.06em;
  color: #64748b;
}
.gt-sys-head h1 {
  margin: 4px 0 0;
  font-size: 24px;
  font-weight: 800;
}
.gt-sys-head p {
  margin: 6px 0 0;
  color: #64748b;
  font-size: 13px;
}
.gt-sys-head-actions {
  display: flex;
  gap: 8px;
  flex-shrink: 0;
}
.gt-sys-btn {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  height: 40px;
  padding: 0 14px;
  border-radius: 10px;
  border: 1px solid #e2e8f0;
  background: #fff;
  font-weight: 700;
  font-size: 13px;
  cursor: pointer;
}
.gt-sys-btn:disabled { opacity: 0.45; cursor: not-allowed; }
.gt-sys-btn.is-primary {
  background: #2563eb;
  border-color: #2563eb;
  color: #fff;
}
.gt-sys-btn.is-ghost { background: #f8fafc; }
.gt-sys-btn.is-add { background: #eff6ff; color: #1d4ed8; border-color: #bfdbfe; }
.gt-sys-state {
  padding: 40px;
  text-align: center;
  color: #94a3b8;
}
.gt-sys-grid {
  display: grid;
  grid-template-columns: 1.4fr 1fr;
  gap: 14px;
}
.gt-sys-card {
  background: #fff;
  border: 1px solid #e8eef5;
  border-radius: 16px;
  padding: 18px;
}
.gt-sys-label {
  display: block;
  font-size: 12px;
  font-weight: 700;
  color: #64748b;
  margin-bottom: 8px;
  text-transform: uppercase;
  letter-spacing: 0.04em;
}
.gt-sys-input {
  width: 100%;
  height: 46px;
  border: 1px solid #dbe3ee;
  border-radius: 12px;
  padding: 0 14px;
  font-size: 15px;
  font-weight: 700;
  outline: none;
}
.gt-sys-input:focus { border-color: #2563eb; }
.gt-sys-hint {
  margin: 8px 0 0;
  font-size: 12px;
  color: #94a3b8;
}
.gt-sys-logo-row {
  display: flex;
  gap: 14px;
  align-items: center;
}
.gt-sys-logo-preview {
  width: 88px;
  height: 88px;
  border-radius: 16px;
  border: 1px solid #e2e8f0;
  background: #f8fafc;
  display: flex;
  align-items: center;
  justify-content: center;
  overflow: hidden;
  flex-shrink: 0;
}
.gt-sys-logo-preview img {
  max-width: 72px;
  max-height: 72px;
  object-fit: contain;
}
.gt-sys-logo-actions {
  display: flex;
  flex-direction: column;
  gap: 8px;
  align-items: flex-start;
}
.gt-sys-preview-label {
  font-size: 11px;
  font-weight: 700;
  color: #94a3b8;
  text-transform: uppercase;
  letter-spacing: 0.05em;
  margin-bottom: 12px;
}
.gt-sys-preview-brand {
  display: flex;
  gap: 12px;
  align-items: center;
  padding: 12px;
  border-radius: 14px;
  background: #f8fafc;
  border: 1px solid #e8eef5;
}
.gt-sys-preview-brand img {
  width: 42px;
  height: 42px;
  object-fit: contain;
}
.gt-sys-preview-brand strong {
  display: block;
  font-size: 15px;
}
.gt-sys-preview-brand span {
  font-size: 10px;
  font-weight: 700;
  color: #64748b;
  letter-spacing: 0.05em;
}
.gt-sys-preview-title {
  margin-top: 16px;
  font-size: 12px;
  font-weight: 700;
  color: #64748b;
}
.gt-sys-preview code {
  display: block;
  margin-top: 6px;
  padding: 10px 12px;
  background: #0f172a;
  color: #e2e8f0;
  border-radius: 10px;
  font-size: 12px;
}
@media (max-width: 800px) {
  .gt-sys-grid { grid-template-columns: 1fr; }
  .gt-sys-head { flex-direction: column; }
}
</style>
