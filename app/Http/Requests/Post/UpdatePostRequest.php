<?php

namespace App\Http\Requests\Post;

use App\Enums\PostType;
use App\Enums\PostVisibility;
use App\Models\Post;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdatePostRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $post = $this->route('post');

        return $post instanceof Post && $this->user()?->can('update', $post) === true;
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
        $post = $this->route('post');
        $isArticle = $post instanceof Post && $post->type === PostType::Article;

        $maxBody = $isArticle
            ? (int) config('nulisco.posts.max_article_chars', 50000)
            : (int) config('nulisco.posts.max_chars', 500);

        $maxTitle = (int) config('nulisco.posts.max_title_chars', 150);
        $maxMedia = (int) config('nulisco.posts.max_media', 4);
        $maxMediaSize = (int) config('nulisco.posts.max_media_size_kb', 5120);

        return [
            'title' => $isArticle
                ? ['required', 'string', 'max:'.$maxTitle]
                : ['nullable', 'string', 'max:'.$maxTitle],
            'body' => ['required', 'string', 'max:'.$maxBody],
            'visibility' => ['nullable', Rule::in([PostVisibility::Public->value, PostVisibility::Followers->value])],
            'remove_media' => ['nullable', 'array'],
            'remove_media.*' => ['integer'],
            'media' => ['nullable', 'array', 'max:'.$maxMedia],
            'media.*' => [
                'required',
                'image',
                'mimes:jpg,jpeg,png,webp,gif',
                'max:'.$maxMediaSize,
            ],
        ];
    }

    /**
     * Validate that the resulting number of media does not exceed the limit.
     *
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $post = $this->route('post');

                if (! $post instanceof Post) {
                    return;
                }

                $max = (int) config('nulisco.posts.max_media', 4);
                $removeIds = array_map('intval', (array) $this->input('remove_media', []));
                $remaining = $post->media()->whereNotIn('id', $removeIds)->count();
                $incoming = count((array) $this->file('media', []));

                if ($remaining + $incoming > $max) {
                    $validator->errors()->add(
                        'media',
                        'Total media per postingan maksimal '.$max.' berkas.',
                    );
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $post = $this->route('post');
        $isArticle = $post instanceof Post && $post->type === PostType::Article;

        $maxBody = $isArticle
            ? (int) config('nulisco.posts.max_article_chars', 50000)
            : (int) config('nulisco.posts.max_chars', 500);

        return [
            'title.required' => 'Judul artikel wajib diisi.',
            'title.max' => 'Judul maksimal :max karakter.',
            'body.required' => 'Isi konten wajib diisi.',
            'body.max' => 'Isi konten maksimal '.$maxBody.' karakter.',
            'visibility.in' => 'Visibilitas tidak valid.',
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
            'title' => 'judul',
            'body' => 'isi konten',
            'visibility' => 'visibilitas',
            'media' => 'media',
            'media.*' => 'media',
        ];
    }
}
