<?php
// Pembersihan HANYA data uji berawalan QA_TEST_ (+ akun qa_test_user@example.com)
// dan file foto uji di public/uploads/athletes (2 foto lama aplikasi dipertahankan).
// Pakai: php bersihkan-qa.php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$FOTO_LAMA = [
    '1773847515_whatsapp-image-2025-01-10-at-19-20250110075854.jpeg',
    '1790878768_WhatsApp Image 2026-10-02 at 01.18.57.jpeg',
];

$idsAtlet = DB::table('atlet')->where('nama', 'like', 'QA_TEST_%')->pluck('id')->all();

$idsTes = DB::table('hasil_tes')
    ->where(function ($q) use ($idsAtlet) {
        $q->whereIn('atlet_id', $idsAtlet)->orWhere('nama', 'like', 'QA_TEST_%');
    })->pluck('id')->all();

$idsMental = DB::table('penilaian_mental')
    ->where(function ($q) use ($idsAtlet) {
        $q->whereIn('atlet_id', $idsAtlet)->orWhere('nama', 'like', 'QA_TEST_%');
    })->pluck('id')->all();

$idsTaktik = DB::table('penilaian_taktik')
    ->where(function ($q) use ($idsAtlet) {
        $q->whereIn('atlet_id', $idsAtlet)->orWhere('nama', 'like', 'QA_TEST_%');
    })->pluck('id')->all();

$idsUser = DB::table('pengguna')->where('email', 'qa_test_user@example.com')->pluck('id')->all();

echo "Dihapus (hard delete, hanya baris QA_TEST_):\n";
echo '  test_results        : ' . count($idsTes) . "\n";
echo '  mental_assessments  : ' . count($idsMental) . "\n";
echo '  taktik_assessments  : ' . count($idsTaktik) . "\n";
echo '  athletes            : ' . count($idsAtlet) . "\n";
echo '  users (qa_test_user): ' . count($idsUser) . "\n";

DB::table('hasil_tes')->whereIn('id', $idsTes)->delete();
DB::table('penilaian_mental')->whereIn('id', $idsMental)->delete();
DB::table('penilaian_taktik')->whereIn('id', $idsTaktik)->delete();
DB::table('atlet')->whereIn('id', $idsAtlet)->delete();
DB::table('pengguna')->whereIn('id', $idsUser)->delete();

$berkas = glob(__DIR__ . '/../public/uploads/athletes/*') ?: [];
$hapusBerkas = 0;
foreach ($berkas as $f) {
    if (!in_array(basename($f), $FOTO_LAMA, true)) {
        @unlink($f);
        $hapusBerkas++;
        echo '  berkas dihapus: ' . basename($f) . "\n";
    }
}
echo '  berkas foto dihapus : ' . $hapusBerkas . "\n\n";

// Verifikasi sisa
$sisa = [
    'athletes' => DB::table('atlet')->where('nama', 'like', 'QA_TEST_%')->count(),
    'test_results' => DB::table('hasil_tes')->where('nama', 'like', 'QA_TEST_%')->count(),
    'mental' => DB::table('penilaian_mental')->where('nama', 'like', 'QA_TEST_%')->count(),
    'taktik' => DB::table('penilaian_taktik')->where('nama', 'like', 'QA_TEST_%')->count(),
    'users' => DB::table('pengguna')->where('email', 'qa_test_user@example.com')->count(),
];
echo "Sisa QA_TEST_ per tabel: " . json_encode($sisa) . "\n";
echo 'Total atlet aktif: ' . DB::table('atlet')->whereNull('deleted_at')->count()
    . ' | hasil tes aktif: ' . DB::table('hasil_tes')->whereNull('deleted_at')->count()
    . ' | user: ' . DB::table('pengguna')->count() . "\n";
echo "Isi public/uploads/athletes:\n";
foreach ((glob(__DIR__ . '/../public/uploads/athletes/*') ?: []) as $f) {
    echo '  ' . basename($f) . "\n";
}
