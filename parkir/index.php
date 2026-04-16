<?php
session_start();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistem Parkir Premium - Selamat Datang</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', 'Montserrat', 'Poppins', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        body {
            background: linear-gradient(135deg, #1a1a2e 0%, #16213e 50%, #0f3460 100%);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
            position: relative;
        }
        
        /* Efek elegan - subtle pattern overlay */
        body::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: radial-gradient(circle at 20% 50%, rgba(212, 175, 55, 0.08) 0%, transparent 50%);
            pointer-events: none;
        }
        
        .home-container {
            max-width: 900px;
            width: 100%;
            text-align: center;
            position: relative;
            z-index: 1;
        }
        
        /* Header Premium */
        .header {
            margin-bottom: 50px;
            animation: fadeInDown 0.6s ease-out;
        }
        
        .header h1 {
            font-size: 52px;
            font-weight: 600;
            background: linear-gradient(135deg, #D4AF37 0%, #FFD700 30%, #F5E6A3 70%, #D4AF37 100%);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
            margin-bottom: 15px;
            text-shadow: 0 2px 10px rgba(212, 175, 55, 0.2);
            letter-spacing: 1px;
        }
        
        .header p {
            font-size: 18px;
            color: rgba(255, 255, 255, 0.7);
            font-weight: 300;
            letter-spacing: 2px;
        }
        
        /* Garis dekoratif emas */
        .header::after {
            content: '';
            display: block;
            width: 80px;
            height: 3px;
            background: linear-gradient(90deg, transparent, #D4AF37, #FFD700, #D4AF37, transparent);
            margin: 20px auto 0;
            border-radius: 3px;
        }
        
        .card-container {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 35px;
            margin-top: 40px;
        }
        
        /* Card Premium dengan border emas */
        .card {
            background: #2C2C2C;
            background: linear-gradient(145deg, #2a2a2a 0%, #1f1f1f 100%);
            border-radius: 24px;
            padding: 45px 30px;
            text-decoration: none;
            color: #E8E8E8;
            box-shadow: 0 25px 45px rgba(0, 0, 0, 0.4);
            transition: all 0.4s cubic-bezier(0.2, 0.9, 0.4, 1.1);
            position: relative;
            overflow: hidden;
            backdrop-filter: blur(2px);
        }
        
        /* Border emas di sekitar card */
        .card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            border-radius: 24px;
            padding: 1.5px;
            background: linear-gradient(135deg, #D4AF37, #FFD700, #B8860B, #D4AF37);
            -webkit-mask: linear-gradient(#fff 0 0) content-box, linear-gradient(#fff 0 0);
            -webkit-mask-composite: xor;
            mask-composite: exclude;
            pointer-events: none;
            opacity: 0.6;
            transition: opacity 0.4s ease;
        }
        
        .card:hover::before {
            opacity: 1;
        }
        
        /* Efek glow emas saat hover */
        .card::after {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            width: 0;
            height: 0;
            background: radial-gradient(circle, rgba(212, 175, 55, 0.15) 0%, transparent 70%);
            transition: all 0.5s ease;
            transform: translate(-50%, -50%);
            pointer-events: none;
        }
        
        .card:hover::after {
            width: 300px;
            height: 300px;
        }
        
        .card:hover {
            transform: translateY(-12px);
            box-shadow: 0 35px 55px rgba(0, 0, 0, 0.5);
            background: linear-gradient(145deg, #323232 0%, #242424 100%);
        }
        
        /* Icon dengan warna emas */
        .card .icon {
            font-size: 85px;
            margin-bottom: 25px;
            display: inline-block;
            transition: all 0.3s ease;
        }
        
        .card.admin .icon {
            color: #D4AF37;
            text-shadow: 0 0 8px rgba(212, 175, 55, 0.4);
        }
        
        .card.petugas .icon {
            color: #D4AF37;
            text-shadow: 0 0 8px rgba(212, 175, 55, 0.4);
        }
        
        .card:hover .icon {
            transform: scale(1.08);
            text-shadow: 0 0 15px rgba(212, 175, 55, 0.7);
        }
        
        .card h2 {
            font-size: 28px;
            font-weight: 500;
            margin-bottom: 12px;
            background: linear-gradient(135deg, #F5E6A3 0%, #D4AF37 50%, #F5E6A3 100%);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
            letter-spacing: 1px;
        }
        
        .card p {
            font-size: 15px;
            opacity: 0.65;
            transition: opacity 0.3s ease;
            line-height: 1.5;
        }
        
        .card:hover p {
            opacity: 0.85;
        }
        
        /* Animasi */
        @keyframes fadeInDown {
            from {
                opacity: 0;
                transform: translateY(-30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .card:first-child {
            animation: fadeInUp 0.5s ease-out 0.1s both;
        }
        
        .card:last-child {
            animation: fadeInUp 0.5s ease-out 0.2s both;
        }
        
        /* Footer elegan */
        .footer {
            margin-top: 60px;
            color: rgba(255, 255, 255, 0.45);
            font-size: 13px;
            letter-spacing: 1px;
            font-weight: 300;
            border-top: 1px solid rgba(212, 175, 55, 0.2);
            display: inline-block;
            padding-top: 20px;
        }
        
        /* Responsive */
        @media (max-width: 650px) {
            .card-container {
                grid-template-columns: 1fr;
                gap: 25px;
            }
            
            .header h1 {
                font-size: 36px;
            }
            
            .card {
                padding: 35px 20px;
            }
            
            .card .icon {
                font-size: 65px;
            }
            
            .card h2 {
                font-size: 24px;
            }
        }
        
        /* Efek tambahan - partikel emas subtle (opsional) */
        .gold-sparkle {
            position: fixed;
            pointer-events: none;
            width: 100%;
            height: 100%;
            top: 0;
            left: 0;
            z-index: 0;
        }
    </style>
</head>
<body>
    <div class="home-container">
        <div class="header">
            <h1>✦ SISTEM PARKIR ✦</h1>
            <p>PREMIUM PARKING MANAGEMENT</p>
        </div>
        
        <div class="card-container">
            <a href="admin/login.php" class="card admin">
                <div class="icon">👑</div>
                <h2>Login Admin</h2>
                <p>Akses penuh • Kelola data • Monitoring real-time</p>
            </a>
            
            <a href="petugas/login.php" class="card petugas">
                <div class="icon">⭐</div>
                <h2>Login Petugas</h2>
                <p>Layanan prima • Parkir masuk & keluar</p>
            </a>
        </div>
        
        <div class="footer">
            <p>© 2024 Sistem Parkir Premium | Elegant & Exclusive</p>
        </div>
    </div>
</body>
</html>