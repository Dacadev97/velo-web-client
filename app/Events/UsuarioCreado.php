<?php

namespace App\Events;

use App\Models\User;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class UsuarioCreado
{
    use Dispatchable, SerializesModels;

    public User $usuario;

    public function __construct(User $usuario)
    {
        $this->usuario = $usuario;
    }
}
