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
        .badge { display: inline-block; padding: 1px 6px; border-radius: 3px; font-size: 8pt; }
        .badge-warning { background-color: #fef3c7; color: #92400e; }
        .badge-danger { background-color: #fee2e2; color: #991b1b; }
        .badge-info { background-color: #dbeafe; color: #1e40af; }
        .totals { margin-top: 20px; border-top: 2px solid #333; padding-top: 10px; }
        .totals table { border: none; }
        .totals td { border: none; font-size: 10pt; font-weight: bold; }
        .footer { margin-top: 30px; text-align: center; font-size: 8pt; color: #999; }
    </style>
</head>
<body>
    <div class="header">
        <h1>{{ $empresa }}</h1>
        <h2>Extrato de marcações</h2>
        <p>
            Funcionário: {{ $user->name }}
            @if($user->cargo)
                · {{ $user->cargo }}
            @endif
            <br>
            Período: {{ \Carbon\Carbon::parse($de)->format('d/m/Y') }} a {{ \Carbon\Carbon::parse($ate)->format('d/m/Y') }}
            <br>
            Emitido em: {{ $dataEmissao }}
        </p>
    </div>

    @if($relatorio->dias->isEmpty())
        <p>Sem marcações neste período.</p>
    @else
        <table>
            <thead>
                <tr>
                    <th>Data</th>
                    <th>Dia</th>
                    <th>Entrada</th>
                    <th>Início pausa</th>
                    <th>Fim pausa</th>
                    <th>Saída</th>
                    <th>Total</th>
                    <th>Estado</th>
                </tr>
            </thead>
            <tbody>
                @foreach($relatorio->dias as $dia)
                    <tr>
                        <td>{{ \Carbon\Carbon::parse($dia->data)->format('d/m/Y') }}</td>
                        <td>{{ \Carbon\Carbon::parse($dia->data)->translatedFormat('D') }}</td>
                        @php
                            $entrada = $dia->marcacoes->firstWhere('tipo', \App\Enums\TipoMarcacao::Entrada);
                            $inicioPausa = $dia->marcacoes->firstWhere('tipo', \App\Enums\TipoMarcacao::InicioPausa);
                            $fimPausa = $dia->marcacoes->firstWhere('tipo', \App\Enums\TipoMarcacao::FimPausa);
                            $saida = $dia->marcacoes->firstWhere('tipo', \App\Enums\TipoMarcacao::Saida);
                        @endphp
                        <td>{{ $entrada ? $entrada->data_hora->timezone('America/Fortaleza')->format('H:i') : '—' }}</td>
                        <td>{{ $inicioPausa ? $inicioPausa->data_hora->timezone('America/Fortaleza')->format('H:i') : '—' }}</td>
                        <td>{{ $fimPausa ? $fimPausa->data_hora->timezone('America/Fortaleza')->format('H:i') : '—' }}</td>
                        <td>{{ $saida ? $saida->data_hora->timezone('America/Fortaleza')->format('H:i') : '—' }}</td>
                        <td>{{ $dia->horasFormatadas() }}</td>
                        <td>
                            @if($dia->editado)<span class="badge badge-warning">Editado</span>@endif
                            @if($dia->inconsistencia)<span class="badge badge-danger">Inconsistência</span>@endif
                            @if($dia->emCurso)<span class="badge badge-info">Em curso</span>@endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div class="totals">
            <table>
                <tr>
                    <td>Dias trabalhados: {{ $relatorio->diasTrabalhados }}</td>
                    <td>Total de horas: {{ $relatorio->totalFormatado() }}</td>
                    <td>Média diária: {{ $relatorio->mediaFormatada() }}</td>
                </tr>
            </table>
        </div>
    @endif

    <div class="footer">
        <p>Documento gerado automaticamente por {{ $empresa }} em {{ $dataEmissao }}</p>
    </div>
</body>
</html>
