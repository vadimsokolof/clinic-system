<?php

namespace App\Support;

class ExcelXml
{
    /**
     * @param  array<int, string>  $headers
     * @param  array<int, array<int, string|null>>  $rows
     */
    public static function stream(string $filename, array $headers, array $rows)
    {
        $callback = static function () use ($headers, $rows) {
            $out = fopen('php://output', 'w');

            $write = static function (string $value) use ($out): void {
                fwrite($out, $value);
            };

            $write('<?xml version="1.0" encoding="UTF-8"?>');
            $write('<?mso-application progid="Excel.Sheet"?>');
            $write('<Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet" xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet">');
            $write('<Worksheet ss:Name="Sheet1"><Table>');

            $write('<Row>');
            foreach ($headers as $header) {
                $write('<Cell><Data ss:Type="String">'.self::escape((string) $header).'</Data></Cell>');
            }
            $write('</Row>');

            foreach ($rows as $row) {
                $write('<Row>');
                foreach ($row as $cell) {
                    $value = $cell === null ? '' : (string) $cell;
                    $write('<Cell><Data ss:Type="String">'.self::escape($value).'</Data></Cell>');
                }
                $write('</Row>');
            }

            $write('</Table></Worksheet></Workbook>');
            fclose($out);
        };

        $safe = preg_replace('/[^A-Za-z0-9_\-\.]+/', '_', $filename);
        $headers = [
            'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$safe.'"',
        ];

        return response()->stream($callback, 200, $headers);
    }

    private static function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_XML1, 'UTF-8');
    }
}
