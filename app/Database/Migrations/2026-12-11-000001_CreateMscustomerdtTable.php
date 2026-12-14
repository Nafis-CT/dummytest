<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateMscustomerdtTable extends Migration
{
    public function up()
    {
        $this->db->query("
            CREATE TABLE public.mscustomerdt (
                id SERIAL NOT NULL,
                headerid int4 NOT NULL,
                address text NOT NULL,
                createdby int4,
                createddate timestamptz DEFAULT now(),
                updatedby int4,
                updateddate timestamptz DEFAULT now(),
                CONSTRAINT mscustomerdt_pkey PRIMARY KEY (id)
            )
        ");
    }

    public function down()
    {
        $this->db->query('DROP TABLE public.mscustomerdt');
    }
}
