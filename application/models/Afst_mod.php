<?php

// Model Afst (Alfatih Family Sedekah & Tabungan).
// Semua saldo DIHITUNG dari tabel gerak (view vw_afst_gerak), tidak ada saldo yang disimpan.
class Afst_mod extends CI_Model
{
    // Tabel/view Afst sudah dipasang? (supaya dashboard AFK tidak error sebelum SQL dijalankan)
    public function afsttersedia()
    {
        return $this->db->table_exists('tbl_afstpos') && $this->db->table_exists('vw_afst_gerak');
    }

    // Posisi semua pos aktif pada tanggal $tgl (query S di afst_03_saldo_dan_cek.sql).
    //   saldo_riil / saldo_target / kurang / progres_persen / perlu_per_hari lihat komentar di file itu.
    // AFG (emas) opsional: Afg_mod bila filenya ada dan tabelnya terpasang, selain itu null.
    private function _afg()
    {
        static $m = null, $dicek = false;
        if (!$dicek) {
            $dicek = true;
            if (file_exists(APPPATH . 'models/Afg_mod.php') && $this->db->table_exists('tbl_afg_item') && $this->db->table_exists('tbl_afg_harga')) {
                $this->load->model('Afg_mod');
                $m = $this->Afg_mod;
            }
        }
        return $m;
    }

    // Emas berlabel pos pada tanggal $tgl: [kode => ['gram', 'nilai']] (kosong bila AFG tidak ada).
    public function afstemaspos($tgl)
    {
        $a = $this->_afg();
        if (!$a) return [];
        $r = $a->afgnilaipos($tgl);
        unset($r['umum']);                     // 'umum' bukan pos AFST
        return $r;
    }

    // Nilai emas seluruhnya (termasuk 'umum') pada $tgl: ['gram', 'nilai'|null]; null bila tidak ada emas sama sekali.
    public function afstemasinfo($tgl)
    {
        $a = $this->_afg();
        if (!$a) return null;
        $semua = $a->afgnilaipos($tgl);
        if (!$semua) return null;
        $gram = 0.0; $nilai = 0.0; $adaHarga = true;
        foreach ($semua as $e) {
            $gram += $e['gram'];
            if ($e['nilai'] === null) $adaHarga = false; else $nilai += $e['nilai'];
        }
        return $gram > 0 ? ['gram' => $gram, 'nilai' => $adaHarga ? $nilai : null] : null;
    }

    // Deret nilai emas satu pos untuk daftar tanggal (lihat Afg_mod::afgnilaiposseri); null bila tidak ada.
    public function afstemasseri($kode, array $tanggalList)
    {
        $a = $this->_afg();
        return $a ? $a->afgnilaiposseri($kode, $tanggalList) : null;
    }

    public function afstgetposisi($tgl)
    {
        $this->db->query("SET @tgl = ?", [$tgl]);
        $rows = $this->db->query("
            SELECT p.id AS pos_id, p.urutan, p.kode, p.nama, p.bagian,
                   ROUND(IFNULL(g.riil, 0), 2)                                                 AS saldo_riil,
                   ROUND(IFNULL(k.kumulatif, 0) + IFNULL(g.tarik, 0), 2)                       AS saldo_target,
                   ROUND(IFNULL(g.riil, 0) - (IFNULL(k.kumulatif, 0) + IFNULL(g.tarik, 0)), 2) AS kurang,
                   pr.target_total                                                             AS tujuan,
                   ROUND(100 * (IFNULL(g.riil, 0) - IF(pr.progres_termasuk_tarik = 1, IFNULL(g.tarik, 0), 0))
                         / NULLIF(pr.target_total, 0), 2)                                      AS progres_persen,
                   pr.selesai                                                                  AS tenggat,
                   DATEDIFF(pr.selesai, @tgl)                                                  AS hari_tersisa,
                   CASE WHEN pr.selesai IS NOT NULL AND DATEDIFF(pr.selesai, @tgl) > 0
                        THEN ROUND(GREATEST(pr.target_total - IFNULL(g.riil, 0), 0) / DATEDIFF(pr.selesai, @tgl), 2)
                   END                                                                         AS perlu_per_hari,
                   ROUND(IFNULL(g.tarik, 0), 2)                                                AS tarik_nilai,
                   IFNULL(pr.progres_termasuk_tarik, 0)                                        AS flag_tarik
            FROM tbl_afstpos p
            LEFT JOIN (
                SELECT pos_id, SUM(nilai) AS riil, SUM(CASE WHEN jenis = 'tarik' THEN nilai ELSE 0 END) AS tarik
                FROM vw_afst_gerak WHERE tanggal <= @tgl GROUP BY pos_id
            ) g ON g.pos_id = p.id
            LEFT JOIN (
                SELECT pos_id, SUM(GREATEST(0, DATEDIFF(LEAST(@tgl, akhir), mulai) + 1) * target_harian) AS kumulatif
                FROM vw_afst_periode GROUP BY pos_id
            ) k ON k.pos_id = p.id
            LEFT JOIN vw_afst_periode pr ON pr.pos_id = p.id AND pr.mulai <= @tgl AND @tgl <= pr.akhir
            WHERE p.aktif = 1
            ORDER BY p.urutan
        ")->result_array();

        // Emas berlabel pos: kurang, progres, dan "perlu per hari" dihitung dari KAS + EMAS. saldo_riil tetap kas saja.
        // Bila pos tidak punya emas, semua angka sama persis seperti sebelumnya.
        $emas = $this->afstemaspos($tgl);
        foreach ($rows as &$r) {
            $r['emas'] = null; $r['emas_gram'] = null; $r['total'] = null; $r['emas_tanpa_harga'] = false;
            $e = $emas[$r['kode']] ?? null;
            if ($e === null) continue;
            $r['emas_gram'] = $e['gram'];
            if ($e['nilai'] === null) { $r['emas_tanpa_harga'] = true; continue; }       // ada emas, belum ada harga buyback: tidak dinilai
            $r['emas'] = round($e['nilai'], 2);
            $total = (float) $r['saldo_riil'] + $r['emas'];
            $r['total'] = round($total, 2);
            $r['kurang'] = round($total - (float) $r['saldo_target'], 2);
            if ($r['tujuan'] !== null && (float) $r['tujuan'] > 0) {
                $r['progres_persen'] = round(100 * ($total - ((int) $r['flag_tarik'] === 1 ? (float) $r['tarik_nilai'] : 0)) / (float) $r['tujuan'], 2);
                if ($r['tenggat'] !== null && (int) $r['hari_tersisa'] > 0) {
                    $r['perlu_per_hari'] = round(max((float) $r['tujuan'] - $total, 0) / (int) $r['hari_tersisa'], 2);
                }
            }
        }
        unset($r);
        return $rows;
    }

    // Total kas semua pos (termasuk pos nonaktif) sampai tanggal $tgl (default hari ini).
    public function afstkasriil($tgl = null)
    {
        if ($tgl === null) $tgl = date('Y-m-d');
        $row = $this->db->query("SELECT IFNULL(SUM(nilai), 0) AS total FROM vw_afst_gerak WHERE tanggal <= ?", [$tgl])->row_array();
        return (float) $row['total'];
    }

    public function afstgetpos($kode)
    {
        return $this->db->get_where('tbl_afstpos', ['kode' => $kode])->row_array();
    }

    public function afstgetperiode($posId)
    {
        return $this->db->order_by('mulai', 'DESC')->get_where('tbl_afstpos_target', ['pos_id' => (int) $posId])->result_array();
    }

    // Riwayat gerak satu pos (terbaru di atas) + saldo kumulatif setelah tiap baris.
    // asal: 'afk' = dibaca dari transaksi AFK, 'afst' = dicatat di Afst (histori Excel / langsung).
    // $limit = null -> semua. (CONVERT: collation tabel AFK lama bisa berbeda dengan tabel Afst.)
    public function afstgetgerak($posId, $limit = 150)
    {
        $sql = "
            SELECT g.tanggal, g.asal, g.jenis, g.sumber, g.nilai, g.ref_id,
                   a.impor AS impor,
                   CONVERT(CASE WHEN g.asal = 'afk' THEN m.deskripsi ELSE a.keterangan END USING utf8mb4) COLLATE utf8mb4_general_ci AS keterangan,
                   SUM(g.nilai) OVER (ORDER BY g.tanggal, g.asal, g.ref_id) AS saldo
            FROM vw_afst_gerak g
            LEFT JOIN tbl_afkmain m ON g.asal = 'afk'  AND m.id = g.ref_id
            LEFT JOIN tbl_afstmain a ON g.asal = 'afst' AND a.id = g.ref_id
            WHERE g.pos_id = ?
            ORDER BY g.tanggal DESC, g.asal DESC, g.ref_id DESC";
        if ($limit !== null) $sql .= " LIMIT " . (int) $limit;
        return $this->db->query($sql, [(int) $posId])->result_array();
    }

    // Catat pemakaian dana (mis. beli kambing). Jumlah dimasukkan positif, disimpan negatif.
    // Mengurangi saldo riil DAN saldo target, tidak ada padanannya di AFK.
    public function afsttambahtarik($posId, $tanggal, $jumlah, $keterangan)
    {
        return $this->db->insert('tbl_afstmain', [
            'tanggal'    => $tanggal,
            'pos_id'     => (int) $posId,
            'jenis'      => 'tarik',
            'nilai'      => -abs((float) $jumlah),
            'sumber'     => 'langsung',
            'keterangan' => $keterangan,
            'impor'      => 0,
        ]);
    }

    public function afstgetgerakbyid($id)
    {
        return $this->db->get_where('tbl_afstmain', ['id' => (int) $id])->row_array();
    }

    // Hanya gerak yang dicatat sendiri di aplikasi (impor = 0) yang boleh dihapus;
    // hasil impor Excel dan transaksi AFK tidak bisa dihapus dari sini.
    // Gerak AFST yang dicatat dari AFG (beli/cairkan emas) hanya boleh dibatalkan lewat AFG.
    public function afstgerakterkaitafg($id)
    {
        return $this->db->table_exists('tbl_afg_transaksi')
            && $this->db->where('afst_main_id', (int) $id)->count_all_results('tbl_afg_transaksi') > 0;
    }

    public function afsthapusgerak($id)
    {
        $this->db->where(['id' => (int) $id, 'impor' => 0])->delete('tbl_afstmain');
        return $this->db->affected_rows();
    }

    public function afstperiodeterakhir($posId)
    {
        return $this->db->order_by('mulai', 'DESC')->limit(1)->get_where('tbl_afstpos_target', ['pos_id' => (int) $posId])->row_array();
    }

    public function afstperiodetambah($posId, $mulai, $selesai, $tujuan, $harian, $termasukTarik, $keterangan)
    {
        return $this->db->insert('tbl_afstpos_target', [
            'pos_id'                 => (int) $posId,
            'mulai'                  => $mulai,
            'selesai'                => $selesai ?: null,
            'target_total'           => (float) $tujuan,
            'target_harian'          => (float) $harian,
            'progres_termasuk_tarik' => $termasukTarik ? 1 : 0,
            'keterangan'             => $keterangan,
        ]);
    }

    // =====================================================================
    // KELOLA POS, PERIODE, DAN SINKRON AFK
    // =====================================================================

    // Semua pos (juga yang nonaktif) + kategori AFK-nya + saldo per hari ini.
    public function afstgetsemuapos()
    {
        return $this->db->query("
            SELECT p.*, c.cat AS cat_kode, c.deskripsi AS cat_nama,
                   (SELECT ROUND(IFNULL(SUM(g.nilai), 0), 2) FROM vw_afst_gerak g
                     WHERE g.pos_id = p.id AND g.tanggal <= CURDATE()) AS saldo
            FROM tbl_afstpos p
            LEFT JOIN tbl_afkcat c ON c.id = p.catid
            ORDER BY p.urutan, p.id
        ")->result_array();
    }

    public function afstgetposbyid($id)
    {
        return $this->db->get_where('tbl_afstpos', ['id' => (int) $id])->row_array();
    }

    public function afstgetkategori()
    {
        return $this->db->order_by('cat')->get('tbl_afkcat')->result_array();
    }

    public function afstkategoriada($id)
    {
        return (bool) $this->db->get_where('tbl_afkcat', ['id' => (int) $id])->row_array();
    }

    // id kategori "Transfer Afst" di AFK (null bila belum ada).
    public function afstcatidtransfer()
    {
        $r = $this->db->get_where('tbl_afstset', ['kunci' => 'catid_transfer'])->row_array();
        return $r ? (int) $r['nilai'] : null;
    }

    public function afstposkodeada($kode)
    {
        return $this->db->where('kode', $kode)->count_all_results('tbl_afstpos') > 0;
    }

    // Pos lain yang memakai kategori AFK yang sama.
    public function afstposdicatid($catid, $kecualiId = null)
    {
        $this->db->where('catid', (int) $catid);
        if ($kecualiId !== null) $this->db->where('id <>', (int) $kecualiId);
        return $this->db->get('tbl_afstpos')->result_array();
    }

    public function afstposurutanberikut()
    {
        $r = $this->db->select_max('urutan', 'maks')->get('tbl_afstpos')->row_array();
        return (int) ($r['maks'] ?? 0) + 1;
    }

    public function afstpostambah($kode, $nama, $bagian, $catid, $butuhKode, $urutan)
    {
        $ok = $this->db->insert('tbl_afstpos', [
            'kode'       => $kode,
            'nama'       => $nama,
            'bagian'     => $bagian,
            'catid'      => (int) $catid,
            'butuh_kode' => $butuhKode ? 1 : 0,
            'urutan'     => (int) $urutan,
            'aktif'      => 1,
        ]);
        return $ok ? $this->db->insert_id() : 0;
    }

    public function afstposedit($id, $nama, $bagian, $urutan)
    {
        $this->db->where('id', (int) $id);
        return $this->db->update('tbl_afstpos', ['nama' => $nama, 'bagian' => $bagian, 'urutan' => (int) $urutan]);
    }

    public function afstposaktif($id, $aktif)
    {
        $this->db->where('id', (int) $id);
        return $this->db->update('tbl_afstpos', ['aktif' => $aktif ? 1 : 0]);
    }

    // ---- periode ----
    public function afstgetperiodebyid($id)
    {
        return $this->db->get_where('tbl_afstpos_target', ['id' => (int) $id])->row_array();
    }

    public function afstjumlahperiode($posId)
    {
        return $this->db->where('pos_id', (int) $posId)->count_all_results('tbl_afstpos_target');
    }

    // $harian = null -> target_harian tidak diubah.
    public function afstperiodeedit($id, $selesai, $tujuan, $harian, $termasukTarik, $keterangan)
    {
        $data = [
            'selesai'                => $selesai ?: null,
            'target_total'           => (float) $tujuan,
            'progres_termasuk_tarik' => $termasukTarik ? 1 : 0,
            'keterangan'             => $keterangan,
        ];
        if ($harian !== null) $data['target_harian'] = (float) $harian;
        $this->db->where('id', (int) $id);
        return $this->db->update('tbl_afstpos_target', $data);
    }

    public function afstperiodehapus($id)
    {
        $this->db->where('id', (int) $id)->delete('tbl_afstpos_target');
        return $this->db->affected_rows();
    }

    // ---- sinkron_mulai ----
    // Pratinjau akibat mengganti sinkron_mulai satu pos menjadi $tgl (sampai hari ini):
    //   saldo_sekarang : saldo riil dengan pengaturan sekarang
    //   saldo_baru     : saldo riil bila sinkron_mulai = $tgl
    //                    (histori Excel >= $tgl diabaikan, transaksi AFK >= $tgl dibaca)
    //   bulan          : per bulan sejak $tgl: jumlah di Excel vs di AFK (selisih <> 0 = belum sama)
    public function afstsinkronpreview($posId, $tgl)
    {
        $posId = (int) $posId;
        $sekarang = $this->db->query(
            "SELECT IFNULL(SUM(nilai), 0) AS v FROM vw_afst_gerak WHERE pos_id = ? AND tanggal <= CURDATE()",
            [$posId]
        )->row_array();

        $baru = $this->db->query("
            SELECT IFNULL((SELECT SUM(a.nilai) FROM tbl_afstmain a
                            WHERE a.pos_id = ? AND a.tanggal <= CURDATE() AND (a.sumber = 'langsung' OR a.tanggal < ?)), 0)
                 + IFNULL((SELECT SUM(v.nilai) FROM vw_afst_afk_semua v
                            WHERE v.pos_id = ? AND v.tanggal <= CURDATE() AND v.tanggal >= ?), 0) AS v
        ", [$posId, $tgl, $posId, $tgl])->row_array();

        $bulan = $this->db->query("
            SELECT x.bulan, ROUND(SUM(x.excel), 2) AS excel, ROUND(SUM(x.afk), 2) AS afk,
                   ROUND(SUM(x.afk) - SUM(x.excel), 2) AS selisih
            FROM (
                SELECT DATE_FORMAT(a.tanggal, '%Y-%m') AS bulan, a.nilai AS excel, 0 AS afk
                FROM tbl_afstmain a
                WHERE a.pos_id = ? AND a.impor = 1 AND a.sumber = 'histori' AND a.tanggal >= ? AND a.tanggal <= CURDATE()
                UNION ALL
                SELECT DATE_FORMAT(v.tanggal, '%Y-%m'), 0, v.nilai
                FROM vw_afst_afk_semua v
                WHERE v.pos_id = ? AND v.tanggal >= ? AND v.tanggal <= CURDATE()
            ) x
            GROUP BY x.bulan ORDER BY x.bulan
        ", [$posId, $tgl, $posId, $tgl])->result_array();

        $adaSelisih = false;
        foreach ($bulan as $b) if (abs((float) $b['selisih']) > 0.004) $adaSelisih = true;

        return [
            'saldo_sekarang' => (float) $sekarang['v'],
            'saldo_baru'     => (float) $baru['v'],
            'selisih'        => (float) $baru['v'] - (float) $sekarang['v'],
            'bulan'          => $bulan,
            'ada_selisih'    => $adaSelisih,
        ];
    }

    // $tgl = null -> kembali ke "hanya riwayat Excel".
    public function afstsinkronatur($posId, $tgl)
    {
        $this->db->where('id', (int) $posId);
        return $this->db->update('tbl_afstpos', ['sinkron_mulai' => $tgl ?: null]);
    }

    // =====================================================================
    // DATA GRAFIK
    // =====================================================================

    // Deret waktu satu pos untuk grafik: saldo riil, saldo target, tujuan, selisih, progres.
    // Dihitung di PHP dari gerak + periode dengan rumus yang sama seperti query posisi:
    //   riil(d)   = jumlah semua gerak sampai d                       (null bila d sesudah hari ini)
    //   target(d) = sum( hari berlaku x target_harian per periode ) + penarikan s.d. d
    //   progres   = (riil - [penarikan bila periode itu progres_termasuk_tarik]) / tujuan
    // $dari/$sampai 'Y-m-d' (boleh sesudah hari ini: garis target tetap berjalan, riil kosong).
    // Titik dijarangkan agar tidak lebih dari ~$maksTitik; tanggal penarikan & hari ini selalu ikut.
    public function afstserie($posId, $dari, $sampai, $maksTitik = 220, $sertakanEvent = true, $posKodeEmas = null)
    {
        $hari = function ($d) { return intdiv(strtotime($d . ' 00:00:00 UTC'), 86400); };
        $tgl  = function ($n) { return gmdate('Y-m-d', $n * 86400); };

        $periode = $this->db->order_by('mulai', 'ASC')->get_where('tbl_afstpos_target', ['pos_id' => (int) $posId])->result_array();
        $gerak = $this->db->query("
            SELECT g.tanggal, g.nilai, g.jenis, a.keterangan
            FROM vw_afst_gerak g
            LEFT JOIN tbl_afstmain a ON g.asal = 'afst' AND a.id = g.ref_id
            WHERE g.pos_id = ? ORDER BY g.tanggal, g.asal, g.ref_id", [(int) $posId])->result_array();

        // periode -> [mulaiHari, akhirHari, harian, tujuan, flag]
        $per = [];
        foreach ($periode as $i => $p) {
            $akhir = isset($periode[$i + 1]) ? $hari($periode[$i + 1]['mulai']) - 1 : PHP_INT_MAX;
            $per[] = [$hari($p['mulai']), $akhir, (float) $p['target_harian'], (float) $p['target_total'], (int) $p['progres_termasuk_tarik']];
        }
        $mulaiPos = $per ? $per[0][0] : null;

        $awal = $hari($dari);
        $akhir = $hari($sampai);
        if ($akhir < $awal) $akhir = $awal;
        $hariIni = $hari(date('Y-m-d'));

        // tanggal contoh
        $n = $akhir - $awal + 1;
        $langkah = max(1, (int) ceil($n / max(1, $maksTitik)));
        $tanggal = [];
        for ($d = $awal; $d <= $akhir; $d += $langkah) $tanggal[$d] = true;
        $tanggal[$akhir] = true;
        if ($hariIni >= $awal && $hariIni <= $akhir) $tanggal[$hariIni] = true;
        $tarikMap = [];
        if ($sertakanEvent) {
            foreach ($gerak as $g) {
                if ($g['jenis'] !== 'tarik') continue;
                $dg = $hari($g['tanggal']);
                if ($dg >= $awal && $dg <= $akhir) {
                    $tanggal[$dg] = true;
                    $k = $g['tanggal'];
                    if (!isset($tarikMap[$k])) $tarikMap[$k] = ['nilai' => 0.0, 'ket' => ''];
                    $tarikMap[$k]['nilai'] += (float) $g['nilai'];
                    if ($g['keterangan'] !== null && $g['keterangan'] !== '') {
                        $tarikMap[$k]['ket'] .= ($tarikMap[$k]['ket'] !== '' ? '; ' : '') . $g['keterangan'];
                    }
                }
            }
        }
        $daftar = array_keys($tanggal);
        sort($daftar);

        // gerak per hari (urut), untuk jumlah kumulatif
        $gh = [];
        foreach ($gerak as $g) $gh[] = [$hari($g['tanggal']), (float) $g['nilai'], $g['jenis']];

        $out = ['labels' => [], 'riil' => [], 'target' => [], 'tujuan' => [], 'selisih' => [], 'persen' => [], 'persen_target' => [], 'tarik' => $tarikMap];

        // Emas berlabel pos ini (AFG): bila ada, selisih & progres dihitung dari kas + emas; riil tetap kas saja.
        $emasArr = $posKodeEmas !== null ? $this->afstemasseri($posKodeEmas, array_map($tgl, $daftar)) : null;
        if ($emasArr !== null) { $out['emas'] = []; $out['total'] = []; }

        $i = 0; $riil = 0.0; $tarik = 0.0;
        foreach ($daftar as $ki => $d) {
            while ($i < count($gh) && $gh[$i][0] <= $d) {
                $riil += $gh[$i][1];
                if ($gh[$i][2] === 'tarik') $tarik += $gh[$i][1];
                $i++;
            }
            $out['labels'][] = $tgl($d);

            if ($mulaiPos !== null && $d < $mulaiPos) {      // sebelum pos dimulai
                foreach (['riil', 'target', 'tujuan', 'selisih', 'persen', 'persen_target'] as $f) $out[$f][] = null;
                if ($emasArr !== null) { $out['emas'][] = null; $out['total'][] = null; }
                continue;
            }

            $kum = 0.0; $aktif = null;
            foreach ($per as $p) {
                $kum += max(0, min($d, $p[1]) - $p[0] + 1) * $p[2];
                if ($p[0] <= $d && $d <= $p[1]) $aktif = $p;
            }
            $target = $kum + $tarik;
            $punyaRiil = ($d <= $hariIni);
            $tujuan = ($aktif && $aktif[3] > 0) ? $aktif[3] : null;

            $out['riil'][]    = $punyaRiil ? round($riil, 2) : null;
            $out['target'][]  = round($target, 2);
            $out['tujuan'][]  = $tujuan;
            if ($emasArr !== null) {
                $e = $emasArr[$ki];                                   // null = ada emas tetapi belum ada harga buyback
                $tot = $punyaRiil ? $riil + ($e ?? 0.0) : null;
                $out['emas'][]    = ($punyaRiil && $e !== null) ? round($e, 2) : null;
                $out['total'][]   = $tot === null ? null : round($tot, 2);
                $out['selisih'][] = $tot === null ? null : round($tot - $target, 2);
                $out['persen'][]  = ($tot !== null && $tujuan) ? round(100 * ($tot - ($aktif[4] ? $tarik : 0)) / $tujuan, 2) : null;
            } else {
                $out['selisih'][] = $punyaRiil ? round($riil - $target, 2) : null;
                $out['persen'][]  = ($punyaRiil && $tujuan) ? round(100 * ($riil - ($aktif[4] ? $tarik : 0)) / $tujuan, 2) : null;
            }
            $out['persen_target'][] = $tujuan ? round(100 * $target / $tujuan, 2) : null;
        }
        return $out;
    }

    // Awal pos = tanggal mulai periode pertama (null bila belum punya periode).
    public function afstmulaipos($posId)
    {
        $r = $this->db->select_min('mulai', 'm')->where('pos_id', (int) $posId)->get('tbl_afstpos_target')->row_array();
        return $r['m'] ?? null;
    }

    // Periode yang berlaku pada tanggal $tgl (atau null).
    public function afstperiodepada($posId, $tgl)
    {
        $semua = $this->db->order_by('mulai', 'ASC')->get_where('tbl_afstpos_target', ['pos_id' => (int) $posId])->result_array();
        $hit = null;
        foreach ($semua as $i => $p) {
            $akhir = isset($semua[$i + 1]) ? date('Y-m-d', strtotime($semua[$i + 1]['mulai'] . ' -1 day')) : '9999-12-31';
            if ($p['mulai'] <= $tgl && $tgl <= $akhir) $hit = $p;
        }
        return $hit;
    }
}
