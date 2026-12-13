<!DOCTYPE html>
<html lang="en">
  <head>
    @php
      $brandName = \App\Support\Branding::name();
      $brandTitle = \App\Support\Branding::title();
      $brandLogo = \App\Support\Branding::logoUrl();
    @endphp
    <meta charset="UTF-8" />
    <link rel="icon" type="image/png" href="{{ $brandLogo }}" />
    <link rel="shortcut icon" type="image/png" href="{{ $brandLogo }}" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>{{ $brandTitle }}</title>
    <meta name="description" content="{{ $brandName }} - The best trading platform for futures and options. Trade smarter, faster, and safer with our advanced tools and 24/7 support." />
    <meta name="keywords" content="trading, futures, options, forex, stocks, cryptocurrency, trading platform, {{ $brandName }}" />
    <meta name="application-name" content="{{ $brandName }}" />
    <meta name="apple-mobile-web-app-title" content="{{ $brandName }}" />
    <meta name="theme-color" content="#00ff88" />
    <meta property="og:title" content="{{ $brandTitle }}" />
    <meta property="og:description" content="The best trading platform for futures and options. Trade smarter, faster, and safer with our advanced tools and 24/7 support." />
    <meta property="og:type" content="website" />
    <meta property="og:image" content="{{ $brandLogo }}" />
    <meta name="twitter:card" content="summary_large_image" />
    <meta name="twitter:title" content="{{ $brandTitle }}" />
    <meta name="twitter:description" content="The best trading platform for futures and options. Trade smarter, faster, and safer with our advanced tools and 24/7 support." />
    <meta name="twitter:image" content="{{ $brandLogo }}" />
	<link rel="preconnect" href="https://fonts.googleapis.com">
	<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
	<link href="https://fonts.googleapis.com/css2?family=Fira+Sans:ital,wght@0,400;0,700;0,900;1,400;1,700;1,900&family=JetBrains+Mono:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
	<link href="https://fonts.googleapis.com/css2?family=Material+Icons" rel="stylesheet">
  </head>
  
<div id="app"></div>

@vite('resources/js/app.js')
    
</body>
</html>
