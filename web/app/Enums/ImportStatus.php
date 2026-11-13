<?php

namespace App\Enums;

enum ImportStatus: string
{
    case Succeeded = 'succeeded';
    case Failed = 'failed';
}
