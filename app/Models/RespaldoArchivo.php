<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RespaldoArchivo extends Model
{
    protected $table = 'respaldo_archivos';

    protected $fillable = ['ruta', 'sha1', 'tamano', 'mtime', 'drive_id'];
}
