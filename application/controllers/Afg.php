<?php

if (!defined('BASEPATH')) exit('No direct script access allowed');

class Afg extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('Afg_mod');
        $this->load->model(['sql']);
        // is_logged_in();   // sama seperti AFK/AFST: aplikasi lokal, tidak dipasang
    }

    // ------------------------------------------------------------------
    // Pembantu
    // ------------------------------------------------------------------
    private function _layout($subview, array $data)
    {
        $data['getmenu'] = $this->sql->select_table('tbl_devmenuaf', ['tbl_devmenuaf.status' => '1', 'tbl_devmenuaf.jenis' => 'menu'], 'urutan ASC')->result_array();
        $data['getsubmenu'] = $this->sql->select_table('tbl_devmenuaf', ['tbl_devmenuaf.status' => '1', 'tbl_devmenuaf.jenis' => 'submenu'], 'urutan ASC')->result_array();
        $data['subview'] = $subview;
        $this->load->view('partial', $data);
    }

    // Tanggal 'YYYY-MM-DD' yang benar-benar ada di kalender, atau null.
    private function _tanggal($s)
    {
        $s = trim((string) $s);
        $d = DateTime::createFromFormat('Y-m-d', $s);
        return ($d && $d->format('Y-m-d') === $s) ? $s : null;
    }

    // Angka dalam rentang [$min, $maks]; kosong -> null; tidak valid -> false.
    private function _angka($v, $min, $maks)
    {
        $v = trim((string) $v);
        if ($v === '') return null;
        if (!is_numeric($v)) return false;
        $f = (float) $v;
        return ($f >= $min && $f <= $maks) ? $f : false;
    }

    // 'msg' & 'msg_type' ditampilkan oleh V/_partial/header.php
    private function _pesan($pesan, $tipe, $url)
    {
        $this->session->set_flashdata('msg', $pesan);
        $this->session->set_flashdata('msg_type', $tipe);
        redirect($url);
    }

    private function _wajibTerpasang()
    {
        if (!$this->Afg_mod->afgtersedia()) {
            show_error('Tabel AFG belum dipasang. Jalankan afg_01_skema.sql lalu afg_02_data_excel.sql di database.', 500, 'AFG belum dipasang');
        }
    }

    // ------------------------------------------------------------------
    // Halaman utama AFG
    // ------------------------------------------------------------------
    public function index()
    {
        $this->_wajibTerpasang();
        $this->_layout('afg/index', [
            'judul'  => 'AFG - Alfatih Family Gold',
            'ringkas' => $this->Afg_mod->afgringkas(),
            'perpos' => $this->Afg_mod->afgperpos(),
            'items'  => $this->Afg_mod->afgitemlist(),
            'harga'  => $this->Afg_mod->afghargalist(8),
            'apiTerakhir' => $this->Afg_mod->afghargaterakhirapi(),
            'hariIni' => date('Y-m-d'),
            'posKode' => $this->Afg_mod->afgposkode(),
            'transferOk' => $this->Afg_mod->afgtransfertersedia(),
            'akunList' => $this->Afg_mod->afgakunlist(),
            'posAfst' => $this->Afg_mod->afgposafst(),
            'transaksi' => $this->Afg_mod->afgtransaksilist(10),
            'tertaut' => $this->Afg_mod->afgitemtertaut(),
        ]);
    }

    // ------------------------------------------------------------------
    // Harga
    // ------------------------------------------------------------------
    public function harga()
    {
        $this->_wajibTerpasang();
        $this->_layout('afg/harga', [
            'judul'   => 'AFG - Riwayat harga emas',
            'harga'   => $this->Afg_mod->afghargalist(),
            'apiTerakhir' => $this->Afg_mod->afghargaterakhirapi(),
            'hariIni' => date('Y-m-d'),
        ]);
    }

    // Simpan harga satu tanggal. Tanggal yang sama diisi lagi -> yang terakhir menang.
    public function hargasimpan()
    {
        if (!$this->input->post()) redirect('afg');
        $this->_wajibTerpasang();
        $kembali = $this->input->post('kembali') === 'harga' ? 'afg/harga' : 'afg';

        $tgl = $this->_tanggal($this->input->post('tanggal', true));
        if ($tgl === null) $this->_pesan('Tanggal tidak valid.', 'danger', $kembali);
        if ($tgl > date('Y-m-d')) $this->_pesan('Tanggal harga tidak boleh di masa depan.', 'danger', $kembali);

        $jual = $this->_angka($this->input->post('harga_jual', true), 0.01, 1000000000);
        $buy  = $this->_angka($this->input->post('harga_buyback', true), 0.01, 1000000000);
        if ($jual === false || $buy === false) $this->_pesan('Harga harus berupa angka lebih dari 0 (Rupiah per gram).', 'danger', $kembali);
        if ($jual === null && $buy === null) $this->_pesan('Isi minimal salah satu: harga jual atau harga buyback.', 'danger', $kembali);
        if ($jual !== null && $buy !== null && $buy > $jual) {
            $this->_pesan('Harga buyback tidak mungkin lebih tinggi dari harga jual. Kemungkinan tertukar.', 'danger', $kembali);
        }

        $ket = trim((string) $this->input->post('catatan', true));
        if (strlen($ket) > 255) $this->_pesan('Catatan maksimal 255 karakter.', 'danger', $kembali);

        $ada = $this->Afg_mod->afghargabytanggal($tgl) ? true : false;
        $this->Afg_mod->afghargasimpan($tgl, $jual, $buy, 'manual', $ket);
        $this->_pesan('Harga ' . $tgl . ($ada ? ' diperbarui.' : ' disimpan.'), 'success', $kembali);
    }

    // Tombol "Update harga": ambil harga terbaru dari API (sumber berurutan) dan, bila dicentang,
    // tambal tanggal yang bolong dari riwayat API. Hanya berjalan lewat POST (klik tombol).
    public function hargaupdate()
    {
        if (!$this->input->post()) redirect('afg');
        $this->_wajibTerpasang();
        $kembali = $this->input->post('kembali') === 'harga' ? 'afg/harga' : 'afg';

        @set_time_limit(120);
        $this->load->model('Afg_api');
        $tambal = $this->input->post('tambal') ? true : false;
        $lap = $this->Afg_api->update($tambal);
        $p = $this->Afg_api->pesan($lap, $tambal);
        $this->_pesan($p['teks'], $p['tipe'], $kembali);
    }

    // Ubah satu baris riwayat harga (jual, buyback, catatan). Tanggal tidak bisa diubah (hapus lalu catat ulang).
    public function hargaubah($tgl = null)
    {
        if (!$this->input->post()) redirect('afg/harga');
        $this->_wajibTerpasang();

        $tgl = $this->_tanggal($tgl);
        if ($tgl === null || !$this->Afg_mod->afghargabytanggal($tgl)) $this->_pesan('Data harga tidak ditemukan.', 'danger', 'afg/harga');

        $jual = $this->_angka($this->input->post('harga_jual', true), 0.01, 1000000000);
        $buy  = $this->_angka($this->input->post('harga_buyback', true), 0.01, 1000000000);
        if ($jual === false || $buy === false) $this->_pesan('Harga harus berupa angka lebih dari 0 (Rupiah per gram).', 'danger', 'afg/harga');
        if ($jual === null && $buy === null) $this->_pesan('Isi minimal salah satu: harga jual atau harga buyback. Untuk membuang data, gunakan Hapus.', 'danger', 'afg/harga');
        if ($jual !== null && $buy !== null && $buy > $jual) {
            $this->_pesan('Harga buyback tidak mungkin lebih tinggi dari harga jual. Kemungkinan tertukar.', 'danger', 'afg/harga');
        }
        $ket = trim((string) $this->input->post('catatan', true));
        if (strlen($ket) > 255) $this->_pesan('Catatan maksimal 255 karakter.', 'danger', 'afg/harga');

        $r = $this->Afg_mod->afghargaubah($tgl, $jual, $buy, $ket);
        $this->_pesan('Harga ' . date('d-m-Y', strtotime($tgl)) . ' diperbarui' . ($r['berubah'] ? ' (sumber menjadi manual).' : '.'), 'success', 'afg/harga');
    }

    public function hargahapus($tgl = null)
    {
        if (!$this->input->post()) redirect('afg/harga');
        $this->_wajibTerpasang();

        $tgl = $this->_tanggal($tgl);
        if ($tgl === null || !$this->Afg_mod->afghargabytanggal($tgl)) $this->_pesan('Data harga tidak ditemukan.', 'danger', 'afg/harga');
        $this->Afg_mod->afghargahapus($tgl);
        $this->_pesan('Harga ' . $tgl . ' dihapus.', 'success', 'afg/harga');
    }

    // ------------------------------------------------------------------
    // Batang emas
    // ------------------------------------------------------------------
    // Baca pilihan dompet lawan dari form: lawan (tidak|afk|afst), akun_id, pos_afst.
    // $nilai = total uang (wajib > 0 bila lawan dipilih). Mengembalikan ['lawan','akun','pos'] atau string galat.
    private function _inputLawan($nilai)
    {
        $lawan = (string) $this->input->post('lawan', true);
        if ($lawan === '') $lawan = 'tidak';
        if (!in_array($lawan, ['tidak', 'afk', 'afst'], true)) return 'Pilihan dompet tidak dikenal.';
        if ($lawan === 'tidak') return ['lawan' => 'tidak', 'akun' => null, 'pos' => null];

        if (!$this->Afg_mod->afgtransfertersedia()) return 'Pencatatan uang belum aktif. Jalankan afg_03_uang.sql lebih dulu.';
        if ($nilai === null || $nilai <= 0) return 'Isi harga (total) lebih dari 0 untuk mencatat uangnya ke AFK atau AFST.';

        if ($lawan === 'afk') {
            $akun = (string) $this->input->post('akun_id', true);
            $ids = array_map('strval', array_column($this->Afg_mod->afgakunlist(), 'id'));
            if (!ctype_digit($akun) || !in_array($akun, $ids, true)) return 'Akun AFK tidak valid atau tidak aktif.';
            return ['lawan' => 'afk', 'akun' => (int) $akun, 'pos' => null];
        }
        $pos = (string) $this->input->post('pos_afst', true);
        if (!in_array($pos, array_column($this->Afg_mod->afgposafst(), 'kode'), true)) return 'Pos AFST tidak valid atau tidak aktif.';
        return ['lawan' => 'afst', 'akun' => null, 'pos' => $pos];
    }

    // Teks ringkas batang untuk keterangan catatan uang, mis. "Antam 5 g x2".
    private function _ringkasBatang($merk, $gram, $qty)
    {
        return $merk . ' ' . rtrim(rtrim(number_format((float) $gram, 3, '.', ''), '0'), '.') . ' g x' . (int) $qty;
    }

    // Ambil & validasi isian batang. Mengembalikan array data, atau string pesan galat.
    private function _inputBatang()
    {
        $merk = trim((string) $this->input->post('merk', true));
        if ($merk === '' || strlen($merk) > 63) return 'Merek wajib diisi (maksimal 63 karakter).';

        $gram = $this->_angka($this->input->post('gram', true), 0.001, 100000);
        if ($gram === null || $gram === false) return 'Gramasi harus berupa angka lebih dari 0 (gram per keping, contoh 0.5).';

        $qty = trim((string) $this->input->post('qty', true));
        if (!ctype_digit($qty) || (int) $qty < 1 || (int) $qty > 10000) return 'Jumlah keping harus bilangan bulat 1 sampai 10000.';

        $asal = (string) $this->input->post('asal', true);
        if (!in_array($asal, ['', 'beli', 'hadiah'], true)) return 'Asal harus beli, hadiah, atau dikosongkan.';

        $tgl = $this->_tanggal($this->input->post('tgl_dapat', true));
        if ($tgl === null) return 'Tanggal dimiliki tidak valid.';
        if ($tgl > date('Y-m-d')) return 'Tanggal dimiliki tidak boleh di masa depan.';

        $beli = $this->_angka($this->input->post('harga_beli', true), 0, 100000000000);
        if ($beli === false) return 'Harga beli harus berupa angka (0 atau lebih), atau dikosongkan.';

        $pos = (string) $this->input->post('pos_kode', true);
        if (!in_array($pos, $this->Afg_mod->afgposkode(), true)) return 'Pos tidak dikenal.';

        $ket = trim((string) $this->input->post('catatan', true));
        if (strlen($ket) > 255) return 'Catatan maksimal 255 karakter.';

        return [
            'merk' => $merk, 'gram' => round($gram, 3), 'qty' => (int) $qty, 'asal' => $asal,
            'tgl_dapat' => $tgl, 'tgl_perkiraan' => $this->input->post('tgl_perkiraan') ? 1 : 0,
            'harga_beli' => $beli, 'pos_kode' => $pos, 'catatan' => $ket,
        ];
    }

    public function batangtambah()
    {
        if (!$this->input->post()) redirect('afg');
        $this->_wajibTerpasang();

        $d = $this->_inputBatang();
        if (is_string($d)) $this->_pesan($d, 'danger', 'afg');

        $w = $this->_inputLawan($d['harga_beli']);
        if (is_string($w)) $this->_pesan($w, 'danger', 'afg');
        if ($w['lawan'] !== 'tidak' && $d['asal'] === 'hadiah') {
            $this->_pesan('Batang hadiah tidak punya catatan uang. Pilih "tidak dicatat".', 'danger', 'afg');
        }
        if ($w['lawan'] === 'afst') $d['pos_kode'] = $w['pos'];     // label pos AFG mengikuti pos AFST sumber dana

        $ringkas = $this->_ringkasBatang($d['merk'], $d['gram'], $d['qty']);

        // Satu transaksi database: batang + (bila dipilih) catatan uang di AFK/AFST. Gagal sebagian -> batal semua.
        $this->db->trans_begin();
        $id = $this->Afg_mod->afgitemtambah($d);
        $ok = (bool) $id;
        if ($ok && $w['lawan'] !== 'tidak') {
            $ok = (bool) $this->Afg_mod->afgcatatuang('beli', $id, $d['tgl_dapat'], $d['harga_beli'], $w['lawan'], $w['akun'], $w['pos'], 'AFG beli: ' . $ringkas);
        }
        if (!$ok || $this->db->trans_status() === false) {
            $this->db->trans_rollback();
            $this->_pesan('Gagal menyimpan, semua perubahan dibatalkan (tidak ada yang tercatat setengah-setengah).', 'danger', 'afg');
        }
        $this->db->trans_commit();

        $tujuan = ['tidak' => '', 'afk' => ' Uang keluar dari akun AFK.', 'afst' => ' Uang keluar dari pos AFST ' . $w['pos'] . '.'][$w['lawan']];
        $tipe = 'success';
        if ($w['lawan'] === 'afst') {
            $sisa = $this->Afg_mod->afgsaldopos($w['pos']);
            if ($sisa < 0) {
                $tipe = 'warning';
                $tujuan .= ' Perhatian: saldo pos ' . $w['pos'] . ' sekarang NEGATIF (Rp ' . number_format($sisa, 0, ',', '.') . '); uang di pos itu belum cukup.';
            }
        }
        $this->_pesan('Batang ' . $ringkas . ' ditambahkan.' . $tujuan, $tipe, 'afg');
    }

    // Halaman ubah satu batang (+ tandai terjual)
    public function batang($id = null)
    {
        $this->_wajibTerpasang();
        $it = $id !== null ? $this->Afg_mod->afgitembyid($id) : null;
        if (!$it) {
            show_404();
            return;
        }
        $this->_layout('afg/batang', [
            'judul'   => 'AFG - Ubah batang',
            'it'      => $it,
            'hariIni' => date('Y-m-d'),
            'posKode' => $this->Afg_mod->afgposkode(),
            'transferOk' => $this->Afg_mod->afgtransfertersedia(),
            'akunList' => $this->Afg_mod->afgakunlist(),
            'posAfst' => $this->Afg_mod->afgposafst(),
            'trx'     => $this->Afg_mod->afgtransaksibyitem($it['id']),
        ]);
    }

    public function batangsimpan($id = null)
    {
        if (!$this->input->post()) redirect('afg');
        $this->_wajibTerpasang();

        $it = $this->Afg_mod->afgitembyid($id);
        if (!$it) $this->_pesan('Batang tidak ditemukan.', 'danger', 'afg');
        $kembali = 'afg/batang/' . (int) $it['id'];

        $d = $this->_inputBatang();
        if (is_string($d)) $this->_pesan($d, 'danger', $kembali);

        // Batang yang pembeliannya tercatat di AFK/AFST: tanggal dan harga beli DIKUNCI (jumlah uangnya sudah tercatat di sana).
        foreach ($this->Afg_mod->afgtransaksibyitem($it['id']) as $t) {
            if ($t['jenis'] === 'beli') {
                $d['tgl_dapat'] = $it['tgl_dapat'];
                $d['tgl_perkiraan'] = (int) $it['tgl_perkiraan'];
                $d['harga_beli'] = $it['harga_beli'];
            }
        }
        if ($it['tgl_jual'] !== null && $d['tgl_dapat'] > $it['tgl_jual']) {
            $this->_pesan('Tanggal dimiliki tidak boleh sesudah tanggal terjual (' . $it['tgl_jual'] . ').', 'danger', $kembali);
        }
        $this->Afg_mod->afgitemubah($it['id'], $d);
        $this->_pesan('Batang diperbarui.', 'success', 'afg');
    }

    public function batanghapus($id = null)
    {
        if (!$this->input->post()) redirect('afg');
        $this->_wajibTerpasang();

        if (!$this->Afg_mod->afgitembyid($id)) $this->_pesan('Batang tidak ditemukan.', 'danger', 'afg');
        if ($this->Afg_mod->afgtransaksibyitem($id)) {
            $this->_pesan('Batang ini punya catatan uang di AFK/AFST. Batalkan catatan uangnya dulu (di halaman batang), baru batang bisa dihapus.', 'danger', 'afg/batang/' . (int) $id);
        }
        $this->Afg_mod->afgitemhapus($id);
        $this->_pesan('Batang dihapus.', 'success', 'afg');
    }

    // Tandai terjual/dicairkan (tanpa catatan uang; keterhubungan ke AFK/AFST menyusul di tahap berikutnya).
    // Tandai terjual/dicairkan. Uangnya bisa dicatat sekaligus ke AFK atau AFST (opsional).
    public function batangterjual($id = null)
    {
        if (!$this->input->post()) redirect('afg');
        $this->_wajibTerpasang();

        $it = $this->Afg_mod->afgitembyid($id);
        if (!$it) $this->_pesan('Batang tidak ditemukan.', 'danger', 'afg');
        $kembali = 'afg/batang/' . (int) $it['id'];
        if ($it['tgl_jual'] !== null) $this->_pesan('Batang ini sudah ditandai terjual.', 'danger', $kembali);

        $tgl = $this->_tanggal($this->input->post('tgl_jual', true));
        if ($tgl === null) $this->_pesan('Tanggal jual tidak valid.', 'danger', $kembali);
        if ($tgl > date('Y-m-d')) $this->_pesan('Tanggal jual tidak boleh di masa depan.', 'danger', $kembali);
        if ($tgl < $it['tgl_dapat']) $this->_pesan('Tanggal jual tidak boleh sebelum tanggal dimiliki (' . $it['tgl_dapat'] . ').', 'danger', $kembali);

        $harga = $this->_angka($this->input->post('harga_jual', true), 0, 100000000000);
        if ($harga === false) $this->_pesan('Harga jual harus berupa angka (0 atau lebih), atau dikosongkan.', 'danger', $kembali);

        $keping = trim((string) $this->input->post('keping', true));
        if ($keping === '') $keping = (string) $it['qty'];
        if (!ctype_digit($keping) || (int) $keping < 1 || (int) $keping > (int) $it['qty']) {
            $this->_pesan('Jumlah keping yang dijual harus 1 sampai ' . (int) $it['qty'] . '.', 'danger', $kembali);
        }

        $w = $this->_inputLawan($harga);
        if (is_string($w)) $this->_pesan($w, 'danger', $kembali);

        $ringkas = $this->_ringkasBatang($it['merk'], $it['gram'], $keping);
        $this->db->trans_begin();
        $idTerjual = $this->Afg_mod->afgitemterjual($it['id'], $tgl, $harga, $keping);
        $ok = (bool) $idTerjual;
        if ($ok && $w['lawan'] !== 'tidak') {
            $ok = (bool) $this->Afg_mod->afgcatatuang('jual', $idTerjual, $tgl, $harga, $w['lawan'], $w['akun'], $w['pos'], 'AFG jual: ' . $ringkas);
        }
        if (!$ok || $this->db->trans_status() === false) {
            $this->db->trans_rollback();
            $this->_pesan('Gagal menandai terjual, semua perubahan dibatalkan.', 'danger', $kembali);
        }
        $this->db->trans_commit();

        $tujuan = ['tidak' => '', 'afk' => ' Uang masuk ke akun AFK.', 'afst' => ' Uang masuk ke pos AFST ' . $w['pos'] . '.'][$w['lawan']];
        $this->_pesan($keping . ' keping ' . $it['merk'] . ' ditandai terjual pada ' . $tgl . '.' . $tujuan, 'success', 'afg');
    }

    public function batangbatalterjual($id = null)
    {
        if (!$this->input->post()) redirect('afg');
        $this->_wajibTerpasang();

        $it = $this->Afg_mod->afgitembyid($id);
        if (!$it) $this->_pesan('Batang tidak ditemukan.', 'danger', 'afg');
        $kembali = 'afg/batang/' . (int) $it['id'];
        if ($it['tgl_jual'] === null) $this->_pesan('Batang ini belum ditandai terjual.', 'danger', $kembali);
        foreach ($this->Afg_mod->afgtransaksibyitem($it['id']) as $t) {
            if ($t['jenis'] === 'jual') {
                $this->_pesan('Penjualan ini punya catatan uang di AFK/AFST. Batalkan catatan uangnya dulu, baru status terjual bisa dibatalkan.', 'danger', $kembali);
            }
        }
        $this->Afg_mod->afgitembatalterjual($it['id']);
        $this->_pesan('Status terjual dibatalkan.', 'success', $kembali);
    }

    // Batalkan satu catatan uang (hapus sisi AFK/AFST + penghubungnya). Batang tidak berubah.
    public function batalcatat($trxId = null)
    {
        if (!$this->input->post()) redirect('afg');
        $this->_wajibTerpasang();

        $t = $this->Afg_mod->afgtransaksibyid($trxId);
        if (!$t) $this->_pesan('Catatan uang tidak ditemukan.', 'danger', 'afg');
        if (!$this->Afg_mod->afgbatalcatat($t['id'])) $this->_pesan('Gagal membatalkan catatan uang, tidak ada yang diubah.', 'danger', 'afg/batang/' . (int) $t['item_id']);
        $this->_pesan('Catatan uang dibatalkan (' . ($t['lawan'] === 'afk' ? 'transaksi AFK dihapus' : 'gerak AFST ' . $t['pos_kode'] . ' dihapus') . ').', 'success', 'afg/batang/' . (int) $t['item_id']);
    }

    // ------------------------------------------------------------------
    // Data grafik (JSON): /afg/grafik_data/<rentang>   rentang: 3b, 6b, 12b, semua
    // ------------------------------------------------------------------
    private function _json($data, $status = 200)
    {
        $this->output->set_status_header($status)->set_content_type('application/json')->set_output(json_encode($data));
    }

    public function grafik_data($rentang = '12b')
    {
        if (!$this->Afg_mod->afgtersedia()) {
            $this->_json(['error' => 'AFG belum dipasang'], 500);
            return;
        }
        $mundur = ['3b' => '-3 months', '6b' => '-6 months', '12b' => '-12 months'];
        if (!isset($mundur[$rentang]) && $rentang !== 'semua') {
            $this->_json(['error' => 'rentang tidak dikenal'], 400);
            return;
        }

        $sampai = date('Y-m-d');
        if ($rentang === 'semua') {
            $dari = $this->Afg_mod->afgtanggalawal() ?? $sampai;
        } else {
            $dari = date('Y-m-d', strtotime($mundur[$rentang]));
        }

        $sr = $this->Afg_mod->afgserie($dari, $sampai);
        $sr['rentang'] = $rentang;
        $sr['dari']    = $dari;
        $sr['sampai']  = $sampai;
        $sr['ringkas'] = $this->Afg_mod->afgringkas();
        $this->_json($sr);
    }
}
