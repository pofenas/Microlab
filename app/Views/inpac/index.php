<link rel="stylesheet" href="<?= base_url('assets/css/inpac.css') ?>">

<div class="inpac" id="inpac"
     data-modo="<?= esc($modo ?? 'edicion') ?>"
     data-url-buscar="<?= site_url('filiaciones/ajax/buscar') ?>"
     data-url-detalle="<?= site_url('filiaciones/ajax/detalle') ?>"
     data-url-crear="<?= site_url('filiaciones/ajax/crear') ?>"
     data-url-actualizar="<?= site_url('filiaciones/ajax/actualizar') ?>"
     data-url-continuar="<?= site_url('inpac/continuar') ?>"
     data-url-pendientes="<?= site_url('analiticas/ajax/pendientes') ?>"
     data-url-crear-analitica="<?= site_url('analiticas/ajax/crear') ?>"
     data-url-actualizar-analitica="<?= site_url('analiticas/ajax/actualizar') ?>"
     data-url-pruebas-lista="<?= site_url('pruebas/ajax/lista') ?>"
     data-url-pruebas-resolver="<?= site_url('pruebas/ajax/resolver') ?>"
     data-url-pruebas-existentes="<?= site_url('pruebas/ajax/existentes') ?>"
     data-url-pruebas-guardar="<?= site_url('pruebas/ajax/guardar') ?>"
     data-url-eliminar-analitica="<?= site_url('analiticas/ajax/eliminar') ?>">

    <div class="inpac__paciente-actual" id="inpac-paciente-actual" hidden></div>

    <div class="inpac__buscador" id="inpac-buscador">
        <div class="inpac__campo inpac__campo--apellidos">
            <label for="inpac-apellidos">Apellidos</label>
            <input type="text" id="inpac-apellidos" autocomplete="off" autofocus
                   placeholder="Escribe al menos 5 letras...">
        </div>
        <div class="inpac__campo">
            <label for="inpac-nombre">Nombre</label>
            <input type="text" id="inpac-nombre" autocomplete="off">
        </div>
        <div class="inpac__acciones">
            <button type="button" class="inpac__btn inpac__btn--secundario" id="inpac-forzar" hidden>
                Forzar duplicado
            </button>
        </div>
    </div>

    <div class="inpac__cuerpo">
        <form class="inpac__filiacion" id="inpac-form" autocomplete="off">
            <?= csrf_field() ?>
            <h2>Datos de filiación</h2>

            <input type="hidden" data-campo="id_filiaciones">

            <div class="inpac__grid">
                <div class="inpac__campo inpac__campo--ancho">
                    <label for="f-apellidos">Apellidos</label>
                    <input type="text" id="f-apellidos" data-campo="apellidos" maxlength="40">
                </div>
                <div class="inpac__campo">
                    <label for="f-nombre">Nombre</label>
                    <input type="text" id="f-nombre" data-campo="nombre" maxlength="20">
                </div>
                <div class="inpac__campo">
                    <label for="f-telefono">Teléfono</label>
                    <input type="text" id="f-telefono" data-campo="telefono" maxlength="15">
                </div>
                <div class="inpac__campo">
                    <label for="f-sexo">Sexo</label>
                    <select id="f-sexo" data-campo="sexo">
                        <option value=""></option>
                        <option value="H">Hombre</option>
                        <option value="M">Mujer</option>
                    </select>
                </div>
                <div class="inpac__campo">
                    <label for="f-fnac">Fecha de nacimiento</label>
                    <input type="date" id="f-fnac" data-campo="fnac">
                </div>
                <div class="inpac__campo inpac__campo--ancho">
                    <label for="f-direccion">Dirección</label>
                    <input type="text" id="f-direccion" data-campo="direccion" maxlength="35">
                </div>
                <div class="inpac__campo">
                    <label for="f-poblacion">Población</label>
                    <input type="text" id="f-poblacion" data-campo="poblacion" maxlength="20">
                </div>
                <div class="inpac__campo">
                    <label for="f-codpos">Código postal</label>
                    <input type="text" id="f-codpos" data-campo="codpos" maxlength="12">
                </div>
                <div class="inpac__campo">
                    <label for="f-dni">DNI</label>
                    <input type="text" id="f-dni" data-campo="dni" maxlength="25">
                </div>
                <div class="inpac__campo">
                    <label for="f-email">Email</label>
                    <input type="email" id="f-email" data-campo="email" maxlength="64">
                </div>
                <div class="inpac__campo inpac__campo--ancho">
                    <label for="f-obs">Observaciones</label>
                    <input type="text" id="f-obs" data-campo="obs" maxlength="100">
                </div>
            </div>

            <div class="inpac__acciones-ficha">
                <button type="button" class="inpac__btn inpac__btn--primario" id="inpac-conforme">
                    Conforme y continuar
                </button>
            </div>
        </form>

        <div class="inpac__coincidencias" id="inpac-coincidencias">
            <h2>Coincidencias</h2>
            <ul class="inpac__lista" id="inpac-lista"></ul>
        </div>
    </div>

    <div class="inpac__paso" id="inpac-paso-analiticas" hidden>
        <h2>Analíticas pendientes del paciente</h2>
        <ul class="inpac__lista inpac__lista--foco" id="inpac-analiticas-lista" tabindex="0"></ul>
        <div class="inpac__acciones-ficha">
            <button type="button" class="inpac__btn inpac__btn--primario" id="inpac-nueva-analitica">
                Nueva analítica
            </button>
        </div>
    </div>

    <div class="inpac__paso" id="inpac-paso-histanal" hidden>
        <h2>Datos de la analítica</h2>
        <div class="inpac__cuerpo inpac__cuerpo--analitica">
            <div>
                <form class="inpac__filiacion" id="inpac-histanal-form" autocomplete="off">
                    <input type="hidden" data-hcampo="id_histanal">

                    <div class="inpac__grid">
                        <div class="inpac__campo">
                            <label for="h-fecha">Fecha</label>
                            <input type="date" id="h-fecha" data-hcampo="fecha">
                        </div>
                        <div class="inpac__campo">
                            <label for="h-hora">Hora</label>
                            <input type="time" id="h-hora" data-hcampo="hora">
                        </div>
                        <div class="inpac__campo">
                            <label for="h-etiqueta">Etiqueta</label>
                            <input type="text" id="h-etiqueta" data-hcampo="etiqueta" maxlength="10" required>
                        </div>
                        <div class="inpac__campo">
                            <label for="h-cia">Cía</label>
                            <select id="h-cia" data-hcampo="id_cia">
                                <option value=""></option>
                                <?php foreach (($cias ?? []) as $cia): ?>
                                    <option value="<?= esc($cia['id_cia']) ?>"><?= esc($cia['nombre']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="inpac__campo">
                            <label for="h-lugar">Lugar</label>
                            <input type="text" id="h-lugar" data-hcampo="lugar" maxlength="30">
                        </div>
                        <div class="inpac__campo">
                            <label for="h-medico">Médico</label>
                            <input type="text" id="h-medico" data-hcampo="medico1" maxlength="30">
                        </div>
                        <div class="inpac__campo inpac__campo--ancho">
                            <label for="h-observaciones">Observaciones</label>
                            <input type="text" id="h-observaciones" data-hcampo="observaciones" maxlength="250">
                        </div>
                    </div>
                </form>

                <div class="inpac__prueba-entrada">
                    <label for="inpac-prueba-input">Prueba (3 dígitos, 3 letras o ?)</label>
                    <div class="inpac__prueba-campo">
                        <input type="text" id="inpac-prueba-input" autocomplete="off" disabled
                               placeholder="Ej: 005, ABC o ?">
                        <ul class="inpac__lista inpac__lista--desplegable" id="inpac-pruebas-lista" hidden></ul>
                    </div>
                </div>
            </div>

            <div class="inpac__coincidencias">
                <h2>Pruebas seleccionadas</h2>
                <ul class="inpac__lista" id="inpac-pruebas-sel"></ul>
                <div class="inpac__acciones-ficha">
                    <button type="button" class="inpac__btn inpac__btn--primario" id="inpac-conforme-pruebas">
                        Conforme
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="<?= base_url('assets/js/inpac.js') ?>"></script>