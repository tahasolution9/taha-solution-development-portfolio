<?php
// CareAxis (fictional concept build) — representative Laravel controller.
// Demo data only; wire Blade views + auth/role middleware for a full app.
namespace App\Http\Controllers;

use App\Models\{Appointment, Bed, Invoice, LabTest, Patient, Prescription};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Auth, DB};

class CareAxisController extends Controller
{
    private function audit(string $action): void
    {
        DB::table('audit_logs')->insert([
            'user_id' => Auth::id(), 'role' => Auth::user()?->role ?? 'system',
            'action' => $action, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function dashboard()
    {
        return view('careaxis.dashboard', [
            'patients'     => Patient::count(),
            'appointments' => Appointment::today()->count(),
            'bedsOccupied' => Bed::occupied()->count(),
            'bedsTotal'    => Bed::count(),
            'collected'    => Invoice::sum('paid_amount'),
            'outstanding'  => Invoice::sum(DB::raw('total_amount - paid_amount')),
            'triage'       => DB::table('triage_entries')->whereNull('seen_at')
                                ->orderBy('level')->orderBy('created_at')->get(),
            'lowStock'     => DB::table('medicines')->where('stock', '<', 50)->get(),
        ]);
    }

    // ---- Patients -------------------------------------------------------
    public function patients(Request $request)
    {
        $patients = Patient::query()
            ->when($request->q, fn ($q, $term) => $q->where(
                fn ($w) => $w->where('name', 'like', "%{$term}%")
                             ->orWhere('mrn', 'like', "%{$term}%")
                             ->orWhere('phone', 'like', "%{$term}%")))
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->latest()->paginate(25)->withQueryString();

        return view('careaxis.patients', compact('patients'));
    }

    public function storePatient(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:120', 'age' => 'required|integer|min:0|max:120',
            'gender' => 'required|in:Female,Male,Other', 'phone' => 'required|string|max:20',
            'blood_group' => 'required|in:A+,A-,B+,B-,O+,O-,AB+,AB-',
            'department_id' => 'required|exists:departments,id',
            'coverage' => 'nullable|in:Insured,Self-pay',
        ]);
        $patient = Patient::create($data + [
            'mrn' => 'CA-' . (1047 + Patient::count() + 1), 'status' => 'Outpatient',
        ]);
        $this->audit("Registered patient {$patient->name} ({$patient->mrn})");

        return back()->with('success', "Patient registered: {$patient->mrn}");
    }

    public function medicalRecord(Patient $patient)
    {
        $patient->load(['appointments', 'prescriptions', 'labTests', 'invoices', 'admissions']);
        $this->audit("Viewed medical record {$patient->mrn}"); // access logging matters for medical data
        return view('careaxis.record', compact('patient'));
    }

    // ---- Appointments & schedules --------------------------------------
    public function appointments()
    {
        return view('careaxis.appointments', [
            'appointments' => Appointment::with(['patient', 'doctor'])->today()->orderBy('time')->get(),
            'patients' => Patient::orderBy('name')->get(),
            'doctors'  => DB::table('doctors')->orderBy('name')->get(),
        ]);
    }

    public function storeAppointment(Request $request)
    {
        $data = $request->validate([
            'patient_id' => 'required|exists:patients,id',
            'doctor_id'  => 'required|exists:doctors,id',
            'date' => 'required|date', 'time' => 'required|date_format:H:i',
        ]);
        // Prevent double-booking the same doctor slot.
        abort_if(Appointment::where('doctor_id', $data['doctor_id'])
            ->where('date', $data['date'])->where('time', $data['time'])
            ->where('status', '!=', 'Cancelled')->exists(), 422, 'That slot is already booked.');

        $appointment = Appointment::create($data + ['status' => 'Booked']);
        $this->audit("Booked appointment #{$appointment->id}");
        return back()->with('success', 'Appointment booked.');
    }

    public function appointmentStatus(Request $request, Appointment $appointment)
    {
        $data = $request->validate(['status' => 'required|in:Checked-in,Cancelled,Completed']);
        $appointment->update($data);
        $this->audit("Appointment #{$appointment->id} -> {$data['status']}");
        return back();
    }

    public function doctors()     { return view('careaxis.doctors', ['doctors' => DB::table('doctors')->join('departments', 'departments.id', '=', 'doctors.department_id')->select('doctors.*', 'departments.name as department')->get()]); }
    public function departments() { return view('careaxis.departments', ['departments' => DB::table('departments')->get()]); }
    public function wards()       { return view('careaxis.wards', ['beds' => Bed::with('currentAdmission.patient')->orderBy('code')->get()]); }
    public function staff(Request $request)
    {
        return view('careaxis.staff', ['staff' => DB::table('staff')
            ->when($request->shift, fn ($q, $s) => $q->where('shift', $s))->orderBy('name')->get()]);
    }

    // ---- Admissions / beds ---------------------------------------------
    public function admit(Request $request)
    {
        $data = $request->validate([
            'patient_id' => 'required|exists:patients,id',
            'bed_id'     => 'required|exists:beds,id',
        ]);
        DB::transaction(function () use ($data) {
            $bed = Bed::lockForUpdate()->findOrFail($data['bed_id']);
            abort_if($bed->currentAdmission()->exists(), 422, 'Bed is already occupied.');
            DB::table('admissions')->insert($data + ['admitted_at' => now(), 'created_at' => now(), 'updated_at' => now()]);
            Patient::whereKey($data['patient_id'])->update(['status' => 'Admitted']);
        });
        $this->audit('Admitted patient #' . $data['patient_id'] . ' to bed #' . $data['bed_id']);
        return back()->with('success', 'Patient admitted and bed assigned.');
    }

    public function discharge(int $admission)
    {
        DB::transaction(function () use ($admission) {
            $row = DB::table('admissions')->lockForUpdate()->find($admission);
            abort_if(! $row || $row->discharged_at, 422, 'Admission already discharged.');
            DB::table('admissions')->where('id', $admission)->update(['discharged_at' => now()]);
            Patient::whereKey($row->patient_id)->update(['status' => 'Discharged']);
        });
        $this->audit("Discharged admission #{$admission}");
        return back()->with('success', 'Patient discharged; bed is free.');
    }

    public function dischargeSummary(int $admission)
    {
        $row = DB::table('admissions')->join('patients', 'patients.id', '=', 'admissions.patient_id')
            ->join('beds', 'beds.id', '=', 'admissions.bed_id')
            ->where('admissions.id', $admission)
            ->select('admissions.*', 'patients.name', 'patients.mrn', 'beds.code as bed')->firstOrFail();
        return view('careaxis.discharge-summary', ['admission' => $row]); // print stylesheet in Blade
    }

    // ---- Pharmacy & prescriptions --------------------------------------
    public function pharmacy(Request $request)
    {
        return view('careaxis.pharmacy', ['medicines' => DB::table('medicines')
            ->when($request->q, fn ($q, $t) => $q->where('name', 'like', "%{$t}%"))->orderBy('name')->get()]);
    }

    public function restock(Request $request)
    {
        $data = $request->validate(['medicine_id' => 'required|exists:medicines,id', 'qty' => 'required|integer|min:1']);
        DB::table('medicines')->where('id', $data['medicine_id'])->increment('stock', $data['qty']);
        $this->audit("Restocked medicine #{$data['medicine_id']} +{$data['qty']}");
        return back();
    }

    public function storePrescription(Request $request)
    {
        $data = $request->validate([
            'patient_id' => 'required|exists:patients,id',
            'medicine_id' => 'required|exists:medicines,id',
            'quantity' => 'required|integer|min:1',
        ]);
        Prescription::create($data + ['doctor_id' => Auth::id(), 'status' => 'Pending']);
        return back()->with('success', 'Prescription created.');
    }

    public function dispense(Prescription $prescription)
    {
        DB::transaction(function () use ($prescription) {
            abort_if($prescription->status !== 'Pending', 422, 'Already dispensed.');
            $medicine = DB::table('medicines')->lockForUpdate()->find($prescription->medicine_id);
            abort_if($medicine->stock < $prescription->quantity, 422, 'Not enough stock.');
            DB::table('medicines')->where('id', $medicine->id)->decrement('stock', $prescription->quantity);
            $prescription->update(['status' => 'Dispensed', 'dispensed_at' => now()]);
        });
        $this->audit("Dispensed prescription #{$prescription->id}");
        return back()->with('success', 'Dispensed — stock updated.');
    }

    // ---- Laboratory ------------------------------------------------------
    public function storeLabTest(Request $request)
    {
        $data = $request->validate([
            'patient_id' => 'required|exists:patients,id',
            'test_name'  => 'required|string|max:80',
        ]);
        LabTest::create($data + ['status' => 'Queued']);
        return back()->with('success', 'Lab test queued.');
    }

    public function labResult(Request $request, LabTest $labTest)
    {
        $data = $request->validate(['result' => 'required|string|max:500']);
        $labTest->update($data + ['status' => 'Completed', 'completed_at' => now()]);
        DB::table('notifications')->insert([
            'title' => "Lab result ready: {$labTest->test_name}", 'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->audit("Entered lab result #{$labTest->id}");
        return back();
    }

    // ---- Billing & payments ---------------------------------------------
    public function billing()
    {
        return view('careaxis.billing', ['invoices' => Invoice::with('patient')->latest()->paginate(25)]);
    }

    public function storeInvoice(Request $request)
    {
        $data = $request->validate([
            'patient_id' => 'required|exists:patients,id',
            'items' => 'required|string|max:255',
            'total_amount' => 'required|numeric|min:1',
        ]);
        Invoice::create($data + ['paid_amount' => 0]);
        return back()->with('success', 'Invoice created.');
    }

    public function recordPayment(Request $request, Invoice $invoice)
    {
        $data = $request->validate(['amount' => 'required|numeric|min:0.01', 'method' => 'nullable|in:Cash,Card,Insurance']);
        DB::transaction(function () use ($invoice, $data) {
            $invoice = Invoice::lockForUpdate()->findOrFail($invoice->id);
            $amount = min($data['amount'], $invoice->balance); // never over-collect
            abort_if($amount <= 0, 422, 'Invoice is already settled.');
            DB::table('payments')->insert([
                'invoice_id' => $invoice->id, 'amount' => $amount,
                'method' => $data['method'] ?? 'Cash', 'created_at' => now(), 'updated_at' => now(),
            ]);
            $invoice->increment('paid_amount', $amount);
        });
        $this->audit("Recorded payment on invoice #{$invoice->id}");
        return back()->with('success', 'Payment recorded.');
    }

    // ---- Emergency triage -------------------------------------------------
    public function triage()
    {
        return view('careaxis.triage', ['queue' => DB::table('triage_entries')
            ->whereNull('seen_at')->orderBy('level')->orderBy('created_at')->get()]);
    }

    public function storeTriage(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:120', 'complaint' => 'required|string|max:255',
            'level' => 'required|integer|min:1|max:5',
        ]);
        DB::table('triage_entries')->insert($data + ['created_at' => now(), 'updated_at' => now()]);
        if ($data['level'] <= 2) {
            DB::table('notifications')->insert([
                'title' => "ER triage level {$data['level']} — {$data['name']}",
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }
        $this->audit("Triaged {$data['name']} at level {$data['level']}");
        return back();
    }

    public function triageSeen(int $entry)
    {
        DB::table('triage_entries')->where('id', $entry)->update(['seen_at' => now()]);
        return back();
    }

    // ---- Reports, notifications, roles, settings, audit, search ---------
    public function reports()
    {
        return view('careaxis.reports', [
            'byDepartment' => DB::table('departments')->leftJoin('patients', 'patients.department_id', '=', 'departments.id')
                ->groupBy('departments.name')->select('departments.name', DB::raw('COUNT(patients.id) as total'))->get(),
            'collected' => Invoice::sum('paid_amount'),
            'outstanding' => Invoice::sum(DB::raw('total_amount - paid_amount')),
            'occupancy' => Bed::count() ? round(Bed::occupied()->count() / Bed::count() * 100) : 0,
        ]);
    }

    public function notifications()
    {
        return view('careaxis.notifications', ['notifications' => DB::table('notifications')->latest()->paginate(25)]);
    }

    public function markNotificationRead(int $id)
    {
        DB::table('notifications')->where('id', $id)->update(['read_at' => now()]);
        return back();
    }

    public function roles()
    {
        return view('careaxis.roles', ['roles' => [
            'admin' => 'All modules, settings, billing, audit',
            'doctor' => 'Patients, records, prescriptions, lab orders',
            'nurse' => 'Wards, triage, admissions, records (view)',
            'reception' => 'Registration, appointments, billing',
            'pharmacist' => 'Pharmacy inventory, dispensing',
        ]]);
    }

    public function settings() { return view('careaxis.settings'); }

    public function updateSettings(Request $request)
    {
        $data = $request->validate([
            'hospital_name' => 'required|string|max:120',
            'currency' => 'required|in:PKR,USD,GBP',
            'low_stock_threshold' => 'required|integer|min:1',
            'sms_reminders' => 'boolean', 'insurance_check' => 'boolean',
        ]);
        foreach ($data as $key => $value) {
            DB::table('settings')->updateOrInsert(['key' => $key], ['value' => (string) $value, 'updated_at' => now()]);
        }
        $this->audit('Updated settings');
        return back()->with('success', 'Settings saved.');
    }

    public function auditLog()
    {
        return view('careaxis.audit', ['logs' => DB::table('audit_logs')->latest()->paginate(50)]);
    }

    public function globalSearch(Request $request)
    {
        $q = trim((string) $request->q);
        if (mb_strlen($q) < 2) return response()->json([]);
        return response()->json([
            'patients'  => Patient::where('name', 'like', "%{$q}%")->orWhere('mrn', 'like', "%{$q}%")->limit(5)->get(['id', 'name', 'mrn']),
            'doctors'   => DB::table('doctors')->where('name', 'like', "%{$q}%")->limit(5)->get(['id', 'name']),
            'medicines' => DB::table('medicines')->where('name', 'like', "%{$q}%")->limit(5)->get(['id', 'name', 'stock']),
            'invoices'  => Invoice::where('id', $q)->limit(5)->get(['id', 'patient_id', 'total_amount', 'paid_amount']),
        ]);
    }
}
