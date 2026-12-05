<?php
$rp = fn($v) => number_format((float) $v, 0, ',', '.');
$csrfN = $this->security->get_csrf_token_name();
$csrfH = $this->security->get_csrf_hash();
?>
<div class="container-fluid scrollarea">
    <div class="row ">
        <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
            <div class="col">
                <h1 class="h2"><?= html_escape($judul) ?></h1>
            </div>
            <div class="col d-flex justify-content-end gap-2">
                <a href="<?= base_url('afst') ?>" class="btn btn-sm btn-outline-secondary">Dashboard Afst</a>
                <a href="<?= base_url('afk') ?>" class="btn btn-sm btn-outline-secondary">AFK</a>
            </div>
        </div>

        <div class="container-fluid mt-n5">
            <!-- Sinkron massal -->
            <div class="card mb-3">
                <div class="card-body">
                    <h5 class="card-title">Sinkron AFK (semua pos aktif)</h5>
                    <p class="text-muted small mb-2">
                        Mulai tanggal yang dipilih, setoran dibaca dari transaksi AFK dan catatan Excel pada/sesudah tanggal itu
                        diabaikan. Sebelum tanggal itu tetap memakai riwayat Excel. Selalu ada pratinjau sebelum diterapkan.
                    </p>
                    <div class="d-flex flex-wrap gap-2 align-items-center">
                        <input type="date" id="skSemua" class="form-control form-control-sm w-auto" value="<?= html_escape(date('Y-m-01')) ?>">
                        <button type="button" class="btn btn-sm btn-primary btn-pratinjau" data-kode="semua" data-input="#skSemua">Lihat pratinjau</button>
                        <form action="<?= base_url('afst/sinkronreset/semua') ?>" method="POST" class="d-inline"
                            onsubmit="return confirm('Matikan sinkron AFK untuk SEMUA pos? Setoran dari AFK tidak dibaca lagi (hanya riwayat Excel).');">
                            <input type="hidden" name="<?= $csrfN ?>" value="<?= $csrfH ?>">
                            <button type="submit" class="btn btn-sm btn-outline-warning">Matikan untuk semua</button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Daftar pos -->
            <div class="card mb-3">
                <div class="card-body">
                    <h5 class="card-title">Pos</h5>
                    <div class="table-responsive">
                        <table class="table table-sm align-middle table-hover mb-0">
                            <thead class="table-secondary">
                                <tr>
                                    <th>Kode</th>
                                    <th>Nama</th>
                                    <th>Bagian</th>
                                    <th>Kategori AFK</th>
                                    <th>Urutan</th>
                                    <th class="text-end">Saldo</th>
                                    <th>Sinkron AFK</th>
                                    <th>Status</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($daftar as $p): ?>
                                    <?php $fid = 'posedit' . (int) $p['id']; ?>
                                    <tr class="<?= $p['aktif'] ? '' : 'text-muted' ?>">
                                        <td><a href="<?= base_url('afst/pos/' . $p['kode']) ?>"><code><?= html_escape($p['kode']) ?></code></a></td>
                                        <td>
                                            <form id="<?= $fid ?>" action="<?= base_url('afst/posedit/' . (int) $p['id']) ?>" method="POST">
                                                <input type="hidden" name="<?= $csrfN ?>" value="<?= $csrfH ?>">
                                            </form>
                                            <input form="<?= $fid ?>" type="text" name="nama" class="form-control form-control-sm" maxlength="63" value="<?= html_escape($p['nama']) ?>" required>
                                        </td>
                                        <td style="width:120px">
                                            <select form="<?= $fid ?>" name="bagian" class="form-select form-select-sm">
                                                <option value="sedekah" <?= $p['bagian'] === 'sedekah' ? 'selected' : '' ?>>sedekah</option>
                                                <option value="tabungan" <?= $p['bagian'] === 'tabungan' ? 'selected' : '' ?>>tabungan</option>
                                            </select>
                                        </td>
                                        <td class="small">
                                            <?= html_escape($p['cat_kode'] ?? '?') ?> - <?= html_escape($p['cat_nama'] ?? '') ?><br>
                                            <span class="text-muted"><?= $p['butuh_kode'] ? 'kode di awal deskripsi' : 'semua transaksi kategori' ?></span>
                                        </td>
                                        <td style="width:90px"><input form="<?= $fid ?>" type="number" name="urutan" class="form-control form-control-sm" min="0" max="9999" value="<?= (int) $p['urutan'] ?>" required></td>
                                        <td class="text-end"><?= $rp($p['saldo']) ?></td>
                                        <td class="small text-nowrap">
                                            <?php if ($p['sinkron_mulai']): ?>
                                                sejak <strong><?= html_escape($p['sinkron_mulai']) ?></strong>
                                                <form action="<?= base_url('afst/sinkronreset/' . $p['kode']) ?>" method="POST" class="d-inline"
                                                    onsubmit="return confirm('Matikan sinkron AFK untuk pos ini? Setoran dari AFK tidak dibaca lagi.');">
                                                    <input type="hidden" name="<?= $csrfN ?>" value="<?= $csrfH ?>">
                                                    <button type="submit" class="btn btn-link btn-sm p-0 text-warning" title="Kembali ke riwayat Excel saja">matikan</button>
                                                </form>
                                            <?php else: ?>
                                                <span class="text-muted">Excel saja</span>
                                            <?php endif; ?>
                                            <div class="d-flex gap-1 mt-1">
                                                <input type="date" id="sk<?= (int) $p['id'] ?>" class="form-control form-control-sm" style="max-width:140px" value="<?= html_escape($p['sinkron_mulai'] ?: date('Y-m-01')) ?>">
                                                <button type="button" class="btn btn-sm btn-outline-primary btn-pratinjau" data-kode="<?= html_escape($p['kode']) ?>" data-input="#sk<?= (int) $p['id'] ?>">Atur</button>
                                            </div>
                                        </td>
                                        <td><span class="badge <?= $p['aktif'] ? 'bg-success' : 'bg-secondary' ?>"><?= $p['aktif'] ? 'aktif' : 'nonaktif' ?></span></td>
                                        <td class="text-nowrap">
                                            <button form="<?= $fid ?>" type="submit" class="btn btn-sm btn-secondary">Simpan</button>
                                            <form action="<?= base_url('afst/posaktif/' . (int) $p['id']) ?>" method="POST" class="d-inline"
                                                onsubmit="return confirm('<?= $p['aktif'] ? 'Nonaktifkan pos ini? Disembunyikan dari dashboard, saldonya tetap dihitung di Kas Afst.' : 'Aktifkan kembali pos ini?' ?>');">
                                                <input type="hidden" name="<?= $csrfN ?>" value="<?= $csrfH ?>">
                                                <input type="hidden" name="aktif" value="<?= $p['aktif'] ? '0' : '1' ?>">
                                                <button type="submit" class="btn btn-sm <?= $p['aktif'] ? 'btn-outline-warning' : 'btn-outline-success' ?>"><?= $p['aktif'] ? 'Nonaktifkan' : 'Aktifkan' ?></button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <p class="text-muted small mt-2 mb-0">Kode, kategori AFK, dan cara baca (kode di awal / semua transaksi kategori) tidak bisa diubah dari sini karena menggeser saldo secara diam-diam.
                        Pos tidak bisa dihapus, hanya dinonaktifkan, supaya riwayatnya utuh.</p>
                </div>
            </div>

            <!-- Tambah pos -->
            <div class="card mb-3">
                <div class="card-body">
                    <h5 class="card-title">Tambah pos</h5>
                    <form action="<?= base_url('afst/postambah') ?>" method="POST" class="row g-2 align-items-end">
                        <input type="hidden" name="<?= $csrfN ?>" value="<?= $csrfH ?>">
                        <div class="col-sm-2">
                            <label class="form-label mb-0">Kode <span class="text-danger">*</span></label>
                            <input type="text" name="kode" class="form-control form-control-sm" maxlength="15" pattern="[a-z][a-z0-9]{1,14}" placeholder="mis. dnx" title="Huruf kecil/angka, diawali huruf, 2-15 karakter. Tidak bisa diubah setelah dibuat." required>
                        </div>
                        <div class="col-sm-3">
                            <label class="form-label mb-0">Nama <span class="text-danger">*</span></label>
                            <input type="text" name="nama" class="form-control form-control-sm" maxlength="63" placeholder="mis. Tabungan Nikah" required>
                        </div>
                        <div class="col-sm-2">
                            <label class="form-label mb-0">Bagian</label>
                            <select name="bagian" class="form-select form-select-sm">
                                <option value="tabungan">tabungan</option>
                                <option value="sedekah">sedekah</option>
                            </select>
                        </div>
                        <div class="col-sm-3">
                            <label class="form-label mb-0">Kategori AFK</label>
                            <select name="catid" class="form-select form-select-sm" required>
                                <?php foreach ($kategori as $c): ?>
                                    <option value="<?= (int) $c['id'] ?>" <?= ((int) $c['id'] === (int) $catTransfer) ? 'disabled' : '' ?>>
                                        <?= html_escape($c['cat'] . ' - ' . $c['deskripsi']) ?><?= ((int) $c['id'] === (int) $catTransfer) ? ' (Transfer Afst)' : '' ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-sm-1">
                            <label class="form-label mb-0">Urutan</label>
                            <input type="number" name="urutan" class="form-control form-control-sm" min="0" max="9999" value="<?= (int) $urutanBerikut ?>">
                        </div>
                        <div class="col-sm-1">
                            <button type="submit" class="btn btn-sm btn-primary w-100">Tambah</button>
                        </div>
                        <div class="col-12">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="butuh_kode" value="1" id="butuhKode" checked>
                                <label class="form-check-label small" for="butuhKode">
                                    Butuh kode di awal deskripsi (untuk kategori yang dipakai bersama, mis. 517: <code>qx</code>, <code>px</code>, <code>sx</code>).
                                    Hilangkan centang hanya bila kategori itu milik pos ini saja: semua transaksinya akan dibaca.
                                </label>
                            </div>
                        </div>
                    </form>
                    <p class="text-muted small mt-2 mb-0">Setelah pos dibuat, atur periode targetnya di halaman pos. Satu kategori tidak bisa dibagi dengan pos yang membaca semua transaksi kategorinya.</p>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    $(document).ready(function() {
        $('.btn-pratinjau').on('click', function() {
            const tgl = $($(this).data('input')).val();
            if (!tgl) return;
            window.location.href = '<?= base_url('afst/sinkron') ?>/' + $(this).data('kode') + '/' + tgl;
        });
    });
</script>
