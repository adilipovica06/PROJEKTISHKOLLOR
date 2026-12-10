
<?php
session_start();

$mesazhi = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $emri = trim($_POST["emri"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $teksti = trim($_POST["mesazhi"] ?? "");

    if ($emri === "" || $email === "" || $teksti === "") {
        $mesazhi = "Ju lutem plotësoni të gjitha fushat.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $mesazhi = "Ju lutem shkruani një email të vlefshëm.";
    } else {
        $mesazhi = "Të dhënat u plotësuan me sukses. Formulari ende nuk është lidhur me databazën.";
    }
}
?>

<!DOCTYPE html>
<html lang="sq">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Kontakt | Inventari.io</title>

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
            min-height: 85px;
            background: #071b3d;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 4%;
        }

        .logo {
            color: white;
            font-size: 29px;
            font-weight: bold;
            text-decoration: none;
        }

        .logo span {
            color: #168cff;
        }

        .nav-links {
            display: flex;
            align-items: center;
            gap: 45px;
        }

        .nav-links a {
            color: white;
            text-decoration: none;
            font-size: 18px;
            font-weight: 600;
            padding: 30px 0;
            transition: 0.3s;
        }

        .nav-links a:hover,
        .nav-links a.active {
            color: #168cff;
            border-bottom: 4px solid #168cff;
        }

        .login-btn {
            background: #123b70;
            padding: 12px 22px !important;
            border-radius: 8px;
            border-bottom: none !important;
        }

        .login-btn:hover {
            background: #168cff;
            color: white !important;
        }

        /* HERO */
        .hero {
            min-height: 180px;
            background:
                linear-gradient(
                    90deg,
                    rgba(3, 24, 57, 0.97),
                    rgba(0, 65, 145, 0.85)
                ),
                url('contact-banner.jpg');

            background-size: cover;
            background-position: center;
            display: flex;
            flex-direction: column;
            justify-content: center;
            padding: 35px 4%;
            color: white;
        }

        .hero h1 {
            font-size: 58px;
            margin-bottom: 15px;
        }

        .hero h1 span {
            color: #168cff;
        }

        .breadcrumb {
            font-size: 20px;
            color: #dceaff;
        }

        .breadcrumb a {
            color: white;
            text-decoration: none;
        }

        .breadcrumb span {
            margin: 0 15px;
            color: #168cff;
        }

        /* CONTACT SECTION */
        .contact-section {
            padding: 55px 4% 70px;
        }

        .contact-container {
            max-width: 1400px;
            margin: auto;
            display: grid;
            grid-template-columns: 0.85fr 1.15fr;
            gap: 45px;
            align-items: center;
        }

        /* CONTACT INFO */
        .contact-info h2 {
            font-size: 32px;
            margin-bottom: 12px;
            color: #102344;
        }

        .contact-info > p {
            font-size: 17px;
            color: #526176;
            margin-bottom: 28px;
        }

        .info-item {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 20px;
        }

        .info-icon {
            width: 43px;
            height: 43px;
            min-width: 43px;
            background: #168cff;
            color: white;
            border-radius: 50%;
            display: flex;
            justify-content: center;
            align-items: center;
            font-size: 21px;
        }

        .info-item p {
            color: #263b59;
            font-size: 16px;
        }

        .info-item a {
            color: #263b59;
            text-decoration: none;
        }

        .info-item a:hover {
            color: #168cff;
        }

        /* SOCIAL MEDIA */
        .social-links {
            display: flex;
            gap: 15px;
            margin-top: 25px;
        }

        .social-links a {
            width: 38px;
            height: 38px;
            background: #071b3d;
            color: white;
            text-decoration: none;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            transition: 0.3s;
        }

        .social-links a:hover {
            background: #168cff;
            transform: translateY(-4px);
        }

        /* CONTACT FORM */
        .contact-form {
            background: white;
            padding: 30px;
            border-radius: 16px;
            box-shadow: 0 8px 25px rgba(20, 60, 110, 0.09);
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }

        .contact-form input,
        .contact-form textarea {
            width: 100%;
            padding: 15px;
            border: 1px solid #dce5f0;
            border-radius: 9px;
            outline: none;
            font-size: 16px;
            background: #fbfdff;
            margin-bottom: 15px;
        }

        .contact-form input:focus,
        .contact-form textarea:focus {
            border-color: #168cff;
            box-shadow: 0 0 5px rgba(22, 140, 255, 0.2);
        }

        .contact-form textarea {
            height: 130px;
            resize: vertical;
        }

        .send-btn {
            width: 100%;
            padding: 16px;
            border: none;
            border-radius: 9px;
            background: #0878ee;
            color: white;
            font-size: 17px;
            font-weight: bold;
            cursor: pointer;
            transition: 0.3s;
        }

        .send-btn:hover {
            background: #075dbb;
        }

        .message {
            padding: 12px;
            margin-bottom: 15px;
            border-radius: 8px;
            background: #e8f3ff;
            color: #075dbb;
            font-size: 14px;
        }

        /* FOOTER */
        footer {
            background: #071b3d;
            color: white;
            text-align: center;
            padding: 25px;
        }

        /* RESPONSIVE */
        @media (max-width: 900px) {
            .nav-links {
                gap: 20px;
            }

            .contact-container {
                grid-template-columns: 1fr 1fr;
                gap: 25px;
            }
        }

        @media (max-width: 700px) {
            .navbar {
                padding: 20px;
                flex-direction: column;
                gap: 20px;
            }

            .nav-links {
                flex-wrap: wrap;
                justify-content: center;
                gap: 15px;
            }

            .nav-links a {
                font-size: 14px;
                padding: 8px 0;
            }

            .hero h1 {
                font-size: 42px;
            }

            .contact-container {
                grid-template-columns: 1fr;
            }

            .form-row {
                grid-template-columns: 1fr;
                gap: 0;
            }

            .contact-form {
                padding: 20px;
            }
        }
    </style>
</head>

<body>

    <!-- NAVBAR -->
    <nav class="navbar">

        <a href="home.html" class="logo">
            📦 Inventari<span>.io</span>
        </a>

        <div class="nav-links">

            <a href="index.php">Home</a>

            <a href="rrethnesh.php">Rreth Nesh</a>

            <a href="karakteristikat.php">Karakteristikat</a>

            <a href="cmimet.php">Çmimet</a>

            <a href="kontact.php" class="active">Kontakt</a>

            <a href="login.php" class="login-btn">
                Log In 👤
            </a>

        </div>

    </nav>


    <!-- HERO -->
    <section class="hero">

        <h1>
            <span>Kontakt</span>
        </h1>

        <div class="breadcrumb">
            <a href="index.php">⌂</a>
            <span>/</span>
            Kontakt
        </div>

    </section>


    <!-- CONTACT SECTION -->
    <section class="contact-section">

        <div class="contact-container">

            <!-- CONTACT INFORMATION -->
            <div class="contact-info">

                <h2>Na kontaktoni</h2>

                <p>
                    Kemi ndonjë pyetje? Na shkruani mesazh!
                </p>

                <div class="info-item">

                    <div class="info-icon">✉</div>

                    <p>
                        <a href="mailto:info@inventari.io">
                            info@inventari.io
                        </a>
                    </p>

                </div>


                <div class="info-item">

                    <div class="info-icon">☎</div>

                    <p>
                        <a href="tel:+38344123456">
                            +383 44 123 456
                        </a>
                    </p>

                </div>


                <div class="info-item">

                    <div class="info-icon">📍</div>

                    <p>Gjilanë, Kosovë</p>

                </div>


                <!-- SOCIAL MEDIA -->
                <div class="social-links">

                    <a href="#" aria-label="Facebook">f</a>

                    <a href="#" aria-label="YouTube">▶</a>

                    <a href="#" aria-label="Instagram">◎</a>

                    <a href="#" aria-label="LinkedIn">in</a>

                </div>

            </div>


            <!-- CONTACT FORM -->
            <form class="contact-form" method="POST" action="contact.php">

                <?php if ($mesazhi !== ""): ?>
                    <div class="message">
                        <?= htmlspecialchars($mesazhi) ?>
                    </div>
                <?php endif; ?>

                <div class="form-row">

                    <input
                        type="text"
                        name="emri"
                        placeholder="Emri"
                        required
                        value="<?= htmlspecialchars($_POST['emri'] ?? '') ?>"
                    >

                    <input
                        type="email"
                        name="email"
                        placeholder="Email"
                        required
                        value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                    >

                </div>

                <textarea
                    name="mesazhi"
                    placeholder="Mesazhi juaj..."
                    required
                ><?= htmlspecialchars($_POST['mesazhi'] ?? '') ?></textarea>

                <button type="submit" class="send-btn">
                    ➤ Dërgo Mesazhin
                </button>

            </form>

        </div>

    </section>


    <!-- FOOTER -->
    <footer>

        © <?php echo date("Y"); ?> Inventari.io.
        Të gjitha të drejtat e rezervuara.

    </footer>

</body>
</html>
