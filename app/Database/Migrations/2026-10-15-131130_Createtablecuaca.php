<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateTableCuaca extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'        => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'kota_id'   => ['type' => 'INT', 'unsigned' => true],
            'nama'      => ['type' => 'VARCHAR', 'constraint' => 100],
            'latitude'  => ['type' => 'FLOAT'],
            'longitude' => ['type' => 'FLOAT'],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('kota_id');
        $this->forge->createTable('lokasi');

        $this->forge->addField([
            'id'         => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'lokasi_id'  => ['type' => 'INT', 'unsigned' => true],
            'suhu'       => ['type' => 'FLOAT', 'null' => true],
            'hujan'      => ['type' => 'FLOAT', 'null' => true],
            'waktu'      => ['type' => 'VARCHAR', 'constraint' => 50, 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('cuaca');
    }

    public function down()
    {
        $this->forge->dropTable('cuaca');
        $this->forge->dropTable('lokasi');
    }
}
