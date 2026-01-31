<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Price List Makeup</title>
  <style>
    body {
      margin: 0;
      font-family: 'Arial', sans-serif;
      background-color: #fefaf7;
      color: #3b2f2f;
    }

    .container {
      display: flex;
      flex-wrap: wrap;
      padding: 40px;
      justify-content: space-between;
      max-width: 1000px;
      margin: auto;
    }

    .box {
      width: 48%;
      background-color: #fffaf0;
      padding: 20px;
      border-radius: 10px;
      box-shadow: 0 0 10px rgba(0,0,0,0.08);
    }

    .box h2 {
      margin-top: 0;
      border-bottom: 1px solid #aaa;
      padding-bottom: 8px;
    }

    .price-list {
      display: flex;
      justify-content: space-between;
      margin-bottom: 8px;
      font-size: 16px;
    }

    .notes, .contact {
      font-size: 14px;
      margin-top: 15px;
      line-height: 1.6;
    }

    .contact-info {
      text-align: center;
      margin-top: 40px;
    }

    .contact-info p {
      margin: 5px 0;
    }

    .contact-info i {
      margin-right: 5px;
    }

    .image {
      width: 100%;
      border-radius: 10px;
      margin-bottom: 15px;
    }

    @media (max-width: 768px) {
      .container {
        flex-direction: column;
      }
      .box {
        width: 100%;
        margin-bottom: 20px;
      }
    }
  </style>
</head>
<body>

  <div class="container">

    <!-- REGULAR MAKEUP -->
    <div class="box">
      <h2>Regular Makeup</h2>
      <div class="price-list"><span>PARTY</span><span>200 K</span></div>
      <div class="price-list"><span>GRADUATION</span><span>180 K</span></div>
      <div class="price-list"><span>BRIDESMAID</span><span>180 K</span></div>
      <div class="price-list"><span>MOM / SISTER OF BRIDE</span><span>200 K</span></div>
      <div class="notes">
        <strong>Catatan:</strong><br>
        1. Free hijabdo dan pemasangan toga wisuda<br>
        2. Hairdo dikenakan charge 150 K<br>
        3. Free Transport Maksimal 8 km. Jika lebih dari 8 km dikenakan biaya 10.000 / 1 km<br>
        4. Khusus No Home Service hanya dikenakan biaya 150 K (untuk semua jenis makeup regular)<br>
        5. Harga belum termasuk softlens
      </div>
    </div>

    <!-- PREMIUM MAKEUP -->
    <div class="box">
      <h2>Premium Makeup</h2>
      <div class="price-list"><span>TUNANGAN</span><span>250 K</span></div>
      <div class="price-list"><span>LAMARAN</span><span>250 K</span></div>
      <div class="price-list"><span>MARTUPOL</span><span>250 K</span></div>
      <div class="price-list"><span>PRE-WEDDING</span><span>350 K</span></div>
      <div class="price-list"><span>AKAD (MAKEUP ONLY)</span><span>500 K</span></div>
      <div class="notes">
        <strong>Catatan:</strong><br>
        1. Free Softlens<br>
        2. Free hijabdo dan pemasangan acc baju (pemasangan bukan sewa)<br>
        3. Hairdo dikenakan charge 200 K<br>
        4. Free Transport Maksimal 8 km. Jika lebih dari 8 km dikenakan biaya 10.000 / 1 km<br>
        5. Khusus Pre-Wedding ikut ke lokasi dikenakan charge 100 K
      </div>
    </div>

  </div>

  <div class="contact-info">
    <p><i>📍</i>Jl. Suasa Tengah Psr 4 Mabar Hilir</p>
    <p><i>📞</i>+62857 6355 5572</p>
    <p><i>📷</i>@demakeup.id</p>
  </div>

</body>
</html>
