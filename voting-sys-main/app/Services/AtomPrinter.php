<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class AtomPrinter
{
    public function printText(string $text): bool
    {
        $host = config('services.atom_printer.host');
        $port = config('services.atom_printer.port');
        $token = config('services.atom_printer.token');

        $url = "http://{$host}:{$port}/print";

        try {
            $res = Http::asForm()
                ->timeout(2)
                ->post($url, [
                    'token' => $token,
                    'text'  => $text,
                ]);

            return $res->successful();
        } catch (\Throwable $e) {
            Log::warning("ATOM printer error: " . $e->getMessage());
            return false;
        }
    }
}
