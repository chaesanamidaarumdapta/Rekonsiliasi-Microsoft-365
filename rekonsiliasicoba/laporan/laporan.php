<?php
include '../koneksi.php';

$view = $_GET['view'] ?? '';
$sort = $_GET['sort'] ?? 'all';
$aplikasi = $_GET['aplikasi'] ?? 'all';

// Hapus file dari riwayat_import
if (isset($_GET['hapus_id'])) {
    $hapus_id = intval($_GET['hapus_id']);
    $koneksi->query("DELETE FROM import_log WHERE id = $hapus_id");
    header("Location: laporan.php?view=summary");
    exit();
}

$dataRows = [];
if ($view === 'laporan') {
    $query = "
SELECT 
  d.`SamAccountName`,
  d.`Licenses`,
  d.`User principal name` AS UserPrincipalName,
  vd.timestamp AS avd_last,
  mt.timestamp AS teams_last,
  ol.timestamp AS outlook_last,
  sp.timestamp AS sharepoint_last,
  sl.max AS splunk_last
FROM ad_dataset d
LEFT JOIN (
    SELECT UserPrincipalName, MAX(timestamp) AS timestamp
    FROM azure_signin_azure_virtual_desktop
    GROUP BY UserPrincipalName
) vd ON vd.UserPrincipalName = d.`User principal name`
LEFT JOIN (
    SELECT UserPrincipalName, MAX(timestamp) AS timestamp
    FROM azure_signin_microsoft_teams
    GROUP BY UserPrincipalName
) mt ON mt.UserPrincipalName = d.`User principal name`
LEFT JOIN (
    SELECT UserPrincipalName, MAX(timestamp) AS timestamp
    FROM azure_signin_outlook
    GROUP BY UserPrincipalName
) ol ON ol.UserPrincipalName = d.`User principal name`
LEFT JOIN (
    SELECT UserPrincipalName, MAX(timestamp) AS timestamp
    FROM azure_signin_sharepoint_online
    GROUP BY UserPrincipalName
) sp ON sp.UserPrincipalName = d.`User principal name`
LEFT JOIN (
    SELECT Account_Name, MAX(max) AS max
    FROM splunk_last_logon
    GROUP BY Account_Name
) sl ON sl.Account_Name = d.SamAccountName
WHERE 1
";

    if ($aplikasi !== 'all') {
        $colMap = [
            'avd' => 'vd.timestamp',
            'teams' => 'mt.timestamp',
            'outlook' => 'ol.timestamp',
            'sharepoint' => 'sp.timestamp',
            'splunk' => 'sl.max',
        ];
        if (isset($colMap[$aplikasi])) {
            $query .= " AND {$colMap[$aplikasi]} IS NOT NULL";
        }
    }

    if ($sort === 'asc') {
        $query .= " ORDER BY GREATEST(
            COALESCE(vd.timestamp, '1970-01-01'),
            COALESCE(mt.timestamp, '1970-01-01'),
            COALESCE(ol.timestamp, '1970-01-01'),
            COALESCE(sp.timestamp, '1970-01-01'),
            COALESCE(sl.max, '1970-01-01')
        ) ASC";
    } elseif ($sort === 'desc') {
        $query .= " ORDER BY GREATEST(
            COALESCE(vd.timestamp, '1970-01-01'),
            COALESCE(mt.timestamp, '1970-01-01'),
            COALESCE(ol.timestamp, '1970-01-01'),
            COALESCE(sp.timestamp, '1970-01-01'),
            COALESCE(sl.max, '1970-01-01')
        ) DESC";
    }

    $result = $koneksi->query($query);
    if ($result) {
        $dataRows = $result->fetch_all(MYSQLI_ASSOC);
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background: #f4f4f4;
            margin: 0;
            padding: 0;
            opacity: 0;
            transition: opacity 1s ease-in-out;
            text-align: center;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        body.fade-in {
            opacity: 1;
        }

        .centered-container {
            flex: 1;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            animation: fadeInGroup 1s ease-out forwards;
            opacity: 0;
        }

        @keyframes fadeInGroup {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .button-container {
            display: flex;
            gap: 20px;
            margin-bottom: 30px;
            flex-wrap: wrap;
            justify-content: center;
        }

        button {
            background: #e74c3c;
            color: white;
            border: none;
            padding: 12px 30px;
            cursor: pointer;
            font-weight: 600;
            font-size: 18px;
            margin: 10px;
            border-radius: 8px;
            transition: background-color 0.3s ease, transform 0.3s ease;
        }

        button:hover {
            background: #c0392b;
            transform: translateY(-2px);
        }

        .logo {
            max-width: 160px;
            margin: 0 auto 30px auto;
            display: block;
        }

        .filter-box {
            margin: 20px 0;
        }

        .filter-box form {
            display: flex;
            flex-wrap: wrap;
            gap: 20px;
            align-items: center;
            justify-content: center;
        }

        .filter-box label {
            background: #ffe6e6;
            padding: 10px 16px;
            border-radius: 50px;
            border: 2px solid #e74c3c;
            display: flex;
            align-items: center;
            gap: 8px;
            font-weight: 600;
            color: #c0392b;
        }

        .filter-box select {
            padding: 8px 16px;
            font-size: 14px;
            border-radius: 30px;
            border: 1px solid #ccc;
            background-color: #fff;
        }

        table {
            width: 95%;
            margin: 20px auto;
            border-collapse: collapse;
            background: white;
            border-radius: 8px;
            overflow: hidden;
        }

        th, td {
            padding: 12px;
            border: 1px solid #ddd;
            font-size: 14px;
        }

        th {
            background-color: #f44336;
            color: white;
        }

        .export-btn {
            display: inline-block;
            margin: 10px auto;
            background-color: #e74c3c;
            color: white;
            padding: 10px 18px;
            border-radius: 6px;
            font-weight: 600;
            text-decoration: none;
        }

        .export-btn:hover {
            background-color: #c0392b;
        }

        footer {
            text-align: center;
            background-color: #f4f4f4;
            padding: 20px;
            color: #888;
            font-size: 13px;
            flex-shrink: 0;
        }

        .menu {
            margin: 20px;
        }

        .menu a {
            margin: 0 10px;
            font-weight: bold;
            color: #e74c3c;
            text-decoration: none;
        }

        .menu a:hover {
            text-decoration: underline;
        }
    </style>
    <script>
        window.addEventListener('DOMContentLoaded', () => {
            document.body.classList.add('fade-in');
        });
    </script>
</head>
<body>

<?php if ($view === ''): ?>
    <div class="centered-container">
        <div class="button-container">
            <button onclick="window.location.href='laporan.php?view=laporan'">Laporan Aktivitas Pengguna</button>
            <button onclick="window.location.href='laporan.php?view=summary'">Laporan Input Data Pengguna</button>
        </div>
        <img src="telkomsel1.png" alt="Logo Telkomsel" class="logo" />
    </div>

    <footer>
        &copy; <?= date('Y') ?> Sistem Monitoring Lisensi Microsoft | Telkomsel | C
    </footer>

<?php else: ?>

    <div class="menu">
        <a href="laporan.php?view=laporan">Laporan Aktivitas Pengguna</a> |
        <a href="laporan.php?view=summary">Informasi Input Data Pengguna</a>
    </div>

    <?php if ($view === 'laporan'): ?>
        <h2>Laporan Aktivitas Pengguna</h2>
        <div class="filter-box">
            <form method="get" action="laporan.php">
                <input type="hidden" name="view" value="laporan">
                <label>Urutan:
                    <select name="sort">
                        <option value="all" <?= $sort === 'all' ? 'selected' : '' ?>>Semua</option>
                        <option value="asc" <?= $sort === 'asc' ? 'selected' : '' ?>>Terlama</option>
                        <option value="desc" <?= $sort === 'desc' ? 'selected' : '' ?>>Terbaru</option>
                    </select>
                </label>
                <label>Aplikasi:
                    <select name="aplikasi">
                        <option value="all" <?= $aplikasi === 'all' ? 'selected' : '' ?>>Semua</option>
                        <option value="avd" <?= $aplikasi === 'avd' ? 'selected' : '' ?>>Azure Virtual Desktop</option>
                        <option value="teams" <?= $aplikasi === 'teams' ? 'selected' : '' ?>>Microsoft Teams</option>
                        <option value="outlook" <?= $aplikasi === 'outlook' ? 'selected' : '' ?>>Outlook</option>
                        <option value="sharepoint" <?= $aplikasi === 'sharepoint' ? 'selected' : '' ?>>SharePoint</option>
                        <option value="splunk" <?= $aplikasi === 'splunk' ? 'selected' : '' ?>>Windows Login</option>
                    </select>
                </label>
                <button type="submit">🔍</button>
            </form>
        </div>

        <a href="exportcsv.php?sort=<?= $sort ?>&aplikasi=<?= $aplikasi ?>" class="export-btn">⬇ Export CSV</a>

        <table>
            <thead>
                <tr>
                    <th>Nama</th>
                    <th>Lisensi</th>
                    <th>Email</th>
                    <th>Azure Virtual Desktop</th>
                    <th>Microsoft Teams</th>
                    <th>Outlook</th>
                    <th>SharePoint</th>
                    <th>Windows Login</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($dataRows) > 0): ?>
                    <?php foreach ($dataRows as $data): ?>
                        <tr>
                            <td><?= htmlspecialchars($data['SamAccountName']) ?></td>
                            <td><?= htmlspecialchars($data['Licenses']) ?></td>
                            <td><?= htmlspecialchars($data['UserPrincipalName']) ?></td>
                            <td><?= $data['avd_last'] ?? '-' ?></td>
                            <td><?= $data['teams_last'] ?? '-' ?></td>
                            <td><?= $data['outlook_last'] ?? '-' ?></td>
                            <td><?= $data['sharepoint_last'] ?? '-' ?></td>
                            <td><?= $data['splunk_last'] ?? '-' ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="8">Tidak ada data ditemukan.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    <?php endif; ?>

    <?php if ($view === 'summary'): ?>
        <h2>Informasi Input Data Pengguna</h2>
        <table>
            <thead>
                <tr>
                    <th>Tanggal Upload</th>
                    <th>Nama File</th>
                    <th>Jumlah Data</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $riwayat = $koneksi->query("SELECT * FROM import_log ORDER BY tanggal_input DESC");
                while ($row = $riwayat->fetch_assoc()): ?>
                    <tr>
                        <td><?= date("d-m-Y H:i:s", strtotime($row['tanggal_input'])) ?></td>
                        <td><?= htmlspecialchars($row['nama_file']) ?></td>
                        <td><?= (int)$row['jumlah_data'] ?></td>
                        <td><a href="laporan.php?view=summary&hapus_id=<?= $row['id'] ?>" onclick="return confirm('Yakin ingin menghapus data ini?')">Hapus</a></td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>

    <?php endif; ?>

<?php endif; ?>

</body>
</html>
