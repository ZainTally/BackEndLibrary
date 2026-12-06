<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Override;

class OrderRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'items'=>['required','array','min:1'],
            'items.*.book_id'=>['required','integer','exists:books,id'],
             'items.*.return_date'=>['required','date' , 'after_or_equal:today'],
        ];
    }

    #[Override]
    public function messages()
    {
        return [
            'items.*.book_id' => 'the book id (:input) is not exists in the library',
            'items.*.return_date' => 'the return date is invalid'
        ];
    }
}
