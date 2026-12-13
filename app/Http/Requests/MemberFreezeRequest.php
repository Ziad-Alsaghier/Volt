<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class MemberFreezeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return session()->has('volt_member_id');
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'starts_at' => ['required', 'date', 'after_or_equal:today'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
            'reason' => ['required', 'string', 'in:travel,medical,injury,military,other'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }
}
