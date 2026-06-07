<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ServerLogResource extends JsonResource
{
    /**
     * @return array{block: bool, log: string}
     */
    public function toArray(Request $request): array
    {
        return [
            'block' => (bool) $this['block'],
            'unlock' => (bool) $this['unlock'],
            'log' => $this['log'],
        ];
    }
}
