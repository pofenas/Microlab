<?php

namespace App\Models;

use CodeIgniter\Model;

class Filiaciones extends Model
{
    protected $table      = 'filiaciones';
    protected $primaryKey = 'id_filiaciones';
    protected $returnType = 'array';
    protected $useSoftDeletes = false;
    protected $useTimestamps  = false;

    protected $allowedFields = [
        'apellidos', 'nombre', 'sexo', 'direccion', 'poblacion', 'codpos',
        'telefono', 'dni', 'obs', 'fnac', 'id_cia', 'login', 'password', 'email',
    ];

    protected array $datos = [];

    public function __construct(array $datos = [])
        {
            parent::__construct();
            $this->datos = $datos;
        }

    public function buscarPorApellidos(string $termino, int $limit = 30): array
        {
            return $this->select('id_filiaciones, apellidos, nombre')
                        ->like('apellidos', $termino, 'both', null, true)
                        ->orderBy('apellidos', 'ASC')
                        ->orderBy('nombre', 'ASC')
                        ->findAll($limit);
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
     
    public function buscar(string $apellidos, string $nombre = '', string $telefono = '', int $limit = 30): array
     {
        // Fase 1: apellidos que empiezan por el término
        $filas = $this->consultaBusqueda($apellidos, 'after', $nombre, $telefono, $limit);

        if (! empty($filas))
         {
            return $filas;
         }

        // Fase 2: si no hay por prefijo, buscamos en cualquier posición
        return $this->consultaBusqueda($apellidos, 'both', $nombre, $telefono, $limit);
     }

    private function consultaBusqueda(string $apellidos, string $modo, string $nombre, string $telefono, int $limit): array
     {
        $builder = $this->db->table($this->table)
                            ->select('id_filiaciones, apellidos, nombre, telefono')
                            ->like('apellidos', $apellidos, $modo, null, true);

        if ($nombre !== '')
         {
            $builder->like('nombre', $nombre, 'both', null, true);
         }

        if ($telefono !== '')
         {
            $builder->like('telefono', $telefono, 'both', null, true);
         }

        return $builder->orderBy('apellidos', 'ASC')
                       ->orderBy('nombre', 'ASC')
                       ->limit($limit)
                       ->get()
                       ->getResultArray();
     }

}
