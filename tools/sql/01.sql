-- 01.sql - Esquemas: foxpro (datos crudos) y public (aplicación)

CREATE SCHEMA IF NOT EXISTS foxpro AUTHORIZATION software;
ALTER SCHEMA foxpro OWNER TO software;

CREATE SCHEMA IF NOT EXISTS public AUTHORIZATION software;
ALTER SCHEMA public OWNER TO software;

ALTER ROLE software SET search_path = public;
ALTER DATABASE "Microlab" SET search_path TO public;