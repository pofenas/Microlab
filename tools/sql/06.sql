-- 06.sql - hispru (resultados): foxpro (FoxPro) -> public
-- Solo se migran resultados con analitica y prueba validas

CREATE INDEX IF NOT EXISTS histanal_fecha_fil_idx
    ON public.histanal (fecha, id_filiaciones);
CREATE INDEX IF NOT EXISTS pruebas_copru_desglose_idx
    ON public.pruebas (copru, desglose);

DROP TABLE IF EXISTS public.hispru CASCADE;
DROP SEQUENCE IF EXISTS public.hispru_id_seq;

CREATE SEQUENCE public.hispru_id_seq;

CREATE TABLE public.hispru (
    id_hispru   bigint NOT NULL DEFAULT nextval('public.hispru_id_seq'),
    resultado   character varying(1024),
    id_histanal integer NOT NULL,
    id_prueba   integer NOT NULL,
    CONSTRAINT hispru_pkey PRIMARY KEY (id_hispru, id_histanal),
    CONSTRAINT hispru_id_histanal_fkey FOREIGN KEY (id_histanal)
        REFERENCES public.histanal (id_histanal),
    CONSTRAINT hispru_id_prueba_fkey FOREIGN KEY (id_prueba)
        REFERENCES public.pruebas (id_prueba)
) PARTITION BY RANGE (id_histanal);

-- Particiones de 20.000 analiticas segun id_histanal
DO $$
DECLARE
    v_min integer;
    v_max integer;
    v_lo  integer;
BEGIN
    SELECT MIN(id_histanal), MAX(id_histanal)
      INTO v_min, v_max
      FROM public.histanal;

    v_lo := (v_min / 20000) * 20000;

    WHILE v_lo <= v_max LOOP
        EXECUTE format(
            'CREATE TABLE IF NOT EXISTS public.hispru_p%s '
            'PARTITION OF public.hispru FOR VALUES FROM (%s) TO (%s)',
            v_lo, v_lo, v_lo + 20000);
        v_lo := v_lo + 20000;
    END LOOP;
END;
$$;

-- Carga: INNER JOIN a histanal y a pruebas (descarta huerfanos en ambas)
INSERT INTO public.hispru (id_hispru, resultado, id_histanal, id_prueba)
SELECT
    h.recno,
    h.resultado,
    hh.id_histanal,
    pr.id_prueba
FROM foxpro."hispru" h
JOIN LATERAL (
    SELECT ha.id_histanal
    FROM public.histanal ha
    WHERE ha.fecha = h.fecha
      AND ha.id_filiaciones = h.id_fil
    ORDER BY ha.id_histanal
    LIMIT 1
) hh ON true
JOIN LATERAL (
    SELECT p.id_prueba
    FROM public.pruebas p
    WHERE p.copru = h.copru
      AND p.desglose = h.desglose
    ORDER BY p.id_prueba
    LIMIT 1
) pr ON true;

SELECT setval(
    'public.hispru_id_seq',
    COALESCE((SELECT MAX(id_hispru) FROM public.hispru), 1)
);

CREATE INDEX hispru_id_histanal_idx ON public.hispru (id_histanal);
CREATE INDEX hispru_id_prueba_idx   ON public.hispru (id_prueba);