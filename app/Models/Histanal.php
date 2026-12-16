<?php

namespace App\Models;

use CodeIgniter\Model;

class Histanal extends Model
{
    protected $table      = 'histanal';
    protected $primaryKey = 'id_histanal';
    protected $returnType = 'array';
    protected $useSoftDeletes = false;
    protected $useTimestamps  = false;

    protected $allowedFields = [
        'hora', 'lugar', 'id_filiaciones', 'numdia', 'medico1', 'diario',
        'observaciones', 'etiqueta', 'id_cia', 'fecha', 'validada', 'facturado',
    ];

    protected array $datos = [];

    public function __construct(array $datos = [])
        {
            parent::__construct();
            $this->datos = $datos;
        }

    public function porPaciente(int $idFiliaciones): array
        {
            return $this->where('id_filiaciones', $idFiliaciones)
                        ->orderBy('fecha', 'DESC')
                        ->orderBy('hora', 'DESC')
                        ->findAll();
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

    public function __isset(string $name): bool
     {
        return isset($this->datos[$name]);
     }
    public function pendientesPorPaciente(int $idFiliaciones): array
     {
        return $this->where('id_filiaciones', $idFiliaciones)
                    ->where('validada', false)
                    ->orderBy('fecha', 'DESC')
                    ->orderBy('hora', 'DESC')
                    ->findAll();
     }
}