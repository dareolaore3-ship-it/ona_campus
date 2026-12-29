<?php

namespace App\Models;

use App\Models\Concerns\BelongsToInstitution;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LibraryLoan extends Model
{
    use BelongsToInstitution;

    protected $fillable = ['university_id','library_book_id','borrower_id','issued_by','issued_on','due_on','returned_on','received_by','fine_amount'];

    protected $casts = ['issued_on' => 'date', 'due_on' => 'date', 'returned_on' => 'date', 'fine_amount' => 'decimal:2'];

    public function book(): BelongsTo { return $this->belongsTo(LibraryBook::class, 'library_book_id'); }
    public function borrower(): BelongsTo { return $this->belongsTo(User::class, 'borrower_id'); }
    public function scopeOutstanding(Builder $q): Builder { return $q->whereNull('returned_on'); }
    public function scopeOverdue(Builder $q): Builder { return $q->whereNull('returned_on')->whereDate('due_on', '<', now()->toDateString()); }
    public function isOverdue(): bool { return $this->returned_on === null && $this->due_on->lt(now()->startOfDay()); }
    public function daysOverdue(?\Carbon\CarbonInterface $on = null): int
    {
        $end = $this->returned_on ?? ($on ?? now())->copy()->startOfDay();
        return max(0, (int) $this->due_on->diffInDays($end, false));
    }
}
