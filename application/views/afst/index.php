<?php
$rp = fn($v) => number_format((float) $v, 0, ',', '.');
$namaBagian = ['sedekah' => 'Sedekah', 'tabungan' => 'Tabungan'];
?>
<div class="container-fluid scrollarea">
    <?php $this->load->view('_partial/tab_modul', ['aktif' => 'afst']); ?>
    <div class="row ">
        <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
            <div class="col">
                <h1 class="h2"><?= html_escape($judul) ?></h1>
            </div>
            <div class="col d-flex justify-content-end align-items-center gap-2 flex-wrap">
                <label for="tanggalAfst" class="col-form-label-sm mb-0">Posisi per tanggal</label>
                <input type="date" id="tanggalAfst" class="form-control form-control-sm w-auto" value="<?= html_escape($tanggal) ?>">
                <button type="button" id="lihatAfst" class="btn btn-sm btn-primary">Lihat</button>
                <button type="button" id="hariIniAfst" class="btn btn-sm btn-outline-secondary">Hari ini</button>
                <a href="<?= base_url('afst/grafik') ?>" class="btn btn-sm btn-outline-primary">Grafik</a>
                <a href="<?= base_url('afst/kelola') ?>" class="btn btn-sm btn-outline-secondary">Kelola</a>
                <a href="<?= base_url('afk') ?>" class="btn btn-sm btn-outline-secondary">AFK</a>
            </div>
        </div>

        <div class="container-fluid mt-n5">
            <!-- Kas riil = AFK + Afst -->
            <div class="card mb-3">
                <div class="card-body">
                    <h5 class="card-title">Kas pada <?= html_escape(date('d-m-Y', strtotime($tanggal))) ?></h5>
                    <dl class="row mb-0">
                        <dt class="col-sm-4">Kas AFK (SUPER TOTAL)</dt>
                        <dd class="col-sm-8"><?= $rp($kasAfk) ?></dd>
                        <dt class="col-sm-4">Kas Afst (sedekah + tabungan)</dt>
                        <dd class="col-sm-8"><?= $rp($kasAfst) ?></dd>
                        <dt class="col-sm-4"><strong>TOTAL KAS RIIL</strong></dt>
                        <dd class="col-sm-8"><strong><?= $rp($kasAfk + $kasAfst) ?></strong>
                            <small class="text-muted">(harus sama dengan uang yang benar-benar ada)</small></dd>
                        <?php if (!empty($emasInfo)): ?>
                            <dt class="col-sm-4">Nilai emas (AFG)</dt>
                            <dd class="col-sm-8">
                                <?php if ($emasInfo['nilai'] !== null): ?>
                                    <?= $rp($emasInfo['nilai']) ?>
                                    <small class="text-muted">(<?= rtrim(rtrim(number_format($emasInfo['gram'], 3, ',', '.'), '0'), ',') ?> g, harga buyback; bukan uang tunai, tidak masuk TOTAL KAS)</small>
                                <?php else: ?>
                                    <span class="text-muted">belum ada harga buyback di AFG</span>
                                <?php endif; ?>
                            </dd>
                            <?php if ($emasInfo['nilai'] !== null): ?>
                                <dt class="col-sm-4"><strong>KEKAYAAN (kas + emas)</strong></dt>
                                <dd class="col-sm-8"><strong><?= $rp($kasAfk + $kasAfst + $emasInfo['nilai']) ?></strong></dd>
                            <?php endif; ?>
                        <?php endif; ?>
                    </dl>
                </div>
            </div>

            <?php foreach ($kelompok as $bagian => $k): ?>
                <div class="card mb-3">
                    <div class="card-body">
                        <h5 class="card-title"><?= html_escape($namaBagian[$bagian] ?? ucfirst($bagian)) ?></h5>
                        <div class="table-responsive">
                            <table class="table table-sm align-middle table-hover mb-0">
                                <thead class="table-secondary">
                                    <tr>
                                        <th>Pos</th>
                                        <th class="text-end"><?= $adaEmas ? 'Kas' : 'Saldo riil' ?></th>
                                        <?php if ($adaEmas): ?>
                                            <th class="text-end" title="Nilai emas AFG berlabel pos ini (harga buyback)">Emas (AFG)</th>
                                            <th class="text-end" title="Kas + nilai emas">Kas + emas</th>
                                        <?php endif; ?>
                                        <th class="text-end">Saldo target</th>
                                        <th class="text-end" title="<?= $adaEmas ? '(Kas + emas)' : 'Saldo riil' ?> - saldo target. Negatif = tertinggal">Kurang</th>
                                        <th style="min-width:150px">Progres</th>
                                        <th>Tenggat</th>
                                        <th class="text-end" title="(tujuan - saldo riil) / hari tersisa">Perlu / hari</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($k['baris'] as $r): ?>
                                        <?php
                                        $persen = $r['progres_persen'];
                                        $lebar  = ($persen === null) ? 0 : max(0, min(100, (float) $persen));
                                        $warna  = ($persen !== null && $persen >= 100) ? 'bg-success' : 'bg-primary';
                                        ?>
                                        <tr>
                                            <td><a href="<?= base_url('afst/pos/' . $r['kode']) ?>"><?= html_escape($r['nama']) ?></a>
                                                <small class="text-muted"><code><?= html_escape($r['kode']) ?></code></small></td>
                                            <td class="text-end"><?= $rp($r['saldo_riil']) ?></td>
                                            <?php if ($adaEmas): ?>
                                                <td class="text-end">
                                                    <?php if ($r['emas'] !== null): ?><?= $rp($r['emas']) ?> <small class="text-muted"><?= rtrim(rtrim(number_format($r['emas_gram'], 3, ',', '.'), '0'), ',') ?> g</small>
                                                    <?php elseif ($r['emas_tanpa_harga']): ?><span class="text-warning" title="Ada emas berlabel pos ini, tetapi belum ada harga buyback di AFG">?</span>
                                                    <?php else: ?><span class="text-muted">-</span><?php endif; ?>
                                                </td>
                                                <td class="text-end"><?= $r['total'] !== null ? $rp($r['total']) : $rp($r['saldo_riil']) ?></td>
                                            <?php endif; ?>
                                            <td class="text-end"><?= $rp($r['saldo_target']) ?></td>
                                            <td class="text-end <?= $r['kurang'] < 0 ? 'text-danger' : 'text-success' ?>"><?= $r['kurang'] > 0 ? '+' : '' ?><?= $rp($r['kurang']) ?></td>
                                            <td>
                                                <?php if ($persen === null): ?>
                                                    <span class="text-muted">-</span>
                                                <?php else: ?>
                                                    <div class="progress" style="height: 16px;" title="Tujuan Rp <?= $rp($r['tujuan']) ?>">
                                                        <div class="progress-bar <?= $warna ?>" role="progressbar" style="width: <?= number_format($lebar, 2, '.', '') ?>%;"></div>
                                                    </div>
                                                    <small><?= number_format($persen, 1, ',', '.') ?>% dari Rp <?= $rp($r['tujuan']) ?></small>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if ($r['tenggat'] === null): ?>
                                                    <span class="text-muted">-</span>
                                                <?php elseif ($r['hari_tersisa'] < 0): ?>
                                                    <?= html_escape(date('d-m-Y', strtotime($r['tenggat']))) ?>
                                                    <span class="badge bg-danger" title="Perlu periode target baru">lewat <?= abs((int) $r['hari_tersisa']) ?> hari</span>
                                                <?php else: ?>
                                                    <?= html_escape(date('d-m-Y', strtotime($r['tenggat']))) ?>
                                                    <small class="text-muted">(<?= (int) $r['hari_tersisa'] ?> hari)</small>
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-end"><?= $r['perlu_per_hari'] === null ? '<span class="text-muted">-</span>' : $rp($r['perlu_per_hari']) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                                <tfoot>
                                    <tr class="fw-bold">
                                        <td>Total <?= html_escape(strtolower($namaBagian[$bagian] ?? $bagian)) ?></td>
                                        <td class="text-end"><?= $rp($k['riil']) ?></td>
                                        <?php if ($adaEmas): ?>
                                            <td class="text-end"><?= $rp($k['emas']) ?></td>
                                            <td class="text-end"><?= $rp($k['total']) ?></td>
                                        <?php endif; ?>
                                        <td class="text-end"><?= $rp($k['target']) ?></td>
                                        <td class="text-end <?= $k['kurang'] < 0 ? 'text-danger' : 'text-success' ?>"><?= $k['kurang'] > 0 ? '+' : '' ?><?= $rp($k['kurang']) ?></td>
                                        <td colspan="3"></td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<script>
    $(document).ready(function() {
        const go = (tgl) => {
            if (!tgl) return;
            window.location.href = '<?= base_url('afst/index') ?>/' + tgl;
        };
        $("#lihatAfst").on("click", () => go($("#tanggalAfst").val()));
        $("#tanggalAfst").on("change", () => go($("#tanggalAfst").val()));
        $("#hariIniAfst").on("click", () => window.location.href = '<?= base_url('afst') ?>');
    });
</script>
