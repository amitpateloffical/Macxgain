<template>
  <div class="ao-login-page">
    <div class="ao-login-card">
      <!-- Left: Angel One Royal Indigo Brand Panel -->
      <aside class="ao-login-left">
        <div class="ao-login-left-top">
          <a href="/" class="ao-login-brand">
            <img :src="siteLogoUrl" :alt="siteName" class="ao-login-logo" />
            <span>{{ siteName }}</span>
          </a>

          <h1 class="ao-login-heading">
            Invest &amp; Trade Smarter with AI Precision
          </h1>
          <p class="ao-login-sub">
            One fast workspace for live Indian markets, real-time breakout signals, and instant UPI settlements.
          </p>

          <div class="ao-login-points">
            <div class="ao-login-point">
              <i class="fas fa-bolt"></i>
              <span>&lt;12ms order execution &amp; live WebSocket prices</span>
            </div>
            <div class="ao-login-point">
              <i class="fas fa-chart-line"></i>
              <span>AI entry, target &amp; stop-loss levels</span>
            </div>
            <div class="ao-login-point">
              <i class="fas fa-shield-alt"></i>
              <span>256-bit bank-grade encrypted sessions</span>
            </div>
          </div>
        </div>

        <div class="ao-login-left-foot">
          © {{ new Date().getFullYear() }} {{ siteName }} • Built for Indian Markets
        </div>
      </aside>

      <!-- Right: Crisp White Sign-In Form -->
      <main class="ao-login-right">
        <a href="/" class="ao-mobile-brand">
          <img :src="siteLogoUrl" :alt="siteName" class="ao-mobile-logo" />
        </a>
        <div class="ao-login-head">
          <h2>Welcome back</h2>
          <p>Sign in to continue to your {{ siteName }} account</p>
        </div>

        <form @submit.prevent="login" class="ao-login-form">
          <!-- Email -->
          <div class="ao-field">
            <label for="email">Email Address</label>
            <div class="ao-input-box">
              <i class="far fa-envelope ao-ico"></i>
              <input
                id="email"
                type="email"
                v-model="formData.email"
                required
                autocomplete="email"
                placeholder="name@example.com"
                :class="{ 'is-error': formData.errorMessage && !formData.email }"
              />
            </div>
          </div>

          <!-- Password -->
          <div class="ao-field">
            <div class="ao-label-row">
              <label for="password">Password</label>
              <router-link to="/forgot-password" class="ao-forgot">Forgot password?</router-link>
            </div>
            <div class="ao-input-box">
              <i class="fas fa-lock ao-ico"></i>
              <input
                id="password"
                :type="formData.showPassword ? 'text' : 'password'"
                v-model="formData.password"
                required
                autocomplete="current-password"
                placeholder="Enter your password"
                :class="{ 'is-error': formData.errorMessage && !formData.password }"
              />
              <button
                type="button"
                @click="formData.showPassword = !formData.showPassword"
                class="ao-eye"
                :aria-label="formData.showPassword ? 'Hide password' : 'Show password'"
              >
                <i :class="formData.showPassword ? 'far fa-eye-slash' : 'far fa-eye'"></i>
              </button>
            </div>
          </div>

          <!-- Remember me -->
          <label class="ao-remember">
            <input type="checkbox" v-model="formData.status" />
            <span>Remember my credentials</span>
          </label>

          <!-- Error Banner -->
          <div v-if="formData.errorMessage" class="ao-error">
            <i class="fas fa-exclamation-circle"></i>
            <span>{{ formData.errorMessage }}</span>
          </div>

          <!-- Submit -->
          <button type="submit" class="ao-submit" :disabled="formData.loader">
            <span v-if="!formData.loader">Sign In →</span>
            <span v-else><span class="mg-spinner"></span> Signing In...</span>
          </button>
        </form>

        <div class="ao-login-foot">
          New to {{ siteName }}?
          <router-link to="/register">Open Free Account</router-link>
        </div>
      </main>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from "vue";
import mitt from 'mitt';
import axios from '@axios';
import { useRouter } from 'vue-router';
import { toast } from 'vue3-toastify';
import 'vue3-toastify/dist/index.css';
import { useBranding, loadBranding } from '../../branding';

const { siteName, siteLogoUrl } = useBranding();
onMounted(() => loadBranding());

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

// Remember me: email only (never store password)
const retrieveStoredCredentials = () => {
  const storedCredentials = localStorage.getItem('user_credentials');
  if (!storedCredentials) return;
  try {
    const credentials = JSON.parse(storedCredentials);
    if (credentials.email) {
      formData.value.email = credentials.email;
    }
    // Drop any legacy stored password
    if (credentials.password) {
      localStorage.setItem('user_credentials', JSON.stringify({ email: credentials.email || '' }));
    }
  } catch {
    localStorage.removeItem('user_credentials');
  }
}

// Check for stored remember me status
const storedStatus = localStorage.getItem('rememberMeStatus');
formData.value.status = storedStatus === 'true';
if (formData.value.status) {
  retrieveStoredCredentials();
} else {
  localStorage.removeItem('user_credentials');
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

      // Remember me: persist email only; clear when unchecked
      if (formData.value.status) {
        localStorage.setItem('user_credentials', JSON.stringify({
          email: formData.value.email,
        }));
      } else {
        localStorage.removeItem('user_credentials');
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
