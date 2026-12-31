<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>Login Admin &amp; Toko Penjual | Grozi</title>
  <link rel="stylesheet" href="{{ asset('vendor/fontawesome/css/all.min.css') }}">
  <link rel="stylesheet" href="{{ asset('vendor/adminlte/adminlte.min.css') }}">
  <style>
    body.login-page { background: linear-gradient(135deg, #fee2e2 0%, #ffffff 50%, #f1f5f9 100%); }
    .btn-grozi { background: #E82727; color: #fff; font-weight: 600; border: none; }
    .btn-grozi:hover { background: #B91C1C; color: #fff; }
    .btn-google { background: #fff; color: #0f172a; border: 1.5px solid #cbd5e1; font-weight: 600; }
    .btn-google:hover { background: #f8fafc; border-color: #E82727; color: #E82727; }
    .alert-g-err { display: none; align-items: center; gap: 8px; background: #fee2e2; color: #991b1b; border: 1px solid #fecaca; border-radius: 8px; padding: 9px 12px; font-size: .84rem; margin-bottom: 12px; }
  </style>
</head>
<body class="hold-transition login-page">
<div class="login-box" style="width:440px;max-width:94%;">
  <div class="card card-outline card-danger shadow-lg" style="border-radius:14px;overflow:hidden;">
    <div class="card-header text-center bg-white pt-4 pb-3">
      <img src="{{ asset('images/brand/logo.png') }}" alt="Grozi" style="width:66px;height:66px;object-fit:contain;" class="mb-1">
      <h2 class="font-weight-bold mb-0" style="color:#E82727;">GROZI ADMIN &amp; TOKO</h2>
      <small class="text-muted">Dashboard Terpadu • 1 Firebase • 1 API • 1 Database MySQL</small>
    </div>
    <div class="card-body px-4 pb-4">
      @if($errors->any())
        <div class="alert alert-danger py-2 text-sm">{{ $errors->first() }}</div>
      @endif
      <div id="firebaseAuthError" class="alert-g-err"></div>

      <form method="POST" action="{{ route('admin.login.post') }}">
        @csrf
        <div class="input-group mb-3">
          <input type="email" name="email" value="{{ old('email') }}" class="form-control" placeholder="Email Admin / Email Toko" required>
          <div class="input-group-append"><div class="input-group-text"><span class="fas fa-envelope"></span></div></div>
        </div>
        <div class="input-group mb-3">
          <input type="password" name="password" class="form-control" placeholder="Password" required>
          <div class="input-group-append"><div class="input-group-text"><span class="fas fa-lock"></span></div></div>
        </div>
        <button type="submit" class="btn btn-grozi btn-block py-2">
          <i class="fas fa-sign-in-alt mr-1"></i> Masuk Dashboard
        </button>
      </form>

      <div class="text-center text-muted text-xs my-2">— ATAU —</div>

      <button type="button" id="btnFirebaseGoogleSeller" class="btn btn-google btn-block py-2">
        <i class="fab fa-google text-danger mr-1"></i> Masuk Toko dengan Google (Firebase)
      </button>

      <div class="mt-3 p-2 bg-light rounded text-xs text-muted border">
        <div class="font-weight-bold text-dark mb-1"><i class="fas fa-shield-alt text-danger"></i> Akun Demo (Password: <code>password</code>):</div>
        <div>• <b>Admin Web (Semua Sistem &amp; Sync):</b> <code>admin@grozi.app</code></div>
        <div>• <b>Toko Fresh Fruit:</b> <code>freshfruit@grozi.app</code></div>
        <div>• <b>Toko Daging:</b> <code>daging@grozi.app</code> • <b>Frozen:</b> <code>frozenfood@grozi.app</code></div>
        <div>• <b>Minuman:</b> <code>minuman@grozi.app</code> • <b>Roti:</b> <code>roti@grozi.app</code></div>
        <div>• <b>Sembako:</b> <code>sembako@grozi.app</code> • <b>Dapur:</b> <code>dapur@grozi.app</code> • <b>Sayur:</b> <code>sayur@grozi.app</code></div>
        <div class="mt-1 text-danger"><i class="fas fa-ban"></i> Akun <b>Pelanggan</b> diblokir dari panel ini.</div>
      </div>

      <div class="d-flex justify-content-between mt-3 text-xs">
        <a href="{{ route('web.home') }}" class="text-secondary"><i class="fas fa-globe"></i> Web Toko</a>
        <a href="{{ route('web.login') }}" class="text-primary">Login Pelanggan →</a>
      </div>
    </div>
  </div>
</div>

<script>
  window.GROZI_FIREBASE_CONFIG = {
    apiKey: @json(config('grozi.firebase.api_key')),
    authDomain: @json(config('grozi.firebase.auth_domain')),
    projectId: @json(config('grozi.firebase.project_id')),
    storageBucket: @json(config('grozi.firebase.storage_bucket')),
    messagingSenderId: @json(config('grozi.firebase.messaging_sender_id')),
    appId: @json(config('grozi.firebase.app_id')),
  };
</script>
<script type="module" src="{{ asset('js/grozi-firebase-auth.js') }}"></script>
</body>
</html>
