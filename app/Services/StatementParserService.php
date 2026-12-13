<?php

namespace App\Services;

use App\Models\Account;
use App\Models\Category;
use App\Models\Transaction;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use InvalidArgumentException;

class StatementParserService
{
    /**
     * Parse an uploaded OFX or CSV bank statement into normalized preview rows.
     *
     * @param  Collection<int, Category>  $categories
     * @return array<int, array{
     *     date: string,
     *     description: string,
     *     amount: float,
     *     type: string,
     *     payment_method: string,
     *     category_id: int|null,
     *     is_duplicate: bool,
     *     selected: bool,
     *     fitid: string|null
     * }>
     */
    public function parse(string $rawContent, string $extension, Account $account, Collection $categories): array
    {
        $content = $this->normalizeEncoding($rawContent);
        $ext = strtolower(trim($extension));

        $rows = match (true) {
            $ext === 'ofx' || $this->looksLikeOfx($content) => $this->parseOfx($content),
            default => $this->parseCsv($content),
        };

        if (count($rows) === 0) {
            throw new InvalidArgumentException('Nenhuma movimentação válida foi encontrada neste arquivo. Verifique se é um extrato .OFX ou .CSV válido.');
        }

        return $this->enrichWithCategoriesAndDuplicates($rows, $account, $categories);
    }

    /**
     * Convert ISO-8859-1 / Windows-1252 / UTF-8 BOM bank exports cleanly to UTF-8.
     */
    protected function normalizeEncoding(string $content): string
    {
        // Strip UTF-8 BOM
        $content = preg_replace('/^\xEF\xBB\xBF/', '', $content) ?? $content;

        if (! mb_check_encoding($content, 'UTF-8')) {
            $converted = @mb_convert_encoding($content, 'UTF-8', 'Windows-1252, ISO-8859-1');
            if (is_string($converted)) {
                $content = $converted;
            }
        }

        return str_replace(["\r\n", "\r"], "\n", $content);
    }

    /**
     * Check whether the file payload looks like an OFX statement.
     */
    protected function looksLikeOfx(string $content): bool
    {
        return stripos($content, '<OFX>') !== false || stripos($content, '<STMTTRN>') !== false;
    }

    /**
     * Parse SGML (OFX 1.x — Bradesco, Itaú, BB, Santander) and XML (OFX 2.x — Nubank, Inter) statements.
     *
     * @return array<int, array{date: string, description: string, amount: float, type: string, payment_method: string, fitid: string|null}>
     */
    protected function parseOfx(string $content): array
    {
        preg_match_all('/<STMTTRN>(.*?)<\/STMTTRN>/is', $content, $matches);
        $blocks = $matches[1] ?? [];

        // Fallback for SGML OFX files without closing </STMTTRN> tags
        if (count($blocks) === 0 && stripos($content, '<STMTTRN>') !== false) {
            $parts = preg_split('/<STMTTRN>/i', $content);
            if (is_array($parts)) {
                array_shift($parts);
                $blocks = $parts;
            }
        }

        $parsed = [];

        foreach ($blocks as $block) {
            $rawDate = $this->extractOfxTag($block, 'DTPOSTED') ?? $this->extractOfxTag($block, 'DTUSER');
            $rawAmount = $this->extractOfxTag($block, 'TRNAMT');
            $trnType = strtoupper((string) ($this->extractOfxTag($block, 'TRNTYPE') ?? ''));
            $memo = $this->extractOfxTag($block, 'MEMO');
            $name = $this->extractOfxTag($block, 'NAME');
            $fitId = $this->extractOfxTag($block, 'FITID');

            if ($rawDate === null || $rawAmount === null) {
                continue;
            }

            $date = $this->parseOfxDate($rawDate);
            $signedAmount = $this->parseNumericAmount($rawAmount);

            if ($date === null || $signedAmount === null || abs($signedAmount) < 0.005) {
                continue;
            }

            $description = $this->buildDescription($name, $memo);
            if ($this->shouldIgnoreSummaryRow($description)) {
                continue;
            }

            $type = $signedAmount < 0 || in_array($trnType, ['DEBIT', 'PAYMENT', 'FEE', 'SRVCHG', 'ATM', 'POS'], true) && $signedAmount <= 0
                ? 'expense'
                : 'income';

            $parsed[] = [
                'date' => $date,
                'description' => $description,
                'amount' => round(abs($signedAmount), 2),
                'type' => $type,
                'payment_method' => $this->inferPaymentMethod($description, $trnType),
                'fitid' => $fitId !== null ? trim($fitId) : null,
            ];
        }

        return $parsed;
    }

    /**
     * Extract a tag value from an OFX SGML or XML block.
     */
    protected function extractOfxTag(string $block, string $tag): ?string
    {
        if (preg_match('/<'.preg_quote($tag, '/').'>([^<\n\r]+)/i', $block, $match)) {
            $value = trim(html_entity_decode($match[1], ENT_QUOTES | ENT_HTML5, 'UTF-8'));

            return $value !== '' ? $value : null;
        }

        return null;
    }

    /**
     * Parse OFX date string (e.g. 20261205120000[-3:BRT] or 20261205).
     */
    protected function parseOfxDate(string $raw): ?string
    {
        if (preg_match('/^(\d{4})(\d{2})(\d{2})/', trim($raw), $m)) {
            try {
                return Carbon::create((int) $m[1], (int) $m[2], (int) $m[3])->toDateString();
            } catch (\Throwable) {
                return null;
            }
        }

        return $this->parseFlexibleDate($raw);
    }

    /**
     * Parse CSV bank statements (Bradesco, Nubank, Itaú, Inter, Santander, BB, etc.).
     *
     * @return array<int, array{date: string, description: string, amount: float, type: string, payment_method: string, fitid: string|null}>
     */
    protected function parseCsv(string $content): array
    {
        $lines = array_values(array_filter(
            explode("\n", $content),
            fn (string $line): bool => trim($line) !== ''
        ));

        if (count($lines) < 2) {
            return [];
        }

        $delimiter = $this->detectCsvDelimiter($lines);
        $matrix = array_map(fn (string $line): array => str_getcsv($line, $delimiter), $lines);

        // Find header row index (handles Bradesco/Itaú preambles before the real column header)
        $headerIndex = null;
        $columns = [
            'date' => null,
            'description' => null,
            'amount' => null,
            'credit' => null,
            'debit' => null,
        ];

        $scanLimit = min(20, count($matrix));
        for ($i = 0; $i < $scanLimit; $i++) {
            $detected = $this->detectCsvColumns($matrix[$i]);
            if ($detected['date'] !== null && ($detected['amount'] !== null || $detected['credit'] !== null || $detected['debit'] !== null)) {
                $headerIndex = $i;
                $columns = $detected;
                break;
            }
        }

        // Fallback if CSV has no header row: assume Date, Description, Amount
        $startRow = 0;
        if ($headerIndex !== null) {
            $startRow = $headerIndex + 1;
        } else {
            $columns = [
                'date' => 0,
                'description' => 1,
                'amount' => 2,
                'credit' => null,
                'debit' => null,
            ];
        }

        $parsed = [];

        for ($i = $startRow; $i < count($matrix); $i++) {
            $row = $matrix[$i];
            $rawDate = trim((string) ($row[$columns['date']] ?? ''));
            $date = $this->parseFlexibleDate($rawDate);

            if ($date === null) {
                continue;
            }

            $rawDescription = $columns['description'] !== null
                ? trim((string) ($row[$columns['description']] ?? ''))
                : '';

            $description = $this->cleanDescription($rawDescription);
            if ($description === '' || $this->shouldIgnoreSummaryRow($description)) {
                continue;
            }

            $signedAmount = null;
            if ($columns['credit'] !== null || $columns['debit'] !== null) {
                $credit = $columns['credit'] !== null ? $this->parseNumericAmount((string) ($row[$columns['credit']] ?? '')) : null;
                $debit = $columns['debit'] !== null ? $this->parseNumericAmount((string) ($row[$columns['debit']] ?? '')) : null;

                if ($credit !== null && abs($credit) >= 0.005) {
                    $signedAmount = abs($credit);
                } elseif ($debit !== null && abs($debit) >= 0.005) {
                    $signedAmount = -abs($debit);
                }
            } elseif ($columns['amount'] !== null) {
                $signedAmount = $this->parseNumericAmount((string) ($row[$columns['amount']] ?? ''));
            }

            if ($signedAmount === null || abs($signedAmount) < 0.005) {
                continue;
            }

            $parsed[] = [
                'date' => $date,
                'description' => $description,
                'amount' => round(abs($signedAmount), 2),
                'type' => $signedAmount < 0 ? 'expense' : 'income',
                'payment_method' => $this->inferPaymentMethod($description),
                'fitid' => null,
            ];
        }

        return $parsed;
    }

    /**
     * Detect CSV delimiter (semicolon is standard in Brazilian banks, comma in Nubank/international).
     *
     * @param  array<int, string>  $lines
     */
    protected function detectCsvDelimiter(array $lines): string
    {
        $sample = implode("\n", array_slice($lines, 0, 15));
        $counts = [
            ';' => substr_count($sample, ';'),
            ',' => substr_count($sample, ','),
            "\t" => substr_count($sample, "\t"),
        ];

        arsort($counts);
        $top = array_key_first($counts);

        return ($top !== null && $counts[$top] > 0) ? $top : ';';
    }

    /**
     * Map header columns from Portuguese/English bank CSV exports.
     *
     * @param  array<int, string|null>  $headerRow
     * @return array{date: int|null, description: int|null, amount: int|null, credit: int|null, debit: int|null}
     */
    protected function detectCsvColumns(array $headerRow): array
    {
        $map = [
            'date' => null,
            'description' => null,
            'amount' => null,
            'credit' => null,
            'debit' => null,
        ];

        foreach ($headerRow as $index => $cell) {
            $label = Str::ascii(strtolower(trim((string) $cell)));

            if ($map['date'] === null && preg_match('/\b(data|date|dt|vencimento)\b/', $label)) {
                $map['date'] = $index;
            } elseif ($map['description'] === null && preg_match('/\b(historico|descricao|lancamento|title|titulo|estabelecimento|memo|description|detalhe)\b/', $label)) {
                $map['description'] = $index;
            } elseif ($map['credit'] === null && preg_match('/\b(credito|entrada|credit)\b/', $label)) {
                $map['credit'] = $index;
            } elseif ($map['debit'] === null && preg_match('/\b(debito|saida|debit)\b/', $label)) {
                $map['debit'] = $index;
            } elseif ($map['amount'] === null && preg_match('/\b(valor|amount|quantia|total)\b/', $label)) {
                $map['amount'] = $index;
            }
        }

        return $map;
    }

    /**
     * Parse Brazilian and ISO dates (dd/mm/yyyy, dd/mm/yy, yyyy-mm-dd).
     */
    protected function parseFlexibleDate(string $raw): ?string
    {
        $raw = trim($raw);
        if ($raw === '') {
            return null;
        }

        // dd/mm/yyyy or dd-mm-yyyy
        if (preg_match('/^(\d{2})[\/\-](\d{2})[\/\-](\d{4})$/', $raw, $m)) {
            try {
                return Carbon::create((int) $m[3], (int) $m[2], (int) $m[1])->toDateString();
            } catch (\Throwable) {
                return null;
            }
        }

        // dd/mm/yy
        if (preg_match('/^(\d{2})[\/\-](\d{2})[\/\-](\d{2})$/', $raw, $m)) {
            try {
                return Carbon::create(2000 + (int) $m[3], (int) $m[2], (int) $m[1])->toDateString();
            } catch (\Throwable) {
                return null;
            }
        }

        // yyyy-mm-dd
        if (preg_match('/^(\d{4})[\/\-](\d{2})[\/\-](\d{2})/', $raw, $m)) {
            try {
                return Carbon::create((int) $m[1], (int) $m[2], (int) $m[3])->toDateString();
            } catch (\Throwable) {
                return null;
            }
        }

        return null;
    }

    /**
     * Parse currency strings such as "-1.250,50", "R$ 89,90", "(150,00)", "-49.90".
     */
    protected function parseNumericAmount(string $raw): ?float
    {
        $clean = trim($raw);
        if ($clean === '' || $clean === '-') {
            return null;
        }

        $isNegative = false;
        if (str_starts_with($clean, '(') && str_ends_with($clean, ')')) {
            $isNegative = true;
            $clean = trim($clean, '()');
        }

        $clean = str_ireplace(['R$', 'BRL', ' '], '', $clean);

        if (str_starts_with($clean, '-')) {
            $isNegative = true;
            $clean = ltrim($clean, '-');
        } elseif (str_ends_with($clean, '-')) {
            $isNegative = true;
            $clean = rtrim($clean, '-');
        }

        $clean = ltrim($clean, '+');

        // Handle Brazilian format (1.234,56) vs US format (1,234.56)
        $hasComma = str_contains($clean, ',');
        $hasDot = str_contains($clean, '.');

        if ($hasComma && $hasDot) {
            if (strrpos($clean, ',') > strrpos($clean, '.')) {
                $clean = str_replace('.', '', $clean);
                $clean = str_replace(',', '.', $clean);
            } else {
                $clean = str_replace(',', '', $clean);
            }
        } elseif ($hasComma) {
            $clean = str_replace(',', '.', $clean);
        }

        if (! is_numeric($clean)) {
            return null;
        }

        $value = (float) $clean;

        return $isNegative ? -$value : $value;
    }

    /**
     * Combine OFX NAME and MEMO cleanly without repeating identical text.
     */
    protected function buildDescription(?string $name, ?string $memo): string
    {
        $name = $this->cleanDescription((string) $name);
        $memo = $this->cleanDescription((string) $memo);

        if ($name !== '' && $memo !== '') {
            if (stripos($memo, $name) !== false) {
                return $memo;
            }

            if (stripos($name, $memo) !== false) {
                return $name;
            }

            return Str::limit("{$name} — {$memo}", 240, '');
        }

        $result = $memo !== '' ? $memo : $name;

        return $result !== '' ? Str::limit($result, 240, '') : 'Lançamento bancário';
    }

    /**
     * Normalize excess whitespace in bank statement descriptions.
     */
    protected function cleanDescription(string $text): string
    {
        return trim((string) preg_replace('/\s+/', ' ', $text));
    }

    /**
     * Filter out balance summary lines present in Brazilian bank CSV/OFX statements.
     */
    protected function shouldIgnoreSummaryRow(string $description): bool
    {
        $ascii = Str::ascii(strtolower($description));

        return (bool) preg_match('/^(saldo anterior|saldo final|saldo do dia|saldo disponivel|total geral|total)\b/', $ascii);
    }

    /**
     * Infer payment method from transaction description or OFX TRNTYPE.
     */
    protected function inferPaymentMethod(string $description, string $trnType = ''): string
    {
        $ascii = Str::ascii(strtolower($description));

        if (str_contains($ascii, 'pix')) {
            return 'pix';
        }

        if (str_contains($ascii, 'credito') || str_contains($ascii, 'fatura') || str_contains($ascii, 'parcela')) {
            return 'credit_card';
        }

        if (str_contains($ascii, 'debito') || str_contains($ascii, 'compra deb') || $trnType === 'POS') {
            return 'debit';
        }

        if (str_contains($ascii, 'saque') || $trnType === 'ATM') {
            return 'cash';
        }

        if (str_contains($ascii, 'ted') || str_contains($ascii, 'doc') || str_contains($ascii, 'boleto') || str_contains($ascii, 'transf')) {
            return 'bank_transfer';
        }

        return 'pix';
    }

    /**
     * Enrich parsed rows with smart category suggestions and duplicate detection.
     *
     * @param  array<int, array{date: string, description: string, amount: float, type: string, payment_method: string, fitid: string|null}>  $rows
     * @param  Collection<int, Category>  $categories
     * @return array<int, array{
     *     date: string,
     *     description: string,
     *     amount: float,
     *     type: string,
     *     payment_method: string,
     *     category_id: int|null,
     *     is_duplicate: bool,
     *     selected: bool,
     *     fitid: string|null
     * }>
     */
    protected function enrichWithCategoriesAndDuplicates(array $rows, Account $account, Collection $categories): array
    {
        $dates = array_column($rows, 'date');
        $minDate = min($dates);
        $maxDate = max($dates);

        $existing = Transaction::where('account_id', $account->id)
            ->whereBetween('due_date', [$minDate, $maxDate])
            ->get(['due_date', 'amount', 'type', 'description']);

        $existingSignatures = [];
        foreach ($existing as $tx) {
            $dateStr = $tx->due_date->toDateString();
            $amtKey = number_format((float) $tx->amount, 2, '.', '');
            $existingSignatures["{$dateStr}|{$amtKey}|{$tx->type}"] = true;
        }

        $enriched = [];

        foreach ($rows as $row) {
            $amtKey = number_format($row['amount'], 2, '.', '');
            $signature = "{$row['date']}|{$amtKey}|{$row['type']}";
            $isDuplicate = isset($existingSignatures[$signature]);

            $enriched[] = [
                'date' => $row['date'],
                'description' => $row['description'],
                'amount' => $row['amount'],
                'type' => $row['type'],
                'payment_method' => $row['payment_method'],
                'category_id' => $this->suggestCategoryId($row['description'], $row['type'], $categories),
                'is_duplicate' => $isDuplicate,
                'selected' => ! $isDuplicate,
                'fitid' => $row['fitid'],
            ];
        }

        usort($enriched, fn (array $a, array $b): int => strcmp($b['date'], $a['date']));

        return $enriched;
    }

    /**
     * Suggest the best matching workspace category based on Brazilian merchant/bank keywords.
     *
     * @param  Collection<int, Category>  $categories
     */
    protected function suggestCategoryId(string $description, string $type, Collection $categories): ?int
    {
        $typedCategories = $categories->where('type', $type);
        $pool = $typedCategories->isNotEmpty() ? $typedCategories : $categories;

        if ($pool->isEmpty()) {
            return null;
        }

        $asciiDesc = Str::ascii(strtolower($description));

        $rules = [
            'mercado' => ['mercado', 'supermercado', 'atacadao', 'assai', 'carrefour', 'pao de acucar', 'extra', 'padaria', 'hortifruti', 'acougue', 'ifood', 'rappi'],
            'alimentacao' => ['restaurante', 'lanchonete', 'burguer', 'pizza', 'cafe', 'starbucks', 'mcdonalds', 'ifood'],
            'transporte' => ['uber', '99app', '99pop', 'posto', 'combustivel', 'shell', 'ipiranga', 'petrobras', 'estacionamento', 'sem parar', 'veloe', 'pedagio', 'metro', 'onibus'],
            'moradia' => ['aluguel', 'condominio', 'enel', 'light', 'cemig', 'copel', 'sabesp', 'sanepar', 'comgas', 'iptu', 'vivo', 'claro', 'tim', 'oi fibra', 'internet'],
            'saude' => ['farmacia', 'drogasil', 'drogaria', 'raia', 'pague menos', 'panvel', 'unimed', 'bradesco saude', 'amil', 'sulamerica', 'odonto', 'clinica', 'hospital', 'laboratorio'],
            'assinaturas' => ['netflix', 'spotify', 'amazon prime', 'prime video', 'disney', 'hbo', 'max', 'globoplay', 'apple.com/bill', 'icloud', 'google one', 'youtube', 'chatgpt', 'openai'],
            'lazer' => ['cinema', 'cinemark', 'ingresso', 'teatro', 'bar', 'choperia', 'viagem', 'hotel', 'airbnb', 'booking', 'steam', 'playstation', 'xbox'],
            'salario' => ['salario', 'folha', 'pagamento', 'remuneracao', 'proventos', 'pro-labore', 'adiantamento'],
            'investimentos' => ['cdb', 'tesouro', 'rendimento', 'dividendo', 'jcp', 'resgate', 'aplicacao', 'corretora', 'xp', 'btg', 'nuinvest'],
        ];

        foreach ($rules as $categoryHint => $keywords) {
            foreach ($keywords as $keyword) {
                if (str_contains($asciiDesc, $keyword)) {
                    $matched = $pool->first(function (Category $cat) use ($categoryHint): bool {
                        return str_contains(Str::ascii(strtolower($cat->name)), $categoryHint);
                    });

                    if ($matched instanceof Category) {
                        return $matched->id;
                    }
                }
            }
        }

        // Direct category name match inside description
        $direct = $pool->first(function (Category $cat) use ($asciiDesc): bool {
            $catName = Str::ascii(strtolower($cat->name));

            return strlen($catName) >= 3 && str_contains($asciiDesc, $catName);
        });

        if ($direct instanceof Category) {
            return $direct->id;
        }

        return $pool->first()?->id;
    }
}
