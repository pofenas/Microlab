(function ()
 {
    'use strict';

    const raiz = document.getElementById('inpac');
    if (! raiz)
     {
        return;
     }

    const modo          = raiz.dataset.modo || 'edicion';
    const urlBuscar     = raiz.dataset.urlBuscar;
    const urlDetalle    = raiz.dataset.urlDetalle;
    const urlCrear      = raiz.dataset.urlCrear;
    const urlActualizar = raiz.dataset.urlActualizar;
    const urlContinuar  = raiz.dataset.urlContinuar;

    const buscador      = document.getElementById('inpac-buscador');
    const coincidencias = document.getElementById('inpac-coincidencias');
    const lista         = document.getElementById('inpac-lista');
    const form          = document.getElementById('inpac-form');
    const btnForzar     = document.getElementById('inpac-forzar');
    const btnConforme   = document.getElementById('inpac-conforme');


    const inputApellidos = document.getElementById('inpac-apellidos');
    const inputNombre    = document.getElementById('inpac-nombre');
    const inputTelefono  = document.getElementById('inpac-telefono');
    
    const urlPendientes         = raiz.dataset.urlPendientes;
    const urlCrearAnalitica     = raiz.dataset.urlCrearAnalitica;
    const urlActualizarAnalitica = raiz.dataset.urlActualizarAnalitica;

    const pasoAnaliticas   = document.getElementById('inpac-paso-analiticas');
    const pasoHistanal     = document.getElementById('inpac-paso-histanal');
    const listaAnaliticas  = document.getElementById('inpac-analiticas-lista');
    const btnNuevaAnalitica = document.getElementById('inpac-nueva-analitica');
    const formHistanal     = document.getElementById('inpac-histanal-form');
    const btnHistanalConforme = document.getElementById('inpac-histanal-conforme');

    const banner = document.getElementById('inpac-paciente-actual');

    let analiticas       = [];
    let indiceAnalitica  = -1;
    let idHistanalActual = null;


    let items        = [];
    let indice       = -1;
    let temporizador = null;
    let abortBuscar  = null;
    let abortDetalle = null;
    let idActual     = null;
    let fijado       = false;

    if (modo === 'seleccion')
     {
        btnForzar.hidden = true;
     }

    inputApellidos.addEventListener('input', alEscribir);
    inputNombre.addEventListener('input', alEscribir);
    inputTelefono.addEventListener('input', alEscribir);
    inputApellidos.addEventListener('keydown', alPulsarTecla);
    btnForzar.addEventListener('click', () => nuevoPaciente(true));
    btnConforme.addEventListener('click', continuar);

    form.querySelectorAll('[data-campo]').forEach((campo) =>
     {
        campo.addEventListener('change', () => alCambiarCampo(campo));
     });

    habilitarFicha(false);

    function alEscribir()
     {
        if (fijado)
         {
            return;
         }

        const apellidos = inputApellidos.value.trim();
        clearTimeout(temporizador);

        if (apellidos.length < 5)
         {
            pintarLista([]);
            return;
         }

        temporizador = setTimeout(() => buscar(apellidos), 300);
     }

    function buscar(apellidos)
     {
        if (abortBuscar)
         {
            abortBuscar.abort();
         }

        abortBuscar = new AbortController();

        const params = new URLSearchParams();
        params.append('apellidos', apellidos);
        params.append('nombre', inputNombre.value.trim());
        params.append('telefono', inputTelefono.value.trim());

        fetch(urlBuscar + '?' + params.toString(), { signal: abortBuscar.signal, headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then((resp) => resp.json())
            .then((json) => pintarLista(json.items || []))
            .catch((err) =>
             {
                if (err.name !== 'AbortError')
                 {
                    console.error('Error en la búsqueda:', err);
                 }
             });
     }

    function pintarLista(nuevos)
     {
        items  = nuevos;
        indice = -1;
        lista.innerHTML = '';

        btnForzar.hidden = ! (modo === 'edicion' && items.length > 0);

        if (items.length === 0)
         {
            const vacio = document.createElement('li');
            vacio.className = 'inpac__vacio';
            vacio.textContent = inputApellidos.value.trim().length >= 5
                ? 'Sin coincidencias (pulsa Enter para crear uno nuevo)'
                : '';
            lista.appendChild(vacio);
            return;
         }

        items.forEach((item, i) =>
         {
            const li = document.createElement('li');
            li.className = 'inpac__item';
            li.dataset.indice = i;

            const ap = document.createElement('span');
            ap.className = 'inpac__item-apellidos';
            ap.textContent = item.apellidos;

            const resto = document.createElement('span');
            resto.className = 'inpac__item-resto';
            resto.textContent = item.nombre + (item.telefono ? ' · ' + item.telefono : '');

            li.appendChild(ap);
            li.appendChild(resto);
            li.addEventListener('click', () => seleccionar(i));
            lista.appendChild(li);
         });

        seleccionar(0);
     }

    function seleccionar(i)
     {
        if (i < 0 || i >= items.length)
         {
            return;
         }

        indice = i;
        resaltar(i);
        cargarDetalle(items[i].id_filiaciones);
     }

    function resaltar(i)
     {
        const filas = lista.querySelectorAll('.inpac__item');
        filas.forEach((li) => li.classList.remove('inpac__item--activo'));

        const activa = filas[i];
        if (activa)
         {
            activa.classList.add('inpac__item--activo');
            activa.scrollIntoView({ block: 'nearest' });
         }
     }

    function cargarDetalle(id)
     {
        if (abortDetalle)
         {
            abortDetalle.abort();
         }

        abortDetalle = new AbortController();

        fetch(urlDetalle + '?id=' + encodeURIComponent(id), { signal: abortDetalle.signal, headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then((resp) => resp.json())
            .then((json) =>
             {
                if (json.ok)
                 {
                    rellenarFormulario(json.filiacion);
                 }
             })
            .catch((err) =>
             {
                if (err.name !== 'AbortError')
                 {
                    console.error('Error al cargar el detalle:', err);
                 }
             });
     }

    function rellenarFormulario(fila)
     {
        form.querySelectorAll('[data-campo]').forEach((campo) =>
         {
            const nombreCampo = campo.dataset.campo;
            if (Object.prototype.hasOwnProperty.call(fila, nombreCampo))
             {
                campo.value = fila[nombreCampo] ?? '';
             }
         });

        actualizarBanner();
     }

    function actualizarBanner()
     {
        const nombre    = form.querySelector('[data-campo="nombre"]').value.trim();
        const apellidos = form.querySelector('[data-campo="apellidos"]').value.trim();
        const texto     = (nombre + ' ' + apellidos).trim();

        banner.textContent = texto;
        banner.hidden = (texto === '');
     }

    function alPulsarTecla(e)
     {
        if (fijado)
         {
            return;
         }

        if (e.key === 'ArrowDown')
         {
            e.preventDefault();
            if (items.length === 0)
             {
                return;
             }
            seleccionar(Math.min(indice + 1, items.length - 1));
         }
        else if (e.key === 'ArrowUp')
         {
            e.preventDefault();
            if (items.length === 0)
             {
                return;
             }
            seleccionar(Math.max(indice - 1, 0));
         }
        else if (e.key === 'Enter')
         {
            e.preventDefault();

            if (indice >= 0 && items[indice])
             {
                fijarExistente(items[indice]);
             }
            else if (modo === 'edicion')
             {
                nuevoPaciente(false);
             }
         }
     }

    function fijarExistente(item)
     {
        idActual = item.id_filiaciones;
        fijar();

        if (modo === 'edicion')
         {
            habilitarFicha(true);
            form.querySelector('[data-campo="telefono"]').focus();
         }
     }

    function nuevoPaciente(desdeForzar)
     {
        idActual = null;
        fijar();
        habilitarFicha(true);

        form.querySelector('[data-campo="apellidos"]').value = inputApellidos.value.trim();
        form.querySelector('[data-campo="nombre"]').value    = inputNombre.value.trim();
        form.querySelector('[data-campo="telefono"]').value  = inputTelefono.value.trim();

        actualizarBanner();

        if (desdeForzar && ! inputApellidos.value.trim())
         {
            form.querySelector('[data-campo="apellidos"]').focus();
         }

        crearPaciente();
     }

    function fijar()
     {
        fijado = true;
        raiz.classList.add('inpac--fijado');
        buscador.style.display = 'none';
        coincidencias.style.display = 'none';
     }

    function crearPaciente()
     {
        const datos = new FormData();
        datos.append('apellidos', form.querySelector('[data-campo="apellidos"]').value.trim());
        datos.append('nombre', form.querySelector('[data-campo="nombre"]').value.trim());
        datos.append('telefono', form.querySelector('[data-campo="telefono"]').value.trim());
        csrf(datos);

        fetch(urlCrear, { method: 'POST', body: datos, headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then((resp) => resp.json())
            .then((json) =>
             {
                if (json.ok)
                 {
                    idActual = json.filiacion.id_filiaciones;
                 }
                else
                 {
                    console.error('No se pudo crear el paciente:', json.errors || json.error);
                 }
             })
            .catch((err) => console.error('Error al crear el paciente:', err));
     }

    function alCambiarCampo(campo)
     {
        if (modo !== 'edicion' || ! fijado || ! idActual)
         {
            return;
         }

        const nombreCampo = campo.dataset.campo;

        if (nombreCampo === 'apellidos' || nombreCampo === 'nombre')
         {
            actualizarBanner();
         }

        const datos = new FormData();
        datos.append('id', idActual);
        datos.append('campo', nombreCampo);
        datos.append('valor', campo.value);
        csrf(datos);

        fetch(urlActualizar, { method: 'POST', body: datos, headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then((resp) => resp.json())
            .then((json) =>
             {
                if (! json.ok)
                 {
                    console.error('No se pudo guardar el campo:', json.error);
                 }
             })
            .catch((err) => console.error('Error al guardar el campo:', err));
     }

    function continuar()
     {
        if (! idActual)
         {
            return;
         }

        cargarPendientes(idActual);
     }

    function habilitarFicha(activa)
     {
        form.querySelectorAll('[data-campo]').forEach((campo) =>
         {
            if (campo.type !== 'hidden')
             {
                campo.disabled = ! activa;
             }
         });
     }

    function csrf(datos)
     {
        const input = document.querySelector('input[name^="csrf_"]');
        if (input)
         {
            datos.append(input.name, input.value);
         }
     }
    listaAnaliticas.addEventListener('keydown', (e) =>
     {
        if (e.key === 'ArrowDown')
         {
            e.preventDefault();
            moverAnalitica(1);
         }
        else if (e.key === 'ArrowUp')
         {
            e.preventDefault();
            moverAnalitica(-1);
         }
        else if (e.key === 'Enter')
         {
            e.preventDefault();
            confirmarAnalitica();
         }
     });

    btnNuevaAnalitica.addEventListener('click', () => abrirHistanalNuevo());
    btnHistanalConforme.addEventListener('click', continuarPruebas);

    formHistanal.querySelectorAll('[data-hcampo]').forEach((campo) =>
     {
        campo.addEventListener('change', () => alCambiarHistanal(campo));
     });

    function cargarPendientes(idFiliaciones)
     {
        fetch(urlPendientes + '?paciente=' + encodeURIComponent(idFiliaciones), { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then((resp) => resp.json())
            .then((json) =>
             {
                analiticas = json.items || [];

                if (analiticas.length === 0)
                 {
                    abrirHistanalNuevo();
                    return;
                 }

                mostrarPaso('analiticas');
                pintarAnaliticas();
             })
            .catch((err) => console.error('Error al cargar analíticas:', err));
     }

    function pintarAnaliticas()
     {
        listaAnaliticas.innerHTML = '';
        indiceAnalitica = -1;

        analiticas.forEach((a, i) =>
         {
            const li = document.createElement('li');
            li.className = 'inpac__item';
            li.dataset.indice = i;

            const cabecera = document.createElement('span');
            cabecera.className = 'inpac__item-apellidos';
            cabecera.textContent = (a.fecha || '') + ' ' + (a.hora || '');

            const resto = document.createElement('span');
            resto.className = 'inpac__item-resto';
            resto.textContent = (a.lugar || 'Sin lugar') + (a.medico1 ? ' · ' + a.medico1 : '');

            li.appendChild(cabecera);
            li.appendChild(resto);
            li.addEventListener('click', () =>
             {
                seleccionarAnalitica(i);
                confirmarAnalitica();
             });
            listaAnaliticas.appendChild(li);
         });

        seleccionarAnalitica(0);
        listaAnaliticas.focus();
     }

    function seleccionarAnalitica(i)
     {
        if (i < 0 || i >= analiticas.length)
         {
            return;
         }

        indiceAnalitica = i;

        const filas = listaAnaliticas.querySelectorAll('.inpac__item');
        filas.forEach((li) => li.classList.remove('inpac__item--activo'));

        const activa = filas[i];
        if (activa)
         {
            activa.classList.add('inpac__item--activo');
            activa.scrollIntoView({ block: 'nearest' });
         }
     }

    function moverAnalitica(delta)
     {
        if (analiticas.length === 0)
         {
            return;
         }

        let destino = indiceAnalitica + delta;
        destino = Math.max(0, Math.min(destino, analiticas.length - 1));
        seleccionarAnalitica(destino);
     }

    function confirmarAnalitica()
     {
        if (indiceAnalitica >= 0 && analiticas[indiceAnalitica])
         {
            abrirHistanalExistente(analiticas[indiceAnalitica]);
         }
     }

    function mostrarPaso(paso)
     {
        form.style.display        = 'none';
        buscador.style.display    = 'none';
        coincidencias.style.display = 'none';

        pasoAnaliticas.hidden = paso !== 'analiticas';
        pasoHistanal.hidden   = paso !== 'histanal';
     }

    function abrirHistanalExistente(a)
     {
        idHistanalActual = a.id_histanal;
        mostrarPaso('histanal');
        rellenarHistanal(a);
        habilitarHistanal(true);
        formHistanal.querySelector('[data-hcampo="lugar"]').focus();
     }

    function abrirHistanalNuevo()
     {
        idHistanalActual = null;
        mostrarPaso('histanal');
        limpiarHistanal();
        habilitarHistanal(true);
        crearAnalitica();
     }

    function crearAnalitica()
     {
        const datos = new FormData();
        datos.append('id_filiaciones', idActual);
        csrf(datos);

        fetch(urlCrearAnalitica, { method: 'POST', body: datos, headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then((resp) => resp.json())
            .then((json) =>
             {
                if (json.ok)
                 {
                    idHistanalActual = json.analitica.id_histanal;
                    rellenarHistanal(json.analitica);
                    formHistanal.querySelector('[data-hcampo="lugar"]').focus();
                 }
                else
                 {
                    console.error('No se pudo crear la analítica:', json.errors || json.error);
                 }
             })
            .catch((err) => console.error('Error al crear la analítica:', err));
     }

    function rellenarHistanal(a)
     {
        formHistanal.querySelectorAll('[data-hcampo]').forEach((campo) =>
         {
            const nombreCampo = campo.dataset.hcampo;
            if (! Object.prototype.hasOwnProperty.call(a, nombreCampo))
             {
                return;
             }

            if (nombreCampo === 'hora')
             {
                campo.value = (a[nombreCampo] || '').trim().slice(0, 5);
             }
            else
             {
                campo.value = a[nombreCampo] ?? '';
             }
         });
     }

    function limpiarHistanal()
     {
        formHistanal.querySelectorAll('[data-hcampo]').forEach((campo) =>
         {
            campo.value = '';
         });
     }

    function habilitarHistanal(activa)
     {
        formHistanal.querySelectorAll('[data-hcampo]').forEach((campo) =>
         {
            if (campo.type !== 'hidden')
             {
                campo.disabled = ! activa;
             }
         });
     }

    function alCambiarHistanal(campo)
     {
        if (! idHistanalActual)
         {
            return;
         }

        const datos = new FormData();
        datos.append('id_histanal', idHistanalActual);
        datos.append('campo', campo.dataset.hcampo);
        datos.append('valor', campo.value);
        csrf(datos);

        fetch(urlActualizarAnalitica, { method: 'POST', body: datos, headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then((resp) => resp.json())
            .then((json) =>
             {
                if (! json.ok)
                 {
                    console.error('No se pudo guardar el campo de la analítica:', json.error);
                 }
             })
            .catch((err) => console.error('Error al guardar la analítica:', err));
     }

    function continuarPruebas()
     {
        if (! idHistanalActual)
         {
            return;
         }

        const etiqueta = formHistanal.querySelector('[data-hcampo="etiqueta"]');

        if (etiqueta.value.trim() === '')
         {
            etiqueta.focus();
            etiqueta.classList.add('inpac__campo--error');
            return;
         }

        etiqueta.classList.remove('inpac__campo--error');

        // Siguiente paso: pruebas y resultados de la analítica.
        console.log('Continuar con pruebas de la analítica', idHistanalActual);
     }
 
 
   })();