<?php

namespace App\Services;

class FormalExcelReportExporter
{
    /**
     * Header fill color in ARGB format (light neutral gray #F3F4F6).
     */
    public const string HEADER_FILL_ARGB = 'FFF3F4F6';

    /**
     * Standard thin cell border color in ARGB format (neutral gray #9CA3AF).
     */
    public const string BORDER_COLOR_ARGB = 'FF9CA3AF';

    /**
     * Build a formal corporate-styled XLSX workbook binary for financial donation reports.
     *
     * Styling guarantees:
     * - Data rows have no background fill (fillId=0).
     * - Header row uses light gray fill (#F3F4F6), bold black font, and thin cell borders.
     * - Total row uses bold uppercase label ("TOTAL DANA MASUK") and bold right-aligned numeric amount.
     * - All columns have calculated auto-sized widths.
     * - Zero website brand colors (no Neon Lime, Deep Forest Teal, or Deep Navy).
     *
     * @param  list<array{date: string, transaction_id: string, campaign: string, donor_email: string, amount: float}>  $rows
     */
    public function buildWorkbook(array $rows, float $totalIncome): string
    {
        $headers = [
            'Tanggal (WIB)',
            'ID Transaksi',
            'Nama Campaign',
            'Email Donatur',
            'Nominal (Rp)',
        ];

        $columnWidths = $this->calculateAutoColumnWidths($headers, $rows, $totalIncome);

        $entries = [
            '[Content_Types].xml' => $this->contentTypesXml(),
            '_rels/.rels' => $this->rootRelsXml(),
            'xl/workbook.xml' => $this->workbookXml(),
            'xl/_rels/workbook.xml.rels' => $this->workbookRelsXml(),
            'xl/styles.xml' => $this->stylesXml(),
            'xl/worksheets/sheet1.xml' => $this->worksheetXml($headers, $rows, $totalIncome, $columnWidths),
        ];

        return $this->packZipArchive($entries);
    }

    /**
     * Neutralize spreadsheet formula prefixes (=, +, -, @, tab, CR) on text cells.
     */
    public function sanitizeCellText(string $value): string
    {
        $clean = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $value) ?? '';

        if (preg_match('/^[=+\-@\t\r]/', $clean) === 1) {
            return "'".$clean;
        }

        return $clean;
    }

    /**
     * Compute auto-sized column widths based on the longest content in each column.
     *
     * @param  list<string>  $headers
     * @param  list<array{date: string, transaction_id: string, campaign: string, donor_email: string, amount: float}>  $rows
     * @return array<int, float>
     */
    private function calculateAutoColumnWidths(array $headers, array $rows, float $totalIncome): array
    {
        $maxLengths = [
            1 => mb_strlen($headers[0]),
            2 => mb_strlen($headers[1]),
            3 => mb_strlen($headers[2]),
            4 => max(mb_strlen($headers[3]), mb_strlen('TOTAL DANA MASUK')),
            5 => max(mb_strlen($headers[4]), mb_strlen('Rp '.number_format($totalIncome, 0, ',', '.'))),
        ];

        foreach ($rows as $row) {
            $maxLengths[1] = max($maxLengths[1], mb_strlen($row['date']));
            $maxLengths[2] = max($maxLengths[2], mb_strlen($row['transaction_id']));
            $maxLengths[3] = max($maxLengths[3], mb_strlen($row['campaign']));
            $maxLengths[4] = max($maxLengths[4], mb_strlen($row['donor_email']));
            $maxLengths[5] = max($maxLengths[5], mb_strlen('Rp '.number_format($row['amount'], 0, ',', '.')));
        }

        $widths = [];

        foreach ($maxLengths as $colIndex => $length) {
            $widths[$colIndex] = (float) min(60, max(14, $length + 5));
        }

        return $widths;
    }

    /**
     * Build the worksheet XML with auto-sized columns, formal header, uncolored data rows, and bold total row.
     *
     * @param  list<string>  $headers
     * @param  list<array{date: string, transaction_id: string, campaign: string, donor_email: string, amount: float}>  $rows
     * @param  array<int, float>  $columnWidths
     */
    private function worksheetXml(array $headers, array $rows, float $totalIncome, array $columnWidths): string
    {
        $colsXml = '<cols>';

        foreach ($columnWidths as $colIndex => $width) {
            $formattedWidth = number_format($width, 2, '.', '');
            $colsXml .= sprintf(
                '<col min="%d" max="%d" width="%s" bestFit="1" customWidth="1"/>',
                $colIndex,
                $colIndex,
                $formattedWidth,
            );
        }

        $colsXml .= '</cols>';

        $sheetRows = [];

        // Row 1: Formal Header Row (light gray #F3F4F6 fill, bold black font, thin borders)
        $sheetRows[] = '<row r="1" ht="24" customHeight="1">'
            .$this->inlineStringCell('A1', $headers[0], 1)
            .$this->inlineStringCell('B1', $headers[1], 1)
            .$this->inlineStringCell('C1', $headers[2], 1)
            .$this->inlineStringCell('D1', $headers[3], 1)
            .$this->inlineStringCell('E1', $headers[4], 2)
            .'</row>';

        // Row 2..N: Uncolored Data Rows (no background fill, thin borders)
        $rowNumber = 2;

        foreach ($rows as $row) {
            $sheetRows[] = '<row r="'.$rowNumber.'">'
                .$this->inlineStringCell('A'.$rowNumber, $this->sanitizeCellText($row['date']), 3)
                .$this->inlineStringCell('B'.$rowNumber, $this->sanitizeCellText($row['transaction_id']), 3)
                .$this->inlineStringCell('C'.$rowNumber, $this->sanitizeCellText($row['campaign']), 3)
                .$this->inlineStringCell('D'.$rowNumber, $this->sanitizeCellText($row['donor_email']), 3)
                .$this->numericCell('E'.$rowNumber, $row['amount'], 4)
                .'</row>';
            $rowNumber++;
        }

        // Final Row: Bold Uppercase Total Dana Masuk with right-aligned amount
        $sheetRows[] = '<row r="'.$rowNumber.'" ht="22" customHeight="1">'
            .$this->emptyStyledCell('A'.$rowNumber, 3)
            .$this->emptyStyledCell('B'.$rowNumber, 3)
            .$this->emptyStyledCell('C'.$rowNumber, 3)
            .$this->inlineStringCell('D'.$rowNumber, 'TOTAL DANA MASUK', 5)
            .$this->numericCell('E'.$rowNumber, $totalIncome, 6)
            .'</row>';

        $dimension = 'A1:E'.$rowNumber;

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<dimension ref="'.$dimension.'"/>'
            .'<sheetViews><sheetView workbookViewId="0"/></sheetViews>'
            .'<sheetFormatPr defaultRowHeight="19"/>'
            .$colsXml
            .'<sheetData>'.implode('', $sheetRows).'</sheetData>'
            .'</worksheet>';
    }

    /**
     * Build the formal corporate styles.xml (pure black text, #F3F4F6 header fill, thin borders, no fill on data).
     */
    private function stylesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<numFmts count="1">'
            .'<numFmt numFmtId="164" formatCode="&quot;Rp &quot;#,##0"/>'
            .'</numFmts>'
            .'<fonts count="2">'
            .'<font><sz val="11"/><color rgb="FF000000"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="11"/><color rgb="FF000000"/><name val="Calibri"/></font>'
            .'</fonts>'
            .'<fills count="3">'
            .'<fill><patternFill patternType="none"/></fill>'
            .'<fill><patternFill patternType="gray125"/></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="'.self::HEADER_FILL_ARGB.'"/><bgColor indexed="64"/></patternFill></fill>'
            .'</fills>'
            .'<borders count="2">'
            .'<border><left/><right/><top/><bottom/><diagonal/></border>'
            .'<border>'
            .'<left style="thin"><color rgb="'.self::BORDER_COLOR_ARGB.'"/></left>'
            .'<right style="thin"><color rgb="'.self::BORDER_COLOR_ARGB.'"/></right>'
            .'<top style="thin"><color rgb="'.self::BORDER_COLOR_ARGB.'"/></top>'
            .'<bottom style="thin"><color rgb="'.self::BORDER_COLOR_ARGB.'"/></bottom>'
            .'<diagonal/>'
            .'</border>'
            .'</borders>'
            .'<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            .'<cellXfs count="7">'
            .'<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            .'<xf numFmtId="0" fontId="1" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>'
            .'<xf numFmtId="0" fontId="1" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            .'<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>'
            .'<xf numFmtId="164" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            .'<xf numFmtId="0" fontId="1" fillId="0" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            .'<xf numFmtId="164" fontId="1" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            .'</cellXfs>'
            .'</styleSheet>';
    }

    private function contentTypesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            .'<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            .'<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            .'</Types>';
    }

    private function rootRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            .'</Relationships>';
    }

    private function workbookXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .'<sheets><sheet name="Laporan Donasi" sheetId="1" r:id="rId1"/></sheets>'
            .'</workbook>';
    }

    private function workbookRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            .'<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            .'</Relationships>';
    }

    private function inlineStringCell(string $reference, string $value, int $styleIndex): string
    {
        $escaped = htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');

        return '<c r="'.$reference.'" s="'.$styleIndex.'" t="inlineStr"><is><t xml:space="preserve">'.$escaped.'</t></is></c>';
    }

    private function numericCell(string $reference, float $value, int $styleIndex): string
    {
        $formatted = number_format($value, 2, '.', '');

        return '<c r="'.$reference.'" s="'.$styleIndex.'"><v>'.$formatted.'</v></c>';
    }

    private function emptyStyledCell(string $reference, int $styleIndex): string
    {
        return '<c r="'.$reference.'" s="'.$styleIndex.'"/>';
    }

    /**
     * Package XML entries into a standards-compliant ZIP archive (method 0 STORED) without requiring ext-zip.
     *
     * @param  array<string, string>  $entries
     */
    private function packZipArchive(array $entries): string
    {
        $localData = '';
        $centralDirectory = '';
        $offset = 0;
        $entryCount = 0;

        foreach ($entries as $filename => $content) {
            $nameLength = strlen($filename);
            $contentLength = strlen($content);
            $crc = crc32($content);

            // Local file header (PK\x03\x04)
            $localHeader = pack(
                'VvvvvvVVVvv',
                0x04034B50, // signature
                20,         // version needed to extract
                0x0800,     // general purpose bit flag (UTF-8)
                0,          // compression method (0 = stored)
                0,          // last mod file time
                0x21,       // last mod file date
                $crc,       // crc-32
                $contentLength,
                $contentLength,
                $nameLength,
                0,          // extra field length
            );

            $localData .= $localHeader.$filename.$content;

            // Central directory file header (PK\x01\x02)
            $centralHeader = pack(
                'VvvvvvvVVVvvvvvVV',
                0x02014B50, // signature
                20,         // version made by
                20,         // version needed to extract
                0x0800,     // general purpose bit flag (UTF-8)
                0,          // compression method (0 = stored)
                0,          // last mod file time
                0x21,       // last mod file date
                $crc,       // crc-32
                $contentLength,
                $contentLength,
                $nameLength,
                0,          // extra field length
                0,          // file comment length
                0,          // disk number start
                0,          // internal file attributes
                0,          // external file attributes
                $offset,    // relative offset of local header
            );

            $centralDirectory .= $centralHeader.$filename;
            $offset += strlen($localHeader) + $nameLength + $contentLength;
            $entryCount++;
        }

        // End of central directory record (PK\x05\x06)
        $endOfCentralDirectory = pack(
            'VvvvvVVv',
            0x06054B50,               // signature
            0,                        // number of this disk
            0,                        // disk where central directory starts
            $entryCount,              // entries on this disk
            $entryCount,              // total entries
            strlen($centralDirectory),
            $offset,                  // offset of start of central directory
            0,                        // comment length
        );

        return $localData.$centralDirectory.$endOfCentralDirectory;
    }
}
