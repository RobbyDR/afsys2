<?php
$rp  = fn($v) => number_format((float) $v, 0, ',', '.');
$fg  = fn($g) => rtrim(rtrim(number_format((float) $g, 3, ',', '.'), '0'), ',');
$csrfN = $this->security->get_csrf_token_name();
$csrfH = $this->security->get_csrf_hash();
$terjual = $it['tgl_jual'] !== null;
$id = (int) $it['id'];
$kunci = false;   // pembelian tercatat di AFK/AFST -> tanggal & harga beli dikunci
foreach ($trx as $t) { if ($t['jenis'] === 'beli') $kunci = true; }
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
                <?php $this->load->view('_partial/menu_modul', ['modul' => 'afg', 'aktif' => 'dashboard']); ?>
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
                            <input type="date" name="tgl_dapat" class="form-control form-control-sm" value="<?= html_escape($it['tgl_dapat']) ?>" max="<?= html_escape($hariIni) ?>" required <?= $kunci ? 'readonly title="Terkunci: pembelian tercatat di AFK/AFST"' : '' ?>>
                        </div>
                        <div class="col-sm-3 d-flex align-items-end">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="tgl_perkiraan" value="1" id="perkiraan" <?= $it['tgl_perkiraan'] ? 'checked' : '' ?>>
                                <label class="form-check-label small" for="perkiraan">tanggal masih perkiraan</label>
                            </div>
                        </div>
                        <div class="col-sm-3">
                            <label class="form-label mb-0">Harga beli total (opsional)</label>
                            <input type="number" step="any" min="0" name="harga_beli" class="form-control form-control-sm" value="<?= $it['harga_beli'] === null ? '' : html_escape((string) (float) $it['harga_beli']) ?>" <?= $kunci ? 'readonly title="Terkunci: pembelian tercatat di AFK/AFST"' : '' ?>>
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
                        <p class="text-muted small mb-2">Hanya mengubah catatan emas (nilai berhenti dihitung sejak tanggal jual). Pilih "Uang masuk ke" bila uangnya mau dicatat sekaligus di AFK atau AFST (butuh harga jual).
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
                        <?php if ($transferOk): ?>
                            <div class="col-sm-3">
                                <label class="form-label mb-0">Uang masuk ke</label>
                                <select name="lawan" class="form-select form-select-sm lawan-sel" data-target="jual">
                                    <option value="tidak">tidak dicatat di AFK/AFST</option>
                                    <option value="afk">AFK (tambah ke akun)</option>
                                    <option value="afst">AFST (tambah ke pos)</option>
                                </select>
                            </div>
                            <div class="col-sm-3 d-none" data-lawan="afk-jual">
                                <label class="form-label mb-0">Akun AFK</label>
                                <select name="akun_id" class="form-select form-select-sm">
                                    <?php foreach ($akunList as $a): ?><option value="<?= (int) $a['id'] ?>"><?= html_escape($a['nama']) ?></option><?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-sm-3 d-none" data-lawan="afst-jual">
                                <label class="form-label mb-0">Pos AFST</label>
                                <select name="pos_afst" class="form-select form-select-sm">
                                    <?php foreach ($posAfst as $p): ?><option value="<?= html_escape($p['kode']) ?>" <?= $p['kode'] === ($it['pos_kode'] ?? '') ? 'selected' : '' ?>><?= html_escape($p['kode']) ?> - <?= html_escape($p['nama']) ?></option><?php endforeach; ?>
                                </select>
                            </div>
                        <?php endif; ?>
                            <div class="col-sm-2">
                                <button type="submit" class="btn btn-sm btn-warning w-100" onclick="return confirm('Tandai terjual?');">Tandai terjual</button>
                            </div>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
            <?php if ($transferOk && $trx): ?>
                <div class="card mb-3">
                    <div class="card-body">
                        <h5 class="card-title">Catatan uang batang ini</h5>
                        <table class="table table-sm align-middle mb-0">
                            <thead class="table-secondary"><tr><th>Tanggal</th><th>Jenis</th><th class="text-end">Uang</th><th>Dompet</th><th></th></tr></thead>
                            <tbody>
                                <?php foreach ($trx as $t): ?>
                                    <tr>
                                        <td><?= html_escape(date('d-m-Y', strtotime($t['tanggal']))) ?></td>
                                        <td><?= $t['jenis'] === 'beli' ? 'Beli emas' : 'Cairkan emas' ?></td>
                                        <td class="text-end"><?= $t['jenis'] === 'beli' ? '-' : '+' ?><?= $rp($t['nilai']) ?></td>
                                        <td><?= $t['lawan'] === 'afk' ? 'AFK' : 'AFST ' . html_escape($t['pos_kode']) ?></td>
                                        <td class="text-end">
                                            <form action="<?= base_url('afg/batalcatat/' . (int) $t['id']) ?>" method="POST" class="d-inline"
                                                onsubmit="return confirm('Batalkan catatan uang ini? Sisi <?= $t['lawan'] === 'afk' ? 'AFK' : 'AFST' ?> ikut dihapus; batangnya tetap.');">
                                                <input type="hidden" name="<?= $csrfN ?>" value="<?= $csrfH ?>">
                                                <button type="submit" class="btn btn-sm btn-outline-danger">Batalkan</button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                        <?php if ($kunci): ?><p class="small text-muted mt-2 mb-0">Tanggal dimiliki dan harga beli terkunci selama catatan uang pembelian ada. Batalkan dulu bila perlu mengubahnya.</p><?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
    $(document).ready(function() {
        $('.lawan-sel').on('change', function() {
            const t = $(this).data('target');
            $('[data-lawan$="-' + t + '"]').addClass('d-none');
            $('[data-lawan="' + this.value + '-' + t + '"]').removeClass('d-none');
        });
    });
</script>
