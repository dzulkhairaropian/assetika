<?php

namespace App\Helpers;

use Illuminate\Support\Str;

final class AccessLabel
{
    public static function format(string $name): string
    {
        return (string) Str::of($name)->headline()
            ->replaceMatches('/\b(It|Ga|Sla|Kb|Os|Api|Ldap)\b/', fn ($word) => strtoupper($word[0]));
    }
}
