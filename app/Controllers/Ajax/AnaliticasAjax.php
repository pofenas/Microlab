<?php

namespace App\Controllers\Ajax;

use App\Models\Diapru;
use App\Models\Histanal;
use CodeIgniter\Controller;

class AnaliticasAjax extends Controller
{
    public function pendientes()
     {
        $paciente = (int) $this->request->getGet('paciente');

        if ($paciente <= 0)
         {
            return $this->response->setJSON(['ok' => true, 'items' => []]);
         }

        $items = (new Histanal())->pendientesPorPaciente($paciente);

        return $this->response->setJSON(['ok' => true, 'items' => $items]);
     }

    public function crear()
     {
        $idFiliaciones = (int) $this->request->getPost('id_filiaciones');

        if ($idFiliaciones <= 0)
         {
            return $this->response->setJSON(['ok' => false, 'error' => 'Paciente no válido'])->setStatusCode(400);
         }

        $modelo = new Histanal();
        $datos = [
            'id_filiaciones' => $idFiliaciones,
            'fecha'          => $this->request->getPost('fecha') ?: date('Y-m-d'),
            'hora'           => $this->request->getPost('hora') ?: date('H:i'),
            'validada'       => false,
         ];

        $id = $modelo->insert($datos, true);

        if (! $id)
         {
            return $this->response->setJSON(['ok' => false, 'errors' => $modelo->errors()])->setStatusCode(422);
         }

        return $this->response->setJSON(['ok' => true, 'analitica' => $modelo->find($id)]);
     }

    public function actualizar()
     {
        $id    = (int) $this->request->getPost('id_histanal');
        $campo = (string) $this->request->getPost('campo');
        $valor = (string) $this->request->getPost('valor');

        $permitidos = [
            'fecha', 'hora', 'lugar', 'numdia', 'medico1', 'diario',
            'observaciones', 'etiqueta', 'id_cia', 'validada', 'facturado',
         ];

        if ($id <= 0 || ! in_array($campo, $permitidos, true))
         {
            return $this->response->setJSON(['ok' => false, 'error' => 'Parámetros no válidos'])->setStatusCode(400);
         }

        (new Histanal())->update($id, [$campo => ($valor === '' ? null : $valor)]);

        return $this->response->setJSON(['ok' => true]);
     }
    public function eliminar()
     {
        $idHistanal = (int) $this->request->getPost('id_histanal');

        if ($idHistanal <= 0)
         {
            return $this->response->setJSON(['ok' => false, 'error' => 'Parámetros no válidos'])->setStatusCode(400);
         }

        $db = db_connect();
        $db->transStart();

        (new Diapru())->where('id_histanal', $idHistanal)->delete();
        (new Histanal())->delete($idHistanal);

        $db->transComplete();

        if ($db->transStatus() === false)
         {
            return $this->response->setJSON(['ok' => false, 'error' => 'No se pudo eliminar la analítica'])->setStatusCode(500);
         }

        return $this->response->setJSON(['ok' => true]);
     }

}