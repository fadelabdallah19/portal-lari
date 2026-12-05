<?php

namespace App\Actions\Events;

use App\Enums\RegistrationStatus;
use App\Models\Event;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ImportEventResults
{
    public function handle(Event $event, UploadedFile $file): int
    {
        $stream = fopen($file->getRealPath(), 'rb');

        if ($stream === false) {
            throw ValidationException::withMessages(['results_file' => 'File hasil lomba tidak dapat dibaca.']);
        }

        $header = fgetcsv($stream);

        if (isset($header[0])) {
            $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $header[0]) ?? $header[0];
        }

        if ($header === false || array_map(fn ($column) => mb_strtolower(trim((string) $column)), $header) !== ['bib', 'finish_time']) {
            fclose($stream);

            throw ValidationException::withMessages(['results_file' => 'Header CSV harus berurutan: bib,finish_time.']);
        }

        $resultsByBib = [];
        $rowNumber = 1;

        while (($row = fgetcsv($stream)) !== false) {
            $rowNumber++;

            if (count($row) !== 2) {
                fclose($stream);

                throw ValidationException::withMessages(['results_file' => "Format CSV tidak valid pada baris {$rowNumber}."]);
            }

            [$bib, $finishTime] = array_map(fn ($value) => trim((string) $value), $row);

            if ($bib === '' || preg_match('/^\d{1,3}:\d{2}:\d{2}$/', $finishTime) !== 1) {
                fclose($stream);

                throw ValidationException::withMessages(['results_file' => "BIB atau waktu finish tidak valid pada baris {$rowNumber}."]);
            }

            if (isset($resultsByBib[$bib])) {
                fclose($stream);

                throw ValidationException::withMessages(['results_file' => "BIB {$bib} muncul lebih dari sekali."]);
            }

            [$hours, $minutes, $seconds] = array_map('intval', explode(':', $finishTime));

            if ($minutes > 59 || $seconds > 59) {
                fclose($stream);

                throw ValidationException::withMessages(['results_file' => "Waktu finish tidak valid pada baris {$rowNumber}."]);
            }

            $resultsByBib[$bib] = ($hours * 3600) + ($minutes * 60) + $seconds;
        }

        fclose($stream);

        if ($resultsByBib === []) {
            throw ValidationException::withMessages(['results_file' => 'CSV tidak berisi hasil peserta.']);
        }

        $registrationsByBib = $event->registrations()
            ->where('status', RegistrationStatus::Paid)
            ->whereIn('bib', array_keys($resultsByBib))
            ->get(['id', 'bib', 'category_id'])
            ->keyBy('bib');
        $unknownBibs = array_diff(array_keys($resultsByBib), $registrationsByBib->keys()->all());

        if ($unknownBibs !== []) {
            throw ValidationException::withMessages([
                'results_file' => 'BIB tidak ditemukan untuk event ini: '.implode(', ', $unknownBibs),
            ]);
        }

        $resultsByCategory = [];

        foreach ($resultsByBib as $bib => $finishTimeSeconds) {
            $categoryId = $registrationsByBib->get($bib)->category_id;
            $resultsByCategory[$categoryId][$bib] = $finishTimeSeconds;
        }

        $ranksByBib = [];

        foreach ($resultsByCategory as $categoryResults) {
            asort($categoryResults, SORT_NUMERIC);
            $position = 0;
            $previousTime = null;
            $previousRank = null;

            foreach ($categoryResults as $bib => $finishTimeSeconds) {
                $position++;

                if ($finishTimeSeconds !== $previousTime) {
                    $previousRank = $position;
                    $previousTime = $finishTimeSeconds;
                }

                $ranksByBib[$bib] = $previousRank;
            }
        }

        DB::transaction(function () use ($event, $registrationsByBib, $resultsByBib, $ranksByBib): void {
            $event->registrations()
                ->whereNotNull('finish_time_seconds')
                ->update([
                    'finish_time_seconds' => null,
                    'finish_rank' => null,
                ]);

            foreach ($resultsByBib as $bib => $finishTimeSeconds) {
                $registrationsByBib->get($bib)->update([
                    'finish_time_seconds' => $finishTimeSeconds,
                    'finish_rank' => $ranksByBib[$bib],
                ]);
            }
        });

        return count($resultsByBib);
    }
}
