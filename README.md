# Granja Porcina

Aplicación de administración para una pequeña explotación porcina. Cubre el ciclo
productivo completo —reproducción, crianza, comercialización y control económico—
con una interfaz en español y moneda principal **CUP** (peso cubano).

## Tecnologías

| Capa | Tecnología |
| --- | --- |
| Backend | Laravel 12 (API REST) |
| Frontend | Vue 3 + Vite + Vue Router + Pinia |
| Interfaz | Element Plus (locale `es`) |
| Base de datos | SQLite |
| Autenticación | Laravel Sanctum (tokens) |

## Módulos

- **Animales**: inventario, identificación, raza, sexo, categoría, corral, origen, estado y parentesco.
- **Reproducción**: celos, servicios/montas, gestaciones (con parto estimado automático), partos y camadas.
- **Crianza**: alimentación, tratamientos sanitarios y control de peso (pesajes).
- **Comercialización**: clientes y ventas con múltiples líneas de detalle.
- **Economía**: categorías de gasto, gastos, otros ingresos, compras de alimentos, castraciones y pagos de verraco.
- **Costos y rentabilidad**: costeo por reproductora, camada, animal y período; flujo de caja, costos incurridos, inventario valorado, valor contable de reproductoras, beneficio bruto/neto y recuperación de la inversión.
- **Reportes**: resumen económico por período (ventas, ingresos, gastos y utilidad).
- **Catálogos**: razas y corrales.
- **Panel**: indicadores productivos y económicos del mes.

## Arquitectura

El backend es **modular**. Cada módulo agrupa sus modelos, controladores y lógica:

```
app/
├── Models/User.php
└── Modules/
    ├── Animales/          (Animal, Pesaje)
    ├── Auth/              (login, logout, me)
    ├── Catalogos/         (Raza, Corral)
    ├── Comercializacion/  (Cliente, Venta, VentaDetalle)
    ├── Crianza/           (Alimentacion, Tratamiento)
    ├── Dashboard/         (panel y reportes)
    ├── Economia/          (CategoriaGasto, Gasto, Ingreso, MovimientoFinanciero, CosteoService)
    ├── Reproduccion/      (Celo, Servicio, Gestacion, Parto, Camada)
    └── Shared/            (ApiResourceController base)
```

Los controladores REST heredan de `ApiResourceController`, que concentra listado,
búsqueda, filtros, validación y CRUD. Las rutas se declaran en `routes/api.php`.

El frontend es una SPA servida por Laravel:

```
resources/js/
├── api.js               (cliente axios + token)
├── router/              (rutas y guardas)
├── stores/auth.js       (Pinia)
├── layouts/MainLayout.vue
├── components/          (CrudTable genérico, VentaManager)
├── views/               (una vista por módulo)
└── utils/format.js      (fechas y moneda CUP)
```

## Requisitos

- PHP 8.2+ con las extensiones `pdo_sqlite` y `sqlite3`
- Composer 2
- Node.js 20.19+ y npm
- Docker + Docker Compose v2 (opcional, para desplegar en contenedor)

> Si `php -m` no muestra `pdo_sqlite`, instálela con `sudo apt install php8.4-sqlite3`
> (ajuste la versión). El script `scripts/serve.sh` puede cargar una copia local
> desde `.php-ext/` cuando no se dispone de root.

## Instalación

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
npm install
npm run build
```

## Ejecución

Opción recomendada (Vite + Laravel juntos, con recarga en caliente):

```bash
npm run dev:all
```

O en dos terminales:

```bash
php artisan serve        # o: bash scripts/serve.sh
npm run dev
```

La aplicación queda disponible en `http://127.0.0.1:8000`.

### Credenciales de demostración

- **Correo:** `admin@granja.test`
- **Contraseña:** `password`

## Docker

### Desarrollo con recarga en caliente (HMR)

`docker-compose.override.yml` se aplica automáticamente y añade un contenedor
Vite con el código montado como volumen. Los cambios en `resources/js` y
`resources/css` se reflejan al instante, sin reconstruir la imagen.

```bash
docker compose up -d
```

- Aplicación: `http://localhost:8000`.
- Vite/HMR: `http://localhost:5174` (se usa este puerto para no chocar con
  otros proyectos que ocupen el 5173).
- Requiere `node_modules` en el host (instálelo una vez con `npm install`);
  el contenedor Vite monta el proyecto completo.
- Los cambios en PHP se ven al recargar la página.
- Registros: `docker compose logs -f app vite`.
- El código se monta en el contenedor `app`, así que no hace falta reconstruir
  la imagen mientras se programa.

### Modo producción (assets compilados)

```bash
docker compose -f docker-compose.yml up -d --build
```

- Sirve el frontend compilado dentro de la imagen, sin Vite ni montajes de
  código.
- El primer build descarga imágenes y dependencias; necesita Internet.

### Común a ambos modos

- La base SQLite se guarda en el volumen `granja-db`; la primera vez se crea,
  migra y carga con datos de ejemplo.
- Detener sin perder datos: `docker compose down`.
- Reiniciar de cero (borra la base): `docker compose down -v`.
- El `APP_KEY` y las variables de entorno están en `docker-compose.yml`; ajústelos
  antes de un despliegue real.

## Base de datos

SQLite se guarda en `database/database.sqlite` (o en el volumen `granja-db` con
Docker). Para reiniciar con datos de ejemplo:

```bash
php artisan migrate:fresh --seed
```

Tablas principales: `animales`, `pesajes`, `celos`, `servicios`, `gestaciones`,
`partos`, `camadas`, `alimentaciones`, `tratamientos`, `clientes`, `ventas`,
`venta_detalles`, `categorias_gasto`, `gastos`, `ingresos`, `razas`, `corrales`.

## Parámetros

La configuración de la explotación está en `config/granja.php`:

- Moneda principal: `CUP`.
- Días de gestación de referencia: `114`.
- Días de lactancia/destete: `28`.

## Costeo y contabilidad

El módulo de costos separa deliberadamente dos fuentes de información:

- **Flujo de caja**: se calcula únicamente desde `movimientos_financieros` (ventas cobradas, otros ingresos, compras de animales y alimentos, gastos, castraciones y pagos de verraco en efectivo).
- **Costos incurridos**: se calculan desde el consumo operativo (`alimentaciones.costo`, `tratamientos.costo`, `castraciones.costo`), el servicio de verraco y la depreciación de reproductoras.

Por eso una compra de alimento afecta la caja cuando se paga, pero no se suma como costo hasta que se registra su consumo en `alimentaciones`. El lechón entregado al verraco se marca como `transferido`, no se registra como venta ni como salida de caja, y su valor se contabiliza una sola vez como costo del servicio. La adquisición de un animal comprado genera automáticamente un egreso de caja en la categoría `Compra de animal`, pero se capitaliza y se recupera vía depreciación, no como gasto operativo.

## API

Todas las rutas (salvo `POST /api/login`) requieren `Authorization: Bearer <token>`.

```
POST   /api/login
GET    /api/me
POST   /api/logout

GET    /api/dashboard
GET    /api/reportes/resumen?desde=YYYY-MM-DD&hasta=YYYY-MM-DD
GET    /api/costos/resumen?desde=YYYY-MM-DD&hasta=YYYY-MM-DD
GET    /api/costos/flujo-caja
GET    /api/costos/inventario
GET    /api/costos/recuperacion
GET    /api/costos/reproductoras/{id}
GET    /api/costos/camadas/{id}
GET    /api/costos/animales/{id}

/api/animales        /api/pesajes
/api/celos           /api/servicios     /api/gestaciones
/api/partos          /api/camadas
/api/alimentaciones  /api/tratamientos
/api/compras-alimentos /api/castraciones /api/pagos-verraco
/api/clientes        /api/ventas
/api/categorias-gasto /api/gastos        /api/ingresos
/api/razas           /api/corrales
```

Cada recurso expone `index`, `store`, `show`, `update` y `destroy`.
