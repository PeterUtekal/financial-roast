<?php

namespace App\Http\Controllers;

use App\Services\BankStatementParser;
use App\Services\RoastService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class RoastController extends Controller
{
    public function __construct(
        private readonly BankStatementParser $parser,
        private readonly RoastService $roastService,
    ) {}

    public function index(): Response
    {
        return Inertia::render('Home');
    }

    public function roast(Request $request): Response
    {
        $request->validate([
            'statement' => [
                'required',
                'file',
                'max:5120',
                'mimes:csv,txt',
            ],
        ], [
            'statement.required' => 'Please upload your bank statement CSV file.',
            'statement.max' => 'File must be under 5MB.',
            'statement.mimes' => 'Only CSV files are supported.',
        ]);

        try {
            $file = $request->file('statement');
            $transactions = $this->parser->parse($file->getPathname());

            if (empty($transactions)) {
                return Inertia::render('Home', [
                    'error' => 'No transactions found in the last 90 days. Make sure your CSV has Date, Description, and Amount columns.',
                ]);
            }

            $roast = $this->roastService->roast($transactions);

            return Inertia::render('Results', $roast);
        } catch (\Exception $e) {
            return Inertia::render('Home', [
                'error' => 'Something went wrong: ' . $e->getMessage(),
            ]);
        }
    }
}
