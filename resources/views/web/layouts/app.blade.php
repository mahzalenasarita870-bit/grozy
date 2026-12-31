<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>@yield('title', 'Grozi — Marketplace Bahan Makanan Segar')</title>
  <link rel="stylesheet" href="{{ asset('vendor/fontawesome/css/all.min.css') }}">
  <link rel="stylesheet" href="{{ asset('vendor/leaflet/leaflet.css') }}">
  <link rel="stylesheet" href="{{ asset('css/grozi-web.css') }}">
  @stack('styles')
</head>
<body>
  @include('web.partials.navbar')

  <main>
    <div class="container-grozi" style="padding-top:16px;">
      @if(session('success'))
        <div class="alert-g alert-g-success">
          <i class="fas fa-check-circle"></i>
          <span>{{ session('success') }}</span>
        </div>
      @endif

      @if($errors->any())
        <div class="alert-g alert-g-error">
          <i class="fas fa-exclamation-circle"></i>
          <div>
            @foreach($errors->all() as $err)
              <div>{{ $err }}</div>
            @endforeach
          </div>
        </div>
      @endif
    </div>

    @yield('content')
  </main>

  @include('web.partials.footer')

  <script src="{{ asset('vendor/leaflet/leaflet.js') }}"></script>
  <script src="{{ asset('js/grozi-web.js') }}"></script>
  @stack('scripts')
</body>
</html>
