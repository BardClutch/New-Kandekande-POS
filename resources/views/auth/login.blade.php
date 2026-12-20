<x-guest-layout heading="Masuk" lede="Masuk untuk membuka kasir, dapur, atau stok bahan.">
    @if (session('status'))
        <p class="status">{{ session('status') }}</p>
    @endif

    <form method="POST" action="{{ route('login') }}">
        @csrf

        <div class="field">
            <label for="email">Email</label>
            <input id="email" class="input" type="email" name="email" value="{{ old('email') }}"
                   required autofocus autocomplete="username" placeholder="nama@kandekande.com"
                   @error('email') aria-invalid="true" @enderror>
            @error('email')<ul class="error"><li>{{ $message }}</li></ul>@enderror
        </div>

        <div class="field">
            <div class="field-row">
                <label for="password">Kata sandi</label>
                @if (Route::has('password.request'))
                    <a href="{{ route('password.request') }}">Lupa kata sandi?</a>
                @endif
            </div>
            <input id="password" class="input" type="password" name="password"
                   required autocomplete="current-password"
                   @error('password') aria-invalid="true" @enderror>
            @error('password')<ul class="error"><li>{{ $message }}</li></ul>@enderror
        </div>

        <label class="check" for="remember_me">
            <input id="remember_me" type="checkbox" name="remember">
            Ingat saya di perangkat ini
        </label>

        <button type="submit" class="btn">Masuk <span>→</span></button>
    </form>

    <p class="alt">Akun kasir, dapur, dan gudang dibuat oleh Owner.</p>
</x-guest-layout>
