<?php

namespace App\Http\Controllers;

use App\Models\DesktopPosSyncLog;
use App\Models\PosSale;
use App\Models\PosTerminal;
use App\Models\Product;
use App\Services\SyncProcessor;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PosController extends Controller
{
    public function sales(Request $request): View
    {
        $this->validateSalesFilters($request);
        $sales = $this->filteredSales($request)->with('terminal')->latest('sold_at')->paginate(15)->withQueryString();

        return view('sales.index', compact('sales'));
    }

    public function showSale(PosSale $sale): View
    {
        $sale = $this->businessSales()->with(['items', 'terminal'])->findOrFail($sale->id);

        return view('sales.show', compact('sale'));
    }

    public function receipt(PosSale $sale): View
    {
        $sale = $this->businessSales()->with(['items', 'terminal', 'business'])->findOrFail($sale->id);

        return view('sales.receipt', compact('sale'));
    }

    public function exportSales(Request $request): StreamedResponse
    {
        $this->validateSalesFilters($request);
        $sales = $this->filteredSales($request)->with('terminal')->orderByDesc('sold_at')->get();

        return response()->streamDownload(function () use ($sales): void {
            $output = fopen('php://output', 'w');
            fputcsv($output, ['Receipt', 'Date', 'Cashier', 'Payment method', 'Subtotal', 'Total', 'Received', 'Change', 'Terminal']);

            foreach ($sales as $sale) {
                fputcsv($output, [
                    $this->safeCsv($sale->receipt_no),
                    $sale->sold_at?->setTimezone(config('app.business_timezone'))->toDateTimeString(),
                    $this->safeCsv($sale->cashier_name),
                    $this->safeCsv($sale->payment_method),
                    $sale->subtotal,
                    $sale->total,
                    $sale->amount_paid,
                    $sale->change_due,
                    $this->safeCsv($sale->terminal?->terminal_name),
                ]);
            }

            fclose($output);
        }, 'kikimo-sales-'.now(config('app.business_timezone'))->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function products(Request $request): View
    {
        $request->validate(['q' => ['nullable', 'string', 'max:150']]);
        $products = Product::query()
            ->where('business_id', Auth::user()->business_id)
            ->when(! Auth::user()->isAdministrator(), fn (Builder $query) => $query->whereIn('terminal_id', Auth::user()->assignedTerminalIds()))
            ->when($request->filled('q'), function (Builder $query) use ($request): void {
                $term = '%'.$request->string('q')->toString().'%';
                $query->where(function (Builder $search) use ($term): void {
                    $search->where('name', 'like', $term)->orWhere('sku', 'like', $term)->orWhere('barcode', 'like', $term);
                });
            })
            ->with('terminal')
            ->orderByDesc('synced_at')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('products.index', compact('products'));
    }

    public function showProduct(Product $product): View
    {
        $product = Product::query()
            ->where('business_id', Auth::user()->business_id)
            ->when(! Auth::user()->isAdministrator(), fn (Builder $query) => $query->whereIn('terminal_id', Auth::user()->assignedTerminalIds()))
            ->with('terminal')
            ->findOrFail($product->id);

        return view('products.show', compact('product'));
    }

    public function cashiers(Request $request): View
    {
        $request->validate(['q' => ['nullable', 'string', 'max:150']]);
        $cashiers = $this->businessSales()
            ->whereNotNull('cashier_name')
            ->when($request->filled('q'), function (Builder $query) use ($request): void {
                $term = '%'.$request->string('q')->toString().'%';
                $query->where(function (Builder $search) use ($term): void {
                    $search->where('cashier_name', 'like', $term)->orWhere('cashier_id', 'like', $term);
                });
            })
            ->selectRaw('cashier_id, MAX(cashier_name) AS cashier_name, COUNT(*) AS transactions, SUM(total) AS total_sales, AVG(total) AS average_sale')
            ->groupBy('cashier_id', 'cashier_name')
            ->orderByDesc('total_sales')
            ->paginate(15)
            ->withQueryString();

        return view('cashiers.index', compact('cashiers'));
    }

    public function terminals(): View
    {
        $terminals = PosTerminal::query()
            ->where('business_id', Auth::user()->business_id)
            ->when(! Auth::user()->isAdministrator(), fn (Builder $query) => $query->whereIn('id', Auth::user()->assignedTerminalIds()))
            ->withCount('sales')
            ->latest()
            ->paginate(15);

        return view('terminals.index', compact('terminals'));
    }

    public function terminalSales(PosTerminal $terminal, Request $request): View
    {
        abort_unless($terminal->business_id === Auth::user()->business_id, 404);
        abort_unless(Auth::user()->isAdministrator() || in_array($terminal->id, Auth::user()->assignedTerminalIds(), true), 404);
        $this->validateSalesFilters($request);
        $sales = $this->filteredSales($request)->where('terminal_id', $terminal->id)->with('terminal')->latest('sold_at')->paginate(15)->withQueryString();

        return view('sales.index', ['sales' => $sales, 'terminal' => $terminal]);
    }

    public function syncHistory(Request $request): View
    {
        $request->validate([
            'status' => ['nullable', 'in:pending,processing,success,failed'],
            'entity_type' => ['nullable', 'string', 'max:50'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        $user = Auth::user();

        $syncLogs = DesktopPosSyncLog::query()
            ->select([
                'id',
                'machine_id',
                'entity_type',
                'entity_id',
                'operation',
                'status',
                'received_at',
                'processed_at',
            ])
            ->whereIn('machine_id', function ($query) use ($user) {

                $query->select('machine_id')
                    ->from('pos_terminals')
                    ->where('business_id', $user->business_id);

                if (! $user->isAdministrator()) {
                    $query->whereIn('id', $user->assignedTerminalIds());
                }
            })
            ->when($request->filled('status'), function ($query) use ($request) {
                $query->where('status', $request->input('status'));
            })
            ->when($request->filled('entity_type'), function ($query) use ($request) {
                $query->where('entity_type', $request->input('entity_type'));
            })
            ->when($request->filled('from'), function ($query) use ($request) {
                $query->where(
                    'received_at',
                    '>=',
                    Carbon::parse($request->input('from'), config('app.business_timezone'))->startOfDay()->utc()
                );
            })
            ->when($request->filled('to'), function ($query) use ($request) {
                $query->where(
                    'received_at',
                    '<=',
                    Carbon::parse($request->input('to'), config('app.business_timezone'))->endOfDay()->utc()
                );
            })
            ->orderByDesc('received_at')
            ->orderByDesc('id')
            ->simplePaginate(20)
            ->withQueryString();

        return view('sync.index', compact('syncLogs'));
    }

    public function showSync(DesktopPosSyncLog $syncLog): View
    {
        $this->authorizeSyncLog($syncLog);

        return view('sync.show', compact('syncLog'));
    }

    public function retrySync(DesktopPosSyncLog $syncLog, SyncProcessor $processor)
    {
        $this->authorizeSyncLog($syncLog);
        $syncLog = $processor->process($syncLog);

        return redirect()->route('sync.show', $syncLog)->with(
            $syncLog->status === 'success' ? 'success' : 'error',
            $syncLog->status === 'success' ? 'Synchronization processed successfully.' : 'Import failed: '.$syncLog->error_message,
        );
    }

    private function businessSales(): Builder
    {
        return PosSale::query()
            ->where('business_id', Auth::user()->business_id)
            ->when(! Auth::user()->isAdministrator(), fn (Builder $query) => $query->whereIn('terminal_id', Auth::user()->assignedTerminalIds()));
    }

    private function filteredSales(Request $request): Builder
    {
        return $this->businessSales()
            ->when($request->filled('q'), function (Builder $query) use ($request): void {
                $term = '%'.$request->string('q')->toString().'%';
                $query->where(function (Builder $search) use ($term): void {
                    $search->where('receipt_no', 'like', $term)->orWhere('cashier_name', 'like', $term);
                });
            })
            ->when($request->filled('payment_method'), fn (Builder $query) => $query->where('payment_method', $request->string('payment_method')->toString()))
            ->when($request->filled('from'), function (Builder $query) use ($request): void {
                $query->where('sold_at', '>=', Carbon::parse($request->input('from'), config('app.business_timezone'))->startOfDay()->utc());
            })
            ->when($request->filled('to'), function (Builder $query) use ($request): void {
                $query->where('sold_at', '<=', Carbon::parse($request->input('to'), config('app.business_timezone'))->endOfDay()->utc());
            });
    }

    private function authorizeSyncLog(DesktopPosSyncLog $syncLog): void
    {
        abort_unless(
            PosTerminal::query()
                ->where('business_id', Auth::user()->business_id)
                ->when(! Auth::user()->isAdministrator(), fn (Builder $query) => $query->whereIn('id', Auth::user()->assignedTerminalIds()))
                ->where('machine_id', $syncLog->machine_id)
                ->exists(),
            404,
        );
    }

    private function safeCsv(?string $value): string
    {
        return Str::startsWith($value ?? '', ['=', '+', '-', '@', "\t", "\r"]) ? "'".$value : (string) $value;
    }

    private function validateSalesFilters(Request $request): void
    {
        $request->validate([
            'q' => ['nullable', 'string', 'max:150'],
            'payment_method' => ['nullable', 'string', 'max:50'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'terminal_id' => ['nullable', 'integer', 'min:1'],
        ]);

        if ($request->filled('terminal_id')) {
            $terminal = PosTerminal::query()
                ->where('business_id', Auth::user()->business_id)
                ->findOrFail($request->integer('terminal_id'));
            $request->merge(['terminal_id' => $terminal->id]);
        }
    }
}
