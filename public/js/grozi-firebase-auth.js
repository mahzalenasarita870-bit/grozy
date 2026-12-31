/**
 * Grozi Real Firebase Web Auth (Email/Password + Google Sign-In)
 * Terhubung ke 1 project Firebase: grocery-app-4b943
 * - Email Login: verifikasi ke Firebase Auth; jika akun terdaftar di MySQL (Seeder/Admin/Seller), otomatis verifikasi bcrypt ke Laravel /login
 * - Google Sign-In: popup + fallback redirect jika popup diblokir browser
 * - Otomatis menyinkronkan user ke database MySQL Laravel (/auth/firebase-session).
 */
import { initializeApp } from 'https://www.gstatic.com/firebasejs/11.1.0/firebase-app.js';
import {
  getAuth,
  GoogleAuthProvider,
  signInWithPopup,
  signInWithRedirect,
  getRedirectResult,
  signInWithEmailAndPassword,
  createUserWithEmailAndPassword,
  updateProfile,
} from 'https://www.gstatic.com/firebasejs/11.1.0/firebase-auth.js';

const cfg = window.GROZI_FIREBASE_CONFIG;
const app = initializeApp(cfg);
const auth = getAuth(app);
const googleProvider = new GoogleAuthProvider();
googleProvider.setCustomParameters({ prompt: 'select_account' });

function showAuthError(msg) {
  const box = document.getElementById('firebaseAuthError');
  if (!box) return alert(msg);
  box.style.display = 'flex';
  box.innerHTML = '<i class="fas fa-exclamation-circle"></i><span>' + msg + '</span>';
}

function friendlyFirebaseError(err) {
  const code = err?.code || '';
  if (code === 'auth/user-not-found' || code === 'auth/invalid-credential' || code === 'auth/wrong-password') {
    return 'Akun belum terdaftar atau password salah. Silakan daftar terlebih dahulu!';
  }
  if (code === 'auth/email-already-in-use') {
    return 'Email ini sudah terdaftar di Firebase. Silakan langsung masuk.';
  }
  if (code === 'auth/weak-password') {
    return 'Password terlalu lemah (minimal 6 karakter).';
  }
  if (code === 'auth/invalid-email') {
    return 'Format email tidak valid.';
  }
  if (code === 'auth/popup-closed-by-user') {
    return 'Popup login Google ditutup sebelum selesai.';
  }
  if (code === 'auth/unauthorized-domain') {
    return `Domain "${window.location.hostname}" belum diizinkan pada Firebase project "${cfg.authDomain}". Pastikan membuka lewat http://localhost:8000 atau tambahkan "${window.location.hostname}" di Firebase Console project yang sesuai (${cfg.projectId}).`;
  }
  if (code === 'auth/operation-not-allowed') {
    return 'Provider login ini belum diaktifkan di Firebase Console → Authentication → Sign-in method.';
  }
  return err?.message || 'Autentikasi Firebase gagal.';
}

async function syncToLaravelSession(user, provider, phone = '', fallbackName = '') {
  const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
  const res = await fetch('/auth/firebase-session', {
    method: 'POST',
    headers: {
      'Content-Type': 'application/json',
      'Accept': 'application/json',
      'X-CSRF-TOKEN': csrf,
    },
    body: JSON.stringify({
      firebase_uid: user.uid,
      email: user.email,
      name: user.displayName || fallbackName || (user.email ? user.email.split('@')[0] : 'Pelanggan Grozi'),
      phone: phone || null,
      auth_provider: provider,
      avatar_url: user.photoURL || null,
    }),
  });
  const data = await res.json();
  if (!res.ok || !data.success) {
    throw new Error(data.message || 'Gagal menyinkronkan akun ke database MySQL.');
  }
  window.location.href = data.redirect || '/';
}

async function tryLaravelMysqlLogin(email, password) {
  const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
  const res = await fetch('/login', {
    method: 'POST',
    headers: {
      'Content-Type': 'application/json',
      'Accept': 'application/json',
      'X-CSRF-TOKEN': csrf,
    },
    body: JSON.stringify({ email, password }),
  });
  const data = await res.json().catch(() => ({}));
  if (res.ok && data.success) {
    window.location.href = data.redirect || '/akun';
    return true;
  }
  return false;
}

// Tangani hasil redirect Google Sign-In jika sebelumnya fallback dari popup-blocked
getRedirectResult(auth)
  .then(async (result) => {
    if (result?.user) {
      await syncToLaravelSession(result.user, 'google');
    }
  })
  .catch((err) => {
    if (err?.code) showAuthError(friendlyFirebaseError(err));
  });

// Google Sign-In Button (Popup + Fallback Redirect) — Pelanggan
const googleBtn = document.getElementById('btnFirebaseGoogle');
if (googleBtn) {
  googleBtn.addEventListener('click', async () => {
    googleBtn.disabled = true;
    const orig = googleBtn.innerHTML;
    googleBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Menghubungkan Google...';
    try {
      const cred = await signInWithPopup(auth, googleProvider);
      await syncToLaravelSession(cred.user, 'google');
    } catch (err) {
      if (err?.code === 'auth/popup-blocked') {
        googleBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Mengalihkan ke Google...';
        await signInWithRedirect(auth, googleProvider);
        return;
      }
      showAuthError(friendlyFirebaseError(err));
      googleBtn.disabled = false;
      googleBtn.innerHTML = orig;
    }
  });
}

// Google Sign-In Button — Toko Penjual (/toko-login)
async function syncSellerToLaravelSession(user) {
  const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
  const res = await fetch('/auth/firebase-seller-session', {
    method: 'POST',
    headers: {
      'Content-Type': 'application/json',
      'Accept': 'application/json',
      'X-CSRF-TOKEN': csrf,
    },
    body: JSON.stringify({
      firebase_uid: user.uid,
      email: user.email,
      name: user.displayName || (user.email ? user.email.split('@')[0] : 'Penjual Grozi'),
      avatar_url: user.photoURL || null,
    }),
  });
  const data = await res.json();
  if (!res.ok || !data.success) {
    throw new Error(data.message || 'Gagal masuk dengan akun Google Toko.');
  }
  window.location.href = data.redirect || '/admin';
}

const googleSellerBtn = document.getElementById('btnFirebaseGoogleSeller');
if (googleSellerBtn) {
  googleSellerBtn.addEventListener('click', async () => {
    googleSellerBtn.disabled = true;
    const orig = googleSellerBtn.innerHTML;
    googleSellerBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Menghubungkan Google...';
    try {
      const cred = await signInWithPopup(auth, googleProvider);
      await syncSellerToLaravelSession(cred.user);
    } catch (err) {
      if (err?.code === 'auth/popup-blocked') {
        googleSellerBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Mengalihkan ke Google...';
        await signInWithRedirect(auth, googleProvider);
        return;
      }
      showAuthError(friendlyFirebaseError(err));
      googleSellerBtn.disabled = false;
      googleSellerBtn.innerHTML = orig;
    }
  });
}

// Firebase Email/Password Login (dengan fallback verifikasi bcrypt MySQL asli)
const loginForm = document.getElementById('firebaseLoginForm');
if (loginForm) {
  loginForm.addEventListener('submit', async (e) => {
    e.preventDefault();
    const email = loginForm.querySelector('[name="email"]').value.trim();
    const password = loginForm.querySelector('[name="password"]').value;
    const btn = loginForm.querySelector('button[type="submit"]');
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Memverifikasi akun...';
    try {
      const cred = await signInWithEmailAndPassword(auth, email, password);
      await syncToLaravelSession(cred.user, 'email');
    } catch (err) {
      const code = err?.code || '';
      if (code === 'auth/invalid-credential' || code === 'auth/user-not-found' || code === 'auth/wrong-password') {
        const mysqlOk = await tryLaravelMysqlLogin(email, password);
        if (mysqlOk) return;
      }
      showAuthError(friendlyFirebaseError(err));
      btn.disabled = false;
      btn.innerHTML = '<i class="fas fa-sign-in-alt"></i> Masuk dengan Firebase';
    }
  });
}

// Firebase Email/Password Register
const registerForm = document.getElementById('firebaseRegisterForm');
if (registerForm) {
  registerForm.addEventListener('submit', async (e) => {
    e.preventDefault();
    const name = registerForm.querySelector('[name="name"]').value.trim();
    const email = registerForm.querySelector('[name="email"]').value.trim();
    const phone = registerForm.querySelector('[name="phone"]').value.trim();
    const password = registerForm.querySelector('[name="password"]').value;
    const confirm = registerForm.querySelector('[name="password_confirmation"]').value;

    if (password !== confirm) {
      showAuthError('Password dan konfirmasi password tidak sama!');
      return;
    }
    if (!/^(\+62|62|0)[0-9]{8,13}$/.test(phone)) {
      showAuthError('Format No. HP tidak valid. Contoh: 081234567890');
      return;
    }

    const btn = registerForm.querySelector('button[type="submit"]');
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Mendaftarkan ke Firebase...';
    try {
      const cred = await createUserWithEmailAndPassword(auth, email, password);
      await updateProfile(cred.user, { displayName: name });
      await syncToLaravelSession(cred.user, 'email', phone, name);
    } catch (err) {
      showAuthError(friendlyFirebaseError(err));
      btn.disabled = false;
      btn.innerHTML = '<i class="fas fa-check-circle"></i> Daftar via Firebase';
    }
  });
}
