<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Pricelist El Vecha WO</title>
    <style>
        body {
            font-family: 'Arial', sans-serif;
            background: #000;
            color: #fff;
            margin: 0;
            padding: 0;
        }

        header {
            text-align: center;
            padding: 30px;
        }

        header h1 {
            font-size: 40px;
            color: #fff;
        }

        header h1 span {
            color: #f8aebe;
        }

        header h2 {
            color: #f8aebe;
            font-weight: normal;
        }

        .packages {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            padding: 20px;
            gap: 20px;
        }

        .card {
            background-color: #222;
            border: 2px solid #f8aebe;
            border-radius: 10px;
            padding: 15px;
            width: 250px;
            text-align: center;
        }

        .card img {
            width: 100px;
            border-radius: 50%;
            margin-bottom: 10px;
        }

        .card h3 {
            color: #f8aebe;
            margin-bottom: 10px;
        }

        .card ul {
            text-align: left;
            padding-left: 15px;
            font-size: 14px;
        }

        .price {
            margin-top: 10px;
            font-size: 18px;
            color: #f8aebe;
        }

        .price del {
            color: #aaa;
            font-size: 14px;
        }

        .details {
            display: flex;
            flex-wrap: wrap;
            justify-content: space-around;
            padding: 20px;
            background-color: #111;
        }

        .details div {
            width: 300px;
            margin-bottom: 20px;
        }

        .details h4 {
            color: #f8aebe;
        }

        .details ul {
            padding-left: 20px;
            font-size: 14px;
        }

        .bonus {
            text-align: center;
            padding: 20px;
            background-color: #1a1a1a;
        }

        .bonus h4 {
            color: #f8aebe;
        }

        .bonus ul {
            list-style: none;
            padding: 0;
            font-size: 14px;
        }

        footer {
            background: #111;
            text-align: center;
            padding: 20px;
            font-size: 14px;
        }
    </style>
</head>
<body>
    <header>
        <h1><span>PRICE</span>LIST</h1>
        <p>Wedding Organizer <br> <small>On The Day</small></p>
        <h2>El Vecha Organizer</h2>
    </header>

    <section class="packages">
        <div class="card">
            <h3>Joyful Package</h3>
            <ul>
                <li>1 Project Leader + 2 Crew</li>
                <li>Engagement/Akad Intimate</li>
                <li>Max. Guest: 50–100 pax</li>
            </ul>
            <p class="price"><del>Rp 4.500.000</del><br>Rp 3.000.000</p>
        </div>
        <div class="card">
            <h3>Blissful Package</h3>
            <ul>
                <li>1 Project Leader + 4 Crew</li>
                <li>Akad & Reception</li>
                <li>Max. Guest: 100–500 pax</li>
            </ul>
            <p class="price"><del>Rp 5.500.000</del><br>Rp 4.000.000</p>
        </div>
        <div class="card">
            <h3>Cheerful Package</h3>
            <ul>
                <li>1 Project Leader + 6 Crew</li>
                <li>Akad & Reception</li>
                <li>Max. Guest: 500–1000 pax + VIP</li>
            </ul>
            <p class="price"><del>Rp 6.500.000</del><br>Rp 5.000.000</p>
        </div>
        <div class="card">
            <h3>Wonderful Package</h3>
            <ul>
                <li>1 Project Leader + 8 Crew</li>
                <li>Akad & Reception</li>
                <li>Max. Guest: >1000 pax + VIP</li>
            </ul>
            <p class="price"><del>Rp 7.500.000</del><br>Rp 6.000.000</p>
        </div>
    </section>

    <section class="details">
        <div>
            <h4>PREPARATION</h4>
            <ul>
                <li>1 Project Leader (H-30)</li>
                <li>Rundown Arrangement & Guidance Book</li>
                <li>Technical Meeting</li>
                <li>Document Checklist, Speech Notes</li>
                <li>Reminder, Checkpoint</li>
                <li>Unlimited Consultation via WA</li>
            </ul>
        </div>
        <div>
            <h4>ON THE DAY</h4>
            <ul>
                <li>1 Leader + Crew</li>
                <li>Set-up, 6–7 Hours Service</li>
                <li>Handling VIP Guest</li>
                <li>Uniform + HT</li>
                <li>All Properties (Sign, Baki, dll)</li>
                <li>Bride/Groom Assistant</li>
                <li>Emergency Kit (P3K)</li>
                <li>Lead The Flashmob</li>
            </ul>
        </div>
    </section>

    <section class="bonus">
        <h4>Complimentary:</h4>
        <ul>
            <li>FREE Digital Invitation</li>
            <li>FREE Buku Tamu</li>
            <li>FREE Confetti 2 pcs</li>
        </ul>
    </section>

    <footer>
        <p>📍Jl. Pertanian No. 192B, Grogol, Limo – Depok</p>
        <p>📞 0822-1873-6812 | 📸 @elvecha.organizer</p>
    </footer>
</body>
</html>
