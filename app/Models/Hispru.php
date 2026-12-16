<?php

namespace App\Models;

use CodeIgniter\Model;

class Hispru extends Model
{
    protected $table      = 'hispru';
    protected $primaryKey = 'id_hispru';
    protected $returnType = 'array';
    protected $useSoftDeletes = false;
    protected $useTimestamps  = false;

    protected $allowedFields = ['resultado', 'id_histanal', 'id_prueba'];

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