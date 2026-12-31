<?php

namespace App\Http\Requests\Post;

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

        if (is_string($this->input('excerpt'))) {
            $this->merge(['excerpt' => trim($this->input('excerpt'))]);
        }

        if (is_string($this->input('cover_image'))) {
            $value = trim($this->input('cover_image'));
            $this->merge(['cover_image' => $value === '' ? null : $value]);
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
        $isReply = $post instanceof Post && $post->isReply();
        $isDraft = ! $isReply && (string) $this->input('intent', 'publish') === 'draft';

        $maxBody = $isReply
            ? (int) config('nulisco.posts.max_chars', 500)
            : (int) config('nulisco.posts.max_article_chars', 50000);

        $maxTitle = (int) config('nulisco.posts.max_title_chars', 150);
        $maxExcerpt = (int) config('nulisco.posts.excerpt_chars', 180);
        $maxTags = (int) config('nulisco.posts.max_tags', 5);
        $maxMedia = (int) config('nulisco.posts.max_media', 4);
        $maxMediaSize = (int) config('nulisco.posts.max_media_size_kb', 5120);

        return [
            'intent' => $isReply
                ? ['nullable', Rule::in(['publish'])]
                : ['nullable', Rule::in(['publish', 'draft'])],
            'title' => $isReply
                ? ['prohibited']
                : ($isDraft
                    ? ['nullable', 'string', 'max:'.$maxTitle]
                    : ['required', 'string', 'max:'.$maxTitle]),
            'excerpt' => $isReply
                ? ['prohibited']
                : ['nullable', 'string', 'max:'.$maxExcerpt],
            'body' => $isDraft
                ? ['nullable', 'string', 'max:'.$maxBody]
                : ['required', 'string', 'max:'.$maxBody],
            'visibility' => ['nullable', Rule::in([PostVisibility::Public->value, PostVisibility::Followers->value])],
            'category_id' => $isReply
                ? ['prohibited']
                : ['nullable', 'integer', Rule::exists('categories', 'id')],
            'tags' => $isReply
                ? ['prohibited']
                : ['nullable', 'array', 'max:'.$maxTags],
            'tags.*' => ['string', 'max:80'],
            'cover' => $isReply
                ? ['prohibited']
                : [
                    'nullable',
                    'image',
                    'mimes:jpg,jpeg,png,webp,gif',
                    'max:'.$maxMediaSize,
                ],
            'cover_image' => $isReply
                ? ['prohibited']
                : ['nullable', 'string', 'max:2048'],
            'remove_cover' => ['nullable', 'boolean'],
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
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $post = $this->route('post');

                if (! $post instanceof Post || $post->isReply()) {
                    return;
                }

                if ((string) $this->input('intent', 'publish') !== 'draft') {
                    return;
                }

                $title = trim((string) $this->input('title', $post->title ?? ''));
                $body = trim((string) $this->input('body', $post->body ?? ''));

                if ($title === '' && $body === '') {
                    $validator->errors()->add('body', 'Simpan draft memerlukan judul atau isi.');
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
        $isReply = $post instanceof Post && $post->isReply();

        $maxBody = $isReply
            ? (int) config('nulisco.posts.max_chars', 500)
            : (int) config('nulisco.posts.max_article_chars', 50000);

        return [
            'title.required' => 'Judul artikel wajib diisi.',
            'title.prohibited' => 'Balasan tidak dapat memiliki judul.',
            'title.max' => 'Judul maksimal :max karakter.',
            'excerpt.prohibited' => 'Balasan tidak dapat memiliki deskripsi singkat.',
            'excerpt.max' => 'Deskripsi singkat maksimal :max karakter.',
            'excerpt.string' => 'Deskripsi singkat tidak valid.',
            'body.required' => 'Isi konten wajib diisi.',
            'body.max' => 'Isi konten maksimal '.$maxBody.' karakter.',
            'visibility.in' => 'Visibilitas tidak valid.',
            'category_id.exists' => 'Kategori tidak ditemukan.',
            'category_id.prohibited' => 'Balasan tidak dapat memiliki kategori.',
            'tags.prohibited' => 'Balasan tidak dapat memiliki tag.',
            'tags.array' => 'Tag tidak valid.',
            'tags.max' => 'Maksimal :max tag per artikel.',
            'tags.*.string' => 'Tag tidak valid.',
            'tags.*.max' => 'Tag maksimal :max karakter.',
            'cover.prohibited' => 'Balasan tidak dapat memiliki gambar sampul.',
            'cover.image' => 'Gambar sampul harus berupa gambar.',
            'cover.mimes' => 'Format gambar sampul harus jpg, jpeg, png, webp, atau gif.',
            'cover.max' => 'Ukuran gambar sampul maksimal :max KB.',
            'cover_image.prohibited' => 'Balasan tidak dapat memiliki gambar sampul.',
            'cover_image.string' => 'Gambar sampul tidak valid.',
            'cover_image.max' => 'Gambar sampul tidak valid.',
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
            'intent' => 'tindakan',
            'title' => 'judul',
            'excerpt' => 'deskripsi singkat',
            'body' => 'isi konten',
            'visibility' => 'visibilitas',
            'category_id' => 'kategori',
            'tags' => 'tag',
            'tags.*' => 'tag',
            'cover' => 'gambar sampul',
            'cover_image' => 'gambar sampul',
            'remove_cover' => 'hapus gambar sampul',
            'media' => 'media',
            'media.*' => 'media',
        ];
    }
}
