<?php
// Satu tombol dropdown navigasi per modul (AFK / AFST / AFG), seragam di semua halaman modul.
// Pemakaian:  $this->load->view('_partial/menu_modul', ['modul' => 'afk', 'aktif' => 'insight']);
// Tombol khusus halaman (tanggal, tambah, rentang, dll.) tetap berada di masing-masing halaman.
$modul = $modul ?? 'afk';
$aktif = $aktif ?? '';
$daftarMenu = [
    'afk' => [
        ['dashboard', 'Dashboard', 'afk'],
        ['insight', 'Insight', 'afk/insight'],
        ['jurnal', 'Jurnal', 'afk/afkjurnal'],
        ['potret', 'Potret', 'afk/potret'],
        ['grafik', 'Grafik', 'afk/grafik'],
        '-',
        ['refresh', 'Refresh data (saldo + rekap)', 'afk/afkrefreshallsaldo'],
        ['akun', 'Kelola akun', 'afk/akun'],
    ],
    'afst' => [
        ['dashboard', 'Dashboard', 'afst'],
        ['grafik', 'Grafik', 'afst/grafik'],
        ['kelola', 'Kelola pos', 'afst/kelola'],
    ],
    'afg' => [
        ['dashboard', 'Dashboard', 'afg'],
        ['harga', 'Riwayat harga', 'afg/harga'],
    ],
];
$itemMenu = $daftarMenu[$modul] ?? [];
?>
<div class="btn-group" role="group">
    <button type="button" class="btn btn-sm btn-primary dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false" title="Menu <?= html_escape(strtoupper($modul)) ?>">Menu</button>
    <ul class="dropdown-menu dropdown-menu-end">
        <?php foreach ($itemMenu as $m): ?>
            <?php if ($m === '-'): ?>
                <li><hr class="dropdown-divider"></li>
            <?php else: ?>
                <li><a class="dropdown-item <?= $m[0] === $aktif ? 'active' : '' ?>" href="<?= base_url($m[2]) ?>"><?= html_escape($m[1]) ?></a></li>
            <?php endif; ?>
        <?php endforeach; ?>
    </ul>
</div>
