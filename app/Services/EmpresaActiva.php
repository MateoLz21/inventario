<?php

namespace App\Services;

use App\Models\Empresa;

class EmpresaActiva
{
    public const SESSION_KEY = 'empresa_activa_id';

    public function id(): ?int
    {
        $id = session(self::SESSION_KEY);

        return $id ? (int) $id : null;
    }

    public function establecer(?int $id): void
    {
        if ($id === null) {
            session()->forget(self::SESSION_KEY);

            return;
        }

        session([self::SESSION_KEY => $id]);
    }

    public function modelo(): ?Empresa
    {
        $id = $this->id();

        return $id ? Empresa::query()->find($id) : null;
    }

    public function nombre(): string
    {
        return $this->modelo()?->nombre ?? 'Todas las empresas';
    }
}
