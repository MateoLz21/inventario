<?php

namespace App\Livewire\Auth;

use Illuminate\Support\Facades\Hash;
use Livewire\Component;

class ChangePassword extends Component
{
    public string $actual = '';

    public string $password = '';

    public string $password_confirmation = '';

    public function guardar(): void
    {
        $this->validate([
            'actual' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'actual.required' => 'Escribe tu contraseña actual.',
            'password.required' => 'Escribe la nueva contraseña.',
            'password.min' => 'La nueva contraseña debe tener al menos 8 caracteres.',
            'password.confirmed' => 'Las contraseñas nuevas no coinciden.',
        ]);

        if (! Hash::check($this->actual, auth()->user()->password)) {
            $this->addError('actual', 'La contraseña actual no es correcta.');

            return;
        }

        auth()->user()->forceFill(['password' => Hash::make($this->password)])->save();

        $this->reset('actual', 'password', 'password_confirmation');
        session()->flash('estado', 'La contraseña se actualizó correctamente.');
    }

    public function render()
    {
        return view('livewire.auth.change-password')->layout('layouts.app', [
            'title' => 'Cambiar contraseña',
            'subtitle' => 'Actualiza el acceso del administrador general',
        ]);
    }
}
