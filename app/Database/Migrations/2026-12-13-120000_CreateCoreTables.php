<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateCoreTables extends Migration
   {
    public function up()
       {
        $this->db->query('DROP TABLE IF EXISTS "usuarios" CASCADE');
        $this->db->query('DROP TABLE IF EXISTS "relPG" CASCADE');
        $this->db->query('DROP TABLE IF EXISTS "permisos" CASCADE');
        $this->db->query('DROP TABLE IF EXISTS "grupos" CASCADE');

        $this->db->query('CREATE TABLE "grupos" (
            "idGrupo" serial NOT NULL,
            "nombre" character varying(128) NOT NULL,
            "idPadre" integer,
            CONSTRAINT "pk_grupos" PRIMARY KEY ("idGrupo")
        )');

        $this->db->query('CREATE TABLE "permisos" (
            "idPermiso" serial NOT NULL,
            "permiso" character(20) NOT NULL,
            CONSTRAINT "pk_permisos" PRIMARY KEY ("idPermiso")
        )');

        $this->db->query('CREATE TABLE "relPG" (
            "id" serial NOT NULL,
            "idGrupo" integer NOT NULL,
            "idPermiso" integer NOT NULL,
            CONSTRAINT "pk_relPG" PRIMARY KEY ("id")
        )');

        $this->db->query('CREATE TABLE "usuarios" (
            "idUser" serial NOT NULL,
            "alias" character varying(16) NOT NULL,
            "nombre" character varying(256) NOT NULL,
            "telefono" character varying(12) NOT NULL,
            "empresa" character varying(128) NOT NULL,
            "idGrupo" integer NOT NULL,
            "password" character(32) NOT NULL,
            CONSTRAINT "pk_usuarios" PRIMARY KEY ("idUser")
        )');

        $this->db->query('ALTER TABLE ONLY "grupos"
            ADD CONSTRAINT "grupos_idPadre_fkey"
            FOREIGN KEY ("idPadre") REFERENCES grupos("idGrupo")
            ON UPDATE CASCADE ON DELETE CASCADE');

        $this->db->query('ALTER TABLE ONLY "relPG"
            ADD CONSTRAINT "relPG_idGrupo_foreign"
            FOREIGN KEY ("idGrupo") REFERENCES grupos("idGrupo")
            ON UPDATE CASCADE ON DELETE CASCADE');

        $this->db->query('ALTER TABLE ONLY "relPG"
            ADD CONSTRAINT "relPG_idPermiso_foreign"
            FOREIGN KEY ("idPermiso") REFERENCES permisos("idPermiso")
            ON UPDATE CASCADE ON DELETE CASCADE');

        $this->db->query('ALTER TABLE ONLY "usuarios"
            ADD CONSTRAINT "usuarios_idGrupo_fkey"
            FOREIGN KEY ("idGrupo") REFERENCES grupos("idGrupo")
            ON UPDATE CASCADE ON DELETE CASCADE');
       }

    public function down()
       {
        $this->db->query('DROP TABLE IF EXISTS "usuarios" CASCADE');
        $this->db->query('DROP TABLE IF EXISTS "relPG" CASCADE');
        $this->db->query('DROP TABLE IF EXISTS "permisos" CASCADE');
        $this->db->query('DROP TABLE IF EXISTS "grupos" CASCADE');
       }
   }