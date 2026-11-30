{{-- Requer um x-data ancestral com a variável Alpine "password". --}}
<div class="rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-3">
    <p class="mb-2 flex items-center gap-1.5 text-xs font-semibold text-slate-700">
        <i data-lucide="lock" class="size-3.5 text-kanban-primary"></i>
        {{ __('app.auth.register.password_rules_title') }}
    </p>
    <ul class="space-y-1.5 text-xs text-slate-500">
        <li class="flex items-center gap-2 transition-colors" :class="password.length >= 8 ? 'text-emerald-600' : ''">
            <i data-lucide="check" class="size-3.5 shrink-0"></i>
            <span>{{ __('app.auth.register.password_rule_length') }}</span>
        </li>
        <li class="flex items-center gap-2 transition-colors" :class="/\p{Lu}/u.test(password) ? 'text-emerald-600' : ''">
            <i data-lucide="check" class="size-3.5 shrink-0"></i>
            <span>{{ __('app.auth.register.password_rule_uppercase') }}</span>
        </li>
        <li class="flex items-center gap-2 transition-colors" :class="/\p{Ll}/u.test(password) ? 'text-emerald-600' : ''">
            <i data-lucide="check" class="size-3.5 shrink-0"></i>
            <span>{{ __('app.auth.register.password_rule_lowercase') }}</span>
        </li>
        <li class="flex items-center gap-2 transition-colors" :class="/\p{N}/u.test(password) ? 'text-emerald-600' : ''">
            <i data-lucide="check" class="size-3.5 shrink-0"></i>
            <span>{{ __('app.auth.register.password_rule_number') }}</span>
        </li>
    </ul>
</div>
