<template>
  <div class="gt-dash">
    <!-- Top Executive KPI Row -->
    <section class="gt-kpi-grid">
      <div class="gt-kpi-card is-hero" @click="navigateTo('/admin/money-request')">
        <div class="gt-kpi-top">
          <span class="gt-kpi-label">Total Approved Deposits</span>
          <span class="gt-kpi-ico is-solid-blue"><i class="fa-solid fa-indian-rupee-sign"></i></span>
        </div>
        <div class="gt-kpi-val">₹{{ formatNumber(stats.totalDepositAmount) }}</div>
        <div class="gt-kpi-foot">
          <span class="gt-trend is-up">+12.4%</span>
          <span class="gt-kpi-sub">{{ stats.approvedDeposits }} approved • Net ₹{{ formatNumber(netFlow) }}</span>
        </div>
      </div>

      <div class="gt-kpi-card" @click="navigateTo('/admin/user-management')">
        <div class="gt-kpi-top">
          <span class="gt-kpi-label">Total Traders</span>
          <span class="gt-kpi-ico"><i class="fa-solid fa-users"></i></span>
        </div>
        <div class="gt-kpi-val">{{ stats.totalUsers }}</div>
        <div class="gt-kpi-foot">
          <span class="gt-trend is-up">{{ stats.activeUsers }} active</span>
          <span class="gt-kpi-sub">{{ stats.pendingKyc }} KYC pending</span>
        </div>
      </div>

      <div class="gt-kpi-card" @click="navigateTo('/admin/money-request')">
        <div class="gt-kpi-top">
          <span class="gt-kpi-label">Pending Deposits</span>
          <span class="gt-kpi-ico"><i class="fa-solid fa-wallet"></i></span>
        </div>
        <div class="gt-kpi-val">{{ stats.pendingDeposits }}</div>
        <div class="gt-kpi-foot">
          <span class="gt-trend is-blue">Awaiting review</span>
          <span class="gt-kpi-sub">₹{{ formatNumber(stats.pendingDepositAmount) }}</span>
        </div>
      </div>

      <div class="gt-kpi-card" @click="navigateTo('/admin/withdrawal-request')">
        <div class="gt-kpi-top">
          <span class="gt-kpi-label">Pending Withdrawals</span>
          <span class="gt-kpi-ico"><i class="fa-solid fa-money-bill-transfer"></i></span>
        </div>
        <div class="gt-kpi-val">{{ stats.pendingWithdrawals }}</div>
        <div class="gt-kpi-foot">
          <span class="gt-trend is-amber">Action needed</span>
          <span class="gt-kpi-sub">₹{{ formatNumber(stats.pendingWithdrawalAmount) }}</span>
        </div>
      </div>
    </section>

    <!-- Middle Row: Cashflow Chart + KYC Gauge + Fund Flow Donut -->
    <section class="gt-analytics-row">
      <!-- 1. Revenue & Cashflow Analytics -->
      <div class="gt-panel gt-chart-panel">
        <div class="gt-panel-head">
          <div>
            <h2 class="gt-panel-title">Cashflow &amp; Deposit Analytics</h2>
            <div class="gt-legend">
              <span class="gt-leg-item"><i class="gt-dot is-blue"></i> Deposits</span>
              <span class="gt-leg-item"><i class="gt-dot is-sky"></i> Withdrawals</span>
            </div>
          </div>
          <div class="gt-range-tabs">
            <button type="button" :class="['gt-rtab', { active: chartRange === '7D' }]" @click="chartRange = '7D'">7 Days</button>
            <button type="button" :class="['gt-rtab', { active: chartRange === '30D' }]" @click="chartRange = '30D'">30 Days</button>
          </div>
        </div>

        <div class="gt-chart-wrap">
          <div class="gt-peak-badge">
            <span>Peak Inflow</span>
            <strong>₹{{ formatNumber(Math.max(stats.totalDepositAmount, 50000)) }}</strong>
          </div>
          <svg viewBox="0 0 600 190" class="gt-svg-chart" preserveAspectRatio="none">
            <defs>
              <linearGradient id="gtBlueFill" x1="0" y1="0" x2="0" y2="1">
                <stop offset="0%" stop-color="#2563eb" stop-opacity="0.24" />
                <stop offset="100%" stop-color="#2563eb" stop-opacity="0.01" />
              </linearGradient>
            </defs>
            <line x1="0" y1="30" x2="600" y2="30" stroke="#f1f5f9" stroke-width="1" />
            <line x1="0" y1="78" x2="600" y2="78" stroke="#f1f5f9" stroke-width="1" />
            <line x1="0" y1="126" x2="600" y2="126" stroke="#f1f5f9" stroke-width="1" />
            <line x1="0" y1="174" x2="600" y2="174" stroke="#e2e8f0" stroke-width="1" />
            <path :d="areaPath" fill="url(#gtBlueFill)" />
            <path :d="linePath" fill="none" stroke="#2563eb" stroke-width="3" stroke-linecap="round" />
            <path :d="wdPath" fill="none" stroke="#60a5fa" stroke-width="2.2" stroke-dasharray="6 6" stroke-linecap="round" />
            <circle cx="350" :cy="chartRange === '7D' ? 46 : 58" r="6" fill="#ffffff" stroke="#2563eb" stroke-width="3" />
          </svg>
          <div class="gt-chart-days">
            <span v-for="d in chartLabels" :key="d">{{ d }}</span>
          </div>
        </div>
      </div>

      <!-- 2. KYC & Verification Target Gauge -->
      <div class="gt-panel gt-gauge-panel">
        <div class="gt-panel-head">
          <h2 class="gt-panel-title">KYC &amp; Onboarding</h2>
          <button class="gt-link-btn" type="button" @click="navigateTo('/admin/user-management')">Manage →</button>
        </div>

        <div class="gt-gauge-wrap">
          <svg viewBox="0 0 220 125" class="gt-gauge-svg">
            <path d="M 20 110 A 90 90 0 0 1 200 110" fill="none" stroke="#e2e8f0" stroke-width="18" stroke-linecap="round" />
            <path
              d="M 20 110 A 90 90 0 0 1 200 110"
              fill="none"
              stroke="#2563eb"
              stroke-width="18"
              stroke-linecap="round"
              :stroke-dasharray="283"
              :stroke-dashoffset="283 - (283 * activePercent) / 100"
            />
          </svg>
          <div class="gt-gauge-center">
            <div class="gt-gauge-pct">{{ activePercent }}%</div>
            <div class="gt-gauge-lbl">Active Rate</div>
          </div>
        </div>

        <div class="gt-gauge-stats">
          <div class="gt-mini-box">
            <span>Approved</span>
            <strong>{{ stats.activeUsers }}</strong>
          </div>
          <div class="gt-mini-box is-tint">
            <span>Pending KYC</span>
            <strong>{{ stats.pendingKyc }}</strong>
          </div>
        </div>
      </div>

      <!-- 3. Fund Flow Donut Chart -->
      <div class="gt-panel gt-donut-panel">
        <div class="gt-panel-head">
          <h2 class="gt-panel-title">Fund Distribution</h2>
          <button class="gt-link-btn" type="button" @click="navigateTo('/admin/analytics')">See All</button>
        </div>

        <div class="gt-donut-wrap">
          <svg viewBox="0 0 160 160" class="gt-donut-svg">
            <circle cx="80" cy="80" r="60" fill="none" stroke="#e2e8f0" stroke-width="18" />
            <circle
              cx="80" cy="80" r="60" fill="none" stroke="#2563eb" stroke-width="18"
              :stroke-dasharray="`${donutSegments.dep} 377`" stroke-dashoffset="0"
              transform="rotate(-90 80 80)"
            />
            <circle
              cx="80" cy="80" r="60" fill="none" stroke="#60a5fa" stroke-width="18"
              :stroke-dasharray="`${donutSegments.pend} 377`" :stroke-dashoffset="`-${donutSegments.dep}`"
              transform="rotate(-90 80 80)"
            />
            <circle
              cx="80" cy="80" r="60" fill="none" stroke="#93c5fd" stroke-width="18"
              :stroke-dasharray="`${donutSegments.wd} 377`" :stroke-dashoffset="`-${donutSegments.dep + donutSegments.pend}`"
              transform="rotate(-90 80 80)"
            />
          </svg>
          <div class="gt-donut-center">
            <span>Total Volume</span>
            <strong>₹{{ formatCompact(totalVolume) }}</strong>
          </div>
        </div>

        <div class="gt-donut-legend">
          <div class="gt-dl-row">
            <span><i class="gt-dot is-blue"></i> Approved Deposits</span>
            <strong>₹{{ formatNumber(stats.totalDepositAmount) }}</strong>
          </div>
          <div class="gt-dl-row">
            <span><i class="gt-dot is-sky"></i> Pending Deposits</span>
            <strong>₹{{ formatNumber(stats.pendingDepositAmount) }}</strong>
          </div>
          <div class="gt-dl-row">
            <span><i class="gt-dot is-pale"></i> Withdrawals</span>
            <strong>₹{{ formatNumber(stats.totalWithdrawalAmount) }}</strong>
          </div>
        </div>
      </div>
    </section>

    <!-- Bottom Row: Trader Funnel + Recent Pending Actions -->
    <section class="gt-bottom-grid">
      <!-- Trader Conversion Funnel -->
      <div class="gt-panel">
        <div class="gt-panel-head">
          <div>
            <h2 class="gt-panel-title">Trader Conversion Funnel</h2>
            <span class="gt-sec-sub">Signup to funded account progression</span>
          </div>
          <span class="gt-pill-soft">Live Snapshot</span>
        </div>

        <div class="gt-funnel-grid">
          <div v-for="step in funnelSteps" :key="step.label" class="gt-funnel-col">
            <div class="gt-funnel-meta">
              <span class="gt-funnel-lbl">{{ step.label }}</span>
              <strong class="gt-funnel-num">{{ step.count }}</strong>
              <span class="gt-funnel-pct">{{ step.pct }}%</span>
            </div>
            <div class="gt-funnel-bar-track">
              <div class="gt-funnel-bar" :style="{ height: Math.max(step.pct, 18) + '%', background: step.color }"></div>
            </div>
          </div>
        </div>
      </div>

      <!-- Pending Action Queue -->
      <div class="gt-panel">
        <div class="gt-panel-head">
          <div>
            <h2 class="gt-panel-title">Pending Action Queue</h2>
            <span class="gt-sec-sub">Latest requests awaiting admin review</span>
          </div>
          <button class="gt-link-btn" type="button" @click="navigateTo('/admin/money-request')">Open Queue →</button>
        </div>

        <div v-if="pendingQueue.length" class="gt-queue-list">
          <div
            v-for="item in pendingQueue"
            :key="item.key"
            class="gt-queue-item"
            @click="navigateTo(item.route)"
          >
            <div class="gt-q-ico" :class="item.kind">
              <i :class="item.icon"></i>
            </div>
            <div class="gt-q-body">
              <div class="gt-q-title">{{ item.title }}</div>
              <div class="gt-q-sub">{{ item.sub }}</div>
            </div>
            <div class="gt-q-right">
              <strong class="gt-q-amt">₹{{ formatNumber(item.amount) }}</strong>
              <span class="gt-q-tag">Pending</span>
            </div>
          </div>
        </div>
        <div v-else class="gt-empty-queue">
          <i class="fa-solid fa-circle-check"></i>
          <span>All caught up! No pending requests right now.</span>
        </div>
      </div>
    </section>

    <!-- Quick Access Modules -->
    <section class="gt-modules-section">
      <div class="gt-sec-head">
        <h2 class="gt-panel-title">Quick Modules</h2>
        <span class="gt-sec-sub">Jump directly to any admin tool</span>
      </div>

      <div class="gt-modules-grid">
        <div
          v-for="mod in modules"
          :key="mod.path"
          class="gt-mod-card"
          @click="navigateTo(mod.path)"
        >
          <div class="gt-mod-ico"><i :class="mod.icon"></i></div>
          <div class="gt-mod-body">
            <h3>{{ mod.title }}</h3>
            <p>{{ mod.desc }}</p>
          </div>
          <i class="fa-solid fa-chevron-right gt-mod-arrow"></i>
        </div>
      </div>
    </section>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue';
import { useRouter } from 'vue-router';

const router = useRouter();
const navigateTo = (path) => router.push(path);
const chartRange = ref('7D');

const stats = ref({
  totalUsers: 0,
  activeUsers: 0,
  pendingUsers: 0,
  pendingKyc: 0,
  kycApproved: 0,
  totalDepositAmount: 0,
  approvedDeposits: 0,
  pendingDeposits: 0,
  pendingDepositAmount: 0,
  totalWithdrawalAmount: 0,
  pendingWithdrawals: 0,
  pendingWithdrawalAmount: 0,
});

const pendingQueue = ref([]);

const netFlow = computed(() => Math.max(0, stats.value.totalDepositAmount - stats.value.totalWithdrawalAmount));
const totalVolume = computed(() => stats.value.totalDepositAmount + stats.value.pendingDepositAmount + stats.value.totalWithdrawalAmount);

const activePercent = computed(() => {
  if (!stats.value.totalUsers) return 0;
  return Math.round((stats.value.activeUsers / stats.value.totalUsers) * 100);
});

const donutSegments = computed(() => {
  const tot = totalVolume.value || 1;
  const circ = 377;
  return {
    dep: Math.round((stats.value.totalDepositAmount / tot) * circ),
    pend: Math.round((stats.value.pendingDepositAmount / tot) * circ),
    wd: Math.round((stats.value.totalWithdrawalAmount / tot) * circ),
  };
});

const funnelSteps = computed(() => {
  const total = Math.max(stats.value.totalUsers, 1);
  return [
    { label: 'Registered', count: stats.value.totalUsers, pct: 100, color: '#dbeafe' },
    { label: 'Active', count: stats.value.activeUsers, pct: Math.round((stats.value.activeUsers / total) * 100), color: '#bfdbfe' },
    { label: 'KYC Approved', count: stats.value.kycApproved, pct: Math.round((stats.value.kycApproved / total) * 100), color: '#93c5fd' },
    { label: 'Funded', count: stats.value.approvedDeposits, pct: Math.min(100, Math.round((stats.value.approvedDeposits / total) * 100)), color: '#3b82f6' },
    { label: 'Payouts', count: stats.value.pendingWithdrawals, pct: Math.min(100, Math.round((stats.value.pendingWithdrawals / total) * 100)), color: '#2563eb' },
  ];
});

const chartLabels = computed(() =>
  chartRange.value === '7D'
    ? ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun']
    : ['W1', 'W2', 'W3', 'W4', 'W5', 'W6', 'Now']
);

const linePath = computed(() =>
  chartRange.value === '7D'
    ? 'M 0 135 C 70 112, 110 120, 170 90 C 230 62, 290 80, 350 46 C 410 22, 470 68, 530 44 L 600 58'
    : 'M 0 148 C 80 132, 140 105, 210 92 C 280 78, 300 72, 350 58 C 420 40, 490 52, 540 36 L 600 42'
);

const areaPath = computed(() => `${linePath.value} L 600 174 L 0 174 Z`);

const wdPath = computed(() =>
  chartRange.value === '7D'
    ? 'M 0 158 C 80 144, 140 152, 210 128 C 280 106, 330 134, 410 112 C 480 94, 540 122, 600 108'
    : 'M 0 162 C 90 152, 160 138, 240 130 C 310 122, 380 116, 460 108 C 520 102, 560 98, 600 94'
);

const formatNumber = (n) => Number(n || 0).toLocaleString('en-IN');
const formatCompact = (n) => {
  const num = Number(n || 0);
  if (num >= 100000) return (num / 100000).toFixed(1) + 'L';
  if (num >= 1000) return (num / 1000).toFixed(1) + 'K';
  return num.toString();
};

const modules = [
  { path: '/admin/register-request', title: 'Register Requests', desc: 'Approve new trader signups', icon: 'fa-solid fa-user-check' },
  { path: '/admin/money-request', title: 'Wallet Deposits', desc: 'Verify & approve UPI/bank deposits', icon: 'fa-solid fa-wallet' },
  { path: '/admin/withdrawal-request', title: 'Withdrawals', desc: 'Process trader payout requests', icon: 'fa-solid fa-money-bill-transfer' },
  { path: '/admin/user-management', title: 'User Management', desc: 'Manage accounts & KYC approval', icon: 'fa-solid fa-users' },
  { path: '/admin/analytics', title: 'Analytics & Reports', desc: 'View platform performance reports', icon: 'fa-solid fa-chart-line' },
  { path: '/admin/ai-trading', title: 'AI Trading', desc: 'Monitor live AI trading orders', icon: 'fa-solid fa-robot' },
  { path: '/admin/payment-collector', title: 'Payment Collector', desc: 'Manage bank & UPI accounts', icon: 'fa-solid fa-building-columns' },
  { path: '/admin/stock-market', title: 'Stock Market', desc: 'Live NSE indices & stock prices', icon: 'fa-solid fa-arrow-trend-up' },
  { path: '/admin/fund-adjust', title: 'Fund Adjust', desc: 'Credit, debit or bonus adjustments', icon: 'fa-solid fa-sliders' },
  { path: '/admin/backup', title: 'System Backup', desc: 'Database backups & recovery', icon: 'fa-solid fa-database' },
];

const loadDashboardStats = async () => {
  const token = localStorage.getItem('access_token');
  const headers = { Authorization: `Bearer ${token}`, Accept: 'application/json' };

  try {
    const [uRes, dRes, wRes] = await Promise.all([
      fetch('/api/users', { headers }).then((r) => r.json()).catch(() => null),
      fetch('/api/money-requests', { headers }).then((r) => r.json()).catch(() => null),
      fetch('/api/withdrawal-request', { headers }).then((r) => r.json()).catch(() => null),
    ]);

    const usersList = Array.isArray(uRes?.data) ? uRes.data : (Array.isArray(uRes) ? uRes : []);
    if (usersList.length) {
      stats.value.totalUsers = usersList.length;
      stats.value.activeUsers = usersList.filter((u) => u.status === 'A' || u.status === 'active').length;
      stats.value.pendingUsers = usersList.filter((u) => u.status === 'I' || u.status === 'inactive').length;
      stats.value.kycApproved = usersList.filter((u) => u.kyc_status === 'approved' || u.is_admin).length;
      stats.value.pendingKyc = usersList.filter((u) => !u.is_admin && u.kyc_status !== 'approved').length;
    }

    const queue = [];

    const depList = Array.isArray(dRes?.data) ? dRes.data : (Array.isArray(dRes) ? dRes : []);
    if (depList.length) {
      const approved = depList.filter((d) => String(d.status).toLowerCase() === 'approved');
      const pending = depList.filter((d) => String(d.status).toLowerCase() === 'pending');
      stats.value.approvedDeposits = approved.length;
      stats.value.totalDepositAmount = approved.reduce((s, d) => s + Number(d.amount || 0), 0);
      stats.value.pendingDeposits = pending.length;
      stats.value.pendingDepositAmount = pending.reduce((s, d) => s + Number(d.amount || 0), 0);

      pending.slice(0, 3).forEach((d) => {
        queue.push({
          key: 'dep-' + d.id,
          kind: 'is-dep',
          icon: 'fa-solid fa-arrow-down',
          title: d.user?.name || d.request_by_name || `Deposit #${d.id}`,
          sub: 'Wallet Deposit Request',
          amount: d.amount,
          route: '/admin/money-request',
        });
      });
    }

    const wdList = Array.isArray(wRes?.data) ? wRes.data : (Array.isArray(wRes) ? wRes : []);
    if (wdList.length) {
      const approvedW = wdList.filter((w) => String(w.status).toLowerCase() === 'approved');
      const pendingW = wdList.filter((w) => String(w.status).toLowerCase() === 'pending');
      stats.value.totalWithdrawalAmount = approvedW.reduce((s, w) => s + Number(w.amount || 0), 0);
      stats.value.pendingWithdrawals = pendingW.length;
      stats.value.pendingWithdrawalAmount = pendingW.reduce((s, w) => s + Number(w.amount || 0), 0);

      pendingW.slice(0, 2).forEach((w) => {
        queue.push({
          key: 'wd-' + w.id,
          kind: 'is-wd',
          icon: 'fa-solid fa-arrow-up',
          title: w.user?.name || w.request_by_name || `Withdrawal #${w.id}`,
          sub: w.description || 'Bank Payout Request',
          amount: w.amount,
          route: '/admin/withdrawal-request',
        });
      });
    }

    pendingQueue.value = queue.slice(0, 5);
  } catch (e) {
    // keep defaults
  }
};

onMounted(loadDashboardStats);
</script>

<style scoped>
.gt-dash {
  padding: 24px 28px 40px;
  background: #f4f7fc;
  min-height: calc(100vh - 64px);
  display: flex;
  flex-direction: column;
  gap: 20px;
}

/* KPI Row */
.gt-kpi-grid {
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  gap: 16px;
}

.gt-kpi-card {
  background: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 16px;
  padding: 18px 20px;
  cursor: pointer;
  transition: transform 0.16s ease, box-shadow 0.16s ease, border-color 0.16s ease;
}

.gt-kpi-card:hover {
  transform: translateY(-2px);
  border-color: #93c5fd;
  box-shadow: 0 10px 24px rgba(37, 99, 235, 0.08);
}

.gt-kpi-card.is-hero {
  background: linear-gradient(135deg, #eff6ff 0%, #dbeafe 100%);
  border-color: #bfdbfe;
}

.gt-kpi-top {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 10px;
}

.gt-kpi-label {
  font-size: 13px;
  font-weight: 600;
  color: #475569;
}

.gt-kpi-ico {
  width: 36px;
  height: 36px;
  border-radius: 10px;
  background: #eff6ff;
  color: #2563eb;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  font-size: 15px;
}

.gt-kpi-ico.is-solid-blue {
  background: #2563eb;
  color: #ffffff;
  box-shadow: 0 6px 14px rgba(37, 99, 235, 0.28);
}

.gt-kpi-val {
  font-size: 26px;
  font-weight: 800;
  color: #0f172a;
  letter-spacing: -0.02em;
  margin-bottom: 8px;
}

.gt-kpi-foot {
  display: flex;
  align-items: center;
  gap: 8px;
  font-size: 12px;
  flex-wrap: wrap;
}

.gt-trend {
  padding: 2px 8px;
  border-radius: 999px;
  font-weight: 700;
  font-size: 11px;
}

.gt-trend.is-up { background: #dcfce7; color: #15803d; }
.gt-trend.is-blue { background: #dbeafe; color: #1d4ed8; }
.gt-trend.is-amber { background: #fef3c7; color: #b45309; }

.gt-kpi-sub { color: #64748b; font-weight: 500; }

/* Middle 3-col Analytics Row */
.gt-analytics-row {
  display: grid;
  grid-template-columns: 1.5fr 1fr 1fr;
  gap: 16px;
}

.gt-panel {
  background: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 16px;
  padding: 20px;
}

.gt-panel-head {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  margin-bottom: 14px;
  gap: 10px;
}

.gt-panel-title {
  margin: 0;
  font-size: 15.5px;
  font-weight: 700;
  color: #0f172a;
}

.gt-legend {
  display: flex;
  gap: 14px;
  margin-top: 6px;
  font-size: 12px;
  color: #64748b;
}

.gt-leg-item { display: inline-flex; align-items: center; gap: 6px; }
.gt-dot { width: 8px; height: 8px; border-radius: 50%; display: inline-block; }
.gt-dot.is-blue { background: #2563eb; }
.gt-dot.is-sky { background: #60a5fa; }
.gt-dot.is-pale { background: #93c5fd; }

.gt-range-tabs {
  display: inline-flex;
  background: #f1f5f9;
  padding: 3px;
  border-radius: 8px;
}

.gt-rtab {
  border: none;
  background: transparent;
  padding: 4px 10px;
  border-radius: 6px;
  font-size: 11.5px;
  font-weight: 600;
  color: #64748b;
  cursor: pointer;
}

.gt-rtab.active {
  background: #2563eb;
  color: #ffffff;
}

.gt-chart-wrap { position: relative; width: 100%; }

.gt-peak-badge {
  position: absolute;
  top: 2px;
  left: 52%;
  transform: translateX(-50%);
  background: #ffffff;
  border: 1px solid #dbeafe;
  box-shadow: 0 6px 16px rgba(37, 99, 235, 0.12);
  border-radius: 8px;
  padding: 4px 10px;
  text-align: center;
  line-height: 1.2;
}

.gt-peak-badge span { display: block; font-size: 10px; color: #64748b; font-weight: 600; }
.gt-peak-badge strong { font-size: 12.5px; color: #1d4ed8; font-weight: 800; }

.gt-svg-chart { width: 100%; height: 180px; display: block; }

.gt-chart-days {
  display: flex;
  justify-content: space-between;
  padding-top: 6px;
  font-size: 11.5px;
  color: #94a3b8;
  font-weight: 600;
}

/* Gauge */
.gt-gauge-panel { display: flex; flex-direction: column; justify-content: space-between; }
.gt-link-btn { background: transparent; border: none; color: #2563eb; font-size: 12.5px; font-weight: 600; cursor: pointer; }
.gt-gauge-wrap { position: relative; display: flex; justify-content: center; align-items: center; margin: 4px 0 12px; }
.gt-gauge-svg { width: 190px; height: 110px; }
.gt-gauge-center { position: absolute; bottom: 8px; text-align: center; }
.gt-gauge-pct { font-size: 26px; font-weight: 800; color: #0f172a; line-height: 1; }
.gt-gauge-lbl { font-size: 11.5px; color: #64748b; font-weight: 600; margin-top: 4px; }
.gt-gauge-stats { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
.gt-mini-box { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 10px; text-align: center; }
.gt-mini-box.is-tint { background: #eff6ff; border-color: #bfdbfe; }
.gt-mini-box span { display: block; font-size: 11px; color: #64748b; font-weight: 600; }
.gt-mini-box strong { font-size: 17px; font-weight: 800; color: #0f172a; }

/* Donut */
.gt-donut-wrap { position: relative; display: flex; justify-content: center; align-items: center; margin: 4px 0 12px; }
.gt-donut-svg { width: 145px; height: 145px; }
.gt-donut-center { position: absolute; text-align: center; line-height: 1.2; }
.gt-donut-center span { display: block; font-size: 10.5px; color: #64748b; font-weight: 600; }
.gt-donut-center strong { font-size: 18px; font-weight: 800; color: #0f172a; }
.gt-donut-legend { display: flex; flex-direction: column; gap: 7px; }
.gt-dl-row { display: flex; justify-content: space-between; align-items: center; font-size: 12px; color: #475569; }
.gt-dl-row span { display: inline-flex; align-items: center; gap: 6px; }
.gt-dl-row strong { color: #0f172a; font-weight: 700; }

/* Bottom 2-col Row */
.gt-bottom-grid {
  display: grid;
  grid-template-columns: 1.2fr 1fr;
  gap: 16px;
}

.gt-pill-soft {
  background: #eff6ff;
  color: #1d4ed8;
  font-size: 11.5px;
  font-weight: 700;
  padding: 4px 10px;
  border-radius: 999px;
}

.gt-funnel-grid {
  display: grid;
  grid-template-columns: repeat(5, 1fr);
  gap: 12px;
  align-items: end;
  padding-top: 8px;
}

.gt-funnel-col {
  display: flex;
  flex-direction: column;
  gap: 10px;
}

.gt-funnel-meta {
  display: flex;
  flex-direction: column;
  gap: 2px;
}

.gt-funnel-lbl { font-size: 11.5px; color: #64748b; font-weight: 600; }
.gt-funnel-num { font-size: 18px; font-weight: 800; color: #0f172a; }
.gt-funnel-pct { font-size: 11px; font-weight: 700; color: #2563eb; }

.gt-funnel-bar-track {
  height: 110px;
  background: #f8fafc;
  border-radius: 10px;
  display: flex;
  align-items: flex-end;
  overflow: hidden;
}

.gt-funnel-bar {
  width: 100%;
  border-radius: 10px 10px 0 0;
  transition: height 0.4s ease;
}

/* Queue */
.gt-queue-list { display: flex; flex-direction: column; gap: 10px; }

.gt-queue-item {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 11px 12px;
  border-radius: 12px;
  background: #f8fafc;
  border: 1px solid #e2e8f0;
  cursor: pointer;
  transition: all 0.16s ease;
}

.gt-queue-item:hover {
  border-color: #93c5fd;
  background: #eff6ff;
}

.gt-q-ico {
  width: 34px;
  height: 34px;
  border-radius: 9px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  font-size: 13px;
  flex-shrink: 0;
}

.gt-q-ico.is-dep { background: #dbeafe; color: #1d4ed8; }
.gt-q-ico.is-wd { background: #fef3c7; color: #b45309; }

.gt-q-body { flex: 1; min-width: 0; }
.gt-q-title { font-size: 13.5px; font-weight: 700; color: #0f172a; }
.gt-q-sub { font-size: 11.5px; color: #64748b; }

.gt-q-right { text-align: right; }
.gt-q-amt { display: block; font-size: 13.5px; font-weight: 800; color: #0f172a; }
.gt-q-tag { font-size: 10.5px; font-weight: 700; color: #b45309; background: #fef3c7; padding: 2px 7px; border-radius: 999px; }

.gt-empty-queue {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  padding: 36px 16px;
  color: #059669;
  font-weight: 600;
  font-size: 13.5px;
}

/* Modules Grid */
.gt-sec-head { display: flex; align-items: baseline; justify-content: space-between; margin-bottom: 12px; }
.gt-sec-sub { font-size: 12.5px; color: #64748b; }

.gt-modules-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(230px, 1fr));
  gap: 12px;
}

.gt-mod-card {
  background: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 14px;
  padding: 14px 15px;
  display: flex;
  align-items: center;
  gap: 12px;
  cursor: pointer;
  transition: all 0.16s ease;
}

.gt-mod-card:hover {
  border-color: #3b82f6;
  background: #f8fbff;
  transform: translateY(-2px);
  box-shadow: 0 8px 20px rgba(37, 99, 235, 0.08);
}

.gt-mod-ico {
  width: 38px;
  height: 38px;
  border-radius: 10px;
  background: #eff6ff;
  color: #2563eb;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  font-size: 15px;
  flex-shrink: 0;
}

.gt-mod-body { flex: 1; min-width: 0; }
.gt-mod-body h3 { margin: 0 0 2px; font-size: 13.5px; font-weight: 700; color: #0f172a; }
.gt-mod-body p { margin: 0; font-size: 11.5px; color: #64748b; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.gt-mod-arrow { color: #cbd5e1; font-size: 12px; }
.gt-mod-card:hover .gt-mod-arrow { color: #2563eb; }

@media (max-width: 1200px) {
  .gt-kpi-grid { grid-template-columns: repeat(2, 1fr); }
  .gt-analytics-row { grid-template-columns: 1fr; }
  .gt-bottom-grid { grid-template-columns: 1fr; }
}

@media (max-width: 600px) {
  .gt-dash { padding: 16px; }
  .gt-kpi-grid { grid-template-columns: 1fr; }
  .gt-funnel-grid { grid-template-columns: repeat(3, 1fr); }
}
</style>
