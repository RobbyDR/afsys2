<?php

// Model AFG (Alfatih Family Gold).
// Tidak ada nilai yang disimpan: nilai emas dihitung dari gramasi x keping x harga per gram.
// Acuan harga: Antam 1 gram. Nilai emas memakai harga BUYBACK (yang benar-benar didapat bila dijual);
// harga jual hanya pembanding.
class Afg_mod extends CI_Model
{
    public function afgtersedia()
    {
        return $this->db->table_exists('tbl_afg_item') && $this->db->table_exists('tbl_afg_harga');
    }

    // Kode pos yang boleh dipakai sebagai label batang: 'umum' + kode pos AFST (bila AFST terpasang).
    public function afgposkode()
    {
        $kode = ['umum'];
        if ($this->db->table_exists('tbl_afstpos')) {
            foreach ($this->db->select('kode')->order_by('urutan')->get('tbl_afstpos')->result_array() as $r) $kode[] = $r['kode'];
        }
        return $kode;
    }

    // =====================================================================
    // HARGA
    // =====================================================================
    public function afghargalist($limit = null)
    {
        $this->db->select('tanggal, harga_jual, harga_buyback, sumber, catatan')->order_by('tanggal', 'DESC');
        if ($limit !== null) $this->db->limit((int) $limit);
        return $this->db->get('tbl_afg_harga')->result_array();
    }

    public function afghargabytanggal($tgl)
    {
        return $this->db->get_where('tbl_afg_harga', ['tanggal' => $tgl])->row_array();
    }

    // 1 data per tanggal; tanggal yang sama diisi lagi -> yang terakhir menang.
    // Kolom yang dikosongkan TIDAK menghapus nilai yang sudah ada (COALESCE); untuk membuang gunakan hapus.
    public function afghargasimpan($tgl, $jual, $buyback, $sumber = 'manual', $catatan = '', $mentah = null)
    {
        return $this->db->query("
            INSERT INTO tbl_afg_harga (tanggal, harga_jual, harga_buyback, sumber, catatan, mentah)
            VALUES (?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
                harga_jual    = COALESCE(VALUES(harga_jual), harga_jual),
                harga_buyback = COALESCE(VALUES(harga_buyback), harga_buyback),
                sumber        = VALUES(sumber),
                catatan       = VALUES(catatan),
                mentah        = COALESCE(VALUES(mentah), mentah)
        ", [$tgl, $jual, $buyback, $sumber, substr((string) $catatan, 0, 255), $mentah]);
    }

    // Menambal tanggal yang bolong: HANYA menambah bila tanggal itu belum ada (tidak pernah menimpa).
    // Mengembalikan true bila benar-benar ditambahkan.
    public function afghargasisip($tgl, $jual, $buyback, $sumber, $catatan = '', $mentah = null)
    {
        $this->db->query("
            INSERT IGNORE INTO tbl_afg_harga (tanggal, harga_jual, harga_buyback, sumber, catatan, mentah)
            VALUES (?, ?, ?, ?, ?, ?)", [$tgl, $jual, $buyback, $sumber, substr((string) $catatan, 0, 255), $mentah]);
        return $this->db->affected_rows() > 0;
    }

    // Harga jual tercatat terdekat SEBELUM $tgl, maksimal $hari hari ke belakang (untuk penjaga lonjakan).
    public function afghargasebelum($tgl, $hari)
    {
        $dari = date('Y-m-d', strtotime($tgl . ' -' . (int) $hari . ' days'));
        return $this->db->select('tanggal, harga_jual')->where('harga_jual IS NOT NULL', null, false)
            ->where('tanggal <', $tgl)->where('tanggal >=', $dari)->order_by('tanggal', 'DESC')->limit(1)
            ->get('tbl_afg_harga')->row_array();
    }

    // Data harga terakhir yang berasal dari API (bukan input manual).
    public function afghargaterakhirapi()
    {
        return $this->db->select('tanggal, sumber, updated_at')->where("sumber <> 'manual'", null, false)
            ->order_by('tanggal', 'DESC')->limit(1)->get('tbl_afg_harga')->row_array();
    }

    public function afghargahapus($tgl)
    {
        $this->db->where('tanggal', $tgl)->delete('tbl_afg_harga');
        return $this->db->affected_rows();
    }

    // =====================================================================
    // BATANG
    // =====================================================================
    public function afgitemlist()
    {
        return $this->db->order_by('tgl_jual IS NOT NULL', 'ASC', false)
            ->order_by('merk', 'ASC')->order_by('gram', 'ASC')->order_by('id', 'ASC')
            ->get('tbl_afg_item')->result_array();
    }

    public function afgitembyid($id)
    {
        return $this->db->get_where('tbl_afg_item', ['id' => (int) $id])->row_array();
    }

    public function afgitemtambah(array $d)
    {
        $d['impor'] = 0;
        $this->db->insert('tbl_afg_item', $d);
        return $this->db->insert_id();
    }

    public function afgitemubah($id, array $d)
    {
        $this->db->where('id', (int) $id);
        return $this->db->update('tbl_afg_item', $d);
    }

    public function afgitemhapus($id)
    {
        $this->db->where('id', (int) $id)->delete('tbl_afg_item');
        return $this->db->affected_rows();
    }

    // Tandai terjual/dicairkan. $keping < qty -> baris dipecah: yang terjual jadi baris baru,
    // harga_beli dibagi sebanding jumlah keping. $hargaJual = TOTAL untuk keping yang dijual.
    public function afgitemterjual($id, $tglJual, $hargaJual, $keping)
    {
        $it = $this->afgitembyid($id);
        $keping = (int) $keping;
        if (!$it || $it['tgl_jual'] !== null || $keping < 1 || $keping > (int) $it['qty']) return false;

        $this->db->trans_start();
        if ($keping < (int) $it['qty']) {
            $beli = $it['harga_beli'] === null ? null : (float) $it['harga_beli'];
            $beliJual = $beli === null ? null : round($beli * $keping / (int) $it['qty'], 2);
            $beliSisa = $beli === null ? null : round($beli - $beliJual, 2);

            $this->db->where('id', (int) $id)->update('tbl_afg_item', ['qty' => (int) $it['qty'] - $keping, 'harga_beli' => $beliSisa]);
            $this->db->insert('tbl_afg_item', [
                'merk' => $it['merk'], 'gram' => $it['gram'], 'qty' => $keping, 'asal' => $it['asal'],
                'tgl_dapat' => $it['tgl_dapat'], 'tgl_perkiraan' => $it['tgl_perkiraan'], 'harga_beli' => $beliJual,
                'pos_kode' => $it['pos_kode'], 'tgl_jual' => $tglJual, 'harga_jual' => $hargaJual,
                'catatan' => $it['catatan'], 'impor' => 0,
            ]);
        } else {
            $this->db->where('id', (int) $id)->update('tbl_afg_item', ['tgl_jual' => $tglJual, 'harga_jual' => $hargaJual]);
        }
        $this->db->trans_complete();
        return $this->db->trans_status();
    }

    public function afgitembatalterjual($id)
    {
        $this->db->where('id', (int) $id)->where('tgl_jual IS NOT NULL', null, false)
            ->update('tbl_afg_item', ['tgl_jual' => null, 'harga_jual' => null]);
        return $this->db->affected_rows();
    }

    // =====================================================================
    // RINGKASAN
    // =====================================================================
    // Harga terakhir yang punya kolom $kolom (harga_jual / harga_buyback), per tanggal $tgl (default hari ini).
    private function _hargaterakhir($kolom, $tgl)
    {
        return $this->db->where("$kolom IS NOT NULL", null, false)->where('tanggal <=', $tgl)
            ->order_by('tanggal', 'DESC')->limit(1)->get('tbl_afg_harga')->row_array();
    }

    // Perubahan harga: dua harga terakhir yang punya kolom $kolom.
    private function _perubahan($kolom, $tgl)
    {
        $r = $this->db->select("tanggal, $kolom AS harga")->where("$kolom IS NOT NULL", null, false)->where('tanggal <=', $tgl)
            ->order_by('tanggal', 'DESC')->limit(2)->get('tbl_afg_harga')->result_array();
        if (count($r) < 2) return null;
        $skr = (float) $r[0]['harga'];
        $lalu = (float) $r[1]['harga'];
        return ['dari' => $r[1]['tanggal'], 'ke' => $r[0]['tanggal'], 'selisih' => $skr - $lalu, 'persen' => $lalu > 0 ? 100 * ($skr - $lalu) / $lalu : null];
    }

    public function afgringkas($tgl = null)
    {
        if ($tgl === null) $tgl = date('Y-m-d');
        $r = $this->db->query("
            SELECT IFNULL(SUM(qty * gram), 0) AS gram, IFNULL(SUM(qty), 0) AS keping, COUNT(*) AS baris,
                   IFNULL(SUM(CASE WHEN harga_beli IS NOT NULL THEN harga_beli END), 0) AS modal,
                   IFNULL(SUM(CASE WHEN harga_beli IS NOT NULL THEN qty * gram END), 0) AS gram_modal
            FROM tbl_afg_item WHERE tgl_jual IS NULL AND tgl_dapat <= ?", [$tgl])->row_array();

        $jual = $this->_hargaterakhir('harga_jual', $tgl);
        $buy  = $this->_hargaterakhir('harga_buyback', $tgl);
        $gram = (float) $r['gram'];

        return [
            'gram'            => $gram,
            'keping'          => (int) $r['keping'],
            'baris'           => (int) $r['baris'],
            'harga_jual'      => $jual ? (float) $jual['harga_jual'] : null,
            'tgl_jual'        => $jual ? $jual['tanggal'] : null,
            'harga_buyback'   => $buy ? (float) $buy['harga_buyback'] : null,
            'tgl_buyback'     => $buy ? $buy['tanggal'] : null,
            'nilai_jual'      => $jual ? $gram * (float) $jual['harga_jual'] : null,
            'nilai_buyback'   => $buy ? $gram * (float) $buy['harga_buyback'] : null,
            'modal'           => (float) $r['modal'],          // hanya batang yang harga belinya tercatat
            'gram_modal'      => (float) $r['gram_modal'],
            'perubahan_jual'  => $this->_perubahan('harga_jual', $tgl),
            'perubahan_buyback' => $this->_perubahan('harga_buyback', $tgl),
        ];
    }

    // Ringkasan per label pos (umum, tpx, tux, ...) untuk batang yang masih dimiliki.
    public function afgperpos($tgl = null)
    {
        if ($tgl === null) $tgl = date('Y-m-d');
        $buy = $this->_hargaterakhir('harga_buyback', $tgl);
        $jual = $this->_hargaterakhir('harga_jual', $tgl);
        $rows = $this->db->query("
            SELECT pos_kode, SUM(qty * gram) AS gram, SUM(qty) AS keping
            FROM tbl_afg_item WHERE tgl_jual IS NULL AND tgl_dapat <= ? GROUP BY pos_kode ORDER BY pos_kode", [$tgl])->result_array();
        foreach ($rows as &$r) {
            $r['gram'] = (float) $r['gram'];
            $r['nilai_buyback'] = $buy ? $r['gram'] * (float) $buy['harga_buyback'] : null;
            $r['nilai_jual'] = $jual ? $r['gram'] * (float) $jual['harga_jual'] : null;
        }
        return $rows;
    }

    // =====================================================================
    // DERET WAKTU UNTUK GRAFIK
    // =====================================================================
    // harga : hanya titik harga yang benar-benar tercatat (tanpa mengarang titik di antaranya)
    // nilai : pada tanggal harga + tanggal batang masuk/keluar; harga yang dipakai = harga terakhir
    //         sebelum/pada tanggal itu (kolom yang sama), gramasi = batang yang dimiliki pada tanggal itu.
    // Lebih dari ~400 titik harga dijarangkan menjadi satu titik (terakhir) per minggu.
    public function afgserie($dari, $sampai, $maksTitik = 400)
    {
        $harga = $this->db->select('tanggal, harga_jual, harga_buyback')->where('tanggal >=', $dari)->where('tanggal <=', $sampai)
            ->order_by('tanggal', 'ASC')->get('tbl_afg_harga')->result_array();

        if (count($harga) > $maksTitik) {
            $mingguan = [];
            foreach ($harga as $h) $mingguan[date('o-W', strtotime($h['tanggal']))] = $h;   // yang terakhir pada minggu itu
            $harga = array_values($mingguan);
        }

        // harga terakhir SEBELUM rentang, supaya garis nilai punya titik awal yang benar
        $semuaHarga = $this->db->select('tanggal, harga_jual, harga_buyback')->where('tanggal <=', $sampai)
            ->order_by('tanggal', 'ASC')->get('tbl_afg_harga')->result_array();
        $items = $this->db->select('gram, qty, tgl_dapat, tgl_jual')->get('tbl_afg_item')->result_array();

        $tanggal = [];
        foreach ($harga as $h) $tanggal[$h['tanggal']] = true;
        foreach ($items as $it) {
            if ($it['tgl_dapat'] >= $dari && $it['tgl_dapat'] <= $sampai) $tanggal[$it['tgl_dapat']] = true;
            if ($it['tgl_jual'] !== null && $it['tgl_jual'] >= $dari && $it['tgl_jual'] <= $sampai) $tanggal[$it['tgl_jual']] = true;
        }
        $daftar = array_keys($tanggal);
        sort($daftar);

        $nilai = ['labels' => [], 'gram' => [], 'jual' => [], 'buyback' => [], 'nilai_jual' => [], 'nilai_buyback' => []];
        $i = 0; $n = count($semuaHarga); $jualSkr = null; $buySkr = null;
        foreach ($daftar as $d) {
            while ($i < $n && $semuaHarga[$i]['tanggal'] <= $d) {
                if ($semuaHarga[$i]['harga_jual'] !== null) $jualSkr = (float) $semuaHarga[$i]['harga_jual'];
                if ($semuaHarga[$i]['harga_buyback'] !== null) $buySkr = (float) $semuaHarga[$i]['harga_buyback'];
                $i++;
            }
            $gram = 0.0;
            foreach ($items as $it) {
                if ($it['tgl_dapat'] <= $d && ($it['tgl_jual'] === null || $d < $it['tgl_jual'])) $gram += (float) $it['qty'] * (float) $it['gram'];
            }
            $nilai['labels'][]        = $d;
            $nilai['gram'][]          = round($gram, 3);
            $nilai['jual'][]          = $jualSkr;
            $nilai['buyback'][]       = $buySkr;
            $nilai['nilai_jual'][]    = $jualSkr === null ? null : round($gram * $jualSkr, 2);
            $nilai['nilai_buyback'][] = $buySkr === null ? null : round($gram * $buySkr, 2);
        }

        $h = ['labels' => [], 'jual' => [], 'buyback' => []];
        foreach ($harga as $row) {
            $h['labels'][]  = $row['tanggal'];
            $h['jual'][]    = $row['harga_jual'] === null ? null : (float) $row['harga_jual'];
            $h['buyback'][] = $row['harga_buyback'] === null ? null : (float) $row['harga_buyback'];
        }
        return ['harga' => $h, 'nilai' => $nilai];
    }

    // Tanggal paling awal yang punya data (harga atau batang); null bila kosong.
    public function afgtanggalawal()
    {
        $a = $this->db->select_min('tanggal', 'm')->get('tbl_afg_harga')->row_array();
        $b = $this->db->select_min('tgl_dapat', 'm')->get('tbl_afg_item')->row_array();
        $c = array_filter([$a['m'] ?? null, $b['m'] ?? null]);
        return $c ? min($c) : null;
    }
}
