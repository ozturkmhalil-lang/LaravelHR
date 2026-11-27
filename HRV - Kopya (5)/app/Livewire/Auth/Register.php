<?php

namespace App\Livewire\Auth;

use App\Models\Employee;
use Livewire\Component;
use Illuminate\Validation\Rules\Password;

class Register extends Component
{
    public $identity_no = '';
    public $first_name = '';
    public $sur_name = '';
    public $email = '';
    public $phone_cell = '';
    public $password = '';
    public $password_confirmation = '';
    public $terms = false;

    protected function rules(): array
    {
        return [
            'identity_no' => 'required|string|size:11',
            'first_name'  => 'required|string|min:2|max:100',
            'sur_name'    => 'required|string|min:2|max:100',
            'email'       => 'nullable|email|max:150',
            'password'    => [
                'required',
                'confirmed',
                Password::min(10)->mixedCase()->numbers()->symbols(),
            ],
            'terms'       => 'accepted',
        ];
    }

    protected $messages = [
        'identity_no.required' => 'TC Kimlik No zorunludur.',
        'identity_no.size'     => 'TC Kimlik No 11 haneli olmalıdır.',
        'first_name.required'  => 'Ad zorunludur.',
        'sur_name.required'    => 'Soyad zorunludur.',
        'password.required'    => 'Şifre zorunludur.',
        'password.confirmed'   => 'Şifreler eşleşmiyor.',
        'terms.accepted'       => 'Kullanım koşullarını kabul etmelisiniz.',
    ];

    private function validateTcKimlik(string $tc): bool
    {
        if (strlen($tc) !== 11 || $tc[0] === '0') return false;

        $d = array_map('intval', str_split($tc));

        $oddSum  = $d[0] + $d[2] + $d[4] + $d[6] + $d[8];
        $evenSum = $d[1] + $d[3] + $d[5] + $d[7];

        if ((($oddSum * 7) - $evenSum) % 10 !== $d[9]) return false;

        return array_sum(array_slice($d, 0, 10)) % 10 === $d[10];
    }

    public function register()
    {
        $this->validate();

        if (!$this->validateTcKimlik($this->identity_no)) {
            $this->addError('identity_no', 'Geçersiz TC Kimlik No.');
            return;
        }

        $employee = Employee::where('identity_no', $this->identity_no)->first();

        if (!$employee) {
            $this->addError('identity_no', 'Bu TC Kimlik No ile kayıtlı bir çalışan bulunamadı. İnsan Kaynakları ile iletişime geçin.');
            return;
        }

        if ($employee->password) {
            $this->addError('identity_no', 'Bu hesap için zaten şifre tanımlanmış. Giriş yapmayı deneyin.');
            return;
        }

        $data = [
            'password' => $this->password,
        ];

        // E-posta girildiyse güncelle, boşsa mevcut kalsın
        if (!empty($this->email)) {
            $data['email'] = $this->email;
        }

        $employee->update($data);

        session()->flash('status', 'Kayıt başarılı. Şimdi giriş yapabilirsiniz.');

        return redirect()->route('login');
    }

    public function render()
    {
        return view('livewire.auth.register')->layout('layout.auth');
    }
}
