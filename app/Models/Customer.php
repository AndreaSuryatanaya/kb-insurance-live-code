<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Customer extends Model
{
    use SoftDeletes;

    protected $table = 'customers';
    protected $primaryKey = 'id';

    public $timestamps = true;

    protected $fillable = ['category_id', 'name', 'age', 'address', 'email'];

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }
}
