<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable, HasRoles;

    public function sites()
    {
        return $this->belongsToMany(MikroTikSite::class, 'mikrotik_site_user', 'user_id', 'mikrotik_site_id');
    }

    public function isSocio(): bool
    {
        return $this->hasRole('Sócio');
    }

    public function allowedSiteIds(): array
    {
        return \Illuminate\Support\Facades\DB::table('mikrotik_site_user')
            ->where('user_id', $this->id)
            ->pluck('mikrotik_site_id')
            ->map(fn ($id) => (int) $id)->all();
    }

    public function availableSiteIds(): array
    {
        $assigned = $this->allowedSiteIds();
        if ($this->isSocio() || $assigned !== []) {
            return $assigned;
        }

        // Utilizadores antigos sem atribuição mantêm acesso a todos os sites,
        // mas trabalham apenas no site ativo em cada momento.
        return \Illuminate\Support\Facades\DB::table('mikrotik_sites')
            ->orderBy('id')->pluck('id')->map(fn ($id) => (int) $id)->all();
    }

    public function activeSiteId(): ?int
    {
        $allowed = $this->availableSiteIds();
        $selected = (int) session('active_site_id');

        return in_array($selected, $allowed, true) ? $selected : ($allowed[0] ?? null);
    }

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }
}
