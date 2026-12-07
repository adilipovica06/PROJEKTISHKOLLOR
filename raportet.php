
<?php
session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

require_once "Database.php";

// Periudha e raportit
$nga = $_GET["nga"] ?? date("Y-m-01");
$deri = $_GET["deri"] ?? date("Y-m-t");

if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $nga)) {
    $nga = date("Y-m-01");
}

if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $deri)) {
    $deri = date("Y-m-t");
}

if ($nga > $deri) {
    $temp = $nga;
    $nga = $deri;
    $deri = $temp;
}

// STATISTIKAT
$stmt = $pdo->prepare("
    SELECT
        COUNT(*) AS total_porosi,
        COUNT(DISTINCT klienti) AS total_kliente,
        COALESCE(SUM(shuma), 0) AS te_ardhura
    FROM porosite
    WHERE data_porosi BETWEEN :nga AND :deri
");

$stmt->execute([
    "nga" => $nga,
    "deri" => $deri
]);

$stats = $stmt->fetch(PDO::FETCH_ASSOC);

$totalPorosi = (int)$stats["total_porosi"];
$totalKliente = (int)$stats["total_kliente"];
$teArdhura = (float)$stats["te_ardhura"];

// SHITJET MUJORE
$muajtEmrat = [
    "Jan" => "Jan",
    "Feb" => "Shk",
    "Mar" => "Mar",
    "Apr" => "Pri",
    "May" => "Maj",
    "Jun" => "Qer",
    "Jul" => "Kor",
    "Aug" => "Gsh",
    "Sep" => "Sht",
    "Oct" => "Tet",
    "Nov" => "Nën",
    "Dec" => "Dhj"
];

$muajt = [];

$fillimi = new DateTime("first day of this month");
$fillimi->modify("-5 months");

$fundi = new DateTime("last day of this month");

$stmt = $pdo->prepare("
    SELECT
        DATE_FORMAT(data_porosi, '%Y-%m') AS muaji,
        SUM(shuma) AS shitjet
    FROM porosite
    WHERE data_porosi BETWEEN :fillimi AND :fundi
    GROUP BY DATE_FORMAT(data_porosi, '%Y-%m')
    ORDER BY muaji ASC
");

$stmt->execute([
    "fillimi" => $fillimi->format("Y-m-d"),
    "fundi" => $fundi->format("Y-m-d")
]);

$shitjetDB = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

for ($i = 0; $i < 6; $i++) {
    $data = clone $fillimi;
    $data->modify("+$i months");

    $key = $data->format("Y-m");

    $muajt[] = [
        "emri" => $muajtEmrat[$data->format("M")],
        "shuma" => (float)($shitjetDB[$key] ?? 0)
    ];
}

$maxShitje = max(array_column($muajt, "shuma"));

if ($maxShitje <= 0) {
    $maxShitje = 1;
}

// AKTIVITETI I FUNDIT
$stmt = $pdo->prepare("
    SELECT
        order_number,
        klienti,
        produkti,
        data_porosi,
        shuma,
        statusi
    FROM porosite
    WHERE data_porosi BETWEEN :nga AND :deri
    ORDER BY data_porosi DESC, id DESC
    LIMIT 5
");

$stmt->execute([
    "nga" => $nga,
    "deri" => $deri
]);

$aktivitetet = $stmt->fetchAll(PDO::FETCH_ASSOC);

// PERDORUESI AKTUAL
$emriUser = $_SESSION["fullname"]
    ?? $_SESSION["username"]
    ?? "Përdoruesi";

function h($v) {
    return htmlspecialchars((string)$v, ENT_QUOTES, "UTF-8");
}
?>

<!DOCTYPE html>
<html lang="sq">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Raportet | Inventari.io</title>

    <link rel="stylesheet" href="Raportet.css">
</head>

<body>

<!-- SIDEBAR -->

<aside class="sidebar">

    <h2 class="logo">
        <span>⬡</span> Inventari.io
    </h2>

    <nav>
        <a href="dashboard.php">
            ⌂ <span>Dashboard</span>
        </a>

        <a href="invertari.html">
            ⬡ <span>Produktet</span>
        </a>

        <a href="porosite.php">
            🛒 <span>Porositë</span>
        </a>

        <a href="klientet.php">
            ♧ <span>Klientët</span>
        </a>

        <a href="raportet.php" class="active">
            ▤ <span>Raportet</span>
        </a>

        <a href="cilësimet.php">
            ⚙ <span>Cilësimet</span>
    </nav>

    <a href="logout.php" class="logout">
        ⇥ Dil nga llogaria
    </a>

</aside>


<!-- MAIN -->

<main class="main">

    <!-- TOPBAR -->

    <header class="topbar">

        <div class="search">
            <span>⌕</span>

            <input
                type="search"
                placeholder="Kërko..."
            >
        </div>

        <div class="admin">

            <b>
                <?= h(strtoupper(substr($emriUser, 0, 1))) ?>
            </b>

            <?= h($emriUser) ?>

            ⌄

        </div>

    </header>


    <!-- HEADING -->

    <section class="heading">

        <div>
            <h1>▥ Raportet</h1>

            <p>
                Analiza të detajuara për biznesin tuaj.
            </p>
        </div>

        <form method="GET" class="date-filter">

            <input
                type="date"
                name="nga"
                value="<?= h($nga) ?>"
                required
            >

            <span>–</span>

            <input
                type="date"
                name="deri"
                value="<?= h($deri) ?>"
                required
            >

            <button type="submit">
                Filtro
            </button>

        </form>

    </section>


    <!-- STATISTIKAT -->

    <section class="stats">

        <div class="stat">

            <div class="stat-icon blue">
                ⬡
            </div>

            <div>
                <h2>—</h2>
                <p>Produkte gjithsej</p>
                <small>Nevojitet tabela e produkteve</small>
            </div>

        </div>


        <div class="stat">

            <div class="stat-icon blue">
                🛒
            </div>

            <div>
                <h2><?= number_format($totalPorosi) ?></h2>
                <p>Porosi gjithsej</p>
                <small>Gjatë periudhës së zgjedhur</small>
            </div>

        </div>


        <div class="stat">

            <div class="stat-icon blue">
                ♧
            </div>

            <div>
                <h2><?= number_format($totalKliente) ?></h2>
                <p>Klientë</p>
                <small>Klientë unikë në porosi</small>
            </div>

        </div>


        <div class="stat">

            <div class="stat-icon green">
                €
            </div>

            <div>
                <h2>€<?= number_format($teArdhura, 2) ?></h2>
                <p>Të ardhura totale</p>
                <small>Gjatë periudhës së zgjedhur</small>
            </div>

        </div>

    </section>


    <!-- GRAFIKU DHE KATEGORITE -->

    <section class="charts">

        <!-- SHITJET MUJORE -->

        <div class="chart-card">

            <h2>▥ Shitjet mujore</h2>

            <div class="chart">

                <?php foreach ($muajt as $m): ?>

                    <?php
                    $height = ($m["shuma"] / $maxShitje) * 100;
                    ?>

                    <div class="chart-column">

                        <span class="chart-value">
                            €<?= number_format($m["shuma"], 0) ?>
                        </span>

                        <div class="bar-area">

                            <div
                                class="bar"
                                style="height: <?= max(3, $height) ?>%"
                            ></div>

                        </div>

                        <span class="month">
                            <?= h($m["emri"]) ?>
                        </span>

                    </div>

                <?php endforeach; ?>

            </div>

        </div>


        <!-- KATEGORITE -->

        <div class="chart-card">

            <h2>◉ Kategoritë më të shitura</h2>

            <div class="category-content">

                <div class="donut">

                    <div>
                        <strong>—</strong>
                        <span>Totali</span>
                    </div>

                </div>

                <div class="legend">

                    <p>
                        <span class="dot blue-dot"></span>
                        Elektronikë
                    </p>

                    <p>
                        <span class="dot red-dot"></span>
                        Veshje
                    </p>

                    <p>
                        <span class="dot orange-dot"></span>
                        Shtëpi & Kuzhinë
                    </p>

                    <p>
                        <span class="dot gray-dot"></span>
                        Të tjera
                    </p>

                    <small>
                        Kategoritë do të shfaqen pasi të lidhet tabela e produkteve.
                    </small>

                </div>

            </div>

        </div>

    </section>


    <!-- AKTIVITETI I FUNDIT -->

    <section class="activity-card">

        <div class="activity-heading">

            <h2>◷ Aktiviteti i fundit</h2>

            <a href="porosite.php">
                Shiko të gjitha →
            </a>

        </div>

        <div class="table-wrap">

            <table>

                <thead>

                    <tr>
                        <th>Data</th>
                        <th>Veprimi</th>
                        <th>Detajet</th>
                        <th>Lloji</th>
                    </tr>

                </thead>

                <tbody>

                <?php foreach ($aktivitetet as $a): ?>

                    <tr>

                        <td>
                            <?= date(
                                "d.m.Y",
                                strtotime($a["data_porosi"])
                            ) ?>
                        </td>

                        <td>
                            Porosi e re
                        </td>

                        <td>
                            Klienti:
                            <?= h($a["klienti"]) ?>

                            – Shuma:
                            €<?= number_format((float)$a["shuma"], 2) ?>
                        </td>

                        <td>
                            <span class="tag order-tag">
                                Porosi
                            </span>
                        </td>

                    </tr>

                <?php endforeach; ?>


                <?php if (empty($aktivitetet)): ?>

                    <tr>
                        <td colspan="4" class="empty">
                            Nuk ka aktivitete për këtë periudhë.
                        </td>
                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </section>

</main>

</body>
</html>
