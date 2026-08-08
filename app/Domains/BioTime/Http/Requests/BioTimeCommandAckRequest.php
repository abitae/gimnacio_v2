<?php

namespace App\Domains\BioTime\Http\Requests;

use App\Domains\BioTime\Models\BioTimeAccessCommand;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BioTimeCommandAckRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'status' => ['required', 'string', Rule::in([
                BioTimeAccessCommand::STATUS_ACKED,
                BioTimeAccessCommand::STATUS_FAILED,
            ])],
            'biotime_id' => ['nullable', 'integer', 'min:1'],
            'error' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
