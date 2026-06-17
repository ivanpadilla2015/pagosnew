<?php

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\TramitePago;

$t = TramitePago::first();
$path = storage_path('app/test_tramite_' . $t->id . '.docx');

$zip = new ZipArchive();
if ($zip->open($path) === true) {
    $xml = $zip->getFromName('word/document.xml');
    $zip->close();

    // Show table structure with text content
    $dom = new DOMDocument();
    $dom->loadXML($xml);
    $xpath = new DOMXPath($dom);
    $xpath->registerNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');

    $tables = $xpath->query('//w:tbl');
    echo "Found " . $tables->length . " tables\n\n";

    foreach ($tables as $idx => $table) {
        $rows = $xpath->query('.//w:tr', $table);
        echo "=== TABLE $idx ({$rows->length} rows) ===\n";
        foreach ($rows as $rIdx => $row) {
            $cells = $xpath->query('.//w:tc', $row);
            $cellTexts = [];
            foreach ($cells as $cell) {
                $texts = $xpath->query('.//w:t', $cell);
                $cellText = '';
                foreach ($texts as $t) {
                    $cellText .= $t->nodeValue;
                }
                $cellTexts[] = trim($cellText);
            }
            echo "  Row $rIdx: " . implode(' | ', $cellTexts) . "\n";
        }
        echo "\n";
    }
} else {
    echo "Could not open file\n";
}
