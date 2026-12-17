<?php

namespace App\Services;

use DateTimeInterface;
use DOMDocument;
use InvalidArgumentException;
use OpenSpout\Reader\CSV\Options as CsvOptions;
use OpenSpout\Reader\CSV\Reader as CsvReader;
use OpenSpout\Reader\XLSX\Reader as XlsxReader;

class SpreadsheetImportReader
{
    /**
     * Membaca baris spreadsheet (.xlsx, .xls, .csv) menjadi array 2 dimensi string/mixed.
     *
     * @return array<int, array<int, mixed>>
     */
    public function readRows(string $filePath, string $originalExtension): array
    {
        $ext = strtolower(trim($originalExtension));
        if (! in_array($ext, ['xlsx', 'xls', 'csv'], true)) {
            throw new InvalidArgumentException('Format file tidak didukung. Gunakan file .xlsx, .xls, atau .csv.');
        }

        $head = (string) file_get_contents($filePath, false, null, 0, 512);

        // Jika ekstensi .xlsx atau file memiliki signature ZIP (PK\x03\x04)
        if ($ext === 'xlsx' || str_starts_with($head, "PK\x03\x04")) {
            return $this->readXlsx($filePath);
        }

        if ($ext === 'csv') {
            return $this->readCsv($filePath);
        }

        // Ekstensi .xls: dukung XML Spreadsheet 2003, HTML Table .xls, OLE2 BIFF8 .xls, atau fallback CSV/TSV
        $trimmedHead = ltrim($head);
        if (str_contains($trimmedHead, '<Workbook') || str_contains($trimmedHead, '<ss:Workbook')) {
            return $this->readXmlSpreadsheet2003($filePath);
        }

        if (stripos($trimmedHead, '<table') !== false || stripos($trimmedHead, '<html') !== false) {
            return $this->readHtmlTableXls($filePath);
        }

        if (str_starts_with($head, "\xD0\xCF\x11\xE0\xA1\xB1\x1A\xE1")) {
            return $this->readBiff8Xls($filePath);
        }

        return $this->readCsv($filePath);
    }

    /**
     * @return array<int, array<int, mixed>>
     */
    private function readXlsx(string $filePath): array
    {
        $reader = new XlsxReader();
        $reader->open($filePath);

        $rows = [];
        try {
            foreach ($reader->getSheetIterator() as $sheet) {
                foreach ($sheet->getRowIterator() as $row) {
                    $cells = [];
                    foreach ($row->toArray() as $val) {
                        if ($val instanceof DateTimeInterface) {
                            $cells[] = $val->format('Y-m-d');
                        } else {
                            $cells[] = $val;
                        }
                    }
                    $rows[] = $cells;
                }
                break; // Baca sheet pertama
            }
        } finally {
            $reader->close();
        }

        return $rows;
    }

    /**
     * @return array<int, array<int, mixed>>
     */
    private function readCsv(string $filePath): array
    {
        $rawSample = (string) file_get_contents($filePath, false, null, 0, 4096);
        $rawSample = preg_replace('/^\xEF\xBB\xBF/', '', $rawSample) ?? $rawSample;
        $firstLine = strtok($rawSample, "\r\n") ?: '';

        $delimiter = ',';
        $semicolons = substr_count($firstLine, ';');
        $commas = substr_count($firstLine, ',');
        $tabs = substr_count($firstLine, "\t");

        if ($semicolons > $commas && $semicolons >= $tabs) {
            $delimiter = ';';
        } elseif ($tabs > $commas && $tabs > $semicolons) {
            $delimiter = "\t";
        }

        $options = new CsvOptions(
            FIELD_DELIMITER: $delimiter,
        );

        $reader = new CsvReader($options);
        $reader->open($filePath);

        $rows = [];
        try {
            foreach ($reader->getSheetIterator() as $sheet) {
                foreach ($sheet->getRowIterator() as $row) {
                    $values = $row->toArray();
                    if (isset($values[0]) && is_string($values[0])) {
                        $values[0] = preg_replace('/^\xEF\xBB\xBF/', '', $values[0]) ?? $values[0];
                    }
                    $rows[] = $values;
                }
                break;
            }
        } finally {
            $reader->close();
        }

        return $rows;
    }

    /**
     * @return array<int, array<int, mixed>>
     */
    private function readXmlSpreadsheet2003(string $filePath): array
    {
        $xmlContent = (string) file_get_contents($filePath);
        $dom = new DOMDocument();
        @$dom->loadXML($xmlContent);

        $rows = [];
        foreach ($dom->getElementsByTagName('Row') as $rowNode) {
            $rowValues = [];
            $colIndex = 0;
            foreach ($rowNode->childNodes as $cellNode) {
                if ($cellNode->localName !== 'Cell') {
                    continue;
                }
                $idxAttr = $cellNode->getAttribute('ss:Index') ?: $cellNode->getAttribute('Index');
                if ($idxAttr !== '' && ctype_digit((string) $idxAttr)) {
                    $targetIdx = max(0, ((int) $idxAttr) - 1);
                    while ($colIndex < $targetIdx) {
                        $rowValues[] = '';
                        $colIndex++;
                    }
                }
                $rowValues[] = trim($cellNode->textContent);
                $colIndex++;
            }
            $rows[] = $rowValues;
        }

        return $rows;
    }

    /**
     * @return array<int, array<int, mixed>>
     */
    private function readHtmlTableXls(string $filePath): array
    {
        $html = (string) file_get_contents($filePath);
        $dom = new DOMDocument();
        @$dom->loadHTML($html);

        $rows = [];
        foreach ($dom->getElementsByTagName('tr') as $tr) {
            $cells = [];
            foreach ($tr->childNodes as $td) {
                if (in_array(strtolower((string) $td->nodeName), ['td', 'th'], true)) {
                    $cells[] = trim($td->textContent);
                }
            }
            if ($cells !== []) {
                $rows[] = $cells;
            }
        }

        return $rows;
    }

    /**
     * Pembaca ringan OLE2 / BIFF8 (.xls Excel 97-2003) murni PHP.
     *
     * @return array<int, array<int, mixed>>
     */
    private function readBiff8Xls(string $filePath): array
    {
        $data = (string) file_get_contents($filePath);
        $len = strlen($data);
        if ($len < 512) {
            throw new InvalidArgumentException('File .xls rusak atau tidak lengkap.');
        }

        $sectorShift = unpack('v', substr($data, 30, 2))[1];
        $sectorSize = 1 << $sectorShift;
        $fatSectorsCount = unpack('V', substr($data, 44, 4))[1];
        $dirFirstSector = unpack('V', substr($data, 48, 4))[1];
        $miniCutoff = unpack('V', substr($data, 56, 4))[1];
        $miniFatFirst = unpack('V', substr($data, 60, 4))[1];
        $difatFirst = unpack('V', substr($data, 68, 4))[1];
        $difatCount = unpack('V', substr($data, 72, 4))[1];

        $difat = [];
        for ($i = 0; $i < 109 && count($difat) < $fatSectorsCount; $i++) {
            $sec = unpack('V', substr($data, 76 + ($i * 4), 4))[1];
            if ($sec < 0xFFFFFFFC) {
                $difat[] = $sec;
            }
        }

        $currDifat = $difatFirst;
        for ($d = 0; $d < $difatCount && $currDifat < 0xFFFFFFFC; $d++) {
            $pos = 512 + ($currDifat * $sectorSize);
            $entries = ($sectorSize / 4) - 1;
            for ($i = 0; $i < $entries && count($difat) < $fatSectorsCount; $i++) {
                $sec = unpack('V', substr($data, $pos + ($i * 4), 4))[1];
                if ($sec < 0xFFFFFFFC) {
                    $difat[] = $sec;
                }
            }
            $currDifat = unpack('V', substr($data, $pos + ($entries * 4), 4))[1];
        }

        $fat = [];
        foreach ($difat as $sec) {
            $pos = 512 + ($sec * $sectorSize);
            if ($pos + $sectorSize <= $len) {
                $vals = unpack('V*', substr($data, $pos, $sectorSize));
                foreach ($vals as $v) {
                    $fat[] = $v;
                }
            }
        }

        $readChain = function (int $startSec) use ($data, $sectorSize, $fat, $len): string {
            $out = '';
            $sec = $startSec;
            $guard = 0;
            while ($sec < 0xFFFFFFFC && isset($fat[$sec]) && $guard < 200000) {
                $pos = 512 + ($sec * $sectorSize);
                if ($pos + $sectorSize > $len) {
                    break;
                }
                $out .= substr($data, $pos, $sectorSize);
                $sec = $fat[$sec];
                $guard++;
            }

            return $out;
        };

        $dirStream = $readChain($dirFirstSector);
        $dirLen = strlen($dirStream);
        $workbookStart = null;
        $workbookSize = 0;
        $rootStart = null;

        for ($offset = 0; $offset + 128 <= $dirLen; $offset += 128) {
            $nameLen = unpack('v', substr($dirStream, $offset + 64, 2))[1];
            if ($nameLen <= 2) {
                continue;
            }
            $rawName = substr($dirStream, $offset, $nameLen - 2);
            $name = @mb_convert_encoding($rawName, 'UTF-8', 'UTF-16LE');
            $type = ord($dirStream[$offset + 66]);
            $startSec = unpack('V', substr($dirStream, $offset + 116, 4))[1];
            $size = unpack('V', substr($dirStream, $offset + 120, 4))[1];

            if ($type === 5) {
                $rootStart = $startSec;
            } elseif (in_array(strtolower((string) $name), ['workbook', 'book'], true)) {
                $workbookStart = $startSec;
                $workbookSize = $size;
            }
        }

        if ($workbookStart === null) {
            throw new InvalidArgumentException('Stream Workbook tidak ditemukan di dalam file .xls.');
        }

        if ($workbookSize < $miniCutoff && $rootStart !== null && $miniFatFirst < 0xFFFFFFFC) {
            $miniStream = $readChain($rootStart);
            $miniFatRaw = $readChain($miniFatFirst);
            $miniFat = array_values(unpack('V*', $miniFatRaw));
            $wb = '';
            $sec = $workbookStart;
            $guard = 0;
            while ($sec < 0xFFFFFFFC && isset($miniFat[$sec]) && $guard < 200000) {
                $wb .= substr($miniStream, $sec * 64, 64);
                $sec = $miniFat[$sec];
                $guard++;
            }
            $stream = substr($wb, 0, $workbookSize);
        } else {
            $stream = substr($readChain($workbookStart), 0, $workbookSize);
        }

        return $this->parseBiff8WorkbookStream($stream);
    }

    /**
     * @return array<int, array<int, mixed>>
     */
    private function parseBiff8WorkbookStream(string $stream): array
    {
        $sLen = strlen($stream);
        $pos = 0;
        $sst = [];
        $grid = [];
        $bofDepth = 0;
        $inFirstSheet = false;
        $firstSheetDone = false;

        while ($pos + 4 <= $sLen) {
            $recType = unpack('v', substr($stream, $pos, 2))[1];
            $recLen = unpack('v', substr($stream, $pos + 2, 2))[1];
            $recData = substr($stream, $pos + 4, $recLen);
            $pos += 4 + $recLen;

            if ($recType === 0x0809) { // BOF
                $bofDepth++;
                $subType = $recLen >= 4 ? unpack('v', substr($recData, 2, 2))[1] : 0;
                if ($subType === 0x0010 && ! $firstSheetDone) {
                    $inFirstSheet = true;
                }
                continue;
            }

            if ($recType === 0x000A) { // EOF
                if ($inFirstSheet) {
                    $inFirstSheet = false;
                    $firstSheetDone = true;
                }
                $bofDepth = max(0, $bofDepth - 1);
                continue;
            }

            if ($recType === 0x00FC) { // SST (Shared String Table)
                $chunks = [$recData];
                while ($pos + 4 <= $sLen && unpack('v', substr($stream, $pos, 2))[1] === 0x003C) {
                    $cLen = unpack('v', substr($stream, $pos + 2, 2))[1];
                    $chunks[] = substr($stream, $pos + 4, $cLen);
                    $pos += 4 + $cLen;
                }
                $sst = $this->parseBiff8Sst($chunks);
                continue;
            }

            if (! $inFirstSheet) {
                continue;
            }

            if ($recType === 0x00FD && $recLen >= 10) { // LABELSST
                $r = unpack('v', substr($recData, 0, 2))[1];
                $c = unpack('v', substr($recData, 2, 2))[1];
                $idx = unpack('V', substr($recData, 6, 4))[1];
                $grid[$r][$c] = $sst[$idx] ?? '';
            } elseif ($recType === 0x0204 && $recLen >= 8) { // LABEL
                $r = unpack('v', substr($recData, 0, 2))[1];
                $c = unpack('v', substr($recData, 2, 2))[1];
                $grid[$r][$c] = $this->decodeBiff8ShortOrLongString(substr($recData, 6));
            } elseif ($recType === 0x0203 && $recLen >= 14) { // NUMBER
                $r = unpack('v', substr($recData, 0, 2))[1];
                $c = unpack('v', substr($recData, 2, 2))[1];
                $num = unpack('d', substr($recData, 6, 8))[1];
                $grid[$r][$c] = $this->formatNumericCell($num);
            } elseif ($recType === 0x027E && $recLen >= 10) { // RK
                $r = unpack('v', substr($recData, 0, 2))[1];
                $c = unpack('v', substr($recData, 2, 2))[1];
                $rk = unpack('V', substr($recData, 6, 4))[1];
                $grid[$r][$c] = $this->formatNumericCell($this->decodeRk($rk));
            } elseif ($recType === 0x00BD && $recLen >= 6) { // MULRK
                $r = unpack('v', substr($recData, 0, 2))[1];
                $firstCol = unpack('v', substr($recData, 2, 2))[1];
                $lastCol = unpack('v', substr($recData, $recLen - 2, 2))[1];
                $off = 4;
                for ($c = $firstCol; $c <= $lastCol && $off + 6 <= $recLen - 2; $c++) {
                    $rk = unpack('V', substr($recData, $off + 2, 4))[1];
                    $grid[$r][$c] = $this->formatNumericCell($this->decodeRk($rk));
                    $off += 6;
                }
            }
        }

        if ($grid === []) {
            return [];
        }

        ksort($grid);
        $rows = [];
        foreach ($grid as $cols) {
            if ($cols === []) {
                continue;
            }
            $maxCol = max(array_keys($cols));
            $rowArr = [];
            for ($c = 0; $c <= $maxCol; $c++) {
                $rowArr[] = $cols[$c] ?? '';
            }
            $rows[] = $rowArr;
        }

        return $rows;
    }

    /**
     * @param  array<int, string>  $chunks
     * @return array<int, string>
     */
    private function parseBiff8Sst(array $chunks): array
    {
        if ($chunks === [] || strlen($chunks[0]) < 8) {
            return [];
        }

        $uniqueCount = unpack('V', substr($chunks[0], 4, 4))[1];
        $chunkIdx = 0;
        $off = 8;

        $ensure = function (int $need) use (&$chunks, &$chunkIdx, &$off): bool {
            while ($chunkIdx < count($chunks) && strlen($chunks[$chunkIdx]) - $off < $need) {
                if (strlen($chunks[$chunkIdx]) - $off === 0 && isset($chunks[$chunkIdx + 1])) {
                    $chunkIdx++;
                    $off = 0;
                } else {
                    return false;
                }
            }

            return $chunkIdx < count($chunks);
        };

        $readBytes = function (int $count) use (&$chunks, &$chunkIdx, &$off): string {
            $res = '';
            while ($count > 0 && $chunkIdx < count($chunks)) {
                $avail = strlen($chunks[$chunkIdx]) - $off;
                if ($avail <= 0) {
                    $chunkIdx++;
                    $off = 0;
                    continue;
                }
                $take = min($count, $avail);
                $res .= substr($chunks[$chunkIdx], $off, $take);
                $off += $take;
                $count -= $take;
            }

            return $res;
        };

        $strings = [];
        for ($i = 0; $i < $uniqueCount; $i++) {
            if (! $ensure(3)) {
                break;
            }
            $charCount = unpack('v', $readBytes(2))[1];
            $flags = ord($readBytes(1));
            $isUtf16 = ($flags & 0x01) !== 0;
            $hasExt = ($flags & 0x04) !== 0;
            $hasRich = ($flags & 0x08) !== 0;

            $richRuns = $hasRich ? unpack('v', $readBytes(2))[1] : 0;
            $extSize = $hasExt ? unpack('V', $readBytes(4))[1] : 0;

            $strOut = '';
            $remaining = $charCount;
            while ($remaining > 0 && $chunkIdx < count($chunks)) {
                $avail = strlen($chunks[$chunkIdx]) - $off;
                if ($avail <= 0) {
                    $chunkIdx++;
                    if (! isset($chunks[$chunkIdx]) || $chunks[$chunkIdx] === '') {
                        break;
                    }
                    $isUtf16 = (ord($chunks[$chunkIdx][0]) & 0x01) !== 0;
                    $off = 1;
                    continue;
                }

                $bytesPerChar = $isUtf16 ? 2 : 1;
                $charsHere = min($remaining, intdiv($avail, $bytesPerChar));
                if ($charsHere <= 0) {
                    break;
                }
                $raw = substr($chunks[$chunkIdx], $off, $charsHere * $bytesPerChar);
                $off += $charsHere * $bytesPerChar;
                $remaining -= $charsHere;

                $strOut .= $isUtf16
                    ? @mb_convert_encoding($raw, 'UTF-8', 'UTF-16LE')
                    : @mb_convert_encoding($raw, 'UTF-8', 'ISO-8859-1');
            }

            if ($richRuns > 0) {
                $readBytes($richRuns * 4);
            }
            if ($extSize > 0) {
                $readBytes($extSize);
            }

            $strings[] = $strOut;
        }

        return $strings;
    }

    private function decodeBiff8ShortOrLongString(string $buf): string
    {
        if (strlen($buf) < 3) {
            return '';
        }
        $cch = unpack('v', substr($buf, 0, 2))[1];
        $isUtf16 = (ord($buf[2]) & 0x01) !== 0;
        $raw = substr($buf, 3, $isUtf16 ? $cch * 2 : $cch);

        return $isUtf16
            ? (string) @mb_convert_encoding($raw, 'UTF-8', 'UTF-16LE')
            : (string) @mb_convert_encoding($raw, 'UTF-8', 'ISO-8859-1');
    }

    private function decodeRk(int $rk): float
    {
        $isMul100 = ($rk & 0x01) !== 0;
        $isInt = ($rk & 0x02) !== 0;

        if ($isInt) {
            $signed = ($rk & 0x80000000) ? ($rk - 0x100000000) : $rk;
            $val = (float) ($signed >> 2);
        } else {
            $packed = pack('VV', 0, $rk & 0xFFFFFFFC);
            $val = (float) unpack('d', $packed)[1];
        }

        return $isMul100 ? ($val / 100.0) : $val;
    }

    private function formatNumericCell(float $num): string
    {
        if (floor($num) == $num) {
            return (string) (int) $num;
        }

        return (string) $num;
    }
}
