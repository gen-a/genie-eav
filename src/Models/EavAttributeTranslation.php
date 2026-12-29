<?php

declare(strict_types=1);

namespace Genie\Eav\Models;

use Illuminate\Database\Eloquent\Model;

class EavAttributeTranslation extends Model
{
    protected $table = 'eav_attributes_translations';

    protected $attributes = [
        'name' => '',
        'description' => '',
        'admin_notice' => '',
    ];

    protected $visible = ['name', 'description', 'admin_notice', 'locale'];

    protected $fillable = ['name', 'description', 'admin_notice', 'locale'];

    public $timestamps = false;

    public function attribute()
    {
        return $this->belongsTo(EavAttribute::class, 'parent_id', 'id');
    }

}
