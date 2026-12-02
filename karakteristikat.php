
<?php
session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

$username = $_SESSION["username"] ?? "Përdoruesi";
$initial = strtoupper(substr($username, 0, 1));
?>

<!DOCTYPE html>
<html lang="sq">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Karakteristikat | Inventari.io</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }

        body {
            background: #f4f7fb;
            color: #1e293b;
        }

        /* SIDEBAR */
        .sidebar {
            width: 250px;
            height: 100vh;
            background: #111827;
            position: fixed;
            top: 0;
            left: 0;
            padding: 25px 18px;
            display: flex;
            flex-direction: column;
        }

        .logo {
            color: white;
            font-size: 23px;
            margin-bottom: 45px;
        }

        .logo span {
            color: #3b82f6;
        }

        nav {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        nav a {
            color: #cbd5e1;
            text-decoration: none;
            padding: 14px;
            border-radius: 8px;
            transition: 0.3s;
        }

        nav a:hover,
        nav a.active {
            background: #2563eb;
            color: white;
        }

        .logout {
            margin-top: auto;
            color: #f87171;
            text-decoration: none;
            padding: 14px;
        }

        /* MAIN */
        .main {
            margin-left: 250px;
            padding: 25px 35px;
        }

        /* TOPBAR */
        .topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: white;
            padding: 17px 22px;
            border-radius: 12px;
            margin-bottom: 35px;
            box-shadow: 0 2px 10px #00000008;
        }

        .search {
            border: 1px solid #e2e8f0;
            padding: 11px 15px;
            border-radius: 8px;
            width: 300px;
            outline: none;
        }

        .admin {
            display: flex;
            align-items: center;
            gap: 10px;
            font-weight: 600;
        }

        .admin b {
            background: #2563eb;
            color: white;
            width: 35px;
            height: 35px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        /* HEADING */
        .heading {
            margin-bottom: 30px;
        }

        .heading h1 {
            font-size: 30px;
            margin-bottom: 10px;
        }

        .heading p {
            color: #64748b;
            line-height: 1.7;
        }

        /* HERO */
        .hero {
            background: linear-gradient(120deg, #172554, #2563eb);
            padding: 45px;
            border-radius: 18px;
            color: white;
            margin-bottom: 35px;
        }

        .hero h2 {
            font-size: 32px;
            margin-bottom: 15px;
        }

        .hero p {
            max-width: 650px;
            line-height: 1.8;
            color: #dbeafe;
        }

        /* FEATURES */
        .section-title {
            font-size: 23px;
            margin-bottom: 20px;
        }

        .features-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 22px;
        }

        .feature-card {
            background: white;
            padding: 27px;
            border-radius: 14px;
            box-shadow: 0 3px 12px #00000008;
            transition: 0.3s;
            border: 1px solid transparent;
        }

        .feature-card:hover {
            transform: translateY(-5px);
            border-color: #bfdbfe;
            box-shadow: 0 8px 20px #2563eb12;
        }

        .feature-icon {
            width: 55px;
            height: 55px;
            background: #eff6ff;
            color: #2563eb;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 13px;
            font-size: 27px;
            margin-bottom: 20px;
        }

        .feature-card h3 {
            font-size: 18px;
            margin-bottom: 12px;
        }

        .feature-card p {
            color: #64748b;
            font-size: 14px;
            line-height: 1.7;
        }

        /* BENEFITS */
        .benefits {
            background: white;
            padding: 30px;
            border-radius: 14px;
            margin-top: 35px;
        }

        .benefits h2 {
            margin-bottom: 22px;
        }

        .benefit-list {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
        }

        .benefit {
            display: flex;
            align-items: flex-start;
            gap: 13px;
        }

        .check {
            background: #dcfce7;
            color: #16a34a;
            width: 30px;
            height: 30px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .benefit h3 {
            font-size: 16px;
            margin-bottom: 7px;
        }

        .benefit p {
            color: #64748b;
            font-size: 14px;
            line-height: 1.6;
        }

        /* CTA */
        .bottom {
            background: #eff6ff;
            padding: 35px;
            margin-top: 30px;
            border-radius: 14px;
            text-align: center;
        }

        .bottom h2 {
            margin-bottom: 12px;
        }

        .bottom p {
            color: #64748b;
            margin-bottom: 20px;
        }

        .contact-btn {
            display: inline-block;
            background: #2563eb;
            color: white;
            padding: 12px 25px;
            border-radius: 8px;
            text-decoration: none;
            transition: 0.3s;
        }

        .contact-btn:hover {
            background: #1d4ed8;
        }

        /* RESPONSIVE */
        @media(max-width: 1100px) {
            .features-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media(max-width: 900px) {
            .sidebar {
                width: 200px;
            }

            .main {
                margin-left: 200px;
                padding: 20px;
            }
        }

        @media(max-width: 650px) {
            .sidebar {
                width: 65px;
                padding: 15px 8px;
            }

            .logo {
                font-size: 0;
                text-align: center;
            }

            .logo span {
                font-size: 25px;
            }

            nav a {
                font-size: 0;
                text-align: center;
            }

            nav a span {
                display: none;
            }

            .logout {
                font-size: 0;
                text-align: center;
            }

            .main {
                margin-left: 65px;
                padding: 15px;
            }

            .features-grid,
            .benefit-list {
                grid-template-columns: 1fr;
            }

            .hero {
                padding: 30px 22px;
            }

            .hero h2 {
                font-size: 25px;
            }

            .search {
                width: 130px;
            }

            .heading h1 {
                font-size: 24px;
            }
        }
    </style>
</head>

<body>

<aside class="sidebar">

    <h2 class="logo"><span>⬡</span> Inventari.io</h2>

    <nav>
        <a href="dashboard.php">▦ <span>Dashboard</span></a>
        <a href="produktet.php">⬡ <span>Produktet</span></a>
        <a href="porosite.php">🛒 <span>Porositë</span></a>
        <a href="klientet.php">♧ <span>Klientët</span></a>
        <a href="raportet.php">▤ <span>Raportet</span></a>
        <a href="cilsimet.php">⚙ <span>Cilësimet</span></a>
        <a href="rrethnesh.php">ⓘ <span>Rreth Nesh</span></a>
        <a href="karakteristikat.php" class="active">✦ <span>Karakteristikat</span></a>
    </nav>

    <a href="logout.php" class="logout">
        ⇥ Dil nga llogaria
    </a>

</aside>

<main class="main">

    <!-- TOPBAR -->
    <header class="topbar">

        <input type="search" class="search"
               placeholder="⌕  Kërko...">

        <div class="admin">
            <b><?= htmlspecialchars($initial) ?></b>
            <?= htmlspecialchars($username) ?>
            ⌄
        </div>

    </header>

    <!-- HEADING -->
    <section class="heading">

        <h1>Karakteristikat</h1>

        <p>
            Zbulo funksionet dhe mundësitë që ofron Inventari.io
            për menaxhimin më efikas të biznesit tuaj.
        </p>

    </section>

    <!-- HERO -->
    <section class="hero">

        <h2>Gjithçka që të duhet, në një vend!</h2>

        <p>
            Inventari.io ofron mjete moderne për organizimin
            e produkteve, përcjelljen e porosive, menaxhimin
            e klientëve dhe analizimin e rezultateve të biznesit.
            Menaxho aktivitetet e tua në mënyrë të thjeshtë
            dhe të organizuar.
        </p>

    </section>

    <!-- FEATURE CARDS -->
    <h2 class="section-title">
        Funksionet kryesore të platformës
    </h2>

    <section class="features-grid">

        <div class="feature-card">
            <div class="feature-icon">📦</div>
            <h3>Menaxhimi i produkteve</h3>
            <p>
                Shto, ndrysho, fshi dhe organizo produktet.
                Kontrollo sasinë dhe informacionet e secilit produkt.
            </p>
        </div>

        <div class="feature-card">
            <div class="feature-icon">🛒</div>
            <h3>Menaxhimi i porosive</h3>
            <p>
                Regjistro dhe përcjell porositë e klientëve.
                Kontrollo statusin e tyre nga pranimi deri në përfundim.
            </p>
        </div>

        <div class="feature-card">
            <div class="feature-icon">👥</div>
            <h3>Menaxhimi i klientëve</h3>
            <p>
                Ruaj informacionet e klientëve dhe organizo
                të dhënat e tyre në një vend të vetëm.
            </p>
        </div>

        <div class="feature-card">
            <div class="feature-icon">📊</div>
            <h3>Raporte dhe statistika</h3>
            <p>
                Analizo të dhënat e biznesit përmes raporteve
                dhe statistikave të organizuara.
            </p>
        </div>

        <div class="feature-card">
            <div class="feature-icon">🔔</div>
            <h3>Njoftimet</h3>
            <p>
                Merr njoftime për aktivitetet dhe ndryshimet
                e rëndësishme në sistem.
            </p>
        </div>

        <div class="feature-card">
            <div class="feature-icon">🔐</div>
            <h3>Siguria e llogarisë</h3>
            <p>
                Qasje përmes llogarisë personale dhe
                mbrojtje të të dhënave të përdoruesit.
            </p>
        </div>

        <div class="feature-card">
            <div class="feature-icon">🔎</div>
            <h3>Kërkimi dhe filtrimi</h3>
            <p>
                Gjej shpejt produktet, porositë dhe klientët
                përmes funksioneve të kërkimit dhe filtrimit.
            </p>
        </div>

        <div class="feature-card">
            <div class="feature-icon">⚙️</div>
            <h3>Cilësimet personale</h3>
            <p>
                Menaxho informacionet e llogarisë dhe
                preferencat e tua në platformë.
            </p>
        </div>

        <div class="feature-card">
            <div class="feature-icon">💻</div>
            <h3>Qasje nga pajisje të ndryshme</h3>
            <p>
                Përdor platformën nga kompjuteri, tableti
                ose telefoni me një pamje responsive.
            </p>
        </div>

    </section>

    <!-- BENEFITS -->
    <section class="benefits">

        <h2>Përparësitë e Inventari.io</h2>

        <div class="benefit-list">

            <div class="benefit">
                <span class="check">✓</span>
                <div>
                    <h3>Kursim kohe</h3>
                    <p>Menaxho aktivitetet pa procedura të panevojshme.</p>
                </div>
            </div>

            <div class="benefit">
                <span class="check">✓</span>
                <div>
                    <h3>Organizim më i mirë</h3>
                    <p>Mbaji të gjitha të dhënat në një platformë.</p>
                </div>
            </div>

            <div class="benefit">
                <span class="check">✓</span>
                <div>
                    <h3>Përdorim i thjeshtë</h3>
                    <p>Ndërfaqe e kuptueshme dhe e lehtë për përdorim.</p>
                </div>
            </div>

            <div class="benefit">
                <span class="check">✓</span>
                <div>
                    <h3>Kontroll më i mirë</h3>
                    <p>Përcill produktet dhe porositë në mënyrë të organizuar.</p>
                </div>
            </div>

        </div>

    </section>

    <!-- CONTACT -->
    <section class="bottom">

        <h2>Ke nevojë për më shumë informacione?</h2>

        <p>
            Kontakto ekipin tonë për pyetje dhe informacione
            rreth platformës Inventari.io.
        </p>

        <a href="contact.php" class="contact-btn">
            Na kontakto →
        </a>

    </section>

</main>

</body>
</html>
