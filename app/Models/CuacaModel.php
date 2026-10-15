<?php
namespace App\Models;
use CodeIgniter\Model;

class CuacaModel extends Model
{
    protected $table = 'cuaca';
    protected $allowedFields = ['lokasi_id', 'suhu', 'hujan', 'waktu'];
    protected $useTimestamps = true;
    protected $updatedField = '';
}