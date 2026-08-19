<?php

namespace App\Models;

use Database\Factories\ExternalClientFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * External clients are global, shared records. They deliberately carry no
 * owner column, so standard-client ownership scoping must never be applied.
 *
 * @property int $id
 * @property string $name
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 */
#[Fillable(['name'])]
class ExternalClient extends Model
{
    /** @use HasFactory<ExternalClientFactory> */
    use HasFactory, SoftDeletes;
}
