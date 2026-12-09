
<?php
session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

// Planet dhe çmimet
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

// Plani i zgjedhur
$plani = $_POST["plan"] ?? $_GET["plan"] ?? "Pro";

if (!isset($planet[$plani])) {
    $plani = "Pro";
}

$emri = $_SESSION["fullname"] ?? $_SESSION["username"] ?? "";
$email = $_SESSION["email"] ?? "";

$cmimi = $planet[$plani]["cmimi"];

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$mesazhi = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $token = $_POST["csrf_token"] ?? "";

    if (
        !is_string($token) ||
        !hash_equals($_SESSION["csrf_token"], $token)
    ) {
        $mesazhi = "Kërkesa nuk është valide.";
    } else {
        // Këtu lidhet porta reale e pagesave të bankës.
        $mesazhi = "Porta e pagesave nuk është integruar ende. Kjo faqe aktualisht është demonstrim.";
    }
}
?>

<!DOCTYPE html>
<html lang="sq">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Pagesa - Inventari.io</title>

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

.container {
    max-width: 1150px;
    margin: 40px auto;
    padding: 20px;
}

.header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 35px;
}

.logo {
    font-size: 25px;
    font-weight: bold;
    color: #071b3d;
}

.logo span {
    color: #168cff;
}

.security {
    color: #168a56;
    font-size: 14px;
}

.title {
    margin-bottom: 25px;
}

.title h1 {
    font-size: 30px;
    margin-bottom: 8px;
}

.title p {
    color: #718096;
}

.payment-layout {
    display: grid;
    grid-template-columns: 1.5fr 0.8fr;
    gap: 25px;
    align-items: start;
}

.payment-box,
.summary {
    background: white;
    border: 1px solid #e5edf7;
    border-radius: 16px;
    padding: 28px;
    box-shadow: 0 5px 20px rgba(15, 45, 85, 0.05);
}

.section-title {
    font-size: 19px;
    margin-bottom: 20px;
}

.plans {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 12px;
    margin-bottom: 28px;
}

.plan {
    border: 1.5px solid #e0e8f2;
    border-radius: 12px;
    padding: 16px 10px;
    cursor: pointer;
    transition: 0.2s;
    background: white;
}

.plan:hover {
    border-color: #168cff;
}

.plan input {
    accent-color: #0878ee;
    margin-bottom: 12px;
}

.plan h3 {
    font-size: 16px;
    margin-bottom: 7px;
}

.plan p {
    font-size: 12px;
    color: #718096;
    min-height: 30px;
}

.plan strong {
    display: block;
    color: #0878ee;
    font-size: 19px;
    margin-top: 12px;
}

.plan small {
    color: #718096;
    font-size: 11px;
}

.plan.selected {
    border: 2px solid #168cff;
    background: #f1f8ff;
}

label {
    display: block;
    font-size: 13px;
    font-weight: 600;
    margin: 16px 0 8px;
}

input[type="text"],
input[type="email"] {
    width: 100%;
    padding: 14px;
    border: 1px solid #dce4ef;
    border-radius: 9px;
    outline: none;
    font-size: 14px;
}

input:focus {
    border-color: #168cff;
}

.card-types {
    display: flex;
    gap: 10px;
    margin-bottom: 18px;
}

.card-type {
    border: 1px solid #e0e8f2;
    padding: 8px 15px;
    border-radius: 7px;
    font-weight: bold;
    color: #263c5c;
    font-size: 13px;
}

.card-info {
    background: #f5f8fc;
    border-radius: 10px;
    padding: 15px;
    color: #64748b;
    font-size: 12px;
    line-height: 1.6;
    margin-top: 20px;
}

.row-fields {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 15px;
}

.pay-button {
    width: 100%;
    padding: 16px;
    border: none;
    border-radius: 9px;
    background: #0878ee;
    color: white;
    font-size: 15px;
    font-weight: bold;
    cursor: pointer;
    margin-top: 22px;
}

.pay-button:hover {
    background: #0666cc;
}

.summary h2 {
    font-size: 19px;
    margin-bottom: 20px;
}

.summary-plan {
    background: #07366e;
    color: white;
    padding: 22px;
    border-radius: 12px;
    margin-bottom: 22px;
}

.summary-plan span {
    font-size: 12px;
    color: #c7dcf7;
}

.summary-plan h1 {
    font-size: 32px;
    margin: 12px 0 5px;
}

.summary-line {
    display: flex;
    justify-content: space-between;
    margin: 16px 0;
    font-size: 14px;
}

.total {
    border-top: 1px solid #e5edf7;
    padding-top: 18px;
    font-weight: bold;
    font-size: 16px;
}

.total strong {
    color: #0878ee;
    font-size: 22px;
}

.notice {
    padding: 13px;
    border-radius: 9px;
    background: #fff4e5;
    color: #9a5b00;
    margin-bottom: 20px;
    font-size: 13px;
}

.footer {
    text-align: center;
    color: #94a3b8;
    font-size: 12px;
    margin-top: 35px;
}

@media(max-width: 800px) {
    .payment-layout {
        grid-template-columns: 1fr;
    }

    .plans {
        grid-template-columns: 1fr;
    }

    .container {
        margin: 15px auto;
        padding: 15px;
    }

    .payment-box, .summary {
        padding: 20px;
    }
}

@media(max-width: 450px) {
    .row-fields {
        grid-template-columns: 1fr;
    }

    .header {
        align-items: flex-start;
        gap: 10px;
    }
}
</style>
</head>

<body>

<div class="container">

    <div class="header">
        <div class="logo">Inventari<span>.io</span></div>
        <div class="security">🔒 Pagesë e sigurt</div>
    </div>

    <div class="title">
        <h1>Përfundo pagesën</h1>
        <p>Zgjidh planin tënd dhe vazhdo me abonimin.</p>
    </div>

    <?php if ($mesazhi): ?>
        <div class="notice">
            <?= htmlspecialchars($mesazhi) ?>
        </div>
    <?php endif; ?>

    <form method="POST" id="paymentForm">

        <input type="hidden" name="csrf_token"
               value="<?= htmlspecialchars($_SESSION["csrf_token"]) ?>">

        <div class="payment-layout">

            <div class="payment-box">

                <h2 class="section-title">1. Zgjedh planin</h2>

                <div class="plans">

                    <?php foreach ($planet as $emriPlan => $detajet): ?>

                    <label class="plan <?= $plani === $emriPlan ? 'selected' : '' ?>"
                           data-plan="<?= htmlspecialchars($emriPlan) ?>">

                        <input
                            type="radio"
                            name="plan"
                            value="<?= htmlspecialchars($emriPlan) ?>"
                            data-price="<?= $detajet["cmimi"] ?>"
                            <?= $plani === $emriPlan ? "checked" : "" ?>
                        >

                        <h3><?= htmlspecialchars($emriPlan) ?></h3>

                        <p><?= htmlspecialchars($detajet["pershkrimi"]) ?></p>

                        <strong>
                            €<?= number_format($detajet["cmimi"], 2) ?>
                        </strong>

                        <small>/ muaj</small>

                    </label>

                    <?php endforeach; ?>

                </div>

                <h2 class="section-title">2. Të dhënat e klientit</h2>

                <label>Emri dhe mbiemri</label>
                <input type="text"
                       value="<?= htmlspecialchars($emri) ?>"
                       readonly>

                <label>Email</label>
                <input type="email"
                       value="<?= htmlspecialchars($email) ?>"
                       readonly>

                <h2 class="section-title" style="margin-top:30px;">
                    3. Të dhënat e kartelës
                </h2>

                <div class="card-types">
                    <div class="card-type">VISA</div>
                    <div class="card-type">Mastercard</div>
                </div>

                <div class="card-info">
                    Fushat e kartelës do të shfaqen këtu përmes
                    formularit të sigurt të bankës pasi të integrohet
                    porta e pagesave. Mos vendos të dhëna reale bankare
                    në këtë demonstrim.
                </div>

                <button type="submit" class="pay-button">
                    Vazhdo me pagesën
                </button>

            </div>

            <div class="summary">

                <h2>Përmbledhja e pagesës</h2>

                <div class="summary-plan">
                    <span>ABONIM MUJOR</span>

                    <h1 id="summaryPrice">
                        €<?= number_format($cmimi, 2) ?>
                    </h1>

                    <span id="summaryPlan">
                        Plani <?= htmlspecialchars($plani) ?>
                    </span>
                </div>

                <div class="summary-line">
                    <span>Plani</span>
                    <strong id="linePlan">
                        <?= htmlspecialchars($plani) ?>
                    </strong>
                </div>

                <div class="summary-line">
                    <span>Kohëzgjatja</span>
                    <strong>1 muaj</strong>
                </div>

                <div class="summary-line">
                    <span>Pagesa</span>
                    <strong>Mujore</strong>
                </div>

                <div class="summary-line total">
                    <span>Totali</span>

                    <strong id="totalPrice">
                        €<?= number_format($cmimi, 2) ?>
                    </strong>
                </div>

                <div class="card-info">
                    🔒 Pagesa reale do të përpunohet nga banka.
                    Abonimi aktivizohet vetëm pas konfirmimit të pagesës.
                </div>

            </div>

        </div>

    </form>

    <div class="footer">
        © <?= date("Y") ?> Inventari.io - Të gjitha të drejtat e rezervuara.
    </div>

</div>

<script>
const radios = document.querySelectorAll('input[name="plan"]');

function updatePlan() {
    radios.forEach(radio => {
        const card = radio.closest(".plan");

        if (radio.checked) {
            card.classList.add("selected");

            const price = Number(radio.dataset.price);
            const plan = radio.value;
            const formatted = "€" + price.toFixed(2);

            document.getElementById("summaryPrice").textContent = formatted;
            document.getElementById("totalPrice").textContent = formatted;
            document.getElementById("summaryPlan").textContent = "Plani " + plan;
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
