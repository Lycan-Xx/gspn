<?php

namespace App\Console\Commands;

use App\Models\Lga;
use App\Models\PtdfAlumniResponse;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use OpenSpout\Reader\CSV\Reader as CsvReader;
use OpenSpout\Reader\XLSX\Reader as XlsxReader;

/**
 * One-off import of the responses collected by the client's original Google Form
 * ("Adamawa PTDF Scholars Alumni"), so people do not have to fill the form in again.
 * Reads the Google Sheets export (.xlsx or .csv). Every row is kept, repeats included.
 * Safe to run twice: a row already imported (same email and timestamp) is skipped.
 */
#[Signature('ptdf:import {file : The Google Sheets export, .xlsx or .csv}
    {--timezone=Africa/Lagos : Timezone of the sheet\'s Timestamp column}
    {--dry-run : Show what would be imported without saving}')]
#[Description('Import the Adamawa PTDF Scholars Alumni Google Form responses')]
class ImportPtdfAlumni extends Command
{
    /** Spellings in the sheet that are not an LGA name as written. */
    private const LGA_ALIASES = ['yola soth' => 'Yola South', 'yola-north' => 'Yola North'];

    public function handle(): int
    {
        $file = $this->argument('file');

        if (! is_file($file)) {
            $this->error("File not found: {$file}");

            return self::FAILURE;
        }

        $rows = $this->readRows($file);
        $header = array_map(fn ($h) => Str::squish((string) $h), array_shift($rows) ?? []);

        $columns = ['created_at' => array_search('Timestamp', $header, true)];
        foreach (PtdfAlumniResponse::QUESTIONS as $field => $label) {
            $columns[$field] = array_search($label, $header, true);
        }

        $missing = array_keys(array_filter($columns, fn ($i) => $i === false));
        if ($missing) {
            $this->error('The sheet is missing these columns: '.implode(', ', $missing));

            return self::FAILURE;
        }

        $lgas = Lga::pluck('name')->keyBy(fn ($name) => Str::lower($name))->all();
        $imported = $skipped = 0;

        foreach ($rows as $n => $row) {
            $line = $n + 2;
            $data = [];
            foreach ($columns as $field => $i) {
                $value = $row[$i] ?? null;
                $data[$field] = is_string($value) ? (Str::squish($value) ?: null) : $value;
            }

            if (blank($data['full_name'])) {
                $this->warn("Row {$line}: no name, skipped.");
                $skipped++;

                continue;
            }

            $data['created_at'] = $this->timestamp($data['created_at']);
            $data['local_government'] = $this->lga($data['local_government'], $lgas);
            $data['phone'] = $this->phone($data['phone']);
            $data['email'] = $data['email'] ? Str::lower(rtrim($data['email'], ',;. ')) : null;
            $data['scholarship_year'] = $data['scholarship_year'] === null ? null : (string) $data['scholarship_year'];

            $exists = PtdfAlumniResponse::where('email', $data['email'])
                ->where('created_at', $data['created_at'])
                ->exists();

            if ($exists) {
                $skipped++;

                continue;
            }

            if (! $this->option('dry-run')) {
                $response = new PtdfAlumniResponse;
                $response->forceFill($data + ['updated_at' => $data['created_at']])->save();
            }

            $imported++;
        }

        $verb = $this->option('dry-run') ? 'Would import' : 'Imported';
        $this->info("{$verb} {$imported} responses; skipped {$skipped}.");

        return self::SUCCESS;
    }

    /** @return list<array<int, mixed>> */
    private function readRows(string $file): array
    {
        $reader = Str::endsWith(Str::lower($file), '.csv') ? new CsvReader : new XlsxReader;
        $reader->open($file);

        $rows = [];
        foreach ($reader->getSheetIterator() as $sheet) {
            foreach ($sheet->getRowIterator() as $row) {
                $rows[] = array_map(fn ($cell) => $cell->getValue(), $row->getCells());
            }
            break; // Responses are on the first sheet.
        }
        $reader->close();

        return $rows;
    }

    private function timestamp(mixed $value): Carbon
    {
        $timezone = $this->option('timezone');

        $time = $value instanceof \DateTimeInterface
            ? Carbon::parse($value->format('Y-m-d H:i:s'), $timezone)
            : Carbon::parse((string) $value, $timezone);

        return $time->utc();
    }

    /**
     * The LGA as named in the lookup when the sheet's spelling is only a case or typo
     * away from it ("GIREI", "Yola Soth"); anything else ("Yola") is kept as written.
     *
     * @param  array<string, string>  $lgas
     */
    private function lga(?string $value, array $lgas): ?string
    {
        if ($value === null) {
            return null;
        }

        $key = Str::lower($value);

        return $lgas[$key] ?? self::LGA_ALIASES[$key] ?? $value;
    }

    /**
     * Sheets turns some phone numbers into plain numbers, dropping the leading 0 or +.
     */
    private function phone(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        $digits = is_int($value) || is_float($value) ? (string) (int) $value : (string) $value;

        if (ctype_digit($digits) && ! str_starts_with($digits, '0')) {

            return match (true) {
                strlen($digits) === 10 => '0'.$digits,
                str_starts_with($digits, '234'), str_starts_with($digits, '44') => '+'.$digits,
                default => $digits,
            };
        }

        return (string) $value;
    }
}
