<?php

namespace App\Controllers\Ajax;

use App\Models\Filiaciones;
use CodeIgniter\Controller;

class FiliacionesAjax extends Controller
{
    public function buscar()
     {
        $apellidos = trim((string) $this->request->getGet('apellidos'));
        $nombre    = trim((string) $this->request->getGet('nombre'));
        $telefono  = trim((string) $this->request->getGet('telefono'));

        if (mb_strlen($apellidos) < 5)
        {
            return $this->response->setJSON(['ok' => true, 'items' => []]);
        }

        $items = (new Filiaciones())->buscar($apellidos, $nombre, $telefono, 30);

        return $this->response->setJSON(['ok' => true, 'items' => $items]);
     }

    public function detalle()
     {
        $id = (int) $this->request->getGet('id');

        if ($id <= 0)
        {
            return $this->response->setJSON(['ok' => false, 'error' => 'ID no válido'])->setStatusCode(400);
        }

        $fila = (new Filiaciones())->find($id);

        if (! $fila)
        {
            return $this->response->setJSON(['ok' => false, 'error' => 'No encontrado'])->setStatusCode(404);
        }

        return $this->response->setJSON(['ok' => true, 'filiacion' => $fila]);
     }

    public function crear()
     {
        $datos = [
            'apellidos' => trim((string) $this->request->getPost('apellidos')),
            'nombre'    => trim((string) $this->request->getPost('nombre')),
            'telefono'  => trim((string) $this->request->getPost('telefono')),
        ];

        $modelo = new Filiaciones();
        $id = $modelo->insert($datos, true);

        if (! $id)
         {
            return $this->response->setJSON(['ok' => false, 'errors' => $modelo->errors()])->setStatusCode(422);
         }

        return $this->response->setJSON(['ok' => true, 'filiacion' => $modelo->find($id)]);
     }

    public function actualizar()
     {
        $id    = (int) $this->request->getPost('id');
        $campo = (string) $this->request->getPost('campo');
        $valor = (string) $this->request->getPost('valor');

        $permitidos = [
            'apellidos', 'nombre', 'sexo', 'direccion', 'poblacion', 'codpos',
            'telefono', 'dni', 'obs', 'fnac', 'email',
        ];

        if ($id <= 0 || ! in_array($campo, $permitidos, true))
         {
            return $this->response->setJSON(['ok' => false, 'error' => 'Parámetros no válidos'])->setStatusCode(400);
         }

        (new Filiaciones())->update($id, [$campo => ($valor === '' ? null : $valor)]);

        return $this->response->setJSON(['ok' => true]);
     }
}