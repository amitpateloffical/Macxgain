<template>
  <header class="mg-app-header" :class="{ 'header-mobile-hidden': isMobile }">
    <div class="mg-header-inner">
      <!-- Left: Brand -->
      <div
        class="mg-brand"
        @click="storedUser.is_admin ? router.push('/admin/dashboard') : router.push('/user/dashboard')"
      >
        <img :src="siteLogoUrl" :alt="siteName" class="mg-logo" />
        <span class="mg-brand-text">{{ siteName }}</span>
        <span v-if="storedUser.is_admin" class="mg-role-badge">ADMIN</span>
      </div>

      <!-- Center: Quick Admin Nav -->
      <nav v-if="storedUser.is_admin" class="mg-admin-nav">
        <router-link to="/admin/dashboard" class="mg-nav-item" active-class="is-active">
          Dashboard
        </router-link>
        <router-link to="/admin/register-request" class="mg-nav-item" active-class="is-active">
          Register Requests
        </router-link>
        <router-link to="/admin/money-request" class="mg-nav-item" active-class="is-active">
          Wallet
        </router-link>
        <router-link to="/admin/withdrawal-request" class="mg-nav-item" active-class="is-active">
          Withdraw
        </router-link>
        <router-link to="/admin/user-management" class="mg-nav-item" active-class="is-active">
          Users
        </router-link>
        <router-link to="/admin/ai-trading" class="mg-nav-item" active-class="is-active">
          AI Trading
        </router-link>
        <router-link to="/admin/ai-predictions" class="mg-nav-item" active-class="is-active">
          AI Predictions
        </router-link>
      </nav>

      <!-- Right: Actions -->
      <div class="mg-header-right">
        <button class="mg-icon-btn" title="Calendar" type="button">
          <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect width="18" height="18" x="3" y="4" rx="2" ry="2"/><line x1="16" x2="16" y1="2" y2="6"/><line x1="8" x2="8" y1="2" y2="6"/><line x1="3" x2="21" y1="10" y2="10"/></svg>
        </button>

        <button class="mg-icon-btn" title="Notifications" type="button">
          <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/></svg>
        </button>

        <!-- Profile Pill + Dropdown -->
        <div class="mg-profile-wrap" ref="profileMenuRef">
          <button class="mg-profile-pill" @click.stop="profileDropdownOpen = !profileDropdownOpen" type="button">
            <img :src="siteLogoUrl" :alt="siteName" class="mg-avatar-img mg-logo-avatar" />
            <span class="mg-profile-name">{{ storedUser?.name || 'Admin' }}</span>
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m6 9 6 6 6-6"/></svg>
          </button>

          <div v-if="profileDropdownOpen" class="mg-profile-dropdown">
            <button type="button" class="mg-dd-item" @click="goToProfile">
              <i class="fa-regular fa-user"></i>
              <span>Profile</span>
            </button>
            <div class="mg-dd-divider"></div>
            <button type="button" class="mg-dd-item is-danger" @click="handleLogout">
              <i class="fa-solid fa-right-from-bracket"></i>
              <span>Logout</span>
            </button>
          </div>
        </div>

        <!-- Logout -->
        <button class="mg-logout-btn" @click="handleLogout" type="button">
          <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" x2="9" y1="12" y2="12"/></svg>
          <span>Logout</span>
        </button>
      </div>
    </div>

    <!-- Obsidian Slide-Over Drawer -->
    <aside :class="['mg-drawer', { 'is-open': sidebarOpen }]">
      <div class="mg-drawer-head">
        <div class="mg-drawer-user">
          <img :src="siteLogoUrl" :alt="siteName" class="mg-drawer-avatar mg-logo-avatar" />
          <div>
            <h3>{{ storedUser?.name || 'User' }}</h3>
            <div class="mg-drawer-balance">₹{{ storedUser?.total_balance || '0.00' }}</div>
          </div>
        </div>
        <button class="mg-drawer-close" @click="toggleSidebar" aria-label="Close menu">&times;</button>
      </div>

      <ul class="mg-drawer-menu">
        <li>
          <router-link :to="{ name: 'add_money' }" class="mg-drawer-link" @click="toggleSidebar">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M12 8v8"/><path d="M8 12h8"/></svg>
            <span>Add Money</span>
          </router-link>
        </li>
        <li>
          <router-link :to="{ name: 'money_request' }" class="mg-drawer-link" @click="toggleSidebar">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
            <span>Request Add Money</span>
          </router-link>
        </li>
        <li>
          <router-link :to="{ name: 'withdrawal_request_list' }" class="mg-drawer-link" @click="toggleSidebar">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect width="20" height="14" x="2" y="5" rx="2"/><line x1="2" x2="22" y1="10" y2="10"/></svg>
            <span>Withdrawal Request</span>
          </router-link>
        </li>
        <li>
          <router-link :to="{ name: 'profile' }" class="mg-drawer-link" @click="toggleSidebar">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
            <span>Update Profile</span>
          </router-link>
        </li>
      </ul>

      <div class="mg-drawer-foot">
        <button class="mg-drawer-logout" @click="handleLogout">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" x2="9" y1="12" y2="12"/></svg>
          <span>Sign Out</span>
        </button>
      </div>
    </aside>

    <!-- Overlay -->
    <div v-if="sidebarOpen" class="mg-overlay" @click="toggleSidebar"></div>
  </header>
</template>

<script setup>
import { ref, onMounted, onBeforeUnmount } from "vue";
import { useRouter } from "vue-router";
import axios from "@axios";
import { useBranding, loadBranding } from "../../branding";

const { siteName, siteLogoUrl } = useBranding();
loadBranding();

const router = useRouter();
const sidebarOpen = ref(false);
const profileDropdownOpen = ref(false);
const profileMenuRef = ref(null);
const isMobile = ref(false);

const storedUser = ref(JSON.parse(localStorage.getItem("userData")) || {});

const toggleSidebar = () => {
  sidebarOpen.value = !sidebarOpen.value;
};

const goToProfile = () => {
  profileDropdownOpen.value = false;
  router.push("/profile");
};

const handleOutsideProfile = (e) => {
  if (profileMenuRef.value && !profileMenuRef.value.contains(e.target)) {
    profileDropdownOpen.value = false;
  }
};

const handleLogout = () => {
  sidebarOpen.value = false;
  profileDropdownOpen.value = false;
  localStorage.removeItem("userData");
  localStorage.removeItem("access_token");
  router.push({ name: "login" });
};

const checkDeviceType = () => {
  isMobile.value = window.innerWidth <= 768;
};

async function fetchTotalBalance() {
  try {
    if (!storedUser.value?.id) return;
    const res = await axios.post("/total_b", {
      id: storedUser.value.id
    });

    if (res.data && res.data.total_balance !== undefined) {
      storedUser.value.total_balance = res.data.total_balance;
      localStorage.setItem("userData", JSON.stringify(storedUser.value));
    }
  } catch (err) {
    console.error("Error fetching total balance:", err);
  }
}

let intervalId = null;

onMounted(() => {
  checkDeviceType();
  window.addEventListener("resize", checkDeviceType);
  document.addEventListener("click", handleOutsideProfile);
  fetchTotalBalance();
  intervalId = setInterval(fetchTotalBalance, 10000);
});

onBeforeUnmount(() => {
  window.removeEventListener("resize", checkDeviceType);
  document.removeEventListener("click", handleOutsideProfile);
  if (intervalId) clearInterval(intervalId);
});
</script>

<style scoped>
.mg-app-header {
  position: sticky;
  top: 0;
  z-index: 900;
  background: rgba(6, 8, 13, 0.96);
  /* NOTE: no backdrop-filter here; it makes this element the containing block
     for the fixed drawer/overlay and causes horizontal page overflow */
  border-bottom: 1px solid rgba(255, 255, 255, 0.08);
  font-family: "Plus Jakarta Sans", "Fira Sans", -apple-system, BlinkMacSystemFont, sans-serif;
  color: #f8fafc;
}

.mg-app-header *,
.mg-app-header *::before,
.mg-app-header *::after {
  box-sizing: border-box;
}

.header-mobile-hidden {
  display: none !important;
}

.mg-header-inner {
  height: 68px;
  padding: 0 28px;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 20px;
}

/* Brand */
.mg-brand {
  display: inline-flex;
  align-items: center;
  gap: 10px;
  cursor: pointer;
  flex-shrink: 0;
}

.mg-logo {
  height: 40px;
  width: auto;
  max-width: 64px;
  object-fit: contain;
}

.mg-brand-text {
  font-size: 19px;
  font-weight: 800;
  letter-spacing: -0.03em;
  color: #ffffff;
}

.mg-brand-text span {
  color: #00e599;
}

.mg-role-badge {
  font-family: "JetBrains Mono", monospace;
  font-size: 10.5px;
  font-weight: 700;
  letter-spacing: 0.08em;
  padding: 3px 8px;
  border-radius: 6px;
  background: rgba(5, 150, 105, 0.1);
  border: 1px solid rgba(5, 150, 105, 0.28);
  color: #059669;
}

/* Center Admin Nav */
.mg-admin-nav {
  display: flex;
  align-items: center;
  gap: 6px;
}

.mg-nav-item {
  color: #94a3b8;
  text-decoration: none;
  font-size: 13.5px;
  font-weight: 600;
  padding: 8px 14px;
  border-radius: 8px;
  transition: all 0.2s ease;
}

.mg-nav-item:hover {
  color: #ffffff;
  background: rgba(255, 255, 255, 0.05);
}

.mg-nav-item.is-active {
  color: #00e599;
  background: rgba(0, 229, 153, 0.1);
}

/* Right Actions */
.mg-header-right {
  display: flex;
  align-items: center;
  gap: 10px;
}

.mg-icon-btn {
  width: 38px;
  height: 38px;
  border-radius: 10px;
  background: rgba(255, 255, 255, 0.04);
  border: 1px solid rgba(255, 255, 255, 0.08);
  color: #94a3b8;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
  transition: all 0.2s ease;
}

.mg-icon-btn:hover {
  color: #00e599;
  border-color: rgba(0, 229, 153, 0.3);
  background: rgba(0, 229, 153, 0.08);
}

.mg-profile-pill {
  display: inline-flex;
  align-items: center;
  gap: 9px;
  padding: 5px 12px 5px 6px;
  border-radius: 999px;
  background: rgba(255, 255, 255, 0.04);
  border: 1px solid rgba(255, 255, 255, 0.1);
  color: #f8fafc;
  cursor: pointer;
  transition: all 0.2s ease;
}

.mg-profile-pill:hover {
  border-color: rgba(0, 229, 153, 0.35);
  background: rgba(255, 255, 255, 0.08);
}

.mg-avatar-img {
  width: 28px;
  height: 28px;
  border-radius: 50%;
  object-fit: cover;
  border: 1.5px solid #00e599;
}

.mg-profile-name {
  font-size: 13px;
  font-weight: 600;
  color: #1d2438;
  max-width: 120px;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.mg-logout-btn {
  display: inline-flex;
  align-items: center;
  gap: 7px;
  padding: 8px 14px;
  border-radius: 10px;
  background: rgba(244, 63, 94, 0.1);
  border: 1px solid rgba(244, 63, 94, 0.28);
  color: #fb7185;
  font-size: 13px;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.2s ease;
}

.mg-logout-btn:hover {
  background: #f43f5e;
  border-color: #f43f5e;
  color: #ffffff;
}

/* Slide-Over Drawer */
.mg-drawer {
  position: fixed;
  top: 0;
  right: 0;
  width: 300px;
  height: 100vh;
  background: #0c1018;
  border-left: 1px solid rgba(255, 255, 255, 0.1);
  z-index: 1200;
  display: flex;
  flex-direction: column;
  justify-content: space-between;
  padding: 22px;
  /* Hidden off-canvas without affecting layout/scroll width */
  transform: translateX(105%);
  visibility: hidden;
  transition: transform 0.28s ease, visibility 0.28s ease;
  box-shadow: -20px 0 60px rgba(0, 0, 0, 0.6);
}

.mg-drawer.is-open {
  transform: translateX(0);
  visibility: visible;
}

.mg-drawer-head {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  padding-bottom: 18px;
  border-bottom: 1px solid rgba(255, 255, 255, 0.08);
}

.mg-drawer-user {
  display: flex;
  align-items: center;
  gap: 12px;
}

.mg-drawer-avatar {
  width: 46px;
  height: 46px;
  border-radius: 12px;
  object-fit: cover;
  border: 1.5px solid #00e599;
}

.mg-drawer-user h3 {
  font-size: 15px;
  font-weight: 700;
  color: #ffffff;
  margin: 0 0 3px;
}

.mg-drawer-balance {
  font-family: "JetBrains Mono", monospace;
  font-size: 13.5px;
  font-weight: 700;
  color: #00e599;
}

.mg-drawer-close {
  background: transparent;
  border: none;
  color: #94a3b8;
  font-size: 24px;
  line-height: 1;
  cursor: pointer;
  padding: 2px 6px;
}

.mg-drawer-close:hover {
  color: #ffffff;
}

.mg-drawer-menu {
  list-style: none;
  padding: 18px 0;
  margin: 0;
  display: flex;
  flex-direction: column;
  gap: 6px;
  flex: 1;
}

.mg-drawer-link {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 11px 14px;
  border-radius: 10px;
  color: #cbd5e1;
  text-decoration: none;
  font-size: 14px;
  font-weight: 500;
  transition: all 0.2s ease;
}

.mg-drawer-link:hover {
  background: rgba(0, 229, 153, 0.1);
  color: #00e599;
}

.mg-drawer-foot {
  padding-top: 16px;
  border-top: 1px solid rgba(255, 255, 255, 0.08);
}

.mg-drawer-logout {
  width: 100%;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  padding: 11px;
  border-radius: 10px;
  background: rgba(244, 63, 94, 0.12);
  border: 1px solid rgba(244, 63, 94, 0.3);
  color: #fb7185;
  font-size: 14px;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.2s ease;
}

.mg-drawer-logout:hover {
  background: #f43f5e;
  color: #ffffff;
}

.mg-overlay {
  position: fixed;
  inset: 0;
  background: rgba(0, 0, 0, 0.65);
  backdrop-filter: blur(4px);
  z-index: 1100;
}

@media (max-width: 1024px) {
  .mg-admin-nav {
    display: none;
  }
}
.mg-profile-wrap {
  position: relative;
}

.mg-logo-avatar {
  object-fit: contain !important;
  background: #eff6ff;
  padding: 2px;
}

.mg-profile-dropdown {
  position: absolute;
  top: calc(100% + 8px);
  right: 0;
  min-width: 175px;
  background: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 13px;
  padding: 6px;
  box-shadow: 0 16px 36px rgba(15, 23, 42, 0.14);
  z-index: 1200;
}

.mg-dd-item {
  width: 100%;
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 9px 12px;
  border: none;
  border-radius: 8px;
  background: transparent;
  color: #1e293b;
  font-size: 13.5px;
  font-weight: 600;
  cursor: pointer;
  text-align: left;
}

.mg-dd-item:hover {
  background: #eff6ff;
  color: #1d4ed8;
}

.mg-dd-item.is-danger {
  color: #dc2626;
}

.mg-dd-item.is-danger:hover {
  background: #fef2f2;
  color: #b91c1c;
}

.mg-dd-divider {
  height: 1px;
  background: #f1f5f9;
  margin: 4px 6px;
}
</style>
