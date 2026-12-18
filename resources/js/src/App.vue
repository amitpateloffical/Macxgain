<template>
  <div :class="layout">
    <div class="app">
      <!-- New Clean Admin Sidebar + Topbar Layout -->
      <template v-if="isAdminPage && layout !== 'FullLayout'">
        <AdminSidebar :mobile-open="adminSidebarOpen" @close="adminSidebarOpen = false" />
        <header class="gt-admin-topbar">
          <div class="gt-topbar-left">
            <button
              type="button"
              class="gt-hamburger-btn"
              @click="adminSidebarOpen = true"
              aria-label="Open menu"
            >
              <i class="fa-solid fa-bars"></i>
            </button>
            <h1 class="gt-topbar-title">{{ adminPageTitle }}</h1>
          </div>
          <div class="gt-topbar-right" ref="adminMenuRef">
            <button
              type="button"
              class="gt-admin-user-pill"
              @click.stop="adminProfileOpen = !adminProfileOpen"
            >
              <img :src="siteLogoUrl" :alt="siteName" class="gt-admin-avatar gt-logo-avatar" />
              <div class="gt-admin-user-meta">
                <span class="gt-admin-user-name">{{ adminUserName }}</span>
                <span class="gt-admin-user-role">Administrator</span>
              </div>
              <i class="fa-solid fa-chevron-down gt-admin-chevron" :class="{ 'is-open': adminProfileOpen }"></i>
            </button>

            <div v-if="adminProfileOpen" class="gt-admin-dropdown">
              <button type="button" class="gt-admin-dd-item" @click="goAdminProfile">
                <i class="fa-regular fa-user"></i>
                <span>Profile</span>
              </button>
              <div class="gt-admin-dd-divider"></div>
              <button type="button" class="gt-admin-dd-item is-danger" @click="handleAdminLogout">
                <i class="fa-solid fa-right-from-bracket"></i>
                <span>Logout</span>
              </button>
            </div>
          </div>
        </header>
      </template>

      <Header v-else-if="layout !== 'FullLayout' && !isMobile && !shouldShowAppBar" />
      <div class="main_screen_sidebar_devider" :class="{ 'mobile-layout': isMobile }">
        <div
          class="main_content_screen"
          :class="{
            'with-app-bar': shouldShowAppBar,
            'with-admin-sidebar': isAdminPage && layout !== 'FullLayout'
          }"
        >
          <router-view />
        </div>
      </div>
      
      <!-- Global Bottom App Bar for Employee Pages -->
      <BottomAppBar v-if="shouldShowAppBar" />
    </div>
  </div>
</template>

<script setup>
import { watch, computed, onMounted, ref, onBeforeUnmount, nextTick } from 'vue'
import Header from "./views/Layout/Header.vue";
import AdminSidebar from "./components/AdminSidebar.vue";
import BottomAppBar from "./components/BottomAppBar.vue";
import { useRouter } from 'vue-router';
import { useBranding, loadBranding } from './branding';

const route = useRouter();
const isMobile = ref(false);
const adminSidebarOpen = ref(false);
const adminProfileOpen = ref(false);
const adminMenuRef = ref(null);
const { siteName, siteLogoUrl } = useBranding();

const scrollPageToTop = () => {
  window.scrollTo({ top: 0, left: 0, behavior: 'auto' });
  document.documentElement.scrollTop = 0;
  document.body.scrollTop = 0;
  document.querySelectorAll('.main_content_screen').forEach((el) => {
    el.scrollTop = 0;
  });
};

watch(
  () => route.currentRoute.value.fullPath,
  async () => {
    adminSidebarOpen.value = false;
    adminProfileOpen.value = false;
    await nextTick();
    scrollPageToTop();
    requestAnimationFrame(scrollPageToTop);
  }
);

const goAdminProfile = () => {
  adminProfileOpen.value = false;
  route.push('/profile');
};

const handleAdminLogout = () => {
  adminProfileOpen.value = false;
  localStorage.removeItem('access_token');
  localStorage.removeItem('userData');
  localStorage.removeItem('user');
  route.push('/login');
};

const handleOutsideAdminMenu = (e) => {
  if (adminMenuRef.value && !adminMenuRef.value.contains(e.target)) {
    adminProfileOpen.value = false;
  }
};

const isAdminPage = computed(() => {
  return route.currentRoute.value.path.startsWith('/admin');
});

const adminUserName = computed(() => {
  try {
    const raw = localStorage.getItem('userData') || localStorage.getItem('user');
    if (raw) return JSON.parse(raw)?.name || 'Admin';
  } catch (e) {}
  return 'Admin';
});

const adminPageTitle = computed(() => {
  const p = route.currentRoute.value.path;
  const map = {
    '/admin/dashboard': 'Dashboard',
    '/admin/register-request': 'Registration Requests',
    '/admin/money-request': 'Wallet Deposits',
    '/admin/withdrawal-request': 'Withdrawal Requests',
    '/admin/user-management': 'User Management',
    '/admin/segment-requests': 'Segment Requests',
    '/admin/leverage-settings': 'Leverage Settings',
    '/admin/support-settings': 'Support Contacts',
    '/admin/system-settings': 'System Settings',
    '/admin/support-tickets': 'Support Tickets',
    '/admin/analytics': 'Analytics & Reports',
    '/admin/ai-trading': 'AI Trading',
    '/admin/ai-predictions': 'AI Predictions',
    '/admin/ai-trading-session': 'AI Trading Session',
    '/admin/ai-trading-orders': 'Trading Orders',
    '/admin/stock-market': 'Stock Market',
    '/admin/upstox-feed': 'Upstox Feed',
    '/admin/payment-collector': 'Payment Collector',
    '/admin/fund-adjust': 'Fund Adjust',
    '/admin/backup': 'System Backup',
  };
  return map[p] || 'Admin Panel';
});

const layout = computed(() => {  
  return route.currentRoute.value.meta.layout === 'full' ? 'FullLayout' : 'DefaultLayout';
})

// Determine when to show the bottom app bar
const shouldShowAppBar = computed(() => {
  const currentPath = route.currentRoute.value.path;
  
  // Show app bar on employee/user pages, hide on admin and auth pages
  const employeePages = [
    '/user/dashboard',
    '/user/ai-predictions',
    '/user/portfolio',
    '/MoneyRequest',
    '/Withdrawal/Request',
    '/profile',
    '/user/profile',
    '/user/settings',
    '/user/transactions',
    '/user/wallet'
  ];
  
  // Hide on admin and auth pages
  const hideOnPages = [
    '/login',
    '/register', 
    '/forgot-password',
    '/reset-password',
    '/admin'
  ];

  // Full-screen order ticket (Angel/Groww style) — no bottom bar
  if (currentPath.startsWith('/user/option-order')) {
    return false;
  }
  
  // Don't show on admin pages
  if (currentPath.startsWith('/admin')) {
    return false;
  }
  
  // Don't show on auth pages
  if (hideOnPages.some(page => currentPath.startsWith(page))) {
    return false;
  }
  
  // Show on employee pages or any user-related page
  return employeePages.some(page => currentPath.startsWith(page)) || 
         currentPath.startsWith('/user/') ||
         currentPath === '/MoneyRequest' ||
         currentPath === '/Withdrawal/Request' ||
         currentPath === '/profile';
})

// Mobile detection
const checkDeviceType = () => {
  isMobile.value = window.innerWidth <= 768;
};

// Load branding (site name + logo) then bind title
onMounted(() => {
  loadBranding();
  checkDeviceType();
  window.addEventListener('resize', checkDeviceType);
  document.addEventListener('click', handleOutsideAdminMenu);
})

onBeforeUnmount(() => {
  window.removeEventListener('resize', checkDeviceType);
  document.removeEventListener('click', handleOutsideAdminMenu);
})


</script>
<style>
html, body, #app {
  height: 100%;
  margin: 0;
  padding: 0;
  background-color: #f8fafc;
  color: #0f172a;
}

.app {
  display: flex;
  flex-direction: column;
  min-height: 100vh; /* Ensure full viewport height */
  overflow-x: clip; /* Never let any child widen the page horizontally */
}

.main_screen_sidebar_devider {
  flex: 1;
  display: flex;
}

.main_content_screen {
  flex: 1;
  background-color: #f8fafc;
  color: #0f172a;
  padding-bottom: 0; /* Default no padding */
}

/* Admin Sidebar + Topbar Shell */
.gt-admin-topbar {
  position: sticky;
  top: 0;
  margin-left: 248px;
  height: 64px;
  background: #ffffff;
  border-bottom: 1px solid #e5e9f2;
  padding: 0 28px;
  display: flex;
  align-items: center;
  justify-content: space-between;
  z-index: 1000;
}

.gt-topbar-left {
  display: flex;
  align-items: center;
  gap: 12px;
}

.gt-hamburger-btn {
  display: none;
  width: 38px;
  height: 38px;
  border-radius: 10px;
  border: 1px solid #e5e9f2;
  background: #f8fafd;
  color: #1d2438;
  font-size: 16px;
  cursor: pointer;
}

.gt-topbar-title {
  margin: 0;
  font-size: 18.5px;
  font-weight: 800;
  color: #0f172a;
  letter-spacing: -0.02em;
}

.gt-topbar-right {
  display: flex;
  align-items: center;
  gap: 12px;
}

.gt-admin-user-pill {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 5px 14px 5px 6px;
  border-radius: 999px;
  background: #ffffff;
  border: 1.5px solid #e2e8f0;
  box-shadow: 0 2px 8px rgba(15, 23, 42, 0.04);
}

.gt-admin-avatar {
  width: 32px;
  height: 32px;
  border-radius: 50%;
  object-fit: cover;
}

.gt-admin-user-meta {
  display: flex;
  flex-direction: column;
  line-height: 1.15;
}

.gt-admin-user-name {
  font-size: 13px;
  font-weight: 700;
  color: #1d2438;
}

.gt-admin-user-role {
  font-size: 10.5px;
  font-weight: 600;
  color: #64748b;
}

.main_content_screen.with-admin-sidebar {
  margin-left: 248px;
  width: calc(100% - 248px);
  min-height: calc(100vh - 64px);
}

@media (max-width: 960px) {
  .gt-admin-topbar {
    margin-left: 0;
    padding: 0 16px;
  }
  .gt-hamburger-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
  }
  .main_content_screen.with-admin-sidebar {
    margin-left: 0;
    width: 100%;
  }
}

/* Add bottom padding when app bar is visible */
.main_content_screen:has(~ .bottom-app-bar),
.main_content_screen.with-app-bar {
  padding-bottom: 80px;
}

/* Mobile Layout Styles */
.mobile-layout {
  margin-top: 0 !important;
  padding-top: 0 !important;
}

/* Mobile-specific adjustments */
@media (max-width: 768px) {
  .app {
    padding-top: 0;
  }
  
  .main_screen_sidebar_devider {
    margin-top: 0;
    padding-top: 0;
  }
  
  .main_content_screen {
    padding-top: 0;
  }
}
.gt-topbar-right {
  position: relative;
}

.gt-admin-user-pill {
  cursor: pointer;
  transition: background 0.16s ease, border-color 0.16s ease;
}

.gt-admin-user-pill:hover {
  background: #f1f5f9;
  border-color: #cbd5e1;
}

.gt-logo-avatar {
  object-fit: contain !important;
  background: #eff6ff;
  padding: 3px;
}

.gt-admin-chevron {
  font-size: 11px;
  color: #64748b;
  margin-left: 4px;
  transition: transform 0.18s ease;
}

.gt-admin-chevron.is-open {
  transform: rotate(180deg);
}

.gt-admin-dropdown {
  position: absolute;
  top: calc(100% + 8px);
  right: 0;
  min-width: 185px;
  background: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 14px;
  padding: 6px;
  box-shadow: 0 16px 36px rgba(15, 23, 42, 0.14);
  z-index: 1200;
}

.gt-admin-dd-item {
  width: 100%;
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 10px 12px;
  border: none;
  border-radius: 9px;
  background: transparent;
  color: #1e293b;
  font-size: 13.5px;
  font-weight: 600;
  cursor: pointer;
  text-align: left;
  transition: background 0.15s ease, color 0.15s ease;
}

.gt-admin-dd-item:hover {
  background: #eff6ff;
  color: #1d4ed8;
}

.gt-admin-dd-item.is-danger {
  color: #dc2626;
}

.gt-admin-dd-item.is-danger:hover {
  background: #fef2f2;
  color: #b91c1c;
}

.gt-admin-dd-divider {
  height: 1px;
  background: #f1f5f9;
  margin: 4px 6px;
}
</style>
