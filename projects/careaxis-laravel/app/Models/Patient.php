<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Patient extends Model {
    protected $guarded = [];
    public function department()   { return $this->belongsTo(Department::class); }
    public function appointments() { return $this->hasMany(Appointment::class); }
    public function prescriptions(){ return $this->hasMany(Prescription::class); }
    public function labTests()     { return $this->hasMany(LabTest::class); }
    public function invoices()     { return $this->hasMany(Invoice::class); }
    public function admissions()   { return $this->hasMany(Admission::class); }
    public function scopeAdmitted($q) { return $q->where('status', 'Admitted'); }
}
