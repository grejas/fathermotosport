<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WhatsappEnvio extends Model
{
    protected $table = 'whatsapp_envios';

    protected $fillable = ['popup_lead_id', 'campana', 'idioma', 'estado', 'wamid', 'error'];
}
