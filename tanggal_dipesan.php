<?php
session_start();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Tanggal Sudah Dipesan</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #fef2f2;
            color: #b91c1c;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            height: 100vh;
            margin: 0;
            padding: 20px;
        }

        h1 {
            background-color: #fee2e2;
            padding: 20px 30px;
            border: 1px solid #fca5a5;
            border-radius: 8px;
            color: #b91c1c;
            font-size: 24px;
            margin-bottom: 10px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }

        p {
            font-size: 18px;
            text-align: center;
            margin: 8px 0;
        }

        a.button {
            display: inline-block;
            margin-top: 20px;
            padding: 12px 24px;
            background-color: #dc2626;
            color: white;
            border: none;
            border-radius: 6px;
            text-decoration: none;
            font-weight: bold;
            font-size: 16px;
            transition: background-color 0.3s ease, transform 0.2s ease;
        }

        a.button:hover {
            background-color: #b91c1c;
            transform: scale(1.05);
        }
    </style>
</head>
<body>
    <h1>Maaf, Tanggal Sudah Dipesan</h1>
    <p>Sayangnya, tanggal yang Anda pilih sudah digunakan untuk pemesanan lain.</p>
    <p>Silakan pilih tanggal lain untuk melanjutkan pemesanan.</p>
    <a href="user_dashboard.php" class="button">Kembali ke Halaman Pemesanan</a>
</body>
</html>
