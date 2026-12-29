<?php

namespace App\Services\Campus;

use App\Models\ActivityLog;
use App\Models\LibraryBook;
use App\Models\LibraryLoan;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Library circulation: issue and return copies, with the institution's loan
 * period, per-borrower limit and daily overdue fine.
 */
class LibraryService
{
    public function issue(LibraryBook $book, User $borrower, User $by, ?CarbonInterface $dueOn = null): LibraryLoan
    {
        if ((int) $borrower->university_id !== (int) $book->university_id) {
            throw ValidationException::withMessages(['borrower' => 'The borrower must belong to this institution.']);
        }
        $institution = $book->institution;
        $max = (int) $institution->setting('library_max_loans');
        if (LibraryLoan::where('borrower_id', $borrower->id)->whereNull('returned_on')->count() >= $max) {
            throw ValidationException::withMessages(['borrower' => "This borrower already has {$max} books out, the limit set by the institution."]);
        }
        if (LibraryLoan::where('borrower_id', $borrower->id)->overdue()->exists()) {
            throw ValidationException::withMessages(['borrower' => 'This borrower has an overdue book. It must be returned before another loan.']);
        }

        return DB::transaction(function () use ($book, $borrower, $by, $dueOn, $institution) {
            // Lock the row so two desks cannot lend the last copy at the same time.
            $fresh = LibraryBook::whereKey($book->id)->lockForUpdate()->first();
            if ($fresh->copies_available < 1) {
                throw ValidationException::withMessages(['library_book_id' => 'No copies of this title are available.']);
            }
            $fresh->decrement('copies_available');
            $loan = LibraryLoan::create([
                'university_id' => $book->university_id,
                'library_book_id' => $book->id,
                'borrower_id' => $borrower->id,
                'issued_by' => $by->id,
                'issued_on' => now()->toDateString(),
                'due_on' => ($dueOn ?? now()->addDays((int) $institution->setting('library_loan_days')))->toDateString(),
            ]);
            ActivityLog::log('library.issued', "Issued \"{$book->title}\" to user #{$borrower->id}", ['entity_type' => LibraryLoan::class, 'entity_id' => $loan->id]);

            return $loan;
        });
    }

    /** Return a loan; the fine is the overdue days times the institution's daily rate. */
    public function return(LibraryLoan $loan, User $by, ?CarbonInterface $on = null): LibraryLoan
    {
        if ($loan->returned_on !== null) {
            throw ValidationException::withMessages(['loan' => 'This book was already returned.']);
        }
        $on = ($on ?? now())->copy()->startOfDay();

        return DB::transaction(function () use ($loan, $by, $on) {
            $rate = (float) $loan->book->institution->setting('library_fine_per_day');
            $loan->returned_on = $on->toDateString();
            $loan->fine_amount = self::fine($loan->due_on, $on, $rate);
            $loan->received_by = $by->id;
            $loan->save();
            LibraryBook::whereKey($loan->library_book_id)->increment('copies_available');
            ActivityLog::log('library.returned', "Returned loan #{$loan->id}" . ($loan->fine_amount > 0 ? " with fine {$loan->fine_amount}" : ''), ['entity_type' => LibraryLoan::class, 'entity_id' => $loan->id]);

            return $loan;
        });
    }

    public static function fine(CarbonInterface $dueOn, CarbonInterface $returnedOn, float $ratePerDay): float
    {
        $days = max(0, (int) $dueOn->copy()->startOfDay()->diffInDays($returnedOn->copy()->startOfDay(), false));

        return round($days * $ratePerDay, 2);
    }
}
