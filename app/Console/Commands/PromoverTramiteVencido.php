<?php

namespace App\Console\Commands;

use App\Services\CicloVitalTramiteService;
use Illuminate\Console\Command;

class PromoverTramiteVencido extends Command
{
    protected $signature = 'expedientes:promover-tramite';

    protected $description = 'Pasa a concentración los expedientes en trámite cuyo plazo de archivo de trámite ya se cumplió';

    public function handle(): int
    {
        $movidos = CicloVitalTramiteService::promoverVencidos();

        $this->info("Expedientes pasados a concentración: {$movidos}");

        return self::SUCCESS;
    }
}
