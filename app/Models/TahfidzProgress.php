<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TahfidzProgress extends Model
{
    use HasFactory;

    protected $table = 'tahfidz_progress';

    protected $fillable = [
        'santri_id',
        'guru_id',
        'tanggal',
        'jenis_setoran',
        'juz_mulai',
        'juz_selesai',
        'surat_mulai',
        'ayat_mulai',
        'surat_selesai',
        'ayat_selesai',
        'jumlah_halaman',
        'nilai_adab',
        'nilai_kelancaran',
        'nilai_tajwid',
        'nilai_fashahah',
        'nilai_rata_rata',
        'predikat_mutu',
        'keterangan',
        'status_wa',
    ];

    protected $casts = [
        'tanggal' => 'date',
        'jumlah_halaman' => 'float',
        'nilai_adab' => 'integer',
        'nilai_kelancaran' => 'integer',
        'nilai_tajwid' => 'integer',
        'nilai_fashahah' => 'integer',
        'nilai_rata_rata' => 'float',
    ];

    /**
     * Hitung rata-rata dan tentukan predikat mutu berdasarkan 4 komponen
     */
    public static function hitungMutuDanRataRata($adab, $kelancaran, $tajwid, $fashahah)
    {
        $adab = (float)$adab;
        $kelancaran = (float)$kelancaran;
        $tajwid = (float)$tajwid;
        $fashahah = (float)$fashahah;

        $rata = round(($adab + $kelancaran + $tajwid + $fashahah) / 4, 2);

        if ($rata >= 90) {
            $predikat = 'Mumtaz (A)';
        } elseif ($rata >= 80) {
            $predikat = 'Jayyid Jiddan (B)';
        } elseif ($rata >= 70) {
            $predikat = 'Jayyid (C)';
        } else {
            $predikat = 'Maqbul (D)';
        }

        return [
            'nilai_rata_rata' => $rata,
            'predikat_mutu' => $predikat,
        ];
    }

    public function santri()
    {
        return $this->belongsTo(Santri::class, 'santri_id');
    }

    public function guru()
    {
        return $this->belongsTo(Guru::class, 'guru_id');
    }
}
