<?php
$rp  = fn($v) => number_format((float) $v, 0, ',', '.');
$fg  = fn($g) => rtrim(rtrim(number_format((float) $g, 3, ',', '.'), '0'), ',');
$csrfN = $this->security->get_csrf_token_name();
$csrfH = $this->security->get_csrf_hash();
$terjual = $it['tgl_jual'] !== null;
$id = (int) $it['id'];
?>
<div class="container-fluid scrollarea">
    <?php $this->load->view('_partial/tab_modul', ['aktif' => 'afg']); ?>
    <div class="row ">
        <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
            <div class="col">
                <h1 class="h2"><?= html_escape($it['merk']) ?> <?= $fg($it['gram']) ?> g <small class="text-muted fs-6">x <?= (int) $it['qty'] ?> keping</small>
                    <?= $terjual ? '<span class="badge bg-secondary fs-6">terjual</span>' : '' ?></h1>
            </div>
            <div class="col d-flex justify-content-end gap-2">
                <a href="<?= base_url('afg') ?>" class="btn btn-sm btn-outline-secondary">Kembali ke AFG</a>
            </div>
        </div>

        <div class="container-fluid mt-n5">
            <div class="card mb-3">
                <div class="card-body">
                    <h5 class="card-title">Ubah batang</h5>
                    <form action="<?= base_url('afg/batangsimpan/' . $id) ?>" method="POST" class="row g-2 align-items-end">
                        <input type="hidden" name="<?= $csrfN ?>" value="<?= $csrfH ?>">
                        <div class="col-sm-3">
                            <label class="form-label mb-0">Merek</label>
                            <input type="text" name="merk" class="form-control form-control-sm" maxlength="63" value="<?= html_escape($it['merk']) ?>" required>
                        </div>
                        <div class="col-sm-2">
                            <label class="form-label mb-0">Gram / keping</label>
                            <input type="number" step="any" min="0.001" name="gram" class="form-control form-control-sm" value="<?= html_escape($fg($it['gram'])) === '' ? '' : html_escape(rtrim(rtrim(number_format((float) $it['gram'], 3, '.', ''), '0'), '.')) ?>" required>
                        </div>
                        <div class="col-sm-2">
                            <label class="form-label mb-0">Keping</label>
                            <input type="number" min="1" max="10000" name="qty" class="form-control form-control-sm" value="<?= (int) $it['qty'] ?>" required>
                        </div>
                        <div class="col-sm-2">
                            <label class="form-label mb-0">Asal</label>
                            <select name="asal" class="form-select form-select-sm">
                                <option value="beli" <?= $it['asal'] === 'beli' ? 'selected' : '' ?>>beli</option>
                                <option value="hadiah" <?= $it['asal'] === 'hadiah' ? 'selected' : '' ?>>hadiah (pemberian)</option>
                                <option value="" <?= $it['asal'] === '' ? 'selected' : '' ?>>belum diisi</option>
                            </select>
                        </div>
                        <div class="col-sm-3">
                            <label class="form-label mb-0">Pos</label>
                            <select name="pos_kode" class="form-select form-select-sm">
                                <?php foreach ($posKode as $k): ?><option value="<?= html_escape($k) ?>" <?= $it['pos_kode'] === $k ? 'selected' : '' ?>><?= html_escape($k) ?></option><?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-sm-3">
                            <label class="form-label mb-0">Dimiliki sejak</label>
                            <input type="date" name="tgl_dapat" class="form-control form-control-sm" value="<?= html_escape($it['tgl_dapat']) ?>" max="<?= html_escape($hariIni) ?>" required>
                        </div>
                        <div class="col-sm-3 d-flex align-items-end">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="tgl_perkiraan" value="1" id="perkiraan" <?= $it['tgl_perkiraan'] ? 'checked' : '' ?>>
                                <label class="form-check-label small" for="perkiraan">tanggal masih perkiraan</label>
                            </div>
                        </div>
                        <div class="col-sm-3">
                            <label class="form-label mb-0">Harga beli total (opsional)</label>
                            <input type="number" step="any" min="0" name="harga_beli" class="form-control form-control-sm" value="<?= $it['harga_beli'] === null ? '' : html_escape((string) (float) $it['harga_beli']) ?>">
                        </div>
                        <div class="col-sm-9">
                            <label class="form-label mb-0">Catatan</label>
                            <input type="text" name="catatan" class="form-control form-control-sm" maxlength="255" value="<?= html_escape($it['catatan']) ?>">
                        </div>
                        <div class="col-sm-3">
                            <button type="submit" class="btn btn-sm btn-primary w-100">Simpan perubahan</button>
                        </div>
                    </form>
                </div>
            </div>

            <div class="card mb-3">
                <div class="card-body">
                    <?php if ($terjual): ?>
                        <h5 class="card-title">Status: terjual / dicairkan</h5>
                        <dl class="row mb-2">
                            <dt class="col-sm-3">Tanggal jual</dt><dd class="col-sm-9"><?= html_escape(date('d-m-Y', strtotime($it['tgl_jual']))) ?></dd>
                            <dt class="col-sm-3">Harga jual total</dt><dd class="col-sm-9"><?= $it['harga_jual'] === null ? '-' : 'Rp ' . $rp($it['harga_jual']) ?></dd>
                        </dl>
                        <form action="<?= base_url('afg/batangbatalterjual/' . $id) ?>" method="POST" onsubmit="return confirm('Batalkan status terjual? Batang dihitung lagi sebagai milikmu.');">
                            <input type="hidden" name="<?= $csrfN ?>" value="<?= $csrfH ?>">
                            <button type="submit" class="btn btn-sm btn-outline-warning">Batalkan status terjual</button>
                        </form>
                    <?php else: ?>
                        <h5 class="card-title">Tandai terjual / dicairkan</h5>
                        <p class="text-muted small mb-2">Hanya mengubah catatan emas (nilai berhenti dihitung sejak tanggal jual). Pencatatan uangnya ke AFK atau AFST belum otomatis; ini menyusul di tahap berikutnya.
                            Bila hanya sebagian keping yang dijual, baris dipecah dan harga beli dibagi sebanding.</p>
                        <form action="<?= base_url('afg/batangterjual/' . $id) ?>" method="POST" class="row g-2 align-items-end">
                            <input type="hidden" name="<?= $csrfN ?>" value="<?= $csrfH ?>">
                            <div class="col-sm-3">
                                <label class="form-label mb-0">Tanggal jual</label>
                                <input type="date" name="tgl_jual" class="form-control form-control-sm" value="<?= html_escape($hariIni) ?>" min="<?= html_escape($it['tgl_dapat']) ?>" max="<?= html_escape($hariIni) ?>" required>
                            </div>
                            <div class="col-sm-3">
                                <label class="form-label mb-0">Keping dijual (maks <?= (int) $it['qty'] ?>)</label>
                                <input type="number" min="1" max="<?= (int) $it['qty'] ?>" name="keping" class="form-control form-control-sm" value="<?= (int) $it['qty'] ?>" required>
                            </div>
                            <div class="col-sm-4">
                                <label class="form-label mb-0">Harga jual total (opsional)</label>
                                <input type="number" step="any" min="0" name="harga_jual" class="form-control form-control-sm">
                            </div>
                            <div class="col-sm-2">
                                <button type="submit" class="btn btn-sm btn-warning w-100" onclick="return confirm('Tandai terjual?');">Tandai terjual</button>
                            </div>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>
