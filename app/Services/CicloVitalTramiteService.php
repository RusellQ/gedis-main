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
        $expediente->save();

        return true;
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

        return Expediente::whereIn('id', $ids)->update(['estado' => 'en_concentracion']);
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
