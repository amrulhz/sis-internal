<?php

namespace App\Services\Excel;

use DateTimeImmutable;
use RuntimeException;

/**
 * Pure-PHP OLE2 / BIFF8 (.xls) reader — zero external Composer dependencies.
 *
 * Supports DATEMODE, BOUNDSHEET, SST (+ CONTINUE with mid-string encoding
 * changes), LABELSST, LABEL, RSTRING, NUMBER, RK, MULRK, and BOOLERR records.
 */
class Biff8XlsReader
{
    private const OLE2_SIGNATURE = "\xD0\xCF\x11\xE0\xA1\xB1\x1A\xE1";

    private const FREE_SECTOR = -1;

    private const END_OF_CHAIN = -2;

    /** @var array<int, string> */
    public const REQUIRED_RECOVERY_HEADERS = [
        'id',
        'nia',
        'peserta/name',
        'institusi2/name',
        'tanggal_uji',
        'bidang_uji/name',
        'level',
    ];

    /**
     * @return array{
     *     sheet_name: string,
     *     datemode: int,
     *     headers: array<int, string>,
     *     rows: array<int, array{row_number: int, cells: array<int, mixed>}>
     * }
     */
    public function readSheet(string $path, int $sheetIndex = 0, bool $validateRecoveryHeaders = true): array
    {
        if (! is_file($path) || ! is_readable($path)) {
            throw new RuntimeException("File Excel tidak ditemukan atau tidak dapat dibaca: {$path}");
        }

        $raw = file_get_contents($path);
        if ($raw === false || strlen($raw) < 512) {
            throw new RuntimeException("Gagal membaca isi file Excel: {$path}");
        }

        if (substr($raw, 0, 8) !== self::OLE2_SIGNATURE) {
            throw new RuntimeException('Format file bukan OLE2 / BIFF8 (.xls) yang valid.');
        }

        $workbookStream = $this->extractWorkbookStream($raw);

        $datemode = 0;
        $sst = [];
        $sheets = [];
        $streamLen = strlen($workbookStream);
        $pos = 0;

        while ($pos + 4 <= $streamLen) {
            $meta = unpack('vrid/vrlen', substr($workbookStream, $pos, 4));
            $rid = $meta['rid'];
            $rlen = $meta['rlen'];
            $data = substr($workbookStream, $pos + 4, $rlen);
            $pos += 4 + $rlen;

            if ($rid === 0x0022 && $rlen >= 2) {
                $datemode = unpack('vval', $data)['val'];
            } elseif ($rid === 0x0085 && $rlen >= 8) {
                $bofPos = unpack('Vpos', substr($data, 0, 4))['pos'];
                $nameLen = ord($data[6]);
                $flags = ord($data[7]);
                $rawName = ($flags & 0x01)
                    ? substr($data, 8, $nameLen * 2)
                    : substr($data, 8, $nameLen);
                $sheetName = ($flags & 0x01)
                    ? mb_convert_encoding($rawName, 'UTF-8', 'UTF-16LE')
                    : mb_convert_encoding($rawName, 'UTF-8', 'Windows-1252');
                $sheets[] = ['name' => $sheetName, 'bof' => $bofPos];
            } elseif ($rid === 0x00FC) {
                $chunks = [$data];
                while ($pos + 4 <= $streamLen) {
                    $nextMeta = unpack('vrid/vrlen', substr($workbookStream, $pos, 4));
                    if ($nextMeta['rid'] !== 0x003C) {
                        break;
                    }
                    $chunks[] = substr($workbookStream, $pos + 4, $nextMeta['rlen']);
                    $pos += 4 + $nextMeta['rlen'];
                }
                $sst = $this->parseSst($chunks);
            } elseif ($rid === 0x000A) {
                break;
            }
        }

        if (! isset($sheets[$sheetIndex])) {
            throw new RuntimeException("Sheet index {$sheetIndex} tidak ditemukan di file Excel.");
        }

        $sheet = $sheets[$sheetIndex];
        $grid = $this->parseSheetCells($workbookStream, $sheet['bof'], $sst);

        if (! isset($grid[0])) {
            throw new RuntimeException('Baris header (baris 1) kosong atau tidak ditemukan.');
        }

        $headerRow = $grid[0];
        $maxCol = empty($headerRow) ? -1 : max(array_keys($headerRow));
        $headers = [];
        for ($c = 0; $c <= $maxCol; $c++) {
            $headers[$c] = trim((string) ($headerRow[$c] ?? ''));
        }

        if ($validateRecoveryHeaders) {
            $normalizedHeaders = array_map(
                fn (string $h): string => mb_strtolower(trim($h)),
                $headers,
            );
            $missing = [];
            foreach (self::REQUIRED_RECOVERY_HEADERS as $req) {
                if (! in_array($req, $normalizedHeaders, true)) {
                    $missing[] = $req;
                }
            }
            if ($missing !== []) {
                throw new RuntimeException(
                    'Header wajib tidak ditemukan pada baris 1: '.implode(', ', $missing)
                );
            }
        }

        ksort($grid);
        $rows = [];
        foreach ($grid as $rowIdx => $cells) {
            if ($rowIdx === 0) {
                continue;
            }
            $rows[] = [
                'row_number' => $rowIdx + 1,
                'cells' => $cells,
            ];
        }

        return [
            'sheet_name' => $sheet['name'],
            'datemode' => $datemode,
            'headers' => $headers,
            'rows' => $rows,
        ];
    }

    public static function excelDateToIso(mixed $value, int $datemode = 0): ?string
    {
        if ($value === null || $value === false || $value === '') {
            return null;
        }

        if (is_int($value) || is_float($value)) {
            if ($value <= 1) {
                return null;
            }
            $days = (int) round($value);
            $base = $datemode === 1
                ? new DateTimeImmutable('1904-01-01')
                : new DateTimeImmutable('1899-12-30');

            return $base->modify("+{$days} days")->format('Y-m-d');
        }

        $str = trim((string) $value);
        if ($str === '' || $str === '0') {
            return null;
        }

        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})/', $str, $m)) {
            return checkdate((int) $m[2], (int) $m[3], (int) $m[1])
                ? "{$m[1]}-{$m[2]}-{$m[3]}"
                : null;
        }

        if (preg_match('/^(\d{2})[\/\-](\d{2})[\/\-](\d{4})$/', $str, $m)) {
            return checkdate((int) $m[2], (int) $m[1], (int) $m[3])
                ? "{$m[3]}-{$m[2]}-{$m[1]}"
                : null;
        }

        return null;
    }

    private function extractWorkbookStream(string $raw): string
    {
        $sectorShift = unpack('vval', substr($raw, 30, 2))['val'];
        $sectorSize = 1 << $sectorShift;
        $dirStart = $this->unpackSignedInt32(substr($raw, 48, 4));
        $difatStart = $this->unpackSignedInt32(substr($raw, 68, 4));
        $difatCount = unpack('Vval', substr($raw, 72, 4))['val'];

        $fatSectors = [];
        for ($i = 0; $i < 109; $i++) {
            $sec = $this->unpackSignedInt32(substr($raw, 76 + ($i * 4), 4));
            if ($sec >= 0) {
                $fatSectors[] = $sec;
            }
        }

        $currentDifat = $difatStart;
        $intsPerSector = intdiv($sectorSize, 4);
        for ($d = 0; $d < $difatCount && $currentDifat >= 0; $d++) {
            $offset = ($currentDifat + 1) * $sectorSize;
            $slice = substr($raw, $offset, $sectorSize);
            for ($k = 0; $k < $intsPerSector - 1; $k++) {
                $sec = $this->unpackSignedInt32(substr($slice, $k * 4, 4));
                if ($sec >= 0) {
                    $fatSectors[] = $sec;
                }
            }
            $currentDifat = $this->unpackSignedInt32(substr($slice, ($intsPerSector - 1) * 4, 4));
        }

        $fat = [];
        foreach ($fatSectors as $sec) {
            $offset = ($sec + 1) * $sectorSize;
            $slice = substr($raw, $offset, $sectorSize);
            for ($k = 0; $k < $intsPerSector; $k++) {
                $fat[] = $this->unpackSignedInt32(substr($slice, $k * 4, 4));
            }
        }

        $dirData = $this->readSectorChain($raw, $fat, $dirStart, $sectorSize, null);
        $dirLen = strlen($dirData);

        for ($offset = 0; $offset + 128 <= $dirLen; $offset += 128) {
            $entry = substr($dirData, $offset, 128);
            $nameLen = unpack('vval', substr($entry, 64, 2))['val'];
            if ($nameLen < 2 || $nameLen > 64) {
                continue;
            }
            $name = mb_convert_encoding(substr($entry, 0, $nameLen - 2), 'UTF-8', 'UTF-16LE');
            $entryType = ord($entry[66]);
            $startSec = $this->unpackSignedInt32(substr($entry, 116, 4));
            $size = unpack('Vval', substr($entry, 120, 4))['val'];

            if ($entryType === 2 && ($name === 'Workbook' || $name === 'Book')) {
                return $this->readSectorChain($raw, $fat, $startSec, $sectorSize, $size);
            }
        }

        throw new RuntimeException('Stream Workbook/Book tidak ditemukan dalam file Excel.');
    }

    /**
     * @param  array<int, int>  $fat
     */
    private function readSectorChain(string $raw, array $fat, int $startSec, int $sectorSize, ?int $size): string
    {
        $buffer = '';
        $sec = $startSec;
        $fatCount = count($fat);
        $guard = 0;

        while ($sec >= 0 && $sec < $fatCount && $guard < $fatCount + 1) {
            $offset = ($sec + 1) * $sectorSize;
            $buffer .= substr($raw, $offset, $sectorSize);
            $next = $fat[$sec];
            if ($next === self::END_OF_CHAIN || $next === self::FREE_SECTOR) {
                break;
            }
            $sec = $next;
            $guard++;
        }

        return $size !== null ? substr($buffer, 0, $size) : $buffer;
    }

    /**
     * @param  array<int, string>  $chunks
     * @return array<int, string>
     */
    private function parseSst(array $chunks): array
    {
        $cstUnique = unpack('Vval', substr($chunks[0], 4, 4))['val'];
        $chunkIdx = 0;
        $chunkPos = 8;

        $readBytes = function (int $count) use (&$chunks, &$chunkIdx, &$chunkPos): string {
            $out = '';
            while ($count > 0) {
                if (! isset($chunks[$chunkIdx])) {
                    break;
                }
                $avail = strlen($chunks[$chunkIdx]) - $chunkPos;
                if ($avail <= 0) {
                    $chunkIdx++;
                    $chunkPos = 0;

                    continue;
                }
                $take = min($count, $avail);
                $out .= substr($chunks[$chunkIdx], $chunkPos, $take);
                $chunkPos += $take;
                $count -= $take;
            }

            return $out;
        };

        $strings = [];
        for ($i = 0; $i < $cstUnique; $i++) {
            while (isset($chunks[$chunkIdx]) && $chunkPos >= strlen($chunks[$chunkIdx])) {
                $chunkIdx++;
                $chunkPos = 0;
            }
            if (! isset($chunks[$chunkIdx])) {
                break;
            }

            $cch = unpack('vval', $readBytes(2))['val'];
            $flags = ord($readBytes(1));
            $isUtf16 = (bool) ($flags & 0x01);
            $hasExt = (bool) ($flags & 0x04);
            $hasRichText = (bool) ($flags & 0x08);

            $rtRuns = $hasRichText ? unpack('vval', $readBytes(2))['val'] : 0;
            $extSize = $hasExt ? unpack('Vval', $readBytes(4))['val'] : 0;

            $parts = [];
            $remaining = $cch;
            while ($remaining > 0) {
                if ($chunkPos >= strlen($chunks[$chunkIdx])) {
                    $chunkIdx++;
                    $chunkPos = 0;
                    if (! isset($chunks[$chunkIdx])) {
                        break;
                    }
                    // When a string continues across a CONTINUE record boundary,
                    // the very first byte is a new compression option flag.
                    $contFlag = ord($chunks[$chunkIdx][$chunkPos]);
                    $chunkPos++;
                    $isUtf16 = (bool) ($contFlag & 0x01);
                }

                $bytesPerChar = $isUtf16 ? 2 : 1;
                $availChars = intdiv(strlen($chunks[$chunkIdx]) - $chunkPos, $bytesPerChar);
                if ($availChars <= 0) {
                    $chunkIdx++;
                    $chunkPos = 0;

                    continue;
                }
                $takeChars = min($remaining, $availChars);
                $slice = substr($chunks[$chunkIdx], $chunkPos, $takeChars * $bytesPerChar);
                $chunkPos += $takeChars * $bytesPerChar;
                $parts[] = $isUtf16
                    ? mb_convert_encoding($slice, 'UTF-8', 'UTF-16LE')
                    : mb_convert_encoding($slice, 'UTF-8', 'Windows-1252');
                $remaining -= $takeChars;
            }

            if ($rtRuns > 0) {
                $readBytes($rtRuns * 4);
            }
            if ($extSize > 0) {
                $readBytes($extSize);
            }

            $strings[] = implode('', $parts);
        }

        return $strings;
    }

    /**
     * @param  array<int, string>  $sst
     * @return array<int, array<int, mixed>>
     */
    private function parseSheetCells(string $stream, int $bofOffset, array $sst): array
    {
        $rows = [];
        $pos = $bofOffset;
        $len = strlen($stream);

        while ($pos + 4 <= $len) {
            $meta = unpack('vrid/vrlen', substr($stream, $pos, 4));
            $rid = $meta['rid'];
            $rlen = $meta['rlen'];
            $data = substr($stream, $pos + 4, $rlen);
            $pos += 4 + $rlen;

            if ($rid === 0x000A) {
                break;
            }

            if ($rid === 0x00FD && $rlen >= 10) {
                // LABELSST
                $u = unpack('vr/vc/vxf/Vidx', substr($data, 0, 10));
                $rows[$u['r']][$u['c']] = $sst[$u['idx']] ?? '';
            } elseif ($rid === 0x0204 && $rlen >= 9) {
                // LABEL
                $u = unpack('vr/vc/vxf/vcch', substr($data, 0, 8));
                $flags = ord($data[8]);
                $isUtf16 = (bool) ($flags & 0x01);
                $rawStr = substr($data, 9, $u['cch'] * ($isUtf16 ? 2 : 1));
                $rows[$u['r']][$u['c']] = $isUtf16
                    ? mb_convert_encoding($rawStr, 'UTF-8', 'UTF-16LE')
                    : mb_convert_encoding($rawStr, 'UTF-8', 'Windows-1252');
            } elseif ($rid === 0x00D6 && $rlen >= 9) {
                // RSTRING (formatted label)
                $u = unpack('vr/vc/vxf/vcch', substr($data, 0, 8));
                $flags = ord($data[8]);
                $isUtf16 = (bool) ($flags & 0x01);
                $rawStr = substr($data, 9, $u['cch'] * ($isUtf16 ? 2 : 1));
                $rows[$u['r']][$u['c']] = $isUtf16
                    ? mb_convert_encoding($rawStr, 'UTF-8', 'UTF-16LE')
                    : mb_convert_encoding($rawStr, 'UTF-8', 'Windows-1252');
            } elseif ($rid === 0x0203 && $rlen >= 14) {
                // NUMBER
                $u = unpack('vr/vc/vxf/dval', substr($data, 0, 14));
                $rows[$u['r']][$u['c']] = $u['val'];
            } elseif ($rid === 0x027E && $rlen >= 10) {
                // RK
                $u = unpack('vr/vc/vxf/Vrk', substr($data, 0, 10));
                $rows[$u['r']][$u['c']] = $this->decodeRk($u['rk']);
            } elseif ($rid === 0x00BD && $rlen >= 6) {
                // MULRK
                $head = unpack('vr/vcf', substr($data, 0, 4));
                $cLast = unpack('vcl', substr($data, $rlen - 2, 2))['cl'];
                $offset = 4;
                for ($c = $head['cf']; $c <= $cLast && $offset + 6 <= $rlen - 2; $c++) {
                    $rk = unpack('Vrk', substr($data, $offset + 2, 4))['rk'];
                    $rows[$head['r']][$c] = $this->decodeRk($rk);
                    $offset += 6;
                }
            } elseif ($rid === 0x0205 && $rlen >= 8) {
                // BOOLERR
                $u = unpack('vr/vc/vxf/Cval/Cis_err', substr($data, 0, 8));
                $rows[$u['r']][$u['c']] = $u['is_err'] === 0 ? ($u['val'] !== 0) : null;
            }
        }

        return $rows;
    }

    private function decodeRk(int $rk): float
    {
        if ($rk & 0x02) {
            $signed = $this->unpackSignedInt32(pack('V', $rk & 0xFFFFFFFC));
            $val = (float) ($signed >> 2);
        } else {
            $val = unpack('dval', pack('VV', 0, $rk & 0xFFFFFFFC))['val'];
        }

        if ($rk & 0x01) {
            $val /= 100.0;
        }

        return $val;
    }

    private function unpackSignedInt32(string $bytes): int
    {
        $val = unpack('Vval', $bytes)['val'];

        return $val >= 0x80000000 ? $val - 0x100000000 : $val;
    }
}
