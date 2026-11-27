-- Opcional: data.php agrega estas columnas automáticamente la primera vez que se abre el calendario.
ALTER TABLE agenda ADD COLUMN tipo   VARCHAR(20)  NOT NULL DEFAULT 'otro' AFTER id_evento;
ALTER TABLE agenda ADD COLUMN titulo VARCHAR(120) NULL AFTER tipo;
UPDATE agenda SET titulo = LEFT(descripcion, 120), descripcion = '' WHERE titulo IS NULL;
