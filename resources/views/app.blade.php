<!doctype html>
<html lang="en" class="light-style layout-menu-fixed layout-navbar-fixed layout-compact" dir="ltr" data-theme="theme-default" data-assets-path="/assets/" data-template="vertical-menu-template">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <meta name="csrf-token" content="{{ csrf_token() }}" />

  <title>Procurement</title>

  {{-- Vuexy CSS (VERTICAL MENU TEMPLATE) --}}
  <link rel="stylesheet" href="/assets/vendor/fonts/tabler-icons.css" />
  <link rel="stylesheet" href="/assets/vendor/css/core.css" />
  <link rel="stylesheet" href="/assets/vendor/css/theme-default.css" />
  <link rel="stylesheet" href="/assets/css/demo.css" />

  {{-- Helpers must load before config/menu --}}
  <script src="/assets/vendor/js/helpers.js"></script>
  <script src="/assets/js/config.js"></script>

  @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body>
  <div id="app"></div>

  {{-- Vuexy JS --}}
  <script src="/assets/vendor/libs/popper/popper.js"></script>
  <script src="/assets/vendor/js/bootstrap.js"></script>
  <script src="/assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.js"></script>
  <script src="/assets/vendor/js/menu.js"></script>
  <script src="/assets/js/main.js"></script>
</body>
</html>