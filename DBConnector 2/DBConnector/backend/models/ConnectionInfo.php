<?php

namespace Storage\DBConnector\backend\models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class ConnectionInfo extends Model
{
    use HasFactory;

    protected $hidden = ['db_password'];
    protected $table = 'connection_infos';
}
