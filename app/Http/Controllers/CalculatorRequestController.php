<?php

namespace App\Http\Controllers;

use App\Mail\ContactAutoReplyMail;
use App\Mail\NewContactRequestMail;
use App\Support\Calculator;
use App\Support\CalculatorPdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/** Recalculates the visitor's selection on the server, then emails it to Top Care or returns it as a PDF. */
class CalculatorRequestController extends Controller
{
    private const ITEM_RULES = [
        'with_vat' => ['nullable', 'boolean'],
        'items' => ['required', 'array', 'min:1', 'max:300'],
        'items.*.id' => ['required', 'integer'],
        'items.*.quantity' => ['required', 'numeric', 'gt:0', 'max:1000000'],
    ];

    public function pdf(Request $request): Response|JsonResponse
    {
        $data = $request->validate(self::ITEM_RULES, [
            'items.required' => 'Lūdzu, izvēlieties vismaz vienu darbu.',
        ]);

        $settings = Calculator::settings();
        $estimate = Calculator::estimate($this->quantities($data['items']), (float) $settings['vat_rate']);

        if ($estimate['lines'] === [] && $estimate['on_request'] === []) {
            return $this->itemsUnavailable();
        }

        return response(CalculatorPdf::render($estimate, $settings, $request->boolean('with_vat')), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="top-care-aprekins-'.now()->format('Y-m-d').'.pdf"',
        ]);
    }

    public function submit(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:50'],
            'email' => ['nullable', 'email:rfc', 'max:255'],
            'comment' => ['nullable', 'string', 'max:3000'],
            ...self::ITEM_RULES,
        ], [
            'name.required' => 'Lūdzu, ievadiet savu vārdu.',
            'phone.required' => 'Lūdzu, ievadiet tālruņa numuru.',
            'email.email' => 'Lūdzu, ievadiet derīgu e-pasta adresi.',
            'items.required' => 'Lūdzu, izvēlieties vismaz vienu darbu.',
        ]);

        $vatRate = (float) Calculator::settings()['vat_rate'];
        $estimate = Calculator::estimate($this->quantities($data['items']), $vatRate);

        if ($estimate['lines'] === [] && $estimate['on_request'] === []) {
            return $this->itemsUnavailable();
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

    /** @return array<int, float> item id => quantity */
    private function quantities(array $items): array
    {
        $quantities = [];
        foreach ($items as $item) {
            $quantities[(int) $item['id']] = (float) $item['quantity'];
        }

        return $quantities;
    }

    private function itemsUnavailable(): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => 'Izvēlētie darbi vairs nav pieejami. Lūdzu, pārlādējiet lapu.',
            'errors' => ['items' => ['Izvēlētie darbi vairs nav pieejami.']],
        ], 422);
    }
}
