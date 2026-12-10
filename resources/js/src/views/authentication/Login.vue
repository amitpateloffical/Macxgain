<template>
  <div class="mg-auth-page">
    <!-- Ambient Background (Matches Home Page) -->
    <div class="mg-bg" aria-hidden="true">
      <div class="mg-grid"></div>
      <div class="mg-glow mg-glow-1"></div>
      <div class="mg-glow mg-glow-2"></div>
    </div>

    <div class="mg-auth-shell">
      <!-- Left Institutional Brand Panel -->
      <aside class="mg-auth-aside">
        <a href="/" class="mg-back-link">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m12 19-7-7 7-7"/><path d="M19 12H5"/></svg>
          Back to Home
        </a>

        <div class="mg-aside-body">
          <a href="/" class="mg-brand">
            <img src="../assest/img/logo.png" alt="Macxgain" class="mg-logo" />
            <span class="mg-brand-text">Macx<span>gain</span></span>
          </a>

          <div class="mg-pill">
            <span class="mg-pulse-dot"></span>
            <span>AI Execution Engine v3.2</span>
          </div>

          <h1 class="mg-aside-title">
            Welcome back to your
            <span class="mg-gradient-text">Trading Terminal</span>
          </h1>
          <p class="mg-aside-sub">
            Access live NSE &amp; F&amp;O feeds, real-time AI breakout signals, and automated risk controls from one unified workspace.
          </p>

          <div class="mg-aside-features">
            <div class="mg-af-item">
              <span class="mg-af-icon">✦</span>
              <div>
                <strong>95.8% AI Signal Accuracy</strong>
                <span>Multi-timeframe breakout &amp; OI alerts</span>
              </div>
            </div>
            <div class="mg-af-item">
              <span class="mg-af-icon">⚡</span>
              <div>
                <strong>&lt;12ms Order Execution</strong>
                <span>Built for high-velocity intraday &amp; F&amp;O</span>
              </div>
            </div>
            <div class="mg-af-item">
              <span class="mg-af-icon">🛡</span>
              <div>
                <strong>256-Bit Encrypted Sessions</strong>
                <span>Protected wallet &amp; instant bank settlements</span>
              </div>
            </div>
          </div>

          <!-- Compact Market Snapshot -->
          <div class="mg-mini-market">
            <div class="mg-mm-row">
              <span>NIFTY 50</span>
              <strong class="mg-mono">24,685.40</strong>
              <span class="mg-mono is-up">+0.84%</span>
            </div>
            <div class="mg-mm-row">
              <span>BANKNIFTY</span>
              <strong class="mg-mono">52,410.15</strong>
              <span class="mg-mono is-up">+1.12%</span>
            </div>
          </div>
        </div>

        <div class="mg-aside-foot">
          © {{ new Date().getFullYear() }} Macxgain • Institutional Trading Workspace
        </div>
      </aside>

      <!-- Right Auth Form Card -->
      <main class="mg-auth-main">
        <div class="mg-auth-card">
          <div class="mg-mobile-brand">
            <a href="/" class="mg-brand">
              <img src="../assest/img/logo.png" alt="Macxgain" class="mg-logo" />
              <span class="mg-brand-text">Macx<span>gain</span></span>
            </a>
            <a href="/" class="mg-back-link">← Home</a>
          </div>

          <div class="mg-card-head">
            <h2>Sign in to Macxgain</h2>
            <p>Enter your credentials to access your dashboard</p>
          </div>

          <form @submit.prevent="login" class="mg-form">
            <!-- Email -->
            <div class="mg-field">
              <label for="email" class="mg-label">Email Address</label>
              <div class="mg-input-wrap">
                <svg class="mg-input-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect width="20" height="16" x="2" y="4" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/></svg>
                <input
                  id="email"
                  type="email"
                  v-model="formData.email"
                  required
                  autocomplete="email"
                  placeholder="name@example.com"
                  class="mg-input"
                  :class="{ 'is-error': formData.errorMessage && !formData.email }"
                />
              </div>
            </div>

            <!-- Password -->
            <div class="mg-field">
              <div class="mg-label-row">
                <label for="password" class="mg-label">Password</label>
                <router-link to="/forgot-password" class="mg-link-sm">Forgot password?</router-link>
              </div>
              <div class="mg-input-wrap">
                <svg class="mg-input-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect width="18" height="11" x="3" y="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                <input
                  id="password"
                  :type="formData.showPassword ? 'text' : 'password'"
                  v-model="formData.password"
                  required
                  autocomplete="current-password"
                  placeholder="Enter your password"
                  class="mg-input mg-input-has-right"
                  :class="{ 'is-error': formData.errorMessage && !formData.password }"
                />
                <button
                  type="button"
                  @click="formData.showPassword = !formData.showPassword"
                  class="mg-eye-btn"
                  :aria-label="formData.showPassword ? 'Hide password' : 'Show password'"
                >
                  <svg v-if="!formData.showPassword" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                  <svg v-else width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M9.88 9.88a3 3 0 1 0 4.24 4.24"/><path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c7 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68"/><path d="M6.61 6.61A13.526 13.526 0 0 0 2 12s3 7 10 7a9.74 9.74 0 0 0 5.39-1.61"/><line x1="2" x2="22" y1="2" y2="22"/></svg>
                </button>
              </div>
            </div>

            <!-- Remember me -->
            <div class="mg-options">
              <label class="mg-check">
                <input type="checkbox" v-model="formData.status" />
                <span class="mg-check-box"></span>
                <span>Remember my credentials</span>
              </label>
            </div>

            <!-- Error Banner -->
            <div v-if="formData.errorMessage" class="mg-error-box">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" x2="12" y1="8" y2="12"/><line x1="12" x2="12.01" y1="16" y2="16"/></svg>
              <span>{{ formData.errorMessage }}</span>
            </div>

            <!-- Submit -->
            <button type="submit" class="mg-submit-btn" :disabled="formData.loader">
              <span v-if="!formData.loader" class="mg-btn-content">
                Sign In to Terminal
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
              </span>
              <span v-else class="mg-btn-content">
                <span class="mg-spinner"></span>
                Signing In...
              </span>
            </button>
          </form>

          <div class="mg-card-footer">
            <span>New to Macxgain?</span>
            <router-link to="/register" class="mg-accent-link">Create an account →</router-link>
          </div>
        </div>
      </main>
    </div>
  </div>
</template>

<script setup>
import { ref } from "vue";
import mitt from 'mitt';
import axios from '@axios';
import { useRouter } from 'vue-router';
import { toast } from 'vue3-toastify';
import 'vue3-toastify/dist/index.css';

// Form data
const formData = ref({
  email: '',
  password: '',
  errorMessage: '',
  status: false,
  showPassword: false,
  loader: false
});

const router = useRouter();
const emitter = mitt();

// Retrieve stored credentials
const retrieveStoredCredentials = () => {
  const storedCredentials = localStorage.getItem('user_credentials');
  if (storedCredentials) {
    const credentials = JSON.parse(storedCredentials);
    formData.value.email = credentials.email;
    formData.value.password = credentials.password;
  }
}

// Check for stored remember me status
const storedStatus = localStorage.getItem('rememberMeStatus');
formData.value.status = storedStatus === 'true';
if (formData.value.status) {
  retrieveStoredCredentials();
}

// Login function
const login = () => {
  formData.value.loader = true;
  formData.value.errorMessage = '';

  localStorage.setItem('rememberMeStatus', formData.value.status);

  if (!formData.value.email || !formData.value.password) {
    formData.value.errorMessage = 'Please fill in all required fields';
    formData.value.loader = false;
    return;
  }

  axios
    .post('/login', {
      email: formData.value.email,
      password: formData.value.password
    })
    .then(response => {
      const token = response.data.access_token;
      const userData = response.data.user;

      // Store token and user data
      localStorage.setItem('access_token', token);
      localStorage.setItem('userData', JSON.stringify(userData));

      // Store credentials if remember me is checked
      if (formData.value.status) {
        const credentials = {
          email: formData.value.email,
          password: formData.value.password
        };
        localStorage.setItem('user_credentials', JSON.stringify(credentials));
      }

      // Success toast
      toast.success("Login successful! Redirecting...", {
        autoClose: 2000,
        position: "top-right"
      });

      // Redirect to dashboard
      setTimeout(() => {
        if (userData.is_admin == 1) {
          router.push('/admin/dashboard');
        } else {
          router.push('/user/dashboard');
        }
        formData.value.loader = false;
      }, 1500);

      emitter.emit('login');
    })
    .catch((error) => {
      formData.value.loader = false;

      if (error.response && error.response.status === 422) {
        formData.value.errorMessage = 'Please check your input and try again';
      } else if (error.response && error.response.status === 401) {
        formData.value.errorMessage = error.response.data.error || 'Invalid email or password';
      } else if (error.response && error.response.status === 403) {
        formData.value.errorMessage = error.response.data.error || 'User is inactive';
      } else {
        formData.value.errorMessage = 'Connection error. Please try again.';
      }
    });
}
</script>

<style scoped>
.mg-auth-page {
  --bg-base: #06080d;
  --bg-surface: #0c1018;
  --border-subtle: rgba(255, 255, 255, 0.08);
  --border-strong: rgba(255, 255, 255, 0.16);
  --text-primary: #f8fafc;
  --text-secondary: #94a3b8;
  --text-muted: #64748b;
  --accent: #00e599;
  --danger: #f43f5e;

  min-height: 100vh;
  background: var(--bg-base);
  color: var(--text-primary);
  font-family: "Plus Jakarta Sans", "Fira Sans", -apple-system, BlinkMacSystemFont, sans-serif;
  position: relative;
  overflow-x: hidden;
  -webkit-font-smoothing: antialiased;
}

.mg-auth-page *,
.mg-auth-page *::before,
.mg-auth-page *::after {
  box-sizing: border-box;
}

.mg-mono {
  font-family: "JetBrains Mono", ui-monospace, monospace;
  font-variant-numeric: tabular-nums;
}

.is-up { color: var(--accent); }

/* Ambient Background */
.mg-bg {
  position: fixed;
  inset: 0;
  pointer-events: none;
  z-index: 0;
}

.mg-grid {
  position: absolute;
  inset: 0;
  background-image:
    linear-gradient(rgba(255, 255, 255, 0.03) 1px, transparent 1px),
    linear-gradient(90deg, rgba(255, 255, 255, 0.03) 1px, transparent 1px);
  background-size: 56px 56px;
  mask-image: radial-gradient(ellipse 80% 60% at 50% 20%, #000 35%, transparent 100%);
}

.mg-glow {
  position: absolute;
  border-radius: 50%;
  filter: blur(120px);
  opacity: 0.2;
}

.mg-glow-1 {
  width: 540px;
  height: 540px;
  background: radial-gradient(circle, #00e599 0%, transparent 70%);
  top: -180px;
  left: -120px;
}

.mg-glow-2 {
  width: 480px;
  height: 480px;
  background: radial-gradient(circle, #38bdf8 0%, transparent 70%);
  bottom: -160px;
  right: -120px;
  opacity: 0.16;
}

/* Split Shell */
.mg-auth-shell {
  position: relative;
  z-index: 2;
  min-height: 100vh;
  display: grid;
  grid-template-columns: 1.05fr 0.95fr;
}

/* Left Brand Aside */
.mg-auth-aside {
  padding: 36px 56px;
  display: flex;
  flex-direction: column;
  justify-content: space-between;
  border-right: 1px solid var(--border-subtle);
  background: rgba(12, 16, 24, 0.45);
}

.mg-back-link {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  color: var(--text-secondary);
  text-decoration: none;
  font-size: 13.5px;
  font-weight: 500;
  width: fit-content;
  transition: color 0.2s ease;
}

.mg-back-link:hover {
  color: var(--text-primary);
}

.mg-aside-body {
  max-width: 460px;
  margin: 32px 0;
}

.mg-brand {
  display: inline-flex;
  align-items: center;
  gap: 10px;
  text-decoration: none;
  color: var(--text-primary);
  margin-bottom: 24px;
}

.mg-logo {
  width: 36px;
  height: 36px;
  object-fit: contain;
  border-radius: 8px;
}

.mg-brand-text {
  font-size: 22px;
  font-weight: 800;
  letter-spacing: -0.03em;
}

.mg-brand-text span {
  color: var(--accent);
}

.mg-pill {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  padding: 5px 12px;
  border-radius: 999px;
  background: rgba(0, 229, 153, 0.08);
  border: 1px solid rgba(0, 229, 153, 0.24);
  font-size: 12px;
  font-weight: 600;
  color: var(--accent);
  margin-bottom: 18px;
  display: flex;
  width: fit-content;
}

.mg-pulse-dot {
  width: 7px;
  height: 7px;
  border-radius: 50%;
  background: var(--accent);
  box-shadow: 0 0 10px var(--accent);
}

.mg-aside-title {
  font-size: clamp(28px, 3vw, 40px);
  font-weight: 800;
  line-height: 1.12;
  letter-spacing: -0.03em;
  margin: 0 0 14px;
  color: #ffffff;
}

.mg-gradient-text {
  display: block;
  background: linear-gradient(95deg, #00e599 0%, #38bdf8 100%);
  -webkit-background-clip: text;
  -webkit-text-fill-color: transparent;
}

.mg-aside-sub {
  font-size: 15px;
  line-height: 1.65;
  color: var(--text-secondary);
  margin: 0 0 28px;
}

.mg-aside-features {
  display: flex;
  flex-direction: column;
  gap: 16px;
  margin-bottom: 28px;
}

.mg-af-item {
  display: flex;
  align-items: flex-start;
  gap: 12px;
}

.mg-af-icon {
  width: 32px;
  height: 32px;
  border-radius: 9px;
  background: rgba(0, 229, 153, 0.1);
  border: 1px solid rgba(0, 229, 153, 0.2);
  color: var(--accent);
  display: inline-flex;
  align-items: center;
  justify-content: center;
  font-size: 14px;
  flex-shrink: 0;
}

.mg-af-item strong {
  display: block;
  font-size: 14px;
  color: #ffffff;
  margin-bottom: 2px;
}

.mg-af-item span {
  font-size: 13px;
  color: var(--text-muted);
}

.mg-mini-market {
  background: rgba(0, 0, 0, 0.35);
  border: 1px solid var(--border-subtle);
  border-radius: 12px;
  padding: 12px 16px;
  display: flex;
  flex-direction: column;
  gap: 8px;
}

.mg-mm-row {
  display: flex;
  justify-content: space-between;
  align-items: center;
  font-size: 13px;
  color: var(--text-secondary);
}

.mg-mm-row strong {
  color: #ffffff;
}

.mg-aside-foot {
  font-size: 12.5px;
  color: var(--text-muted);
}

/* Right Main Card */
.mg-auth-main {
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 40px 24px;
}

.mg-auth-card {
  width: 100%;
  max-width: 440px;
  background: var(--bg-surface);
  border: 1px solid rgba(255, 255, 255, 0.1);
  border-radius: 20px;
  padding: 36px;
  box-shadow: 0 24px 64px rgba(0, 0, 0, 0.55);
}

.mg-mobile-brand {
  display: none;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 24px;
}

.mg-mobile-brand .mg-brand {
  margin-bottom: 0;
}

.mg-card-head {
  margin-bottom: 28px;
}

.mg-card-head h2 {
  font-size: 24px;
  font-weight: 800;
  letter-spacing: -0.025em;
  margin: 0 0 6px;
  color: #ffffff;
}

.mg-card-head p {
  font-size: 14px;
  color: var(--text-secondary);
  margin: 0;
}

/* Form */
.mg-form {
  display: flex;
  flex-direction: column;
  gap: 18px;
}

.mg-field {
  display: flex;
  flex-direction: column;
  gap: 7px;
}

.mg-label-row {
  display: flex;
  justify-content: space-between;
  align-items: center;
}

.mg-label {
  font-size: 13px;
  font-weight: 600;
  color: #cbd5e1;
}

.mg-link-sm {
  font-size: 12.5px;
  font-weight: 600;
  color: var(--accent);
  text-decoration: none;
}

.mg-link-sm:hover {
  text-decoration: underline;
}

.mg-input-wrap {
  position: relative;
  display: flex;
  align-items: center;
}

.mg-input-icon {
  position: absolute;
  left: 14px;
  color: var(--text-muted);
  pointer-events: none;
}

.mg-input {
  width: 100%;
  padding: 13px 14px 13px 42px;
  background: #080b12;
  border: 1px solid var(--border-strong);
  border-radius: 11px;
  color: #ffffff;
  font-size: 14.5px;
  font-family: inherit;
  outline: none;
  transition: border-color 0.2s ease, box-shadow 0.2s ease;
}

.mg-input-has-right {
  padding-right: 44px;
}

.mg-input::placeholder {
  color: var(--text-muted);
}

.mg-input:focus {
  border-color: var(--accent);
  box-shadow: 0 0 0 3px rgba(0, 229, 153, 0.14);
}

.mg-input.is-error {
  border-color: var(--danger);
}

.mg-eye-btn {
  position: absolute;
  right: 12px;
  background: transparent;
  border: none;
  color: var(--text-muted);
  cursor: pointer;
  padding: 4px;
  display: inline-flex;
  align-items: center;
  transition: color 0.2s ease;
}

.mg-eye-btn:hover {
  color: var(--accent);
}

/* Checkbox */
.mg-options {
  display: flex;
  align-items: center;
  justify-content: space-between;
}

.mg-check {
  display: inline-flex;
  align-items: center;
  gap: 10px;
  cursor: pointer;
  font-size: 13.5px;
  color: var(--text-secondary);
  user-select: none;
  position: relative;
}

.mg-check input {
  position: absolute;
  opacity: 0;
  width: 0;
  height: 0;
}

.mg-check-box {
  width: 17px;
  height: 17px;
  border-radius: 5px;
  background: #080b12;
  border: 1px solid var(--border-strong);
  display: inline-block;
  position: relative;
  transition: all 0.2s ease;
}

.mg-check input:checked + .mg-check-box {
  background: var(--accent);
  border-color: var(--accent);
}

.mg-check input:checked + .mg-check-box::after {
  content: "";
  position: absolute;
  left: 5px;
  top: 2px;
  width: 4px;
  height: 8px;
  border: solid #03150e;
  border-width: 0 2px 2px 0;
  transform: rotate(45deg);
}

/* Error */
.mg-error-box {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 11px 14px;
  border-radius: 10px;
  background: rgba(244, 63, 94, 0.12);
  border: 1px solid rgba(244, 63, 94, 0.32);
  color: #fda4af;
  font-size: 13.5px;
}

/* Submit Button */
.mg-submit-btn {
  width: 100%;
  padding: 13.5px 20px;
  border-radius: 11px;
  border: none;
  background: var(--accent);
  color: #03150e;
  font-size: 15px;
  font-weight: 700;
  font-family: inherit;
  cursor: pointer;
  box-shadow: 0 0 24px rgba(0, 229, 153, 0.22);
  transition: all 0.2s ease;
  margin-top: 4px;
}

.mg-submit-btn:hover:not(:disabled) {
  background: #1ff0a8;
  transform: translateY(-1px);
  box-shadow: 0 8px 28px rgba(0, 229, 153, 0.34);
}

.mg-submit-btn:disabled {
  opacity: 0.65;
  cursor: not-allowed;
}

.mg-btn-content {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
}

.mg-spinner {
  width: 16px;
  height: 16px;
  border: 2px solid rgba(3, 21, 14, 0.3);
  border-top-color: #03150e;
  border-radius: 50%;
  animation: mgSpin 0.7s linear infinite;
}

@keyframes mgSpin {
  to { transform: rotate(360deg); }
}

/* Card Footer */
.mg-card-footer {
  margin-top: 24px;
  padding-top: 20px;
  border-top: 1px solid var(--border-subtle);
  text-align: center;
  font-size: 13.5px;
  color: var(--text-secondary);
  display: flex;
  justify-content: center;
  gap: 6px;
}

.mg-accent-link {
  color: var(--accent);
  font-weight: 600;
  text-decoration: none;
}

.mg-accent-link:hover {
  text-decoration: underline;
}

/* Responsive */
@media (max-width: 960px) {
  .mg-auth-shell {
    grid-template-columns: 1fr;
  }

  .mg-auth-aside {
    display: none;
  }

  .mg-mobile-brand {
    display: flex;
  }

  .mg-auth-card {
    padding: 28px 22px;
  }
}
</style>
