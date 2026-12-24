<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Invoice extends Model {
    protected $guarded = [];
    protected $casts = ['total_amount' => 'decimal:2', 'paid_amount' => 'decimal:2'];
    public function patient()  { return $this->belongsTo(Patient::class); }
    public function payments() { return $this->hasMany(Payment::class); }
    public function getBalanceAttribute(): float { return max(0, $this->total_amount - $this->paid_amount); }
    public function getStatusAttribute(): string {
        return $this->balance <= 0 ? 'Paid' : ($this->paid_amount > 0 ? 'Partial' : 'Unpaid');
    }
}
