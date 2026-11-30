<?php

namespace App\Livewire;

use App\Models\User;
use App\Support\SvgSanitizer;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

class Profile extends Component
{
    use WithFileUploads;

    #[Layout('layouts.app')]
    #[Title('app.titles.profile')]

    public string $name = '';

    public string $email = '';

    public string $emailPassword = '';

    public string $currentPassword = '';

    public string $newPassword = '';

    public string $newPasswordConfirmation = '';

    public $avatar = null;

    public function mount()
    {
        $this->name = auth()->user()->name;
        $this->email = auth()->user()->email;
    }

    public function updateProfile()
    {
        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore(auth()->id())],
        ]);

        $emailChanged = $validated['email'] !== auth()->user()->email;

        if ($emailChanged) {
            $this->validate([
                'emailPassword' => ['required', 'string'],
            ]);

            if (! Hash::check($this->emailPassword, auth()->user()->password)) {
                $this->addError('emailPassword', __('app.profile.email_password_wrong'));

                return;
            }
        }

        $data = [
            'name' => $validated['name'],
            'email' => $validated['email'],
        ];

        if ($emailChanged) {
            $data['email_verified_at'] = null;
        }

        auth()->user()->update($data);

        if ($emailChanged) {
            auth()->user()->sendEmailVerificationNotification();
        }

        $this->reset('emailPassword');

        $this->dispatch('toast', type: 'success', message: __('app.profile.profile_updated'));
    }

    public function updatePassword()
    {
        $validated = $this->validate([
            'currentPassword' => ['required', 'string'],
            'newPassword' => ['required', 'string', Password::defaults(), 'same:newPasswordConfirmation'],
        ]);

        if (! Hash::check($validated['currentPassword'], auth()->user()->password)) {
            $this->addError('currentPassword', __('app.profile.current_password_wrong'));

            return;
        }

        auth()->user()->update([
            'password' => $validated['newPassword'],
        ]);

        $this->reset('currentPassword', 'newPassword', 'newPasswordConfirmation');

        $this->dispatch('toast', type: 'success', message: __('app.profile.password_updated'));
    }

    public function uploadAvatar()
    {
        $this->validate([
            'avatar' => ['required', 'image:allow_svg', 'max:51200'],
        ]);

        $file = $this->avatar;
        $storedName = $file->hashName();
        $isSvg = strtolower((string) $file->getClientOriginalExtension()) === 'svg'
            || $file->getMimeType() === 'image/svg+xml';

        if ($isSvg) {
            $clean = SvgSanitizer::clean((string) $file->get());

            if ($clean === null) {
                $this->addError('avatar', __('validation.image', ['attribute' => __('app.profile.avatar')]));

                return;
            }

            Storage::disk('public')->put('avatars/'.$storedName, $clean);
        } else {
            $file->storeAs('avatars', $storedName, 'public');
        }

        if (auth()->user()->hasAvatar()) {
            Storage::disk('public')->delete('avatars/' . auth()->user()->avatar_path);
        }

        auth()->user()->update([
            'avatar_path' => $storedName,
        ]);

        $this->reset('avatar');

        $this->dispatch('toast', type: 'success', message: __('app.profile.avatar_updated'));
    }

    public function removeAvatar()
    {
        if (auth()->user()->hasAvatar()) {
            Storage::disk('public')->delete('avatars/' . auth()->user()->avatar_path);
        }

        auth()->user()->update([
            'avatar_path' => null,
        ]);

        $this->dispatch('toast', type: 'success', message: __('app.profile.avatar_removed'));
    }

    public function render()
    {
        return view('livewire.profile');
    }
}