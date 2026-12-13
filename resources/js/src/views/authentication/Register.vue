<template>
  <div class="ao-login-page">
    <div class="ao-login-card ao-reg-card">
      <!-- Left: Angel One Royal Indigo Brand Panel -->
      <aside class="ao-login-left">
        <div class="ao-login-left-top">
          <a href="/" class="ao-login-brand">
            <img :src="siteLogoUrl" :alt="siteName" class="ao-login-logo" />
            <span>{{ siteName }}</span>
          </a>

          <div class="ao-login-pill">
            <span class="ao-login-dot"></span>
            Open Free Account in 60 Seconds
          </div>

          <h1 class="ao-login-heading">
            Start Trading with Institutional AI Edge
          </h1>
          <p class="ao-login-sub">
            Join active Indian traders using {{ siteName }} for real-time NSE &amp; F&amp;O feeds, AI breakout alerts, and instant UPI settlements.
          </p>

          <div class="ao-login-points">
            <div class="ao-login-point">
              <i class="fas fa-rupee-sign"></i>
              <span>₹0 account opening &amp; zero hidden platform fees</span>
            </div>
            <div class="ao-login-point">
              <i class="fas fa-bolt"></i>
              <span>Fast, real-time Indian markets in one workspace</span>
            </div>
            <div class="ao-login-point">
              <i class="fas fa-headset"></i>
              <span>24/7 trade desk &amp; smooth bank withdrawals</span>
            </div>
          </div>
        </div>

        <div class="ao-login-left-foot">
          © {{ new Date().getFullYear() }} {{ siteName }} • Built for Indian Markets
        </div>
      </aside>

      <!-- Right: Crisp White Register Form -->
      <main class="ao-login-right ao-reg-right">
        <a href="/" class="ao-mobile-brand">
          <img :src="siteLogoUrl" :alt="siteName" class="ao-mobile-logo" />
        </a>
        <div class="ao-login-head">
          <h2>{{ otpStep ? 'Verify your email' : 'Create your account' }}</h2>
          <p v-if="!otpStep">Fill in your details to get started with {{ siteName }}</p>
          <p v-else>Enter the 6-digit OTP sent to <strong>{{ form.email }}</strong></p>
        </div>

        <!-- STEP 1: Registration Details -->
        <form v-if="!otpStep" @submit.prevent="sendOtp" class="ao-login-form ao-reg-form">
          <!-- Full Name -->
          <div class="ao-field">
            <label for="name">Full Name</label>
            <div class="ao-input-box">
              <i class="far fa-user ao-ico"></i>
              <input
                id="name"
                type="text"
                v-model="form.name"
                required
                autocomplete="name"
                placeholder="Enter your full name"
                :class="{ 'is-error': errorMessage && !form.name }"
              />
            </div>
          </div>

          <!-- Email & Phone Row -->
          <div class="ao-field-row">
            <div class="ao-field">
              <label for="email">Email Address</label>
              <div class="ao-input-box">
                <i class="far fa-envelope ao-ico"></i>
                <input
                  id="email"
                  type="email"
                  v-model="form.email"
                  required
                  autocomplete="email"
                  placeholder="name@example.com"
                  :class="{ 'is-error': errorMessage && !form.email }"
                />
              </div>
            </div>

            <div class="ao-field">
              <label for="phone">Phone Number</label>
              <div class="ao-input-box">
                <i class="fas fa-phone-alt ao-ico"></i>
                <input
                  id="phone"
                  type="tel"
                  v-model="form.phone"
                  required
                  autocomplete="tel"
                  placeholder="Mobile number"
                  :class="{ 'is-error': errorMessage && !form.phone }"
                />
              </div>
            </div>
          </div>

          <!-- Password Row -->
          <div class="ao-field-row">
            <div class="ao-field">
              <label for="password">Password</label>
              <div class="ao-input-box">
                <i class="fas fa-lock ao-ico"></i>
                <input
                  id="password"
                  :type="showPassword ? 'text' : 'password'"
                  v-model="form.password"
                  required
                  autocomplete="new-password"
                  placeholder="Min 6 chars"
                  :class="{ 'is-error': errorMessage && !form.password }"
                />
                <button
                  type="button"
                  @click="showPassword = !showPassword"
                  class="ao-eye"
                  :aria-label="showPassword ? 'Hide password' : 'Show password'"
                >
                  <i :class="showPassword ? 'far fa-eye-slash' : 'far fa-eye'"></i>
                </button>
              </div>
            </div>

            <div class="ao-field">
              <label for="confirmPassword">Confirm Password</label>
              <div class="ao-input-box">
                <i class="fas fa-lock ao-ico"></i>
                <input
                  id="confirmPassword"
                  :type="showConfirmPassword ? 'text' : 'password'"
                  v-model="form.confirmPassword"
                  required
                  autocomplete="new-password"
                  placeholder="Re-enter"
                  :class="{ 'is-error': errorMessage && !form.confirmPassword }"
                />
                <button
                  type="button"
                  @click="showConfirmPassword = !showConfirmPassword"
                  class="ao-eye"
                  :aria-label="showConfirmPassword ? 'Hide password' : 'Show password'"
                >
                  <i :class="showConfirmPassword ? 'far fa-eye-slash' : 'far fa-eye'"></i>
                </button>
              </div>
            </div>
          </div>

          <!-- Terms -->
          <label class="ao-remember">
            <input type="checkbox" v-model="form.acceptTerms" required />
            <span>
              I agree to the
              <router-link to="/terms-and-conditions" class="ao-forgot">Terms &amp; Conditions</router-link>
            </span>
          </label>

          <!-- Error Banner -->
          <div v-if="errorMessage" class="ao-error">
            <i class="fas fa-exclamation-circle"></i>
            <span>{{ errorMessage }}</span>
          </div>

          <!-- Submit -->
          <button type="submit" class="ao-submit" :disabled="isLoading">
            <span v-if="!isLoading">Send Email OTP →</span>
            <span v-else><i class="fas fa-spinner fa-spin"></i> Sending OTP...</span>
          </button>
        </form>

        <!-- STEP 2: Email OTP Verification -->
        <form v-else @submit.prevent="verifyAndRegister" class="ao-login-form ao-reg-form">
          <div class="ao-field">
            <label for="otp">6-Digit Verification OTP</label>
            <div class="ao-input-box">
              <i class="fas fa-key ao-ico"></i>
              <input
                id="otp"
                type="text"
                inputmode="numeric"
                maxlength="6"
                v-model="otpCode"
                required
                placeholder="Enter 6-digit OTP"
                style="letter-spacing: 6px; font-weight: 700; font-size: 16px;"
              />
            </div>
          </div>

          <div v-if="errorMessage" class="ao-error">
            <i class="fas fa-exclamation-circle"></i>
            <span>{{ errorMessage }}</span>
          </div>

          <button type="submit" class="ao-submit" :disabled="isLoading">
            <span v-if="!isLoading">Verify OTP &amp; Submit Request →</span>
            <span v-else><i class="fas fa-spinner fa-spin"></i> Verifying...</span>
          </button>

          <div style="display:flex;justify-content:space-between;align-items:center;font-size:13px;margin-top:4px;">
            <button
              type="button"
              @click="otpStep = false; errorMessage = ''"
              style="background:none;border:none;color:#5c6478;font-weight:600;cursor:pointer;padding:0;"
            >
              ← Edit Details
            </button>
            <button
              type="button"
              :disabled="resendTimer > 0 || isLoading"
              @click="sendOtp"
              style="background:none;border:none;color:#3f5bd9;font-weight:700;cursor:pointer;padding:0;"
              :style="{ opacity: resendTimer > 0 ? 0.5 : 1 }"
            >
              {{ resendTimer > 0 ? `Resend OTP in ${resendTimer}s` : 'Resend OTP' }}
            </button>
          </div>
        </form>

        <div class="ao-login-foot">
          Already have an account?
          <router-link to="/login">Sign in →</router-link>
        </div>
      </main>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { useBranding, loadBranding } from '../../branding'
import { useRouter, useRoute } from 'vue-router'
import { toast } from 'vue3-toastify'
import axios from "@axios";

const { siteName, siteLogoUrl } = useBranding()
const router = useRouter()
const route = useRoute()

onMounted(() => {
  loadBranding()
  const phoneFromQuery = String(route.query.phone || '').trim()
  if (phoneFromQuery) {
    form.value.phone = phoneFromQuery.replace(/\D/g, '').slice(0, 10)
  }
})

// Form data
const form = ref({
  name: '',
  email: '',
  phone: '',
  password: '',
  confirmPassword: '',
  acceptTerms: false
})

// Component state
const showPassword = ref(false)
const showConfirmPassword = ref(false)
const isLoading = ref(false)
const errorMessage = ref('')
const otpStep = ref(false)
const otpCode = ref('')
const resendTimer = ref(0)
let resendInterval = null

const startResendCooldown = (seconds = 120) => {
  resendTimer.value = seconds
  if (resendInterval) clearInterval(resendInterval)
  resendInterval = setInterval(() => {
    if (resendTimer.value > 0) {
      resendTimer.value -= 1
    } else {
      clearInterval(resendInterval)
    }
  }, 1000)
}

// Form validation
const validateForm = () => {
  if (form.value.password !== form.value.confirmPassword) {
    errorMessage.value = 'Passwords do not match.'
    return false
  }

  if (form.value.password.length < 6) {
    errorMessage.value = 'Password must be at least 6 characters long.'
    return false
  }

  return true
}

// Step 1: Send OTP to email
const sendOtp = async () => {
  errorMessage.value = ''

  if (!validateForm()) {
    return
  }

  isLoading.value = true

  try {
    await axios.post('/register/send-otp', form.value)
    otpStep.value = true
    otpCode.value = ''
    startResendCooldown()

    toast.success('6-digit OTP sent to your email! Please check your inbox.', {
      autoClose: 3500,
      position: "top-right"
    })
  } catch (error) {
    if (error.response?.status === 429) {
      otpStep.value = true
      startResendCooldown(error.response?.data?.retry_after || 120)
    }
    const msg = error.response?.data?.message || 'Failed to send OTP. Please try again.'
    errorMessage.value = msg
    toast.error(msg, { autoClose: 4000, position: "top-right" })
  } finally {
    isLoading.value = false
  }
}

// Step 2: Verify OTP & submit registration request for admin approval
const verifyAndRegister = async () => {
  errorMessage.value = ''

  if (!/^\d{6}$/.test(otpCode.value.trim())) {
    errorMessage.value = 'Please enter a valid 6-digit OTP.'
    return
  }

  isLoading.value = true

  try {
    const res = await axios.post('/register', {
      ...form.value,
      otp: otpCode.value.trim()
    })

    toast.success(res.data?.message || 'Email verified! Registration request sent for admin approval.', {
      autoClose: 3000,
      position: "top-right"
    })

    setTimeout(() => {
      router.push('/login')
    }, 1800)

  } catch (error) {
    const msg = error.response?.data?.message || 'Invalid or expired OTP. Please try again.'
    errorMessage.value = msg
    toast.error(msg, { autoClose: 4000, position: "top-right" })
  } finally {
    isLoading.value = false
  }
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
  grid-template-columns: 1fr 1fr;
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
  display: flex;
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
  font-family: "JetBrains Mono", monospace;
  font-size: 12px;
  font-weight: 700;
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

.mg-aside-foot {
  font-size: 12.5px;
  color: var(--text-muted);
}

/* Right Main Card */
.mg-auth-main {
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 32px 24px;
}

.mg-auth-card {
  width: 100%;
  max-width: 480px;
  background: var(--bg-surface);
  border: 1px solid rgba(255, 255, 255, 0.1);
  border-radius: 20px;
  padding: 34px 36px;
  box-shadow: 0 24px 64px rgba(0, 0, 0, 0.55);
}

.mg-mobile-brand {
  display: none;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 22px;
}

.mg-mobile-brand .mg-brand {
  margin-bottom: 0;
}

.mg-card-head {
  margin-bottom: 24px;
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
  gap: 15px;
}

.mg-field-row {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 12px;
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

.mg-input-wrap {
  position: relative;
  display: flex;
  align-items: center;
}

.mg-input-icon {
  position: absolute;
  left: 13px;
  color: var(--text-muted);
  pointer-events: none;
}

.mg-input {
  width: 100%;
  padding: 12px 14px 12px 40px;
  background: #080b12;
  border: 1px solid var(--border-strong);
  border-radius: 11px;
  color: #ffffff;
  font-size: 14px;
  font-family: inherit;
  outline: none;
  transition: border-color 0.2s ease, box-shadow 0.2s ease;
}

.mg-input-has-right {
  padding-right: 40px;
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
  right: 10px;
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
  margin-top: 2px;
}

.mg-check {
  display: inline-flex;
  align-items: center;
  gap: 10px;
  cursor: pointer;
  font-size: 13px;
  color: #94a3b8 !important;
  user-select: none;
  position: relative;
}

.mg-check-text {
  color: #94a3b8 !important;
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
  flex-shrink: 0;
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
  margin-top: 22px;
  padding-top: 18px;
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

@media (max-width: 540px) {
  .mg-field-row {
    grid-template-columns: 1fr;
  }
}
</style>
