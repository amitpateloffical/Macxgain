<template>
  <div class="gt-sup">
    <header class="gt-sup-head">
      <div>
        <div class="gt-sup-eyebrow">ADMIN • HELP DESK</div>
        <h1>Support Contacts</h1>
        <p>Ye contacts users ke Help / Support screen par dikhenge. Multiple values add kar sakte ho.</p>
      </div>
      <div class="gt-sup-head-actions">
        <button type="button" class="gt-sup-btn is-ghost" :disabled="loading || saving || !isDirty" @click="resetDraft">
          Reset
        </button>
        <button type="button" class="gt-sup-btn is-primary" :disabled="loading || saving || !isDirty" @click="save">
          <i class="fas" :class="saving ? 'fa-spinner fa-spin' : 'fa-check'"></i>
          {{ saving ? 'Saving...' : 'Save Changes' }}
        </button>
      </div>
    </header>

    <div v-if="isDirty" class="gt-sup-dirty">
      <i class="fas fa-circle-info"></i>
      Unsaved changes — Save dabao warna refresh pe gayab ho jayenge.
    </div>

    <div v-if="loading" class="gt-sup-state">
      <i class="fas fa-spinner fa-spin"></i>
      <p>Loading support contacts...</p>
    </div>

    <template v-else>
      <div class="gt-sup-kpis">
        <div class="gt-sup-kpi">
          <span class="gt-sup-kpi-ico is-mail"><i class="fas fa-envelope"></i></span>
          <div>
            <small>Emails</small>
            <strong>{{ emails.length }}</strong>
          </div>
        </div>
        <div class="gt-sup-kpi">
          <span class="gt-sup-kpi-ico is-call"><i class="fas fa-phone"></i></span>
          <div>
            <small>Call numbers</small>
            <strong>{{ phones.length }}</strong>
          </div>
        </div>
        <div class="gt-sup-kpi">
          <span class="gt-sup-kpi-ico is-wa"><i class="fab fa-whatsapp"></i></span>
          <div>
            <small>WhatsApp</small>
            <strong>{{ whatsapp.length }}</strong>
          </div>
        </div>
      </div>

      <div class="gt-sup-sections">
        <!-- Emails -->
        <section class="gt-sup-section">
          <div class="gt-sup-sec-head">
            <div class="gt-sup-sec-title">
              <span class="gt-sup-sec-ico is-mail"><i class="fas fa-envelope"></i></span>
              <div>
                <h2>Support Emails</h2>
                <p>Users yahan se mail kar sakte hain</p>
              </div>
            </div>
            <span class="gt-sup-count">{{ emails.length }}</span>
          </div>

          <form class="gt-sup-addbar" @submit.prevent="addEmail">
            <input
              v-model.trim="draftEmail"
              type="email"
              placeholder="e.g. support@good-trade.online"
              autocomplete="off"
            />
            <button type="submit" class="gt-sup-btn is-add" :disabled="!draftEmail">
              <i class="fas fa-plus"></i> Add
            </button>
          </form>

          <div v-if="!emails.length" class="gt-sup-blank">
            Abhi koi email nahi hai. Upar se add karo.
          </div>
          <ul v-else class="gt-sup-items">
            <li v-for="(item, idx) in emails" :key="'e-'+idx" :class="{ 'is-editing': isEditing('email', idx) }">
              <template v-if="isEditing('email', idx)">
                <input
                  ref="editInput"
                  v-model.trim="editValue"
                  type="email"
                  class="gt-sup-edit-input"
                  @keyup.enter="commitEdit('email', idx)"
                  @keyup.esc="cancelEdit"
                />
                <div class="gt-sup-item-actions">
                  <button type="button" class="gt-sup-ok" title="Save" @click="commitEdit('email', idx)">
                    <i class="fas fa-check"></i>
                  </button>
                  <button type="button" class="gt-sup-x" title="Cancel" @click="cancelEdit">
                    <i class="fas fa-xmark"></i>
                  </button>
                </div>
              </template>
              <template v-else>
                <div class="gt-sup-item-main">
                  <i class="fas fa-envelope"></i>
                  <a :href="'mailto:' + item">{{ item }}</a>
                </div>
                <div class="gt-sup-item-actions">
                  <button type="button" class="gt-sup-edit" title="Edit" @click="startEdit('email', idx, item)">
                    <i class="fas fa-pen"></i>
                  </button>
                  <button type="button" class="gt-sup-x" title="Remove" @click="emails.splice(idx, 1)">
                    <i class="fas fa-trash"></i>
                  </button>
                </div>
              </template>
            </li>
          </ul>
        </section>

        <!-- Phones -->
        <section class="gt-sup-section">
          <div class="gt-sup-sec-head">
            <div class="gt-sup-sec-title">
              <span class="gt-sup-sec-ico is-call"><i class="fas fa-phone"></i></span>
              <div>
                <h2>Calling Numbers</h2>
                <p>Direct call support numbers</p>
              </div>
            </div>
            <span class="gt-sup-count">{{ phones.length }}</span>
          </div>

          <form class="gt-sup-addbar" @submit.prevent="addPhone">
            <input
              v-model.trim="draftPhone"
              type="tel"
              placeholder="e.g. +91 98765 43210"
              autocomplete="off"
            />
            <button type="submit" class="gt-sup-btn is-add" :disabled="!draftPhone">
              <i class="fas fa-plus"></i> Add
            </button>
          </form>

          <div v-if="!phones.length" class="gt-sup-blank">
            Abhi koi calling number nahi hai.
          </div>
          <ul v-else class="gt-sup-items">
            <li v-for="(item, idx) in phones" :key="'p-'+idx" :class="{ 'is-editing': isEditing('phone', idx) }">
              <template v-if="isEditing('phone', idx)">
                <input
                  v-model.trim="editValue"
                  type="tel"
                  class="gt-sup-edit-input"
                  @keyup.enter="commitEdit('phone', idx)"
                  @keyup.esc="cancelEdit"
                />
                <div class="gt-sup-item-actions">
                  <button type="button" class="gt-sup-ok" title="Save" @click="commitEdit('phone', idx)">
                    <i class="fas fa-check"></i>
                  </button>
                  <button type="button" class="gt-sup-x" title="Cancel" @click="cancelEdit">
                    <i class="fas fa-xmark"></i>
                  </button>
                </div>
              </template>
              <template v-else>
                <div class="gt-sup-item-main">
                  <i class="fas fa-phone"></i>
                  <a :href="'tel:' + item.replace(/\s+/g, '')">{{ item }}</a>
                </div>
                <div class="gt-sup-item-actions">
                  <button type="button" class="gt-sup-edit" title="Edit" @click="startEdit('phone', idx, item)">
                    <i class="fas fa-pen"></i>
                  </button>
                  <button type="button" class="gt-sup-x" title="Remove" @click="phones.splice(idx, 1)">
                    <i class="fas fa-trash"></i>
                  </button>
                </div>
              </template>
            </li>
          </ul>
        </section>

        <!-- WhatsApp -->
        <section class="gt-sup-section">
          <div class="gt-sup-sec-head">
            <div class="gt-sup-sec-title">
              <span class="gt-sup-sec-ico is-wa"><i class="fab fa-whatsapp"></i></span>
              <div>
                <h2>WhatsApp Numbers</h2>
                <p>Chat support WhatsApp numbers</p>
              </div>
            </div>
            <span class="gt-sup-count">{{ whatsapp.length }}</span>
          </div>

          <form class="gt-sup-addbar" @submit.prevent="addWhatsapp">
            <input
              v-model.trim="draftWhatsapp"
              type="tel"
              placeholder="e.g. +91 98765 43210"
              autocomplete="off"
            />
            <button type="submit" class="gt-sup-btn is-add" :disabled="!draftWhatsapp">
              <i class="fas fa-plus"></i> Add
            </button>
          </form>

          <div v-if="!whatsapp.length" class="gt-sup-blank">
            Abhi koi WhatsApp number nahi hai.
          </div>
          <ul v-else class="gt-sup-items">
            <li v-for="(item, idx) in whatsapp" :key="'w-'+idx" :class="{ 'is-editing': isEditing('whatsapp', idx) }">
              <template v-if="isEditing('whatsapp', idx)">
                <input
                  v-model.trim="editValue"
                  type="tel"
                  class="gt-sup-edit-input"
                  @keyup.enter="commitEdit('whatsapp', idx)"
                  @keyup.esc="cancelEdit"
                />
                <div class="gt-sup-item-actions">
                  <button type="button" class="gt-sup-ok" title="Save" @click="commitEdit('whatsapp', idx)">
                    <i class="fas fa-check"></i>
                  </button>
                  <button type="button" class="gt-sup-x" title="Cancel" @click="cancelEdit">
                    <i class="fas fa-xmark"></i>
                  </button>
                </div>
              </template>
              <template v-else>
                <div class="gt-sup-item-main">
                  <i class="fab fa-whatsapp"></i>
                  <span>{{ item }}</span>
                </div>
                <div class="gt-sup-item-actions">
                  <button type="button" class="gt-sup-edit" title="Edit" @click="startEdit('whatsapp', idx, item)">
                    <i class="fas fa-pen"></i>
                  </button>
                  <button type="button" class="gt-sup-x" title="Remove" @click="whatsapp.splice(idx, 1)">
                    <i class="fas fa-trash"></i>
                  </button>
                </div>
              </template>
            </li>
          </ul>
        </section>
      </div>

      <aside class="gt-sup-preview">
        <div class="gt-sup-preview-label">User preview</div>
        <h3>How support will look</h3>
        <div class="gt-sup-preview-card">
          <div v-if="emails.length" class="gt-sup-preview-block">
            <small>Email</small>
            <div v-for="e in emails" :key="'pv-e-'+e" class="gt-sup-preview-line">{{ e }}</div>
          </div>
          <div v-if="phones.length" class="gt-sup-preview-block">
            <small>Call</small>
            <div v-for="p in phones" :key="'pv-p-'+p" class="gt-sup-preview-line">{{ p }}</div>
          </div>
          <div v-if="whatsapp.length" class="gt-sup-preview-block">
            <small>WhatsApp</small>
            <div v-for="w in whatsapp" :key="'pv-w-'+w" class="gt-sup-preview-line">{{ w }}</div>
          </div>
          <div v-if="!emails.length && !phones.length && !whatsapp.length" class="gt-sup-blank">
            Kuch add karo — preview yahan dikhega.
          </div>
        </div>
      </aside>
    </template>
  </div>
</template>

<script>
import axios from '@axios';
import Swal from 'sweetalert2';

const normalizeEmail = (v) => String(v || '').trim().toLowerCase();
const normalizePhone = (v) => String(v || '').trim().replace(/\s+/g, ' ');

export default {
  name: 'SupportSettings',
  data() {
    return {
      loading: false,
      saving: false,
      emails: [],
      phones: [],
      whatsapp: [],
      savedSnapshot: '[]',
      draftEmail: '',
      draftPhone: '',
      draftWhatsapp: '',
      editingKey: null,
      editValue: '',
    };
  },
  computed: {
    isDirty() {
      return this.snapshotOf(this.emails, this.phones, this.whatsapp) !== this.savedSnapshot;
    },
  },
  mounted() {
    this.load();
  },
  methods: {
    isEditing(type, idx) {
      return this.editingKey === `${type}-${idx}`;
    },
    startEdit(type, idx, value) {
      this.editingKey = `${type}-${idx}`;
      this.editValue = value;
      this.$nextTick(() => {
        const el = this.$el.querySelector('.gt-sup-edit-input');
        if (el) {
          el.focus();
          el.select();
        }
      });
    },
    cancelEdit() {
      this.editingKey = null;
      this.editValue = '';
    },
    commitEdit(type, idx) {
      let value = String(this.editValue || '').trim();
      if (!value) {
        Swal.fire({ toast: true, position: 'top-end', icon: 'warning', title: 'Value empty nahi ho sakti', timer: 1600, showConfirmButton: false });
        return;
      }

      if (type === 'email') {
        value = normalizeEmail(value);
        if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value)) {
          Swal.fire({ toast: true, position: 'top-end', icon: 'warning', title: 'Valid email dalo', timer: 1800, showConfirmButton: false });
          return;
        }
        const dup = this.emails.some((e, i) => i !== idx && normalizeEmail(e) === value);
        if (dup) {
          Swal.fire({ toast: true, position: 'top-end', icon: 'info', title: 'Email already exists', timer: 1600, showConfirmButton: false });
          return;
        }
        this.emails.splice(idx, 1, value);
      } else {
        value = normalizePhone(value);
        if (value.replace(/\D/g, '').length < 8) {
          Swal.fire({ toast: true, position: 'top-end', icon: 'warning', title: 'Valid number dalo', timer: 1800, showConfirmButton: false });
          return;
        }
        const list = type === 'phone' ? this.phones : this.whatsapp;
        const dup = list.some((n, i) => i !== idx && normalizePhone(n) === value);
        if (dup) {
          Swal.fire({ toast: true, position: 'top-end', icon: 'info', title: 'Number already exists', timer: 1600, showConfirmButton: false });
          return;
        }
        if (type === 'phone') this.phones.splice(idx, 1, value);
        else this.whatsapp.splice(idx, 1, value);
      }

      this.cancelEdit();
    },
    snapshotOf(emails, phones, whatsapp) {
      return JSON.stringify({
        emails: [...emails],
        phones: [...phones],
        whatsapp: [...whatsapp],
      });
    },
    applyData(data) {
      this.emails = Array.isArray(data.emails) ? [...data.emails] : [];
      this.phones = Array.isArray(data.phones) ? [...data.phones] : [];
      this.whatsapp = Array.isArray(data.whatsapp) ? [...data.whatsapp] : [];
      this.savedSnapshot = this.snapshotOf(this.emails, this.phones, this.whatsapp);
      this.cancelEdit();
    },
    resetDraft() {
      try {
        const parsed = JSON.parse(this.savedSnapshot || '{}');
        this.applyData(parsed);
        this.draftEmail = '';
        this.draftPhone = '';
        this.draftWhatsapp = '';
      } catch (_) {}
    },
    addEmail() {
      const v = normalizeEmail(this.draftEmail);
      if (!v) return;
      if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v)) {
        Swal.fire({ toast: true, position: 'top-end', icon: 'warning', title: 'Valid email dalo', timer: 1800, showConfirmButton: false });
        return;
      }
      if (this.emails.map(normalizeEmail).includes(v)) {
        Swal.fire({ toast: true, position: 'top-end', icon: 'info', title: 'Email already added', timer: 1600, showConfirmButton: false });
        return;
      }
      this.emails.push(v);
      this.draftEmail = '';
    },
    addPhone() {
      const v = normalizePhone(this.draftPhone);
      if (!v) return;
      if (v.replace(/\D/g, '').length < 8) {
        Swal.fire({ toast: true, position: 'top-end', icon: 'warning', title: 'Valid phone number dalo', timer: 1800, showConfirmButton: false });
        return;
      }
      if (this.phones.map(normalizePhone).includes(v)) {
        Swal.fire({ toast: true, position: 'top-end', icon: 'info', title: 'Number already added', timer: 1600, showConfirmButton: false });
        return;
      }
      this.phones.push(v);
      this.draftPhone = '';
    },
    addWhatsapp() {
      const v = normalizePhone(this.draftWhatsapp);
      if (!v) return;
      if (v.replace(/\D/g, '').length < 8) {
        Swal.fire({ toast: true, position: 'top-end', icon: 'warning', title: 'Valid WhatsApp number dalo', timer: 1800, showConfirmButton: false });
        return;
      }
      if (this.whatsapp.map(normalizePhone).includes(v)) {
        Swal.fire({ toast: true, position: 'top-end', icon: 'info', title: 'WhatsApp already added', timer: 1600, showConfirmButton: false });
        return;
      }
      this.whatsapp.push(v);
      this.draftWhatsapp = '';
    },
    async load() {
      this.loading = true;
      try {
        const res = await axios.get('/admin/support-settings');
        this.applyData(res.data?.data || {});
      } catch (e) {
        Swal.fire('Error', e?.response?.data?.message || 'Failed to load support settings', 'error');
      } finally {
        this.loading = false;
      }
    },
    async save() {
      this.saving = true;
      try {
        const res = await axios.put('/admin/support-settings', {
          emails: this.emails.filter((v) => String(v || '').trim()),
          phones: this.phones.filter((v) => String(v || '').trim()),
          whatsapp: this.whatsapp.filter((v) => String(v || '').trim()),
        });
        if (res.data?.success) {
          this.applyData(res.data.data || {});
          Swal.fire({
            toast: true,
            position: 'top-end',
            icon: 'success',
            title: 'Support contacts saved',
            timer: 1800,
            showConfirmButton: false,
          });
        } else {
          Swal.fire('Error', res.data?.message || 'Save failed', 'error');
        }
      } catch (e) {
        Swal.fire('Error', e?.response?.data?.message || 'Failed to save support settings', 'error');
      } finally {
        this.saving = false;
      }
    },
  },
};
</script>

<style scoped>
.gt-sup {
  --ink: #0f172a;
  --muted: #64748b;
  --line: #e2e8f0;
  --bg: #f4f7fc;
  --card: #ffffff;
  --blue: #2563eb;
  --blue-soft: #eff6ff;
  padding: 24px 28px 80px;
  background:
    radial-gradient(900px 320px at 0% -10%, rgba(37, 99, 235, 0.08), transparent 55%),
    var(--bg);
  min-height: 100vh;
  color: var(--ink);
  font-family: "Plus Jakarta Sans", "Fira Sans", -apple-system, BlinkMacSystemFont, sans-serif;
}

.gt-sup-head {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 18px;
  flex-wrap: wrap;
  margin-bottom: 18px;
}
.gt-sup-eyebrow {
  font-size: 11px;
  font-weight: 800;
  letter-spacing: 0.1em;
  color: var(--blue);
  margin-bottom: 6px;
}
.gt-sup-head h1 {
  margin: 0 0 6px;
  font-size: clamp(24px, 3vw, 32px);
  font-weight: 800;
  letter-spacing: -0.03em;
}
.gt-sup-head p {
  margin: 0;
  max-width: 520px;
  font-size: 14px;
  line-height: 1.5;
  color: var(--muted);
}
.gt-sup-head-actions {
  display: flex;
  gap: 10px;
  flex-wrap: wrap;
}
.gt-sup-btn {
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
.gt-sup-btn:disabled {
  opacity: 0.45;
  cursor: not-allowed;
}
.gt-sup-btn.is-primary {
  background: var(--blue);
  color: #fff;
  box-shadow: 0 8px 18px rgba(37, 99, 235, 0.22);
}
.gt-sup-btn.is-ghost {
  background: #fff;
  color: #475569;
  border: 1px solid var(--line);
}
.gt-sup-btn.is-add {
  background: var(--blue-soft);
  color: var(--blue);
  border: 1px solid #bfdbfe;
  white-space: nowrap;
}
.gt-sup-dirty {
  display: flex;
  align-items: center;
  gap: 10px;
  margin-bottom: 16px;
  padding: 11px 14px;
  border-radius: 12px;
  background: #fff7ed;
  border: 1px solid #fed7aa;
  color: #9a3412;
  font-size: 13px;
  font-weight: 600;
}
.gt-sup-state {
  text-align: center;
  padding: 56px 16px;
  color: var(--muted);
}
.gt-sup-kpis {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 12px;
  margin-bottom: 16px;
}
.gt-sup-kpi {
  background: var(--card);
  border: 1px solid var(--line);
  border-radius: 16px;
  padding: 14px 16px;
  display: flex;
  align-items: center;
  gap: 12px;
}
.gt-sup-kpi small {
  display: block;
  font-size: 11.5px;
  font-weight: 700;
  color: var(--muted);
  text-transform: uppercase;
  letter-spacing: 0.04em;
}
.gt-sup-kpi strong {
  font-size: 22px;
  font-weight: 800;
  letter-spacing: -0.03em;
}
.gt-sup-kpi-ico,
.gt-sup-sec-ico {
  width: 40px;
  height: 40px;
  border-radius: 12px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
  font-size: 16px;
}
.gt-sup-kpi-ico.is-mail,
.gt-sup-sec-ico.is-mail { background: #eff6ff; color: #2563eb; }
.gt-sup-kpi-ico.is-call,
.gt-sup-sec-ico.is-call { background: #ecfdf5; color: #059669; }
.gt-sup-kpi-ico.is-wa,
.gt-sup-sec-ico.is-wa { background: #f0fdf4; color: #16a34a; }

.gt-sup-sections {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 14px;
  margin-bottom: 16px;
}
.gt-sup-section {
  background: var(--card);
  border: 1px solid var(--line);
  border-radius: 18px;
  padding: 16px;
  box-shadow: 0 8px 20px rgba(15, 23, 42, 0.03);
  min-height: 280px;
  display: flex;
  flex-direction: column;
}
.gt-sup-sec-head {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 10px;
  margin-bottom: 14px;
}
.gt-sup-sec-title {
  display: flex;
  align-items: center;
  gap: 11px;
}
.gt-sup-sec-title h2 {
  margin: 0;
  font-size: 15.5px;
  font-weight: 800;
}
.gt-sup-sec-title p {
  margin: 2px 0 0;
  font-size: 12px;
  color: var(--muted);
}
.gt-sup-count {
  min-width: 28px;
  height: 28px;
  padding: 0 8px;
  border-radius: 999px;
  background: #f1f5f9;
  color: #334155;
  font-size: 12px;
  font-weight: 800;
  display: inline-flex;
  align-items: center;
  justify-content: center;
}
.gt-sup-addbar {
  display: flex;
  gap: 8px;
  margin-bottom: 12px;
}
.gt-sup-addbar input {
  flex: 1;
  min-width: 0;
  height: 44px;
  border: 1px solid #cbd5e1;
  border-radius: 12px;
  padding: 0 12px;
  font-size: 14px;
  font-weight: 600;
  background: #f8fafc;
  color: var(--ink);
  outline: none;
}
.gt-sup-addbar input:focus {
  border-color: var(--blue);
  background: #fff;
  box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
}
.gt-sup-blank {
  margin-top: 8px;
  padding: 18px 12px;
  border-radius: 12px;
  border: 1.5px dashed #cbd5e1;
  color: #94a3b8;
  font-size: 13px;
  text-align: center;
  font-weight: 600;
}
.gt-sup-items {
  list-style: none;
  margin: 0;
  padding: 0;
  display: flex;
  flex-direction: column;
  gap: 8px;
  flex: 1;
}
.gt-sup-items li {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 10px;
  padding: 11px 12px;
  border-radius: 12px;
  background: #f8fafc;
  border: 1px solid #e2e8f0;
}
.gt-sup-items li.is-editing {
  background: #eff6ff;
  border-color: #93c5fd;
}
.gt-sup-item-main {
  display: flex;
  align-items: center;
  gap: 10px;
  min-width: 0;
  flex: 1;
  font-size: 13.5px;
  font-weight: 700;
  color: var(--ink);
}
.gt-sup-item-main i {
  color: #64748b;
  width: 16px;
  text-align: center;
}
.gt-sup-item-main a,
.gt-sup-item-main span {
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
  color: inherit;
  text-decoration: none;
}
.gt-sup-item-main a:hover {
  color: var(--blue);
}
.gt-sup-edit-input {
  flex: 1;
  min-width: 0;
  height: 36px;
  border: 1px solid #93c5fd;
  border-radius: 9px;
  padding: 0 10px;
  font-size: 13.5px;
  font-weight: 700;
  color: var(--ink);
  background: #fff;
  outline: none;
}
.gt-sup-item-actions {
  display: flex;
  align-items: center;
  gap: 6px;
  flex-shrink: 0;
}
.gt-sup-edit,
.gt-sup-ok,
.gt-sup-x {
  width: 32px;
  height: 32px;
  border-radius: 9px;
  background: #fff;
  color: #94a3b8;
  border: 1px solid #e2e8f0;
  cursor: pointer;
  flex-shrink: 0;
  display: inline-flex;
  align-items: center;
  justify-content: center;
}
.gt-sup-edit:hover {
  background: #eff6ff;
  border-color: #bfdbfe;
  color: #2563eb;
}
.gt-sup-ok {
  background: #ecfdf5;
  border-color: #a7f3d0;
  color: #059669;
}
.gt-sup-ok:hover {
  background: #d1fae5;
  color: #047857;
}
.gt-sup-x:hover {
  background: #fef2f2;
  border-color: #fecaca;
  color: #dc2626;
}

.gt-sup-preview {
  background: var(--card);
  border: 1px solid var(--line);
  border-radius: 18px;
  padding: 18px 20px;
}
.gt-sup-preview-label {
  font-size: 11px;
  font-weight: 800;
  letter-spacing: 0.08em;
  text-transform: uppercase;
  color: var(--blue);
  margin-bottom: 4px;
}
.gt-sup-preview h3 {
  margin: 0 0 12px;
  font-size: 16px;
  font-weight: 800;
}
.gt-sup-preview-card {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 12px;
}
.gt-sup-preview-block {
  background: #f8fafc;
  border: 1px solid #e2e8f0;
  border-radius: 14px;
  padding: 12px;
}
.gt-sup-preview-block small {
  display: block;
  font-size: 11px;
  font-weight: 800;
  color: var(--muted);
  text-transform: uppercase;
  letter-spacing: 0.05em;
  margin-bottom: 8px;
}
.gt-sup-preview-line {
  font-size: 13.5px;
  font-weight: 700;
  color: var(--ink);
  padding: 4px 0;
  word-break: break-all;
}

@media (max-width: 1100px) {
  .gt-sup-sections,
  .gt-sup-preview-card {
    grid-template-columns: 1fr;
  }
}
@media (max-width: 720px) {
  .gt-sup {
    padding: 16px 14px 88px;
  }
  .gt-sup-kpis {
    grid-template-columns: 1fr;
  }
  .gt-sup-addbar {
    flex-direction: column;
  }
  .gt-sup-btn.is-add {
    width: 100%;
    justify-content: center;
  }
}
</style>
