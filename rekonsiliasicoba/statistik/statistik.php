<?php include '../koneksi.php'; ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Statistik</title>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        body { 
            font-family: Arial, sans-serif; 
            padding: 20px; 
            background-color: #f2f2f2; 
        }
        h1 { 
            text-align: center; 
            color: black; 
            font-size: 28px; 
            margin-bottom: 40px; 
        }
        .container { 
            display: flex; 
            justify-content: center; 
            flex-wrap: wrap; 
            gap: 30px; 
            margin-top: 20px; 
        }
        .chart-container { 
            width: 45%; 
            background-color: #fff; 
            border-radius: 10px; 
            padding: 20px; 
            box-shadow: 0 4px 10px rgba(0,0,0,0.1); 
        }
        .chart-title { 
            font-size: 18px; 
            font-weight: bold; 
            color: #e74c3c; 
            text-align: center; 
            margin-bottom: 10px; 
        }
        canvas { 
            width: 100% !important; 
            height: 300px !important; 
        }
    </style>
</head>
<body>

<h1>Statistik Penggunaan Lisensi</h1>

<?php
$apps = [
    'azure_signin_azure_virtual_desktop',
    'azure_signin_microsoft_teams',
    'azure_signin_outlook',
    'azure_signin_sharepoint_online'
];

$today = new DateTime();
$license_data = [];

// Ambil data lisensi
$res = $koneksi->query("SELECT `User principal name`, Licenses FROM ad_dataset");
while ($row = $res->fetch_assoc()) {
    $license_data[strtolower($row['User principal name'])] = $row['Licenses'];
}

$activity_per_month = [];
$user_latest_activity = [];

// Ambil aktivitas user
foreach ($apps as $app) {
    $q = $koneksi->query("SELECT UserPrincipalName, timestamp FROM $app");
    while ($r = $q->fetch_assoc()) {
        $user = strtolower($r['UserPrincipalName']);
        $date = new DateTime($r['timestamp']);
        $month_key = $date->format('Y-n');

        if (!isset($activity_per_month[$month_key])) {
            $activity_per_month[$month_key] = [];
        }
        $activity_per_month[$month_key][$user] = true; // pakai array unique

        if (!isset($user_latest_activity[$user]) || $date > $user_latest_activity[$user]) {
            $user_latest_activity[$user] = $date;
        }
    }
}

// Buat array 12 bulan terakhir
$end = new DateTime();
$start = (clone $end)->modify('-11 months');
$period = new DatePeriod($start, new DateInterval('P1M'), (clone $end)->modify('+1 month'));

$labels = $monthly_total = $monthly_e3 = $monthly_f3 = $monthly_active = $monthly_inactive = [];

$total = count($license_data);

foreach ($period as $date) {
    $key = $date->format('Y-n');
    $labels[] = $date->format('M y');
    $users = isset($activity_per_month[$key]) ? array_keys($activity_per_month[$key]) : [];

    $monthly_total[] = count($users);

    $e3 = $f3 = 0;
    foreach ($users as $user) {
        if (!isset($license_data[$user])) continue;
        $license = $license_data[$user];
        if (strpos($license, 'E3') !== false) $e3++;
        elseif (strpos($license, 'F3') !== false) $f3++;
    }
    $monthly_e3[] = $e3;
    $monthly_f3[] = $f3;

    // ✅ Perhitungan aktif vs tidak aktif per bulan
    $aktif = count($users);             // semua user yang login bulan ini
    $nonaktif = $total - $aktif;        // total user - yg login bulan ini

    $monthly_active[] = $aktif;
    $monthly_inactive[] = $nonaktif;
}

// Hitung aktif / nonaktif global E3 & F3 (berdasarkan 60 hari terakhir dari hari ini)
$e3_aktif = $e3_nonaktif = $f3_aktif = $f3_nonaktif = 0;
foreach ($user_latest_activity as $user => $last) {
    $diff = $today->diff($last)->days;
    $is_active = $diff <= 60;

    if (!isset($license_data[$user])) continue;
    $license = $license_data[$user];

    if (strpos($license, 'E3') !== false) {
        if ($is_active) $e3_aktif++; else $e3_nonaktif++;
    } elseif (strpos($license, 'F3') !== false) {
        if ($is_active) $f3_aktif++; else $f3_nonaktif++;
    }
}
?>

<div class="container">
    <div class="chart-container">
        <div class="chart-title">Penggunaan Bulanan E3 & F3 (+ Threshold)</div>
        <canvas id="monthlyE3F3Chart"></canvas>
    </div>
    <div class="chart-container">
        <div class="chart-title">Aktivitas Bulanan Total</div>
        <canvas id="monthlyTotalChart"></canvas>
    </div>
</div>

<div class="container">
    <div class="chart-container">
        <div class="chart-title">Aktif vs Tidak Aktif (E3 & F3)</div>
        <canvas id="activeTypeChart"></canvas>
    </div>
    <div class="chart-container">
        <div class="chart-title">Aktivitas Bulanan Aktif vs Tidak Aktif</div>
        <canvas id="monthlyStatusChart"></canvas>
    </div>
</div>

<script>
const bulan = <?= json_encode($labels) ?>;

// Chart Penggunaan Bulanan E3 & F3
new Chart(document.getElementById('monthlyE3F3Chart'), {
    type: 'bar',
    data: {
        labels: bulan,
        datasets: [
            { label: 'E3', data: <?= json_encode($monthly_e3) ?>, backgroundColor: '#e74c3c' },
            { label: 'F3', data: <?= json_encode($monthly_f3) ?>, backgroundColor: '#3498db' },
            { 
                label: 'Threshold Total Lisensi', 
                type: 'line', 
                data: <?= json_encode(array_fill(0, count($labels), $total)) ?>, 
                borderColor: '#2ecc71', 
                borderWidth: 2, 
                fill: false 
            }
        ]
    },
    options: { responsive: true }
});

// Chart Aktivitas Bulanan Total
new Chart(document.getElementById('monthlyTotalChart'), {
    type: 'bar',
    data: {
        labels: bulan,
        datasets: [
            { label: 'Total Aktivitas', data: <?= json_encode($monthly_total) ?>, backgroundColor: '#9b59b6' }
        ]
    },
    options: { responsive: true }
});

// Chart Aktif vs Tidak Aktif (E3 & F3)
new Chart(document.getElementById('activeTypeChart'), {
    type: 'bar',
    data: {
        labels: ['E3 Aktif', 'E3 Tidak Aktif', 'F3 Aktif', 'F3 Tidak Aktif'],
        datasets: [{
            label: 'Jumlah',
            data: [<?= $e3_aktif ?>, <?= $e3_nonaktif ?>, <?= $f3_aktif ?>, <?= $f3_nonaktif ?>],
            backgroundColor: ['#2ecc71', '#95a5a6', '#3498db', '#e74c3c']
        }]
    },
    options: {
        responsive: true,
        plugins: {
            legend: { display: false },
            tooltip: {
                callbacks: {
                    label: function(context) {
                        return ' ' + context.dataset.data[context.dataIndex] + ' pengguna';
                    }
                }
            }
        },
        scales: { y: { beginAtZero: true, title: { display: true, text: 'Jumlah Pengguna' } } }
    }
});

// Chart Aktivitas Bulanan Aktif vs Tidak Aktif
new Chart(document.getElementById('monthlyStatusChart'), {
    type: 'bar',
    data: {
        labels: bulan,
        datasets: [
            { label: 'Aktif', data: <?= json_encode($monthly_active) ?>, backgroundColor: '#2ecc71' },
            { label: 'Tidak Aktif', data: <?= json_encode($monthly_inactive) ?>, backgroundColor: '#e74c3c' }
        ]
    },
    options: {
        responsive: true,
        plugins: {
            tooltip: {
                callbacks: {
                    label: function(context) {
                        return ' ' + context.dataset.label + ': ' + context.formattedValue + ' pengguna';
                    }
                }
            }
        },
        scales: { y: { beginAtZero: true, title: { display: true, text: 'Jumlah Pengguna' } } }
    }
});
</script>

</body>
</html>
