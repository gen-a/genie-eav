<?php

declare(strict_types=1);

namespace Genie\Eav\Models;

use Illuminate\Database\Eloquent\Model;

class EavSetTranslation extends Model
{
    protected $table = 'eav_sets_translations';

    protected $attributes = [
        'name' => '',
        'description' => '',
    ];

    protected $visible = ['name', 'description', 'locale'];

    protected $fillable = ['name', 'description', 'locale'];

    public $timestamps = false;

    public function set()
    {
        return $this->belongsTo(EavSet::class, 'parent_id', 'id');
    }

}
