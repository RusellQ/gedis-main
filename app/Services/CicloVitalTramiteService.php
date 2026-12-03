<?php

namespace App\Services;

use App\Models\Expediente;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class CicloVitalTramiteService
{
    public const MESES_AVISO = 6;

    /**
     * Cierre del archivo de trámite: misma fecha de creación, más los años
     * de plazo_at de la serie. El año de creación no se cuenta aparte.
     */
    public static function fechaLimiteTramite(mixed $fechaCreacion, mixed $plazoAt): ?Carbon
    {
        if ($fechaCreacion === null || $fechaCreacion === '') {
            return null;
        }

        if ($plazoAt === null || $plazoAt === '') {
            return null;
        }

        return Carbon::parse($fechaCreacion)->startOfDay()->addYears((int) $plazoAt);
    }

    public static function fechaLimiteDe(Expediente $expediente): ?Carbon
    {
        $expediente->loadMissing('serie');

        return self::fechaLimiteTramite(
            $expediente->fecha_creacion,
            $expediente->serie?->plazo_at
        );
    }

    public static function plazoCumplido(Expediente $expediente, ?Carbon $hoy = null): bool
    {
        if ($expediente->estado !== 'en_tramite') {
            return false;
        }

        $limite = self::fechaLimiteDe($expediente);
        if (!$limite) {
            return false;
        }

        return $limite->lte(self::dia($hoy));
    }

    public static function estaPorVencer(Expediente $expediente, ?Carbon $hoy = null): bool
    {
        if ($expediente->estado !== 'en_tramite') {
            return false;
        }

        $limite = self::fechaLimiteDe($expediente);
        if (!$limite) {
            return false;
        }

        $dia = self::dia($hoy);

        return $limite->gt($dia) && $limite->lte($dia->copy()->addMonths(self::MESES_AVISO));
    }

    /**
     * Si el expediente está en trámite y el plazo ya se cumplió, lo pasa a concentración.
     */
    public static function promoverSiCumplido(Expediente $expediente): bool
    {
        if (!self::plazoCumplido($expediente)) {
            return false;
        }

        $expediente->estado = 'en_concentracion';
        self::asignarFechaConcentracionSiFalta($expediente);
        $expediente->save();

        return true;
    }

    /**
     * Anota el día en que el expediente entra a concentración.
     * Si la fecha ya existe, no la cambia.
     */
    public static function asignarFechaConcentracionSiFalta(Expediente $expediente, ?Carbon $hoy = null): bool
    {
        if ($expediente->estado !== 'en_concentracion' || self::tieneFechaConcentracion($expediente)) {
            return false;
        }

        $expediente->fecha_concentracion = self::dia($hoy)->toDateString();

        return true;
    }

    public static function asegurarFechaConcentracion(Expediente $expediente, ?Carbon $hoy = null): bool
    {
        if (!self::asignarFechaConcentracionSiFalta($expediente, $hoy)) {
            return false;
        }

        $expediente->save();

        return true;
    }

    /**
     * Expedientes que ya estaban en concentración antes de existir la columna.
     * Si el plazo de trámite ya se cumplió, la entrada es esa fecha límite.
     * Si se mandó antes, la entrada es el día en que se registra.
     */
    public static function fechaIngresoYaEnConcentracion(Expediente $expediente, ?Carbon $hoy = null): string
    {
        $dia = self::dia($hoy);
        $limite = self::fechaLimiteDe($expediente);

        if ($limite && $limite->lte($dia)) {
            return $limite->toDateString();
        }

        return $dia->toDateString();
    }

    public static function rellenarFechasConcentracionExistentes(?int $dependenciaId = null, ?int $departamentoId = null): int
    {
        $query = Expediente::query()
            ->with(['serie:id,plazo_at'])
            ->where('estado', 'en_concentracion')
            ->whereNull('fecha_concentracion');

        if ($dependenciaId) {
            $query->where('id_dependencia', $dependenciaId);
        }

        if ($departamentoId) {
            $query->where('id_departamento', $departamentoId);
        }

        $escritas = 0;

        foreach ($query->get() as $expediente) {
            $expediente->fecha_concentracion = self::fechaIngresoYaEnConcentracion($expediente);
            $expediente->save();
            $escritas++;
        }

        return $escritas;
    }

    public static function promoverVencidos(?int $dependenciaId = null, ?int $departamentoId = null): int
    {
        $query = Expediente::query()
            ->select(['id', 'estado', 'fecha_creacion', 'id_serie'])
            ->with(['serie:id,plazo_at'])
            ->where('estado', 'en_tramite')
            ->whereNotNull('fecha_creacion');

        if ($dependenciaId) {
            $query->where('id_dependencia', $dependenciaId);
        }

        if ($departamentoId) {
            $query->where('id_departamento', $departamentoId);
        }

        $ids = [];

        $query->orderBy('id')->chunkById(200, function ($expedientes) use (&$ids) {
            foreach ($expedientes as $expediente) {
                if (self::plazoCumplido($expediente)) {
                    $ids[] = $expediente->id;
                }
            }
        });

        if ($ids === []) {
            return 0;
        }

        $hoy = Carbon::today()->toDateString();

        $sinFecha = Expediente::whereIn('id', $ids)
            ->whereNull('fecha_concentracion')
            ->update([
                'estado' => 'en_concentracion',
                'fecha_concentracion' => $hoy,
            ]);

        $conFecha = Expediente::whereIn('id', $ids)
            ->whereNotNull('fecha_concentracion')
            ->update(['estado' => 'en_concentracion']);

        return $sinFecha + $conFecha;
    }

    private static function tieneFechaConcentracion(Expediente $expediente): bool
    {
        return $expediente->fecha_concentracion !== null && $expediente->fecha_concentracion !== '';
    }

    public static function expedientesPorVencer(int $dependenciaId, int $departamentoId): Collection
    {
        return Expediente::query()
            ->with(['serie:id,plazo_at'])
            ->where('id_dependencia', $dependenciaId)
            ->where('id_departamento', $departamentoId)
            ->where('estado', 'en_tramite')
            ->whereNotNull('fecha_creacion')
            ->orderBy('fecha_creacion')
            ->get()
            ->filter(fn (Expediente $expediente) => self::estaPorVencer($expediente))
            ->each(function (Expediente $expediente) {
                $limite = self::fechaLimiteDe($expediente);
                $expediente->aviso_plazo = 'Vence el trámite: ' . $limite->format('d/m/Y');
            })
            ->values();
    }

    private static function dia(?Carbon $hoy): Carbon
    {
        return ($hoy ?? Carbon::today())->copy()->startOfDay();
    }
}
