# Plan de desarrollo: Sistema de inventario y mantenimiento de equipos de TI

**Versión:** 1.3 (final) · **Fecha:** 04/12/2026 · Incluye todas las decisiones confirmadas (sección 10)

---

## 1. Resumen y alcance

### 1.1 Objetivo
Centralizar en un solo sistema el inventario de equipos de TI que hoy está disperso: saber **qué es cada equipo, dónde está, quién lo tiene, en qué estado está y cuándo toca su mantenimiento**, con trazabilidad de entregas, devoluciones, mantenimientos, cambios de piezas y descartes.

### 1.2 Contexto confirmado
| Tema | Situación |
|---|---|
| Usuarios del sistema | **Uno solo:** el administrador general de TI. No hay roles ni permisos por módulo |
| Empresas | **ISOS GROUP, ALLINQODE e ISOS INGENIERIA**, con posibilidad de sumar más. Sirven para organizar los equipos de cada una |
| Almacén | Lugar físico **compartido** por las empresas |
| Volumen actual | Unos **30 equipos** en Excel, que se irán pasando poco a poco al sistema |
| Hosting | Hosting de la empresa con **cPanel (EasyApache 4, paquete PHP 8.2) y phpMyAdmin**. Subdominio: `inventario.isosgroupsac.com` |
| Meta | Empezar 2027 con el inventario ordenado y etiquetado |

### 1.3 Qué se inventaría
| Categoría | Equipos |
|---|---|
| Cómputo | PC de escritorio (con doble pantalla), laptops de oficina, laptops y PC remotas, servidor |
| Periféricos | Monitores, mouse, teclados, auriculares (siempre relacionados a una PC o laptop) |
| Energía | Estabilizadores, supresores de picos, extensiones, UPS |
| Red y seguridad | Switches, access points, routers, cámaras, cables de red |

### 1.4 Qué debe resolver el sistema
1. Inventario único con **código por empresa y tipo**, responsable, área y ubicación.
2. **Login** del administrador.
3. **Etiquetas** sin QR en dos tamaños: 3 × 1 cm (código y fecha) y 5 × 3 cm (con fechas de mantenimiento y logo), descargables en una **hoja A4**.
4. **Entregas y devoluciones** con acta en Excel, y registro de que el acta firmada está guardada físicamente.
5. **Mantenimiento** configurable por equipo, con **calendario** donde se acomodan las fechas y **campana de recordatorios**.
6. **Cambio de piezas** con almacén y descarte.
7. **Historial completo por equipo** (hoja de vida).
8. **Panel (dashboard)** con lo que hay que atender hoy.
9. Interfaz visual: tarjetas, iconos y calendario, no solo tablas.

### 1.5 Fuera de alcance
- Más de un usuario, roles y permisos por módulo.
- Envío de avisos por correo, WhatsApp o Telegram (los recordatorios se ven dentro del sistema).
- Envío del acta por correo.
- QR o códigos de barras.
- Licencias de software, mesa de ayuda, compras y depreciación.

---

## 2. Reglas de negocio

### 2.1 Códigos de equipo
Formato: `EMPRESA-TIPO-NNNN`. El correlativo es **por empresa y por tipo**, y nunca se reutiliza.

| Siglas | Empresa | Ejemplo |
|---|---|---|
| IS | ISOS GROUP | `IS-LAP-0007` |
| AL | ALLINQODE | `AL-PC-0003` |
| IN | ISOS INGENIERIA | `IN-LAP-0002` |

Las siglas (abreviatura de 2 a 4 letras) se escriben en el **módulo de empresas** al registrarla, y son las que forman el código. Sumar una empresa nueva no requiere cambios en el sistema.

| Prefijo | Tipo | Prefijo | Tipo |
|---|---|---|---|
| PC | PC de escritorio | EXT | Extensión |
| LAP | Laptop | CAB | Cable de red |
| MON | Monitor | SWI | Switch |
| MOU | Mouse | APO | Access point |
| TEC | Teclado | ROU | Router |
| AUR | Auriculares | CAM | Cámara |
| EST | Estabilizador | UPS | UPS |
| SUP | Supresor de picos | SRV | Servidor |
| OTR | Otro | | |

Todas las empresas usan el mismo formato, con el tipo incluido (por ejemplo, `IN-LAP-0002` para ISOS INGENIERIA).

**Transferencia entre empresas:** como el código lleva la empresa, al transferir un equipo recibe un **código nuevo** de la empresa destino. El código anterior queda guardado en su historial y se reimprime la etiqueta.

### 2.2 Periféricos relacionados a una PC
- Monitor, teclado, mouse y auriculares **asignados a una persona** deben estar vinculados a una **PC o laptop** (equipo principal).
- La pieza vinculada hereda el responsable, el área y la ubicación de su PC.
- En el **almacén** pueden estar sin vincular.
- Los periféricos no tienen mantenimiento propio: se revisan junto con su PC.

### 2.3 Mantenimiento
**Cada equipo** tiene dos datos: *lleva mantenimiento* (sí o no) y *frecuencia en meses*, que el administrador **indica al registrar el equipo**. El sistema solo propone un valor según el tipo y la modalidad, y la frecuencia es obligatoria si el equipo lleva mantenimiento.

| Equipo | Lleva mantenimiento | Frecuencia propuesta |
|---|---|---|
| PC de escritorio | Sí | **3 meses** (oficina) · **4 meses** (remoto) |
| Laptop | Sí | **3 meses** (oficina) · **4 meses** (remoto) |
| Servidor, UPS, switch, access point | Sí | Se indica al registrar cada uno; 3, 6, 6 y 6 meses (servidor, UPS, switch y access point) son solo sugerencias |
| Router, cámara, estabilizador | Opcional | Sin mantenimiento por defecto; se puede activar |
| Periféricos, extensiones, cables | No | Se revisan con su PC |

- Las frecuencias propuestas son las mismas para las tres empresas.
- **Primera fecha:** se calcula desde la **fecha de registro del equipo** en el inventario (editable al registrarlo), más su frecuencia. No hace falta conocer el último mantenimiento.
- **Fecha sugerida y fecha agendada:** el sistema sugiere una fecha exacta, pero el administrador puede **moverla en un calendario** para no concentrar todo en un mismo día. Se conserva la fecha sugerida original. El calendario avisa cuando un día supera **2 mantenimientos** (límite configurable).
- **Cualquier mantenimiento reinicia el ciclo**, sea preventivo o correctivo: la siguiente fecha se calcula desde el día en que se realizó, más la frecuencia.
- Cada mantenimiento registra su **tipo** (preventivo o correctivo) y **qué se le hizo**, para formar la historia del equipo.
- Si un equipo cambia de modalidad (oficina a remoto o al revés), se recalcula su frecuencia y su próxima fecha.
- **Recordatorios:** una **campana** en la parte superior avisa de mantenimientos próximos y vencidos, con una vista para revisarlos. No hay correo ni mensajería.

### 2.4 Etiquetas
Un solo formato para las tres empresas: **solo cambia el logo**. Sin QR.

| Versión | Tamaño (largo × ancho) | Para | Contenido |
|---|---|---|---|
| **Pequeña** | **3 × 1 cm** | Periféricos y accesorios | Código y fecha de generación |
| **Grande** | **5 × 3 cm** | PC, laptops, servidor, UPS y equipos de red | Logo de la empresa, código, fecha de generación, **fecha de mantenimiento agendado** y **fecha próxima de mantenimiento** |

- Se descargan en un **PDF en hoja A4**, con las etiquetas en cuadrícula, en su tamaño exacto y con guías de corte. Con márgenes de 10 mm caben unas **138 pequeñas o 24 grandes** por hoja.
- Se imprimen al 100 % (sin ajustar a la página) en papel adhesivo A4 o papel común, y se recortan.
- Se puede indicar la **posición de inicio** en la hoja, para aprovechar una hoja ya usada a medias.
- La etiqueta pequeña no lleva logo.
- Cada impresión se registra con las fechas tal como salieron, para saber cuándo una etiqueta pegada quedó desactualizada.

### 2.5 Entregas, devoluciones y actas
- Toda **entrega** y toda **devolución** genera un movimiento con folio.
- La entrega abre una **asignación** (equipo y responsable); la devolución la cierra. Así se sabe qué salió, a quién, y si ya regresó.
- El **acta se descarga en Excel**, con el logo y el nombre de la empresa, lista para imprimir y firmar en una hoja A4.
- El sistema registra **que el acta ya fue firmada**: fecha de firma y **dónde está guardada físicamente** (por ejemplo, "Archivador 2, carpeta ALLINQODE"). No se envía por correo ni se sube el escaneo.
- Al devolver se registra la condición del equipo: bueno, con defecto o inservible.

### 2.6 Cambio de piezas, almacén y descarte
1. Un usuario reporta un problema (por ejemplo, "los números del teclado no se ven").
2. Se instala otra pieza en su PC. La pieza retirada se marca **con defecto**, con su descripción.
3. La pieza retirada va al **almacén** (queda disponible) o se **descarta** si ya no sirve del todo.
4. Una pieza con defecto del almacén se puede entregar a otra persona que **acepta el defecto**, y eso queda anotado.
5. El **descarte** es un estado final y lo autoriza el administrador general. Una pieza descartada no vuelve a asignarse.
6. Todo cambio queda en el historial de la PC y de la pieza.

### 2.7 Multiempresa
- Todo equipo, empleado y área pertenece a **una empresa**. El almacén y otras ubicaciones pueden ser **compartidos**.
- La empresa funciona como **organizador y filtro**: el administrador ve todo y puede filtrar por empresa en cada pantalla.
- Una entrega se hace a un empleado de la misma empresa del equipo. Para pasar equipos de una empresa a otra se registra una **transferencia** con acta e historial.
- Se puede transferir **un equipo suelto o una computadora completa** con sus periféricos vinculados.
- Las reglas de mantenimiento son las mismas para todas las empresas.
- **Trabajo remoto:** el equipo remoto tiene domicilio fijo y queda **bajo la responsabilidad de la persona** que trabaja desde allí.

### 2.8 Estados de un equipo

```mermaid
stateDiagram-v2
    [*] --> EnAlmacen: Alta
    EnAlmacen --> Asignado: Entrega
    Asignado --> EnAlmacen: Devolución
    Asignado --> EnMantenimiento: Mantenimiento / reparación
    EnAlmacen --> EnMantenimiento: Mantenimiento / reparación
    EnMantenimiento --> Asignado: Vuelve a su responsable
    EnMantenimiento --> EnAlmacen: Vuelve a almacén
    Asignado --> EnAlmacen: Pieza retirada por defecto
    EnAlmacen --> Descartado: Inservible
    Asignado --> Descartado: Inservible
    EnMantenimiento --> Descartado: Sin reparación
    Descartado --> [*]
```

Además del **estado**, cada equipo tiene una **condición** (`bueno`, `con_defecto`, `inservible`). Un teclado puede estar "en almacén" y "con defecto" a la vez.

---

## 3. Arquitectura del software

### 3.1 Enfoque
**Aplicación web monolítica** (MVC) alojada en el **hosting con cPanel**. Con un solo usuario y unos pocos cientos de equipos como máximo, es la opción más simple de mantener: una sola aplicación y una sola base de datos MySQL/MariaDB para las tres empresas, separadas por `empresa_id`.

### 3.2 Diagrama de componentes

```mermaid
flowchart TB
    subgraph Cliente
        B[Navegador del administrador<br/>PC o móvil]
    end

    subgraph Hosting["Hosting con cPanel (Apache + PHP)"]
        direction TB
        R[Rutas y middleware<br/>login · CSRF]
        C[Controladores]
        S[Servicios de negocio<br/>Equipos · Códigos · Entregas · Mantenimiento<br/>Cambio de piezas · Etiquetas · Reportes]
        M[Modelos ORM]
        J[Tarea programada diaria<br/>cron de cPanel]
        P[Generador de PDF y Excel<br/>etiquetas · actas · reportes]
        N[Recordatorios internos<br/>campana]
        R --> C --> S --> M
        J --> S
        S --> P
        S --> N
    end

    subgraph Datos
        DB[(MySQL / MariaDB)]
        PMA[phpMyAdmin<br/>administración de la BD]
        BK[Respaldos<br/>cPanel · exportación]
    end

    B -->|HTTPS| R
    M --> DB
    PMA --> DB
    DB --> BK
```

### 3.3 Módulos

| Módulo | Responsabilidad |
|---|---|
| Acceso | Login del administrador, cambio de contraseña |
| Empresas y catálogos | Empresas con logo, áreas, ubicaciones, empleados, tipos de equipo, reglas de mantenimiento |
| Equipos | Alta con código automático, edición, búsqueda, ficha, hoja de vida, vínculo periférico ↔ PC, importación desde Excel |
| Etiquetas | PDF en hoja A4 con etiquetas de 3 × 1 cm y 5 × 3 cm |
| Entregas | Entregas, devoluciones, transferencias, actas en Excel y registro de firma |
| Mantenimiento | Configuración por equipo, calendario, registro preventivo y correctivo, historial |
| Piezas y almacén | Cambio de piezas, defectos, stock reutilizable, descarte |
| Recordatorios | Campana y vista de avisos |
| Panel y reportes | Dashboard, reportes con exportación a Excel |

### 3.4 Acceso
- **Un único usuario**, el administrador general de TI, que se crea al instalar el sistema. No hay roles, permisos por módulo ni gestión de usuarios.
- El filtro de empresa es una comodidad de trabajo, no una restricción de seguridad.
- Si algún día se suman usuarios, se agregaría una tabla de roles sin rehacer el resto.

### 3.5 Seguridad
- Contraseña con hash (bcrypt), bloqueo temporal tras varios intentos fallidos y cierre de sesión por inactividad.
- HTTPS (certificado gratuito desde cPanel).
- Archivo de configuración `.env` fuera de la carpeta pública.
- Usuario de base de datos propio de la aplicación, con acceso solo a esta base.
- phpMyAdmin se usa a través de cPanel, sin exponerlo por separado.
- Respaldo periódico de la base (cPanel o exportación desde phpMyAdmin) y prueba de restauración.

### 3.6 Despliegue en cPanel
1. Crear en cPanel el subdominio **`inventario.isosgroupsac.com`**, con su raíz de documentos apuntando a la carpeta `public` de la aplicación.
2. Elegir la versión de PHP del subdominio en **MultiPHP Manager** (EasyApache 4). El hosting tiene hoy el paquete **PHP 8.2**; conviene pedir que habiliten **PHP 8.3** (ver sección 4). Activar las extensiones necesarias (mbstring, gd, zip, fileinfo, pdo_mysql).
3. Crear la base de datos y su usuario desde cPanel, e **importar el script SQL** del esquema desde phpMyAdmin.
4. Subir los archivos de la aplicación (con sus dependencias ya instaladas) con el Administrador de archivos o FTP.
5. Crear en cPanel una **tarea cron diaria** que ejecute las tareas programadas (cálculo de recordatorios).
6. Guardar los logos en una carpeta pública de la aplicación, sin depender de enlaces simbólicos.

---

## 4. Tecnologías propuestas

| Capa | Propuesta | Motivo |
|---|---|---|
| Lenguaje y framework | **Laravel 13 con PHP 8.3** (recomendado) o **Laravel 12 con PHP 8.2** (si el hosting no habilita 8.3) | Compatible con cPanel, MySQL y phpMyAdmin; trae login, validación, migraciones y tareas programadas |
| Autenticación | Autenticación integrada de Laravel con Livewire (solo login y cambio de contraseña) | Suficiente para un usuario; Breeze ya no recibe actualizaciones |
| Interfaz | Blade + **Livewire** + Tailwind CSS | Pantallas dinámicas (calendario, filtros, asistentes) sin montar una SPA aparte |
| Calendario | FullCalendar (arrastrar y soltar para reagendar) | Permite acomodar las fechas de mantenimiento |
| Iconografía | Iconos de línea tipo **Lucide** (SVG) | Estilo uniforme y ligero |
| Tipografía | Figtree | Legible en tarjetas y etiquetas |
| Base de datos | **MySQL 8 o MariaDB**, InnoDB, `utf8mb4` | Administrable desde phpMyAdmin |
| PDF (etiquetas) | `barryvdh/laravel-dompdf` | Hoja A4 con etiquetas de 30 × 10 mm y 50 × 30 mm en cuadrícula |
| Excel (actas, reportes, importación) | `maatwebsite/excel` | Actas descargables, reportes y carga de los 30 equipos actuales |
| Tareas programadas | Laravel Scheduler ejecutado por el **cron de cPanel** | Recordatorios de la campana |
| Logos | PNG con fondo transparente | Es el formato que ya tienes |
| Pruebas | PHPUnit / Pest | Reglas de códigos, fechas y transacciones |
| Control de versiones | Git | Historial por fases |

> **Nota:** en hosting compartido no siempre se puede ejecutar Composer. Por eso las dependencias se instalan en la computadora de desarrollo y se suben ya instaladas.

> **Versión de PHP:** el hosting tiene el paquete PHP 8.2. Según el calendario oficial de PHP, la versión 8.2 deja de recibir parches de seguridad a fin de 2026, y Laravel 12 recibe correcciones de seguridad hasta el 24/02/2027. Laravel 13, con soporte de seguridad hasta 2028, exige PHP 8.3 como mínimo. Por eso se recomienda **pedir al proveedor que habilite PHP 8.3** en EasyApache 4 y desarrollar sobre Laravel 13. Si no fuera posible, el plan funciona con Laravel 12 y PHP 8.2, con una migración de versión prevista durante 2027.

---

## 5. Base de datos

### 5.1 Diagrama entidad-relación

```mermaid
erDiagram
    empresas ||--o{ areas : "tiene"
    empresas ||--o{ empleados : "emplea"
    empresas ||--o{ equipos : "es dueña de"
    empresas |o--o{ ubicaciones : "usa"
    empresas ||--o{ movimientos : "realiza"
    empresas ||--o{ secuencias_codigo : "numera"
    areas ||--o{ empleados : "pertenece"
    areas ||--o{ equipos : "corresponde"
    ubicaciones ||--o{ equipos : "se ubica en"
    empleados ||--o{ equipos : "responsable actual"
    tipos_equipo ||--o{ equipos : "clasifica"
    tipos_equipo ||--o{ reglas_mantenimiento : "propone"
    tipos_equipo ||--o{ secuencias_codigo : "numera"
    equipos ||--o{ equipos : "periférico de"
    equipos ||--o{ equipo_codigos : "códigos usados"

    equipos ||--o{ asignaciones : "tiene"
    empleados ||--o{ asignaciones : "recibe"
    movimientos ||--o{ movimiento_detalle : "incluye"
    equipos ||--o{ movimiento_detalle : "participa"
    movimientos ||--o{ asignaciones : "abre o cierra"

    equipos ||--o{ mantenimientos_programados : "agenda"
    equipos ||--o{ mantenimientos : "historial"
    mantenimientos_programados |o--o| mantenimientos : "se cumple con"
    mantenimientos ||--o{ mantenimiento_tareas : "detalla"
    tareas_catalogo ||--o{ mantenimiento_tareas : "origina"
    mantenimientos_programados ||--o{ recordatorios : "genera"

    equipos ||--o{ cambios_pieza : "equipo que recibe"
    equipos ||--o{ cambios_pieza : "pieza retirada"
    equipos ||--o{ cambios_pieza : "pieza instalada"
    equipos ||--o{ tickets_impresos : "etiquetado"
    equipos ||--o{ historial_equipo : "hoja de vida"
```

### 5.2 Definición de tablas

**Convenciones:** InnoDB, `utf8mb4_unicode_ci`, clave primaria `id` (BIGINT autoincremental), `created_at` y `updated_at` en todas las tablas. No se guarda "usuario que hizo la acción" porque hay un único usuario.

#### Acceso y catálogos

**`users`**: `id`, `nombre`, `email` (UNIQUE), `password` (hash), `ultimo_acceso`. Una sola fila: el administrador general.

**`empresas`**

| Columna | Tipo | Notas |
|---|---|---|
| id | BIGINT PK | |
| nombre | VARCHAR(120) UNIQUE | ISOS GROUP, ALLINQODE, ISOS INGENIERIA |
| siglas | VARCHAR(4) UNIQUE | Abreviatura de 2 a 4 letras (IS, AL, IN), escrita al registrar la empresa. Forma parte del código |
| razon_social / ruc | VARCHAR NULL | Para el encabezado de las actas |
| logo_path | VARCHAR(255) NULL | PNG con fondo transparente |
| activo | TINYINT(1) | |

**`areas`**: `id`, `empresa_id` FK, `nombre`, `activo`. UNIQUE (`empresa_id`, `nombre`).

**`ubicaciones`**

| Columna | Tipo | Notas |
|---|---|---|
| id | BIGINT PK | |
| empresa_id | FK → empresas NULL | NULL = compartida (por ejemplo, Almacén TI) |
| nombre | VARCHAR(120) | Ej.: Oficina 2 piso 3, Almacén TI |
| tipo | ENUM('oficina','almacen','remoto','datacenter','otro') | |
| direccion | VARCHAR(200) NULL | |
| activo | TINYINT(1) | |

**`empleados`** (personas que reciben equipos; no son usuarios del sistema)

| Columna | Tipo | Notas |
|---|---|---|
| id | BIGINT PK | |
| empresa_id | FK → empresas | |
| area_id | FK → areas | |
| nombres | VARCHAR(120) | |
| documento | VARCHAR(20) NULL | |
| email / telefono | VARCHAR NULL | |
| domicilio | VARCHAR(200) NULL | Domicilio fijo si trabaja de forma remota |
| activo | TINYINT(1) | |

**`tipos_equipo`**

| Columna | Tipo | Notas |
|---|---|---|
| id | BIGINT PK | |
| prefijo | VARCHAR(3) UNIQUE | PC, LAP, MOU… |
| nombre | VARCHAR(60) | |
| categoria | ENUM('computo','periferico','energia','red','otro') | |
| es_periferico | TINYINT(1) | Debe vincularse a una PC o laptop cuando está asignado |
| formato_ticket | ENUM('pequeno','grande') | Formato por defecto |
| lleva_mantenimiento | TINYINT(1) | Valor propuesto al registrar un equipo |

**`secuencias_codigo`**: `empresa_id`, `tipo_id`, `ultimo_numero`. Clave primaria (`empresa_id`, `tipo_id`). Se actualiza dentro de una transacción para generar `IS-LAP-0007` sin duplicados.

**`reglas_mantenimiento`**: `tipo_id`, `modalidad` ENUM('oficina','remoto','almacen'), `frecuencia_meses`. UNIQUE (`tipo_id`, `modalidad`). Son los **valores propuestos**; cada equipo guarda su propia frecuencia.

**`tareas_catalogo`**: `id`, `nombre` (limpieza interna, cambio de pasta térmica, actualización de sistema…), `activo`.

**`configuracion`**: `clave`, `valor`. Por ejemplo: días de aviso (15), máximo de mantenimientos por día (2), medidas de etiquetas y márgenes de la hoja A4.

#### Equipos

**`equipos`**

| Columna | Tipo | Notas |
|---|---|---|
| id | BIGINT PK | |
| codigo | VARCHAR(16) UNIQUE | Ej.: IS-LAP-0007 |
| empresa_id | FK → empresas | |
| tipo_id | FK → tipos_equipo | |
| marca / modelo | VARCHAR | |
| caracteristicas | TEXT NULL | RAM, disco, pulgadas… |
| serie | VARCHAR(80) NULL | Índice (no único) |
| modalidad | ENUM('oficina','remoto','almacen') | |
| estado | ENUM('asignado','en_almacen','en_mantenimiento','descartado') | |
| condicion | ENUM('bueno','con_defecto','inservible') | |
| descripcion_defecto | VARCHAR(255) NULL | |
| area_id | FK → areas NULL | |
| ubicacion_id | FK → ubicaciones NULL | |
| responsable_id | FK → empleados NULL | Responsable actual |
| equipo_padre_id | FK → equipos NULL | PC o laptop a la que está vinculado un periférico |
| lleva_mantenimiento | TINYINT(1) | |
| frecuencia_meses | TINYINT NULL | Obligatoria si lleva mantenimiento; la indica el administrador |
| fecha_alta | DATE | Fecha de registro en el inventario (editable). Base del primer mantenimiento |
| fecha_baja / motivo_baja | DATE / VARCHAR NULL | |
| notas | TEXT NULL | |

Índices: `codigo`, `serie`, (`estado`, `tipo_id`), `empresa_id`, `responsable_id`, `equipo_padre_id`.

**`equipo_codigos`**: `id`, `equipo_id` FK, `codigo`, `vigente_desde`, `vigente_hasta` NULL, `motivo` ENUM('alta','transferencia'). Guarda los códigos anteriores cuando un equipo cambia de empresa.

#### Entregas, devoluciones y transferencias

**`movimientos`**

| Columna | Tipo | Notas |
|---|---|---|
| id | BIGINT PK | |
| folio | VARCHAR(20) UNIQUE | Ej.: ENT-IS-2027-0001 |
| tipo | ENUM('entrega','devolucion','traslado','transferencia') | `transferencia` = cambio de empresa |
| fecha | DATE | |
| empresa_id | FK → empresas | |
| empresa_destino_id | FK → empresas NULL | Solo en transferencias |
| empleado_id | FK → empleados NULL | Quien recibe o devuelve |
| area_id / ubicacion_id | FK NULL | Destino |
| observaciones | TEXT NULL | |
| acta_firmada | TINYINT(1) | |
| fecha_firma | DATE NULL | |
| archivo_fisico | VARCHAR(150) NULL | Dónde está guardada el acta firmada |

**`movimiento_detalle`**: `id`, `movimiento_id` FK, `equipo_id` FK, `condicion`, `observacion`, `codigo_anterior` NULL, `codigo_nuevo` NULL (solo en transferencias).

**`asignaciones`**: `id`, `equipo_id` FK, `empleado_id` FK, `movimiento_entrega_id` FK, `movimiento_devolucion_id` FK NULL (NULL = abierta), `fecha_entrega`, `fecha_devolucion` NULL, `acepta_defecto` TINYINT, `nota_condicion` NULL. Un equipo solo puede tener **una asignación abierta**.

#### Mantenimiento

**`mantenimientos_programados`**: el calendario.

| Columna | Tipo | Notas |
|---|---|---|
| id | BIGINT PK | |
| equipo_id | FK → equipos | |
| fecha_sugerida | DATE | La calcula el sistema |
| fecha_programada | DATE | La que el administrador deja en el calendario |
| fecha_proxima | DATE | fecha_programada + frecuencia (la que sale en la etiqueta) |
| frecuencia_meses | TINYINT | |
| ajustada_manual | TINYINT(1) | Se movió respecto a la sugerida |
| estado | ENUM('pendiente','realizado','omitido') | |
| mantenimiento_id | FK NULL | Cuando se cumple |
| motivo_cambio | VARCHAR(255) NULL | |

**`mantenimientos`**: historia real del equipo.

| Columna | Tipo | Notas |
|---|---|---|
| id | BIGINT PK | |
| equipo_id | FK → equipos | |
| programado_id | FK NULL | Los correctivos pueden no tenerlo |
| tipo | ENUM('preventivo','correctivo') | Ambos reinician el ciclo |
| fecha_realizacion | DATE | |
| problema_reportado | TEXT NULL | |
| trabajo_realizado | TEXT | **Qué se le hizo al equipo** |
| resultado | ENUM('operativo','pendiente','sin_reparacion') | |

**`mantenimiento_tareas`**: `id`, `mantenimiento_id` FK, `tarea_id` FK NULL, `descripcion`, `realizada`. Checklist opcional.

**`recordatorios`**: `id`, `programado_id` FK, `tipo` ENUM('proximo','vencido'), `mensaje`, `fecha_aviso`, `leido`, `leido_at`. Alimenta la campana.

#### Piezas y trazabilidad

**`cambios_pieza`**: `id`, `folio`, `fecha`, `equipo_destino_id` FK (PC o laptop), `pieza_retirada_id` FK, `pieza_instalada_id` FK, `motivo`, `destino_retirada` ENUM('almacen','descarte'), `condicion_retirada` ENUM('con_defecto','inservible'), `observaciones`.

**`tickets_impresos`**: `id`, `equipo_id` FK, `formato` ENUM('pequeno','grande'), `codigo_impreso`, `fecha_ticket`, `fecha_mant_programado` NULL, `fecha_mant_proximo` NULL, `motivo_reimpresion` NULL.

**`historial_equipo`**: `id`, `equipo_id` FK, `evento` ENUM('alta','edicion','entrega','devolucion','mantenimiento','cambio_pieza','pieza_instalada','pieza_retirada','cambio_estado','transferencia','cambio_codigo','ticket','baja'), `detalle`, `referencia_tipo` NULL, `referencia_id` NULL, `fecha_evento`.

### 5.3 Reglas de integridad
- El código se genera solo desde `secuencias_codigo`, dentro de una transacción, y es único.
- No se borran equipos, empleados ni ubicaciones con historial: se desactivan o se descartan.
- Un equipo `descartado` no puede asignarse, mantenerse ni instalarse como pieza.
- Un equipo solo tiene una asignación abierta y un único mantenimiento programado en estado `pendiente`.
- Un periférico asignado a una persona debe tener `equipo_padre_id` (una PC o laptop).
- Una entrega solo se hace a un empleado de la misma empresa del equipo; un cambio de pieza solo combina equipos de la misma empresa.
- Al transferir una PC con sus periféricos, todos cambian de empresa y reciben código nuevo en una sola transacción.
- Cualquier mantenimiento registrado cierra el pendiente y genera el siguiente.
- Las operaciones compuestas (cambio de pieza, entrega de varios equipos, transferencia) se ejecutan en **una sola transacción**.

---

## 6. Historias de usuario

**Actor:** el *administrador general de TI*. **Prioridad (MoSCoW):** M = imprescindible, S = importante, C = deseable.

### Épica A: Acceso

| ID | Historia | Criterios de aceptación clave | Prior. |
|---|---|---|:---:|
| A1 | Quiero **iniciar sesión** con correo y contraseña. | Sin sesión no se accede a ninguna pantalla; bloqueo temporal tras intentos fallidos | M |
| A2 | Quiero **cerrar sesión**, y que se cierre sola por inactividad. | Tiempo configurable | M |
| A3 | Quiero **cambiar mi contraseña**. | Pide la contraseña actual. La recuperación de emergencia se documenta en el manual | S |

### Épica B: Empresas y catálogos

| ID | Historia | Criterios de aceptación clave | Prior. |
|---|---|---|:---:|
| B1 | Quiero gestionar **empresas** con nombre, **abreviatura para los códigos** y logo PNG. | Abreviatura única (2 a 4 letras); se pueden agregar empresas nuevas sin tocar el código | M |
| B2 | Quiero gestionar **áreas** de cada empresa. | Crear, editar, desactivar | M |
| B3 | Quiero gestionar **ubicaciones**, incluido el almacén compartido. | Tipo de ubicación; una ubicación sin empresa es compartida | M |
| B4 | Quiero gestionar **empleados**, con su domicilio si trabajan en remoto. | Desactivar sin perder historial | M |
| B5 | Quiero gestionar **tipos de equipo** (prefijo, formato de etiqueta, si lleva mantenimiento) y las **frecuencias propuestas**. | PC y laptop de oficina 3 meses, remotas 4 | M |

### Épica C: Inventario de equipos

| ID | Historia | Criterios de aceptación clave | Prior. |
|---|---|---|:---:|
| C1 | Quiero **registrar un equipo** y que el sistema genere su código `EMPRESA-TIPO-NNNN`. | Correlativo por empresa y tipo, sin repetirse | M |
| C2 | Quiero indicar, al registrar el equipo, si **lleva mantenimiento y cada cuántos meses**. | El sistema propone un valor según tipo y modalidad, pero la frecuencia la escribo yo; la primera fecha se calcula desde la fecha de registro | M |
| C3 | Quiero **vincular los periféricos a una PC o laptop**. | Monitores, teclado, mouse y auriculares asignados no pueden quedar sueltos | M |
| C4 | Quiero **editar** un equipo. | Cada cambio queda en el historial | M |
| C5 | Quiero **buscar y filtrar** por código, serie, empresa, tipo, área, responsable, ubicación, estado y condición. | Filtros combinables | M |
| C6 | Quiero ver la **ficha del equipo** con piezas instaladas, etiquetas y calendario. | Acceso a su hoja de vida | M |
| C7 | Quiero ver la **hoja de vida** (línea de tiempo) de cada equipo. | Altas, entregas, devoluciones, mantenimientos, cambios de piezas, transferencias y baja | M |
| C8 | Quiero **importar los equipos actuales desde Excel** (unos 30) o cargarlos de a poco. | Vista previa con errores por fila; no duplica series | S |
| C9 | Quiero distinguir equipos **de oficina y remotos**. | La modalidad define la frecuencia propuesta y el domicilio | M |
| C10 | Quiero **exportar** el listado filtrado a Excel. | Respeta los filtros | S |

### Épica D: Etiquetas

| ID | Historia | Criterios de aceptación clave | Prior. |
|---|---|---|:---:|
| D1 | Quiero generar la **etiqueta pequeña (3 × 1 cm)**. | Solo código y fecha de generación; sin QR | M |
| D2 | Quiero generar la **etiqueta grande (5 × 3 cm)**. | Logo de la empresa, código, fecha de generación, fecha de mantenimiento agendado y fecha próxima; sin QR | M |
| D3 | Quiero **descargar varias etiquetas en una hoja A4**. | Selección múltiple; cuadrícula en tamaño exacto con guías de corte; posición de inicio para reutilizar hojas | M |
| D4 | Quiero **reimprimir** cuando cambian las fechas o el código. | Se registra cada impresión | S |
| D5 | Quiero ver los equipos con **etiqueta desactualizada o sin etiquetar**. | Compara lo impreso con lo agendado | C |

### Épica E: Entregas, devoluciones y actas

| ID | Historia | Criterios de aceptación clave | Prior. |
|---|---|---|:---:|
| E1 | Quiero registrar una **entrega** de uno o varios equipos a una persona. | Folio único; el equipo pasa a asignado | M |
| E2 | Quiero **descargar el acta en Excel**, lista para imprimir y firmar. | Logo y nombre de la empresa; lista de equipos con código, marca, modelo y serie; configurada para una hoja A4 | M |
| E3 | Quiero **registrar que el acta fue firmada** y dónde está guardada físicamente. | Fecha de firma y ubicación del archivo físico; filtro de actas sin firmar | M |
| E4 | Quiero registrar una **devolución** y su condición. | Se cierra la asignación | M |
| E5 | Quiero ver **qué tiene cada persona** y qué está pendiente de devolver. | Lista por empleado con fechas | M |
| E6 | Quiero ver el **historial de responsables** de un equipo. | Entregas y devoluciones en orden | M |
| E7 | Quiero que el sistema **impida entregar** un equipo ya asignado o descartado. | Indica quién lo tiene | M |
| E8 | Quiero **transferir** un equipo suelto o una **computadora completa con sus periféricos** a otra empresa. | Código nuevo de la empresa destino, código anterior en el historial, acta, aviso de reimprimir etiquetas | M |

### Épica F: Mantenimiento

| ID | Historia | Criterios de aceptación clave | Prior. |
|---|---|---|:---:|
| F1 | Quiero que el sistema **sugiera una fecha exacta** de mantenimiento según la frecuencia. | Desde la fecha de registro del equipo más su frecuencia | M |
| F2 | Quiero ver los mantenimientos en un **calendario** y **moverlos arrastrando** para repartirlos. | Se guarda la fecha agendada y se conserva la sugerida; se ve cuántos hay por día y se avisa si un día pasa de 2 | M |
| F3 | Quiero **registrar un mantenimiento preventivo** con lo que se hizo. | Fecha, trabajo realizado y resultado; cierra el pendiente | M |
| F4 | Quiero **registrar un mantenimiento correctivo**. | Problema, solución y resultado; **también reinicia el ciclo** | M |
| F5 | Quiero que, tras cualquier mantenimiento, se **agende el siguiente** (fecha realizada + frecuencia). | Aparece en el calendario como sugerida | M |
| F6 | Quiero marcar un **checklist** de tareas. | Tareas del catálogo y texto libre | S |
| F7 | Quiero ver el **historial de mantenimientos** de cada equipo. | Preventivos y correctivos diferenciados | M |
| F8 | Quiero **omitir** una fecha con motivo. | Queda registrado | S |
| F9 | Quiero ver una **campana** arriba con avisos de mantenimientos próximos y vencidos, y una vista para revisarlos. | Marcar como leído; días de aviso configurables | M |
| F10 | Quiero que se **recalcule** el mantenimiento al cambiar un equipo de oficina a remoto. | Se calcula desde el último mantenimiento | S |
| F11 | Quiero una ayuda que **reparta las fechas** para no concentrar muchos mantenimientos en un día. | Límite de 2 por día (configurable); sugiere, no impone | C |

### Épica G: Cambio de piezas, almacén y descarte

| ID | Historia | Criterios de aceptación clave | Prior. |
|---|---|---|:---:|
| G1 | Quiero registrar un **cambio de pieza** (retirar una y poner otra) en una PC. | Pieza retirada, pieza instalada y motivo; operación atómica | M |
| G2 | Quiero que la pieza instalada **herede el responsable y la ubicación** de la PC. | Se actualiza en ambos lados | M |
| G3 | Quiero marcar la pieza retirada **con defecto** y describirlo. | Ej.: "los números del teclado no se ven" | M |
| G4 | Quiero **enviar la pieza al almacén** para reutilizarla. | Queda con su condición | M |
| G5 | Quiero **entregar una pieza con defecto** a otra persona que lo acepta. | Se anota la aceptación y el defecto | M |
| G6 | Quiero **descartar** un periférico que ya no sirve. | Motivo y fecha; estado final | M |
| G7 | Quiero ver el **historial de cambios** de una PC y el recorrido de una pieza. | Línea de tiempo | M |
| G8 | Quiero consultar el **stock del almacén** por tipo y condición. | Buenas y con defecto | M |
| G9 | Quiero ver la lista de **equipos descartados**. | Con fecha y motivo | S |

### Épica H: Panel y reportes

| ID | Historia | Criterios de aceptación clave | Prior. |
|---|---|---|:---:|
| H1 | Quiero un **panel (dashboard)** con alertas, estado del inventario y acciones rápidas. | Detalle en J1 a J4 | M |
| H2 | Quiero un reporte de **inventario por empresa, área o responsable**. | Exportable a Excel | S |
| H3 | Quiero un reporte de **mantenimientos** por periodo. | Preventivos vs. correctivos | S |
| H4 | Quiero un reporte de **equipos con defecto y descartados**. | Por tipo y periodo | C |

### Épica I: Multiempresa

| ID | Historia | Criterios de aceptación clave | Prior. |
|---|---|---|:---:|
| I1 | Quiero elegir la **empresa activa** o ver **todas**. | El selector con logo filtra todas las pantallas | M |
| I2 | Quiero que cada equipo, empleado y área pertenezca a una empresa. | No se entrega un equipo a un empleado de otra empresa | M |
| I3 | Quiero un **almacén compartido**. | Cada pieza conserva su empresa hasta transferirse | M |
| I4 | Quiero **reportes consolidados y por empresa**. | Mismo reporte con filtro de empresa | S |

### Épica J: Panel y experiencia de uso (UX/UI)

| ID | Historia | Criterios de aceptación clave | Prior. |
|---|---|---|:---:|
| J1 | Quiero **avisos accionables** en el panel: vencidos, por vencer, piezas con defecto en uso, entregas sin devolver y actas sin firmar. | Cada aviso lleva al listado filtrado | M |
| J2 | Quiero ver el **estado del inventario** y su distribución por empresa. | Respeta la empresa activa | M |
| J3 | Quiero una **agenda de mantenimientos** por día en el panel. | Vencidos destacados | M |
| J4 | Quiero **acciones rápidas** (entregar, mantenimiento, cambiar pieza, imprimir) y el stock reutilizable. | Máximo dos clics | S |
| J5 | Quiero ver los equipos **por puesto de trabajo** (tarjeta por persona o lugar con todo su equipamiento). | Opción de ver como lista | M |
| J6 | Quiero una **ficha del equipo** con piezas, etiquetas y línea de tiempo. | Botones de acción rápida | M |
| J7 | Quiero **asistentes paso a paso** para entregas y cambio de piezas. | Entrega: persona, equipos, condición, acta | S |
| J8 | Quiero **iconos junto al texto** y colores de estado siempre con etiqueta. | Nunca un estado solo con color | M |
| J9 | Quiero usar el sistema desde el **móvil o la tablet**. | Menú y tarjetas adaptables | S |
| J10 | Quiero una **búsqueda global** por código, serie o persona. | Visible en todas las pantallas | M |

### Requisitos no funcionales

| ID | Requisito |
|---|---|
| NF1 | Interfaz en español, usable en computadora y móvil |
| NF2 | Búsquedas en menos de 2 segundos |
| NF3 | Respaldo periódico de la base de datos con restauración probada |
| NF4 | Fechas en formato dd/mm/aaaa y zona horaria de Perú (America/Lima) |
| NF5 | Funciona en el hosting con cPanel (`inventario.isosgroupsac.com`), en PHP 8.2 como mínimo y preferentemente 8.3 |
| NF6 | Acceso por HTTPS y contraseña protegida |
| NF7 | Contraste legible (nivel AA) y uso con teclado |

---

## 7. Diseño de la interfaz (UX/UI)

**Prototipo visual:** https://claude.ai/artifact/41a3mcZU6ZT6Qb2ui1KW35 (panel, equipos por puesto de trabajo y ficha del equipo). *Está por actualizar con los códigos nuevos, la campana y el calendario.*

### 7.1 Principios
1. **No todo es una tabla.** Tablas solo para reportes y listados largos; el resto con tarjetas, calendario y líneas de tiempo.
2. **Primero lo que hay que atender.** El panel empieza por vencidos, por vencer, piezas con defecto, entregas sin devolver y actas sin firmar.
3. **Acciones a un clic** desde cada equipo.
4. **La empresa siempre visible,** con logo y selector.
5. **Iconos con texto, y color con texto.**

### 7.2 Navegación
- **Menú lateral:** logo y selector de empresa; Panel, Equipos, Entregas, Mantenimiento (calendario), Piezas y almacén, Etiquetas, Reportes.
- **Barra superior:** búsqueda global, **campana de recordatorios** y botón principal (Nuevo equipo).

### 7.3 Pantallas clave

| Pantalla | Patrón | En lugar de |
|---|---|---|
| Panel | Avisos, estado del inventario, distribución por empresa, agenda, acciones rápidas | Cuadro de totales |
| Equipos | Tarjetas por **puesto de trabajo**; lista opcional | Tabla larga |
| Ficha del equipo | Datos, periféricos vinculados, vista previa de etiquetas, línea de tiempo | Formulario largo |
| Mantenimiento | **Calendario** con arrastrar y soltar; fecha sugerida frente a fecha agendada; carga por día | Lista de fechas |
| Entregas | Asistente: persona, equipos, condición, acta en Excel, firma | Formulario único |
| Piezas y almacén | Asistente de tres preguntas; tarjetas por tipo con contador de buenas y con defecto | Listado plano |
| Etiquetas | Vista previa de la hoja A4 con etiquetas de 3 × 1 cm y 5 × 3 cm antes de descargar | Descarga directa |
| Recordatorios | Lista de avisos desde la campana, con marcar como leído | Correos |
| Reportes | Tablas con filtros y exportación a Excel | |

### 7.4 Iconografía y estilo
- **Iconos de línea** (tipo Lucide) del mismo grosor, siempre con texto.
- **Paleta:** azul marino y verde azulado; rojo, ámbar y verde para estados, con etiqueta de texto.
- **Tipografía:** Figtree.
- **Logos:** PNG con fondo transparente. Un único formato visual para las tres empresas: solo cambia el logo (menú, etiqueta grande y encabezado del acta).

---

## 8. Plan de desarrollo por fases

> Las duraciones asumen **un desarrollador con dedicación completa**. Cada fase termina con algo que ya se puede usar.

```mermaid
gantt
    title Cronograma estimado (semanas)
    dateFormat  YYYY-MM-DD
    axisFormat  Sem %W
    section Base
    Fase 0 Preparación                :f0, 2027-01-04, 1w
    Fase 1 Base, login y empresas     :f1, after f0, 2w
    section Inventario
    Fase 2 Equipos y códigos          :f2, after f1, 3w
    Fase 3 Etiquetas                  :f3, after f2, 1w
    Fase 4 Entregas y actas           :f4, after f3, 2w
    section Operación
    Fase 5 Mantenimiento y calendario :f5, after f4, 3w
    Fase 6 Piezas y descarte          :f6, after f5, 2w
    Fase 7 Panel y reportes           :f7, after f6, 2w
    section Cierre
    Fase 8 Pruebas y despliegue       :f8, after f7, 2w
```

### Fase 0: Preparación (1 semana)
- Validar este plan y las preguntas pendientes (sección 10).
- Verificar el hosting `inventario.isosgroupsac.com`: pedir que habiliten **PHP 8.3** (hoy tiene 8.2) y comprobar extensiones, límite de memoria y si hay acceso a Composer o SSH.
- Reunir los logos PNG de las tres empresas.
- Probar la **impresión real** en hoja A4 (papel adhesivo o común) de etiquetas de 3 × 1 cm y 5 × 3 cm, al 100 % de escala.
- **Puente para empezar 2027 ordenados:** preparar una plantilla Excel con los **códigos definitivos** (`IS-LAP-0001`…) para los ~30 equipos. Así, la importación posterior es directa.

### Fase 1: Base, login y empresas (2 semanas)
**Historias:** A1–A3, B1–B5, I1
- Proyecto Laravel, migraciones y datos iniciales (administrador, tipos de equipo, frecuencias propuestas, las 3 empresas).
- Login y cambio de contraseña.
- Menú lateral con logo y selector de empresa, iconos y componentes base.
- Catálogos: empresas, áreas, ubicaciones, empleados, tipos.

**Criterio de salida:** el administrador entra, cambia de empresa y gestiona los catálogos.

### Fase 2: Equipos y códigos (3 semanas)
**Historias:** C1–C10, I2, I3, J5, J6, J10
- Alta de equipos con código por empresa y tipo.
- Mantenimiento por equipo (lleva o no, frecuencia) y primera fecha.
- Periféricos vinculados a una PC; vista por puesto de trabajo, ficha y hoja de vida.
- Importación de los equipos actuales desde Excel.

**Criterio de salida:** los equipos existentes están cargados y se pueden consultar por empresa, persona y ubicación.

### Fase 3: Etiquetas (1 semana)
**Historias:** D1–D5
- PDF en hoja A4 con cuadrícula de etiquetas de 3 × 1 cm (código y fecha) y 5 × 3 cm (logo, código, fecha, mantenimiento agendado y próximo), con guías de corte.
- Descarga individual y en lote, con posición de inicio y registro de impresiones.

**Criterio de salida:** se imprimen y pegan etiquetas legibles en equipos reales.

> **Punto de uso anticipado (≈ 7 semanas):** ya se puede inventariar y etiquetar.

### Fase 4: Entregas y actas (2 semanas)
**Historias:** E1–E8, J7
- Entregas, devoluciones y asignaciones.
- Acta en Excel con logo y registro de firma y archivo físico.
- Transferencias entre empresas (equipo suelto o computadora completa), con cambio de código.

**Criterio de salida:** se entrega un equipo, se descarga el acta, se marca como firmada y se consulta quién lo tuvo.

### Fase 5: Mantenimiento y calendario (3 semanas)
**Historias:** F1–F11, J3
- Calendario con arrastrar y soltar, fecha sugerida y fecha agendada, con aviso si un día pasa de 2 mantenimientos.
- Registro preventivo y correctivo (ambos reinician el ciclo) con historial.
- Campana y vista de recordatorios, con cron diario en cPanel.

**Criterio de salida:** al registrar un mantenimiento se agenda el siguiente y se avisa en la campana lo próximo y lo vencido.

### Fase 6: Piezas y descarte (2 semanas)
**Historias:** G1–G9
- Cambio de pieza atómico, defectos, almacén, reutilización con aceptación del defecto y descarte.

**Criterio de salida:** el caso "teclado con números borrados → almacén → otro compañero" o "descarte" queda completo.

### Fase 7: Panel y reportes (2 semanas)
**Historias:** H1–H4, I4, J1, J2, J4, J8, J9
- Dashboard con avisos, estado del inventario, distribución por empresa y acciones rápidas.
- Reportes con exportación a Excel y ajustes para móvil.

### Fase 8: Pruebas y despliegue (2 semanas)
- Pruebas de reglas críticas: códigos, fechas de mantenimiento, asignaciones, transferencias y cambio de piezas.
- Despliegue en cPanel (sección 3.6), HTTPS, cron y respaldo.
- Manual breve para el administrador.

### Resumen

| Fase | Duración | Resultado |
|---|:---:|---|
| 0 Preparación | 1 sem | Hosting verificado, logos y plantilla con códigos |
| 1 Base y empresas | 2 sem | Login y catálogos |
| 2 Equipos | 3 sem | Inventario cargado |
| 3 Etiquetas | 1 sem | Hoja A4 con etiquetas 3 × 1 y 5 × 3 cm |
| 4 Entregas | 2 sem | Actas y transferencias |
| 5 Mantenimiento | 3 sem | Calendario y campana |
| 6 Piezas | 2 sem | Flujo de piezas y descarte |
| 7 Panel | 2 sem | Dashboard y reportes |
| 8 Despliegue | 2 sem | En producción |
| **Total** | **≈ 18 semanas** | |

---

## 9. Riesgos y cómo mitigarlos

| Riesgo | Impacto | Mitigación |
|---|---|---|
| Hosting con PHP 8.2, que deja de recibir parches de seguridad a fin de 2026 | Riesgo de seguridad y migración forzada | Pedir PHP 8.3 y usar Laravel 13; si no, Laravel 12 y planificar la migración en 2027 |
| Limitaciones del hosting (extensiones, memoria, sin Composer) | No se puede instalar o falla el PDF | Verificarlo en la Fase 0 y subir dependencias ya instaladas |
| Etiqueta de 3 × 1 cm muy pequeña, y recorte manual desde la hoja A4 | Texto ilegible o etiquetas torcidas | Guías de corte, prueba de impresión real en la Fase 0 y ajuste de tipografía |
| Un solo administrador | Si pierde el acceso, no hay quien lo recupere | Procedimiento de emergencia documentado y respaldo de la base |
| Cambio de código al transferir un equipo | Etiquetas viejas en equipos | Aviso de reimprimir y código anterior guardado en el historial |
| Muchos mantenimientos el mismo día | Sobrecarga | Calendario con conteo por día y ayuda de reparto |
| Datos actuales incompletos en Excel | Retrasa la carga | Plantilla con los códigos definitivos desde ahora |
| Pérdida de datos | Pérdida del inventario | Respaldos periódicos y restauración probada |

---

## 10. Decisiones confirmadas y verificaciones

### 10.1 Confirmadas
1. Los **periféricos van relacionados a una PC o laptop**.
2. Etiquetas pequeña y grande como en los mockups.
3. **Un solo usuario** (administrador general de TI), sin roles ni permisos por módulo. La empresa es una forma de organizar los equipos.
4. El **almacén es un lugar físico compartido**.
5. El **código lleva la empresa**: IS (ISOS GROUP), AL (ALLINQODE), IN (ISOS INGENIERIA).
6. Las reglas de mantenimiento son las **mismas para las tres empresas**.
7. Servidor, UPS, switch y access point **sí llevan mantenimiento**; cada equipo define si lo lleva y su frecuencia, y la fecha se calcula desde el registro.
8. El sistema **sugiere una fecha exacta** y el administrador la acomoda en un **calendario**.
9. **Preventivo y correctivo reinician el ciclo.**
10. Etiqueta pequeña **3 × 1 cm**; grande **5 × 3 cm**. Mismo formato para todas las empresas, solo cambia el logo (PNG).
11. Equipos remotos con **domicilio fijo**, bajo responsabilidad de la persona.
12. **Recordatorios con campana** en el sistema; sin correo, WhatsApp ni Telegram.
13. Se aloja en el **hosting de la empresa** (cPanel y phpMyAdmin).
14. Unos **30 equipos** en Excel, que se migran poco a poco.
15. **Acta en Excel**, sin envío por correo; el sistema registra que está firmada y dónde se guarda físicamente.
16. Se puede **transferir un equipo o una computadora completa** entre empresas.
17. Pueden **sumarse más empresas**.
18. **ISOS INGENIERIA usa el mismo formato con tipo** (`IN-LAP-0002`). La abreviatura de cada empresa se escribe en el módulo de empresas.
19. Al transferir un equipo a otra empresa recibe un **código nuevo**; el anterior queda en su historial.
20. Como no se conoce el último mantenimiento, el calendario parte de la **fecha de registro del equipo**.
21. La frecuencia de mantenimiento se **indica al registrar cada equipo**; los valores 3, 6, 6 y 6 meses son solo sugerencias.
22. Las etiquetas se descargan en una **hoja A4**, sin depender de una impresora de etiquetas.
23. Subdominio **`inventario.isosgroupsac.com`**, con el paquete PHP 8.2 de EasyApache 4.
24. Máximo de **2 mantenimientos por día** en el calendario (configurable).

### 10.2 Verificaciones técnicas (Fase 0)
No quedan decisiones de negocio pendientes. Antes de programar se comprueba lo siguiente:
1. Que el proveedor del hosting pueda **habilitar PHP 8.3** en EasyApache 4 (hoy tiene PHP 8.2).
2. Que estén activas las extensiones necesarias y que el límite de memoria alcance para generar PDF y Excel.
3. Si hay acceso por SSH o Composer; si no, las dependencias se suben ya instaladas.
4. La interpretación del límite de mantenimientos por día ("2 por día"). Es configurable.

---

## 11. Próximos pasos
1. Aprobar este plan.
2. Pedir al proveedor del hosting que habilite PHP 8.3 y verificar las extensiones (Fase 0).
3. Reunir los logos PNG y las abreviaturas de las empresas.
4. Preparar la plantilla Excel con los códigos definitivos de los ~30 equipos.
5. Actualizar el prototipo visual con los códigos nuevos, la campana y el calendario de mantenimiento.
6. Generar el **script SQL** del esquema para importarlo en phpMyAdmin.
7. Iniciar la Fase 1 (propuesta: lunes 04/01/2027).
