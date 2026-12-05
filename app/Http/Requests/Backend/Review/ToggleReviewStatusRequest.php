<?php

namespace App\Http\Requests\Backend\Review;

use Illuminate\Foundation\Http\FormRequest;

class ToggleReviewStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'id' => ['required', 'integer', 'exists:reviews,id'],
            'status' => ['required'],
        ];
    }
}

