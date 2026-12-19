<?php

namespace App\Support\Outreach;

use App\Enums\ContactStatus;
use App\Jobs\SyncContactToResend;
use App\Models\Contact;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use OpenSpout\Reader\CSV\Reader as CsvReader;

/**
 * Imports a CSV of email addresses into `contacts` (spec §7.4 "Contacts").
 * Columns: email (required), first_name and last_name (optional); header names are case-insensitive.
 * Emails are trimmed and lowercased; invalid rows and duplicates are skipped and counted. A row
 * whose email already belongs to an account is marked registered straight away.
 */
class ContactImport
{
    /**
     * @return array{imported: int, skipped: int, duplicates: int}
     */
    public function import(UploadedFile $file): array
    {
        return $this->importPath($file->getRealPath(), $file->getClientOriginalName());
    }

    /**
     * @return array{imported: int, skipped: int, duplicates: int}
     */
    public function importPath(string $path, string $name): array
    {
        $rows = $this->readRows($path);
        $header = array_map(fn ($h) => strtolower(trim((string) $h)), array_shift($rows) ?? []);

        $emailColumn = array_search('email', $header, true);
        if ($emailColumn === false) {
            throw ValidationException::withMessages([
                'file' => 'The CSV needs an "email" column (optional: first_name, last_name).',
            ]);
        }

        $firstColumn = array_search('first_name', $header, true);
        $lastColumn = array_search('last_name', $header, true);
        $source = mb_substr($name, 0, 255);

        $counts = ['imported' => 0, 'skipped' => 0, 'duplicates' => 0];
        $seen = [];

        foreach ($rows as $row) {
            $email = Contact::normalizeEmail($row[$emailColumn] ?? null);

            if ($email === null || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $counts['skipped']++;

                continue;
            }

            if (isset($seen[$email]) || Contact::where('email', $email)->exists()) {
                $counts['duplicates']++;

                continue;
            }

            $seen[$email] = true;
            $user = User::where('email', $email)->first();

            $contact = Contact::create([
                'email' => $email,
                'first_name' => $this->value($row, $firstColumn),
                'last_name' => $this->value($row, $lastColumn),
                'source' => $source,
                'status' => $user ? ContactStatus::Registered : ContactStatus::Imported,
                'user_id' => $user?->id,
                'registered_at' => $user ? Carbon::now() : null,
            ]);

            SyncContactToResend::dispatch($contact->id)->afterCommit();
            $counts['imported']++;
        }

        return $counts;
    }

    /**
     * @param  array<int, mixed>  $row
     */
    private function value(array $row, int|false $column): ?string
    {
        if ($column === false) {
            return null;
        }

        $value = trim((string) ($row[$column] ?? ''));

        return $value === '' ? null : mb_substr($value, 0, 255);
    }

    /**
     * @return list<list<mixed>>
     */
    private function readRows(string $path): array
    {
        $reader = new CsvReader;
        $reader->open($path);
        $rows = [];

        foreach ($reader->getSheetIterator() as $sheet) {
            foreach ($sheet->getRowIterator() as $row) {
                $cells = array_map(fn ($cell) => $cell->getValue(), $row->getCells());
                if (array_filter($cells, fn ($cell) => trim((string) $cell) !== '') !== []) {
                    $rows[] = $cells;
                }
            }
            break;
        }

        $reader->close();

        return $rows;
    }
}
