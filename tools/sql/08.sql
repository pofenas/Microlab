-- 08.sql - usuarios: foxpro (FoxPro) -> public
-- Solo usuarios activos; idGrupo NULL; password en MD5

ALTER TABLE public.usuarios
    ALTER COLUMN "idGrupo" DROP NOT NULL;

INSERT INTO public.usuarios (alias, nombre, telefono, empresa, "idGrupo", password)
SELECT
    left(btrim(u.login), 16)                                   AS alias,
    COALESCE(NULLIF(btrim(u.nombre), ''), btrim(u.login))      AS nombre,
    left(COALESCE(NULLIF(btrim(u.telefono1), ''),
                  NULLIF(btrim(u.telefono2), ''),
                  ''), 12)                                     AS telefono,
    ''                                                         AS empresa,
    NULL                                                       AS "idGrupo",
    md5(u.password)                                            AS password
FROM foxpro."usuarios" u
WHERE u.activo = true
ORDER BY u.id;