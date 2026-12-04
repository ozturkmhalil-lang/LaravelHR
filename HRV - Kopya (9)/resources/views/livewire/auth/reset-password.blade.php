<div>
    <form wire:submit="resetPassword" class="vh-100">
        <div class="vh-100 d-flex flex-column justify-content-between p-4 pb-0">

            <div class="mx-auto mb-5 text-center">
                <img src="{{ URL::asset('build/img/logo.svg') }}" class="img-fluid" alt="Logo">
            </div>

            <div>
                <div class="text-center mb-3">
                    <h2 class="mb-2">Yeni Şifre Belirle</h2>
                    <p class="mb-0">Lütfen yeni şifrenizi girin</p>
                </div>

                @if (session('status'))
                    <div class="alert alert-success">{{ session('status') }}</div>
                @endif

                {{-- Yeni şifre --}}
                <div class="mb-3">
                    <label class="form-label">Yeni Şifre <span class="text-danger">*</span></label>
                    <div class="pass-group">
                        <input type="password" wire:model="password"
                               class="pass-input form-control @error('password') is-invalid @enderror"
                               placeholder="Güçlü bir şifre belirleyin"
                               autocomplete="new-password">
                        <span class="ti toggle-password ti-eye-off"></span>
                    </div>
                    @error('password') <div class="text-danger fs-12 mt-1">{{ $message }}</div> @enderror
                    <small class="text-muted">
                        En az 10 karakter · büyük/küçük harf · rakam · özel karakter
                    </small>
                </div>

                {{-- Şifre tekrar --}}
                <div class="mb-3">
                    <label class="form-label">Yeni Şifre (Tekrar) <span class="text-danger">*</span></label>
                    <div class="pass-group">
                        <input type="password" wire:model="password_confirmation"
                               class="pass-input form-control"
                               placeholder="Şifrenizi tekrar girin"
                               autocomplete="new-password">
                        <span class="ti toggle-password ti-eye-off"></span>
                    </div>
                </div>

                <div class="mb-3">
                    <button type="submit" class="btn btn-primary w-100" wire:loading.attr="disabled">
                        <span wire:loading.remove wire:target="resetPassword">Şifreyi Güncelle</span>
                        <span wire:loading wire:target="resetPassword">
                            <span class="spinner-border spinner-border-sm me-2"></span>Güncelleniyor...
                        </span>
                    </button>
                </div>

                <div class="text-center">
                    <h6 class="fw-normal text-dark mb-0">
                        <a href="{{ url('login') }}" class="hover-a">Giriş sayfasına dön</a>
                    </h6>
                </div>
            </div>

            <div class="mt-5 pb-4 text-center">
                <p class="mb-0 text-gray-9">Copyright &copy; {{ date('Y') }} - Hr Vision</p>
            </div>

        </div>
    </form>
</div>
