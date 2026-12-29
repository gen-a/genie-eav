<?php

declare(strict_types=1);

namespace Genie\Eav\Admin\Actions\Values;

use Genie\Eav\Models\EavValue;
use Genie\Eav\Models\EavValueDetail;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/** Delete an EAV value and its detail (including the detail image). */
class DeleteEavValue
{
    public function execute(EavValue $value): void
    {
        DB::transaction(function () use ($value): void {
            $value->loadMissing('details');
            $detail = $value->details;
            $image = (string) ($detail->image ?? '');

            if ($detail !== null) {
                EavValueDetail::withoutEvents(static function () use ($detail): void {
                    $detail->delete();
                });
            }

            $value->delete();

            if ($image !== '') {
                $imagePath = 'public' . EavValueDetail::FILES_ROOT_DIR . '/' . $image;
                DB::afterCommit(static function () use ($imagePath): void {
                    Storage::delete($imagePath);
                });
            }
        });
    }
}
