<?php

namespace App\Traits;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

trait BelongsToShop
{
    protected static function bootBelongsToShop(): void
    {
        static::addGlobalScope('shop', function (Builder $builder): void {
            if (Auth::check() && Auth::user()->shop_id) {
                $builder->where($builder->qualifyColumn('shop_id'), Auth::user()->shop_id);
            }
        });

        static::creating(function (Model $model): void {
            if (Auth::check() && Auth::user()->shop_id) {
                abort_if(
                    ! empty($model->shop_id) && (int) $model->shop_id !== (int) Auth::user()->shop_id,
                    404
                );
                $model->shop_id = Auth::user()->shop_id;
            }
        });
    }
}
