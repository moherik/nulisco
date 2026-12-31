<?php

namespace App\Http\Requests\Post;

use App\Enums\PostVisibility;
use App\Models\Post;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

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
        $isReply = $this->filled('parent_id');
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
     * Require at least a title or a body when saving a draft.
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

                if ($this->filled('parent_id')) {
                    return;
                }

                if ((string) $this->input('intent', 'publish') !== 'draft') {
                    return;
                }

                $title = trim((string) $this->input('title', ''));
                $body = trim((string) $this->input('body', ''));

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
        $isReply = $this->filled('parent_id');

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
            'parent_id.exists' => 'Postingan yang dibalas tidak ditemukan.',
            'quoted_post_id.exists' => 'Postingan yang dikutip tidak ditemukan.',
            'quoted_post_id.prohibited' => 'Balasan tidak dapat mengutip postingan.',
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
            'media' => 'media',
            'media.*' => 'media',
        ];
    }
}
