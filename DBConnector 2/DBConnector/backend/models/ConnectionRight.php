<?php

namespace Storage\DBConnector\backend\models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class ConnectionRight extends Model
{
    use HasFactory;

    protected $table = 'connection_rights';
}
