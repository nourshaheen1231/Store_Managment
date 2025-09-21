<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    use HasFactory;
    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    protected $fillable = [
        'photo',
        'Arabic_name',
        'Arabic_description',
        'English_name',
        'English_description',
    ];
}
