-- Datos de prueba de Beaver.
-- Ejecutar DESPUÉS de beaver_db.sql (crea las tablas vacías).
-- Todas las cuentas de prueba tienen la contraseña: Beaver2026!
SET NAMES utf8mb4;

INSERT INTO categorias (id, nombre, descripcion) VALUES
(1, 'Fontanería', 'Fugas, grifos, cisternas y desatascos'),
(2, 'Electricidad', 'Enchufes, iluminación y cuadros eléctricos'),
(3, 'Pintura', 'Paredes, techos y pequeños retoques'),
(4, 'Montaje de muebles', 'Armarios, camas y estanterías');

INSERT INTO usuarios (id, nombre, email, password, telefono, rol, fecha_de_registro) VALUES
(1, 'Administración Beaver', 'admin@beaver.test',  '$2y$10$uiTWsEyLBCbEmYg8JSIpqu6i75BxJrSyeDQmA38vk3pcY5bIz.M2a', NULL,          'admin',       '2026-11-01 10:00:00'),
(2, 'Marta Fontanera',       'marta@beaver.test',  '$2y$10$uiTWsEyLBCbEmYg8JSIpqu6i75BxJrSyeDQmA38vk3pcY5bIz.M2a', '600 111 222', 'profesional', '2026-11-03 09:15:00'),
(3, 'Jordi Electricista',    'jordi@beaver.test',  '$2y$10$uiTWsEyLBCbEmYg8JSIpqu6i75BxJrSyeDQmA38vk3pcY5bIz.M2a', '600 333 444', 'profesional', '2026-11-04 18:40:00'),
(4, 'Pinturas Lucía',        'lucia@beaver.test',  '$2y$10$uiTWsEyLBCbEmYg8JSIpqu6i75BxJrSyeDQmA38vk3pcY5bIz.M2a', '600 555 666', 'profesional', '2026-11-06 12:05:00'),
(5, 'Ana Cliente',           'ana@beaver.test',    '$2y$10$uiTWsEyLBCbEmYg8JSIpqu6i75BxJrSyeDQmA38vk3pcY5bIz.M2a', '611 000 111', 'cliente',     '2026-11-10 20:30:00'),
(6, 'Pedro Cliente',         'pedro@beaver.test',  '$2y$10$uiTWsEyLBCbEmYg8JSIpqu6i75BxJrSyeDQmA38vk3pcY5bIz.M2a', NULL,          'cliente',     '2026-11-12 08:50:00'),
(7, 'Carlos Montajes',       'carlos@beaver.test', '$2y$10$uiTWsEyLBCbEmYg8JSIpqu6i75BxJrSyeDQmA38vk3pcY5bIz.M2a', '600 777 888', 'profesional', '2026-11-08 16:20:00');

INSERT INTO servicios (id, titulo, descripcion, precio, id_categoria, id_usuario, zona) VALUES
(1, 'Reparación de fugas', 'Localizo y reparo fugas en tuberías, grifos y bajantes. Llevo el material habitual.', 45.00, 1, 2, 'Barcelona'),
(2, 'Cambio de cisterna', 'Sustitución de mecanismo o cisterna completa, con retirada de la antigua.', 70.00, 1, 2, 'Barcelona, L''Hospitalet'),
(3, 'Instalación de enchufes', 'Nuevos puntos de luz y enchufes con boletín si hace falta.', 35.00, 2, 3, 'L''Hospitalet'),
(4, 'Revisión de cuadro eléctrico', 'Diagnóstico de saltos del diferencial y cambio de magnetotérmicos.', 60.00, 2, 3, 'Barcelona'),
(5, 'Pintar habitación', 'Pintura plástica de paredes y techo hasta 15 m², muebles protegidos.', 180.00, 3, 4, 'Barcelona, Badalona'),
(6, 'Montaje de armarios', 'Montaje de armarios y camas de cualquier marca, con anclaje a pared.', 40.00, 4, 7, 'Barcelona');

INSERT INTO solicitudes (id, id_servicio, id_cliente, fecha_solicitud, estado, descripcion, direccion) VALUES
(1, 1, 5, '2026-12-01 10:00:00', 'completada',   'Gotea el sifón del fregadero y hay humedad en el mueble de abajo.', 'C/ Mallorca 120, Barcelona'),
(2, 5, 5, '2026-12-05 17:20:00', 'presupuestada','Quiero pintar un dormitorio de unos 12 m² en blanco roto.',       'C/ Mallorca 120, Barcelona'),
(3, 4, 6, '2026-12-09 09:45:00', 'pendiente',    'Salta el diferencial cuando enciendo el horno y la lavadora a la vez.', 'Av. Diagonal 300, Barcelona'),
(4, 2, 6, '2026-12-10 19:10:00', 'aceptada',     'La cisterna no deja de cargar agua y hace ruido toda la noche.',   'Av. Diagonal 300, Barcelona');

INSERT INTO presupuestos (id, id_solicitud, precio_total, fecha_propuesta, estado, incluye) VALUES
(1, 1, 55.00,  '2026-12-02 09:00:00', 'aceptado',  'Mano de obra, desplazamiento y sifón nuevo'),
(2, 2, 210.00, '2027-01-12 09:00:00', 'pendiente', 'Dos manos de pintura, material y protección de suelos'),
(3, 4, 85.00,  '2026-12-15 09:00:00', 'aceptado',  'Mecanismo de doble descarga y mano de obra');

INSERT INTO valoraciones (id, id_solicitud, puntuacion, comentario, fecha) VALUES
(1, 1, 5, 'Vino al día siguiente y cobró exactamente lo acordado. Muy limpia.', '2026-12-03 20:00:00');

-- Cuota mensual (RF13): Marta, Jordi y Lucía al día; Carlos con la cuota vencida,
-- por eso su servicio no sale en la búsqueda.
INSERT INTO suscripciones (id, id_profesional, fecha_inicio, fecha_fin, estado) VALUES
(1, 2, '2026-12-01 00:00:00', '2027-12-31 23:59:59', 'activa'),
(2, 3, '2026-12-01 00:00:00', '2027-12-31 23:59:59', 'activa'),
(3, 4, '2026-12-01 00:00:00', '2027-12-31 23:59:59', 'activa'),
(4, 7, '2026-10-01 00:00:00', '2026-10-31 23:59:59', 'activa');
