CREATE TABLE Usuarios (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    usuario TEXT,
    contrasena TEXT,
    personas TEXT
);

CREATE TABLE Cuentos (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    usuario_id INTEGER,
    titulo TEXT,
    autores TEXT,
    numerodepaginas INTEGER,
    descripcion TEXT,
    genero TEXT,
    sonido TEXT,
    animacion TEXT,
    imagenportada TEXT
);

CREATE TABLE Paginas (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    cuento_id INTEGER,
    numero_pagina INTEGER,
    imagen TEXT
);

