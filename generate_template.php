<?php

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use DOMDocument;
use DOMXPath;

$sourcePath = public_path('Formatos/GF-FO-36 tramite-Pago-Anticipo-Parcial-Total-V4.docx');
$destPath = public_path('Formatos/GF-FO-36-Plantilla.docx');
copy($sourcePath, $destPath);

$zip = new \ZipArchive();
$zip->open($destPath);
$xml = $zip->getFromName('word/document.xml');
$zip->close();

$dom = new DOMDocument('1.0', 'UTF-8');
$dom->preserveWhiteSpace = true;
$dom->formatOutput = false;
$dom->loadXML($xml, LIBXML_NOENT | LIBXML_NONET);

$xpath = new DOMXPath($dom);
$xpath->registerNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');

function setCellValue(DOMXPath $xpath, $cell, string $value): void
{
    $paragraphs = $xpath->query('.//w:p', $cell);
    if ($paragraphs->length === 0) return;

    $firstParagraph = $paragraphs->item(0);
    $runs = $xpath->query('.//w:r', $firstParagraph);
    foreach ($runs as $run) {
        $run->parentNode->removeChild($run);
    }

    $run = $firstParagraph->ownerDocument->createElement('w:r');
    $tNode = $run->ownerDocument->createElement('w:t');
    $tNode->setAttribute('xml:space', 'preserve');
    $tNode->nodeValue = $value;
    $run->appendChild($tNode);
    $firstParagraph->appendChild($run);

    for ($i = 1; $i < $paragraphs->length; $i++) {
        $paragraphs->item($i)->parentNode->removeChild($paragraphs->item($i));
    }
}

function getCellText(DOMXPath $xpath, $cell): string
{
    $texts = $xpath->query('.//w:t', $cell);
    $result = '';
    foreach ($texts as $t) {
        $result .= $t->nodeValue;
    }
    return $result;
}

function setLabelValue(DOMXPath $xpath, $table, string $label, string $placeholder): void
{
    $rows = $xpath->query('.//w:tr', $table);
    foreach ($rows as $row) {
        $cells = $xpath->query('.//w:tc', $row);
        if ($cells->length < 2) continue;

        for ($i = 0; $i < $cells->length - 1; $i++) {
            $labelText = getCellText($xpath, $cells->item($i));
            if (str_contains($labelText, $label)) {
                setCellValue($xpath, $cells->item($i + 1), $placeholder);
                return;
            }
        }
    }
}

$tables = $xpath->query('//w:tbl');

// Table 0: Pago
$table0 = $tables->item(0);
setLabelValue($xpath, $table0, 'Fecha trámite de pago', '{{fecha_tramite}}');
setLabelValue($xpath, $table0, 'Valor de pago solicitado', '{{valor_pago_solicitado}}');

$rows0 = $xpath->query('.//w:tr', $table0);
$row0_0 = $rows0->item(0);
$cells0_0 = $xpath->query('.//w:tc', $row0_0);
if ($cells0_0->length >= 4) {
    setCellValue($xpath, $cells0_0->item(3), '{{numero_pago}}');
}

// Table 1: Contrato
$table1 = $tables->item(1);
setLabelValue($xpath, $table1, 'Contrato y/u Orden de Compra', '{{numcontrato}}');
setLabelValue($xpath, $table1, 'Nombre o Razón Social del Contratista', '{{nombre_proveedor}}');
setLabelValue($xpath, $table1, 'Identificación', 'NIT o C.C: {{nit_proveedor}} / SAP (acreedor): {{sape_acreedor}}');
setLabelValue($xpath, $table1, 'Objeto del Contrato', '{{objeto_contrato}}');
setLabelValue($xpath, $table1, 'Orden o Pedido ERP SAP', '{{orden_erp_sap}}');
setLabelValue($xpath, $table1, 'Expediente Orfeo', '{{expediente_orfeo}}');
setLabelValue($xpath, $table1, 'Registro Presupuestal', '{{registro_presupuestal}}');
setLabelValue($xpath, $table1, 'No. Contrato interadministrativo', '{{contrato_interadministrativo}}');
setLabelValue($xpath, $table1, 'Fecha de legalización del contrato', '{{fecha_legalizacion}}');
setLabelValue($xpath, $table1, 'Fecha de finalización del contrato', '{{fecha_finalizacion}}');
setLabelValue($xpath, $table1, 'Porcentaje de ejecución del contrato', '{{porcentaje_ejecucion}}');
setLabelValue($xpath, $table1, 'Novedades del contrato', '{{novedades_contrato}}');

$rows1 = $xpath->query('.//w:tr', $table1);
foreach ($rows1 as $row) {
    $cells = $xpath->query('.//w:tc', $row);
    if ($cells->length < 3) continue;
    
    $cell0Text = getCellText($xpath, $cells->item(0));
    $cell1Text = getCellText($xpath, $cells->item(1));
    
    if (str_contains($cell1Text, 'Valor Inicial del Contrato')) {
        setCellValue($xpath, $cells->item(2), '{{valor_inicial_contrato}}');
    }
    if (str_contains($cell1Text, '+ Valor Adiciones')) {
        setCellValue($xpath, $cells->item(2), '{{valor_adiciones}}');
    }
    if (str_contains($cell1Text, '- Valor Reducciones')) {
        setCellValue($xpath, $cells->item(2), '{{valor_reducciones}}');
    }
    if (str_contains($cell1Text, 'Valor Total del Contrato')) {
        setCellValue($xpath, $cells->item(2), '{{valor_total_contrato}}');
    }
    
    if (str_contains($cell0Text, 'Póliza de cumplimiento') || str_contains($cell0Text, 'Poliza de cumplimiento')) {
        setCellValue($xpath, $cells->item(1), '{{poliza_cumplimiento_numero}}');
        setCellValue($xpath, $cells->item(2), '{{poliza_cumplimiento_valor}}');
        setCellValue($xpath, $cells->item(3), '{{poliza_cumplimiento_inicio}}');
        setCellValue($xpath, $cells->item(4), '{{poliza_cumplimiento_fin}}');
    }
    if (str_contains($cell0Text, 'responsabilidad civil')) {
        setCellValue($xpath, $cells->item(1), '{{poliza_rc_numero}}');
        setCellValue($xpath, $cells->item(2), '{{poliza_rc_valor}}');
        setCellValue($xpath, $cells->item(3), '{{poliza_rc_inicio}}');
        setCellValue($xpath, $cells->item(4), '{{poliza_rc_fin}}');
    }
}

// Table 2: Financieros
$table2 = $tables->item(2);
setLabelValue($xpath, $table2, 'Cuenta Bancaria', '{{cuenta_bancaria_entidad}}');
setLabelValue($xpath, $table2, 'Periodo Salud', '{{periodo_salud}}');
setLabelValue($xpath, $table2, 'Periodo Pensión', '{{periodo_pension}}');

$rows2 = $xpath->query('.//w:tr', $table2);
$row2_1 = $rows2->item(1);
$cells2_1 = $xpath->query('.//w:tc', $row2_1);
if ($cells2_1->length >= 2) {
    setCellValue($xpath, $cells2_1->item(1), '{{numero_cuenta}}');
}

// Table 3: Aprobación
$table3 = $tables->item(3);
$rows3 = $xpath->query('.//w:tr', $table3);
$row3_0 = $rows3->item(0);
$cells3_0 = $xpath->query('.//w:tc', $row3_0);
if ($cells3_0->length >= 2) {
    setCellValue($xpath, $cells3_0->item(1), '{{aprobacion_secop_siif}}');
}

// Table 4: Documentos Soporte
$table4 = $tables->item(4);
$rows4 = $xpath->query('.//w:tr', $table4);
$docIndex = 1;
foreach ($rows4 as $row) {
    $cells = $xpath->query('.//w:tc', $row);
    if ($cells->length < 3) continue;
    
    $cell0Text = getCellText($xpath, $cells->item(0));
    $itemNumber = (int) filter_var($cell0Text, FILTER_SANITIZE_NUMBER_INT);
    
    if ($itemNumber > 0 && $itemNumber <= 6) {
        setCellValue($xpath, $cells->item(2), '{{doc_soporte_fecha_' . $itemNumber . '}}');
        if ($cells->length > 3) {
            setCellValue($xpath, $cells->item(3), '{{doc_soporte_valor_' . $itemNumber . '}}');
        }
        if ($cells->length > 4) {
            setCellValue($xpath, $cells->item(4), '{{doc_soporte_folio_' . $itemNumber . '}}');
        }
    }
}

// Table 5: Documentos Expediente
$table5 = $tables->item(5);
$rows5 = $xpath->query('.//w:tr', $table5);
foreach ($rows5 as $row) {
    $cells = $xpath->query('.//w:tc', $row);
    if ($cells->length < 3) continue;
    
    $cell0Text = getCellText($xpath, $cells->item(0));
    $itemNumber = (int) filter_var($cell0Text, FILTER_SANITIZE_NUMBER_INT);
    
    if ($itemNumber > 0 && $itemNumber <= 12) {
        setCellValue($xpath, $cells->item(2), '{{doc_exp_reposa_' . $itemNumber . '}}');
        if ($cells->length > 3) {
            setCellValue($xpath, $cells->item(3), '{{doc_exp_fecha_' . $itemNumber . '}}');
        }
        if ($cells->length > 4) {
            setCellValue($xpath, $cells->item(4), '{{doc_exp_folio_' . $itemNumber . '}}');
        }
    }
}

// Table 6: Primer pago
$table6 = $tables->item(6);
setLabelValue($xpath, $table6, 'Cargar en la plataforma SECOP II Registro de Identificación Tributaría', '{{cargar_rit_secop}}');
setLabelValue($xpath, $table6, 'Cargar en la plataforma SECOP II Registro Único Tributario', '{{cargar_rut_secop}}');

// Table 7: Firmas
$table7 = $tables->item(7);
$rows7 = $xpath->query('.//w:tr', $table7);
$rowArray = [];
foreach ($rows7 as $row) { $rowArray[] = $row; }

$sections = [
    ['nombre' => '{{responsable_tramite}}', 'cargo' => '{{cargo_responsable}}'],
    ['nombre' => '{{validacion_gestor}}', 'cargo' => '{{cargo_gestor}}'],
    ['nombre' => '{{vb_directivo}}', 'cargo' => '{{cargo_directivo}}'],
];

$sectionIdx = 0;
$skipNext = 0;

foreach ($rowArray as $rIdx => $row) {
    if ($skipNext > 0) { $skipNext--; continue; }
    
    $cells = $xpath->query('.//w:tc', $row);
    if ($cells->length < 2) continue;
    
    $cell1Text = getCellText($xpath, $cells->item(1));
    
    if ($cell1Text === 'Nombre' && $sectionIdx < count($sections)) {
        setCellValue($xpath, $cells->item(1), $sections[$sectionIdx]['nombre']);
        $skipNext = 1;
        
        $nextRow = $rowArray[$rIdx + 1] ?? null;
        if ($nextRow) {
            $nextCells = $xpath->query('.//w:tc', $nextRow);
            if ($nextCells->length >= 2) {
                setCellValue($xpath, $nextCells->item(1), $sections[$sectionIdx]['cargo']);
            }
        }
        $sectionIdx++;
    }
}

$newXml = $dom->saveXML();

$zip2 = new \ZipArchive();
$zip2->open($destPath);
$zip2->deleteName('word/document.xml');
$zip2->addFromString('word/document.xml', $newXml);
$zip2->close();

echo "Template generado: $destPath\n";

// Verify placeholders count
$tempPath = storage_path('app/verify_final.docx');
copy($destPath, $tempPath);
$zip3 = new ZipArchive();
$zip3->open($tempPath);
$xmlVerify = $zip3->getFromName('word/document.xml');
$zip3->close();

$domVerify = new DOMDocument();
$domVerify->loadXML($xmlVerify);
$xpathVerify = new DOMXPath($domVerify);
$xpathVerify->registerNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');

$textNodes = $xpathVerify->query('//w:t');
$count = 0;
$placeholders = [];
foreach ($textNodes as $node) {
    $text = $node->nodeValue;
    if (str_contains($text, '{{')) {
        $count++;
        if (str_contains($text, 'doc_')) {
            $placeholders[] = $text;
        }
    }
}
echo "Total placeholders: $count\n";
echo "Document placeholders:\n";
foreach ($placeholders as $p) {
    echo "  $p\n";
}

unlink($tempPath);
