
<?php
session_start();
require_once "Database.php";

// Kontrolli i administratorit
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

if (($_SESSION["role"] ?? "") !== "admin") {
    header("Location: dashboard.php");
    exit;
}

$adminId = (int)$_SESSION["user_id"];
$error = "";
$success = "";

// Ndryshimi i rolit
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["change_role"])) {

    $userId = (int)($_POST["user_id"] ?? 0);
    $newRole = $_POST["role"] ?? "";

    if ($userId <= 0 || !in_array($newRole, ["admin", "user"], true)) {
        $error = "Të dhënat nuk janë të vlefshme.";

    } elseif ($userId === $adminId) {
        $error = "Nuk mund ta ndryshosh rolin e llogarisë tënde.";

    } else {
        $stmt = $pdo->prepare(
            "UPDATE users SET role = :role WHERE id = :id"
        );

        $stmt->execute([
            "role" => $newRole,
            "id" => $userId
        ]);

        $success = "Roli u ndryshua me sukses.";
    }
}

// Fshirja e përdoruesit
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["delete_user"])) {

    $userId = (int)($_POST["user_id"] ?? 0);

    if ($userId <= 0) {
        $error = "Përdoruesi nuk është i vlefshëm.";

    } elseif ($userId === $adminId) {
        $error = "Nuk mund ta fshish llogarinë tënde.";

    } else {
        $stmt = $pdo->prepare(
            "DELETE FROM users WHERE id = :id"
        );

        $stmt->execute(["id" => $userId]);

        $success = "Përdoruesi u fshi me sukses.";
    }
}

// Kërkimi
$search = trim($_GET["kerko"] ?? "");

if ($search !== "") {

    $stmt = $pdo->prepare(
        "SELECT id, fullname, username, email, role, created_at
         FROM users
         WHERE fullname LIKE :search
            OR username LIKE :search
            OR email LIKE :search
         ORDER BY id DESC"
    );

    $stmt->execute([
        "search" => "%".$search."%"
    ]);

} else {

    $stmt = $pdo->query(
        "SELECT id, fullname, username, email, role, created_at
         FROM users
         ORDER BY id DESC"
    );
}

$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Statistikat
$totalUsers = count($users);

$stmt = $pdo->query(
    "SELECT COUNT(*) FROM users WHERE role = 'admin'"
);
$totalAdmins = $stmt->fetchColumn();

$stmt = $pdo->query(
    "SELECT COUNT(*) FROM users WHERE role = 'user'"
);
$totalNormalUsers = $stmt->fetchColumn();

?>

<!DOCTYPE html>
<html lang="sq">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Përdoruesit | Inventari.io</title>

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
            margin-bottom: 28px;
            gap: 15px;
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

        .stats {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 18px;
            margin-bottom: 25px;
        }

        .stat-card {
            background: white;
            padding: 22px;
            border: 1px solid #e5edf7;
            border-radius: 14px;
        }

        .stat-card p {
            color: #75849b;
            font-size: 13px;
            margin-bottom: 10px;
        }

        .stat-card h2 {
            font-size: 27px;
        }

        .section {
            background: white;
            padding: 25px;
            border-radius: 15px;
            border: 1px solid #e5edf7;
        }

        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            gap: 15px;
        }

        .section-header h2 {
            font-size: 19px;
        }

        .search-form {
            display: flex;
            gap: 8px;
        }

        .search-form input {
            padding: 11px 13px;
            border: 1px solid #dce5f0;
            border-radius: 8px;
            outline: none;
            min-width: 220px;
        }

        .search-form button {
            background: #168cff;
            color: white;
            border: none;
            padding: 11px 16px;
            border-radius: 8px;
            cursor: pointer;
        }

        .table-wrap {
            overflow-x: auto;
        }

        table {
            width: 100%;
            min-width: 850px;
            border-collapse: collapse;
        }

        th {
            text-align: left;
            color: #75849b;
            font-size: 12px;
            padding: 14px 10px;
            border-bottom: 1px solid #e8eef6;
        }

        td {
            padding: 14px 10px;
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

        .actions {
            display: flex;
            gap: 7px;
            align-items: center;
        }

        .actions form {
            display: flex;
            gap: 5px;
        }

        .actions select {
            padding: 7px;
            border: 1px solid #dce5f0;
            border-radius: 6px;
        }

        .btn {
            border: none;
            padding: 8px 11px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 12px;
        }

        .btn-change {
            background: #e8f2ff;
            color: #0878ee;
        }

        .btn-delete {
            background: #fff0f0;
            color: #dc3545;
        }

        .message {
            padding: 13px;
            border-radius: 9px;
            margin-bottom: 18px;
            font-size: 14px;
        }

        .success {
            background: #e9f8ef;
            color: #16834a;
        }

        .error {
            background: #fff0f0;
            color: #dc3545;
        }

        .empty {
            text-align: center;
            padding: 25px;
            color: #75849b;
        }

        @media(max-width: 1000px) {
            .section-header {
                align-items: flex-start;
                flex-direction: column;
            }
        }

        @media(max-width: 700px) {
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
                grid-template-columns: 1fr;
            }

            .search-form {
                width: 100%;
            }

            .search-form input {
                min-width: 0;
                width: 100%;
            }
        }
    </style>
</head>

<body>

<aside class="sidebar">

    <a href="admin_dashboard.php" class="logo">
        Inventari<span>.io</span>
    </a>

    <p class="admin-label">ADMINISTRATOR</p>

    <a href="admin_dashboard.php">◫ Dashboard</a>
    <a href="perdoruesit.php" class="active">♙ Përdoruesit</a>
    <a href="inventari.html">▤ Produktet</a>
    <a href="porosite.php">▣ Porositë</a>
    <a href="klientet.php">♧ Klientët</a>
    <a href="raportet.php">▥ Raportet</a>
    <a href="abonimet.php">◇ Abonimet</a>
    <a href="settings.php">⚙ Cilësimet</a>

    <a href="logout.php" class="logout">↪ Dil nga llogaria</a>

</aside>


<main class="main">

    <header class="topbar">

        <div>
            <h1>Përdoruesit</h1>
            <p>Menaxho llogaritë dhe rolet e përdoruesve.</p>
        </div>

        <div class="admin-profile">
            Admin:
            <span>
                <?= htmlspecialchars(
                    $_SESSION["fullname"] ?? $_SESSION["username"],
                    ENT_QUOTES,
                    "UTF-8"
                ) ?>
            </span>
        </div>

    </header>


    <?php if ($success !== ""): ?>
        <div class="message success">
            <?= htmlspecialchars($success, ENT_QUOTES, "UTF-8") ?>
        </div>
    <?php endif; ?>

    <?php if ($error !== ""): ?>
        <div class="message error">
            <?= htmlspecialchars($error, ENT_QUOTES, "UTF-8") ?>
        </div>
    <?php endif; ?>


    <!-- STATISTIKAT -->

    <section class="stats">

        <div class="stat-card">
            <p>Rezultatet e shfaqura</p>
            <h2><?= (int)$totalUsers ?></h2>
        </div>

        <div class="stat-card">
            <p>Administratorë</p>
            <h2><?= (int)$totalAdmins ?></h2>
        </div>

        <div class="stat-card">
            <p>Përdorues normalë</p>
            <h2><?= (int)$totalNormalUsers ?></h2>
        </div>

    </section>


    <!-- TABELA E PERDORUESVE -->

    <section class="section">

        <div class="section-header">

            <h2>Lista e përdoruesve</h2>

            <form method="GET" class="search-form">

                <input
                    type="text"
                    name="kerko"
                    placeholder="Kërko përdorues..."
                    value="<?= htmlspecialchars(
                        $search,
                        ENT_QUOTES,
                        "UTF-8"
                    ) ?>"
                >

                <button type="submit">Kërko</button>

            </form>

        </div>


        <div class="table-wrap">

            <table>

                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Emri</th>
                        <th>Username</th>
                        <th>Email</th>
                        <th>Roli</th>
                        <th>Regjistruar</th>
                        <th>Veprimet</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if (count($users) > 0): ?>

                        <?php foreach ($users as $user): ?>

                            <tr>

                                <td>#<?= (int)$user["id"] ?></td>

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

                                <td>
                                    <?= date(
                                        "d.m.Y",
                                        strtotime($user["created_at"])
                                    ) ?>
                                </td>

                                <td>

                                    <?php if ((int)$user["id"] !== $adminId): ?>

                                        <div class="actions">

                                            <form method="POST">

                                                <input
                                                    type="hidden"
                                                    name="user_id"
                                                    value="<?= (int)$user["id"] ?>"
                                                >

                                                <select name="role">
                                                    <option value="user"
                                                        <?= $user["role"] === "user" ? "selected" : "" ?>>
                                                        User
                                                    </option>

                                                    <option value="admin"
                                                        <?= $user["role"] === "admin" ? "selected" : "" ?>>
                                                        Admin
                                                    </option>
                                                </select>

                                                <button
                                                    type="submit"
                                                    name="change_role"
                                                    class="btn btn-change">
                                                    Ruaj
                                                </button>

                                            </form>

                                            <form
                                                method="POST"
                                                onsubmit="return confirm('A je i sigurt që dëshiron ta fshish këtë përdorues?');">

                                                <input
                                                    type="hidden"
                                                    name="user_id"
                                                    value="<?= (int)$user["id"] ?>"
                                                >

                                                <button
                                                    type="submit"
                                                    name="delete_user"
                                                    class="btn btn-delete">
                                                    Fshi
                                                </button>

                                            </form>

                                        </div>

                                    <?php else: ?>

                                        <span> Llogaria jote </span>

                                    <?php endif; ?>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="7" class="empty">
                                Nuk u gjet asnjë përdorues.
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
