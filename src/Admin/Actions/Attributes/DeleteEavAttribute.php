<?php

declare(strict_types=1);

namespace Genie\Eav\Admin\Actions\Attributes;

use Genie\Eav\Admin\Actions\Values\DeleteEavValue;
use Genie\Eav\Models\EavAttribute;
use Genie\Eav\Models\EavValue;
use Illuminate\Support\Facades\DB;

/** Delete an EAV attribute and its values through their model lifecycles. */
class DeleteEavAttribute
{
    public function execute(EavAttribute $attribute): bool
    {
        return DB::transaction(static function () use ($attribute): bool {
            EavValue::query()
                ->where('attribute_id', $attribute->getKey())
                ->get()
                ->each(static function (EavValue $value): void {
                    (new DeleteEavValue())->execute($value);
                });

            return (bool) $attribute->delete();
        });
    }
}
