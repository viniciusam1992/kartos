<div class="mx-auto flex w-full max-w-3xl flex-1 flex-col">
    <div class="mb-6 flex w-screen flex-wrap items-start justify-between gap-3 px-4 sm:px-6 ml-[calc(50%-50vw)]">
        <div class="min-w-0">
        <div class="mb-1 flex items-center gap-2">
            <button type="button" class="back-link" aria-label="{{ __('app.profile.back') }}"
                    x-on:click="window.history.back()">
                <i data-lucide="arrow-left" class="size-4"></i>
            </button>
            <div class="min-w-0">
            <h4 class="text-2xl font-bold text-slate-900">{{ __('app.profile.title') }}</h4>
                <p class="mt-1 text-sm text-slate-500">{{ __('app.profile.subtitle') }}</p>
            </div>
        </div>
    </div>
    </div>

    <div class="card mb-4" x-data="avatarUpload()" data-too-large-msg="{{ __('app.profile.avatar_too_large') }}" data-not-image-msg="{{ __('app.profile.avatar_not_image') }}">
        <div class="flex items-center gap-2 border-b border-slate-100 px-4 py-3.5">
            <div class="icon-chip h-7 w-7">
                <i data-lucide="camera" class="size-3.5"></i>
            </div>
            <h6 class="font-bold text-slate-900">{{ __('app.profile.avatar') }}</h6>
        </div>

        <div class="flex flex-col items-center gap-4 p-6">
            <div class="relative">
                <x-avatar :user="auth()->user()" size="h-40! w-40!" text-size="text-4xl!" variant="dark" />
            </div>

            <div class="space-y-3">
                <input type="file" x-ref="avatarInput" class="hidden" accept="image/*"
                       @change="handleAvatar($event)">
                <div class="flex flex-wrap items-center justify-center gap-2">
                    <button type="button" @click="$refs.avatarInput.click()"
                            x-show="!processing && !uploading"
                            class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-sm font-medium text-slate-600 shadow-sm transition hover:border-kanban-primary hover:text-kanban-primary">
                        <i data-lucide="upload" class="size-4"></i>
                        {{ __('app.profile.avatar_upload') }}
                    </button>
                    <div x-show="processing || uploading" x-cloak x-transition.opacity
                         class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2 text-sm text-slate-500">
                        <i data-lucide="loader-circle" class="size-4 animate-spin"></i>
                        <span x-text="processing ? '{{ __('app.profile.avatar_processing') }}' : '{{ __('app.profile.avatar_uploading') }}'"></span>
                    </div>

                    @if (auth()->user()->hasAvatar())
                        <button type="button" x-data
                                @click="$confirm('{{ js_quote(__('app.profile.avatar_remove_confirm')) }}').then(ok => ok && $wire.removeAvatar())"
                                class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-sm font-medium text-red-500 shadow-sm transition hover:border-red-300 hover:text-red-600">
                            <i data-lucide="trash-2" class="size-4"></i> {{ __('app.profile.avatar_remove') }}
                        </button>
                    @endif
                </div>

                @error('avatar') <p class="mt-1 text-center text-xs font-medium text-red-500">{{ $message }}</p> @enderror
            </div>
        </div>

        <div x-show="cropImage" x-cloak x-transition.opacity
             class="fixed inset-0 z-50 flex items-center justify-center p-4"
             @keydown.escape.window="closeCropper()">
            <div class="modal-backdrop" @click="closeCropper()"></div>
            <div class="relative w-full max-w-xl overflow-hidden rounded-2xl bg-white shadow-kanban-float">
                <div class="border-b border-slate-100 px-4 py-3">
                    <h6 class="font-bold text-slate-900">{{ __('app.profile.avatar_crop') }}</h6>
                </div>
                <div class="bg-slate-100 p-3">
                    <div class="mx-auto aspect-square max-h-[55vh] w-full max-w-[55vh] overflow-hidden rounded-xl bg-black">
                        <img x-ref="cropImg" :src="cropImage" alt="" class="hidden">
                    </div>
                </div>
                <div class="flex items-center justify-center gap-1 border-b border-slate-100 px-4 py-2.5">
                    <button type="button" @click="rotate(-90)"
                            class="kanban-tool-btn" :title="'{{ __('app.profile.avatar_rotate_left') }}'"
                            :aria-label="'{{ __('app.profile.avatar_rotate_left') }}'">
                        <i data-lucide="rotate-ccw" class="size-4.5"></i>
                    </button>
                    <button type="button" @click="rotate(90)"
                            class="kanban-tool-btn" :title="'{{ __('app.profile.avatar_rotate_right') }}'"
                            :aria-label="'{{ __('app.profile.avatar_rotate_right') }}'">
                        <i data-lucide="rotate-cw" class="size-4.5"></i>
                    </button>
                    <button type="button" @click="zoom(-0.1)"
                            class="kanban-tool-btn" :title="'{{ __('app.profile.avatar_zoom_out') }}'"
                            :aria-label="'{{ __('app.profile.avatar_zoom_out') }}'">
                        <i data-lucide="zoom-out" class="size-4.5"></i>
                    </button>
                    <button type="button" @click="zoom(0.1)"
                            class="kanban-tool-btn" :title="'{{ __('app.profile.avatar_zoom_in') }}'"
                            :aria-label="'{{ __('app.profile.avatar_zoom_in') }}'">
                        <i data-lucide="zoom-in" class="size-4.5"></i>
                    </button>
                    <span class="mx-1 h-5 w-px bg-slate-200"></span>
                    <button type="button" @click="reset()"
                            class="kanban-tool-btn" :title="'{{ __('app.profile.avatar_reset') }}'"
                            :aria-label="'{{ __('app.profile.avatar_reset') }}'">
                        <i data-lucide="refresh-ccw" class="size-4.5"></i>
                    </button>
                </div>
                <div class="flex justify-end gap-2 px-4 py-3">
                    <button type="button" @click="closeCropper()"
                            class="inline-flex items-center gap-2 rounded-xl border border-slate-200 px-3.5 py-2 text-sm font-medium text-slate-500 transition hover:bg-slate-100">
                        {{ __('app.board.cancel') }}
                    </button>
                    <button type="button" @click="confirmCrop()"
                            class="inline-flex items-center gap-2 rounded-xl bg-kanban-primary px-3.5 py-2 text-sm font-semibold text-white transition hover:opacity-90">
                        <i data-lucide="check" class="size-4"></i>
                        {{ __('app.profile.avatar_confirm') }}
                    </button>
                </div>
            </div>
        </div>
    </div>

    <div class="card mb-4">
        <div class="flex items-center gap-2 border-b border-slate-100 px-4 py-3.5">
            <div class="icon-chip h-7 w-7">
                <i data-lucide="user-circle" class="size-3.5"></i>
            </div>
            <h6 class="font-bold text-slate-900">{{ __('app.profile.personal_info') }}</h6>
        </div>

        <form wire:submit="updateProfile" class="space-y-5 p-5">
            <div>
                <label for="name" class="label">{{ __('app.profile.full_name') }}</label>
                <div class="relative">
                    <i data-lucide="user" class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-400"></i>
                    <input type="text" wire:model="name" id="name"
                           class="input pl-9 @error('name') input-error @enderror"
                           autocomplete="name" required>
                </div>
                @error('name') <p class="mt-1 text-xs font-medium text-red-500">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="email" class="label">{{ __('app.profile.email') }}</label>
                <div class="relative">
                    <i data-lucide="mail" class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-400"></i>
                    <input type="email" wire:model="email" id="email"
                           class="input pl-9 @error('email') input-error @enderror"
                           autocomplete="username" required>
                </div>
                @error('email') <p class="mt-1 text-xs font-medium text-red-500">{{ $message }}</p> @enderror
            </div>

            <div x-data x-show="$wire.email !== @js(auth()->user()->email)" x-cloak>
                <label for="emailPassword" class="label">{{ __('app.profile.email_password') }}</label>
                <div class="relative">
                    <i data-lucide="lock" class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-400"></i>
                    <input type="password" wire:model="emailPassword" id="emailPassword"
                           class="input pl-9 @error('emailPassword') input-error @enderror"
                           autocomplete="current-password">
                </div>
                @error('emailPassword') <p class="mt-1 text-xs font-medium text-red-500">{{ $message }}</p> @enderror
            </div>

            <div class="flex justify-end">
                <button type="submit" class="btn btn-primary btn-sm"
                        wire:loading.attr="disabled" wire:target="updateProfile">
                    <span wire:loading.remove wire:target="updateProfile" class="inline-flex items-center gap-2">
                        <i data-lucide="save" class="size-4"></i> {{ __('app.profile.save_changes') }}
                    </span>
                    <span wire:loading wire:target="updateProfile" class="inline-flex items-center gap-2">
                        <i data-lucide="loader-circle" class="size-4 animate-spin"></i> {{ __('app.profile.saving') }}
                    </span>
                </button>
            </div>
        </form>
    </div>

    <div class="card">
        <div class="flex items-center gap-2 border-b border-slate-100 px-4 py-3.5">
            <div class="icon-chip h-7 w-7">
                <i data-lucide="key-round" class="size-3.5"></i>
            </div>
            <h6 class="font-bold text-slate-900">{{ __('app.profile.change_password') }}</h6>
        </div>

        <form wire:submit="updatePassword" class="space-y-5 p-5" x-data="{ password: @js($newPassword) }">
            <div>
                <label for="currentPassword" class="label">{{ __('app.profile.current_password') }}</label>
                <div class="relative" x-data="{ show: false }">
                    <i data-lucide="lock" class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-400"></i>
                    <input :type="show ? 'text' : 'password'" wire:model="currentPassword" id="currentPassword"
                           class="input pr-10 pl-9 @error('currentPassword') input-error @enderror"
                           autocomplete="current-password" required>
                    <button type="button" tabindex="-1" @click="show = !show" :class="{ 'password-visible': show }"
                            :aria-label="show ? '{{ __('app.auth.login.hide_password') }}' : '{{ __('app.auth.login.show_password') }}'"
                            class="kanban-password-toggle absolute top-1/2 right-2 -translate-y-1/2 cursor-pointer rounded-md p-1 text-slate-400 transition hover:text-slate-600">
                        <i data-lucide="eye" class="size-4"></i>
                        <i data-lucide="eye-off" class="size-4"></i>
                    </button>
                </div>
                @error('currentPassword') <p class="mt-1 text-xs font-medium text-red-500">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="newPassword" class="label">{{ __('app.profile.new_password') }}</label>
                <div class="relative" x-data="{ show: false }">
                    <i data-lucide="key" class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-400"></i>
                    <input :type="show ? 'text' : 'password'" wire:model="newPassword" id="newPassword"
                           x-on:input="password = $event.target.value"
                           class="input pr-10 pl-9 @error('newPassword') input-error @enderror"
                           autocomplete="new-password" required>
                    <button type="button" tabindex="-1" @click="show = !show" :class="{ 'password-visible': show }"
                            :aria-label="show ? '{{ __('app.auth.login.hide_password') }}' : '{{ __('app.auth.login.show_password') }}'"
                            class="kanban-password-toggle absolute top-1/2 right-2 -translate-y-1/2 cursor-pointer rounded-md p-1 text-slate-400 transition hover:text-slate-600">
                        <i data-lucide="eye" class="size-4"></i>
                        <i data-lucide="eye-off" class="size-4"></i>
                    </button>
                </div>
                @error('newPassword') <p class="mt-1 text-xs font-medium text-red-500">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="newPasswordConfirmation" class="label">{{ __('app.profile.confirm_new_password') }}</label>
                <div class="relative" x-data="{ show: false }">
                    <i data-lucide="key" class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-400"></i>
                    <input :type="show ? 'text' : 'password'" wire:model="newPasswordConfirmation" id="newPasswordConfirmation"
                           class="input pr-10 pl-9 @error('newPasswordConfirmation') input-error @enderror"
                           autocomplete="new-password" required>
                    <button type="button" tabindex="-1" @click="show = !show" :class="{ 'password-visible': show }"
                            :aria-label="show ? '{{ __('app.auth.login.hide_password') }}' : '{{ __('app.auth.login.show_password') }}'"
                            class="kanban-password-toggle absolute top-1/2 right-2 -translate-y-1/2 cursor-pointer rounded-md p-1 text-slate-400 transition hover:text-slate-600">
                        <i data-lucide="eye" class="size-4"></i>
                        <i data-lucide="eye-off" class="size-4"></i>
                    </button>
                </div>
                @error('newPasswordConfirmation') <p class="mt-1 text-xs font-medium text-red-500">{{ $message }}</p> @enderror
            </div>

            <x-password-rules />

            <div class="flex justify-end">
                <button type="submit" class="btn btn-primary btn-sm"
                        wire:loading.attr="disabled" wire:target="updatePassword">
                    <span wire:loading.remove wire:target="updatePassword" class="inline-flex items-center gap-2">
                        <i data-lucide="save" class="size-4"></i> {{ __('app.profile.update_password') }}
                    </span>
                    <span wire:loading wire:target="updatePassword" class="inline-flex items-center gap-2">
                        <i data-lucide="loader-circle" class="size-4 animate-spin"></i> {{ __('app.profile.saving') }}
                    </span>
                </button>
            </div>
        </form>
    </div>

    <footer class="mt-8 flex flex-1 items-center justify-center gap-2 border-t border-slate-200 py-8 text-xs text-slate-400">
        <a href="{{ route('legal.privacy') }}" class="no-underline transition hover:text-slate-600">{{ __('app.legal.privacy') }}</a>
        <span class="text-slate-300">·</span>
        <a href="{{ route('legal.terms') }}" class="no-underline transition hover:text-slate-600">{{ __('app.legal.terms') }}</a>
        <span class="text-slate-300">·</span>
        <a href="{{ route('legal.about') }}" class="no-underline transition hover:text-slate-600">{{ __('app.legal.about') }}</a>
    </footer>
</div>