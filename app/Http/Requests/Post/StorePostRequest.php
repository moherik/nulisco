<?php

namespace App\Http\Requests\Post;

use App\Enums\PostType;
use App\Enums\PostVisibility;
use App\Models\Post;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePostRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('create', Post::class) ?? false;
    }

    /**
     * Normalize input before validation.
     */
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('title'))) {
            $this->merge(['title' => trim($this->input('title'))]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $type = $this->input('type', PostType::Post->value);
        $isArticle = $type === PostType::Article->value;
        $isReply = $this->filled('parent_id');

        $maxBody = $isArticle
            ? (int) config('nulisco.posts.max_article_chars', 50000)
            : (int) config('nulisco.posts.max_chars', 500);

        $maxTitle = (int) config('nulisco.posts.max_title_chars', 150);
        $maxMedia = (int) config('nulisco.posts.max_media', 4);
        $maxMediaSize = (int) config('nulisco.posts.max_media_size_kb', 5120);

        return [
            'type' => ['nullable', Rule::in([PostType::Post->value, PostType::Article->value])],
            'title' => $isArticle
                ? ['required', 'string', 'max:'.$maxTitle]
                : ['nullable', 'string', 'max:'.$maxTitle],
            'body' => ['required', 'string', 'max:'.$maxBody],
            'visibility' => ['nullable', Rule::in([PostVisibility::Public->value, PostVisibility::Followers->value])],
            'parent_id' => [
                'nullable',
                'integer',
                Rule::exists('posts', 'id')->whereNull('deleted_at'),
            ],
            'quoted_post_id' => $isReply
                ? ['prohibited']
                : [
                    'nullable',
                    'integer',
                    Rule::exists('posts', 'id')->whereNull('deleted_at'),
                ],
            'media' => $isReply ? ['prohibited'] : ['nullable', 'array', 'max:'.$maxMedia],
            'media.*' => [
                'required',
                'image',
                'mimes:jpg,jpeg,png,webp,gif',
                'max:'.$maxMediaSize,
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $maxBody = $this->input('type') === PostType::Article->value
            ? (int) config('nulisco.posts.max_article_chars', 50000)
            : (int) config('nulisco.posts.max_chars', 500);

        return [
            'type.in' => 'Jenis konten tidak valid.',
            'title.required' => 'Judul artikel wajib diisi.',
            'title.max' => 'Judul maksimal :max karakter.',
            'body.required' => 'Isi konten wajib diisi.',
            'body.max' => 'Isi konten maksimal '.$maxBody.' karakter.',
            'visibility.in' => 'Visibilitas tidak valid.',
            'parent_id.exists' => 'Postingan yang dibalas tidak ditemukan.',
            'quoted_post_id.exists' => 'Postingan yang dikutip tidak ditemukan.',
            'quoted_post_id.prohibited' => 'Balasan tidak dapat mengutip postingan.',
            'media.prohibited' => 'Balasan tidak dapat menyertakan media.',
            'media.array' => 'Media tidak valid.',
            'media.max' => 'Maksimal :max media per postingan.',
            'media.*.required' => 'Berkas media tidak valid.',
            'media.*.image' => 'Media harus berupa gambar.',
            'media.*.mimes' => 'Format media harus jpg, jpeg, png, webp, atau gif.',
            'media.*.max' => 'Ukuran media maksimal :max KB.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'type' => 'jenis konten',
            'title' => 'judul',
            'body' => 'isi konten',
            'visibility' => 'visibilitas',
            'media' => 'media',
            'media.*' => 'media',
        ];
    }
}
