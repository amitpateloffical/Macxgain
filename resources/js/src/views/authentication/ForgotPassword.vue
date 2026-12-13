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

          <div class="ao-login-pill">
            <span class="ao-login-dot"></span>
            Secure Account Recovery
          </div>

          <h1 class="ao-login-heading">Reset Your Password Safely</h1>
          <p class="ao-login-sub">
            We verify your identity with a one-time code sent to your registered email, so only you can reset your password.
          </p>

          <div class="ao-login-points">
            <div class="ao-login-point">
              <i class="fas fa-envelope-open-text"></i>
              <span>6-digit code delivered to your registered inbox</span>
            </div>
            <div class="ao-login-point">
              <i class="fas fa-clock"></i>
              <span>Code expires in 10 minutes for your security</span>
            </div>
            <div class="ao-login-point">
              <i class="fas fa-shield-alt"></i>
              <span>Passwords are stored encrypted and all sessions are signed out</span>
            </div>
          </div>
        </div>

        <div class="ao-login-left-foot">
          © {{ new Date().getFullYear() }} {{ siteName }} • Built for Indian Markets
        </div>
      </aside>

      <!-- Right: Step-based Reset Form -->
      <main class="ao-login-right">
        <a href="/" class="ao-mobile-brand">
          <img :src="siteLogoUrl" :alt="siteName" class="ao-mobile-logo" />
        </a>
        <div class="ao-login-head">
          <h2>{{ headTitle }}</h2>
          <p>{{ headSub }}</p>
        </div>

        <!-- STEP 1: Enter email -->
        <form v-if="step === 'email'" @submit.prevent="requestOtp" class="ao-login-form">
          <div class="ao-field">
            <label for="fp-email">Email Address</label>
            <div class="ao-input-box">
              <i class="far fa-envelope ao-ico"></i>
              <input
                id="fp-email"
                type="email"
                v-model="email"
                required
                autocomplete="email"
                placeholder="name@example.com"
              />
            </div>
          </div>

          <div v-if="errorMessage" class="ao-error">
            <i class="fas fa-exclamation-circle"></i>
            <span>{{ errorMessage }}</span>
          </div>

          <button type="submit" class="ao-submit" :disabled="isLoading">
            <span v-if="!isLoading">Send Reset Code →</span>
            <span v-else><i class="fas fa-spinner fa-spin"></i> Sending code...</span>
          </button>
        </form>

        <!-- STEP 2: Enter OTP -->
        <form v-else-if="step === 'otp'" @submit.prevent="verifyOtp" class="ao-login-form">
          <div class="ao-field">
            <label for="fp-otp">6-Digit Reset Code</label>
            <div class="ao-input-box">
              <i class="fas fa-key ao-ico"></i>
              <input
                id="fp-otp"
                type="text"
                inputmode="numeric"
                maxlength="6"
                v-model="otpCode"
                required
                autocomplete="one-time-code"
                placeholder="Enter 6-digit code"
                style="letter-spacing: 6px; font-weight: 700; font-size: 16px;"
              />
            </div>
          </div>

          <div v-if="errorMessage" class="ao-error">
            <i class="fas fa-exclamation-circle"></i>
            <span>{{ errorMessage }}</span>
          </div>

          <button type="submit" class="ao-submit" :disabled="isLoading">
            <span v-if="!isLoading">Verify Code →</span>
            <span v-else><i class="fas fa-spinner fa-spin"></i> Verifying...</span>
          </button>

          <div class="ao-step-actions">
            <button type="button" class="ao-link-btn is-muted" @click="changeEmail">
              ← Change email
            </button>
            <button
              type="button"
              class="ao-link-btn"
              :disabled="resendTimer > 0 || isLoading"
              @click="requestOtp"
            >
              {{ resendTimer > 0 ? `Resend code in ${resendTimer}s` : 'Resend code' }}
            </button>
          </div>
        </form>

        <!-- STEP 3: New password -->
        <form v-else @submit.prevent="resetPassword" class="ao-login-form">
          <div class="ao-field">
            <label for="fp-new">New Password</label>
            <div class="ao-input-box">
              <i class="fas fa-lock ao-ico"></i>
              <input
                id="fp-new"
                :type="showNew ? 'text' : 'password'"
                v-model="newPassword"
                required
                autocomplete="new-password"
                placeholder="Min 6 characters"
              />
              <button type="button" class="ao-eye" @click="showNew = !showNew" :aria-label="showNew ? 'Hide password' : 'Show password'">
                <i :class="showNew ? 'far fa-eye-slash' : 'far fa-eye'"></i>
              </button>
            </div>
          </div>

          <div class="ao-field">
            <label for="fp-confirm">Confirm New Password</label>
            <div class="ao-input-box">
              <i class="fas fa-lock ao-ico"></i>
              <input
                id="fp-confirm"
                :type="showConfirm ? 'text' : 'password'"
                v-model="confirmPassword"
                required
                autocomplete="new-password"
                placeholder="Re-enter new password"
              />
              <button type="button" class="ao-eye" @click="showConfirm = !showConfirm" :aria-label="showConfirm ? 'Hide password' : 'Show password'">
                <i :class="showConfirm ? 'far fa-eye-slash' : 'far fa-eye'"></i>
              </button>
            </div>
          </div>

          <div v-if="errorMessage" class="ao-error">
            <i class="fas fa-exclamation-circle"></i>
            <span>{{ errorMessage }}</span>
          </div>

          <button type="submit" class="ao-submit" :disabled="isLoading">
            <span v-if="!isLoading">Reset Password →</span>
            <span v-else><i class="fas fa-spinner fa-spin"></i> Updating password...</span>
          </button>
        </form>

        <div class="ao-login-foot">
          Remembered your password?
          <router-link to="/login">Back to Sign In</router-link>
        </div>
      </main>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onBeforeUnmount, onMounted } from 'vue'
import { useBranding, loadBranding } from '../../branding'

const { siteName, siteLogoUrl } = useBranding()
onMounted(() => loadBranding())

import { useRouter } from 'vue-router'
import { toast } from 'vue3-toastify'
import axios from '@axios'

const router = useRouter()

// Flow: email -> otp -> reset
const step = ref('email')
const email = ref('')
const otpCode = ref('')
const resetToken = ref('')
const newPassword = ref('')
const confirmPassword = ref('')
const showNew = ref(false)
const showConfirm = ref(false)
const isLoading = ref(false)
const errorMessage = ref('')
const resendTimer = ref(0)
let timerId = null

const headTitle = computed(() => ({
  email: 'Forgot Password?',
  otp: 'Verify your email',
  reset: 'Set a new password',
}[step.value]))

const headSub = computed(() => ({
  email: "Enter your registered email and we'll send you a 6-digit reset code",
  otp: `Enter the 6-digit code sent to ${email.value}`,
  reset: 'Choose a strong new password for your account',
}[step.value]))

const startCooldown = (seconds = 120) => {
  resendTimer.value = seconds
  if (timerId) clearInterval(timerId)
  timerId = setInterval(() => {
    if (resendTimer.value > 0) {
      resendTimer.value -= 1
    } else {
      clearInterval(timerId)
    }
  }, 1000)
}

const extractError = (err, fallback) => err.response?.data?.message || fallback

// Step 1 (and resend): request OTP email
const requestOtp = async () => {
  errorMessage.value = ''
  isLoading.value = true
  try {
    const res = await axios.post('/password/send-otp', { email: email.value.trim() })
    step.value = 'otp'
    otpCode.value = ''
    startCooldown(120)
    toast.success(res.data.message, { autoClose: 3500, position: 'top-right' })
  } catch (err) {
    if (err.response?.status === 429) {
      // A code was already sent recently; let the user enter it
      step.value = 'otp'
      startCooldown(err.response?.data?.retry_after || 120)
    }
    errorMessage.value = extractError(err, 'Could not send the code. Please try again.')
  } finally {
    isLoading.value = false
  }
}

// Step 2: verify OTP and get a one-time reset token
const verifyOtp = async () => {
  errorMessage.value = ''
  const code = otpCode.value.trim()
  if (!/^\d{6}$/.test(code)) {
    errorMessage.value = 'Please enter the 6-digit code.'
    return
  }

  isLoading.value = true
  try {
    const res = await axios.post('/password/verify-otp', { email: email.value.trim(), otp: code })
    resetToken.value = res.data.reset_token
    step.value = 'reset'
    newPassword.value = ''
    confirmPassword.value = ''
    errorMessage.value = ''
    toast.success('Code verified. Please set your new password.', { autoClose: 2500, position: 'top-right' })
  } catch (err) {
    errorMessage.value = extractError(err, 'Invalid code. Please try again.')
    if (err.response?.data?.error_type === 'otp_expired' || err.response?.data?.error_type === 'too_many_attempts') {
      otpCode.value = ''
    }
  } finally {
    isLoading.value = false
  }
}

// Step 3: set the new password
const resetPassword = async () => {
  errorMessage.value = ''

  if (newPassword.value.length < 6) {
    errorMessage.value = 'Password must be at least 6 characters long.'
    return
  }
  if (newPassword.value !== confirmPassword.value) {
    errorMessage.value = 'Passwords do not match.'
    return
  }

  isLoading.value = true
  try {
    const res = await axios.post('/password/reset', {
      email: email.value.trim(),
      reset_token: resetToken.value,
      password: newPassword.value,
      password_confirmation: confirmPassword.value,
    })
    toast.success(res.data.message, { autoClose: 2500, position: 'top-right' })
    setTimeout(() => router.push('/login'), 1800)
  } catch (err) {
    errorMessage.value = extractError(err, 'Could not reset password. Please try again.')
    if (err.response?.data?.error_type === 'invalid_reset_token') {
      step.value = 'email'
      resetToken.value = ''
    }
    isLoading.value = false
  }
}

const changeEmail = () => {
  step.value = 'email'
  errorMessage.value = ''
  otpCode.value = ''
}

onBeforeUnmount(() => {
  if (timerId) clearInterval(timerId)
})
</script>

<style scoped>
.ao-step-actions {
  display: flex;
  justify-content: space-between;
  align-items: center;
  font-size: 13px;
  margin-top: 4px;
}

.ao-link-btn {
  background: none;
  border: none;
  padding: 0;
  font-weight: 700;
  cursor: pointer;
  color: #3f5bd9;
}

.ao-link-btn.is-muted {
  color: #5c6478;
}

.ao-link-btn:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}
</style>
