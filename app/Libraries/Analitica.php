<?php

namespace App\Libraries;

use App\Models\Diapru;
use App\Models\Hispru;
use App\Models\Histanal;

class Analitica
{
    protected Histanal $histanal;
    protected array $resultados = [];
    protected bool $resultadosCargados = false;

    public function __construct(Histanal $histanal)
        {
            $this->histanal = $histanal;
        }

    public static function desdeFila(array $fila): self
        {
            return new self(new Histanal($fila));
        }

    public static function nueva(array $datos = []): self
        {
            $datos['validada'] = $datos['validada'] ?? false;
            return new self(new Histanal($datos));
        }

    public function histanal(): Histanal
        {
            return $this->histanal;
        }

    // ── Resultados (carga perezosa) ──────────────────────────────

    public function getResultados(): array
        {
            if (! $this->resultadosCargados)
            {
                $idHistanal = (int) $this->histanal->id_histanal;

                if ($this->histanal->validada)
                {
                    $filas  = (new Hispru())->porAnalitica($idHistanal);
                    $origen = 'hispru';
                }
                else
                {
                    $filas  = (new Diapru())->porAnalitica($idHistanal);
                    $origen = 'diapru';
                }

                $this->resultados = array_map(
                    fn($fila) => new Resultado($fila, $origen),
                    $filas
                );
                $this->resultadosCargados = true;
            }

            return $this->resultados;
        }

    // ── Alta de pruebas ──────────────────────────────────────────

    public function añadirPrueba(int $idPrueba, string $resultado = ''): Resultado
        {
            if (empty($this->histanal->id_histanal))
            {
                throw new \RuntimeException('La analítica debe guardarse antes de añadir pruebas.');
            }

            $fila = [
                'id_histanal' => $this->histanal->id_histanal,
                'id_prueba'   => $idPrueba,
                'resultado'   => $resultado,
                'validada'    => false,
            ];

            $modelo = new Diapru();
            $id = $modelo->insert($fila, true);

            if (! $id)
            {
                throw new \RuntimeException('No se pudo insertar la prueba: ' . implode(', ', $modelo->errors()));
            }

            $fila['id_diapru'] = $id;
            $nuevo = new Resultado($fila, 'diapru');

            if ($this->resultadosCargados)
            {
                $this->resultados[] = $nuevo;
            }

            return $nuevo;
        }

    // ── Validación ───────────────────────────────────────────────

    public function validarPrueba(int $idPrueba): void
        {
            (new Diapru())
                ->where('id_histanal', (int) $this->histanal->id_histanal)
                ->where('id_prueba', $idPrueba)
                ->set('validada', true)
                ->update();
        }

    public function hayPruebasPendientes(): bool
        {
            return (new Diapru())->pendientes((int) $this->histanal->id_histanal) > 0;
        }

    public function validar(): bool
        {
            $idHistanal = (int) $this->histanal->id_histanal;
            $diapru = new Diapru();
            $hispru = new Hispru();
            $db     = $diapru->db;

            $filas = (new Diapru())->where('id_histanal', $idHistanal)->findAll();

            if (empty($filas))
            {
                return false;
            }

            $db->transStart();

            $ids = [];
            foreach ($filas as $fila)
            {
                $hispru->insert([
                    'resultado'   => $fila['resultado'],
                    'id_histanal' => $fila['id_histanal'],
                    'id_prueba'   => $fila['id_prueba'],
                ]);
                $ids[] = $fila['id_diapru'];
            }

            if (! empty($ids))
            {
                (new Diapru())->whereIn('id_diapru', $ids)->delete();
            }

            (new Histanal())->update($idHistanal, ['validada' => true]);

            $db->transComplete();

            if ($db->transStatus() === false)
            {
                return false;
            }

            $this->histanal->validada = true;
            $this->resultados = [];
            $this->resultadosCargados = false;

            return true;
        }

    // ── Persistencia de la cabecera ──────────────────────────────

    public function guardar(): bool
        {
            $modelo = new Histanal();

            if (empty($this->histanal->id_histanal))
            {
                $id = $modelo->insert($this->histanal->datos(), true);
                if (! $id)
                {
                    return false;
                }
                $this->histanal->id_histanal = $id;
                return true;
            }

            return (bool) $modelo->update($this->histanal->id_histanal, $this->histanal->datos());
        }

    // ── Delegación mágica a la cabecera ──────────────────────────

    public function __get($name)
        {
            return $this->histanal->$name;
        }

    public function __set($name, $value)
        {
            $this->histanal->$name = $value;
        }

    public function __isset($name)
        {
            return isset($this->histanal->$name);
        }
}