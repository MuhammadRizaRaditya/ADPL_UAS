<?php

namespace App\Services;

use RuntimeException;
use ZipArchive;

class XlsxExporter
{
    /** Menghasilkan file .xlsx minimal (satu sheet, sel inline string/angka) tanpa dependency luar. */
    public static function download(string $namaFile, array $headers, array $rows)
    {
        $tmp = tempnam(sys_get_temp_dir(), 'cutiku-xlsx-');
        if ($tmp === false) {
            throw new RuntimeException('Gagal membuat file sementara untuk ekspor Excel.');
        }

        $zip = new ZipArchive;
        if ($zip->open($tmp, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Gagal membuat arsip Excel.');
        }

        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            .'<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            .'</Types>');
        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            .'</Relationships>');
        $zip->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .'<sheets><sheet name="Rekap" sheetId="1" r:id="rId1"/></sheets></workbook>');
        $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            .'</Relationships>');

        $sheet = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>';
        $baris = 1;
        foreach (array_merge([$headers], $rows) as $row) {
            $sheet .= '<row r="'.$baris.'">';
            foreach (array_values($row) as $i => $nilai) {
                $sheet .= self::cell($baris, $i + 1, $nilai);
            }
            $sheet .= '</row>';
            $baris++;
        }
        $sheet .= '</sheetData></worksheet>';
        $zip->addFromString('xl/worksheets/sheet1.xml', $sheet);
        $zip->close();

        return response()->streamDownload(function () use ($tmp) {
            readfile($tmp);
            @unlink($tmp);
        }, $namaFile, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    private static function cell(int $baris, int $kolom, mixed $nilai): string
    {
        $ref = self::kolom($kolom).$baris;
        if (is_int($nilai) || is_float($nilai)) {
            return '<c r="'.$ref.'"><v>'.$nilai.'</v></c>';
        }
        $teks = htmlspecialchars((string) $nilai, ENT_XML1 | ENT_QUOTES, 'UTF-8');

        return '<c r="'.$ref.'" t="inlineStr"><is><t xml:space="preserve">'.$teks.'</t></is></c>';
    }

    private static function kolom(int $nomor): string
    {
        $hasil = '';
        while ($nomor > 0) {
            $nomor--;
            $hasil = chr(65 + ($nomor % 26)).$hasil;
            $nomor = intdiv($nomor, 26);
        }

        return $hasil;
    }
}
