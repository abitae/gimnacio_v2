<?php

namespace Tests\Support;

use Database\Seeders\CrmStageSeeder;

final class SeedsCrm
{
    public static function stages(): void
    {
        (new CrmStageSeeder)->run();
    }
}
