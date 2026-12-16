<?php

namespace App\Models;

use CodeIgniter\Model;

class Diapru extends Model
{
    protected $table      = 'diapru';
    protected $primaryKey = 'id_diapru';
    protected $returnType = 'array';
    protected $useSoftDeletes = false;
    protected $useTimestamps  = false;

    protected $allowedFields = ['resultado', 'id_histanal', 'id_prueba', 'validada'];

    protected array $datos = [];

    public function __construct(array $datos = [])
        {
            parent::__construct();
            $this->datos = $datos;
        }

    public function porAnalitica(int $idHistanal): array
        {
            return $this->where('id_histanal', $idHistanal)
                        ->orderBy('id_prueba', 'ASC')
                        ->findAll();
        }

    public function pendientes(int $idHistanal): int
        {
            return $this->where('id_histanal', $idHistanal)
                        ->where('validada', false)
                        ->countAllResults();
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
}