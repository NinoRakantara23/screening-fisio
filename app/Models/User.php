<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = ['name', 'email', 'phone', 'password', 'role', 'athlete_id', 'must_change_password'];
    protected $hidden = ['password', 'remember_token'];
    protected $casts = ['password' => 'hashed', 'must_change_password' => 'boolean'];

    public function athlete()
    {
        return $this->belongsTo(Athlete::class);
    }

    /** Nama route halaman awal sesuai peran. */
    public function homeRoute(): string
    {
        return match ($this->role) {
            'fisio'   => 'tests.index',
            'pelatih' => 'mental.index',
            'pemain'  => 'player.dashboard',
            default   => 'dashboard.index',
        };
    }

    /** Samakan format: 0812..., +62812..., 62 812-... semuanya jadi 0812... */
    public static function normalizePhone(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone);

        if (str_starts_with($digits, '62')) {
            $digits = '0' . substr($digits, 2);
        } elseif (!str_starts_with($digits, '0')) {
            $digits = '0' . $digits;
        }

        return $digits;
    }
}