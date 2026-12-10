
<?php
session_start();
?>

<!DOCTYPE html>
<html lang="sq">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Çmimet | Inventari.io</title>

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
            min-height: 180px;
            background:
                linear-gradient(
                    90deg,
                    rgba(3, 24, 57, 0.97),
                    rgba(0, 65, 145, 0.85)
                ),
                url('pricing-banner.jpg');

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

        /* PRICING */
        .pricing {
            padding: 55px 4% 80px;
            text-align: center;
        }

        .pricing h2 {
            font-size: 38px;
            color: #102344;
            margin-bottom: 35px;
        }

        .pricing-container {
            max-width: 1400px;
            margin: auto;
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 30px;
            align-items: stretch;
        }

        .pricing-card {
            background: white;
            border: 1px solid #e5edf7;
            border-radius: 17px;
            padding: 32px 25px;
            box-shadow: 0 8px 25px rgba(20, 60, 110, 0.07);
            position: relative;
            transition: 0.3s;
        }

        .pricing-card:hover {
            transform: translateY(-7px);
            box-shadow: 0 15px 30px rgba(20, 60, 110, 0.13);
        }

        .pricing-card h3 {
            font-size: 27px;
            margin-bottom: 18px;
            color: #102344;
        }

        .price {
            font-size: 39px;
            font-weight: bold;
            color: #063b87;
            margin-bottom: 30px;
        }

        .price span {
            font-size: 17px;
            color: #526176;
            font-weight: normal;
        }

        .pricing-card ul {
            list-style: none;
            text-align: left;
            margin-bottom: 30px;
        }

        .pricing-card ul li {
            font-size: 18px;
            color: #526176;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .check {
            color: #168cff;
            font-size: 23px;
            font-weight: bold;
        }

        .plan-btn {
            display: block;
            width: 100%;
            padding: 16px;
            border: 2px solid #9bbbd7;
            border-radius: 12px;
            color: #17649e;
            background: transparent;
            text-decoration: none;
            font-size: 19px;
            font-weight: bold;
            transition: 0.3s;
        }

        .plan-btn:hover {
            background: #168cff;
            color: white;
            border-color: #168cff;
        }

        /* POPULAR PLAN */
        .popular {
            border: 2px solid #168cff;
            transform: translateY(-5px);
        }

        .popular:hover {
            transform: translateY(-12px);
        }

        .popular-label {
            position: absolute;
            top: -18px;
            left: 50%;
            transform: translateX(-50%);
            background: #168cff;
            color: white;
            padding: 9px 30px;
            border-radius: 25px;
            font-size: 15px;
            font-weight: bold;
            white-space: nowrap;
        }

        .popular .plan-btn {
            background: #0878ee;
            color: white;
            border-color: #0878ee;
        }

        .popular .plan-btn:hover {
            background: #075dbb;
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

            .pricing-container {
                gap: 15px;
            }
        }

        @media (max-width: 750px) {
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

            .pricing h2 {
                font-size: 29px;
            }

            .pricing-container {
                grid-template-columns: 1fr;
                gap: 30px;
            }

            .popular {
                transform: none;
                margin-top: 10px;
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

            <a href="home.html">Home</a>

            <a href="rrethnesh.php">Rreth Nesh</a>

            <a href="karakteristikat.php">Karakteristikat</a>

            <a href="cmimet.php" class="active">Çmimet</a>

            <a href="kontact.php">Kontakti</a>

            <a href="login.php" class="login-btn">
                Log In 👤
            </a>

        </div>

    </nav>


    <!-- HERO -->
    <section class="hero">

        <h1>
            <span>Çmimet</span>
        </h1>

        <div class="breadcrumb">
            <a href="home.html">⌂</a>
            <span>/</span>
            Çmimet
        </div>

    </section>


    <!-- PRICING PLANS -->
    <section class="pricing">

        <h2>Planet tona të çmimeve</h2>

        <div class="pricing-container">

            <!-- BASIC -->
            <div class="pricing-card">

                <h3>Basic</h3>

                <div class="price">
                    €9.99 <span>/ muaj</span>
                </div>

                <ul>
                    <li>
                        <span class="check">✔</span>
                        Menaxhim bazik i inventarit
                    </li>

                    <li>
                        <span class="check">✔</span>
                        Raporte standarde
                    </li>

                    <li>
                        <span class="check">✔</span>
                        Mbështetje email
                    </li>
                </ul>

                <a href="checkout.php?plan=Basic" class="plan-btn">
                    Zgjidh Planin
                </a>

            </div>


            <!-- PRO -->
            <div class="pricing-card popular">

                <div class="popular-label">
                    Më i Popullarizuari
                </div>

                <h3>Pro</h3>

                <div class="price">
                    €19.99 <span>/ muaj</span>
                </div>

                <ul>
                    <li>
                        <span class="check">✔</span>
                        Të gjitha veçoritë e Basic
                    </li>

                    <li>
                        <span class="check">✔</span>
                        Raporte të avancuara
                    </li>

                    <li>
                        <span class="check">✔</span>
                        Mbështetje prioritare
                    </li>
                </ul>

                <a href="checkout.php?plan=Pro" class="plan-btn">
                    Zgjidh Planin
                </a>

            </div>


            <!-- ENTERPRISE -->
            <div class="pricing-card">

                <h3>Enterprise</h3>

                <div class="price">
                    €49.99 <span>/ muaj</span>
                </div>

                <ul>
                    <li>
                        <span class="check">✔</span>
                        Të gjitha veçoritë e Pro
                    </li>

                    <li>
                        <span class="check">✔</span>
                        Integrime të personalizuara
                    </li>

                    <li>
                        <span class="check">✔</span>
                        Mbështetje 24/7
                    </li>
                </ul>

                <a href="checkout.php?plan=Enterprise" class="plan-btn">
                    Zgjidh Planin
                </a>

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
