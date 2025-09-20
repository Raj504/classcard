<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FormOption extends Model
{
    use HasFactory;

    protected $fillable = [
        'tenant_id',
        'label',
    ];

    public function users()
    {
        return $this->belongsToMany(User::class, 'form_data', 'option_id', 'user_id')
            ->withTimestamps();
    }

    public function toSearchableArray()
    {
        return [
            'id' => $this->id,
            'tenant_id' => $this->tenant_id,
            'label' => $this->label,
        ];
    }
}
