<?php

namespace App\Models;

use Database\Factories\CategoryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int|null $dealer_id
 * @property string $name
 * @property string $status
 * @property bool $auto_complete
 * @property string $what_field
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['dealer_id', 'name', 'status', 'auto_complete', 'what_field'])]
class Category extends Model
{
    /** @use HasFactory<CategoryFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'auto_complete' => 'boolean',
        ];
    }

    /**
     * Get the dealer that owns the category.
     *
     * @return BelongsTo<Dealer, $this>
     */
    public function dealer(): BelongsTo
    {
        return $this->belongsTo(Dealer::class);
    }
}
