<?php

namespace LucasDoro\SheetPilot\Tests\Fixtures\Models;

use Illuminate\Database\Eloquent\Model;

class Contact extends Model
{
    protected $fillable = ['name', 'email', 'team_id'];
}
