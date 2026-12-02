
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
    <title>Rreth Nesh | Inventari.io</title>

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

        .main {
            margin-left: 250px;
            padding: 25px 35px;
        }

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

        .heading {
            margin-bottom: 30px;
        }

        .heading h1 {
            font-size: 30px;
            margin-bottom: 10px;
        }

        .heading p {
            color: #64748b;
            line-height: 1.6;
        }

        .hero {
            background: linear-gradient(120deg, #172554, #2563eb);
            padding: 55px 45px;
            border-radius: 18px;
            color: white;
            margin-bottom: 30px;
        }

        .hero h2 {
            font-size: 34px;
            margin-bottom: 18px;
        }

        .hero p {
            max-width: 650px;
            line-height: 1.8;
            color: #dbeafe;
            font-size: 16px;
        }

        .section-title {
            font-size: 23px;
            margin: 35px 0 20px;
        }

        .about-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 22px;
        }

        .about-card {
            background: white;
            padding: 27px;
            border-radius: 14px;
            box-shadow: 0 3px 12px #00000008;
        }

        .about-card .icon {
            width: 48px;
            height: 48px;
            background: #eff6ff;
            color: #2563eb;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 12px;
            font-size: 23px;
            margin-bottom: 18px;
        }

        .about-card h3 {
            margin-bottom: 12px;
            font-size: 19px;
        }

        .about-card p {
            color: #64748b;
            line-height: 1.7;
            font-size: 14px;
        }

        .features {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
            margin-top: 20px;
        }

        .feature {
            background: white;
            padding: 25px;
            border-radius: 13px;
            text-align: center;
        }

        .feature span {
            font-size: 30px;
            color: #2563eb;
        }

        .feature h3 {
            margin: 15px 0 10px;
        }

        .feature p {
            color: #64748b;
            font-size: 14px;
            line-height: 1.6;
        }

        .bottom {
            background: white;
            padding: 30px;
            margin-top: 35px;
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

        @media(max-width: 900px) {
            .sidebar {
                width: 200px;
            }

            .main {
                margin-left: 200px;
                padding: 20px;
            }

            .features {
                grid-template-columns: repeat(2, 1fr);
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

            .about-grid,
            .features {
                grid-template-columns: 1fr;
            }

            .hero {
                padding: 30px 22px;
            }

            .hero h2 {
                font-size: 25px;
            }

            .search {
                width: 140px;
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
        <a href="rrethnesh.php" class="active">ⓘ <span>Rreth Nesh</span></a>
    </nav>

    <a href="logout.php" class="logout">⇥ Dil nga llogaria</a>

</aside>

<main class="main">

    <header class="topbar">

        <input type="search" class="search"
               placeholder="⌕  Kërko...">

        <div class="admin">
            <b><?= htmlspecialchars($initial) ?></b>
            <?= htmlspecialchars($username) ?>
            ⌄
        </div>

    </header>

    <section class="heading">
        <h1>Rreth Nesh</h1>
        <p>Mëso më shumë për Inventari.io dhe mënyrën se si ndihmojmë biznesin tënd.</p>
    </section>

    <section class="hero">

        <h2>Mirë se vini në Inventari.io!</h2>

        <p>
            Inventari.io është një platformë moderne për menaxhimin
            e inventarit, e krijuar për t'i ndihmuar bizneset të
            organizojnë produktet, porositë dhe klientët në një
            vend të vetëm. Qëllimi ynë është ta bëjmë menaxhimin
            e biznesit më të lehtë, më të shpejtë dhe më efikas.
        </p>

    </section>

    <h2 class="section-title">Kush jemi ne?</h2>

    <section class="about-grid">

        <div class="about-card">
            <div class="icon">🎯</div>
            <h3>Misioni ynë</h3>
            <p>
                Misioni ynë është të ofrojmë një sistem të thjeshtë
                dhe efikas për menaxhimin e inventarit, duke
                ndihmuar bizneset të kursejnë kohë dhe të
                organizojnë më mirë aktivitetet e tyre.
            </p>
        </div>

        <div class="about-card">
            <div class="icon">🚀</div>
            <h3>Vizioni ynë</h3>
            <p>
                Të bëhemi një platformë e besueshme dhe moderne
                për menaxhimin e inventarit, duke sjellë zgjidhje
                digjitale për biznese të madhësive të ndryshme.
            </p>
        </div>

        <div class="about-card">
            <div class="icon">💡</div>
            <h3>Inovacioni</h3>
            <p>
                Ne synojmë të përdorim teknologji moderne për të
                krijuar një përvojë sa më të lehtë dhe praktike
                për përdoruesit tanë.
            </p>
        </div>

        <div class="about-card">
            <div class="icon">🤝</div>
            <h3>Besueshmëria</h3>
            <p>
                Organizimi dhe menaxhimi i sigurt i informacionit
                janë pjesë të rëndësishme të platformës sonë.
            </p>
        </div>

    </section>

    <h2 class="section-title">Pse të zgjedhni Inventari.io?</h2>

    <section class="features">

        <div class="feature">
            <span>📦</span>
            <h3>Menaxhim i lehtë</h3>
            <p>
                Organizoni produktet dhe inventarin në një
                platformë të vetme.
            </p>
        </div>

        <div class="feature">
            <span>📊</span>
            <h3>Raporte të qarta</h3>
            <p>
                Ndiqni aktivitetin dhe analizoni të dhënat
                e biznesit tuaj.
            </p>
        </div>

        <div class="feature">
            <span>🔒</span>
            <h3>Siguri</h3>
            <p>
                Menaxhoni informacionin tuaj me kujdes
                dhe kontroll të qasjes.
            </p>
        </div>

    </section>

    <section class="bottom">

        <h2>Ke pyetje për Inventari.io?</h2>

        <p>
            Na kontakto për më shumë informacione rreth platformës.
        </p>

        <a href="contact.php" class="contact-btn">
            Na kontakto →
        </a>

    </section>

</main>

</body>
</html>
