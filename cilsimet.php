
<?php
session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

require_once "Database.php";

$userId = (int)$_SESSION["user_id"];
$currentUser = $_SESSION["fullname"]
    ?? $_SESSION["username"]
    ?? "Përdoruesi";

$role = $_SESSION["role"] ?? "user";

$dashboardLink = ($role === "admin")
    ? "admin_dashboard.php"
    : "dashboard.php";

$message = "";
$messageType = "success";

// =====================================
// CSRF TOKEN
// =====================================

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$csrfToken = $_SESSION["csrf_token"];

// =====================================
// FUNKSIONET
// =====================================

function h($value) {
    return htmlspecialchars(
        (string)$value,
        ENT_QUOTES,
        "UTF-8"
    );
}

function saveSettings($pdo, $userId, $data) {

    $stmt = $pdo->prepare("
        INSERT INTO user_settings (
            user_id,
            business_name,
            email,
            phone,
            address,
            currency,
            theme,
            notifications,
            low_stock,
            backup_enabled
        )
        VALUES (
            :user_id,
            :business_name,
            :email,
            :phone,
            :address,
            :currency,
            :theme,
            :notifications,
            :low_stock,
            :backup_enabled
        )
        ON DUPLICATE KEY UPDATE
            business_name = VALUES(business_name),
            email = VALUES(email),
            phone = VALUES(phone),
            address = VALUES(address),
            currency = VALUES(currency),
            theme = VALUES(theme),
            notifications = VALUES(notifications),
            low_stock = VALUES(low_stock),
            backup_enabled = VALUES(backup_enabled)
    ");

    $stmt->execute([
        "user_id" => $userId,
        "business_name" => $data["business_name"],
        "email" => $data["email"],
        "phone" => $data["phone"],
        "address" => $data["address"],
        "currency" => $data["currency"],
        "theme" => $data["theme"],
        "notifications" => $data["notifications"],
        "low_stock" => $data["low_stock"],
        "backup_enabled" => $data["backup_enabled"]
    ]);
}


// =====================================
// VLERAT FILLESTARE
// =====================================

$defaults = [
    "business_name" => "Inventari",
    "email" => $_SESSION["email"] ?? "",
    "phone" => "",
    "address" => "",
    "currency" => "EUR",
    "theme" => "light",
    "notifications" => "all",
    "low_stock" => 5,
    "backup_enabled" => 1
];

// =====================================
// MERR CILESIMET NGA DATABAZA
// =====================================

$stmt = $pdo->prepare("
    SELECT *
    FROM user_settings
    WHERE user_id = :user_id
    LIMIT 1
");

$stmt->execute([
    "user_id" => $userId
]);

$settings = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$settings) {

    saveSettings($pdo, $userId, $defaults);

    $settings = $defaults;
}


// =====================================
// BACKUP JSON
// VETEM ADMINISTRATORI
// =====================================

if (isset($_GET["backup"]) && $_GET["backup"] === "1") {

    if ($role !== "admin") {
        http_response_code(403);
        exit("Nuk keni leje për këtë veprim.");
    }

    if (!(int)$settings["backup_enabled"]) {
        http_response_code(403);
        exit("Backup është i çaktivizuar.");
    }

    $backupData = [
        "business_name" => $settings["business_name"],
        "email" => $settings["email"],
        "phone" => $settings["phone"],
        "address" => $settings["address"],
        "currency" => $settings["currency"],
        "theme" => $settings["theme"],
        "notifications" => $settings["notifications"],
        "low_stock" => (int)$settings["low_stock"],
        "backup_enabled" => (bool)$settings["backup_enabled"],
        "created_at" => date("Y-m-d H:i:s")
    ];

    header("Content-Type: application/json; charset=utf-8");

    header(
        'Content-Disposition: attachment; filename="inventari-settings-backup.json"'
    );

    echo json_encode(
        $backupData,
        JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE
    );

    exit();
}


// =====================================
// RUAJTJA DHE IMPORTIMI
// =====================================

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $postedToken = $_POST["csrf_token"] ?? "";

    if (!hash_equals($csrfToken, $postedToken)) {

        $message = "Kërkesa nuk është e vlefshme. Rifresko faqen.";
        $messageType = "error";

    } else {

        $action = $_POST["action"] ?? "";

        // =================================
        // RUAJTJA E CILETIMEVE
        // =================================

        if ($action === "save") {

            $businessName = trim($_POST["business_name"] ?? "");
            $email = trim($_POST["email"] ?? "");
            $phone = trim($_POST["phone"] ?? "");
            $address = trim($_POST["address"] ?? "");

            $currency = $_POST["currency"] ?? "EUR";
            $theme = $_POST["theme"] ?? "light";
            $notifications = $_POST["notifications"] ?? "all";

            $lowStock = filter_var(
                $_POST["low_stock"] ?? 5,
                FILTER_VALIDATE_INT
            );

            if ($businessName === "") {

                $message = "Emri i biznesit është i detyrueshëm.";
                $messageType = "error";

            } elseif (strlen($businessName) > 100) {

                $message = "Emri i biznesit është shumë i gjatë.";
                $messageType = "error";

            } elseif ($email !== "" && !filter_var($email, FILTER_VALIDATE_EMAIL)) {

                $message = "Email adresa nuk është e vlefshme.";
                $messageType = "error";

            } elseif (!in_array($currency, ["EUR", "USD", "CHF"], true)) {

                $message = "Monedha nuk është e vlefshme.";
                $messageType = "error";

            } elseif (!in_array($theme, ["light", "dark"], true)) {

                $message = "Tema nuk është e vlefshme.";
                $messageType = "error";

            } elseif (!in_array($notifications, ["all", "important", "off"], true)) {

                $message = "Preferenca e njoftimeve nuk është e vlefshme.";
                $messageType = "error";

            } elseif (
                $lowStock === false ||
                $lowStock < 0 ||
                $lowStock > 10000
            ) {

                $message = "Pragu i stokut duhet të jetë nga 0 deri në 10000.";
                $messageType = "error";

            } else {

                $newSettings = [
                    "business_name" => $businessName,
                    "email" => $email,
                    "phone" => $phone,
                    "address" => $address,
                    "currency" => $currency,
                    "theme" => $theme,
                    "notifications" => $notifications,
                    "low_stock" => $lowStock,
                    "backup_enabled" => isset($_POST["backup"]) ? 1 : 0
                ];

                saveSettings($pdo, $userId, $newSettings);

                $settings = $newSettings;

                $message = "Cilësimet u ruajtën me sukses!";
                $messageType = "success";
            }
        }


        // =================================
        // IMPORTIMI JSON
        // VETEM ADMINISTRATORI
        // =================================

        elseif ($action === "import") {

            if ($role !== "admin") {

                http_response_code(403);

                $message = "Vetëm administratori mund të importojë backup.";
                $messageType = "error";

            } elseif (
                !isset($_FILES["file"]) ||
                $_FILES["file"]["error"] !== UPLOAD_ERR_OK
            ) {

                $message = "Zgjidh një skedar JSON të vlefshëm.";
                $messageType = "error";

            } elseif ($_FILES["file"]["size"] > 1024 * 1024) {

                $message = "Skedari nuk mund të jetë më i madh se 1 MB.";
                $messageType = "error";

            } else {

                $json = file_get_contents($_FILES["file"]["tmp_name"]);

                $data = json_decode($json, true);

                if (!is_array($data) || json_last_error() !== JSON_ERROR_NONE) {

                    $message = "Skedari nuk është JSON i vlefshëm.";
                    $messageType = "error";

                } else {

                    $imported = [
                        "business_name" => trim((string)($data["business_name"] ?? $settings["business_name"])),
                        "email" => trim((string)($data["email"] ?? $settings["email"])),
                        "phone" => trim((string)($data["phone"] ?? $settings["phone"])),
                        "address" => trim((string)($data["address"] ?? $settings["address"])),
                        "currency" => $data["currency"] ?? $settings["currency"],
                        "theme" => $data["theme"] ?? $settings["theme"],
                        "notifications" => $data["notifications"] ?? $settings["notifications"],
                        "low_stock" => filter_var(
                            $data["low_stock"] ?? $settings["low_stock"],
                            FILTER_VALIDATE_INT
                        ),
                        "backup_enabled" => !empty($data["backup_enabled"]) ? 1 : 0
                    ];

                    if (
                        $imported["business_name"] === "" ||
                        strlen($imported["business_name"]) > 100 ||

                        (
                            $imported["email"] !== "" &&
                            !filter_var($imported["email"], FILTER_VALIDATE_EMAIL)
                        ) ||

                        !in_array($imported["currency"], ["EUR", "USD", "CHF"], true) ||

                        !in_array($imported["theme"], ["light", "dark"], true) ||

                        !in_array($imported["notifications"], ["all", "important", "off"], true) ||

                        $imported["low_stock"] === false ||
                        $imported["low_stock"] < 0 ||
                        $imported["low_stock"] > 10000
                    ) {

                        $message = "Skedari përmban të dhëna të pavlefshme.";
                        $messageType = "error";

                    } else {

                        saveSettings($pdo, $userId, $imported);

                        $settings = $imported;

                        $message = "Cilësimet u importuan me sukses!";
                        $messageType = "success";
                    }
                }
            }
        }
    }
}


// =====================================
// RIMERR CILESIMET PAS POST
// =====================================

$stmt = $pdo->prepare("
    SELECT *
    FROM user_settings
    WHERE user_id = :user_id
    LIMIT 1
");

$stmt->execute([
    "user_id" => $userId
]);

$settings = $stmt->fetch(PDO::FETCH_ASSOC) ?: $defaults;

$s = $settings;

$roleLabel = ($role === "admin")
    ? "Administrator"
    : "Përdorues";

?>

<!DOCTYPE html>
<html lang="sq">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Cilësimet | Inventari.io</title>

<style>

:root {
    --navy: #050B1F;
    --navy-blue: #0A2A66;
    --blue: #2563EB;
    --bright-blue: #3B82F6;
    --white: #FFFFFF;
    --gray: #F3F4F6;
    --text: #10264D;
}

* {
    box-sizing: border-box;
}

body {
    margin: 0;
    font-family: Arial, sans-serif;
    background: var(--gray);
    color: var(--text);
    transition: 0.2s;
}

body.dark {
    background: var(--navy);
    color: var(--white);
}

.sidebar {
    width: 240px;
    height: 100vh;
    position: fixed;
    left: 0;
    top: 0;
    padding: 25px 15px;
    background: var(--navy);
    color: white;
}

.logo {
    font-size: 25px;
    font-weight: bold;
    margin: 5px 10px 35px;
}

.sidebar a {
    display: block;
    padding: 14px;
    margin-bottom: 8px;
    color: white;
    text-decoration: none;
    border-radius: 8px;
}

.sidebar a:hover,
.sidebar a.active {
    background: var(--blue);
}

main {
    margin-left: 240px;
    padding: 30px;
}

header {
    background: var(--navy);
    color: white;
    padding: 20px 25px;
    border-radius: 12px;
    margin-bottom: 25px;
}

header h1 {
    margin: 0 0 8px;
}

header p {
    margin: 0;
    color: #CBD8F2;
}

.message {
    padding: 14px;
    background: #D1FAE5;
    color: #065F46;
    border-radius: 8px;
    margin-bottom: 20px;
}

.message.error {
    background: #FEE2E2;
    color: #991B1B;
}

.card {
    background: white;
    padding: 25px;
    margin-bottom: 20px;
    border-radius: 12px;
    border: 1px solid #DFE8F7;
    box-shadow: 0 3px 12px #10264D0A;
}

.dark .card {
    background: var(--navy-blue);
    color: white;
    border-color: #24477D;
}

.card h2 {
    margin-top: 0;
    color: var(--blue);
    font-size: 20px;
}

.dark .card h2 {
    color: #93B7FF;
}

.grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 18px;
}

label {
    display: block;
    margin-bottom: 8px;
    font-weight: bold;
    font-size: 14px;
}

input, select, textarea {
    width: 100%;
    padding: 12px;
    border: 1px solid #CBD5E1;
    border-radius: 8px;
    font-size: 14px;
    background: white;
    color: #10264D;
}

.field {
    margin-bottom: 18px;
}

input[type="checkbox"] {
    width: auto;
    accent-color: var(--blue);
}

.check-label {
    display: flex;
    align-items: center;
    gap: 10px;
    margin: 16px 0;
}

button, .button {
    display: inline-block;
    background: var(--blue);
    color: white;
    padding: 12px 18px;
    border: none;
    border-radius: 8px;
    font-weight: bold;
    text-decoration: none;
    cursor: pointer;
}

button:hover, .button:hover {
    background: var(--bright-blue);
}

.secondary {
    background: white;
    color: var(--blue);
    border: 1px solid var(--blue);
}

.avatar {
    width: 60px;
    height: 60px;
    display: inline-grid;
    place-items: center;
    border-radius: 50%;
    background: var(--blue);
    color: white;
    font-size: 22px;
    font-weight: bold;
    margin-right: 12px;
}

.palette {
    display: flex;
    gap: 10px;
    align-items: center;
    flex-wrap: wrap;
}

.swatch {
    width: 30px;
    height: 30px;
    border-radius: 7px;
}

.actions {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
}

@media (max-width: 750px) {

    .sidebar {
        position: static;
        width: 100%;
        height: auto;
    }

    .sidebar a {
        display: inline-block;
        padding: 10px;
    }

    main {
        margin-left: 0;
        padding: 15px;
    }

    .grid {
        grid-template-columns: 1fr;
    }
}

</style>

</head>


<body class="<?= $s["theme"] === "dark" ? "dark" : "" ?>">


<!-- SIDEBAR -->

<aside class="sidebar">

    <div class="logo">⬡ Inventari.io</div>

    <a href="<?= h($dashboardLink) ?>">
        ⌂ Dashboard
    </a>

    <a href="perdoruesit.php">
        ▣ Përdoruesit
    </a>

    <a href="invertari.html">
        ◇ Produktet
    </a>

    <a href="porosite.php">
        🛒 Porositë
    </a>

    <a href="klientet.php">
        ♧ Klientët
    </a>

    <a href="raportet.php">
        ▤ Raportet
    </a>

    <a href="abonimet.php">
        ◇ Abonimet
    </a>

    <a href="cilsimet.php" class="active">
        ⚙ Cilësimet
    </a>

    <a href="logout.php">
        ⇥ Dil nga llogaria
    </a>

</aside>


<!-- MAIN -->

<main>


<header>

    <h1>⚙ Cilësimet</h1>

    <p>
        Menaxho dhe personalizo llogarinë tënde Inventari.
    </p>

</header>


<?php if ($message !== ""): ?>

    <div class="message <?= $messageType === "error" ? "error" : "" ?>">

        <?= h($message) ?>

    </div>

<?php endif; ?>


<!-- PROFILI -->

<section class="card">

    <h2>♙ Profili im</h2>

    <div>

        <span class="avatar">
            <?= h(strtoupper(substr($currentUser, 0, 1))) ?>
        </span>

        <strong>
            <?= h($currentUser) ?>
        </strong>

        <p>
            <?= h($roleLabel) ?>
        </p>

    </div>

    <p>
        Email: <?= h($_SESSION["email"] ?? $s["email"]) ?>
    </p>

    <p>
        Roli: <?= h($roleLabel) ?>
    </p>

</section>


<!-- FORMA E RUAJTJES -->

<form method="POST">

    <input
        type="hidden"
        name="csrf_token"
        value="<?= h($csrfToken) ?>"
    >

    <input
        type="hidden"
        name="action"
        value="save"
    >


    <!-- NJOFTIMET -->

    <section class="card">

        <h2>♧ Njoftimet</h2>

        <div class="field">

            <label>Preferencat e njoftimeve</label>

            <select name="notifications">

                <option value="all" <?= $s["notifications"] === "all" ? "selected" : "" ?>>
                    Të gjitha njoftimet
                </option>

                <option value="important" <?= $s["notifications"] === "important" ? "selected" : "" ?>>
                    Vetëm të rëndësishmet
                </option>

                <option value="off" <?= $s["notifications"] === "off" ? "selected" : "" ?>>
                    Të çaktivizuara
                </option>

            </select>

        </div>

        <label class="check-label">

            <input type="checkbox" checked disabled>

            Njoftimet për stok të ulët

        </label>

    </section>


    <!-- PAMJA -->

    <section class="card">

        <h2>◐ Pamja</h2>

        <div class="field">

            <label>Tema e webfaqes</label>

            <select name="theme">

                <option value="light" <?= $s["theme"] === "light" ? "selected" : "" ?>>
                    Light — e bardhë dhe blu
                </option>

                <option value="dark" <?= $s["theme"] === "dark" ? "selected" : "" ?>>
                    Dark — navy blue dhe blu
                </option>

            </select>

        </div>

        <div class="palette">

            <span class="swatch" style="background:#050B1F"></span>
            <span class="swatch" style="background:#0A2A66"></span>
            <span class="swatch" style="background:#2563EB"></span>
            <span class="swatch" style="background:#3B82F6"></span>
            <span class="swatch" style="background:#FFFFFF;border:1px solid #ddd"></span>

            <span>Paleta Navy Blue · Blue · White</span>

        </div>

    </section>


    <!-- TE DHENAT E BIZNESIT -->

    <section class="card">

        <h2>▤ Të dhënat e biznesit</h2>

        <div class="grid">


            <div class="field">

                <label>Emri i biznesit</label>

                <input
                    type="text"
                    name="business_name"
                    maxlength="100"
                    required
                    value="<?= h($s["business_name"]) ?>"
                >

            </div>


            <div class="field">

                <label>Email</label>

                <input
                    type="email"
                    name="email"
                    value="<?= h($s["email"]) ?>"
                >

            </div>


            <div class="field">

                <label>Numri i telefonit</label>

                <input
                    type="text"
                    name="phone"
                    maxlength="30"
                    value="<?= h($s["phone"]) ?>"
                >

            </div>


            <div class="field">

                <label>Monedha</label>

                <select name="currency">

                    <option value="EUR" <?= $s["currency"] === "EUR" ? "selected" : "" ?>>
                        Euro (€)
                    </option>

                    <option value="USD" <?= $s["currency"] === "USD" ? "selected" : "" ?>>
                        Dollar ($)
                    </option>

                    <option value="CHF" <?= $s["currency"] === "CHF" ? "selected" : "" ?>>
                        Frang zviceran (CHF)
                    </option>

                </select>

            </div>


            <div class="field" style="grid-column:1/-1">

                <label>Adresa e biznesit</label>

                <textarea name="address" rows="3"><?= h($s["address"]) ?></textarea>

            </div>

        </div>

    </section>


    <!-- STOKU DHE SIGURIA -->

    <section class="card">

        <h2>♢ Stoku dhe siguria</h2>

        <div class="field">

            <label>Pragu i stokut të ulët</label>

            <input
                type="number"
                name="low_stock"
                min="0"
                max="10000"
                value="<?= h($s["low_stock"]) ?>"
            >

            <small>
                Shfaq paralajmërim kur stoku arrin këtë numër ose më pak.
            </small>

        </div>


        <label class="check-label">

            <input
                type="checkbox"
                name="backup"
                <?= (int)$s["backup_enabled"] === 1 ? "checked" : "" ?>
            >

            Aktivizo backup-in e cilësimeve

        </label>

    </section>


    <!-- BUTONAT -->

    <div class="actions" style="margin-bottom:30px">

        <button type="submit">
            Ruaj cilësimet
        </button>

        <a class="button secondary" href="<?= h($dashboardLink) ?>">
            Kthehu te paneli
        </a>

    </div>

</form>


<!-- BACKUP DHE IMPORT VETEM ADMIN -->

<?php if ($role === "admin"): ?>

<section class="card">

    <h2>☁ Backup & Import</h2>

    <p>
        Shkarko një kopje rezervë të cilësimeve ose importo një skedar JSON.
    </p>


    <div class="actions">

        <?php if ((int)$s["backup_enabled"] === 1): ?>

            <a class="button" href="cilsimet.php?backup=1">
                Shkarko backup
            </a>

        <?php else: ?>

            <p>
                Backup është i çaktivizuar.
                Aktivizoje te Stoku dhe siguria.
            </p>

        <?php endif; ?>

    </div>


    <form
        method="POST"
        enctype="multipart/form-data"
        style="margin-top:20px"
    >

        <input
            type="hidden"
            name="csrf_token"
            value="<?= h($csrfToken) ?>"
        >

        <input
            type="hidden"
            name="action"
            value="import"
        >


        <div class="field">

            <label>Importo cilësimet (JSON)</label>

            <input
                type="file"
                name="file"
                accept=".json,application/json"
                required
            >

        </div>


        <button type="submit" class="secondary">
            Importo cilësimet
        </button>

    </form>

</section>

<?php endif; ?>


</main>

</body>
</html>
