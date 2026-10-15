<?php
namespace App\Models;
use CodeIgniter\Model;

class LokasiModel extends Model
{
    protected $table = 'lokasi';
    protected $allowedFields = ['kota_id', 'nama', 'latitude', 'longitude'];
}