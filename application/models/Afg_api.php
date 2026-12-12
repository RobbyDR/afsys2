<?php

// Pengambil harga emas dari logam-mulia-api (proyek komunitas, BUKAN API resmi Antam):
//   https://github.com/iamutaki/logam-mulia-api
// Dijalankan HANYA saat tombol "Update harga" ditekan (aplikasi berjalan di XAMPP lokal yang bisa mati).
//
// Prinsip:
//   * Sumber dicoba BERURUTAN (SUMBER). Data yang basi (lebih tua dari UMUR_MAKS hari) dibuang, jadi
//     sumber yang berhenti merekam otomatis dilewati dan sumber berikutnya dipakai.
//   * Yang diambil hanya Antam 1 gram. Baris "Certicard", "Gift", dst. dibuang, karena
//     di respons nyata ada baris Certicard 100 gram yang tertulis weight=1.
//   * Harga yang baru dibaca diperiksa terhadap harga tercatat 7 hari terakhir. Lonjakan > LONJAKAN
//     dianggap salah baca dan TIDAK disimpan.
//   * Riwayat dipakai untuk menambal tanggal yang bolong; tanggal yang sudah ada tidak pernah ditimpa.
class Afg_api extends CI_Model
{
    const SUMBER    = ['logammulia', 'anekalogam'];            // urutan prioritas
    const BASE      = 'https://logam-mulia-api.iamutaki.workers.dev';
    const UMUR_MAKS = 7;                                       // hari
    const LONJAKAN  = 0.25;                                    // 25% dalam 7 hari
    const KECUALI   = '/certicard|gramasi|batik|gift|imlek|idul|natal|dinar|perak|silver|koin|edisi|series/i';

    // Alamat dasar API. Variabel lingkungan AFG_API_BASE dan AFG_API_TIMEOUT hanya untuk pengujian.
    public function base()
    {
        $b = getenv('AFG_API_BASE');
        return rtrim(($b !== false && $b !== '') ? $b : self::BASE, '/');
    }

    private function timeout()
    {
        $t = getenv('AFG_API_TIMEOUT');
        return ($t !== false && ctype_digit((string) $t) && (int) $t > 0) ? (int) $t : 25;
    }

    // ------------------------------------------------------------------
    // HTTP
    // ------------------------------------------------------------------
    public function galatcurl($errno, $pesan)
    {
        $errno = (int) $errno;
        if (in_array($errno, [35, 51, 53, 54, 58, 59, 60, 77, 83], true)) {
            return 'Sertifikat SSL tidak bisa diverifikasi (cURL ' . $errno . '). Di XAMPP Windows, isi curl.cainfo (dan openssl.cafile) di php.ini '
                . 'dengan path cacert.pem, mis. C:\\xampp\\php\\extras\\ssl\\cacert.pem, lalu restart Apache.';
        }
        if ($errno === 6) return 'Nama server tidak ditemukan (internet atau DNS bermasalah).';
        if ($errno === 7) return 'Tidak bisa terhubung ke server API.';
        if ($errno === 28) return 'Waktu habis menunggu server API (' . $this->timeout() . ' detik).';
        return 'Gagal menghubungi API (cURL ' . $errno . ': ' . $pesan . ').';
    }

    // Terjemahkan galat jalur cadangan (tanpa cURL). $lama = detik yang terpakai sampai gagal: PHP hanya menulis
    // "HTTP request failed!" pada timeout baca, jadi kegagalan yang mendekati batas waktu dianggap timeout.
    public function galatstream($pesan, $lama = 0.0)
    {
        $m = strtolower((string) $pesan);
        if ($lama >= $this->timeout() * 0.9) return 'Waktu habis menunggu server API (' . $this->timeout() . ' detik).';
        if (strpos($m, 'timed out') !== false || strpos($m, 'timeout') !== false) return 'Waktu habis menunggu server API (' . $this->timeout() . ' detik).';
        if (strpos($m, 'refused') !== false || strpos($m, 'unreachable') !== false) return 'Tidak bisa terhubung ke server API.';
        if (strpos($m, 'getaddrinfo') !== false || strpos($m, 'getaddresses') !== false || strpos($m, 'name or service') !== false) {
            return 'Nama server tidak ditemukan (internet atau DNS bermasalah).';
        }
        if (strpos($m, 'ssl') !== false || strpos($m, 'certificate') !== false) {
            return 'Sertifikat SSL tidak bisa diverifikasi. Di XAMPP Windows, isi curl.cainfo dan openssl.cafile di php.ini dengan path cacert.pem, '
                . 'mis. C:\\xampp\\php\\extras\\ssl\\cacert.pem, lalu restart Apache.';
        }
        return 'Gagal menghubungi API: ' . ($pesan !== '' ? $pesan : 'ekstensi cURL tidak aktif dan allow_url_fopen mati') . '.';
    }

    // GET dengan batas waktu. Mengembalikan ['status' => int, 'body' => string, 'galat' => string].
    public function http($url)
    {
        $t = $this->timeout();
        // AFG_API_TANPA_CURL=1 hanya untuk pengujian jalur cadangan.
        if (function_exists('curl_init') && getenv('AFG_API_TANPA_CURL') !== '1') {
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_MAXREDIRS      => 3,
                CURLOPT_CONNECTTIMEOUT => min(8, $t),
                CURLOPT_TIMEOUT        => $t,
                CURLOPT_HTTPHEADER     => ['Accept: application/json'],
                CURLOPT_USERAGENT      => 'AFG/1.0',
            ]);
            $body = curl_exec($ch);
            $errno = curl_errno($ch);
            $err = curl_error($ch);
            $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            if ($body === false) return ['status' => 0, 'body' => '', 'galat' => $this->galatcurl($errno, $err)];
            return ['status' => $status, 'body' => (string) $body, 'galat' => ''];
        }

        // Tanpa ekstensi cURL: pakai allow_url_fopen.
        $ctx = stream_context_create(['http' => ['timeout' => $t, 'header' => "Accept: application/json\r\n", 'ignore_errors' => true]]);
        // CodeIgniter memasang penangani galat sendiri sehingga error_get_last() kosong; tangkap pesannya langsung.
        $pesanGalat = '';
        set_error_handler(function ($no, $str) use (&$pesanGalat) {
            $pesanGalat .= ($pesanGalat !== '' ? ' ' : '') . $str;
            return true;
        });
        $mulai = microtime(true);
        $body = file_get_contents($url, false, $ctx);
        $lama = microtime(true) - $mulai;
        restore_error_handler();
        if ($body === false) return ['status' => 0, 'body' => '', 'galat' => $this->galatstream($pesanGalat, $lama)];

        $status = 0;
        if (isset($http_response_header[0]) && preg_match('#\s(\d{3})\s#', $http_response_header[0], $m)) $status = (int) $m[1];
        return ['status' => $status, 'body' => (string) $body, 'galat' => ''];
    }

    // ------------------------------------------------------------------
    // Membaca respons (fungsi murni, mudah diuji)
    // ------------------------------------------------------------------
    public function tanggalvalid($s)
    {
        $s = substr(trim((string) $s), 0, 10);
        $d = DateTime::createFromFormat('Y-m-d', $s);
        return ($d && $d->format('Y-m-d') === $s) ? $s : null;
    }

    // Semua baris yang lolos sebagai "Antam emas batangan 1 gram" (harga jual > 0, buyback <= jual).
    public function kandidat(array $rows)
    {
        $out = [];
        foreach ($rows as $i => $r) {
            if (!is_array($r)) continue;
            if (!isset($r['weight']) || !is_numeric($r['weight']) || abs((float) $r['weight'] - 1.0) > 1e-9) continue;

            $unit = strtolower(trim((string) ($r['weightUnit'] ?? 'gr')));
            if ($unit !== '' && !in_array($unit, ['gr', 'g', 'gram'], true)) continue;

            $mat = strtolower(trim((string) ($r['material'] ?? 'gold')));
            if ($mat !== '' && !in_array($mat, ['gold', 'emas'], true)) continue;

            $tipe = (string) ($r['materialType'] ?? '');
            if (preg_match(self::KECUALI, $tipe)) continue;      // mis. "Certicard gramasi 100 gram" yang weight-nya 1

            if (!isset($r['sellPrice']) || !is_numeric($r['sellPrice']) || (float) $r['sellPrice'] <= 0) continue;
            $jual = (float) $r['sellPrice'];
            $buy = (isset($r['buybackPrice']) && is_numeric($r['buybackPrice']) && (float) $r['buybackPrice'] > 0) ? (float) $r['buybackPrice'] : null;
            if ($buy !== null && $buy > $jual) continue;         // tertukar / tidak masuk akal

            $tgl = $this->tanggalvalid($r['recordedDate'] ?? '');
            if ($tgl === null) continue;

            $out[] = [
                'tgl' => $tgl, 'jual' => $jual, 'buyback' => $buy, 'tipe' => $tipe,
                'antam' => preg_match('/antam/i', $tipe) ? 1 : 0,
                'tahun' => preg_match('/(20\d{2})/', $tipe, $m) ? (int) $m[1] : 0,
                'idx' => $i, 'mentah' => $r,
            ];
        }
        return $out;
    }

    // Terbaik di antara kandidat satu tanggal: Antam dulu, lalu produksi tahun terbaru, lalu yang terakhir tertulis.
    public function terbaik(array $kand)
    {
        usort($kand, function ($a, $b) {
            return [$b['antam'], $b['tahun'], $b['idx']] <=> [$a['antam'], $a['tahun'], $a['idx']];
        });
        return $kand ? $kand[0] : null;
    }

    // Kelompokkan per tanggal -> satu kandidat terbaik per tanggal.
    public function pertanggal(array $kand)
    {
        $grup = [];
        foreach ($kand as $k) $grup[$k['tgl']][] = $k;
        $hasil = [];
        foreach ($grup as $tgl => $daftar) $hasil[$tgl] = $this->terbaik($daftar);
        ksort($hasil);
        return $hasil;
    }

    // Ambil & periksa satu respons JSON API. ['ok' => bool, 'galat' => string, 'rows' => array, 'body' => string].
    private function ambil($url)
    {
        $h = $this->http($url);
        if ($h['galat'] !== '') return ['ok' => false, 'galat' => $h['galat'], 'rows' => [], 'body' => ''];
        if ($h['status'] !== 200) return ['ok' => false, 'galat' => 'Server API membalas HTTP ' . $h['status'] . '.', 'rows' => [], 'body' => ''];

        $d = json_decode($h['body'], true);
        if (json_last_error() !== JSON_ERROR_NONE || !is_array($d)) return ['ok' => false, 'galat' => 'Respons API bukan JSON yang valid.', 'rows' => [], 'body' => ''];
        if (empty($d['success'])) return ['ok' => false, 'galat' => 'API menyatakan permintaan gagal.', 'rows' => [], 'body' => ''];
        if (!isset($d['data']) || !is_array($d['data']) || !$d['data']) return ['ok' => false, 'galat' => 'API tidak mengembalikan data.', 'rows' => [], 'body' => ''];
        return ['ok' => true, 'galat' => '', 'rows' => $d['data'], 'body' => $h['body']];
    }

    // Harga terbaru dari satu sumber.
    public function ambilsekarang($sumber)
    {
        $r = $this->ambil($this->base() . '/api/prices/' . rawurlencode($sumber));
        if (!$r['ok']) return $r;

        $kand = $this->kandidat($r['rows']);
        if (!$kand) return ['ok' => false, 'galat' => 'tidak ada baris Antam 1 gram yang valid di respons.'];

        $terbaru = max(array_column($kand, 'tgl'));
        $pilih = $this->terbaik(array_values(array_filter($kand, fn($k) => $k['tgl'] === $terbaru)));

        $hariIni = date('Y-m-d');
        if ($pilih['tgl'] > date('Y-m-d', strtotime('+1 day'))) return ['ok' => false, 'galat' => 'tanggal data (' . $pilih['tgl'] . ') ada di masa depan.'];
        $umur = (int) floor((strtotime($hariIni) - strtotime($pilih['tgl'])) / 86400);
        if ($umur > self::UMUR_MAKS) {
            return ['ok' => false, 'galat' => 'data terakhir ' . date('d-m-Y', strtotime($pilih['tgl'])) . ' (' . $umur . ' hari lalu), dianggap basi; sumber ini sepertinya berhenti merekam.'];
        }
        return ['ok' => true, 'sumber' => $sumber, 'tgl' => $pilih['tgl'], 'jual' => $pilih['jual'], 'buyback' => $pilih['buyback'], 'tipe' => $pilih['tipe'], 'mentah' => $r['body']];
    }

    // Riwayat (weight=1) dari satu sumber: [tanggal => kandidat terbaik]. Tanggal masa depan dibuang.
    public function ambilriwayat($sumber)
    {
        $r = $this->ambil($this->base() . '/api/prices/' . rawurlencode($sumber) . '/history?weight=1&length=1000');
        if (!$r['ok']) return $r;

        $batas = date('Y-m-d', strtotime('+1 day'));
        $data = array_filter($this->pertanggal($this->kandidat($r['rows'])), fn($k) => $k['tgl'] <= $batas);
        if (!$data) return ['ok' => false, 'galat' => 'riwayat tidak memuat baris Antam 1 gram yang valid.'];
        return ['ok' => true, 'sumber' => $sumber, 'data' => $data];
    }

    // Lonjakan tidak wajar dibanding harga tercatat sebelum $tgl (maks 7 hari ke belakang); pesan galat atau null.
    public function ceklonjakan($tgl, $jual)
    {
        $this->load->model('Afg_mod');
        $p = $this->Afg_mod->afghargasebelum($tgl, 7);
        if (!$p || (float) $p['harga_jual'] <= 0) return null;
        $selisih = abs($jual - (float) $p['harga_jual']) / (float) $p['harga_jual'];
        if ($selisih <= self::LONJAKAN) return null;
        return 'harga Rp ' . number_format($jual, 0, ',', '.') . ' berbeda ' . number_format(100 * $selisih, 0) . '% dari Rp '
            . number_format((float) $p['harga_jual'], 0, ',', '.') . ' (' . date('d-m-Y', strtotime($p['tanggal'])) . '), dianggap salah baca dan tidak disimpan.';
    }

    // ------------------------------------------------------------------
    // Orkestrasi: harga terbaru dari sumber pertama yang sehat + (opsional) tambal bolong dari riwayat.
    // ------------------------------------------------------------------
    public function update($tambal = true)
    {
        $this->load->model('Afg_mod');
        $lap = ['sekarang' => null, 'tambal' => 0, 'tambal_sumber' => [], 'catatan' => []];

        foreach (self::SUMBER as $s) {
            $r = $this->ambilsekarang($s);
            if (!$r['ok']) {
                $lap['catatan'][] = $s . ': ' . $r['galat'];
                continue;
            }
            $lonjak = $this->ceklonjakan($r['tgl'], $r['jual']);
            if ($lonjak) {
                $lap['catatan'][] = $s . ': ' . $lonjak;
                continue;
            }
            $this->Afg_mod->afghargasimpan($r['tgl'], $r['jual'], $r['buyback'], $s, $r['tipe'], $r['mentah']);
            $lap['sekarang'] = $r;
            break;
        }

        if ($tambal) {
            foreach (self::SUMBER as $s) {
                $h = $this->ambilriwayat($s);
                if (!$h['ok']) {
                    $lap['catatan'][] = 'riwayat ' . $s . ': ' . $h['galat'];
                    continue;
                }
                $n = 0;
                foreach ($h['data'] as $tgl => $d) {
                    if ($this->Afg_mod->afghargasisip($tgl, $d['jual'], $d['buyback'], $s, $d['tipe'], json_encode($d['mentah']))) $n++;
                }
                if ($n) {
                    $lap['tambal'] += $n;
                    $lap['tambal_sumber'][$s] = $n;
                }
            }
        }
        return $lap;
    }

    // Susun pesan hasil update untuk pengguna. ['tipe' => success|warning|danger, 'teks' => string].
    public function pesan(array $lap, $tambal)
    {
        $bagian = [];
        $tipe = 'success';
        if ($lap['sekarang']) {
            $r = $lap['sekarang'];
            $bagian[] = 'Harga ' . date('d-m-Y', strtotime($r['tgl'])) . ' dari ' . $r['sumber'] . ': jual Rp ' . number_format($r['jual'], 0, ',', '.')
                . ($r['buyback'] !== null ? ', buyback Rp ' . number_format($r['buyback'], 0, ',', '.') : ', buyback tidak tersedia') . '.';
        } else {
            $tipe = 'danger';
            $bagian[] = 'Harga terbaru TIDAK berhasil diambil. Isi manual lewat form harga bila perlu.';
        }
        if ($lap['tambal'] > 0) {
            $per = [];
            foreach ($lap['tambal_sumber'] as $s => $n) $per[] = "$s $n";
            $bagian[] = 'Ditambal ' . $lap['tambal'] . ' tanggal dari riwayat (' . implode(', ', $per) . ').';
        } elseif ($tambal && $lap['sekarang']) {
            $bagian[] = 'Tidak ada tanggal bolong yang perlu ditambal.';
        }
        if ($lap['catatan']) {
            if ($tipe === 'success') $tipe = 'warning';
            $bagian[] = 'Catatan: ' . implode(' | ', $lap['catatan']);
        }
        return ['tipe' => $tipe, 'teks' => implode(' ', $bagian)];
    }
}
