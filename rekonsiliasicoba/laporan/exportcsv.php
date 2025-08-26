<?php
include '../koneksi.php';
include('function.php');

header('Content-Type: text/csv');
header('Content-Disposition: attachment;filename="laporan_pengguna.csv"');

$output = fopen('php://output', 'w');

$now = time();
$ad_query = $koneksi->query("SELECT * FROM ad_dataset");

$avd_data = getAvdData();
$teams_data = getTeamsData();
$outlook_data = getOutlookData();
$sharepoint_data = getSharePointData();
$splunk_data = getSplunkData();

// Header CSV
fputcsv($output, [
    'No', 'SamAccountName', 'User principal name', 'Licenses',
    'Aktivitas Terakhir', 'Aplikasi Terakhir',
    'Azure Virtual Desktop', 'Microsoft Teams', 'Outlook', 'SharePoint', 'Windows Login'
]);

$no = 1;
while ($row = $ad_query->fetch_assoc()) {
    $email = strtolower(trim($row['User principal name']));
    $username = strtolower(trim($row['SamAccountName']));

    $timestamps = array_filter([
        $avd_data[$email] ?? 0,
        $teams_data[$email] ?? 0,
        $outlook_data[$email] ?? 0,
        $sharepoint_data[$email] ?? 0,
        $splunk_data[$username] ?? 0,
    ]);
    $maxTimestamp = $timestamps ? max($timestamps) : 0;
    $lastActivity = $maxTimestamp ? date('Y-m-d H:i:s', $maxTimestamp) : '-';

    $activity_sources = [
        'Azure Virtual Desktop' => $avd_data[$email] ?? 0,
        'Microsoft Teams' => $teams_data[$email] ?? 0,
        'Outlook' => $outlook_data[$email] ?? 0,
        'SharePoint' => $sharepoint_data[$email] ?? 0,
        'Windows Login' => $splunk_data[$username] ?? 0,
    ];
    arsort($activity_sources);
    $lastApp = key($activity_sources);

    fputcsv($output, [
        $no++,
        $row['SamAccountName'],
        $row['User principal name'],
        $row['Licenses'],
        $lastActivity,
        $lastApp,
        isset($avd_data[$email]) ? date('Y-m-d H:i:s', $avd_data[$email]) : '-',
        isset($teams_data[$email]) ? date('Y-m-d H:i:s', $teams_data[$email]) : '-',
        isset($outlook_data[$email]) ? date('Y-m-d H:i:s', $outlook_data[$email]) : '-',
        isset($sharepoint_data[$email]) ? date('Y-m-d H:i:s', $sharepoint_data[$email]) : '-',
        isset($splunk_data[$username]) ? date('Y-m-d H:i:s', $splunk_data[$username]) : '-'
    ]);
}

fclose($output);
?>
