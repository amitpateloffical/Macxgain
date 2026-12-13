<template>
  <div class="gt-sys">
    <header class="gt-sys-head">
      <div>
        <div class="gt-sys-eyebrow">ADMIN • BRANDING</div>
        <p class="gt-sys-lead">
          Site name, browser title aur logo — login, sidebar, emails aur reports pe sync.
        </p>
      </div>
      <div class="gt-sys-head-actions">
        <template v-if="!editing">
          <button type="button" class="gt-sys-btn is-primary" :disabled="loading" @click="startEdit">
            <i class="fas fa-pen"></i>
            Edit
          </button>
        </template>
        <template v-else>
          <button type="button" class="gt-sys-btn is-ghost" :disabled="saving" @click="cancelEdit">
            Cancel
          </button>
          <button type="button" class="gt-sys-btn is-primary" :disabled="saving || !isDirty" @click="save">
            <i class="fas" :class="saving ? 'fa-spinner fa-spin' : 'fa-check'"></i>
            {{ saving ? 'Saving...' : 'Save Changes' }}
          </button>
        </template>
      </div>
    </header>

    <div v-if="editing && isDirty" class="gt-sys-dirty">
      <i class="fas fa-circle-info"></i>
      Unsaved changes — Save dabao warna Cancel pe gayab ho jayenge.
    </div>

    <div v-if="loading" class="gt-sys-state">
      <i class="fas fa-spinner fa-spin"></i>
      <p>Loading system settings...</p>
    </div>

    <div v-else class="gt-sys-layout">
      <!-- LEFT -->
      <div class="gt-sys-main">
        <!-- VIEW MODE -->
        <section v-if="!editing" class="gt-sys-card">
          <div class="gt-sys-card-head">
            <div class="gt-sys-card-title">
              <span class="gt-sys-ico is-brand"><i class="fas fa-palette"></i></span>
              <div>
                <h2>Current branding</h2>
                <p>Abhi live values — Edit se change karo</p>
              </div>
            </div>
            <span class="gt-sys-pill">View only</span>
          </div>

          <div class="gt-sys-view-rows">
            <div class="gt-sys-view-row">
              <span class="gt-sys-view-label">Site name</span>
              <strong>{{ savedName }}</strong>
            </div>
            <div class="gt-sys-view-row">
              <span class="gt-sys-view-label">Browser title</span>
              <strong>{{ savedTitle }}</strong>
            </div>
            <div class="gt-sys-view-row is-logo">
              <span class="gt-sys-view-label">Logo</span>
              <div class="gt-sys-view-logo">
                <img :src="savedLogoUrl || '/logo.png'" :alt="savedName" />
                <div>
                  <strong>{{ hasCustomLogo ? 'Custom uploaded' : 'Default /logo.png' }}</strong>
                  <small>Used on sidebar, login &amp; emails</small>
                </div>
              </div>
            </div>
          </div>
        </section>

        <!-- EDIT MODE -->
        <template v-else>
          <section class="gt-sys-card">
            <div class="gt-sys-card-head">
              <div class="gt-sys-card-title">
                <span class="gt-sys-ico is-name"><i class="fas fa-signature"></i></span>
                <div>
                  <h2>Site identity</h2>
                  <p>Name aur browser tab title</p>
                </div>
              </div>
              <span class="gt-sys-pill is-edit">Editing</span>
            </div>

            <div class="gt-sys-field">
              <label class="gt-sys-label" for="site-name">Site name</label>
              <input
                id="site-name"
                v-model.trim="draftName"
                type="text"
                maxlength="80"
                class="gt-sys-input"
                placeholder="Good Trade"
                autocomplete="off"
              />
              <p class="gt-sys-hint">Default: Good Trade · max 80 characters</p>
            </div>

            <div class="gt-sys-field">
              <label class="gt-sys-label" for="site-title">Browser title</label>
              <input
                id="site-title"
                v-model.trim="draftTitle"
                type="text"
                maxlength="120"
                class="gt-sys-input"
                placeholder="Good Trade - Trading with AI and Gain Profit"
                autocomplete="off"
              />
              <p class="gt-sys-hint">Browser tab pe ye dikhega · max 120 characters</p>
            </div>
          </section>

          <section class="gt-sys-card">
            <div class="gt-sys-card-head">
              <div class="gt-sys-card-title">
                <span class="gt-sys-ico is-logo"><i class="fas fa-image"></i></span>
                <div>
                  <h2>Site logo</h2>
                  <p>Upload / change / reset to default</p>
                </div>
              </div>
            </div>

            <div class="gt-sys-logo-row">
              <div class="gt-sys-logo-preview">
                <img :src="previewLogo" :alt="draftName || 'Logo'" />
              </div>
              <div class="gt-sys-logo-actions">
                <label class="gt-sys-btn is-add">
                  <i class="fas fa-upload"></i>
                  <span>{{ logoFile ? 'Change file' : 'Upload logo' }}</span>
                  <input
                    type="file"
                    accept="image/png,image/jpeg,image/webp,image/gif,image/svg+xml"
                    hidden
                    @change="onLogoPick"
                  />
                </label>
                <button
                  v-if="hasCustomLogo || logoFile || removeLogo"
                  type="button"
                  class="gt-sys-btn is-ghost"
                  @click="clearLogo"
                >
                  <i class="fas fa-rotate-left"></i>
                  Use default logo
                </button>
                <p class="gt-sys-hint">PNG / JPG / WEBP / SVG · max 2MB</p>
              </div>
            </div>
          </section>
        </template>
      </div>

      <!-- RIGHT: PREVIEW -->
      <aside class="gt-sys-aside">
        <section class="gt-sys-card is-preview">
          <div class="gt-sys-preview-label">Live preview</div>

          <div class="gt-sys-chrome">
            <div class="gt-sys-chrome-dots"><span></span><span></span><span></span></div>
            <div class="gt-sys-chrome-tab">
              <img :src="previewLogo" alt="" />
              <span>{{ (editing ? draftTitle : savedTitle) || 'Good Trade' }}</span>
            </div>
          </div>

          <div class="gt-sys-sidebar-mock">
            <div class="gt-sys-sidebar-brand">
              <img :src="previewLogo" alt="" />
              <div>
                <strong>{{ (editing ? draftName : savedName) || 'Good Trade' }}</strong>
                <span>ADMIN PANEL</span>
              </div>
            </div>
            <div class="gt-sys-sidebar-nav">
              <span class="is-active">System Settings</span>
              <span>Support Contacts</span>
              <span>Users</span>
            </div>
          </div>

          <div class="gt-sys-mail-mock">
            <small>Email from name</small>
            <strong>{{ (editing ? draftName : savedName) || 'Good Trade' }} &lt;noreply@…&gt;</strong>
          </div>
        </section>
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
      editing: false,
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
        this.hasCustomLogo = !!data.site_logo;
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
    startEdit() {
      this.editing = true;
      this.$nextTick(() => {
        document.getElementById('site-name')?.focus();
      });
    },
    cancelEdit() {
      this.draftName = this.savedName;
      this.draftTitle = this.savedTitle;
      this.logoFile = null;
      this.removeLogo = false;
      this.clearLocalPreview();
      this.editing = false;
    },
    async save() {
      if (!this.editing) return;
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
        this.editing = false;
        applyBranding(data);
        await loadBranding(true);
        Swal.fire({
          toast: true,
          position: 'top-end',
          icon: 'success',
          title: 'System settings saved',
          timer: 1800,
          showConfirmButton: false,
        });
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
  --ink: #0f172a;
  --muted: #64748b;
  --line: #e2e8f0;
  --bg: #f4f7fc;
  --card: #ffffff;
  --blue: #2563eb;
  --blue-soft: #eff6ff;
  padding: 20px 24px 72px;
  background:
    radial-gradient(900px 320px at 0% -10%, rgba(37, 99, 235, 0.07), transparent 55%),
    var(--bg);
  min-height: 100%;
  color: var(--ink);
  font-family: "Plus Jakarta Sans", "Fira Sans", -apple-system, BlinkMacSystemFont, sans-serif;
}

.gt-sys-head {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 16px;
  flex-wrap: wrap;
  margin-bottom: 16px;
}
.gt-sys-eyebrow {
  font-size: 11px;
  font-weight: 800;
  letter-spacing: 0.1em;
  color: var(--blue);
  margin-bottom: 6px;
}
.gt-sys-lead {
  margin: 0;
  max-width: 520px;
  font-size: 14px;
  line-height: 1.5;
  color: var(--muted);
}
.gt-sys-head-actions {
  display: flex;
  gap: 10px;
  flex-wrap: wrap;
}
.gt-sys-btn {
  border: none;
  border-radius: 12px;
  padding: 11px 16px;
  font-size: 13.5px;
  font-weight: 800;
  cursor: pointer;
  display: inline-flex;
  align-items: center;
  gap: 8px;
}
.gt-sys-btn:disabled { opacity: 0.45; cursor: not-allowed; }
.gt-sys-btn.is-primary {
  background: var(--blue);
  color: #fff;
  box-shadow: 0 8px 18px rgba(37, 99, 235, 0.22);
}
.gt-sys-btn.is-ghost {
  background: #fff;
  color: #475569;
  border: 1px solid var(--line);
}
.gt-sys-btn.is-add {
  background: var(--blue-soft);
  color: var(--blue);
  border: 1px solid #bfdbfe;
}

.gt-sys-dirty {
  display: flex;
  align-items: center;
  gap: 10px;
  margin-bottom: 14px;
  padding: 11px 14px;
  border-radius: 12px;
  background: #fff7ed;
  border: 1px solid #fed7aa;
  color: #9a3412;
  font-size: 13px;
  font-weight: 600;
}
.gt-sys-state {
  text-align: center;
  padding: 56px 16px;
  color: var(--muted);
}

.gt-sys-layout {
  display: grid;
  grid-template-columns: minmax(0, 1.4fr) minmax(280px, 0.85fr);
  gap: 14px;
  align-items: start;
}
.gt-sys-main {
  display: flex;
  flex-direction: column;
  gap: 14px;
  min-width: 0;
}
.gt-sys-card {
  background: var(--card);
  border: 1px solid var(--line);
  border-radius: 18px;
  padding: 18px;
}
.gt-sys-card-head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  margin-bottom: 16px;
}
.gt-sys-card-title {
  display: flex;
  align-items: center;
  gap: 12px;
  min-width: 0;
}
.gt-sys-card-title h2 {
  margin: 0;
  font-size: 16px;
  font-weight: 800;
  letter-spacing: -0.02em;
}
.gt-sys-card-title p {
  margin: 2px 0 0;
  font-size: 12.5px;
  color: var(--muted);
}
.gt-sys-ico {
  width: 40px;
  height: 40px;
  border-radius: 12px;
  display: grid;
  place-items: center;
  flex-shrink: 0;
}
.gt-sys-ico.is-brand { background: #eff6ff; color: #2563eb; }
.gt-sys-ico.is-name { background: #eff6ff; color: #2563eb; }
.gt-sys-ico.is-logo { background: #ecfdf5; color: #059669; }
.gt-sys-pill {
  font-size: 11px;
  font-weight: 800;
  letter-spacing: 0.04em;
  text-transform: uppercase;
  padding: 6px 10px;
  border-radius: 999px;
  background: #f1f5f9;
  color: #64748b;
  flex-shrink: 0;
}
.gt-sys-pill.is-edit {
  background: #eff6ff;
  color: #1d4ed8;
}

.gt-sys-view-rows {
  display: flex;
  flex-direction: column;
  gap: 0;
  border: 1px solid var(--line);
  border-radius: 14px;
  overflow: hidden;
}
.gt-sys-view-row {
  display: grid;
  grid-template-columns: 140px 1fr;
  gap: 12px;
  padding: 14px 16px;
  border-bottom: 1px solid var(--line);
  align-items: start;
  background: #fff;
}
.gt-sys-view-row:last-child { border-bottom: none; }
.gt-sys-view-row:nth-child(even) { background: #fafbfd; }
.gt-sys-view-label {
  font-size: 12px;
  font-weight: 800;
  color: var(--muted);
  text-transform: uppercase;
  letter-spacing: 0.04em;
  padding-top: 2px;
}
.gt-sys-view-row strong {
  font-size: 15px;
  font-weight: 750;
  color: var(--ink);
  line-height: 1.4;
  word-break: break-word;
}
.gt-sys-view-logo {
  display: flex;
  align-items: center;
  gap: 12px;
}
.gt-sys-view-logo img {
  width: 52px;
  height: 52px;
  object-fit: contain;
  border-radius: 12px;
  border: 1px solid var(--line);
  background: #fff;
  padding: 6px;
  flex-shrink: 0;
}
.gt-sys-view-logo strong {
  display: block;
  font-size: 14px;
}
.gt-sys-view-logo small {
  display: block;
  margin-top: 2px;
  font-size: 12px;
  color: var(--muted);
  font-weight: 600;
}

.gt-sys-field { margin-bottom: 16px; }
.gt-sys-field:last-child { margin-bottom: 0; }
.gt-sys-label {
  display: block;
  font-size: 11.5px;
  font-weight: 800;
  color: var(--muted);
  text-transform: uppercase;
  letter-spacing: 0.05em;
  margin: 0 0 8px;
}
.gt-sys-input {
  width: 100%;
  height: 48px;
  border: 1px solid var(--line);
  border-radius: 12px;
  padding: 0 14px;
  font-size: 15px;
  font-weight: 700;
  color: var(--ink);
  background: #fff;
  outline: none;
  transition: border-color 0.15s ease, box-shadow 0.15s ease;
}
.gt-sys-input:focus {
  border-color: #93c5fd;
  box-shadow: 0 0 0 4px rgba(37, 99, 235, 0.12);
}
.gt-sys-hint {
  margin: 8px 0 0;
  font-size: 12px;
  color: #94a3b8;
  line-height: 1.45;
}

.gt-sys-logo-row {
  display: flex;
  gap: 16px;
  align-items: center;
  flex-wrap: wrap;
}
.gt-sys-logo-preview {
  width: 96px;
  height: 96px;
  border-radius: 18px;
  border: 1px solid var(--line);
  background: #f8fafc;
  display: flex;
  align-items: center;
  justify-content: center;
  overflow: hidden;
  flex-shrink: 0;
}
.gt-sys-logo-preview img {
  max-width: 78px;
  max-height: 78px;
  object-fit: contain;
}
.gt-sys-logo-actions {
  display: flex;
  flex-direction: column;
  gap: 10px;
  align-items: flex-start;
}

.gt-sys-aside .gt-sys-card {
  position: sticky;
  top: 16px;
}
.gt-sys-preview-label {
  font-size: 11px;
  font-weight: 800;
  color: #94a3b8;
  text-transform: uppercase;
  letter-spacing: 0.06em;
  margin-bottom: 12px;
}
.gt-sys-chrome {
  border: 1px solid #cbd5e1;
  border-radius: 12px 12px 0 0;
  background: #e2e8f0;
  padding: 8px 10px 0;
}
.gt-sys-chrome-dots {
  display: flex;
  gap: 5px;
  margin-bottom: 8px;
}
.gt-sys-chrome-dots span {
  width: 8px;
  height: 8px;
  border-radius: 50%;
  background: #94a3b8;
}
.gt-sys-chrome-dots span:nth-child(1) { background: #f87171; }
.gt-sys-chrome-dots span:nth-child(2) { background: #fbbf24; }
.gt-sys-chrome-dots span:nth-child(3) { background: #34d399; }
.gt-sys-chrome-tab {
  display: flex;
  align-items: center;
  gap: 8px;
  background: #fff;
  border-radius: 10px 10px 0 0;
  padding: 8px 12px;
  min-width: 0;
}
.gt-sys-chrome-tab img {
  width: 16px;
  height: 16px;
  object-fit: contain;
  flex-shrink: 0;
}
.gt-sys-chrome-tab span {
  font-size: 12px;
  font-weight: 700;
  color: #334155;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}
.gt-sys-sidebar-mock {
  border: 1px solid var(--line);
  border-top: none;
  border-radius: 0 0 14px 14px;
  background: #0b1220;
  color: #e2e8f0;
  padding: 14px;
  margin-bottom: 12px;
}
.gt-sys-sidebar-brand {
  display: flex;
  align-items: center;
  gap: 10px;
  margin-bottom: 14px;
}
.gt-sys-sidebar-brand img {
  width: 36px;
  height: 36px;
  border-radius: 10px;
  background: #fff;
  object-fit: contain;
  padding: 4px;
}
.gt-sys-sidebar-brand strong {
  display: block;
  font-size: 14px;
  font-weight: 800;
}
.gt-sys-sidebar-brand span {
  font-size: 10px;
  font-weight: 700;
  letter-spacing: 0.06em;
  color: #94a3b8;
}
.gt-sys-sidebar-nav {
  display: flex;
  flex-direction: column;
  gap: 6px;
}
.gt-sys-sidebar-nav span {
  font-size: 12.5px;
  font-weight: 650;
  padding: 8px 10px;
  border-radius: 10px;
  color: #94a3b8;
}
.gt-sys-sidebar-nav span.is-active {
  background: rgba(37, 99, 235, 0.22);
  color: #93c5fd;
}
.gt-sys-mail-mock {
  border: 1px solid var(--line);
  border-radius: 12px;
  background: #f8fafc;
  padding: 12px 14px;
}
.gt-sys-mail-mock small {
  display: block;
  font-size: 11px;
  font-weight: 800;
  color: var(--muted);
  text-transform: uppercase;
  letter-spacing: 0.04em;
  margin-bottom: 4px;
}
.gt-sys-mail-mock strong {
  font-size: 13px;
  font-weight: 700;
  color: var(--ink);
  word-break: break-word;
}

@media (max-width: 960px) {
  .gt-sys-layout { grid-template-columns: 1fr; }
  .gt-sys-aside .gt-sys-card { position: static; }
}
@media (max-width: 640px) {
  .gt-sys { padding: 14px 12px 64px; }
  .gt-sys-view-row {
    grid-template-columns: 1fr;
    gap: 6px;
  }
}
</style>
