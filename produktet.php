
<?php
session_start();

header("Content-Type: application/json; charset=UTF-8");

function response($success, $message = "", $extra = [], $code = 200) {
    http_response_code($code);

    echo json_encode(
        array_merge([
            "success" => $success,
            "message" => $message
        ], $extra),
        JSON_UNESCAPED_UNICODE
    );

    exit;
}

// Kontrollo kyçjen
if (!isset($_SESSION["user_id"])) {
    response(false, "Duhet të kyçeni fillimisht.", [], 401);
}

require_once "Database.php";

$user_id = (int) $_SESSION["user_id"];
$method = $_SERVER["REQUEST_METHOD"];

// Merr të dhënat JSON
$input = json_decode(file_get_contents("php://input"), true);

try {

    // 1. SHFAQ PRODUKTET
    if ($method === "GET") {

        $stmt = $pdo->prepare("
            SELECT id, name, category, quantity, price, photo
            FROM products
            WHERE user_id = :user_id
            ORDER BY id DESC
        ");

        $stmt->execute([
            ":user_id" => $user_id
        ]);

        $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

        response(true, "Produktet u morën me sukses.", [
            "products" => $products
        ]);
    }

    // Vetëm POST për veprimet e tjera
    if ($method !== "POST" || !is_array($input)) {
        response(false, "Kërkesë e pavlefshme.", [], 400);
    }

    $action = $input["action"] ?? "";

    // 2. SHTO PRODUKT
    if ($action === "add") {

        $name = trim($input["name"] ?? "");
        $category = trim($input["category"] ?? "");
        $price = $input["price"] ?? null;
        $quantity = $input["quantity"] ?? null;
        $photo = trim($input["photo"] ?? "");

        $categories = ["Veshje", "Këpucë", "Aksesorë"];

        if (
            $name === "" ||
            strlen($name) > 150 ||
            !in_array($category, $categories, true) ||
            !is_numeric($price) ||
            !is_numeric($quantity) ||
            (float)$price < 0 ||
            (int)$quantity < 0 ||
            (float)$quantity != (int)$quantity ||
            strlen($photo) > 500
        ) {
            response(false, "Të dhënat e produktit nuk janë të vlefshme.", [], 422);
        }

        if ($photo !== "" &&
            (!filter_var($photo, FILTER_VALIDATE_URL) ||
             !in_array(parse_url($photo, PHP_URL_SCHEME), ["http", "https"], true))) {
            response(false, "Adresa e fotos nuk është e vlefshme.", [], 422);
        }

        $stmt = $pdo->prepare("
            INSERT INTO products
            (user_id, name, category, quantity, price, photo)
            VALUES
            (:user_id, :name, :category, :quantity, :price, :photo)
        ");

        $stmt->execute([
            ":user_id" => $user_id,
            ":name" => $name,
            ":category" => $category,
            ":quantity" => (int)$quantity,
            ":price" => (float)$price,
            ":photo" => $photo ?: null
        ]);

        response(true, "Produkti u shtua me sukses.");
    }

    // 3. NDRYSHO PRODUKT
    if ($action === "update") {

        $id = (int)($input["id"] ?? 0);
        $name = trim($input["name"] ?? "");
        $category = trim($input["category"] ?? "");
        $price = $input["price"] ?? null;
        $quantity = $input["quantity"] ?? null;
        $photo = trim($input["photo"] ?? "");

        $categories = ["Veshje", "Këpucë", "Aksesorë"];

        if (
            $id <= 0 ||
            $name === "" ||
            strlen($name) > 150 ||
            !in_array($category, $categories, true) ||
            !is_numeric($price) ||
            !is_numeric($quantity) ||
            (float)$price < 0 ||
            (int)$quantity < 0 ||
            (float)$quantity != (int)$quantity ||
            strlen($photo) > 500
        ) {
            response(false, "Të dhënat e produktit nuk janë të vlefshme.", [], 422);
        }

        if ($photo !== "" &&
            (!filter_var($photo, FILTER_VALIDATE_URL) ||
             !in_array(parse_url($photo, PHP_URL_SCHEME), ["http", "https"], true))) {
            response(false, "Adresa e fotos nuk është e vlefshme.", [], 422);
        }

        $stmt = $pdo->prepare("
            UPDATE products
            SET name = :name,
                category = :category,
                quantity = :quantity,
                price = :price,
                photo = :photo
            WHERE id = :id AND user_id = :user_id
        ");

        $stmt->execute([
            ":name" => $name,
            ":category" => $category,
            ":quantity" => (int)$quantity,
            ":price" => (float)$price,
            ":photo" => $photo ?: null,
            ":id" => $id,
            ":user_id" => $user_id
        ]);

        if ($stmt->rowCount() === 0) {
            $check = $pdo->prepare("
                SELECT id FROM products
                WHERE id = :id AND user_id = :user_id
            ");

            $check->execute([
                ":id" => $id,
                ":user_id" => $user_id
            ]);

            if (!$check->fetch()) {
                response(false, "Produkti nuk u gjet.", [], 404);
            }
        }

        response(true, "Produkti u ndryshua me sukses.");
    }

    // 4. FSHI PRODUKT
    if ($action === "delete") {

        $id = (int)($input["id"] ?? 0);

        if ($id <= 0) {
            response(false, "ID e produktit nuk është e vlefshme.", [], 422);
        }

        $stmt = $pdo->prepare("
            DELETE FROM products
            WHERE id = :id AND user_id = :user_id
        ");

        $stmt->execute([
            ":id" => $id,
            ":user_id" => $user_id
        ]);

        if ($stmt->rowCount() === 0) {
            response(false, "Produkti nuk u gjet.", [], 404);
        }

        response(true, "Produkti u fshi me sukses.");
    }

    response(false, "Veprimi nuk njihet.", [], 400);

} catch (PDOException $e) {
    response(false, "Ndodhi një gabim gjatë komunikimit me databazën.", [], 500);
}
