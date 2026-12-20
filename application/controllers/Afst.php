<?php

if (!defined('BASEPATH')) exit('No direct script access allowed');

class Afst extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('Afst_mod');
        $this->load->model('Afk_mod');
        $this->load->model(['sql']);
        // is_logged_in();   // sama seperti AFK: aplikasi lokal, tidak dipasang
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

    // 'msg' & 'msg_type' ditampilkan oleh V/_partial/header.php
    private function _pesan($pesan, $tipe, $url)
    {
        $this->session->set_flashdata('msg', $pesan);
        $this->session->set_flashdata('msg_type', $tipe);
        redirect($url);
    }

    private function _wajibTerpasang()
    {
        if (!$this->Afst_mod->afsttersedia()) {
            show_error('Tabel Afst belum dipasang. Jalankan afst_01_skema.sql lalu afst_02_data_excel.sql di database.', 500, 'Afst belum dipasang');
        }
    }

    // ------------------------------------------------------------------
    // Dashboard: posisi semua pos pada satu tanggal (default hari ini)
    // ------------------------------------------------------------------
    public function index($tanggalUrl = null)
    {
        $this->_wajibTerpasang();

        $tanggal = $tanggalUrl === null ? date('Y-m-d') : $this->_tanggal($tanggalUrl);
        if ($tanggal === null) {
            show_404();
            return;
        }

        // Kelompokkan per bagian + subtotal
        $kelompok = [];
        $adaEmas = false;     // true bila ada pos yang punya emas berlabel (AFG): tampilkan kolom Emas dan Kas + emas
        foreach ($this->Afst_mod->afstgetposisi($tanggal) as $r) {
            foreach (['saldo_riil', 'saldo_target', 'kurang'] as $f) $r[$f] = (float) $r[$f];
            if ($r['emas'] !== null || $r['emas_tanpa_harga']) $adaEmas = true;
            $b = $r['bagian'];
            if (!isset($kelompok[$b])) $kelompok[$b] = ['baris' => [], 'riil' => 0, 'target' => 0, 'kurang' => 0, 'emas' => 0, 'total' => 0];
            $kelompok[$b]['baris'][] = $r;
            $kelompok[$b]['riil']   += $r['saldo_riil'];
            $kelompok[$b]['target'] += $r['saldo_target'];
            $kelompok[$b]['kurang'] += $r['kurang'];
            $kelompok[$b]['emas']   += (float) ($r['emas'] ?? 0);
            $kelompok[$b]['total']  += $r['saldo_riil'] + (float) ($r['emas'] ?? 0);
        }

        $kasAfst = $this->Afst_mod->afstkasriil($tanggal);
        $kasAfk  = array_sum(array_column($this->Afk_mod->afkgetsaldosemuaakun2($tanggal), 'total'));

        $this->_layout('afst/index', [
            'judul'    => 'Afst - Sedekah & Tabungan',
            'tanggal'  => $tanggal,
            'hariIni'  => date('Y-m-d'),
            'kelompok' => $kelompok,
            'kasAfst'  => $kasAfst,
            'kasAfk'   => $kasAfk,
            'adaEmas'  => $adaEmas,
            'emasInfo' => $this->Afst_mod->afstemasinfo($tanggal),   // emas AFG seluruhnya (tidak masuk TOTAL KAS)
        ]);
    }

    // ------------------------------------------------------------------
    // Detail satu pos: ringkasan, periode target, riwayat, form
    // ------------------------------------------------------------------
    public function pos($kode = null, $semua = null)
    {
        $this->_wajibTerpasang();

        $pos = $kode ? $this->Afst_mod->afstgetpos($kode) : null;
        if (!$pos) {
            show_404();
            return;
        }

        $ringkasan = null;
        foreach ($this->Afst_mod->afstgetposisi(date('Y-m-d')) as $r) {
            if ($r['kode'] === $pos['kode']) $ringkasan = $r;
        }

        $this->_layout('afst/pos', [
            'judul'     => $pos['nama'],
            'pos'       => $pos,
            'ringkasan' => $ringkasan,
            'periode'   => $this->Afst_mod->afstgetperiode($pos['id']),
            'gerak'     => $this->Afst_mod->afstgetgerak($pos['id'], $semua === 'semua' ? null : 150),
            'semua'     => ($semua === 'semua'),
            'hariIni'   => date('Y-m-d'),
        ]);
    }

    // ------------------------------------------------------------------
    // Catat pemakaian dana (mis. beli kambing, setor KNRP)
    // ------------------------------------------------------------------
    public function tariktambah()
    {
        if (!$this->input->post()) redirect('afst');
        $this->_wajibTerpasang();

        $kode = (string) $this->input->post('kode', true);
        $pos  = $this->Afst_mod->afstgetpos($kode);
        if (!$pos) $this->_pesan('Pos tidak ditemukan.', 'danger', 'afst');
        $kembali = 'afst/pos/' . $pos['kode'];

        $tanggal = $this->_tanggal($this->input->post('tanggal', true));
        if ($tanggal === null) $this->_pesan('Tanggal tidak valid.', 'danger', $kembali);

        $jumlah = $this->input->post('jumlah', true);
        if (!is_numeric($jumlah) || (float) $jumlah <= 0) {
            $this->_pesan('Jumlah penarikan harus berupa angka lebih dari 0.', 'danger', $kembali);
        }

        $ket = trim((string) $this->input->post('keterangan', true));
        if (strlen($ket) > 255) $this->_pesan('Keterangan maksimal 255 karakter.', 'danger', $kembali);

        $this->Afst_mod->afsttambahtarik($pos['id'], $tanggal, $jumlah, $ket);
        $this->_pesan('Penarikan Rp ' . number_format((float) $jumlah, 0, ',', '.') . ' dari ' . $pos['nama'] . ' dicatat.', 'success', $kembali);
    }

    // Hapus gerak yang dicatat sendiri di aplikasi (bukan hasil impor / bukan dari AFK)
    public function gerakhapus($id = null)
    {
        if (!$this->input->post()) redirect('afst');
        $this->_wajibTerpasang();

        $g = $this->Afst_mod->afstgetgerakbyid($id);
        if (!$g) $this->_pesan('Catatan tidak ditemukan.', 'danger', 'afst');

        $pos = $this->db->get_where('tbl_afstpos', ['id' => $g['pos_id']])->row_array();
        $kembali = 'afst/pos/' . ($pos['kode'] ?? '');

        if ((int) $g['impor'] === 1) {
            $this->_pesan('Catatan hasil impor Excel tidak bisa dihapus dari sini.', 'danger', $kembali);
        }
        if ($this->Afst_mod->afstgerakterkaitafg($g['id'])) {
            $this->_pesan('Catatan ini berasal dari AFG (beli/cairkan emas). Batalkan lewat halaman batang di AFG.', 'danger', $kembali);
        }
        $this->Afst_mod->afsthapusgerak($id);
        $this->_pesan('Catatan dihapus.', 'success', $kembali);
    }

    // ------------------------------------------------------------------
    // Periode target baru untuk sebuah pos (mis. pendidikan setelah tenggat lewat)
    // Berlaku sejak tanggal 'mulai'; periode sebelumnya tidak berubah.
    // ------------------------------------------------------------------
    public function periodetambah()
    {
        if (!$this->input->post()) redirect('afst');
        $this->_wajibTerpasang();

        $pos = $this->Afst_mod->afstgetpos((string) $this->input->post('kode', true));
        if (!$pos) $this->_pesan('Pos tidak ditemukan.', 'danger', 'afst');
        $kembali = 'afst/pos/' . $pos['kode'];

        $mulai = $this->_tanggal($this->input->post('mulai', true));
        if ($mulai === null) $this->_pesan('Tanggal mulai tidak valid.', 'danger', $kembali);

        $selesaiMentah = trim((string) $this->input->post('selesai', true));
        $selesai = null;
        if ($selesaiMentah !== '') {
            $selesai = $this->_tanggal($selesaiMentah);
            if ($selesai === null) $this->_pesan('Tanggal selesai tidak valid.', 'danger', $kembali);
            if ($selesai < $mulai) $this->_pesan('Tanggal selesai tidak boleh sebelum tanggal mulai.', 'danger', $kembali);
        }

        $tujuan = $this->input->post('tujuan', true);
        $harian = $this->input->post('harian', true);
        if (!is_numeric($tujuan) || (float) $tujuan < 0) $this->_pesan('Tujuan harus berupa angka (0 atau lebih).', 'danger', $kembali);
        if (!is_numeric($harian) || (float) $harian < 0) $this->_pesan('Target harian harus berupa angka (0 atau lebih).', 'danger', $kembali);

        // Periode baru harus SESUDAH periode terakhir; mengubah masa lalu akan menggeser
        // saldo target yang sudah berjalan.
        $akhir = $this->Afst_mod->afstperiodeterakhir($pos['id']);
        if ($akhir && $mulai <= $akhir['mulai']) {
            $this->_pesan('Tanggal mulai harus sesudah periode terakhir (' . $akhir['mulai'] . ').', 'danger', $kembali);
        }

        $ket = trim((string) $this->input->post('keterangan', true));
        if (strlen($ket) > 255) $this->_pesan('Keterangan maksimal 255 karakter.', 'danger', $kembali);

        $this->Afst_mod->afstperiodetambah(
            $pos['id'], $mulai, $selesai, $tujuan, $harian,
            $this->input->post('termasuk_tarik') ? 1 : 0, $ket
        );
        $this->_pesan('Periode target baru untuk ' . $pos['nama'] . ' berlaku sejak ' . $mulai . '.', 'success', $kembali);
    }

    // =====================================================================
    // KELOLA: pos, periode target, dan sinkron_mulai
    // =====================================================================

    // Halaman Kelola: daftar pos + tambah pos + atur sinkron AFK
    public function kelola()
    {
        $this->_wajibTerpasang();
        $this->_layout('afst/kelola', [
            'judul'    => 'Kelola Afst',
            'daftar'   => $this->Afst_mod->afstgetsemuapos(),
            'kategori' => $this->Afst_mod->afstgetkategori(),
            'catTransfer' => $this->Afst_mod->afstcatidtransfer(),
            'urutanBerikut' => $this->Afst_mod->afstposurutanberikut(),
            'hariIni'  => date('Y-m-d'),
        ]);
    }

    // Tambah pos. Penjaga hitungan ganda: satu kategori AFK tidak boleh dibaca dua pos
    // yang salah satunya membaca "semua transaksi kategori" (butuh_kode = 0).
    public function postambah()
    {
        if (!$this->input->post()) redirect('afst/kelola');
        $this->_wajibTerpasang();

        $kode = strtolower(trim((string) $this->input->post('kode', true)));
        if (!preg_match('/^[a-z][a-z0-9]{1,14}$/', $kode)) {
            $this->_pesan('Kode harus 2-15 karakter: huruf kecil/angka, diawali huruf (contoh: dnx). Tidak bisa diubah setelah dibuat.', 'danger', 'afst/kelola');
        }
        if ($this->Afst_mod->afstposkodeada($kode)) {
            $this->_pesan("Kode \"$kode\" sudah dipakai pos lain.", 'danger', 'afst/kelola');
        }

        $nama = trim((string) $this->input->post('nama', true));
        if ($nama === '' || strlen($nama) > 63) $this->_pesan('Nama pos wajib diisi (maksimal 63 karakter).', 'danger', 'afst/kelola');

        $bagian = (string) $this->input->post('bagian', true);
        if (!in_array($bagian, ['sedekah', 'tabungan'], true)) $this->_pesan('Bagian harus sedekah atau tabungan.', 'danger', 'afst/kelola');

        $catid = (string) $this->input->post('catid', true);
        if (!ctype_digit($catid) || !$this->Afst_mod->afstkategoriada($catid)) {
            $this->_pesan('Kategori AFK tidak ditemukan.', 'danger', 'afst/kelola');
        }
        if ((int) $catid === $this->Afst_mod->afstcatidtransfer()) {
            $this->_pesan('Kategori "Transfer Afst" tidak bisa dijadikan kategori pos.', 'danger', 'afst/kelola');
        }

        $butuh = $this->input->post('butuh_kode') ? 1 : 0;
        $lain  = $this->Afst_mod->afstposdicatid($catid);
        if ($lain) {
            $nm = implode(', ', array_column($lain, 'nama'));
            if (!$butuh) {
                $this->_pesan("Kategori ini sudah dipakai pos lain ($nm). Pos baru harus memakai kode di awal deskripsi (centang \"butuh kode\"), kalau tidak transaksi yang sama terbaca dua kali.", 'danger', 'afst/kelola');
            }
            foreach ($lain as $l) {
                if (!(int) $l['butuh_kode']) {
                    $this->_pesan("Pos \"{$l['nama']}\" membaca SEMUA transaksi kategori ini, jadi kategori ini tidak bisa dibagi dengan pos lain. Pilih kategori AFK lain.", 'danger', 'afst/kelola');
                }
            }
        }

        $urutan = trim((string) $this->input->post('urutan', true));
        if ($urutan === '') {
            $urutan = $this->Afst_mod->afstposurutanberikut();
        } elseif (!ctype_digit($urutan) || (int) $urutan > 9999) {
            $this->_pesan('Urutan harus berupa angka bulat 0 sampai 9999.', 'danger', 'afst/kelola');
        }

        $this->Afst_mod->afstpostambah($kode, $nama, $bagian, $catid, $butuh, $urutan);
        $this->_pesan("Pos \"$nama\" ditambahkan. Buat periode targetnya di halaman pos.", 'success', 'afst/pos/' . $kode);
    }

    // Ubah nama, bagian, urutan. Kode, kategori, dan butuh_kode tidak diubah dari sini
    // (mengubahnya menggeser saldo secara diam-diam; lakukan lewat SQL bila memang perlu).
    public function posedit($id = null)
    {
        if (!$this->input->post()) redirect('afst/kelola');
        $this->_wajibTerpasang();

        $pos = $this->Afst_mod->afstgetposbyid($id);
        if (!$pos) $this->_pesan('Pos tidak ditemukan.', 'danger', 'afst/kelola');

        $nama = trim((string) $this->input->post('nama', true));
        if ($nama === '' || strlen($nama) > 63) $this->_pesan('Nama pos wajib diisi (maksimal 63 karakter).', 'danger', 'afst/kelola');

        $bagian = (string) $this->input->post('bagian', true);
        if (!in_array($bagian, ['sedekah', 'tabungan'], true)) $this->_pesan('Bagian harus sedekah atau tabungan.', 'danger', 'afst/kelola');

        $urutan = trim((string) $this->input->post('urutan', true));
        if (!ctype_digit($urutan) || (int) $urutan > 9999) $this->_pesan('Urutan harus berupa angka bulat 0 sampai 9999.', 'danger', 'afst/kelola');

        $this->Afst_mod->afstposedit($pos['id'], $nama, $bagian, $urutan);
        $this->_pesan("Pos \"$nama\" diperbarui.", 'success', 'afst/kelola');
    }

    // Aktifkan/nonaktifkan pos. Pos nonaktif disembunyikan dari dashboard, tetapi saldonya
    // TETAP dihitung di Kas Afst (uangnya ada).
    public function posaktif($id = null)
    {
        if (!$this->input->post()) redirect('afst/kelola');
        $this->_wajibTerpasang();

        $pos = $this->Afst_mod->afstgetposbyid($id);
        if (!$pos) $this->_pesan('Pos tidak ditemukan.', 'danger', 'afst/kelola');

        $aktif = $this->input->post('aktif') == '1';
        $this->Afst_mod->afstposaktif($pos['id'], $aktif);

        $pesan = $aktif ? "Pos \"{$pos['nama']}\" diaktifkan." : "Pos \"{$pos['nama']}\" dinonaktifkan (riwayat tetap tersimpan).";
        if (!$aktif) {
            foreach ($this->Afst_mod->afstgetsemuapos() as $r) {
                if ((int) $r['id'] === (int) $pos['id'] && abs((float) $r['saldo']) > 0.5) {
                    $pesan .= ' Perhatian: pos ini masih bersaldo Rp ' . number_format((float) $r['saldo'], 0, ',', '.') . ' dan tetap dihitung di Kas Afst.';
                }
            }
        }
        $this->_pesan($pesan, $aktif ? 'success' : 'warning', 'afst/kelola');
    }

    // ---- sinkron_mulai --------------------------------------------------

    // Pratinjau: apa yang berubah bila sinkron_mulai = $tanggal untuk $kode ('semua' = semua pos aktif).
    public function sinkron($kode = 'semua', $tanggal = null)
    {
        $this->_wajibTerpasang();

        $tgl = $this->_tanggal($tanggal);
        if ($tgl === null) {
            show_404();
            return;
        }

        if ($kode === 'semua') {
            $posList = array_values(array_filter($this->Afst_mod->afstgetsemuapos(), fn($r) => (int) $r['aktif'] === 1));
        } else {
            $pos = $this->Afst_mod->afstgetpos($kode);
            if (!$pos) {
                show_404();
                return;
            }
            $posList = [$pos];
        }

        $daftar = [];
        $adaSelisih = false;
        foreach ($posList as $p) {
            $pv = $this->Afst_mod->afstsinkronpreview($p['id'], $tgl);
            if ($pv['ada_selisih']) $adaSelisih = true;
            $daftar[] = ['pos' => $p, 'pv' => $pv];
        }

        $this->_layout('afst/sinkron', [
            'judul'      => 'Atur sinkron AFK',
            'kode'       => $kode,
            'tanggal'    => $tgl,
            'daftar'     => $daftar,
            'adaSelisih' => $adaSelisih,
            'hariIni'    => date('Y-m-d'),
        ]);
    }

    // Terapkan sinkron_mulai. Bila ada bulan yang Excel-nya belum sama dengan AFK,
    // wajib dicentang "paham" (data Excel pada/sesudah tanggal itu akan diabaikan).
    public function sinkronsimpan()
    {
        if (!$this->input->post()) redirect('afst/kelola');
        $this->_wajibTerpasang();

        $kode = (string) $this->input->post('kode', true);
        $tgl  = $this->_tanggal($this->input->post('tanggal', true));
        if ($tgl === null) $this->_pesan('Tanggal sinkron tidak valid.', 'danger', 'afst/kelola');

        if ($kode === 'semua') {
            $posList = array_values(array_filter($this->Afst_mod->afstgetsemuapos(), fn($r) => (int) $r['aktif'] === 1));
        } else {
            $pos = $this->Afst_mod->afstgetpos($kode);
            if (!$pos) $this->_pesan('Pos tidak ditemukan.', 'danger', 'afst/kelola');
            $posList = [$pos];
        }

        $adaSelisih = false;
        foreach ($posList as $p) {
            if ($this->Afst_mod->afstsinkronpreview($p['id'], $tgl)['ada_selisih']) $adaSelisih = true;
        }
        if ($adaSelisih && !$this->input->post('paham')) {
            $this->_pesan('Ada bulan yang catatan Excel-nya belum sama dengan AFK. Centang "saya paham" untuk melanjutkan.', 'danger', 'afst/sinkron/' . $kode . '/' . $tgl);
        }

        foreach ($posList as $p) $this->Afst_mod->afstsinkronatur($p['id'], $tgl);
        $this->_pesan('Sinkron AFK berlaku sejak ' . $tgl . ' untuk ' . count($posList) . ' pos.', 'success', 'afst/kelola');
    }

    // Kembali ke "hanya riwayat Excel" (setoran dari AFK tidak dibaca lagi).
    public function sinkronreset($kode = null)
    {
        if (!$this->input->post()) redirect('afst/kelola');
        $this->_wajibTerpasang();

        if ($kode === 'semua') {
            $posList = $this->Afst_mod->afstgetsemuapos();
        } else {
            $pos = $this->Afst_mod->afstgetpos((string) $kode);
            if (!$pos) $this->_pesan('Pos tidak ditemukan.', 'danger', 'afst/kelola');
            $posList = [$pos];
        }
        foreach ($posList as $p) $this->Afst_mod->afstsinkronatur($p['id'], null);
        $this->_pesan('Sinkron AFK dimatikan untuk ' . count($posList) . ' pos (hanya riwayat Excel yang dibaca).', 'warning', 'afst/kelola');
    }

    // ---- periode: ubah / hapus ------------------------------------------

    // Ubah periode. target_harian hanya boleh diubah pada periode TERAKHIR (berlaku mundur sejak
    // tanggal mulainya; untuk mengubah laju mulai hari ini, buat periode baru).
    public function periodeedit($id = null)
    {
        if (!$this->input->post()) redirect('afst');
        $this->_wajibTerpasang();

        $per = $this->Afst_mod->afstgetperiodebyid($id);
        if (!$per) $this->_pesan('Periode tidak ditemukan.', 'danger', 'afst');
        $pos = $this->Afst_mod->afstgetposbyid($per['pos_id']);
        $kembali = 'afst/pos/' . $pos['kode'];

        $selesaiMentah = trim((string) $this->input->post('selesai', true));
        $selesai = null;
        if ($selesaiMentah !== '') {
            $selesai = $this->_tanggal($selesaiMentah);
            if ($selesai === null) $this->_pesan('Tanggal selesai tidak valid.', 'danger', $kembali);
            if ($selesai < $per['mulai']) $this->_pesan('Tanggal selesai tidak boleh sebelum tanggal mulai periode.', 'danger', $kembali);
        }

        $tujuan = $this->input->post('tujuan', true);
        if (!is_numeric($tujuan) || (float) $tujuan < 0) $this->_pesan('Tujuan harus berupa angka (0 atau lebih).', 'danger', $kembali);

        $terakhir = $this->Afst_mod->afstperiodeterakhir($pos['id']);
        $harian = null;
        if ($terakhir && (int) $terakhir['id'] === (int) $per['id']) {
            $h = $this->input->post('harian', true);
            if (!is_numeric($h) || (float) $h < 0) $this->_pesan('Target harian harus berupa angka (0 atau lebih).', 'danger', $kembali);
            $harian = $h;
        }

        $ket = trim((string) $this->input->post('keterangan', true));
        if (strlen($ket) > 255) $this->_pesan('Keterangan maksimal 255 karakter.', 'danger', $kembali);

        $this->Afst_mod->afstperiodeedit($per['id'], $selesai, $tujuan, $harian, $this->input->post('termasuk_tarik') ? 1 : 0, $ket);
        $this->_pesan('Periode ' . $per['mulai'] . ' diperbarui.', 'success', $kembali);
    }

    // Hapus periode TERAKHIR (bukan satu-satunya). Menghapus periode tengah akan memperpanjang
    // periode sebelumnya sehingga mengubah saldo target masa lalu, jadi tidak diizinkan.
    public function periodehapus($id = null)
    {
        if (!$this->input->post()) redirect('afst');
        $this->_wajibTerpasang();

        $per = $this->Afst_mod->afstgetperiodebyid($id);
        if (!$per) $this->_pesan('Periode tidak ditemukan.', 'danger', 'afst');
        $pos = $this->Afst_mod->afstgetposbyid($per['pos_id']);
        $kembali = 'afst/pos/' . $pos['kode'];

        $terakhir = $this->Afst_mod->afstperiodeterakhir($pos['id']);
        if (!$terakhir || (int) $terakhir['id'] !== (int) $per['id']) {
            $this->_pesan('Hanya periode terakhir yang boleh dihapus.', 'danger', $kembali);
        }
        if ($this->Afst_mod->afstjumlahperiode($pos['id']) <= 1) {
            $this->_pesan('Periode satu-satunya tidak bisa dihapus (pos butuh minimal satu periode).', 'danger', $kembali);
        }
        $this->Afst_mod->afstperiodehapus($per['id']);
        $this->_pesan('Periode ' . $per['mulai'] . ' dihapus.', 'success', $kembali);
    }

    // =====================================================================
    // GRAFIK PROGRES
    // =====================================================================

    private function _json($data, $status = 200)
    {
        $this->output
            ->set_status_header($status)
            ->set_content_type('application/json')
            ->set_output(json_encode($data));
    }

    // Halaman grafik. Tanpa kode: ringkasan semua pos (grid grafik kecil).
    // Dengan kode: grafik rinci satu pos.
    public function grafik($kode = null)
    {
        $this->_wajibTerpasang();

        if ($kode === null) {
            $this->_layout('afst/grafik_semua', [
                'judul'   => 'Grafik progres - semua pos',
                'posList' => array_values(array_filter($this->Afst_mod->afstgetsemuapos(), fn($r) => (int) $r['aktif'] === 1)),
            ]);
            return;
        }

        $pos = $this->Afst_mod->afstgetpos($kode);
        if (!$pos) {
            show_404();
            return;
        }
        $this->_layout('afst/grafik_pos', [
            'judul' => 'Grafik progres - ' . $pos['nama'],
            'pos'   => $pos,
        ]);
    }

    // Data grafik (JSON). /afst/grafik_data/<kode|semua>/<rentang>
    //   rentang: 3b, 6b, 12b (bulan terakhir), semua (sejak pos dimulai), tenggat (periode berjalan sampai tenggatnya)
    public function grafik_data($kode = 'semua', $rentang = '12b')
    {
        if (!$this->Afst_mod->afsttersedia()) {
            $this->_json(['error' => 'Afst belum dipasang'], 500);
            return;
        }
        if (!in_array($rentang, ['3b', '6b', '12b', 'semua', 'tenggat'], true)) {
            $this->_json(['error' => 'rentang tidak dikenal'], 400);
            return;
        }

        $hariIni = date('Y-m-d');
        $ringkas = [];
        foreach ($this->Afst_mod->afstgetposisi($hariIni) as $r) {
            $ringkas[$r['kode']] = [
                'saldo_riil'     => (float) $r['saldo_riil'],
                'saldo_target'   => (float) $r['saldo_target'],
                'kurang'         => (float) $r['kurang'],
                'tujuan'         => $r['tujuan'] === null ? null : (float) $r['tujuan'],
                'progres'        => $r['progres_persen'] === null ? null : (float) $r['progres_persen'],
                'tenggat'        => $r['tenggat'],
                'hari_tersisa'   => $r['hari_tersisa'] === null ? null : (int) $r['hari_tersisa'],
                'perlu_per_hari' => $r['perlu_per_hari'] === null ? null : (float) $r['perlu_per_hari'],
                'emas'           => $r['emas'] === null ? null : (float) $r['emas'],
                'total'          => $r['total'] === null ? null : (float) $r['total'],
            ];
        }
        $mundur = ['3b' => '-3 months', '6b' => '-6 months', '12b' => '-12 months'];

        // ---- semua pos (grid ringkas) ----
        if ($kode === 'semua') {
            if ($rentang === 'tenggat') {
                $this->_json(['error' => 'rentang "tenggat" hanya untuk satu pos'], 400);
                return;
            }
            $posList = array_values(array_filter($this->Afst_mod->afstgetsemuapos(), fn($r) => (int) $r['aktif'] === 1));
            if ($rentang === 'semua') {
                $dari = $hariIni;
                foreach ($posList as $p) {
                    $m = $this->Afst_mod->afstmulaipos($p['id']);
                    if ($m !== null && $m < $dari) $dari = $m;
                }
            } else {
                $dari = date('Y-m-d', strtotime($mundur[$rentang]));
            }
            $hasil = ['rentang' => $rentang, 'dari' => $dari, 'sampai' => $hariIni, 'labels' => [], 'pos' => []];
            foreach ($posList as $p) {
                $sr = $this->Afst_mod->afstserie($p['id'], $dari, $hariIni, 120, false, $p['kode']);
                $hasil['labels'] = $sr['labels'];
                $hasil['pos'][] = [
                    'kode' => $p['kode'], 'nama' => $p['nama'], 'bagian' => $p['bagian'],
                    'riil' => $sr['riil'], 'target' => $sr['target'], 'total' => $sr['total'] ?? null,
                    'ringkas' => $ringkas[$p['kode']] ?? null,
                ];
            }
            $this->_json($hasil);
            return;
        }

        // ---- satu pos (grafik rinci) ----
        $pos = $this->Afst_mod->afstgetpos($kode);
        if (!$pos) {
            $this->_json(['error' => 'pos tidak ditemukan'], 404);
            return;
        }
        $mulaiPos = $this->Afst_mod->afstmulaipos($pos['id']);
        $sampai = $hariIni;
        if ($rentang === 'semua') {
            $dari = $mulaiPos ?? $hariIni;
        } elseif ($rentang === 'tenggat') {
            $per = $this->Afst_mod->afstperiodepada($pos['id'], $hariIni);
            $dari = $per ? $per['mulai'] : ($mulaiPos ?? $hariIni);
            $sampai = ($per && $per['selesai']) ? $per['selesai'] : date('Y-m-d', strtotime('+90 days'));
            if ($sampai < $hariIni) $sampai = $hariIni;
        } else {
            $dari = date('Y-m-d', strtotime($mundur[$rentang]));
            if ($mulaiPos !== null && $dari < $mulaiPos) $dari = $mulaiPos;   // tidak menampilkan ruang kosong sebelum pos dimulai
        }

        $sr = $this->Afst_mod->afstserie($pos['id'], $dari, $sampai, 220, true, $pos['kode']);
        $sr['pos']     = ['kode' => $pos['kode'], 'nama' => $pos['nama'], 'bagian' => $pos['bagian']];
        $sr['rentang'] = $rentang;
        $sr['dari']    = $dari;
        $sr['sampai']  = $sampai;
        $sr['hari_ini'] = $hariIni;
        $sr['ringkas'] = $ringkas[$pos['kode']] ?? null;
        $this->_json($sr);
    }
}
