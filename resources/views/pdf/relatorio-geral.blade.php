<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 10pt; color: #333; margin: 15mm; }
        .header { text-align: center; margin-bottom: 20px; border-bottom: 2px solid #333; padding-bottom: 10px; }
        .header h1 { font-size: 14pt; margin-bottom: 4px; }
        .header h2 { font-size: 11pt; font-weight: normal; color: #555; margin-bottom: 8px; }
        .header p { font-size: 9pt; color: #666; line-height: 1.6; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 15px; }
        th, td { border: 1px solid #ddd; padding: 5px 8px; text-align: left; font-size: 9pt; }
        th { background-color: #f3f4f6; font-weight: bold; }
        tr:nth-child(even) td { background-color: #f9fafb; }
        .totals { margin-top: 20px; border-top: 2px solid #333; padding-top: 10px; font-size: 10pt; }
        .footer { margin-top: 30px; text-align: center; font-size: 8pt; color: #999; }
    </style>
</head>
<body>
    <div class="header">
        <h1>{{ $empresa }}</h1>
        <h2>Relatório geral de marcações</h2>
        <p>
            Período: {{ \Carbon\Carbon::parse($de)->format('d/m/Y') }} a {{ \Carbon\Carbon::parse($ate)->format('d/m/Y') }}
            <br>
            Emitido em: {{ $dataEmissao }}
        </p>
    </div>

    @if($linhas->isEmpty())
        <p>Sem dados neste período.</p>
    @else
        <table>
            <thead>
                <tr>
                    <th>Funcionário</th>
                    <th>Cargo</th>
                    <th>Dias trabalhados</th>
                    <th>Total horas</th>
                    <th>Média diária</th>
                    <th>Inconsistências</th>
                </tr>
            </thead>
            <tbody>
                @foreach($linhas as $linha)
                    <tr>
                        <td>{{ $linha->nome }}</td>
                        <td>{{ $linha->cargo ?? '—' }}</td>
                        <td>{{ $linha->diasLabel() }}</td>
                        <td>{{ $linha->totalFormatado() }}</td>
                        <td>{{ $linha->mediaFormatada() }}</td>
                        <td>{{ $linha->inconsistenciasLabel() }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        @php
            $totalFuncionarios = $linhas->count();
            $totalDias = $linhas->sum(fn ($l) => $l->diasTrabalhados);
            $totalSegundos = $linhas->sum(fn ($l) => $l->totalHorasSegundos);
            $horas = intdiv($totalSegundos, 3600);
            $minutos = intdiv($totalSegundos % 3600, 60);
        @endphp
        <div class="totals">
            <p>Total: {{ $totalFuncionarios }} {{ $totalFuncionarios === 1 ? 'funcionário' : 'funcionários' }} · {{ $totalDias }} dias · {{ sprintf('%dh %02dm', $horas, $minutos) }}</p>
        </div>
    @endif

    <div class="footer">
        <p>Documento gerado automaticamente por {{ $empresa }} em {{ $dataEmissao }}</p>
    </div>
</body>
</html>
