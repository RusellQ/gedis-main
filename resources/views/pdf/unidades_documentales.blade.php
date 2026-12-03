<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8">
    <title>Unidades documentales</title>
    <style>
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 12px;
            color: #222;
            margin: 0;
            padding: 0;
        }

        .header {
            position: relative;
            border: 2px solid #333;
            padding: 10px 40px;
            margin-bottom: 18px;
            height: 150px;
            text-align: center;
        }

        .logo-left,
        .logo-right {
            position: absolute;
            top: 46px;
            height: 84px;
        }

        .logo-left {
            left: 8px;
            width: 149px;
        }

        .logo-right {
            right: 16px;
            width: 84px;
        }

        h1, h2, h3 { margin: 0; padding: 4px 0; }
        h3 { font-size: 13px; }

        .bloque {
            margin-top: 16px;
            page-break-inside: avoid;
        }

        .vacio {
            margin: 4px 0 0;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 6px;
            table-layout: fixed;
        }

        th, td {
            border: 1px solid #333;
            padding: 6px;
            text-align: left;
            vertical-align: top;
            word-wrap: break-word;
        }

        th { background: #f0f0f0; }

        thead { display: table-header-group; }
    </style>
</head>

<body>
    <div class="header">
        <img src="{{ public_path('assets/images/escudo.png') }}" class="logo-left">
        <img src="{{ public_path('assets/images/gobierno.png') }}" class="logo-right">
        <h1>Gobierno del Estado de Quintana Roo</h1>
        <h2>UNIDADES DOCUMENTALES</h2>
        <h3><strong>Fecha de generación:</strong> {{ \Carbon\Carbon::now()->format('d/m/Y H:i') }}</h3>
        @if($fechaInicio || $fechaFin)
        <p><strong>Reporte filtrado por fechas:</strong>
            @if($fechaInicio)
            {{ \Carbon\Carbon::parse($fechaInicio)->format('d/m/Y') }}
            @endif
            @if($fechaInicio && $fechaFin)
            a
            @endif
            @if($fechaFin)
            {{ \Carbon\Carbon::parse($fechaFin)->format('d/m/Y') }}
            @endif
        </p>
        @endif
    </div>

    @forelse($expedientes as $exp)
    <div class="bloque">
        <h3>{{ $exp->clave ?: 'Sin clave' }} — {{ $exp->nombre ?: 'Sin nombre' }}</h3>
        @if($exp->unidadesDocumentales->isEmpty())
        <p class="vacio">Sin unidades documentales</p>
        @else
        <table>
            <thead>
                <tr>
                    <th style="width: 22%;">Tipo</th>
                    <th style="width: 30%;">Nombre</th>
                    <th>Descripción</th>
                </tr>
            </thead>
            <tbody>
                @foreach($exp->unidadesDocumentales as $unidad)
                <tr>
                    <td>{{ $unidad->tipo ?: '—' }}</td>
                    <td>{{ $unidad->nombre ?: '—' }}</td>
                    <td>{{ $unidad->descripcion ?: '—' }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
        @endif
    </div>
    @empty
    <p>No hay expedientes marcados para este reporte.</p>
    @endforelse
</body>

</html>
