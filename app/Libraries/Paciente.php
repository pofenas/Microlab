<?php

namespace App\Libraries;

use App\Models\Filiaciones;
use App\Models\Histanal;

class Paciente
{
    protected Filiaciones $filiaciones;
    protected array $analiticas = [];
    protected bool $analiticasCargadas = false;

    public function __construct(Filiaciones $filiaciones)
        {
            $this->filiaciones = $filiaciones;
        }

    public static function desdeId(int $id): ?self
        {
            $fila = (new Filiaciones())->find($id);
            return $fila ? new self(new Filiaciones($fila)) : null;
        }

    public static function desdeFila(array $fila): self
        {
            return new self(new Filiaciones($fila));
        }

    public function filiaciones(): Filiaciones
        {
            return $this->filiaciones;
        }

    public function getAnaliticas(): array
        {
            if (! $this->analiticasCargadas)
            {
                $filas = (new Histanal())->porPaciente((int) $this->filiaciones->id_filiaciones);
                $this->analiticas = array_map(
                    fn($fila) => Analitica::desdeFila($fila),
                    $filas
                );
                $this->analiticasCargadas = true;
            }

            return $this->analiticas;
        }

    public function nuevaAnalitica(array $datos = []): Analitica
        {
            $datos['id_filiaciones'] = $this->filiaciones->id_filiaciones;
            $analitica = Analitica::nueva($datos);

            $this->analiticas[] = $analitica;

            return $analitica;
        }

    public function __get($name)
        {
            return $this->filiaciones->$name;
        }

    public function __set($name, $value)
        {
            $this->filiaciones->$name = $value;
        }

    public function __isset($name)
        {
            return isset($this->filiaciones->$name);
        }
}