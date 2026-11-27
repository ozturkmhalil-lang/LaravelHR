<div>
    <form wire:submit="login" class="vh-100">
        <div class="vh-100 d-flex flex-column justify-content-between p-4 pb-0">

            <div class="mx-auto mb-5 text-center">
                <img src="{{ URL::asset('build/img/logo.svg') }}" class="img-fluid" alt="Logo">
            </div>

            <div>
                <div class="text-center mb-3">
                    <h2 class="mb-2">Giriş Yapın</h2>
                    <p class="mb-0">Lütfen TC Kimlik numaranızı ve şifrenizi giriniz</p>
                </div>

                @if (session('status'))
                    <div class="alert alert-success">{{ session('status') }}</div>
                @endif

                {{-- T.C. Kimlik No --}}
                <div class="mb-3">
                    <label class="form-label">
                        T.C. Kimlik No
                        @if(empty($identity_no))
                            <span class="text-danger">*</span>
                        @endif
                    </label>
                    <div class="input-group">
                        <input type="password"
                               wire:model="identity_no"
                               class="form-control border-end-0 @error('identity_no') is-invalid @enderror"
                               maxlength="11"
                               inputmode="numeric"
                               placeholder="11 haneli TC Kimlik No"
                               autocomplete="username">
                        <span class="input-group-text border-start-0">
                            <i class="ti ti-id"></i>
                        </span>
                    </div>
                    @error('identity_no') <div class="text-danger fs-12 mt-1">{{ $message }}</div> @enderror
                </div>

                {{-- Şifre --}}
                <div class="mb-3">
                    <label class="form-label">Şifre</label>
                    <div class="pass-group">
                        <input type="password"
                               wire:model="password"
                               class="pass-input form-control @error('password') is-invalid @enderror"
                               placeholder="Şifreniz"
                               autocomplete="current-password">
                        <span class="ti toggle-password ti-eye-off"></span>
                    </div>
                    @error('password') <div class="text-danger fs-12 mt-1">{{ $message }}</div> @enderror
                </div>
                <div class="text-end mb-3">
                    <span class="text-muted fs-12">Şifrenizi mi unuttunuz? İK ile iletişime geçin.</span>
                </div>
                <div class="mb-3">
                    <button type="submit"
                            class="btn btn-primary w-100"
                            wire:loading.attr="disabled"
                            @if($isSubmitting) disabled @endif>
                        <span wire:loading.remove wire:target="login">Giriş Yap</span>
                        <span wire:loading wire:target="login">
                            <span class="spinner-border spinner-border-sm me-2"></span>Giriş yapılıyor...
                        </span>
                    </button>
                </div>

                <div class="text-center">
                    <h6 class="fw-normal text-dark mb-0">
                        Hesabınız yok mu?
                        <a href="{{ url('register') }}" class="hover-a">Kayıt Ol</a>
                    </h6>
                </div>
            </div>

            <div class="mt-5 pb-4 text-center">
                <p class="mb-0 text-gray-9">Copyright &copy; {{ date('Y') }} - Hr Vision</p>
            </div>

        </div>
    </form>
</div>
