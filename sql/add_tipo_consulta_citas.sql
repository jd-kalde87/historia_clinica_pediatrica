-- Añade el campo tipo_consulta a la tabla citas para diferenciar Consulta nueva vs Consulta de control.
-- Ejecutar una sola vez en la base de datos (ej. desde phpMyAdmin o línea de comandos).

ALTER TABLE citas 
ADD COLUMN tipo_consulta VARCHAR(20) NOT NULL DEFAULT 'Nueva' 
COMMENT 'Nueva = primera vez / Control = seguimiento'
AFTER notas_secretaria;

-- Valores permitidos: 'Nueva' | 'Control'
-- Opcional: restringir con ENUM o CHECK según tu motor:
-- ALTER TABLE citas MODIFY tipo_consulta ENUM('Nueva','Control') NOT NULL DEFAULT 'Nueva';
