<?php

declare(strict_types=1);

namespace Genie\Eav\Models;

use Genie\EloquentToolkit\Query\HintInputsToQuery;
use Genie\EloquentToolkit\Query\IndexInputsToQuery;
use Genie\EloquentToolkit\Support\Position;
use Genie\Polyglot\Model;
use Genie\Units\UnitConverter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class EavAttribute extends Model
{
    protected $table = 'eav_attributes';

    protected $attributes = [
        'position' => 0,
        'set_id' => null,
        'cast_type' => '',
        'validator' => '',
        'code' => '',
        'access_modifier' => 'public',
        'sort_order' => 'name',
        'unit' => '',
        'is_primary' => 0,
        'is_uni_lang' => 0,
    ];

    protected $casts = [
        'is_primary' => 'boolean',
        'is_uni_lang' => 'boolean',
        'position' => 'int',
    ];

    protected $fillable = [
        'position',
        'set_id',
        'code',
        'validator',
        'cast_type',
        'access_modifier',
        'sort_order',
        'unit',
        'is_primary',
        'is_uni_lang',
    ];

    protected $visible = [
        'id',
        'position',
        'code',
        'access_modifier',
        'validator',
        'cast_type',
        'sort_order',
        'unit',
        'is_primary',
        'is_uni_lang',
        'set_id',
        'translations',
        'name',
        'description',
        'label',
        'attribute_path',
    ];

    ///
    protected $translatable = ['name', 'description', 'admin_notice'];

    protected $translationModel = 'Genie\Eav\Models\EavAttributeTranslation';

    protected $appends = [];

    public function set(): BelongsTo
    {
        return $this->belongsTo('Genie\Eav\Models\EavSet', 'set_id', 'id');
    }

    public function values(): HasMany
    {
        return $this->hasMany(EavValue::class, 'attribute_id', 'id');
    }

    public function getLabelAttribute($src)
    {
        $unitConverter = new UnitConverter();
        return is_null($src) ? '' : $unitConverter->labelAll($src);
    }

    public static function boot()
    {
        parent::boot();
        static::deleting(function (EavAttribute $obj) {
            Position::create($obj)->groupBy('set_id')->deleting();
        });
        static::creating(function (EavAttribute $obj) {
            Position::create($obj)->groupBy('set_id')->creating();
        });
        static::updating(function (EavAttribute $obj) {
            Position::create($obj)->groupBy('set_id')->updating();
        });
    }
    protected static function booted()
    {
        static::addGlobalScope('ordered', function (Builder $builder) {
            $builder->orderBy('eav_attributes.position', 'asc');
        });
    }
    /**
     * @param Builder $builder
     * @param array $inputs
     * @return mixed
     */
    public function scopeRequested(Builder $builder, array $inputs = [])
    {
        $builder = $this->scopeTranslated($builder);
        return IndexInputsToQuery::query($builder)
            ->setAliases(['name' => 'name', 'set' => 'set_id'])
            ->primaryKey('eav_attributes.id')
            ->searchIn(['name', 'code'])
            ->filterBy(['name'])
            ->withParams(['set'])
            ->orderBy(['name', 'code', 'position'])
            ->apply($inputs);
    }

    /**
     * @param Builder $builder
     * @param array $inputs
     * @return mixed
     */
    public function scopeRequestedCount(Builder $builder, array $inputs = [])
    {
        return $this->scopeRequested($builder, array_intersect_key($inputs, array_flip(['params', 'search', 'filters'])));
    }

    public function scopeHint(Builder $builder, array $inputs = [])
    {
        $builder = $this->scopeTranslated($builder);
        return HintInputsToQuery::query($builder)
            ->setAliases(['name' => 'name', 'set' => 'set_id'])
            ->withParams(['set'])
            ->apply($inputs);
    }

    /**
     * @param Builder $query
     * @return mixed
     */
    public function scopeLabeled(Builder $query)
    {
        $unitInSelect = '(CASE WHEN eav_attributes.unit != ""  THEN CONCAT(" (", eav_attributes.unit, ")") ELSE "" END)';
        $query
            ->leftJoin('eav_sets', function ($join) {
                $join
                    ->on('eav_attributes.set_id', '=', 'eav_sets.id');
            })
            ->leftJoin('eav_sets_translations', function ($join) {
                $join
                    ->on('eav_attributes.set_id', '=', 'eav_sets_translations.parent_id')
                    ->on('eav_sets_translations.locale', '=', DB::raw('"' . app()->getLocale() . '"'));
            })
            ->addSelect([
                DB::raw('CONCAT(eav_sets_translations.name, ": ", eav_attributes_translations.name, ' . $unitInSelect . ') as label'),
                DB::raw('eav_sets_translations.name as set_name'),
                DB::raw('CONCAT(eav_sets.code, ".", eav_attributes.code) as attribute_path'),
            ]);

        return $query;
    }
}
