
<?php
session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

// Vetëm administratori mund të menaxhojë klientët
if (($_SESSION["role"] ?? "") !== "admin") {
    header("Location: dashboard.php");
    exit();
}

require_once "Database.php";

// Mbrojtja CSRF
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$csrfToken = $_SESSION["csrf_token"];

// Funksioni për sigurinë e tekstit
function h($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

// Marrja e emrit të përdoruesit
$stmtUser = $pdo->prepare("
    SELECT fullname, username
    FROM users
    WHERE id = ?
");
$stmtUser->execute([$_SESSION["user_id"]]);
$user = $stmtUser->fetch(PDO::FETCH_ASSOC);

$emriPerdoruesit = $user["fullname"] ?? $user["username"] ?? "Administratori";

$mesazhi = "";
$gabimi = "";

// SHTIMI DHE NDRYSHIMI I KLIENTIT
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["ruaj_klient"])) {

    if (!hash_equals($csrfToken, $_POST["csrf_token"] ?? "")) {
        die("Kërkesë e pavlefshme. Rifresko faqen dhe provo përsëri.");
    }

    $id = (int)($_POST["id"] ?? 0);
    $emri = trim($_POST["emri"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $telefoni = trim($_POST["telefoni"] ?? "");
    $adresa = trim($_POST["adresa"] ?? "");
    $data = $_POST["data_regjistrimit"] ?? "";
    $statusi = $_POST["statusi"] ?? "Aktiv";

    $dateObj = DateTime::createFromFormat("Y-m-d", $data);
    $dataValide = $dateObj && $dateObj->format("Y-m-d") === $data;

    if (
        $emri === "" ||
        !filter_var($email, FILTER_VALIDATE_EMAIL) ||
        $telefoni === "" ||
        $adresa === "" ||
        !$dataValide ||
        !in_array($statusi, ["Aktiv", "Joaktiv"], true)
    ) {
        $gabimi = "Plotëso të gjitha fushat me të dhëna të vlefshme.";
    } else {
        try {
            if ($id > 0) {

                $stmt = $pdo->prepare("
                    UPDATE klientet
                    SET emri = ?,
                        email = ?,
                        telefoni = ?,
                        adresa = ?,
                        data_regjistrimit = ?,
                        statusi = ?
                    WHERE id = ?
                ");

                $stmt->execute([
                    $emri,
                    $email,
                    $telefoni,
                    $adresa,
                    $data,
                    $statusi,
                    $id
                ]);

                header("Location: klientet.php?success=updated");
                exit();

            } else {

                $stmt = $pdo->prepare("
                    INSERT INTO klientet
                    (emri, email, telefoni, adresa, data_regjistrimit, statusi)
                    VALUES (?, ?, ?, ?, ?, ?)
                ");

                $stmt->execute([
                    $emri,
                    $email,
                    $telefoni,
                    $adresa,
                    $data,
                    $statusi
                ]);

                header("Location: klientet.php?success=added");
                exit();
            }

        } catch (PDOException $e) {
            $gabimi = "Ndodhi një gabim gjatë ruajtjes së klientit.";
        }
    }
}

// FSHIRJA E KLIENTIT
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["fshi_klient"])) {

    if (!hash_equals($csrfToken, $_POST["csrf_token"] ?? "")) {
        die("Kërkesë e pavlefshme. Rifresko faqen dhe provo përsëri.");
    }

    $id = (int)($_POST["id"] ?? 0);

    if ($id > 0) {
        $stmt = $pdo->prepare("DELETE FROM klientet WHERE id = ?");
        $stmt->execute([$id]);

        header("Location: klientet.php?success=deleted");
        exit();
    }
}

// MESAZHET
if (isset($_GET["success"])) {
    switch ($_GET["success"]) {
        case "added":
            $mesazhi = "Klienti u shtua me sukses.";
            break;

        case "updated":
            $mesazhi = "Të dhënat e klientit u ndryshuan me sukses.";
            break;

        case "deleted":
            $mesazhi = "Klienti u fshi me sukses.";
            break;
    }
}

// MARRJA E KLIENTIT PËR EDITIM
$editKlient = null;

if (isset($_GET["edit"])) {
    $idEdit = (int)$_GET["edit"];

    if ($idEdit > 0) {
        $stmt = $pdo->prepare("SELECT * FROM klientet WHERE id = ?");
        $stmt->execute([$idEdit]);
        $editKlient = $stmt->fetch(PDO::FETCH_ASSOC);
    }
}

// KËRKIMI
$kerko = trim($_GET["kerko"] ?? "");

$stmt = $pdo->prepare("
    SELECT *
    FROM klientet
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
        <a href="admin_dashboard.php">⌂ <span>Dashboard</span></a>
        <a href="perdoruesit.php">♙ <span>Përdoruesit</span></a>
        <a href="invertari.html">⬡ <span>Produktet</span></a>
        <a href="porosite.php">🛒 <span>Porositë</span></a>
        <a href="klientet.php" class="active">♧ <span>Klientët</span></a>
        <a href="raportet.php">▤ <span>Raportet</span></a>
        <a href="abonimet.php">◇ <span>Abonimet</span></a>
        <a href="cilsimet.php">⚙ <span>Cilësimet</span></a>
    </nav>

    <a href="logout.php" class="logout">⇥ Dil nga llogaria</a>

</aside>


<main class="main">

    <header class="topbar">

        <form method="get" class="top-search">
            <span>⌕</span>

            <input
                type="search"
                name="kerko"
                placeholder="Kërko..."
                value="<?= h($kerko) ?>"
            >
        </form>

        <div class="admin">
            <b><?= h(strtoupper(substr($emriPerdoruesit, 0, 1))) ?></b>
            <span><?= h($emriPerdoruesit) ?></span>
            ⌄
        </div>

    </header>


    <section class="heading">

        <div>
            <h1>♧ Klientët</h1>
            <p>Menaxho klientët në mënyrë të lehtë dhe të organizuar.</p>
        </div>

        <button
            class="add-btn"
            onclick="document.getElementById('formaKlient').classList.toggle('hidden')"
        >
            + Shto Klient
        </button>

    </section>


    <?php if ($mesazhi !== ""): ?>
        <div class="success-message">
            <?= h($mesazhi) ?>
        </div>
    <?php endif; ?>

    <?php if ($gabimi !== ""): ?>
        <div class="error-message">
            <?= h($gabimi) ?>
        </div>
    <?php endif; ?>


    <!-- FORMULARI -->

    <form
        method="post"
        id="formaKlient"
        class="client-form <?= $formaHapur || $gabimi !== "" ? "" : "hidden" ?>"
    >

        <h3>
            <?= $formaHapur ? "Ndrysho klientin" : "Shto klient të ri" ?>
        </h3>

        <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">

        <input
            type="hidden"
            name="id"
            value="<?= h($editKlient["id"] ?? ($_POST["id"] ?? "")) ?>"
        >

        <input
            type="text"
            name="emri"
            placeholder="Emri dhe mbiemri"
            value="<?= h($editKlient["emri"] ?? $_POST["emri"] ?? "") ?>"
            required
        >

        <input
            type="email"
            name="email"
            placeholder="Email"
            value="<?= h($editKlient["email"] ?? $_POST["email"] ?? "") ?>"
            required
        >

        <input
            type="text"
            name="telefoni"
            placeholder="Numri i telefonit"
            value="<?= h($editKlient["telefoni"] ?? $_POST["telefoni"] ?? "") ?>"
            required
        >

        <input
            type="text"
            name="adresa"
            placeholder="Adresa / Qyteti"
            value="<?= h($editKlient["adresa"] ?? $_POST["adresa"] ?? "") ?>"
            required
        >

        <label>Data e regjistrimit</label>

        <input
            type="date"
            name="data_regjistrimit"
            value="<?= h($editKlient["data_regjistrimit"] ?? $_POST["data_regjistrimit"] ?? date("Y-m-d")) ?>"
            required
        >

        <select name="statusi">

            <option
                value="Aktiv"
                <?= ($editKlient["statusi"] ?? $_POST["statusi"] ?? "Aktiv") === "Aktiv" ? "selected" : "" ?>
            >
                Aktiv
            </option>

            <option
                value="Joaktiv"
                <?= ($editKlient["statusi"] ?? $_POST["statusi"] ?? "") === "Joaktiv" ? "selected" : "" ?>
            >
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

            <input
                type="search"
                name="kerko"
                placeholder="Kërko sipas emrit, emailit ose telefonit..."
                value="<?= h($kerko) ?>"
            >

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
                                <strong><?= h($k["emri"]) ?></strong>
                            </td>

                            <td><?= h($k["email"]) ?></td>

                            <td><?= h($k["telefoni"]) ?></td>

                            <td><?= h($k["adresa"]) ?></td>

                            <td>
                                <?= h(date("d.m.Y", strtotime($k["data_regjistrimit"]))) ?>
                            </td>

                            <td>

                                <span class="status <?= $k["statusi"] === "Aktiv" ? "active-status" : "inactive-status" ?>">
                                    ● <?= h($k["statusi"]) ?>
                                </span>

                            </td>

                            <td class="actions">

                                <a
                                    class="edit-btn"
                                    href="klientet.php?edit=<?= (int)$k["id"] ?>"
                                    title="Ndrysho"
                                >
                                    ✎
                                </a>


                                <form
                                    method="post"
                                    onsubmit="return confirm('A dëshiron ta fshish këtë klient?')"
                                >

                                    <input
                                        type="hidden"
                                        name="csrf_token"
                                        value="<?= h($csrfToken) ?>"
                                    >

                                    <input
                                        type="hidden"
                                        name="id"
                                        value="<?= (int)$k["id"] ?>"
                                    >

                                    <button
                                        type="submit"
                                        name="fshi_klient"
                                        class="delete-btn"
                                        title="Fshij"
                                    >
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
