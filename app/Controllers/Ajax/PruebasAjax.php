<?php

namespace App\Controllers\Ajax;

use App\Models\Diapru;
use App\Models\Pruebas;
use CodeIgniter\Controller;

class PruebasAjax extends Controller
{
    public function lista()
     {
        return $this->response->setJSON(['ok' => true, 'items' => (new Pruebas())->listarDesglose0()]);
     }

    public function resolver()
     {
        $q = trim((string) $this->request->getGet('q'));

        if ($q === '')
         {
            return $this->response->setJSON(['ok' => true, 'prueba' => null]);
         }

        $modelo = new Pruebas();

        if (ctype_digit($q))
         {
            $prueba = $modelo->resolverPorCodigo((int) $q);
         }
        else
         {
            $prueba = $modelo->resolverPorAlfa($q);
         }

        return $this->response->setJSON(['ok' => true, 'prueba' => $prueba]);
     }

    public function existentes()
     {
        $idHistanal = (int) $this->request->getGet('id_histanal');

        if ($idHistanal <= 0)
         {
            return $this->response->setJSON(['ok' => true, 'items' => []]);
         }

        $sql = "
            SELECT c.copru, c.id_prueba, TRIM(c.codigoalfa) AS codigoalfa, c.nombre,
                   BOOL_OR(d.resultado IS NOT NULL AND d.resultado <> '') AS tiene_resultados,
                   BOOL_AND(d.validada) AS validada
            FROM diapru d
            JOIN pruebas p ON p.id_prueba = d.id_prueba
            JOIN pruebas c ON c.copru = p.copru AND c.desglose = 0
            WHERE d.id_histanal = ?
            GROUP BY c.copru, c.id_prueba, c.codigoalfa, c.nombre
            ORDER BY c.copru ASC";

        $items = db_connect()->query($sql, [$idHistanal])->getResultArray();

        return $this->response->setJSON(['ok' => true, 'items' => $items]);
     }

    public function guardar()
     {
        $idHistanal = (int) $this->request->getPost('id_histanal');
        $seleccion  = $this->request->getPost('copru');

        if ($idHistanal <= 0 || ! is_array($seleccion))
         {
            return $this->response->setJSON(['ok' => false, 'error' => 'Parámetros no válidos'])->setStatusCode(400);
         }

        $desde = array_values(array_unique(array_map('intval', $seleccion)));
        $db    = db_connect();

        $rows = $db->query(
            "SELECT DISTINCT p.copru
             FROM diapru d
             JOIN pruebas p ON p.id_prueba = d.id_prueba
             WHERE d.id_histanal = ?",
            [$idHistanal]
        )->getResultArray();

        $actuales = array_map(fn($r) => (int) $r['copru'], $rows);

        $aInsertar = array_diff($desde, $actuales);
        $aBorrar   = array_diff($actuales, $desde);

        $pruebas = new Pruebas();

        $db->transStart();

        foreach ($aInsertar as $copru)
         {
            foreach ($pruebas->filasPorCopru((int) $copru) as $fila)
             {
                (new Diapru())->insert([
                    'id_histanal' => $idHistanal,
                    'id_prueba'   => $fila['id_prueba'],
                    'resultado'   => null,
                    'validada'    => false,
                 ]);
             }
         }

        foreach ($aBorrar as $copru)
         {
            $ids = array_map(fn($f) => $f['id_prueba'], $pruebas->filasPorCopru((int) $copru));

            if (! empty($ids))
             {
                (new Diapru())
                    ->where('id_histanal', $idHistanal)
                    ->whereIn('id_prueba', $ids)
                    ->delete();
             }
         }

        $db->transComplete();

        if ($db->transStatus() === false)
         {
            return $this->response->setJSON(['ok' => false, 'error' => 'No se pudieron guardar las pruebas'])->setStatusCode(500);
         }

        return $this->response->setJSON(['ok' => true]);
     }
}