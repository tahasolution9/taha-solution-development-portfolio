<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Book;
use App\Models\Exam;
use App\Models\Grade;
use App\Models\Invoice;
use App\Models\Notice;
use App\Models\Payment;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\TransportRoute;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * EduCore — fictional school-management sample by Taha Solutions.
 * One controller keeps the sample readable; a production build would
 * split these into resource controllers with policies per role.
 */
class EduCoreController extends Controller
{
    /** 1. Dashboard KPIs. */
    public function dashboard()
    {
        return view('educore.dashboard', [
            'students' => Student::count(),
            'teachers' => Teacher::count(),
            'attendanceAvg' => round(Attendance::whereIn('status', ['present', 'late'])
                ->count() / max(Attendance::count(), 1) * 100, 1),
            'feesCollectedPct' => (int) round(
                Invoice::sum('paid') / max(Invoice::sum('amount'), 1) * 100),
            'notices' => Notice::latest()->take(3)->get(),
            'exams' => Exam::whereDate('date', '>=', today())->orderBy('date')->take(4)->get(),
        ]);
    }

    /** 2. Student list: search + filter by class. */
    public function students(Request $request)
    {
        $students = Student::with('schoolClass')
            ->when($request->q, fn ($q, $term) => $q->where(
                fn ($w) => $w->where('name', 'like', "%{$term}%")
                    ->orWhere('roll_no', 'like', "%{$term}%")))
            ->when($request->class_id, fn ($q, $id) => $q->where('school_class_id', $id))
            ->orderBy('name')->paginate(25)->withQueryString();

        return view('educore.students', compact('students'));
    }

    /** 3. Add student (validated). */
    public function storeStudent(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:120'],
            'school_class_id' => ['required', 'exists:school_classes,id'],
            'guardian_name' => ['required', 'string', 'min:3', 'max:120'],
            'guardian_phone' => ['required', 'regex:/^[0-9+\-\s]{10,}$/'],
        ]);
        $student = Student::create($data + [
            'roll_no' => 'EC-'.(1000 + Student::max('id') + 1),
        ]);

        return back()->with('toast', "{$student->name} enrolled (sample).");
    }

    /** 3b. Edit student. */
    public function updateStudent(Request $request, Student $student)
    {
        $student->update($request->validate([
            'name' => ['required', 'string', 'min:3', 'max:120'],
            'school_class_id' => ['required', 'exists:school_classes,id'],
            'guardian_name' => ['required', 'string', 'min:3', 'max:120'],
            'guardian_phone' => ['required', 'regex:/^[0-9+\-\s]{10,}$/'],
        ]));

        return back()->with('toast', "{$student->name} updated.");
    }

    /** 4. Teachers directory. */
    public function teachers(Request $request)
    {
        return view('educore.teachers', ['teachers' => Teacher::query()
            ->when($request->q, fn ($q, $term) => $q->where('name', 'like', "%{$term}%")
                ->orWhere('subject', 'like', "%{$term}%"))
            ->orderBy('name')->get()]);
    }

    /** 5. Classes & sections with enrolment counts. */
    public function classes()
    {
        return view('educore.classes', ['classes' => SchoolClass::withCount('students')
            ->with('classTeacher')->orderBy('name')->get()]);
    }

    /** 6. Attendance sheet for one class + date, with percentage. */
    public function attendance(Request $request)
    {
        $class = SchoolClass::findOrFail($request->integer('class_id'));
        $date = $request->date('date') ?? today();
        $marks = Attendance::where('school_class_id', $class->id)
            ->whereDate('date', $date)->pluck('status', 'student_id');

        return view('educore.attendance', [
            'class' => $class, 'date' => $date, 'marks' => $marks,
            'students' => $class->students()->orderBy('name')->get(),
            'presentPct' => $marks->count()
                ? (int) round($marks->filter(fn ($s) => $s !== 'absent')->count() / $marks->count() * 100)
                : null,
        ]);
    }

    public function storeAttendance(Request $request)
    {
        $data = $request->validate([
            'school_class_id' => ['required', 'exists:school_classes,id'],
            'date' => ['required', 'date'],
            'marks' => ['required', 'array'],
            'marks.*' => ['in:present,absent,late'],
        ]);
        DB::transaction(function () use ($data) {
            foreach ($data['marks'] as $studentId => $status) {
                Attendance::updateOrCreate(
                    ['student_id' => $studentId, 'date' => $data['date']],
                    ['school_class_id' => $data['school_class_id'], 'status' => $status]);
            }
        });

        return back()->with('toast', 'Attendance saved.');
    }

    /** 7. Timetable (periods stored as JSON on the class in this sample). */
    public function timetable(SchoolClass $schoolClass)
    {
        return view('educore.timetable', ['class' => $schoolClass,
            'periods' => $schoolClass->timetable ?? []]);
    }

    /** 8. Grades entry + GPA (4.0 scale). */
    public function grades(Student $student)
    {
        return view('educore.grades', ['student' => $student->load('grades'),
            'gpa' => self::gpa($student->grades->pluck('marks'))]);
    }

    public function storeGrades(Request $request, Student $student)
    {
        $data = $request->validate(['marks' => ['required', 'array'],
            'marks.*' => ['numeric', 'between:0,100']]);
        foreach ($data['marks'] as $subject => $marks) {
            Grade::updateOrCreate(
                ['student_id' => $student->id, 'subject' => $subject],
                ['marks' => $marks]);
        }

        return back()->with('toast', 'Grades saved — GPA '.
            number_format(self::gpa(collect($data['marks'])), 2));
    }

    public static function gpa($marks): float
    {
        if ($marks->isEmpty()) {
            return 0.0;
        }
        $points = $marks->map(fn ($m) => $m >= 90 ? 4.0 : ($m >= 80 ? 3.7
            : ($m >= 70 ? 3.0 : ($m >= 60 ? 2.3 : ($m >= 50 ? 1.7 : 0.0)))));

        return round($points->avg(), 2);
    }

    /** 9. Printable report card. */
    public function reportCard(Student $student)
    {
        $student->load(['grades', 'schoolClass']);

        return view('educore.report-card', ['student' => $student,
            'gpa' => self::gpa($student->grades->pluck('marks')),
            'average' => round($student->grades->avg('marks') ?? 0, 1)]);
    }

    /** 10. Fee invoices + record payment (never overpays the balance). */
    public function fees(Request $request)
    {
        return view('educore.fees', ['invoices' => Invoice::with('student')
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->latest()->paginate(25)->withQueryString()]);
    }

    public function recordPayment(Request $request, Invoice $invoice)
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'gt:0',
                'lte:'.($invoice->amount - $invoice->paid)],
            'method' => ['required', 'in:cash,bank,card,wallet'],
        ]);
        DB::transaction(function () use ($invoice, $data) {
            Payment::create($data + ['invoice_id' => $invoice->id]);
            $invoice->increment('paid', $data['amount']);
            $invoice->refresh()->update(['status' => $invoice->paid >= $invoice->amount
                ? 'paid' : 'partial']);
        });

        return back()->with('toast', 'Payment recorded.');
    }

    /** 11. Exams schedule + ranked results. */
    public function exams()
    {
        return view('educore.exams', [
            'exams' => Exam::orderBy('date')->get(),
            'top' => Student::withAvg('grades', 'marks')
                ->orderByDesc('grades_avg_marks')->take(5)->get(),
        ]);
    }

    /** 12. Library issue / return. */
    public function library(Request $request)
    {
        return view('educore.library', ['books' => Book::with('currentIssue.student')
            ->when($request->q, fn ($q, $term) => $q->where('title', 'like', "%{$term}%")
                ->orWhere('author', 'like', "%{$term}%"))->orderBy('title')->get()]);
    }

    public function issueBook(Request $request, Book $book)
    {
        $data = $request->validate(['student_id' => ['required', 'exists:students,id']]);
        abort_if($book->currentIssue, 422, 'Already issued.');
        $book->issues()->create($data + ['issued_at' => now(), 'due_at' => now()->addWeeks(2)]);

        return back()->with('toast', "“{$book->title}” issued.");
    }

    public function returnBook(Book $book)
    {
        $book->currentIssue?->update(['returned_at' => now()]);

        return back()->with('toast', "“{$book->title}” returned.");
    }

    /** 13. Transport routes. */
    public function transport()
    {
        return view('educore.transport', ['routes' => TransportRoute::all()]);
    }

    /** 14. Notice board + post notice. */
    public function notices()
    {
        return view('educore.notices', ['notices' => Notice::latest()->get()]);
    }

    public function storeNotice(Request $request)
    {
        Notice::create($request->validate([
            'title' => ['required', 'string', 'min:3', 'max:160'],
            'audience' => ['required', 'in:everyone,parents,teachers,students'],
            'message' => ['required', 'string', 'min:5'],
        ]));

        return back()->with('toast', 'Notice published.');
    }

    /** 15. Parent portal — guardians only ever see their own child. */
    public function parentPortal(Request $request)
    {
        $student = Student::with(['grades', 'invoices', 'schoolClass'])
            ->where('guardian_user_id', $request->user()->id)
            ->findOrFail($request->integer('student_id'));

        return view('educore.parent-portal', ['student' => $student,
            'gpa' => self::gpa($student->grades->pluck('marks')),
            'notices' => Notice::whereIn('audience', ['everyone', 'parents'])
                ->latest()->take(5)->get()]);
    }

    /** 16. Reports data for canvas charts. */
    public function reports()
    {
        return view('educore.reports', [
            'attendanceByClass' => Attendance::selectRaw(
                'school_class_id, AVG(status != "absent") * 100 AS pct')
                ->groupBy('school_class_id')->get(),
            'fees' => ['collected' => Invoice::sum('paid'),
                'outstanding' => Invoice::sum('amount') - Invoice::sum('paid')],
            'enrolment' => SchoolClass::withCount('students')->get(),
        ]);
    }

    /** 18. Global search across students, teachers, books, notices. */
    public function search(Request $request)
    {
        $term = '%'.$request->string('q').'%';

        return response()->json([
            'students' => Student::where('name', 'like', $term)
                ->orWhere('roll_no', 'like', $term)->take(5)->get(['id', 'name']),
            'teachers' => Teacher::where('name', 'like', $term)
                ->orWhere('subject', 'like', $term)->take(5)->get(['id', 'name']),
            'books' => Book::where('title', 'like', $term)->take(5)->get(['id', 'title']),
            'notices' => Notice::where('title', 'like', $term)->take(5)->get(['id', 'title']),
        ]);
    }
}
