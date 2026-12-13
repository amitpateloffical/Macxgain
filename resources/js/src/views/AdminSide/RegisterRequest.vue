<template>
  <div class="mg-admin-page">
    <!-- Header -->
    <div class="mg-page-head">
      <div>
        <div class="mg-eyebrow">ADMIN • USER ONBOARDING</div>
        <h1 class="mg-title">Registration Requests</h1>
        <p class="mg-subtitle">Review, verify, and approve new trader accounts</p>
      </div>
      <div class="mg-head-actions">
        <button
          class="mg-btn-export"
          @click="exportToExcel"
          :disabled="loading || filteredRequests.length === 0"
          title="Export filtered requests to Excel (CSV)"
        >
          <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14.5 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7.5L14.5 2z"/><polyline points="14 2 14 8 20 8"/><path d="M8 13h2"/><path d="M8 17h2"/><path d="M14 13h2"/><path d="M14 17h2"/></svg>
          <span>Export Excel</span>
        </button>

        <button
          class="mg-btn-export is-pdf"
          @click="exportToPDF"
          :disabled="loading || filteredRequests.length === 0"
          title="Export filtered requests to PDF"
        >
          <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14.5 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7.5L14.5 2z"/><polyline points="14 2 14 8 20 8"/><line x1="12" x2="12" y1="18" y2="12"/><polyline points="9 15 12 18 15 15"/></svg>
          <span>Export PDF</span>
        </button>

        <button class="mg-btn-refresh" @click="fetchRegisterRequests" :disabled="loading">
          <svg :class="{ 'is-spinning': loading }" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12a9 9 0 1 1-9-9c2.52 0 4.93 1 6.74 2.74L21 8"/><path d="M21 3v5h-5"/></svg>
          <span>{{ loading ? 'Refreshing...' : 'Refresh' }}</span>
        </button>
      </div>
    </div>

    <!-- KPI Stat Cards -->
    <div class="mg-stats-grid">
      <div class="mg-stat-card">
        <div class="mg-stat-top">
          <span class="mg-stat-label">Pending Requests</span>
          <span class="mg-stat-icon is-amber">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
          </span>
        </div>
        <div class="mg-stat-val">{{ pendingRequests }}</div>
        <div class="mg-stat-hint">Awaiting admin review</div>
      </div>

      <div class="mg-stat-card">
        <div class="mg-stat-top">
          <span class="mg-stat-label">Approved Today</span>
          <span class="mg-stat-icon is-emerald">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polyline points="20 6 9 17 4 12"/></svg>
          </span>
        </div>
        <div class="mg-stat-val is-emerald-text">{{ approvedRequests }}</div>
        <div class="mg-stat-hint">Activated accounts today</div>
      </div>

      <div class="mg-stat-card">
        <div class="mg-stat-top">
          <span class="mg-stat-label">Rejected Today</span>
          <span class="mg-stat-icon is-rose">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
          </span>
        </div>
        <div class="mg-stat-val is-rose-text">{{ rejectedRequests }}</div>
        <div class="mg-stat-hint">Declined requests today</div>
      </div>
    </div>

    <!-- Toolbar: Search + Quick Status Pills + Selects -->
    <div class="mg-toolbar">
      <div class="mg-toolbar-top">
        <div class="mg-search-wrap">
          <svg class="mg-search-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
          <input
            type="text"
            v-model="searchQuery"
            placeholder="Search by name, email, or phone..."
            class="mg-search-input"
          />
        </div>

        <div class="mg-status-tabs">
          <button
            v-for="tab in statusTabs"
            :key="tab.value"
            class="mg-tab-btn"
            :class="{ 'is-active': statusFilter === tab.value }"
            @click="statusFilter = tab.value"
          >
            {{ tab.label }}
          </button>
        </div>
      </div>

      <div class="mg-toolbar-bottom">
        <div class="mg-selects">
          <select v-model="dateFilter" class="mg-select">
            <option value="all">All Time</option>
            <option value="today">Today</option>
            <option value="week">This Week</option>
            <option value="month">This Month</option>
          </select>

          <select v-model="sortBy" class="mg-select">
            <option value="latest">Latest First</option>
            <option value="oldest">Oldest First</option>
            <option value="name">Name A–Z</option>
            <option value="email">Email A–Z</option>
          </select>
        </div>

        <div class="mg-results-count">
          Showing <strong>{{ filteredRequests.length }}</strong> of <strong>{{ requests.length }}</strong> requests
        </div>
      </div>
    </div>

    <!-- Mobile Navigation Component -->
    <AdminMobileNav />

    <!-- Content Area -->
    <div class="mg-list-shell">
      <div v-if="loading" class="mg-state-box">
        <div class="mg-spinner"></div>
        <p>Loading registration requests...</p>
      </div>

      <div v-else-if="error" class="mg-state-box is-error">
        <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" x2="12" y1="8" y2="12"/><line x1="12" x2="12.01" y1="16" y2="16"/></svg>
        <p>{{ error }}</p>
        <button class="mg-btn-secondary" @click="fetchRegisterRequests">Try Again</button>
      </div>

      <div v-else-if="filteredRequests.length === 0" class="mg-state-box">
        <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><polyline points="22 12 16 12 14 15 10 15 8 12 2 12"/><path d="M5.45 5.11 2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.45-6.89A2 2 0 0 0 16.76 4H7.24a2 2 0 0 0-1.79 1.11z"/></svg>
        <p>No registration requests match your filters</p>
      </div>

      <div v-else class="mg-cards-list">
        <div
          v-for="request in paginatedRequests"
          :key="request.id"
          class="mg-req-card"
        >
          <div class="mg-req-main">
            <div class="mg-user-block">
              <div class="mg-avatar">
                <img
                  v-if="request.profile_image"
                  :src="getProfileImageUrl(request.profile_image)"
                  :alt="request.name"
                  @error="handleProfileImageError($event, request.name)"
                />
                <span v-else>{{ getInitials(request.name) }}</span>
              </div>
              <div class="mg-user-meta">
                <div class="mg-user-name-row">
                  <h4>{{ request.name }}</h4>
                  <span class="mg-badge" :class="getStatusClass(request.status)">
                    <span class="mg-badge-dot"></span>
                    {{ getStatusText(request.status) }}
                  </span>
                </div>
                <div class="mg-user-contacts">
                  <span>{{ request.email }}</span>
                  <span class="mg-sep">•</span>
                  <span class="mg-mono">{{ request.phone }}</span>
                </div>
              </div>
            </div>

            <div class="mg-req-time">
              <span class="mg-date">{{ formatDate(request.created_at) }}</span>
              <span class="mg-ago">{{ getTimeAgo(request.created_at) }}</span>
            </div>
          </div>

          <div class="mg-req-footer">
            <div v-if="request.status === 'pending'" class="mg-actions">
              <button
                class="mg-btn-approve"
                @click="approveRequest(request)"
                :disabled="processingRequest === request.id"
              >
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
                <span>{{ processingRequest === request.id ? 'Processing...' : 'Approve Account' }}</span>
              </button>
              <button
                class="mg-btn-reject"
                @click="rejectRequest(request)"
                :disabled="processingRequest === request.id"
              >
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                <span>{{ processingRequest === request.id ? 'Processing...' : 'Reject' }}</span>
              </button>
            </div>

            <div v-else class="mg-processed">
              <span v-if="request.status === 'approved'" class="is-approved-text">
                ✓ Approved by {{ request.approved_by || 'Admin' }} on {{ formatDate(request.updated_at) }}
              </span>
              <span v-else-if="request.status === 'rejected'" class="is-rejected-text">
                ✕ Rejected by {{ request.rejected_by || 'Admin' }} on {{ formatDate(request.updated_at) }}
              </span>
            </div>
          </div>
        </div>
      </div>

      <!-- Pagination -->
      <div v-if="totalPages > 1" class="mg-pagination">
        <button class="mg-page-btn" :disabled="currentPage === 1" @click="currentPage = 1">«</button>
        <button class="mg-page-btn" :disabled="currentPage === 1" @click="currentPage--">‹</button>
        <span class="mg-page-info">Page <strong>{{ currentPage }}</strong> of <strong>{{ totalPages }}</strong></span>
        <button class="mg-page-btn" :disabled="currentPage === totalPages" @click="currentPage++">›</button>
        <button class="mg-page-btn" :disabled="currentPage === totalPages" @click="currentPage = totalPages">»</button>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted, watch } from 'vue'
import { toast } from 'vue3-toastify'
import AdminMobileNav from '../../components/AdminMobileNav.vue';
import { useBranding, loadBranding } from '../../branding'

const { siteName } = useBranding()
loadBranding()

// Reactive Data
const loading = ref(false)
const error = ref(null)
const requests = ref([])
const searchQuery = ref('')
const statusFilter = ref('all')
const dateFilter = ref('all')
const sortBy = ref('latest')
const currentPage = ref(1)
const requestsPerPage = ref(10)
const processingRequest = ref(null)

const statusTabs = [
  { label: 'All', value: 'all' },
  { label: 'Pending', value: 'pending' },
  { label: 'Approved', value: 'approved' },
  { label: 'Rejected', value: 'rejected' },
]

// API Base URL
const API_BASE = `${window.location.origin}/api`

// Computed Properties
const filteredRequests = computed(() => {
  let filtered = [...requests.value]

  if (searchQuery.value) {
    const query = searchQuery.value.toLowerCase()
    filtered = filtered.filter(request =>
      (request.name || '').toLowerCase().includes(query) ||
      (request.email || '').toLowerCase().includes(query) ||
      (request.phone || '').includes(query)
    )
  }

  if (statusFilter.value !== 'all') {
    filtered = filtered.filter(request => request.status === statusFilter.value)
  }

  if (dateFilter.value !== 'all') {
    const now = new Date()
    const today = new Date(now.getFullYear(), now.getMonth(), now.getDate())

    filtered = filtered.filter(request => {
      const requestDate = new Date(request.created_at)
      switch (dateFilter.value) {
        case 'today':
          return requestDate >= today
        case 'week': {
          const weekAgo = new Date(today.getTime() - 7 * 24 * 60 * 60 * 1000)
          return requestDate >= weekAgo
        }
        case 'month': {
          const monthAgo = new Date(today.getFullYear(), today.getMonth() - 1, today.getDate())
          return requestDate >= monthAgo
        }
        default:
          return true
      }
    })
  }

  filtered.sort((a, b) => {
    switch (sortBy.value) {
      case 'latest':
        return new Date(b.created_at) - new Date(a.created_at)
      case 'oldest':
        return new Date(a.created_at) - new Date(b.created_at)
      case 'name':
        return (a.name || '').localeCompare(b.name || '')
      case 'email':
        return (a.email || '').localeCompare(b.email || '')
      default:
        return new Date(b.created_at) - new Date(a.created_at)
    }
  })

  return filtered
})

const paginatedRequests = computed(() => {
  const start = (currentPage.value - 1) * requestsPerPage.value
  return filteredRequests.value.slice(start, start + requestsPerPage.value)
})

const totalPages = computed(() => {
  return Math.ceil(filteredRequests.value.length / requestsPerPage.value)
})

const pendingRequests = computed(() => {
  return requests.value.filter(r => r.status === 'pending').length
})

const approvedRequests = computed(() => {
  const today = new Date()
  const todayStart = new Date(today.getFullYear(), today.getMonth(), today.getDate())
  return requests.value.filter(r =>
    r.status === 'approved' && new Date(r.updated_at) >= todayStart
  ).length
})

const rejectedRequests = computed(() => {
  const today = new Date()
  const todayStart = new Date(today.getFullYear(), today.getMonth(), today.getDate())
  return requests.value.filter(r =>
    r.status === 'rejected' && new Date(r.updated_at) >= todayStart
  ).length
})

watch([searchQuery, statusFilter, dateFilter, sortBy], () => {
  currentPage.value = 1
})

// Helpers
const getInitials = (name = '') => {
  return name.split(' ').filter(Boolean).map(n => n[0]).join('').toUpperCase().substring(0, 2) || 'U'
}

const getProfileImageUrl = (profileImagePath) => {
  if (!profileImagePath) return ''
  if (profileImagePath.startsWith('http')) return profileImagePath
  return `${window.location.origin}/storage/${profileImagePath}`
}

const handleProfileImageError = (event, userName) => {
  event.target.style.display = 'none'
  const span = document.createElement('span')
  span.textContent = getInitials(userName)
  event.target.parentNode.appendChild(span)
}

// API Methods
const fetchRegisterRequests = async () => {
  try {
    loading.value = true
    error.value = null

    const token = localStorage.getItem('access_token')
    if (!token) throw new Error('No access token found. Please login again.')

    const response = await fetch(`${API_BASE}/register-requests`, {
      headers: {
        'Authorization': `Bearer ${token}`,
        'Accept': 'application/json',
        'X-Requested-With': 'XMLHttpRequest'
      }
    })

    if (response.status === 401) throw new Error('Authentication failed. Please login again.')
    if (!response.ok) {
      const errorData = await response.json()
      throw new Error(errorData.message || 'Failed to fetch requests')
    }

    const data = await response.json()
    if (data.success) {
      requests.value = data.data
    } else {
      throw new Error(data.message || 'Failed to fetch requests')
    }
  } catch (err) {
    console.error('Error fetching requests:', err)
    error.value = err.message
  } finally {
    loading.value = false
  }
}

const approveRequest = async (request) => {
  try {
    processingRequest.value = request.id
    const token = localStorage.getItem('access_token')
    if (!token) throw new Error('No access token found. Please login again.')

    const response = await fetch(`${API_BASE}/register-requests/${request.id}/approve`, {
      method: 'PATCH',
      headers: {
        'Authorization': `Bearer ${token}`,
        'Accept': 'application/json',
        'X-Requested-With': 'XMLHttpRequest'
      }
    })

    if (response.status === 401) throw new Error('Authentication failed. Please login again.')
    if (!response.ok) {
      const errorData = await response.json()
      throw new Error(errorData.message || 'Failed to approve request')
    }

    const data = await response.json()
    if (data.success) {
      const requestIndex = requests.value.findIndex(r => r.id === request.id)
      if (requestIndex !== -1) {
        requests.value[requestIndex].status = 'approved'
        requests.value[requestIndex].updated_at = new Date().toISOString()
      }
      toast.success('User registration approved successfully!')
    } else {
      throw new Error(data.message || 'Failed to approve request')
    }
  } catch (err) {
    console.error('Error approving request:', err)
    toast.error(`Error approving request: ${err.message}`)
  } finally {
    processingRequest.value = null
  }
}

const rejectRequest = async (request) => {
  try {
    processingRequest.value = request.id
    const token = localStorage.getItem('access_token')
    if (!token) throw new Error('No access token found. Please login again.')

    const response = await fetch(`${API_BASE}/register-requests/${request.id}/reject`, {
      method: 'PATCH',
      headers: {
        'Authorization': `Bearer ${token}`,
        'Accept': 'application/json',
        'X-Requested-With': 'XMLHttpRequest'
      }
    })

    if (response.status === 401) throw new Error('Authentication failed. Please login again.')
    if (!response.ok) {
      const errorData = await response.json()
      throw new Error(errorData.message || 'Failed to reject request')
    }

    const data = await response.json()
    if (data.success) {
      const requestIndex = requests.value.findIndex(r => r.id === request.id)
      if (requestIndex !== -1) {
        requests.value[requestIndex].status = 'rejected'
        requests.value[requestIndex].updated_at = new Date().toISOString()
      }
      toast.success('User registration rejected.')
    } else {
      throw new Error(data.message || 'Failed to reject request')
    }
  } catch (err) {
    console.error('Error rejecting request:', err)
    toast.error(`Error rejecting request: ${err.message}`)
  } finally {
    processingRequest.value = null
  }
}

const getStatusClass = (status) => {
  return {
    pending: 'is-pending',
    approved: 'is-approved',
    rejected: 'is-rejected'
  }[status] || 'is-pending'
}

const getStatusText = (status) => {
  return {
    pending: 'Pending',
    approved: 'Approved',
    rejected: 'Rejected'
  }[status] || 'Pending'
}

const formatDate = (dateString) => {
  return new Date(dateString).toLocaleDateString('en-IN', {
    year: 'numeric',
    month: 'short',
    day: 'numeric'
  })
}

const getTimeAgo = (dateString) => {
  const now = new Date()
  const requestDate = new Date(dateString)
  const diffInMinutes = Math.floor((now - requestDate) / (1000 * 60))

  if (diffInMinutes < 1) return 'Just now'
  if (diffInMinutes < 60) return `${diffInMinutes}m ago`
  if (diffInMinutes < 1440) return `${Math.floor(diffInMinutes / 60)}h ago`
  return `${Math.floor(diffInMinutes / 1440)}d ago`
}

// Export to Excel (CSV with UTF-8 BOM)
const exportToExcel = () => {
  const rows = filteredRequests.value
  if (!rows.length) {
    toast.error('No registration requests to export.')
    return
  }

  const headers = ['ID', 'Name', 'Email', 'Phone', 'Status', 'Requested Date', 'Updated Date']
  const escapeCsv = (val) => `"${String(val ?? '').replace(/"/g, '""')}"`

  const csvLines = [
    headers.join(','),
    ...rows.map((r) =>
      [
        r.id,
        r.name,
        r.email,
        r.phone,
        getStatusText(r.status),
        formatDate(r.created_at),
        r.updated_at ? formatDate(r.updated_at) : '-'
      ].map(escapeCsv).join(',')
    )
  ]

  const blob = new Blob(['\uFEFF' + csvLines.join('\n')], { type: 'text/csv;charset=utf-8;' })
  const url = URL.createObjectURL(blob)
  const link = document.createElement('a')
  const dateStamp = new Date().toISOString().slice(0, 10)
  link.href = url
  link.setAttribute('download', `goodtrade-register-requests-${dateStamp}.csv`)
  document.body.appendChild(link)
  link.click()
  document.body.removeChild(link)
  URL.revokeObjectURL(url)
  toast.success(`Exported ${rows.length} requests to Excel (CSV).`)
}

// Export to PDF (Print-ready PDF report)
const exportToPDF = () => {
  const rows = filteredRequests.value
  if (!rows.length) {
    toast.error('No registration requests to export.')
    return
  }

  const escapeHtml = (str) =>
    String(str ?? '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')

  const tableRows = rows
    .map(
      (r, idx) => `
      <tr>
        <td>${idx + 1}</td>
        <td><strong>${escapeHtml(r.name)}</strong></td>
        <td>${escapeHtml(r.email)}</td>
        <td>${escapeHtml(r.phone)}</td>
        <td><span class="badge ${escapeHtml(r.status)}">${escapeHtml(getStatusText(r.status))}</span></td>
        <td>${escapeHtml(formatDate(r.created_at))}</td>
      </tr>`
    )
    .join('')

  const printWin = window.open('', '_blank', 'width=1000,height=720')
  if (!printWin) {
    toast.error('Please allow pop-ups to export PDF.')
    return
  }

  printWin.document.write(`<!DOCTYPE html>
  <html>
    <head>
      <title>${siteName.value} - Registration Requests Report</title>
      <style>
        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif; color: #0f172a; padding: 32px; }
        .head { display: flex; justify-content: space-between; align-items: flex-end; border-bottom: 2px solid #0f172a; padding-bottom: 14px; margin-bottom: 20px; }
        .brand { font-size: 22px; font-weight: 800; }
        .brand span { color: #059669; }
        .meta { font-size: 12px; color: #475569; text-align: right; }
        .summary { display: flex; gap: 18px; margin-bottom: 18px; font-size: 13px; color: #334155; }
        table { width: 100%; border-collapse: collapse; font-size: 13px; }
        th { background: #0f172a; color: #ffffff; text-align: left; padding: 10px 12px; font-size: 11.5px; text-transform: uppercase; letter-spacing: 0.05em; }
        td { padding: 10px 12px; border-bottom: 1px solid #e2e8f0; }
        tr:nth-child(even) td { background: #f8fafc; }
        .badge { padding: 3px 8px; border-radius: 999px; font-size: 11px; font-weight: 700; text-transform: uppercase; }
        .badge.pending { background: #fef3c7; color: #b45309; }
        .badge.approved { background: #d1fae5; color: #047857; }
        .badge.rejected { background: #ffe4e6; color: #be123c; }
        @media print { body { padding: 12px; } }
      </style>
    </head>
    <body>
      <div class="head">
        <div>
          <div class="brand">${siteName.value} — Registration Requests</div>
        </div>
        <div class="meta">
          Generated: ${new Date().toLocaleString('en-IN')}<br/>
          Total Exported: ${rows.length}
        </div>
      </div>
      <div class="summary">
        <div><strong>Pending:</strong> ${pendingRequests.value}</div>
        <div><strong>Approved Today:</strong> ${approvedRequests.value}</div>
        <div><strong>Rejected Today:</strong> ${rejectedRequests.value}</div>
      </div>
      <table>
        <thead>
          <tr>
            <th>#</th>
            <th>Name</th>
            <th>Email</th>
            <th>Phone</th>
            <th>Status</th>
            <th>Requested Date</th>
          </tr>
        </thead>
        <tbody>${tableRows}</tbody>
      </table>
      <script>window.onload = function() { window.print(); };<\/script>
    </body>
  </html>`)
  printWin.document.close()
}

onMounted(() => {
  fetchRegisterRequests()
})
</script>

<style scoped>
.mg-admin-page {
  --bg-base: #06080d;
  --bg-surface: #0c1018;
  --border-subtle: rgba(255, 255, 255, 0.08);
  --border-strong: rgba(255, 255, 255, 0.16);
  --text-primary: #f8fafc;
  --text-secondary: #94a3b8;
  --text-muted: #64748b;
  --accent: #00e599;
  --amber: #f59e0b;
  --rose: #f43f5e;

  min-height: 100vh;
  background: var(--bg-base);
  color: var(--text-primary);
  font-family: "Plus Jakarta Sans", "Fira Sans", -apple-system, BlinkMacSystemFont, sans-serif;
  padding: 28px 32px 64px;
  -webkit-font-smoothing: antialiased;
}

.mg-admin-page *,
.mg-admin-page *::before,
.mg-admin-page *::after {
  box-sizing: border-box;
}

.mg-mono {
  font-family: "JetBrains Mono", ui-monospace, monospace;
  font-variant-numeric: tabular-nums;
}

/* Page Header */
.mg-page-head {
  display: flex;
  justify-content: space-between;
  align-items: flex-end;
  flex-wrap: wrap;
  gap: 16px;
  margin-bottom: 28px;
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

.mg-head-actions {
  display: flex;
  align-items: center;
  gap: 10px;
  flex-wrap: wrap;
}

.mg-btn-export {
  display: inline-flex;
  align-items: center;
  gap: 7px;
  padding: 10px 15px;
  border-radius: 10px;
  background: rgba(0, 229, 153, 0.1);
  border: 1px solid rgba(0, 229, 153, 0.3);
  color: var(--accent);
  font-size: 13.5px;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.2s ease;
}

.mg-btn-export:hover:not(:disabled) {
  background: var(--accent);
  color: #03150e;
}

.mg-btn-export.is-pdf {
  background: rgba(244, 63, 94, 0.1);
  border-color: rgba(244, 63, 94, 0.3);
  color: #fb7185;
}

.mg-btn-export.is-pdf:hover:not(:disabled) {
  background: #f43f5e;
  border-color: #f43f5e;
  color: #ffffff;
}

.mg-btn-export:disabled {
  opacity: 0.45;
  cursor: not-allowed;
}

.mg-btn-refresh {
  display: inline-flex;
  align-items: center;
  gap: 8px;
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

.mg-btn-refresh:hover:not(:disabled) {
  border-color: var(--accent);
  color: var(--accent);
  background: rgba(63, 91, 217, 0.06);
}

.mg-btn-refresh:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}

.is-spinning {
  animation: mgSpin 0.8s linear infinite;
}

/* KPI Stats */
.mg-stats-grid {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 16px;
  margin-bottom: 24px;
}

.mg-stat-card {
  background: var(--bg-surface);
  border: 1px solid var(--border-subtle);
  border-radius: 14px;
  padding: 20px 22px;
}

.mg-stat-top {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 12px;
}

.mg-stat-label {
  font-size: 13px;
  font-weight: 600;
  color: var(--text-secondary);
}

.mg-stat-icon {
  width: 34px;
  height: 34px;
  border-radius: 9px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
}

.mg-stat-icon.is-amber {
  background: rgba(245, 158, 11, 0.14);
  color: #fbbf24;
}

.mg-stat-icon.is-emerald {
  background: rgba(0, 229, 153, 0.14);
  color: var(--accent);
}

.mg-stat-icon.is-rose {
  background: rgba(244, 63, 94, 0.14);
  color: #fb7185;
}

.mg-stat-val {
  font-family: "JetBrains Mono", monospace;
  font-size: 30px;
  font-weight: 700;
  color: #1d2438;
  line-height: 1.1;
  margin-bottom: 4px;
}

.is-emerald-text { color: var(--accent); }
.is-rose-text { color: #fb7185; }

.mg-stat-hint {
  font-size: 12px;
  color: var(--text-muted);
}

/* Toolbar */
.mg-toolbar {
  background: var(--bg-surface);
  border: 1px solid var(--border-subtle);
  border-radius: 14px;
  padding: 16px 18px;
  margin-bottom: 22px;
  display: flex;
  flex-direction: column;
  gap: 14px;
}

.mg-toolbar-top {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 14px;
  flex-wrap: wrap;
}

.mg-search-wrap {
  position: relative;
  flex: 1;
  min-width: 240px;
}

.mg-search-icon {
  position: absolute;
  left: 13px;
  top: 50%;
  transform: translateY(-50%);
  color: var(--text-muted);
  pointer-events: none;
}

.mg-search-input {
  width: 100%;
  padding: 10px 14px 10px 38px;
  background: #ffffff;
  border: 1px solid var(--border-strong);
  border-radius: 10px;
  color: #1d2438;
  font-size: 14px;
  outline: none;
  transition: border-color 0.2s ease;
}

.mg-search-input:focus {
  border-color: var(--accent);
}

.mg-status-tabs {
  display: flex;
  gap: 4px;
  background: #080b12;
  border: 1px solid var(--border-subtle);
  padding: 4px;
  border-radius: 10px;
}

.mg-tab-btn {
  border: none;
  background: transparent;
  color: var(--text-secondary);
  font-size: 13px;
  font-weight: 600;
  padding: 7px 14px;
  border-radius: 7px;
  cursor: pointer;
  transition: all 0.2s ease;
}

.mg-tab-btn.is-active {
  background: var(--accent);
  color: #03150e;
}

.mg-toolbar-bottom {
  display: flex;
  justify-content: space-between;
  align-items: center;
  flex-wrap: wrap;
  gap: 12px;
  padding-top: 12px;
  border-top: 1px solid rgba(255, 255, 255, 0.05);
}

.mg-selects {
  display: flex;
  gap: 10px;
  flex-wrap: wrap;
}

.mg-select {
  background: #080b12;
  border: 1px solid var(--border-strong);
  color: #e2e8f0;
  font-size: 13px;
  font-weight: 500;
  padding: 8px 12px;
  border-radius: 8px;
  outline: none;
  cursor: pointer;
}

.mg-select:focus {
  border-color: var(--accent);
}

.mg-results-count {
  font-size: 13px;
  color: var(--text-muted);
}

.mg-results-count strong {
  color: #1d2438;
}

/* States */
.mg-state-box {
  background: var(--bg-surface);
  border: 1px solid var(--border-subtle);
  border-radius: 16px;
  padding: 56px 24px;
  text-align: center;
  color: var(--text-secondary);
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 12px;
}

.mg-state-box.is-error {
  border-color: rgba(244, 63, 94, 0.3);
  color: #fda4af;
}

.mg-spinner {
  width: 28px;
  height: 28px;
  border: 2.5px solid rgba(255, 255, 255, 0.12);
  border-top-color: var(--accent);
  border-radius: 50%;
  animation: mgSpin 0.8s linear infinite;
}

.mg-btn-secondary {
  padding: 9px 18px;
  border-radius: 9px;
  background: #ffffff;
  border: 1px solid var(--border-strong);
  color: #1d2438;
  font-size: 13.5px;
  font-weight: 600;
  cursor: pointer;
}

/* Request Cards */
.mg-cards-list {
  display: grid;
  grid-template-columns: repeat(2, 1fr);
  gap: 14px;
}

.mg-req-card {
  background: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 16px;
  padding: 18px 20px;
  box-shadow: 0 4px 14px rgba(15, 23, 42, 0.04);
  transition: border-color 0.18s ease, box-shadow 0.18s ease, transform 0.18s ease;
}

.mg-req-card:hover {
  border-color: #cbd5e1;
  transform: translateY(-2px);
  box-shadow: 0 10px 24px rgba(15, 23, 42, 0.08);
}

.mg-req-main {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  gap: 14px;
  flex-wrap: wrap;
}

.mg-user-block {
  display: flex;
  align-items: center;
  gap: 13px;
  min-width: 0;
}

.mg-avatar {
  width: 44px;
  height: 44px;
  border-radius: 12px;
  background: #eff6ff;
  border: 1.5px solid #bfdbfe;
  color: #1d4ed8;
  font-weight: 800;
  font-size: 14px;
  display: flex;
  align-items: center;
  justify-content: center;
  overflow: hidden;
  flex-shrink: 0;
}

.mg-avatar img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.mg-user-name-row {
  display: flex;
  align-items: center;
  gap: 10px;
  flex-wrap: wrap;
  margin-bottom: 4px;
}

.mg-user-name-row h4 {
  font-size: 16px;
  font-weight: 700;
  color: #1d2438;
  margin: 0;
}

.mg-badge {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  font-size: 11.5px;
  font-weight: 600;
  padding: 3px 10px;
  border-radius: 999px;
}

.mg-badge-dot {
  width: 6px;
  height: 6px;
  border-radius: 50%;
  background: currentColor;
}

.mg-badge.is-pending {
  background: #fef3c7;
  color: #b45309;
  border: 1px solid #fde68a;
}

.mg-badge.is-approved {
  background: #dcfce7;
  color: #059669;
  border: 1px solid #a7f3d0;
}

.mg-badge.is-rejected {
  background: #fee2e2;
  color: #dc2626;
  border: 1px solid #fecaca;
}

.mg-user-contacts {
  display: flex;
  align-items: center;
  gap: 8px;
  flex-wrap: wrap;
  font-size: 13.5px;
  color: var(--text-secondary);
}

.mg-sep {
  opacity: 0.4;
}

.mg-req-time {
  text-align: right;
  font-size: 13px;
}

.mg-date {
  display: block;
  color: #475569;
  font-weight: 600;
}

.mg-ago {
  font-size: 12px;
  color: var(--text-muted);
}

.mg-req-footer {
  margin-top: 14px;
  padding-top: 12px;
  border-top: 1px solid #f1f5f9;
  display: flex;
  justify-content: flex-end;
  align-items: center;
}

.mg-req-footer .is-emerald-text {
  color: #059669 !important;
  font-weight: 600;
  font-size: 12.5px;
}

.mg-req-footer .is-rose-text {
  color: #dc2626 !important;
  font-weight: 600;
  font-size: 12.5px;
}

@media (max-width: 960px) {
  .mg-cards-list {
    grid-template-columns: 1fr;
  }
}

.mg-actions {
  display: flex;
  gap: 10px;
  flex-wrap: wrap;
}

.mg-btn-approve,
.mg-btn-reject {
  display: inline-flex;
  align-items: center;
  gap: 7px;
  padding: 9px 16px;
  border-radius: 9px;
  font-size: 13.5px;
  font-weight: 700;
  cursor: pointer;
  border: 1px solid transparent;
  transition: all 0.2s ease;
}

.mg-btn-approve {
  background: var(--accent);
  color: #03150e;
}

.mg-btn-approve:hover:not(:disabled) {
  background: #1ff0a8;
  transform: translateY(-1px);
}

.mg-btn-reject {
  background: rgba(244, 63, 94, 0.12);
  color: #fb7185;
  border-color: rgba(244, 63, 94, 0.32);
}

.mg-btn-reject:hover:not(:disabled) {
  background: rgba(244, 63, 94, 0.22);
}

.mg-btn-approve:disabled,
.mg-btn-reject:disabled {
  opacity: 0.55;
  cursor: not-allowed;
}

.mg-processed {
  font-size: 13px;
  font-weight: 500;
}

.is-approved-text { color: var(--accent); }
.is-rejected-text { color: #fb7185; }

/* Pagination */
.mg-pagination {
  margin-top: 24px;
  display: flex;
  justify-content: center;
  align-items: center;
  gap: 8px;
}

.mg-page-btn {
  width: 36px;
  height: 36px;
  border-radius: 9px;
  background: var(--bg-surface);
  border: 1px solid var(--border-strong);
  color: #1d2438;
  font-size: 15px;
  cursor: pointer;
  transition: all 0.2s ease;
}

.mg-page-btn:hover:not(:disabled) {
  border-color: var(--accent);
  color: var(--accent);
}

.mg-page-btn:disabled {
  opacity: 0.4;
  cursor: not-allowed;
}

.mg-page-info {
  font-size: 13.5px;
  color: var(--text-secondary);
  padding: 0 10px;
}

.mg-page-info strong {
  color: #1d2438;
}

@keyframes mgSpin {
  to { transform: rotate(360deg); }
}

@media (max-width: 768px) {
  .mg-admin-page {
    padding: 18px 16px 84px;
  }

  .mg-stats-grid {
    grid-template-columns: 1fr;
  }

  .mg-req-time {
    text-align: left;
  }

  .mg-req-footer {
    justify-content: flex-start;
  }
}
</style>
