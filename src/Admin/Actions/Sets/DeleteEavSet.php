<?php

declare(strict_types=1);

namespace Genie\Eav\Admin\Actions\Sets;

use Genie\Eav\Admin\Actions\Attributes\DeleteEavAttribute;
use Genie\Eav\Models\EavAttribute;
use Genie\Eav\Models\EavSet;
use Illuminate\Support\Facades\DB;

/** Delete an EAV set and its descendants through their model lifecycles. */
class DeleteEavSet
{
    public function execute(EavSet $set): bool
    {
        return DB::transaction(static function () use ($set): bool {
            EavAttribute::query()
                ->where('set_id', $set->getKey())
                ->get()
                ->each(static function (EavAttribute $attribute): void {
                    (new DeleteEavAttribute())->execute($attribute);
                });

            return (bool) $set->delete();
        });
    }
}
