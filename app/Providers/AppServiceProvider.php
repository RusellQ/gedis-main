<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\View;
use App\Services\CicloVitalConcentracionService;
use App\Services\CicloVitalTramiteService;
use Illuminate\Support\Facades\Auth;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
   
public function boot()
{
    View::composer('*', function ($view) {
        if (!Auth::check()) {
            $view->with('expedientesVencidos', collect())
                 ->with('expedientesPorVencer', collect());
            return;
        }

        $user = Auth::user();

        // Asegurar que el usuario tenga asignación válida
        if (!$user->id_dependencia || !$user->id_departamento) {
            $view->with('expedientesVencidos', collect())
                 ->with('expedientesPorVencer', collect());
            return;
        }

        CicloVitalTramiteService::promoverVencidos(
            (int) $user->id_dependencia,
            (int) $user->id_departamento
        );
        CicloVitalTramiteService::rellenarFechasConcentracionExistentes(
            (int) $user->id_dependencia,
            (int) $user->id_departamento
        );

        $porVencerTramite = CicloVitalTramiteService::expedientesPorVencer(
            (int) $user->id_dependencia,
            (int) $user->id_departamento
        );
        $porVencerConcentracion = CicloVitalConcentracionService::expedientesPorVencer(
            (int) $user->id_dependencia,
            (int) $user->id_departamento
        );
        $vencidosConcentracion = CicloVitalConcentracionService::expedientesVencidos(
            (int) $user->id_dependencia,
            (int) $user->id_departamento
        );

        $view->with('expedientesVencidos', $vencidosConcentracion)
             ->with('expedientesPorVencer', $porVencerTramite->concat($porVencerConcentracion));
    });
}
}
