<?php
$rp  = fn($v) => number_format((float) $v, 0, ',', '.');
$csrfN = $this->security->get_csrf_token_name();
$csrfH = $this->security->get_csrf_hash();
$saldoRiil = $ringkasan ? (float) $ringkasan['saldo_riil'] : 0;
?>
<div class="container-fluid scrollarea">
    <div class="row ">
        <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
            <div class="col">
                <h1 class="h2"><?= html_escape($pos['nama']) ?> <small class="text-muted fs-6"><code><?= html_escape($pos['kode']) ?></code></small></h1>
            </div>
            <div class="col d-flex justify-content-end gap-2">
                <a href="<?= base_url('afst') ?>" class="btn btn-sm btn-outline-secondary">Dashboard Afst</a>
                <a href="<?= base_url('afst/grafik/' . $pos['kode']) ?>" class="btn btn-sm btn-outline-primary">Grafik</a>
                <a href="<?= base_url('afst/kelola') ?>" class="btn btn-sm btn-outline-secondary">Kelola</a>
                <a href="<?= base_url('afk') ?>" class="btn btn-sm btn-outline-secondary">AFK</a>
            </div>
        </div>

        <div class="container-fluid mt-n5">
            <?php if ($ringkasan): ?>
                <div class="card mb-3">
                    <div class="card-body">
                        <h5 class="card-title">Posisi hari ini</h5>
                        <p class="small text-muted">Setoran dibaca dari:
                            <?php if ($pos['sinkron_mulai']): ?>
                                Excel sampai <?= html_escape(date('d-m-Y', strtotime($pos['sinkron_mulai'] . ' -1 day'))) ?>, lalu transaksi AFK sejak <strong><?= html_escape(date('d-m-Y', strtotime($pos['sinkron_mulai']))) ?></strong>
                            <?php else: ?>
                                <strong>riwayat Excel saja</strong> (transaksi AFK belum dibaca)
                            <?php endif; ?>
                            - <a href="<?= base_url('afst/kelola') ?>">atur</a></p>
                        <dl class="row mb-0">
                            <dt class="col-sm-3"><?= $ringkasan['emas'] !== null ? 'Saldo riil (kas)' : 'Saldo riil' ?></dt>
                            <dd class="col-sm-9"><?= $rp($ringkasan['saldo_riil']) ?></dd>
                            <?php if ($ringkasan['emas'] !== null): ?>
                                <dt class="col-sm-3">Emas (AFG)</dt>
                                <dd class="col-sm-9"><?= $rp($ringkasan['emas']) ?>
                                    <small class="text-muted">(<?= rtrim(rtrim(number_format($ringkasan['emas_gram'], 3, ',', '.'), '0'), ',') ?> g berlabel pos ini, harga buyback)</small></dd>
                                <dt class="col-sm-3">Kas + emas</dt>
                                <dd class="col-sm-9"><strong><?= $rp($ringkasan['total']) ?></strong>
                                    <small class="text-muted">- kurang, progres, dan perlu per hari dihitung dari angka ini</small></dd>
                            <?php elseif ($ringkasan['emas_tanpa_harga']): ?>
                                <dt class="col-sm-3">Emas (AFG)</dt>
                                <dd class="col-sm-9"><span class="text-warning">ada emas berlabel pos ini, tetapi belum ada harga buyback di AFG, jadi belum dinilai</span></dd>
                            <?php endif; ?>
                            <dt class="col-sm-3">Saldo target</dt>
                            <dd class="col-sm-9"><?= $rp($ringkasan['saldo_target']) ?>
                                <span class="<?= $ringkasan['kurang'] < 0 ? 'text-danger' : 'text-success' ?>">
                                    (<?= $ringkasan['kurang'] > 0 ? '+' : '' ?><?= $rp($ringkasan['kurang']) ?>)</span></dd>
                            <dt class="col-sm-3">Progres</dt>
                            <dd class="col-sm-9"><?= $ringkasan['progres_persen'] === null ? '-' : number_format($ringkasan['progres_persen'], 1, ',', '.') . '% dari Rp ' . $rp($ringkasan['tujuan']) ?></dd>
                            <?php if ($ringkasan['tenggat'] !== null): ?>
                                <dt class="col-sm-3">Tenggat</dt>
                                <dd class="col-sm-9"><?= html_escape(date('d-m-Y', strtotime($ringkasan['tenggat']))) ?>
                                    <?= ($ringkasan['hari_tersisa'] < 0) ? '<span class="badge bg-danger">lewat ' . abs((int) $ringkasan['hari_tersisa']) . ' hari, perlu periode baru</span>' : '(' . (int) $ringkasan['hari_tersisa'] . ' hari lagi)' ?></dd>
                            <?php endif; ?>
                            <?php if ($ringkasan['perlu_per_hari'] !== null): ?>
                                <dt class="col-sm-3">Perlu disisihkan</dt>
                                <dd class="col-sm-9">Rp <?= $rp($ringkasan['perlu_per_hari']) ?> per hari</dd>
                            <?php endif; ?>
                        </dl>
                    </div>
                </div>
            <?php endif; ?>

            <div class="row g-3 mb-3">
                <!-- Catat penarikan -->
                <div class="col-lg-6">
                    <div class="card h-100">
                        <div class="card-body">
                            <h5 class="card-title">Catat penarikan / pemakaian dana</h5>
                            <p class="text-muted small">Mis. beli kambing, setor KNRP. Mengurangi saldo riil dan saldo target.
                                Setoran masuk tidak dicatat di sini: otomatis dari transaksi AFK (kategori
                                <?= $pos['butuh_kode'] ? 'dengan kode <code>' . html_escape($pos['kode']) . '</code> di awal deskripsi' : 'pos ini' ?>).</p>
                            <form action="<?= base_url('afst/tariktambah') ?>" method="POST" class="row g-2">
                                <input type="hidden" name="<?= $csrfN ?>" value="<?= $csrfH ?>">
                                <input type="hidden" name="kode" value="<?= html_escape($pos['kode']) ?>">
                                <div class="col-sm-4">
                                    <label class="form-label mb-0">Tanggal</label>
                                    <input type="date" name="tanggal" class="form-control form-control-sm" value="<?= html_escape($hariIni) ?>" required>
                                </div>
                                <div class="col-sm-4">
                                    <label class="form-label mb-0">Jumlah (Rp)</label>
                                    <input type="number" step="any" min="0.01" inputmode="decimal" name="jumlah" class="form-control form-control-sm" required>
                                </div>
                                <div class="col-sm-4">
                                    <label class="form-label mb-0">&nbsp;</label>
                                    <button type="submit" class="btn btn-sm btn-primary w-100">Catat</button>
                                </div>
                                <div class="col-12">
                                    <label class="form-label mb-0">Keterangan</label>
                                    <input type="text" name="keterangan" class="form-control form-control-sm" maxlength="255" placeholder="mis. untuk kambing">
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- Periode target baru -->
                <div class="col-lg-6">
                    <div class="card h-100">
                        <div class="card-body">
                            <h5 class="card-title">Periode target baru</h5>
                            <p class="text-muted small">Berlaku sejak tanggal mulai; periode sebelumnya tidak berubah.
                                Mulai harus sesudah periode terakhir
                                (<?= $periode ? html_escape($periode[0]['mulai']) : '-' ?>).</p>
                            <form action="<?= base_url('afst/periodetambah') ?>" method="POST" class="row g-2">
                                <input type="hidden" name="<?= $csrfN ?>" value="<?= $csrfH ?>">
                                <input type="hidden" name="kode" value="<?= html_escape($pos['kode']) ?>">
                                <div class="col-sm-4">
                                    <label class="form-label mb-0">Mulai</label>
                                    <input type="date" id="pmulai" name="mulai" class="form-control form-control-sm" value="<?= html_escape($hariIni) ?>" required>
                                </div>
                                <div class="col-sm-4">
                                    <label class="form-label mb-0">Tenggat (opsional)</label>
                                    <input type="date" id="pselesai" name="selesai" class="form-control form-control-sm">
                                </div>
                                <div class="col-sm-4">
                                    <label class="form-label mb-0">Tujuan (Rp)</label>
                                    <input type="number" step="any" min="0" id="ptujuan" name="tujuan" class="form-control form-control-sm" required>
                                </div>
                                <div class="col-sm-5">
                                    <label class="form-label mb-0">Target per hari (Rp)</label>
                                    <input type="number" step="any" min="0" id="pharian" name="harian" class="form-control form-control-sm" required>
                                </div>
                                <div class="col-sm-7 d-flex align-items-end">
                                    <small id="psaran" class="text-muted">Isi tenggat dan tujuan untuk melihat saran target harian.</small>
                                </div>
                                <div class="col-12">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="termasuk_tarik" value="1" id="ptarik">
                                        <label class="form-check-label small" for="ptarik">Progres menghitung semua penarikan (untuk pos yang disalurkan bertahap, mis. palestina)</label>
                                    </div>
                                </div>
                                <div class="col-sm-9">
                                    <input type="text" name="keterangan" class="form-control form-control-sm" maxlength="255" placeholder="Keterangan (opsional)">
                                </div>
                                <div class="col-sm-3">
                                    <button type="submit" class="btn btn-sm btn-primary w-100">Simpan periode</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Daftar periode -->
            <?php $idTerakhir = $periode ? (int) $periode[0]['id'] : 0; ?>
            <div class="card mb-3">
                <div class="card-body">
                    <h5 class="card-title">Periode target</h5>
                    <p class="text-muted small">Mengubah periode menggeser saldo target mundur sejak tanggal mulainya. Target per hari hanya bisa
                        diubah pada periode terakhir; untuk laju baru mulai hari ini, buat periode baru di atas.</p>
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0">
                            <thead class="table-secondary">
                                <tr>
                                    <th>Mulai</th>
                                    <th>Tenggat</th>
                                    <th class="text-end">Tujuan</th>
                                    <th class="text-end">Per hari</th>
                                    <th title="Progres menghitung semua penarikan">Tarik</th>
                                    <th>Keterangan</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($periode as $p): ?>
                                    <?php $terakhir = ((int) $p['id'] === $idTerakhir); $fp = 'pe' . (int) $p['id']; ?>
                                    <tr>
                                        <td class="text-nowrap">
                                            <form id="<?= $fp ?>" action="<?= base_url('afst/periodeedit/' . (int) $p['id']) ?>" method="POST">
                                                <input type="hidden" name="<?= $csrfN ?>" value="<?= $csrfH ?>">
                                            </form>
                                            <?= html_escape($p['mulai']) ?> <?= $terakhir ? '<span class="badge bg-primary">terakhir</span>' : '' ?>
                                        </td>
                                        <td><input form="<?= $fp ?>" type="date" name="selesai" class="form-control form-control-sm" style="min-width:135px" value="<?= html_escape($p['selesai']) ?>"></td>
                                        <td><input form="<?= $fp ?>" type="number" step="any" min="0" name="tujuan" class="form-control form-control-sm text-end" style="min-width:110px" value="<?= html_escape((string) (float) $p['target_total']) ?>" required></td>
                                        <td><input form="<?= $fp ?>" type="number" step="any" min="0" name="harian" class="form-control form-control-sm text-end" style="min-width:100px"
                                                value="<?= html_escape((string) round((float) $p['target_harian'], 6)) ?>" <?= $terakhir ? 'required' : 'readonly title="Hanya periode terakhir yang bisa diubah laju hariannya"' ?>></td>
                                        <td class="text-center"><input form="<?= $fp ?>" type="checkbox" name="termasuk_tarik" value="1" class="form-check-input" <?= $p['progres_termasuk_tarik'] ? 'checked' : '' ?>></td>
                                        <td><input form="<?= $fp ?>" type="text" name="keterangan" class="form-control form-control-sm" maxlength="255" style="min-width:160px" value="<?= html_escape($p['keterangan']) ?>"></td>
                                        <td class="text-nowrap">
                                            <button form="<?= $fp ?>" type="submit" class="btn btn-sm btn-secondary">Simpan</button>
                                            <?php if ($terakhir && count($periode) > 1): ?>
                                                <form action="<?= base_url('afst/periodehapus/' . (int) $p['id']) ?>" method="POST" class="d-inline"
                                                    onsubmit="return confirm('Hapus periode terakhir ini? Periode sebelumnya berlaku lagi sampai hari ini.');">
                                                    <input type="hidden" name="<?= $csrfN ?>" value="<?= $csrfH ?>">
                                                    <button type="submit" class="btn btn-sm btn-outline-danger">Hapus</button>
                                                </form>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                <?php if (!$periode): ?>
                                    <tr><td colspan="7" class="text-muted text-center">Belum ada periode. Buat periode target di atas.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Riwayat -->
            <div class="card mb-3">
                <div class="card-body">
                    <h5 class="card-title">Riwayat
                        <small class="text-muted fs-6">(<?= $semua ? 'semua' : (count($gerak) >= 150 ? 'terbaru, maksimal 150' : count($gerak) . ' catatan') ?>)</small>
                        <?php if (!$semua && count($gerak) >= 150): ?><a class="fs-6 ms-2" href="<?= base_url('afst/pos/' . $pos['kode'] . '/semua') ?>">tampilkan semua</a><?php endif; ?>
                    </h5>
                    <div class="table-responsive">
                        <table class="table table-sm align-middle table-hover mb-0">
                            <thead class="table-secondary">
                                <tr>
                                    <th>Tanggal</th>
                                    <th>Asal</th>
                                    <th>Keterangan</th>
                                    <th class="text-end">Nilai</th>
                                    <th class="text-end">Saldo</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($gerak as $g): ?>
                                    <?php
                                    if ($g['asal'] === 'afk') { $asal = 'AFK'; $badge = 'bg-info'; }
                                    elseif ($g['sumber'] === 'histori') { $asal = 'Excel'; $badge = 'bg-secondary'; }
                                    else { $asal = ['tarik' => 'Tarik', 'ke_emas' => 'Ke AFG', 'dari_emas' => 'Dari AFG'][$g['jenis']] ?? ucfirst($g['jenis']); $badge = 'bg-warning text-dark'; }
                                    ?>
                                    <tr>
                                        <td><?= html_escape($g['tanggal']) ?></td>
                                        <td><span class="badge <?= $badge ?>"><?= html_escape($asal) ?></span></td>
                                        <td class="small"><?= html_escape($g['keterangan']) ?></td>
                                        <td class="text-end <?= $g['nilai'] < 0 ? 'text-danger' : '' ?>"><?= $g['nilai'] > 0 ? '+' : '' ?><?= $rp($g['nilai']) ?></td>
                                        <td class="text-end"><?= $rp($g['saldo']) ?></td>
                                        <td class="text-end">
                                            <?php if ($g['asal'] === 'afst' && $g['impor'] !== null && (int) $g['impor'] === 0): ?>
                                                <form action="<?= base_url('afst/gerakhapus/' . (int) $g['ref_id']) ?>" method="POST" class="d-inline"
                                                    onsubmit="return confirm('Hapus catatan ini?');">
                                                    <input type="hidden" name="<?= $csrfN ?>" value="<?= $csrfH ?>">
                                                    <button type="submit" class="btn btn-sm btn-outline-danger py-0">Hapus</button>
                                                </form>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                <?php if (!$gerak): ?>
                                    <tr><td colspan="6" class="text-muted text-center">Belum ada riwayat.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    $(document).ready(function() {
        const saldoSkr = <?= json_encode($saldoRiil) ?>;
        // Saran target harian = (tujuan - saldo riil sekarang) / jumlah hari dari mulai sampai tenggat
        function saran() {
            const m = new Date($('#pmulai').val()), s = new Date($('#pselesai').val()), t = parseFloat($('#ptujuan').val());
            if (isNaN(m) || isNaN(s) || isNaN(t) || s < m) {
                $('#psaran').text('Isi tenggat dan tujuan untuk melihat saran target harian.').removeData('nilai');
                return;
            }
            const hari = Math.round((s - m) / 86400000) + 1;
            const h = Math.max(0, (t - saldoSkr) / hari);
            $('#psaran').data('nilai', h).html('Saran: <a href="#" id="pterapkan">Rp ' + Math.round(h).toLocaleString('id-ID') +
                '/hari</a> (' + hari + ' hari, memperhitungkan saldo sekarang)');
        }
        $('#pmulai, #pselesai, #ptujuan').on('input change', saran);
        $(document).on('click', '#pterapkan', function(e) {
            e.preventDefault();
            $('#pharian').val(Math.round($('#psaran').data('nilai')));
        });
    });
</script>
