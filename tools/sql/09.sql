-- 09.sql - Datos de permisos heredados de FoxPro

CREATE OR REPLACE FUNCTION parse_fecha(txt text) RETURNS date
LANGUAGE plpgsql AS $$
DECLARE
    limpio  text;
    formato text;
BEGIN
    limpio := btrim(txt);

    IF limpio IS NULL OR limpio = '' THEN
        RETURN NULL;
    END IF;

    FOREACH formato IN ARRAY ARRAY['DD/MM/YYYY', 'YYYY-MM-DD', 'DD-MM-YYYY']
    LOOP
        BEGIN
            RETURN to_date(limpio, formato);
        EXCEPTION WHEN others THEN
            -- formato no válido: probamos el siguiente
        END;
    END LOOP;

    RETURN NULL;
END;
$$;

INSERT INTO "grupos" ("idGrupo", "nombre", "idPadre") VALUES
(2, 'Externos', NULL),
(3, 'Técnicos', 2),
(4, 'Facultativos', 3),
(1, 'Administradores', 4)
ON CONFLICT ("idGrupo") DO NOTHING;

INSERT INTO "permisos" ("idPermiso", "permiso") VALUES
(1, 'Administrar         '),
(2, 'Configurar          '),
(3, 'Introducir          '),
(4, 'Resultados          '),
(5, 'Validar             ')
ON CONFLICT ("idPermiso") DO NOTHING;

INSERT INTO "relPG" ("id", "idGrupo", "idPermiso") VALUES
(1, 1, 1),
(5, 2, 3),
(6, 4, 2),
(7, 4, 5),
(8, 3, 4)
ON CONFLICT ("id") DO NOTHING;
DROP TABLE IF EXISTS "diapru";
DROP SEQUENCE IF EXISTS diapru_id_seq;
CREATE SEQUENCE diapru_id_seq INCREMENT 1 MINVALUE 1 MAXVALUE 9223372036854775807 CACHE 1;

CREATE TABLE "public"."diapru" (
    "id_diapru" bigint DEFAULT nextval('diapru_id_seq') NOT NULL,
    "resultado" character varying(1024),
    "id_histanal" integer NOT NULL,
    "id_prueba" integer NOT NULL,
    "validada" boolean DEFAULT false NOT NULL,
    CONSTRAINT "diapru_pkey" PRIMARY KEY ("id_diapru")
)
WITH (oids = false);

CREATE INDEX diapru_id_histanal_idx ON public.diapru USING btree (id_histanal);
CREATE INDEX diapru_id_prueba_idx ON public.diapru USING btree (id_prueba);
CREATE INDEX diapru_pendientes_idx ON public.diapru USING btree (id_histanal) WHERE validada = false;

ALTER TABLE ONLY "public"."diapru" ADD CONSTRAINT "diapru_id_histanal_fkey"
    FOREIGN KEY (id_histanal) REFERENCES histanal(id_histanal) NOT DEFERRABLE;

ALTER TABLE ONLY "public"."diapru" ADD CONSTRAINT "diapru_id_prueba_fkey"
    FOREIGN KEY (id_prueba) REFERENCES pruebas(id_prueba) NOT DEFERRABLE;