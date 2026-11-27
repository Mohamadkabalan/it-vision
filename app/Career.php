<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class Career extends Model
{
    /** Positions offered on the careers form (also used to validate submissions). */
    public const POSITIONS = [
        'Sales Manager',
        'Sales',
        'Web Developer',
        'Graphic Designer',
    ];
}
