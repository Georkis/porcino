<?php

namespace App\Modules\Dashboard\Services;

use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Generador mínimo de libros XLSX sin dependencias externas.
 *
 * @phpstan-type Columna array{key:string,label:string,tipo?:string}
 * @phpstan-type Seccion array{titulo:string,columnas:array<int,Columna>,filas:array<int,array<string,mixed>>,totales?:array<string,mixed>}
 */
class XlsxWriter
{
    private const NUM_FMT_MONEY = 164;

    private const NUM_FMT_PERCENT = 165;

    private const NUM_FMT_NUMBER = 166;

    /**
     * @param  array<int,string>  $meta
     * @param  array<int,Seccion>  $secciones
     */
    public function descargar(string $nombreArchivo, string $titulo, array $meta, array $secciones): BinaryFileResponse
    {
        $ruta = tempnam(sys_get_temp_dir(), 'granja_xlsx_');

        $zip = new SimpleZip();

        if ($secciones === []) {
            $secciones = [[
                'titulo' => 'Sin datos',
                'columnas' => [['key' => 'mensaje', 'label' => 'Mensaje', 'tipo' => 'texto']],
                'filas' => [['mensaje' => 'No hay información para el período seleccionado.']],
            ]];
        }

        $nombres = $this->nombresHojas($secciones);

        $zip->addFromString('[Content_Types].xml', $this->contentTypes(count($secciones)));
        $zip->addFromString('_rels/.rels', $this->relsRaiz());
        $zip->addFromString('xl/workbook.xml', $this->workbook($nombres));
        $zip->addFromString('xl/_rels/workbook.xml.rels', $this->relsWorkbook(count($secciones)));
        $zip->addFromString('xl/styles.xml', $this->styles());

        foreach ($secciones as $indice => $seccion) {
            $zip->addFromString(
                'xl/worksheets/sheet'.($indice + 1).'.xml',
                $this->hoja($titulo, $meta, $seccion),
            );
        }

        $zip->save($ruta);

        return response()->download($ruta, $nombreArchivo, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    /**
     * @param  array<int,Seccion>  $secciones
     * @return array<int,string>
     */
    private function nombresHojas(array $secciones): array
    {
        $usados = [];
        $nombres = [];

        foreach ($secciones as $seccion) {
            $nombre = preg_replace('/[\\\\\\/\\*\\?\\:\\[\\]]/', ' ', $seccion['titulo'] ?? 'Hoja');
            $nombre = trim(preg_replace('/\\s+/', ' ', (string) $nombre));
            $nombre = mb_substr($nombre !== '' ? $nombre : 'Hoja', 0, 31);

            $base = $nombre;
            $contador = 2;

            while (in_array(mb_strtolower($nombre), $usados, true)) {
                $sufijo = ' ('.$contador.')';
                $nombre = mb_substr($base, 0, 31 - mb_strlen($sufijo)).$sufijo;
                $contador++;
            }

            $usados[] = mb_strtolower($nombre);
            $nombres[] = $nombre;
        }

        return $nombres;
    }

    private function contentTypes(int $cantidadHojas): string
    {
        $hojas = '';

        for ($i = 1; $i <= $cantidadHojas; $i++) {
            $hojas .= '<Override PartName="/xl/worksheets/sheet'.$i.'.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            .'<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            .$hojas
            .'</Types>';
    }

    private function relsRaiz(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            .'</Relationships>';
    }

    /**
     * @param  array<int,string>  $nombres
     */
    private function workbook(array $nombres): string
    {
        $hojas = '';

        foreach ($nombres as $indice => $nombre) {
            $id = $indice + 1;
            $hojas .= '<sheet name="'.$this->xml($nombre).'" sheetId="'.$id.'" r:id="rId'.$id.'"/>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" '
            .'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .'<sheets>'.$hojas.'</sheets>'
            .'</workbook>';
    }

    private function relsWorkbook(int $cantidadHojas): string
    {
        $rels = '';

        for ($i = 1; $i <= $cantidadHojas; $i++) {
            $rels .= '<Relationship Id="rId'.$i.'" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet'.$i.'.xml"/>';
        }

        $rels .= '<Relationship Id="rId'.($cantidadHojas + 1).'" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>';

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'.$rels.'</Relationships>';
    }

    private function styles(): string
    {
        $borde = '<border><left style="thin"><color rgb="FFD1D5DB"/></left><right style="thin"><color rgb="FFD1D5DB"/></right><top style="thin"><color rgb="FFD1D5DB"/></top><bottom style="thin"><color rgb="FFD1D5DB"/></bottom><diagonal/></border>';

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<numFmts count="3">'
            .'<numFmt numFmtId="'.self::NUM_FMT_MONEY.'" formatCode="#,##0.00"/>'
            .'<numFmt numFmtId="'.self::NUM_FMT_PERCENT.'" formatCode="0.00&quot;%&quot;"/>'
            .'<numFmt numFmtId="'.self::NUM_FMT_NUMBER.'" formatCode="#,##0.00"/>'
            .'</numFmts>'
            .'<fonts count="4">'
            .'<font><sz val="11"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="14"/><color rgb="FF14352A"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="11"/><color rgb="FF14352A"/><name val="Calibri"/></font>'
            .'</fonts>'
            .'<fills count="3">'
            .'<fill><patternFill patternType="none"/></fill>'
            .'<fill><patternFill patternType="gray125"/></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FF2F855A"/><bgColor indexed="64"/></patternFill></fill>'
            .'</fills>'
            .'<borders count="2"><border><left/><right/><top/><bottom/><diagonal/></border>'.$borde.'</borders>'
            .'<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            .'<cellXfs count="11">'
            .'<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            .'<xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1"/>'
            .'<xf numFmtId="0" fontId="1" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
            .'<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment vertical="center" wrapText="1"/></xf>'
            .'<xf numFmtId="'.self::NUM_FMT_MONEY.'" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1"/>'
            .'<xf numFmtId="'.self::NUM_FMT_NUMBER.'" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1"/>'
            .'<xf numFmtId="'.self::NUM_FMT_PERCENT.'" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1"/>'
            .'<xf numFmtId="0" fontId="3" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1" applyAlignment="1"><alignment vertical="center" wrapText="1"/></xf>'
            .'<xf numFmtId="'.self::NUM_FMT_MONEY.'" fontId="3" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyBorder="1"/>'
            .'<xf numFmtId="'.self::NUM_FMT_NUMBER.'" fontId="3" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyBorder="1"/>'
            .'<xf numFmtId="'.self::NUM_FMT_PERCENT.'" fontId="3" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyBorder="1"/>'
            .'</cellXfs>'
            .'<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
            .'</styleSheet>';
    }

    /**
     * @param  array<int,string>  $meta
     * @param  Seccion  $seccion
     */
    private function hoja(string $titulo, array $meta, array $seccion): string
    {
        $columnas = $seccion['columnas'] ?? [];
        $filas = $seccion['filas'] ?? [];
        $totales = $seccion['totales'] ?? [];
        $ultimaColumna = $this->letraColumna(max(1, count($columnas)));

        $xmlFilas = '';
        $fila = 1;

        $xmlFilas .= $this->fila($fila, [
            ['valor' => $titulo.' — '.$seccion['titulo'], 'tipo' => 'texto', 'estilo' => 1],
        ]);
        $fila++;

        foreach ($meta as $linea) {
            $xmlFilas .= $this->fila($fila, [
                ['valor' => $linea, 'tipo' => 'texto', 'estilo' => 3],
            ]);
            $fila++;
        }

        $fila++;

        $celdasCabecera = [];
        foreach ($columnas as $columna) {
            $celdasCabecera[] = [
                'valor' => $columna['label'] ?? $columna['key'],
                'tipo' => 'texto',
                'estilo' => 2,
            ];
        }
        $xmlFilas .= $this->fila($fila, $celdasCabecera);
        $filaCabecera = $fila;
        $fila++;

        foreach ($filas as $datosFila) {
            $celdas = [];

            foreach ($columnas as $columna) {
                $celdas[] = [
                    'valor' => $datosFila[$columna['key']] ?? null,
                    'tipo' => $columna['tipo'] ?? 'texto',
                    'estilo' => $this->estiloPara($columna['tipo'] ?? 'texto', false),
                ];
            }

            $xmlFilas .= $this->fila($fila, $celdas);
            $fila++;
        }

        $ultimaFilaDatos = max($filaCabecera, $fila - 1);

        if ($totales !== []) {
            $celdas = [];

            foreach ($columnas as $indice => $columna) {
                $valor = $totales[$columna['key']] ?? null;

                if ($indice === 0 && $valor === null) {
                    $valor = 'Totales';
                }

                $celdas[] = [
                    'valor' => $valor,
                    'tipo' => $columna['tipo'] ?? 'texto',
                    'estilo' => $this->estiloPara($columna['tipo'] ?? 'texto', true),
                ];
            }

            $xmlFilas .= $this->fila($fila, $celdas);
            $fila++;
        }

        $anchos = '';

        foreach ($columnas as $indice => $columna) {
            $maximo = mb_strlen((string) ($columna['label'] ?? $columna['key']));

            foreach ($filas as $datosFila) {
                $maximo = max($maximo, mb_strlen((string) ($datosFila[$columna['key']] ?? '')));
            }

            $ancho = min(55, max(12, $maximo + 4));
            $anchos .= '<col min="'.($indice + 1).'" max="'.($indice + 1).'" width="'.$ancho.'" customWidth="1"/>';
        }

        $autofiltro = count($columnas) > 0
            ? '<autoFilter ref="A'.$filaCabecera.':'.$ultimaColumna.$ultimaFilaDatos.'"/>'
            : '';

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<sheetViews><sheetView workbookViewId="0"><pane ySplit="'.$filaCabecera.'" topLeftCell="A'.($filaCabecera + 1).'" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>'
            .'<cols>'.$anchos.'</cols>'
            .'<sheetData>'.$xmlFilas.'</sheetData>'
            .$autofiltro
            .'</worksheet>';
    }

    private function estiloPara(string $tipo, bool $total): int
    {
        return match ($tipo) {
            'moneda' => $total ? 8 : 4,
            'numero' => $total ? 9 : 5,
            'porcentaje' => $total ? 10 : 6,
            default => $total ? 7 : 3,
        };
    }

    /**
     * @param  array<int,array{valor:mixed,tipo?:string,estilo?:int}>  $celdas
     */
    private function fila(int $numero, array $celdas): string
    {
        $xml = '';

        foreach ($celdas as $indice => $celda) {
            $referencia = $this->letraColumna($indice + 1).$numero;
            $xml .= $this->celda(
                $referencia,
                $celda['valor'] ?? null,
                $celda['tipo'] ?? 'texto',
                $celda['estilo'] ?? 3,
            );
        }

        return '<row r="'.$numero.'">'.$xml.'</row>';
    }

    private function celda(string $referencia, mixed $valor, string $tipo, int $estilo): string
    {
        if ($valor === null || $valor === '') {
            return '';
        }

        if (in_array($tipo, ['moneda', 'numero', 'porcentaje'], true) && is_numeric($valor)) {
            return '<c r="'.$referencia.'" s="'.$estilo.'"><v>'.$this->numero((float) $valor).'</v></c>';
        }

        return '<c r="'.$referencia.'" s="'.$estilo.'" t="inlineStr"><is><t xml:space="preserve">'
            .$this->xml((string) $valor)
            .'</t></is></c>';
    }

    private function letraColumna(int $numero): string
    {
        $letra = '';

        while ($numero > 0) {
            $modulo = ($numero - 1) % 26;
            $letra = chr(65 + $modulo).$letra;
            $numero = intdiv($numero - 1, 26);
        }

        return $letra !== '' ? $letra : 'A';
    }

    private function numero(float $valor): string
    {
        return rtrim(rtrim(number_format($valor, 4, '.', ''), '0'), '.');
    }

    private function xml(string $valor): string
    {
        return htmlspecialchars($valor, ENT_QUOTES | ENT_XML1, 'UTF-8');
    }
}
