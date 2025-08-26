<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Dashboard Monitoring Lisensi</title>
  <style>
    :root {
      --primary-color: #d50000;
      --hover-bg: #ffffff;
      --hover-text: #d50000;
      --background-color: #ffffff;
      --text-color: #000000;
    }

    body {
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
      background-color: var(--background-color);
      margin: 0;
      padding: 0;
      text-align: center;
      color: var(--primary-color);
      display: flex;
      flex-direction: column;
      min-height: 100vh;
    }

    .container {
      padding: 60px 20px 40px;
      flex: 1;
    }

    img.logo {
      width: 140px;
      margin: 0 auto 20px;
    }

    h1 {
      font-size: 28px;
      margin-bottom: 10px;
      font-weight: bold;
      color: var(--text-color);
    }

    p.description {
      font-size: 18px;
      font-weight: 500;
      margin-bottom: 40px;
      color: var(--text-color);
    }

    .btn {
      padding: 14px 24px;
      margin: 8px;
      font-size: 16px;
      border-radius: 8px;
      cursor: pointer;
      transition: all 0.3s ease;
      width: 90%;
      max-width: 300px;
      font-weight: 600;
      background-color: var(--primary-color);
      color: #fff;
      border: 2px solid var(--primary-color);
    }

    .btn:hover {
      background-color: var(--hover-bg);
      color: var(--hover-text);
    }

    #importForm {
      display: none;
      margin-top: 30px;
      width: 100%;
      max-width: 350px;
      margin-left: auto;
      margin-right: auto;
    }

    input[type="file"] {
      margin: 10px 0;
      width: 100%;
      background: #f5f5f5;
      border-radius: 6px;
      padding: 8px;
      border: 1px solid #ccc;
    }

    #fileNames {
      text-align: left;
      margin-top: 15px;
      font-size: 16px;
      color: var(--text-color);
      padding-left: 20px;
      line-height: 1.8;
    }

    footer {
      text-align: center;
      padding: 15px 10px;
      background-color: var(--primary-color);
      color: #fff;
      font-size: 14px;
    }

    @media (min-width: 600px) {
      .btn {
        width: auto;
      }
    }
  </style>
  <script>
    function showImportForm() {
      document.getElementById('importForm').style.display = 'block';
    }

    function displayFileNames() {
      const input = document.getElementById('fileInput');
      const fileList = input.files;
      const fileNames = [];

      for (let i = 0; i < fileList.length; i++) {
        fileNames.push(fileList[i].name);
      }

      const listHTML = '<strong>File yang dipilih:</strong><ul>' + fileNames.map(file => `<li>${file}</li>`).join('') + '</ul>';
      document.getElementById('fileNames').innerHTML = listHTML;
    }
  </script>
</head>
<body>
  <div class="container">
    <img src="telkomsel1.png" alt="Logo" class="logo">
    <h1>Monitoring Lisensi Microsoft</h1>
    <p class="description">
      Efisiensi Lisensi, Maksimalkan Produktivitas.<br>
      Pantau dan kelola pemakaian lisensi Microsoft.
    </p>

    <a href="index.php">
      <button class="btn">Pusat Data </button>
    </a>
    <button class="btn" onclick="showImportForm()">Import Data</button>

    <div id="importForm">
      <form action="import.php" method="post" enctype="multipart/form-data">
        <input type="file" id="fileInput" name="import_file[]" accept=".csv" multiple required onchange="displayFileNames()"><br>
        <div id="fileNames"></div><br>
        <button class="btn" type="submit">Upload Sekarang</button>
      </form>
    </div>
  </div>

  <footer>
    &copy; <?= date('Y') ?> Sistem Monitoring Lisensi Microsoft | Telkomsel | C
  </footer>
</body>
</html>
