<?php
$rp  = fn($v) => $v === null ? '-' : number_format((float) $v, 0, ',', '.');
$tgl = fn($d) => date('d-m-Y', strtotime($d));
$csrfN = $this->security->get_csrf_token_name();
$csrfH = $this->security->get_csrf_hash();
?>
<div class="container-fluid scrollarea">
    <?php $this->load->view('_partial/tab_modul', ['aktif' => 'afg']); ?>
    <div class="row ">
        <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
            <div class="col">
                <h1 class="h2">Riwayat harga emas</h1>
            </div>
            <div class="col d-flex justify-content-end gap-2">
                <?php $this->load->view('_partial/menu_modul', ['modul' => 'afg', 'aktif' => 'harga']); ?>
            </div>
        </div>

        <div class="container-fluid mt-n5">
            <div class="card mb-3">
                <div class="card-body">
                    <h5 class="card-title">Catat / perbarui harga</h5>
                    <p class="text-muted small mb-2">Acuan Antam 1 gram, Rupiah per gram. Tanggal yang sudah ada akan diperbarui (yang terakhir menang); kolom yang dikosongkan tidak menghapus nilai lama.</p>
                    <form action="<?= base_url('afg/hargasimpan') ?>" method="POST" class="row g-2 align-items-end">
                        <input type="hidden" name="<?= $csrfN ?>" value="<?= $csrfH ?>">
                        <input type="hidden" name="kembali" value="harga">
                        <div class="col-sm-2">
                            <label class="form-label mb-0">Tanggal</label>
                            <input type="date" name="tanggal" class="form-control form-control-sm" value="<?= html_escape($hariIni) ?>" max="<?= html_escape($hariIni) ?>" required>
                        </div>
                        <div class="col-sm-2">
                            <label class="form-label mb-0">Harga jual / g</label>
                            <input type="number" step="any" min="0" name="harga_jual" class="form-control form-control-sm">
                        </div>
                        <div class="col-sm-2">
                            <label class="form-label mb-0">Harga buyback / g</label>
                            <input type="number" step="any" min="0" name="harga_buyback" class="form-control form-control-sm">
                        </div>
                        <div class="col-sm-4">
                            <label class="form-label mb-0">Catatan</label>
                            <input type="text" name="catatan" class="form-control form-control-sm" maxlength="255">
                        </div>
                        <div class="col-sm-2">
                            <button type="submit" class="btn btn-sm btn-primary w-100">Simpan</button>
                        </div>
                    </form>
                    <hr class="my-3">
                    <form action="<?= base_url('afg/hargaupdate') ?>" method="POST" class="d-flex flex-wrap gap-3 align-items-center"
                        onsubmit="var b=this.querySelector('button[type=submit]'); b.disabled=true; b.textContent='Mengambil harga...';">
                        <input type="hidden" name="<?= $csrfN ?>" value="<?= $csrfH ?>">
                        <input type="hidden" name="kembali" value="harga">
                        <button type="submit" class="btn btn-sm btn-success">Update harga dari API</button>
                        <div class="form-check mb-0">
                            <input class="form-check-input" type="checkbox" name="tambal" value="1" id="tambalH" checked>
                            <label class="form-check-label small" for="tambalH">tambal tanggal yang bolong dari riwayat API</label>
                        </div>
                        <small class="text-muted">Sumber: logam-mulia-api (proyek komunitas, bukan API resmi Antam). Butuh internet dan bisa memakan beberapa detik.
                            <?php $at = $apiTerakhir ?? null; if ($at): ?>Terakhir dari API: <strong><?= date('d-m-Y', strtotime($at['tanggal'])) ?></strong> (<?= html_escape($at['sumber']) ?>).<?php else: ?>Belum pernah memakai API.<?php endif; ?></small>
                    </form>
                </div>
            </div>

            <div class="card mb-3">
                <div class="card-body">
                    <h5 class="card-title">Semua data harga <small class="text-muted fs-6">(<?= count($harga) ?> tanggal)</small></h5>
                    <p class="small text-muted">Ubah harga jual, buyback, atau catatan, lalu klik <strong>Simpan</strong> pada barisnya. Kolom yang dikosongkan menjadi kosong
                        (minimal salah satu harga harus terisi). Tanggal tidak bisa diubah: hapus lalu catat ulang. Bila angkanya berubah, sumber data menjadi "manual".</p>
                    <div class="table-responsive">
                        <table class="table table-sm align-middle table-hover mb-0">
                            <thead class="table-secondary">
                                <tr><th>Tanggal</th><th class="text-end">Jual / g</th><th class="text-end">Buyback / g</th><th class="text-end" title="(jual - buyback) / jual">Selisih</th><th>Sumber</th><th>Catatan</th><th></th></tr>
                            </thead>
                            <tbody>
                                <?php foreach ($harga as $n => $h): ?>
                                    <?php $spread = ($h['harga_jual'] !== null && $h['harga_buyback'] !== null && (float) $h['harga_jual'] > 0) ? 100 * ((float) $h['harga_jual'] - (float) $h['harga_buyback']) / (float) $h['harga_jual'] : null; $fid = 'hg' . (int) $n; ?>
                                    <tr>
                                        <td class="text-nowrap"><?= $tgl($h['tanggal']) ?>
                                            <form id="<?= $fid ?>" action="<?= base_url('afg/hargaubah/' . $h['tanggal']) ?>" method="POST">
                                                <input type="hidden" name="<?= $csrfN ?>" value="<?= $csrfH ?>">
                                            </form>
                                        </td>
                                        <td><input form="<?= $fid ?>" type="number" step="any" min="0" name="harga_jual" class="form-control form-control-sm text-end" style="min-width:120px"
                                                value="<?= $h['harga_jual'] === null ? '' : html_escape((string) (float) $h['harga_jual']) ?>"></td>
                                        <td><input form="<?= $fid ?>" type="number" step="any" min="0" name="harga_buyback" class="form-control form-control-sm text-end" style="min-width:120px"
                                                value="<?= $h['harga_buyback'] === null ? '' : html_escape((string) (float) $h['harga_buyback']) ?>"></td>
                                        <td class="text-end text-muted"><?= $spread === null ? '-' : number_format($spread, 1, ',', '.') . '%' ?></td>
                                        <td><?= html_escape($h['sumber']) ?></td>
                                        <td><input form="<?= $fid ?>" type="text" name="catatan" maxlength="255" class="form-control form-control-sm" style="min-width:160px" value="<?= html_escape($h['catatan']) ?>"></td>
                                        <td class="text-end text-nowrap">
                                            <button form="<?= $fid ?>" type="submit" class="btn btn-sm btn-secondary py-0">Simpan</button>
                                            <form action="<?= base_url('afg/hargahapus/' . $h['tanggal']) ?>" method="POST" class="d-inline" onsubmit="return confirm('Hapus data harga tanggal ini?');">
                                                <input type="hidden" name="<?= $csrfN ?>" value="<?= $csrfH ?>">
                                                <button type="submit" class="btn btn-sm btn-outline-danger py-0">Hapus</button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                <?php if (!$harga): ?>
                                    <tr><td colspan="7" class="text-muted text-center">Belum ada data harga.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
