BASE DE DATOS - BIBLIOTECA INFANTIL

Descripción

Esta base de datos pertenece al proyecto Biblioteca Infantil y permite almacenar la información de los usuarios, los cuentos y las páginas que forman parte de cada cuento.

Estructura

La base de datos está formada por tres tablas:

- USUARIOS:almacena los usuarios, sus contraseñas y las personas asociadas.
- CUENTOS:almacena la información de los cuentos, como el título, autores, número de páginas, descripción, género, sonido, animación e imagen de portada.
- PAGINAS:almacena las páginas de cada cuento, su número y su imagen.

Relaciones

- USUARIOS se relaciona con CUENTOS mediante usuario_id.
- CUENTOS se relaciona con PAGINAS mediante cuento_id.

Archivos incluidos

- biblioteca_infantil.db: archivo de la base de datos.
- estructura.sql: estructura SQL de las tablas.
- README.txt: documento explicativo.

