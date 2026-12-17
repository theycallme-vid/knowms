<?php

namespace Tests\Unit;

use App\Services\FileImportParser;
use PHPUnit\Framework\TestCase;

class FileImportParserTest extends TestCase
{
    public function test_generate_and_parse_xlsx_preserves_columns_and_skips_empty_rows(): void
    {
        $path = FileImportParser::generateXlsx(
            ['No', 'Pertanyaan', 'Jawaban', 'Kata Kunci'],
            [
                ['1', 'Apa itu KRS?', 'Kartu Rencana Studi', 'KRS'],
                ['', '', '', ''],
                ['2', 'Apa itu KHS?', '', 'KHS'],
            ],
            'FAQ'
        );

        try {
            $rows = FileImportParser::parseRows($path, 'xlsx');
            $this->assertCount(3, $rows); // header + 2 baris terisi
            $this->assertSame(['No', 'Pertanyaan', 'Jawaban', 'Kata Kunci'], $rows[0]);
            $this->assertSame(['2', 'Apa itu KHS?', '', 'KHS'], $rows[2]);
        } finally {
            @unlink($path);
        }
    }

    public function test_parse_csv_auto_detects_semicolon_and_strips_utf8_bom(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'kms_csv_');
        file_put_contents($path, "\xEF\xBB\xBFPertanyaan;Jawaban;Kata Kunci\nCara cuti?;Ajukan online;Cuti Akademik\n");

        try {
            $rows = FileImportParser::parseRows($path, 'csv');
            $this->assertCount(2, $rows);
            $this->assertSame(['Pertanyaan', 'Jawaban', 'Kata Kunci'], $rows[0]);
            $this->assertSame(['Cara cuti?', 'Ajukan online', 'Cuti Akademik'], $rows[1]);
        } finally {
            @unlink($path);
        }
    }

    public function test_map_rows_to_keywords_skips_uppercase_no_header_and_deduplicates(): void
    {
        $keywords = FileImportParser::mapRowsToKeywords([
            ['No.', 'Item'],
            ['1', 'KRS, krs, Beasiswa'],
            ['2', 'Wisuda; BEASISWA'],
        ]);

        $this->assertSame(['KRS', 'Beasiswa', 'Wisuda'], $keywords);
    }

    public function test_map_rows_to_sumber_pustaka_handles_leading_number_and_validation(): void
    {
        $sources = FileImportParser::mapRowsToSumberPustaka([
            ['No', 'Judul Tautan', 'Tautan'],
            ['1', 'Pedoman Akademik', 'https://example.com/pedoman'],
            ['2', 'Tanpa Link', ''],
        ]);

        $this->assertCount(2, $sources);
        $this->assertTrue($sources[0]['is_valid']);
        $this->assertSame('Pedoman Akademik', $sources[0]['judul']);
        $this->assertSame('https://example.com/pedoman', $sources[0]['link']);
        $this->assertFalse($sources[1]['is_valid']);
    }
}
