<!DOCTYPE html>
<html>
<head>
    <title>Sistem Ojek Online</title>
    <style>
        body{
            font-family: Arial;
            width:500px;
            margin:auto;
        }

        input,select{
            width:100%;
            padding:8px;
            margin-bottom:10px;
        }

        button{
            width:100%;
            padding:10px;
        }

        .struk{
            margin-top:20px;
            border:1px solid black;
            padding:15px;
        }
    </style>
</head>
<body>

<?php

interface PembayaranMethod{
    public function getMethod();
    public function getBiayaAdmin();
}

class User{
    protected $nama;
    protected $noHP;

    public function __construct($nama,$noHP){

        if(empty($nama)){
            die("Nama tidak boleh kosong");
        }

        if(strlen($noHP) < 10){
            die("No HP minimal 10 digit");
        }

        $this->nama = $nama;
        $this->noHP = $noHP;
    }

    public function getNama(){
        return $this->nama;
    }

    
    public function getNoHP(){
        return $this->noHP;
    }

    public function getStatus(){
        return "User";
    }
}

class Driver extends User{
    private $rating;
    private $kendaraan;

    public function __construct($nama,$noHP,$kendaraan,$rating){
        parent::__construct($nama,$noHP);
        $this->kendaraan = $kendaraan;
        $this->rating = $rating;
    }

    public function getKendaraan(){
        return $this->kendaraan;
    }

    public function terimaOrder(){
        return "Order diterima";
    }
}

class Pelanggan extends User{

    private $poin = 0;

    public function getStatus(){
        return "Member";
    }

    public function tambahPoin($total){
        $this->poin += floor($total/10000);
    }

    public function getPoin(){
        return $this->poin;
    }
}

class Layanan{

    private $jenis;
    private $tarif;

    public function __construct($jenis){

        $data = [
            "GoRide Reguler"=>2500,
            "GoRide Prioritas"=>3000,
            "GoCar"=>4500,
            "GoCar XL"=>6000,
            "GoFood"=>2000
        ];

        $this->jenis = $jenis;
        $this->tarif = $data[$jenis];
    }

    public function getTarif(){
        return $this->tarif;
    }

    public function getJenisLayanan(){
        return $this->jenis;
    }
}

class Voucher{

    private $diskon;

    public function __construct($kode){

        $voucher = [
            "HEMAT10"=>10,
            "HEMAT20"=>20,
            "HEMAT30"=>30
        ];

        $this->diskon = $voucher[$kode] ?? 0;
    }

    public function hitungDiskon($subtotal){
        return $subtotal * $this->diskon / 100;
    }
}

class Ewallet implements PembayaranMethod{
    public function getMethod(){
        return "E-Wallet";
    }

    public function getBiayaAdmin(){
        return 1000;
    }
}

class TransferBank implements PembayaranMethod{
    public function getMethod(){
        return "Transfer Bank";
    }

    public function getBiayaAdmin(){
        return 2500;
    }
}

class Cash implements PembayaranMethod{
    public function getMethod(){
        return "Cash";
    }

    public function getBiayaAdmin(){
        return 0;
    }
}

class Transaksi{

    private $pelanggan;
    private $layanan;
    private $voucher;
    private $pembayaran;
    private $jarak;

    private static $totalTransaksi = 0;

    public function __construct(
        $pelanggan,
        $layanan,
        $voucher,
        $pembayaran,
        $jarak
    ){

        if($jarak <= 0){
            die("Jarak harus lebih dari 0");
        }

        $this->pelanggan = $pelanggan;
        $this->layanan = $layanan;
        $this->voucher = $voucher;
        $this->pembayaran = $pembayaran;
        $this->jarak = $jarak;

        self::$totalTransaksi++;
    }

    public function hitungSubtotal(){
        return $this->jarak * $this->layanan->getTarif();
    }

    public function hitungDiskonMember(){

        if($this->hitungSubtotal() > 50000){
            return $this->hitungSubtotal()*0.05;
        }

        return 0;
    }

    public function hitungDiskonVoucher(){
        return $this->voucher->hitungDiskon(
            $this->hitungSubtotal()
        );
    }

    public function hitungTotal(){

        return $this->hitungSubtotal()
        - $this->hitungDiskonMember()
        - $this->hitungDiskonVoucher()
        + $this->pembayaran->getBiayaAdmin();
    }
}
?>

<h2>Sistem Ojek Online</h2>

<form method="post">

    Nama Pelanggan
    <input type="text" name="nama" required>

    No HP
    <input type="text" name="hp" required>

    Jarak Tempuh (Km)
    <input type="number" name="jarak" required>

    Jenis Layanan
    <select name="layanan">
        <option>GoRide Reguler</option>
        <option>GoRide Prioritas</option>
        <option>GoCar</option>
        <option>GoCar XL</option>
        <option>GoFood</option>
    </select>

    Kode Voucher
    <select name="voucher">
        <option value="">Tanpa Voucher</option>
        <option value="HEMAT10">HEMAT10 </option>
        <option value="HEMAT20">HEMAT20 </option>
        <option value="HEMAT30">HEMAT30 </option>
    </select>

    Metode Pembayaran
    <select name="metode">
        <option value="Cash">Cash</option>
        <option value="Ewallet">E-Wallet</option>
        <option value="Transfer">Transfer Bank</option>
    </select>

    <button type="submit">Submit</button>

</form>

<?php
//objek //
if($_SERVER['REQUEST_METHOD']=="POST"){

    $pelanggan = new Pelanggan(
        $_POST['nama'],
        $_POST['hp']
    );

    $layanan = new Layanan($_POST['layanan']);

    $voucher = new Voucher($_POST['voucher']);

    if($_POST['metode']=="Ewallet"){
        $pembayaran = new Ewallet();
    }
    elseif($_POST['metode']=="Transfer"){
        $pembayaran = new TransferBank();
    }
    else{
        $pembayaran = new Cash();
    }

    $transaksi = new Transaksi(
        $pelanggan,
        $layanan,
        $voucher,
        $pembayaran,
        $_POST['jarak']
    );

    $total = $transaksi->hitungTotal();

    $pelanggan->tambahPoin($total);

    echo "<div class='struk'>";

    echo "<h3>Struk Pembayaran</h3>";

    echo "Nama Pelanggan : ".$pelanggan->getNama()."<br>";
    echo "No HP : ".$pelanggan->getNoHP()."<br>";
    echo "Status : ".$pelanggan->getStatus()."<br><hr>";

    echo "Layanan : ".$layanan->getJenisLayanan()."<br>";
    echo "Jarak : ".$_POST['jarak']." Km<br>";
    echo "Tarif/Km : Rp ".number_format($layanan->getTarif(),0,",",".")."<br><hr>";

    echo "Subtotal : Rp ".number_format($transaksi->hitungSubtotal(),0,",",".")."<br>";
    echo "Diskon Member : Rp ".number_format($transaksi->hitungDiskonMember(),0,",",".")."<br>";
    echo "Diskon Voucher : Rp ".number_format($transaksi->hitungDiskonVoucher(),0,",",".")."<br>";
    echo "Biaya Admin : Rp ".number_format($pembayaran->getBiayaAdmin(),0,",",".")."<br><hr>";

    echo "<b>Total Bayar : Rp ".number_format($total,0,",",".")."</b><br>";
    echo "Poin Reward : ".$pelanggan->getPoin();

    echo "</div>";
}
?>

</body>
</html>
