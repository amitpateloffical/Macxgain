<template>
  <!-- Mobile backdrop -->
  <div v-if="mobileOpen" class="gt-sidebar-backdrop" @click="$emit('close')"></div>

  <aside class="gt-admin-sidebar" :class="{ 'is-open': mobileOpen }">
    <!-- Brand -->
    <div class="gt-sb-brand" @click="go('/admin/dashboard')">
      <img :src="siteLogoUrl" :alt="siteName" class="gt-sb-logo" />
      <div class="gt-sb-brand-info">
        <span class="gt-sb-name">{{ siteName }}</span>
        <span class="gt-sb-tag">ADMIN PANEL</span>
      </div>
      <button class="gt-sb-close" type="button" @click.stop="$emit('close')" aria-label="Close sidebar">
        <i class="fa-solid fa-xmark"></i>
      </button>
    </div>

    <!-- Navigation -->
    <nav class="gt-sb-nav">
      <div class="gt-sb-group-label">MAIN MENU</div>
      <router-link
        v-for="item in mainNav"
        :key="item.to"
        :to="item.to"
        class="gt-sb-link"
        active-class="is-active"
        @click="$emit('close')"
      >
        <i :class="item.icon" class="gt-sb-ico"></i>
        <span class="gt-sb-label">{{ item.label }}</span>
        <span v-if="badgeFor(item)" class="gt-sb-badge">{{ badgeFor(item) }}</span>
      </router-link>

      <div class="gt-sb-divider"></div>

      <div class="gt-sb-group-label">OPERATIONS</div>
      <router-link
        v-for="item in opsNav"
        :key="item.to"
        :to="item.to"
        class="gt-sb-link"
        active-class="is-active"
        @click="$emit('close')"
      >
        <i :class="item.icon" class="gt-sb-ico"></i>
        <span class="gt-sb-label">{{ item.label }}</span>
        <span v-if="badgeFor(item)" class="gt-sb-badge">{{ badgeFor(item) }}</span>
      </router-link>
    </nav>

    <!-- Footer Logout -->
    <div class="gt-sb-footer">
      <button type="button" class="gt-sb-logout" @click="handleLogout">
        <i class="fa-solid fa-right-from-bracket"></i>
        <span>Logout</span>
      </button>
    </div>
  </aside>
</template>

<script setup>
import { onMounted, onUnmounted, ref } from 'vue';
import { useRouter } from 'vue-router';
import axios from '@axios';
import { useBranding, loadBranding } from '../branding';

defineProps({
  mobileOpen: { type: Boolean, default: false }
});

const emit = defineEmits(['close']);
const router = useRouter();
const { siteName, siteLogoUrl } = useBranding();

const counts = ref({
  register_requests: 0,
  wallet_deposits: 0,
  withdrawals: 0,
  segment_requests: 0,
  support_tickets: 0,
  kyc_pending: 0,
});

let pollTimer = null;

const mainNav = [
  { to: '/admin/dashboard', label: 'Dashboard', icon: 'fa-solid fa-table-cells-large' },
  { to: '/admin/register-request', label: 'Register Requests', icon: 'fa-solid fa-user-check', badgeKey: 'register_requests' },
  { to: '/admin/money-request', label: 'Wallet Deposits', icon: 'fa-solid fa-wallet', badgeKey: 'wallet_deposits' },
  { to: '/admin/withdrawal-request', label: 'Withdrawals', icon: 'fa-solid fa-money-bill-transfer', badgeKey: 'withdrawals' },
  { to: '/admin/user-management', label: 'User Management', icon: 'fa-solid fa-users', badgeKey: 'kyc_pending' },
  { to: '/admin/segment-requests', label: 'Segment Requests', icon: 'fa-solid fa-layer-group', badgeKey: 'segment_requests' },
  { to: '/admin/analytics', label: 'Analytics & Reports', icon: 'fa-solid fa-chart-line' },
  { to: '/admin/ai-trading', label: 'AI Trading', icon: 'fa-solid fa-robot' },
  { to: '/admin/ai-predictions', label: 'AI Predictions', icon: 'fa-solid fa-bolt' },
  { to: '/admin/stock-market', label: 'Stock Market', icon: 'fa-solid fa-arrow-trend-up' },
  { to: '/admin/upstox-feed', label: 'Upstox Feed', icon: 'fa-solid fa-satellite-dish' },
];

const opsNav = [
  { to: '/admin/payment-collector', label: 'Payment Collector', icon: 'fa-solid fa-building-columns' },
  { to: '/admin/fund-adjust', label: 'Fund Adjust', icon: 'fa-solid fa-sliders' },
  { to: '/admin/leverage-settings', label: 'Leverage Settings', icon: 'fa-solid fa-scale-balanced' },
  { to: '/admin/support-tickets', label: 'Support Tickets', icon: 'fa-solid fa-ticket', badgeKey: 'support_tickets' },
  { to: '/admin/support-settings', label: 'Support Contacts', icon: 'fa-solid fa-headset' },
  { to: '/admin/system-settings', label: 'System Settings', icon: 'fa-solid fa-gear' },
  { to: '/admin/backup', label: 'System Backup', icon: 'fa-solid fa-database' },
];

const formatBadge = (n) => {
  const v = Number(n) || 0;
  if (v <= 0) return '';
  return v > 99 ? '99+' : String(v);
};

const badgeFor = (item) => {
  if (!item?.badgeKey) return '';
  return formatBadge(counts.value[item.badgeKey]);
};

const loadCounts = async () => {
  try {
    const res = await axios.get('/admin/pending-counts');
    const c = res.data?.counts || {};
    counts.value = {
      register_requests: c.register_requests || 0,
      wallet_deposits: c.wallet_deposits || 0,
      withdrawals: c.withdrawals || 0,
      segment_requests: c.segment_requests || 0,
      support_tickets: c.support_tickets || 0,
      kyc_pending: c.kyc_pending || 0,
    };
  } catch (_) {
    // keep last known counts
  }
};

const go = (path) => {
  router.push(path);
  emit('close');
};

const handleLogout = () => {
  localStorage.removeItem('access_token');
  localStorage.removeItem('userData');
  localStorage.removeItem('user');
  router.push('/login');
};

onMounted(() => {
  loadBranding();
  loadCounts();
  pollTimer = setInterval(loadCounts, 60 * 1000);
  window.addEventListener('focus', loadCounts);
});

onUnmounted(() => {
  if (pollTimer) clearInterval(pollTimer);
  window.removeEventListener('focus', loadCounts);
});
</script>

<style scoped>
.gt-sidebar-backdrop {
  position: fixed;
  inset: 0;
  background: rgba(15, 23, 42, 0.45);
  backdrop-filter: blur(2px);
  z-index: 1090;
  display: none;
}

.gt-admin-sidebar {
  position: fixed;
  top: 0;
  left: 0;
  bottom: 0;
  width: 248px;
  background: #ffffff;
  border-right: 1px solid #e2e8f0;
  box-shadow: 4px 0 24px rgba(15, 23, 42, 0.04);
  display: flex;
  flex-direction: column;
  z-index: 1100;
  transition: transform 0.25s ease;
}

.gt-sb-brand {
  display: flex;
  align-items: center;
  gap: 11px;
  padding: 16px 18px;
  background: linear-gradient(135deg, #1e3a8a 0%, #2563eb 65%, #3b82f6 100%);
  border-bottom: 1px solid rgba(255, 255, 255, 0.14);
  cursor: pointer;
}

.gt-sb-logo {
  height: 36px;
  width: 36px;
  padding: 3px;
  border-radius: 10px;
  background: #ffffff;
  object-fit: contain;
  box-shadow: 0 4px 12px rgba(15, 23, 42, 0.18);
}

.gt-sb-brand-info {
  display: flex;
  flex-direction: column;
  line-height: 1.15;
}

.gt-sb-name {
  font-size: 16.5px;
  font-weight: 800;
  color: #ffffff;
  letter-spacing: -0.02em;
}

.gt-sb-name strong {
  color: #bfdbfe;
}

.gt-sb-tag {
  font-size: 9.5px;
  font-weight: 700;
  letter-spacing: 0.1em;
  color: #a7f3d0;
  margin-top: 2px;
}

.gt-sb-close {
  display: none;
  margin-left: auto;
  width: 32px;
  height: 32px;
  border-radius: 8px;
  border: 1px solid rgba(255, 255, 255, 0.25);
  background: rgba(255, 255, 255, 0.14);
  color: #ffffff;
  cursor: pointer;
}

.gt-sb-nav {
  flex: 1;
  overflow-y: auto;
  padding: 14px 12px;
  display: flex;
  flex-direction: column;
  gap: 3px;
}

.gt-sb-nav::-webkit-scrollbar {
  width: 5px;
}

.gt-sb-nav::-webkit-scrollbar-thumb {
  background: #e2e8f0;
  border-radius: 999px;
}

.gt-sb-group-label {
  font-size: 10px;
  font-weight: 800;
  letter-spacing: 0.1em;
  color: #94a3b8;
  padding: 8px 12px 6px;
}

.gt-sb-link {
  display: flex;
  align-items: center;
  gap: 11px;
  padding: 10px 12px;
  border-radius: 11px;
  color: #475569;
  font-size: 13.5px;
  font-weight: 600;
  text-decoration: none;
  transition: all 0.16s ease;
}

.gt-sb-label {
  flex: 1;
  min-width: 0;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.gt-sb-badge {
  margin-left: auto;
  min-width: 20px;
  height: 20px;
  padding: 0 6px;
  border-radius: 999px;
  background: #ef4444;
  color: #fff;
  font-size: 11px;
  font-weight: 800;
  line-height: 20px;
  text-align: center;
  flex-shrink: 0;
  box-shadow: 0 4px 10px rgba(239, 68, 68, 0.28);
}

.gt-sb-link.is-active .gt-sb-badge {
  background: #fff;
  color: #dc2626;
}

.gt-sb-ico {
  width: 28px;
  height: 28px;
  border-radius: 8px;
  background: #f1f5f9;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  font-size: 13px;
  color: #64748b;
  transition: all 0.16s ease;
  flex-shrink: 0;
}

.gt-sb-link:hover {
  background: #eff6ff;
  color: #1e3a8a;
}

.gt-sb-link:hover .gt-sb-ico {
  background: #dbeafe;
  color: #2563eb;
}

.gt-sb-link.is-active {
  background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%);
  color: #ffffff !important;
  box-shadow: 0 6px 16px rgba(37, 99, 235, 0.28);
}

.gt-sb-link.is-active .gt-sb-ico {
  background: rgba(255, 255, 255, 0.18);
  color: #ffffff !important;
}

.gt-sb-divider {
  height: 1px;
  background: #f1f5f9;
  margin: 10px 8px;
}

.gt-sb-footer {
  padding: 12px;
  border-top: 1px solid #f1f5f9;
}

.gt-sb-logout {
  width: 100%;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  padding: 10px 14px;
  border-radius: 10px;
  border: 1px solid #fecdd3;
  background: #fff1f2;
  color: #e11d48;
  font-size: 13.5px;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.16s ease;
}

.gt-sb-logout:hover {
  background: #ffe4e6;
}

@media (max-width: 960px) {
  .gt-sidebar-backdrop {
    display: block;
  }
  .gt-admin-sidebar {
    transform: translateX(-100%);
    box-shadow: 0 20px 50px rgba(15, 23, 42, 0.22);
  }
  .gt-admin-sidebar.is-open {
    transform: translateX(0);
  }
  .gt-sb-close {
    display: inline-flex;
    align-items: center;
    justify-content: center;
  }
}
</style>
