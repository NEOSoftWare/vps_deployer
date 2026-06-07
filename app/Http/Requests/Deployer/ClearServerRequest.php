<?php

declare(strict_types=1);

namespace App\Http\Requests\Deployer;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ClearServerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, ValidationRule|string>>
     */
    public function rules(): array
    {
        return [
            'server' => ['required', 'integer', Rule::in(config('deployer.servers', []))],
        ];
    }

    public function serverId(): int
    {
        return (int) $this->validated('server');
    }
}
