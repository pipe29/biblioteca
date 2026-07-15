# 📚 Biblioteca Inteligente

Sistema web para la administración de una biblioteca, desarrollado como proyecto académico. La aplicación permite gestionar libros, usuarios y préstamos, incorporando un motor de recomendaciones basado en grafos mediante Neo4j para ofrecer sugerencias personalizadas según las preferencias e interacciones de los usuarios.

---

# Objetivo

Desarrollar una plataforma que facilite la administración de una biblioteca y que, además, entregue recomendaciones inteligentes utilizando tecnologías NoSQL.

---

# Funcionalidades principales

## Administración de usuarios

- Registro de usuarios.
- Inicio de sesión.
- Gestión de roles.
- Activación y desactivación de cuentas.

## Administración de libros

- Registro de libros.
- Edición de información.
- Eliminación de libros.
- Carga de portadas.
- Gestión de categorías.
- Búsqueda de libros.

## Gestión de préstamos

- Solicitud de préstamos.
- Aprobación por parte del administrador.
- Registro de devoluciones.
- Solicitud de devolución anticipada.
- Control automático de préstamos atrasados.
- Historial de préstamos.

## Favoritos

- Agregar libros a favoritos.
- Eliminar favoritos.
- Consulta de favoritos personales.

## Reseñas

- Publicación de reseñas.
- Calificación mediante estrellas.
- Comentarios sobre libros leídos.

## Sistema de recomendaciones

El sistema genera recomendaciones personalizadas utilizando Neo4j considerando:

- Categorías de interés.
- Libros favoritos.
- Libros leídos.
- Calificaciones realizadas.
- Usuarios con gustos similares.

---

# Tecnologías utilizadas

- PHP 7.4
- MongoDB
- Neo4j
- Bootstrap 5
- HTML5
- CSS3
- JavaScript
- Composer

---

# Bases de datos

## MongoDB

Se utiliza como base de datos principal para almacenar:

- Usuarios
- Libros
- Préstamos
- Favoritos
- Reseñas

## Neo4j

Se utiliza para representar las relaciones entre los distintos elementos del sistema, permitiendo implementar el motor de recomendaciones.

Nodos principales:

- Usuario
- Libro
- Autor
- Categoría

Relaciones principales:

- FAVORITO
- LEYO
- CALIFICO
- SOLICITO
- ESCRITO_POR
- PERTENECE_A

---

# Características

- Autenticación mediante sesiones.
- Control de acceso por roles.
- Validación de datos.
- Gestión de imágenes.
- Motor de recomendaciones basado en grafos.
- Interfaz responsiva.
- Arquitectura modular.

---

# Estructura general

```
config/
controllers/
uploads/
vendor/

index.php
login.php
dashboard.php
catalogo.php
detalle_libro.php
mis_prestamos.php
mis_favoritos.php
recomendaciones.php
```

---

# Autor

Felipe Espinoza

Proyecto desarrollado como parte del proceso de titulación.