<?php

namespace App\Services\Exam;

use DOMDocument;
use DOMElement;
use DOMXPath;
use ZipArchive;

class PublicExamRecapTemplateService
{
    private const MASTER_TEMPLATE = 'templates/public-exam/template-rekap-hasil-ujian.xlsx';

    /**
     * @param  array<int, array<int, float|int|string|null>>  $rows
     * @return array{path: string, filename: string}
     */
    public function generate(array $rows): array
    {
        if (! class_exists(ZipArchive::class)) {
            throw new \RuntimeException('PUBLIC_EXAM_RECAP_ZIP_EXTENSION_MISSING');
        }

        $source = resource_path(self::MASTER_TEMPLATE);

        if (! is_file($source)) {
            throw new \RuntimeException('PUBLIC_EXAM_RECAP_TEMPLATE_NOT_FOUND');
        }

        $path = tempnam(sys_get_temp_dir(), 'public-exam-recap-');

        if ($path === false || ! copy($source, $path)) {
            throw new \RuntimeException('PUBLIC_EXAM_RECAP_TEMPLATE_COPY_FAILED');
        }

        $archive = new ZipArchive;

        if ($archive->open($path) !== true) {
            @unlink($path);

            throw new \RuntimeException('PUBLIC_EXAM_RECAP_TEMPLATE_OPEN_FAILED');
        }

        try {
            $worksheet = $archive->getFromName('xl/worksheets/sheet1.xml');

            if ($worksheet === false) {
                throw new \RuntimeException('PUBLIC_EXAM_RECAP_WORKSHEET_NOT_FOUND');
            }

            $archive->addFromString('xl/worksheets/sheet1.xml', $this->writeRows($worksheet, $rows));
        } catch (\Throwable $exception) {
            @unlink($path);

            throw $exception;
        } finally {
            $archive->close();
        }

        return [
            'path' => $path,
            'filename' => 'rekap-hasil-ujian.xlsx',
        ];
    }

    /**
     * @param  array<int, array<int, float|int|string|null>>  $rows
     */
    private function writeRows(string $worksheet, array $rows): string
    {
        $document = new DOMDocument;
        $document->preserveWhiteSpace = true;

        if (! $document->loadXML($worksheet, LIBXML_NONET)) {
            throw new \RuntimeException('PUBLIC_EXAM_RECAP_TEMPLATE_XML_INVALID');
        }

        $xpath = new DOMXPath($document);
        $xpath->registerNamespace('x', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
        $sheetData = $xpath->query('/x:worksheet/x:sheetData')->item(0);
        $rowTemplate = $xpath->query('/x:worksheet/x:sheetData/x:row[@r="2"]')->item(0);

        if (! $sheetData instanceof DOMElement || ! $rowTemplate instanceof DOMElement) {
            throw new \RuntimeException('PUBLIC_EXAM_RECAP_TEMPLATE_ROWS_INVALID');
        }

        $template = $rowTemplate->cloneNode(true);

        while ($sheetData->childNodes->length > 1) {
            $sheetData->removeChild($sheetData->lastChild);
        }

        foreach ($rows as $index => $values) {
            $row = $template->cloneNode(true);

            if (! $row instanceof DOMElement) {
                throw new \RuntimeException('PUBLIC_EXAM_RECAP_TEMPLATE_ROW_COPY_FAILED');
            }

            $this->fillRow($document, $xpath, $row, $index + 2, $values);
            $sheetData->appendChild($row);
        }

        return $document->saveXML() ?: throw new \RuntimeException('PUBLIC_EXAM_RECAP_TEMPLATE_SAVE_FAILED');
    }

    /**
     * @param  array<int, float|int|string|null>  $values
     */
    private function fillRow(DOMDocument $document, DOMXPath $xpath, DOMElement $row, int $rowNumber, array $values): void
    {
        $row->setAttribute('r', (string) $rowNumber);
        $cells = $xpath->query('./x:c', $row);

        foreach ($cells as $index => $cell) {
            if (! $cell instanceof DOMElement) {
                continue;
            }

            $cell->setAttribute('r', $this->columnName($index + 1).$rowNumber);

            while ($cell->firstChild) {
                $cell->removeChild($cell->firstChild);
            }

            $value = $values[$index] ?? null;

            if ($value === null || $value === '') {
                $cell->removeAttribute('t');

                continue;
            }

            $isNumber = is_int($value) || is_float($value);
            $cell->setAttribute('t', $isNumber ? 'n' : 'str');
            $valueNode = $document->createElementNS('http://schemas.openxmlformats.org/spreadsheetml/2006/main', 'v');
            $valueNode->appendChild($document->createTextNode($isNumber ? (string) $value : $this->safeText((string) $value)));
            $cell->appendChild($valueNode);
        }
    }

    private function columnName(int $column): string
    {
        $name = '';

        while ($column > 0) {
            $column--;
            $name = chr(65 + ($column % 26)).$name;
            $column = intdiv($column, 26);
        }

        return $name;
    }

    private function safeText(string $value): string
    {
        return preg_match('/^\s*[=+\-@\t\r\n]/u', $value) ? "'".$value : $value;
    }
}
