<?php

namespace Tests\Feature\Acceptance;

use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\CourseMaterial;
use App\Models\Document;
use App\Models\Hostel;
use App\Models\HostelRoom;
use App\Models\LibraryBook;
use App\Models\LibraryLoan;
use App\Models\Post;
use App\Models\Role;
use App\Models\RoomAllocation;
use App\Models\Student;
use App\Models\SupportTicket;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Support\AssertsDenied;
use Tests\Support\BuildsAcademicRecords;
use Tests\Support\BuildsInstitutions;
use Tests\TestCase;

/** Library, accommodation, coursework, documents, support and website content: workflow and tenant isolation. */
class CampusModulesTest extends TestCase
{
    use AssertsDenied, BuildsAcademicRecords, BuildsInstitutions, RefreshDatabase;

    public function test_library_issue_return_with_fine_limits_and_isolation(): void
    {
        $a = $this->makeInstitution('AAA');
        $b = $this->makeInstitution('BBB');
        $a['institution']->putSettings(['library_max_loans' => 1, 'library_fine_per_day' => 50, 'library_loan_days' => 14]);

        $this->actingAs($a['admin'])->post(route('library.books.store'), ['title' => 'Introduction to Algorithms', 'author' => 'Demo Author', 'isbn' => '978-0-00-000000-1', 'copies_total' => 1])->assertSessionHasNoErrors();
        $book = LibraryBook::firstOrFail();
        $this->assertSame(1, (int) $book->copies_available);
        $this->post(route('library.issue'), ['library_book_id' => $book->id, 'borrower' => $a['student']->student_id])->assertSessionHasNoErrors();
        $loan = LibraryLoan::firstOrFail();
        $this->assertSame(0, (int) $book->fresh()->copies_available);
        // No copies left; borrower limit reached.
        $this->post(route('library.issue'), ['library_book_id' => $book->id, 'borrower' => $a['lecturer']->employee_id])->assertSessionHasErrors('library_book_id');
        // A borrower from another institution is not found.
        $this->post(route('library.issue'), ['library_book_id' => $book->id, 'borrower' => $b['student']->student_id])->assertSessionHasErrors('borrower');

        $this->actingAs($a['student']->user)->get(route('library.mine'))->assertOk()->assertSee('Introduction to Algorithms');

        // Returned three days late: 3 x 50.
        $loan->update(['due_on' => now()->subDays(3)->toDateString()]);
        $this->actingAs($a['admin'])->post(route('library.loans.return', $loan))->assertSessionHasNoErrors();
        $this->assertEquals(150, (float) $loan->fresh()->fine_amount);
        $this->assertSame(1, (int) $book->fresh()->copies_available);
        $this->assertDatabaseHas('activity_logs', ['action' => 'library.returned']);

        // Isolation.
        $this->actingAs($b['admin'])->get(route('library.index'))->assertOk()->assertDontSee('Introduction to Algorithms');
        $this->put(route('library.books.update', $book), ['title' => 'X', 'author' => 'Y', 'copies_total' => 9])->assertNotFound();
        $this->post(route('library.issue'), ['library_book_id' => $book->id, 'borrower' => $b['student']->student_id])->assertSessionHasErrors('library_book_id');
        $this->post(route('library.loans.return', $loan))->assertNotFound();
        $this->actingAs($b['student']->user)->get(route('library.catalogue'))->assertOk()->assertDontSee('Introduction to Algorithms');
        $this->assertDenied($this->actingAs($a['student']->user)->post(route('library.books.store'), ['title' => 'T', 'author' => 'A', 'copies_total' => 1]));
    }

    public function test_hostel_capacity_gender_one_room_per_session_and_isolation(): void
    {
        $a = $this->makeInstitution('AAA');
        $b = $this->makeInstitution('BBB');
        $year = $this->year();
        $this->actingAs($a['admin'])->post(route('accommodation.hostels.store'), ['name' => 'Unity Hall', 'gender' => 'mixed'])->assertSessionHasNoErrors();
        $hostel = Hostel::firstOrFail();
        $this->post(route('accommodation.rooms.store', $hostel), ['number' => 'A1', 'capacity' => 1])->assertSessionHasNoErrors();
        $room = HostelRoom::firstOrFail();

        $this->post(route('accommodation.allocate'), ['hostel_room_id' => $room->id, 'student' => $a['student']->student_id, 'academic_year' => $year])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('notifications', ['user_id' => $a['student']->user_id, 'category' => 'accommodation']);
        // Room full.
        $other = Student::create(['user_id' => $this->makeUser(Role::STUDENT, $a['institution'])->id, 'university_id' => $a['institution']->id, 'department_id' => $a['department']->id, 'student_id' => 'STU-AAA-500', 'year' => '1', 'semester' => '1']);
        $this->post(route('accommodation.allocate'), ['hostel_room_id' => $room->id, 'student' => $other->student_id, 'academic_year' => $year])->assertSessionHasErrors('hostel_room_id');
        // One room per student per session.
        $this->post(route('accommodation.rooms.store', $hostel), ['number' => 'A2', 'capacity' => 2])->assertSessionHasNoErrors();
        $room2 = HostelRoom::where('number', 'A2')->firstOrFail();
        $this->post(route('accommodation.allocate'), ['hostel_room_id' => $room2->id, 'student' => $a['student']->student_id, 'academic_year' => $year])->assertSessionHasErrors('student');
        $this->actingAs($a['student']->user)->get(route('accommodation.mine'))->assertOk()->assertSee('Unity Hall')->assertSee('A1');

        // Vacating frees the bed.
        $allocation = RoomAllocation::firstOrFail();
        $this->actingAs($b['admin'])->post(route('accommodation.vacate', $allocation))->assertNotFound();
        $this->assertNull($allocation->fresh()->vacated_at);
        $this->post(route('accommodation.allocate'), ['hostel_room_id' => $room->id, 'student' => $b['student']->student_id, 'academic_year' => $year])->assertNotFound();
        $this->post(route('accommodation.rooms.store', $hostel), ['number' => 'Z9', 'capacity' => 1])->assertNotFound();
        $this->actingAs($a['admin'])->post(route('accommodation.vacate', $allocation))->assertSessionHasNoErrors();
        $this->post(route('accommodation.allocate'), ['hostel_room_id' => $room->id, 'student' => $other->student_id, 'academic_year' => $year])->assertSessionHasNoErrors();
        // A student from another institution cannot be placed.
        $this->post(route('accommodation.allocate'), ['hostel_room_id' => $room2->id, 'student' => $b['student']->student_id, 'academic_year' => $year])->assertSessionHasErrors('student');
    }

    public function test_coursework_materials_assignments_submissions_and_isolation(): void
    {
        Storage::fake('local');
        $a = $this->makeInstitution('AAA');
        $b = $this->makeInstitution('BBB');
        $this->enrol($a['student'], $a['course']);

        $this->actingAs($a['lecturer']->user)->post(route('lecturer.coursework.materials.store', $a['course']), ['title' => 'Week 1 slides', 'file' => UploadedFile::fake()->create('week1.pdf', 50, 'application/pdf')])->assertSessionHasNoErrors();
        $material = CourseMaterial::firstOrFail();
        $this->post(route('lecturer.coursework.assignments.store', $a['course']), ['title' => 'Problem set 1', 'instructions' => 'Solve all.', 'due_at' => now()->addWeek()->format('Y-m-d H:i'), 'max_score' => 20])->assertSessionHasNoErrors();
        $assignment = Assignment::firstOrFail();
        $this->assertDatabaseHas('notifications', ['user_id' => $a['student']->user_id, 'category' => 'coursework']);

        $this->actingAs($a['student']->user)->get(route('student.coursework', $a['course']))->assertOk()->assertSee('Week 1 slides')->assertSee('Problem set 1');
        $this->get(route('coursework.materials.download', $material))->assertOk();
        $this->post(route('student.coursework.submit', $assignment), ['file' => UploadedFile::fake()->create('answers.pdf', 40, 'application/pdf')])->assertSessionHasNoErrors();
        $submission = AssignmentSubmission::firstOrFail();

        $this->actingAs($a['lecturer']->user)->post(route('lecturer.coursework.grade', $submission), ['score' => 25])->assertSessionHasErrors('score');
        $this->post(route('lecturer.coursework.grade', $submission), ['score' => 17, 'feedback' => 'Good'])->assertSessionHasNoErrors();
        $this->assertEquals(17, (float) $submission->fresh()->score);

        // Unregistered student and other institution's lecturer are refused.
        $this->assertDenied($this->actingAs($b['student']->user)->get(route('coursework.materials.download', $material)));
        $this->assertDenied($this->actingAs($b['student']->user)->post(route('student.coursework.submit', $assignment), ['file' => UploadedFile::fake()->create('x.pdf', 10, 'application/pdf')]));
        $this->assertDenied($this->actingAs($b['lecturer']->user)->post(route('lecturer.coursework.grade', $submission), ['score' => 1]));
        $this->assertDenied($this->get(route('coursework.submissions.download', $submission)));
        $this->assertDenied($this->get(route('lecturer.coursework.submissions', $assignment)));
        $this->assertDenied($this->post(route('lecturer.coursework.materials.store', $a['course']), ['title' => 'Intrusion', 'description' => 'x']));
        $this->assertDenied($this->delete(route('lecturer.coursework.materials.destroy', $material)));
        $this->assertEquals(17, (float) $submission->fresh()->score);
        $this->assertSame(1, CourseMaterial::withoutGlobalScopes()->count());
    }

    public function test_documents_respect_visibility_parents_and_institutions(): void
    {
        Storage::fake('local');
        $a = $this->makeInstitution('AAA');
        $b = $this->makeInstitution('BBB');
        $registrar = $this->makeUser(Role::REGISTRAR, $a['institution']);
        $this->actingAs($registrar)->post(route('documents.store'), ['title' => 'Admission letter', 'category' => 'letter', 'visibility' => 'student', 'student_number' => $a['student']->student_id, 'file' => UploadedFile::fake()->create('letter.pdf', 20, 'application/pdf')])->assertSessionHasNoErrors();
        $this->post(route('documents.store'), ['title' => 'Staff handbook', 'category' => 'handbook', 'visibility' => 'staff', 'file' => UploadedFile::fake()->create('h.pdf', 20, 'application/pdf')])->assertSessionHasNoErrors();
        $letter = Document::where('title', 'Admission letter')->firstOrFail();
        $handbook = Document::where('title', 'Staff handbook')->firstOrFail();

        $this->actingAs($a['student']->user)->get(route('documents.index'))->assertOk()->assertSee('Admission letter')->assertDontSee('Staff handbook');
        $this->get(route('documents.download', $letter))->assertOk();
        $this->get(route('documents.download', $handbook))->assertNotFound();
        $this->assertDenied($this->post(route('documents.store'), ['title' => 'X', 'category' => 'other', 'visibility' => 'community', 'file' => UploadedFile::fake()->create('x.pdf', 5, 'application/pdf')]));

        // Unverified parent: nothing. Verified parent: the child's letter.
        $this->actingAs($a['parent']->user)->get(route('documents.download', $letter))->assertNotFound();
        $this->linkParent($a['parent'], $a['student']);
        $this->get(route('documents.download', $letter))->assertOk();

        // Lecturers are not records staff.
        $this->actingAs($a['lecturer']->user)->get(route('documents.download', $letter))->assertNotFound();
        // Other institution.
        $this->actingAs($b['admin'])->get(route('documents.download', $letter))->assertNotFound();
        $this->delete(route('documents.destroy', $letter))->assertNotFound();
        $this->post(route('documents.store'), ['title' => 'X', 'category' => 'letter', 'visibility' => 'student', 'student_number' => $a['student']->student_id, 'file' => UploadedFile::fake()->create('x.pdf', 5, 'application/pdf')])->assertSessionHasErrors('student_number');
        $this->assertSame(2, Document::withoutGlobalScopes()->count());
    }

    public function test_support_enquiries_are_private_to_the_author_and_the_desk(): void
    {
        $a = $this->makeInstitution('AAA');
        $b = $this->makeInstitution('BBB');
        $this->actingAs($a['student']->user)->post(route('support.store'), ['category' => 'fees', 'subject' => 'Receipt missing', 'body' => 'I paid but have no receipt.'])->assertSessionHasNoErrors();
        $ticket = SupportTicket::firstOrFail();
        $this->assertNotEmpty($ticket->reference);

        $this->actingAs($a['admin'])->get(route('support.index'))->assertOk()->assertSee('Receipt missing');
        $this->post(route('support.reply', $ticket), ['body' => 'We are checking with the bank.'])->assertSessionHasNoErrors();
        $this->actingAs($a['student']->user)->get(route('support.show', $ticket))->assertOk()->assertSee('We are checking with the bank.');

        $other = $this->makeUser(Role::STUDENT, $a['institution']);
        $this->actingAs($other)->get(route('support.show', $ticket))->assertNotFound();
        $this->actingAs($b['admin'])->get(route('support.show', $ticket))->assertNotFound();
        $this->post(route('support.reply', $ticket), ['body' => 'cross'])->assertNotFound();
        $this->post(route('support.close', $ticket))->assertNotFound();
        $this->get(route('support.index'))->assertOk()->assertDontSee('Receipt missing');
    }

    public function test_website_posts_publish_to_the_institution_site_only(): void
    {
        $this->markTestIncomplete('Posts are not rendered on the public site yet (public website rebuild).');
        $a = $this->makeInstitution('AAA', ['slug' => 'aaa-demo']);
        $b = $this->makeInstitution('BBB', ['slug' => 'bbb-demo']);
        $this->actingAs($a['admin'])->post(route('content.posts.store'), ['type' => 'news', 'title' => 'Matriculation ceremony held', 'body' => 'New students were welcomed.', 'publish' => 1])->assertSessionHasNoErrors();
        $this->post(route('content.posts.store'), ['type' => 'news', 'title' => 'Draft only story', 'body' => 'Not yet.'])->assertSessionHasNoErrors();
        $post = Post::where('title', 'Matriculation ceremony held')->firstOrFail();
        $this->assertNotNull($post->published_at);

        auth()->logout();
        $this->get(route('institutions.show', 'aaa-demo'))->assertOk()->assertSee('Matriculation ceremony held')->assertDontSee('Draft only story');
        $this->get(route('institutions.show', 'bbb-demo'))->assertOk()->assertDontSee('Matriculation ceremony held');

        $this->actingAs($b['admin'])->put(route('content.posts.update', $post), ['type' => 'news', 'title' => 'Hijack', 'body' => 'x'])->assertNotFound();
        $this->delete(route('content.posts.destroy', $post))->assertNotFound();
        $this->assertDenied($this->actingAs($a['student']->user)->post(route('content.posts.store'), ['type' => 'news', 'title' => 'S', 'body' => 'x']));
    }
}
