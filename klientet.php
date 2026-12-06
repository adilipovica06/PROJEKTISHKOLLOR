
<?php
session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

require_once "Database.php";

// MARRJA E EMRIT TE PERDORUESIT
$stmtUser = $pdo->prepare("
    SELECT fullname, username
    FROM users
    WHERE id = ?
");
$stmtUser->execute([$_SESSION["user_id"]]);
$user = $stmtUser->fetch(PDO::FETCH_ASSOC);

$emriPerdoruesit = $user["fullname"] ?? $user["username"] ?? "Përdoruesi";

// SHTIMI DHE NDRYSHIMI I KLIENTIT
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["ruaj_klient"])) {

    $id = (int)($_POST["id"] ?? 0);
    $emri = trim($_POST["emri"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $telefoni = trim($_POST["telefoni"] ?? "");
    $adresa = trim($_POST["adresa"] ?? "");
    $data = $_POST["data_regjistrimit"] ?? "";
    $statusi = $_POST["statusi"] ?? "Aktiv";

    if (
        $emri !== "" &&
        filter_var($email, FILTER_VALIDATE_EMAIL) &&
        $telefoni !== "" &&
        $adresa !== "" &&
        $data !== "" &&
        in_array($statusi, ["Aktiv", "Joaktiv"], true)
    ) {
        if ($id > 0) {
            $stmt = $pdo->prepare("
                UPDATE klientet
                SET emri = ?, email = ?, telefoni = ?,
                    adresa = ?, data_regjistrimit = ?, statusi = ?
                WHERE id = ?
            ");

            $stmt->execute([
                $emri, $email, $telefoni,
                $adresa, $data, $statusi, $id
            ]);
        } else {
            $stmt = $pdo->prepare("
                INSERT INTO klientet
                (emri, email, telefoni, adresa, data_regjistrimit, statusi)
                VALUES (?, ?, ?, ?, ?, ?)
            ");

            $stmt->execute([
                $emri, $email, $telefoni,
                $adresa, $data, $statusi
            ]);
        }
    }

    header("Location: klientet.php");
    exit();
}

// FSHIRJA E KLIENTIT
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["fshi_klient"])) {
    $id = (int)($_POST["id"] ?? 0);

    if ($id > 0) {
        $stmt = $pdo->prepare("DELETE FROM klientet WHERE id = ?");
        $stmt->execute([$id]);
    }

    header("Location: klientet.php");
    exit();
}

// MARRJA E KLIENTIT PER EDITIM
$editKlient = null;

if (isset($_GET["edit"])) {
    $stmt = $pdo->prepare("SELECT * FROM klientet WHERE id = ?");
    $stmt->execute([(int)$_GET["edit"]]);
    $editKlient = $stmt->fetch(PDO::FETCH_ASSOC);
}

// KERKIMI
$kerko = trim($_GET["kerko"] ?? "");

$stmt = $pdo->prepare("
    SELECT * FROM klientet
    WHERE emri LIKE ?
       OR email LIKE ?
       OR telefoni LIKE ?
    ORDER BY id DESC
");

$term = "%$kerko%";
$stmt->execute([$term, $term, $term]);
$klientet = $stmt->fetchAll(PDO::FETCH_ASSOC);

// STATISTIKAT
$gjithsej = (int)$pdo->query("
    SELECT COUNT(*) FROM klientet
")->fetchColumn();

$aktiv = (int)$pdo->query("
    SELECT COUNT(*) FROM klientet WHERE statusi = 'Aktiv'
")->fetchColumn();

$joaktiv = (int)$pdo->query("
    SELECT COUNT(*) FROM klientet WHERE statusi = 'Joaktiv'
")->fetchColumn();

$formaHapur = $editKlient !== null;
?>

<!DOCTYPE html>
<html lang="sq">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Klientët | Inventari.io</title>
    <link rel="stylesheet" href="Klientet.css">
</head>
<body>

<aside class="sidebar">

    <h2 class="logo">
        <span>⬡</span> Inventari.io
    </h2>

    <nav>
        <a href="dashboard.php">⌂ <span>Dashboard</span></a>
        <a href="invertari.html">⬡ <span>Produktet</span></a>
        <a href="porosite.php">🛒 <span>Porositë</span></a>
        <a href="klientet.php" class="active">♧ <span>Klientët</span></a>
        <a href="raportet.php">▤ <span>Raportet</span></a>
        <a href="cilësimet.php">⚙ <span>Cilësimet</span></a>
    </nav>

    <a href="logout.php" class="logout">⇥ Dil nga llogaria</a>

</aside>

<main class="main">

    <header class="topbar">

        <form method="get" class="top-search">
            <span>⌕</span>
            <input type="search" name="kerko"
                   placeholder="Kërko..."
                   value="<?= htmlspecialchars($kerko) ?>">
        </form>

        <div class="admin">
            <b><?= htmlspecialchars(strtoupper(substr($emriPerdoruesit, 0, 1))) ?></b>
            <span><?= htmlspecialchars($emriPerdoruesit) ?></span>
            ⌄
        </div>

    </header>

    <section class="heading">

        <div>
            <h1>♧ Klientët</h1>
            <p>Menaxho klientët e tu në mënyrë të lehtë dhe të organizuar.</p>
        </div>

        <button class="add-btn"
                onclick="document.getElementById('formaKlient').classList.toggle('hidden')">
            + Shto Klient
        </button>

    </section>

    <!-- FORMULARI -->
    <form method="post"
          id="formaKlient"
          class="client-form <?= $formaHapur ? "" : "hidden" ?>">

        <h3><?= $formaHapur ? "Ndrysho klientin" : "Shto klient të ri" ?></h3>

        <input type="hidden" name="id"
               value="<?= htmlspecialchars($editKlient["id"] ?? "") ?>">

        <input type="text" name="emri"
               placeholder="Emri dhe mbiemri"
               value="<?= htmlspecialchars($editKlient["emri"] ?? "") ?>"
               required>

        <input type="email" name="email"
               placeholder="Email"
               value="<?= htmlspecialchars($editKlient["email"] ?? "") ?>"
               required>

        <input type="text" name="telefoni"
               placeholder="Numri i telefonit"
               value="<?= htmlspecialchars($editKlient["telefoni"] ?? "") ?>"
               required>

        <input type="text" name="adresa"
               placeholder="Adresa / Qyteti"
               value="<?= htmlspecialchars($editKlient["adresa"] ?? "") ?>"
               required>

        <label>Data e regjistrimit</label>
        <input type="date" name="data_regjistrimit"
               value="<?= htmlspecialchars($editKlient["data_regjistrimit"] ?? date("Y-m-d")) ?>"
               required>

        <select name="statusi">
            <option value="Aktiv"
                <?= ($editKlient["statusi"] ?? "Aktiv") === "Aktiv" ? "selected" : "" ?>>
                Aktiv
            </option>

            <option value="Joaktiv"
                <?= ($editKlient["statusi"] ?? "") === "Joaktiv" ? "selected" : "" ?>>
                Joaktiv
            </option>
        </select>

        <button type="submit" name="ruaj_klient">
            <?= $formaHapur ? "Ruaj ndryshimet" : "Ruaj klientin" ?>
        </button>

        <a href="klientet.php" class="cancel-btn">Anulo</a>

    </form>

    <!-- STATISTIKAT -->
    <section class="stats">

        <div class="stat">
            <div class="stat-icon blue-icon">♧</div>
            <div>
                <h2><?= $gjithsej ?></h2>
                <p>Gjithsej Klientë</p>
            </div>
        </div>

        <div class="stat">
            <div class="stat-icon green-icon">✓</div>
            <div>
                <h2><?= $aktiv ?></h2>
                <p>Aktiv</p>
            </div>
        </div>

        <div class="stat">
            <div class="stat-icon red-icon">✕</div>
            <div>
                <h2><?= $joaktiv ?></h2>
                <p>Joaktiv</p>
            </div>
        </div>

        <div class="stat">
            <div class="stat-icon green-icon">↗</div>
            <div>
                <h2>+12%</h2>
                <p>Rritje</p>
            </div>
        </div>

    </section>

    <!-- TABELA -->
    <section class="table-card">

        <form method="get" class="filters">
            <span>⌕</span>
            <input type="search" name="kerko"
                   placeholder="Kërko sipas emrit, emailit ose telefonit..."
                   value="<?= htmlspecialchars($kerko) ?>">
            <button type="submit">Kërko</button>
            <a href="klientet.php">Pastro</a>
        </form>

        <div class="table-wrap">

            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Emri</th>
                        <th>Email</th>
                        <th>Telefoni</th>
                        <th>Adresa</th>
                        <th>Data e Regjistrimit</th>
                        <th>Statusi</th>
                        <th>Veprime</th>
                    </tr>
                </thead>

                <tbody>

                <?php if (count($klientet) > 0): ?>

                    <?php foreach ($klientet as $k): ?>

                    <tr>
                        <td><?= (int)$k["id"] ?></td>

                        <td>
                            <strong><?= htmlspecialchars($k["emri"]) ?></strong>
                        </td>

                        <td><?= htmlspecialchars($k["email"]) ?></td>

                        <td><?= htmlspecialchars($k["telefoni"]) ?></td>

                        <td><?= htmlspecialchars($k["adresa"]) ?></td>

                        <td>
                            <?= date("d.m.Y", strtotime($k["data_regjistrimit"])) ?>
                        </td>

                        <td>
                            <span class="status <?= $k["statusi"] === "Aktiv" ? "active-status" : "inactive-status" ?>">
                                ● <?= htmlspecialchars($k["statusi"]) ?>
                            </span>
                        </td>

                        <td class="actions">

                            <a class="edit-btn"
                               href="klientet.php?edit=<?= (int)$k["id"] ?>">
                                ✎
                            </a>

                            <form method="post"
                                  onsubmit="return confirm('A dëshiron ta fshish këtë klient?')">

                                <input type="hidden" name="id"
                                       value="<?= (int)$k["id"] ?>">

                                <button type="submit" name="fshi_klient"
                                        class="delete-btn">
                                    ♜
                                </button>

                            </form>

                        </td>
                    </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="8" class="empty">
                            Nuk u gjet asnjë klient.
                        </td>
                    </tr>

                <?php endif; ?>

                </tbody>
            </table>

        </div>

        <footer class="table-footer">
            <span>
                Duke shfaqur <?= count($klientet) ?> nga <?= $gjithsej ?> klientë
            </span>
        </footer>

    </section>

</main>

</body>
</html>
