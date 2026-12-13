import { reactive, computed } from 'vue';
import axios from '@axios';

const DEFAULT_NAME = 'Good Trade';
const DEFAULT_TITLE = 'Good Trade - Trading with AI and Gain Profit';
const DEFAULT_LOGO = '/logo.png';

const state = reactive({
  siteName: DEFAULT_NAME,
  siteTitle: DEFAULT_TITLE,
  siteLogoUrl: DEFAULT_LOGO,
  loaded: false,
  loading: false,
});

let loadPromise = null;

export function useBranding() {
  const siteName = computed(() => state.siteName || DEFAULT_NAME);
  const siteTitle = computed(() => state.siteTitle || DEFAULT_TITLE);
  const siteLogoUrl = computed(() => state.siteLogoUrl || DEFAULT_LOGO);
  const brandTitle = computed(() => siteTitle.value);

  return {
    state,
    siteName,
    siteTitle,
    siteLogoUrl,
    brandTitle,
    loadBranding,
    applyBranding,
  };
}

export async function loadBranding(force = false) {
  if (state.loaded && !force) return state;
  if (loadPromise && !force) return loadPromise;

  state.loading = true;
  loadPromise = axios
    .get('/branding')
    .then((res) => {
      const data = res.data?.data;
      if (data) applyBranding(data);
      state.loaded = true;
      return state;
    })
    .catch(() => {
      state.loaded = true;
      return state;
    })
    .finally(() => {
      state.loading = false;
      loadPromise = null;
    });

  return loadPromise;
}

export function applyBranding(data = {}) {
  const name = String(data.site_name || '').trim() || DEFAULT_NAME;
  const title = String(data.site_title || '').trim() || DEFAULT_TITLE;
  const logo = String(data.site_logo_url || '').trim() || DEFAULT_LOGO;
  state.siteName = name;
  state.siteTitle = title;
  state.siteLogoUrl = logo;
  if (typeof document !== 'undefined') {
    document.title = title;
  }
}

export default state;
