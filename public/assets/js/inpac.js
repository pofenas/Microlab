(function ()
 {
    'use strict';

    const raiz = document.getElementById('inpac');
    if (! raiz)
     {
        return;
     }

    const modo = raiz.dataset.modo || 'edicion';

    const urlBuscar             = raiz.dataset.urlBuscar;
    const urlDetalle            = raiz.dataset.urlDetalle;
    const urlCrear              = raiz.dataset.urlCrear;
    const urlActualizar         = raiz.dataset.urlActualizar;
    const urlContinuar          = raiz.dataset.urlContinuar;
    const urlPendientes         = raiz.dataset.urlPendientes;
    const urlCrearAnalitica     = raiz.dataset.urlCrearAnalitica;
    const urlActualizarAnalitica = raiz.dataset.urlActualizarAnalitica;
    const urlPruebasLista       = raiz.dataset.urlPruebasLista;
    const urlPruebasResolver    = raiz.dataset.urlPruebasResolver;
    const urlPruebasExistentes  = raiz.dataset.urlPruebasExistentes;
    const urlPruebasGuardar     = raiz.dataset.urlPruebasGuardar;
    const urlEliminarAnalitica = raiz.dataset.urlEliminarAnalitica;

    const buscador       = document.getElementById('inpac-buscador');
    const coincidencias  = document.getElementById('inpac-coincidencias');
    const lista          = document.getElementById('inpac-lista');
    const form           = document.getElementById('inpac-form');
    const btnForzar      = document.getElementById('inpac-forzar');
    const btnConforme    = document.getElementById('inpac-conforme');
    const banner         = document.getElementById('inpac-paciente-actual');

    const inputApellidos = document.getElementById('inpac-apellidos');
    const inputNombre    = document.getElementById('inpac-nombre');
    
    const pasoAnaliticas     = document.getElementById('inpac-paso-analiticas');
    const listaAnaliticas    = document.getElementById('inpac-analiticas-lista');
    const btnNuevaAnalitica  = document.getElementById('inpac-nueva-analitica');
    const pasoHistanal       = document.getElementById('inpac-paso-histanal');
    const formHistanal       = document.getElementById('inpac-histanal-form');

    const pruebaInput        = document.getElementById('inpac-prueba-input');
    const pruebaLista        = document.getElementById('inpac-pruebas-lista');
    const pruebaSel          = document.getElementById('inpac-pruebas-sel');
    const btnConformePruebas = document.getElementById('inpac-conforme-pruebas');

        const camposMayusculas = [
        inputApellidos,
        inputNombre,
        form.querySelector('[data-campo="apellidos"]'),
        form.querySelector('[data-campo="nombre"]'),
    ];

    camposMayusculas.forEach((campo) =>
     {
        campo.addEventListener('input', aMayusculas);
     });

    let items             = [];
    let indice            = -1;
    let temporizador      = null;
    let abortBuscar       = null;
    let abortDetalle      = null;
    let idActual          = null;
    let fijado            = false;

    let analiticas        = [];
    let indiceAnalitica   = -1;
    let idHistanalActual  = null;

    let pruebasSeleccionadas = [];
    let catalogoPruebas      = null;
    let indicePrueba         = -1;
    let listaPruebaAbierta   = false;

    if (modo === 'seleccion')
     {
        btnForzar.hidden = true;
     }

    inputApellidos.addEventListener('input', alEscribir);
    inputNombre.addEventListener('input', alEscribir);
    inputApellidos.addEventListener('keydown', alPulsarTecla);
    inputNombre.addEventListener('keydown', alPulsarTecla);

    btnForzar.addEventListener('click', () => nuevoPaciente(true));
    btnConforme.addEventListener('click', continuar);
    btnNuevaAnalitica.addEventListener('click', () => abrirHistanalNuevo());

    listaAnaliticas.addEventListener('keydown', alPulsarAnalitica);

    form.querySelectorAll('[data-campo]').forEach((campo) =>
     {
        campo.addEventListener('change', () => alCambiarCampo(campo));
     });

    formHistanal.querySelectorAll('[data-hcampo]').forEach((campo) =>
     {
        campo.addEventListener('change', () => alCambiarHistanal(campo));
     });

    pruebaInput.addEventListener('input', alEscribirPrueba);
    pruebaInput.addEventListener('keydown', alPulsarPrueba);
    btnConformePruebas.addEventListener('click', guardarPruebas);

    habilitarFicha(false);
    habilitarHistanal(false);

    // ── Paso 1: paciente ────────────────────────────────────────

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
    if (e.key === 'ArrowDown')
     {
        e.preventDefault();

        if (items.length)
         {
            indice = Math.min(indice + 1, items.length - 1);
            resaltar(indice);
            cargarDetalle(items[indice].id_filiaciones);
         }
    }
    else if (e.key === 'ArrowUp')
     {
        e.preventDefault();

        if (items.length)
         {
            indice = Math.max(indice - 1, 0);
            resaltar(indice);
            cargarDetalle(items[indice].id_filiaciones);
         }
    }
    else if (e.key === 'Enter')
     {
        e.preventDefault();

        if (items.length > 0 && indice >= 0)
         {
            fijarExistente(items[indice]);
         }
        else
         {
            nuevoPaciente(false, (e.target === inputNombre));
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

    function nuevoPaciente(desdeForzar, enfocarTelefonoAlCrear)
     {
        idActual = null;
        fijar();
        habilitarFicha(true);

        form.querySelector('[data-campo="apellidos"]').value = inputApellidos.value.trim();
        form.querySelector('[data-campo="nombre"]').value    = inputNombre.value.trim();

        actualizarBanner();

        if (desdeForzar && ! inputApellidos.value.trim())
         {
            form.querySelector('[data-campo="apellidos"]').focus();
         }

        crearPaciente(enfocarTelefonoAlCrear);
     }

    function fijar()
     {
        fijado = true;
        raiz.classList.add('inpac--fijado');
        buscador.style.display     = 'none';
        coincidencias.style.display = 'none';
     }

    function crearPaciente(enfocarTelefonoAlCrear)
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

                    if (enfocarTelefonoAlCrear)
                     {
                        enfocarTelefono();
                     }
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

    // ── Paso 2: analíticas pendientes ───────────────────────────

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

    function alPulsarAnalitica(e)
     {
        if (e.key === 'ArrowDown')
         {
            e.preventDefault();
            seleccionarAnalitica(Math.min(indiceAnalitica + 1, analiticas.length - 1));
         }
        else if (e.key === 'ArrowUp')
         {
            e.preventDefault();
            seleccionarAnalitica(Math.max(indiceAnalitica - 1, 0));
         }
        else if (e.key === 'Enter')
         {
            e.preventDefault();
            confirmarAnalitica();
         }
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
        raiz.classList.remove('inpac--fijado');

        form.style.display          = 'none';
        buscador.style.display      = 'none';
        coincidencias.style.display = 'none';

        pasoAnaliticas.hidden = paso !== 'analiticas';
        pasoHistanal.hidden   = paso !== 'histanal';
     }

    // ── Paso 3: analítica (histanal) y pruebas ──────────────────

    function abrirHistanalExistente(a)
     {
        idHistanalActual = a.id_histanal;
        mostrarPaso('histanal');
        rellenarHistanal(a);
        habilitarHistanal(true);
        actualizarEstadoPruebas();
        cargarPruebasExistentes(a.id_histanal);
        formHistanal.querySelector('[data-hcampo="lugar"]').focus();
     }

    function abrirHistanalNuevo()
     {
        idHistanalActual = null;
        mostrarPaso('histanal');
        limpiarHistanal();
        habilitarHistanal(true);
        pruebasSeleccionadas = [];
        pintarSeleccionadas();
        actualizarEstadoPruebas();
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
                    actualizarEstadoPruebas();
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

        actualizarEstadoPruebas();
     }

    function actualizarEstadoPruebas()
     {
        const etiqueta = formHistanal.querySelector('[data-hcampo="etiqueta"]').value.trim();
        const cia      = formHistanal.querySelector('[data-hcampo="id_cia"]').value;

        pruebaInput.disabled = ! (etiqueta !== '' && cia !== '');
     }

    function alEscribirPrueba()
     {
        if (pruebaInput.value.trim() === '?')
         {
            abrirListaPruebas();
         }
        else
         {
            cerrarListaPruebas();
         }
     }

    function alPulsarPrueba(e)
     {
        if (listaPruebaAbierta)
         {
            if (e.key === 'ArrowDown')
             {
                e.preventDefault();
                resaltarPrueba(Math.min(indicePrueba + 1, catalogoPruebas.length - 1));
             }
            else if (e.key === 'ArrowUp')
             {
                e.preventDefault();
                resaltarPrueba(Math.max(indicePrueba - 1, 0));
             }
            else if (e.key === 'Enter')
             {
                e.preventDefault();
                confirmarPruebaLista();
             }
            else if (e.key === 'Escape')
             {
                e.preventDefault();
                cerrarListaPruebas();
             }

            return;
         }

        if (e.key === 'Enter')
         {
            e.preventDefault();
            resolverPrueba();
         }
     }

    function resolverPrueba()
     {
        const q = pruebaInput.value.trim();

        const esNum  = /^\d{1,3}$/.test(q);
        const esAlfa = /^[A-Za-z]{3}$/.test(q);

        if (! esNum && ! esAlfa)
         {
            return;
         }

        fetch(urlPruebasResolver + '?q=' + encodeURIComponent(q), { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then((resp) => resp.json())
            .then((json) =>
             {
                if (json.ok && json.prueba)
                 {
                    agregarPrueba(json.prueba);
                 }

                pruebaInput.value = '';
                pruebaInput.focus();
             })
            .catch((err) => console.error('Error al resolver la prueba:', err));
     }

    function abrirListaPruebas()
     {
        if (catalogoPruebas)
         {
            pintarListaPruebas();
            return;
         }

        fetch(urlPruebasLista, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then((resp) => resp.json())
            .then((json) =>
             {
                catalogoPruebas = json.items || [];
                pintarListaPruebas();
             })
            .catch((err) => console.error('Error al cargar el catálogo de pruebas:', err));
     }

    function pintarListaPruebas()
     {
        pruebaLista.innerHTML = '';
        indicePrueba = -1;

        catalogoPruebas.forEach((p, i) =>
         {
            const li = document.createElement('li');
            li.className = 'inpac__item';

            const n = document.createElement('span');
            n.className = 'inpac__item-apellidos';
            n.textContent = p.nombre;

            const c = document.createElement('span');
            c.className = 'inpac__item-resto';
            c.textContent = (p.codigoalfa || '').trim() + ' · ' + p.copru;

            li.appendChild(n);
            li.appendChild(c);
            li.addEventListener('click', () =>
             {
                resaltarPrueba(i);
                confirmarPruebaLista();
             });
            pruebaLista.appendChild(li);
         });

        pruebaLista.hidden = false;
        listaPruebaAbierta = true;
        resaltarPrueba(0);
     }

    function resaltarPrueba(i)
     {
        if (i < 0 || i >= catalogoPruebas.length)
         {
            return;
         }

        indicePrueba = i;
        const filas = pruebaLista.querySelectorAll('.inpac__item');
        filas.forEach((li) => li.classList.remove('inpac__item--activo'));

        if (filas[i])
         {
            filas[i].classList.add('inpac__item--activo');
            filas[i].scrollIntoView({ block: 'nearest' });
         }
     }

    function confirmarPruebaLista()
     {
        if (indicePrueba >= 0 && catalogoPruebas[indicePrueba])
         {
            agregarPrueba(catalogoPruebas[indicePrueba]);
         }

        cerrarListaPruebas();
        pruebaInput.value = '';
        pruebaInput.focus();
     }

    function cerrarListaPruebas()
     {
        pruebaLista.hidden = true;
        listaPruebaAbierta = false;
        indicePrueba = -1;
     }

    function agregarPrueba(p)
     {
        if (pruebasSeleccionadas.some((x) => Number(x.copru) === Number(p.copru)))
         {
            return;
         }

        pruebasSeleccionadas.push({
            copru: p.copru,
            id_prueba: p.id_prueba,
            codigoalfa: p.codigoalfa,
            nombre: p.nombre,
            tiene_resultados: false,
            validada: false,
         });

        pintarSeleccionadas();

        const ultima = pruebaSel.lastElementChild;
        if (ultima)
         {
            ultima.scrollIntoView({ block: 'nearest' });
         }
     }

    function pintarSeleccionadas()
     {
        pruebaSel.innerHTML = '';

        pruebasSeleccionadas.forEach((p, i) =>
         {
            const li = document.createElement('li');
            li.className = 'inpac__item inpac__item--prueba';

            if (p.validada)
             {
                li.classList.add('inpac__item--validada');
             }
            else if (p.tiene_resultados)
             {
                li.classList.add('inpac__item--conresultados');
             }

            const datos = document.createElement('div');

            const n = document.createElement('span');
            n.className = 'inpac__item-apellidos';
            n.textContent = p.nombre;

            const c = document.createElement('span');
            c.className = 'inpac__item-resto';
            c.textContent = (p.codigoalfa || '').trim() + ' · ' + p.copru;

            datos.appendChild(n);
            datos.appendChild(c);

            const basura = document.createElement('button');
            basura.type = 'button';
            basura.className = 'inpac__papelera';
            basura.title = 'Quitar prueba';
            basura.innerHTML = '&#128465;';
            basura.addEventListener('click', () =>
             {
                pruebasSeleccionadas.splice(i, 1);
                pintarSeleccionadas();
             });

            li.appendChild(datos);
            li.appendChild(basura);
            pruebaSel.appendChild(li);
         });
     }

    function cargarPruebasExistentes(idHistanal)
     {
        pruebasSeleccionadas = [];
        pintarSeleccionadas();

        fetch(urlPruebasExistentes + '?id_histanal=' + encodeURIComponent(idHistanal), { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then((resp) => resp.json())
            .then((json) =>
             {
                pruebasSeleccionadas = (json.items || []).map((p) =>
                 {
                    return {
                        copru: p.copru,
                        id_prueba: p.id_prueba,
                        codigoalfa: p.codigoalfa,
                        nombre: p.nombre,
                        tiene_resultados: (p.tiene_resultados === true || p.tiene_resultados === 't'),
                        validada: (p.validada === true || p.validada === 't'),
                     };
                 });

                pintarSeleccionadas();
             })
            .catch((err) => console.error('Error al cargar pruebas existentes:', err));
     }

    function guardarPruebas()
     {
        if (! idHistanalActual)
         {
            return;
         }

        if (pruebasSeleccionadas.length === 0)
         {
            const confirmado = window.confirm('No has seleccionado ninguna prueba. ¿Deseas eliminar toda la analítica?');

            if (confirmado)
             {
                eliminarAnalitica(idHistanalActual);
             }

            return;
         }

        const datos = new FormData();
        datos.append('id_histanal', idHistanalActual);

        pruebasSeleccionadas.forEach((p) =>
         {
            datos.append('copru[]', p.copru);
         });

        csrf(datos);

        fetch(urlPruebasGuardar, { method: 'POST', body: datos, headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then((resp) => resp.json())
            .then((json) =>
             {
                if (json.ok)
                 {
                    window.location.reload();
                 }
                else
                 {
                    console.error('No se pudieron guardar las pruebas:', json.error);
                 }
             })
            .catch((err) => console.error('Error al guardar las pruebas:', err));
     }

    function csrf(datos)
     {
        const input = document.querySelector('input[name^="csrf_"]');
        if (input)
         {
            datos.append(input.name, input.value);
         }
     }
    function eliminarAnalitica(idHistanal)
     {
        const datos = new FormData();
        datos.append('id_histanal', idHistanal);
        csrf(datos);

        fetch(urlEliminarAnalitica, { method: 'POST', body: datos, headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then((resp) => resp.json())
            .then((json) =>
             {
                if (json.ok)
                 {
                    window.location.reload();
                 }
                else
                 {
                    console.error('No se pudo eliminar la analítica:', json.error);
                 }
             })
            .catch((err) => console.error('Error al eliminar la analítica:', err));
     }     
    function aMayusculas(e)
     {
        const input = e.target;
        const posicion = input.selectionStart;

        input.value = input.value.toUpperCase();
        input.setSelectionRange(posicion, posicion);
     }
    function enfocarTelefono()
     {
        const tel = form.querySelector('[data-campo="telefono"]');

        if (tel)
         {
            tel.focus();
         }
     }  
   })();