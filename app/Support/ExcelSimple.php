<?php

namespace App\Support;

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExcelSimple
{
    public static function telecharger(string $fichier, array $feuilles): StreamedResponse
    {
        $classeur = new Spreadsheet();
        $classeur->removeSheetByIndex(0);

        foreach ($feuilles as $i => $f) {
            $feuille = new Worksheet($classeur, mb_substr($f['nom'], 0, 31));
            $classeur->addSheet($feuille, $i);

            $ligne = 1;
            foreach ($f['titres'] as $n => $titre) {
                $feuille->setCellValue("A{$ligne}", $titre);
                $feuille->getStyle("A{$ligne}")->getFont()->setBold($n === 0)->setSize($n === 0 ? 14 : 11);
                $ligne++;
            }
            $ligne++;

            $nbCol = count($f['entetes']);
            $dernierCol = Coordinate::stringFromColumnIndex($nbCol);

            // En-têtes
            $feuille->fromArray($f['entetes'], null, "A{$ligne}");
            $feuille->getStyle("A{$ligne}:{$dernierCol}{$ligne}")->applyFromArray([
                'font' => ['bold' => true],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E8E8E8']],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'wrapText' => true],
                'borders' => ['allBorders' => ['borderStyle' => 'thin']],
            ]);
            $enteteLigne = $ligne;
            $ligne++;

            // Lignes
            $debut = $ligne;
            if (! empty($f['lignes'])) {
                $feuille->fromArray($f['lignes'], null, "A{$ligne}");
                $ligne += count($f['lignes']);
            }
            $fin = $ligne - 1;

            // Totaux
            foreach ($f['totaux'] ?? [] as $tot) {
                $feuille->fromArray($tot, null, "A{$ligne}");
                $feuille->getStyle("A{$ligne}:{$dernierCol}{$ligne}")->getFont()->setBold(true);
                $ligne++;
            }
            $dernierLigne = $ligne - 1;

            if ($dernierLigne >= $debut) {
                $feuille->getStyle("A{$debut}:{$dernierCol}{$dernierLigne}")->getBorders()->getAllBorders()->setBorderStyle('thin');
            }

            foreach ($f['formats'] ?? [] as $col => $format) {
                $lettre = Coordinate::stringFromColumnIndex($col + 1);
                $feuille->getStyle("{$lettre}{$debut}:{$lettre}{$dernierLigne}")->getNumberFormat()->setFormatCode($format);
            }

            for ($c = 1; $c <= $nbCol; $c++) {
                $feuille->getColumnDimensionByColumn($c)->setAutoSize(true);
            }

            $feuille->freezePane('A' . ($enteteLigne + 1));
        }

        $classeur->setActiveSheetIndex(0);

        return response()->streamDownload(function () use ($classeur) {
            (new Xlsx($classeur))->save('php://output');
        }, $fichier, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }
}
