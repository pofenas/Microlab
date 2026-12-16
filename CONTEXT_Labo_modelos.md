# Contexto del proyecto Labo — Modelo de datos y arquitectura de modelos

Documento de referencia persistente. Recoge las decisiones de diseño acordadas para el
subsistema de pacientes / analíticas / resultados. Cualquier desarrollo futuro debe
respetar estas convenciones salvo que se actualice este documento.

---

## 1. Entorno y convenciones de código

- Framework: **CodeIgniter 4.7.0**.
- Base de datos: **PostgreSQL** (esquema `public`).
- Estilo de llaves: la llave de apertura `{` **siempre en la línea siguiente**, nunca en
  la misma línea que la declaración.
- Acceso a BD mediante modelos de CodeIgniter (un modelo por tabla, ver sección 4).
- El proyecto ya dispone de una capa CRUD genérica (`CrudController`, `CrudModel`) para
  entidades administrativas simples (usuarios, grupos, permisos). **Los modelos de este
  subsistema NO heredan de `CrudModel`**: son clases propias que usan los modelos de
  tabla por composición.

---

## 2. Esquema de datos relevante

### 2.1 `filiaciones` (pacientes)

Tabla maestra de pacientes. PK `id_filiaciones`.

Columnas: `id_filiaciones`, `apellidos` (varchar 40), `nombre` (varchar 20), `sexo`,
`direccion`, `poblacion`, `codpos`, `telefono`, `dni`, `obs`, `fnac`, `id_cia`
(FK a `cias`), `login`, `password`, `email`.

Índices en `apellidos`, `telefono`, `dni`, `email`.

### 2.2 `histanal` (cabecera de analítica)

Una fila = una analítica del paciente. PK `id_histanal`.

Columnas: `id_histanal`, `hora`, `lugar`, `id_filiaciones` (FK a `filiaciones`),
`numdia`, `medico1`, `diario`, `observaciones`, `etiqueta`, `id_cia` (FK a `cias`),
`fecha`, `validada` (bool), `facturado` (bool).

- `validada = false`: analítica en curso, resultados viven en `diapru`.
- `validada = true`: analítica cerrada, resultados movidos a `hispru`.

### 2.3 `diapru` (diario de pruebas — resultados en curso)

Tabla de trabajo, **pequeña y de acceso rápido**. Contiene las pruebas de analíticas no
validadas. No particionada.

- PK simple: `id_diapru` (bigint, autoincremental por secuencia `diapru_id_seq`).
- Columnas: `id_diapru`, `resultado` (varchar 1024), `id_histanal` (FK, NOT NULL),
  `id_prueba` (FK a `pruebas`, NOT NULL), `validada` (bool, default `false`, NOT NULL).
- `validada` por fila = estado de validación de esa prueba individual.
- Índices en `id_histanal` e `id_prueba`, más un índice parcial
  `WHERE validada = false` para localizar pendientes rápido.
- Debe mantenerse pequeña: las filas salen de aquí al validar la analítica, por eso no
  se particiona.

DDL de referencia:

```sql
DROP TABLE IF EXISTS "diapru";
DROP SEQUENCE IF EXISTS diapru_id_seq;
CREATE SEQUENCE diapru_id_seq INCREMENT 1 MINVALUE 1 MAXVALUE 9223372036854775807 CACHE 1;

CREATE TABLE "public"."diapru" (
    "id_diapru" bigint DEFAULT nextval('diapru_id_seq') NOT NULL,
    "resultado" character varying(1024),
    "id_histanal" integer NOT NULL,
    "id_prueba" integer NOT NULL,
    "validada" boolean DEFAULT false NOT NULL,
    CONSTRAINT "diapru_pkey" PRIMARY KEY ("id_diapru")
)
WITH (oids = false);

CREATE INDEX diapru_id_histanal_idx ON public.diapru USING btree (id_histanal);
CREATE INDEX diapru_id_prueba_idx ON public.diapru USING btree (id_prueba);
CREATE INDEX diapru_pendientes_idx ON public.diapru USING btree (id_histanal) WHERE validada = false;

ALTER TABLE ONLY "public"."diapru" ADD CONSTRAINT "diapru_id_histanal_fkey"
    FOREIGN KEY (id_histanal) REFERENCES histanal(id_histanal) NOT DEFERRABLE;
ALTER TABLE ONLY "public"."diapru" ADD CONSTRAINT "diapru_id_prueba_fkey"
    FOREIGN KEY (id_prueba) REFERENCES pruebas(id_prueba) NOT DEFERRABLE;
```

### 2.4 `hispru` (histórico de pruebas — resultados terminados)

Tabla histórica de **solo lectura** desde la aplicación. ~12 millones de filas, lleva
30 años en producción.

- **Particionada por rango de `id_histanal`**, en particiones de 20.000 analíticas.
- PK compuesta `(id_hispru, id_histanal)` — la clave de partición forma parte de la PK.
- Columnas: `id_hispru` (bigint, autoincremental), `resultado` (varchar 1024),
  `id_histanal` (FK, NOT NULL), `id_prueba` (FK a `pruebas`, NOT NULL).
- **Regla de oro:** toda consulta a `hispru` debe filtrar por `id_histanal`. Así
  PostgreSQL aplica *partition pruning* y descarta todas las particiones menos una;
  nunca se escanea la tabla completa.
- Para actualizar/borrar en histórico hay que usar la PK compuesta (`id_hispru` +
  `id_histanal`).

### 2.5 Relaciones entre tablas

- `filiaciones` 1 — N `histanal` (por `id_filiaciones`).
- `histanal` 1 — N `diapru` (por `id_histanal`).
- `histanal` 1 — N `hispru` (por `id_histanal`).
- `pruebas` 1 — N `diapru` / `hispru` (por `id_prueba`).

---

## 3. Ciclo de vida de una analítica

1. Se crea la cabecera en `histanal` con `validada = false`.
2. Se añaden pruebas: cada prueba inserta una fila en `diapru` con `validada = false`.
3. Se validan pruebas individualmente: `diapru.validada = true` para esa fila.
4. Cuando ya no quedan pruebas pendientes en `diapru` para esa analítica, hay dos
   mecanismos **configurables**:
   - Modo automático: se marca la analítica como validada y se mueven las pruebas a
     `hispru`.
   - Modo manual: se activa un flag "validable" para que el facultativo ordene el cierre.
     *(Pendiente: este flag requiere una columna nueva en `histanal`; aún no existe.)*
5. `validar()` mueve **de verdad** las filas de `diapru` a `hispru`: insert en `hispru`
   (con `id_hispru` nuevo, generado por la BD), borrado de esas filas en `diapru`, y
   `histanal.validada = true`. Todo dentro de una transacción. **No queda rastro en
   `diapru`.**
6. Corrección de una analítica archivada: proceso inverso → volver las pruebas a
   `diapru`, corregir y revalidar. No se edita nunca `hispru` directamente desde la app.

---

## 4. Arquitectura de modelos

**Política:** un modelo de CodeIgniter por tabla (necesario para el acceso a BD), pero
la lógica de dominio se expone a través de objetos que **componen** esos modelos y
ocultan su complejidad. Los datos de cabecera son accesibles directamente desde el
objeto de dominio, sin descender al modelo de tabla.

### 4.1 Modelos de tabla (`app/Models/`)

Extienden `CodeIgniter\Model`. Guardan la fila actual en un array interno `$datos` y
exponen las columnas mediante delegación mágica (`__get`/`__set`/`__isset`). Además,
tienen el método `datos()` que devuelve el array completo.

| Clase           | Tabla        | PK            |
|-----------------|--------------|---------------|
| `Filiaciones`   | `filiaciones`| `id_filiaciones` |
| `Histanal`      | `histanal`   | `id_histanal` |
| `Diapru`        | `diapru`     | `id_diapru`   |
| `Hispru`        | `hispru`     | `id_hispru`   |

Patrón interno de cada uno:

```php
protected array $datos = [];

public function __construct(array $datos = [])
{
    parent::__construct();
    $this->datos = $datos;
}

public function __get($name)   { return $this->datos[$name] ?? null; }
public function __set($name, $value) { $this->datos[$name] = $value; }
public function __isset($name) { return isset($this->datos[$name]); }
public function datos(): array { return $this->datos; }
```

Métodos de consulta propios:
- `Filiaciones::buscarPorApellidos($termino, $limit = 30)` — ILIKE sobre `apellidos`.
- `Histanal::porPaciente($idFiliaciones)` — analíticas de un paciente, orden fecha/hora desc.
- `Diapru::porAnalitica($idHistanal)` y `Diapru::pendientes($idHistanal)`.
- `Hispru::porAnalitica($idHistanal)`.

### 4.2 Objetos de dominio (`app/Libraries/`)

| Clase       | Compone            | Propiedades de dominio                         |
|-------------|--------------------|------------------------------------------------|
| `Paciente`  | `Filiaciones`      | `analiticas` (array de `Analitica`)            |
| `Analitica` | `Histanal`         | `resultados` (array de `Resultado`)            |
| `Resultado` | fila de diapru/hispru | `origen` (`diapru`/`hispru`)                |

**Delegación mágica:** `Paciente` reenvía `__get`/`__set`/`__isset` a su `Filiaciones`;
`Analitica` los reenvía a su `Histanal`. Así `$paciente->apellidos` o
`$analitica->lugar = 'Sala 1'` funcionan de forma transparente, con una única fuente de
verdad (la fila del modelo de tabla).

**Carga perezosa con caché:**
- `Paciente::$analiticas` arranca vacío; un flag `analiticasCargadas` evita recargar.
  `getAnaliticas()` consulta `histanal` solo la primera vez.
- `Analitica::$resultados` arranca vacío; flag `resultadosCargados`. `getResultados()`
  lee de `diapru` si la analítica no está validada, o de `hispru` si lo está.
- `nuevaAnalitica()` añade el objeto al array en memoria y **deja el flag como estaba**.
- `añadirPrueba()` añade a `$resultados` solo si ya estaba cargado.

**Métodos de negocio clave:**
- `Paciente::desdeId($id)` / `Paciente::desdeFila($fila)` — construcción.
- `Paciente::nuevaAnalitica($datos)` — crea una `Analitica` enlazada al paciente.
- `Analitica::desdeFila()` / `Analitica::nueva()`.
- `Analitica::guardar()` — inserta o actualiza la cabecera (`histanal`).
- `Analitica::añadirPrueba($idPrueba, $resultado)` — inserta en `diapru` (requiere que la
  analítica esté guardada, es decir, con `id_histanal`).
- `Analitica::validarPrueba($idPrueba)` — marca `diapru.validada = true`.
- `Analitica::hayPruebasPendientes()` — comprueba si quedan pruebas sin validar.
- `Analitica::validar()` — mueve `diapru` → `hispru` en transacción y marca la cabecera.
- `Resultado::guardar()` — persiste solo si procede de `diapru` (histórico es solo
  lectura; devuelve `false` sin lanzar error, por decisión explícita).

---

## 5. Reglas y decisiones cerradas

- **Un modelo por tabla**, abstraído por los objetos de dominio. No exponer el modelo de
  tabla hacia fuera salvo para operaciones de infraestructura.
- **Frontera tabla / dominio:** los modelos de tabla solo hacen acceso a datos; la lógica
  de negocio vive en `Paciente`, `Analitica` y `Resultado`.
- **Crecimiento incremental:** se añaden métodos conforme la aplicación los necesita; no
  se diseñan de antemano métodos especulativos.
- **No forzar la herencia de `CrudModel`** en estos modelos de dominio.
- **`hispru` es solo lectura** desde la app. No se implementa bloqueo a nivel de objeto;
  la corrección pasa por el proceso inverso (volver a `diapru`).
- **Toda consulta a `hispru` filtra por `id_histanal`** para aprovechar el particionado.
- **Validar = mover de verdad** (`INSERT` en `hispru` + `DELETE` en `diapru`), sin rastro.

---

## 6. Decisiones abiertas / pendientes

- **Flag "validable"**: el modo de validación manual necesita una columna nueva en
  `histanal` (o mecanismo equivalente). Sin definir todavía.
- **Origen del control de "pruebas pendientes"**: se resuelve con `diapru.validada`;
  falta confirmar si además hay que cruzar con las pruebas esperadas de la petición.
- **Relación con `pruebas`**: `Resultado` solo guarda `id_prueba`. Si se quiere mostrar
  el nombre de la prueba, habrá que añadir la relación con la tabla `pruebas`.
- **Escritura en histórico**: sin restricciones a nivel de objeto (decisión consciente).

---

## 7. Reutilización prevista

El selector de pacientes (búsqueda AJAX por apellidos) está diseñado como componente
aislado (`filiaciones-selector.js` + `.css`) para reutilizarse en cualquier pantalla que
necesite elegir o crear una filiación. El endpoint de búsqueda devuelve los 30 primeros
resultados cuando hay 5 o más letras, usando `Filiaciones::buscarPorApellidos()`.
