
<?php
session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

$username = $_SESSION["username"] ?? "Përdoruesi";
$initial = strtoupper(substr($username, 0, 1));

$planet = [
    [
        "emri" => "Basic",
        "cmimi" => "9.99",
        "pershkrimi" => "Për biznese të vogla që sapo kanë filluar.",
        "features" => [
            "Menaxhimi i produkteve",
            "Menaxhimi i porosive",
            "Deri në 100 produkte",
            "Raporte bazike",
            "Mbështetje përmes emailit"
        ],
        "popular" => false
    ],
    [
        "emri" => "Pro",
        "cmimi" => "19.99",
        "pershkrimi" => "Për biznese që dëshirojnë më shumë kontroll.",
        "features" => [
            "Të gjitha funksionet Basic",
            "Produkte të pakufizuara",
            "Raporte të avancuara",
            "Menaxhimi i klientëve",
            "Statistika të detajuara",
            "Mbështetje prioritare"
        ],
        "popular" => true
    ],
    [
        "emri" => "Enterprise",
        "cmimi" => "49.99",
        "pershkrimi" => "Për biznese të mëdha dhe ekipe profesionale.",
        "features" => [
            "Të gjitha funksionet Pro",
            "Menaxhimi i shumë përdoruesve",
            "Raporte të personalizuara",
            "Kontroll i avancuar i qasjes",
            "Integrime të personalizuara",
            "Mbështetje e dedikuar"
        ],
        "popular" => false
    ]
];
?>

<!DOCTYPE html>
<html lang="sq">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Çmimet | Inventari.io</title>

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
            text-align: center;
            margin-bottom: 35px;
        }

        .heading h1 {
            font-size: 31px;
            margin-bottom: 13px;
        }

        .heading p {
            color: #64748b;
            line-height: 1.7;
        }

        /* PRICING CARDS */

        .pricing-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 22px;
            align-items: stretch;
            margin-top: 35px;
        }

        .price-card {
            background: white;
            border-radius: 16px;
            padding: 30px 25px;
            border: 1px solid #e2e8f0;
            box-shadow: 0 3px 12px #00000008;
            position: relative;
            transition: 0.3s;
        }

        .price-card:hover {
            transform: translateY(-6px);
            box-shadow: 0 10px 25px #2563eb15;
        }

        .price-card.popular {
            border: 2px solid #2563eb;
        }

        .popular-label {
            position: absolute;
            top: -14px;
            left: 50%;
            transform: translateX(-50%);
            background: #2563eb;
            color: white;
            padding: 7px 18px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
            white-space: nowrap;
        }

        .plan-name {
            font-size: 22px;
            margin-bottom: 12px;
        }

        .description {
            color: #64748b;
            font-size: 14px;
            line-height: 1.6;
            min-height: 45px;
        }

        .price {
            margin: 25px 0;
        }

        .price h2 {
            font-size: 38px;
            color: #1e293b;
        }

        .price h2 span {
            font-size: 17px;
            color: #64748b;
        }

        .price small {
            color: #64748b;
        }

        .divider {
            border: none;
            border-top: 1px solid #e2e8f0;
            margin: 22px 0;
        }

        .feature-title {
            font-size: 14px;
            margin-bottom: 18px;
        }

        .features {
            list-style: none;
            min-height: 205px;
        }

        .features li {
            margin-bottom: 15px;
            color: #475569;
            font-size: 14px;
            display: flex;
            gap: 10px;
            line-height: 1.5;
        }

        .features li span {
            color: #16a34a;
            font-weight: bold;
        }

        .choose-btn {
            display: block;
            width: 100%;
            padding: 13px;
            background: #eff6ff;
            color: #2563eb;
            text-decoration: none;
            text-align: center;
            border-radius: 8px;
            font-weight: bold;
            transition: 0.3s;
            border: none;
            cursor: pointer;
        }

        .choose-btn:hover {
            background: #2563eb;
            color: white;
        }

        .popular .choose-btn {
            background: #2563eb;
            color: white;
        }

        .popular .choose-btn:hover {
            background: #1d4ed8;
        }

        /* EXTRA INFO */

        .info {
            background: white;
            padding: 30px;
            border-radius: 14px;
            margin-top: 35px;
            text-align: center;
        }

        .info h2 {
            margin-bottom: 12px;
        }

        .info p {
            color: #64748b;
            line-height: 1.7;
        }

        .faq {
            margin-top: 35px;
        }

        .faq h2 {
            margin-bottom: 20px;
        }

        .faq-item {
            background: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 12px;
        }

        .faq-item h3 {
            font-size: 16px;
            margin-bottom: 10px;
        }

        .faq-item p {
            color: #64748b;
            font-size: 14px;
            line-height: 1.6;
        }

        /* RESPONSIVE */

        @media(max-width: 1100px) {
            .pricing-grid {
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

            .pricing-grid {
                grid-template-columns: 1fr;
                gap: 30px;
            }

            .heading h1 {
                font-size: 25px;
            }

            .search {
                width: 130px;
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
        <a href="karakteristikat.php">✦ <span>Karakteristikat</span></a>
        <a href="cmimet.php" class="active">€ <span>Çmimet</span></a>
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

        <h1>Planet dhe Çmimet</h1>

        <p>
            Zgjedh planin që i përshtatet nevojave të biznesit tënd.
            Fillo sot me Inventari.io!
        </p>

    </section>

    <!-- PRICING -->

    <section class="pricing-grid">

        <?php foreach ($planet as $plan): ?>

            <div class="price-card <?= $plan["popular"] ? "popular" : "" ?>">

                <?php if ($plan["popular"]): ?>
                    <div class="popular-label">
                        MË I POPULLARIZUARI
                    </div>
                <?php endif; ?>

                <h2 class="plan-name">
                    <?= htmlspecialchars($plan["emri"]) ?>
                </h2>

                <p class="description">
                    <?= htmlspecialchars($plan["pershkrimi"]) ?>
                </p>

                <div class="price">

                    <h2>
                        €<?= htmlspecialchars($plan["cmimi"]) ?>
                        <span>/ muaj</span>
                    </h2>

                    <small>Pagesë mujore</small>

                </div>

                <hr class="divider">

                <h3 class="feature-title">
                    Çfarë përfshihet:
                </h3>

                <ul class="features">

                    <?php foreach ($plan["features"] as $feature): ?>

                        <li>
                            <span>✓</span>
                            <?= htmlspecialchars($feature) ?>
                        </li>

                    <?php endforeach; ?>

                </ul>

                <a href="contact.php?plani=<?= urlencode($plan["emri"]) ?>"
                   class="choose-btn">
                    Zgjedh planin
                </a>

            </div>

        <?php endforeach; ?>

    </section>

    <!-- INFO -->

    <section class="info">

        <h2>Çmime transparente dhe të qarta</h2>

        <p>
            Zgjedh planin që përputhet me nevojat e biznesit tënd.
            Mund të kontaktosh ekipin tonë për informacione
            shtesë rreth planeve dhe funksioneve.
        </p>

    </section>

    <!-- FAQ -->

    <section class="faq">

        <h2>Pyetje të shpeshta</h2>

        <div class="faq-item">
            <h3>A mund ta ndryshoj planin më vonë?</h3>
            <p>
                Po, mund të kontaktosh ekipin për të ndryshuar
                planin sipas nevojave të biznesit.
            </p>
        </div>

        <div class="faq-item">
            <h3>A mund të marr më shumë informacione?</h3>
            <p>
                Po, na kontakto për të marrë informacione
                shtesë rreth secilit plan.
            </p>
        </div>

        <div class="faq-item">
            <h3>Cili plan është më i përshtatshëm për mua?</h3>
            <p>
                Basic është për biznese të vogla, Pro për biznese
                në rritje, ndërsa Enterprise për biznese më të mëdha.
            </p>
        </div>

    </section>

</main>

</body>
</html>
