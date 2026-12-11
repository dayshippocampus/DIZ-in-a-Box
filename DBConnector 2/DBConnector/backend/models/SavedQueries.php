<?php

namespace Storage\DBConnector\backend\models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class SavedQueries extends Model
{
    use HasFactory;

    protected $table = 'saved_queries';
}