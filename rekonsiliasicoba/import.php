<?php
include('koneksi.php');

$allowedFiles = [
    'AD_dataset.csv' => ['table' => 'AD_dataset', 'columns' => ['`User principal name`', '`Licenses`', '`SamAccountName`', '`AD LastLogonDate`', '`AD Status (enable or disable)`', '`AD Created Date`']],
    'f3_license_dataset.csv' => ['table' => 'f3_license_dataset', 'columns' => ['`User principal name`', '`Licenses`']],
    'splunk_last_logon.csv' => ['table' => 'splunk_last_logon', 'columns' => ['`max`', '`Account_Name`']],
    'azure_signin_azure_virtual_desktop.csv' => ['table' => 'azure_signin_azure_virtual_desktop', 'columns' => ['`timestamp`', '`UserPrincipalName`', '`AppDisplayName`']],
    'azure_signin_microsoft_teams.csv' => ['table' => 'azure_signin_microsoft_teams', 'columns' => ['`timestamp`', '`UserPrincipalName`', '`AppDisplayName`']],
    'azure_signin_outlook.csv' => ['table' => 'azure_signin_outlook', 'columns' => ['`timestamp`', '`UserPrincipalName`', '`AppDisplayName`']],
    'azure_signin_sharepoint_online.csv' => ['table' => 'azure_signin_sharepoint_online', 'columns' => ['`timestamp`', '`UserPrincipalName`', '`AppDisplayName`']]
];

function parseDate($value) {
    $formats = ['d/m/Y H:i', 'd/m/Y H:i:s', 'd-m-Y H:i', 'Y-m-d H:i:s', 'Y-m-d\\TH:i:s'];
    foreach ($formats as $format) {
        $date = DateTime::createFromFormat($format, $value);
        if ($date) return $date->format('Y-m-d H:i:s');
    }
    return null;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Import File</title>
    <style>
        body { font-family: Arial, sans-serif; background-color: #f4f4f9; display: flex; justify-content: center; align-items: center; height: 100vh; margin: 0; }
        .container { background: #fff; padding: 25px 40px; border-radius: 12px; box-shadow: 0 0 20px rgba(0,0,0,0.15); max-width: 600px; text-align: center; }
        h2 { color: #333; margin-bottom: 15px; }
        .success { color: #155724; background: #d4edda; padding: 15px; border: 2px solid #c3e6cb; border-radius: 10px; margin-bottom: 15px; }
        .error { color: #721c24; background: #f8d7da; padding: 15px; border: 2px solid #f5c6cb; border-radius: 10px; margin-bottom: 15px; }
        .btn-back { background-color: #d50000; color: #fff; padding: 10px 20px; text-decoration: none; border-radius: 5px; font-weight: bold; font-size: 16px; transition: background-color 0.3s ease, transform 0.2s ease; display: inline-block; }
        .btn-back:hover { background-color: #f8d7da; transform: scale(1.05); }
    </style>
</head>
<body>
<div class="container">
<h2>Hasil Upload & Import</h2>
<?php
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_FILES['import_file']) && !empty($_FILES['import_file']['name'][0])) {
        $totalFiles = count($_FILES['import_file']['name']);
        for ($i = 0; $i < $totalFiles; $i++) {
            $fileTmpName = $_FILES['import_file']['tmp_name'][$i];
            $fileName = $_FILES['import_file']['name'][$i];
            $inserted = 0;

            if (!isset($allowedFiles[$fileName])) {
                echo "<div class='error'>File <strong>$fileName</strong> tidak dikenali atau tidak diizinkan.</div>";
                continue;
            }

            $table = $allowedFiles[$fileName]['table'];
            $expectedColumns = $allowedFiles[$fileName]['columns'];

            if (($handle = fopen($fileTmpName, 'r')) !== FALSE) {
                $delimiter = strpos(fgets($handle), ';') !== false ? ';' : ',';
                rewind($handle);
                fgetcsv($handle, 1000, $delimiter);

                while (($row = fgetcsv($handle, 1000, $delimiter)) !== FALSE) {
                    if (count(array_filter($row)) === 0) continue;
                    $cleanRow = array_map(function($value) use ($koneksi) {
                        return mysqli_real_escape_string($koneksi, $value);
                    }, $row);
                    $sql = "INSERT INTO $table (" . implode(',', $expectedColumns) . ") VALUES ('" . implode("','", $cleanRow) . "')";
                    if (mysqli_query($koneksi, $sql)) $inserted++;
                }

                fclose($handle);

                // Simpan ke import_log
                $filename = mysqli_real_escape_string($koneksi, $fileName);
                $timestamp = date('Y-m-d H:i:s');
               mysqli_query($koneksi, "INSERT INTO import_log (nama_file, tanggal_input, jumlah_data, nama_tabel) 
VALUES ('$fileName', NOW(), $inserted, '$table')");

                echo "<div class='success'>File <strong>$fileName</strong> berhasil diimpor ($inserted baris).</div>";
            }
        }
        echo '<a href="dashboard.php" class="btn-back">&larr; Kembali ke Dashboard</a>';
    } else {
        echo "<div class='error'>Tidak ada file yang dipilih.</div>";
    }
}
if (isset($koneksi)) mysqli_close($koneksi);
?>
</div>
</body>
</html>
