<!DOCTYPE html>
<html>
<head>
    <title>Lupa Password - Sistem Logistik</title>
    @include('auth.partials.style')
</head>
<body>

<div class="box">

    <div class="logo">
        <img src="https://yt3.ggpht.com/a/AATXAJzSu0_dWz3o0wVQBeVNEvS90WOnkRTh678MpQ=s900-c-k-c0xffffffff-no-rj-mo" alt="Logo">
        <h3>LOGISTIK TRANSPORT SYSTEM</h3>
    </div>

    <h2>LUPA PASSWORD</h2>
    <p class="desc">Masukkan username dan nama lengkap yang terdaftar untuk verifikasi.</p>

    @if(session('error'))
        <p class="error">{{ session('error') }}</p>
    @endif
    @if($errors->any())
        <p class="error">{{ $errors->first() }}</p>
    @endif

    <form method="POST" action="{{ route('password.verify') }}">
        @csrf
        <input type="text" name="username" placeholder="Username" value="{{ old('username') }}" required>
        <input type="text" name="name" placeholder="Nama Lengkap" value="{{ old('name') }}" required>
        <button type="submit">VERIFIKASI</button>
    </form>

    <div class="info-akun">
        <a href="{{ url('/login') }}">&larr; Kembali ke Login</a>
    </div>

</div>

</body>
</html>