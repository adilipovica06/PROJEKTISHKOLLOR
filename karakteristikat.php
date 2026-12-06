
<?php
session_start();
?>

<!DOCTYPE html>
<html lang="sq">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Karakteristikat | Inventari.io</title>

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
            height: 85px;
            background: #071b3d;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 4%;
            position: relative;
            z-index: 10;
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
            gap: 50px;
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
            border: none !important;
        }

        .login-btn:hover {
            background: #168cff;
            color: white !important;
        }

        /* HERO */
        .hero {
            min-height: 300px;
            background:
                linear-gradient(90deg, rgba(3, 24, 57, 0.97), rgba(0, 65, 145, 0.82)),
                url('warehouse.jpg');

            background-size: cover;
            background-position: center;
            display: flex;
            flex-direction: column;
            justify-content: center;
            padding: 50px 4%;
            color: white;
        }

        .hero h1 {
            font-size: 62px;
            margin-bottom: 22px;
        }

        .hero h1 span {
            color: #168cff;
        }

        .breadcrumb {
            font-size: 21px;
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

        /* FEATURES */
        .features {
            padding: 60px 4% 80px;
            text-align: center;
        }

        .features h2 {
            font-size: 38px;
            margin-bottom: 18px;
            color: #102344;
        }

        .underline {
            width: 130px;
            height: 6px;
            background: linear-gradient(90deg, #168cff, #35c4e8);
            margin: 0 auto 35px;
            border-radius: 10px;
        }

        .feature-container {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 25px;
            max-width: 1400px;
            margin: auto;
        }

        .feature-card {
            background: white;
            padding: 35px 22px;
            border-radius: 18px;
            min-height: 280px;
            box-shadow: 0 8px 25px rgba(20, 60, 110, 0.07);
            transition: 0.3s;
        }

        .feature-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 15px 30px rgba(20, 60, 110, 0.13);
        }

        .feature-icon {
            font-size: 58px;
            color: #168cff;
            margin-bottom: 22px;
        }

        .feature-card h3 {
            font-size: 24px;
            margin-bottom: 18px;
            color: #102344;
        }

        .feature-card p {
            font-size: 18px;
            line-height: 1.6;
            color: #526176;
        }

        /* FOOTER */
        footer {
            background: #071b3d;
            color: white;
            text-align: center;
            padding: 25px;
            font-size: 15px;
        }

        /* RESPONSIVE */
        @media (max-width: 1000px) {
            .feature-container {
                grid-template-columns: repeat(2, 1fr);
            }

            .nav-links {
                gap: 20px;
            }
        }

        @media (max-width: 650px) {
            .navbar {
                height: auto;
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
                font-size: 40px;
            }

            .features h2 {
                font-size: 27px;
            }

            .feature-container {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>

<body>

    <!-- NAVBAR -->
    <nav class="navbar">

        <a href="index.php" class="logo">
            📦 Inventari<span>.io</span>
        </a>

        <div class="nav-links">
            <a href="home.html">Home</a>
            <a href="rrethnesh.php">Rreth Nesh</a>
            <a href="karakteristikat.php" class="active">Karakteristikat</a>
            <a href="cmimet.php">Çmimet</a>
            <a href="kontakti.php">Kontakti</a>
            <a href="login.php" class="login-btn">Log In 👤</a>
        </div>

    </nav>


    <!-- HERO -->
    <section class="hero">

        <h1>
            Karak<span>teristikat</span>
        </h1>

        <div class="breadcrumb">
            <a href="home.html">⌂</a>
            <span>/</span>
            Karakteristikat
        </div>

    </section>


    <!-- FEATURES -->
    <section class="features">

        <h2>Pse të zgjidhni Inventari.io?</h2>

        <div class="underline"></div>

        <div class="feature-container">

            <div class="feature-card">
                <div class="feature-icon">📦</div>

                <h3>Menaxhim i lehtë</h3>

                <p>
                    Organizoni inventarin
                    me lehtësi.
                </p>
            </div>


            <div class="feature-card">
                <div class="feature-icon">📊</div>

                <h3>Raporte të avancuara</h3>

                <p>
                    Analiza të detajuara
                    për biznesin tuaj.
                </p>
            </div>


            <div class="feature-card">
                <div class="feature-icon">🛡️</div>

                <h3>Siguri maksimale</h3>

                <p>
                    Të dhënat tuaja janë
                    gjithmonë të sigurta.
                </p>
            </div>


            <div class="feature-card">
                <div class="feature-icon">☁️</div>

                <h3>Qasje kudo</h3>

                <p>
                    Menaxhoni nga kudo,
                    në çdo pajisje.
                </p>
            </div>

        </div>

    </section>


    <!-- FOOTER -->
    <footer>
        © <?php echo date("Y"); ?> Inventari.io.
        Të gjitha të drejtat e rezervuara.
    </footer>

</body>
</html>
