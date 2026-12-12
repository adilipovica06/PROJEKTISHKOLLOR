
<?php
session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

require_once "Database.php";

function h($v) {
    return htmlspecialchars((string)$v, ENT_QUOTES, "UTF-8");
}

// PERDORUESI AKTUAL
$emriUser = $_SESSION["fullname"]
    ?? $_SESSION["username"]
    ?? "Përdoruesi";

// STATISTIKAT
$stmt = $pdo->query("
    SELECT
        COUNT(*) AS total_porosi,
        COUNT(DISTINCT klienti) AS total_kliente,
        COALESCE(SUM(shuma), 0) AS te_ardhura,
        SUM(CASE WHEN statusi = 'Në pritje' THEN 1 ELSE 0 END) AS ne_pritje,
        SUM(CASE WHEN statusi = 'Në proces' THEN 1 ELSE 0 END) AS ne_proces,
        SUM(CASE WHEN statusi = 'E përfunduar' THEN 1 ELSE 0 END) AS perfunduar
    FROM porosite
");

$stats = $stmt->fetch(PDO::FETCH_ASSOC);

$totalPorosi = (int)$stats["total_porosi"];
$totalKliente = (int)$stats["total_kliente"];
$teArdhura = (float)$stats["te_ardhura"];
$nePritje = (int)$stats["ne_pritje"];
$neProces = (int)$stats["ne_proces"];
$perfunduar = (int)$stats["perfunduar"];

// SHITJET MUJORE - 6 MUAJT E FUNDIT
$stmt = $pdo->query("
    SELECT
        DATE_FORMAT(data_porosi, '%Y-%m') AS muaji,
        SUM(shuma) AS shitjet
    FROM porosite
    WHERE data_porosi >= DATE_FORMAT(
        DATE_SUB(CURDATE(), INTERVAL 5 MONTH),
        '%Y-%m-01'
    )
    GROUP BY DATE_FORMAT(data_porosi, '%Y-%m')
    ORDER BY muaji ASC
");

$shitjetDB = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

$muajtEmrat = [
    "01" => "Jan",
    "02" => "Shk",
    "03" => "Pri",
    "04" => "Maj",
    "05" => "Qer",
    "06" => "Qer",
    "07" => "Kor",
    "08" => "Gsh",
    "09" => "Sht",
    "10" => "Tet",
    "11" => "Nën",
    "12" => "Dhj"
];

$muajt = [];

$fillimi = new DateTime("first day of -5 months");
$maxShitje = 1;

for ($i = 0; $i < 6; $i++) {
    $data = clone $fillimi;
    $data->modify("+$i months");

    $key = $data->format("Y-m");
    $shuma = (float)($shitjetDB[$key] ?? 0);

    $muajt[] = [
        "emri" => $muajtEmrat[$data->format("m")],
        "shuma" => $shuma
    ];

    if ($shuma > $maxShitje) {
        $maxShitje = $shuma;
    }
}

// POROSITE E FUNDIT
$stmt = $pdo->query("
    SELECT
        order_number,
        klienti,
        produkti,
        data_porosi,
        shuma,
        statusi
    FROM porosite
    ORDER BY id DESC
    LIMIT 5
");

$porositeFundit = $stmt->fetchAll(PDO::FETCH_ASSOC);

// DATA AKTUALE
$dataSot = date("d.m.Y");

?>

<!DOCTYPE html>
<html lang="sq">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Dashboard | Inventari.io</title>

    <link rel="stylesheet" href="dashboard.css">
</head>

<body>

<!-- SIDEBAR -->

<aside class="sidebar">

    <h2 class="logo">
        <span>⬡</span> Inventari.io
    </h2>

<nav>
    <a href="dashboard.php" class="active">
        ⌂ <span>Dashboard</span>
    </a>

    <a href="perdoruesit.php">
        ▣ <span>Përdoruesit</span>
    </a>

    <a href="inventari.html">
        ⬡ <span>Produktet</span>
    </a>

    <a href="porosite.php">
        🛒 <span>Porositë</span>
    </a>

    <a href="klientet.php">
        ♧ <span>Klientët</span>
    </a>

    <a href="raportet.php">
        ▤ <span>Raportet</span>
    </a>

    <a href="abonimet.php">
        ▥ <span>Abonimet</span>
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
            <input type="search" placeholder="Kërko...">
        </div>

        <div class="admin">

            <b>
                <?= h(strtoupper(substr($emriUser, 0, 1))) ?>
            </b>

            <?= h($emriUser) ?>

            ⌄

        </div>

    </header>


    <!-- WELCOME -->

    <section class="welcome">

        <div>
            <h1>Mirë se erdhe, <?= h($emriUser) ?>!</h1>

            <p>
                Ja një përmbledhje e biznesit tënd për sot.
            </p>
        </div>

        <div class="today">
            📅 <?= h($dataSot) ?>
        </div>

    </section>


    <!-- STATISTIKAT -->

    <section class="stats">

        <div class="stat">

            <div class="stat-icon blue">
                🛒
            </div>

            <div>
                <p>Gjithsej porosi</p>
                <h2><?= number_format($totalPorosi) ?></h2>
                <small>Porositë e regjistruara</small>
            </div>

        </div>


        <div class="stat">

            <div class="stat-icon purple">
                ♧
            </div>

            <div>
                <p>Klientë gjithsej</p>
                <h2><?= number_format($totalKliente) ?></h2>
                <small>Klientë unikë</small>
            </div>

        </div>


        <div class="stat">

            <div class="stat-icon green">
                €
            </div>

            <div>
                <p>Të ardhura totale</p>
                <h2>€<?= number_format($teArdhura, 2) ?></h2>
                <small>Shuma e të gjitha porosive</small>
            </div>

        </div>


        <div class="stat">

            <div class="stat-icon orange">
                ◷
            </div>

            <div>
                <p>Porosi në pritje</p>
                <h2><?= number_format($nePritje) ?></h2>
                <small>Presin për përpunim</small>
            </div>

        </div>

    </section>


    <!-- GRAFIKU DHE STATUSI -->

    <section class="dashboard-grid">

        <!-- SHITJET -->

        <div class="card sales-card">

            <div class="card-heading">
                <h2>📊 Shitjet mujore</h2>
                <a href="raportet.php">Raportet →</a>
            </div>

            <div class="sales-chart">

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
                                style="height: <?= max(2, $height) ?>%"
                            ></div>

                        </div>

                        <span class="month">
                            <?= h($m["emri"]) ?>
                        </span>

                    </div>

                <?php endforeach; ?>

            </div>

        </div>


        <!-- STATUSI I POROSIVE -->

        <div class="card status-card">

            <h2>📦 Statusi i porosive</h2>

            <div class="status-item">

                <div>
                    <span class="status-dot pending"></span>
                    Në pritje
                </div>

                <strong><?= $nePritje ?></strong>

            </div>

            <div class="progress">
                <div
                    class="progress-pending"
                    style="width: <?= $totalPorosi > 0 ? ($nePritje / $totalPorosi * 100) : 0 ?>%"
                ></div>
            </div>


            <div class="status-item">

                <div>
                    <span class="status-dot processing"></span>
                    Në proces
                </div>

                <strong><?= $neProces ?></strong>

            </div>

            <div class="progress">
                <div
                    class="progress-processing"
                    style="width: <?= $totalPorosi > 0 ? ($neProces / $totalPorosi * 100) : 0 ?>%"
                ></div>
            </div>


            <div class="status-item">

                <div>
                    <span class="status-dot completed"></span>
                    Të përfunduara
                </div>

                <strong><?= $perfunduar ?></strong>

            </div>

            <div class="progress">
                <div
                    class="progress-completed"
                    style="width: <?= $totalPorosi > 0 ? ($perfunduar / $totalPorosi * 100) : 0 ?>%"
                ></div>
            </div>

        </div>

    </section>


    <!-- POROSITE E FUNDIT -->

    <section class="card recent-orders">

        <div class="card-heading">

            <h2>🛒 Porositë e fundit</h2>

            <a href="porosite.php">
                Shiko të gjitha →
            </a>

        </div>

        <div class="table-wrap">

            <table>

                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Klienti</th>
                        <th>Produkti</th>
                        <th>Data</th>
                        <th>Shuma</th>
                        <th>Statusi</th>
                    </tr>
                </thead>

                <tbody>

                <?php foreach ($porositeFundit as $p): ?>

                    <tr>

                        <td>
                            <?= h($p["order_number"]) ?>
                        </td>

                        <td>
                            <strong><?= h($p["klienti"]) ?></strong>
                        </td>

                        <td>
                            <?= h($p["produkti"]) ?>
                        </td>

                        <td>
                            <?= date(
                                "d.m.Y",
                                strtotime($p["data_porosi"])
                            ) ?>
                        </td>

                        <td>
                            <strong>
                                €<?= number_format((float)$p["shuma"], 2) ?>
                            </strong>
                        </td>

                        <td>

                            <span class="status-label
                                <?= $p["statusi"] === "Në pritje"
                                    ? "pending-label"
                                    : ($p["statusi"] === "Në proces"
                                        ? "processing-label"
                                        : "completed-label") ?>">

                                <?= h($p["statusi"]) ?>

                            </span>

                        </td>

                    </tr>

                <?php endforeach; ?>


                <?php if (empty($porositeFundit)): ?>

                    <tr>
                        <td colspan="6" class="empty">
                            Nuk ka ende porosi të regjistruara.
                        </td>
                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </section>


    <!-- FOOTER -->

    <footer class="footer">
        © <?= date("Y") ?> Inventari.io - Të gjitha të drejtat e rezervuara.
    </footer>

</main>

</body>
</html>
