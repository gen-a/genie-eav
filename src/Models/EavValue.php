<?php

declare(strict_types=1);

namespace Genie\Eav\Models;

use Genie\EloquentToolkit\Concerns\HasRelations;
use Genie\EloquentToolkit\Database\ForeignKeys;
use Genie\EloquentToolkit\Query\IndexInputsToQuery;
use Genie\EloquentToolkit\Support\Position;
use Genie\Polyglot\Model;
use Genie\Units\UnitConverter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\DB;

/**
 * @property string|null $cast_type
 * @property-read EavValueDetail|null $details
 */
class EavValue extends Model
{
    use HasRelations;

    protected $attributes = [
        'position' => 0,
        'attribute_id' => null,
    ];

    protected $casts = [
        'position' => 'int',
    ];

    protected $syncRelations = ['details'];
    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = ['position', 'attribute_id'];

    protected $visible = ['id', 'attribute_id', 'position', 'translations', 'name',
        'set_id', 'set_name', 'unit', 'attribute_name', 'label', 'attribute_path', 'details', 'cast_type'];

    protected $table = 'eav_values';

    ///
    protected $translatable = ['name'];

    protected $translationModel = 'Genie\Eav\Models\EavValueTranslation';

    protected $appends = [];

    /**
     * EavValue constructor.
     */
    public function __construct(array $attributes = [])
    {

        parent::__construct($attributes);
    }

    public function attribute(): BelongsTo
    {
        return $this->belongsTo('Genie\Eav\Models\EavAttribute', 'attribute_id', 'id');
    }

    public function details(): HasOne
    {
        return $this->hasOne('Genie\Eav\Models\EavValueDetail', 'value_id', 'id');
    }

    public function getLabelAttribute($src)
    {
        $unitConverter = new UnitConverter();
        return is_null($src) ? '' : $unitConverter->labelAll($src);
    }

    public function getNameAttribute($src)
    {
        $castType = $this->getAttributes()['cast_type'] ?? null;

        if (!is_string($castType) || $castType === '') {
            return $src;
        }

        $this->casts['name'] = $castType;

        return $this->castAttribute('name', $src);
    }

    public static function boot()
    {
        parent::boot();
        static::deleting(function (EavValue $obj) {
            Position::create($obj)->groupBy('attribute_id')->deleting();
        });
        static::creating(function (EavValue $obj) {
            Position::create($obj)->groupBy('attribute_id')->creating();
        });
        static::updating(function (EavValue $obj) {
            Position::create($obj)->groupBy('attribute_id')->updating();
        });
    }

    /**
     * @param Builder $builder
     * @param array $inputs
     * @return mixed
     */
    public function scopeRequested(Builder $builder, array $inputs = [])
    {
        $builder = $builder->withoutGlobalScope('translated');
        $builder = $this->scopeTranslated($builder);
        return IndexInputsToQuery::query($builder)
            ->setAliases(['name' => 'name', 'attribute' => 'attribute_id'])
            ->primaryKey('eav_values.id')
            ->searchIn(['name'])
            ->filterBy(['name'])
            ->withParams(['attribute'])
            ->orderBy(['name', 'position'])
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

    /**
     * @param Builder $query
     * @return mixed
     */
    public function scopeLabeled(Builder $query)
    {

        $unitInSelect = '(CASE WHEN `eav_attributes`.`unit` != ""  THEN CONCAT(" (", `eav_attributes`.`unit`, ")") ELSE "" END)';
        $query
            ->withoutGlobalScope('attribute')
            ->leftJoin('eav_attributes', function ($join) {
                $join->on('eav_values.attribute_id', '=', 'eav_attributes.id');
            })
            ->leftJoin('eav_attributes_translations', function ($join) {
                $join
                    ->on('eav_values.attribute_id', '=', 'eav_attributes_translations.parent_id')
                    ->on('eav_attributes_translations.locale', '=', DB::raw('"' . app()->getLocale() . '"'));
            })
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
                DB::raw('CONCAT(`eav_sets_translations`.`name`, ": ", `eav_attributes_translations`.`name`, ' . $unitInSelect . ', ": ", `eav_values_translations`.`name`) as label'),
                DB::raw('`eav_attributes_translations`.`name` as attribute_name'),
                DB::raw('`eav_sets_translations`.`name` as set_name'),
                DB::raw('CONCAT(`eav_sets`.`code`, ".", `eav_attributes`.`code`) as attribute_path'),
                'eav_attributes.cast_type',
            ])
            ->orderBy('eav_sets.position', 'asc')
            ->orderBy('eav_sets_translations.name', 'asc')
            ->orderBy('eav_attributes.position', 'asc')
            ->orderBy('eav_attributes_translations.name', 'asc')
            ->orderBy(DB::raw('CASE WHEN `eav_attributes`.`sort_order` = "VALUE_POSITION" THEN `eav_values`.`position` ELSE `eav_values_translations`.`name` END'), 'asc');

        return $query;
    }


    public function getTemplate()
    {
        $template = parent::getTemplate();
        $template['details'] = (new EavValueDetail())->getTemplate();
        return $template;
    }

    public static function merge($id, $into)
    {
        $ignoreRelations = ['translations', 'details'];
        $self = new static();
        $ignore = array_map(function ($name) use ($self) {
            return $self->$name()->getModel()->getTable();
        }, $ignoreRelations);

        ForeignKeys::updateReferenced($self->getTable(), $id, $into, $ignore);

        return static::destroy($id);
    }
}
