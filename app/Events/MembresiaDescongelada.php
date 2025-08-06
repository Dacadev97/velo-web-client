<?php

namespace App\Events;

use App\Models\User;
use App\Models\Membresia;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class MembresiaDescongelada
{
    use Dispatchable, SerializesModels;

    public User $usuario;
    public Membresia $membresia;

    public function __construct(User $usuario, Membresia $membresia)
    {
        $this->usuario = $usuario;
        $this->membresia = $membresia;
    }
}
