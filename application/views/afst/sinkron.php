<?php
$rp = fn($v) => number_format((float) $v, 0, ',', '.');
$csrfN = $this->security->get_csrf_token_name();
$csrfH = $this->security->get_csrf_hash();
?>
<div class="container-fluid scrollarea">
    <?php $this->load->view('_partial/tab_modul', ['aktif' => 'afst']); ?>
    <div class="row ">
        <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
            <div class="col">
                <h1 class="h2"><?= html_escape($judul) ?></h1>
            </div>
            <div class="col d-flex justify-content-end gap-2">
                <?php $this->load->view('_partial/menu_modul', ['modul' => 'afst', 'aktif' => 'kelola']); ?>
            </div>
        </div>

        <div class="container-fluid mt-n5">
            <div class="card mb-3">
                <div class="card-body">
                    <h5 class="card-title">Pratinjau: sinkron AFK mulai <?= html_escape(date('d-m-Y', strtotime($tanggal))) ?>
                        <small class="text-muted fs-6">(<?= $kode === 'semua' ? 'semua pos aktif' : 'pos ' . html_escape($kode) ?>)</small></h5>
                    <p class="text-muted small">
                        Mulai tanggal itu, setoran dibaca dari transaksi AFK dan catatan Excel pada/sesudah tanggal itu diabaikan.
                        Ini <strong>belum diterapkan</strong>. Kalau Excel dan AFK sudah sama sejak tanggal itu, selisih di bawah harus 0.
                    </p>
                    <div class="d-flex flex-wrap gap-2 align-items-center">
                        <label class="col-form-label-sm mb-0" for="skTgl">Coba tanggal lain</label>
                        <input type="date" id="skTgl" class="form-control form-control-sm w-auto" value="<?= html_escape($tanggal) ?>">
                        <button type="button" id="skLihat" class="btn btn-sm btn-outline-primary">Lihat</button>
                    </div>
                </div>
            </div>

            <?php foreach ($daftar as $d): ?>
                <?php $p = $d['pos']; $pv = $d['pv']; ?>
                <div class="card mb-3 <?= $pv['ada_selisih'] ? 'border-warning' : '' ?>">
                    <div class="card-body">
                        <h6 class="card-title"><?= html_escape($p['nama']) ?> <code><?= html_escape($p['kode']) ?></code>
                            <?php if ($pv['ada_selisih']): ?><span class="badge bg-warning text-dark">Excel &ne; AFK</span><?php else: ?><span class="badge bg-success">cocok</span><?php endif; ?></h6>
                        <dl class="row mb-2">
                            <dt class="col-sm-3">Saldo sekarang</dt>
                            <dd class="col-sm-9"><?= $rp($pv['saldo_sekarang']) ?></dd>
                            <dt class="col-sm-3">Saldo bila diterapkan</dt>
                            <dd class="col-sm-9"><?= $rp($pv['saldo_baru']) ?>
                                <span class="<?= abs($pv['selisih']) < 0.5 ? 'text-success' : 'text-danger' ?>">
                                    (<?= $pv['selisih'] > 0 ? '+' : '' ?><?= $rp($pv['selisih']) ?>)</span></dd>
                        </dl>
                        <?php if ($pv['bulan']): ?>
                            <div class="table-responsive">
                                <table class="table table-sm align-middle mb-0">
                                    <thead class="table-secondary">
                                        <tr><th>Bulan</th><th class="text-end">Excel</th><th class="text-end">AFK</th><th class="text-end">Selisih (AFK - Excel)</th></tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($pv['bulan'] as $b): ?>
                                            <tr class="<?= abs((float) $b['selisih']) > 0.004 ? 'table-warning' : '' ?>">
                                                <td><?= html_escape($b['bulan']) ?></td>
                                                <td class="text-end"><?= $rp($b['excel']) ?></td>
                                                <td class="text-end"><?= $rp($b['afk']) ?></td>
                                                <td class="text-end"><?= $b['selisih'] > 0 ? '+' : '' ?><?= $rp($b['selisih']) ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <p class="text-muted small mb-0">Tidak ada setoran di Excel maupun AFK sejak tanggal ini sampai hari ini.</p>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>

            <div class="card mb-3">
                <div class="card-body">
                    <form action="<?= base_url('afst/sinkronsimpan') ?>" method="POST" class="d-flex flex-wrap gap-3 align-items-center">
                        <input type="hidden" name="<?= $csrfN ?>" value="<?= $csrfH ?>">
                        <input type="hidden" name="kode" value="<?= html_escape($kode) ?>">
                        <input type="hidden" name="tanggal" value="<?= html_escape($tanggal) ?>">
                        <?php if ($adaSelisih): ?>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="paham" value="1" id="paham" required>
                                <label class="form-check-label" for="paham">
                                    Saya paham: ada bulan yang Excel-nya belum sama dengan AFK. Catatan Excel pada/sesudah
                                    <?= html_escape($tanggal) ?> akan diabaikan dan saldo berubah seperti di atas.
                                </label>
                            </div>
                        <?php endif; ?>
                        <button type="submit" class="btn btn-primary">Terapkan sinkron mulai <?= html_escape($tanggal) ?></button>
                        <a href="<?= base_url('afst/kelola') ?>" class="btn btn-outline-secondary">Batal</a>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    $(document).ready(function() {
        $('#skLihat').on('click', function() {
            const tgl = $('#skTgl').val();
            if (tgl) window.location.href = '<?= base_url('afst/sinkron/' . $kode) ?>/' + tgl;
        });
    });
</script>
