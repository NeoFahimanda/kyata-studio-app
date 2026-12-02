<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#23365c">
    <title>Masuk - Kyata Art Studio</title>
    <style>
        * { box-sizing: border-box; }
        body { min-height: 100vh; margin: 0; padding: 32px; display: grid; place-items: center; background: #edf1f8; color: #24334e; font-family: Inter, ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif; }
        .login-card { display: grid; grid-template-columns: 1fr 1fr; width: min(1000px, 100%); min-height: 590px; overflow: hidden; border-radius: 26px; background: #fff; box-shadow: 0 24px 70px rgba(30, 48, 82, .14); }
        .login-brand { position: relative; display: flex; flex-direction: column; justify-content: space-between; overflow: hidden; padding: 48px; background: #23365c; color: #fff; }
        .login-brand::before, .login-brand::after { position: absolute; content: ""; border: 1px solid rgba(255,255,255,.12); border-radius: 50%; }
        .login-brand::before { width: 420px; height: 420px; right: -170px; bottom: 38px; }
        .login-brand::after { width: 320px; height: 320px; right: -120px; bottom: 88px; }
        .brand-logo { position: relative; z-index: 1; width: 215px; height: auto; }
        .brand-message { position: relative; z-index: 1; max-width: 370px; margin-bottom: 30px; }
        .brand-message p { margin: 0 0 14px; color: #b2c0dc; font-size: 12px; font-weight: 700; letter-spacing: .16em; text-transform: uppercase; }
        .brand-message h1 { margin: 0; color: #fff; font-size: clamp(36px, 5vw, 52px); line-height: 1.08; letter-spacing: -.045em; }
        .brand-message span { display: block; margin-top: 18px; color: #cbd4e4; font-size: 15px; line-height: 1.7; }
        .brand-note { position: relative; z-index: 1; margin: 0; color: #b2c0dc; font-size: 12px; }
        .login-content { display: flex; flex-direction: column; justify-content: center; padding: 56px clamp(32px, 5vw, 66px); }
        .login-content h2 { margin: 0; color: #24334e; font-size: 30px; letter-spacing: -.035em; }
        .login-subtitle { margin: 8px 0 22px; color: #74829a; font-size: 14px; }
        .alert-success { margin-bottom: 18px; padding: 11px 13px; border: 1px solid #c9e6d5; border-radius: 10px; background: #eaf7ef; color: #286547; font-size: 13px; }
        label { display: block; margin: 16px 0 7px; color: #465876; font-size: 13px; font-weight: 600; }
        .field { width: 100%; min-height: 46px; padding: 0 14px; border: 1px solid #dce3f0; border-radius: 10px; outline: none; background: #fbfcff; color: #24334e; font: inherit; }
        .field:focus { border-color: #5875bc; box-shadow: 0 0 0 3px rgba(88,117,188,.16); }
        .error { margin-top: 6px; color: #b42318; font-size: 13px; }
        .checkbox-row { display: flex; align-items: center; gap: 9px; margin-top: 17px; }
        .checkbox-row input { width: 16px; height: 16px; margin: 0; accent-color: #5875bc; }
        .checkbox-row label { margin: 0; color: #687971; font-size: 13px; font-weight: 400; }
        .login-button { width: 100%; min-height: 48px; margin-top: 22px; border: 0; border-radius: 10px; background: #5875bc; color: #fff; font: inherit; font-size: 14px; font-weight: 650; cursor: pointer; transition: background .2s, transform .2s; }
        .login-button:hover { transform: translateY(-1px); background: #4764a7; }
        .back-link { display: block; margin-top: 20px; color: #74829a; font-size: 13px; text-align: center; text-decoration: none; }
        .back-link:hover { color: #4764a7; }
        @media (max-width: 700px) {
            body { padding: 16px; }
            .login-card { grid-template-columns: 1fr; min-height: 0; border-radius: 22px; }
            .login-brand { min-height: 250px; padding: 28px; }
            .brand-logo { width: 170px; }
            .brand-message { margin: 38px 0 0; }
            .brand-message p, .brand-message span, .brand-note { display: none; }
            .brand-message h1 { max-width: 330px; font-size: 35px; }
            .login-content { padding: 34px 28px 38px; }
        }
    </style>
</head>
<body>
    <main class="login-card">
        <section class="login-brand">
            <a href="{{ route('home') }}" aria-label="Kembali ke halaman utama">
                <img class="brand-logo" src="{{ asset('images/kyata-logo.png') }}" alt="Kyata Art Studio">
            </a>
            <div class="brand-message">
                <p>Senang melihatmu kembali</p>
                <h1>Kreasi dimulai dari sini.</h1>
                <span>Masuk untuk mengelola produk, pelanggan, dan pesanan studio.</span>
            </div>
            <p class="brand-note">Ruang kerja tim Kyata Art Studio</p>
        </section>
        <section class="login-content">
            <h2>Selamat datang</h2>
            <p class="login-subtitle">Masuk ke akun studio kamu.</p>

            @if (session('success'))
                <div class="alert-success">{{ session('success') }}</div>
            @endif

            <form action="{{ route('login') }}" method="POST">
                @csrf

                <label for="email">Email</label>
                <input class="field" type="email" name="email" id="email" value="{{ old('email') }}" placeholder="nama@kyata.studio" autocomplete="username" required autofocus>
                @error('email')
                    <div class="error">{{ $message }}</div>
                @enderror

                <label for="password">Password</label>
                <input class="field" type="password" name="password" id="password" placeholder="Masukkan password" autocomplete="current-password" required>
                @error('password')
                    <div class="error">{{ $message }}</div>
                @enderror

                <div class="checkbox-row">
                    <input type="checkbox" name="remember" id="remember">
                    <label for="remember">Ingat saya</label>
                </div>

                <button type="submit" class="login-button">Masuk ke studio</button>
            </form>
            <a class="back-link" href="{{ route('home') }}">Kembali ke halaman utama</a>
        </section>
    </main>
</body>
</html>
