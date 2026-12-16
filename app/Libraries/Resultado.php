<?php

namespace App\Libraries;

use App\Models\Diapru;

class Resultado
{
    protected array $datos;
    protected string $origen;

    public function __construct(array $datos, string $origen = 'diapru')
        {
            $this->datos  = $datos;
            $this->origen = $origen;
        }

    public function origen(): string
        {
            return $this->origen;
        }

    public function esEditable(): bool
        {
            return $this->origen === 'diapru';
        }

    public function guardar(): bool
        {
            if (! $this->esEditable())
            {
                return false;
            }

            $modelo = new Diapru();

            if (empty($this->datos['id_diapru']))
            {
                $id = $modelo->insert($this->datos, true);
                if (! $id)
                {
                    return false;
                }
                $this->datos['id_diapru'] = $id;
                return true;
            }

            return (bool) $modelo->update($this->datos['id_diapru'], $this->datos);
        }

    public function datos(): array
        {
            return $this->datos;
        }

    public function __get($name)
        {
            return $this->datos[$name] ?? null;
        }

    public function __set($name, $value)
        {
            $this->datos[$name] = $value;
        }

    public function __isset($name)
        {
            return isset($this->datos[$name]);
        }
}