<?php

namespace App\Enums;

enum ImportSource: string
{
    case Upload = 'upload';
    case Sample = 'sample';
}
