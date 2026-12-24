<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Prescription extends Model {
    protected $guarded = [];
    protected $casts = ['dispensed_at' => 'datetime'];
    public function patient()  { return $this->belongsTo(Patient::class); }
    public function medicine() { return $this->belongsTo(Medicine::class); }
    public function scopePending($q) { return $q->where('status', 'Pending'); }
}
