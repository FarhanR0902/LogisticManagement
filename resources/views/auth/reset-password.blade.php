<!DOCTYPE html>
<html>
<head>
    <title>Reset Password - Sistem Logistik</title>
    @include('auth.partials.style')
</head>
<body>

<div class="box">

    <div class="logo">
        <img src="https://yt3.ggpht.com/a/AATXAJzSu0_dWz3o0wVQBeVNEvS90WOnkRTh678MpQ=s900-c-k-c0xffffffff-no-rj-mo" alt="Logo">
        <h3>LOGISTIK TRANSPORT SYSTEM</h3>
    </div>

    <h2>PASSWORD BARU</h2>
    <p class="desc">Verifikasi berhasil. Buat password baru kamu (min. 6 karakter).</p>

    @if($errors->any())
        <p class="error">{{ $errors->first() }}</p>
    @endif

    <form method="POST" action="{{ route('password.reset.update') }}">
        @csrf
        <input type="password" name="password" placeholder="Password baru" required minlength="6">
        <input type="password" name="password_confirmation" placeholder="Ulangi password baru" required minlength="6">
        <button type="submit">SIMPAN PASSWORD</button>
    </form>

    <div class="info-akun">
        <a href="{{ route('password.forgot') }}">&larr; Ulangi verifikasi</a>
    </div>

</div>

</body>
</html>