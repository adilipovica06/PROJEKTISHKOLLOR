
<?php
session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

require_once "Database.php";

// Planet e Inventari.io
$planet = [
    "Basic" => [
        "cmimi" => 9.99,
        "pershkrimi" => "Për biznese të vogla"
    ],
    "Pro" => [
        "cmimi" => 19.99,
        "pershkrimi" => "Për biznese në rritje"
    ],
    "Enterprise" => [
        "cmimi" => 49.99,
        "pershkrimi" => "Për biznese të mëdha"
    ]
];

// Plani fillestar
$plani = $_GET["plan"] ?? "Pro";

if (!isset($planet[$plani])) {
    $plani = "Pro";
}

$cmimi = $planet[$plani]["cmimi"];

// Të dhënat e përdoruesit
$emri = $_SESSION["fullname"] ?? $_SESSION["username"] ?? "";
$email = $_SESSION["email"] ?? "";

// CSRF Token
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$mesazhi = "";
$pagesaSukses = isset($_GET["success"]) && $_GET["success"] === "1";

// Konfirmimi i pagesës demonstrative
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $plani = $_POST["plan"] ?? "";

    if (!isset($planet[$plani])) {
        $mesazhi = "Plani i zgjedhur nuk është valid.";
        $plani = "Pro";
    }

    $token = $_POST["csrf_token"] ?? "";

    if (
        $mesazhi === "" &&
        (!is_string($token) ||
        !hash_equals($_SESSION["csrf_token"], $token))
    ) {
        $mesazhi = "Kërkesa nuk është valide.";
    }

    if ($mesazhi === "") {
        try {
            $cmimi = $planet[$plani]["cmimi"];
            $userId = (int) $_SESSION["user_id"];

            // Fillon transaksioni
            $pdo->beginTransaction();

            // Regjistrimi i abonimit
            $sql = "INSERT INTO subscriptions
                    (user_id, plan, price, payment_method, status, start_date, end_date)
                    VALUES
                    (:user_id, :plan, :price, 'card', 'Paid',
                     NOW(), DATE_ADD(NOW(), INTERVAL 30 DAY))";

            $stmt = $pdo->prepare($sql);

            $stmt->execute([
                ":user_id" => $userId,
                ":plan" => $plani,
                ":price" => $cmimi
            ]);

            // Ndryshimi i rolit në admin për projektin testues
            $updateRole = $pdo->prepare(
                "UPDATE users SET role = 'admin' WHERE id = :user_id"
            );

            $updateRole->execute([
                ":user_id" => $userId
            ]);

            // Kontrollon nëse përdoruesi ekziston
            if ($updateRole->rowCount() === 0) {
                $checkUser = $pdo->prepare(
                    "SELECT id FROM users WHERE id = :user_id LIMIT 1"
                );

                $checkUser->execute([
                    ":user_id" => $userId
                ]);

                if (!$checkUser->fetch(PDO::FETCH_ASSOC)) {
                    throw new RuntimeException("Përdoruesi nuk u gjet.");
                }
            }

            // Ruajtja e ndryshimeve
            $pdo->commit();

            // Përditësimi i sesionit
            $_SESSION["role"] = "admin";

            // Ridrejtimi pas suksesit
            header("Location: checkout.php?success=1&plan=" . urlencode($plani));
            exit();

        } catch (Throwable $e) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            error_log("Checkout error: " . $e->getMessage());

            $mesazhi = "Ndodhi një gabim gjatë regjistrimit të abonimit.";
        }
    }
}

$cmimi = $planet[$plani]["cmimi"];
?>

<!DOCTYPE html>
<html lang="sq">

<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Pagesa | Inventari.io</title>

<style>

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
    font-family: Arial, sans-serif;
}

body {
    background: #f3f7fd;
    color: #102344;
}

/* NAVBAR */

.navbar {
    min-height: 80px;
    background: #071b3d;
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 0 5%;
}

.logo {
    color: white;
    font-size: 27px;
    font-weight: bold;
    text-decoration: none;
}

.logo span {
    color: #168cff;
}

.back-link {
    color: white;
    text-decoration: none;
    font-size: 15px;
}

.back-link:hover {
    color: #168cff;
}

/* MAIN */

.container {
    max-width: 1200px;
    margin: 40px auto;
    padding: 20px;
}

.page-title {
    margin-bottom: 30px;
}

.page-title h1 {
    font-size: 34px;
    margin-bottom: 10px;
}

.page-title p {
    color: #718096;
    font-size: 15px;
}

/* LAYOUT */

.checkout-layout {
    display: grid;
    grid-template-columns: 1.5fr 0.8fr;
    gap: 25px;
    align-items: start;
}

/* BOXES */

.payment-box,
.summary-box {
    background: white;
    border: 1px solid #e5edf7;
    border-radius: 16px;
    padding: 30px;
    box-shadow: 0 8px 25px rgba(20,60,110,0.06);
}

.section-title {
    font-size: 20px;
    margin-bottom: 20px;
}

/* PLAN SELECTOR */

.plans {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 12px;
    margin-bottom: 30px;
}

.plan-option {
    border: 1.5px solid #dce4ef;
    border-radius: 12px;
    padding: 17px 12px;
    cursor: pointer;
    transition: 0.3s;
    background: white;
}

.plan-option:hover {
    border-color: #168cff;
}

.plan-option.selected {
    border: 2px solid #168cff;
    background: #f1f8ff;
}

.plan-option input {
    accent-color: #0878ee;
    margin-bottom: 12px;
}

.plan-option h3 {
    font-size: 17px;
    margin-bottom: 8px;
}

.plan-option p {
    font-size: 12px;
    color: #718096;
    min-height: 30px;
}

.plan-price {
    color: #0878ee;
    font-size: 20px;
    font-weight: bold;
    margin-top: 12px;
}

.plan-price span {
    font-size: 12px;
    color: #718096;
    font-weight: normal;
}

/* CUSTOMER */

.form-group {
    margin-bottom: 17px;
}

.form-group label {
    display: block;
    font-size: 14px;
    font-weight: bold;
    margin-bottom: 8px;
}

.form-group input {
    width: 100%;
    padding: 14px;
    border: 1px solid #dce4ef;
    border-radius: 9px;
    font-size: 14px;
    outline: none;
    background: #fbfdff;
    color: #526176;
}

.form-group input:focus {
    border-color: #168cff;
}

/* DEMO PAYMENT */

.bank-notice {
    background: #f1f7ff;
    border: 1px solid #dceaff;
    border-radius: 10px;
    padding: 17px;
    color: #526176;
    font-size: 13px;
    line-height: 1.7;
}

.bank-notice strong {
    display: block;
    color: #102344;
    margin-bottom: 5px;
}

/* SUMMARY */

.summary-box h2 {
    font-size: 21px;
    margin-bottom: 22px;
}

.summary-plan {
    background: linear-gradient(135deg, #071b3d, #0755a5);
    padding: 25px;
    border-radius: 13px;
    color: white;
    margin-bottom: 25px;
}

.summary-plan .label {
    font-size: 12px;
    color: #c7dcf7;
    letter-spacing: 1px;
}

.summary-plan h1 {
    font-size: 35px;
    margin: 13px 0 5px;
}

.summary-plan p {
    color: #dceaff;
    font-size: 13px;
}

.summary-line {
    display: flex;
    justify-content: space-between;
    margin: 17px 0;
    font-size: 14px;
}

.summary-line span {
    color: #718096;
}

.total {
    border-top: 1px solid #e5edf7;
    padding-top: 20px;
    margin-top: 22px;
    font-size: 17px;
    font-weight: bold;
}

.total strong {
    color: #0878ee;
    font-size: 23px;
}

/* BUTTON */

.pay-button {
    width: 100%;
    padding: 17px;
    border: none;
    border-radius: 10px;
    background: #0878ee;
    color: white;
    font-size: 16px;
    font-weight: bold;
    cursor: pointer;
    margin-top: 25px;
    transition: 0.3s;
}

.pay-button:hover {
    background: #075dbb;
}

.pay-button:disabled {
    background: #8caacb;
    cursor: not-allowed;
}

/* SECURITY */

.security {
    display: flex;
    align-items: center;
    gap: 9px;
    margin-top: 18px;
    color: #168a56;
    font-size: 12px;
    line-height: 1.5;
}

/* MESSAGE */

.message {
    background: #fff4e5;
    border: 1px solid #ffdfad;
    color: #9a5b00;
    padding: 15px;
    border-radius: 9px;
    margin-bottom: 20px;
    font-size: 14px;
}

.success-message {
    background: #e9f9ef;
    border: 1px solid #b8ebca;
    color: #16743a;
}

/* FOOTER */

footer {
    background: #071b3d;
    color: white;
    text-align: center;
    padding: 25px;
    margin-top: 40px;
    font-size: 13px;
}

/* RESPONSIVE */

@media(max-width: 850px) {
    .checkout-layout {
        grid-template-columns: 1fr;
    }
}

@media(max-width: 600px) {
    .navbar {
        padding: 20px;
    }

    .container {
        margin: 15px auto;
        padding: 15px;
    }

    .plans {
        grid-template-columns: 1fr;
    }

    .payment-box,
    .summary-box {
        padding: 20px;
    }

    .page-title h1 {
        font-size: 27px;
    }
}

</style>
</head>

<body>

<nav class="navbar">

    <a href="index.php" class="logo">
        📦 Inventari<span>.io</span>
    </a>

    <a href="cmimet.php" class="back-link">
        ← Kthehu te çmimet
    </a>

</nav>

<div class="container">

    <div class="page-title">
        <h1>Përfundo pagesën</h1>

        <p>
            Zgjidh planin tënd dhe konfirmo abonimin.
        </p>
    </div>

    <?php if ($mesazhi): ?>
        <div class="message">
            <?= htmlspecialchars($mesazhi) ?>
        </div>
    <?php endif; ?>

    <?php if ($pagesaSukses): ?>
        <div class="message success-message">
            <strong>✓ Pagesa u regjistrua me sukses!</strong>
            <p>
                Abonimi yt <?= htmlspecialchars($plani) ?>
                është aktiv për 30 ditë.
            </p>
        </div>
    <?php endif; ?>

    <form method="POST" action="checkout.php" id="paymentForm">

        <input
            type="hidden"
            name="csrf_token"
            value="<?= htmlspecialchars($_SESSION["csrf_token"]) ?>"
        >

        <div class="checkout-layout">

            <!-- PAYMENT FORM -->

            <div class="payment-box">

                <h2 class="section-title">
                    1. Zgjedh planin
                </h2>

                <div class="plans">

                    <?php foreach ($planet as $emriPlan => $detajet): ?>

                        <label class="plan-option <?= $plani === $emriPlan ? 'selected' : '' ?>">

                            <input
                                type="radio"
                                name="plan"
                                value="<?= htmlspecialchars($emriPlan) ?>"
                                data-price="<?= $detajet["cmimi"] ?>"
                                <?= $plani === $emriPlan ? "checked" : "" ?>
                            >

                            <h3><?= htmlspecialchars($emriPlan) ?></h3>

                            <p>
                                <?= htmlspecialchars($detajet["pershkrimi"]) ?>
                            </p>

                            <div class="plan-price">
                                €<?= number_format($detajet["cmimi"], 2) ?>
                                <span>/ muaj</span>
                            </div>

                        </label>

                    <?php endforeach; ?>

                </div>

                <h2 class="section-title">
                    2. Të dhënat e klientit
                </h2>

                <div class="form-group">

                    <label>Emri dhe mbiemri</label>

                    <input
                        type="text"
                        value="<?= htmlspecialchars($emri) ?>"
                        placeholder="Emri juaj"
                        readonly
                    >

                </div>

                <div class="form-group">

                    <label>Email</label>

                    <input
                        type="email"
                        value="<?= htmlspecialchars($email) ?>"
                        placeholder="Email juaj"
                        readonly
                    >

                </div>

                <h2 class="section-title" style="margin-top:30px;">
                    3. Konfirmimi i pagesës
                </h2>

                <div class="bank-notice">

                    <strong>🧪 Pagesë demonstrative</strong>

                    Ky është një projekt testues.
                    Nuk kërkohen të dhëna bankare dhe nuk kryhet
                    asnjë pagesë reale.

                    Duke klikuar butonin më poshtë, abonimi do të
                    regjistrohet në databazë si i paguar.

                </div>

                <button
                    type="submit"
                    class="pay-button"
                    <?= $pagesaSukses ? "disabled" : "" ?>
                >
                    <?= $pagesaSukses ? "Pagesa u konfirmua" : "Konfirmo pagesën test" ?>
                </button>

                <div class="security">
                    ✓ Pagesë vetëm për demonstrim. Nuk përdoret kartelë bankare.
                </div>

            </div>

            <!-- SUMMARY -->

            <div class="summary-box">

                <h2>Përmbledhja e pagesës</h2>

                <div class="summary-plan">

                    <span class="label">
                        ABONIM MUJOR
                    </span>

                    <h1 id="summaryPrice">
                        €<?= number_format($cmimi, 2) ?>
                    </h1>

                    <p id="summaryPlan">
                        Plani <?= htmlspecialchars($plani) ?>
                    </p>

                </div>

                <div class="summary-line">

                    <span>Plani i zgjedhur</span>

                    <strong id="linePlan">
                        <?= htmlspecialchars($plani) ?>
                    </strong>

                </div>

                <div class="summary-line">

                    <span>Kohëzgjatja</span>

                    <strong>30 ditë</strong>

                </div>

                <div class="summary-line">

                    <span>Mënyra e pagesës</span>

                    <strong>Demonstrim</strong>

                </div>

                <div class="summary-line total">

                    <span>Totali</span>

                    <strong id="totalPrice">
                        €<?= number_format($cmimi, 2) ?>
                    </strong>

                </div>

                <div class="security">
                    🛡 Abonimi regjistrohet pas konfirmimit.
                </div>

            </div>

        </div>

    </form>

</div>

<footer>
    © <?= date("Y") ?> Inventari.io.
    Të gjitha të drejtat e rezervuara.
</footer>

<script>

// Ndryshimi automatik i planit dhe çmimit

const radios = document.querySelectorAll('input[name="plan"]');

function updatePlan() {

    radios.forEach(radio => {

        const card = radio.closest(".plan-option");

        if (radio.checked) {

            card.classList.add("selected");

            const price = Number(radio.dataset.price);
            const plan = radio.value;
            const formatted = "€" + price.toFixed(2);

            document.getElementById("summaryPrice").textContent = formatted;
            document.getElementById("totalPrice").textContent = formatted;

            document.getElementById("summaryPlan").textContent =
                "Plani " + plan;

            document.getElementById("linePlan").textContent = plan;

        } else {

            card.classList.remove("selected");

        }

    });

}

radios.forEach(radio => {
    radio.addEventListener("change", updatePlan);
});

updatePlan();

</script>

</body>
</html>
