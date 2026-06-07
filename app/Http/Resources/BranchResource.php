<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BranchResource extends JsonResource
{
    /**
     * @return array{branch: string, module: ?string}
     */
    public function toArray(Request $request): array
    {
        return [
            'branch' => $this['branch'],
            'module' => $this['module'],
        ];
    }
}
