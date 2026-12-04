<?php

namespace App\Exceptions;

use Illuminate\Contracts\Debug\ShouldntReport;
use RuntimeException;

class ConflictException extends RuntimeException implements ShouldntReport
{
    //
}
