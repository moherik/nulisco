<?php

namespace App\Http\Requests\Settings;

use App\Rules\Username as UsernameRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProfileRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user() !== null && ! $this->user()->isSuspended();
    }

    /**
     * Normalize input before validation.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'username' => is_string($this->username) ? strtolower(trim($this->username)) : $this->username,
            'name' => is_string($this->name) ? trim($this->name) : $this->name,
            'bio' => is_string($this->bio) ? (trim($this->bio) === '' ? null : trim($this->bio)) : $this->bio,
            'website' => is_string($this->website)
                ? (trim($this->website) === '' ? null : trim($this->website))
                : $this->website,
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $maxBio = (int) config('nulisco.profile.bio_max_chars', 300);
        $maxWebsite = (int) config('nulisco.profile.website_max_chars', 255);
        $maxAvatar = (int) config('nulisco.profile.avatar_max_kb', 2048);

        return [
            'name' => ['required', 'string', 'max:255'],
            'username' => [
                'required',
                'string',
                new UsernameRule,
                Rule::unique('users', 'username')->ignore($this->user()?->id),
            ],
            'bio' => ['nullable', 'string', 'max:'.$maxBio],
            'website' => ['nullable', 'string', 'url:http,https', 'max:'.$maxWebsite],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.$maxAvatar],
            'remove_avatar' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Nama wajib diisi.',
            'name.max' => 'Nama maksimal :max karakter.',
            'username.required' => 'Username wajib diisi.',
            'username.unique' => 'Username sudah digunakan.',
            'bio.max' => 'Bio maksimal :max karakter.',
            'website.url' => 'Format tautan website tidak valid.',
            'website.max' => 'Tautan website maksimal :max karakter.',
            'avatar.image' => 'Foto profil harus berupa gambar.',
            'avatar.mimes' => 'Foto profil harus berformat JPG, PNG, atau WebP.',
            'avatar.max' => 'Ukuran foto profil maksimal :max KB.',
        ];
    }
}
