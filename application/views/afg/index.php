<?php
$rp  = fn($v) => number_format((float) $v, 0, ',', '.');
$fg  = fn($g) => rtrim(rtrim(number_format((float) $g, 3, ',', '.'), '0'), ',');
$tgl = fn($d) => date('d-m-Y', strtotime($d));
$csrfN = $this->security->get_csrf_token_name();
$csrfH = $this->security->get_csrf_hash();
$aktif = array_values(array_filter($items, fn($i) => $i['tgl_jual'] === null));
$terjual = array_values(array_filter($items, fn($i) => $i['tgl_jual'] !== null));
$bb = $ringkas['harga_buyback'];
$jl = $ringkas['harga_jual'];
?>
<div class="container-fluid scrollarea">
    <?php $this->load->view('_partial/tab_modul', ['aktif' => 'afg']); ?>
    <div class="row ">
        <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
            <div class="col">
                <h1 class="h2">AFG <small class="text-muted fs-6">Alfatih Family Gold</small></h1>
            </div>
            <div class="col d-flex justify-content-end gap-2">
                <a href="<?= base_url('afg/harga') ?>" class="btn btn-sm btn-outline-secondary">Riwayat harga</a>
            </div>
        </div>

        <div class="container-fluid mt-n5">
            <!-- Ringkasan -->
            <div class="card mb-3">
                <div class="card-body">
                    <h5 class="card-title">Nilai emas</h5>
                    <dl class="row mb-0">
                        <dt class="col-sm-3">Dimiliki</dt>
                        <dd class="col-sm-9"><strong><?= $fg($ringkas['gram']) ?> gram</strong>
                            <small class="text-muted">(<?= (int) $ringkas['keping'] ?> keping, <?= (int) $ringkas['baris'] ?> baris)</small></dd>

                        <dt class="col-sm-3">Nilai (buyback)</dt>
                        <dd class="col-sm-9">
                            <?php if ($ringkas['nilai_buyback'] !== null): ?>
                                <strong>Rp <?= $rp($ringkas['nilai_buyback']) ?></strong>
                                <small class="text-muted">harga buyback Rp <?= $rp($bb) ?>/g per <?= $tgl($ringkas['tgl_buyback']) ?></small>
                            <?php else: ?>
                                <span class="text-muted">belum ada harga buyback - isi harga di bawah</span>
                            <?php endif; ?>
                        </dd>

                        <dt class="col-sm-3">Nilai (harga jual)</dt>
                        <dd class="col-sm-9">
                            <?php if ($ringkas['nilai_jual'] !== null): ?>
                                Rp <?= $rp($ringkas['nilai_jual']) ?>
                                <small class="text-muted">harga jual Rp <?= $rp($jl) ?>/g per <?= $tgl($ringkas['tgl_jual']) ?> - pembanding saja</small>
                            <?php else: ?>
                                <span class="text-muted">-</span>
                            <?php endif; ?>
                        </dd>

                        <?php foreach (['buyback' => 'buyback', 'jual' => 'harga jual'] as $k => $label): ?>
                            <?php $p = $ringkas['perubahan_' . $k]; if ($p): ?>
                                <dt class="col-sm-3">Perubahan <?= $label ?></dt>
                                <dd class="col-sm-9 <?= $p['selisih'] < 0 ? 'text-danger' : 'text-success' ?>">
                                    <?= $p['selisih'] > 0 ? '+' : '' ?><?= $rp($p['selisih']) ?>/g
                                    <?php if ($p['persen'] !== null): ?>(<?= $p['persen'] > 0 ? '+' : '' ?><?= number_format($p['persen'], 1, ',', '.') ?>%)<?php endif; ?>
                                    <small class="text-muted">dari <?= $tgl($p['dari']) ?> ke <?= $tgl($p['ke']) ?></small>
                                </dd>
                            <?php endif; ?>
                        <?php endforeach; ?>

                        <?php if ($ringkas['modal'] > 0): ?>
                            <dt class="col-sm-3">Modal tercatat</dt>
                            <dd class="col-sm-9">Rp <?= $rp($ringkas['modal']) ?>
                                <small class="text-muted">(<?= $fg($ringkas['gram_modal']) ?> g yang harga belinya diisi)</small>
                                <?php if ($bb !== null): $sel = $ringkas['gram_modal'] * $bb - $ringkas['modal']; ?>
                                    <span class="<?= $sel < 0 ? 'text-danger' : 'text-success' ?>">&middot; selisih terhadap nilai buyback <?= $sel > 0 ? '+' : '' ?>Rp <?= $rp($sel) ?></span>
                                <?php endif; ?>
                            </dd>
                        <?php endif; ?>
                    </dl>

                    <?php if (count($perpos) > 1 || ($perpos && $perpos[0]['pos_kode'] !== 'umum')): ?>
                        <hr>
                        <div class="table-responsive">
                            <table class="table table-sm mb-0">
                                <thead class="table-secondary"><tr><th>Pos</th><th class="text-end">Gram</th><th class="text-end">Nilai buyback</th></tr></thead>
                                <tbody>
                                    <?php foreach ($perpos as $r): ?>
                                        <tr><td><code><?= html_escape($r['pos_kode']) ?></code></td><td class="text-end"><?= $fg($r['gram']) ?></td>
                                            <td class="text-end"><?= $r['nilai_buyback'] === null ? '-' : $rp($r['nilai_buyback']) ?></td></tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Grafik -->
            <div class="card mb-3">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
                        <h5 class="card-title mb-0">Grafik</h5>
                        <div class="btn-group btn-group-sm" role="group" aria-label="Rentang">
                            <button type="button" class="btn btn-outline-primary btn-rentang" data-rentang="3b">3 bulan</button>
                            <button type="button" class="btn btn-outline-primary btn-rentang" data-rentang="6b">6 bulan</button>
                            <button type="button" class="btn btn-outline-primary btn-rentang" data-rentang="12b">12 bulan</button>
                            <button type="button" class="btn btn-outline-primary btn-rentang active" data-rentang="semua">Semua</button>
                        </div>
                    </div>
                    <h6 class="mb-0">Harga per gram (Antam 1 gram)</h6>
                    <p class="small text-muted mb-1" id="subHarga"></p>
                    <canvas id="hargaChart" width="900" height="260"></canvas>
                    <h6 class="mt-3 mb-0">Nilai emas</h6>
                    <p class="small text-muted mb-1">Gramasi yang dimiliki pada tanggal itu x harga per gram. Garis biru memakai buyback.</p>
                    <canvas id="nilaiChart" width="900" height="260"></canvas>
                </div>
            </div>

            <!-- Harga cepat -->
            <div class="card mb-3">
                <div class="card-body">
                    <h5 class="card-title">Catat harga emas</h5>
                    <p class="text-muted small mb-2">Acuan Antam 1 gram, Rupiah per gram. Satu data per tanggal; mengisi tanggal yang sama lagi memperbarui data itu
                        (kolom yang dikosongkan tidak menghapus nilai lama).</p>
                    <form action="<?= base_url('afg/hargasimpan') ?>" method="POST" class="row g-2 align-items-end">
                        <input type="hidden" name="<?= $csrfN ?>" value="<?= $csrfH ?>">
                        <div class="col-sm-2">
                            <label class="form-label mb-0">Tanggal</label>
                            <input type="date" name="tanggal" class="form-control form-control-sm" value="<?= html_escape($hariIni) ?>" max="<?= html_escape($hariIni) ?>" required>
                        </div>
                        <div class="col-sm-2">
                            <label class="form-label mb-0">Harga jual / g</label>
                            <input type="number" step="any" min="0" name="harga_jual" class="form-control form-control-sm" placeholder="mis. 2480000">
                        </div>
                        <div class="col-sm-2">
                            <label class="form-label mb-0">Harga buyback / g</label>
                            <input type="number" step="any" min="0" name="harga_buyback" class="form-control form-control-sm" placeholder="mis. 2200000">
                        </div>
                        <div class="col-sm-4">
                            <label class="form-label mb-0">Catatan</label>
                            <input type="text" name="catatan" class="form-control form-control-sm" maxlength="255">
                        </div>
                        <div class="col-sm-2">
                            <button type="submit" class="btn btn-sm btn-primary w-100">Simpan harga</button>
                        </div>
                    </form>
                    <hr class="my-3">
                    <form action="<?= base_url('afg/hargaupdate') ?>" method="POST" class="d-flex flex-wrap gap-3 align-items-center"
                        onsubmit="var b=this.querySelector('button[type=submit]'); b.disabled=true; b.textContent='Mengambil harga...';">
                        <input type="hidden" name="<?= $csrfN ?>" value="<?= $csrfH ?>">
                        <button type="submit" class="btn btn-sm btn-success">Update harga dari API</button>
                        <div class="form-check mb-0">
                            <input class="form-check-input" type="checkbox" name="tambal" value="1" id="tambalI" checked>
                            <label class="form-check-label small" for="tambalI">tambal tanggal yang bolong dari riwayat API</label>
                        </div>
                        <small class="text-muted">Sumber: logam-mulia-api (proyek komunitas, bukan API resmi Antam). Butuh internet dan bisa memakan beberapa detik.
                            <?php $at = $apiTerakhir ?? null; if ($at): ?>Terakhir dari API: <strong><?= date('d-m-Y', strtotime($at['tanggal'])) ?></strong> (<?= html_escape($at['sumber']) ?>).<?php else: ?>Belum pernah memakai API.<?php endif; ?></small>
                    </form>
                    <?php if ($harga): ?>
                        <p class="small text-muted mt-2 mb-0">Terakhir dicatat:
                            <?php foreach (array_slice($harga, 0, 3) as $h): ?>
                                <?= $tgl($h['tanggal']) ?> (jual <?= $h['harga_jual'] === null ? '-' : $rp($h['harga_jual']) ?> / buyback <?= $h['harga_buyback'] === null ? '-' : $rp($h['harga_buyback']) ?>)&nbsp;&nbsp;
                            <?php endforeach; ?>
                        </p>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Batang yang dimiliki -->
            <div class="card mb-3">
                <div class="card-body">
                    <h5 class="card-title">Batang yang dimiliki</h5>
                    <div class="table-responsive">
                        <table class="table table-sm align-middle table-hover mb-0">
                            <thead class="table-secondary">
                                <tr>
                                    <th>Merek</th>
                                    <th class="text-end">Gram</th>
                                    <th class="text-end">Keping</th>
                                    <th class="text-end">Total gram</th>
                                    <th>Asal</th>
                                    <th>Dimiliki sejak</th>
                                    <th>Pos</th>
                                    <th class="text-end">Harga beli</th>
                                    <th class="text-end">Nilai buyback</th>
                                    <th>Catatan</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($aktif as $i): ?>
                                    <?php $tg = (float) $i['gram'] * (int) $i['qty']; ?>
                                    <tr>
                                        <td><?= html_escape($i['merk']) ?>
                                            <?php foreach (($tertaut[(int) $i['id']] ?? []) as $x): [$jn, $lw] = explode(':', $x); ?>
                                                <span class="badge bg-info text-dark" title="Catatan uang: <?= $jn === 'beli' ? 'dibeli dari' : 'dijual ke' ?> <?= strtoupper($lw) ?>"><?= $jn === 'beli' ? 'beli' : 'jual' ?> <?= strtoupper($lw) ?></span>
                                            <?php endforeach; ?></td>
                                        <td class="text-end"><?= $fg($i['gram']) ?></td>
                                        <td class="text-end"><?= (int) $i['qty'] ?></td>
                                        <td class="text-end"><?= $fg($tg) ?></td>
                                        <td><?= $i['asal'] === '' ? '<span class="text-muted">-</span>' : html_escape($i['asal']) ?></td>
                                        <td class="text-nowrap"><?= $tgl($i['tgl_dapat']) ?><?= $i['tgl_perkiraan'] ? ' <span class="text-warning" title="Tanggal perkiraan (tanggal data), bukan tanggal beli">~</span>' : '' ?></td>
                                        <td><code><?= html_escape($i['pos_kode']) ?></code></td>
                                        <td class="text-end"><?= $i['harga_beli'] === null ? '<span class="text-muted">-</span>' : $rp($i['harga_beli']) ?></td>
                                        <td class="text-end"><?= $bb === null ? '<span class="text-muted">-</span>' : $rp($tg * $bb) ?></td>
                                        <td class="small"><?= html_escape($i['catatan']) ?></td>
                                        <td class="text-nowrap">
                                            <a href="<?= base_url('afg/batang/' . (int) $i['id']) ?>" class="btn btn-sm btn-secondary">Ubah</a>
                                            <form action="<?= base_url('afg/batanghapus/' . (int) $i['id']) ?>" method="POST" class="d-inline" onsubmit="return confirm('Hapus batang ini dari catatan?');">
                                                <input type="hidden" name="<?= $csrfN ?>" value="<?= $csrfH ?>">
                                                <button type="submit" class="btn btn-sm btn-outline-danger">Hapus</button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                <?php if (!$aktif): ?>
                                    <tr><td colspan="11" class="text-muted text-center">Belum ada batang.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php if (array_filter($aktif, fn($i) => $i['tgl_perkiraan'])): ?>
                        <p class="small text-muted mt-2 mb-0"><span class="text-warning">~</span> = tanggal perkiraan ("tanggal data" dari Excel), bukan tanggal beli. Ubah batangnya bila tanggal sebenarnya diketahui,
                            supaya grafik nilai historis benar.</p>
                    <?php endif; ?>
                </div>
            </div>

            <?php if ($terjual): ?>
                <div class="card mb-3">
                    <div class="card-body">
                        <h5 class="card-title">Sudah terjual / dicairkan</h5>
                        <div class="table-responsive">
                            <table class="table table-sm align-middle mb-0">
                                <thead class="table-secondary">
                                    <tr><th>Merek</th><th class="text-end">Gram</th><th class="text-end">Keping</th><th>Dimiliki</th><th>Terjual</th><th class="text-end">Harga beli</th><th class="text-end">Harga jual</th><th></th></tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($terjual as $i): ?>
                                        <tr>
                                            <td><?= html_escape($i['merk']) ?></td>
                                            <td class="text-end"><?= $fg($i['gram']) ?></td>
                                            <td class="text-end"><?= (int) $i['qty'] ?></td>
                                            <td><?= $tgl($i['tgl_dapat']) ?></td>
                                            <td><?= $tgl($i['tgl_jual']) ?></td>
                                            <td class="text-end"><?= $i['harga_beli'] === null ? '-' : $rp($i['harga_beli']) ?></td>
                                            <td class="text-end"><?= $i['harga_jual'] === null ? '-' : $rp($i['harga_jual']) ?></td>
                                            <td><a href="<?= base_url('afg/batang/' . (int) $i['id']) ?>" class="btn btn-sm btn-outline-secondary">Lihat</a></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <?php if ($transferOk): ?>
                <div class="card mb-3">
                    <div class="card-body">
                        <h5 class="card-title">Catatan uang AFG <small class="text-muted fs-6">(terbaru)</small></h5>
                        <div class="table-responsive">
                            <table class="table table-sm align-middle mb-0">
                                <thead class="table-secondary">
                                    <tr><th>Tanggal</th><th>Jenis</th><th>Batang</th><th class="text-end">Uang</th><th>Dompet</th><th></th></tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($transaksi as $t): ?>
                                        <tr>
                                            <td><?= $tgl($t['tanggal']) ?></td>
                                            <td><?= $t['jenis'] === 'beli' ? 'Beli emas' : 'Cairkan emas' ?></td>
                                            <td><a href="<?= base_url('afg/batang/' . (int) $t['item_id']) ?>"><?= html_escape($t['merk'] . ' ' . $fg($t['gram']) . ' g x' . (int) $t['qty']) ?></a></td>
                                            <td class="text-end <?= $t['jenis'] === 'beli' ? 'text-danger' : 'text-success' ?>"><?= $t['jenis'] === 'beli' ? '-' : '+' ?><?= $rp($t['nilai']) ?></td>
                                            <td><?= $t['lawan'] === 'afk' ? 'AFK' : 'AFST ' . html_escape($t['pos_kode']) ?></td>
                                            <td class="text-end">
                                                <form action="<?= base_url('afg/batalcatat/' . (int) $t['id']) ?>" method="POST" class="d-inline"
                                                    onsubmit="return confirm('Batalkan catatan uang ini? Sisi <?= $t['lawan'] === 'afk' ? 'AFK' : 'AFST' ?> ikut dihapus; batangnya tetap.');">
                                                    <input type="hidden" name="<?= $csrfN ?>" value="<?= $csrfH ?>">
                                                    <button type="submit" class="btn btn-sm btn-outline-danger py-0">Batalkan</button>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                    <?php if (!$transaksi): ?>
                                        <tr><td colspan="6" class="text-muted text-center">Belum ada. Beli atau cairkan emas dengan memilih dompet AFK/AFST akan tercatat di sini.</td></tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Tambah batang -->
            <div class="card mb-3">
                <div class="card-body">
                    <h5 class="card-title">Tambah batang</h5>
                    <form action="<?= base_url('afg/batangtambah') ?>" method="POST" class="row g-2 align-items-end">
                        <input type="hidden" name="<?= $csrfN ?>" value="<?= $csrfH ?>">
                        <div class="col-sm-2">
                            <label class="form-label mb-0">Merek <span class="text-danger">*</span></label>
                            <input type="text" name="merk" class="form-control form-control-sm" maxlength="63" placeholder="mis. Antam" required>
                        </div>
                        <div class="col-sm-1">
                            <label class="form-label mb-0">Gram <span class="text-danger">*</span></label>
                            <input type="number" step="any" min="0.001" name="gram" class="form-control form-control-sm" placeholder="0.5" required>
                        </div>
                        <div class="col-sm-1">
                            <label class="form-label mb-0">Keping</label>
                            <input type="number" min="1" max="10000" name="qty" class="form-control form-control-sm" value="1" required>
                        </div>
                        <div class="col-sm-2">
                            <label class="form-label mb-0">Asal</label>
                            <select name="asal" class="form-select form-select-sm">
                                <option value="beli">beli</option>
                                <option value="hadiah">hadiah (pemberian)</option>
                                <option value="">belum diisi</option>
                            </select>
                        </div>
                        <div class="col-sm-2">
                            <label class="form-label mb-0">Dimiliki sejak</label>
                            <input type="date" name="tgl_dapat" class="form-control form-control-sm" value="<?= html_escape($hariIni) ?>" max="<?= html_escape($hariIni) ?>" required>
                        </div>
                        <div class="col-sm-2">
                            <label class="form-label mb-0">Harga beli total (opsional)</label>
                            <input type="number" step="any" min="0" name="harga_beli" class="form-control form-control-sm" placeholder="kosong bila hadiah">
                        </div>
                        <div class="col-sm-2">
                            <label class="form-label mb-0">Pos</label>
                            <select name="pos_kode" class="form-select form-select-sm">
                                <?php foreach ($posKode as $k): ?><option value="<?= html_escape($k) ?>"><?= html_escape($k) ?></option><?php endforeach; ?>
                            </select>
                        </div>
                        <?php if ($transferOk): ?>
                            <div class="col-sm-3">
                                <label class="form-label mb-0">Dana dari</label>
                                <select name="lawan" class="form-select form-select-sm lawan-sel" data-target="tambah">
                                    <option value="tidak">tidak dicatat di AFK/AFST</option>
                                    <option value="afk">AFK (potong dari akun)</option>
                                    <option value="afst">AFST (potong dari pos)</option>
                                </select>
                            </div>
                            <div class="col-sm-3 d-none" data-lawan="afk-tambah">
                                <label class="form-label mb-0">Akun AFK</label>
                                <select name="akun_id" class="form-select form-select-sm">
                                    <?php foreach ($akunList as $a): ?><option value="<?= (int) $a['id'] ?>"><?= html_escape($a['nama']) ?></option><?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-sm-3 d-none" data-lawan="afst-tambah">
                                <label class="form-label mb-0">Pos AFST</label>
                                <select name="pos_afst" class="form-select form-select-sm">
                                    <?php foreach ($posAfst as $p): ?><option value="<?= html_escape($p['kode']) ?>" <?= '' ?>><?= html_escape($p['kode']) ?> - <?= html_escape($p['nama']) ?></option><?php endforeach; ?>
                                </select>
                            </div>
                        <?php endif; ?>
                        <div class="col-sm-10">
                            <label class="form-label mb-0">Catatan</label>
                            <input type="text" name="catatan" class="form-control form-control-sm" maxlength="255">
                        </div>
                        <div class="col-sm-2">
                            <button type="submit" class="btn btn-sm btn-primary w-100">Tambah</button>
                        </div>
                    </form>
                    <p class="text-muted small mt-2 mb-0">Gram = gramasi SATU keping. Beberapa keping yang sama cukup satu baris dengan jumlah keping. Harga beli = total untuk semua keping.
                        <?php if ($transferOk): ?>Bila "Dana dari" AFK atau AFST dipilih, uangnya otomatis dipotong di sana (satu kali input, dua sisi tercatat). Batang hadiah: pilih "tidak dicatat".
                        <?php else: ?><span class="text-warning">Pencatatan uang ke AFK/AFST belum aktif: jalankan afg_03_uang.sql.</span><?php endif; ?></p>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    $(document).ready(function() {
        Chart.defaults.color = getComputedStyle(document.body).color;
        Chart.defaults.borderColor = 'rgba(128,128,128,0.25)';
        let cHarga, cNilai;
        const fmt = v => Math.round(v).toLocaleString('id-ID');
        const fg = v => (Math.round(v * 1000) / 1000).toLocaleString('id-ID');
        const ds = (label, data, warna, putus) => ({
            label: label, data: data, borderColor: warna, backgroundColor: warna, borderWidth: 2,
            borderDash: putus ? [6, 4] : [], pointRadius: 3, pointHoverRadius: 5, tension: 0
        });
        const opsi = (extra) => Object.assign({
            responsive: true,
            animation: false,
            interaction: {mode: 'index', intersect: false},
            scales: {x: {ticks: {maxTicksLimit: 10}}, y: {ticks: {callback: v => fmt(v)}}}
        }, extra || {});

        function gambar(d) {
            if (cHarga) cHarga.destroy();
            if (cNilai) cNilai.destroy();
            cHarga = new Chart(document.getElementById('hargaChart'), {
                type: 'line',
                data: {labels: d.harga.labels, datasets: [ds('Buyback', d.harga.buyback, '#0d6efd', false), ds('Jual', d.harga.jual, '#6c757d', true)]},
                options: opsi({plugins: {tooltip: {callbacks: {label: c => c.parsed.y === null ? null : `${c.dataset.label}: Rp ${fmt(c.parsed.y)}/g`}}}})
            });
            cNilai = new Chart(document.getElementById('nilaiChart'), {
                type: 'line',
                data: {labels: d.nilai.labels, datasets: [ds('Nilai buyback', d.nilai.nilai_buyback, '#0d6efd', false), ds('Nilai jual', d.nilai.nilai_jual, '#6c757d', true)]},
                options: opsi({plugins: {tooltip: {callbacks: {
                    label: c => c.parsed.y === null ? null : `${c.dataset.label}: Rp ${fmt(c.parsed.y)}`,
                    afterBody: items => items.length ? `Dimiliki: ${fg(d.nilai.gram[items[0].dataIndex])} gram` : ''
                }}}})
            });
            const n = d.harga.labels.length;
            $('#subHarga').text(`${d.dari} s/d ${d.sampai} - ${n} titik harga tercatat` + (n < 2 ? ' (tambahkan harga di tanggal lain untuk melihat perubahan)' : ''));
        }

        function muat(rentang) {
            fetch(`<?= site_url('afg/grafik_data') ?>/${rentang}`)
                .then(r => r.json())
                .then(d => {
                    if (d.error) {
                        $('#subHarga').text(d.error);
                        return;
                    }
                    gambar(d);
                })
                .catch(() => $('#subHarga').text('Gagal memuat data grafik'));
        }
        $('.btn-rentang').on('click', function() {
            $('.btn-rentang').removeClass('active');
            $(this).addClass('active');
            muat($(this).data('rentang'));
        });
        muat('semua');
        $('.lawan-sel').on('change', function() {
            const t = $(this).data('target');
            $('[data-lawan$="-' + t + '"]').addClass('d-none');
            $('[data-lawan="' + this.value + '-' + t + '"]').removeClass('d-none');
        });
    });
</script>
