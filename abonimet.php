
<?php
session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

if (($_SESSION["role"] ?? "") !== "admin") {
    header("Location: dashboard.php");
    exit();
}

require_once "Database.php";

function h($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

// Anulimi i abonimit
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["anulo"])) {

    if (
        !isset($_POST["csrf_token"]) ||
        !hash_equals($_SESSION["csrf_token"], $_POST["csrf_token"])
    ) {
        die("Kërkesë e pavlefshme.");
    }

    $id = filter_input(INPUT_POST, "id", FILTER_VALIDATE_INT);

    if ($id) {
        $stmt = $pdo->prepare("
            UPDATE subscriptions
            SET status = 'Cancelled'
            WHERE id = :id AND status = 'Paid'
        ");

        $stmt->execute(["id" => $id]);
    }

    header("Location: abonimet.php?mesazhi=anuluar");
    exit();
}

// Kërkimi dhe filtrimi
$kerko = trim($_GET["kerko"] ?? "");
$plani = $_GET["plani"] ?? "";
$statusi = $_GET["statusi"] ?? "";

$where = [];
$params = [];

if ($kerko !== "") {
    $where[] = "(u.fullname LIKE :kerko OR u.email LIKE :kerko)";
    $params["kerko"] = "%$kerko%";
}

if (in_array($plani, ["Basic", "Pro", "Enterprise"], true)) {
    $where[] = "s.plan = :plani";
    $params["plani"] = $plani;
}

if ($statusi === "active") {
    $where[] = "s.status = 'Paid' AND s.end_date >= NOW()";
} elseif ($statusi === "expired") {
    $where[] = "s.status = 'Paid' AND s.end_date < NOW()";
} elseif ($statusi === "pending") {
    $where[] = "s.status = 'Pending'";
} elseif ($statusi === "cancelled") {
    $where[] = "s.status = 'Cancelled'";
}

$sql = "
    SELECT s.*, u.fullname, u.email,
        CASE
            WHEN s.status = 'Cancelled' THEN 'Anuluar'
            WHEN s.status = 'Pending' THEN 'Në pritje'
            WHEN s.status = 'Paid' AND s.end_date < NOW() THEN 'Skaduar'
            WHEN s.status = 'Paid' THEN 'Aktiv'
            ELSE s.status
        END AS statusi_shfaqur
    FROM subscriptions s
    INNER JOIN users u ON u.id = s.user_id
";

if ($where) {
    $sql .= " WHERE " . implode(" AND ", $where);
}

$sql .= " ORDER BY s.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$abonimet = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Statistikat
$statsStmt = $pdo->query("
    SELECT
        COUNT(*) AS gjithsej,
        SUM(status = 'Paid' AND end_date >= NOW()) AS aktive,
        SUM(status = 'Pending') AS pritje,
        SUM(status = 'Paid' AND end_date < NOW()) AS skaduara
    FROM subscriptions
");

$stats = $statsStmt->fetch(PDO::FETCH_ASSOC);

$mesazhi = $_GET["mesazhi"] ?? "";
?>

<!DOCTYPE html>
<html lang="sq">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Abonimet | Inventari.io</title>

<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: Arial, sans-serif;
    background: #f3f7fd;
    color: #102344;
}

.sidebar {
    width: 250px;
    height: 100vh;
    background: #071b3d;
    position: fixed;
    top: 0;
    left: 0;
    padding: 28px 18px;
    color: white;
}

.sidebar h2 {
    font-size: 23px;
    margin-bottom: 45px;
}

.sidebar h2 span {
    color: #168cff;
}

.menu-title {
    color: #91a4c1;
    font-size: 11px;
    margin: 20px 10px 12px;
}

.sidebar a {
    display: block;
    color: #c6d3e6;
    text-decoration: none;
    padding: 14px 13px;
    border-radius: 8px;
    margin-bottom: 6px;
    font-size: 14px;
}

.sidebar a:hover,
.sidebar a.active {
    background: #168cff;
    color: white;
}

.sidebar-bottom {
    position: absolute;
    bottom: 25px;
    left: 18px;
    right: 18px;
}

.main {
    margin-left: 250px;
    padding: 35px;
}

.topbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 30px;
    gap: 15px;
}

.topbar h1 {
    font-size: 27px;
    margin-bottom: 8px;
}

.topbar p,
.section-heading p {
    color: #78869c;
    font-size: 14px;
}

.admin {
    display: flex;
    align-items: center;
    gap: 10px;
    font-weight: bold;
}

.avatar {
    width: 38px;
    height: 38px;
    border-radius: 50%;
    background: #168cff;
    color: white;
    display: grid;
    place-items: center;
}

.stats {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 18px;
    margin-bottom: 25px;
}

.stat-card,
.content-card {
    background: white;
    border: 1px solid #e7edf5;
    border-radius: 12px;
    padding: 22px;
}

.stat-card p {
    color: #78869c;
    font-size: 14px;
    margin-bottom: 12px;
}

.stat-card h2 {
    font-size: 28px;
}

.green { color: #159b62; }
.orange { color: #e99b24; }
.red { color: #e34b4b; }

.section-heading {
    margin-bottom: 22px;
}

.section-heading h2 {
    font-size: 20px;
    margin-bottom: 7px;
}

.filters {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    margin-bottom: 22px;
}

.filters input,
.filters select {
    height: 42px;
    border: 1px solid #dce4ef;
    border-radius: 7px;
    padding: 0 12px;
    background: white;
    color: #102344;
    outline: none;
}

.filters input {
    flex: 1;
    min-width: 190px;
}

.filters button,
.reset {
    height: 42px;
    padding: 0 18px;
    border: none;
    border-radius: 7px;
    background: #168cff;
    color: white;
    cursor: pointer;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 14px;
}

.reset {
    background: #e9eff7;
    color: #102344;
}

.table-container {
    width: 100%;
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 950px;
}

th {
    background: #f6f8fc;
    color: #718098;
    font-size: 12px;
    text-align: left;
    padding: 15px 12px;
}

td {
    padding: 16px 12px;
    border-bottom: 1px solid #edf1f6;
    font-size: 13px;
}

td small {
    display: block;
    color: #8995a8;
    margin-top: 5px;
}

.plan,
.status {
    display: inline-block;
    padding: 6px 10px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: bold;
}

.plan.basic {
    background: #e8f2ff;
    color: #1673d1;
}

.plan.pro {
    background: #eeeaff;
    color: #7452c8;
}

.plan.enterprise {
    background: #fff1dc;
    color: #c27b16;
}

.status.active {
    background: #e2f8ed;
    color: #168b56;
}

.status.pending {
    background: #fff2d9;
    color: #bd8017;
}

.status.expired,
.status.cancelled {
    background: #ffe7e7;
    color: #d34444;
}

.cancel-btn {
    background: #fff0f0;
    color: #d34444;
    border: none;
    padding: 8px 12px;
    border-radius: 6px;
    cursor: pointer;
}

.no-action {
    color: #a0aaba;
}

.empty {
    text-align: center;
    padding: 35px;
    color: #78869c;
}

.alert {
    padding: 13px 16px;
    border-radius: 8px;
    margin-bottom: 20px;
}

.success {
    background: #e2f8ed;
    color: #168b56;
}

@media (max-width: 1000px) {
    .stats {
        grid-template-columns: repeat(2, 1fr);
    }
}

@media (max-width: 700px) {
    .sidebar {
        width: 100%;
        height: auto;
        position: relative;
    }

    .sidebar h2 {
        margin-bottom: 20px;
    }

    .sidebar-bottom {
        position: static;
        margin-top: 15px;
    }

    .main {
        margin-left: 0;
        padding: 20px;
    }

    .topbar {
        align-items: flex-start;
        flex-direction: column;
    }

    .stats {
        grid-template-columns: 1fr 1fr;
    }

    .filters {
        flex-direction: column;
    }

    .filters input,
    .filters select,
    .filters button,
    .filters .reset {
        width: 100%;
    }
}
</style>
</head>

<body>

<div class="sidebar">
    <h2>Inventari<span>.io</span></h2>

    <p class="menu-title">ADMINISTRIMI</p>

    <a href="admin_dashboard.php">▦ Dashboard</a>
    <a href="perdoruesit.php">♙ Përdoruesit</a>
    <a href="inventari.html">◇ Produktet</a>
    <a href="porosite.php">▤ Porositë</a>
    <a href="klientet.php">♧ Klientët</a>
    <a href="raportet.php">▥ Raportet</a>
    <a href="abonimet.php" class="active">◇ Abonimet</a>
    <a href="cilsimet.php">⚙ Cilësimet</a>

    <div class="sidebar-bottom">
        <a href="logout.php">⇥ Dil nga llogaria</a>
    </div>
</div>

<main class="main">

    <header class="topbar">
        <div>
            <h1>Abonimet</h1>
            <p>Menaxho abonimet e përdoruesve të Inventari.io.</p>
        </div>

        <div class="admin">
            <div class="avatar">A</div>
            <span><?= h($_SESSION["username"] ?? "Admin") ?></span>
        </div>
    </header>

    <?php if ($mesazhi === "anuluar"): ?>
        <div class="alert success">
            Abonimi u anulua me sukses.
        </div>
    <?php endif; ?>

    <section class="stats">

        <div class="stat-card">
            <p>Gjithsej abonime</p>
            <h2><?= (int)($stats["gjithsej"] ?? 0) ?></h2>
        </div>

        <div class="stat-card">
            <p>Abonime aktive</p>
            <h2 class="green"><?= (int)($stats["aktive"] ?? 0) ?></h2>
        </div>

        <div class="stat-card">
            <p>Në pritje</p>
            <h2 class="orange"><?= (int)($stats["pritje"] ?? 0) ?></h2>
        </div>

        <div class="stat-card">
            <p>Të skaduara</p>
            <h2 class="red"><?= (int)($stats["skaduara"] ?? 0) ?></h2>
        </div>

    </section>

    <section class="content-card">

        <div class="section-heading">
            <h2>Lista e abonimeve</h2>
            <p>Informacionet për planet e përdoruesve.</p>
        </div>

        <form method="GET" class="filters">

            <input
                type="text"
                name="kerko"
                placeholder="Kërko emrin ose emailin..."
                value="<?= h($kerko) ?>"
            >

            <select name="plani">
                <option value="">Të gjitha planet</option>
                <option value="Basic" <?= $plani === "Basic" ? "selected" : "" ?>>Basic</option>
                <option value="Pro" <?= $plani === "Pro" ? "selected" : "" ?>>Pro</option>
                <option value="Enterprise" <?= $plani === "Enterprise" ? "selected" : "" ?>>Enterprise</option>
            </select>

            <select name="statusi">
                <option value="">Të gjitha statuset</option>
                <option value="active" <?= $statusi === "active" ? "selected" : "" ?>>Aktiv</option>
                <option value="pending" <?= $statusi === "pending" ? "selected" : "" ?>>Në pritje</option>
                <option value="expired" <?= $statusi === "expired" ? "selected" : "" ?>>Skaduar</option>
                <option value="cancelled" <?= $statusi === "cancelled" ? "selected" : "" ?>>Anuluar</option>
            </select>

            <button type="submit">Kërko</button>
            <a href="abonimet.php" class="reset">Pastro</a>

        </form>

        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>Përdoruesi</th>
                        <th>Plani</th>
                        <th>Çmimi</th>
                        <th>Pagesa</th>
                        <th>Data e fillimit</th>
                        <th>Data e përfundimit</th>
                        <th>Statusi</th>
                        <th>Veprime</th>
                    </tr>
                </thead>

                <tbody>

                <?php if ($abonimet): ?>

                    <?php foreach ($abonimet as $a): ?>

                        <tr>
                            <td>
                                <strong><?= h($a["fullname"]) ?></strong>
                                <small><?= h($a["email"]) ?></small>
                            </td>

                            <td>
                                <span class="plan <?= strtolower(h($a["plan"])) ?>">
                                    <?= h($a["plan"]) ?>
                                </span>
                            </td>

                            <td>
                                <strong><?= number_format((float)$a["price"], 2) ?> €</strong>
                            </td>

                            <td><?= h($a["payment_method"]) ?></td>

                            <td>
                                <?= $a["start_date"]
                                    ? date("d.m.Y", strtotime($a["start_date"]))
                                    : "-" ?>
                            </td>

                            <td>
                                <?= $a["end_date"]
                                    ? date("d.m.Y", strtotime($a["end_date"]))
                                    : "-" ?>
                            </td>

                            <td>
                                <?php
                                $statusClass = [
                                    "Aktiv" => "active",
                                    "Në pritje" => "pending",
                                    "Skaduar" => "expired",
                                    "Anuluar" => "cancelled"
                                ];

                                $class = $statusClass[$a["statusi_shfaqur"]] ?? "pending";
                                ?>

                                <span class="status <?= $class ?>">
                                    <?= h($a["statusi_shfaqur"]) ?>
                                </span>
                            </td>

                            <td>
                                <?php if (
                                    $a["status"] === "Paid" &&
                                    $a["end_date"] &&
                                    strtotime($a["end_date"]) >= time()
                                ): ?>

                                    <form method="POST" onsubmit="return confirm('A dëshiron ta anulosh këtë abonim?');">
                                        <input type="hidden" name="csrf_token" value="<?= h($_SESSION["csrf_token"]) ?>">
                                        <input type="hidden" name="id" value="<?= (int)$a["id"] ?>">
                                        <button type="submit" name="anulo" class="cancel-btn">
                                            Anulo
                                        </button>
                                    </form>

                                <?php else: ?>
                                    <span class="no-action">—</span>
                                <?php endif; ?>
                            </td>
                        </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="8" class="empty">
                            Nuk u gjet asnjë abonim.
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
