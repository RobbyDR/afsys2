<div class="container-fluid scrollarea">
    <div class="row ">
        <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
            <div class="col">
                <h1 class="h2"><?= html_escape($judul) ?></h1>
            </div>
            <div class="col d-flex justify-content-end align-items-center gap-2 flex-wrap">
                <div class="btn-group btn-group-sm" role="group" aria-label="Rentang">
                    <button type="button" class="btn btn-outline-primary btn-rentang" data-rentang="3b">3 bulan</button>
                    <button type="button" class="btn btn-outline-primary btn-rentang" data-rentang="6b">6 bulan</button>
                    <button type="button" class="btn btn-outline-primary btn-rentang active" data-rentang="12b">12 bulan</button>
                    <button type="button" class="btn btn-outline-primary btn-rentang" data-rentang="semua">Semua</button>
                </div>
                <a href="<?= base_url('afst') ?>" class="btn btn-sm btn-outline-secondary">Dashboard Afst</a>
                <a href="<?= base_url('afst/kelola') ?>" class="btn btn-sm btn-outline-secondary">Kelola</a>
            </div>
        </div>

        <div class="container-fluid mt-n5">
            <p class="text-muted small">
                Garis biru = saldo riil, garis abu putus-putus = saldo target (jalur yang seharusnya).
                Biru di atas abu berarti lebih cepat dari rencana. Klik nama pos untuk grafik rinci.
            </p>
            <div class="row g-3">
                <?php foreach ($posList as $p): ?>
                    <div class="col-md-6 col-xl-4">
                        <div class="card h-100">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-start">
                                    <a href="<?= base_url('afst/grafik/' . $p['kode']) ?>" class="text-decoration-none">
                                        <h6 class="mb-0"><?= html_escape($p['nama']) ?> <small class="text-muted"><code><?= html_escape($p['kode']) ?></code></small></h6>
                                    </a>
                                    <span class="badge bg-secondary" id="badge-<?= html_escape($p['kode']) ?>">-</span>
                                </div>
                                <div class="small text-muted mb-1" id="info-<?= html_escape($p['kode']) ?>">memuat...</div>
                                <canvas id="c-<?= html_escape($p['kode']) ?>" height="150"></canvas>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
                <?php if (!$posList): ?>
                    <div class="col-12 text-muted">Belum ada pos aktif.</div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
    $(document).ready(function() {
        Chart.defaults.color = getComputedStyle(document.body).color;
        Chart.defaults.borderColor = 'rgba(128,128,128,0.25)';
        const charts = {};
        const fmt = v => Math.round(v).toLocaleString('id-ID');
        const pct = v => v.toFixed(1).replace('.', ',') + '%';

        function muat(rentang) {
            fetch(`<?= site_url('afst/grafik_data/semua') ?>/${rentang}`)
                .then(r => r.json())
                .then(d => {
                    if (d.error) {
                        $('[id^=info-]').text(d.error);
                        return;
                    }
                    d.pos.forEach(p => {
                        const id = 'c-' + p.kode;
                        if (charts[id]) charts[id].destroy();
                        charts[id] = new Chart(document.getElementById(id), {
                            type: 'line',
                            data: {
                                labels: d.labels,
                                datasets: [{
                                        label: p.total ? 'Kas + emas' : 'Saldo riil',
                                        data: p.total || p.riil,
                                        borderColor: '#0d6efd',
                                        borderWidth: 2,
                                        pointRadius: 0
                                    },
                                    {
                                        label: 'Saldo target',
                                        data: p.target,
                                        borderColor: '#6c757d',
                                        borderWidth: 2,
                                        borderDash: [6, 4],
                                        pointRadius: 0
                                    }
                                ]
                            },
                            options: {
                                responsive: true,
                                animation: false,
                                interaction: {
                                    mode: 'index',
                                    intersect: false
                                },
                                plugins: {
                                    legend: {
                                        display: false
                                    },
                                    tooltip: {
                                        callbacks: {
                                            label: ctx => ctx.parsed.y === null ? null : `${ctx.dataset.label}: Rp ${fmt(ctx.parsed.y)}`
                                        }
                                    }
                                },
                                scales: {
                                    x: {
                                        ticks: {
                                            maxTicksLimit: 5
                                        }
                                    },
                                    y: {
                                        ticks: {
                                            callback: v => fmt(v)
                                        }
                                    }
                                }
                            }
                        });

                        const r = p.ringkas;
                        if (r) {
                            $('#badge-' + p.kode).text(r.progres === null ? '-' : pct(r.progres))
                                .toggleClass('bg-success', r.progres !== null && r.progres >= 100)
                                .toggleClass('bg-primary', r.progres !== null && r.progres < 100)
                                .toggleClass('bg-secondary', r.progres === null);
                            $('#info-' + p.kode).html(`${r.total !== null && r.total !== undefined ? 'Kas + emas' : 'Riil'} <strong>${fmt(r.total !== null && r.total !== undefined ? r.total : r.saldo_riil)}</strong> &middot; target ${fmt(r.saldo_target)} &middot; ` +
                                `<span class="${r.kurang < 0 ? 'text-danger' : 'text-success'}">${r.kurang > 0 ? '+' : ''}${fmt(r.kurang)}</span>`);
                        } else {
                            $('#info-' + p.kode).text('-');
                        }
                    });
                })
                .catch(() => $('[id^=info-]').text('Gagal memuat data grafik'));
        }

        $('.btn-rentang').on('click', function() {
            $('.btn-rentang').removeClass('active');
            $(this).addClass('active');
            muat($(this).data('rentang'));
        });
        muat('12b');
    });
</script>
