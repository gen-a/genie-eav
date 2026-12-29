<?php

declare(strict_types=1);

namespace Genie\Eav\Models;

use Illuminate\Database\Eloquent\Model;

class EavValueTranslation extends Model
{
    protected $table = 'eav_values_translations';

    protected $attributes = [
        'name' => '',
    ];

    protected $visible = ['name', 'locale'];

    protected $fillable = ['name', 'locale'];

    public $timestamps = false;

    public function value()
    {
        return $this->belongsTo(EavValue::class, 'parent_id', 'id');
    }

}
