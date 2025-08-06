<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use App\Events\UsuarioCreado;

class User extends Authenticatable implements FilamentUser
{
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'nombre',
        'documento',
        'fecha_nacimiento',
        'telefono',
        'direccion',
        'email',
        'password',
        'is_admin',
        'grupo_familiar_id',
        'convenio_id',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
        'fecha_nacimiento' => 'date',
        'is_admin' => 'boolean',
    ];

    protected static function boot()
    {
        parent::boot();

        static::created(function ($user) {
            // Solo enviar bienvenida si no es admin y tiene teléfono
            if (!$user->is_admin && !empty($user->telefono)) {
                event(new UsuarioCreado($user));
            }
        });
    }

    // Sobrescribir el campo de login para usar documento
    public function getAuthIdentifierName()
    {
        return 'documento';
    }

    // Métodos para FilamentPHP
    public function getFilamentName(): string
    {
        return $this->nombre ?? $this->documento ?? 'Usuario';
    }

    public function getNameAttribute()
    {
        return $this->nombre;
    }

    public function canAccessPanel(Panel $panel): bool
    {
        // Administradores pueden acceder al panel admin
        if ($panel->getId() === 'admin') {
            return $this->is_admin;
        }

        // Usuarios normales pueden acceder al panel de usuarios
        if ($panel->getId() === 'user') {
            return !$this->is_admin;
        }

        return false;
    }

    // Relaciones
    public function grupoFamiliar()
    {
        return $this->belongsTo(GrupoFamiliar::class);
    }

    public function convenio()
    {
        return $this->belongsTo(Convenio::class);
    }

    public function membresias()
    {
        return $this->hasMany(Membresia::class);
    }

    public function ingresos()
    {
        return $this->hasMany(Ingreso::class);
    }

    public function gruposFamiliaresPrincipales()
    {
        return $this->hasMany(GrupoFamiliar::class, 'usuario_principal_id');
    }

    // Getters útiles
    public function getMembresiaActivaAttribute()
    {
        return $this->membresias()->where('estado', 'activa')
            ->where('fecha_inicio', '<=', now())
            ->where('fecha_fin', '>=', now())
            ->first();
    }

    public function getIngresoHoyAttribute()
    {
        return $this->ingresos()->whereDate('fecha', today())->first();
    }
}
