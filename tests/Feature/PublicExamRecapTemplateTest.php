<?php

use App\Services\Exam\PublicExamRecapTemplateService;
use OpenSpout\Reader\XLSX\Reader;

test('the public exam recap template retains its two sheets and formats exported rows', function () {
    $workbook = app(PublicExamRecapTemplateService::class)->generate([array_merge([
        'PESERTA001', 'Nama Peserta', 'Sekolah 1&4 banjarnegara', 'Alamat Contoh',
    ], array_fill(0, 20, null), [75, 'LULUS', 'Catatan mapel', 90, 88.24, 89.12, 'LULUS', 'Catatan praktik'])]);

    try {
        $reader = new Reader;
        $reader->open($workbook['path']);
        $sheets = array_values(iterator_to_array($reader->getSheetIterator()));
        $rows = array_values(iterator_to_array($sheets[0]->getRowIterator()));
        $reader->close();

        expect($workbook['filename'])->toBe('rekap-hasil-ujian.xlsx')
            ->and($sheets)->toHaveCount(2)
            ->and($sheets[0]->getName())->toBe('Rekap Hasil Ujian')
            ->and($sheets[1]->getName())->toBe('Petunjuk Ekspor')
            ->and($rows[1]->toArray())
            ->toMatchArray([0 => 'PESERTA001', 2 => 'Sekolah 1&4 banjarnegara', 24 => 75, 27 => 90, 28 => 88.24, 29 => 89.12, 30 => 'LULUS']);
    } finally {
        @unlink($workbook['path']);
    }
});
