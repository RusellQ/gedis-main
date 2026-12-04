<?php

namespace App\Services;

use App\Models\Expediente;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use InvalidArgumentException;

class CicloVitalConcentracionService
{
    /**
     * Vencimiento de la concentración. Si hay ampliación, esa fecha manda.
     * Si no, es la fecha de ingreso más los años de plazo_ac.
     */
    public static function fechaLimiteConcentracion(Expediente $expediente): ?Carbon
    {
        if (self::tieneAmpliacion($expediente)) {
            return Carbon::parse($expediente->ampliacion_fecha_concentracion)->startOfDay();
        }

        if (!$expediente->fecha_concentracion) {
            return null;
        }

        $expediente->loadMissing('serie');
        $plazo = $expediente->serie?->plazo_ac;

        if ($plazo === null || $plazo === '') {
            return null;
        }

        return Carbon::parse($expediente->fecha_concentracion)->startOfDay()->addYears((int) $plazo);
    }

    public static function plazoCumplido(Expediente $expediente, ?Carbon $hoy = null): bool
    {
        if ($expediente->estado !== 'en_concentracion') {
            return false;
        }

        $limite = self::fechaLimiteConcentracion($expediente);

        return $limite !== null && $limite->lte(self::dia($hoy));
    }

    public static function estaPorVencer(Expediente $expediente, ?Carbon $hoy = null): bool
    {
        if ($expediente->estado !== 'en_concentracion') {
            return false;
        }

        $limite = self::fechaLimiteConcentracion($expediente);
        if (!$limite) {
            return false;
        }

        $dia = self::dia($hoy);

        return $limite->gt($dia)
            && $limite->lte($dia->copy()->addMonths(CicloVitalTramiteService::MESES_AVISO));
    }

    public static function fechaAmpliada(Expediente $expediente, int $anios): ?Carbon
    {
        $limite = self::fechaLimiteConcentracion($expediente);
        if (!$limite || $anios < 1) {
            return null;
        }

        return $limite->copy()->addYears($anios);
    }

    public static function ampliar(Expediente $expediente, int $anios): Expediente
    {
        if ($expediente->estado !== 'en_concentracion') {
            throw new InvalidArgumentException('El expediente no está en concentración.');
        }

        $nueva = self::fechaAmpliada($expediente, $anios);
        if (!$nueva) {
            throw new InvalidArgumentException('No se puede ampliar: falta la fecha de ingreso a concentración o el plazo de la serie.');
        }

        $expediente->ampliacion_fecha_concentracion = $nueva->toDateString();
        $expediente->save();

        return $expediente;
    }

    public static function datosParaApi(Expediente $expediente): array
    {
        $limite = self::fechaLimiteConcentracion($expediente);

        return [
            'fecha_limite_concentracion' => $limite?->toDateString(),
            'concentracion_por_vencer' => self::estaPorVencer($expediente),
            'concentracion_vencida' => self::plazoCumplido($expediente),
        ];
    }

    public static function expedientesPorVencer(int $dependenciaId, int $departamentoId): Collection
    {
        return self::enConcentracion($dependenciaId, $departamentoId)
            ->filter(fn (Expediente $expediente) => self::estaPorVencer($expediente))
            ->each(function (Expediente $expediente) {
                $limite = self::fechaLimiteConcentracion($expediente);
                $expediente->aviso_plazo = 'Vence la concentración: ' . $limite->format('d/m/Y');
            })
            ->values();
    }

    public static function expedientesVencidos(int $dependenciaId, int $departamentoId): Collection
    {
        return self::enConcentracion($dependenciaId, $departamentoId)
            ->filter(fn (Expediente $expediente) => self::plazoCumplido($expediente))
            ->each(function (Expediente $expediente) {
                $limite = self::fechaLimiteConcentracion($expediente);
                $expediente->aviso_plazo = 'La concentración venció: ' . $limite->format('d/m/Y');
            })
            ->values();
    }

    private static function enConcentracion(int $dependenciaId, int $departamentoId): Collection
    {
        return Expediente::query()
            ->with(['serie:id,plazo_ac'])
            ->where('id_dependencia', $dependenciaId)
            ->where('id_departamento', $departamentoId)
            ->where('estado', 'en_concentracion')
            ->where(function ($query) {
                $query->whereNotNull('fecha_concentracion')
                    ->orWhereNotNull('ampliacion_fecha_concentracion');
            })
            ->orderBy('fecha_concentracion')
            ->get();
    }

    private static function tieneAmpliacion(Expediente $expediente): bool
    {
        return $expediente->ampliacion_fecha_concentracion !== null
            && $expediente->ampliacion_fecha_concentracion !== '';
    }

    private static function dia(?Carbon $hoy): Carbon
    {
        return ($hoy ?? Carbon::today())->copy()->startOfDay();
    }
}
