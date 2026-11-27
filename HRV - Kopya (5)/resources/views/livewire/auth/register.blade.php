<div>
    <form wire:submit="register" class="vh-100">
        <div class="vh-100 d-flex flex-column justify-content-between p-4 pb-0">

            <div class="mx-auto mb-4 text-center">
                <img src="{{ URL::asset('build/img/logo.svg') }}" class="img-fluid" alt="Logo">
            </div>

            <div style="overflow-y:auto;">
                <div class="text-center mb-3">
                    <h2 class="mb-2">Kayıt Ol</h2>
                    <p class="mb-0">Sistemde kayıtlı TC Kimlik numaranız ile hesabınızı oluşturun</p>
                </div>

                @if (session('status'))
                    <div class="alert alert-success">{{ session('status') }}</div>
                @endif

                {{-- TC Kimlik --}}
                <div class="mb-3">
                    <label class="form-label">
                        T.C. Kimlik No
                        @if(empty($identity_no))
                            <span class="text-danger">*</span>
                        @endif
                    </label>
                    <input type="password"
                           wire:model="identity_no"
                           class="form-control @error('identity_no') is-invalid @enderror"
                           maxlength="11"
                           inputmode="numeric"
                           placeholder="11 haneli TC Kimlik No">
                    @error('identity_no') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                {{-- Ad / Soyad --}}
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Ad <span class="text-danger">*</span></label>
                        <input type="text" wire:model="first_name"
                               class="form-control @error('first_name') is-invalid @enderror"
                               placeholder="Adınız">
                        @error('first_name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Soyad <span class="text-danger">*</span></label>
                        <input type="text" wire:model="sur_name"
                               class="form-control @error('sur_name') is-invalid @enderror"
                               placeholder="Soyadınız">
                        @error('sur_name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                </div>
                {{-- Şifre --}}
                <div class="mb-3">
                    <label class="form-label">Şifre <span class="text-danger">*</span></label>
                    <div class="pass-group">
                        <input type="password" wire:model="password"
                               class="pass-input form-control @error('password') is-invalid @enderror"
                               placeholder="Güçlü bir şifre belirleyin">
                        <span class="ti toggle-password ti-eye-off"></span>
                    </div>
                    @error('password') <div class="text-danger fs-12 mt-1">{{ $message }}</div> @enderror
                    <small class="text-muted">
                        En az 10 karakter · büyük/küçük harf · rakam · özel karakter
                    </small>
                </div>

                {{-- Şifre tekrar --}}
                <div class="mb-3">
                    <label class="form-label">Şifre (Tekrar) <span class="text-danger">*</span></label>
                    <div class="pass-group">
                        <input type="password" wire:model="password_confirmation"
                               class="pass-input form-control"
                               placeholder="Şifrenizi tekrar girin">
                        <span class="ti toggle-password ti-eye-off"></span>
                    </div>
                </div>

                {{-- Koşullar --}}
                <div class="mb-3">
                    <div class="form-check">
                        <input class="form-check-input @error('terms') is-invalid @enderror"
                               type="checkbox" wire:model="terms" id="terms">
                        <label class="form-check-label" for="terms">
                            <a href="javascript:void(0);" data-bs-toggle="modal" data-bs-target="#kvkkModal" class="text-primary">
                                KVKK Aydınlatma Metni
                            </a>'ni ve
                            <a href="javascript:void(0);" data-bs-toggle="modal" data-bs-target="#termsModal" class="text-primary">
                                Kullanım Koşulları
                            </a>'nı okudum, kabul ediyorum.
                        </label>
                        @error('terms') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                </div>

                <div class="mb-3">
                    <button type="submit" class="btn btn-primary w-100" wire:loading.attr="disabled">
                        <span wire:loading.remove wire:target="register">Kayıt Ol</span>
                        <span wire:loading wire:target="register">Kayıt yapılıyor...</span>
                    </button>
                </div>

                <div class="text-center mb-4">
                    <h6 class="fw-normal text-dark mb-0">
                        Hesabınız var mı?
                        <a href="{{ url('login') }}" class="hover-a">Giriş Yap</a>
                    </h6>
                </div>
            </div>

            <div class="pb-4 text-center">
                <p class="mb-0 text-gray-9">Copyright &copy; {{ date('Y') }} - Hr Vision</p>
            </div>

        </div>
    </form>


</div>
