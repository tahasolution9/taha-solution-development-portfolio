<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Bed extends Model {
    protected $guarded = [];
    public function admissions() { return $this->hasMany(Admission::class); }
    public function currentAdmission() {
        return $this->hasOne(Admission::class)->whereNull('discharged_at')->latestOfMany();
    }
    public function scopeOccupied($q) {
        return $q->whereHas('admissions', fn ($a) => $a->whereNull('discharged_at'));
    }
    public function getIsFreeAttribute(): bool { return ! $this->currentAdmission()->exists(); }
}
