<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Santri extends Model
{
    protected $table = 'santris';
    protected $fillable = [
        'nama_lengkap',
        'no_induk',
        'nisn',
        'no_wa_ortu',
        'kelas_id',
        'guru_id',
        'jenis_kelamin',
        'tempat_lahir',
        'tanggal_lahir',
        'status',
        'tahun_lulus',
        'keterangan_alumni',
    ];

    public function kelas()
    {
        return $this->belongsTo(Kelas::class, 'kelas_id');
    }

    public function guru()
    {
        return $this->belongsTo(Guru::class, 'guru_id');
    }

    public function presensis()
    {
        return $this->hasMany(Presensi::class, 'santri_id');
    }

    public function akhlakPenilaians()
    {
        return $this->hasMany(AkhlakPenilaian::class, 'santri_id');
    }

    public function tahfidzProgress()
    {
        return $this->hasMany(TahfidzProgress::class, 'santri_id');
    }

    public function waNotificationLogs()
    {
        return $this->hasMany(WaNotificationLog::class, 'santri_id');
    }
}
