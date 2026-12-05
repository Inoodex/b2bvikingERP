<?php

namespace App\Http\Requests\Product;

use Illuminate\Foundation\Http\FormRequest;

class ProductImportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        if ($this->filled('temp_path')) {
            return [
                'temp_path' => ['required', 'string'],
                'original_name' => ['required', 'string'],
            ];
        }

        return [
            'import_file' => ['required', 'file', 'mimes:csv,xlsx,xls', 'max:204800'],
        ];
    }

    public function messages(): array
    {
        return [
            'import_file.required' => 'Please upload a file',
            'import_file.mimes' => 'Only CSV, xlsx, and xls files are allowed',
            'import_file.max' => 'File size must be less than 200MB',
        ];
    }
}

