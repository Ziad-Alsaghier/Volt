<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class MemberPortalLoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'member_code' => ['required', 'string', 'max:30'],
            'phone' => ['required', 'string', 'max:30'],
        ];
    }
}
