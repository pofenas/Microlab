<?php

namespace App\Controllers;

use App\Libraries\Paciente;

class Inpac extends BaseController
{
   protected string $pageTitle = 'Introducción de pacientes';

   public function index(): void
     {
        $modo = $this->request->getGet('modo') === 'seleccion' ? 'seleccion' : 'edicion';

        $cias = db_connect()
            ->table('cias')
            ->select('id_cia, nombre')
            ->orderBy('nombre', 'ASC')
            ->get()
            ->getResultArray();

        $this->render('inpac/index', [
            'pageTitle' => $this->pageTitle,
            'modo'      => $modo,
            'cias'      => $cias,
        ]);
     }

   public function continuar(int $id)
     {
        $paciente = Paciente::desdeId($id);

        if (! $paciente)
         {
            return redirect()->to(site_url('inpac'))->with('error', 'Paciente no encontrado');
         }

        // Aquí ya disponemos de la instancia Paciente con sus datos.
        // Siguiente paso provisional hasta construir la pantalla de analítica.
        return redirect()->to(site_url('analiticas/nueva/' . $id));
     }
}