<?php

declare(strict_types=1);

namespace App\Exceptions;

use Illuminate\Auth\AuthenticationException;

class AccountSuspendedException extends AuthenticationException
{
    public function __construct(string $message = 'Your account has been suspended.')
    {
        parent::__construct($message);
    }
}
