<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Price List Dekorasi</title>
  <style>
    body {
      margin: 0;
      font-family: Arial, sans-serif;
      background-color: #000;
      color: #fff;
    }

    h1 {
      text-align: center;
      padding: 20px 0;
      font-size: 36px;
      letter-spacing: 2px;
    }

    .container {
      display: flex;
      flex-wrap: wrap;
      justify-content: center;
      gap: 25px;
      padding: 20px;
    }

    .paket {
      background-color: #111;
      border-radius: 15px;
      padding: 20px;
      width: 300px;
      box-shadow: 0 0 10px rgba(255,255,255,0.1);
    }

    .paket h2 {
      background-color: #f5f2e9;
      color: #000;
      text-align: center;
      padding: 10px;
      font-size: 18px;
      border-radius: 25px;
      margin-top: 0;
    }

    .paket ul {
      list-style: none;
      padding: 0;
      margin-top: 15px;
      font-size: 15px;
    }

    .paket ul li {
      margin-bottom: 6px;
    }

    .footer {
      text-align: center;
      background-color: #111;
      padding: 20px;
      font-size: 18px;
      border-top: 1px solid #333;
      margin-top: 20px;
    }

    @media (max-width: 768px) {
      .paket {
        width: 90%;
      }
    }
  </style>
</head>
<body>

  <h1>PRICE LIST</h1>

  <div class="container">
    <div class="paket">
      <h2>PAKET 1 / 6.500.000</h2>
      <ul>
        <li>Dekorasi 6m bunga mix</li>
        <li>Tenda 2 unit</li>
        <li>Kain Plafon Standar</li>
        <li>Tirai/kain dinding</li>
        <li>2 Blower</li>
      </ul>
    </div>
    <div class="paket">
      <h2>PAKET 2 / 9.600.000</h2>
      <ul>
        <li>Dekorasi 6m bunga mix</li>
        <li>Tenda 3 unit</li>
        <li>Plafon Serut & Standar</li>
        <li>Tirai/kain dinding</li>
        <li>Hiburan</li>
      </ul>
    </div>
    <div class="paket">
      <h2>PAKET 3 / 12.650.000</h2>
      <ul>
        <li>Dekorasi 8m bunga mix</li>
        <li>Tenda 3 unit</li>
        <li>Plafon Serut & Standar</li>
        <li>Tirai/kain dinding</li>
        <li>Foto</li>
        <li>Hiburan</li>
      </ul>
    </div>
    <div class="paket">
      <h2>PAKET 4 / 16.650.000</h2>
      <ul>
        <li>Dekorasi 8m bunga mix</li>
        <li>Tenda 3 unit</li>
        <li>Plafon Serut full</li>
        <li>Tirai/kain dinding</li>
        <li>Foto</li>
        <li>Hiburan</li>
        <li>Sound Sistem</li>
        <li>2 Blower</li>
      </ul>
    </div>
  </div>

  <div class="footer">
    📞 0895 1566 3700
  </div>

</body>
</html>
