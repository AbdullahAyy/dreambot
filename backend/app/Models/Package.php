<?php

namespace App\Models;

use App\Models\Concerns\BelongsToClient;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// client_id kasıtlı olarak dışarıda: her zaman client->packages()->create()
// ilişkisi üzerinden set edilir, mass-assignment ile değil.
#[Fillable(['name', 'price', 'price_type', 'description', 'features', 'delivery_time', 'target_audience'])]
class Package extends Model
{
    use BelongsToClient, HasFactory;

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'features' => 'array',
        ];
    }

    /** @return BelongsTo<Client, $this> */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }
}
