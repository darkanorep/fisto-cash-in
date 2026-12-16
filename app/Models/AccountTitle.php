<?php

namespace App\Models;

use App\Filters\AccountTitleFilter;
use Essa\APIToolKit\Filters\Filterable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class AccountTitle extends Model
{
    use SoftDeletes, Filterable;

    protected string $default_filters = AccountTitleFilter::class;

    protected $guarded = [];

    public function entries(): BelongsToMany {
        return $this->belongsToMany(
            Entry::class,
            'account_title_entry',
            'account_title_id',
            'entry_id'
        )->withTimestamps();
    }
}
