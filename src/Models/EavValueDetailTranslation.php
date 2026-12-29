<?php

declare(strict_types=1);

namespace Genie\Eav\Models;

use Illuminate\Database\Eloquent\Model;

class EavValueDetailTranslation extends Model
{
    protected $table = 'eav_value_details_translations';

    protected $attributes = [
        'info' => '',
        'href' => '',
    ];

    protected $visible = ['info','href', 'locale'];

    protected $fillable = ['info','href', 'locale'];

    public $timestamps = false;

    public function detail()
    {
        return $this->belongsTo(EavValueDetail::class, 'parent_id', 'id');
    }

}
