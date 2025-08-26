<?php
include '../koneksi.php';
error_reporting(E_ALL);
ini_set('display_errors', 1);

if (isset($_GET['id'])) {
    $id = intval($_GET['id']);

    // Ambil nama tabel dari import_log
    $result = $koneksi->query("SELECT nama_tabel FROM import_log WHERE id = $id");
    if ($result && $result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $namaTabel = $row['nama_tabel'];

        if (!empty($namaTabel)) {
            // Hapus isi tabel dengan DELETE bukan TRUNCATE
            $deleteQuery = "DELETE FROM `$namaTabel`";
            if ($koneksi->query($deleteQuery)) {
                $deleted = $koneksi->affected_rows;
                echo "✅ Berhasil menghapus $deleted baris dari tabel <b>$namaTabel</b><br>";
            } else {
                echo "❌ Gagal menghapus isi tabel $namaTabel: " . $koneksi->error;
                exit;
            }
        } else {
            echo "❌ nama_tabel kosong di import_log.<br>";
            exit;
        }

        // Hapus log setelah isi tabel dihapus
        $deleteLog = "DELETE FROM import_log WHERE id = $id";
        if ($koneksi->query($deleteLog)) {
            echo "✅ Log dengan id $id berhasil dihapus dari import_log.<br>";
        } else {
            echo "❌ Gagal menghapus dari import_log: " . $koneksi->error;
            exit;
        }

    } else {
        echo "❌ Data dengan id $id tidak ditemukan di import_log.";
        exit;
    }
} else {
    echo "❌ Tidak ada parameter ID.";
    exit;
}
?>
