<?php

declare(strict_types=1);

namespace Genie\Eav\Models;

use Genie\Polyglot\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * @property string|null $image
 * @property int|string|null $value_id
 * @property array<string, mixed> $translations
 */
class EavValueDetail extends Model
{
    public const FILES_ROOT_DIR = '/eav-value-details';

    protected $attributes = [
        'color' => '',
        'image' => '',
        'value_id' => '',
    ];

    protected $hidden = ['image'];

    protected $casts = [];
    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = ['color', 'image', 'value_id', 'src'];

    protected $visible = ['color', 'image', 'value_id', 'src'];

    protected $appends = ['src'];

    protected $table = 'eav_value_details';

    public $timestamps = false;

    protected $with = ['translations'];
    ///
    protected $translatable = ['info', 'href'];

    protected $translationModel = 'Genie\Eav\Models\EavValueDetailTranslation';

    public function value(): BelongsTo
    {
        return $this->belongsTo('Genie\Eav\Models\EavValue', 'value_id', 'id');
    }

    public function saveFile(UploadedFile $file): void
    {
        $this->removeImage();

        $fileName = $file->getClientOriginalName();

        Storage::putFileAs(
            'public' . static::FILES_ROOT_DIR,
            $file,
            $fileName
        );

        $this->image = $fileName;
    }

    public function getSrcAttribute()
    {
        return !empty($this->image) ? '/storage' . static::FILES_ROOT_DIR . '/' . $this->image : '';
    }

    private function removeImage()
    {
        Storage::delete('public' . static::FILES_ROOT_DIR . '/' . $this->image);
        $this->image = '';
    }

    public static function boot()
    {
        parent::boot();
        static::deleting(function (EavValueDetail $obj) {
            $obj->removeImage();
        });
    }

}
