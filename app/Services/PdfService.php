<?php

namespace App\Services;

use Illuminate\Database\Eloquent\Model;
use Spatie\Browsershot\Browsershot;

class PdfService
{
    public function render(string $type, Model $doc, bool $signature = true): string
    {
        $html = view("pdf.$type", [
            'doc' => $doc,
            'customer' => $doc->customer,
            'company' => config('company'),
            'logo' => $this->dataUri(public_path('images/logo.png')),
            'signature' => $signature ? $this->dataUri(public_path('images/signature.png')) : null,
        ])->render();

        $footer = view('pdf.footer', ['company' => config('company')])->render();

        $shot = Browsershot::html($html)
            ->format('A4')
            ->showBackground()
            ->margins(14, 14, 20, 14)
            ->showBrowserHeaderAndFooter()
            ->hideHeader()
            ->footerHtml($footer)
            ->waitUntilNetworkIdle(false)
            ->setEnvironmentOptions(['HOME' => sys_get_temp_dir()]);

        $cfg = config('company.pdf');
        if ($cfg['node']) {
            $shot->setNodeBinary($cfg['node']);
        }
        if ($cfg['npm']) {
            $shot->setNpmBinary($cfg['npm']);
        }
        if ($cfg['chrome']) {
            $shot->setChromePath($cfg['chrome']);
        }
        if ($cfg['no_sandbox']) {
            $shot->noSandbox();
        }

        return $shot->pdf();
    }

    private function dataUri(string $path): ?string
    {
        if (! is_file($path)) {
            return null;
        }

        return 'data:image/png;base64,'.base64_encode(file_get_contents($path));
    }
}
