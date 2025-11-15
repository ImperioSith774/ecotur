# 📘 Manual de Usuario - Chocó Ecotur

## Plataforma de Turismo Ecológico del Chocó

**Versión:** 1.0  
**Fecha:** Noviembre 2025  
**Proyecto:** Ingeniería de Software - Universidad

---

## 📑 Tabla de Contenidos

1. [Introducción](#1-introducción)
2. [Requisitos del Sistema](#2-requisitos-del-sistema)
3. [Acceso al Sistema](#3-acceso-al-sistema)
4. [Módulo de Turista](#4-módulo-de-turista)
5. [Módulo de Operador](#5-módulo-de-operador)
6. [Módulo de Administrador](#6-módulo-de-administrador)
7. [Preguntas Frecuentes](#7-preguntas-frecuentes)
8. [Soporte Técnico](#8-soporte-técnico)

---

## 1. Introducción

### 1.1 ¿Qué es Chocó Ecotur?

**Chocó Ecotur** es una plataforma web diseñada para conectar turistas con operadores turísticos locales del departamento del Chocó, Colombia. La plataforma facilita la búsqueda, reserva y gestión de servicios turísticos ecológicos como:

- 🏖️ Tours de avistamiento de ballenas
- 🏡 Alojamientos ecológicos
- 🚤 Transporte fluvial
- 🌴 Excursiones en la selva
- 🎣 Actividades de ecoturismo

### 1.2 Roles de Usuario

El sistema cuenta con **tres tipos de usuarios**:

| Rol | Descripción |
|-----|-------------|
| **Turista** | Busca y reserva servicios turísticos |
| **Operador** | Publica y gestiona servicios turísticos |
| **Administrador** | Supervisa y valida operadores y servicios |

---

## 2. Requisitos del Sistema

### 2.1 Requisitos Técnicos

- **Navegador web moderno:**
  - Google Chrome (versión 90+)
  - Mozilla Firefox (versión 88+)
  - Microsoft Edge (versión 90+)
  - Safari (versión 14+)

- **Conexión a Internet:** Mínimo 2 Mbps

- **Resolución de pantalla:** Mínimo 1024x768 px (responsive para móviles)

### 2.2 Información Requerida

#### Para Turistas:
- Nombre completo
- Correo electrónico válido
- Contraseña segura

#### Para Operadores:
- Nombre completo
- Correo electrónico válido
- Contraseña segura
- Municipio de operación
- Número de teléfono de contacto
- Descripción del negocio (opcional)

---

## 3. Acceso al Sistema

### 3.1 Página Principal

Al ingresar a **Chocó Ecotur**, verás:

- **Barra superior:** Información de contacto y redes sociales
- **Menú de navegación:** Acceso a login y registro
- **Buscador de servicios:** Filtros por destino, operador y precio
- **Catálogo de servicios:** Servicios turísticos destacados

### 3.2 Registro de Usuarios

#### 3.2.1 Registro como Turista

1. Haz clic en **"Iniciar Sesión"** en el menú superior
2. Selecciona **"Registrarse"** o **"Crear cuenta"**
3. Completa el formulario:
   - Nombre completo
   - Correo electrónico
   - Contraseña (mínimo 8 caracteres)
   - Confirmar contraseña
4. Haz clic en **"Registrarse"**
5. Recibirás un mensaje de confirmación

#### 3.2.2 Registro como Operador

1. Haz clic en **"Registrar Servicio"** en el menú superior
2. Completa el formulario de registro:
   - Nombre completo
   - Correo electrónico
   - Contraseña
   - Municipio de operación
   - Teléfono de contacto
   - Descripción del negocio (opcional)
3. Haz clic en **"Registrarse"**
4. **Importante:** Tu cuenta debe ser validada por un administrador antes de poder publicar servicios

### 3.3 Inicio de Sesión

1. Haz clic en **"Iniciar Sesión"**
2. Ingresa tu correo electrónico y contraseña
3. Haz clic en **"Entrar"**

**Nota de Seguridad:** Después de 3 intentos fallidos, tu cuenta será bloqueada temporalmente por 2 minutos.

### 3.4 Recuperación de Contraseña

*(Funcionalidad en desarrollo)*

---

## 4. Módulo de Turista

### 4.1 Búsqueda de Servicios

#### 4.1.1 Búsqueda Básica

En la página principal, utiliza el buscador con los siguientes filtros:

- **Destino:** Escribe el municipio (ej: Nuquí, Bahía Solano, Quibdó)
- **Operador:** Busca por nombre del operador
- **Precio máximo:** Filtra por presupuesto en COP

Los resultados se actualizan automáticamente mientras escribes.

#### 4.1.2 Visualización de Servicios

Cada tarjeta de servicio muestra:

- 📸 Foto del servicio
- 🏷️ Tipo de actividad (Tour, Alojamiento, Transporte)
- 💰 Precio estimado
- ⭐ Calificación promedio
- 📍 Ubicación (municipio)
- 👤 Nombre del operador

### 4.2 Detalles del Servicio

Haz clic en **"DETALLES"** para ver:

- Descripción completa del servicio
- Información del operador
- Calificación y reseñas de otros turistas
- Precio detallado
- Botón de reserva

### 4.3 Realizar una Reserva

#### 4.3.1 Proceso de Reserva

1. En la página de detalles, haz clic en **"Reservar Ahora"**
2. Completa el formulario del modal:
   - **Fecha del servicio:** Selecciona una fecha futura
   - **Número de personas:** Indica cuántas personas asistirán
   - **Mensaje para el operador:** (Opcional) Preguntas o solicitudes especiales
3. Haz clic en **"Confirmar Reserva"**
4. Recibirás una confirmación y la reserva quedará en estado **"Pendiente"**

#### 4.3.2 Estados de Reserva

| Estado | Descripción |
|--------|-------------|
| **Pendiente** | El operador aún no ha respondido |
| **Confirmada** | El operador aceptó tu reserva |
| **Rechazada** | El operador no puede atender tu solicitud |
| **Completada** | El servicio ya se realizó |

### 4.4 Gestión de Reservas

#### 4.4.1 Ver Mis Reservas

1. Haz clic en **"Mis Reservas"** en el menú superior
2. Verás un listado con todas tus reservas
3. Cada reserva muestra:
   - Foto del servicio
   - Estado actual
   - Fecha del servicio
   - Información del operador
   - Precio

#### 4.4.2 Contactar al Operador

Para reservas **confirmadas**:

1. Haz clic en **"Contactar Operador"**
2. Escribe tu mensaje
3. Haz clic en **"Enviar"**
4. El operador recibirá tu mensaje en su panel

### 4.5 Dejar Reseñas

Para reservas **completadas**:

1. En la sección de reservas, busca el servicio completado
2. Selecciona una calificación de 1 a 5 estrellas
3. Escribe tu comentario
4. Haz clic en **"Enviar"**

**Importante:** Solo puedes dejar reseñas para servicios que hayas completado.

### 4.6 Cambio de Idioma

El sistema soporta múltiples idiomas:

1. Haz clic en el selector de idioma en la parte superior
2. Selecciona tu idioma preferido (Español, Inglés, etc.)
3. La interfaz se actualizará automáticamente

---

## 5. Módulo de Operador

### 5.1 Panel de Control

Después de iniciar sesión como operador, accederás al **Dashboard** con:

- 📊 Resumen de reservas pendientes
- 📋 Menú lateral de navegación
- 👤 Información de tu perfil

### 5.2 Menú de Navegación

| Sección | Descripción |
|---------|-------------|
| **Dashboard** | Vista general de reservas pendientes |
| **Mis Servicios** | Crear y gestionar tus servicios |
| **Mensajes** | Comunicación con turistas |
| **Programación** | Calendario de reservas |
| **Configuración** | Editar perfil y datos de contacto |

### 5.3 Gestión de Reservas

#### 5.3.1 Ver Reservas Pendientes

En el **Dashboard**:

1. Verás una tabla con todas las reservas pendientes
2. Cada fila muestra:
   - Nombre y email del turista
   - Servicio solicitado
   - Fecha del servicio
   - Mensaje del turista (si lo hay)

#### 5.3.2 Aceptar o Rechazar Reservas

1. Haz clic en **"Ver Detalles"** en la reserva
2. Se abrirá un modal con información completa
3. Opciones disponibles:
   - **Aceptar:** La reserva cambia a estado "Confirmada"
   - **Rechazar:** La reserva cambia a estado "Rechazada"
   - **Cerrar:** Volver sin hacer cambios

**Recomendación:** Responde las reservas lo antes posible para mejorar tu reputación.

### 5.4 Gestión de Servicios

#### 5.4.1 Crear un Nuevo Servicio

1. Ve a **"Mis Servicios"** en el menú lateral
2. Completa el formulario:
   - **Título del Servicio:** Nombre descriptivo (ej: "Tour Avistamiento de Ballenas")
   - **Tipo de Actividad:** Selecciona Tour, Alojamiento o Transporte
   - **Precio Estimado:** Precio en pesos colombianos (COP)
   - **Descripción:** Detalla qué incluye el servicio
3. Haz clic en **"Guardar Servicio"**

**Nota:** Tu perfil debe estar validado por un administrador para crear servicios.

#### 5.4.2 Ver Servicios Publicados

En la sección **"Servicios Publicados"**:

- Verás una tabla con todos tus servicios
- Haz clic en **"Ver Detalles"** para ver información completa
- Opciones disponibles:
  - **Editar:** Modificar información del servicio *(en desarrollo)*
  - **Eliminar:** Borrar el servicio permanentemente

### 5.5 Mensajes

#### 5.5.1 Recibir Mensajes

1. Ve a **"Mensajes"** en el menú lateral
2. Verás una lista de conversaciones con turistas
3. Los mensajes no leídos aparecen resaltados

#### 5.5.2 Responder Mensajes

1. Haz clic en el mensaje del turista
2. Marca como leído si es necesario
3. Escribe tu respuesta
4. Haz clic en **"Enviar"**

### 5.6 Programación

En la sección **"Programación"**:

- Visualiza un calendario con todas tus reservas confirmadas
- Filtra por servicio o fecha
- Planifica tu disponibilidad

### 5.7 Configuración de Perfil

#### 5.7.1 Editar Información

1. Ve a **"Configuración"**
2. Puedes actualizar:
   - Municipio de operación
   - Teléfono de contacto
   - Descripción del negocio
   - Foto de perfil (URL)
3. Haz clic en **"Guardar Cambios"**

**Importante:** Los cambios en tu perfil pueden requerir nueva validación del administrador.

---

## 6. Módulo de Administrador

### 6.1 Panel de Administración

El administrador tiene acceso a:

- 📊 **Resumen:** Estadísticas generales del sistema
- 👥 **Operadores:** Validación y gestión de operadores
- 🏷️ **Servicios:** Supervisión de servicios publicados
- 📜 **Auditoría:** Registro de todas las acciones del sistema
- ⚙️ **Configuración:** Ajustes del sistema

### 6.2 Validación de Operadores

#### 6.2.1 Ver Operadores Pendientes

1. Ve a **"Operadores"** en el menú
2. Filtra por **"Pendientes de validación"**
3. Verás una lista de operadores que esperan aprobación

#### 6.2.2 Validar un Operador

1. Haz clic en **"Ver Detalles"** del operador
2. Revisa la información:
   - Nombre completo
   - Email
   - Municipio
   - Teléfono
   - Descripción del negocio
3. Opciones:
   - **Validar:** El operador podrá crear servicios
   - **Rechazar:** El operador no podrá publicar servicios

### 6.3 Gestión de Servicios

1. Ve a **"Servicios"**
2. Visualiza todos los servicios publicados
3. Puedes:
   - Ver detalles de cada servicio
   - Eliminar servicios inapropiados
   - Filtrar por operador o tipo

### 6.4 Auditoría del Sistema

#### 6.4.1 Registro de Actividades

En la sección **"Auditoría"**:

- Visualiza todas las acciones realizadas en el sistema
- Información registrada:
  - Usuario que realizó la acción
  - Tipo de acción (INSERT, UPDATE, DELETE)
  - Tabla afectada
  - Fecha y hora
  - Dirección IP
  - Estado (EXITOSO o ERROR)

#### 6.4.2 Filtros de Auditoría

Puedes filtrar por:

- Usuario específico
- Tipo de acción
- Tabla afectada
- Rango de fechas
- Estado de la operación

### 6.5 Estadísticas del Sistema

En el **Dashboard de Administrador**:

- Total de turistas registrados
- Total de operadores (validados y pendientes)
- Total de servicios publicados
- Reservas pendientes
- Total de reseñas

---

## 7. Preguntas Frecuentes

### 7.1 Para Turistas

**P: ¿Cómo sé si mi reserva fue aceptada?**  
R: Recibirás una notificación en el sistema y el estado de tu reserva cambiará a "Confirmada" en la sección "Mis Reservas".

**P: ¿Puedo cancelar una reserva?**  
R: Actualmente, debes contactar directamente al operador a través del sistema de mensajes para solicitar la cancelación.

**P: ¿Cómo pago por el servicio?**  
R: El pago se coordina directamente con el operador. La plataforma no procesa pagos en línea.

**P: ¿Puedo modificar una reserva después de crearla?**  
R: Debes contactar al operador a través del sistema de mensajes para solicitar cambios.

### 7.2 Para Operadores

**P: ¿Cuánto tiempo tarda la validación de mi cuenta?**  
R: La validación depende de la disponibilidad del administrador, generalmente entre 24-48 horas.

**P: ¿Puedo ofrecer varios servicios?**  
R: Sí, puedes crear tantos servicios como desees una vez tu cuenta esté validada.

**P: ¿Cómo actualizo los precios de mis servicios?**  
R: Ve a "Mis Servicios", selecciona el servicio y haz clic en "Editar" *(funcionalidad en desarrollo)*.

**P: ¿Qué pasa si rechazo muchas reservas?**  
R: Esto puede afectar tu reputación y calificación en la plataforma.

### 7.3 Generales

**P: ¿El sistema es gratuito?**  
R: Sí, actualmente el uso de la plataforma es completamente gratuito para turistas y operadores.

**P: ¿Mis datos están seguros?**  
R: Sí, el sistema cuenta con medidas de seguridad como:
- Contraseñas encriptadas
- Protección contra intentos de acceso no autorizado
- Registro de auditoría de todas las acciones

**P: ¿Funciona en dispositivos móviles?**  
R: Sí, la plataforma es completamente responsive y se adapta a smartphones y tablets.

---

## 8. Soporte Técnico

### 8.1 Información de Contacto

- **Teléfono:** (+57) 300 123 4567
- **Email:** info@chocoecotur.com
- **Horario de atención:** Lunes a Viernes, 8:00 AM - 6:00 PM

### 8.2 Redes Sociales

- **Facebook:** /ChocoEcotur
- **Instagram:** @chocoecotur
- **WhatsApp:** (+57) 300 123 4567

### 8.3 Reportar Problemas

Si encuentras algún error o problema:

1. Anota el mensaje de error (si aparece)
2. Describe los pasos que realizaste antes del error
3. Toma una captura de pantalla si es posible
4. Envía la información a info@chocoecotur.com

### 8.4 Sugerencias y Mejoras

Valoramos tu opinión. Envía tus sugerencias a:
- **Email:** sugerencias@chocoecotur.com

---

## 9. Glosario de Términos

| Término | Definición |
|---------|------------|
| **Ecoturismo** | Turismo responsable que conserva el medio ambiente |
| **Operador** | Persona o empresa que ofrece servicios turísticos |
| **Reserva** | Solicitud de un turista para usar un servicio |
| **Validación** | Proceso de aprobación de un operador por el administrador |
| **Reseña** | Opinión y calificación de un turista sobre un servicio |
| **Dashboard** | Panel de control con información resumida |
| **Modal** | Ventana emergente con información o formularios |

---

## 10. Notas de la Versión

**Versión 1.0 - Noviembre 2025**

Funcionalidades implementadas:
- ✅ Registro e inicio de sesión de usuarios
- ✅ Búsqueda y filtrado de servicios
- ✅ Sistema de reservas
- ✅ Gestión de servicios para operadores
- ✅ Sistema de mensajería
- ✅ Reseñas y calificaciones
- ✅ Panel de administración
- ✅ Auditoría del sistema
- ✅ Soporte multiidioma

Funcionalidades en desarrollo:
- 🔄 Edición de servicios
- 🔄 Recuperación de contraseña
- 🔄 Notificaciones por email
- 🔄 Pasarela de pagos en línea
- 🔄 Chat en tiempo real

---

## 11. Políticas de Uso

### 11.1 Responsabilidades del Turista

- Proporcionar información veraz al registrarse
- Respetar los términos acordados con el operador
- Dejar reseñas honestas y constructivas
- No usar el sistema para fines fraudulentos

### 11.2 Responsabilidades del Operador

- Ofrecer servicios reales y de calidad
- Responder las reservas en tiempo oportuno
- Mantener actualizada la información de contacto
- Cumplir con las normativas turísticas locales

### 11.3 Código de Conducta

- Trato respetuoso entre todos los usuarios
- Prohibido contenido ofensivo o discriminatorio
- No compartir información personal sensible en mensajes públicos
- Reportar cualquier comportamiento inapropiado

---

## 12. Anexos

### 12.1 Municipios del Chocó Disponibles

- Quibdó (Capital)
- Nuquí
- Bahía Solano
- El Valle
- Río Atrato
- Acandí
- Capurganá
- Juradó

### 12.2 Tipos de Actividades

1. **Tours:**
   - Avistamiento de ballenas
   - Excursiones en la selva
   - Recorridos culturales
   - Pesca deportiva

2. **Alojamiento:**
   - Ecolodges
   - Cabañas
   - Posadas nativas
   - Camping

3. **Transporte:**
   - Lanchas
   - Canoas
   - Transporte terrestre

---

## 📝 Notas Finales

Este manual está sujeto a actualizaciones conforme se agreguen nuevas funcionalidades al sistema. Consulta la versión más reciente en la plataforma.

**Última actualización:** Noviembre 15, 2025

---

**Proyecto Final - Ingeniería de Software 2025**  
**Chocó Ecotur - Conectando el Chocó con el Mundo** 🌍🌴

