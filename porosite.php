
<?php
session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

require_once "Database.php";

// SHTIMI I POROSISE SE RE
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["shto_porosi"])) {

    $klienti = trim($_POST["klienti"] ?? "");
    $produkti = trim($_POST["produkti"] ?? "");
    $data = $_POST["data_porosi"] ?? "";
    $shuma = $_POST["shuma"] ?? "";
    $statusi_ri = $_POST["statusi"] ?? "Në pritje";

    $statuset_lejuara = ["Në pritje", "Në proces", "E përfunduar"];

    if (
        $klienti !== "" &&
        $produkti !== "" &&
        $data !== "" &&
        is_numeric($shuma) &&
        $shuma >= 0 &&
        in_array($statusi_ri, $statuset_lejuara, true)
    ) {
        $order_number = "#" . time();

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
    }
}

// MARRJA E POROSIVE NGA DATABASE
$stmt = $pdo->query("
    SELECT
        order_number AS id,
        klienti,
        produkti,
        DATE_FORMAT(data_porosi, '%d.%m.%Y') AS data,
        CONCAT('€', FORMAT(shuma, 2)) AS shuma,
        statusi
    FROM porosite
    ORDER BY porosite.id DESC
");

$porosite = $stmt->fetchAll(PDO::FETCH_ASSOC);

// FILTRIMI
$kerko = $_GET["kerko"] ?? "";
$statusi = $_GET["statusi"] ?? "";

$filtruar = array_filter($porosite, function ($p) use ($kerko, $statusi) {
    return (
        stripos($p["klienti"], $kerko) !== false ||
        stripos($p["id"], $kerko) !== false
    ) &&
    ($statusi === "" || $p["statusi"] === $statusi);
});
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
    <h2 class="logo"><span>⬡</span> Inventari.io</h2>

    <nav>
        <a href="dashboard.php">▦ <span>Dashboard</span></a>
        <a href="invertari.html">⬡ <span>Produktet</span></a>
        <a href="porosite.php" class="active">🛒 <span>Porositë</span></a>
        <a href="klientet">♧ <span>Klientët</span></a>
        <a href="raportet.php">▤ <span>Raportet</span></a>
        <a href="cilsimet.php">⚙ <span>Cilësimet</span></a>
    </nav>

    <a href="logout.php" class="logout">⇥ Dil nga llogaria</a>
</aside>

<main class="main">

    <header class="topbar">
        <input type="search" placeholder="⌕  Kërko porosi, klient, produkt...">

        <div class="admin">
            ♧
            <b><?= strtoupper(substr($_SESSION["username"] ?? "U", 0, 1)) ?></b>
            <?= htmlspecialchars($_SESSION["username"] ?? "Përdoruesi") ?>
            ⌄
        </div>
    </header>

    <section class="heading">
        <div>
            <h1>🛒 Porositë</h1>
            <p>Këtu shfaqen të gjitha porositë e regjistruara në sistem.</p>
        </div>

        <button onclick="document.getElementById('forma').classList.toggle('hidden')">
            + Shto porosi të re
        </button>
    </section>

    <!-- FORMULARI PER SHTIMIN E POROSISE -->
    <form id="forma" class="new-order hidden" method="post">

        <h3>Shto porosi të re</h3>

        <input type="text" name="klienti"
               placeholder="Emri i klientit" required>

        <input type="text" name="produkti"
               placeholder="Produktet" required>

        <label>Data e porosisë</label>
        <input type="date" name="data_porosi" required>

        <input type="number" name="shuma"
               placeholder="Shuma në €"
               step="0.01" min="0" required>

        <select name="statusi" required>
            <option value="Në pritje">Në pritje</option>
            <option value="Në proces">Në proces</option>
            <option value="E përfunduar">E përfunduar</option>
        </select>

        <button type="submit" name="shto_porosi">
            Ruaj porosinë
        </button>

    </form>

    <!-- STATISTIKAT -->
    <section class="stats">

        <div class="stat blue">
            <span>▤</span>
            <p>Gjithsej porosi</p>
            <h2>24</h2>
            <small>↑ 12% nga muaji kaluar</small>
        </div>

        <div class="stat yellow">
            <span>◷</span>
            <p>Në pritje</p>
            <h2>6</h2>
            <small>↑ 2% nga muaji kaluar</small>
        </div>

        <div class="stat cyan">
            <span>⚙</span>
            <p>Në proces</p>
            <h2>5</h2>
            <small>↑ 5% nga muaji kaluar</small>
        </div>

        <div class="stat green">
            <span>✓</span>
            <p>Të përfunduara</p>
            <h2>13</h2>
            <small>↑ 8% nga muaji kaluar</small>
        </div>

    </section>

    <!-- TABELA E POROSIVE -->
    <section class="table-card">

        <form class="filters" method="get">

            <input type="search" name="kerko"
                   placeholder="⌕  Kërko porosi..."
                   value="<?= htmlspecialchars($kerko) ?>">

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

            <select>
                <option>Mujor</option>
                <option>Javor</option>
                <option>Vjetor</option>
            </select>

            <button type="submit">Kërko</button>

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
                        <td><?= htmlspecialchars($p["id"]) ?></td>

                        <td>
                            <div class="customer">
                                <span class="avatar">
                                    <?= htmlspecialchars(strtoupper(substr($p["klienti"], 0, 1))) ?>
                                </span>

                                <span>
                                    <strong>
                                        <?= htmlspecialchars($p["klienti"]) ?>
                                    </strong>
                                    <small>Klient i regjistruar</small>
                                </span>
                            </div>
                        </td>

                        <td><?= htmlspecialchars($p["produkti"]) ?></td>

                        <td><?= htmlspecialchars($p["data"]) ?></td>

                        <td>
                            <strong><?= htmlspecialchars($p["shuma"]) ?></strong>
                        </td>

                        <td>
                            <span class="status <?= 
                                $p["statusi"] === "Në pritje"
                                ? "pending"
                                : ($p["statusi"] === "Në proces"
                                    ? "processing"
                                    : "done")
                            ?>">
                                <?= htmlspecialchars($p["statusi"]) ?>
                            </span>
                        </td>

                        <td>
                            <button type="button" class="view"
                                onclick="alert('Porosia <?= htmlspecialchars($p['id'], ENT_QUOTES) ?>')">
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

        <footer class="table-footer">

            <span>
                Duke shfaqur <?= count($filtruar) ?>
                nga <?= count($porosite) ?> porosi
            </span>

            <div>
                <button disabled>‹</button>
                <button class="page">1</button>
                <button disabled>›</button>
            </div>

        </footer>

    </section>

</main>

</body>
</html>
