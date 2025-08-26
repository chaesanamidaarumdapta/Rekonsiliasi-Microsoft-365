<?php
include 'koneksi.php';

// Ambil filter dan pagination
$timeframe_filter = $_GET['timeframe'] ?? '';
$status_filter = $_GET['status'] ?? '';
$jenis_lisensi = $_GET['lisensi'] ?? '';
$email_search = $_GET['email'] ?? '';
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$perPage = 10;
$start = ($page - 1) * $perPage;

// Ambil semua data masing-masing tabel
$ad_query = $koneksi->query("SELECT * FROM ad_dataset");
$avd_query = $koneksi->query("SELECT * FROM azure_signin_azure_virtual_desktop");
$teams_query = $koneksi->query("SELECT * FROM azure_signin_microsoft_teams");
$outlook_query = $koneksi->query("SELECT * FROM azure_signin_outlook");
$sharepoint_query = $koneksi->query("SELECT * FROM azure_signin_sharepoint_online");
$splunk_query = $koneksi->query("SELECT * FROM splunk_last_logon");

$now = time();
$dataRows = [];

// Fungsi untuk membangun array timestamp
function buildTimestampArray($queryResult, $key, $timeField) {
    $data = [];
    while ($row = $queryResult->fetch_assoc()) {
        $email = strtolower(trim($row[$key]));
        if (!empty($row[$timeField])) {
            $data[$email] = strtotime($row[$timeField]);
        }
    }
    return $data;
}

function getUsageStatus($azureVD, $teams, $outlook, $sharepoint, $windowsLogin) {
    if (
        ($azureVD === '-' || empty($azureVD)) &&
        ($teams === '-' || empty($teams)) &&
        ($outlook === '-' || empty($outlook)) &&
        ($sharepoint === '-' || empty($sharepoint)) &&
        ($windowsLogin === '-' || empty($windowsLogin))
    ) {
        return 'Disable';
    } else {
        return 'Active';
    }
}


$avd_data = buildTimestampArray($avd_query, 'UserPrincipalName', 'timestamp');
$teams_data = buildTimestampArray($teams_query, 'UserPrincipalName', 'timestamp');
$outlook_data = buildTimestampArray($outlook_query, 'UserPrincipalName', 'timestamp');
$sharepoint_data = buildTimestampArray($sharepoint_query, 'UserPrincipalName', 'timestamp');
$splunk_data = buildTimestampArray($splunk_query, 'Account_Name', 'max');

$aktivitasBulanan = array_fill(1, 12, 0);
$allLicenses = [];

while ($row = $ad_query->fetch_assoc()) {
    $email = strtolower(trim($row['User principal name']));
    $status = ($row['AD Status (enable or disable)'] == 'enabled') ? 'Enable' : 'Disable';

    $timestamps = array_filter([
        strtotime($row['AD LastLogonDate'] ?? '1970-01-01'),
        $avd_data[$email] ?? 0,
        $teams_data[$email] ?? 0,
        $outlook_data[$email] ?? 0,
        $sharepoint_data[$email] ?? 0,
        $splunk_data[$email] ?? 0,
    ]);

    $maxTimestamp = $timestamps ? max($timestamps) : 0;
    $neverUsed = $maxTimestamp === 0;

    if ($neverUsed) {
        $lastApp = '-';
        $status = 'Disable';
        $timeframe = '-';
        $selisih = 9999;
} else {
    if ($maxTimestamp === ($avd_data[$email] ?? -1)) {
        $lastApp = 'Azure Virtual Desktop';
    } elseif ($maxTimestamp === ($teams_data[$email] ?? -1)) {
        $lastApp = 'Microsoft Teams';
    } elseif ($maxTimestamp === ($outlook_data[$email] ?? -1)) {
        $lastApp = 'Outlook';
    } elseif ($maxTimestamp === ($sharepoint_data[$email] ?? -1)) {
        $lastApp = 'SharePoint';
    } elseif ($maxTimestamp === ($splunk_data[$email] ?? -1)) {
        $lastApp = 'Windows Login';
    } else {
        // Fallback ke Active Directory Login
        $rawMax = $row['AD LastLogonDate'] ?? null;

        if (empty($rawMax) || strtotime($rawMax) === false) {
            $lastApp = 'Active Directory Login';
        } elseif (abs($maxTimestamp - strtotime($rawMax)) < 5) {
            $lastApp = 'Active Directory Login';
        } else {
            $lastApp = date('Y-m-d H:i:s', strtotime($rawMax));
        }
    }
}

$selisih = round(($now - $maxTimestamp) / (60 * 60 * 24));
$status = ($selisih <= 60) ? 'Active' : 'Inactive';

if ($selisih == 0) {
    $timeframe = 'Hari ini';
} elseif ($selisih == 1) {
    $timeframe = 'Kemarin';
} else {
    $bulan = floor($selisih / 30);
    $hari = $selisih % 30;
    $timeframe = ($bulan > 0 ? "$bulan bulan " : '') . ($hari > 0 ? "$hari hari yang lalu" : '');
}

$licensesRaw = $row['Licenses'] ?? '';
$splitLicenses = array_filter(array_map('trim', explode(';', $licensesRaw)));
$allLicenses = array_merge($allLicenses, $splitLicenses);

$allData[] = [
    'SamAccountName' => $row['SamAccountName'],
    'Licenses' => $row['Licenses'],
    'AD Status (enable or disable)' => $status,
    'timeframe' => $timeframe,
    'User principal name' => $email,
    'last_activity' => $maxTimestamp,
    'last_app' => $lastApp,
    'Status' => $row['AD Status (enable or disable)'],
    'selisih' => $selisih
];
}
// FILTER SETELAH PENGUMPULAN DATA
$dataRows = array_filter($allData, function ($row) use ($jenis_lisensi, $status_filter, $email_search, $timeframe_filter) {
    if ($jenis_lisensi && stripos($row['Licenses'], $jenis_lisensi) === false) return false;
    if ($status_filter && strtolower($row['AD Status (enable or disable)']) !== strtolower($status_filter)) return false;
    if ($email_search && stripos($row['User principal name'], strtolower($email_search)) === false) return false;
    if ($timeframe_filter !== '' && $timeframe_filter !== 'all') {
        if ($timeframe_filter === '30' && $row['selisih'] > 30) return false;
        if ($timeframe_filter === '60' && $row['selisih'] <= 60) return false;
    }
    return true;
});

// Hitung jumlah total data setelah filter
$total = count($dataRows);

// Pagination: hitung jumlah halaman
$totalPages = ceil($total / $perPage);

// Lakukan slicing setelah filter
$dataRows = array_slice($dataRows, $start, $perPage);


// Hitung jumlah aktivitas untuk pengguna yang aktif (gunakan data penuh)
$jumlahAktivitas = count(array_filter($dataRows, fn($d) => $d['AD Status (enable or disable)'] === 'Active'));

// Hitung jumlah lisensi unik
$jumlahLisensi = count(array_unique($allLicenses));

// Hitung jumlah penggunaan lisensi F3 dan E3
$lisensiF3 = count(array_filter($allLicenses, fn($lisensi) => stripos($lisensi, 'F3') !== false));
$lisensiE3 = count(array_filter($allLicenses, fn($lisensi) => stripos($lisensi, 'E3') !== false));

// Untuk grafik aktivitas per bulan (jika ada)
$aktivitasBulananJs = implode(',', $aktivitasBulanan);

// Lakukan slice data terakhir, agar tidak mengganggu statistik
$dataRows = array_slice($dataRows, $start, $perPage);

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Monitoring Lisensi</title>
    <link rel="stylesheet" href="view/style.css">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

<!-- Emoji Notifikasi -->
<div id="emoji-notification" onclick="showPopup()" style="display:none; position: fixed; top: 20px; right: 20px; font-size: 30px; z-index: 9998; cursor: pointer;">
    🔔
</div>

<!-- Popup Notifikasi -->
<div id="notification-popup" style="display:none; position: fixed; top: 20px; right: 20px; background-color: rgba(0, 0, 0, 0.85); color: white; padding: 15px; border-radius: 10px; box-shadow: 0 0 10px rgba(0, 0, 0, 0.5); z-index: 9999;">
    <strong id="popup-message">Perhatian!</strong>
    <button onclick="closePopup()" style="background: red; color: white; border: none; padding: 5px 10px; border-radius: 5px; margin-left: 10px;">Tutup</button>
</div>

<?php
// Koneksi database
$host = "localhost";
$user = "root";
$password = ""; 
$database = "logonpercobaan"; 
$koneksi = new mysqli($host, $user, $password, $database);
if ($koneksi->connect_error) {
    die("Koneksi gagal: " . $koneksi->connect_error);
}

// Ambil jumlah pengguna lisensi E3 dan F3 dari ad_dataset
$sqlE3 = "SELECT COUNT(*) as total FROM ad_dataset WHERE Licenses LIKE '%E3%'";
$sqlF3 = "SELECT COUNT(*) as total FROM ad_dataset WHERE Licenses LIKE '%F3%'";
$hasilE3 = $koneksi->query($sqlE3)->fetch_assoc();
$hasilF3 = $koneksi->query($sqlF3)->fetch_assoc();
$totalE3 = $hasilE3['total'];
$totalF3 = $hasilF3['total'];

// Ambil kuota dari database
// Untuk F3
$sqlKuotaF3 = "SELECT COUNT(*) as kuota FROM f3_license_dataset";
$hasilKuotaF3 = $koneksi->query($sqlKuotaF3)->fetch_assoc();
$kuotaF3 = $hasilKuotaF3['kuota'];

// Cek apakah tabel e3_license_dataset ada di database
$cekTabelE3 = $koneksi->query("SHOW TABLES LIKE 'e3_license_dataset'");
if ($cekTabelE3->num_rows > 0) {
    // Jika tabel ada, ambil kuota dari tabel
    $sqlKuotaE3 = "SELECT COUNT(*) as kuota FROM e3_license_dataset";
    $hasilKuotaE3 = $koneksi->query($sqlKuotaE3)->fetch_assoc();
    $kuotaE3 = $hasilKuotaE3['kuota'];
} else {
    // Jika tabel belum ada, tetapkan kuota default sementara
    $kuotaE3 = 17000;
}

// Hitung persentase
$persentaseE3 = ($kuotaE3 > 0) ? ($totalE3 / $kuotaE3) * 100 : 0;
$persentaseF3 = ($kuotaF3 > 0) ? ($totalF3 / $kuotaF3) * 100 : 0;

// Tentukan pesan dan warna
$notifikasi = "";
$warna = "";

if ($persentaseE3 >= 100 || $persentaseF3 >= 100) {
    $notifikasi = "❌ Lisensi E3 atau F3 sudah 100% penuh!";
    $warna = "red";
} elseif ($persentaseE3 >= 85 || $persentaseF3 >= 85) {
    $notifikasi = "⚠️ Lisensi E3 atau F3 hampir penuh (85%)!";
    $warna = "yellow";
}

?>

<script>
// Tampilkan notifikasi jika ada
<?php if (!empty($notifikasi)) : ?>
    document.getElementById('emoji-notification').style.display = 'block';

    // Ubah warna emoji berdasarkan status
    document.getElementById('emoji-notification').style.color = '<?php echo $warna; ?>';
    document.getElementById('popup-message').innerText = "<?php echo $notifikasi; ?>";
<?php endif; ?>

// Tampilkan popup
function showPopup() {
    document.getElementById('notification-popup').style.display = 'block';
    document.getElementById('emoji-notification').style.display = 'none';
}

// Tutup popup
function closePopup() {
    document.getElementById('notification-popup').style.display = 'none';
}

</script>

    <style>
    .canvas-mini {
    width: 100% !important;
    height: 60px !important;
}

table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 10px;
    font-size: 14px;
}

table, th, td {
    border: 1px solid #ddd;
}

th, td {
    padding: 8px 12px;
    text-align: left;
}

th {
    background-color: #d32f2f; /* Merah muda */
    font-weight: bold;
    color:rgb(231, 186, 186); /* Merah */
}

tr:nth-child(even) {
    background-color: #fafafa; /* Putih ke abu-abu terang */
}

.aktif {
    color: green;
    font-weight: bold;
}

.tidak-aktif {
    color:rgb(255, 7, 7); /* Merah */
    font-weight: bold;
}

/* WRAPPER UTAMA */
.filter-container {
  width: 100%;
  margin-bottom: 20px;
  display: flex;
  justify-content: center;
}

/* FORMULIR FILTER */
.filter-form {
  display: flex;
  flex-wrap: wrap;
  gap: 12px;
  justify-content: flex-start;
  align-items: center;
  max-width: 100%;
}

/* STYLING UNTUK SELECT DAN INPUT */
.filter-input,
.filter-select {
  border: 1px solid #ddd;
  border-radius: 20px;
  padding: 8px 14px;
  font-size: 14px;
  background-color: white;
  min-width: 160px;
  outline: none;
  transition: all 0.2s ease;
}

.filter-input:focus,
.filter-select:focus {
  border-color: #007bff;
  box-shadow: 0 0 0 2px rgba(0, 123, 255, 0.1);
}

/* TOMBOL PENCARIAN */
.filter-btn {
  background-color:rgb(231, 186, 186);
  color: white;
  border: none;
  border-radius: 20px;
  padding: 8px 16px;
  font-size: 14px;
  cursor: pointer;
  transition: background 0.2s;
}

.filter-btn:hover {
  background-color:rgb(230, 30, 8);
}

.disable-status {
    color: red;
}

#statusPenggunaChart {
  max-width: 400px;
  height: 200px;
}

</style>
</head>
<body>
<div class="container">
    <?php include 'sidebar.php'; ?>
    <div class="main-content">
    <h2>Aktivitas Pengguna</h2>

       <!-- FILTER FORM DENGAN TATA LETAK RAPI -->
<div class="filter-container">
  <form method="get" class="filter-form">
    <input type="text" name="email" placeholder="Cari Email" value="<?= htmlspecialchars($email_search) ?>" class="filter-input">
    
    <select name="lisensi" onchange="this.form.submit()" class="filter-select">
      <option value="">Jenis Lisensi</option>
      <option value="F3" <?= (isset($_GET['lisensi']) && $_GET['lisensi'] == 'F3') ? 'selected' : '' ?>>F3</option>
      <option value="E3" <?= (isset($_GET['lisensi']) && $_GET['lisensi'] == 'E3') ? 'selected' : '' ?>>E3</option>
    </select>

    <select name="status" onchange="this.form.submit()" class="filter-select">
      <option value="">Status</option>
      <option value="Active" <?= ($_GET['status'] ?? '') === 'Active' ? 'selected' : '' ?>>Active</option>
      <option value="Inactive" <?= ($_GET['status'] ?? '') === 'Inactive' ? 'selected' : '' ?>>Inactive</option>
    </select>

    <select name="timeframe" onchange="this.form.submit()" class="filter-select">
      <option value="" <?= $timeframe_filter == '' ? 'selected' : '' ?>>TimeFrame:All</option>
      <option value="30" <?= $timeframe_filter == '30' ? 'selected' : '' ?>>≤ 30 Hari</option>
      <option value="60" <?= $timeframe_filter == '60' ? 'selected' : '' ?>>≥ 60 Hari</option>
    </select>

    <button type="submit" class="filter-btn">🔍</button>
  </form>

</div>
        <!-- TABEL -->
        <div class="tabel">
            <table>
                <thead>
                <tr>
                    <th>Nama</th>
                    <th>Lisensi</th>
                    <th>Status</th>
                    <th>Waktu</th>
                    <th>Email</th>
                    <th>Aktivitas Terakhir</th>
                    <th>Aplikasi Terakhir</th>
                    <th>Status Penggunaan</th>
                </tr>
                </thead>
                <tbody>
            <?php if (isset($dataRows) && count($dataRows) > 0): ?>
                <?php foreach ($dataRows as $data): ?>
                    <tr>
                        <td><?= htmlspecialchars($data['SamAccountName']) ?></td>
                        <td><?= htmlspecialchars($data['Licenses']) ?></td>
                        <td><span class="<?= $data['AD Status (enable or disable)'] == 'Active' ? 'aktif' : 'tidak-aktif' ?>"><?= $data['AD Status (enable or disable)'] ?></span></td>
                        <td><?= $data['timeframe'] ?></td>
                        <td><?= htmlspecialchars($data['User principal name']) ?></td>
                        <td title="<?= date('l, d M Y H:i:s', $data['last_activity']) ?>"><?= date('Y-m-d H:i:s', $data['last_activity']) ?></td>
                        <td><?= htmlspecialchars($data['last_app']) ?></td>
                        <td><?= htmlspecialchars($data['Status']) ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="8" style="text-align:center;">Tidak ada data ditemukan berdasarkan filter.</td>
                </tr>
            <?php endif; ?>
            </tbody>
        </table>
        </div>


        </script>
    </div>
</div>
</body>
</html>