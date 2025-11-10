# Sistema de Rutas - Chocó Ecotur

## Descripción

Se ha implementado un sistema de rutas en `index.php` que actúa como controlador frontal de la aplicación, manejando diferentes páginas y funcionalidades mediante parámetros GET.

## Rutas Disponibles

### 1. Página Principal (Home)
- **URL**: `index.php` o `index.php?ruta=home`
- **Descripción**: Muestra la página principal con los servicios turísticos disponibles
- **Acceso**: Público

### 2. Login de Turista
- **URL**: `index.php?ruta=login-turista`
- **Descripción**: Formulario de login para turistas
- **Acceso**: Público
- **Vista**: `views/login_turista.php`

### 3. Procesar Login de Turista
- **URL**: `index.php?ruta=procesar-login-turista`
- **Método**: POST
- **Descripción**: Procesa las credenciales del turista y realiza la autenticación
- **Redirecciona a**: 
  - `index.php?ruta=reservar` (si login exitoso)
  - `index.php?ruta=login-turista` (si hay error)

### 4. Página de Reservas
- **URL**: `index.php?ruta=reservar`
- **Descripción**: Permite a los turistas autenticados realizar reservas
- **Acceso**: Solo turistas autenticados
- **Archivo**: `reservar.php`

### 5. Cerrar Sesión
- **URL**: `index.php?ruta=logout`
- **Descripción**: Cierra la sesión del usuario
- **Redirecciona a**: `index.php`

## Flujo de Autenticación

```
1. Usuario visita: index.php?ruta=login-turista
2. Ingresa credenciales y envía formulario
3. POST a: index.php?ruta=procesar-login-turista
4. Sistema valida credenciales:
   - ✅ Si es correcto → Redirecciona a index.php?ruta=reservar
   - ❌ Si es incorrecto → Vuelve a login con mensaje de error
```

## Características de Seguridad

### Control de Intentos Fallidos
- Máximo 3 intentos de login
- Bloqueo de cuenta por 2 minutos tras 3 fallos
- Reseteo de intentos al login exitoso

### Protección de Rutas
- La ruta `reservar` verifica que el usuario esté autenticado
- Valida el rol del usuario (debe ser 'Turista')
- Redirecciona al login si no está autenticado

### Sesiones
- Uso de `session_regenerate_id()` tras login exitoso
- Variables de sesión:
  - `$_SESSION['id_usuario']`
  - `$_SESSION['nombre_usuario']`
  - `$_SESSION['rol_usuario']`

## Mensajes del Sistema

### Variables de Sesión para Mensajes

#### Mensajes de Error
- `$_SESSION['error_login']` - Errores en el login
- `$_SESSION['mensaje_error']` - Errores generales

#### Mensajes de Éxito
- `$_SESSION['mensaje_exito']` - Confirmaciones exitosas

## Estructura de Archivos

```
Final_project/
├── index.php                          # Controlador principal con rutas
├── views/
│   ├── login_turista.php             # Vista de login
│   └── home.php                       # Vista de página principal
├── reservar.php                       # Página de reservas
├── public/
│   └── css/
│       ├── auth_turista.css          # Estilos para login
│       └── index.css                  # Estilos generales
└── components/
    ├── language_switcher.php         # Selector de idioma
    └── navbar.php                     # Navegación
```

## Uso en el Código

### Crear Enlaces a Rutas

```php
<!-- Enlace al login -->
<a href="index.php?ruta=login-turista">Iniciar Sesión</a>

<!-- Enlace a reservar (protegido) -->
<a href="index.php?ruta=reservar">Hacer Reserva</a>

<!-- Enlace para cerrar sesión -->
<a href="index.php?ruta=logout">Cerrar Sesión</a>
```

### Verificar Autenticación

```php
if (isset($_SESSION['id_usuario']) && $_SESSION['rol_usuario'] === 'Turista') {
    // Usuario autenticado
} else {
    // Usuario no autenticado
}
```

## Próximas Mejoras

1. Agregar ruta para registro de turistas
2. Implementar recuperación de contraseña
3. Agregar página de perfil de usuario
4. Crear historial de reservas
5. Implementar sistema de notificaciones

## Notas Técnicas

- Todas las rutas utilizan el mismo archivo `index.php`
- El sistema usa `switch/case` para manejar las rutas
- Se mantiene compatibilidad con archivos existentes (auth_operador.php, admin/, etc.)
- Las vistas se incluyen con `include` para compartir el contexto de variables
