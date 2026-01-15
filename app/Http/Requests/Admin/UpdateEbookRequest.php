<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateEbookRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $ebookId = $this->route('id') ?? $this->route('ebook');

        return [
            'title' => ['sometimes', 'required', 'string', 'max:255'],
            'author' => ['sometimes', 'required', 'string', 'max:255'],
            'description' => ['sometimes', 'required', 'string'],
            'isbn' => [
                'nullable',
                'string',
                'max:50',
                Rule::unique('ebooks', 'isbn')->ignore($ebookId),
            ],
            'category_ids' => ['sometimes', 'nullable', 'array'],
            'category_ids.*' => ['exists:categories,id'],
            'preview_pages' => ['nullable', 'integer', 'min:1', 'max:100'],
            'is_featured' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
            'published_at' => ['nullable', 'date'],
            'pdf_file' => ['sometimes', 'file', 'mimes:pdf', 'max:102400'], // Max 100MB
            'cover_image' => ['sometimes', 'image', 'mimes:jpeg,jpg,png', 'max:5120'], // Max 5MB
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required' => 'Le titre est requis.',
            'author.required' => 'L\'auteur est requis.',
            'description.required' => 'La description est requise.',
            'category_ids.required' => 'Au moins une catégorie est requise.',
            'category_ids.*.exists' => 'Une ou plusieurs catégories sélectionnées sont invalides.',
            'pdf_file.mimes' => 'Le fichier doit être au format PDF.',
            'pdf_file.max' => 'Le fichier PDF ne doit pas dépasser 100 Mo.',
            'cover_image.image' => 'Le fichier doit être une image.',
            'cover_image.mimes' => 'L\'image doit être au format JPEG, JPG ou PNG.',
            'cover_image.max' => 'L\'image ne doit pas dépasser 5 Mo.',
            'preview_pages.min' => 'Le nombre de pages de preview doit être au moins 1.',
            'preview_pages.max' => 'Le nombre de pages de preview ne doit pas dépasser 100.',
        ];
    }
}
