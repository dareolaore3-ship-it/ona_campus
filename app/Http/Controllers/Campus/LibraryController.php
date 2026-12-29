<?php

namespace App\Http\Controllers\Campus;

use App\Http\Controllers\Concerns\ActsForInstitution;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\LibraryBook;
use App\Models\LibraryLoan;
use App\Models\User;
use App\Services\Campus\LibraryService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class LibraryController extends Controller
{
    use ActsForInstitution;

    public function __construct(private readonly LibraryService $library)
    {
    }

    /** Catalogue and circulation desk (institution administrator). */
    public function index(Request $request)
    {
        $search = trim((string) $request->input('q'));
        $books = LibraryBook::query()
            ->when($search, fn ($q) => $q->where(fn ($w) => $w->where('title', 'like', "%{$search}%")->orWhere('author', 'like', "%{$search}%")->orWhere('isbn', 'like', "%{$search}%")))
            ->orderBy('title')->paginate(25)->withQueryString();

        return view('campus.library.index', [
            'books' => $books,
            'search' => $search,
            'outstanding' => LibraryLoan::with(['book', 'borrower'])->outstanding()->orderBy('due_on')->limit(50)->get(),
            'overdueCount' => LibraryLoan::overdue()->count(),
            'stats' => ['titles' => LibraryBook::count(), 'copies' => (int) LibraryBook::sum('copies_total'), 'on_loan' => LibraryLoan::outstanding()->count()],
            'institution' => $this->institution(),
        ]);
    }

    public function storeBook(Request $request)
    {
        $data = $this->validateBook($request);
        $data['copies_available'] = $data['copies_total'];
        $book = LibraryBook::create($data);
        ActivityLog::log('library.book_added', "Catalogued \"{$book->title}\"", ['entity_type' => LibraryBook::class, 'entity_id' => $book->id]);

        return back()->with('success', 'Book added to the catalogue.');
    }

    public function updateBook(Request $request, LibraryBook $book)
    {
        $data = $this->validateBook($request, $book);
        $onLoan = $book->copies_total - $book->copies_available;
        if ($data['copies_total'] < $onLoan) {
            throw ValidationException::withMessages(['copies_total' => "{$onLoan} copies are on loan; the total cannot be lower than that."]);
        }
        $data['copies_available'] = $data['copies_total'] - $onLoan;
        $book->update($data);

        return back()->with('success', 'Catalogue entry updated.');
    }

    public function issue(Request $request)
    {
        $data = $request->validate([
            'library_book_id' => ['required', 'integer', Rule::exists('library_books', 'id')->where('university_id', $this->institutionId())],
            'borrower' => ['required', 'string', 'max:120'],
            'due_on' => ['nullable', 'date', 'after:today'],
        ]);
        $borrower = $this->findBorrower($data['borrower']);
        $loan = $this->library->issue(LibraryBook::findOrFail($data['library_book_id']), $borrower, $request->user(), isset($data['due_on']) ? \Illuminate\Support\Carbon::parse($data['due_on']) : null);
        app(\App\Services\Notifications\Notifier::class)->send($borrower, 'library', 'Library loan', "You borrowed \"{$loan->book->title}\". Please return it by {$loan->due_on->format('j M Y')}.", ['url' => route('library.mine')]);

        return back()->with('success', "Issued to {$borrower->name}, due {$loan->due_on->format('j M Y')}.");
    }

    public function return(Request $request, LibraryLoan $loan)
    {
        $loan = $this->library->return($loan, $request->user());

        return back()->with('success', $loan->fine_amount > 0 ? "Returned {$loan->daysOverdue()} days late. Fine due: " . number_format((float) $loan->fine_amount, 2) . '.' : 'Returned on time.');
    }

    /** A borrower's own loans (students and staff). */
    public function mine(Request $request)
    {
        $loans = LibraryLoan::with('book')->where('borrower_id', $request->user()->id)->latest('issued_on')->get();

        return view('campus.library.mine', ['loans' => $loans, 'institution' => $this->institution()]);
    }

    /** Read-only catalogue search for anyone at the institution. */
    public function catalogue(Request $request)
    {
        $search = trim((string) $request->input('q'));
        $books = LibraryBook::query()
            ->when($search, fn ($q) => $q->where(fn ($w) => $w->where('title', 'like', "%{$search}%")->orWhere('author', 'like', "%{$search}%")->orWhere('isbn', 'like', "%{$search}%")))
            ->orderBy('title')->paginate(25)->withQueryString();

        return view('campus.library.catalogue', compact('books', 'search'));
    }

    private function validateBook(Request $request, ?LibraryBook $book = null): array
    {
        return $request->validate([
            'title' => 'required|string|max:255',
            'author' => 'required|string|max:255',
            'isbn' => ['nullable', 'string', 'max:20', 'regex:/^[0-9Xx-]{10,17}$/', Rule::unique('library_books', 'isbn')->where('university_id', $this->institutionId())->ignore($book?->id)],
            'category' => 'nullable|string|max:80',
            'shelf' => 'nullable|string|max:40',
            'publication_year' => 'nullable|integer|min:1450|max:' . (now()->year + 1),
            'copies_total' => 'required|integer|min:1|max:10000',
        ]);
    }

    private function findBorrower(string $identifier): User
    {
        $id = $this->institutionId();
        $user = User::where('university_id', $id)->where('is_active', true)
            ->where(fn ($q) => $q->where('email', $identifier)
                ->orWhereHas('student', fn ($s) => $s->where('student_id', $identifier))
                ->orWhereHas('lecturer', fn ($l) => $l->where('employee_id', $identifier)))
            ->first();
        if (! $user) {
            throw ValidationException::withMessages(['borrower' => 'No active student or staff member at this institution matches that ID or email.']);
        }

        return $user;
    }
}
