<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Connexion sécurisée à l'espace KÉLOU">
    <title>Connexion — KÉLOU</title>
    <style>
        :root{--navy:#0a2546;--blue:#174c82;--gold:#efb93f;--ink:#142a43;--muted:#64748b;--line:#dce5ee}
        *{box-sizing:border-box}body{margin:0;font-family:system-ui,-apple-system,"Segoe UI",Arial,sans-serif;color:var(--ink);background:#f4f7fb;min-height:100vh}
        a{color:var(--blue)}.top{background:#fff;border-bottom:1px solid #e9edf4}.top-inner{max-width:1180px;margin:auto;padding:13px 24px;display:flex;justify-content:space-between;align-items:center;gap:16px}
        .brand{display:flex;align-items:center;gap:12px;text-decoration:none;color:var(--navy);font-size:25px;font-weight:850;letter-spacing:.03em}.brand img{width:53px;height:53px;object-fit:contain}.back{font-size:14px;text-decoration:none;font-weight:650}
        .shell{max-width:1080px;margin:58px auto;padding:0 22px;display:grid;grid-template-columns:1fr 1fr;border-radius:24px;overflow:hidden;background:white;box-shadow:0 20px 70px #0c2d501c;min-height:590px}
        .intro{position:relative;background:linear-gradient(145deg,#071c36,#134b7e);color:#fff;padding:62px 50px;display:flex;flex-direction:column;justify-content:center;overflow:hidden}
        .intro:before{content:"";position:absolute;width:380px;height:380px;border:1px solid #ffffff24;border-radius:50%;right:-200px;top:-130px;box-shadow:0 0 0 65px #ffffff08,0 0 0 130px #ffffff05}
        .portrait{width:170px;height:170px;border-radius:50%;background:#fff;border:5px solid var(--gold);display:grid;place-items:center;margin-bottom:27px;box-shadow:0 15px 35px #0004}.portrait img{width:88%;height:88%;object-fit:contain}
        .tag{color:#ffd875;text-transform:uppercase;font-weight:750;letter-spacing:.11em;font-size:12px}.intro h1{font-size:clamp(32px,3.5vw,44px);line-height:1.16;margin:14px 0}.intro p{line-height:1.8;color:#e0eaf5;font-size:15px;max-width:390px}.language{margin-top:20px;padding:12px 16px;border:1px solid #ffffff3d;border-radius:12px;display:inline-flex;align-items:center;gap:10px;width:fit-content;background:#ffffff12}.language b{color:#ffd875}
        .form-area{padding:68px 55px;display:flex;flex-direction:column;justify-content:center}.form-area h2{font-size:30px;margin:0 0 7px;color:var(--navy)}.subtitle{color:var(--muted);margin:0 0 32px;font-size:14px}
        label.field-label{display:block;font-weight:650;font-size:14px;margin:18px 0 8px}.input{width:100%;border:1px solid var(--line);border-radius:10px;padding:14px 15px;font:inherit;background:#fff;color:var(--ink);outline:none;transition:border .15s,box-shadow .15s}.input:focus{border-color:#3776b1;box-shadow:0 0 0 4px #3776b122}
        .extras{display:flex;justify-content:space-between;gap:12px;align-items:center;flex-wrap:wrap;margin:20px 0 25px;font-size:13px}.remember{display:flex;align-items:center;gap:8px}.remember input{accent-color:var(--blue)}.extras a{text-decoration:none;font-weight:650}
        .submit{width:100%;padding:15px;border:0;border-radius:10px;background:var(--navy);color:#fff;font-size:15px;font-weight:750;cursor:pointer;transition:background .15s}.submit:hover{background:var(--blue)}.submit:focus-visible,.back:focus-visible{outline:3px solid var(--gold);outline-offset:3px}
        .errors{background:#fff0f0;border:1px solid #f3b5b5;color:#9b2525;border-radius:10px;padding:12px 15px;font-size:13px;margin-bottom:15px}.errors ul{margin:0;padding-left:18px}.status{background:#edf8f0;border:1px solid #a9dcb6;color:#166534;border-radius:10px;padding:12px 15px;font-size:13px;margin-bottom:15px}
        .foot{margin-top:28px;padding-top:20px;border-top:1px solid var(--line);text-align:center;color:var(--muted);font-size:12px}
        @media(max-width:800px){.shell{grid-template-columns:1fr;max-width:540px;margin:24px auto}.intro{padding:35px}.portrait{width:105px;height:105px;margin-bottom:16px}.intro h1{font-size:29px}.form-area{padding:38px 30px}}@media(max-width:430px){.top-inner{padding:12px 16px}.shell{padding:0 12px}.form-area{padding:32px 22px}.intro{padding:28px}.brand{font-size:21px}}
    </style>
</head>
<body>
<header class="top"><div class="top-inner">
    <a class="brand" href="{{ url('/') }}"><img src="{{ asset('images/kelou-logo.svg') }}" alt="Logo KÉLOU">KÉLOU</a>
    <a class="back" href="{{ url('/') }}">← Retour à l'accueil</a>
</div></header>
<main class="shell">
    <section class="intro" aria-label="Présentation de KÉLOU">
        <div class="portrait"><img src="{{ asset('images/kelou-logo.svg') }}" alt="Portrait emblématique KÉLOU"></div>
        <span class="tag">Projet de recherche · TAL</span>
        <h1>Bienvenue dans l'espace KÉLOU</h1>
        <p>Une plateforme de recherche consacrée à la traduction automatique de l'arabe tchadien vers le français, à la constitution de corpus et à l'évaluation des modèles.</p>
        <div class="language"><span lang="ar" dir="rtl">العربية التشادية</span><b>→</b><span>Français</span></div>
    </section>
    <section class="form-area" aria-label="Formulaire de connexion">
        <h2>Connexion</h2>
        <p class="subtitle">Accédez à votre espace de travail KÉLOU.</p>
        @if (session('status'))
            <div class="status" role="status">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div class="errors" role="alert"><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
        @endif
        <form method="POST" action="{{ route('login') }}">
            @csrf
            <label class="field-label" for="email">Adresse e-mail</label>
            <input class="input" id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username" placeholder="nom@exemple.com">
            <label class="field-label" for="password">Mot de passe</label>
            <input class="input" id="password" name="password" type="password" required autocomplete="current-password" placeholder="Votre mot de passe">
            <div class="extras">
                <label class="remember" for="remember_me"><input type="checkbox" id="remember_me" name="remember">Se souvenir de moi</label>
                @if (Route::has('password.request'))
                    <a href="{{ route('password.request') }}">Mot de passe oublié ?</a>
                @endif
            </div>
            <button class="submit" type="submit">Se connecter à KÉLOU →</button>
        </form>
        <div class="foot">KÉLOU · Recherche en traduction automatique · © {{ date('Y') }}</div>
    </section>
</main>
</body>
</html>
