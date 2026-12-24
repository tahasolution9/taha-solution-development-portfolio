<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class LabTest extends Model {
    protected $guarded = [];
    protected $casts = ['completed_at' => 'datetime'];
    public function patient() { return $this->belongsTo(Patient::class); }
    public function scopeQueued($q) { return $q->where('status', 'Queued'); }
}
