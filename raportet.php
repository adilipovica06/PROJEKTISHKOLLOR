
<?php
session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

require_once "Database.php";

// FUNKSIONI PËR SIGURINË E TEKSTIT
function h($v) {
    return htmlspecialchars((string)$v, ENT_QUOTES, "UTF-8");
}

// PERDORUESI AKTUAL
$emriUser = $_SESSION["fullname"]
    ?? $_SESSION["username"]
    ?? "Përdoruesi";

$roli = $_SESSION["role"] ?? "user";

$dashboardLink = $roli === "admin"
    ? "admin_dashboard.php"
    : "dashboard.php";

// VALIDIMI I DATAVE
$nga = $_GET["nga"] ?? date("Y-m-01");
$deri = $_GET["deri"] ?? date("Y-m-t");

function dataValide($data) {
    $date = DateTime::createFromFormat("Y-m-d", $data);
    return $date && $date->format("Y-m-d") === $data;
}

if (!dataValide($nga)) {
    $nga = date("Y-m-01");
}

if (!dataValide($deri)) {
    $deri = date("Y-m-t");
}

if ($nga > $deri) {
    $temp = $nga;
    $nga = $deri;
    $deri = $temp;
}


// ========================================
// STATISTIKAT KRYESORE
// ========================================

// POROSITË, KLIENTËT DHE TË ARDHURAT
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


// PRODUKTET GJITHSEJ
$totalProdukte = (int)$pdo->query("
    SELECT COUNT(*) FROM products
")->fetchColumn();


// ========================================
// SHITJET MUJORE - 6 MUAJT E FUNDIT
// ========================================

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


// ========================================
// KATEGORITË MË TË SHITURA
// ========================================

// Lidhja bëhet sipas emrit të produktit.
// Porositë që nuk përputhen me emrin e produktit
// nuk mund të klasifikohen automatikisht.

$stmt = $pdo->prepare("
    SELECT
        COALESCE(NULLIF(TRIM(p.category), ''), 'Të tjera') AS kategoria,
        COUNT(o.id) AS numri_porosive,
        COALESCE(SUM(o.shuma), 0) AS shitjet
    FROM porosite o
    INNER JOIN products p
        ON LOWER(TRIM(p.name)) = LOWER(TRIM(o.produkti))
    WHERE o.data_porosi BETWEEN :nga AND :deri
    GROUP BY COALESCE(NULLIF(TRIM(p.category), ''), 'Të tjera')
    ORDER BY shitjet DESC
    LIMIT 4
");

$stmt->execute([
    "nga" => $nga,
    "deri" => $deri
]);

$kategorite = $stmt->fetchAll(PDO::FETCH_ASSOC);

$totalShitjeKategori = array_sum(
    array_column($kategorite, "shitjet")
);

$ngjyrat = [
    "#168cff",
    "#ef5350",
    "#ff9800",
    "#9e9e9e"
];

$gradientParts = [];
$legjenda = [];
$pozita = 0;

foreach ($kategorite as $kategoria) {

    $perqindja = $totalShitjeKategori > 0
        ? ((float)$kategoria["shitjet"] / $totalShitjeKategori) * 100
        : 0;

    $fillimiGradient = $pozita;
    $pozita += $perqindja;

    $ngjyra = $ngjyrat[count($legjenda) % count($ngjyrat)];

    $gradientParts[] = "$ngjyra $fillimiGradient% $pozita%";

    $legjenda[] = [
        "emri" => $kategoria["kategoria"],
        "shitjet" => (float)$kategoria["shitjet"],
        "perqindja" => $perqindja,
        "ngjyra" => $ngjyra
    ];
}

$gradientDonut = !empty($gradientParts)
    ? "conic-gradient(" . implode(", ", $gradientParts) . ")"
    : "#e5e7eb";


// ========================================
// AKTIVITETI I FUNDIT
// ========================================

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


// ========================================
// PERIUDHA E RAPORTIT
// ========================================

$periudha = date("d.m.Y", strtotime($nga))
    . " - "
    . date("d.m.Y", strtotime($deri));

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

        <a href="<?= h($dashboardLink) ?>">
            ⌂ <span>Dashboard</span>
        </a>

        <a href="perdoruesit.php">
            ▣ <span>Përdoruesit</span>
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

        <a href="abonimet.php">
            ◇ <span>Abonimet</span>
        </a>

        <a href="cilsimet.php">
            ⚙ <span>Cilësimet</span>
        </a>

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

                <h2>
                    <?= number_format($totalProdukte) ?>
                </h2>

                <p>Produkte gjithsej</p>

                <small>
                    Produkte në inventar
                </small>

            </div>

        </div>


        <div class="stat">

            <div class="stat-icon blue">
                🛒
            </div>

            <div>

                <h2>
                    <?= number_format($totalPorosi) ?>
                </h2>

                <p>Porosi gjithsej</p>

                <small>
                    Gjatë periudhës së zgjedhur
                </small>

            </div>

        </div>


        <div class="stat">

            <div class="stat-icon blue">
                ♧
            </div>

            <div>

                <h2>
                    <?= number_format($totalKliente) ?>
                </h2>

                <p>Klientë</p>

                <small>
                    Klientë unikë në porosi
                </small>

            </div>

        </div>


        <div class="stat">

            <div class="stat-icon green">
                €
            </div>

            <div>

                <h2>
                    €<?= number_format($teArdhura, 2) ?>
                </h2>

                <p>Të ardhura totale</p>

                <small>
                    Gjatë periudhës së zgjedhur
                </small>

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

                <div
                    class="donut"
                    style="background: <?= h($gradientDonut) ?>"
                >

                    <div>

                        <strong>
                            €<?= number_format($totalShitjeKategori, 0) ?>
                        </strong>

                        <span>Shitjet</span>

                    </div>

                </div>


                <div class="legend">

                    <?php if (!empty($legjenda)): ?>

                        <?php foreach ($legjenda as $l): ?>

                            <p>

                                <span
                                    class="dot"
                                    style="background: <?= h($l["ngjyra"]) ?>"
                                ></span>

                                <?= h($l["emri"]) ?>

                                – €<?= number_format($l["shitjet"], 2) ?>

                            </p>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <p>
                            Nuk ka kategori të shitura për këtë periudhë.
                        </p>

                    <?php endif; ?>

                    <small>
                        Shfaqen porositë që përputhen me emrat e produkteve në inventar.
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
                        <th>Statusi</th>
                    </tr>

                </thead>


                <tbody>

                <?php foreach ($aktivitetet as $a): ?>

                    <tr>

                        <td>
                            <?= h(date(
                                "d.m.Y",
                                strtotime($a["data_porosi"])
                            )) ?>
                        </td>

                        <td>
                            Porosi e re
                        </td>

                        <td>

                            <?= h($a["klienti"]) ?>

                            – <?= h($a["produkti"]) ?>

                            – €<?= number_format((float)$a["shuma"], 2) ?>

                        </td>

                        <td>

                            <span class="tag order-tag">
                                <?= h($a["statusi"]) ?>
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
