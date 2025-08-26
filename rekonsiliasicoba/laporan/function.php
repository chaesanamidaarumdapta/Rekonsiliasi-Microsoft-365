<?php
// Fungsi untuk mengambil data AVD (Azure Virtual Desktop)
function getAvdData() {
    global $koneksi; // Pastikan koneksi database sudah didefinisikan
    $avd_data = [];

    // Query untuk mengambil data AVD dari tabel azure_signin_azure_virtual_desktop
    $query = $koneksi->query("SELECT UserPrincipalName, 'timestamp' FROM azure_signin_azure_virtual_desktop");

    // Proses data hasil query
    while ($row = $query->fetch_assoc()) {
        $avd_data[$row['UserPrincipalName']] = strtotime($row['timestamp']);
    }

    return $avd_data;
}

// Fungsi untuk mengambil data Teams
function getTeamsData() {
    global $koneksi;
    $teams_data = [];

    // Query untuk mengambil data Teams dari tabel azure_signin_microsoft_teams
    $query = $koneksi->query("SELECT UserPrincipalName, 'timestamp' FROM azure_signin_microsoft_teams");

    while ($row = $query->fetch_assoc()) {
        $teams_data[$row['UserPrincipalName']] = strtotime($row['timestamp']);
    }

    return $teams_data;
}

// Fungsi untuk mengambil data Outlook
function getOutlookData() {
    global $koneksi;
    $outlook_data = [];

    // Query untuk mengambil data Outlook dari tabel azure_signin_outlook
    $query = $koneksi->query("SELECT UserPrincipalName, 'timestamp' FROM azure_signin_outlook");

    while ($row = $query->fetch_assoc()) {
        $outlook_data[$row['UserPrincipalName']] = strtotime($row['timestamp']);
    }

    return $outlook_data;
}

// Fungsi untuk mengambil data SharePoint
function getSharePointData() {
    global $koneksi;
    $sharepoint_data = [];

    // Query untuk mengambil data SharePoint dari tabel azure_signin_sharepoint_online
    $query = $koneksi->query("SELECT UserPrincipalName, 'timestamp' FROM azure_signin_sharepoint_online");

    while ($row = $query->fetch_assoc()) {
        $sharepoint_data[$row['UserPrincipalName']] = strtotime($row['timestamp']);
    }

    return $sharepoint_data;
}

// Fungsi untuk mengambil data Splunk
function getSplunkData() {
    global $koneksi;
    $splunk_data = [];

    $query = $koneksi->query("SELECT Account_Name, max FROM splunk_last_logon");

    while ($row = $query->fetch_assoc()) {
        $account = strtolower(trim($row['Account_Name']));
        $timestamp = strtotime($row['max']);
        if ($timestamp && $timestamp > 0) {
            $splunk_data[$account] = $timestamp;
        }
    }

    return $splunk_data;
}

// Fungsi untuk mengambil data lisensi F3
function getLicenseData() {
    global $koneksi;
    $license_data = [];

    // Query untuk mengambil data lisensi dari tabel f3_license_dataset
    $query = $koneksi->query("SELECT UserPrincipalName, Licenses FROM f3_license_dataset");

    while ($row = $query->fetch_assoc()) {
        $license_data[$row['UserPrincipalName']] = $row['Licenses'];
    }

    return $license_data;
}
?>
