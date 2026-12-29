<?php

declare(strict_types=1);

namespace Genie\Eav\Models;

use Genie\EloquentToolkit\Query\HintInputsToQuery;
use Genie\EloquentToolkit\Query\IndexInputsToQuery;
use Genie\EloquentToolkit\Support\Position;
use Genie\Polyglot\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EavSet extends Model
{
    protected $attributes = [
        'position' => 0,
        'code' => '',
    ];

    protected $casts = [
        'position' => 'int',
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = ['position', 'code'];

    protected $visible = ['id', 'position', 'code', 'translations', 'name', 'description'];

    protected $table = 'eav_sets';

    ///
    protected $translatable = ['name', 'description'];

    protected $translationModel = 'Genie\Eav\Models\EavSetTranslation';

    protected $appends = [];

    public function attributes(): HasMany
    {
        return $this->hasMany(EavAttribute::class, 'set_id', 'id');
    }

    public static function boot()
    {
        parent::boot();
        static::deleting(function (EavSet $obj) {
            Position::create($obj)->deleting();
        });
        static::creating(function (EavSet $obj) {
            Position::create($obj)->creating();
        });
        static::updating(function (EavSet $obj) {
            Position::create($obj)->updating();
        });
    }

    protected static function booted()
    {
        static::addGlobalScope('ordered', function (Builder $builder) {
            $builder->orderBy('eav_sets.position', 'asc');
        });
    }
    /**
     * @param Builder<EavSet> $builder
     * @param array<string, mixed> $inputs
     * @return Builder<EavSet>
     */
    public function scopeRequested(Builder $builder, array $inputs = []): Builder
    {
        $builder = $this->scopeTranslated($builder);
        return IndexInputsToQuery::query($builder)
            ->setAliases(['name' => 'name'])
            ->searchIn(['name', 'code'])
            ->filterBy(['name'])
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
            ->setAliases(['name' => 'name'])
            ->apply($inputs);
    }
}
