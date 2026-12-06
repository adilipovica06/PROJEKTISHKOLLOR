
<?php
session_start();
?>

<!DOCTYPE html>
<html lang="sq">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rreth Nesh | Inventari.io</title>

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
            border-bottom: none !important;
        }

        .login-btn:hover {
            background: #168cff;
            color: white !important;
        }

        /* HERO */
        .hero {
            min-height: 300px;
            background:
                linear-gradient(
                    90deg,
                    rgba(3, 24, 57, 0.96),
                    rgba(0, 65, 145, 0.80)
                ),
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

        /* ABOUT SECTION */
        .about {
            padding: 70px 4%;
            background: #f3f7fd;
        }

        .about-container {
            max-width: 1400px;
            margin: auto;
            display: grid;
            grid-template-columns: 0.9fr 1.3fr;
            align-items: center;
            gap: 55px;
        }

        .about-image {
            width: 100%;
            height: 400px;
            object-fit: cover;
            border-radius: 18px;
            box-shadow: 0 8px 25px rgba(20, 60, 110, 0.12);
        }

        .about-content h2 {
            font-size: 42px;
            color: #102344;
            margin-bottom: 25px;
        }

        .about-content p {
            font-size: 21px;
            line-height: 1.65;
            color: #526176;
            margin-bottom: 35px;
        }

        /* STATISTICS */
        .stats {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 25px;
            flex-wrap: wrap;
        }

        .stat {
            display: flex;
            align-items: center;
            gap: 13px;
        }

        .stat-icon {
            font-size: 48px;
            color: #168cff;
        }

        .stat h3 {
            font-size: 25px;
            color: #102344;
            margin-bottom: 5px;
        }

        .stat span {
            font-size: 17px;
            color: #526176;
        }

        /* FOOTER */
        footer {
            background: #071b3d;
            color: white;
            text-align: center;
            padding: 25px;
        }

        /* RESPONSIVE */
        @media (max-width: 1000px) {
            .nav-links {
                gap: 20px;
            }

            .about-container {
                grid-template-columns: 1fr 1fr;
                gap: 30px;
            }

            .stats {
                justify-content: flex-start;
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

            .hero {
                min-height: 230px;
            }

            .hero h1 {
                font-size: 42px;
            }

            .about-container {
                grid-template-columns: 1fr;
            }

            .about-image {
                height: 280px;
            }

            .about-content h2 {
                font-size: 32px;
            }

            .about-content p {
                font-size: 17px;
            }

            .stats {
                flex-direction: column;
                align-items: flex-start;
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

            <a href="rrethnesh.php" class="active">
                Rreth Nesh
            </a>

            <a href="karakteristikat.php">
                Karakteristikat
            </a>

            <a href="cmimet.php">
                Çmimet
            </a>

            <a href="kontakti.php">
                Kontakti
            </a>
            <a href="login.php" class="login-btn">
                LogIn ♟
            </a>
        </div>

    </nav>


    <!-- HERO -->
    <section class="hero">

        <h1>
            Rreth <span>Nesh</span>
        </h1>

        <div class="breadcrumb">
            <a href="index.php">⌂</a>
            <span>/</span>
            Rreth Nesh
        </div>

    </section>


    <!-- ABOUT -->
    <section class="about">

        <div class="about-container">

            <!-- FOTO -->
            <div>
                <img
                    src="warehouse.jpg"
                    alt="Depo me produkte dhe rafte inventari"
                    class="about-image"
                >
            </div>


            <!-- TEKSTI -->
            <div class="about-content">

                <h2>Kush jemi ne?</h2>

                <p>
                    Inventari.io është një platformë moderne për
                    menaxhimin e inventarit, e krijuar për të ndihmuar
                    bizneset të organizojnë, monitorojnë dhe menaxhojnë
                    produktet e tyre në mënyrë më efikase.
                </p>


                <!-- STATISTICS -->
                <div class="stats">

                    <div class="stat">

                        <div class="stat-icon">📦</div>

                        <div>
                            <h3>100%</h3>
                            <span>Besueshmëri</span>
                        </div>

                    </div>


                    <div class="stat">

                        <div class="stat-icon">⚡</div>

                        <div>
                            <h3>Shpejtësi</h3>
                            <span>Maksimale</span>
                        </div>

                    </div>


                    <div class="stat">

                        <div class="stat-icon">🎧</div>

                        <div>
                            <h3>24/7</h3>
                            <span>Mbështetje</span>
                        </div>

                    </div>

                </div>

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
