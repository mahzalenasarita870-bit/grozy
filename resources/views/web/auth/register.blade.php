@extends('web.layouts.app')
@section('title', 'Daftar Akun (Firebase Auth) | Grozi')

@section('content')
<section class="section-grozi">
  <div class="container-grozi" style="max-width:480px;">
    <div class="card-grozi">
      <div style="text-align:center;margin-bottom:20px;">
        <img src="{{ asset('images/brand/logo.png') }}" alt="Grozi" style="width:64px;height:64px;object-fit:contain;margin:0 auto 10px;">
        <h1 style="margin:0 0 6px;font-size:1.5rem;">Buat Akun Baru</h1>
        <p style="margin:0;color:#64748b;font-size:0.86rem;">
          Tersimpan otomatis di <b>Firebase Auth ({{ config('grozi.firebase.project_id') }})</b> &amp; database MySQL.
        </p>
      </div>

      <div id="firebaseAuthError" class="alert-g alert-g-error" style="display:none;"></div>

      <form id="firebaseRegisterForm" method="POST" action="{{ route('web.register.post') }}">
        @csrf
        <div class="form-group-g">
          <label>Nama Lengkap</label>
          <input name="name" value="{{ old('name') }}" class="input-g" placeholder="Budi Santoso" required>
        </div>
        <div class="form-group-g">
          <label>Email Aktif</label>
          <input type="email" name="email" value="{{ old('email') }}" class="input-g" placeholder="budi@gmail.com" required>
        </div>
        <div class="form-group-g">
          <label>No. HP / WhatsApp</label>
          <input name="phone" value="{{ old('phone') }}" class="input-g" placeholder="081234567890" required>
        </div>
        <div class="form-group-g">
          <label>Password</label>
          <input type="password" name="password" class="input-g" placeholder="Minimal 6 karakter" required>
        </div>
        <div class="form-group-g">
          <label>Konfirmasi Password</label>
          <input type="password" name="password_confirmation" class="input-g" placeholder="Ulangi password" required>
        </div>
        <button type="submit" class="btn-g btn-g-primary btn-g-block">
          <i class="fas fa-check-circle"></i> Daftar via Firebase
        </button>
      </form>

      <div style="text-align:center;color:#94a3b8;font-size:0.8rem;margin:14px 0;">— ATAU —</div>

      <button type="button" id="btnFirebaseGoogle" class="btn-g btn-g-outline btn-g-block">
        <i class="fab fa-google" style="color:#e82727;"></i> Daftar dengan Google Asli
      </button>

      <p style="text-align:center;font-size:0.88rem;margin:18px 0 0;">
        Sudah punya akun? <a href="{{ route('web.login') }}" style="color:#e82727;font-weight:700;">Masuk di sini</a>
      </p>
    </div>
  </div>
</section>
@endsection

@push('scripts')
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
@endpush
