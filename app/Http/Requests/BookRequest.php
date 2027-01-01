<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BookRequest extends FormRequest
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
        'name'=>['required','min:2','max:255'],
        'description'=>['required','min:2'],
        'author'=>['required','min:2','max:20'],
        'copies'=>['required','min:1'],
        'price'=>['required','min:1'],
       // 'imag_path'=>['required'], // we can provide a default imag
       // if the admin did not provide one
        'category'=>['required' ,Rule::exists('categories' , 'id')],
        'image' => ['image' , 'nullable' , 'max:5120']
        ];
    }
}
