<div class="container-fluid scrollarea">
    <?php $this->load->view('_partial/tab_modul', ['aktif' => 'afst']); ?>
    <div class="row ">
        <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
            <div class="col">
                <h1 class="h2"><?= html_escape($pos['nama']) ?> <small class="text-muted fs-6"><code><?= html_escape($pos['kode']) ?></code></small></h1>
            </div>
            <div class="col d-flex justify-content-end align-items-center gap-2 flex-wrap">
                <div class="btn-group btn-group-sm" role="group" aria-label="Rentang">
                    <button type="button" class="btn btn-outline-primary btn-rentang" data-rentang="3b">3 bulan</button>
                    <button type="button" class="btn btn-outline-primary btn-rentang" data-rentang="6b">6 bulan</button>
                    <button type="button" class="btn btn-outline-primary btn-rentang" data-rentang="12b">12 bulan</button>
                    <button type="button" class="btn btn-outline-primary btn-rentang active" data-rentang="semua">Semua</button>
                    <button type="button" class="btn btn-outline-primary btn-rentang" data-rentang="tenggat" title="Periode berjalan sampai tenggatnya (garis target diteruskan)">Sampai tenggat</button>
                </div>
                <div class="btn-group btn-group-sm" role="group" aria-label="Tampilan">
                    <button type="button" class="btn btn-outline-secondary btn-mode active" data-mode="rp">Rupiah</button>
                    <button type="button" class="btn btn-outline-secondary btn-mode" data-mode="persen">Progres %</button>
                </div>
                <?php $this->load->view('_partial/menu_modul', ['modul' => 'afst', 'aktif' => 'grafik']); ?>
                <a href="<?= base_url('afst/pos/' . $pos['kode']) ?>" class="btn btn-sm btn-outline-secondary">Detail pos</a>
            </div>
        </div>

        <div class="container-fluid mt-n5">
            <div class="card mb-3">
                <div class="card-body">
                    <dl class="row mb-0" id="ringkas">
                        <dt class="col-sm-3">Memuat...</dt>
                        <dd class="col-sm-9"></dd>
                    </dl>
                </div>
            </div>

            <div class="card mb-3">
                <div class="card-body">
                    <h6 class="card-title" id="judulUtama">Saldo riil dan saldo target</h6>
                    <p class="small text-muted mb-1" id="subJudul"></p>
                    <canvas id="utama" width="900" height="340"></canvas>
                </div>
            </div>

            <div class="card mb-3">
                <div class="card-body">
                    <h6 class="card-title" id="judulSelisih">Selisih saldo riil dan saldo target</h6>
                    <p class="small text-muted mb-1">Hijau = di atas jalur, merah = tertinggal.</p>
                    <canvas id="selisih" width="900" height="200"></canvas>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    $(document).ready(function() {
        Chart.defaults.color = getComputedStyle(document.body).color;
        Chart.defaults.borderColor = 'rgba(128,128,128,0.25)';
        const KODE = <?= json_encode($pos['kode']) ?>;
        let data = null,
            mode = 'rp',
            cUtama, cSelisih;
        const fmt = v => Math.round(v).toLocaleString('id-ID');
        const pct = v => v.toFixed(1).replace('.', ',') + '%';

        function gambar() {
            if (!data) return;
            const d = data,
                rp = (mode === 'rp');
            const fv = v => rp ? 'Rp ' + fmt(v) : pct(v);

            // titik penarikan (segitiga oranye) pada tanggal yang ada catatan penarikannya
            const seriRiil = rp ? d.riil : d.persen;
            const marker = d.labels.map((t, i) => d.tarik[t] ? seriRiil[i] : null);

            const datasets = rp ? [
                    {label: d.total ? 'Kas' : 'Saldo riil', data: d.riil, borderColor: '#0d6efd', borderWidth: 2, pointRadius: 0},
                    ...(d.total ? [{label: 'Kas + emas', data: d.total, borderColor: '#6f42c1', borderWidth: 2, pointRadius: 0}] : []),
                    {label: 'Saldo target', data: d.target, borderColor: '#6c757d', borderWidth: 2, borderDash: [6, 4], pointRadius: 0},
                    {label: 'Tujuan', data: d.tujuan, borderColor: '#198754', borderWidth: 1, borderDash: [2, 3], pointRadius: 0, stepped: true}
                ] : [
                    {label: 'Progres', data: d.persen, borderColor: '#0d6efd', borderWidth: 2, pointRadius: 0},
                    {label: 'Jalur target', data: d.persen_target, borderColor: '#6c757d', borderWidth: 2, borderDash: [6, 4], pointRadius: 0},
                    {label: '100%', data: d.labels.map(() => 100), borderColor: '#198754', borderWidth: 1, borderDash: [2, 3], pointRadius: 0}
                ];
            datasets.push({
                label: 'Penarikan',
                data: marker,
                showLine: false,
                pointRadius: 6,
                pointStyle: 'triangle',
                backgroundColor: '#fd7e14',
                borderColor: '#fd7e14'
            });

            if (cUtama) cUtama.destroy();
            cUtama = new Chart(document.getElementById('utama'), {
                type: 'line',
                data: {labels: d.labels, datasets: datasets},
                options: {
                    responsive: true,
                    animation: false,
                    interaction: {mode: 'index', intersect: false},
                    plugins: {
                        tooltip: {
                            callbacks: {
                                label: ctx => {
                                    if (ctx.parsed.y === null) return null;
                                    if (ctx.dataset.label === 'Penarikan') {
                                        const t = d.tarik[ctx.label];
                                        return t ? `Penarikan Rp ${fmt(-t.nilai)}${t.ket ? ' - ' + t.ket : ''}` : null;
                                    }
                                    return `${ctx.dataset.label}: ${fv(ctx.parsed.y)}`;
                                }
                            }
                        }
                    },
                    scales: {
                        x: {ticks: {maxTicksLimit: 10}},
                        y: {ticks: {callback: v => rp ? fmt(v) : v + '%'}}
                    }
                }
            });

            // selisih: Rupiah, atau selisih poin persen
            const sel = rp ? d.selisih : d.persen.map((v, i) => (v === null || d.persen_target[i] === null) ? null : Math.round((v - d.persen_target[i]) * 100) / 100);
            if (cSelisih) cSelisih.destroy();
            cSelisih = new Chart(document.getElementById('selisih'), {
                type: 'line',
                data: {
                    labels: d.labels,
                    datasets: [{
                        label: rp ? 'Selisih (Rp)' : 'Selisih (poin %)',
                        data: sel,
                        borderColor: '#6c757d',
                        borderWidth: 1.5,
                        pointRadius: 0,
                        fill: {target: 'origin', above: 'rgba(25,135,84,0.25)', below: 'rgba(220,53,69,0.25)'}
                    }]
                },
                options: {
                    responsive: true,
                    animation: false,
                    interaction: {mode: 'index', intersect: false},
                    plugins: {
                        legend: {display: false},
                        tooltip: {callbacks: {label: ctx => ctx.parsed.y === null ? null : (rp ? 'Selisih Rp ' + fmt(ctx.parsed.y) : 'Selisih ' + ctx.parsed.y.toFixed(1).replace('.', ',') + ' poin')}}
                    },
                    scales: {
                        x: {ticks: {maxTicksLimit: 10}},
                        y: {ticks: {callback: v => rp ? fmt(v) : v + ''}}
                    }
                }
            });

            $('#judulUtama').text(rp ? 'Saldo riil dan saldo target' : 'Progres terhadap tujuan (%)');
            $('#subJudul').text(`${d.dari} s/d ${d.sampai}` + (Object.keys(d.tarik).length ? ' - segitiga oranye = penarikan' : ''));
        }

        function ringkas(d) {
            const r = d.ringkas;
            if (!r) {
                $('#ringkas').html('<dt class="col-sm-3">-</dt><dd class="col-sm-9"></dd>');
                return;
            }
            const adaEmas = r.emas !== null && r.emas !== undefined;
            let h = `<dt class="col-sm-3">${adaEmas ? 'Saldo riil (kas)' : 'Saldo riil'}</dt><dd class="col-sm-9">Rp ${fmt(r.saldo_riil)}</dd>` +
                (adaEmas ? `<dt class="col-sm-3">Emas (AFG)</dt><dd class="col-sm-9">Rp ${fmt(r.emas)}</dd>` +
                    `<dt class="col-sm-3">Kas + emas</dt><dd class="col-sm-9"><strong>Rp ${fmt(r.total)}</strong> <small class="text-muted">- kurang dan progres dihitung dari angka ini</small></dd>` : '') +
                `<dt class="col-sm-3">Saldo target</dt><dd class="col-sm-9">Rp ${fmt(r.saldo_target)} ` +
                `<span class="${r.kurang < 0 ? 'text-danger' : 'text-success'}">(${r.kurang > 0 ? '+' : ''}${fmt(r.kurang)})</span></dd>`;
            if (r.progres !== null) h += `<dt class="col-sm-3">Progres</dt><dd class="col-sm-9">${pct(r.progres)} dari Rp ${fmt(r.tujuan)}</dd>`;
            if (r.tenggat) {
                h += `<dt class="col-sm-3">Tenggat</dt><dd class="col-sm-9">${r.tenggat} ` +
                    (r.hari_tersisa < 0 ? `<span class="badge bg-danger">lewat ${Math.abs(r.hari_tersisa)} hari</span>` : `(${r.hari_tersisa} hari lagi)`) + '</dd>';
            }
            if (r.perlu_per_hari !== null) h += `<dt class="col-sm-3">Perlu disisihkan</dt><dd class="col-sm-9">Rp ${fmt(r.perlu_per_hari)} per hari</dd>`;
            $('#ringkas').html(h);
        }

        function muat(rentang) {
            fetch(`<?= site_url('afst/grafik_data') ?>/${KODE}/${rentang}`)
                .then(r => r.json())
                .then(d => {
                    if (d.error) {
                        $('#ringkas').html(`<dt class="col-sm-3 text-danger">${d.error}</dt><dd class="col-sm-9"></dd>`);
                        return;
                    }
                    data = d;
                    ringkas(d);
                    gambar();
                })
                .catch(() => $('#ringkas').html('<dt class="col-sm-3 text-danger">Gagal memuat data grafik</dt><dd class="col-sm-9"></dd>'));
        }

        $('.btn-rentang').on('click', function() {
            $('.btn-rentang').removeClass('active');
            $(this).addClass('active');
            muat($(this).data('rentang'));
        });
        $('.btn-mode').on('click', function() {
            $('.btn-mode').removeClass('active');
            $(this).addClass('active');
            mode = $(this).data('mode');
            gambar();
        });
        muat('semua');
    });
</script>
