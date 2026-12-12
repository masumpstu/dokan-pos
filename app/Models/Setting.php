<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;

#[Table('settings', timestamps: false)]
#[Fillable(['shop_id', 'key', 'value'])]
class Setting extends Model {}
