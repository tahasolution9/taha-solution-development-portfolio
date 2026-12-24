<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Appointment extends Model {
    protected $guarded = [];
    protected $casts = ['date' => 'date'];
    public function patient() { return $this->belongsTo(Patient::class); }
    public function doctor()  { return $this->belongsTo(Doctor::class); }
    public function scopeToday($q) { return $q->whereDate('date', today()); }
}
