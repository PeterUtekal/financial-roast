<?php

namespace App\Services;

use InvalidArgumentException;
use RuntimeException;

/**
 * Parses bank statement CSV files into a normalised transaction array.
 *
 * Supports: Monzo, Revolut, HSBC, Barclays, Lloyds, and generic CSV formats.
 */
class BankStatementParser
{
    /** How many days back to include transactions */
    private const DAYS_BACK = 90;

    /**
     * Parse a CSV file and return normalised transactions from the last 90 days.
     *
     * @param  string  $filePath  Absolute path to the uploaded CSV file.
     * @return array<int, array{date: string, description: string, amount: float}>
     *
     * @throws RuntimeException|InvalidArgumentException
     */
    public function parse(string $filePath): array
    {
        if (! file_exists($filePath)) {
            throw new InvalidArgumentException('CSV file not found.');
        }

        $handle = fopen($filePath, 'r');
        if ($handle === false) {
            throw new RuntimeException('Could not open CSV file for reading.');
        }

        // Read header row
        $header = null;
        $transactions = [];
        $cutoff = now()->subDays(self::DAYS_BACK);

        while (($row = fgetcsv($handle, 4096, ',')) !== false) {
            // Skip blank lines
            if (empty(array_filter($row, fn ($v) => trim($v) !== ''))) {
                continue;
            }

            if ($header === null) {
                $header = array_map(fn ($h) => strtolower(trim($h)), $row);
                continue;
            }

            if (count($row) < count($header)) {
                $row = array_pad($row, count($header), '');
            }

            $mapped = array_combine($header, $row);
            if ($mapped === false) {
                continue;
            }

            $transaction = $this->normaliseRow($mapped);
            if ($transaction === null) {
                continue;
            }

            // Filter to last 90 days
            try {
                $date = \Carbon\Carbon::parse($transaction['date']);
                if ($date->isBefore($cutoff)) {
                    continue;
                }
            } catch (\Exception) {
                continue;
            }

            $transactions[] = $transaction;
        }

        fclose($handle);

        return $transactions;
    }

    /**
     * Normalise a single CSV row into a standard transaction.
     *
     * @param  array<string, string>  $row
     * @return array{date: string, description: string, amount: float}|null
     */
    private function normaliseRow(array $row): ?array
    {
        $date = $this->extractDate($row);
        $description = $this->extractDescription($row);
        $amount = $this->extractAmount($row);

        if ($date === null || $description === null || $amount === null) {
            return null;
        }

        return [
            'date' => $date,
            'description' => $description,
            'amount' => $amount,
        ];
    }

    /**
     * Detect and extract the date column for various bank formats.
     */
    private function extractDate(array $row): ?string
    {
        // Monzo: 'date', Revolut: 'completed date', generic: 'date', HSBC: 'date'
        $candidates = ['date', 'completed date', 'transaction date', 'value date', 'posted date'];

        foreach ($candidates as $key) {
            if (isset($row[$key]) && trim($row[$key]) !== '') {
                return trim($row[$key]);
            }
        }

        // Barclays / Lloyds sometimes just uses 'date' — already covered above
        // Try any key that contains 'date'
        foreach ($row as $key => $value) {
            if (str_contains($key, 'date') && trim($value) !== '') {
                return trim($value);
            }
        }

        return null;
    }

    /**
     * Detect and extract the description/merchant column.
     */
    private function extractDescription(array $row): ?string
    {
        // Monzo: 'name', Revolut: 'description', generic: 'description'
        $candidates = ['description', 'name', 'merchant', 'payee', 'details', 'memo', 'narrative', 'particulars', 'reference', 'type'];

        foreach ($candidates as $key) {
            if (isset($row[$key]) && trim($row[$key]) !== '') {
                return substr(trim($row[$key]), 0, 200);
            }
        }

        return null;
    }

    /**
     * Detect and extract the amount, handling split debit/credit columns.
     * Returns negative for expenses, positive for income.
     */
    private function extractAmount(array $row): ?float
    {
        // ---- Single amount column (generic, Monzo, Revolut) ----
        $singleCandidates = ['amount', 'local amount', 'value'];

        foreach ($singleCandidates as $key) {
            if (isset($row[$key]) && trim($row[$key]) !== '') {
                $value = $this->parseAmount($row[$key]);
                if ($value !== null) {
                    return $value;
                }
            }
        }

        // ---- Split debit/credit columns (Barclays, Lloyds, HSBC) ----
        // Debit = money out (we make negative), Credit = money in (positive)
        $debitKeys = ['debit', 'debit amount', 'withdrawals', 'money out', 'paid out'];
        $creditKeys = ['credit', 'credit amount', 'deposits', 'money in', 'paid in'];

        $debit = null;
        $credit = null;

        foreach ($debitKeys as $key) {
            if (isset($row[$key]) && trim($row[$key]) !== '') {
                $debit = $this->parseAmount($row[$key]);
                break;
            }
        }

        foreach ($creditKeys as $key) {
            if (isset($row[$key]) && trim($row[$key]) !== '') {
                $credit = $this->parseAmount($row[$key]);
                break;
            }
        }

        if ($debit !== null) {
            return -abs($debit);
        }

        if ($credit !== null) {
            return abs($credit);
        }

        return null;
    }

    /**
     * Convert a raw amount string to float, stripping currency symbols.
     */
    private function parseAmount(string $raw): ?float
    {
        $cleaned = preg_replace('/[£$€¥,\s]/', '', $raw);
        $cleaned = str_replace(['(', ')'], ['-', ''], (string) $cleaned);

        if ($cleaned === '' || ! is_numeric($cleaned)) {
            return null;
        }

        return (float) $cleaned;
    }
}
