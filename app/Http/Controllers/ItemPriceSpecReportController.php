<?php

namespace App\Http\Controllers;

use App\Exports\ItemPriceSpecReportExport;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Maatwebsite\Excel\Facades\Excel;

/**
 * Report Harga Item per Spesifikasi & Merk (dari PO Foods).
 * Dikelompokkan Category > Sub Category, kolom: Nama Item, Spesifikasi, Merk,
 * Supplier, Harga Sebelum, Harga Terakhir.
 */
class ItemPriceSpecReportController extends Controller
{
    private const EXCLUDED_PO_STATUS = ['rejected', 'cancelled', 'draft'];

    public function index(Request $request)
    {
        $filters = $this->normalizeFilters($request);

        // Hanya category non-POS (categories.show_pos = 0) beserta sub category & supplier terkait.
        $categories = DB::table('categories')
            ->where('show_pos', '0')
            ->orderBy('name')
            ->get(['id', 'name']);
        $subCategories = DB::table('sub_categories')
            ->whereIn('category_id', $categories->pluck('id'))
            ->orderBy('name')
            ->get(['id', 'name', 'category_id']);
        $suppliers = DB::table('suppliers')
            ->where('status', 'active')
            ->whereIn('id', function ($q) {
                $q->select('po.supplier_id')
                    ->from('purchase_order_foods as po')
                    ->join('purchase_order_food_items as poi', 'poi.purchase_order_food_id', '=', 'po.id')
                    ->join('items as i', 'i.id', '=', 'poi.item_id')
                    ->join('categories as c', 'c.id', '=', 'i.category_id')
                    ->where('c.show_pos', '0')
                    ->whereNotIn('po.status', self::EXCLUDED_PO_STATUS);
            })
            ->orderBy('name')
            ->get(['id', 'name']);

        $payload = [
            'categories' => $categories,
            'subCategories' => $subCategories,
            'suppliers' => $suppliers,
            'filters' => $filters,
        ];

        if (!$request->boolean('load_data')) {
            return Inertia::render('ItemPriceSpecReport/Index', $payload + [
                'groups' => null,
                'summary' => null,
                'dataLoaded' => false,
            ]);
        }

        $rows = $this->buildRows($filters);

        return Inertia::render('ItemPriceSpecReport/Index', $payload + [
            'groups' => $this->groupRows($rows),
            'summary' => $this->buildSummary($rows),
            'dataLoaded' => true,
        ]);
    }

    public function exportExcel(Request $request)
    {
        $filters = $this->normalizeFilters($request);
        $rows = $this->buildRows($filters);
        $groups = $this->groupRows($rows);

        $filename = 'Report_Harga_Item_Spesifikasi_Merk_' . now()->format('Ymd_His') . '.xlsx';

        return Excel::download(
            new ItemPriceSpecReportExport($groups, $this->buildSummary($rows), $this->filterLabels($filters)),
            $filename
        );
    }

    public function exportPdf(Request $request)
    {
        $filters = $this->normalizeFilters($request);
        $rows = $this->buildRows($filters);

        $pdf = Pdf::loadView('exports.item_price_spec_report_pdf', [
            'groups' => $this->groupRows($rows),
            'summary' => $this->buildSummary($rows),
            'filters' => $this->filterLabels($filters),
            'generated_at' => now()->timezone(config('app.timezone', 'Asia/Jakarta'))->format('d/m/Y H:i'),
        ])->setPaper('a4', 'landscape');

        return $pdf->download('Report_Harga_Item_Spesifikasi_Merk_' . now()->format('Ymd_His') . '.pdf');
    }

    protected function normalizeFilters(Request $request): array
    {
        return [
            'search' => trim((string) $request->input('search', '')),
            'category_id' => $request->input('category_id', ''),
            'sub_category_id' => $request->input('sub_category_id', ''),
            'supplier_id' => $request->input('supplier_id', ''),
            'date_from' => $request->input('date_from', ''),
            'date_to' => $request->input('date_to', ''),
            'only_spec_brand' => $request->boolean('only_spec_brand', false),
        ];
    }

    /**
     * Label filter yang mudah dibaca untuk header export.
     */
    protected function filterLabels(array $filters): array
    {
        $category = $filters['category_id']
            ? DB::table('categories')->where('id', $filters['category_id'])->value('name')
            : null;
        $subCategory = $filters['sub_category_id']
            ? DB::table('sub_categories')->where('id', $filters['sub_category_id'])->value('name')
            : null;
        $supplier = $filters['supplier_id']
            ? DB::table('suppliers')->where('id', $filters['supplier_id'])->value('name')
            : null;

        return [
            'Periode PO' => ($filters['date_from'] ?: 'Awal') . ' s/d ' . ($filters['date_to'] ?: 'Sekarang'),
            'Category' => $category ?: 'Semua',
            'Sub Category' => $subCategory ?: 'Semua',
            'Supplier' => $supplier ?: 'Semua',
            'Pencarian' => $filters['search'] ?: '-',
            'Hanya ada Spesifikasi/Merk' => $filters['only_spec_brand'] ? 'Ya' : 'Tidak',
        ];
    }

    /**
     * Satu baris = kombinasi item + satuan + supplier + spesifikasi + merk.
     * Harga Terakhir = harga di PO terbaru kombinasi itu, Harga Sebelum = PO sebelumnya.
     */
    protected function buildRows(array $filters): array
    {
        $query = DB::table('purchase_order_food_items as poi')
            ->join('purchase_order_foods as po', 'po.id', '=', 'poi.purchase_order_food_id')
            ->join('items as i', 'i.id', '=', 'poi.item_id')
            ->join('categories as c', 'c.id', '=', 'i.category_id')
            ->leftJoin('sub_categories as sc', 'sc.id', '=', 'i.sub_category_id')
            ->leftJoin('suppliers as s', 's.id', '=', 'po.supplier_id')
            ->where('c.show_pos', '0')
            ->leftJoin('units as u', 'u.id', '=', 'poi.unit_id')
            ->whereNotIn('po.status', self::EXCLUDED_PO_STATUS)
            ->select([
                'poi.item_id',
                'poi.unit_id',
                'poi.price',
                'poi.specification',
                'poi.brand',
                'po.id as po_id',
                'po.number as po_number',
                'po.date as po_date',
                'po.supplier_id',
                's.name as supplier_name',
                'i.name as item_name',
                'u.name as unit_name',
                'c.name as category_name',
                'sc.name as sub_category_name',
            ])
            ->orderByDesc('po.date')
            ->orderByDesc('poi.id');

        if ($filters['date_from'] !== '') {
            $query->whereDate('po.date', '>=', $filters['date_from']);
        }
        if ($filters['date_to'] !== '') {
            $query->whereDate('po.date', '<=', $filters['date_to']);
        }
        if ($filters['category_id'] !== '' && $filters['category_id'] !== null) {
            $query->where('i.category_id', $filters['category_id']);
        }
        if ($filters['sub_category_id'] !== '' && $filters['sub_category_id'] !== null) {
            $query->where('i.sub_category_id', $filters['sub_category_id']);
        }
        if ($filters['supplier_id'] !== '' && $filters['supplier_id'] !== null) {
            $query->where('po.supplier_id', $filters['supplier_id']);
        }
        if ($filters['only_spec_brand']) {
            $query->where(function ($q) {
                $q->where(function ($q2) {
                    $q2->whereNotNull('poi.specification')->where('poi.specification', '!=', '');
                })->orWhere(function ($q2) {
                    $q2->whereNotNull('poi.brand')->where('poi.brand', '!=', '');
                });
            });
        }
        if ($filters['search'] !== '') {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('i.name', 'like', "%{$search}%")
                    ->orWhere('poi.specification', 'like', "%{$search}%")
                    ->orWhere('poi.brand', 'like', "%{$search}%")
                    ->orWhere('s.name', 'like', "%{$search}%");
            });
        }

        // Data urut terbaru -> terlama; ambil 2 baris pertama per kombinasi.
        $map = [];
        foreach ($query->cursor() as $r) {
            $spec = trim((string) ($r->specification ?? ''));
            $brand = trim((string) ($r->brand ?? ''));
            $key = implode('|', [
                $r->item_id,
                $r->unit_id,
                $r->supplier_id,
                mb_strtolower($spec),
                mb_strtolower($brand),
            ]);

            $entry = [
                'price' => (float) $r->price,
                'date' => $r->po_date,
                'po_number' => $r->po_number,
            ];

            if (!isset($map[$key])) {
                $map[$key] = [
                    'category_name' => $r->category_name ?: 'Tanpa Category',
                    'sub_category_name' => $r->sub_category_name ?: 'Tanpa Sub Category',
                    'item_name' => $r->item_name,
                    'unit_name' => $r->unit_name,
                    'specification' => $spec !== '' ? $spec : null,
                    'brand' => $brand !== '' ? $brand : null,
                    'supplier_name' => $r->supplier_name,
                    'last' => $entry,
                    'previous' => null,
                ];
            } elseif ($map[$key]['previous'] === null) {
                $map[$key]['previous'] = $entry;
            }
        }

        $rows = array_values(array_map(function ($m) {
            return [
                'category_name' => $m['category_name'],
                'sub_category_name' => $m['sub_category_name'],
                'item_name' => $m['item_name'],
                'unit_name' => $m['unit_name'],
                'specification' => $m['specification'],
                'brand' => $m['brand'],
                'supplier_name' => $m['supplier_name'],
                'last_price' => $m['last']['price'],
                'last_date' => $m['last']['date'],
                'last_po_number' => $m['last']['po_number'],
                'previous_price' => $m['previous']['price'] ?? null,
                'previous_date' => $m['previous']['date'] ?? null,
                'previous_po_number' => $m['previous']['po_number'] ?? null,
            ];
        }, $map));

        usort($rows, function ($a, $b) {
            return [$a['category_name'], $a['sub_category_name'], $a['item_name'], (string) $a['supplier_name'], (string) $a['brand'], (string) $a['specification']]
                <=> [$b['category_name'], $b['sub_category_name'], $b['item_name'], (string) $b['supplier_name'], (string) $b['brand'], (string) $b['specification']];
        });

        return $rows;
    }

    /**
     * Category > Sub Category > items.
     */
    protected function groupRows(array $rows): array
    {
        $groups = [];
        foreach ($rows as $row) {
            $cat = $row['category_name'];
            $sub = $row['sub_category_name'];
            if (!isset($groups[$cat])) {
                $groups[$cat] = ['name' => $cat, 'count' => 0, 'sub_categories' => []];
            }
            if (!isset($groups[$cat]['sub_categories'][$sub])) {
                $groups[$cat]['sub_categories'][$sub] = ['name' => $sub, 'count' => 0, 'items' => []];
            }
            $groups[$cat]['count']++;
            $groups[$cat]['sub_categories'][$sub]['count']++;
            $groups[$cat]['sub_categories'][$sub]['items'][] = $row;
        }

        return array_values(array_map(function ($g) {
            $g['sub_categories'] = array_values($g['sub_categories']);

            return $g;
        }, $groups));
    }

    protected function buildSummary(array $rows): array
    {
        $categories = [];
        $subCategories = [];
        $withPrevious = 0;
        foreach ($rows as $r) {
            $categories[$r['category_name']] = true;
            $subCategories[$r['category_name'] . '|' . $r['sub_category_name']] = true;
            if ($r['previous_price'] !== null) {
                $withPrevious++;
            }
        }

        return [
            'total_rows' => count($rows),
            'total_categories' => count($categories),
            'total_sub_categories' => count($subCategories),
            'with_previous_price' => $withPrevious,
        ];
    }
}
