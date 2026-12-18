/// Same backend the Vue user app hits (`https://good-trade.online/api/...`).
class AppConfig {
  static const String apiBaseUrl = 'https://good-trade.online/api';
  static const String siteName = 'Good Trade';
  static const String logoAsset = 'assets/logo.png';

  /// Must match server `MOBILE_APP_KEY` / `config('security.mobile_app_key')`.
  static const String mobileAppKey = 'gt-mobile-app-v1-goodtrade';
  static const String mobileAppClient = 'mobile';
}
