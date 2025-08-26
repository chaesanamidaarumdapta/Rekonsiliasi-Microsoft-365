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
// Simulasi data
$totalE3 = 85; // 85%
$totalF3 = 70; // 70%

// Kuota maksimal
$kuotaE3 = 100;
$kuotaF3 = 100;

// Hitung persentase
$persentaseE3 = ($totalE3 / $kuotaE3) * 100;
$persentaseF3 = ($totalF3 / $kuotaF3) * 100;

// Cek kondisi dan buat notifikasi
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
    document.getElementById('emoji-notification').style.color = '<?php echo $warna; ?>';
    document.getElementById('popup-message').innerText = "<?php echo $notifikasi; ?>";
<?php endif; ?>

// Fungsi buka popup
function showPopup() {
    document.getElementById('notification-popup').style.display = 'block';
    document.getElementById('emoji-notification').style.display = 'none';
}

// Fungsi tutup popup
function closePopup() {
    document.getElementById('notification-popup').style.display = 'none';
}
</script>
