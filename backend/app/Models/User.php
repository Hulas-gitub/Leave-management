<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

#[Fillable(['name', 'email', 'password', 'role', 'status', 'matricule'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * Vérifie si l'utilisateur possède un rôle spécifique ou l'un des rôles donnés.
     */
    public function hasRole(string|array $roles): bool
    {
        $roleList = is_array($roles) ? $roles : func_get_args();
        $myRole = strtolower(str_replace([' ', '_', '-'], '', (string) $this->role));

        foreach ($roleList as $r) {
            $check = strtolower(str_replace([' ', '_', '-'], '', (string) $r));
            if ($myRole === $check || $myRole === 'admin') {
                return true;
            }
        }

        return false;
    }

    public function isAdmin(): bool { return $this->hasRole('Admin'); }
    public function isDRH(): bool { return $this->hasRole('DRH'); }
    public function isChefDeService(): bool { return $this->hasRole('ChefDeService'); }
    public function isGestionnaire(): bool { return $this->hasRole('GestionnaireConge'); }
    public function isPaie(): bool { return $this->hasRole('Paie'); }
    public function isAuditeur(): bool { return $this->hasRole('Auditeur'); }
    public function isDG(): bool { return $this->hasRole('DirectionGenerale'); }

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
