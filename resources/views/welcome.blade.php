<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <meta name="description"
          content="KÉLOU : projet de recherche en traduction automatique de l'arabe tchadien vers le français.">

    <title>KÉLOU — Traduction automatique arabe tchadien–français</title>

    <style>
        :root {
            --primary: #12345a;
            --primary-dark: #0a2340;
            --secondary: #dba83d;
            --background: #f5f7fb;
            --text: #26364a;
            --white: #ffffff;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, Helvetica, sans-serif;
            background: var(--background);
            color: var(--text);
            line-height: 1.6;
        }

        a {
            text-decoration: none;
        }

        .container {
            width: min(1200px, 92%);
            margin: auto;
        }

        /* NAVIGATION */

        header {
            background: white;
            box-shadow: 0 2px 15px rgba(0,0,0,.06);
        }

        .navbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 24px;
            min-height: 100px;
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 15px;
            color: var(--primary);
        }

        .brand img {
            width: 76px;
            height: 76px;
            object-fit: contain;
        }

        .brand-title {
            font-size: 30px;
            font-weight: 800;
            letter-spacing: 1px;
        }

        .brand-subtitle {
            font-size: 12px;
            color: #667085;
        }

        .nav-links {
            display: flex;
            align-items: center;
            gap: 20px;
            flex-wrap: wrap;
        }

        .nav-links a {
            color: var(--primary);
            font-weight: 600;
        }

        .nav-links a:hover {
            color: #bd851e;
        }

        .btn {
            display: inline-block;
            padding: 12px 22px;
            border-radius: 8px;
            font-weight: bold;
            transition: .2s;
            border: 1px solid transparent;
        }

        .btn-primary {
            background: var(--primary);
            color: white !important;
        }

        .btn-primary:hover {
            background: #205181;
        }

        .btn-outline {
            border-color: var(--primary);
            color: var(--primary);
            background: transparent;
        }

        .btn-outline:hover {
            background: #eaf0f7;
        }

        /* HERO */

        .hero {
            padding: 85px 0;
            background:
                radial-gradient(
                    circle at 85% 25%,
                    #e2ebf6 0%,
                    transparent 45%
                ),
                linear-gradient(
                    120deg,
                    #ffffff 0%,
                    #f2f6fb 100%
                );
        }

        .hero-grid {
            display: grid;
            grid-template-columns: 1.1fr .9fr;
            gap: 50px;
            align-items: center;
        }

        .badge {
            display: inline-block;
            background: #fff2d8;
            color: #8b6014;
            padding: 7px 15px;
            border-radius: 30px;
            font-size: 13px;
            font-weight: bold;
        }

        .hero h1 {
            color: var(--primary-dark);
            font-size: clamp(42px, 5vw, 70px);
            line-height: 1.1;
            margin: 20px 0;
        }

        .hero h2 {
            color: var(--primary);
            font-size: clamp(22px, 2.5vw, 32px);
            line-height: 1.3;
            margin-bottom: 20px;
        }

        .hero p {
            max-width: 600px;
            color: #59677a;
            font-size: 17px;
        }

        .hero-actions {
            display: flex;
            gap: 15px;
            margin-top: 30px;
            flex-wrap: wrap;
        }

        .hero-visual {
            background: white;
            border-radius: 25px;
            padding: 35px;
            text-align: center;
            box-shadow: 0 15px 50px rgba(20,50,90,.08);
            border: 1px solid #e9edf4;
        }

        .hero-visual img {
            width: min(260px, 100%);
            height: 270px;
            object-fit: contain;
            margin-bottom: 25px;
        }

        .translation-box {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 15px;
            flex-wrap: wrap;
        }

        .language {
            background: #edf3fb;
            color: var(--primary);
            padding: 12px 18px;
            border-radius: 10px;
            font-weight: bold;
        }

        .arrow {
            color: #c99328;
            font-size: 26px;
            font-weight: bold;
        }

        /* SECTIONS */

        section {
            padding: 75px 0;
        }

        .section-title {
            text-align: center;
            color: var(--primary-dark);
            font-size: 34px;
            margin-bottom: 12px;
        }

        .section-description {
            text-align: center;
            max-width: 760px;
            margin: 0 auto 45px;
            color: #68778a;
        }

        .cards {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 22px;
        }

        .card {
            background: white;
            border-radius: 14px;
            padding: 30px 22px;
            border: 1px solid #e8edf3;
            box-shadow: 0 6px 22px rgba(0,0,0,.035);
            transition: .2s;
        }

        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 12px 30px rgba(0,0,0,.08);
        }

        .card-icon {
            width: 56px;
            height: 56px;
            background: #eaf1fa;
            border-radius: 12px;
            display: flex;
            justify-content: center;
            align-items: center;
            font-size: 26px;
            margin-bottom: 18px;
        }

        .card h3 {
            color: var(--primary);
            margin: 0 0 12px;
        }

        .card p {
            color: #68778a;
            font-size: 14px;
        }

        /* ABOUT */

        .about {
            background: #ffffff;
        }

        .about-content {
            max-width: 850px;
            margin: auto;
            text-align: center;
        }

        .about-content p {
            font-size: 17px;
            color: #59677a;
        }

        /* FOOTER */

        footer {
            background: var(--primary-dark);
            color: white;
            text-align: center;
            padding: 35px 20px;
        }

        footer p {
            margin: 8px 0;
        }

        footer small {
            color: #bdcddd;
        }

        /* RESPONSIVE */

        @media (max-width: 950px) {
            .hero-grid {
                grid-template-columns: 1fr;
            }

            .cards {
                grid-template-columns: repeat(2, 1fr);
            }

            .navbar {
                flex-direction: column;
                padding: 20px 0;
            }

            .nav-links {
                justify-content: center;
            }
        }

        @media (max-width: 600px) {
            .hero {
                padding: 50px 0;
            }

            .cards {
                grid-template-columns: 1fr;
            }

            .hero-visual {
                padding: 22px;
            }

            .brand-title {
                font-size: 25px;
            }

            .section-title {
                font-size: 27px;
            }

            .nav-links {
                gap: 12px;
            }
        }
    </style>
</head>

<body>

<!-- ================= NAVIGATION ================= -->

<header>
    <div class="container navbar">

        <a href="{{ url('/') }}" class="brand">

            <img
                src="{{ asset('images/kelou-logo.svg') }}"
                alt="Logo KÉLOU"
            >

            <div>
                <div class="brand-title">KÉLOU</div>
                <div class="brand-subtitle">
                    Arabe tchadien → Français
                </div>
            </div>

        </a>

        <nav class="nav-links" aria-label="Navigation principale">

            <a href="{{ url('/') }}">
                Accueil
            </a>

            <a href="#fonctionnalites">
                Fonctionnalités
            </a>

            <a href="#projet">
                Le projet
            </a>

            @auth

                @if (Route::has('dashboard'))
                    <a
                        href="{{ route('dashboard') }}"
                        class="btn btn-primary"
                    >
                        Tableau de bord
                    </a>
                @endif

            @else

                @if (Route::has('login'))
                    <a
                        href="{{ route('login') }}"
                        class="btn btn-outline"
                    >
                        Connexion
                    </a>
                @endif

                @if (Route::has('register'))
                    <a
                        href="{{ route('register') }}"
                        class="btn btn-primary"
                    >
                        Inscription
                    </a>
                @endif

            @endauth

        </nav>

    </div>
</header>


<!-- ================= HERO ================= -->

<main>

<section class="hero">

    <div class="container hero-grid">

        <div>

            <span class="badge">
                Projet de recherche en intelligence artificielle
            </span>

            <h1>KÉLOU</h1>

            <h2>
                Traduction automatique de l'arabe tchadien
                vers le français
            </h2>

            <p>
                KÉLOU est un projet de recherche consacré
                au développement et à l'évaluation de méthodes
                de traduction automatique adaptées
                à l'arabe tchadien.
            </p>

            <p>
                Il explore notamment les modèles Transformer,
                les ressources lexicales et les approches
                hybrides de désambiguïsation contextuelle.
            </p>

            <div class="hero-actions">

                <a
                    href="#projet"
                    class="btn btn-primary"
                >
                    Découvrir KÉLOU
                </a>

                <a
                    href="#fonctionnalites"
                    class="btn btn-outline"
                >
                    Explorer les fonctionnalités
                </a>

            </div>

        </div>

        <div class="hero-visual">

            <img
                src="{{ asset('images/kelou-logo.svg') }}"
                alt="Portrait emblématique du projet KÉLOU"
            >

            <div class="translation-box">

                <span class="language" lang="ar">
                    العربية التشادية
                </span>

                <span class="arrow" aria-hidden="true">
                    →
                </span>

                <span class="language">
                    Français
                </span>

            </div>

            <p>
                Valorisation linguistique par
                l'intelligence artificielle
            </p>

        </div>

    </div>

</section>


<!-- ================= FONCTIONNALITES ================= -->

<section id="fonctionnalites">

    <div class="container">

        <h2 class="section-title">
            Les axes du projet KÉLOU
        </h2>

        <p class="section-description">
            Une démarche scientifique combinant
            constitution de corpus, apprentissage automatique,
            expérimentation et évaluation linguistique.
        </p>

        <div class="cards">

            <article class="card">

                <div class="card-icon" aria-hidden="true">
                    📚
                </div>

                <h3>Corpus linguistique</h3>

                <p>
                    Collecte, préparation, contrôle de qualité
                    et organisation des données bilingues
                    arabe tchadien–français.
                </p>

            </article>

            <article class="card">

                <div class="card-icon" aria-hidden="true">
                    🧠
                </div>

                <h3>Modèles de traduction</h3>

                <p>
                    Expérimentation de modèles neuronaux
                    Transformer et de ressources lexicales
                    pour la traduction automatique.
                </p>

            </article>

            <article class="card">

                <div class="card-icon" aria-hidden="true">
                    🔬
                </div>

                <h3>Expérimentations</h3>

                <p>
                    Étude des approches hybrides,
                    de la désambiguïsation contextuelle
                    et de la validation linguistique.
                </p>

            </article>

            <article class="card">

                <div class="card-icon" aria-hidden="true">
                    📊
                </div>

                <h3>Évaluation scientifique</h3>

                <p>
                    Analyse des traductions à l'aide
                    de métriques telles que BLEU,
                    chrF et TER.
                </p>

            </article>

        </div>

    </div>

</section>


<!-- ================= PRESENTATION ================= -->

<section id="projet" class="about">

    <div class="container">

        <div class="about-content">

            <h2 class="section-title">
                À propos de KÉLOU
            </h2>

            <p>
                KÉLOU s'inscrit dans une démarche
                de recherche en traitement automatique
                des langues, avec un intérêt particulier
                pour les ressources linguistiques
                de l'arabe tchadien.
            </p>

            <p>
                Le projet vise à étudier des méthodes
                permettant d'améliorer progressivement
                la traduction vers le français,
                tout en documentant les difficultés
                linguistiques et les limites
                des modèles expérimentés.
            </p>

            <p>
                Les travaux reposent notamment sur
                le corpus TALAT-V6 et sur l'analyse
                comparative de différentes approches
                de traduction.
            </p>

        </div>

    </div>

</section>

</main>


<!-- ================= FOOTER ================= -->

<footer>

    <div class="container">

        <h3>KÉLOU</h3>

        <p>
            Recherche en traduction automatique
            de l'arabe tchadien vers le français
        </p>

        <small>
            © {{ date('Y') }} KÉLOU —
            Projet de recherche scientifique
        </small>

    </div>

</footer>

</body>
</html>