<?php

namespace App\Livewire\Auth;

use App\Models\Employee;
use Livewire\Component;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Password;

class ResetPassword extends Component
{
    public $token;
    public $identity_no = '';
    public $password = '';
    public $password_confirmation = '';

    public function mount($token)
    {
        // ⬇️ Oturum açıksa kapat
        if (auth()->check()) {
            auth()->logout();
            session()->invalidate();
            session()->regenerateToken();
        }
        $this->token = $token;

        $row = $this->findTokenRow();

        if ($row) {
            $this->identity_no = $row->email;
        }
    }

    /**
     * Token'ı her iki tabloda ara
     */
    private function findTokenRow()
    {
        // 1) password_reset_tokens
        $row = DB::table('password_reset_tokens')->where('token', $this->token)->first();
        if ($row) return $row;

        // 2) password_resets (eski tablo)
        if (\Schema::hasTable('password_resets')) {
            $row = DB::table('password_resets')->where('token', $this->token)->first();
            if ($row) return $row;
        }

        return null;
    }

    private function deleteTokenRow(): void
    {
        DB::table('password_reset_tokens')->where('token', $this->token)->delete();

        if (\Schema::hasTable('password_resets')) {
            DB::table('password_resets')->where('token', $this->token)->delete();
        }
    }

    protected function rules(): array
    {
        return [
            'password' => [
                'required',
                'confirmed',
                Password::min(10)->mixedCase()->numbers()->symbols(),
            ],
        ];
    }

    protected $messages = [
        'password.required'  => 'Şifre zorunludur.',
        'password.confirmed' => 'Şifreler eşleşmiyor.',
    ];

    public function resetPassword()
    {
        $this->validate();

        $row = $this->findTokenRow();

        if (!$row) {
            $this->addError('password', 'Geçersiz veya kullanılmış bağlantı.');
            return;
        }

        if (\Carbon\Carbon::parse($row->created_at)->addHours(24)->isPast()) {
            $this->deleteTokenRow();
            $this->addError('password', 'Bağlantının süresi dolmuş. İnsan Kaynakları ile iletişime geçin.');
            return;
        }

        // TC Kimlik No veya e-posta ile eşleştir
        $employee = Employee::where('identity_no', $row->email)
            ->orWhere('email', $row->email)
            ->first();

        if (!$employee) {
            $this->addError('password', 'Çalışan kaydı bulunamadı.');
            return;
        }

        $employee->update([
            'password' => $this->password,
        ]);

        // ⬇️ TÜM OTURUMLARI SONLANDIR
        \DB::table('sessions')->where('user_id', $employee->id)->delete();
        $employee->remember_token = null;
        $employee->save();

        $this->deleteTokenRow();

        session()->flash('status', 'Şifreniz güncellendi. Giriş yapabilirsiniz.');

        return redirect()->route('login');
    }

    public function render()
    {
        return view('livewire.auth.reset-password')->layout('layout.auth');
    }
}
