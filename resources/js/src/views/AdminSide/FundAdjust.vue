<template>
  <div class="mg-fa-page">
    <!-- Page Header -->
    <div class="mg-fa-head">
      <div>
        <div class="mg-eyebrow">ADMIN • WALLET CONTROL</div>
        <h1 class="mg-title">Fund Adjust</h1>
        <p class="mg-subtitle">Set or correct trader wallet balances with a full audit trail</p>
      </div>
      <button class="mg-btn-primary" type="button" @click="openRecentAdjustmentsModal">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 3v18h18"/><path d="m19 9-5 5-4-4-3 3"/></svg>
        <span>Recent Adjustments</span>
      </button>
    </div>

    <!-- KPI Cards -->
    <div class="mg-kpi-grid">
      <div class="mg-kpi-card">
        <div class="mg-kpi-top">
          <span class="mg-kpi-label">Trader Accounts</span>
          <span class="mg-kpi-icon is-cyan">
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
          </span>
        </div>
        <div class="mg-kpi-val">{{ users.length }}</div>
        <div class="mg-kpi-hint">Eligible for adjustment</div>
      </div>

      <div class="mg-kpi-card is-accent">
        <div class="mg-kpi-top">
          <span class="mg-kpi-label">Total Wallet Balance</span>
          <span class="mg-kpi-icon is-emerald">
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect width="20" height="14" x="2" y="5" rx="2"/><line x1="2" x2="22" y1="10" y2="10"/></svg>
          </span>
        </div>
        <div class="mg-kpi-val is-emerald">₹{{ formatMoney(totalBalance) }}</div>
        <div class="mg-kpi-hint">Across all trader wallets</div>
      </div>

      <div class="mg-kpi-card">
        <div class="mg-kpi-top">
          <span class="mg-kpi-label">Recent Adjustments</span>
          <span class="mg-kpi-icon is-amber">
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
          </span>
        </div>
        <div class="mg-kpi-val is-amber-txt">{{ recentAdjustments.length }}</div>
        <div class="mg-kpi-hint">Logged admin changes</div>
      </div>
    </div>

    <!-- Search Toolbar -->
    <div class="mg-toolbar">
      <div class="mg-search-wrap">
        <svg class="mg-search-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
        <input
          v-model="searchQuery"
          type="text"
          class="mg-search-input"
          placeholder="Search by name, email, phone, or ID (e.g. #12)..."
        />
        <button v-if="searchQuery" type="button" class="mg-clear-btn" @click="searchQuery = ''" aria-label="Clear search">&times;</button>
      </div>
      <div class="mg-results-count">
        Showing <strong>{{ filteredUsers.length }}</strong> of <strong>{{ users.length }}</strong> users
      </div>
    </div>

    <!-- User Grid -->
    <div v-if="loading" class="mg-state-box">
      <div class="mg-spinner"></div>
      <p>Loading trader accounts...</p>
    </div>

    <div v-else-if="error" class="mg-state-box is-error">
      <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" x2="12" y1="8" y2="12"/><line x1="12" x2="12.01" y1="16" y2="16"/></svg>
      <p>{{ error }}</p>
      <button type="button" class="mg-btn-ghost" @click="fetchUsers">Try again</button>
    </div>

    <div v-else-if="filteredUsers.length === 0" class="mg-state-box">
      <svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
      <p v-if="searchQuery">No users match "<strong>{{ searchQuery }}</strong>"</p>
      <p v-else>No trader accounts found</p>
    </div>

    <div v-else class="mg-users-grid">
      <button
        v-for="user in filteredUsers"
        :key="user.id"
        type="button"
        class="mg-user-card"
        :class="{ 'is-selected': selectedUser && selectedUser.id === user.id }"
        @click="selectUser(user)"
      >
        <div class="mg-user-top">
          <div class="mg-avatar">
            <img
              v-if="hasPhoto(user)"
              class="mg-avatar-img"
              :src="getProfileImageUrl(user.profile_photo)"
              :alt="user.name"
              @error="hideImage"
            />
            <span class="mg-avatar-init">{{ initial(user.name) }}</span>
          </div>
          <span class="mg-id-chip">#{{ user.id }}</span>
        </div>

        <div class="mg-user-info">
          <h4 class="mg-user-name">{{ user.name || 'Unnamed user' }}</h4>
          <p class="mg-user-email">{{ user.email }}</p>
        </div>

        <div class="mg-user-foot">
          <div>
            <span class="mg-bal-label">Wallet Balance</span>
            <span class="mg-bal-value">₹{{ formatMoney(user.total_balance) }}</span>
          </div>
          <span class="mg-adjust-cta">Adjust →</span>
        </div>
      </button>
    </div>

    <!-- Balance Update Modal -->
    <div v-if="showBalanceModal" class="mg-modal-overlay" @click.self="closeBalanceModal">
      <div class="mg-modal-card" role="dialog" aria-modal="true">
        <div class="mg-modal-head">
          <div class="mg-modal-title-wrap">
            <span class="mg-modal-badge">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3v18"/><path d="M3 12h18"/></svg>
            </span>
            <div>
              <h3>Adjust Wallet Balance</h3>
              <p>Sets the wallet to the exact amount you enter</p>
            </div>
          </div>
          <button type="button" class="mg-modal-close" @click="closeBalanceModal" aria-label="Close">&times;</button>
        </div>

        <div class="mg-modal-body">
          <!-- Target user -->
          <div class="mg-target-user">
            <div class="mg-avatar is-lg">
              <img
                v-if="selectedUser && hasPhoto(selectedUser)"
                class="mg-avatar-img"
                :src="getProfileImageUrl(selectedUser.profile_photo)"
                :alt="selectedUser?.name"
                @error="hideImage"
              />
              <span class="mg-avatar-init">{{ initial(selectedUser?.name) }}</span>
            </div>
            <div class="mg-target-meta">
              <h4>{{ selectedUser?.name }}</h4>
              <p>{{ selectedUser?.email }}</p>
              <span class="mg-id-chip">ID #{{ selectedUser?.id }}</span>
            </div>
          </div>

          <div class="mg-field-grid">
            <div class="mg-field">
              <label class="mg-label">Current Balance</label>
              <div class="mg-locked">₹{{ formatMoney(selectedUser?.total_balance) }}</div>
              <small class="mg-note">Read-only</small>
            </div>

            <div class="mg-field">
              <label class="mg-label" for="newBalance">New Balance (₹)</label>
              <input
                id="newBalance"
                ref="balanceInput"
                v-model="updatedBalance"
                type="number"
                min="0"
                step="0.01"
                placeholder="Enter new balance"
                class="mg-input"
                @input="calculateAdjustment"
              />
              <small class="mg-note">Must differ from the current balance</small>
            </div>
          </div>

          <div v-if="adjustmentAmount !== 0" class="mg-preview" :class="adjustmentAmount > 0 ? 'is-pos' : 'is-neg'">
            <div class="mg-preview-row">
              <span>Adjustment</span>
              <strong>{{ adjustmentAmount > 0 ? '+' : '−' }}₹{{ formatMoney(Math.abs(adjustmentAmount)) }}</strong>
            </div>
            <div class="mg-preview-row">
              <span>New balance</span>
              <strong>₹{{ formatMoney(updatedBalance) }}</strong>
            </div>
          </div>
        </div>

        <div class="mg-modal-foot">
          <button type="button" class="mg-btn-ghost" @click="closeBalanceModal">Cancel</button>
          <button
            type="button"
            class="mg-btn-primary"
            :disabled="!isFormValid || submitting"
            @click="submitAdjustment"
          >
            <span v-if="submitting" class="mg-spinner-sm"></span>
            <span>{{ submitting ? 'Updating...' : 'Update Balance' }}</span>
          </button>
        </div>
      </div>
    </div>

    <!-- Recent Adjustments Modal -->
    <div v-if="showRecentAdjustmentsModal" class="mg-modal-overlay" @click.self="closeRecentAdjustmentsModal">
      <div class="mg-modal-card is-wide" role="dialog" aria-modal="true">
        <div class="mg-modal-head">
          <div class="mg-modal-title-wrap">
            <span class="mg-modal-badge is-amber">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
            </span>
            <div>
              <h3>Recent Adjustments</h3>
              <p>Audit log of admin wallet changes</p>
            </div>
          </div>
          <button type="button" class="mg-modal-close" @click="closeRecentAdjustmentsModal" aria-label="Close">&times;</button>
        </div>

        <!-- Modal toolbar: search + type filter -->
        <div class="mg-modal-toolbar">
          <div class="mg-search-wrap is-compact">
            <svg class="mg-search-icon" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
            <input
              v-model="adjSearch"
              type="text"
              class="mg-search-input"
              placeholder="Search user, email, ID, or note..."
            />
          </div>
          <div class="mg-pill-group">
            <button
              v-for="opt in adjTypeOptions"
              :key="opt.value"
              type="button"
              class="mg-pill"
              :class="{ 'is-active': adjTypeFilter === opt.value }"
              @click="adjTypeFilter = opt.value"
            >
              {{ opt.label }}
            </button>
          </div>
        </div>

        <div class="mg-modal-body is-scroll">
          <div v-if="loadingRecentAdjustments" class="mg-state-box">
            <div class="mg-spinner"></div>
            <p>Loading recent adjustments...</p>
          </div>

          <div v-else-if="recentAdjustments.length === 0" class="mg-state-box">
            <svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><circle cx="12" cy="12" r="10"/><line x1="12" x2="12" y1="8" y2="12"/><line x1="12" x2="12.01" y1="16" y2="16"/></svg>
            <p>No recent adjustments found</p>
          </div>

          <div v-else-if="filteredAdjustments.length === 0" class="mg-state-box">
            <p>No adjustments match your filters</p>
          </div>

          <div v-else class="mg-adj-list">
            <div v-for="adj in filteredAdjustments" :key="adj.id" class="mg-adj-item">
              <div class="mg-adj-top">
                <div class="mg-adj-user">
                  <div class="mg-avatar is-sm">
                    <img
                      v-if="adj.user && hasPhoto(adj.user)"
                      class="mg-avatar-img"
                      :src="getProfileImageUrl(adj.user.profile_photo)"
                      :alt="adj.user?.name"
                      @error="hideImage"
                    />
                    <span class="mg-avatar-init">{{ initial(adj.user?.name) }}</span>
                  </div>
                  <div>
                    <h4 class="mg-adj-name">{{ adj.user?.name || 'Unknown user' }}</h4>
                    <span class="mg-id-chip">ID #{{ adj.user?.id ?? 'N/A' }}</span>
                  </div>
                </div>
                <span class="mg-type-badge" :class="'is-' + adj.adjustment_type">
                  {{ typeSymbol(adj.adjustment_type) }} {{ typeLabel(adj.adjustment_type) }}
                </span>
              </div>

              <div class="mg-adj-grid">
                <div>
                  <span class="mg-adj-label">Amount</span>
                  <span class="mg-adj-value">₹{{ formatMoney(adj.amount) }}</span>
                </div>
                <div>
                  <span class="mg-adj-label">New Balance</span>
                  <span class="mg-adj-value is-emerald">₹{{ formatMoney(adj.running_balance) }}</span>
                </div>
                <div class="is-wide">
                  <span class="mg-adj-label">Note</span>
                  <span class="mg-adj-note">{{ adj.description || 'Balance adjustment by admin' }}</span>
                </div>
                <div>
                  <span class="mg-adj-label">Date</span>
                  <span class="mg-adj-date">{{ formatHumanDate(adj.created_at) }}</span>
                </div>
              </div>
            </div>
          </div>
        </div>

        <div class="mg-modal-foot">
          <span class="mg-foot-count">
            Showing {{ filteredAdjustments.length }} of {{ recentAdjustments.length }}
          </span>
          <button type="button" class="mg-btn-ghost" @click="closeRecentAdjustmentsModal">Close</button>
        </div>
      </div>
    </div>

    <!-- Toast -->
    <transition name="mg-toast">
      <div v-if="showToast" class="mg-toast" :class="'is-' + toastType" role="status">
        <svg v-if="toastType === 'success'" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
        <svg v-else width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
        <span>{{ toastMessage }}</span>
      </div>
    </transition>

    <!-- Mobile Navigation (mobile only) -->
    <AdminMobileNav />
  </div>
</template>

<script setup>
import { ref, computed, onMounted, onBeforeUnmount } from 'vue'
import AdminMobileNav from '../../components/AdminMobileNav.vue'

// ---------- State ----------
const users = ref([])
const selectedUser = ref(null)
const updatedBalance = ref('')
const adjustmentAmount = ref(0)
const loading = ref(false)
const submitting = ref(false)
const error = ref(null)

const recentAdjustments = ref([])
const loadingRecentAdjustments = ref(false)

const showBalanceModal = ref(false)
const showRecentAdjustmentsModal = ref(false)
const balanceInput = ref(null)

const searchQuery = ref('')
const adjSearch = ref('')
const adjTypeFilter = ref('all')
const adjTypeOptions = [
  { value: 'all', label: 'All' },
  { value: 'add', label: 'Add' },
  { value: 'subtract', label: 'Subtract' },
  { value: 'set', label: 'Set' },
]

const toastMessage = ref('')
const toastType = ref('success')
const showToast = ref(false)
let toastTimer = null

// ---------- Helpers ----------
const API_BASE = window.location.origin

const authHeaders = () => {
  const token = localStorage.getItem('access_token')
  if (!token) throw new Error('No access token found. Please login again.')
  return {
    Authorization: `Bearer ${token}`,
    'Content-Type': 'application/json',
    Accept: 'application/json',
  }
}

const formatMoney = (value) => {
  const n = parseFloat(value)
  if (isNaN(n)) return '0.00'
  return n.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 })
}

const formatHumanDate = (value) => {
  if (!value) return '—'
  const d = new Date(value)
  if (isNaN(d.getTime())) return value
  return d.toLocaleString('en-IN', {
    day: '2-digit',
    month: 'short',
    year: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
    hour12: true,
  })
}

const initial = (name) => (name ? String(name).trim().charAt(0).toUpperCase() : '?')

const hasPhoto = (u) => !!(u && u.profile_photo && String(u.profile_photo).trim() !== '')

const getProfileImageUrl = (path) => {
  if (!path) return ''
  if (String(path).startsWith('http')) return path
  return `${API_BASE}/${path}`
}

const hideImage = (event) => {
  event.target.style.display = 'none'
}

const typeLabel = (t) => ({ add: 'Add', subtract: 'Subtract', set: 'Set' }[t] || t)
const typeSymbol = (t) => ({ add: '+', subtract: '−', set: '=' }[t] || '')

const showToastNotification = (message, type = 'success') => {
  toastMessage.value = message
  toastType.value = type
  showToast.value = true
  clearTimeout(toastTimer)
  toastTimer = setTimeout(() => {
    showToast.value = false
  }, 3000)
}

// ---------- Computed ----------
const isFormValid = computed(() => {
  return (
    updatedBalance.value !== '' &&
    parseFloat(updatedBalance.value) >= 0 &&
    parseFloat(updatedBalance.value) !== parseFloat(selectedUser.value?.total_balance || 0)
  )
})

const totalBalance = computed(() =>
  users.value.reduce((sum, u) => sum + (parseFloat(u.total_balance) || 0), 0)
)

const filteredUsers = computed(() => {
  const q = searchQuery.value.trim().toLowerCase().replace(/^#/, '')
  if (!q) return users.value
  return users.value.filter((u) =>
    [u.name, u.email, u.phone, String(u.id)].some((f) =>
      String(f ?? '').toLowerCase().includes(q)
    )
  )
})

const filteredAdjustments = computed(() => {
  let list = recentAdjustments.value
  if (adjTypeFilter.value !== 'all') {
    list = list.filter((a) => a.adjustment_type === adjTypeFilter.value)
  }
  const q = adjSearch.value.trim().toLowerCase().replace(/^#/, '')
  if (q) {
    list = list.filter((a) =>
      [a.user?.name, a.user?.email, String(a.user?.id ?? ''), a.description].some((f) =>
        String(f ?? '').toLowerCase().includes(q)
      )
    )
  }
  return list
})

// ---------- API ----------
const fetchUsers = async () => {
  loading.value = true
  error.value = null
  try {
    const response = await fetch(`${API_BASE}/api/users`, {
      method: 'GET',
      headers: authHeaders(),
    })
    if (!response.ok) throw new Error('Failed to fetch users')

    const result = await response.json()
    if (result.success && result.data) {
      // Only regular users (admins are excluded)
      users.value = result.data.filter((u) => !u.is_admin)
    } else {
      throw new Error(result.message || 'Failed to fetch users')
    }
  } catch (err) {
    console.error('Error fetching users:', err)
    error.value = err.message
  } finally {
    loading.value = false
  }
}

const fetchRecentAdjustments = async () => {
  try {
    const response = await fetch(`${API_BASE}/api/admin/fund-adjustments`, {
      method: 'GET',
      headers: authHeaders(),
    })
    if (response.ok) {
      const result = await response.json()
      if (result.success) recentAdjustments.value = result.data || []
    }
  } catch (err) {
    console.error('Error fetching recent adjustments:', err)
  }
}

const submitAdjustment = async () => {
  if (!isFormValid.value || !selectedUser.value) return

  submitting.value = true
  try {
    const response = await fetch(`${API_BASE}/api/admin/fund-adjust`, {
      method: 'POST',
      headers: authHeaders(),
      body: JSON.stringify({
        user_id: selectedUser.value.id,
        type: 'set',
        amount: parseFloat(updatedBalance.value),
        reason: 'Balance adjustment by admin',
      }),
    })
    if (!response.ok) throw new Error('Failed to update balance')

    const result = await response.json()
    if (!result.success) throw new Error(result.message || 'Failed to update balance')

    const newBalance = parseFloat(updatedBalance.value)
    showToastNotification(`Balance updated. New balance: ₹${formatMoney(newBalance)}`, 'success')

    // Sync local state
    const idx = users.value.findIndex((u) => u.id === selectedUser.value.id)
    if (idx !== -1) users.value[idx].total_balance = newBalance

    closeBalanceModal()
    fetchRecentAdjustments()
  } catch (err) {
    console.error('Error updating balance:', err)
    showToastNotification(`Error updating balance: ${err.message}`, 'error')
  } finally {
    submitting.value = false
  }
}

// ---------- UI actions ----------
const selectUser = (user) => {
  selectedUser.value = user
  updatedBalance.value = user.total_balance || '0.00'
  adjustmentAmount.value = 0
  showBalanceModal.value = true
  setTimeout(() => balanceInput.value?.focus(), 100)
}

const calculateAdjustment = () => {
  if (selectedUser.value && updatedBalance.value !== '') {
    const current = parseFloat(selectedUser.value.total_balance || 0)
    adjustmentAmount.value = parseFloat(updatedBalance.value) - current
  } else {
    adjustmentAmount.value = 0
  }
}

const closeBalanceModal = () => {
  showBalanceModal.value = false
  selectedUser.value = null
  updatedBalance.value = ''
  adjustmentAmount.value = 0
}

const openRecentAdjustmentsModal = async () => {
  showRecentAdjustmentsModal.value = true
  loadingRecentAdjustments.value = true
  try {
    await fetchRecentAdjustments()
  } finally {
    loadingRecentAdjustments.value = false
  }
}

const closeRecentAdjustmentsModal = () => {
  showRecentAdjustmentsModal.value = false
}

// Esc closes any open modal
const onKeydown = (e) => {
  if (e.key !== 'Escape') return
  if (showBalanceModal.value) closeBalanceModal()
  if (showRecentAdjustmentsModal.value) closeRecentAdjustmentsModal()
}

// ---------- Lifecycle ----------
onMounted(() => {
  fetchUsers()
  fetchRecentAdjustments()
  window.addEventListener('keydown', onKeydown)
})

onBeforeUnmount(() => {
  window.removeEventListener('keydown', onKeydown)
  clearTimeout(toastTimer)
})
</script>

<style scoped>
/* ================= Obsidian Institutional Theme ================= */
.mg-fa-page {
  --bg-base: #06080d;
  --bg-surface: #0c1018;
  --bg-deep: #080b12;
  --border-subtle: rgba(255, 255, 255, 0.08);
  --border-strong: rgba(255, 255, 255, 0.16);
  --text-primary: #f8fafc;
  --text-secondary: #94a3b8;
  --text-muted: #64748b;
  --accent: #00e599;
  --amber: #fbbf24;
  --rose: #fb7185;
  --cyan: #38bdf8;

  min-height: 100vh;
  background: var(--bg-base);
  color: var(--text-primary);
  font-family: "Plus Jakarta Sans", "Fira Sans", -apple-system, BlinkMacSystemFont, sans-serif;
  padding: 28px 32px 72px;
  box-sizing: border-box;
  -webkit-font-smoothing: antialiased;
}

.mg-fa-page *,
.mg-fa-page *::before,
.mg-fa-page *::after {
  box-sizing: border-box;
}

/* Header */
.mg-fa-head {
  display: flex;
  justify-content: space-between;
  align-items: flex-end;
  flex-wrap: wrap;
  gap: 16px;
  margin-bottom: 26px;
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
  color: #ffffff;
}

.mg-subtitle {
  font-size: 14.5px;
  color: var(--text-secondary);
  margin: 0;
}

/* Buttons */
.mg-btn-primary {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  padding: 10px 18px;
  border-radius: 10px;
  background: var(--accent);
  color: #03150e;
  border: none;
  font-size: 13.5px;
  font-weight: 700;
  font-family: inherit;
  cursor: pointer;
  transition: all 0.2s ease;
}

.mg-btn-primary:hover:not(:disabled) {
  background: #1ff0a8;
  transform: translateY(-1px);
  box-shadow: 0 6px 20px rgba(0, 229, 153, 0.3);
}

.mg-btn-primary:disabled {
  opacity: 0.45;
  cursor: not-allowed;
}

.mg-btn-ghost {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  padding: 9px 16px;
  border-radius: 9px;
  background: rgba(255, 255, 255, 0.05);
  border: 1px solid var(--border-strong);
  color: #cbd5e1;
  font-size: 13.5px;
  font-weight: 600;
  font-family: inherit;
  cursor: pointer;
  transition: all 0.2s ease;
}

.mg-btn-ghost:hover {
  background: rgba(255, 255, 255, 0.1);
  color: #ffffff;
}

/* KPI cards */
.mg-kpi-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
  gap: 16px;
  margin-bottom: 22px;
}

.mg-kpi-card {
  background: var(--bg-surface);
  border: 1px solid var(--border-subtle);
  border-radius: 14px;
  padding: 20px 22px;
}

.mg-kpi-card.is-accent {
  border-color: rgba(0, 229, 153, 0.32);
  background: linear-gradient(180deg, rgba(0, 229, 153, 0.07) 0%, var(--bg-surface) 100%);
}

.mg-kpi-top {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 12px;
}

.mg-kpi-label {
  font-size: 13px;
  font-weight: 600;
  color: var(--text-secondary);
}

.mg-kpi-icon {
  width: 34px;
  height: 34px;
  border-radius: 9px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
}

.mg-kpi-icon.is-cyan { background: rgba(56, 189, 248, 0.14); color: var(--cyan); }
.mg-kpi-icon.is-emerald { background: rgba(0, 229, 153, 0.14); color: var(--accent); }
.mg-kpi-icon.is-amber { background: rgba(245, 158, 11, 0.14); color: #fbbf24; }

.mg-kpi-val {
  font-family: "JetBrains Mono", monospace;
  font-size: 28px;
  font-weight: 700;
  color: #ffffff;
  line-height: 1.15;
  margin-bottom: 4px;
}

.mg-kpi-val.is-emerald { color: var(--accent); }
.mg-kpi-val.is-amber-txt { color: var(--amber); }

.mg-kpi-hint {
  font-size: 12px;
  color: var(--text-muted);
}

/* Toolbar + search */
.mg-toolbar {
  background: var(--bg-surface);
  border: 1px solid var(--border-subtle);
  border-radius: 14px;
  padding: 14px 16px;
  margin-bottom: 22px;
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 14px;
  flex-wrap: wrap;
}

.mg-search-wrap {
  position: relative;
  flex: 1;
  min-width: 260px;
  max-width: 520px;
}

.mg-search-wrap.is-compact {
  min-width: 220px;
  max-width: none;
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
  padding: 10px 36px 10px 38px;
  background: var(--bg-deep);
  border: 1px solid var(--border-strong);
  border-radius: 10px;
  color: #ffffff;
  font-size: 14px;
  font-family: inherit;
  outline: none;
  transition: border-color 0.2s ease, box-shadow 0.2s ease;
}

.mg-search-input::placeholder {
  color: var(--text-muted);
}

.mg-search-input:focus {
  border-color: var(--accent);
  box-shadow: 0 0 0 3px rgba(0, 229, 153, 0.12);
}

.mg-clear-btn {
  position: absolute;
  right: 8px;
  top: 50%;
  transform: translateY(-50%);
  width: 26px;
  height: 26px;
  border-radius: 7px;
  border: none;
  background: rgba(255, 255, 255, 0.06);
  color: var(--text-secondary);
  font-size: 16px;
  line-height: 1;
  cursor: pointer;
}

.mg-clear-btn:hover {
  color: #ffffff;
  background: rgba(255, 255, 255, 0.12);
}

.mg-results-count {
  font-size: 13px;
  color: var(--text-muted);
}

.mg-results-count strong {
  color: #ffffff;
}

/* State boxes */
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

.mg-state-box p {
  margin: 0;
  font-size: 14px;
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

.mg-spinner-sm {
  width: 14px;
  height: 14px;
  border: 2px solid rgba(3, 21, 14, 0.3);
  border-top-color: #03150e;
  border-radius: 50%;
  animation: mgSpin 0.7s linear infinite;
}

@keyframes mgSpin {
  to { transform: rotate(360deg); }
}

/* Avatars */
.mg-avatar {
  position: relative;
  width: 44px;
  height: 44px;
  border-radius: 12px;
  background: rgba(0, 229, 153, 0.12);
  border: 1px solid rgba(0, 229, 153, 0.25);
  color: var(--accent);
  display: flex;
  align-items: center;
  justify-content: center;
  overflow: hidden;
  flex-shrink: 0;
}

.mg-avatar.is-lg { width: 52px; height: 52px; border-radius: 14px; }
.mg-avatar.is-sm { width: 38px; height: 38px; border-radius: 10px; }

.mg-avatar-img {
  position: absolute;
  inset: 0;
  width: 100%;
  height: 100%;
  object-fit: cover;
  z-index: 1;
}

.mg-avatar-init {
  font-weight: 800;
  font-size: 15px;
}

.mg-id-chip {
  display: inline-flex;
  align-items: center;
  font-family: "JetBrains Mono", monospace;
  font-size: 11px;
  font-weight: 600;
  color: var(--text-secondary);
  background: rgba(255, 255, 255, 0.05);
  border: 1px solid var(--border-subtle);
  padding: 3px 8px;
  border-radius: 6px;
  width: fit-content;
}

/* User grid */
.mg-users-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(260px, 1fr));
  gap: 16px;
}

.mg-user-card {
  appearance: none;
  text-align: left;
  font-family: inherit;
  color: inherit;
  background: var(--bg-surface);
  border: 1px solid var(--border-subtle);
  border-radius: 16px;
  padding: 20px;
  display: flex;
  flex-direction: column;
  gap: 16px;
  cursor: pointer;
  transition: border-color 0.2s ease, transform 0.2s ease, box-shadow 0.2s ease;
}

.mg-user-card:hover {
  border-color: rgba(0, 229, 153, 0.35);
  transform: translateY(-3px);
  box-shadow: 0 14px 32px rgba(0, 0, 0, 0.45);
}

.mg-user-card.is-selected {
  border-color: var(--accent);
  box-shadow: 0 0 0 1px var(--accent);
}

.mg-user-top {
  display: flex;
  justify-content: space-between;
  align-items: center;
}

.mg-user-info {
  min-width: 0;
}

.mg-user-name {
  font-size: 16px;
  font-weight: 700;
  color: #ffffff;
  margin: 0 0 4px;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.mg-user-email {
  font-size: 13px;
  color: var(--text-secondary);
  margin: 0;
  word-break: break-all;
}

.mg-user-foot {
  display: flex;
  justify-content: space-between;
  align-items: flex-end;
  gap: 10px;
  padding-top: 14px;
  border-top: 1px solid rgba(255, 255, 255, 0.06);
}

.mg-bal-label {
  display: block;
  font-size: 11.5px;
  color: var(--text-muted);
  margin-bottom: 4px;
}

.mg-bal-value {
  font-family: "JetBrains Mono", monospace;
  font-size: 18px;
  font-weight: 700;
  color: var(--accent);
}

.mg-adjust-cta {
  font-size: 12.5px;
  font-weight: 700;
  color: var(--accent);
  white-space: nowrap;
}

/* Modal base */
.mg-modal-overlay {
  position: fixed;
  inset: 0;
  z-index: 2000;
  background: rgba(2, 4, 8, 0.82);
  backdrop-filter: blur(10px);
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 20px;
}

.mg-modal-card {
  width: 100%;
  max-width: 520px;
  max-height: 90vh;
  display: flex;
  flex-direction: column;
  background: var(--bg-surface);
  border: 1px solid rgba(255, 255, 255, 0.12);
  border-radius: 18px;
  box-shadow: 0 28px 80px rgba(0, 0, 0, 0.72);
  overflow: hidden;
}

.mg-modal-card.is-wide {
  max-width: 820px;
}

.mg-modal-head {
  padding: 18px 22px;
  border-bottom: 1px solid var(--border-subtle);
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 12px;
}

.mg-modal-title-wrap {
  display: flex;
  align-items: center;
  gap: 12px;
}

.mg-modal-badge {
  width: 38px;
  height: 38px;
  border-radius: 10px;
  background: rgba(0, 229, 153, 0.12);
  border: 1px solid rgba(0, 229, 153, 0.28);
  color: var(--accent);
  display: inline-flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}

.mg-modal-badge.is-amber {
  background: rgba(245, 158, 11, 0.12);
  border-color: rgba(245, 158, 11, 0.3);
  color: var(--amber);
}

.mg-modal-head h3 {
  font-size: 16.5px;
  font-weight: 700;
  color: #ffffff;
  margin: 0 0 2px;
}

.mg-modal-head p {
  font-size: 12.5px;
  color: var(--text-secondary);
  margin: 0;
}

.mg-modal-close {
  width: 32px;
  height: 32px;
  border-radius: 8px;
  background: rgba(255, 255, 255, 0.05);
  border: 1px solid rgba(255, 255, 255, 0.1);
  color: var(--text-secondary);
  font-size: 20px;
  line-height: 1;
  cursor: pointer;
}

.mg-modal-close:hover {
  color: #ffffff;
  background: rgba(255, 255, 255, 0.12);
}

.mg-modal-body {
  padding: 22px;
  overflow-y: auto;
}

.mg-modal-body.is-scroll {
  flex: 1;
  min-height: 0;
}

.mg-modal-foot {
  padding: 15px 22px;
  border-top: 1px solid var(--border-subtle);
  display: flex;
  justify-content: flex-end;
  align-items: center;
  gap: 10px;
  background: rgba(0, 0, 0, 0.22);
}

.mg-foot-count {
  margin-right: auto;
  font-size: 12.5px;
  color: var(--text-muted);
}

/* Balance modal internals */
.mg-target-user {
  display: flex;
  align-items: center;
  gap: 14px;
  padding: 14px;
  border-radius: 12px;
  background: rgba(0, 229, 153, 0.05);
  border: 1px solid rgba(0, 229, 153, 0.15);
  margin-bottom: 20px;
}

.mg-target-meta h4 {
  font-size: 15px;
  font-weight: 700;
  color: #ffffff;
  margin: 0 0 2px;
}

.mg-target-meta p {
  font-size: 12.5px;
  color: var(--text-secondary);
  margin: 0 0 6px;
  word-break: break-all;
}

.mg-field-grid {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 14px;
  margin-bottom: 16px;
}

.mg-field {
  display: flex;
  flex-direction: column;
  gap: 6px;
}

.mg-label {
  font-size: 13px;
  font-weight: 600;
  color: #cbd5e1;
}

.mg-locked {
  padding: 11px 14px;
  border-radius: 10px;
  background: rgba(255, 255, 255, 0.03);
  border: 1px dashed var(--border-strong);
  color: var(--text-secondary);
  font-family: "JetBrains Mono", monospace;
  font-size: 15px;
  font-weight: 600;
}

.mg-note {
  font-size: 11.5px;
  color: var(--text-muted);
}

.mg-input {
  width: 100%;
  padding: 11px 14px;
  background: var(--bg-deep);
  border: 1px solid var(--border-strong);
  border-radius: 10px;
  color: #ffffff;
  font-family: "JetBrains Mono", monospace;
  font-size: 15px;
  outline: none;
  transition: border-color 0.2s ease, box-shadow 0.2s ease;
}

.mg-input:focus {
  border-color: var(--accent);
  box-shadow: 0 0 0 3px rgba(0, 229, 153, 0.14);
}

.mg-preview {
  border-radius: 12px;
  padding: 14px 16px;
  display: flex;
  flex-direction: column;
  gap: 8px;
  border: 1px solid;
}

.mg-preview.is-pos {
  background: rgba(0, 229, 153, 0.08);
  border-color: rgba(0, 229, 153, 0.3);
}

.mg-preview.is-neg {
  background: rgba(244, 63, 94, 0.08);
  border-color: rgba(244, 63, 94, 0.3);
}

.mg-preview-row {
  display: flex;
  justify-content: space-between;
  align-items: center;
  font-size: 13.5px;
  color: var(--text-secondary);
}

.mg-preview-row strong {
  font-family: "JetBrains Mono", monospace;
  font-size: 15px;
  color: #ffffff;
}

.mg-preview.is-pos .mg-preview-row:first-child strong { color: var(--accent); }
.mg-preview.is-neg .mg-preview-row:first-child strong { color: var(--rose); }

/* Recent adjustments modal internals */
.mg-modal-toolbar {
  padding: 14px 22px;
  border-bottom: 1px solid var(--border-subtle);
  display: flex;
  gap: 12px;
  align-items: center;
  flex-wrap: wrap;
}

.mg-pill-group {
  display: flex;
  gap: 4px;
  background: var(--bg-deep);
  border: 1px solid var(--border-subtle);
  padding: 4px;
  border-radius: 10px;
}

.mg-pill {
  border: none;
  background: transparent;
  color: var(--text-secondary);
  font-size: 12.5px;
  font-weight: 600;
  font-family: inherit;
  padding: 6px 12px;
  border-radius: 7px;
  cursor: pointer;
  transition: all 0.2s ease;
}

.mg-pill:hover {
  color: #ffffff;
}

.mg-pill.is-active {
  background: var(--accent);
  color: #03150e;
}

.mg-adj-list {
  display: flex;
  flex-direction: column;
  gap: 12px;
}

.mg-adj-item {
  background: var(--bg-deep);
  border: 1px solid var(--border-subtle);
  border-radius: 14px;
  padding: 16px 18px;
  transition: border-color 0.2s ease;
}

.mg-adj-item:hover {
  border-color: rgba(255, 255, 255, 0.16);
}

.mg-adj-top {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 12px;
  margin-bottom: 14px;
}

.mg-adj-user {
  display: flex;
  align-items: center;
  gap: 12px;
  min-width: 0;
}

.mg-adj-name {
  font-size: 14.5px;
  font-weight: 700;
  color: #ffffff;
  margin: 0 0 4px;
}

.mg-type-badge {
  font-family: "JetBrains Mono", monospace;
  font-size: 12px;
  font-weight: 700;
  padding: 5px 11px;
  border-radius: 999px;
  white-space: nowrap;
}

.mg-type-badge.is-add { background: rgba(0, 229, 153, 0.14); color: var(--accent); }
.mg-type-badge.is-subtract { background: rgba(244, 63, 94, 0.14); color: var(--rose); }
.mg-type-badge.is-set { background: rgba(56, 189, 248, 0.14); color: var(--cyan); }

.mg-adj-grid {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 12px 16px;
}

.mg-adj-grid > div {
  display: flex;
  flex-direction: column;
  gap: 4px;
  min-width: 0;
}

.mg-adj-grid .is-wide {
  grid-column: 1 / -1;
}

.mg-adj-label {
  font-size: 11.5px;
  color: var(--text-muted);
  font-weight: 600;
  text-transform: uppercase;
  letter-spacing: 0.05em;
}

.mg-adj-value {
  font-family: "JetBrains Mono", monospace;
  font-size: 15px;
  font-weight: 700;
  color: #ffffff;
}

.mg-adj-value.is-emerald { color: var(--accent); }

.mg-adj-note {
  font-size: 13.5px;
  color: #cbd5e1;
  word-break: break-word;
}

.mg-adj-date {
  font-family: "JetBrains Mono", monospace;
  font-size: 12.5px;
  color: var(--text-secondary);
}

/* Toast */
.mg-toast {
  position: fixed;
  top: 22px;
  right: 22px;
  z-index: 3000;
  display: flex;
  align-items: center;
  gap: 10px;
  min-width: 260px;
  max-width: 420px;
  padding: 13px 18px;
  border-radius: 12px;
  font-size: 14px;
  font-weight: 600;
  box-shadow: 0 16px 40px rgba(0, 0, 0, 0.5);
}

.mg-toast.is-success {
  background: rgba(6, 22, 16, 0.96);
  border: 1px solid rgba(0, 229, 153, 0.4);
  color: var(--accent);
}

.mg-toast.is-error {
  background: rgba(30, 8, 14, 0.96);
  border: 1px solid rgba(244, 63, 94, 0.45);
  color: #fda4af;
}

.mg-toast-enter-active,
.mg-toast-leave-active {
  transition: all 0.25s ease;
}

.mg-toast-enter-from,
.mg-toast-leave-to {
  opacity: 0;
  transform: translateX(14px);
}

/* Responsive */
@media (max-width: 768px) {
  .mg-fa-page {
    padding: 18px 16px 88px;
  }

  .mg-field-grid {
    grid-template-columns: 1fr;
  }

  .mg-users-grid {
    grid-template-columns: 1fr;
  }

  .mg-search-wrap {
    min-width: 100%;
    max-width: none;
  }

  .mg-toast {
    left: 16px;
    right: 16px;
    max-width: none;
    top: 14px;
  }

  .mg-modal-foot {
    flex-wrap: wrap;
  }

  .mg-foot-count {
    width: 100%;
    margin-right: 0;
  }
}

@media (max-width: 480px) {
  .mg-adj-grid {
    grid-template-columns: 1fr;
  }
}
</style>
