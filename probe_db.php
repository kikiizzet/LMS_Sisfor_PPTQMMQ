<?php
require 'C:/Users/LENOVO LOQ/PPTQMMQ_Digital/vendor/autoload.php';
$app = require_once 'C:/Users/LENOVO LOQ/PPTQMMQ_Digital/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Santri;
use App\Models\Kelas;
use App\Models\Presensi;
use App\Models\TahfidzProgress;
use App\Models\RaportKmi;
use App\Models\AkhlakPenilaian;
use App\Models\Guru;

echo "santris: ".Santri::count().PHP_EOL;
echo "kelas: ".Kelas::count().PHP_EOL;
foreach (Kelas::all() as $k) {
    echo $k->nama_kelas.' (tingkat '.$k->tingkat.') -> '.$k->santris()->count()." santri".PHP_EOL;
}
echo "gurus: ".Guru::count().PHP_EOL;
echo "presensi: ".Presensi::count().PHP_EOL;
echo "tahfidz: ".TahfidzProgress::count().PHP_EOL;
echo "raport_kmis: ".RaportKmi::count().PHP_EOL;
echo "akhlak: ".AkhlakPenilaian::count().PHP_EOL;
echo "DB connection: ".config('database.default').PHP_EOL;
