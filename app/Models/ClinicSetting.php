<?php

namespace App\Models;

use App\Models\Concerns\HasAuditColumns;
use Illuminate\Database\Eloquent\Model;

/**
 * Par clave/valor de la configuración de la clínica. Se lee y escribe a través
 * de App\Support\ClinicSettings, que también registra la auditoría.
 */
class ClinicSetting extends Model
{
    use HasAuditColumns;

    protected $fillable = ['key', 'value'];
}
