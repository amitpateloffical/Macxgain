<template>
  <div class="mg-ai-page">
    <!-- Header -->
    <div class="mg-ai-head">
      <div>
        <div class="mg-eyebrow">ADMIN • ALGORITHMIC EXECUTION</div>
        <h1 class="mg-title">AI Trading Desk</h1>
        <p class="mg-subtitle">Select a client account to inspect orders or launch an AI trading session</p>
      </div>
      <div class="mg-head-actions">
        <button type="button" class="mg-btn-refresh" @click="refreshUsers" :disabled="isLoading">
          <svg :class="{ 'is-spinning': isLoading }" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M21 12a9 9 0 1 1-9-9c2.52 0 4.93 1 6.74 2.74L21 8"/><path d="M21 3v5h-5"/></svg>
          <span>{{ isLoading ? 'Loading...' : 'Refresh' }}</span>
        </button>
      </div>
    </div>

    <!-- Mobile Navigation Component -->
    <AdminMobileNav />

    <!-- KPI Cards -->
    <div class="mg-kpi-grid">
      <div class="mg-kpi-card">
        <div class="mg-kpi-top">
          <span class="mg-kpi-label">Regular Users</span>
          <span class="mg-kpi-icon is-cyan">
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
          </span>
        </div>
        <div class="mg-kpi-val">{{ totalUsers }}</div>
        <div class="mg-kpi-hint">Eligible client accounts</div>
      </div>

      <div class="mg-kpi-card">
        <div class="mg-kpi-top">
          <span class="mg-kpi-label">Total Balance</span>
          <span class="mg-kpi-icon is-emerald">
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect width="20" height="14" x="2" y="5" rx="2"/><line x1="2" x2="22" y1="10" y2="10"/></svg>
          </span>
        </div>
        <div class="mg-kpi-val is-emerald">₹{{ totalBalance.toLocaleString('en-IN') }}</div>
        <div class="mg-kpi-hint">Combined client capital</div>
      </div>

      <div class="mg-kpi-card">
        <div class="mg-kpi-top">
          <span class="mg-kpi-label">Active Users</span>
          <span class="mg-kpi-icon is-amber">
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="22 7 13.5 15.5 8.5 10.5 2 17"/><polyline points="16 7 22 7 22 13"/></svg>
          </span>
        </div>
        <div class="mg-kpi-val">{{ activeUsers }}</div>
        <div class="mg-kpi-hint">Verified &amp; ready to trade</div>
      </div>

      <div class="mg-kpi-card">
        <div class="mg-kpi-top">
          <span class="mg-kpi-label">New This Month</span>
          <span class="mg-kpi-icon is-slate">
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><line x1="19" x2="19" y1="8" y2="14"/><line x1="22" x2="16" y1="11" y2="11"/></svg>
          </span>
        </div>
        <div class="mg-kpi-val">{{ newUsers }}</div>
        <div class="mg-kpi-hint">Joined in last 30 days</div>
      </div>
    </div>

    <!-- Search & Filter Bar -->
    <div class="mg-toolbar">
      <div class="mg-search-wrap">
        <svg class="mg-search-ic" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
        <input
          v-model="searchQuery"
          type="text"
          placeholder="Search users by name, email, or ID..."
          class="mg-search-input"
        />
        <button v-if="searchQuery" type="button" class="mg-clear-x" @click="searchQuery = ''">&times;</button>
      </div>

      <div class="mg-filter-pills">
        <button
          v-for="filter in filters"
          :key="filter.value"
          type="button"
          :class="['mg-pill', { 'is-active': activeFilter === filter.value }]"
          @click="activeFilter = filter.value"
        >
          {{ filter.label }}
        </button>
      </div>
    </div>

    <!-- Content Area -->
    <div v-if="isLoading" class="mg-state-box">
      <div class="mg-spinner"></div>
      <p>Loading client accounts...</p>
    </div>

    <div v-else-if="filteredUsers.length === 0" class="mg-state-box">
      <div class="mg-empty-icon">
        <svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg>
      </div>
      <h3>No Users Found</h3>
      <p>{{ searchQuery ? 'Try adjusting your search query or filter.' : 'No regular users available at the moment.' }}</p>
    </div>

    <div v-else class="mg-users-grid">
      <div v-for="user in paginatedUsers" :key="user.id" class="mg-user-card">
        <div class="mg-uc-top">
          <div class="mg-uc-identity">
            <div class="mg-avatar">
              <img
                v-if="user.profile_image"
                :src="getProfileImageUrl(user.profile_image)"
                :alt="user.name"
                @error="handleProfileImageError($event, user.name)"
              />
              <span v-else>{{ getUserInitials(user.name) }}</span>
            </div>
            <div>
              <h3 class="mg-uc-name">{{ user.name }}</h3>
              <div class="mg-uc-meta">
                <span class="mg-mono">#{{ user.id }}</span>
                <span>•</span>
                <span>{{ user.phone || user.email || 'No contact' }}</span>
              </div>
            </div>
          </div>

          <span class="mg-status-pill" :class="'is-' + getUserStatus(user.status)">
            <span class="mg-status-dot"></span>
            {{ getUserStatusText(user.status) }}
          </span>
        </div>

        <div class="mg-uc-bal-box">
          <div>
            <span class="mg-bal-label">Wallet Balance</span>
            <div class="mg-bal-val mg-mono">₹{{ Number(user.total_balance || 0).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) }}</div>
          </div>
          <span class="mg-bal-chip" :class="'is-' + getBalanceStatus(user.total_balance)">
            {{ getBalanceStatusText(user.total_balance) }}
          </span>
        </div>

        <div class="mg-uc-actions">
          <button type="button" class="mg-act-btn is-slate" @click="viewUserDetails(user)">
            Details
          </button>
          <button type="button" class="mg-act-btn is-cyan" @click="viewUserOrders(user)">
            Orders
          </button>
          <button type="button" class="mg-act-btn is-emerald" @click="tradeWithUser(user)">
            Trade AI →
          </button>
        </div>
      </div>
    </div>

    <!-- Pagination -->
    <div v-if="totalPages > 1" class="mg-pagination">
      <button
        type="button"
        class="mg-page-btn"
        :disabled="currentPage === 1"
        @click="currentPage = currentPage - 1"
      >
        ← Prev
      </button>

      <div class="mg-page-nums">
        <button
          v-for="page in visiblePages"
          :key="page"
          type="button"
          :class="['mg-page-btn', { 'is-active': page === currentPage }]"
          @click="currentPage = page"
        >
          {{ page }}
        </button>
      </div>

      <button
        type="button"
        class="mg-page-btn"
        :disabled="currentPage === totalPages"
        @click="currentPage = currentPage + 1"
      >
        Next →
      </button>
    </div>

    <!-- User Details Modal -->
    <div v-if="showUserModal" class="mg-modal-overlay" @click.self="closeUserModal">
      <div class="mg-modal-card" v-if="selectedUser">
        <div class="mg-modal-head">
          <div>
            <span class="mg-modal-eyebrow">CLIENT PROFILE</span>
            <h3>{{ selectedUser.name }}</h3>
          </div>
          <button type="button" class="mg-modal-close" @click="closeUserModal">&times;</button>
        </div>

        <div class="mg-modal-body">
          <div class="mg-detail-grid">
            <div class="mg-detail-box">
              <span>User ID</span>
              <strong class="mg-mono">#{{ selectedUser.id }}</strong>
            </div>
            <div class="mg-detail-box">
              <span>Status</span>
              <strong>{{ getUserStatusText(selectedUser.status) }}</strong>
            </div>
            <div class="mg-detail-box">
              <span>Email Address</span>
              <strong>{{ selectedUser.email || '—' }}</strong>
            </div>
            <div class="mg-detail-box">
              <span>Mobile Number</span>
              <strong class="mg-mono">{{ selectedUser.phone || 'Not provided' }}</strong>
            </div>
            <div class="mg-detail-box">
              <span>Joined Date</span>
              <strong>{{ formatDate(selectedUser.created_at) }}</strong>
            </div>
            <div class="mg-detail-box">
              <span>Current Balance</span>
              <strong class="mg-mono mg-emerald">₹{{ Number(selectedUser.total_balance || 0).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) }}</strong>
            </div>
          </div>
        </div>

        <div class="mg-modal-foot">
          <button type="button" class="mg-btn-ghost" @click="closeUserModal">Close</button>
          <button type="button" class="mg-btn-primary" @click="tradeWithUser(selectedUser)">
            Start AI Trading →
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

<script>
import AdminMobileNav from '../../components/AdminMobileNav.vue';

export default {
  name: 'AITrading',
  components: {
    AdminMobileNav
  },
  data() {
    return {
      users: [],
      isLoading: false,
      searchQuery: '',
      activeFilter: 'all',
      currentPage: 1,
      itemsPerPage: 20,
      filters: [
        { label: 'All', value: 'all' },
        { label: 'Active', value: 'A' },
        { label: 'Inactive', value: 'I' },
        { label: 'New', value: 'new' }
      ],
      apiBaseUrl: `${window.location.origin}/api`,
      showUserModal: false,
      selectedUser: null
    }
  },
  computed: {
    filteredUsers() {
      let filtered = this.users;
      
      // Apply search filter
      if (this.searchQuery) {
        const query = this.searchQuery.toLowerCase();
        filtered = filtered.filter(user => 
          user.name.toLowerCase().includes(query) ||
          user.email.toLowerCase().includes(query) ||
          user.id.toString().includes(query)
        );
      }
      
      // Apply status filter
      if (this.activeFilter !== 'all') {
        switch (this.activeFilter) {
          case 'A':
            filtered = filtered.filter(user => user.status === 'A');
            break;
          case 'I':
            filtered = filtered.filter(user => user.status === 'I');
            break;
          case 'new':
            const oneMonthAgo = new Date();
            oneMonthAgo.setMonth(oneMonthAgo.getMonth() - 1);
            filtered = filtered.filter(user => new Date(user.created_at) > oneMonthAgo);
            break;
        }
      }
      
      return filtered;
    },
    paginatedUsers() {
      const start = (this.currentPage - 1) * this.itemsPerPage;
      const end = start + this.itemsPerPage;
      return this.filteredUsers.slice(start, end);
    },
    totalPages() {
      return Math.ceil(this.filteredUsers.length / this.itemsPerPage);
    },
    visiblePages() {
      const pages = [];
      const maxVisible = 5;
      let start = Math.max(1, this.currentPage - Math.floor(maxVisible / 2));
      let end = Math.min(this.totalPages, start + maxVisible - 1);
      
      if (end - start + 1 < maxVisible) {
        start = Math.max(1, end - maxVisible + 1);
      }
      
      for (let i = start; i <= end; i++) {
        pages.push(i);
      }
      
      return pages;
    },
    totalUsers() {
      return this.users.length;
    },
    totalBalance() {
      return this.users.reduce((sum, user) => sum + (parseFloat(user.total_balance) || 0), 0);
    },
    activeUsers() {
      return this.users.filter(user => user.status === 'A').length;
    },
    newUsers() {
      const oneMonthAgo = new Date();
      oneMonthAgo.setMonth(oneMonthAgo.getMonth() - 1);
      return this.users.filter(user => new Date(user.created_at) > oneMonthAgo).length;
    }
  },
  mounted() {
    this.fetchUsers();
  },
  methods: {
    async fetchUsers() {
      this.isLoading = true;
      try {
        // Get auth token from localStorage
        const token = localStorage.getItem('access_token');
        
        if (!token) {
          throw new Error('No authentication token found');
        }

        // Fetch regular users from live API (non-admins only) with 10s timeout
        const controller = new AbortController();
        const timeoutId = setTimeout(() => controller.abort(), 10000);
        const response = await fetch(`${this.apiBaseUrl}/users`, {
          method: 'GET',
          signal: controller.signal,
          headers: {
            'Authorization': `Bearer ${token}`,
            'Content-Type': 'application/json',
            'Accept': 'application/json'
          }
        });
        clearTimeout(timeoutId);

        if (!response.ok) {
          throw new Error(`HTTP error! status: ${response.status}`);
        }

        const result = await response.json();
        
        if (result.success && result.data) {
          // Transform API data to match our component structure
          // Additional frontend filtering to ensure no admin users
          this.users = result.data
            .filter(user => !user.is_admin) // Filter out admin users
            .map(user => ({
              id: user.id,
              name: user.name,
              email: user.email,
              total_balance: user.total_balance || 0,
              status: user.status || 'I',
              created_at: user.created_at,
              phone: user.phone,
              is_admin: user.is_admin || 0,
              profile_image: user.profile_image // Include profile image
            }));
        } else {
          throw new Error(result.message || 'Failed to fetch users');
        }
      } catch (error) {
        console.error('Error fetching users:', error);
        // Show error message to user
        this.$toast?.error?.(error.message || 'Failed to fetch users');
        
        // Fallback to empty array instead of mock data
        this.users = [];
      } finally {
        this.isLoading = false;
      }
    },
    refreshUsers() {
      this.fetchUsers();
    },
    getProfileImageUrl(profileImagePath) {
      if (!profileImagePath) {
        return '/build/assets/tableprofileimg-DaN7tIxX.png'
      }
      
      // If it's already a full URL, return as is
      if (profileImagePath.startsWith('http')) {
        return profileImagePath
      }
      
      // Construct full URL for stored images
      return `${window.location.origin}/storage/${profileImagePath}`
    },
    
    handleProfileImageError(event, userName) {
      console.log(`Profile image failed to load for ${userName}, creating initials fallback`)
      console.log('Failed image src:', event.target.src)
      
      event.target.style.display = 'none'
      // Create initials fallback
      const initials = userName.split(' ').map(n => n[0]).join('').toUpperCase().substring(0, 3)
      const fallbackDiv = document.createElement('div')
      fallbackDiv.className = 'profile-initials-fallback'
      fallbackDiv.textContent = initials
      fallbackDiv.style.cssText = `
        width: 48px;
        height: 48px;
        border-radius: 50%;
        background: linear-gradient(135deg, #00ff80, #00cc66);
        color: #000;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: bold;
        font-size: 16px;
        border: 3px solid #00ff80;
      `
      event.target.parentNode.appendChild(fallbackDiv)
    },
    
    getUserInitials(name) {
      return name.split(' ').map(n => n[0]).join('').toUpperCase();
    },
    getBalanceStatus(balance) {
      const bal = parseFloat(balance) || 0;
      if (bal > 50000) return 'high';
      if (bal > 20000) return 'medium';
      return 'low';
    },
    getBalanceStatusText(balance) {
      const bal = parseFloat(balance) || 0;
      if (bal > 50000) return 'High Balance';
      if (bal > 20000) return 'Medium Balance';
      return 'Low Balance';
    },
    getUserStatus(status) {
      return status === 'A' ? 'active' : 'inactive';
    },
    getUserStatusText(status) {
      return status === 'A' ? 'Active' : 'Inactive';
    },
    formatDate(dateString) {
      return new Date(dateString).toLocaleDateString('en-IN');
    },
    formatTime(dateString) {
      return new Date(dateString).toLocaleTimeString('en-IN', { 
        hour: '2-digit', 
        minute: '2-digit' 
      });
    },
    viewUserDetails(user) {
      console.log('View user details:', user);
      this.selectedUser = user;
      this.showUserModal = true;
    },
    tradeWithUser(user) {
      console.log('Trade with AI for user:', user);
      this.$toast?.success?.(`Initiating AI Trading session for ${user.name}`);
      
      // Redirect to AI Trading Session page with user data
      this.$router.push({
        name: 'ai_trading_session',
        query: { 
          userId: user.id,
          userName: user.name,
          userBalance: user.total_balance,
          userEmail: user.email
        }
      });
    },
    viewUserOrders(user) {
      console.log('View orders for user:', user);
      this.$toast?.success?.(`Loading orders for ${user.name}`);
      
      // Redirect to AI Trading Orders page with user data
      this.$router.push({
        name: 'ai_trading_orders',
        query: { 
          userId: user.id,
          userName: user.name,
          userBalance: user.total_balance,
          userEmail: user.email
        }
      });
    },
    closeUserModal() {
      this.showUserModal = false;
      this.selectedUser = null;
    },
    deleteUser(user) {
      if (confirm(`Are you sure you want to delete ${user.name}?`)) {
        console.log('Delete user:', user);
        // Implement user deletion
        this.users = this.users.filter(u => u.id !== user.id);
      }
    },
    navigateTo(routeName) {
      this.$router.push({ name: routeName });
    }
  }
}
</script>

<style scoped>
/* ===== Obsidian Institutional Theme ===== */
.mg-ai-page {
  --bg-base: #06080d;
  --bg-surface: #0c1018;
  --bg-deep: #080b12;
  --border-subtle: rgba(255, 255, 255, 0.08);
  --border-strong: rgba(255, 255, 255, 0.16);
  --text-primary: #f8fafc;
  --text-secondary: #94a3b8;
  --text-muted: #64748b;
  --accent: #00e599;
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

.mg-ai-page *,
.mg-ai-page *::before,
.mg-ai-page *::after {
  box-sizing: border-box;
}

.mg-mono {
  font-family: "JetBrains Mono", ui-monospace, monospace;
  font-variant-numeric: tabular-nums;
}

.mg-emerald {
  color: var(--accent);
}

/* Header */
.mg-ai-head {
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

.mg-btn-refresh,
.mg-btn-ghost {
  display: inline-flex;
  align-items: center;
  gap: 7px;
  padding: 10px 16px;
  border-radius: 10px;
  background: rgba(255, 255, 255, 0.05);
  border: 1px solid var(--border-strong);
  color: #e2e8f0;
  font-size: 13.5px;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.2s ease;
}

.mg-btn-refresh:hover:not(:disabled),
.mg-btn-ghost:hover {
  border-color: var(--accent);
  color: var(--accent);
  background: rgba(0, 229, 153, 0.08);
}

.mg-btn-primary {
  display: inline-flex;
  align-items: center;
  gap: 7px;
  padding: 10px 18px;
  border-radius: 10px;
  background: var(--accent);
  color: #03150e;
  border: none;
  font-size: 13.5px;
  font-weight: 700;
  cursor: pointer;
}

.is-spinning {
  animation: mgSpin 0.8s linear infinite;
}

@keyframes mgSpin {
  to { transform: rotate(360deg); }
}

/* KPI Grid */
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

.mg-kpi-icon.is-emerald { background: rgba(0, 229, 153, 0.14); color: var(--accent); }
.mg-kpi-icon.is-cyan { background: rgba(56, 189, 248, 0.14); color: var(--cyan); }
.mg-kpi-icon.is-amber { background: rgba(245, 158, 11, 0.14); color: var(--amber); }
.mg-kpi-icon.is-slate { background: rgba(148, 163, 184, 0.14); color: #cbd5e1; }

.mg-kpi-val {
  font-family: "JetBrains Mono", monospace;
  font-size: 26px;
  font-weight: 700;
  color: #ffffff;
  line-height: 1.2;
  margin-bottom: 4px;
}

.mg-kpi-val.is-emerald { color: var(--accent); }

.mg-kpi-hint {
  font-size: 12px;
  color: var(--text-muted);
}

/* Toolbar */
.mg-toolbar {
  display: flex;
  justify-content: space-between;
  align-items: center;
  flex-wrap: wrap;
  gap: 14px;
  margin-bottom: 22px;
}

.mg-search-wrap {
  position: relative;
  flex: 1;
  min-width: 260px;
  max-width: 460px;
}

.mg-search-ic {
  position: absolute;
  left: 14px;
  top: 50%;
  transform: translateY(-50%);
  color: var(--text-muted);
  pointer-events: none;
}

.mg-search-input {
  width: 100%;
  padding: 11px 36px 11px 40px;
  background: var(--bg-surface);
  border: 1px solid var(--border-subtle);
  border-radius: 11px;
  color: #ffffff;
  font-size: 13.5px;
  outline: none;
  transition: border-color 0.2s ease;
}

.mg-search-input:focus {
  border-color: var(--accent);
}

.mg-clear-x {
  position: absolute;
  right: 10px;
  top: 50%;
  transform: translateY(-50%);
  background: transparent;
  border: none;
  color: var(--text-muted);
  font-size: 18px;
  cursor: pointer;
}

.mg-filter-pills {
  display: flex;
  gap: 8px;
  flex-wrap: wrap;
}

.mg-pill {
  padding: 8px 14px;
  border-radius: 9px;
  background: var(--bg-surface);
  border: 1px solid var(--border-subtle);
  color: var(--text-secondary);
  font-size: 12.5px;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.2s ease;
}

.mg-pill.is-active {
  background: rgba(0, 229, 153, 0.14);
  border-color: rgba(0, 229, 153, 0.4);
  color: var(--accent);
}

/* Users Grid */
.mg-users-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(330px, 1fr));
  gap: 16px;
}

.mg-user-card {
  background: var(--bg-surface);
  border: 1px solid var(--border-subtle);
  border-radius: 15px;
  padding: 18px;
  display: flex;
  flex-direction: column;
  gap: 14px;
  transition: border-color 0.2s ease, transform 0.2s ease;
}

.mg-user-card:hover {
  border-color: rgba(0, 229, 153, 0.35);
  transform: translateY(-2px);
}

.mg-uc-top {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  gap: 10px;
}

.mg-uc-identity {
  display: flex;
  align-items: center;
  gap: 12px;
}

.mg-avatar {
  width: 44px;
  height: 44px;
  border-radius: 11px;
  background: rgba(0, 229, 153, 0.12);
  border: 1px solid rgba(0, 229, 153, 0.25);
  color: var(--accent);
  font-weight: 800;
  font-size: 15px;
  display: inline-flex;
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

.mg-uc-name {
  font-size: 15px;
  font-weight: 700;
  color: #ffffff;
  margin: 0 0 3px;
}

.mg-uc-meta {
  display: flex;
  align-items: center;
  gap: 6px;
  font-size: 12px;
  color: var(--text-muted);
}

.mg-status-pill {
  display: inline-flex;
  align-items: center;
  gap: 5px;
  font-size: 11px;
  font-weight: 700;
  padding: 3px 9px;
  border-radius: 999px;
  background: rgba(148, 163, 184, 0.14);
  color: #cbd5e1;
}

.mg-status-dot {
  width: 6px;
  height: 6px;
  border-radius: 50%;
  background: currentColor;
}

.mg-status-pill.is-active { background: rgba(0, 229, 153, 0.14); color: var(--accent); }
.mg-status-pill.is-inactive { background: rgba(244, 63, 94, 0.14); color: var(--rose); }

.mg-uc-bal-box {
  background: var(--bg-deep);
  border: 1px solid var(--border-subtle);
  border-radius: 11px;
  padding: 12px 14px;
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 10px;
}

.mg-bal-label {
  display: block;
  font-size: 11px;
  color: var(--text-muted);
  margin-bottom: 2px;
}

.mg-bal-val {
  font-size: 18px;
  font-weight: 700;
  color: #ffffff;
}

.mg-bal-chip {
  font-size: 11px;
  font-weight: 700;
  padding: 3px 8px;
  border-radius: 6px;
  background: rgba(255, 255, 255, 0.06);
  color: var(--text-secondary);
}

.mg-uc-actions {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 8px;
}

.mg-act-btn {
  padding: 8px 10px;
  border-radius: 9px;
  font-size: 12.5px;
  font-weight: 700;
  cursor: pointer;
  border: 1px solid transparent;
  transition: all 0.2s ease;
}

.mg-act-btn.is-slate { background: rgba(255, 255, 255, 0.05); border-color: var(--border-subtle); color: #cbd5e1; }
.mg-act-btn.is-slate:hover { background: rgba(255, 255, 255, 0.12); color: #ffffff; }

.mg-act-btn.is-cyan { background: rgba(56, 189, 248, 0.12); border-color: rgba(56, 189, 248, 0.28); color: var(--cyan); }
.mg-act-btn.is-cyan:hover { background: var(--cyan); color: #031524; }

.mg-act-btn.is-emerald { background: var(--accent); color: #03150e; }
.mg-act-btn.is-emerald:hover { background: #1ff0a8; }

/* States & Pagination */
.mg-state-box {
  background: var(--bg-surface);
  border: 1px solid var(--border-subtle);
  border-radius: 16px;
  padding: 64px 24px;
  text-align: center;
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 10px;
  color: var(--text-secondary);
}

.mg-state-box h3 {
  font-size: 18px;
  font-weight: 700;
  color: #ffffff;
  margin: 0;
}

.mg-empty-icon {
  width: 54px;
  height: 54px;
  border-radius: 14px;
  background: rgba(255, 255, 255, 0.04);
  border: 1px solid var(--border-subtle);
  display: inline-flex;
  align-items: center;
  justify-content: center;
  color: var(--text-muted);
}

.mg-spinner {
  width: 34px;
  height: 34px;
  border: 3px solid rgba(255, 255, 255, 0.1);
  border-top-color: var(--accent);
  border-radius: 50%;
  animation: mgSpin 0.75s linear infinite;
}

.mg-pagination {
  margin-top: 24px;
  display: flex;
  justify-content: center;
  align-items: center;
  gap: 8px;
  flex-wrap: wrap;
}

.mg-page-nums {
  display: flex;
  gap: 6px;
}

.mg-page-btn {
  padding: 8px 13px;
  border-radius: 9px;
  background: var(--bg-surface);
  border: 1px solid var(--border-subtle);
  color: var(--text-secondary);
  font-size: 13px;
  font-weight: 600;
  cursor: pointer;
}

.mg-page-btn.is-active {
  background: var(--accent);
  border-color: var(--accent);
  color: #03150e;
}

.mg-page-btn:disabled {
  opacity: 0.4;
  cursor: not-allowed;
}

/* Modal */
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
  max-width: 540px;
  background: var(--bg-surface);
  border: 1px solid rgba(255, 255, 255, 0.12);
  border-radius: 18px;
  box-shadow: 0 28px 80px rgba(0, 0, 0, 0.75);
  overflow: hidden;
}

.mg-modal-head {
  padding: 18px 22px;
  border-bottom: 1px solid var(--border-subtle);
  display: flex;
  justify-content: space-between;
  align-items: center;
}

.mg-modal-eyebrow {
  display: block;
  font-size: 10.5px;
  font-weight: 700;
  letter-spacing: 0.12em;
  color: var(--accent);
  margin-bottom: 2px;
}

.mg-modal-head h3 {
  font-size: 18px;
  font-weight: 800;
  color: #ffffff;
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
  cursor: pointer;
}

.mg-modal-body {
  padding: 20px 22px;
}

.mg-detail-grid {
  display: grid;
  grid-template-columns: repeat(2, 1fr);
  gap: 12px;
}

.mg-detail-box {
  background: var(--bg-deep);
  border: 1px solid var(--border-subtle);
  border-radius: 10px;
  padding: 12px 14px;
  display: flex;
  flex-direction: column;
  gap: 4px;
}

.mg-detail-box span {
  font-size: 11.5px;
  color: var(--text-muted);
}

.mg-detail-box strong {
  font-size: 13.5px;
  color: #ffffff;
  word-break: break-word;
}

.mg-modal-foot {
  padding: 15px 22px;
  border-top: 1px solid var(--border-subtle);
  display: flex;
  justify-content: flex-end;
  gap: 10px;
  background: rgba(0, 0, 0, 0.24);
}

@media (max-width: 768px) {
  .mg-ai-page {
    padding: 18px 16px 88px;
  }

  .mg-users-grid,
  .mg-detail-grid {
    grid-template-columns: 1fr;
  }
}
</style>
<!-- Legacy styles below -->
<style scoped>
/* AI Trading Page Styles */
.ai-trading-screen {
  background-color: #0d0d1a;
  color: white;
  min-height: 100vh;
  padding: 20px;
  padding-bottom: 120px;
}

/* Page Header */
.page-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 24px;
  padding: 20px;
  background: linear-gradient(145deg, #101022, #0d0d1a);
  border: 1px solid rgba(0, 255, 136, 0.2);
  border-radius: 16px;
}

.page-title {
  font-size: 28px;
  font-weight: bold;
  color: #00ff88;
  margin: 0 0 8px 0;
}

.page-subtitle {
  color: rgba(255, 255, 255, 0.7);
  margin: 0;
  font-size: 16px;
}

.refresh-btn {
  background: linear-gradient(135deg, #00ff88 0%, #00d4aa 100%);
  color: #0d0d1a;
  border: none;
  padding: 12px 20px;
  border-radius: 8px;
  cursor: pointer;
  font-weight: 600;
  transition: all 0.3s ease;
  display: flex;
  align-items: center;
  gap: 8px;
}

.refresh-btn:hover:not(:disabled) {
  transform: translateY(-2px);
  box-shadow: 0 8px 25px rgba(0, 255, 136, 0.3);
}

.refresh-btn:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}

/* Stats Grid */
.stats-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
  gap: 16px;
  margin-bottom: 24px;
}

.stat-card {
  background: linear-gradient(145deg, #101022, #0d0d1a);
  border: 1px solid rgba(0, 255, 136, 0.2);
  border-radius: 12px;
  padding: 20px;
  display: flex;
  align-items: center;
  gap: 16px;
  transition: all 0.3s ease;
}

.stat-card:hover {
  border-color: #00ff88;
  transform: translateY(-2px);
}

.stat-icon {
  font-size: 32px;
  width: 48px;
  height: 48px;
  background: linear-gradient(135deg, #00ff88 0%, #00d4aa 100%);
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  color: #0d0d1a;
}

.stat-content {
  flex: 1;
}

.stat-number {
  font-size: 24px;
  font-weight: bold;
  color: white;
  margin-bottom: 4px;
}

.stat-label {
  color: rgba(255, 255, 255, 0.7);
  font-size: 14px;
}

/* Search and Filters */
.search-filters {
  display: flex;
  flex-direction: column;
  gap: 16px;
  margin-bottom: 24px;
}

.search-box {
  position: relative;
  flex: 1;
}

.search-icon {
  position: absolute;
  left: 16px;
  top: 50%;
  transform: translateY(-50%);
  color: rgba(255, 255, 255, 0.5);
}

.search-input {
  width: 100%;
  padding: 16px 16px 16px 48px;
  background: rgba(255, 255, 255, 0.05);
  border: 1px solid rgba(255, 255, 255, 0.1);
  border-radius: 8px;
  color: white;
  font-size: 16px;
}

.search-input::placeholder {
  color: rgba(255, 255, 255, 0.5);
}

.search-input:focus {
  outline: none;
  border-color: #00ff88;
  background: rgba(255, 255, 255, 0.08);
}

.filter-buttons {
  display: flex;
  gap: 8px;
  flex-wrap: wrap;
}

.filter-btn {
  background: rgba(255, 255, 255, 0.05);
  color: white;
  border: 1px solid rgba(255, 255, 255, 0.1);
  padding: 8px 16px;
  border-radius: 6px;
  cursor: pointer;
  transition: all 0.3s ease;
  font-size: 14px;
}

.filter-btn:hover {
  background: rgba(255, 255, 255, 0.1);
}

.filter-btn.active {
  background: #00ff88;
  color: #0d0d1a;
  border-color: #00ff88;
}

/* Users Grid */
.users-grid-container {
  background: rgba(255, 255, 255, 0.02);
  border-radius: 12px;
  padding: 20px;
  margin-bottom: 24px;
}

.loading-container {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  padding: 60px 20px;
  gap: 16px;
}

.loading-spinner {
  width: 40px;
  height: 40px;
  border: 3px solid rgba(0, 255, 136, 0.2);
  border-top: 3px solid #00ff88;
  border-radius: 50%;
  animation: spin 1s linear infinite;
}

@keyframes spin {
  0% { transform: rotate(0deg); }
  100% { transform: rotate(360deg); }
}

.no-data {
  text-align: center;
  padding: 60px 20px;
}

.no-data-icon {
  font-size: 48px;
  margin-bottom: 16px;
}

.no-data h3 {
  color: white;
  margin: 0 0 8px 0;
}

.no-data p {
  color: rgba(255, 255, 255, 0.7);
  margin: 0;
}

.users-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
  gap: 20px;
  padding: 20px;
}

.user-card {
  background: linear-gradient(145deg, #101022, #0d0d1a);
  border: 1px solid rgba(0, 255, 136, 0.2);
  border-radius: 16px;
  padding: 24px;
  display: flex;
  flex-direction: column;
  gap: 16px;
  transition: all 0.3s ease;
  position: relative;
  overflow: hidden;
}

.user-card::before {
  content: '';
  position: absolute;
  top: 0;
  left: 0;
  right: 0;
  height: 3px;
  background: linear-gradient(90deg, #00ff88, #00d4aa, #00ff88);
  opacity: 0;
  transition: opacity 0.3s ease;
}

.user-card:hover {
  border-color: #00ff88;
  transform: translateY(-4px);
  box-shadow: 0 8px 30px rgba(0, 255, 136, 0.15);
}

.user-card:hover::before {
  opacity: 1;
}

.card-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
}

.user-avatar {
  width: 48px;
  height: 48px;
  background: linear-gradient(135deg, #00ff88 0%, #00d4aa 100%);
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  box-shadow: 0 4px 15px rgba(0, 255, 136, 0.3);
  overflow: hidden;
  flex-shrink: 0;
}

.user-avatar img {
  width: 100%;
  height: 100%;
  object-fit: cover;
  border-radius: 50%;
}

.avatar-text {
  font-weight: bold;
  color: #0d0d1a;
  font-size: 18px;
}

.user-status {
  display: flex;
  align-items: center;
}

.status-badge {
  padding: 6px 14px;
  border-radius: 20px;
  font-size: 12px;
  font-weight: 600;
  text-transform: uppercase;
  letter-spacing: 0.5px;
}

.status-badge.active {
  background: rgba(0, 255, 136, 0.2);
  color: #00ff88;
  border: 1px solid rgba(0, 255, 136, 0.3);
}

.status-badge.inactive {
  background: rgba(255, 107, 107, 0.2);
  color: #ff6b6b;
  border: 1px solid rgba(255, 107, 107, 0.3);
}

.user-info {
  margin-bottom: 12px;
}

.user-name {
  font-size: 20px;
  font-weight: 700;
  color: white;
  margin: 0 0 8px 0;
  text-shadow: 0 2px 4px rgba(0, 0, 0, 0.3);
}

.user-mobile {
  color: rgba(255, 255, 255, 0.8);
  font-size: 14px;
  margin: 0 0 6px 0;
  word-break: break-word;
  display: flex;
  align-items: center;
  gap: 8px;
  justify-content: center;
}

.user-mobile i {
  color: #00ff88;
  font-size: 12px;
}

.user-id {
  color: rgba(255, 255, 255, 0.6);
  font-size: 12px;
  font-family: 'Courier New', monospace;
  background: rgba(255, 255, 255, 0.05);
  padding: 4px 8px;
  border-radius: 6px;
  display: inline-block;
}

.balance-section {
  display: flex;
  flex-direction: column;
  gap: 6px;
  padding: 12px;
  background: rgba(0, 255, 136, 0.05);
  border-radius: 12px;
  border: 1px solid rgba(0, 255, 136, 0.1);
}

.balance-label {
  font-size: 12px;
  color: rgba(255, 255, 255, 0.7);
  text-transform: uppercase;
  letter-spacing: 0.5px;
  font-weight: 500;
}

.balance-amount {
  font-size: 24px;
  font-weight: 700;
  color: #00ff88;
  text-shadow: 0 2px 4px rgba(0, 0, 0, 0.3);
}

.balance-status {
  font-size: 12px;
  font-weight: 600;
  text-transform: uppercase;
  letter-spacing: 0.5px;
}

.balance-status.high {
  color: #00ff88;
}

.balance-status.medium {
  color: #ffd700;
}

.balance-status.low {
  color: #ff6b6b;
}

.card-actions {
  display: flex;
  gap: 12px;
  margin-top: 16px;
}

.action-btn {
  flex: 1;
  padding: 12px 16px;
  border: none;
  border-radius: 10px;
  cursor: pointer;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  font-size: 14px;
  font-weight: 600;
  transition: all 0.3s ease;
  text-transform: uppercase;
  letter-spacing: 0.5px;
}

.view-btn {
  background: linear-gradient(135deg, #00ff88 0%, #00d4aa 100%);
  color: #0d0d1a;
  width: 100%;
}

.view-btn:hover:not(:disabled) {
  transform: translateY(-2px);
  box-shadow: 0 6px 20px rgba(0, 255, 136, 0.4);
}

.trade-btn {
  background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
  color: white;
  position: relative;
  overflow: hidden;
}

.trade-btn::before {
  content: '';
  position: absolute;
  top: 0;
  left: -100%;
  width: 100%;
  height: 100%;
  background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
  transition: left 0.5s ease;
}

.trade-btn:hover::before {
  left: 100%;
}

.trade-btn:hover:not(:disabled) {
  transform: translateY(-2px);
  box-shadow: 0 8px 25px rgba(102, 126, 234, 0.4);
  background: linear-gradient(135deg, #764ba2 0%, #667eea 100%);
}

.orders-btn {
  background: linear-gradient(135deg, #ff6b6b 0%, #ee5a52 100%);
  color: white;
  position: relative;
  overflow: hidden;
}

.orders-btn::before {
  content: '';
  position: absolute;
  top: 0;
  left: -100%;
  width: 100%;
  height: 100%;
  background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
  transition: left 0.5s ease;
}

.orders-btn:hover::before {
  left: 100%;
}

.orders-btn:hover:not(:disabled) {
  transform: translateY(-2px);
  box-shadow: 0 8px 25px rgba(255, 107, 107, 0.4);
  background: linear-gradient(135deg, #ee5a52 0%, #ff6b6b 100%);
}

.action-btn:hover:not(:disabled) {
  transform: translateY(-2px);
}

.action-btn:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}

/* Pagination */
.pagination {
  display: flex;
  justify-content: center;
  align-items: center;
  gap: 8px;
  padding: 20px;
  background: rgba(255, 255, 255, 0.02);
}

.page-btn {
  background: rgba(255, 255, 255, 0.05);
  color: white;
  border: 1px solid rgba(255, 255, 255, 0.1);
  padding: 8px 12px;
  border-radius: 6px;
  cursor: pointer;
  transition: all 0.3s ease;
  min-width: 40px;
}

.page-btn:hover:not(:disabled) {
  background: rgba(255, 255, 255, 0.1);
}

.page-btn.active {
  background: #00ff88;
  color: #0d0d1a;
  border-color: #00ff88;
}

.page-btn:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

.page-numbers {
  display: flex;
  gap: 4px;
}

/* Mobile Bottom Navigation */
.mobile-bottom-nav {
  position: fixed;
  bottom: 0;
  left: 0;
  right: 0;
  background: rgba(13, 13, 26, 0.95);
  backdrop-filter: blur(20px);
  border-top: 1px solid rgba(0, 255, 136, 0.2);
  padding: 12px 0;
  display: none;
  z-index: 1000;
}

.mobile-bottom-nav .nav-item {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 4px;
  cursor: pointer;
  padding: 8px;
  border-radius: 12px;
  transition: all 0.2s ease;
  user-select: none;
  -webkit-tap-highlight-color: transparent;
}

.mobile-bottom-nav .nav-item:active {
  background: rgba(0, 255, 136, 0.1);
  transform: scale(0.95);
}

.mobile-bottom-nav .nav-item.active {
  background: rgba(0, 255, 136, 0.2);
  color: #00ff88;
}

.mobile-bottom-nav .nav-icon {
  font-size: 20px;
  line-height: 1;
}

.mobile-bottom-nav .nav-label {
  font-size: 10px;
  font-weight: 500;
  color: rgba(255, 255, 255, 0.8);
  text-align: center;
  line-height: 1.2;
}

/* Responsive Design */
  /* Mobile Responsive */
  @media (max-width: 768px) {
    .ai-trading-screen {
      padding: 16px;
      padding-bottom: 120px;
    }
    
    .page-header {
      flex-direction: column;
      gap: 16px;
      text-align: center;
      padding: 16px;
    }
    
    .page-title {
      font-size: 24px;
    }
    
    .page-subtitle {
      font-size: 14px;
    }
    
    .stats-grid {
      grid-template-columns: repeat(2, 1fr);
      gap: 12px;
    }
    
    .stat-card {
      padding: 16px;
    }
    
    .stat-icon {
      width: 40px;
      height: 40px;
      font-size: 24px;
    }
    
    .search-filters {
      flex-direction: column;
      gap: 12px;
    }
    
    .search-box {
      width: 100%;
    }
    
    .filter-buttons {
      justify-content: center;
      flex-wrap: wrap;
    }
    
    .filter-btn {
      padding: 8px 16px;
      font-size: 13px;
    }
    
    .users-grid {
      grid-template-columns: 1fr;
      gap: 16px;
      padding: 16px;
    }
    
    .user-card {
      padding: 20px;
    }
    
    .card-header {
      flex-direction: column;
      align-items: flex-start;
      gap: 12px;
    }
    
    .user-avatar {
      width: 48px;
      height: 48px;
      font-size: 18px;
    }
    
    .user-status {
      align-self: flex-start;
    }
    
    .user-info {
      text-align: center;
    }
    
    .user-name {
      font-size: 18px;
    }
    
    .user-mobile {
      font-size: 13px;
    }
    
    .user-id {
      font-size: 11px;
    }
    
    .balance-section {
      align-items: center;
      padding: 12px;
    }
    
    .balance-label {
      font-size: 11px;
    }
    
    .balance-amount {
      font-size: 20px;
    }
    
    .balance-status {
      font-size: 11px;
    }
    
    .card-actions {
      flex-direction: column;
      gap: 10px;
    }
    
    .action-btn {
      width: 100%;
      justify-content: center;
      padding: 10px 14px;
      font-size: 13px;
    }
    
    .pagination {
      flex-direction: column;
      gap: 12px;
      align-items: center;
    }
    
    .page-numbers {
      order: 2;
    }
    
    .page-btn {
      padding: 8px 12px;
      font-size: 14px;
    }
  }
  
  @media (max-width: 480px) {
    .stats-grid {
      grid-template-columns: 1fr;
    }
    
    .user-card {
      padding: 16px;
    }
    
    .user-avatar {
      width: 44px;
      height: 44px;
      font-size: 16px;
    }
    
    .user-name {
      font-size: 16px;
    }
    
    .balance-amount {
      font-size: 18px;
    }
    
    .action-btn {
      padding: 8px 12px;
      font-size: 12px;
    }
  }

  /* Modal Styles */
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
    padding: 20px;
  }

  .modal-content {
    background: linear-gradient(145deg, #101022, #0d0d1a);
    border: 1px solid rgba(0, 255, 136, 0.3);
    border-radius: 20px;
    width: 100%;
    max-width: 600px;
    max-height: 90vh;
    overflow-y: auto;
    position: relative;
    box-shadow: 0 20px 60px rgba(0, 0, 0, 0.5);
  }

  .modal-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 24px 24px 16px 24px;
    border-bottom: 1px solid rgba(255, 255, 255, 0.1);
  }

  .modal-title {
    font-size: 24px;
    font-weight: 700;
    color: #00ff88;
    margin: 0;
  }

  .modal-close {
    background: rgba(255, 255, 255, 0.1);
    border: none;
    color: rgba(255, 255, 255, 0.7);
    width: 36px;
    height: 36px;
    border-radius: 50%;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all 0.3s ease;
  }

  .modal-close:hover {
    background: rgba(255, 107, 107, 0.2);
    color: #ff6b6b;
  }

  .modal-body {
    padding: 24px;
  }

  .user-profile-section {
    display: flex;
    align-items: center;
    gap: 20px;
    margin-bottom: 32px;
    padding: 20px;
    background: rgba(0, 255, 136, 0.05);
    border-radius: 16px;
    border: 1px solid rgba(0, 255, 136, 0.1);
  }

  .profile-avatar {
    width: 80px;
    height: 80px;
    background: linear-gradient(135deg, #00ff88 0%, #00d4aa 100%);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    box-shadow: 0 8px 25px rgba(0, 255, 136, 0.3);
  }

  .avatar-text-large {
    font-weight: bold;
    color: #0d0d1a;
    font-size: 32px;
  }

  .profile-info {
    flex: 1;
  }

  .profile-name {
    font-size: 28px;
    font-weight: 700;
    color: white;
    margin: 0 0 12px 0;
    text-shadow: 0 2px 4px rgba(0, 0, 0, 0.3);
  }

  .profile-status {
    margin: 0;
  }

  .details-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 20px;
    margin-bottom: 32px;
  }

  .detail-item {
    background: rgba(255, 255, 255, 0.02);
    border: 1px solid rgba(255, 255, 255, 0.05);
    border-radius: 12px;
    padding: 20px;
    transition: all 0.3s ease;
  }

  .detail-item:hover {
    border-color: rgba(0, 255, 136, 0.2);
    background: rgba(0, 255, 136, 0.02);
  }

  .detail-label {
    display: flex;
    align-items: center;
    gap: 10px;
    color: rgba(255, 255, 255, 0.7);
    font-size: 14px;
    font-weight: 500;
    margin-bottom: 8px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
  }

  .detail-label i {
    color: #00ff88;
    font-size: 16px;
  }

  .detail-value {
    color: white;
    font-size: 16px;
    font-weight: 600;
    word-break: break-word;
  }

  .balance-highlight {
    color: #00ff88;
    font-size: 20px;
    font-weight: 700;
    text-shadow: 0 2px 4px rgba(0, 0, 0, 0.3);
  }

  .balance-status-badge {
    padding: 6px 14px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.5px;
  }

  .balance-status-badge.high {
    background: rgba(0, 255, 136, 0.2);
    color: #00ff88;
    border: 1px solid rgba(0, 255, 136, 0.3);
  }

  .balance-status-badge.medium {
    background: rgba(255, 215, 0, 0.2);
    color: #ffd700;
    border: 1px solid rgba(255, 215, 0, 0.3);
  }

  .balance-status-badge.low {
    background: rgba(255, 107, 107, 0.2);
    color: #ff6b6b;
    border: 1px solid rgba(255, 107, 107, 0.3);
  }

  .modal-actions {
    display: flex;
    gap: 16px;
    justify-content: center;
  }

  .trade-btn-large {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    padding: 16px 32px;
    font-size: 16px;
    font-weight: 600;
    border: none;
    border-radius: 12px;
    cursor: pointer;
    transition: all 0.3s ease;
    text-transform: uppercase;
    letter-spacing: 0.5px;
  }

  .trade-btn-large:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 25px rgba(102, 126, 234, 0.4);
  }

  .close-btn {
    background: rgba(255, 255, 255, 0.1);
    color: rgba(255, 255, 255, 0.8);
    padding: 16px 32px;
    font-size: 16px;
    font-weight: 600;
    border: none;
    border-radius: 12px;
    cursor: pointer;
      transition: all 0.3s ease;
  }

  .close-btn:hover {
    background: rgba(255, 255, 255, 0.2);
    color: white;
  }

  /* Modal Mobile Responsive */
  @media (max-width: 768px) {
    .modal-content {
      max-width: 95vw;
      margin: 10px;
    }

    .modal-header {
      padding: 20px 20px 16px 20px;
    }

    .modal-title {
      font-size: 20px;
    }

    .modal-body {
      padding: 20px;
    }

    .user-profile-section {
      flex-direction: column;
      text-align: center;
      gap: 16px;
    }

    .profile-avatar {
      width: 70px;
      height: 70px;
    }

    .avatar-text-large {
      font-size: 28px;
    }

    .profile-name {
      font-size: 24px;
    }

    .details-grid {
      grid-template-columns: 1fr;
      gap: 16px;
    }

    .modal-actions {
      flex-direction: column;
      gap: 12px;
    }

    .trade-btn-large,
    .close-btn {
      width: 100%;
      padding: 14px 24px;
      font-size: 14px;
    }
  }
  
  /* Profile Initials Fallback */
  .profile-initials-fallback {
    width: 48px;
    height: 48px;
    border-radius: 50%;
    background: linear-gradient(135deg, #00ff80, #00cc66);
    color: #000;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: bold;
    font-size: 16px;
    border: 3px solid #00ff80;
    box-shadow: 0 2px 8px rgba(0, 255, 128, 0.3);
  }
</style>
