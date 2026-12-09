
<?php
session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

require_once "Database.php";

// FUNKSIONI PER SIGURI
function h($v) {
    return htmlspecialchars((string)$v, ENT_QUOTES, "UTF-8");
}

// SHTIMI I POROSISE SE RE
$gabim = "";

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["shto_porosi"])) {

    $klienti = trim($_POST["klienti"] ?? "");
    $produkti = trim($_POST["produkti"] ?? "");
    $data = $_POST["data_porosi"] ?? "";
    $shuma = $_POST["shuma"] ?? "";
    $statusi_ri = $_POST["statusi"] ?? "Në pritje";

    $statuset_lejuara = ["Në pritje", "Në proces", "E përfunduar"];

    $dataObj = DateTime::createFromFormat("!Y-m-d", $data);
    $dataValide = $dataObj && $dataObj->format("Y-m-d") === $data;

    if (
        $klienti !== "" &&
        $produkti !== "" &&
        $dataValide &&
        is_numeric($shuma) &&
        is_finite((float)$shuma) &&
        (float)$shuma >= 0 &&
        in_array($statusi_ri, $statuset_lejuara, true)
    ) {

        $order_number = "#" . date("ymdHis");

        $stmt = $pdo->prepare("
            INSERT INTO porosite
            (order_number, klienti, produkti, data_porosi, shuma, statusi)
            VALUES (?, ?, ?, ?, ?, ?)
        ");

        $stmt->execute([
            $order_number,
            $klienti,
            $produkti,
            $data,
            $shuma,
            $statusi_ri
        ]);

        header("Location: porosite.php");
        exit();

    } else {
        $gabim = "Plotëso të gjitha fushat me të dhëna të vlefshme.";
    }
}

// STATISTIKAT NGA DATABASE
$stmt = $pdo->query("
    SELECT
        COUNT(*) AS gjithsej,
        SUM(CASE WHEN statusi = 'Në pritje' THEN 1 ELSE 0 END) AS ne_pritje,
        SUM(CASE WHEN statusi = 'Në proces' THEN 1 ELSE 0 END) AS ne_proces,
        SUM(CASE WHEN statusi = 'E përfunduar' THEN 1 ELSE 0 END) AS perfunduar
    FROM porosite
");

$stats = $stmt->fetch(PDO::FETCH_ASSOC);

$gjithsej = (int)($stats["gjithsej"] ?? 0);
$nePritje = (int)($stats["ne_pritje"] ?? 0);
$neProces = (int)($stats["ne_proces"] ?? 0);
$perfunduar = (int)($stats["perfunduar"] ?? 0);

// MARRJA E POROSIVE NGA DATABASE
$stmt = $pdo->query("
    SELECT
        order_number AS id,
        klienti,
        produkti,
        DATE_FORMAT(data_porosi, '%d.%m.%Y') AS data,
        shuma,
        statusi
    FROM porosite
    ORDER BY data_porosi DESC, id DESC
");

$porosite = $stmt->fetchAll(PDO::FETCH_ASSOC);

// FILTRIMI
$kerko = trim($_GET["kerko"] ?? "");
$statusi = $_GET["statusi"] ?? "";

$statuset_lejuara = ["", "Në pritje", "Në proces", "E përfunduar"];

if (!in_array($statusi, $statuset_lejuara, true)) {
    $statusi = "";
}

$filtruar = array_filter($porosite, function ($p) use ($kerko, $statusi) {

    $perputhje =
        stripos($p["klienti"], $kerko) !== false ||
        stripos($p["id"], $kerko) !== false ||
        stripos($p["produkti"], $kerko) !== false;

    return $perputhje &&
        ($statusi === "" || $p["statusi"] === $statusi);
});

$emriUser = $_SESSION["fullname"]
    ?? $_SESSION["username"]
    ?? "Përdoruesi";

?>

<!DOCTYPE html>
<html lang="sq">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Porositë | Inventari.io</title>

    <link rel="stylesheet" href="Porosite.css">
</head>

<body>

<aside class="sidebar">

    <h2 class="logo">
        <span>⬡</span> Inventari.io
    </h2>

    <nav>
        <a href="dashboard.php">▦ <span>Dashboard</span></a>
        <a href="invertari.html">⬡ <span>Produktet</span></a>
        <a href="porosite.php" class="active">🛒 <span>Porositë</span></a>
        <a href="klientet.php">♧ <span>Klientët</span></a>
        <a href="raportet.php">▤ <span>Raportet</span></a>
        <a href="cilsimet.php">⚙ <span>Cilësimet</span></a>
    </nav>

    <a href="logout.php" class="logout">
        ⇥ Dil nga llogaria
    </a>

</aside>

<main class="main">

    <!-- TOPBAR -->

    <header class="topbar">

        <input type="search"
               placeholder="⌕  Kërko porosi, klient, produkt..."
               onkeydown="if(event.key==='Enter') {
                   document.getElementById('kerko').value=this.value;
                   document.getElementById('filterForm').submit();
               }">

        <div class="admin">
            ♧

            <b>
                <?= h(strtoupper(substr($emriUser, 0, 1))) ?>
            </b>

            <?= h($emriUser) ?>

            ⌄
        </div>

    </header>


    <!-- TITULLI -->

    <section class="heading">

        <div>
            <h1>🛒 Porositë</h1>

            <p>
                Këtu shfaqen të gjitha porositë e regjistruara në sistem.
            </p>
        </div>

        <button type="button"
            onclick="document.getElementById('forma').classList.toggle('hidden')">

            + Shto porosi të re

        </button>

    </section>


    <!-- MESAZHI I GABIMIT -->

    <?php if ($gabim !== ""): ?>

        <p class="error-message">
            <?= h($gabim) ?>
        </p>

    <?php endif; ?>


    <!-- FORMULARI PER SHTIMIN E POROSISE -->

    <form id="forma" class="new-order hidden" method="post">

        <h3>Shto porosi të re</h3>

        <input type="text"
               name="klienti"
               placeholder="Emri i klientit"
               required>

        <input type="text"
               name="produkti"
               placeholder="Produktet"
               required>

        <label>Data e porosisë</label>

        <input type="date"
               name="data_porosi"
               required>

        <input type="number"
               name="shuma"
               placeholder="Shuma në €"
               step="0.01"
               min="0"
               required>

        <select name="statusi" required>

            <option value="Në pritje">Në pritje</option>
            <option value="Në proces">Në proces</option>
            <option value="E përfunduar">E përfunduar</option>

        </select>

        <button type="submit" name="shto_porosi">
            Ruaj porosinë
        </button>

    </form>


    <!-- STATISTIKAT REALE -->

    <section class="stats">

        <div class="stat blue">

            <span>▤</span>

            <p>Gjithsej porosi</p>

            <h2><?= number_format($gjithsej) ?></h2>

            <small>Porositë e regjistruara</small>

        </div>


        <div class="stat yellow">

            <span>◷</span>

            <p>Në pritje</p>

            <h2><?= number_format($nePritje) ?></h2>

            <small>Presin për përpunim</small>

        </div>


        <div class="stat cyan">

            <span>⚙</span>

            <p>Në proces</p>

            <h2><?= number_format($neProces) ?></h2>

            <small>Porosi në përpunim</small>

        </div>


        <div class="stat green">

            <span>✓</span>

            <p>Të përfunduara</p>

            <h2><?= number_format($perfunduar) ?></h2>

            <small>Porosi të përfunduara</small>

        </div>

    </section>


    <!-- TABELA E POROSIVE -->

    <section class="table-card">

        <form class="filters" method="get" id="filterForm">

            <input
                type="search"
                name="kerko"
                id="kerko"
                placeholder="⌕ Kërko porosi, klient, produkt..."
                value="<?= h($kerko) ?>"
            >

            <select name="statusi">

                <option value="">Të gjitha statuset</option>

                <option value="Në pritje"
                    <?= $statusi === "Në pritje" ? "selected" : "" ?>>
                    Në pritje
                </option>

                <option value="Në proces"
                    <?= $statusi === "Në proces" ? "selected" : "" ?>>
                    Në proces
                </option>

                <option value="E përfunduar"
                    <?= $statusi === "E përfunduar" ? "selected" : "" ?>>
                    E përfunduar
                </option>

            </select>

            <button type="submit">
                Kërko
            </button>

            <a href="porosite.php" class="reset-filter">
                Pastro filtrat
            </a>

        </form>


        <div class="table-wrap">

            <table>

                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Klienti</th>
                        <th>Produkte</th>
                        <th>Data e porosisë</th>
                        <th>Shuma</th>
                        <th>Statusi</th>
                        <th>Veprimet</th>
                    </tr>
                </thead>


                <tbody>

                <?php foreach ($filtruar as $p): ?>

                    <tr>

                        <td>
                            <?= h($p["id"]) ?>
                        </td>


                        <td>

                            <div class="customer">

                                <span class="avatar">
                                    <?= h(strtoupper(substr($p["klienti"], 0, 1))) ?>
                                </span>

                                <span>

                                    <strong>
                                        <?= h($p["klienti"]) ?>
                                    </strong>

                                    <small>Klient i regjistruar</small>

                                </span>

                            </div>

                        </td>


                        <td>
                            <?= h($p["produkti"]) ?>
                        </td>


                        <td>
                            <?= h($p["data"]) ?>
                        </td>


                        <td>
                            <strong>
                                €<?= number_format((float)$p["shuma"], 2) ?>
                            </strong>
                        </td>


                        <td>

                            <span class="status <?=

                                $p["statusi"] === "Në pritje"
                                ? "pending"
                                : ($p["statusi"] === "Në proces"
                                    ? "processing"
                                    : "done")

                            ?>">

                                <?= h($p["statusi"]) ?>

                            </span>

                        </td>


                        <td>

                            <button
                                type="button"
                                class="view"
                                onclick="alert('Porosia <?= h($p['id']) ?>\nKlienti: <?= h($p['klienti']) ?>\nProdukti: <?= h($p['produkti']) ?>\nData: <?= h($p['data']) ?>\nShuma: €<?= number_format((float)$p['shuma'], 2) ?>\nStatusi: <?= h($p['statusi']) ?>')">

                                ◉ Shiko

                            </button>

                        </td>

                    </tr>

                <?php endforeach; ?>


                <?php if (empty($filtruar)): ?>

                    <tr>
                        <td colspan="7" class="empty">
                            Nuk u gjet asnjë porosi.
                        </td>
                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>


        <!-- FOOTER -->

        <footer class="table-footer">

            <span>
                Duke shfaqur <?= count($filtruar) ?>
                nga <?= count($porosite) ?> porosi
            </span>

            <div>
                <button type="button" disabled>‹</button>
                <button type="button" class="page">1</button>
                <button type="button" disabled>›</button>
            </div>

        </footer>

    </section>


    <footer class="footer">
        © <?= date("Y") ?> Inventari.io - Të gjitha të drejtat e rezervuara.
    </footer>

</main>

</body>
</html>
