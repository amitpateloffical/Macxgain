<template>
  <div class="ao-login-page ao-flip-page">
    <div class="ao-flip-scene">
      <div class="ao-flip-inner" :class="{ 'is-flipped': showRegister }">
        <!-- ================= LOGIN FACE ================= -->
        <div class="ao-flip-face ao-flip-front">
          <div class="ao-login-card">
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
                © {{ year }} {{ siteName }} • Built for Indian Markets
              </div>
            </aside>

            <main class="ao-login-right">
              <a href="/" class="ao-mobile-brand">
                <img :src="siteLogoUrl" :alt="siteName" class="ao-mobile-logo" />
              </a>
              <div class="ao-login-head">
                <h2>{{ adminOtpStep ? 'Admin OTP verification' : 'Welcome back' }}</h2>
                <p v-if="!adminOtpStep">Sign in to continue to your {{ siteName }} account</p>
                <p v-else>We sent a 6-digit code to <strong>{{ loginForm.email }}</strong>. Enter it to finish admin login.</p>
              </div>

              <form v-if="!adminOtpStep" @submit.prevent="login" class="ao-login-form">
                <div class="ao-field">
                  <label for="login-email">Email Address</label>
                  <div class="ao-input-box">
                    <i class="far fa-envelope ao-ico"></i>
                    <input
                      id="login-email"
                      type="email"
                      v-model="loginForm.email"
                      required
                      autocomplete="email"
                      placeholder="name@example.com"
                    />
                  </div>
                </div>

                <div class="ao-field">
                  <div class="ao-label-row">
                    <label for="login-password">Password</label>
                    <router-link to="/forgot-password" class="ao-forgot">Forgot password?</router-link>
                  </div>
                  <div class="ao-input-box">
                    <i class="fas fa-lock ao-ico"></i>
                    <input
                      id="login-password"
                      :type="loginForm.showPassword ? 'text' : 'password'"
                      v-model="loginForm.password"
                      required
                      autocomplete="current-password"
                      placeholder="Enter your password"
                    />
                    <button
                      type="button"
                      class="ao-eye"
                      @click="loginForm.showPassword = !loginForm.showPassword"
                      :aria-label="loginForm.showPassword ? 'Hide password' : 'Show password'"
                    >
                      <i :class="loginForm.showPassword ? 'far fa-eye-slash' : 'far fa-eye'"></i>
                    </button>
                  </div>
                </div>

                <label class="ao-remember">
                  <input type="checkbox" v-model="loginForm.status" />
                  <span>Remember my credentials</span>
                </label>

                <div v-if="loginForm.errorMessage" class="ao-error">
                  <i class="fas fa-exclamation-circle"></i>
                  <span>{{ loginForm.errorMessage }}</span>
                </div>

                <button type="submit" class="ao-submit" :disabled="loginForm.loader">
                  <span v-if="!loginForm.loader">Sign In →</span>
                  <span v-else><span class="mg-spinner"></span> Signing In...</span>
                </button>
              </form>

              <form v-else @submit.prevent="verifyAdminOtp" class="ao-login-form">
                <div class="ao-field">
                  <label for="admin-login-otp">6-Digit Admin OTP</label>
                  <div class="ao-input-box">
                    <i class="fas fa-shield-alt ao-ico"></i>
                    <input
                      id="admin-login-otp"
                      type="text"
                      inputmode="numeric"
                      maxlength="6"
                      pattern="[0-9]*"
                      v-model="adminOtpCode"
                      required
                      autocomplete="one-time-code"
                      placeholder="••••••"
                      class="ao-otp-input"
                    />
                  </div>
                </div>

                <div v-if="loginForm.errorMessage" class="ao-error">
                  <i class="fas fa-exclamation-circle"></i>
                  <span>{{ loginForm.errorMessage }}</span>
                </div>

                <button type="submit" class="ao-submit" :disabled="loginForm.loader">
                  <span v-if="!loginForm.loader">Verify OTP &amp; Login →</span>
                  <span v-else><span class="mg-spinner"></span> Verifying...</span>
                </button>

                <div class="ao-otp-actions">
                  <button type="button" class="ao-text-btn" @click="cancelAdminOtp">
                    ← Back to password
                  </button>
                  <button
                    type="button"
                    class="ao-text-btn"
                    :disabled="loginForm.loader || adminOtpResendWait > 0"
                    @click="resendAdminOtp"
                  >
                    {{ adminOtpResendWait > 0 ? `Resend in ${adminOtpResendWait}s` : 'Resend OTP' }}
                  </button>
                </div>
              </form>

              <div v-if="!adminOtpStep" class="ao-login-foot">
                New to {{ siteName }}?
                <button type="button" class="ao-flip-link" @click="goRegister">Open Free Account</button>
              </div>
            </main>
          </div>
        </div>

        <!-- ================= REGISTER FACE ================= -->
        <div class="ao-flip-face ao-flip-back">
          <div class="ao-login-card ao-reg-card">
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
                    <i class="fas fa-bolt"></i>
                    <span>Zero account opening &amp; no hidden platform fees</span>
                  </div>
                  <div class="ao-login-point">
                    <i class="fas fa-chart-line"></i>
                    <span>Fast, real-time Indian markets in one workspace</span>
                  </div>
                  <div class="ao-login-point">
                    <i class="fas fa-headset"></i>
                    <span>24/7 trade desk &amp; smooth bank withdrawals</span>
                  </div>
                </div>
              </div>
              <div class="ao-login-left-foot">
                © {{ year }} {{ siteName }} • Built for Indian Markets
              </div>
            </aside>

            <main class="ao-login-right ao-reg-right">
              <a href="/" class="ao-mobile-brand">
                <img :src="siteLogoUrl" :alt="siteName" class="ao-mobile-logo" />
              </a>
              <div class="ao-login-head">
                <h2>Create your account</h2>
                <p>Fill in your details to get started with {{ siteName }}</p>
                <!-- OTP step temporarily disabled
                <h2>{{ otpStep ? 'Verify your email' : 'Create your account' }}</h2>
                <p v-if="!otpStep">Fill in your details to get started with {{ siteName }}</p>
                <p v-else>Enter the 6-digit OTP sent to <strong>{{ regForm.email }}</strong></p>
                -->
              </div>

              <form @submit.prevent="submitRegister" class="ao-login-form ao-reg-form">
                <div class="ao-field">
                  <label for="reg-name">Full Name</label>
                  <div class="ao-input-box">
                    <i class="far fa-user ao-ico"></i>
                    <input id="reg-name" type="text" v-model="regForm.name" required autocomplete="name" placeholder="Enter your full name" />
                  </div>
                </div>

                <div class="ao-field-row">
                  <div class="ao-field">
                    <label for="reg-email">Email Address</label>
                    <div class="ao-input-box">
                      <i class="far fa-envelope ao-ico"></i>
                      <input id="reg-email" type="email" v-model="regForm.email" required autocomplete="email" placeholder="name@example.com" />
                    </div>
                  </div>
                  <div class="ao-field">
                    <label for="reg-phone">Phone Number</label>
                    <div class="ao-input-box">
                      <i class="fas fa-phone-alt ao-ico"></i>
                      <input id="reg-phone" type="tel" v-model="regForm.phone" required autocomplete="tel" placeholder="Mobile number" />
                    </div>
                  </div>
                </div>

                <div class="ao-field-row">
                  <div class="ao-field">
                    <label for="reg-password">Password</label>
                    <div class="ao-input-box">
                      <i class="fas fa-lock ao-ico"></i>
                      <input
                        id="reg-password"
                        :type="showPassword ? 'text' : 'password'"
                        v-model="regForm.password"
                        required
                        autocomplete="new-password"
                        placeholder="Min 6 chars"
                      />
                      <button type="button" class="ao-eye" @click="showPassword = !showPassword">
                        <i :class="showPassword ? 'far fa-eye-slash' : 'far fa-eye'"></i>
                      </button>
                    </div>
                  </div>
                  <div class="ao-field">
                    <label for="reg-confirm">Confirm Password</label>
                    <div class="ao-input-box">
                      <i class="fas fa-lock ao-ico"></i>
                      <input
                        id="reg-confirm"
                        :type="showConfirmPassword ? 'text' : 'password'"
                        v-model="regForm.confirmPassword"
                        required
                        autocomplete="new-password"
                        placeholder="Re-enter"
                      />
                      <button type="button" class="ao-eye" @click="showConfirmPassword = !showConfirmPassword">
                        <i :class="showConfirmPassword ? 'far fa-eye-slash' : 'far fa-eye'"></i>
                      </button>
                    </div>
                  </div>
                </div>

                <label class="ao-remember">
                  <input type="checkbox" v-model="regForm.acceptTerms" required />
                  <span>
                    I agree to the
                    <router-link to="/terms-and-conditions" class="ao-forgot">Terms &amp; Conditions</router-link>
                  </span>
                </label>

                <div v-if="regError" class="ao-error">
                  <i class="fas fa-exclamation-circle"></i>
                  <span>{{ regError }}</span>
                </div>

                <button type="submit" class="ao-submit" :disabled="regLoading">
                  <span v-if="!regLoading">Submit Request →</span>
                  <span v-else><i class="fas fa-spinner fa-spin"></i> Submitting...</span>
                </button>
              </form>

              <!-- Registration email OTP UI (temporarily commented out)
              <form v-else @submit.prevent="verifyAndRegister" class="ao-login-form ao-reg-form">
                <div class="ao-field">
                  <label for="reg-otp">6-Digit Verification OTP</label>
                  <div class="ao-input-box">
                    <i class="fas fa-key ao-ico"></i>
                    <input
                      id="reg-otp"
                      type="text"
                      inputmode="numeric"
                      maxlength="6"
                      v-model="otpCode"
                      required
                      placeholder="Enter 6-digit OTP"
                      class="ao-otp-input"
                    />
                  </div>
                </div>

                <div v-if="regError" class="ao-error">
                  <i class="fas fa-exclamation-circle"></i>
                  <span>{{ regError }}</span>
                </div>

                <button type="submit" class="ao-submit" :disabled="regLoading">
                  <span v-if="!regLoading">Verify OTP &amp; Submit Request →</span>
                  <span v-else><i class="fas fa-spinner fa-spin"></i> Verifying...</span>
                </button>

                <div class="ao-otp-actions">
                  <button type="button" class="ao-text-btn" @click="otpStep = false; regError = ''">
                    ← Edit Details
                  </button>
                  <button
                    type="button"
                    class="ao-text-btn ao-text-btn--accent"
                    :disabled="resendTimer > 0 || regLoading"
                    @click="sendOtp"
                  >
                    {{ resendTimer > 0 ? `Resend OTP in ${resendTimer}s` : 'Resend OTP' }}
                  </button>
                </div>
              </form>
              -->

              <div class="ao-login-foot">
                Already have an account?
                <button type="button" class="ao-flip-link" @click="goLogin">Sign in →</button>
              </div>
            </main>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, watch, onMounted, onUnmounted } from 'vue';
import mitt from 'mitt';
import axios from '@axios';
import { useRouter, useRoute } from 'vue-router';
import { toast } from 'vue3-toastify';
import 'vue3-toastify/dist/index.css';
import { useBranding, loadBranding } from '../../branding';

const { siteName, siteLogoUrl } = useBranding();
const router = useRouter();
const route = useRoute();
const emitter = mitt();
const year = new Date().getFullYear();

const showRegister = ref(route.name === 'register' || route.path.includes('register'));

const syncFaceFromRoute = () => {
  showRegister.value = route.name === 'register' || String(route.path || '').includes('register');
};

watch(() => route.fullPath, syncFaceFromRoute);

const goRegister = () => {
  showRegister.value = true;
  if (route.name !== 'register') router.replace({ name: 'register', query: route.query });
};

const goLogin = () => {
  showRegister.value = false;
  otpStep.value = false;
  regError.value = '';
  cancelAdminOtp();
  if (route.name !== 'login') router.replace({ name: 'login' });
};

/* ---------- Login ---------- */
const loginForm = ref({
  email: '',
  password: '',
  errorMessage: '',
  status: false,
  showPassword: false,
  loader: false,
});

const adminOtpStep = ref(false);
const adminOtpCode = ref('');
const adminOtpResendWait = ref(0);
let adminOtpTimer = null;

const clearAdminOtpTimer = () => {
  if (adminOtpTimer) {
    clearInterval(adminOtpTimer);
    adminOtpTimer = null;
  }
};

const startAdminOtpCooldown = (seconds = 60) => {
  clearAdminOtpTimer();
  adminOtpResendWait.value = seconds;
  adminOtpTimer = setInterval(() => {
    if (adminOtpResendWait.value <= 1) {
      adminOtpResendWait.value = 0;
      clearAdminOtpTimer();
      return;
    }
    adminOtpResendWait.value -= 1;
  }, 1000);
};

const cancelAdminOtp = () => {
  adminOtpStep.value = false;
  adminOtpCode.value = '';
  loginForm.value.errorMessage = '';
  clearAdminOtpTimer();
  adminOtpResendWait.value = 0;
};

const finishLogin = (token, userData) => {
  localStorage.setItem('access_token', token);
  localStorage.setItem('userData', JSON.stringify(userData));

  if (loginForm.value.status) {
    localStorage.setItem('user_credentials', JSON.stringify({ email: loginForm.value.email }));
  } else {
    localStorage.removeItem('user_credentials');
  }

  toast.success('Login successful!', { autoClose: 2000, position: 'top-right' });
  setTimeout(() => {
    if (userData.is_admin == 1 || userData.is_admin === true) router.push('/admin/dashboard');
    else router.push('/user/dashboard');
    loginForm.value.loader = false;
    cancelAdminOtp();
  }, 1200);
  emitter.emit('login');
};

const retrieveStoredCredentials = () => {
  const raw = localStorage.getItem('user_credentials');
  if (!raw) return;
  try {
    const credentials = JSON.parse(raw);
    if (credentials.email) loginForm.value.email = credentials.email;
    if (credentials.password) {
      localStorage.setItem('user_credentials', JSON.stringify({ email: credentials.email || '' }));
    }
  } catch {
    localStorage.removeItem('user_credentials');
  }
};

onMounted(() => {
  loadBranding();
  const storedStatus = localStorage.getItem('rememberMeStatus');
  loginForm.value.status = storedStatus === 'true';
  if (loginForm.value.status) retrieveStoredCredentials();
  else localStorage.removeItem('user_credentials');

  const phoneFromQuery = String(route.query.phone || '').trim();
  if (phoneFromQuery) {
    regForm.value.phone = phoneFromQuery.replace(/\D/g, '').slice(0, 10);
    goRegister();
  }
});

const login = () => {
  loginForm.value.loader = true;
  loginForm.value.errorMessage = '';
  localStorage.setItem('rememberMeStatus', loginForm.value.status);

  if (!loginForm.value.email || !loginForm.value.password) {
    loginForm.value.errorMessage = 'Please fill in all required fields';
    loginForm.value.loader = false;
    return;
  }

  axios
    .post('/login', {
      email: loginForm.value.email,
      password: loginForm.value.password,
    })
    .then((response) => {
      // Admin OTP challenge — no token yet
      if (response.data?.requires_otp) {
        loginForm.value.loader = false;
        if (response.data.success === false) {
          loginForm.value.errorMessage = response.data.message || 'Could not send admin OTP';
          return;
        }
        adminOtpStep.value = true;
        adminOtpCode.value = '';
        startAdminOtpCooldown(Number(response.data.retry_after) || 60);
        toast.success(response.data.message || 'OTP sent to your email', {
          autoClose: 2500,
          position: 'top-right',
        });
        return;
      }

      const token = response.data.access_token;
      const userData = response.data.user;
      finishLogin(token, userData);
    })
    .catch((error) => {
      loginForm.value.loader = false;
      const data = error.response?.data;
      if (data?.requires_otp) {
        loginForm.value.errorMessage = data.message || 'Could not send admin OTP';
        if (data.error_type === 'cooldown' && data.retry_after) {
          adminOtpStep.value = true;
          startAdminOtpCooldown(Number(data.retry_after) || 60);
        }
        return;
      }
      if (error.response?.status === 422) {
        loginForm.value.errorMessage = 'Please check your input and try again';
      } else if (error.response?.status === 401) {
        loginForm.value.errorMessage = data?.error || 'Invalid email or password';
      } else if (error.response?.status === 403) {
        loginForm.value.errorMessage = data?.error || 'User is inactive';
      } else if (error.response?.status === 429) {
        loginForm.value.errorMessage = data?.message || 'Too many attempts. Please wait.';
      } else if (error.response?.status === 500 && data?.message) {
        loginForm.value.errorMessage = data.message;
      } else {
        loginForm.value.errorMessage = 'Connection error. Please try again.';
      }
    });
};

const verifyAdminOtp = () => {
  loginForm.value.errorMessage = '';
  if (!/^\d{6}$/.test(String(adminOtpCode.value || '').trim())) {
    loginForm.value.errorMessage = 'Enter the 6-digit OTP from your email';
    return;
  }
  loginForm.value.loader = true;
  axios
    .post('/login/admin-otp/verify', {
      email: loginForm.value.email,
      otp: String(adminOtpCode.value).trim(),
    })
    .then((response) => {
      const token = response.data.access_token;
      const userData = response.data.user;
      if (!token || !userData) {
        loginForm.value.loader = false;
        loginForm.value.errorMessage = 'Login failed. Please try again.';
        return;
      }
      finishLogin(token, userData);
    })
    .catch((error) => {
      loginForm.value.loader = false;
      const data = error.response?.data;
      loginForm.value.errorMessage =
        data?.message || data?.error || 'Incorrect OTP. Please try again.';
      if (data?.error_type === 'otp_expired' || data?.error_type === 'too_many_attempts') {
        // Force password step again
        setTimeout(() => cancelAdminOtp(), 1200);
      }
    });
};

const resendAdminOtp = () => {
  if (adminOtpResendWait.value > 0) return;
  loginForm.value.loader = true;
  loginForm.value.errorMessage = '';
  axios
    .post('/login/admin-otp/resend', {
      email: loginForm.value.email,
      password: loginForm.value.password,
    })
    .then((response) => {
      loginForm.value.loader = false;
      if (response.data?.success === false) {
        loginForm.value.errorMessage = response.data.message || 'Could not resend OTP';
        if (response.data.retry_after) startAdminOtpCooldown(Number(response.data.retry_after));
        return;
      }
      startAdminOtpCooldown(60);
      toast.success(response.data?.message || 'OTP resent', { autoClose: 2000, position: 'top-right' });
    })
    .catch((error) => {
      loginForm.value.loader = false;
      const data = error.response?.data;
      loginForm.value.errorMessage = data?.message || data?.error || 'Could not resend OTP';
      if (data?.retry_after) startAdminOtpCooldown(Number(data.retry_after));
    });
};

/* ---------- Register ---------- */
const regForm = ref({
  name: '',
  email: '',
  phone: '',
  password: '',
  confirmPassword: '',
  acceptTerms: false,
});
const showPassword = ref(false);
const showConfirmPassword = ref(false);
const regLoading = ref(false);
const regError = ref('');
const otpStep = ref(false);
const otpCode = ref('');
const resendTimer = ref(0);
let resendInterval = null;

onUnmounted(() => {
  if (resendInterval) clearInterval(resendInterval);
  clearAdminOtpTimer();
});

const startResendCooldown = (seconds = 120) => {
  resendTimer.value = seconds;
  if (resendInterval) clearInterval(resendInterval);
  resendInterval = setInterval(() => {
    if (resendTimer.value > 0) resendTimer.value -= 1;
    else clearInterval(resendInterval);
  }, 1000);
};

const validateReg = () => {
  if (regForm.value.password !== regForm.value.confirmPassword) {
    regError.value = 'Passwords do not match.';
    return false;
  }
  if (regForm.value.password.length < 6) {
    regError.value = 'Password must be at least 6 characters long.';
    return false;
  }
  return true;
};

const submitRegister = async () => {
  regError.value = '';
  if (!validateReg()) return;
  regLoading.value = true;
  try {
    const res = await axios.post('/register', {
      name: regForm.value.name,
      email: regForm.value.email,
      phone: regForm.value.phone,
      password: regForm.value.password,
    });
    toast.success(res.data?.message || 'Your profile is in review. Please wait for admin approval.', {
      autoClose: 4500,
      position: 'top-right',
    });
    setTimeout(() => goLogin(), 4500);
  } catch (error) {
    const msg = error.response?.data?.message || 'Registration failed. Please try again.';
    regError.value = msg;
    toast.error(msg, { autoClose: 4000, position: 'top-right' });
  } finally {
    regLoading.value = false;
  }
};

/*
const sendOtp = async () => {
  regError.value = '';
  if (!validateReg()) return;
  regLoading.value = true;
  try {
    await axios.post('/register/send-otp', regForm.value);
    otpStep.value = true;
    otpCode.value = '';
    startResendCooldown();
    toast.success('6-digit OTP sent to your email! Please check your inbox.', {
      autoClose: 3500,
      position: 'top-right',
    });
  } catch (error) {
    if (error.response?.status === 429) {
      otpStep.value = true;
      startResendCooldown(error.response?.data?.retry_after || 120);
    }
    const msg = error.response?.data?.message || 'Failed to send OTP. Please try again.';
    regError.value = msg;
    toast.error(msg, { autoClose: 4000, position: 'top-right' });
  } finally {
    regLoading.value = false;
  }
};

const verifyAndRegister = async () => {
  regError.value = '';
  if (!/^\d{6}$/.test(otpCode.value.trim())) {
    regError.value = 'Please enter a valid 6-digit OTP.';
    return;
  }
  regLoading.value = true;
  try {
    const res = await axios.post('/register', {
      ...regForm.value,
      otp: otpCode.value.trim(),
    });
    toast.success(res.data?.message || 'Email verified! Registration request sent for admin approval.', {
      autoClose: 3000,
      position: 'top-right',
    });
    setTimeout(() => goLogin(), 1800);
  } catch (error) {
    const msg = error.response?.data?.message || 'Invalid or expired OTP. Please try again.';
    regError.value = msg;
    toast.error(msg, { autoClose: 4000, position: 'top-right' });
  } finally {
    regLoading.value = false;
  }
};
*/
</script>

<style scoped>
.ao-flip-page {
  overflow-x: clip !important;
  overflow-y: auto !important;
  height: auto !important;
  min-height: 100vh;
  perspective: 1400px;
  -webkit-perspective: 1400px;
}

.ao-flip-scene {
  width: 100%;
  max-width: 980px;
  perspective: 1400px;
  -webkit-perspective: 1400px;
  transform-style: preserve-3d;
  -webkit-transform-style: preserve-3d;
}

.ao-flip-inner {
  display: grid;
  position: relative;
  transform-style: preserve-3d;
  -webkit-transform-style: preserve-3d;
  transform: rotateY(0deg);
  transition: transform 0.85s cubic-bezier(0.4, 0.05, 0.2, 1);
  will-change: transform;
}

.ao-flip-inner.is-flipped {
  transform: rotateY(180deg);
}

.ao-flip-face {
  grid-area: 1 / 1;
  width: 100%;
  backface-visibility: hidden;
  -webkit-backface-visibility: hidden;
  transform-style: preserve-3d;
  -webkit-transform-style: preserve-3d;
  pointer-events: none;
}

.ao-flip-front {
  transform: rotateY(0deg);
  z-index: 2;
}

.ao-flip-back {
  transform: rotateY(180deg);
  z-index: 1;
}

.ao-flip-inner:not(.is-flipped) .ao-flip-front,
.ao-flip-inner.is-flipped .ao-flip-back {
  pointer-events: auto;
}

.ao-flip-link {
  border: none;
  background: transparent;
  color: #3f5bd9;
  font-weight: 700;
  font-size: inherit;
  cursor: pointer;
  padding: 0;
  margin-left: 4px;
  font-family: inherit;
}

.ao-flip-link:hover {
  text-decoration: underline;
}

.ao-otp-input {
  letter-spacing: 6px !important;
  font-weight: 700 !important;
  font-size: 16px !important;
}

.ao-otp-actions {
  display: flex;
  justify-content: space-between;
  align-items: center;
  font-size: 13px;
  margin-top: 4px;
}

.ao-text-btn {
  background: none;
  border: none;
  color: #5c6478;
  font-weight: 600;
  cursor: pointer;
  padding: 0;
  font-family: inherit;
}

.ao-text-btn--accent {
  color: #3f5bd9;
  font-weight: 700;
}

.ao-text-btn:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

.mg-spinner {
  display: inline-block;
  width: 14px;
  height: 14px;
  border: 2px solid rgba(255, 255, 255, 0.35);
  border-top-color: #fff;
  border-radius: 50%;
  animation: aoSpin 0.7s linear infinite;
  vertical-align: -2px;
  margin-right: 6px;
}

@keyframes aoSpin {
  to { transform: rotate(360deg); }
}

@media (max-width: 820px) {
  .ao-flip-scene {
    max-width: 440px;
  }
}

@media (prefers-reduced-motion: reduce) {
  .ao-flip-inner {
    transition: none;
  }
}
</style>
