-- =============================================================
-- Sistema de Gestión de Tutorías Académicas · UTP · Grupo 1SF133
-- Fase 4: base de datos (MySQL 8 / MariaDB 10.4 o superior)
--
-- Importar desde phpMyAdmin (pestaña Importar) o con:
--   mysql -u root < database/tutorias_utp.sql
-- El script borra y vuelve a crear la base "tutorias_utp".
-- Las fechas de los datos de prueba se calculan a partir del día
-- en que se importa, para que siempre haya tutorías futuras.
-- Contraseña de todas las cuentas de prueba: tutoria123
-- =============================================================

DROP DATABASE IF EXISTS tutorias_utp;
CREATE DATABASE tutorias_utp CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE tutorias_utp;

SET time_zone = '-05:00';

-- -------------------------------------------------------------
-- Usuarios y roles
-- -------------------------------------------------------------
CREATE TABLE rol (
    id          TINYINT UNSIGNED PRIMARY KEY,
    clave       VARCHAR(20)  NOT NULL UNIQUE,
    nombre      VARCHAR(40)  NOT NULL,
    descripcion VARCHAR(255) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE usuario (
    id                INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    rol_id            TINYINT UNSIGNED NOT NULL,
    nombre            VARCHAR(60)  NOT NULL,
    apellido          VARCHAR(60)  NOT NULL,
    correo            VARCHAR(120) NOT NULL UNIQUE,
    cedula            VARCHAR(20)  NULL UNIQUE,
    telefono          VARCHAR(20)  NULL,
    contrasena        VARCHAR(255) NOT NULL,
    activo            TINYINT(1)   NOT NULL DEFAULT 1,
    intentos_fallidos TINYINT UNSIGNED NOT NULL DEFAULT 0,
    bloqueado_hasta   DATETIME     NULL,
    creado_en         DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_usuario_rol FOREIGN KEY (rol_id) REFERENCES rol (id)
) ENGINE=InnoDB;

CREATE TABLE estudiante (
    usuario_id INT UNSIGNED PRIMARY KEY,
    carrera    VARCHAR(120) NULL,
    semestre   TINYINT UNSIGNED NULL,
    CONSTRAINT fk_estudiante_usuario FOREIGN KEY (usuario_id) REFERENCES usuario (id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE tutor (
    usuario_id   INT UNSIGNED PRIMARY KEY,
    especialidad VARCHAR(120) NULL,
    descripcion  VARCHAR(255) NULL,
    estado       ENUM('aprobado', 'suspendido') NOT NULL DEFAULT 'aprobado',
    CONSTRAINT fk_tutor_usuario FOREIGN KEY (usuario_id) REFERENCES usuario (id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE coordinador (
    usuario_id   INT UNSIGNED PRIMARY KEY,
    departamento VARCHAR(120) NULL,
    CONSTRAINT fk_coordinador_usuario FOREIGN KEY (usuario_id) REFERENCES usuario (id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE recuperacion (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT UNSIGNED NOT NULL,
    token_hash CHAR(64)     NOT NULL,
    expira_en  DATETIME     NOT NULL,
    usado      TINYINT(1)   NOT NULL DEFAULT 0,
    CONSTRAINT fk_recuperacion_usuario FOREIGN KEY (usuario_id) REFERENCES usuario (id) ON DELETE CASCADE,
    INDEX idx_recuperacion_token (token_hash)
) ENGINE=InnoDB;

-- -------------------------------------------------------------
-- Catálogos
-- -------------------------------------------------------------
CREATE TABLE materia (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre      VARCHAR(100) NOT NULL UNIQUE,
    descripcion VARCHAR(255) NULL,
    activa      TINYINT(1)   NOT NULL DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE recinto (
    id     INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL UNIQUE,
    tipo   ENUM('Presencial', 'Virtual') NOT NULL DEFAULT 'Presencial',
    activo TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

-- Materias que la coordinación autorizó a cada tutor (CU-12)
CREATE TABLE tutor_materia (
    tutor_id   INT UNSIGNED NOT NULL,
    materia_id INT UNSIGNED NOT NULL,
    PRIMARY KEY (tutor_id, materia_id),
    CONSTRAINT fk_tm_tutor   FOREIGN KEY (tutor_id)   REFERENCES tutor (usuario_id) ON DELETE CASCADE,
    CONSTRAINT fk_tm_materia FOREIGN KEY (materia_id) REFERENCES materia (id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- -------------------------------------------------------------
-- Tutorías y solicitudes
-- La clase Horario del modelo de la Fase 1 quedó dentro de tutoria:
-- cada bloque de disponibilidad es una fecha con hora de inicio y fin.
-- -------------------------------------------------------------
CREATE TABLE tutoria (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    tutor_id      INT UNSIGNED NOT NULL,
    materia_id    INT UNSIGNED NOT NULL,
    recinto_id    INT UNSIGNED NOT NULL,
    modalidad     ENUM('Presencial', 'Virtual') NOT NULL,
    fecha         DATE    NOT NULL,
    hora_inicio   TIME    NOT NULL,
    hora_fin      TIME    NOT NULL,
    cupo          TINYINT UNSIGNED NOT NULL DEFAULT 3,
    estado        ENUM('publicada', 'cancelada') NOT NULL DEFAULT 'publicada',
    observaciones VARCHAR(255) NULL,
    creada_en     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_tutoria_tutor   FOREIGN KEY (tutor_id)   REFERENCES usuario (id),
    CONSTRAINT fk_tutoria_materia FOREIGN KEY (materia_id) REFERENCES materia (id),
    CONSTRAINT fk_tutoria_recinto FOREIGN KEY (recinto_id) REFERENCES recinto (id),
    CONSTRAINT uq_tutoria_bloque UNIQUE (tutor_id, fecha, hora_inicio),
    CONSTRAINT ck_tutoria_horas CHECK (hora_fin > hora_inicio),
    CONSTRAINT ck_tutoria_cupo  CHECK (cupo BETWEEN 1 AND 30),
    INDEX idx_tutoria_fecha (fecha, hora_inicio)
) ENGINE=InnoDB;

CREATE TABLE solicitud (
    id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    tutoria_id     INT UNSIGNED NOT NULL,
    estudiante_id  INT UNSIGNED NOT NULL,
    tutor_id       INT UNSIGNED NOT NULL,
    estado         ENUM('pendiente', 'confirmada', 'rechazada', 'cancelada', 'realizada') NOT NULL DEFAULT 'pendiente',
    mensaje        VARCHAR(255) NULL,
    motivo         VARCHAR(255) NULL,
    impedimento    VARCHAR(255) NULL,
    asistencia     ENUM('asistio', 'no_asistio') NULL,
    tema           VARCHAR(150) NULL,
    observaciones  VARCHAR(255) NULL,
    valoracion     TINYINT UNSIGNED NULL,
    comentario     VARCHAR(255) NULL,
    creada_en      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    actualizada_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_solicitud_tutoria    FOREIGN KEY (tutoria_id)    REFERENCES tutoria (id) ON DELETE CASCADE,
    CONSTRAINT fk_solicitud_estudiante FOREIGN KEY (estudiante_id) REFERENCES usuario (id),
    CONSTRAINT fk_solicitud_tutor      FOREIGN KEY (tutor_id)      REFERENCES usuario (id),
    CONSTRAINT ck_solicitud_valoracion CHECK (valoracion IS NULL OR valoracion BETWEEN 1 AND 5),
    INDEX idx_solicitud_estado (estado),
    INDEX idx_solicitud_estudiante (estudiante_id, estado),
    INDEX idx_solicitud_tutor (tutor_id, estado)
) ENGINE=InnoDB;

-- -------------------------------------------------------------
-- Comunicación y seguimiento
-- -------------------------------------------------------------
CREATE TABLE notificacion (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT UNSIGNED NOT NULL,
    mensaje    VARCHAR(255) NOT NULL,
    leida      TINYINT(1)   NOT NULL DEFAULT 0,
    creada_en  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_notificacion_usuario FOREIGN KEY (usuario_id) REFERENCES usuario (id) ON DELETE CASCADE,
    INDEX idx_notificacion_usuario (usuario_id, leida)
) ENGINE=InnoDB;

CREATE TABLE comunicado (
    id        INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    autor_id  INT UNSIGNED NOT NULL,
    titulo    VARCHAR(120) NOT NULL,
    cuerpo    TEXT         NOT NULL,
    audiencia ENUM('todos', 'estudiantes', 'tutores') NOT NULL DEFAULT 'todos',
    creado_en DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_comunicado_autor FOREIGN KEY (autor_id) REFERENCES usuario (id)
) ENGINE=InnoDB;

CREATE TABLE evento (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    titulo      VARCHAR(120) NOT NULL,
    descripcion VARCHAR(500) NULL,
    fecha       DATE         NOT NULL,
    hora        TIME         NOT NULL,
    lugar       VARCHAR(120) NOT NULL,
    cupo        SMALLINT UNSIGNED NOT NULL DEFAULT 30,
    creado_por  INT UNSIGNED NOT NULL,
    creado_en   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_evento_usuario FOREIGN KEY (creado_por) REFERENCES usuario (id)
) ENGINE=InnoDB;

CREATE TABLE evento_inscripcion (
    evento_id   INT UNSIGNED NOT NULL,
    usuario_id  INT UNSIGNED NOT NULL,
    inscrito_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (evento_id, usuario_id),
    CONSTRAINT fk_inscripcion_evento  FOREIGN KEY (evento_id)  REFERENCES evento (id) ON DELETE CASCADE,
    CONSTRAINT fk_inscripcion_usuario FOREIGN KEY (usuario_id) REFERENCES usuario (id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE encuesta (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    titulo      VARCHAR(150) NOT NULL,
    descripcion VARCHAR(255) NULL,
    activa      TINYINT(1)   NOT NULL DEFAULT 1,
    creada_por  INT UNSIGNED NOT NULL,
    creada_en   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_encuesta_usuario FOREIGN KEY (creada_por) REFERENCES usuario (id)
) ENGINE=InnoDB;

CREATE TABLE encuesta_pregunta (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    encuesta_id INT UNSIGNED NOT NULL,
    texto       VARCHAR(200) NOT NULL,
    tipo        ENUM('escala', 'texto') NOT NULL DEFAULT 'escala',
    orden       TINYINT UNSIGNED NOT NULL DEFAULT 1,
    CONSTRAINT fk_pregunta_encuesta FOREIGN KEY (encuesta_id) REFERENCES encuesta (id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE encuesta_respuesta (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    encuesta_id INT UNSIGNED NOT NULL,
    usuario_id  INT UNSIGNED NOT NULL,
    enviada_en  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT uq_respuesta_unica UNIQUE (encuesta_id, usuario_id),
    CONSTRAINT fk_respuesta_encuesta FOREIGN KEY (encuesta_id) REFERENCES encuesta (id) ON DELETE CASCADE,
    CONSTRAINT fk_respuesta_usuario  FOREIGN KEY (usuario_id)  REFERENCES usuario (id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE respuesta_detalle (
    respuesta_id INT UNSIGNED NOT NULL,
    pregunta_id  INT UNSIGNED NOT NULL,
    valor        VARCHAR(500) NOT NULL,
    PRIMARY KEY (respuesta_id, pregunta_id),
    CONSTRAINT fk_detalle_respuesta FOREIGN KEY (respuesta_id) REFERENCES encuesta_respuesta (id) ON DELETE CASCADE,
    CONSTRAINT fk_detalle_pregunta  FOREIGN KEY (pregunta_id)  REFERENCES encuesta_pregunta (id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE mensaje_contacto (
    id        INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre    VARCHAR(120) NOT NULL,
    correo    VARCHAR(120) NOT NULL,
    mensaje   TEXT         NOT NULL,
    creado_en DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- -------------------------------------------------------------
-- Configuración y auditoría
-- -------------------------------------------------------------
CREATE TABLE parametro (
    clave       VARCHAR(40)  PRIMARY KEY,
    valor       VARCHAR(100) NOT NULL,
    descripcion VARCHAR(255) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE bitacora (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT UNSIGNED NULL,
    correo     VARCHAR(120) NOT NULL,
    accion     VARCHAR(255) NOT NULL,
    ip         VARCHAR(45)  NULL,
    creado_en  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_bitacora_usuario FOREIGN KEY (usuario_id) REFERENCES usuario (id) ON DELETE SET NULL,
    INDEX idx_bitacora_fecha (creado_en)
) ENGINE=InnoDB;

-- =============================================================
-- Datos iniciales
-- =============================================================
INSERT INTO rol (id, clave, nombre, descripcion) VALUES
(1, 'estudiante',    'Estudiante',          'Busca, solicita, cancela y valora tutorías.'),
(2, 'tutor',         'Tutor',               'Publica disponibilidad, gestiona solicitudes y registra resultados.'),
(3, 'coordinador',   'Coordinador',         'Supervisa tutores y reservas, publica comunicados y genera reportes.'),
(4, 'administrador', 'Administrador',       'Gestiona usuarios, roles, catálogos, parámetros y bitácoras.'),
(5, 'pendiente',     'Sin rol (pendiente)', 'Cuenta creada que todavía no tiene un rol asignado.');

INSERT INTO parametro (clave, valor, descripcion) VALUES
('plazo_cancelacion', '24', 'Horas mínimas antes de la sesión para poder cancelarla'),
('max_solicitudes',   '4',  'Máximo de solicitudes activas por estudiante'),
('duracion_sesion',   '60', 'Duración de cada sesión en minutos'),
('avisos_correo',     '1',  'Enviar también las notificaciones por correo (1 = sí, 0 = no)');

-- Contraseña de todas las cuentas: tutoria123
SET @clave = '$2y$12$Dc9fBqhK2rECcWy4wkrNxeZiUuPX0Vdb.a4ZKaKr/ItiqiwbPuIAS';

INSERT INTO usuario (id, rol_id, nombre, apellido, correo, cedula, telefono, contrasena) VALUES
(1, 4, 'Rosa',   'Herrera',  'admin@utp.ac.pa',       '8-845-1120', '6612-3344', @clave),
(2, 3, 'Martha', 'Quintero', 'coord@utp.ac.pa',       '8-701-2290', '6650-1122', @clave),
(3, 2, 'Juan',   'Castillo', 'tutor@utp.ac.pa',       '8-912-3345', NULL,        @clave),
(4, 1, 'Ana',    'Morales',  'estudiante@utp.ac.pa',  NULL,         '6123-4567', @clave),
(5, 2, 'Pedro',  'Saavedra', 'tutor2@utp.ac.pa',      '4-760-1188', NULL,        @clave),
(6, 5, 'Carlos', 'Núñez',    'nuevo@utp.ac.pa',       '8-990-4411', NULL,        @clave),
(7, 2, 'Laura',  'Méndez',   'tutor3@utp.ac.pa',      '8-877-5521', NULL,        @clave),
(8, 1, 'Luis',   'González', 'estudiante2@utp.ac.pa', NULL,         NULL,        @clave);

INSERT INTO estudiante (usuario_id, carrera, semestre) VALUES
(4, 'Lic. en Ingeniería de Software', 3),
(8, 'Lic. en Ingeniería de Sistemas y Computación', 2);

INSERT INTO tutor (usuario_id, especialidad, descripcion, estado) VALUES
(3, 'Matemáticas y Programación', 'Estudiante de último año de Ingeniería de Software.', 'aprobado'),
(5, 'Física',                     'Asistente del laboratorio de Física.',               'suspendido'),
(7, 'Química y Física',           'Egresada de Ingeniería Ambiental.',                  'aprobado');

INSERT INTO coordinador (usuario_id, departamento) VALUES
(2, 'Coordinación de Tutorías · FISC');

INSERT INTO materia (id, nombre, descripcion) VALUES
(1, 'Cálculo I',       'Límites, derivadas e integrales básicas.'),
(2, 'Física II',       'Electricidad y magnetismo.'),
(3, 'Programación',    'Fundamentos de programación y estructuras de control.'),
(4, 'Química General', 'Estequiometría, enlaces y soluciones.'),
(5, 'Estadística',     'Estadística descriptiva y probabilidad.');

INSERT INTO recinto (id, nombre, tipo) VALUES
(1, 'Edificio 3 · Aula 3-201',   'Presencial'),
(2, 'Edificio 1 · Biblioteca',   'Presencial'),
(3, 'Virtual (Microsoft Teams)', 'Virtual');

INSERT INTO tutor_materia (tutor_id, materia_id) VALUES
(3, 1), (3, 3), (3, 5),
(5, 2),
(7, 1), (7, 2), (7, 4);

INSERT INTO tutoria (id, tutor_id, materia_id, recinto_id, modalidad, fecha, hora_inicio, hora_fin, cupo) VALUES
(101, 3, 1, 1, 'Presencial', CURDATE() + INTERVAL 2 DAY, '10:00', '11:00', 3),
(102, 5, 2, 3, 'Virtual',    CURDATE() + INTERVAL 3 DAY, '14:00', '15:00', 4),
(103, 3, 3, 3, 'Virtual',    CURDATE() + INTERVAL 4 DAY, '09:00', '10:00', 2),
(104, 7, 4, 2, 'Presencial', CURDATE() + INTERVAL 4 DAY, '09:00', '10:00', 3),
(105, 7, 2, 1, 'Presencial', CURDATE() + INTERVAL 5 DAY, '16:00', '17:00', 1),
(106, 3, 5, 3, 'Virtual',    CURDATE() + INTERVAL 1 DAY, '08:00', '09:00', 3),
(107, 7, 1, 3, 'Virtual',    CURDATE() + INTERVAL 6 DAY, '11:00', '12:00', 3),
(108, 3, 1, 2, 'Presencial', CURDATE() + INTERVAL 8 DAY, '15:00', '16:00', 4),
(90,  3, 1, 2, 'Presencial', CURDATE() - INTERVAL 12 DAY, '11:00', '12:00', 3),
(91,  3, 3, 3, 'Virtual',    CURDATE() - INTERVAL 8 DAY,  '15:00', '16:00', 3),
(92,  7, 4, 1, 'Presencial', CURDATE() - INTERVAL 5 DAY,  '10:00', '11:00', 3),
(93,  3, 5, 3, 'Virtual',    CURDATE() - INTERVAL 1 DAY,  '17:00', '18:00', 3);

INSERT INTO solicitud (id, tutoria_id, estudiante_id, tutor_id, estado, mensaje, motivo, asistencia, tema, observaciones, valoracion, comentario, creada_en) VALUES
(201, 103, 4, 3, 'pendiente',  'Me cuesta entender los ciclos anidados.', NULL, NULL, NULL, NULL, NULL, NULL, NOW() - INTERVAL 1 DAY),
(202, 101, 4, 3, 'confirmada', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NOW() - INTERVAL 2 DAY),
(203, 106, 4, 3, 'confirmada', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NOW() - INTERVAL 3 DAY),
(204, 107, 8, 7, 'pendiente',  NULL, NULL, NULL, NULL, NULL, NULL, NULL, NOW() - INTERVAL 1 DAY),
(205, 90,  4, 3, 'realizada',  NULL, NULL, 'asistio', 'Límites y continuidad', NULL, 5, 'Muy clara la explicación.', NOW() - INTERVAL 14 DAY),
(206, 91,  4, 3, 'realizada',  NULL, NULL, 'asistio', 'Arreglos y ciclos', 'Practicar con ejercicios de la guía 3.', NULL, NULL, NOW() - INTERVAL 9 DAY),
(207, 92,  8, 7, 'realizada',  NULL, NULL, 'no_asistio', NULL, 'El estudiante no se presentó.', NULL, NULL, NOW() - INTERVAL 6 DAY),
(208, 91,  8, 3, 'rechazada',  NULL, 'Cupo reservado para el grupo de laboratorio.', NULL, NULL, NULL, NULL, NULL, NOW() - INTERVAL 10 DAY),
(209, 93,  8, 3, 'confirmada', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NOW() - INTERVAL 4 DAY),
(210, 104, 8, 7, 'confirmada', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NOW() - INTERVAL 2 DAY);

INSERT INTO notificacion (usuario_id, mensaje, leida, creada_en) VALUES
(4, 'Tu solicitud de Cálculo I fue aceptada por Juan Castillo.', 0, NOW() - INTERVAL 2 DAY),
(3, 'Nueva solicitud de Ana Morales para Programación.',         0, NOW() - INTERVAL 1 DAY),
(2, 'Hay 1 tutor suspendido con tutorías publicadas (Pedro Saavedra).', 0, NOW() - INTERVAL 1 DAY),
(8, 'Tu solicitud de Química General fue aceptada por Laura Méndez.', 1, NOW() - INTERVAL 2 DAY);

INSERT INTO comunicado (autor_id, titulo, cuerpo, audiencia, creado_en) VALUES
(2, 'Semana de repaso para parciales', 'Del lunes al viernes habrá tutorías extra de Cálculo I y Física II. Revisen la búsqueda para ver los horarios nuevos.', 'todos', NOW() - INTERVAL 3 DAY),
(2, 'Registro de resultados', 'Recuerden registrar la asistencia y el tema de cada sesión el mismo día. Esos datos alimentan el reporte del parcial.', 'tutores', NOW() - INTERVAL 1 DAY);

INSERT INTO evento (id, titulo, descripcion, fecha, hora, lugar, cupo, creado_por) VALUES
(1, 'Taller: técnicas de estudio', 'Taller abierto para mejorar la organización del estudio antes de los parciales.', CURDATE() + INTERVAL 7 DAY, '17:00', 'Edificio 1 · Auditorio', 40, 2),
(2, 'Charla: cómo preparar un parcial de Física', 'Consejos prácticos de los tutores del programa.', CURDATE() + INTERVAL 10 DAY, '12:00', 'Virtual (Microsoft Teams)', 100, 2);

INSERT INTO evento_inscripcion (evento_id, usuario_id) VALUES (1, 8);

INSERT INTO encuesta (id, titulo, descripcion, activa, creada_por) VALUES
(1, 'Satisfacción con las tutorías (semestre)', 'Nos ayuda a ajustar horarios y materias para el próximo periodo.', 1, 2);

INSERT INTO encuesta_pregunta (id, encuesta_id, texto, tipo, orden) VALUES
(1, 1, '¿Qué tan útil fue la tutoría?',            'escala', 1),
(2, 1, '¿El horario se ajustó a tus clases?',      'escala', 2),
(3, 1, 'Comentarios o sugerencias',                'texto',  3);

INSERT INTO encuesta_respuesta (id, encuesta_id, usuario_id) VALUES (1, 1, 8);
INSERT INTO respuesta_detalle (respuesta_id, pregunta_id, valor) VALUES
(1, 1, '4'), (1, 2, '3'), (1, 3, 'Más horarios en la tarde.');

INSERT INTO bitacora (usuario_id, correo, accion, ip, creado_en) VALUES
(1, 'admin@utp.ac.pa', 'Cambió el rol de tutor2@utp.ac.pa a Tutor', '127.0.0.1', NOW() - INTERVAL 3 DAY),
(2, 'coord@utp.ac.pa', 'Aprobó al tutor Juan Castillo',            '127.0.0.1', NOW() - INTERVAL 2 DAY),
(2, 'coord@utp.ac.pa', 'Suspendió al tutor Pedro Saavedra',        '127.0.0.1', NOW() - INTERVAL 1 DAY);
