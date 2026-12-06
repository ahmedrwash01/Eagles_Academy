<x-layout::guest :title="__('auth::messages.title')">
  <x-ui::card>
    <div class="mb-6 text-center">
      <x-ui::brand-logo size="lg" class="mx-auto mb-3" />
      <h1 class="font-heading text-[22px] font-extrabold text-content">
        {{ __('auth::messages.title') }}
      </h1>
      <p class="mt-1 text-[13.5px] text-content-muted">
        {{ __('auth::messages.subtitle') }}
      </p>
    </div>

    @if (session('error'))
      <x-ui::alert variant="danger" class="mb-5">
        {{ session('error') }}
      </x-ui::alert>
    @endif

    <form method="POST" action="{{ route('auth.login.store') }}" class="space-y-4">
      @csrf

      <x-ui::field
        :label="__('auth::messages.username')"
        for="username"
        :error="$errors->first('username')"
        required
      >
        <x-ui::input
          id="username"
          name="username"
          type="text"
          :value="old('username')"
          :placeholder="__('auth::messages.username_placeholder')"
          :invalid="$errors->has('username')"
          autocomplete="username"
          autofocus
        />
      </x-ui::field>

      <x-ui::field
        :label="__('auth::messages.password')"
        for="password"
        :error="$errors->first('password')"
        required
      >
        <x-ui::input
          id="password"
          name="password"
          type="password"
          :placeholder="__('auth::messages.password_placeholder')"
          :invalid="$errors->has('password')"
          autocomplete="current-password"
        />
      </x-ui::field>

      <div class="pt-1">
        <x-ui::checkbox
          name="remember"
          value="1"
          :checked="(bool) old('remember')"
          :label="__('auth::messages.remember')"
        />
      </div>

      <x-ui::button type="submit" variant="primary" size="lg" class="w-full">
        {{ __('auth::messages.submit') }}
      </x-ui::button>
    </form>
  </x-ui::card>
</x-layout::guest>
