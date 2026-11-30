<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Semua tabel di perpus.sql mengisi created_at/updated_at lewat DEFAULT di MySQL,
 * jadi Eloquent tidak perlu mengelola timestamp.
 */
abstract class BaseModel extends Model
{
    public $timestamps = false;
}
