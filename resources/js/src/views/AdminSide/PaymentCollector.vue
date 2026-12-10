<template>
  <div class="mg-pc-page">
    <!-- Header Section -->
    <div class="mg-pc-head">
      <div class="mg-pc-head-left">
        <button type="button" class="mg-back-btn" @click="navigateTo('/admin/dashboard')" title="Back to Dashboard">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="m15 18-6-6 6-6"/></svg>
        </button>
        <div>
          <div class="mg-eyebrow">ADMIN • PAYMENT GATEWAY</div>
          <h1 class="mg-title">Payment Collector</h1>
          <p class="mg-subtitle">Manage bank accounts, UPI IDs, and QR codes for deposits</p>
        </div>
      </div>

      <button type="button" class="mg-btn-primary" @click="showAddForm = true">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><line x1="12" x2="12" y1="5" y2="19"/><line x1="5" x2="19" y1="12" y2="12"/></svg>
        <span>Add Payment Details</span>
      </button>
    </div>

    <!-- Mobile Navigation Component -->
    <AdminMobileNav />

    <!-- Add/Edit Payment Details Popup -->
    <div v-if="showAddForm || editingCollector" class="mg-modal-overlay" @click.self="closeForm">
      <div class="mg-modal-card">
        <div class="mg-modal-head">
          <div>
            <span class="mg-modal-eyebrow">{{ editingCollector ? 'UPDATE METHOD' : 'NEW PAYMENT METHOD' }}</span>
            <h3>{{ editingCollector ? 'Edit' : 'Add' }} Payment Details</h3>
          </div>
          <button type="button" class="mg-modal-close" @click="closeForm" aria-label="Close">&times;</button>
        </div>

        <form @submit.prevent="submitForm" class="mg-modal-form" novalidate>
          <div class="mg-modal-body">
            <div class="mg-form-grid">
              <div class="mg-field">
                <label class="mg-label">Bank Name</label>
                <input
                  v-model="formData.bank_name"
                  type="text"
                  class="mg-input"
                  placeholder="e.g. State Bank of India"
                />
              </div>

              <div class="mg-field">
                <label class="mg-label">Account Holder Name</label>
                <input
                  v-model="formData.account_holder_name"
                  type="text"
                  class="mg-input"
                  placeholder="e.g. Good Trade Technologies"
                />
              </div>

              <div class="mg-field">
                <label class="mg-label">Account Number</label>
                <input
                  v-model="formData.account_number"
                  type="text"
                  class="mg-input mg-mono"
                  placeholder="e.g. 1234567890123456"
                />
              </div>

              <div class="mg-field">
                <label class="mg-label">IFSC Code</label>
                <input
                  v-model="formData.ifsc_code"
                  type="text"
                  class="mg-input mg-mono"
                  placeholder="e.g. SBIN0001234"
                />
              </div>

              <div class="mg-field">
                <label class="mg-label">Branch Name</label>
                <input
                  v-model="formData.branch_name"
                  type="text"
                  class="mg-input"
                  placeholder="e.g. Mumbai Main Branch"
                />
              </div>

              <div class="mg-field">
                <label class="mg-label">QR Code / UPI ID <span class="mg-req">*</span></label>
                <input
                  v-model="formData.qr_code"
                  type="text"
                  class="mg-input mg-mono"
                  placeholder="e.g. goodtrade@paytm"
                  required
                />
              </div>
            </div>

            <!-- QR / Barcode Upload -->
            <div class="mg-field mg-mt-16">
              <label class="mg-label">Barcode / QR Image <span class="mg-req">*</span></label>
              <div class="mg-dropzone" :class="{ 'has-preview': formData.barcode_image }">
                <input
                  type="file"
                  ref="fileInput"
                  @change="handleFileUpload"
                  accept="image/*"
                  class="mg-file-input"
                  required
                />
                <div v-if="!formData.barcode_image" class="mg-drop-placeholder">
                  <div class="mg-drop-icon">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" x2="12" y1="3" y2="15"/></svg>
                  </div>
                  <div class="mg-drop-title">Click or drop QR / Barcode image</div>
                  <div class="mg-drop-sub">PNG, JPG, WEBP up to 5MB</div>
                </div>

                <div v-else class="mg-preview-box">
                  <img :src="getImageSrc(formData.barcode_image)" alt="Barcode Preview" />
                  <button type="button" @click="removeImage" class="mg-remove-img" title="Remove Image">
                    &times;
                  </button>
                </div>
              </div>
            </div>

            <!-- Notes -->
            <div class="mg-field mg-mt-16">
              <label class="mg-label">Notes &amp; Instructions</label>
              <textarea
                v-model="formData.notes"
                class="mg-textarea"
                placeholder="Optional deposit instructions for users..."
                rows="3"
              ></textarea>
            </div>

            <!-- Primary Toggle -->
            <label class="mg-check-card mg-mt-16">
              <input v-model="formData.is_primary" type="checkbox" class="mg-checkbox" />
              <div>
                <div class="mg-check-title">Mark as Primary Payment Method</div>
                <div class="mg-check-sub">Primary method is shown first to users on the Add Money screen</div>
              </div>
            </label>
          </div>

          <div class="mg-modal-foot">
            <button type="button" @click="closeForm" class="mg-btn-ghost">Cancel</button>
            <button type="submit" class="mg-btn-primary" :disabled="loading">
              <span>{{ loading ? 'Saving...' : (editingCollector ? 'Update Payment Details' : 'Add Payment Details') }}</span>
            </button>
          </div>
        </form>
      </div>
    </div>

    <!-- Payment Collectors List -->
    <div class="mg-panel">
      <div class="mg-panel-head">
        <div>
          <h2>Payment Collection Methods</h2>
          <span class="mg-panel-count">{{ paymentCollectors.length }} method{{ paymentCollectors.length === 1 ? '' : 's' }} configured</span>
        </div>
      </div>

      <div v-if="paymentCollectors.length === 0" class="mg-empty-state">
        <div class="mg-empty-icon">
          <svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><rect width="20" height="14" x="2" y="5" rx="2"/><line x1="2" x2="22" y1="10" y2="10"/></svg>
        </div>
        <h3>No Payment Methods Configured</h3>
        <p>Add your first bank account or UPI QR code to start collecting deposits.</p>
        <button type="button" class="mg-btn-primary" @click="showAddForm = true">
          Add Payment Method
        </button>
      </div>

      <div v-else class="mg-grid">
        <div
          v-for="collector in paymentCollectors"
          :key="collector.id"
          class="mg-card"
          :class="{
            'is-active-default': collector.is_primary && collector.is_active,
            'is-primary': collector.is_primary && !collector.is_active,
            'is-inactive': !collector.is_active
          }"
        >
          <div class="mg-card-head">
            <div>
              <h3 class="mg-bank-name">{{ collector.bank_name || 'UPI / QR Payment' }}</h3>
              <div class="mg-holder-name">{{ collector.account_holder_name || '—' }}</div>
            </div>
            <div class="mg-badges">
              <span
                v-if="collector.is_primary && collector.is_active"
                class="mg-badge is-active-default"
              >
                <span class="mg-badge-dot"></span> ★ Active &amp; Default
              </span>
              <template v-else>
                <span v-if="collector.is_primary" class="mg-badge is-amber">★ Default</span>
                <span class="mg-badge" :class="collector.is_active ? 'is-emerald' : 'is-rose'">
                  {{ collector.is_active ? '● Active' : 'Inactive' }}
                </span>
              </template>
            </div>
          </div>

          <div class="mg-card-body">
            <div class="mg-detail-list">
              <div class="mg-detail-row" v-if="collector.account_number">
                <span>Account Number</span>
                <strong class="mg-mono">{{ maskAccountNumber(collector.account_number) }}</strong>
              </div>
              <div class="mg-detail-row" v-if="collector.ifsc_code">
                <span>IFSC Code</span>
                <strong class="mg-mono">{{ collector.ifsc_code }}</strong>
              </div>
              <div class="mg-detail-row" v-if="collector.branch_name">
                <span>Branch</span>
                <strong>{{ collector.branch_name }}</strong>
              </div>
              <div class="mg-detail-row" v-if="collector.qr_code">
                <span>UPI / QR ID</span>
                <strong class="mg-mono mg-cyan">{{ collector.qr_code }}</strong>
              </div>
            </div>

            <div v-if="collector.barcode_image" class="mg-qr-box">
              <img
                :src="getImageSrc(collector.barcode_image)"
                alt="Payment Barcode"
                @error="handleImageError"
                @load="handleImageLoad"
              />
            </div>

            <div v-if="collector.notes" class="mg-notes-box">
              <span>Notes:</span> {{ collector.notes }}
            </div>
          </div>

          <div class="mg-card-actions">
            <button
              v-if="!collector.is_primary && collector.is_active"
              type="button"
              @click="markAsPrimary(collector.id)"
              class="mg-act-btn is-amber"
              :disabled="loading"
            >
              Make Primary
            </button>

            <button
              type="button"
              @click="toggleStatus(collector.id)"
              class="mg-act-btn"
              :class="collector.is_active ? 'is-slate' : 'is-emerald'"
              :disabled="loading"
            >
              {{ collector.is_active ? 'Deactivate' : 'Activate' }}
            </button>

            <button type="button" @click="editCollector(collector)" class="mg-act-btn is-cyan">
              Edit
            </button>

            <button
              type="button"
              @click="deleteCollector(collector.id)"
              class="mg-act-btn is-rose"
              :disabled="loading"
            >
              Delete
            </button>
          </div>
        </div>
      </div>
    </div>

    <!-- Loading Overlay -->
    <div v-if="loading" class="mg-loading-overlay">
      <div class="mg-spinner"></div>
      <span>Processing...</span>
    </div>
  </div>
</template>

<script>
import axios from 'axios';
import AdminMobileNav from '../../components/AdminMobileNav.vue';

export default {
  name: 'PaymentCollector',
  components: {
    AdminMobileNav
  },
  data() {
    return {
      loading: false,
      showAddForm: false,
      editingCollector: null,
      paymentCollectors: [],
      formData: {
        bank_name: '',
        account_holder_name: '',
        account_number: '',
        ifsc_code: '',
        branch_name: '',
        barcode_image: '',
        qr_code: '',
        is_primary: false,
        notes: ''
      }
    };
  },
  mounted() {
    this.loadPaymentCollectors();
  },
  methods: {
    async loadPaymentCollectors() {
      try {
        this.loading = true;
        const token = localStorage.getItem('access_token');
        
        const response = await axios.get('/api/admin-payment-collectors', {
          headers: {
            'Authorization': `Bearer ${token}`,
            'Accept': 'application/json'
          }
        });

        if (response.data.success) {
          this.paymentCollectors = response.data.data;
        }

      } catch (error) {
        console.error('Error loading payment collectors:', error);
        this.$toast?.error('Failed to load payment collectors');
      } finally {
        this.loading = false;
      }
    },

    async submitForm() {
      // Custom validation for required fields
      if (!this.formData.qr_code || !this.formData.qr_code.trim()) {
        this.$toast?.error('QR Code/UPI ID is required');
        return;
      }
      
      if (!this.formData.barcode_image) {
        this.$toast?.error('Barcode/QR Image is required');
        return;
      }

      try {
        this.loading = true;
        const token = localStorage.getItem('access_token');
        
        const url = this.editingCollector 
          ? `/api/admin-payment-collectors/${this.editingCollector.id}`
          : '/api/admin-payment-collectors';
          
        const method = this.editingCollector ? 'PUT' : 'POST';

        const response = await axios({
          method,
          url,
          data: this.formData,
          headers: {
            'Authorization': `Bearer ${token}`,
            'Accept': 'application/json',
            'Content-Type': 'application/json'
          }
        });

        if (response.data.success) {
          this.$toast?.success(response.data.message);
          this.closeForm();
          await this.loadPaymentCollectors();
        }

      } catch (error) {
        console.error('Error saving payment collector:', error);
        this.$toast?.error(error.response?.data?.message || 'Failed to save payment collector');
      } finally {
        this.loading = false;
      }
    },

    async markAsPrimary(id) {
      try {
        this.loading = true;
        const token = localStorage.getItem('access_token');

        const response = await axios.patch(`/api/admin-payment-collectors/${id}/primary`, {}, {
          headers: {
            'Authorization': `Bearer ${token}`,
            'Accept': 'application/json'
          }
        });

        if (response.data.success) {
          this.$toast?.success('Payment method marked as primary');
          await this.loadPaymentCollectors();
        }

      } catch (error) {
        console.error('Error marking as primary:', error);
        this.$toast?.error('Failed to mark as primary');
      } finally {
        this.loading = false;
      }
    },

    async toggleStatus(id) {
      try {
        this.loading = true;
        const token = localStorage.getItem('access_token');

        const response = await axios.patch(`/api/admin-payment-collectors/${id}/toggle-status`, {}, {
          headers: {
            'Authorization': `Bearer ${token}`,
            'Accept': 'application/json'
          }
        });

        if (response.data.success) {
          this.$toast?.success('Status updated successfully');
          await this.loadPaymentCollectors();
        }

      } catch (error) {
        console.error('Error toggling status:', error);
        this.$toast?.error('Failed to update status');
      } finally {
        this.loading = false;
      }
    },

    async deleteCollector(id) {
      if (!confirm('Are you sure you want to delete this payment method?')) {
        return;
      }

      try {
        this.loading = true;
        const token = localStorage.getItem('access_token');

        const response = await axios.delete(`/api/admin-payment-collectors/${id}`, {
          headers: {
            'Authorization': `Bearer ${token}`,
            'Accept': 'application/json'
          }
        });

        if (response.data.success) {
          this.$toast?.success('Payment method deleted successfully');
          await this.loadPaymentCollectors();
        }

      } catch (error) {
        console.error('Error deleting payment collector:', error);
        this.$toast?.error('Failed to delete payment method');
      } finally {
        this.loading = false;
      }
    },

    editCollector(collector) {
      this.editingCollector = collector;
      this.formData = { ...collector };
      this.showAddForm = false;
    },

    closeForm() {
      this.showAddForm = false;
      this.editingCollector = null;
      this.resetForm();
    },

    resetForm() {
      this.formData = {
        bank_name: '',
        account_holder_name: '',
        account_number: '',
        ifsc_code: '',
        branch_name: '',
        barcode_image: '',
        qr_code: '',
        is_primary: false,
        notes: ''
      };
    },

    handleFileUpload(event) {
      const file = event.target.files[0];
      if (file) {
        const reader = new FileReader();
        reader.onload = (e) => {
          this.formData.barcode_image = e.target.result;
        };
        reader.readAsDataURL(file);
      }
    },

    removeImage() {
      this.formData.barcode_image = '';
      this.$refs.fileInput.value = '';
    },

    getImageSrc(imagePath) {
      if (!imagePath) return '';
      
      // If it's a base64 data URL, return as is
      if (imagePath.startsWith('data:')) {
        return imagePath;
      }
      
      // If it's a file path, prepend storage URL
      return `${window.location.origin}/storage/${imagePath}`;
    },

    maskAccountNumber(accountNumber) {
      if (!accountNumber) return '';
      const length = accountNumber.length;
      if (length <= 4) return accountNumber;
      return '*'.repeat(length - 4) + accountNumber.slice(-4);
    },

    handleImageError(event) {
      console.error('Image failed to load:', event.target.src);
      event.target.style.display = 'none';
      // Show fallback or error message
      const parent = event.target.parentNode;
      if (!parent.querySelector('.image-error')) {
        const errorDiv = document.createElement('div');
        errorDiv.className = 'image-error';
        errorDiv.innerHTML = '<i class="fas fa-exclamation-triangle"></i> Image not available';
        parent.appendChild(errorDiv);
      }
    },

    handleImageLoad(event) {
      console.log('Image loaded successfully:', event.target.src);
    },

    navigateTo(path) {
      this.$router.push(path);
    }
  }
};
</script>

<style scoped>
/* ===== Obsidian Institutional Theme ===== */
.mg-pc-page {
  --bg-base: #f4f6fb;
  --bg-surface: #ffffff;
  --bg-deep: #f8fafd;
  --border-subtle: #e5e9f2;
  --border-strong: #cbd5e1;
  --text-primary: #1d2438;
  --text-secondary: #5c6478;
  --text-muted: #64748b;
  --accent: #3f5bd9;
  --cyan: #38bdf8;
  --amber: #fbbf24;
  --rose: #fb7185;

  min-height: 100vh;
  background: var(--bg-base);
  color: var(--text-primary);
  font-family: "Plus Jakarta Sans", "Fira Sans", -apple-system, BlinkMacSystemFont, sans-serif;
  padding: 28px 32px 72px;
  box-sizing: border-box;
  -webkit-font-smoothing: antialiased;
}

.mg-pc-page *,
.mg-pc-page *::before,
.mg-pc-page *::after {
  box-sizing: border-box;
}

.mg-mono {
  font-family: "JetBrains Mono", ui-monospace, monospace;
  font-variant-numeric: tabular-nums;
}

.mg-cyan {
  color: #1d4ed8;
}

.mg-mt-16 {
  margin-top: 16px;
}

/* Header */
.mg-pc-head {
  display: flex;
  justify-content: space-between;
  align-items: flex-end;
  flex-wrap: wrap;
  gap: 16px;
  margin-bottom: 26px;
}

.mg-pc-head-left {
  display: flex;
  align-items: flex-start;
  gap: 14px;
}

.mg-back-btn {
  width: 38px;
  height: 38px;
  margin-top: 4px;
  border-radius: 10px;
  background: var(--bg-surface);
  border: 1px solid var(--border-subtle);
  color: var(--text-secondary);
  display: inline-flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
  transition: all 0.2s ease;
}

.mg-back-btn:hover {
  border-color: var(--accent);
  color: var(--accent);
}

.mg-eyebrow {
  font-size: 11.5px;
  font-weight: 700;
  letter-spacing: 0.12em;
  color: var(--accent);
  margin-bottom: 6px;
}

.mg-title {
  font-size: clamp(24px, 3vw, 32px);
  font-weight: 800;
  letter-spacing: -0.03em;
  margin: 0 0 4px;
  color: #1d2438;
}

.mg-subtitle {
  font-size: 14.5px;
  color: var(--text-secondary);
  margin: 0;
}

.mg-btn-primary {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  padding: 10px 18px;
  border-radius: 10px;
  background: linear-gradient(135deg, #2563eb, #1d4ed8);
  color: #ffffff;
  border: none;
  font-size: 13.5px;
  font-weight: 700;
  cursor: pointer;
  box-shadow: 0 6px 16px rgba(37, 99, 235, 0.24);
  transition: all 0.2s ease;
}

.mg-btn-primary:hover:not(:disabled) {
  background: linear-gradient(135deg, #1d4ed8, #1e40af);
  transform: translateY(-1px);
  box-shadow: 0 8px 20px rgba(37, 99, 235, 0.32);
}

.mg-btn-primary:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

.mg-btn-ghost {
  padding: 10px 18px;
  border-radius: 10px;
  background: #ffffff;
  border: 1px solid var(--border-strong);
  color: #1d2438;
  font-size: 13.5px;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.2s ease;
}

.mg-btn-ghost:hover {
  background: #ffffff;
}

/* Panel & Grid */
.mg-panel {
  background: var(--bg-surface);
  border: 1px solid var(--border-subtle);
  border-radius: 16px;
  overflow: hidden;
}

.mg-panel-head {
  padding: 18px 22px;
  border-bottom: 1px solid var(--border-subtle);
}

.mg-panel-head h2 {
  font-size: 16.5px;
  font-weight: 700;
  color: #1d2438;
  margin: 0 0 2px;
}

.mg-panel-count {
  font-size: 12.5px;
  color: var(--text-muted);
}

.mg-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(360px, 1fr));
  gap: 18px;
  padding: 20px;
}

.mg-card {
  position: relative;
  background: #ffffff;
  border: 1.5px solid #e2e8f0;
  border-radius: 16px;
  padding: 20px;
  display: flex;
  flex-direction: column;
  gap: 16px;
  box-shadow: 0 4px 14px rgba(15, 23, 42, 0.04);
  transition: border-color 0.2s ease, box-shadow 0.2s ease, transform 0.2s ease;
}

.mg-card:hover {
  transform: translateY(-2px);
  box-shadow: 0 10px 26px rgba(15, 23, 42, 0.08);
}

.mg-card.is-active-default {
  background: linear-gradient(180deg, #ecfdf5 0%, #ffffff 48%);
  border: 2px solid #10b981;
  box-shadow: 0 10px 28px rgba(16, 185, 129, 0.16);
}

.mg-card.is-active-default::before {
  content: "";
  position: absolute;
  top: 0;
  left: 16px;
  right: 16px;
  height: 4px;
  border-radius: 0 0 6px 6px;
  background: linear-gradient(90deg, #059669, #10b981, #34d399);
}

.mg-card.is-active-default .mg-bank-name {
  color: #065f46;
}

.mg-card.is-primary {
  border-color: #f59e0b;
  background: linear-gradient(180deg, #fffbeb 0%, #ffffff 40%);
}

.mg-card.is-inactive {
  opacity: 0.72;
  background: #f8fafc;
}

.mg-card-head {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  gap: 12px;
}

.mg-bank-name {
  font-size: 16px;
  font-weight: 800;
  color: #0f172a;
  margin: 0 0 3px;
}

.mg-holder-name {
  font-size: 13px;
  color: var(--text-secondary);
}

.mg-badges {
  display: flex;
  gap: 6px;
  flex-wrap: wrap;
  justify-content: flex-end;
}

.mg-badge {
  display: inline-flex;
  align-items: center;
  gap: 5px;
  font-size: 11px;
  font-weight: 700;
  padding: 4px 10px;
  border-radius: 999px;
  letter-spacing: 0.01em;
}

.mg-badge.is-active-default {
  background: #059669;
  color: #ffffff;
  box-shadow: 0 4px 12px rgba(5, 150, 105, 0.28);
}

.mg-badge-dot {
  width: 7px;
  height: 7px;
  border-radius: 50%;
  background: #a7f3d0;
  box-shadow: 0 0 0 2px rgba(167, 243, 208, 0.35);
}

.mg-badge.is-amber {
  background: #fef3c7;
  color: #b45309;
  border: 1px solid #fde68a;
}

.mg-badge.is-emerald {
  background: #d1fae5;
  color: #047857;
  border: 1px solid #6ee7b7;
}

.mg-badge.is-rose {
  background: #fee2e2;
  color: #dc2626;
  border: 1px solid #fecaca;
}

.mg-detail-list {
  display: flex;
  flex-direction: column;
  gap: 8px;
}

.mg-detail-row {
  display: flex;
  justify-content: space-between;
  align-items: center;
  font-size: 13px;
  padding-bottom: 6px;
  border-bottom: 1px dashed rgba(15, 23, 42, 0.08);
}

.mg-detail-row span {
  color: var(--text-muted);
}

.mg-detail-row strong {
  color: #1d2438;
  font-weight: 600;
}

.mg-qr-box {
  margin-top: 12px;
  background: #ffffff;
  border-radius: 10px;
  padding: 10px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
}

.mg-qr-box img {
  max-width: 140px;
  max-height: 140px;
  object-fit: contain;
  display: block;
}

.mg-notes-box {
  margin-top: 10px;
  font-size: 12.5px;
  color: var(--text-secondary);
  background: #ffffff;
  border: 1px solid var(--border-subtle);
  border-radius: 9px;
  padding: 9px 12px;
}

.mg-notes-box span {
  color: var(--text-muted);
  font-weight: 600;
}

.mg-card-actions {
  margin-top: auto;
  display: flex;
  gap: 8px;
  flex-wrap: wrap;
  padding-top: 12px;
  border-top: 1px solid var(--border-subtle);
}

.mg-act-btn {
  padding: 7px 12px;
  border-radius: 8px;
  font-size: 12px;
  font-weight: 600;
  cursor: pointer;
  border: 1px solid transparent;
  transition: all 0.2s ease;
}

.mg-act-btn.is-amber { background: #fffbeb; border-color: #fde68a; color: #b45309; }
.mg-act-btn.is-amber:hover { background: #f59e0b; border-color: #f59e0b; color: #ffffff; }

.mg-act-btn.is-emerald { background: #ecfdf5; border-color: #a7f3d0; color: #047857; }
.mg-act-btn.is-emerald:hover { background: #059669; border-color: #059669; color: #ffffff; }

.mg-act-btn.is-slate { background: #f1f5f9; border-color: #cbd5e1; color: #475569; }
.mg-act-btn.is-slate:hover { background: #e2e8f0; color: #0f172a; }

.mg-act-btn.is-cyan { background: #eff6ff; border-color: #bfdbfe; color: #1d4ed8; }
.mg-act-btn.is-cyan:hover { background: #2563eb; border-color: #2563eb; color: #ffffff; }

.mg-act-btn.is-rose { background: #fef2f2; border-color: #fecaca; color: #dc2626; }
.mg-act-btn.is-rose:hover { background: #ef4444; border-color: #ef4444; color: #ffffff; }

/* Empty State */
.mg-empty-state {
  padding: 64px 24px;
  text-align: center;
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 10px;
}

.mg-empty-icon {
  width: 56px;
  height: 56px;
  border-radius: 14px;
  background: #ffffff;
  border: 1px solid var(--border-subtle);
  color: var(--text-muted);
  display: inline-flex;
  align-items: center;
  justify-content: center;
}

.mg-empty-state h3 {
  font-size: 18px;
  font-weight: 700;
  color: #1d2438;
  margin: 0;
}

.mg-empty-state p {
  font-size: 14px;
  color: var(--text-secondary);
  margin: 0 0 8px;
}

/* ===== Add/Edit Payment Details Modal ===== */
.mg-modal-overlay {
  position: fixed;
  inset: 0;
  z-index: 2000;
  background: rgba(2, 4, 8, 0.84);
  backdrop-filter: blur(10px);
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 20px;
}

.mg-modal-card {
  width: 100%;
  max-width: 680px;
  max-height: 90vh;
  background: var(--bg-surface);
  border: 1px solid rgba(15, 23, 42, 0.08);
  border-radius: 18px;
  box-shadow: 0 28px 80px rgba(0, 0, 0, 0.75);
  display: flex;
  flex-direction: column;
  overflow: hidden;
}

.mg-modal-head {
  padding: 18px 24px;
  border-bottom: 1px solid var(--border-subtle);
  display: flex;
  justify-content: space-between;
  align-items: center;
  flex-shrink: 0;
}

.mg-modal-eyebrow {
  display: block;
  font-size: 10.5px;
  font-weight: 700;
  letter-spacing: 0.12em;
  color: var(--accent);
  margin-bottom: 3px;
}

.mg-modal-head h3 {
  font-size: 18px;
  font-weight: 800;
  color: #1d2438;
  margin: 0;
}

.mg-modal-close {
  width: 34px;
  height: 34px;
  border-radius: 9px;
  background: #ffffff;
  border: 1px solid rgba(15, 23, 42, 0.08);
  color: var(--text-secondary);
  font-size: 20px;
  line-height: 1;
  cursor: pointer;
}

.mg-modal-close:hover {
  background: #ffffff;
  color: #1d2438;
}

.mg-modal-form {
  display: flex;
  flex-direction: column;
  overflow: hidden;
  flex: 1;
}

.mg-modal-body {
  padding: 22px 24px;
  overflow-y: auto;
  flex: 1;
}

.mg-form-grid {
  display: grid;
  grid-template-columns: repeat(2, 1fr);
  gap: 14px 16px;
}

.mg-field {
  display: flex;
  flex-direction: column;
  gap: 6px;
}

.mg-label {
  font-size: 12.5px;
  font-weight: 600;
  color: #1d2438;
}

.mg-req {
  color: var(--rose);
}

.mg-input,
.mg-textarea {
  width: 100%;
  padding: 11px 13px;
  background: var(--bg-deep);
  border: 1px solid var(--border-strong);
  border-radius: 10px;
  color: #1d2438;
  font-size: 13.5px;
  font-family: inherit;
  outline: none;
  transition: border-color 0.2s ease, box-shadow 0.2s ease;
}

.mg-input::placeholder,
.mg-textarea::placeholder {
  color: var(--text-muted);
}

.mg-input:focus,
.mg-textarea:focus {
  border-color: var(--accent);
  box-shadow: 0 0 0 3px rgba(0, 229, 153, 0.14);
}

.mg-textarea {
  resize: vertical;
  min-height: 78px;
}

/* Dropzone */
.mg-dropzone {
  position: relative;
  border: 1.5px dashed rgba(15, 23, 42, 0.08);
  border-radius: 12px;
  background: var(--bg-deep);
  padding: 22px 16px;
  text-align: center;
  transition: border-color 0.2s ease, background 0.2s ease;
}

.mg-dropzone:hover {
  border-color: var(--accent);
  background: rgba(0, 229, 153, 0.04);
}

.mg-file-input {
  position: absolute;
  inset: 0;
  opacity: 0;
  cursor: pointer;
  z-index: 2;
}

.mg-dropzone.has-preview .mg-file-input {
  display: none;
}

.mg-drop-placeholder {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 6px;
}

.mg-drop-icon {
  width: 42px;
  height: 42px;
  border-radius: 11px;
  background: rgba(0, 229, 153, 0.12);
  color: var(--accent);
  display: inline-flex;
  align-items: center;
  justify-content: center;
  margin-bottom: 2px;
}

.mg-drop-title {
  font-size: 13.5px;
  font-weight: 600;
  color: #1d2438;
}

.mg-drop-sub {
  font-size: 12px;
  color: var(--text-muted);
}

.mg-preview-box {
  position: relative;
  display: inline-block;
  background: #ffffff;
  padding: 8px;
  border-radius: 10px;
}

.mg-preview-box img {
  max-width: 180px;
  max-height: 180px;
  object-fit: contain;
  display: block;
}

.mg-remove-img {
  position: absolute;
  top: -10px;
  right: -10px;
  width: 26px;
  height: 26px;
  border-radius: 50%;
  background: #ef4444;
  color: #ffffff;
  border: 2px solid var(--bg-surface);
  font-size: 16px;
  line-height: 1;
  cursor: pointer;
  display: inline-flex;
  align-items: center;
  justify-content: center;
}

/* Primary Checkbox Card */
.mg-check-card {
  display: flex;
  align-items: flex-start;
  gap: 12px;
  padding: 13px 15px;
  border-radius: 12px;
  background: rgba(0, 229, 153, 0.05);
  border: 1px solid rgba(0, 229, 153, 0.2);
  cursor: pointer;
}

.mg-checkbox {
  width: 18px;
  height: 18px;
  margin-top: 2px;
  accent-color: var(--accent);
  cursor: pointer;
}

.mg-check-title {
  font-size: 13.5px;
  font-weight: 700;
  color: #1d2438;
}

.mg-check-sub {
  font-size: 12px;
  color: var(--text-secondary);
  margin-top: 2px;
}

.mg-modal-foot {
  padding: 15px 24px;
  border-top: 1px solid var(--border-subtle);
  display: flex;
  justify-content: flex-end;
  gap: 10px;
  background: #ffffff;
  flex-shrink: 0;
}

/* Loading Overlay */
.mg-loading-overlay {
  position: fixed;
  inset: 0;
  z-index: 3000;
  background: rgba(255, 255, 255, 0.78);
  backdrop-filter: blur(6px);
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 12px;
  color: #1d2438;
  font-size: 14px;
  font-weight: 600;
}

.mg-spinner {
  width: 34px;
  height: 34px;
  border: 3px solid rgba(15, 23, 42, 0.08);
  border-top-color: var(--accent);
  border-radius: 50%;
  animation: mgSpin 0.75s linear infinite;
}

@keyframes mgSpin {
  to { transform: rotate(360deg); }
}

@media (max-width: 768px) {
  .mg-pc-page {
    padding: 18px 16px 88px;
  }

  .mg-form-grid,
  .mg-grid {
    grid-template-columns: 1fr;
  }
}
</style>
<!-- Legacy styles below -->
<style scoped>
.payment-collector-screen {
  min-height: 100vh;
  background: linear-gradient(135deg, #ffffff 0%, #ffffff 50%, #ffffff 100%);
  color: #1d2438;
  padding: 20px;
}

/* Header */
.page-header {
  background: #ffffff;
  backdrop-filter: blur(10px);
  border-radius: 20px;
  padding: 25px;
  margin-bottom: 30px;
  border: 1px solid rgba(15, 23, 42, 0.08);
}

.header-content {
  display: flex;
  justify-content: space-between;
  align-items: center;
}

.header-left {
  display: flex;
  align-items: center;
  gap: 20px;
}

.back-btn {
  background: #ffffff;
  border: none;
  border-radius: 12px;
  padding: 12px;
  color: #1d2438;
  cursor: pointer;
  transition: all 0.3s ease;
}

.back-btn:hover {
  background: #ffffff;
  transform: translateX(-2px);
}

.page-title {
  font-size: 2rem;
  font-weight: 700;
  margin: 0;
  background: linear-gradient(135deg, #3f5bd9, #00d4ff);
  -webkit-background-clip: text;
  -webkit-text-fill-color: transparent;
}

.page-subtitle {
  color: #5c6478;
  margin: 5px 0 0 0;
}

.add-btn {
  background: linear-gradient(135deg, #3f5bd9, #00d4ff);
  border: none;
  border-radius: 12px;
  padding: 12px 20px;
  color: #000000;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.3s ease;
  display: flex;
  align-items: center;
  gap: 8px;
}

.add-btn:hover {
  transform: translateY(-2px);
  box-shadow: 0 5px 15px rgba(63, 91, 217, 0.3);
}

/* Modal */
.modal-overlay {
  position: fixed;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  background: rgba(0, 0, 0, 0.8);
  display: flex;
  align-items: center;
  justify-content: center;
  z-index: 1000;
}

.modal-content {
  background: linear-gradient(135deg, #ffffff, #ffffff);
  border-radius: 20px;
  padding: 30px;
  width: 90%;
  max-width: 600px;
  max-height: 90vh;
  overflow-y: auto;
  border: 1px solid rgba(15, 23, 42, 0.08);
}

.modal-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 25px;
  padding-bottom: 15px;
  border-bottom: 1px solid rgba(15, 23, 42, 0.08);
}

.modal-header h3 {
  font-size: 1.5rem;
  font-weight: 600;
  margin: 0;
  color: #1d2438;
}

.close-btn {
  background: #ffffff;
  border: none;
  border-radius: 8px;
  padding: 8px;
  color: #1d2438;
  cursor: pointer;
  transition: all 0.3s ease;
}

.close-btn:hover {
  background: rgba(255, 68, 68, 0.2);
  color: #ff4444;
}

/* Form */
.form-grid {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 20px;
  margin-bottom: 20px;
}

.form-group {
  display: flex;
  flex-direction: column;
  gap: 8px;
}

.form-group.full-width {
  grid-column: 1 / -1;
}

.form-label {
  font-size: 0.9rem;
  font-weight: 500;
  color: #5c6478;
}

.form-input,
.form-textarea {
  background: #ffffff;
  border: 1px solid rgba(15, 23, 42, 0.08);
  border-radius: 8px;
  padding: 12px;
  color: #1d2438;
  font-size: 0.9rem;
}

.form-input:focus,
.form-textarea:focus {
  outline: none;
  border-color: #059669;
  box-shadow: 0 0 0 3px rgba(63, 91, 217, 0.1);
}

.form-input::placeholder,
.form-textarea::placeholder {
  color: #5c6478;
}

.file-upload-area {
  border: 2px dashed rgba(15, 23, 42, 0.08);
  border-radius: 12px;
  padding: 20px;
  text-align: center;
  cursor: pointer;
  transition: all 0.3s ease;
  position: relative;
}

.file-upload-area:hover {
  border-color: #059669;
  background: rgba(63, 91, 217, 0.05);
}

.file-input {
  position: absolute;
  top: 0;
  left: 0;
  width: 100%;
  height: 100%;
  opacity: 0;
  cursor: pointer;
}

.upload-placeholder {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 10px;
  color: #5c6478;
}

.upload-placeholder i {
  font-size: 2rem;
  color: #059669;
}

.image-preview {
  position: relative;
  display: inline-block;
}

.image-preview img {
  max-width: 200px;
  max-height: 150px;
  border-radius: 8px;
}

.remove-img-btn {
  position: absolute;
  top: -8px;
  right: -8px;
  background: #ff4444;
  border: none;
  border-radius: 50%;
  width: 24px;
  height: 24px;
  color: #1d2438;
  cursor: pointer;
  display: flex;
  align-items: center;
  justify-content: center;
}

.checkbox-label {
  display: flex;
  align-items: center;
  gap: 10px;
  cursor: pointer;
}

.form-checkbox {
  width: 18px;
  height: 18px;
  accent-color: #059669;
}

.checkbox-text {
  color: #5c6478;
  font-weight: 500;
}

.form-actions {
  display: flex;
  gap: 15px;
  justify-content: flex-end;
  margin-top: 25px;
  padding-top: 20px;
  border-top: 1px solid rgba(15, 23, 42, 0.08);
}

.btn-cancel {
  background: #ffffff;
  border: 1px solid rgba(15, 23, 42, 0.08);
  border-radius: 8px;
  padding: 12px 24px;
  color: #1d2438;
  cursor: pointer;
  transition: all 0.3s ease;
}

.btn-cancel:hover {
  background: #ffffff;
}

.btn-submit {
  background: linear-gradient(135deg, #3f5bd9, #00d4ff);
  border: none;
  border-radius: 8px;
  padding: 12px 24px;
  color: #000000;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.3s ease;
  display: flex;
  align-items: center;
  gap: 8px;
}

.btn-submit:hover {
  transform: translateY(-2px);
  box-shadow: 0 5px 15px rgba(63, 91, 217, 0.3);
}

.btn-submit:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}

/* Collectors Section */
.collectors-section {
  background: #ffffff;
  backdrop-filter: blur(10px);
  border-radius: 20px;
  padding: 25px;
  border: 1px solid rgba(15, 23, 42, 0.08);
}

.section-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 25px;
  padding-bottom: 15px;
  border-bottom: 1px solid rgba(15, 23, 42, 0.08);
}

.section-header h2 {
  font-size: 1.5rem;
  font-weight: 600;
  margin: 0;
  color: #1d2438;
}

.collectors-count {
  color: #5c6478;
  font-size: 0.9rem;
}

/* Empty State */
.empty-state {
  text-align: center;
  padding: 60px 20px;
  color: #5c6478;
}

.empty-icon {
  font-size: 4rem;
  margin-bottom: 20px;
  opacity: 0.5;
}

.empty-state h3 {
  font-size: 1.5rem;
  margin-bottom: 10px;
  color: #1d2438;
}

.empty-state p {
  margin-bottom: 30px;
  font-size: 1rem;
}

.btn-primary {
  background: linear-gradient(135deg, #3f5bd9, #00d4ff);
  border: none;
  border-radius: 12px;
  padding: 12px 24px;
  color: #000000;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.3s ease;
  display: inline-flex;
  align-items: center;
  gap: 8px;
}

.btn-primary:hover {
  transform: translateY(-2px);
  box-shadow: 0 5px 15px rgba(63, 91, 217, 0.3);
}

/* Collectors Grid */
.collectors-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
  gap: 20px;
}

.collector-card {
  background: #ffffff;
  border: 1px solid rgba(15, 23, 42, 0.08);
  border-radius: 15px;
  padding: 20px;
  transition: all 0.3s ease;
}

.collector-card.primary {
  border-left: 4px solid #00ff88;
  background: rgba(63, 91, 217, 0.05);
}

.collector-card.inactive {
  opacity: 0.6;
  border-color: rgba(15, 23, 42, 0.08);
}

.collector-card:hover {
  transform: translateY(-5px);
  box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
}

.card-header {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  margin-bottom: 15px;
}

.bank-name {
  font-size: 1.2rem;
  font-weight: 600;
  margin: 0 0 5px 0;
  color: #1d2438;
}

.account-holder {
  font-size: 0.9rem;
  color: #5c6478;
}

.card-badges {
  display: flex;
  flex-direction: column;
  gap: 5px;
  align-items: flex-end;
}

.badge {
  padding: 4px 8px;
  border-radius: 12px;
  font-size: 0.75rem;
  font-weight: 600;
  display: flex;
  align-items: center;
  gap: 4px;
}

.badge.primary {
  background: rgba(63, 91, 217, 0.2);
  color: #059669;
}

.badge.active {
  background: rgba(63, 91, 217, 0.2);
  color: #059669;
}

.badge.inactive {
  background: rgba(255, 68, 68, 0.2);
  color: #ff4444;
}

.card-content {
  margin-bottom: 20px;
}

.account-details {
  margin-bottom: 15px;
}

.detail-row {
  display: flex;
  justify-content: space-between;
  margin-bottom: 8px;
  padding: 8px 0;
  border-bottom: 1px solid rgba(15, 23, 42, 0.08);
}

.detail-row .label {
  color: #5c6478;
  font-size: 0.9rem;
}

.detail-row .value {
  color: #1d2438;
  font-weight: 500;
  font-family: 'Courier New', monospace;
}

.barcode-section {
  text-align: center;
  margin: 15px 0;
  padding: 15px;
  background: #ffffff;
  border-radius: 8px;
}

.barcode-label {
  font-size: 0.8rem;
  color: #5c6478;
  margin-bottom: 10px;
  font-weight: 500;
}

.barcode-image {
  max-width: 100%;
  max-height: 120px;
  border-radius: 8px;
  border: 1px solid rgba(15, 23, 42, 0.08);
  transition: all 0.3s ease;
}

.barcode-image:hover {
  transform: scale(1.05);
  border-color: #059669;
}

.image-error {
  color: #ff4444;
  font-size: 0.9rem;
  padding: 10px;
  background: rgba(255, 68, 68, 0.1);
  border-radius: 8px;
  border: 1px solid rgba(255, 68, 68, 0.2);
}

.notes-section {
  margin-top: 15px;
  padding: 12px;
  background: #ffffff;
  border-radius: 8px;
}

.notes-label {
  font-size: 0.8rem;
  color: #5c6478;
  margin-bottom: 5px;
}

.notes-text {
  font-size: 0.9rem;
  color: #5c6478;
  line-height: 1.4;
}

/* Actions */
.card-actions {
  display: flex;
  gap: 8px;
  flex-wrap: wrap;
}

.action-btn {
  padding: 8px 12px;
  border: none;
  border-radius: 8px;
  font-size: 0.8rem;
  font-weight: 500;
  cursor: pointer;
  transition: all 0.3s ease;
  display: flex;
  align-items: center;
  gap: 4px;
}

.primary-btn {
  background: linear-gradient(135deg, #3f5bd9, #00d4ff);
  color: #000000;
}

.primary-btn:hover {
  transform: translateY(-1px);
  box-shadow: 0 3px 10px rgba(63, 91, 217, 0.3);
}

.status-btn.activate {
  background: rgba(63, 91, 217, 0.2);
  color: #059669;
  border: 1px solid rgba(63, 91, 217, 0.3);
}

.status-btn.deactivate {
  background: rgba(255, 158, 11, 0.2);
  color: #f59e0b;
  border: 1px solid rgba(255, 158, 11, 0.3);
}

.edit-btn {
  background: rgba(59, 130, 246, 0.2);
  color: #3b82f6;
  border: 1px solid rgba(59, 130, 246, 0.3);
}

.delete-btn {
  background: rgba(255, 68, 68, 0.2);
  color: #ff4444;
  border: 1px solid rgba(255, 68, 68, 0.3);
}

.action-btn:hover {
  transform: translateY(-1px);
}

.action-btn:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

/* Loading */
.loading-overlay {
  position: fixed;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  background: rgba(0, 0, 0, 0.8);
  display: flex;
  align-items: center;
  justify-content: center;
  z-index: 1000;
}

.loading-spinner {
  text-align: center;
  color: #1d2438;
}

.loading-spinner i {
  font-size: 3rem;
  color: #059669;
  margin-bottom: 15px;
}

/* Responsive */
@media (max-width: 768px) {
  .payment-collector-screen {
    padding: 15px;
  }
  
  .header-content {
    flex-direction: column;
    gap: 20px;
    text-align: center;
  }
  
  .form-grid {
    grid-template-columns: 1fr;
    gap: 15px;
  }
  
  .collectors-grid {
    grid-template-columns: 1fr;
  }
  
  .modal-content {
    width: 95%;
    padding: 20px;
  }
  
  .card-actions {
    justify-content: center;
  }
  
  .form-actions {
    flex-direction: column;
    gap: 10px;
  }
}
</style>