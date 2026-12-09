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

$mesazhi = "";
$llojiMesazhit = "";

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$csrfToken = $_SESSION["csrf_token"];

/* =====================================
   KRIJIMI I BACKUP-IT
===================================== */

if ($_SERVER["REQUEST_METHOD"] === "POST" &&
    ($_POST["action"] ?? "") === "backup") {

    if (!hash_equals($csrfToken, $_POST["csrf_token"] ?? "")) {
        die("Kërkesë e pavlefshme.");
    }

    try {
        $databaseName = $pdo->query("SELECT DATABASE()")->fetchColumn();

        $tables = $pdo->query(
            "SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'"
        )->fetchAll(PDO::FETCH_NUM);

        $backup = [
            "application" => "Inventari.io",
            "database" => $databaseName,
            "created_at" => date("Y-m-d H:i:s"),
            "tables" => []
        ];

        foreach ($tables as $tableRow) {
            $tableName = $tableRow[0];

            if (!preg_match('/^[a-zA-Z0-9_]+$/', $tableName)) {
                continue;
            }

            $quotedTable = "`" . $tableName . "`";

            $createResult = $pdo->query(
                "SHOW CREATE TABLE $quotedTable"
            )->fetch(PDO::FETCH_ASSOC);

            $rows = $pdo->query(
                "SELECT * FROM $quotedTable"
            )->fetchAll(PDO::FETCH_ASSOC);

            $backup["tables"][] = [
                "name" => $tableName,
                "create_sql" => $createResult["Create Table"],
                "rows" => $rows
            ];
        }

        $json = json_encode(
            $backup,
            JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
        );

        $filename = "inventari_backup_" . date("Y-m-d_H-i-s") . ".json";

        header("Content-Type: application/json; charset=utf-8");
        header("Content-Disposition: attachment; filename=\"$filename\"");
        header("Content-Length: " . strlen($json));

        echo $json;
        exit();

    } catch (Throwable $e) {
        $mesazhi = "Gabim gjatë krijimit të backup-it: " . $e->getMessage();
        $llojiMesazhit = "error";
    }
}

/* =====================================
   IMPORTIMI I BACKUP-IT
===================================== */

if ($_SERVER["REQUEST_METHOD"] === "POST" &&
    ($_POST["action"] ?? "") === "restore") {

    if (!hash_equals($csrfToken, $_POST["csrf_token"] ?? "")) {
        die("Kërkesë e pavlefshme.");
    }

    if (
        !isset($_FILES["backup_file"]) ||
        $_FILES["backup_file"]["error"] !== UPLOAD_ERR_OK
    ) {
        $mesazhi = "Zgjidh një skedar backup për importim.";
        $llojiMesazhit = "error";

    } elseif ($_FILES["backup_file"]["size"] > 50 * 1024 * 1024) {
        $mesazhi = "Skedari është shumë i madh. Maksimumi është 50 MB.";
        $llojiMesazhit = "error";

    } else {
        try {
            $json = file_get_contents($_FILES["backup_file"]["tmp_name"]);

            $backup = json_decode(
                $json,
                true,
                512,
                JSON_THROW_ON_ERROR
            );

            $databaseName = $pdo->query("SELECT DATABASE()")->fetchColumn();

            if (
                !is_array($backup) ||
                ($backup["application"] ?? "") !== "Inventari.io" ||
                ($backup["database"] ?? "") !== $databaseName ||
                empty($backup["tables"]) ||
                !is_array($backup["tables"])
            ) {
                throw new Exception(
                    "Ky backup nuk është valid ose nuk i përket databazës aktuale."
                );
            }

            /*
             * Kontrollojmë të gjitha tabelat para se
             * të ndryshojmë databazën.
             */

            foreach ($backup["tables"] as $table) {
                $name = $table["name"] ?? "";
                $createSql = trim($table["create_sql"] ?? "");

                if (
                    !is_string($name) ||
                    !preg_match('/^[a-zA-Z0-9_]+$/', $name)
                ) {
                    throw new Exception("Emër i pavlefshëm i tabelës.");
                }

                if (
                    !is_string($createSql) ||
                    !preg_match(
                        '/^CREATE TABLE\s+`?' . preg_quote($name, '/') . '`?\s*\(/i',
                        $createSql
                    )
                ) {
                    throw new Exception(
                        "Struktura e tabelës $name nuk është valide."
                    );
                }

                if (
                    !isset($table["rows"]) ||
                    !is_array($table["rows"])
                ) {
                    throw new Exception(
                        "Të dhënat e tabelës $name nuk janë valide."
                    );
                }

                foreach ($table["rows"] as $row) {
                    if (!is_array($row)) {
                        throw new Exception(
                            "Të dhënat e tabelës $name janë të dëmtuara."
                        );
                    }

                    foreach (array_keys($row) as $column) {
                        if (
                            !is_string($column) ||
                            !preg_match('/^[a-zA-Z0-9_]+$/', $column)
                        ) {
                            throw new Exception(
                                "Emër i pavlefshëm i kolonës."
                            );
                        }
                    }
                }
            }

            /*
             * Fillon rikthimi i databazës.
             * Tabelat ekzistuese zëvendësohen.
             */

            $pdo->exec("SET FOREIGN_KEY_CHECKS = 0");

            try {
                $existingTables = $pdo->query(
                    "SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'"
                )->fetchAll(PDO::FETCH_NUM);

                foreach ($existingTables as $existingTable) {
                    $name = $existingTable[0];

                    if (preg_match('/^[a-zA-Z0-9_]+$/', $name)) {
                        $pdo->exec("DROP TABLE IF EXISTS `" . $name . "`");
                    }
                }

                /* Krijojmë strukturën e tabelave */

                foreach ($backup["tables"] as $table) {
                    $pdo->exec($table["create_sql"]);
                }

                /* Rikthejmë të dhënat */

                foreach ($backup["tables"] as $table) {
                    $tableName = $table["name"];

                    foreach ($table["rows"] as $row) {
                        if (empty($row)) {
                            continue;
                        }

                        $columns = array_keys($row);

                        $columnSql = implode(
                            ", ",
                            array_map(
                                fn($column) => "`$column`",
                                $columns
                            )
                        );

                        $placeholders = implode(
                            ", ",
                            array_fill(0, count($columns), "?")
                        );

                        $sql = "INSERT INTO `$tableName` ($columnSql)
                                VALUES ($placeholders)";

                        $stmt = $pdo->prepare($sql);
                        $stmt->execute(array_values($row));
                    }
                }

            } finally {
                $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");
            }

            $mesazhi = "Backup u importua me sukses! Databaza është rikthyer.";
            $llojiMesazhit = "success";

        } catch (Throwable $e) {
            $mesazhi = "Gabim gjatë importimit: " . $e->getMessage();
            $llojiMesazhit = "error";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="sq">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Backup & Import - Inventari.io</title>

    <link rel="stylesheet" href="Backup.css">
</head>

<body>

<div class="sidebar">

    <div class="logo">
        Inventari<span>.io</span>
    </div>

    <nav>
        <a href="dashboard.php">▦ Dashboard</a>
        <a href="produktet.php">▤ Produktet</a>
        <a href="porosite.php">🛒 Porositë</a>
        <a href="klientet.php">♙ Klientët</a>
        <a href="raportet.php">▥ Raportet</a>
        <a href="settings.php">⚙ Cilësimet</a>
        <a href="backup.php" class="active">☁ Backup & Import</a>
    </nav>

    <div class="sidebar-bottom">
        <a href="logout.php">↪ Dil nga llogaria</a>
    </div>

</div>


<div class="main">

    <header class="topbar">
        <div>
            <h2>Backup & Import</h2>
            <p>Menaxho kopjet rezervë të databazës.</p>
        </div>

        <div class="admin">
            <div class="admin-icon">A</div>

            <div>
                <strong>
                    <?= h($_SESSION["fullname"] ?? $_SESSION["username"] ?? "Admin") ?>
                </strong>
                <small>Administrator</small>
            </div>
        </div>
    </header>


    <section class="welcome">
        <div>
            <h1>Backup & Import</h1>
            <p>
                Ruaj dhe rikthe të dhënat e biznesit në mënyrë të sigurt.
            </p>
        </div>

        <div class="welcome-icon">☁</div>
    </section>


    <?php if ($mesazhi !== ""): ?>
        <div class="message <?= h($llojiMesazhit) ?>">
            <?= h($mesazhi) ?>
        </div>
    <?php endif; ?>


    <section class="backup-grid">

        <!-- BACKUP -->

        <div class="backup-card">

            <div class="card-icon backup-icon">↓</div>

            <h2>Krijo Backup</h2>

            <p>
                Shkarko një kopje rezervë të databazës
                me strukturën e tabelave dhe të dhënat.
            </p>

            <div class="info">
                <span>Formati</span>
                <strong>JSON</strong>
            </div>

            <div class="info">
                <span>Databaza</span>
                <strong>inventari_io</strong>
            </div>

            <form method="POST">

                <input type="hidden" name="action" value="backup">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= h($csrfToken) ?>"
                >

                <button type="submit" class="btn btn-blue">
                    ↓ Shkarko Backup
                </button>

            </form>

        </div>


        <!-- IMPORT -->

        <div class="backup-card">

            <div class="card-icon import-icon">↑</div>

            <h2>Importo Backup</h2>

            <p>
                Ngarko një backup të mëparshëm për të
                rikthyer databazën.
            </p>

            <form
                method="POST"
                enctype="multipart/form-data"
                onsubmit="return confirm('KUJDES! Importimi do të zëvendësojë tabelat dhe të dhënat aktuale. A dëshiron të vazhdosh?');"
            >

                <input type="hidden" name="action" value="restore">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= h($csrfToken) ?>"
                >

                <label for="backup_file" class="file-label">
                    <span>☁</span>
                    <strong>Zgjidh skedarin Backup</strong>
                    <small>Vetëm skedarët JSON deri në 50 MB</small>
                </label>

                <input
                    type="file"
                    name="backup_file"
                    id="backup_file"
                    accept=".json,application/json"
                    required
                >

                <p id="file-name" class="file-name">
                    Nuk është zgjedhur asnjë skedar.
                </p>

                <button type="submit" class="btn btn-green">
                    ↑ Rikthe Databazën
                </button>

            </form>

        </div>

    </section>


    <section class="warning-card">

        <div class="warning-icon">!</div>

        <div>
            <h3>Vërejtje e rëndësishme</h3>

            <p>
                Importimi i një backup-i i fshin tabelat ekzistuese
                dhe i zëvendëson me ato të backup-it.
                Para se të vazhdosh, krijo një backup të ri të gjendjes aktuale.
            </p>
        </div>

    </section>


    <footer class="footer">
        © <?= date("Y") ?> Inventari.io. Të gjitha të drejtat e rezervuara.
    </footer>

</div>


<script>
const backupInput = document.getElementById("backup_file");
const fileName = document.getElementById("file-name");

backupInput.addEventListener("change", function () {
    if (this.files.length > 0) {
        fileName.textContent = "Skedari: " + this.files[0].name;
    } else {
        fileName.textContent = "Nuk është zgjedhur asnjë skedar.";
    }
});
</script>

</body>
</html>