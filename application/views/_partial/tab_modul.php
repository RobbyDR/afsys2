<?php
// Bar tab antar modul: AFK | AFST | AFG. Dipakai di halaman dashboard tiap modul.
// Pemakaian: $this->load->view('_partial/tab_modul', ['aktif' => 'afk']);   (afk | afst | afg)
$aktif = $aktif ?? '';
$tabModul = [
    'afk'  => ['AFK',  'afk',  'Alfatih Family Keuangan'],
    'afst' => ['AFST', 'afst', 'Alfatih Family Sedekah dan Tabungan'],
    'afg'  => ['AFG',  'afg',  'Alfatih Family Gold'],
];
?>
<ul class="nav nav-tabs pt-2 mb-2">
    <?php foreach ($tabModul as $kode => $t): ?>
        <li class="nav-item">
            <a class="nav-link <?= $aktif === $kode ? 'active fw-bold' : '' ?>" href="<?= base_url($t[1]) ?>" title="<?= html_escape($t[2]) ?>"><?= html_escape($t[0]) ?></a>
        </li>
    <?php endforeach; ?>
</ul>
