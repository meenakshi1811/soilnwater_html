<?php

namespace App\Support\Watermark;

use RuntimeException;
use Throwable;

/**
 * Rewrites a PDF saved with compressed cross-reference and object streams (PDF 1.5 and later:
 * what Word, Google Docs, phones and most scanners make) as a plain PDF 1.4 file, with a classic
 * cross-reference table and every object on its own. The free FPDI parser cannot read the first
 * kind and can read the second.
 *
 * The objects are copied byte for byte; only the way they are stored in the file changes.
 * Encrypted PDFs are left alone (rewrite() returns false).
 */
final class PdfClassicRewriter
{
    private const WHITESPACE = " \t\r\n\f\0";

    private const DELIMITERS = "()<>[]{}/%";

    /** Why the last rewrite() failed */
    public static ?string $lastError = null;

    private string $data;

    /** @var array<int, array{0: int, 1: int, 2: int}> object number => [1, offset, generation] or [2, object stream number, index] */
    private array $entries = [];

    /** @var array<string, array<string, mixed>>|null */
    private ?array $trailer = null;

    /** @var array<int, array<int, array{num: int, raw: string}>> */
    private array $objectStreams = [];

    private function __construct(string $data)
    {
        $this->data = $data;
    }

    /**
     * Does this PDF need rewriting before FPDI can read it?
     */
    public static function needsRewrite(string $path): bool
    {
        $data = @file_get_contents($path);
        if ($data === false) {
            return false;
        }

        $startxref = self::lastStartxref($data);
        if ($startxref === null) {
            return false;
        }

        $p = $startxref;
        self::skipWhitespace($data, $p);

        return substr($data, $p, 4) !== 'xref' || str_contains($data, '/ObjStm');
    }

    public static function rewrite(string $source, string $destination): bool
    {
        self::$lastError = null;

        try {
            $data = @file_get_contents($source);
            if ($data === false || ! str_starts_with(ltrim(substr($data, 0, 1024)), '%PDF')) {
                self::$lastError = 'Not a PDF file.';

                return false;
            }

            return (new self($data))->writeTo($destination);
        } catch (Throwable $exception) {
            self::$lastError = $exception->getMessage();
            @unlink($destination);

            return false;
        }
    }

    private function writeTo(string $destination): bool
    {
        $startxref = self::lastStartxref($this->data);
        if ($startxref === null) {
            throw new RuntimeException('No startxref.');
        }

        $this->loadXref($startxref);

        if ($this->trailer === null || ! isset($this->trailer['Root'])) {
            throw new RuntimeException('No document catalogue.');
        }
        if (isset($this->trailer['Encrypt'])) {
            self::$lastError = 'The PDF is password-protected (encrypted).';

            return false;
        }

        $handle = fopen($destination, 'wb');
        if ($handle === false) {
            return false;
        }

        $written = 0;
        $put = function (string $bytes) use ($handle, &$written): void {
            fwrite($handle, $bytes);
            $written += strlen($bytes);
        };

        $put("%PDF-1.4\n%\xE2\xE3\xCF\xD3\n");

        $numbers = array_keys($this->entries);
        sort($numbers);
        $offsets = [];

        foreach ($numbers as $number) {
            $object = $this->rawObject($number);
            if ($object === null) {
                continue;
            }

            $offsets[$number] = [$written, $object['gen']];
            $put($number.' '.$object['gen']." obj\n".$object['raw']."\nendobj\n");
        }

        $size = $numbers === [] ? 1 : max($numbers) + 1;
        $xrefOffset = $written;
        $put("xref\n0 {$size}\n");
        $put("0000000000 65535 f \n");
        for ($number = 1; $number < $size; $number++) {
            $put(isset($offsets[$number])
                ? sprintf("%010d %05d n \n", $offsets[$number][0], $offsets[$number][1])
                : "0000000000 00000 f \n");
        }

        $trailer = '/Size '.$size.' /Root '.$this->trailer['Root']['raw'];
        foreach (['Info', 'ID'] as $key) {
            if (isset($this->trailer[$key])) {
                $trailer .= ' /'.$key.' '.$this->trailer[$key]['raw'];
            }
        }

        $put("trailer\n<< {$trailer} >>\nstartxref\n{$xrefOffset}\n%%EOF\n");
        fclose($handle);

        return true;
    }

    /**
     * The bytes between "n g obj" and "endobj" of one object, or null for objects that only
     * describe how the old file was stored (cross-reference and object streams).
     *
     * @return array{gen: int, raw: string}|null
     */
    private function rawObject(int $number): ?array
    {
        [$type, $a, $b] = $this->entries[$number];

        if ($type === 2) {
            $objects = $this->objectStream($a);
            $object = $objects[$b] ?? null;
            if ($object === null || $object['num'] !== $number) {
                // (the index is only a hint: look the object up by its number)
                $object = null;
                foreach ($objects as $candidate) {
                    if ($candidate['num'] === $number) {
                        $object = $candidate;
                        break;
                    }
                }
            }

            return $object === null ? null : ['gen' => 0, 'raw' => $object['raw']];
        }

        $object = $this->indirectObjectAt($a, $number);
        if ($object === null) {
            return null;
        }

        $value = $object['value'];
        if ($value['t'] === 'dict' && isset($value['v']['Type']) && $value['v']['Type']['t'] === 'name'
            && in_array($value['v']['Type']['v'], ['XRef', 'ObjStm'], true)) {
            return null;
        }

        return ['gen' => $object['gen'], 'raw' => substr($this->data, $object['bodyStart'], $object['end'] - $object['bodyStart'])];
    }

    // ---- cross-reference sections -------------------------------------------------------------

    private function loadXref(int $offset, int $depth = 0): void
    {
        if ($depth > 64) {
            return;
        }

        $p = $offset;
        self::skipWhitespace($this->data, $p);

        if (substr($this->data, $p, 4) === 'xref') {
            $trailer = $this->readXrefTable($p + 4);
            $this->trailer ??= $trailer;

            // (a hybrid file keeps the objects in object streams in a second, compressed section)
            if (isset($trailer['XRefStm']) && $trailer['XRefStm']['t'] === 'num') {
                $this->loadXref((int) $trailer['XRefStm']['v'], $depth + 1);
            }
        } else {
            $trailer = $this->readXrefStream($offset);
            $this->trailer ??= $trailer;
        }

        if (isset($trailer['Prev']) && $trailer['Prev']['t'] === 'num') {
            $this->loadXref((int) $trailer['Prev']['v'], $depth + 1);
        }
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function readXrefTable(int $p): array
    {
        $data = $this->data;

        while (true) {
            self::skipWhitespace($data, $p);

            if (substr($data, $p, 7) === 'trailer') {
                $p += 7;
                $trailer = self::parseValue($data, $p);
                if ($trailer['t'] !== 'dict') {
                    throw new RuntimeException('Bad trailer.');
                }

                return $trailer['v'];
            }

            if (! preg_match('/\G(\d+)\s+(\d+)/', $data, $header, 0, $p)) {
                throw new RuntimeException('Bad cross-reference table.');
            }
            $p += strlen($header[0]);
            $first = (int) $header[1];

            for ($i = 0, $count = (int) $header[2]; $i < $count; $i++) {
                self::skipWhitespace($data, $p);
                if (! preg_match('/\G(\d+)\s+(\d+)\s+([nf])/', $data, $row, 0, $p)) {
                    throw new RuntimeException('Bad cross-reference entry.');
                }
                $p += strlen($row[0]);

                // (a newer section is read first and wins; free entries are skipped)
                $number = $first + $i;
                if ($row[3] === 'n' && ! isset($this->entries[$number]) && $number > 0) {
                    $this->entries[$number] = [1, (int) $row[1], (int) $row[2]];
                }
            }
        }
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function readXrefStream(int $offset): array
    {
        $object = $this->indirectObjectAt($offset);
        if ($object === null || $object['value']['t'] !== 'dict' || $object['stream'] === null) {
            throw new RuntimeException('Bad cross-reference stream.');
        }

        $dict = $object['value']['v'];
        $widths = array_map(fn ($item) => (int) $item['v'], $dict['W']['v'] ?? []);
        if (count($widths) !== 3) {
            throw new RuntimeException('Bad /W.');
        }

        $index = isset($dict['Index'])
            ? array_map(fn ($item) => (int) $item['v'], $dict['Index']['v'])
            : [0, (int) ($dict['Size']['v'] ?? 0)];

        $rows = $this->decodeStream($dict, $object['stream']);
        $rowLength = array_sum($widths);
        $p = 0;

        for ($s = 0; $s + 1 < count($index); $s += 2) {
            for ($i = 0; $i < $index[$s + 1]; $i++) {
                if ($p + $rowLength > strlen($rows)) {
                    break 2;
                }

                $fields = [];
                $q = $p;
                foreach ($widths as $width) {
                    $value = 0;
                    for ($k = 0; $k < $width; $k++) {
                        $value = ($value << 8) | ord($rows[$q++]);
                    }
                    $fields[] = $value;
                }
                $p += $rowLength;

                $type = $widths[0] === 0 ? 1 : $fields[0];
                $number = $index[$s] + $i;
                if (($type === 1 || $type === 2) && ! isset($this->entries[$number]) && $number > 0) {
                    $this->entries[$number] = [$type, $fields[1], $fields[2]];
                }
            }
        }

        return $dict;
    }

    /**
     * @return array<int, array{num: int, raw: string}>
     */
    private function objectStream(int $number): array
    {
        if (isset($this->objectStreams[$number])) {
            return $this->objectStreams[$number];
        }

        $this->objectStreams[$number] = [];
        $entry = $this->entries[$number] ?? null;
        if ($entry === null || $entry[0] !== 1) {
            return [];
        }

        $object = $this->indirectObjectAt($entry[1], $number);
        if ($object === null || $object['value']['t'] !== 'dict' || $object['stream'] === null) {
            return [];
        }

        $dict = $object['value']['v'];
        $content = $this->decodeStream($dict, $object['stream']);
        $count = (int) ($dict['N']['v'] ?? 0);
        $first = (int) ($dict['First']['v'] ?? 0);

        $header = preg_split('/\s+/', trim(substr($content, 0, $first))) ?: [];
        $pairs = [];
        for ($i = 0; $i < $count && isset($header[2 * $i + 1]); $i++) {
            $pairs[] = [(int) $header[2 * $i], (int) $header[2 * $i + 1]];
        }

        $objects = [];
        foreach ($pairs as $i => [$objectNumber, $objectOffset]) {
            $end = isset($pairs[$i + 1]) ? $pairs[$i + 1][1] : strlen($content) - $first;
            $objects[$i] = [
                'num' => $objectNumber,
                'raw' => trim(substr($content, $first + $objectOffset, $end - $objectOffset), self::WHITESPACE),
            ];
        }

        return $this->objectStreams[$number] = $objects;
    }

    // ---- objects ------------------------------------------------------------------------------

    /**
     * Reads "n g obj <value> [stream ... endstream]" at an offset.
     *
     * @return array{num: int, gen: int, value: array<string, mixed>, bodyStart: int, end: int, stream: string|null}|null
     */
    private function indirectObjectAt(int $offset, ?int $expected = null): ?array
    {
        $object = $this->tryIndirectObjectAt($offset);

        if (($object === null || ($expected !== null && $object['num'] !== $expected)) && $expected !== null) {
            // (a wrong offset in an old or repaired file: look for the object by its number)
            if (preg_match_all('/(?<![0-9])'.$expected.'\s+\d+\s+obj\b/', $this->data, $matches, PREG_OFFSET_CAPTURE)) {
                $last = end($matches[0]);
                $object = $this->tryIndirectObjectAt((int) $last[1]);
            }
        }

        return $object !== null && ($expected === null || $object['num'] === $expected) ? $object : null;
    }

    /**
     * @return array{num: int, gen: int, value: array<string, mixed>, bodyStart: int, end: int, stream: string|null}|null
     */
    private function tryIndirectObjectAt(int $offset): ?array
    {
        $data = $this->data;
        if (! preg_match('/\G\s*(\d+)\s+(\d+)\s+obj/', $data, $header, 0, $offset)) {
            return null;
        }

        $p = $offset + strlen($header[0]);
        $bodyStart = $p;

        try {
            $value = self::parseValue($data, $p);
        } catch (Throwable) {
            return null;
        }

        $end = $p;
        $stream = null;
        $q = $p;
        self::skipWhitespace($data, $q);

        if (substr($data, $q, 6) === 'stream' && $value['t'] === 'dict') {
            $q += 6;
            if (substr($data, $q, 2) === "\r\n") {
                $q += 2;
            } elseif (($data[$q] ?? '') === "\n" || ($data[$q] ?? '') === "\r") {
                $q++;
            }

            $length = $this->resolveLength($value['v']['Length'] ?? null);
            $after = $length === null ? -1 : $q + $length;
            $check = $after;
            if ($after >= 0) {
                self::skipWhitespace($data, $check);
            }

            if ($after < 0 || substr($data, $check, 9) !== 'endstream') {
                // (a wrong /Length: the data runs to the next "endstream")
                $found = strpos($data, 'endstream', $q);
                if ($found === false) {
                    return null;
                }
                $after = $found;
                while ($after > $q && str_contains("\r\n", $data[$after - 1])) {
                    $after--;
                }
                $check = $found;
            }

            $stream = substr($data, $q, $after - $q);
            $end = $check + 9;
        }

        return [
            'num' => (int) $header[1],
            'gen' => (int) $header[2],
            'value' => $value,
            'bodyStart' => $bodyStart,
            'end' => $end,
            'stream' => $stream,
        ];
    }

    /**
     * @param  array<string, mixed>|null  $length
     */
    private function resolveLength(?array $length): ?int
    {
        if ($length === null) {
            return null;
        }
        if ($length['t'] === 'num') {
            return (int) $length['v'];
        }
        if ($length['t'] !== 'ref') {
            return null;
        }

        $entry = $this->entries[$length['n']] ?? null;
        if ($entry === null) {
            return null;
        }

        if ($entry[0] === 2) {
            foreach ($this->objectStream($entry[1]) as $object) {
                if ($object['num'] === $length['n']) {
                    return is_numeric($object['raw']) ? (int) $object['raw'] : null;
                }
            }

            return null;
        }

        $object = $this->tryIndirectObjectAt($entry[1]);

        return $object !== null && $object['value']['t'] === 'num' ? (int) $object['value']['v'] : null;
    }

    /**
     * @param  array<string, array<string, mixed>>  $dict
     */
    private function decodeStream(array $dict, string $bytes): string
    {
        $filters = [];
        if (isset($dict['Filter'])) {
            $filters = $dict['Filter']['t'] === 'array'
                ? array_map(fn ($item) => $item['v'], $dict['Filter']['v'])
                : [$dict['Filter']['v']];
        }

        $params = $dict['DecodeParms'] ?? null;
        if ($params !== null && $params['t'] === 'array') {
            $params = $params['v'][0] ?? null;
        }

        foreach ($filters as $filter) {
            if ($filter !== 'FlateDecode') {
                throw new RuntimeException('Unsupported filter '.$filter.'.');
            }

            $decoded = @gzuncompress($bytes);
            if ($decoded === false) {
                $decoded = @zlib_decode($bytes);
            }
            if ($decoded === false) {
                $decoded = @gzinflate(substr($bytes, 2));
            }
            if ($decoded === false) {
                throw new RuntimeException('Bad compressed data.');
            }
            $bytes = $decoded;
        }

        if ($params !== null && $params['t'] === 'dict' && (int) ($params['v']['Predictor']['v'] ?? 1) >= 10) {
            $columns = (int) ($params['v']['Columns']['v'] ?? 1);
            $colors = (int) ($params['v']['Colors']['v'] ?? 1);
            $bits = (int) ($params['v']['BitsPerComponent']['v'] ?? 8);
            $bytes = self::unpredictPng($bytes, (int) ceil($columns * $colors * $bits / 8), max(1, (int) ($colors * $bits / 8)));
        }

        return $bytes;
    }

    private static function unpredictPng(string $data, int $rowLength, int $bytesPerPixel): string
    {
        $out = '';
        $previous = array_fill(0, $rowLength, 0);
        $length = strlen($data);

        for ($p = 0; $p < $length; $p += $rowLength + 1) {
            $type = ord($data[$p]);
            $row = [];

            for ($i = 0; $i < $rowLength; $i++) {
                $raw = isset($data[$p + 1 + $i]) ? ord($data[$p + 1 + $i]) : 0;
                $left = $i >= $bytesPerPixel ? $row[$i - $bytesPerPixel] : 0;
                $up = $previous[$i];
                $upLeft = $i >= $bytesPerPixel ? $previous[$i - $bytesPerPixel] : 0;

                $row[$i] = match ($type) {
                    1 => $raw + $left,
                    2 => $raw + $up,
                    3 => $raw + intdiv($left + $up, 2),
                    4 => $raw + self::paeth($left, $up, $upLeft),
                    default => $raw,
                } & 0xFF;
            }

            $out .= pack('C*', ...$row);
            $previous = $row;
        }

        return $out;
    }

    private static function paeth(int $a, int $b, int $c): int
    {
        $p = $a + $b - $c;
        $pa = abs($p - $a);
        $pb = abs($p - $b);
        $pc = abs($p - $c);

        return ($pa <= $pb && $pa <= $pc) ? $a : ($pb <= $pc ? $b : $c);
    }

    // ---- tokens -------------------------------------------------------------------------------

    private static function lastStartxref(string $data): ?int
    {
        $position = strrpos($data, 'startxref');
        if ($position === false) {
            return null;
        }

        return preg_match('/\G\s*(\d+)/', $data, $match, 0, $position + 9) ? (int) $match[1] : null;
    }

    private static function skipWhitespace(string $data, int &$p): void
    {
        $length = strlen($data);

        while ($p < $length) {
            $char = $data[$p];
            if ($char === '%') {
                while ($p < $length && $data[$p] !== "\n" && $data[$p] !== "\r") {
                    $p++;
                }

                continue;
            }
            if (! str_contains(self::WHITESPACE, $char)) {
                return;
            }
            $p++;
        }
    }

    /**
     * Parses one PDF value. Every result has a type 't' and the exact bytes it was read from, 'raw'.
     *
     * @return array<string, mixed>
     */
    private static function parseValue(string $data, int &$p, int $depth = 0): array
    {
        if ($depth > 100) {
            throw new RuntimeException('Too deeply nested.');
        }

        self::skipWhitespace($data, $p);
        $start = $p;
        $length = strlen($data);
        if ($p >= $length) {
            throw new RuntimeException('Unexpected end of data.');
        }

        $char = $data[$p];

        if ($char === '<' && ($data[$p + 1] ?? '') === '<') {
            $p += 2;
            $dict = [];
            while (true) {
                self::skipWhitespace($data, $p);
                if ($p >= $length) {
                    throw new RuntimeException('Unterminated dictionary.');
                }
                if (substr($data, $p, 2) === '>>') {
                    $p += 2;
                    break;
                }
                $key = self::parseValue($data, $p, $depth + 1);
                if ($key['t'] !== 'name') {
                    throw new RuntimeException('Dictionary key is not a name.');
                }
                $dict[$key['v']] = self::parseValue($data, $p, $depth + 1);
            }

            return ['t' => 'dict', 'v' => $dict, 'raw' => substr($data, $start, $p - $start)];
        }

        if ($char === '[') {
            $p++;
            $items = [];
            while (true) {
                self::skipWhitespace($data, $p);
                if ($p >= $length) {
                    throw new RuntimeException('Unterminated array.');
                }
                if ($data[$p] === ']') {
                    $p++;
                    break;
                }
                $items[] = self::parseValue($data, $p, $depth + 1);
            }

            return ['t' => 'array', 'v' => $items, 'raw' => substr($data, $start, $p - $start)];
        }

        if ($char === '/') {
            $p++;
            while ($p < $length && ! str_contains(self::WHITESPACE.self::DELIMITERS, $data[$p])) {
                $p++;
            }

            return ['t' => 'name', 'v' => substr($data, $start + 1, $p - $start - 1), 'raw' => substr($data, $start, $p - $start)];
        }

        if ($char === '(') {
            $p++;
            $nesting = 1;
            while ($p < $length && $nesting > 0) {
                $c = $data[$p];
                if ($c === '\\') {
                    $p += 2;

                    continue;
                }
                if ($c === '(') {
                    $nesting++;
                } elseif ($c === ')') {
                    $nesting--;
                }
                $p++;
            }

            return ['t' => 'string', 'v' => null, 'raw' => substr($data, $start, $p - $start)];
        }

        if ($char === '<') {
            $close = strpos($data, '>', $p);
            if ($close === false) {
                throw new RuntimeException('Unterminated hex string.');
            }
            $p = $close + 1;

            return ['t' => 'hex', 'v' => null, 'raw' => substr($data, $start, $p - $start)];
        }

        if (str_contains(')>]}', $char)) {
            throw new RuntimeException('Unexpected '.$char.'.');
        }

        while ($p < $length && ! str_contains(self::WHITESPACE.self::DELIMITERS, $data[$p])) {
            $p++;
        }
        $token = substr($data, $start, $p - $start);
        if ($token === '') {
            throw new RuntimeException('Empty token.');
        }

        if (is_numeric($token)) {
            // ("12 0 R" is a reference to object 12)
            if (ctype_digit($token)) {
                $q = $p;
                self::skipWhitespace($data, $q);
                if (preg_match('/\G(\d+)\s+R(?=[\s\/\[\]<>()%]|$)/', $data, $reference, 0, $q)) {
                    $p = $q + strlen($reference[0]);

                    return ['t' => 'ref', 'n' => (int) $token, 'g' => (int) $reference[1], 'raw' => substr($data, $start, $p - $start)];
                }
            }

            return ['t' => 'num', 'v' => $token + 0, 'raw' => $token];
        }

        return ['t' => 'keyword', 'v' => $token, 'raw' => $token];
    }
}
