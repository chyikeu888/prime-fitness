{{-- Admin Login — Standalone Page (no sidebar layout) --}}
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Admin — Prime Fitness</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:ital,wght@0,900;1,900&family=Figtree:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root { --font-barlow:'Barlow Condensed',sans-serif; --font-figtree:'Figtree',sans-serif; --cyan:#29c2ec; --cyan-dark:#04202a; --bg:#0f131a; --card:#1a212c; --text:#eef6fa; --muted:#9fb2bd; --red:#e23b3b; --line:rgba(159,178,189,0.18); }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { background: var(--bg); color: var(--text); font-family: var(--font-figtree); min-height: 100vh; display: grid; place-items: center; }
        .login-box { width: min(420px, calc(100% - 40px)); }
        .brand { display:flex; align-items:center; gap:10px; margin-bottom:40px; text-decoration:none; color:var(--text); }
        .brand img { width:40px; height:40px; border-radius:50%; object-fit:cover; }
        .brand-name { font-family:var(--font-barlow); font-style:italic; font-weight:900; font-size:17px; line-height:.9; }
        .brand-name small { display:block; color:var(--muted); font-family:var(--font-figtree); font-style:normal; font-size:7px; letter-spacing:.2em; margin-top:4px; }
        h2 { font-family:var(--font-barlow); font-style:italic; font-weight:900; font-size:56px; line-height:.9; text-transform:uppercase; margin-bottom:8px; }
        h2 span { color:var(--cyan); }
        .sub { color:var(--muted); font-size:12px; margin-bottom:36px; }
        form { display:grid; gap:18px; }
        label { display:grid; gap:7px; color:#d5e0e5; font-size:10px; font-weight:700; letter-spacing:.08em; text-transform:uppercase; }
        .iw { min-height:52px; padding:0 15px; display:flex; align-items:center; gap:11px; background:var(--card); border:1px solid var(--line); transition:border-color .2s, box-shadow .2s; }
        .iw:focus-within { border-color:var(--cyan); box-shadow:0 0 0 3px rgba(41,194,236,.1); }
        .iw svg { color:#6c7d86; flex-shrink:0; }
        input[type="email"], input[type="password"] { flex:1; min-width:0; background:transparent; border:0; outline:0; color:var(--text); font-size:12px; }
        input::placeholder { color:#5f6e77; }
        .submit-wrap { transform: skewX(-8deg); background: var(--cyan); }
        .submit { width:100%; padding:14px; background:transparent; color:var(--cyan-dark); border:0; font-family:var(--font-figtree); font-size:11px; font-weight:800; letter-spacing:.15em; text-transform:uppercase; cursor:pointer; transform:skewX(8deg); display:block; }
        .err { background:rgba(226,59,59,.1); border:1px solid rgba(226,59,59,.3); color:var(--red); padding:11px 14px; font-size:11px; margin-bottom:16px; }
        .back { margin-top:20px; text-align:center; font-size:11px; color:var(--muted); }
        .back a { color:var(--cyan); font-weight:700; text-decoration:none; }
        .err-field { color:var(--red); font-size:10px; margin-top:3px; }
    </style>
</head>
<body>
<div class="login-box">
    <a href="{{ route('home') }}" class="brand">
        <img src="{{ asset('images/logo.png') }}" alt="">
        <span class="brand-name">PRIME <small>FITNESS STUDIO</small></span>
    </a>
    <h2>ADMIN <span>MASUK</span></h2>
    <p class="sub">Akses panel admin Prime Fitness Studio</p>

    @if($errors->any())
    <div class="err">{{ $errors->first() }}</div>
    @endif

    @if(session('error'))
    <div class="err">{{ session('error') }}</div>
    @endif

    <form method="POST" action="{{ route('admin.login') }}">
        @csrf
        <label>
            Email Admin
            <span class="iw">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="4"/><path d="M4 22a8 8 0 0 1 16 0"/></svg>
                <input type="email" name="email" value="{{ old('email') }}" placeholder="admin@primefitness.id" autocomplete="username" required autofocus>
            </span>
        </label>
        <label>
            Kata Sandi
            <span class="iw">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10Z"/></svg>
                <input type="password" name="password" placeholder="Kata sandi admin" autocomplete="current-password" required>
            </span>
        </label>
        <div class="submit-wrap">
            <button type="submit" class="submit">Masuk sebagai Admin</button>
        </div>
    </form>
    <p class="back"><a href="{{ route('home') }}">← Kembali ke beranda</a></p>
</div>
</body>
</html>
