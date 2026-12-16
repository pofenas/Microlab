<?php

namespace App\Models;

use CodeIgniter\Model;

class Pruebas extends Model
{
    protected $table      = 'pruebas';
    protected $primaryKey = 'id_prueba';
    protected $returnType = 'array';
    protected $allowedFields = ['copru', 'desglose', 'codigoalfa', 'nombre'];

    public function listarDesglose0(): array
     {
        return $this->where('desglose', 0)
                    ->orderBy('nombre', 'ASC')
                    ->findAll();
     }

    public function resolverPorCodigo(int $copru): ?array
     {
        $fila = $this->where('copru', $copru)
                     ->where('desglose', 0)
                     ->first();

        return $fila ?: null;
     }

    public function resolverPorAlfa(string $alfa): ?array
     {
        $fila = $this->where('codigoalfa', strtoupper($alfa))
                     ->where('desglose', 0)
                     ->first();

        return $fila ?: null;
     }

    public function filasPorCopru(int $copru): array
     {
        return $this->where('copru', $copru)->findAll();
     }
}