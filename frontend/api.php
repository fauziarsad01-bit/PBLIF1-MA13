<?php
session_start();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

const PROGRES = ['Aktif', 'Cocok / Ditemukan', 'Dikembalikan', 'Ditutup'];

function out($d, int $c = 200): void { http_response_code($c); echo json_encode($d, JSON_UNESCAPED_UNICODE); exit; }
function admin(): void { if (empty($_SESSION['admin'])) out(['errors' => ['Khusus admin. Silakan login.']], 403); }
function f(string $k): string { return trim((string)($_POST[$k] ?? '')); }

require __DIR__ . '/koneksi.php';   // $pdo tersedia dari sini

try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS kategori (id INT AUTO_INCREMENT PRIMARY KEY, nama VARCHAR(50) NOT NULL UNIQUE) CHARACTER SET utf8mb4");
    $pdo->exec("CREATE TABLE IF NOT EXISTS barang (
        id INT AUTO_INCREMENT PRIMARY KEY, status ENUM('Hilang','Ditemukan') NOT NULL,
        nama VARCHAR(100) NOT NULL, kategori VARCHAR(50) NOT NULL, lokasi VARCHAR(100) NOT NULL,
        tanggal DATE NOT NULL, kontak VARCHAR(100) NOT NULL, deskripsi TEXT NOT NULL,
        foto VARCHAR(255) NOT NULL DEFAULT '', progres VARCHAR(30) NOT NULL DEFAULT 'Aktif',
        dibuat TIMESTAMP DEFAULT CURRENT_TIMESTAMP) CHARACTER SET utf8mb4");
    $pdo->exec("CREATE TABLE IF NOT EXISTS riwayat (id INT AUTO_INCREMENT PRIMARY KEY, barang_id INT NOT NULL,
        judul VARCHAR(50) NOT NULL, tanggal DATE NOT NULL) CHARACTER SET utf8mb4");
    $pdo->exec("CREATE TABLE IF NOT EXISTS klaim (id INT AUTO_INCREMENT PRIMARY KEY, barang_id INT NOT NULL,
        nama VARCHAR(100) NOT NULL, nim VARCHAR(30) NOT NULL, kontak VARCHAR(20) NOT NULL, bukti TEXT NOT NULL,
        status VARCHAR(20) NOT NULL DEFAULT 'Menunggu', dibuat TIMESTAMP DEFAULT CURRENT_TIMESTAMP) CHARACTER SET utf8mb4");
    $pdo->exec("CREATE TABLE IF NOT EXISTS admin (id INT AUTO_INCREMENT PRIMARY KEY, username VARCHAR(50) NOT NULL UNIQUE,
        password VARCHAR(255) NOT NULL, nama VARCHAR(100) NOT NULL, dibuat TIMESTAMP DEFAULT CURRENT_TIMESTAMP) CHARACTER SET utf8mb4");
    // akun admin default (hanya dibuat jika tabel admin masih kosong)
    if (!$pdo->query('SELECT COUNT(*) FROM admin')->fetchColumn())
        $pdo->prepare('INSERT INTO admin(username,password,nama) VALUES(?,?,?)')
            ->execute(['admin', password_hash('admin123', PASSWORD_DEFAULT), 'Administrator T&B']);

    // data contoh (hanya saat tabel masih kosong)
    if (!$pdo->query('SELECT COUNT(*) FROM kategori')->fetchColumn())
        $pdo->exec("INSERT INTO kategori(nama) VALUES ('Elektronik'),('Dompet & Tas'),('Dokumen'),('Kunci'),('Pakaian'),('Lainnya')");
    if (!$pdo->query('SELECT COUNT(*) FROM barang')->fetchColumn()) {
        $s = $pdo->prepare('INSERT INTO barang(status,nama,kategori,lokasi,tanggal,kontak,deskripsi,progres) VALUES(?,?,?,?,?,?,?,?)');
        $rw = $pdo->prepare('INSERT INTO riwayat(barang_id,judul,tanggal) VALUES(?,?,?)');
        $contoh = [
            ['Hilang', 'Laptop ASUS Zenbook', 'Elektronik', 'GU Lt.7', '2026-10-21', '0812-3456-7801', 'Warna abu-abu, stiker kucing di cover belakang.', 'Aktif', [['Dilaporkan', '2026-10-21']]],
            ['Ditemukan', 'Dompet Kulit Cokelat', 'Dompet & Tas', 'Kantin', '2026-10-19', '0857-1122-3344', 'Ada gantungan beruang, berisi kartu mahasiswa.', 'Cocok / Ditemukan', [['Dilaporkan', '2026-10-19'], ['Cocok / Ditemukan', '2026-10-20']]],
            ['Ditemukan', 'Kunci Motor Honda', 'Kunci', 'Parkir', '2026-10-16', '0821-5566-7788', 'Gantungan karet biru bertuliskan Polibatam.', 'Dikembalikan', [['Dilaporkan', '2026-10-16'], ['Dikembalikan', '2026-10-17']]],
            ['Hilang', 'Payung Hitam Lipat', 'Lainnya', 'Perpustakaan', '2026-10-10', '0813-9900-1122', 'Gagang kayu, ada pita merah di bagian tali.', 'Ditutup', [['Dilaporkan', '2026-10-10'], ['Ditutup', '2026-10-12']]],
        ];
        foreach ($contoh as $x) {
            $s->execute(array_slice($x, 0, 8));
            $id = $pdo->lastInsertId();
            foreach ($x[8] as $r) $rw->execute([$id, $r[0], $r[1]]);
        }
        $pdo->exec("INSERT INTO klaim(barang_id,nama,nim,kontak,bukti) SELECT id,'Rani Putri','3312501001','081200001111','Di dalam dompet ada foto keluarga dan struk kopi.' FROM barang WHERE nama='Dompet Kulit Cokelat'");
    }
} catch (PDOException $e) {
    out(['errors' => ['Koneksi database gagal: ' . $e->getMessage()]], 500);
}

$a = $_GET['a'] ?? 'data';
if ($a !== 'data' && $_SERVER['REQUEST_METHOD'] !== 'POST') out(['errors' => ['Gunakan metode POST.']], 405);

try {
    switch ($a) {

    case 'data':
        $b = $pdo->query('SELECT * FROM barang ORDER BY tanggal DESC, id DESC')->fetchAll();
        $r = $pdo->query('SELECT * FROM riwayat ORDER BY tanggal, id')->fetchAll();
        foreach ($b as &$x) {
            $x['id'] = (int)$x['id'];
            $x['riwayat'] = array_values(array_filter($r, fn($y) => $y['barang_id'] == $x['id']));
        }
        unset($x);
        $klaim = empty($_SESSION['admin']) ? [] : $pdo->query(
            "SELECT k.*, b.nama AS barang, b.deskripsi AS ciri FROM klaim k JOIN barang b ON b.id=k.barang_id
             WHERE k.status='Menunggu' ORDER BY k.id")->fetchAll();
        out(['laporan' => $b, 'kategori' => $pdo->query('SELECT * FROM kategori ORDER BY id')->fetchAll(),
             'klaim' => $klaim, 'admin' => !empty($_SESSION['admin']), 'admin_nama' => $_SESSION['admin_nama'] ?? '']);

    case 'login':
        // Hanya akun yang terdaftar di tabel admin yang bisa login
        $q = $pdo->prepare('SELECT id, password, nama FROM admin WHERE username=?'); $q->execute([f('username')]);
        $adm = $q->fetch();
        if ($adm && password_verify(f('password'), $adm['password'])) {
            session_regenerate_id(true);
            $_SESSION['admin'] = (int)$adm['id']; $_SESSION['admin_nama'] = $adm['nama'];
            out(['ok' => true, 'nama' => $adm['nama']]);
        }
        out(['errors' => ['Username atau password admin salah.']], 401);

    case 'logout':
        $_SESSION = []; session_destroy(); out(['ok' => true]);

    case 'tambah':
        $d = [];
        foreach (['status', 'nama', 'kategori', 'lokasi', 'tanggal', 'kontak', 'deskripsi'] as $k) $d[$k] = f($k);
        $err = [];
        $kat = $pdo->prepare('SELECT COUNT(*) FROM kategori WHERE nama=?'); $kat->execute([$d['kategori']]);
        if (!in_array($d['status'], ['Hilang', 'Ditemukan'], true)) $err[] = 'Jenis laporan tidak valid.';
        if ($d['nama'] === '' || mb_strlen($d['nama']) > 100) $err[] = 'Nama barang wajib diisi (maks 100 karakter).';
        if (!$kat->fetchColumn()) $err[] = 'Pilih kategori.';
        if ($d['lokasi'] === '' || mb_strlen($d['lokasi']) > 100) $err[] = 'Pilih lokasi.';
        $t = DateTime::createFromFormat('Y-m-d', $d['tanggal']);
        if (!$t || $t->format('Y-m-d') !== $d['tanggal'] || $d['tanggal'] > date('Y-m-d')) $err[] = 'Tanggal tidak valid.';
        $telp = preg_replace('/[\s\-]/', '', $d['kontak']);
        if (!preg_match('/^0\d{8,13}$/', $telp) && !filter_var($d['kontak'], FILTER_VALIDATE_EMAIL)) $err[] = 'Kontak harus nomor WA (08xx) atau email.';
        if ($d['deskripsi'] === '') $err[] = 'Ciri-ciri wajib diisi.';
        $foto = '';
        $up = $_FILES['foto'] ?? null;
        if ($up && $up['error'] === UPLOAD_ERR_OK) {
            $mimes = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
            $info = @getimagesize($up['tmp_name']);
            if (!$info || !isset($mimes[$info['mime']]) || $up['size'] > 2 * 1024 * 1024) $err[] = 'Foto harus JPG/PNG/WEBP, maks 2 MB.';
            else $foto = ['tmp' => $up['tmp_name'], 'ext' => $mimes[$info['mime']]];
        }
        if ($err) out(['errors' => $err], 422);
        $path = '';
        if ($foto) {
            if (!is_dir(__DIR__ . '/uploads')) mkdir(__DIR__ . '/uploads', 0755, true);
            $path = 'uploads/' . bin2hex(random_bytes(8)) . '.' . $foto['ext'];
            move_uploaded_file($foto['tmp'], __DIR__ . '/' . $path);
        }
        $pdo->prepare('INSERT INTO barang(status,nama,kategori,lokasi,tanggal,kontak,deskripsi,foto) VALUES(?,?,?,?,?,?,?,?)')
            ->execute([$d['status'], $d['nama'], $d['kategori'], $d['lokasi'], $d['tanggal'], $d['kontak'], $d['deskripsi'], $path]);
        $id = (int)$pdo->lastInsertId();
        $pdo->prepare('INSERT INTO riwayat(barang_id,judul,tanggal) VALUES(?,?,?)')->execute([$id, 'Dilaporkan', $d['tanggal']]);
        out(['ok' => true, 'id' => $id], 201);

    case 'klaim':
        $id = (int)f('barang_id');
        $br = $pdo->prepare('SELECT status, progres FROM barang WHERE id=?'); $br->execute([$id]); $br = $br->fetch();
        $err = [];
        if (!$br || $br['status'] !== 'Ditemukan' || !in_array($br['progres'], ['Aktif', 'Cocok / Ditemukan'], true)) $err[] = 'Barang ini tidak bisa diklaim.';
        foreach (['nama' => 'Nama', 'nim' => 'NIM/NIP', 'bukti' => 'Bukti kepemilikan'] as $k => $l) if (f($k) === '') $err[] = "$l wajib diisi.";
        if (!preg_match('/^0\d{8,13}$/', preg_replace('/[\s\-]/', '', f('kontak')))) $err[] = 'Nomor WA harus diawali 0 (9-14 digit).';
        if ($err) out(['errors' => $err], 422);
        $pdo->prepare('INSERT INTO klaim(barang_id,nama,nim,kontak,bukti) VALUES(?,?,?,?,?)')
            ->execute([$id, f('nama'), f('nim'), f('kontak'), f('bukti')]);
        out(['ok' => true], 201);

    case 'status':
        admin();
        $id = (int)f('id'); $p = f('progres');
        if (!in_array($p, PROGRES, true)) out(['errors' => ['Status tidak valid.']], 422);
        $cek = $pdo->prepare('SELECT progres FROM barang WHERE id=?'); $cek->execute([$id]); $lama = $cek->fetchColumn();
        if ($lama === false) out(['errors' => ['Laporan tidak ditemukan.']], 404);
        if ($lama !== $p) {
            $pdo->prepare('UPDATE barang SET progres=? WHERE id=?')->execute([$p, $id]);
            $pdo->prepare('INSERT INTO riwayat(barang_id,judul,tanggal) VALUES(?,?,CURDATE())')->execute([$id, $p]);
        }
        out(['ok' => true]);

    case 'hapus':
        admin();
        $id = (int)f('id');
        $fo = $pdo->prepare('SELECT foto FROM barang WHERE id=?'); $fo->execute([$id]); $fo = $fo->fetchColumn();
        if ($fo && is_file(__DIR__ . '/' . $fo)) @unlink(__DIR__ . '/' . $fo);
        foreach (['riwayat', 'klaim'] as $tb) $pdo->prepare("DELETE FROM $tb WHERE barang_id=?")->execute([$id]);
        $pdo->prepare('DELETE FROM barang WHERE id=?')->execute([$id]);
        out(['ok' => true]);

    case 'verifikasi':
        admin();
        $id = (int)f('id');
        $k = $pdo->prepare("SELECT * FROM klaim WHERE id=? AND status='Menunggu'"); $k->execute([$id]); $k = $k->fetch();
        if (!$k) out(['errors' => ['Klaim tidak ditemukan.']], 404);
        if (f('aksi') === 'setuju') {
            $pdo->prepare("UPDATE klaim SET status='Disetujui' WHERE id=?")->execute([$id]);
            $pdo->prepare("UPDATE klaim SET status='Ditolak' WHERE barang_id=? AND status='Menunggu'")->execute([$k['barang_id']]);
            $pdo->prepare("UPDATE barang SET progres='Dikembalikan' WHERE id=?")->execute([$k['barang_id']]);
            $pdo->prepare("INSERT INTO riwayat(barang_id,judul,tanggal) VALUES(?,'Dikembalikan',CURDATE())")->execute([$k['barang_id']]);
        } else {
            $pdo->prepare("UPDATE klaim SET status='Ditolak' WHERE id=?")->execute([$id]);
        }
        out(['ok' => true]);

    case 'kat_tambah': case 'kat_ubah':
        admin();
        $n = f('nama');
        if ($n === '' || mb_strlen($n) > 50) out(['errors' => ['Nama kategori wajib diisi (maks 50 karakter).']], 422);
        try {
            if ($a === 'kat_tambah') $pdo->prepare('INSERT INTO kategori(nama) VALUES(?)')->execute([$n]);
            else {
                $id = (int)f('id');
                $lama = $pdo->prepare('SELECT nama FROM kategori WHERE id=?'); $lama->execute([$id]); $lama = $lama->fetchColumn();
                $pdo->prepare('UPDATE kategori SET nama=? WHERE id=?')->execute([$n, $id]);
                $pdo->prepare('UPDATE barang SET kategori=? WHERE kategori=?')->execute([$n, $lama]);
            }
        } catch (PDOException $e) { out(['errors' => ['Nama kategori sudah dipakai.']], 422); }
        out(['ok' => true]);

    case 'kat_hapus':
        admin();
        $id = (int)f('id');
        $pakai = $pdo->prepare('SELECT COUNT(*) FROM barang WHERE kategori=(SELECT nama FROM kategori WHERE id=?)'); $pakai->execute([$id]);
        if ($pakai->fetchColumn()) out(['errors' => ['Kategori masih dipakai laporan, tidak bisa dihapus.']], 422);
        $pdo->prepare('DELETE FROM kategori WHERE id=?')->execute([$id]);
        out(['ok' => true]);

    default:
        out(['errors' => ['Aksi tidak dikenal.']], 404);
    }
} catch (PDOException $e) {
    out(['errors' => ['Kesalahan database.']], 500);
}