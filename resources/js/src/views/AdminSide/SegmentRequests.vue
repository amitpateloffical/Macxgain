<template>
  <div class="gt-seg-admin">
    <!-- Hero Header -->
    <div class="gt-seg-hero">
      <div>
        <div class="gt-seg-eyebrow">ADMINISTRATION • TRADING ACCESS</div>
        <h1>Segment Activation Requests</h1>
        <p>Review and approve user requests for Equity, F&amp;O, Commodity &amp; Currency segments</p>
      </div>
      <button type="button" class="gt-seg-refresh" @click="loadRequests" :disabled="loading">
        <i class="fas fa-rotate" :class="{ 'fa-spin': loading }"></i>
        {{ loading ? 'Refreshing...' : 'Refresh' }}
      </button>
    </div>

    <!-- KPI Summary Grid -->
    <div class="gt-seg-kpis">
      <div class="gt-seg-kpi">
        <div class="gt-seg-kpi-ico is-blue"><i class="fas fa-layer-group"></i></div>
        <div>
          <span class="gt-seg-kpi-lbl">Total Requests</span>
          <strong class="gt-seg-kpi-val">{{ requests.length }}</strong>
        </div>
      </div>
      <div class="gt-seg-kpi">
        <div class="gt-seg-kpi-ico is-amber"><i class="fas fa-clock"></i></div>
        <div>
          <span class="gt-seg-kpi-lbl">Pending Review</span>
          <strong class="gt-seg-kpi-val is-amber">{{ countByStatus('pending') }}</strong>
        </div>
      </div>
      <div class="gt-seg-kpi">
        <div class="gt-seg-kpi-ico is-emerald"><i class="fas fa-check-circle"></i></div>
        <div>
          <span class="gt-seg-kpi-lbl">Approved</span>
          <strong class="gt-seg-kpi-val is-emerald">{{ countByStatus('approved') }}</strong>
        </div>
      </div>
      <div class="gt-seg-kpi">
        <div class="gt-seg-kpi-ico is-red"><i class="fas fa-times-circle"></i></div>
        <div>
          <span class="gt-seg-kpi-lbl">Rejected</span>
          <strong class="gt-seg-kpi-val is-red">{{ countByStatus('rejected') }}</strong>
        </div>
      </div>
    </div>

    <!-- Filter & Search Bar -->
    <div class="gt-seg-toolbar">
      <div class="gt-seg-pills">
        <button
          v-for="tab in [
            { id: '', label: 'All' },
            { id: 'pending', label: 'Pending' },
            { id: 'approved', label: 'Approved' },
            { id: 'rejected', label: 'Rejected' }
          ]"
          :key="tab.id"
          type="button"
          class="gt-seg-pill"
          :class="{ active: statusFilter === tab.id }"
          @click="statusFilter = tab.id"
        >
          {{ tab.label }}
        </button>
      </div>
      <div class="gt-seg-search">
        <i class="fas fa-search"></i>
        <input v-model.trim="searchQuery" type="text" placeholder="Search name, phone, email or segment..." />
      </div>
    </div>

    <!-- Requests Table Card -->
    <div class="gt-seg-card">
      <div v-if="loading" class="gt-seg-empty">
        <i class="fas fa-spinner fa-spin"></i>
        <p>Loading segment requests...</p>
      </div>
      <div v-else-if="!filteredRequests.length" class="gt-seg-empty">
        <i class="fas fa-layer-group"></i>
        <h4>No segment requests found</h4>
        <p>User requests for trading segments will appear here</p>
      </div>
      <div v-else class="gt-seg-table-wrap">
        <table class="gt-seg-table">
          <thead>
            <tr>
              <th>Trader</th>
              <th>Segment</th>
              <th>Document</th>
              <th>Status</th>
              <th>Requested On</th>
              <th style="text-align:right;">Actions</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="req in filteredRequests" :key="req.id">
              <td>
                <div class="gt-seg-user-cell">
                  <span class="gt-seg-avatar">{{ (req.user_name || 'U').slice(0, 2).toUpperCase() }}</span>
                  <div class="gt-seg-user">
                    <strong>{{ req.user_name }}</strong>
                    <small>{{ req.user_email }}</small>
                    <small v-if="req.user_phone"><i class="fas fa-phone" style="font-size:10px;margin-right:4px;color:#2563eb;"></i>{{ req.user_phone }}</small>
                  </div>
                </div>
              </td>
              <td>
                <span class="gt-seg-badge" :class="'is-' + (req.segment || '').toLowerCase()">
                  {{ req.segment }}
                </span>
              </td>
              <td>
                <button
                  v-if="req.has_bank_statement"
                  type="button"
                  class="gt-seg-btn is-pdf"
                  @click="viewStatement(req)"
                >
                  <i class="fas fa-file-pdf"></i> View PDF
                </button>
                <span v-else-if="req.segment === 'FNO'" class="gt-seg-missing">No statement</span>
                <span v-else class="gt-seg-done">—</span>
              </td>
              <td>
                <span class="gt-seg-status" :class="'is-' + req.status">
                  <span class="gt-seg-dot"></span>
                  {{ req.status }}
                </span>
                <div v-if="req.status === 'rejected' && req.reject_reason" class="gt-seg-reason">
                  <i class="fas fa-circle-exclamation"></i> {{ req.reject_reason }}
                </div>
              </td>
              <td class="gt-seg-date">{{ formatDate(req.updated_at || req.created_at) }}</td>
              <td style="text-align:right;">
                <div class="gt-seg-actions" v-if="req.status === 'pending'">
                  <button type="button" class="gt-seg-btn is-approve" @click="approve(req)">
                    <i class="fas fa-check"></i> Approve
                  </button>
                  <button type="button" class="gt-seg-btn is-reject" @click="reject(req)">
                    <i class="fas fa-times"></i> Reject
                  </button>
                </div>
                <span v-else class="gt-seg-done">Processed</span>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</template>

<script>
import axios from '@axios';
import Swal from 'sweetalert2';

export default {
  name: 'SegmentRequests',
  data() {
    return {
      loading: false,
      statusFilter: '',
      searchQuery: '',
      requests: [],
    };
  },
  computed: {
    filteredRequests() {
      const q = (this.searchQuery || '').toLowerCase();
      return (this.requests || []).filter((r) => {
        if (this.statusFilter && r.status !== this.statusFilter) return false;
        if (!q) return true;
        return (
          (r.user_name || '').toLowerCase().includes(q) ||
          (r.user_email || '').toLowerCase().includes(q) ||
          (r.user_phone || '').toLowerCase().includes(q) ||
          (r.segment || '').toLowerCase().includes(q)
        );
      });
    },
  },
  mounted() {
    this.loadRequests();
  },
  methods: {
    countByStatus(st) {
      return (this.requests || []).filter((r) => r.status === st).length;
    },
    async loadRequests() {
      this.loading = true;
      try {
        const res = await axios.get('/admin/segment-requests');
        this.requests = res.data?.data || [];
      } catch (e) {
        this.requests = [];
      } finally {
        this.loading = false;
      }
    },
    async viewStatement(req) {
      try {
        const res = await axios.get(`/admin/segment-requests/${req.id}/statement`, {
          responseType: 'blob',
        });
        const contentType = (res.headers['content-type'] || '').toLowerCase();
        if (contentType.includes('application/json')) {
          const text = await res.data.text();
          const parsed = JSON.parse(text);
          throw new Error(parsed.message || 'Could not open bank statement PDF');
        }
        const blob = new Blob([res.data], { type: 'application/pdf' });
        const url = URL.createObjectURL(blob);
        window.open(url, '_blank');
        setTimeout(() => URL.revokeObjectURL(url), 60000);
      } catch (e) {
        let msg = e?.message || 'Could not open bank statement PDF';
        if (e?.response?.data instanceof Blob) {
          try {
            const parsed = JSON.parse(await e.response.data.text());
            msg = parsed.message || msg;
          } catch (_) {}
        } else if (e?.response?.data?.message) {
          msg = e.response.data.message;
        }
        Swal.fire('Error', msg, 'error');
      }
    },
    async approve(req) {
      if (req.segment === 'FNO' && !req.has_bank_statement) {
        Swal.fire('Missing PDF', 'This F&O request has no bank statement. Ask the user to re-apply with PDF.', 'warning');
        return;
      }
      const confirm = await Swal.fire({
        title: `Approve ${req.segment}?`,
        text: req.segment === 'FNO'
          ? `Review the bank statement PDF first. Enable F&O for ${req.user_name}?`
          : `Are you sure you want to enable ${req.segment} trading for ${req.user_name}?`,
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#10b981',
        confirmButtonText: 'Yes, Approve',
        cancelButtonText: 'Cancel',
      });
      if (!confirm.isConfirmed) return;
      try {
        const res = await axios.post(`/admin/segment-requests/${req.id}/approve`);
        if (res.data?.success) {
          Swal.fire({ icon: 'success', title: 'Approved!', text: `${req.segment} enabled for ${req.user_name}`, timer: 1600, showConfirmButton: false });
          this.loadRequests();
        }
      } catch (e) {
        Swal.fire('Error', e?.response?.data?.message || 'Failed to approve segment request', 'error');
      }
    },
    async reject(req) {
      const { value: reason, isConfirmed } = await Swal.fire({
        title: `Reject ${req.segment} Request?`,
        input: 'text',
        inputPlaceholder: 'Enter rejection reason (optional)',
        showCancelButton: true,
        confirmButtonColor: '#dc2626',
        confirmButtonText: 'Reject',
      });
      if (!isConfirmed) return;
      try {
        const res = await axios.post(`/admin/segment-requests/${req.id}/reject`, { reason: reason || '' });
        if (res.data?.success) {
          Swal.fire({ icon: 'success', title: 'Rejected', timer: 1400, showConfirmButton: false });
          this.loadRequests();
        }
      } catch (e) {
        Swal.fire('Error', 'Failed to reject segment request', 'error');
      }
    },
    formatDate(val) {
      if (!val) return '-';
      return new Date(val).toLocaleString('en-IN', { day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' });
    },
  },
};
</script>

<style scoped>
.gt-seg-admin {
  padding: 24px;
  background: #f4f7fc;
  min-height: 100vh;
}
.gt-seg-hero {
  display: flex;
  align-items: center;
  justify-content: space-between;
  flex-wrap: wrap;
  gap: 16px;
  padding: 22px 24px;
  border-radius: 20px;
  background: linear-gradient(135deg, #1d4ed8 0%, #2563eb 55%, #3b82f6 100%);
  box-shadow: 0 12px 28px rgba(37, 99, 235, 0.22);
  margin-bottom: 20px;
}
.gt-seg-eyebrow {
  font-size: 11px;
  font-weight: 800;
  letter-spacing: 0.9px;
  color: #bfdbfe;
  margin-bottom: 4px;
}
.gt-seg-hero h1 {
  font-size: 24px;
  font-weight: 800;
  color: #ffffff;
  margin: 0 0 4px;
}
.gt-seg-hero p {
  font-size: 13.5px;
  color: rgba(255, 255, 255, 0.85);
  margin: 0;
}
.gt-seg-refresh {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  padding: 10px 18px;
  border-radius: 12px;
  border: 1px solid rgba(255, 255, 255, 0.3);
  background: rgba(255, 255, 255, 0.18);
  color: #ffffff;
  font-weight: 700;
  font-size: 13.5px;
  cursor: pointer;
}
.gt-seg-kpis {
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  gap: 14px;
  margin-bottom: 18px;
}
@media (max-width: 900px) {
  .gt-seg-kpis { grid-template-columns: repeat(2, 1fr); }
}
.gt-seg-kpi {
  background: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 16px;
  padding: 16px;
  display: flex;
  align-items: center;
  gap: 14px;
  box-shadow: 0 4px 12px rgba(15, 23, 42, 0.04);
}
.gt-seg-kpi-ico {
  width: 44px;
  height: 44px;
  border-radius: 12px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  font-size: 18px;
}
.gt-seg-kpi-ico.is-blue { background: #eff6ff; color: #2563eb; }
.gt-seg-kpi-ico.is-amber { background: #fffbeb; color: #d97706; }
.gt-seg-kpi-ico.is-emerald { background: #ecfdf5; color: #059669; }
.gt-seg-kpi-ico.is-red { background: #fef2f2; color: #dc2626; }
.gt-seg-kpi-lbl {
  display: block;
  font-size: 12px;
  font-weight: 600;
  color: #64748b;
}
.gt-seg-kpi-val {
  font-size: 22px;
  font-weight: 800;
  color: #0f172a;
}
.gt-seg-kpi-val.is-amber { color: #b45309; }
.gt-seg-kpi-val.is-emerald { color: #059669; }
.gt-seg-kpi-val.is-red { color: #dc2626; }

.gt-seg-toolbar {
  display: flex;
  align-items: center;
  justify-content: space-between;
  flex-wrap: wrap;
  gap: 12px;
  margin-bottom: 14px;
}
.gt-seg-pills {
  display: flex;
  gap: 8px;
}
.gt-seg-pill {
  padding: 8px 16px;
  border-radius: 999px;
  border: 1px solid #e2e8f0;
  background: #ffffff;
  color: #475569;
  font-size: 13px;
  font-weight: 700;
  cursor: pointer;
}
.gt-seg-pill.active {
  background: linear-gradient(135deg, #2563eb, #3b82f6);
  color: #ffffff;
  border-color: #2563eb;
  box-shadow: 0 4px 12px rgba(37, 99, 235, 0.22);
}
.gt-seg-search {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 8px 14px;
  border-radius: 12px;
  background: #ffffff;
  border: 1px solid #cbd5e1;
  min-width: 260px;
}
.gt-seg-search i { color: #94a3b8; }
.gt-seg-search input {
  border: none;
  outline: none;
  width: 100%;
  font-size: 13.5px;
  color: #0f172a;
}

.gt-seg-card {
  background: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 18px;
  box-shadow: 0 6px 20px rgba(15, 23, 42, 0.04);
  overflow: hidden;
}
.gt-seg-empty {
  padding: 52px 16px;
  text-align: center;
  color: #64748b;
}
.gt-seg-empty i {
  font-size: 32px;
  color: #93c5fd;
  margin-bottom: 10px;
}
.gt-seg-empty h4 {
  font-size: 16px;
  font-weight: 800;
  color: #0f172a;
  margin: 0 0 4px;
}
.gt-seg-table-wrap { overflow-x: auto; }
.gt-seg-table { width: 100%; border-collapse: collapse; }
.gt-seg-table th {
  text-align: left;
  padding: 14px 18px;
  background: #f8fafc;
  color: #475569;
  font-size: 11.5px;
  font-weight: 800;
  text-transform: uppercase;
  letter-spacing: 0.5px;
  border-bottom: 1px solid #e2e8f0;
}
.gt-seg-table td {
  padding: 14px 18px;
  border-bottom: 1px solid #f1f5f9;
  font-size: 13.5px;
  color: #0f172a;
}
.gt-seg-table tbody tr:hover { background: #f8fbff; }
.gt-seg-user-cell {
  display: flex;
  align-items: center;
  gap: 10px;
}
.gt-seg-avatar {
  width: 36px;
  height: 36px;
  border-radius: 10px;
  background: #eff6ff;
  color: #1d4ed8;
  font-size: 12.5px;
  font-weight: 800;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}
.gt-seg-user { display: flex; flex-direction: column; }
.gt-seg-user small { color: #64748b; font-size: 12px; }
.gt-seg-badge {
  display: inline-block;
  padding: 4px 10px;
  border-radius: 8px;
  font-size: 11.5px;
  font-weight: 800;
  background: #eff6ff;
  color: #1d4ed8;
}
.gt-seg-badge.is-fno { background: #eef2ff; color: #4f46e5; }
.gt-seg-badge.is-commodity { background: #fffbeb; color: #b45309; }
.gt-seg-badge.is-currency { background: #ecfdf5; color: #047857; }

.gt-seg-status {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding: 4px 10px;
  border-radius: 999px;
  font-size: 11px;
  font-weight: 800;
  text-transform: uppercase;
}
.gt-seg-dot { width: 6px; height: 6px; border-radius: 50%; background: currentColor; }
.gt-seg-status.is-pending { background: #fef3c7; color: #b45309; }
.gt-seg-status.is-approved { background: #d1fae5; color: #047857; }
.gt-seg-status.is-rejected { background: #fee2e2; color: #b91c1c; }
.gt-seg-reason { font-size: 11.5px; color: #b91c1c; margin-top: 4px; }
.gt-seg-date { color: #64748b; font-size: 12.5px; font-weight: 600; }
.gt-seg-actions { display: inline-flex; gap: 8px; }
.gt-seg-btn {
  display: inline-flex;
  align-items: center;
  gap: 5px;
  padding: 7px 13px;
  border-radius: 9px;
  border: none;
  font-size: 12px;
  font-weight: 700;
  cursor: pointer;
}
.gt-seg-btn.is-approve { background: linear-gradient(135deg, #059669, #10b981); color: #ffffff; }
.gt-seg-btn.is-reject { background: #fef2f2; color: #dc2626; border: 1px solid #fecaca; }
.gt-seg-btn.is-pdf { background: #fef2f2; color: #b91c1c; border: 1px solid #fecaca; }
.gt-seg-missing { color: #b45309; font-size: 12px; font-weight: 700; }
.gt-seg-done { color: #94a3b8; font-size: 12px; font-weight: 600; }
</style>
