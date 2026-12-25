<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class patient_work extends Model
{
    use HasFactory;
    protected $table="patient_work";

    protected $casts = [
        'warranty_expiry_date' => 'date',
    ];

    public function doctor()
    {
        return $this->belongsTo(doctors::class, 'doctor_id');
    }

    public function work()
    {
        return $this->belongsTo(work_item::class, 'work_id');
    }

    // The column is named "shade", so the relation needs a different name.
    public function toothShade()
    {
        return $this->belongsTo(tooth_shade::class, 'shade');
    }
}
