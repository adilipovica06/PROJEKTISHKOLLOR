
<?php
session_start();
require_once "Database.php";

// Kontrollo nese perdoruesi eshte kycur
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

// Kontrollo nese eshte admin
if (($_SESSION["role"] ?? "") !== "admin") {
    header("Location: dashboard.php");
    exit;
}

// Emri i administratorit
$adminName = $_SESSION["fullname"] ?? $_SESSION["username"] ?? "Admin";

// Numri i perdoruesve
$stmt = $pdo->query("SELECT COUNT(*) FROM users");
$totalUsers = $stmt->fetchColumn();

// Numri i produkteve
$stmt = $pdo->query("SELECT COUNT(*) FROM products");
$totalProducts = $stmt->fetchColumn();

// Numri i porosive
$stmt = $pdo->query("SELECT COUNT(*) FROM porosite");
$totalOrders = $stmt->fetchColumn();

// Numri i klienteve
$stmt = $pdo->query("SELECT COUNT(*) FROM klientet");
$totalClients = $stmt->fetchColumn();

// Numri i administratoreve
$stmt = $pdo->query(
    "SELECT COUNT(*) FROM users WHERE role = 'admin'"
);
$totalAdmins = $stmt->fetchColumn();

// Perdoruesit e fundit
$stmt = $pdo->query(
    "SELECT id, fullname, username, email, role, created_at
     FROM users
     ORDER BY id DESC
     LIMIT 5"
);
$recentUsers = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="sq">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Admin Dashboard | Inventari.io</title>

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
            left: 0;
            top: 0;
            padding: 28px 18px;
            color: white;
        }

        .logo {
            font-size: 25px;
            font-weight: bold;
            color: white;
            text-decoration: none;
            display: block;
            margin-bottom: 40px;
        }

        .logo span {
            color: #168cff;
        }

        .admin-label {
            font-size: 11px;
            color: #8da6ca;
            letter-spacing: 1px;
            margin-bottom: 15px;
        }

        .sidebar a {
            display: block;
            color: #d5e1f3;
            text-decoration: none;
            padding: 13px 14px;
            border-radius: 9px;
            margin-bottom: 7px;
            font-size: 14px;
            transition: 0.2s;
        }

        .sidebar a:hover,
        .sidebar a.active {
            background: #168cff;
            color: white;
        }

        .sidebar .logout {
            position: absolute;
            bottom: 25px;
            width: calc(100% - 36px);
            background: #142c50;
        }

        .main {
            margin-left: 250px;
            padding: 30px;
        }

        .topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            margin-bottom: 30px;
        }

        .topbar h1 {
            font-size: 26px;
            margin-bottom: 7px;
        }

        .topbar p {
            color: #75849b;
            font-size: 14px;
        }

        .admin-profile {
            background: white;
            padding: 11px 17px;
            border-radius: 12px;
            border: 1px solid #e5edf7;
            font-size: 14px;
        }

        .admin-profile span {
            color: #168cff;
            font-weight: bold;
        }

        .welcome-card {
            background: linear-gradient(120deg, #071b3d, #0878ee);
            padding: 30px;
            color: white;
            border-radius: 16px;
            margin-bottom: 28px;
        }

        .welcome-card h2 {
            font-size: 24px;
            margin-bottom: 10px;
        }

        .welcome-card p {
            color: #dceaff;
            font-size: 14px;
            line-height: 1.6;
        }

        .stats {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 18px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            padding: 22px;
            border-radius: 14px;
            border: 1px solid #e5edf7;
            box-shadow: 0 3px 12px rgba(0,0,0,0.03);
        }

        .stat-card .icon {
            width: 42px;
            height: 42px;
            background: #eaf3ff;
            color: #168cff;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 11px;
            font-size: 20px;
            margin-bottom: 18px;
        }

        .stat-card p {
            color: #75849b;
            font-size: 13px;
            margin-bottom: 9px;
        }

        .stat-card h3 {
            font-size: 27px;
        }

        .section {
            background: white;
            padding: 24px;
            border-radius: 15px;
            border: 1px solid #e5edf7;
            margin-bottom: 25px;
            overflow-x: auto;
        }

        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            margin-bottom: 20px;
        }

        .section-header h2 {
            font-size: 19px;
        }

        .section-header a {
            color: #0878ee;
            text-decoration: none;
            font-size: 13px;
            font-weight: bold;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 550px;
        }

        th {
            text-align: left;
            color: #75849b;
            font-size: 12px;
            font-weight: 600;
            padding: 14px 10px;
            border-bottom: 1px solid #e8eef6;
        }

        td {
            padding: 15px 10px;
            border-bottom: 1px solid #edf1f7;
            font-size: 13px;
        }

        .role {
            display: inline-block;
            padding: 6px 11px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: bold;
        }

        .role.admin {
            background: #e8f2ff;
            color: #0878ee;
        }

        .role.user {
            background: #e9f8ef;
            color: #16834a;
        }

        .quick-links {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 15px;
        }

        .quick-links a {
            text-decoration: none;
            color: #102344;
            border: 1px solid #e5edf7;
            padding: 20px;
            border-radius: 12px;
            transition: 0.2s;
        }

        .quick-links a:hover {
            border-color: #168cff;
            transform: translateY(-2px);
        }

        .quick-links h3 {
            font-size: 15px;
            margin-bottom: 8px;
        }

        .quick-links p {
            font-size: 12px;
            color: #75849b;
            line-height: 1.5;
        }

        @media (max-width: 1050px) {
            .stats {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 700px) {
            .sidebar {
                position: relative;
                width: 100%;
                height: auto;
            }

            .sidebar .logout {
                position: static;
                width: 100%;
            }

            .main {
                margin-left: 0;
                padding: 18px;
            }

            .topbar {
                align-items: flex-start;
                flex-direction: column;
            }

            .stats {
                grid-template-columns: 1fr 1fr;
                gap: 10px;
            }

            .stat-card {
                padding: 15px;
            }

            .quick-links {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 380px) {
            .stats {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>

<body>

<!-- SIDEBAR -->
<aside class="sidebar">

    <a href="admin_dashboard.php" class="logo">
        Inventari<span>.io</span>
    </a>

    <p class="admin-label">ADMINISTRATOR</p>

    <a href="admin_dashboard.php" class="active">
        ◫ Dashboard
    </a>

    <a href="perdoruesit.php">
        ♙ Përdoruesit
    </a>

    <a href="inventari.html">
        ▤ Produktet
    </a>

    <a href="porosite.php">
        ▣ Porositë
    </a>

    <a href="klientet.php">
        ♧ Klientët
    </a>

    <a href="raportet.php">
        ▥ Raportet
    </a>

    <a href="abonimet.php" class="active">
        ◇ Abonimet
    </a>

    <a href="cilsimet.php">
        ⚙ Cilësimet
    </a>

    <a href="logout.php" class="logout">
        ↪ Dil nga llogaria
    </a>

</aside>


<!-- MAIN CONTENT -->
<main class="main">

    <header class="topbar">

        <div>
            <h1>Admin Dashboard</h1>
            <p>Menaxho dhe kontrollo sistemin Inventari.io.</p>
        </div>

        <div class="admin-profile">
            Admin: <span>
                <?= htmlspecialchars($adminName, ENT_QUOTES, "UTF-8") ?>
            </span>
        </div>

    </header>


    <!-- WELCOME -->
    <section class="welcome-card">

        <h2>
            Mirë se erdhe,
            <?= htmlspecialchars($adminName, ENT_QUOTES, "UTF-8") ?>!
        </h2>

        <p>
            Këtu mund të menaxhosh përdoruesit, produktet,
            porositë, klientët dhe aktivitetin e sistemit.
        </p>

    </section>


    <!-- STATISTIKAT -->
    <section class="stats">

        <div class="stat-card">
            <div class="icon">♙</div>
            <p>Gjithsej përdorues</p>
            <h3><?= (int)$totalUsers ?></h3>
        </div>

        <div class="stat-card">
            <div class="icon">▤</div>
            <p>Gjithsej produkte</p>
            <h3><?= (int)$totalProducts ?></h3>
        </div>

        <div class="stat-card">
            <div class="icon">▣</div>
            <p>Gjithsej porosi</p>
            <h3><?= (int)$totalOrders ?></h3>
        </div>

        <div class="stat-card">
            <div class="icon">♧</div>
            <p>Gjithsej klientë</p>
            <h3><?= (int)$totalClients ?></h3>
        </div>

    </section>


    <!-- PERDORUESIT E FUNDIT -->
    <section class="section">

        <div class="section-header">
            <h2>Përdoruesit e fundit</h2>
            <a href="perdoruesit.php">Shiko të gjithë →</a>
        </div>

        <table>

            <thead>
                <tr>
                    <th>ID</th>
                    <th>Emri</th>
                    <th>Username</th>
                    <th>Email</th>
                    <th>Roli</th>
                </tr>
            </thead>

            <tbody>

                <?php if (count($recentUsers) > 0): ?>

                    <?php foreach ($recentUsers as $user): ?>

                        <tr>

                            <td>
                                #<?= (int)$user["id"] ?>
                            </td>

                            <td>
                                <?= htmlspecialchars(
                                    $user["fullname"],
                                    ENT_QUOTES,
                                    "UTF-8"
                                ) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars(
                                    $user["username"],
                                    ENT_QUOTES,
                                    "UTF-8"
                                ) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars(
                                    $user["email"],
                                    ENT_QUOTES,
                                    "UTF-8"
                                ) ?>
                            </td>

                            <td>
                                <span class="role <?= $user["role"] === "admin" ? "admin" : "user" ?>">
                                    <?= $user["role"] === "admin" ? "Admin" : "User" ?>
                                </span>
                            </td>

                        </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="5">Nuk ka përdorues.</td>
                    </tr>

                <?php endif; ?>

            </tbody>

        </table>

    </section>


    <!-- MENAXHIMI I SISTEMIT -->
    <section class="section">

        <div class="section-header">
            <h2>Menaxhimi i sistemit</h2>
        </div>

        <div class="quick-links">

            <a href="perdoruesit.php">
                <h3>♙ Përdoruesit</h3>
                <p>Shiko dhe menaxho llogaritë dhe rolet.</p>
            </a>

            <a href="produktet.php">
                <h3>▤ Produktet</h3>
                <p>Kontrollo produktet e regjistruara.</p>
            </a>

            <a href="porosite.php">
                <h3>▣ Porositë</h3>
                <p>Shiko dhe menaxho porositë.</p>
            </a>

        </div>

    </section>

</main>

</body>
</html>
