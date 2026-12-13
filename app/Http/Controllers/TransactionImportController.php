<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\Category;
use App\Models\Transaction;
use App\Services\StatementParserService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use InvalidArgumentException;

class TransactionImportController extends Controller
{
    public function __construct(
        public StatementParserService $parserService
    ) {}

    /**
     * Show the OFX/CSV statement upload screen.
     */
    public function create(): View
    {
        return view('transactions.import', [
            'accounts' => Account::orderBy('name')->get(),
            'categories' => Category::orderBy('name')->get(),
            'previewRows' => null,
            'selectedAccount' => null,
            'uploadedFileName' => null,
        ]);
    }

    /**
     * Parse the uploaded OFX/CSV file and render the interactive review screen.
     */
    public function preview(Request $request): View|RedirectResponse
    {
        $workspaceId = $request->user()->current_workspace_id;

        $validated = $request->validate([
            'account_id' => [
                'required',
                'integer',
                Rule::exists('accounts', 'id')->where('workspace_id', $workspaceId),
            ],
            'statement_file' => ['required', 'file', 'max:5120'],
        ], [
            'account_id.required' => 'Selecione a conta bancária de destino.',
            'account_id.exists' => 'Conta bancária inválida para este workspace.',
            'statement_file.required' => 'Envie um arquivo de extrato (.OFX ou .CSV).',
            'statement_file.max' => 'O arquivo deve ter no máximo 5 MB.',
        ]);

        $file = $request->file('statement_file');
        $extension = strtolower((string) $file->getClientOriginalExtension());

        if (! in_array($extension, ['ofx', 'csv', 'txt'], true)) {
            return redirect()
                ->route('transactions.import.create')
                ->withErrors(['statement_file' => 'Formato não suportado. Envie um arquivo .OFX ou .CSV.']);
        }

        $account = Account::findOrFail($validated['account_id']);
        $categories = Category::orderBy('name')->get();

        try {
            $rawContent = (string) file_get_contents($file->getRealPath());
            $previewRows = $this->parserService->parse($rawContent, $extension, $account, $categories);
        } catch (InvalidArgumentException $e) {
            return redirect()
                ->route('transactions.import.create')
                ->withErrors(['statement_file' => $e->getMessage()]);
        }

        return view('transactions.import', [
            'accounts' => Account::orderBy('name')->get(),
            'categories' => $categories,
            'previewRows' => $previewRows,
            'selectedAccount' => $account,
            'uploadedFileName' => $file->getClientOriginalName(),
        ]);
    }

    /**
     * Persist the confirmed transactions from the import preview.
     */
    public function store(Request $request): RedirectResponse
    {
        $workspaceId = $request->user()->current_workspace_id;

        $validated = $request->validate([
            'account_id' => [
                'required',
                'integer',
                Rule::exists('accounts', 'id')->where('workspace_id', $workspaceId),
            ],
            'rows' => ['required', 'array', 'min:1'],
            'rows.*.selected' => ['nullable'],
            'rows.*.date' => ['required', 'date'],
            'rows.*.description' => ['required', 'string', 'max:255'],
            'rows.*.amount' => ['required', 'numeric', 'min:0.01'],
            'rows.*.type' => ['required', 'in:expense,income'],
            'rows.*.category_id' => [
                'required',
                'integer',
                Rule::exists('categories', 'id')->where('workspace_id', $workspaceId),
            ],
            'rows.*.payment_method' => ['required', 'in:pix,credit_card,debit,cash,bank_transfer'],
            'rows.*.status' => ['required', 'in:paid,pending'],
        ]);

        $selectedRows = array_values(array_filter(
            $validated['rows'],
            fn (array $row): bool => ! empty($row['selected'])
        ));

        if (count($selectedRows) === 0) {
            return redirect()
                ->route('transactions.import.create')
                ->withErrors(['rows' => 'Selecione ao menos um lançamento para importar.']);
        }

        $user = $request->user();
        $accountId = (int) $validated['account_id'];

        DB::transaction(function () use ($selectedRows, $workspaceId, $user, $accountId): void {
            foreach ($selectedRows as $row) {
                $isPaid = $row['status'] === 'paid';

                Transaction::create([
                    'workspace_id' => $workspaceId,
                    'user_id' => $user->id,
                    'category_id' => (int) $row['category_id'],
                    'account_id' => $accountId,
                    'installment_group_id' => null,
                    'description' => trim($row['description']),
                    'amount' => round((float) $row['amount'], 2),
                    'due_date' => $row['date'],
                    'paid_at' => $isPaid ? $row['date'] : null,
                    'type' => $row['type'],
                    'payment_method' => $row['payment_method'],
                    'status' => $row['status'],
                    'installment_number' => null,
                    'total_installments' => null,
                ]);
            }
        });

        $count = count($selectedRows);
        $label = $count === 1 ? '1 lançamento importado' : "{$count} lançamentos importados";

        return redirect()
            ->route('transactions.index')
            ->with('success', "{$label} com sucesso.");
    }
}
