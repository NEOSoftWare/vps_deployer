<?php

declare(strict_types=1);

namespace App\Http\Requests\Deployer;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CreateRootRequest extends FormRequest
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
            'email' => ['required', 'email'],
            'has_fill_test_data' => ['nullable', 'boolean'],
        ];
    }

    public function serverId(): int
    {
        return (int) $this->validated('server');
    }

    public function email(): string
    {
        return (string) $this->validated('email');
    }

    public function hasFillTestData(): bool
    {
        return (bool) ($this->validated('has_fill_test_data') ?? false);
    }
}
