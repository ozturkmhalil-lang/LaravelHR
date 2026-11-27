<?php

namespace App\Support;

class DbErrorDetector
{
    public static function isConnectionError(\Throwable $e): bool
    {
        $message = $e->getMessage();

        foreach ([
            'Connection refused',
            'Unknown database',
            'Access denied for user',
            "Can't connect to",
            'No such host is known',
            'SQLSTATE[HY000] [2002]',
            'SQLSTATE[HY000] [1045]',
            'SQLSTATE[HY000] [1049]',
            'SQLSTATE[HY000] [2003]',
        ] as $needle) {
            if (str_contains($message, $needle)) {
                return true;
            }
        }

        return false;
    }
}
