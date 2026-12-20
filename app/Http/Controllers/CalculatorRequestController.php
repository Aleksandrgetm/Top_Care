<?php

namespace App\Http\Controllers;

use App\Mail\ContactAutoReplyMail;
use App\Mail\NewContactRequestMail;
use App\Support\Calculator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/** "Nosūtīt aprēķinu": recalculates the estimate on the server and emails it to Top Care. */
class CalculatorRequestController extends Controller
{
    public function submit(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:50'],
            'email' => ['nullable', 'email:rfc', 'max:255'],
            'comment' => ['nullable', 'string', 'max:3000'],
            'with_vat' => ['nullable', 'boolean'],
            'items' => ['required', 'array', 'min:1', 'max:300'],
            'items.*.id' => ['required', 'integer'],
            'items.*.quantity' => ['required', 'numeric', 'gt:0', 'max:1000000'],
        ], [
            'name.required' => 'Lūdzu, ievadiet savu vārdu.',
            'phone.required' => 'Lūdzu, ievadiet tālruņa numuru.',
            'email.email' => 'Lūdzu, ievadiet derīgu e-pasta adresi.',
            'items.required' => 'Lūdzu, izvēlieties vismaz vienu darbu.',
        ]);

        $quantities = [];
        foreach ($data['items'] as $item) {
            $quantities[(int) $item['id']] = (float) $item['quantity'];
        }

        $vatRate = (float) Calculator::settings()['vat_rate'];
        $estimate = Calculator::estimate($quantities, $vatRate);

        if ($estimate['lines'] === [] && $estimate['on_request'] === []) {
            return response()->json([
                'success' => false,
                'message' => 'Izvēlētie darbi vairs nav pieejami. Lūdzu, pārlādējiet lapu.',
                'errors' => ['items' => ['Izvēlētie darbi vairs nav pieejami.']],
            ], 422);
        }

        $mailData = [
            'name' => $data['name'],
            'phone' => $data['phone'],
            'email' => filled($data['email'] ?? null) ? $data['email'] : null,
            'service' => 'Kalkulatora aprēķins: '.($estimate['has_from'] ? 'no ' : '').Calculator::money($estimate['net']).' bez PVN',
            'message' => Calculator::estimateText($estimate, $request->boolean('with_vat'), $vatRate, $data['comment'] ?? null),
            'source_page' => 'topcare.lv/kalkulators',
            'submitted_at' => now(),
        ];

        try {
            Mail::to(config('seo.organization.email', 'topcare.lv@gmail.com'))->send(new NewContactRequestMail($mailData));
        } catch (\Throwable $e) {
            Log::error('Calculator request email failed', ['message' => $e->getMessage()]);

            return response()->json([
                'success' => false,
                'message' => 'Neizdevās nosūtīt aprēķinu. Lūdzu, mēģiniet vēlreiz vai zvaniet +371 28842265.',
            ], 500);
        }

        if ($mailData['email']) {
            try {
                Mail::to($mailData['email'])->send(new ContactAutoReplyMail($mailData));
            } catch (\Throwable $e) {
                Log::warning('Calculator auto reply failed', ['message' => $e->getMessage()]);
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'Paldies! Aprēķins nosūtīts. Mēs sazināsimies ar Jums, lai precizētu darbus un sagatavotu tāmi.',
            'total' => $estimate['net'],
        ]);
    }
}
