<?php

namespace App\Models;

use App\Enums\Role;
use App\Models\Concerns\Auditable;
use App\Models\Concerns\HasAuditColumns;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * @property Role $role
 * @property bool $attends_patients
 * @property bool $is_active
 * @property bool $must_change_password
 */
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use Auditable, HasAuditColumns, HasFactory, Notifiable;

    /**
     * is_active y must_change_password no son asignables en masa:
     * se cambian solo con acciones explícitas.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'phone',
        'password',
        'role',
        'attends_patients',
        'agenda_color',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => Role::class,
            'attends_patients' => 'boolean',
            'is_active' => 'boolean',
            'must_change_password' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        // Un fisioterapeuta siempre atiende; Recepción nunca. El admin elige.
        static::saving(function (User $user) {
            if ($user->role === Role::Fisioterapeuta) {
                $user->attends_patients = true;
            } elseif ($user->role === Role::Recepcion) {
                $user->attends_patients = false;
            }
        });
    }

    public function isAdmin(): bool
    {
        return $this->role === Role::Admin;
    }

    /** Historia clínica, evolución y fotos/videos: Admin y Fisioterapeuta. */
    public function canSeeClinicalData(): bool
    {
        return in_array($this->role, [Role::Admin, Role::Fisioterapeuta], true);
    }

    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /** Profesionales que aparecen en la agenda. */
    public function scopeAttending(Builder $query): void
    {
        $query->where('is_active', true)->where('attends_patients', true);
    }

    /** ¿Es el único administrador activo? */
    public function isLastActiveAdmin(): bool
    {
        return $this->isAdmin()
            && $this->is_active
            && ! static::query()->active()->where('role', Role::Admin)->whereKeyNot($this->getKey())->exists();
    }
}
