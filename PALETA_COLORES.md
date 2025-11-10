# 🎨 Paleta de Colores Unificada - Chocó Ecotur

## Objetivo
Establecer una identidad visual consistente en toda la aplicación utilizando colores que reflejen la naturaleza y el ecoturismo del Chocó.

---

## 🌿 Paleta Principal

### Variables CSS (`:root`)

```css
:root {
    /* Colores Principales */
    --color-primario: #2c7873;      /* Verde azulado oscuro - Color principal */
    --color-secundario: #00a878;    /* Verde esmeralda - Complemento */
    --color-acento: #52b788;        /* Verde claro - Acentos */
    
    /* Colores de Texto */
    --color-texto-principal: #2d3436;  /* Gris oscuro para texto principal */
    --color-texto-secundario: #636e72; /* Gris medio para texto secundario */
    --color-texto-blanco: #ffffff;     /* Blanco para texto en fondos oscuros */
    
    /* Colores de Fondo */
    --color-fondo: #ffffff;            /* Blanco puro */
    --color-fondo-claro: #f8f9fa;      /* Gris muy claro */
    --color-fondo-oscuro: #1a1a1a;     /* Negro/gris muy oscuro */
    
    /* Colores de Estado */
    --color-error: #e74c3c;            /* Rojo para errores */
    --color-exito: #27ae60;            /* Verde para éxito */
    --color-borde: #e9ecef;            /* Gris claro para bordes */
    
    /* Efectos */
    --radio-bordes: 12px;
    --sombra-suave: 0 5px 20px rgba(44, 120, 115, 0.08);
}
```

---

## 📊 Uso de Colores

### Color Primario (#2c7873)
**Uso:**
- Logos y títulos principales
- Botones primarios
- Enlaces
- Navegación activa
- Iconos importantes

**Ejemplos:**
```css
.logo { color: var(--color-primario); }
.btn-primary { background: linear-gradient(135deg, var(--color-primario) 0%, var(--color-secundario) 100%); }
```

### Color Secundario (#00a878)
**Uso:**
- Degradados junto al color primario
- Estados hover
- Elementos destacados
- Call-to-action secundarios

**Ejemplos:**
```css
.btn-primary { background: linear-gradient(135deg, var(--color-primario) 0%, var(--color-secundario) 100%); }
a:hover { color: var(--color-secundario); }
```

### Color de Acento (#52b788)
**Uso:**
- Detalles decorativos
- Badges o etiquetas
- Elementos de apoyo visual
- Separadores visuales

---

## 🎯 Archivos Actualizados

Todos los siguientes archivos CSS han sido unificados con la paleta de colores:

1. ✅ **index.css** - Página principal
2. ✅ **auth_turista.css** - Login de turistas
3. ✅ **auth_operador.css** - Login/Registro de operadores
4. ✅ **auth_admin.css** - Login de administradores
5. ✅ **panel_admin.css** - Panel administrativo
6. ✅ **panel_operador.css** - Panel de operadores

---

## 🔄 Gradientes Estándar

### Gradiente Principal
```css
background: linear-gradient(135deg, var(--color-primario) 0%, var(--color-secundario) 100%);
```

**Uso:** Botones, headers, elementos destacados

### Gradiente de Fondo
```css
background: linear-gradient(135deg, rgba(44, 120, 115, 0.95) 0%, rgba(0, 168, 120, 0.95) 100%);
```

**Uso:** Overlays sobre imágenes, secciones hero

---

## 🎨 Ejemplos de Combinaciones

### Botón Primario
```css
.btn-primary {
    background: linear-gradient(135deg, var(--color-primario) 0%, var(--color-secundario) 100%);
    color: var(--color-texto-blanco);
    padding: 10px 20px;
    border-radius: 50px;
}
```

### Botón Secundario
```css
.btn-secondary {
    background: transparent;
    color: var(--color-primario);
    border: 2px solid var(--color-primario);
    padding: 10px 20px;
    border-radius: 50px;
}

.btn-secondary:hover {
    background-color: var(--color-primario);
    color: var(--color-texto-blanco);
}
```

### Tarjeta
```css
.card {
    background-color: var(--color-fondo);
    border-radius: var(--radio-bordes);
    box-shadow: var(--sombra-suave);
    padding: 25px;
}
```

---

## 📱 Accesibilidad

### Contraste de Texto

| Fondo | Texto | Ratio | Estado |
|-------|-------|-------|--------|
| `#2c7873` | `#ffffff` | 4.96:1 | ✅ AA |
| `#00a878` | `#ffffff` | 3.37:1 | ⚠️ AA Large |
| `#ffffff` | `#2d3436` | 15.16:1 | ✅ AAA |
| `#f8f9fa` | `#2d3436` | 14.45:1 | ✅ AAA |

---

## 🌈 Paleta Completa en HEX

```
Primario:         #2c7873
Secundario:       #00a878
Acento:           #52b788
Texto Principal:  #2d3436
Texto Secundario: #636e72
Blanco:           #ffffff
Fondo Claro:      #f8f9fa
Fondo Oscuro:     #1a1a1a
Error:            #e74c3c
Éxito:            #27ae60
Borde:            #e9ecef
```

---

## 🔧 Cómo Usar

### En nuevos archivos CSS:
1. Copia las variables de `:root` al inicio del archivo
2. Usa `var(--color-primario)` en lugar de valores HEX directos
3. Mantén la consistencia con los gradientes y sombras

### Al crear componentes:
```css
/* ✅ Correcto */
.mi-componente {
    color: var(--color-primario);
    background: var(--color-fondo);
    border: 1px solid var(--color-borde);
}

/* ❌ Incorrecto */
.mi-componente {
    color: #2c7873;
    background: #fff;
    border: 1px solid #e9ecef;
}
```

---

## 🎯 Filosofía del Diseño

La paleta de colores verde-turquesa refleja:
- 🌿 **Naturaleza** - Conexión con la biodiversidad del Chocó
- 🌊 **Agua** - Ríos y océano Pacífico
- 🌳 **Ecoturismo** - Sostenibilidad y respeto ambiental
- ✨ **Modernidad** - Diseño contemporáneo y profesional

---

## 📝 Notas

- Todos los archivos CSS usan la misma paleta
- Los gradientes siempre van del primario al secundario
- Las sombras usan rgba del color primario para coherencia
- Los estados hover usan transiciones suaves de 0.3s

**Última actualización:** Noviembre 2025
**Versión de paleta:** 1.0