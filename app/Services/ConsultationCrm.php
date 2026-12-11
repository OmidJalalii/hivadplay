<?php
namespace App\Services;

use Illuminate\Support\Facades\{Crypt, Http, Storage};

class ConsultationCrm
{
    private const FILE = 'integrations/consultation.enc';

    public function managedByEnvironment(): bool
    {
        return config('hivad.consultation_enabled') || filled(config('hivad.consultation_webhook_url'));
    }

    public function enabled(): bool
    {
        return $this->managedByEnvironment()
            ? (bool) config('hivad.consultation_enabled')
            : $this->valid($this->url());
    }

    public function valid(string $url): bool
    {
        return preg_match('~^https://crm\.hivadit\.com/api/lead-capture/[A-Za-z0-9_-]{12,160}$~D', $url) === 1;
    }

    private function url(): string
    {
        if ($this->managedByEnvironment()) {
            return trim((string) config('hivad.consultation_webhook_url'));
        }
        try {
            $value = Storage::disk('local')->get(self::FILE);
            return $value ? Crypt::decryptString($value) : '';
        } catch (\Throwable) {
            return '';
        }
    }

    public function configure(?string $url): bool
    {
        if ($this->managedByEnvironment()) return false;
        $disk = Storage::disk('local');
        if ($url === null) return $disk->delete(self::FILE);
        return $this->valid($url) && $disk->put(self::FILE, Crypt::encryptString($url), 'private');
    }

    public function deliver(string $mobile, string $interest): bool
    {
        $url = $this->url();
        if (!$this->valid($url)) return false;
        $label = ['explore'=>'آشنایی عمومی','learning'=>'آموزش','community'=>'عضویت و مشارکت'][$interest];
        try {
            $response = Http::asJson()->acceptJson()->connectTimeout(4)->timeout(9)->withoutRedirecting()->post($url, [
                'name'=>'مخاطب هیواد پلی', 'phone'=>$mobile, 'email'=>'',
                'description'=>"درخواست مشاوره رایگان HIVAD PLAY\nموضوع: ".$label."\nرضایت پیگیری ثبت شده است.\nمنبع: لندینگ هیواد پلی",
                'page_url'=>rtrim(config('app.url'),'/').'/',
                'field_1'=>'', 'field_2'=>'',
            ]);
            if (!$response->successful()) return false;
            if ($response->noContent()) return true;
            $data = $response->json();
            return is_array($data) && $data && empty($data['error']) && empty($data['errors'])
                && !in_array($data['status'] ?? '', ['error','failed','failure'], true)
                && ($data['success'] ?? true) && ($data['ok'] ?? true);
        } catch (\Throwable) {
            return false;
        }
    }
}
