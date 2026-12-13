<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class TransactionImportTest extends TestCase
{
    use RefreshDatabase;

    protected Workspace $workspace;

    protected User $user;

    protected Account $account;

    protected Category $mercadoCategory;

    protected Category $transporteCategory;

    protected Category $salarioCategory;

    protected function setUp(): void
    {
        parent::setUp();

        $this->workspace = Workspace::create([
            'name' => 'Casal Teste',
            'invite_code' => 'IMPORT01',
        ]);

        $this->user = User::create([
            'name' => 'Gabriel Teste',
            'email' => 'gabriel@import.test',
            'password' => bcrypt('password'),
            'current_workspace_id' => $this->workspace->id,
        ]);

        $this->workspace->users()->attach($this->user->id, ['role' => 'owner']);

        $this->account = Account::create([
            'workspace_id' => $this->workspace->id,
            'name' => 'Bradesco Corrente',
            'initial_balance' => 1000.00,
            'color' => '#CC092F',
        ]);

        $this->mercadoCategory = Category::create([
            'workspace_id' => $this->workspace->id,
            'name' => 'Mercado',
            'type' => 'expense',
            'color' => '#059669',
            'icon' => 'shopping-cart',
        ]);

        $this->transporteCategory = Category::create([
            'workspace_id' => $this->workspace->id,
            'name' => 'Transporte',
            'type' => 'expense',
            'color' => '#D97706',
            'icon' => 'car',
        ]);

        $this->salarioCategory = Category::create([
            'workspace_id' => $this->workspace->id,
            'name' => 'Salário',
            'type' => 'income',
            'color' => '#2563EB',
            'icon' => 'briefcase',
        ]);
    }

    public function test_import_page_is_accessible_for_authenticated_user(): void
    {
        $response = $this->actingAs($this->user)->get(route('transactions.import.create'));

        $response->assertOk();
        $response->assertSee('Importar extrato bancário');
        $response->assertSee('Bradesco Corrente');
    }

    public function test_parses_bradesco_sgml_ofx_statement_and_suggests_categories(): void
    {
        $ofx = <<<'OFX'
OFXHEADER:100
DATA:OFXSGML
VERSION:102
ENCODING:USASCII
CHARSET:1252

<OFX>
<BANKMSGSRSV1>
<STMTTRNRS>
<STMTRS>
<BANKTRANLIST>
<STMTTRN>
<TRNTYPE>DEBIT
<DTPOSTED>20261205120000[-3:BRT]
<TRNAMT>-149.90
<FITID>20261205001
<MEMO>PIX SUPERMERCADO CARREFOUR
</STMTTRN>
<STMTTRN>
<TRNTYPE>DEBIT
<DTPOSTED>20261206120000[-3:BRT]
<TRNAMT>-42.50
<FITID>20261206001
<MEMO>UBER *TRIP
</STMTTRN>
<STMTTRN>
<TRNTYPE>CREDIT
<DTPOSTED>20261201120000[-3:BRT]
<TRNAMT>6500.00
<FITID>20261201001
<MEMO>PAGAMENTO SALARIO EMPRESA
</STMTTRN>
</BANKTRANLIST>
</STMTRS>
</STMTTRNRS>
</BANKMSGSRSV1>
</OFX>
OFX;

        $file = UploadedFile::fake()->createWithContent('extrato_bradesco.ofx', $ofx);

        $response = $this->actingAs($this->user)->post(route('transactions.import.preview'), [
            'account_id' => $this->account->id,
            'statement_file' => $file,
        ]);

        $response->assertOk();
        $rows = $response->viewData('previewRows');

        $this->assertCount(3, $rows);

        $byDesc = collect($rows)->keyBy('description');

        $this->assertSame('expense', $byDesc['PIX SUPERMERCADO CARREFOUR']['type']);
        $this->assertSame(149.90, $byDesc['PIX SUPERMERCADO CARREFOUR']['amount']);
        $this->assertSame('pix', $byDesc['PIX SUPERMERCADO CARREFOUR']['payment_method']);
        $this->assertSame($this->mercadoCategory->id, $byDesc['PIX SUPERMERCADO CARREFOUR']['category_id']);

        $this->assertSame($this->transporteCategory->id, $byDesc['UBER *TRIP']['category_id']);

        $this->assertSame('income', $byDesc['PAGAMENTO SALARIO EMPRESA']['type']);
        $this->assertSame(6500.00, $byDesc['PAGAMENTO SALARIO EMPRESA']['amount']);
        $this->assertSame($this->salarioCategory->id, $byDesc['PAGAMENTO SALARIO EMPRESA']['category_id']);
    }

    public function test_parses_bradesco_csv_with_preamble_and_split_credit_debit_columns(): void
    {
        $csv = implode("\n", [
            'Extrato de: Ag: 1234 | Conta: 56789-0',
            'Data;Lançamento;Docto.;Crédito (R$);Débito (R$);Saldo (R$)',
            '01/12/2026;SALDO ANTERIOR;;;;1.000,00',
            '03/12/2026;COMPRA DEBITO PADARIA CENTRAL;1122;;38,75;961,25',
            '05/12/2026;TED SALARIO MENSAL;3344;5.200,00;;6.161,25',
            '05/12/2026;TOTAL;;;38,75;6.161,25',
        ]);

        $file = UploadedFile::fake()->createWithContent('bradesco.csv', $csv);

        $response = $this->actingAs($this->user)->post(route('transactions.import.preview'), [
            'account_id' => $this->account->id,
            'statement_file' => $file,
        ]);

        $response->assertOk();
        $rows = $response->viewData('previewRows');

        // Summary rows (SALDO ANTERIOR and TOTAL) must be skipped
        $this->assertCount(2, $rows);

        $byDesc = collect($rows)->keyBy('description');
        $this->assertSame('2026-12-03', $byDesc['COMPRA DEBITO PADARIA CENTRAL']['date']);
        $this->assertSame(38.75, $byDesc['COMPRA DEBITO PADARIA CENTRAL']['amount']);
        $this->assertSame('expense', $byDesc['COMPRA DEBITO PADARIA CENTRAL']['type']);
        $this->assertSame('debit', $byDesc['COMPRA DEBITO PADARIA CENTRAL']['payment_method']);

        $this->assertSame('2026-12-05', $byDesc['TED SALARIO MENSAL']['date']);
        $this->assertSame(5200.00, $byDesc['TED SALARIO MENSAL']['amount']);
        $this->assertSame('income', $byDesc['TED SALARIO MENSAL']['type']);
        $this->assertSame('bank_transfer', $byDesc['TED SALARIO MENSAL']['payment_method']);
    }

    public function test_detects_existing_duplicate_transactions_and_unchecks_them_by_default(): void
    {
        Transaction::create([
            'workspace_id' => $this->workspace->id,
            'user_id' => $this->user->id,
            'category_id' => $this->mercadoCategory->id,
            'account_id' => $this->account->id,
            'description' => 'Supermercado Ja Lancado',
            'amount' => 120.00,
            'due_date' => '2026-12-08',
            'paid_at' => '2026-12-08',
            'type' => 'expense',
            'payment_method' => 'pix',
            'status' => 'paid',
        ]);

        $csv = "Data,Descricao,Valor\n2026-12-08,SUPERMERCADO CARREFOUR,-120.00\n2026-12-09,POSTO SHELL,-80.00\n";
        $file = UploadedFile::fake()->createWithContent('nubank.csv', $csv);

        $response = $this->actingAs($this->user)->post(route('transactions.import.preview'), [
            'account_id' => $this->account->id,
            'statement_file' => $file,
        ]);

        $response->assertOk();
        $rows = collect($response->viewData('previewRows'))->keyBy('description');

        $this->assertTrue($rows['SUPERMERCADO CARREFOUR']['is_duplicate']);
        $this->assertFalse($rows['SUPERMERCADO CARREFOUR']['selected']);

        $this->assertFalse($rows['POSTO SHELL']['is_duplicate']);
        $this->assertTrue($rows['POSTO SHELL']['selected']);
    }

    public function test_confirms_and_persists_only_selected_rows(): void
    {
        $response = $this->actingAs($this->user)->post(route('transactions.import.store'), [
            'account_id' => $this->account->id,
            'rows' => [
                [
                    'selected' => '1',
                    'date' => '2026-12-10',
                    'description' => 'Mercado Mensal',
                    'amount' => '245.60',
                    'type' => 'expense',
                    'category_id' => $this->mercadoCategory->id,
                    'payment_method' => 'debit',
                    'status' => 'paid',
                ],
                [
                    'date' => '2026-12-11',
                    'description' => 'Linha Desmarcada',
                    'amount' => '99.00',
                    'type' => 'expense',
                    'category_id' => $this->mercadoCategory->id,
                    'payment_method' => 'pix',
                    'status' => 'paid',
                ],
            ],
        ]);

        $response->assertRedirect(route('transactions.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('transactions', [
            'workspace_id' => $this->workspace->id,
            'account_id' => $this->account->id,
            'description' => 'Mercado Mensal',
            'amount' => 245.60,
            'status' => 'paid',
        ]);

        $this->assertDatabaseMissing('transactions', [
            'description' => 'Linha Desmarcada',
        ]);
    }

    public function test_blocks_importing_into_another_workspace_account(): void
    {
        $otherWorkspace = Workspace::create([
            'name' => 'Outro Workspace',
            'invite_code' => 'OTHER999',
        ]);

        $otherAccount = Account::create([
            'workspace_id' => $otherWorkspace->id,
            'name' => 'Conta Privada',
            'initial_balance' => 500.00,
            'color' => '#000000',
        ]);

        $file = UploadedFile::fake()->createWithContent('extrato.csv', "Data,Descricao,Valor\n2026-12-09,Teste,-10.00\n");

        $response = $this->actingAs($this->user)->post(route('transactions.import.preview'), [
            'account_id' => $otherAccount->id,
            'statement_file' => $file,
        ]);

        $response->assertSessionHasErrors('account_id');
    }
}
