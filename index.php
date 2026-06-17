<?php
class User {
    protected $nama, $noHp;

    public function __construct($nama, $noHp) {
        $this->nama = $nama;
        $this->noHp = $noHp;
    }

    public function getNama()   { return $this->nama; }
    public function getStatus() { return "Biasa"; }
}

class Pelanggan extends User {
    private $poin = 0;

    public function getStatus() { return "Member"; } // override

    public function tambahPoin($total) {
        $this->poin += floor($total / 10000); // 1 poin per Rp10.000
    }

    public function getPoin() { return $this->poin; }
}

class Layanan {
    private static $daftar = [
        "GoRide Reguler"   => 2500,
        "GoRide Prioritas" => 3000,
        "GoCar"            => 4500,
        "GoCar XL"         => 6000,
        "GoFood"           => 2000,
    ];

    private $jenis, $tarif;

    public function __construct($jenis) {
        $this->jenis = $jenis;
        $this->tarif = self::$daftar[$jenis];
    }

    public function getJenis()  { return $this->jenis; }
    public function getTarif()  { return $this->tarif; }
    public static function getDaftar() { return self::$daftar; }
}

class Voucher {
    private static $daftar = ["HEMAT10" => 10, "HEMAT20" => 20, "HEMAT30" => 30];

    private $kode, $persen;

    public function __construct($kode) {
        $this->kode   = strtoupper($kode);
        $this->persen = self::$daftar[$this->kode] ?? 0;
    }

    public function hitungDiskon($subtotal) { return $subtotal * ($this->persen / 100); }
    public function getPersen() { return $this->persen; }

    public static function isValid($kode) {
        return isset(self::$daftar[strtoupper($kode)]);
    }
}

class Pembayaran {
    public function getMetode()      { return ""; }
    public function getBiayaAdmin()  { return 0; }
}

class EWallet extends Pembayaran {
    public function getMetode()     { return "E-Wallet"; }
    public function getBiayaAdmin() { return 1000; }
}

class TransferBank extends Pembayaran {
    public function getMetode()     { return "Transfer Bank"; }
    public function getBiayaAdmin() { return 2500; }
}

class Cash extends Pembayaran {
    public function getMetode()     { return "Cash"; }
    public function getBiayaAdmin() { return 0; }
}

class Transaksi {
    private static $totalTransaksi = 0;

    private $pelanggan, $layanan, $pembayaran, $voucher, $jarak;

    public function __construct($pelanggan, $layanan, $pembayaran, $jarak, $voucher = null) {
        $this->pelanggan  = $pelanggan;
        $this->layanan    = $layanan;
        $this->pembayaran = $pembayaran;
        $this->jarak      = $jarak;
        $this->voucher    = $voucher;
        self::$totalTransaksi++;
    }

    public function hitungSubtotal()      { return $this->jarak * $this->layanan->getTarif(); }
    public function hitungDiskonMember()  { return $this->hitungSubtotal() > 50000 ? $this->hitungSubtotal() * 0.05 : 0; }
    public function hitungDiskonVoucher() { return $this->voucher ? $this->voucher->hitungDiskon($this->hitungSubtotal()) : 0; }
    public function hitungBiayaAdmin()    { return $this->pembayaran->getBiayaAdmin(); }
    public function hitungTotal()         { return $this->hitungSubtotal() - $this->hitungDiskonMember() - $this->hitungDiskonVoucher() + $this->hitungBiayaAdmin(); }

    public static function getTotalTransaksi() { return self::$totalTransaksi; }
    public function getPelanggan()  { return $this->pelanggan; }
}

function rupiah($n) { return "Rp" . number_format($n, 0, ',', '.'); }

$struk = null;
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama    = trim($_POST['nama']    ?? "");
    $noHp    = trim($_POST['noHp']    ?? "");
    $jarak   = (float)($_POST['jarak'] ?? 0);
    $layanan = $_POST['layanan']      ?? "";
    $metode  = $_POST['metode']       ?? "";
    $voucher = strtoupper(trim($_POST['voucher'] ?? ""));

    // Validasi
    if ($nama === "")                                    $errors[] = "Nama tidak boleh kosong.";
    if (strlen(preg_replace('/\D/', '', $noHp)) < 10)   $errors[] = "Nomor HP minimal 10 digit.";
    if ($jarak <= 0)                                     $errors[] = "Jarak harus lebih dari 0.";
    if ($voucher !== "" && !Voucher::isValid($voucher))  $errors[] = "Kode voucher tidak valid.";

    if (empty($errors)) {
        $objPelanggan  = new Pelanggan($nama, $noHp);
        $objLayanan    = new Layanan($layanan);
        $objPembayaran = match($metode) {
            "ewallet"  => new EWallet(),
            "transfer" => new TransferBank(),
            default    => new Cash(),
        };
        $objVoucher  = $voucher !== "" ? new Voucher($voucher) : null;
        $transaksi   = new Transaksi($objPelanggan, $objLayanan, $objPembayaran, $jarak, $objVoucher);

        $objPelanggan->tambahPoin($transaksi->hitungTotal());

        $struk = [
            "nama"           => $objPelanggan->getNama(),
            "status"         => $objPelanggan->getStatus(),
            "layanan"        => $objLayanan->getJenis(),
            "jarak"          => $jarak,
            "tarif"          => $objLayanan->getTarif(),
            "metode"         => $objPembayaran->getMetode(),
            "subtotal"       => $transaksi->hitungSubtotal(),
            "diskonMember"   => $transaksi->hitungDiskonMember(),
            "diskonVoucher"  => $transaksi->hitungDiskonVoucher(),
            "biayaAdmin"     => $transaksi->hitungBiayaAdmin(),
            "total"          => $transaksi->hitungTotal(),
            "poin"           => $objPelanggan->getPoin(),
        ];
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Gojek - Ojek Online</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="container">

    <div class="header">
        <h1>Gojek</h1>
        <p>Ojek Online Premium</p>
    </div>

    <div class="card">
        <h2>Pesan Layanan</h2>

        <?php if (!empty($errors)): ?>
            <div class="error-box">
                <?php foreach ($errors as $e): ?>
                    <p><?= htmlspecialchars($e) ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form method="POST">
            <label>Nama Pelanggan</label>
            <input type="text" name="nama" placeholder="Masukkan nama" value="<?= htmlspecialchars($_POST['nama'] ?? '') ?>">

            <label>No. HP</label>
            <input type="text" name="noHp" placeholder="08123456789" value="<?= htmlspecialchars($_POST['noHp'] ?? '') ?>">

            <label>Jarak Tempuh (km)</label>
            <input type="number" name="jarak" placeholder="Contoh: 5" min="0" step="0.1" value="<?= htmlspecialchars($_POST['jarak'] ?? '') ?>">

            <label>Jenis Layanan</label>
            <select name="layanan">
                <?php foreach (Layanan::getDaftar() as $nama => $tarif): ?>
                    <option value="<?= $nama ?>" <?= (($_POST['layanan'] ?? '') === $nama) ? 'selected' : '' ?>>
                        <?= $nama ?> — <?= rupiah($tarif) ?>/km
                    </option>
                <?php endforeach; ?>
            </select>

            <label>Metode Pembayaran</label>
            <select name="metode">
                <option value="ewallet"  <?= (($_POST['metode'] ?? '') === 'ewallet')  ? 'selected' : '' ?>>E-Wallet (Admin Rp1.000)</option>
                <option value="transfer" <?= (($_POST['metode'] ?? '') === 'transfer') ? 'selected' : '' ?>>Transfer Bank (Admin Rp2.500)</option>
                <option value="cash"     <?= (($_POST['metode'] ?? '') === 'cash')     ? 'selected' : '' ?>>Cash (Tanpa Admin)</option>
            </select>

            <label>Kode Voucher <small>(opsional: HEMAT10 / HEMAT20 / HEMAT30)</small></label>
            <input type="text" name="voucher" placeholder="Kosongkan jika tidak ada" value="<?= htmlspecialchars($_POST['voucher'] ?? '') ?>">

            <button type="submit">Bayar Sekarang</button>
        </form>
    </div>

    <?php if ($struk): ?>
    <div class="card struk">
        <h2>Struk Pembayaran</h2>

        <div class="row"><span>Nama Pelanggan</span> <span><?= htmlspecialchars($struk['nama']) ?></span></div>
        <div class="row"><span>Status</span>         <span class="badge"><?= $struk['status'] ?></span></div>
        <hr>
        <div class="row"><span>Layanan</span>   <span><?= $struk['layanan'] ?></span></div>
        <div class="row"><span>Jarak</span>     <span><?= $struk['jarak'] ?> km</span></div>
        <div class="row"><span>Harga/km</span>  <span><?= rupiah($struk['tarif']) ?></span></div>
        <div class="row"><span>Metode</span>    <span><?= $struk['metode'] ?></span></div>
        <hr>
        <div class="row"><span>Subtotal</span>  <span><?= rupiah($struk['subtotal']) ?></span></div>
        <?php if ($struk['diskonMember']  > 0): ?><div class="row green"><span>Diskon Member (5%)</span>   <span>- <?= rupiah($struk['diskonMember'])  ?></span></div><?php endif; ?>
        <?php if ($struk['diskonVoucher'] > 0): ?><div class="row green"><span>Diskon Voucher</span>        <span>- <?= rupiah($struk['diskonVoucher']) ?></span></div><?php endif; ?>
        <?php if ($struk['biayaAdmin']    > 0): ?><div class="row orange"><span>Biaya Admin</span>          <span>+ <?= rupiah($struk['biayaAdmin'])    ?></span></div><?php endif; ?>
        <hr>
        <div class="row total"><span>TOTAL</span> <span><?= rupiah($struk['total']) ?></span></div>

        <div class="poin">Poin diperoleh: <strong><?= $struk['poin'] ?> poin</strong></div>
    </div>
    <?php endif; ?>

</div>
<script src="script.js"></script>
</body>
</html>
