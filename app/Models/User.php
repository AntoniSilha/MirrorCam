<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $table = 'users';

    protected $primaryKey = 'id_akun';

    protected $guarded = [];

    protected $hidden = ['remember_token'];

    public function initials(): string
    {
        $name = $this->nama_lengkap_ktp ?? $this->name ?? 'User';
        $words = array_values(array_filter(explode(' ', trim($name))));

        if (count($words) >= 2) {
            return strtoupper(substr($words[0], 0, 1).substr($words[1], 0, 1));
        }

        return strtoupper(substr($name, 0, 2));
    }

    public function accountGoogle()
    {
        return $this->belongsTo(AccountGoogle::class, 'id_user_google', 'id_user_google');
    }

    public function tenant()
    {
        return $this->hasOne(Tenant::class, 'id_akun_pemilik', 'id_akun');
    }

    public function isMitra(): bool
    {
        return in_array($this->role, ['mitra', 'superadmin'], true) || $this->tenant()->exists();
    }

    public function getRoleLabelAttribute(): string
    {
        if ($this->role === 'superadmin') {
            return 'Superadmin';
        }

        return $this->isMitra() ? 'Mitra' : 'User';
    }

    public function pengaduan()
    {
        return $this->hasMany(PengaduanPelanggan::class, 'id_akun', 'id_akun');
    }

    public function getNameAttribute(): string
    {
        return $this->nama_lengkap_ktp ?? 'User';
    }

    public function getEmailAttribute(): ?string
    {
        return $this->attributes['email'] ?? $this->accountGoogle?->email ?? null;
    }

    public function getInitialsAttribute(): string
    {
        return $this->initials();
    }

    public function getAvatarUrlAttribute(): string
{
    $defaultAvatar = 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?auto=format&fit=crop&w=120&q=80';

    // Jika role mitra, prioritaskan foto/logo toko dari relasi tenant (dashboard mitra)
    if ($this->role === 'mitra') {
        $logoToko = $this->tenant?->logo_toko ?? $this->tenant?->url_logo ?? null;
        if (!empty($logoToko)) {
            return str_starts_with($logoToko, 'http')
                ? $logoToko
                : asset('storage/' . ltrim($logoToko, '/'));
        }
    }

    // Jika role user (atau mitra yang belum upload logo toko), cek foto profil user
    $avatar = $this->avatar ?? $this->foto_profil ?? null;
    if (!empty($avatar)) {
        return str_starts_with($avatar, 'http')
            ? $avatar
            : asset('storage/' . ltrim($avatar, '/'));
    }

    return $defaultAvatar;
}
}
