<?php

namespace App\Http\Controllers;

use App\Http\Traits\WritesActivityLogTrait;
use App\Models\ContraBon;
use App\Models\ContraBonItem;
use App\Models\ContraBonSource;
use App\Models\PurchaseOrderFood;
use App\Models\PurchaseOrderFoodItem;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Carbon\Carbon;

class ContraBonController extends Controller
{
    use WritesActivityLogTrait;

    public function index(Request $request)
    {
        $search = $request->input('search');
        $status = $request->input('status');
        $dateFrom = $request->input('date_from');
        $dateTo = $request->input('date_to');
        $loadData = $request->input('load_data', false);
        $perPage = $request->input('per_page', 10);
        
        // Jika belum ada request untuk load data dan tidak ada filter/search, return empty
        // Ini untuk optimasi - tidak load data saat pertama kali masuk halaman
        if (!$loadData && !$search && !$status && !$dateFrom && !$dateTo) {
            return inertia('ContraBon/Index', [
                'contraBons' => new \Illuminate\Pagination\LengthAwarePaginator(
                    collect([]),
                    0,
                    $perPage,
                    1,
                    ['path' => $request->url(), 'query' => $request->query()]
                ),
                'filters' => $request->only(['search', 'status', 'date_from', 'date_to', 'per_page']),
                'dataLoaded' => false
            ]);
        }
        
        // PERFORMANCE OPTIMIZATION: Use leftJoin instead of eager loading + whereHas for better performance
        $query = ContraBon::query()
            ->leftJoin('suppliers as s', 'food_contra_bons.supplier_id', '=', 's.id')
            ->leftJoin('users as u', 'food_contra_bons.created_by', '=', 'u.id')
            ->leftJoin('purchase_order_foods as po', 'food_contra_bons.po_id', '=', 'po.id')
            ->leftJoin('retail_food as rf', function($join) {
                $join->on('food_contra_bons.source_id', '=', 'rf.id')
                     ->where('food_contra_bons.source_type', '=', 'retail_food');
            })
            ->select(
                'food_contra_bons.*',
                's.name as supplier_name',
                'u.nama_lengkap as creator_name',
                'po.number as po_number',
                'rf.retail_number as retail_food_number'
            )
            ->distinct()
            ->orderByDesc('food_contra_bons.created_at');

        // Optimize search with leftJoin instead of whereHas
        if ($search) {
            $query->where(function($q) use ($search) {
                $q->where('food_contra_bons.number', 'like', "%$search%")
                  ->orWhere('food_contra_bons.supplier_invoice_number', 'like', "%$search%")
                  ->orWhere('s.name', 'like', "%$search%")
                  ->orWhere('po.number', 'like', "%$search%")
                  ->orWhere('rf.retail_number', 'like', "%$search%")
                  ->orWhere('food_contra_bons.total_amount', 'like', "%$search%")
                  ->orWhere('food_contra_bons.status', 'like', "%$search%")
                  ->orWhere('u.nama_lengkap', 'like', "%$search%");
            });
        }
        if ($status) {
            $query->where('food_contra_bons.status', $status);
        }
        if ($dateFrom) {
            $query->whereDate('food_contra_bons.date', '>=', $dateFrom);
        }
        if ($dateTo) {
            $query->whereDate('food_contra_bons.date', '<=', $dateTo);
        }
        $contraBons = $query->paginate($perPage)->withQueryString();
        
        // PERFORMANCE OPTIMIZATION: Eager load only necessary relations after pagination
        $contraBonIds = $contraBons->getCollection()->pluck('id')->toArray();
        
        // Eager load supplier and creator for backward compatibility
        $supplierIds = $contraBons->getCollection()
            ->pluck('supplier_id')
            ->filter()
            ->unique()
            ->values()
            ->toArray();
        
        $suppliersMap = [];
        if (!empty($supplierIds)) {
            $suppliers = \App\Models\Supplier::whereIn('id', $supplierIds)->get();
            foreach ($suppliers as $supplier) {
                $suppliersMap[$supplier->id] = $supplier;
            }
        }
        
        $creatorIds = $contraBons->getCollection()
            ->pluck('created_by')
            ->filter()
            ->unique()
            ->values()
            ->toArray();
        
        $creatorsMap = [];
        if (!empty($creatorIds)) {
            $creators = \App\Models\User::whereIn('id', $creatorIds)->get();
            foreach ($creators as $creator) {
                $creatorsMap[$creator->id] = $creator;
            }
        }
        
        // Eager load sources with their relations (only for paginated results)
        $sourcesMap = [];
        if (!empty($contraBonIds)) {
            $sources = ContraBonSource::with([
                'purchaseOrder',
                'retailFood.outlet',
                'warehouseRetailFood.warehouse',
                'warehouseRetailFood.warehouseDivision',
                'retailNonFood.outlet'
            ])
                ->whereIn('contra_bon_id', $contraBonIds)
                ->get();
            
            foreach ($sources as $source) {
                if (!isset($sourcesMap[$source->contra_bon_id])) {
                    $sourcesMap[$source->contra_bon_id] = collect([]);
                }
                $sourcesMap[$source->contra_bon_id]->push($source);
            }
        }
        
        // Eager load purchase orders for old data (backward compatibility)
        $poIds = $contraBons->getCollection()
            ->pluck('po_id')
            ->filter()
            ->unique()
            ->values()
            ->toArray();
        
        $purchaseOrdersMap = [];
        if (!empty($poIds)) {
            $purchaseOrders = PurchaseOrderFood::whereIn('id', $poIds)->get();
            foreach ($purchaseOrders as $po) {
                $purchaseOrdersMap[$po->id] = $po;
            }
        }
        
        // Batch query GR numbers from items (for all contra bons at once)
        $grNumbersMap = [];
        if (!empty($contraBonIds)) {
            try {
                $allGrNumbers = DB::table('food_contra_bon_items as cbi')
                    ->join('food_good_receive_items as gri', 'cbi.gr_item_id', '=', 'gri.id')
                    ->join('food_good_receives as gr', 'gri.good_receive_id', '=', 'gr.id')
                    ->whereIn('cbi.contra_bon_id', $contraBonIds)
                    ->whereNotNull('cbi.gr_item_id')
                    ->select('cbi.contra_bon_id', 'gr.gr_number')
                    ->distinct()
                    ->get();
                
                foreach ($allGrNumbers as $gr) {
                    if (!isset($grNumbersMap[$gr->contra_bon_id])) {
                        $grNumbersMap[$gr->contra_bon_id] = [];
                    }
                    $grNumbersMap[$gr->contra_bon_id][] = $gr->gr_number;
                }
            } catch (\Exception $e) {
                \Log::error('Error batch query GR numbers from items', [
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString()
                ]);
            }
        }
        
        // Batch query GR numbers from sources (gr_id)
        $grIdsFromSources = [];
        if (!empty($contraBonIds)) {
            try {
                $sourcesWithGr = DB::table('food_contra_bon_sources')
                    ->whereIn('contra_bon_id', $contraBonIds)
                    ->whereNotNull('gr_id')
                    ->select('contra_bon_id', 'gr_id')
                    ->get();
                
                $grIds = $sourcesWithGr->pluck('gr_id')->unique()->filter()->toArray();
                
                if (!empty($grIds)) {
                    $grNumbersFromSources = DB::table('food_good_receives')
                        ->whereIn('id', $grIds)
                        ->select('id', 'gr_number')
                        ->get();
                    
                    $grNumbersById = [];
                    foreach ($grNumbersFromSources as $gr) {
                        $grNumbersById[$gr->id] = $gr->gr_number;
                    }
                    
                    foreach ($sourcesWithGr as $source) {
                        if (!isset($grIdsFromSources[$source->contra_bon_id])) {
                            $grIdsFromSources[$source->contra_bon_id] = [];
                        }
                        if (isset($grNumbersById[$source->gr_id])) {
                            $grIdsFromSources[$source->contra_bon_id][] = $grNumbersById[$source->gr_id];
                        }
                    }
                }
            } catch (\Exception $e) {
                \Log::error('Error batch query GR numbers from sources', [
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString()
                ]);
            }
        }
        
        // Batch query PR numbers (for all POs at once)
        $prNumbersMap = [];
        if (!empty($poIds)) {
            try {
                $allPrNumbers = DB::table('pr_foods as pr')
                    ->join('pr_food_items as pri', 'pr.id', '=', 'pri.pr_food_id')
                    ->join('purchase_order_food_items as poi', 'pri.id', '=', 'poi.pr_food_item_id')
                    ->whereIn('poi.purchase_order_food_id', $poIds)
                    ->select('poi.purchase_order_food_id', 'pr.pr_number')
                    ->distinct()
                    ->get();
                
                foreach ($allPrNumbers as $pr) {
                    if (!isset($prNumbersMap[$pr->purchase_order_food_id])) {
                        $prNumbersMap[$pr->purchase_order_food_id] = [];
                    }
                    $prNumbersMap[$pr->purchase_order_food_id][] = $pr->pr_number;
                }
            } catch (\Exception $e) {
                \Log::error('Error batch query PR numbers', [
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString()
                ]);
            }
        }
        
        // Batch query RO data (for all POs at once)
        $roDataMap = [];
        if (!empty($poIds)) {
            try {
                $allRoData = DB::table('food_floor_orders as fo')
                    ->join('purchase_order_food_items as poi', 'fo.id', '=', 'poi.ro_id')
                    ->leftJoin('tbl_data_outlet as o', 'fo.id_outlet', '=', 'o.id_outlet')
                    ->whereIn('poi.purchase_order_food_id', $poIds)
                    ->select('poi.purchase_order_food_id', 'fo.order_number', 'o.nama_outlet')
                    ->distinct()
                    ->get();
                
                foreach ($allRoData as $ro) {
                    if (!isset($roDataMap[$ro->purchase_order_food_id])) {
                        $roDataMap[$ro->purchase_order_food_id] = [
                            'order_numbers' => [],
                            'outlets' => []
                        ];
                    }
                    if ($ro->order_number) {
                        $roDataMap[$ro->purchase_order_food_id]['order_numbers'][] = $ro->order_number;
                    }
                    if ($ro->nama_outlet) {
                        $roDataMap[$ro->purchase_order_food_id]['outlets'][] = $ro->nama_outlet;
                    }
                }
                
                // Remove duplicates
                foreach ($roDataMap as $poId => $data) {
                    $roDataMap[$poId]['order_numbers'] = array_unique($data['order_numbers']);
                    $roDataMap[$poId]['outlets'] = array_unique($data['outlets']);
                }
            } catch (\Exception $e) {
                \Log::error('Error batch query RO data', [
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString()
                ]);
            }
        }
        
        // Batch query RetailFood and RetailWarehouseFood (for old data backward compatibility)
        $retailFoodIds = $contraBons->getCollection()
            ->filter(function($cb) {
                return $cb->source_type === 'retail_food' && $cb->source_id;
            })
            ->pluck('source_id')
            ->unique()
            ->values()
            ->toArray();
        
        $retailFoodsMap = [];
        if (!empty($retailFoodIds)) {
            try {
                $retailFoods = \App\Models\RetailFood::with('outlet')
                    ->whereIn('id', $retailFoodIds)
                    ->get();
                
                foreach ($retailFoods as $rf) {
                    $retailFoodsMap[$rf->id] = $rf;
                }
            } catch (\Exception $e) {
                \Log::error('Error batch query RetailFood', [
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString()
                ]);
            }
        }
        
        $warehouseRetailFoodIds = $contraBons->getCollection()
            ->filter(function($cb) {
                return $cb->source_type === 'warehouse_retail_food' && $cb->source_id;
            })
            ->pluck('source_id')
            ->unique()
            ->values()
            ->toArray();
        
        $warehouseRetailFoodsMap = [];
        if (!empty($warehouseRetailFoodIds)) {
            try {
                $warehouseRetailFoods = \App\Models\RetailWarehouseFood::with(['warehouse', 'warehouseDivision'])
                    ->whereIn('id', $warehouseRetailFoodIds)
                    ->get();
                
                foreach ($warehouseRetailFoods as $wrf) {
                    $warehouseRetailFoodsMap[$wrf->id] = $wrf;
                }
            } catch (\Exception $e) {
                \Log::error('Error batch query RetailWarehouseFood', [
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString()
                ]);
            }
        }
        
        // Transform data to include source information (using batch query results)
        $contraBons->getCollection()->transform(function ($contraBon) use (
            $sourcesMap, 
            $purchaseOrdersMap, 
            $grNumbersMap, 
            $grIdsFromSources, 
            $prNumbersMap, 
            $roDataMap, 
            $retailFoodsMap, 
            $warehouseRetailFoodsMap,
            $suppliersMap,
            $creatorsMap
        ) {
            // Attach supplier and creator for backward compatibility
            if ($contraBon->supplier_id && isset($suppliersMap[$contraBon->supplier_id])) {
                $contraBon->supplier = $suppliersMap[$contraBon->supplier_id];
            }
            
            if ($contraBon->created_by && isset($creatorsMap[$contraBon->created_by])) {
                $contraBon->creator = $creatorsMap[$contraBon->created_by];
            }
            
            // Attach sources from map
            if (isset($sourcesMap[$contraBon->id]) && $sourcesMap[$contraBon->id]->isNotEmpty()) {
                $contraBon->sources = $sourcesMap[$contraBon->id];
            } else {
                $contraBon->sources = collect([]);
            }
            
            // Attach purchaseOrder for backward compatibility (old data)
            if ($contraBon->po_id && isset($purchaseOrdersMap[$contraBon->po_id])) {
                $contraBon->purchaseOrder = $purchaseOrdersMap[$contraBon->po_id];
            }
            
            // Handle multiple sources (new) or single source (old data - backward compatibility)
            if ($contraBon->sources && $contraBon->sources->count() > 0) {
                // New data: multiple sources
                $sourceNumbers = [];
                $sourceOutlets = [];
                $sourceTypeDisplays = [];
                
                // Add GR numbers from batch query (items)
                if (isset($grNumbersMap[$contraBon->id])) {
                    $sourceNumbers = array_merge($sourceNumbers, $grNumbersMap[$contraBon->id]);
                }
                
                // Add GR numbers from batch query (sources gr_id)
                if (isset($grIdsFromSources[$contraBon->id])) {
                    $sourceNumbers = array_merge($sourceNumbers, $grIdsFromSources[$contraBon->id]);
                }
                
                foreach ($contraBon->sources as $source) {
                    if ($source->source_type === 'purchase_order' && $source->purchaseOrder) {
                        $po = $source->purchaseOrder;
                        
                        // Get source information based on PO source_type (using batch query results)
                        if ($po->source_type === 'pr_foods' || !$po->source_type) {
                            if (isset($prNumbersMap[$po->id])) {
                                $sourceNumbers = array_merge($sourceNumbers, $prNumbersMap[$po->id]);
                            }
                            $sourceTypeDisplays[] = 'PR Foods';
                        } elseif ($po->source_type === 'ro_supplier') {
                            if (isset($roDataMap[$po->id])) {
                                $sourceNumbers = array_merge($sourceNumbers, $roDataMap[$po->id]['order_numbers']);
                                $sourceOutlets = array_merge($sourceOutlets, $roDataMap[$po->id]['outlets']);
                            }
                            $sourceTypeDisplays[] = 'RO Supplier';
                        }
                    } elseif ($source->source_type === 'retail_food' && $source->retailFood) {
                        $retailFood = $source->retailFood;
                        $sourceNumbers[] = $retailFood->retail_number ?? '';
                        $sourceOutlets[] = $retailFood->outlet ? $retailFood->outlet->nama_outlet : '';
                        $sourceTypeDisplays[] = 'Retail Food';
                    } elseif ($source->source_type === 'warehouse_retail_food' && $source->warehouseRetailFood) {
                        $warehouseRetailFood = $source->warehouseRetailFood;
                        $sourceNumbers[] = $warehouseRetailFood->retail_number ?? '';
                        $warehouseName = $warehouseRetailFood->warehouse ? $warehouseRetailFood->warehouse->name : '';
                        $divisionName = $warehouseRetailFood->warehouseDivision ? $warehouseRetailFood->warehouseDivision->name : '';
                        $sourceOutlets[] = $warehouseName . ($divisionName ? ' - ' . $divisionName : '');
                        $sourceTypeDisplays[] = 'Warehouse Retail Food';
                    } elseif ($source->source_type === 'retail_non_food' && $source->retailNonFood) {
                        $retailNonFood = $source->retailNonFood;
                        $sourceNumbers[] = $retailNonFood->retail_number ?? '';
                        $sourceOutlets[] = $retailNonFood->outlet ? $retailNonFood->outlet->nama_outlet : '';
                        $sourceTypeDisplays[] = 'Retail Non Food';
                    }
                }
                
                $contraBon->source_numbers = array_unique(array_filter($sourceNumbers));
                $contraBon->source_outlets = array_unique(array_filter($sourceOutlets));
                $contraBon->source_type_display = implode(', ', array_unique($sourceTypeDisplays)) ?: 'Multiple Sources';
                $contraBon->source_types = array_unique($sourceTypeDisplays); // Array untuk badge
            } elseif ($contraBon->source_type === 'purchase_order' && $contraBon->po_id) {
                // Old data: single source (backward compatibility)
                $po = isset($purchaseOrdersMap[$contraBon->po_id]) ? $purchaseOrdersMap[$contraBon->po_id] : null;
                
                if (!$po) {
                    $contraBon->source_numbers = [];
                    $contraBon->source_outlets = [];
                    $contraBon->source_type_display = 'Unknown';
                    $contraBon->source_types = ['Unknown'];
                    return $contraBon;
                }
                
                $sourceNumbers = [];
                
                // Add GR numbers from batch query (items)
                if (isset($grNumbersMap[$contraBon->id])) {
                    $sourceNumbers = array_merge($sourceNumbers, $grNumbersMap[$contraBon->id]);
                }
                
                // Get source information based on PO source_type (using batch query results)
                if ($po->source_type === 'pr_foods' || !$po->source_type) {
                    // For PR Foods, get PR numbers from batch query
                    if (isset($prNumbersMap[$po->id])) {
                        $sourceNumbers = array_merge($sourceNumbers, $prNumbersMap[$po->id]);
                    }
                    
                    $contraBon->source_numbers = array_unique(array_filter($sourceNumbers));
                    $contraBon->source_outlets = []; // PR Foods tidak punya outlet
                    $contraBon->source_type_display = 'PR Foods';
                    $contraBon->source_types = ['PR Foods'];
                } elseif ($po->source_type === 'ro_supplier') {
                    // Get RO Supplier numbers and outlet names from batch query
                    if (isset($roDataMap[$po->id])) {
                        $sourceNumbers = array_merge($sourceNumbers, $roDataMap[$po->id]['order_numbers']);
                        $contraBon->source_outlets = $roDataMap[$po->id]['outlets'];
                    }
                    
                    $contraBon->source_numbers = array_unique(array_filter($sourceNumbers));
                    $contraBon->source_type_display = 'RO Supplier';
                    $contraBon->source_types = ['RO Supplier'];
                } else {
                    $contraBon->source_numbers = array_unique(array_filter($sourceNumbers));
                    $contraBon->source_outlets = [];
                    $contraBon->source_type_display = 'Unknown';
                    $contraBon->source_types = ['Unknown'];
                }
            } elseif ($contraBon->source_type === 'retail_food' && $contraBon->source_id) {
                // Use batch query result
                $retailFood = isset($retailFoodsMap[$contraBon->source_id]) ? $retailFoodsMap[$contraBon->source_id] : null;
                if ($retailFood) {
                    $contraBon->source_numbers = [$retailFood->retail_number ?? ''];
                    $contraBon->source_outlets = [$retailFood->outlet ? $retailFood->outlet->nama_outlet : ''];
                } else {
                    $contraBon->source_numbers = [];
                    $contraBon->source_outlets = [];
                }
                $contraBon->source_type_display = 'Retail Food';
                $contraBon->source_types = ['Retail Food'];
            } elseif ($contraBon->source_type === 'warehouse_retail_food' && $contraBon->source_id) {
                // Use batch query result
                $warehouseRetailFood = isset($warehouseRetailFoodsMap[$contraBon->source_id]) ? $warehouseRetailFoodsMap[$contraBon->source_id] : null;
                if ($warehouseRetailFood) {
                    $contraBon->source_numbers = [$warehouseRetailFood->retail_number ?? ''];
                    $warehouseName = $warehouseRetailFood->warehouse ? $warehouseRetailFood->warehouse->name : '';
                    $divisionName = $warehouseRetailFood->warehouseDivision ? $warehouseRetailFood->warehouseDivision->name : '';
                    $contraBon->source_outlets = [$warehouseName . ($divisionName ? ' - ' . $divisionName : '')];
                } else {
                    $contraBon->source_numbers = [];
                    $contraBon->source_outlets = [];
                }
                $contraBon->source_type_display = 'Warehouse Retail Food';
                $contraBon->source_types = ['Warehouse Retail Food'];
            } else {
                $contraBon->source_numbers = [];
                $contraBon->source_outlets = [];
                $contraBon->source_type_display = 'Unknown';
                $contraBon->source_types = ['Unknown'];
            }
            
            return $contraBon;
        });
        
        return inertia('ContraBon/Index', [
            'contraBons' => $contraBons,
            'filters' => $request->only(['search', 'status', 'date_from', 'date_to', 'per_page']),
            'dataLoaded' => true // Set true if data is actually loaded
        ]);
    }

    public function apiIndex(Request $request)
    {
        $search = $request->input('search');
        $status = $request->input('status');
        $dateFrom = $request->input('date_from');
        $dateTo = $request->input('date_to');
        $perPage = (int) $request->input('per_page', 20);

        $query = ContraBon::query()
            ->leftJoin('suppliers as s', 'food_contra_bons.supplier_id', '=', 's.id')
            ->leftJoin('users as u', 'food_contra_bons.created_by', '=', 'u.id')
            ->leftJoin('purchase_order_foods as po', 'food_contra_bons.po_id', '=', 'po.id')
            ->leftJoin('retail_food as rf', function($join) {
                $join->on('food_contra_bons.source_id', '=', 'rf.id')
                     ->where('food_contra_bons.source_type', '=', 'retail_food');
            })
            ->select(
                'food_contra_bons.*',
                's.name as supplier_name',
                'u.nama_lengkap as creator_name',
                'po.number as po_number',
                'rf.retail_number as retail_food_number'
            )
            ->distinct()
            ->orderByDesc('food_contra_bons.created_at');

        if ($search) {
            $query->where(function($q) use ($search) {
                $q->where('food_contra_bons.number', 'like', "%$search%")
                  ->orWhere('food_contra_bons.supplier_invoice_number', 'like', "%$search%")
                  ->orWhere('s.name', 'like', "%$search%")
                  ->orWhere('po.number', 'like', "%$search%")
                  ->orWhere('rf.retail_number', 'like', "%$search%")
                  ->orWhere('food_contra_bons.total_amount', 'like', "%$search%")
                  ->orWhere('food_contra_bons.status', 'like', "%$search%")
                  ->orWhere('u.nama_lengkap', 'like', "%$search%");
            });
        }

        if ($status) {
            $query->where('food_contra_bons.status', $status);
        }
        if ($dateFrom) {
            $query->whereDate('food_contra_bons.date', '>=', $dateFrom);
        }
        if ($dateTo) {
            $query->whereDate('food_contra_bons.date', '<=', $dateTo);
        }

        $contraBons = $query->paginate($perPage)->withQueryString();

        $contraBonIds = $contraBons->getCollection()->pluck('id')->toArray();
        $supplierIds = $contraBons->getCollection()->pluck('supplier_id')->filter()->unique()->values()->toArray();
        $creatorIds = $contraBons->getCollection()->pluck('created_by')->filter()->unique()->values()->toArray();
        $poIds = $contraBons->getCollection()->pluck('po_id')->filter()->unique()->values()->toArray();

        $suppliersMap = [];
        if (!empty($supplierIds)) {
            foreach (\App\Models\Supplier::whereIn('id', $supplierIds)->get() as $supplier) {
                $suppliersMap[$supplier->id] = $supplier;
            }
        }

        $creatorsMap = [];
        if (!empty($creatorIds)) {
            foreach (\App\Models\User::whereIn('id', $creatorIds)->get() as $creator) {
                $creatorsMap[$creator->id] = $creator;
            }
        }

        $sourcesMap = [];
        if (!empty($contraBonIds)) {
            $sources = ContraBonSource::with([
                'purchaseOrder',
                'retailFood.outlet',
                'warehouseRetailFood.warehouse',
                'warehouseRetailFood.warehouseDivision',
                'retailNonFood.outlet'
            ])
                ->whereIn('contra_bon_id', $contraBonIds)
                ->get();

            foreach ($sources as $source) {
                if (!isset($sourcesMap[$source->contra_bon_id])) {
                    $sourcesMap[$source->contra_bon_id] = collect([]);
                }
                $sourcesMap[$source->contra_bon_id]->push($source);
            }
        }

        $purchaseOrdersMap = [];
        if (!empty($poIds)) {
            foreach (PurchaseOrderFood::whereIn('id', $poIds)->get() as $po) {
                $purchaseOrdersMap[$po->id] = $po;
            }
        }

        $grNumbersMap = [];
        if (!empty($contraBonIds)) {
            try {
                $allGrNumbers = DB::table('food_contra_bon_items as cbi')
                    ->join('food_good_receive_items as gri', 'cbi.gr_item_id', '=', 'gri.id')
                    ->join('food_good_receives as gr', 'gri.good_receive_id', '=', 'gr.id')
                    ->whereIn('cbi.contra_bon_id', $contraBonIds)
                    ->whereNotNull('cbi.gr_item_id')
                    ->select('cbi.contra_bon_id', 'gr.gr_number')
                    ->distinct()
                    ->get();

                foreach ($allGrNumbers as $gr) {
                    if (!isset($grNumbersMap[$gr->contra_bon_id])) {
                        $grNumbersMap[$gr->contra_bon_id] = [];
                    }
                    $grNumbersMap[$gr->contra_bon_id][] = $gr->gr_number;
                }
            } catch (\Exception $e) {
                \Log::error('Error batch query GR numbers from items (apiIndex)', ['error' => $e->getMessage()]);
            }
        }

        $grIdsFromSources = [];
        if (!empty($contraBonIds)) {
            try {
                $sourcesWithGr = DB::table('food_contra_bon_sources')
                    ->whereIn('contra_bon_id', $contraBonIds)
                    ->whereNotNull('gr_id')
                    ->select('contra_bon_id', 'gr_id')
                    ->get();

                $grIds = $sourcesWithGr->pluck('gr_id')->unique()->filter()->toArray();
                if (!empty($grIds)) {
                    $grNumbersFromSources = DB::table('food_good_receives')
                        ->whereIn('id', $grIds)
                        ->select('id', 'gr_number')
                        ->get();

                    $grNumbersById = [];
                    foreach ($grNumbersFromSources as $gr) {
                        $grNumbersById[$gr->id] = $gr->gr_number;
                    }

                    foreach ($sourcesWithGr as $source) {
                        if (!isset($grIdsFromSources[$source->contra_bon_id])) {
                            $grIdsFromSources[$source->contra_bon_id] = [];
                        }
                        if (isset($grNumbersById[$source->gr_id])) {
                            $grIdsFromSources[$source->contra_bon_id][] = $grNumbersById[$source->gr_id];
                        }
                    }
                }
            } catch (\Exception $e) {
                \Log::error('Error batch query GR numbers from sources (apiIndex)', ['error' => $e->getMessage()]);
            }
        }

        $prNumbersMap = [];
        if (!empty($poIds)) {
            try {
                $allPrNumbers = DB::table('pr_foods as pr')
                    ->join('pr_food_items as pri', 'pr.id', '=', 'pri.pr_food_id')
                    ->join('purchase_order_food_items as poi', 'pri.id', '=', 'poi.pr_food_item_id')
                    ->whereIn('poi.purchase_order_food_id', $poIds)
                    ->select('poi.purchase_order_food_id', 'pr.pr_number')
                    ->distinct()
                    ->get();

                foreach ($allPrNumbers as $pr) {
                    if (!isset($prNumbersMap[$pr->purchase_order_food_id])) {
                        $prNumbersMap[$pr->purchase_order_food_id] = [];
                    }
                    $prNumbersMap[$pr->purchase_order_food_id][] = $pr->pr_number;
                }
            } catch (\Exception $e) {
                \Log::error('Error batch query PR numbers (apiIndex)', ['error' => $e->getMessage()]);
            }
        }

        $roDataMap = [];
        if (!empty($poIds)) {
            try {
                $allRoData = DB::table('food_floor_orders as fo')
                    ->join('purchase_order_food_items as poi', 'fo.id', '=', 'poi.ro_id')
                    ->leftJoin('tbl_data_outlet as o', 'fo.id_outlet', '=', 'o.id_outlet')
                    ->whereIn('poi.purchase_order_food_id', $poIds)
                    ->select('poi.purchase_order_food_id', 'fo.order_number', 'o.nama_outlet')
                    ->distinct()
                    ->get();

                foreach ($allRoData as $ro) {
                    if (!isset($roDataMap[$ro->purchase_order_food_id])) {
                        $roDataMap[$ro->purchase_order_food_id] = [
                            'order_numbers' => [],
                            'outlets' => []
                        ];
                    }
                    if ($ro->order_number) {
                        $roDataMap[$ro->purchase_order_food_id]['order_numbers'][] = $ro->order_number;
                    }
                    if ($ro->nama_outlet) {
                        $roDataMap[$ro->purchase_order_food_id]['outlets'][] = $ro->nama_outlet;
                    }
                }

                foreach ($roDataMap as $poIdKey => $data) {
                    $roDataMap[$poIdKey]['order_numbers'] = array_unique($data['order_numbers']);
                    $roDataMap[$poIdKey]['outlets'] = array_unique($data['outlets']);
                }
            } catch (\Exception $e) {
                \Log::error('Error batch query RO data (apiIndex)', ['error' => $e->getMessage()]);
            }
        }

        $retailFoodIds = $contraBons->getCollection()
            ->filter(function($cb) {
                return $cb->source_type === 'retail_food' && $cb->source_id;
            })
            ->pluck('source_id')
            ->unique()
            ->values()
            ->toArray();

        $retailFoodsMap = [];
        if (!empty($retailFoodIds)) {
            try {
                $retailFoods = \App\Models\RetailFood::with('outlet')
                    ->whereIn('id', $retailFoodIds)
                    ->get();
                foreach ($retailFoods as $rf) {
                    $retailFoodsMap[$rf->id] = $rf;
                }
            } catch (\Exception $e) {
                \Log::error('Error batch query RetailFood (apiIndex)', ['error' => $e->getMessage()]);
            }
        }

        $warehouseRetailFoodIds = $contraBons->getCollection()
            ->filter(function($cb) {
                return $cb->source_type === 'warehouse_retail_food' && $cb->source_id;
            })
            ->pluck('source_id')
            ->unique()
            ->values()
            ->toArray();

        $warehouseRetailFoodsMap = [];
        if (!empty($warehouseRetailFoodIds)) {
            try {
                $warehouseRetailFoods = \App\Models\RetailWarehouseFood::with(['warehouse', 'warehouseDivision'])
                    ->whereIn('id', $warehouseRetailFoodIds)
                    ->get();
                foreach ($warehouseRetailFoods as $wrf) {
                    $warehouseRetailFoodsMap[$wrf->id] = $wrf;
                }
            } catch (\Exception $e) {
                \Log::error('Error batch query RetailWarehouseFood (apiIndex)', ['error' => $e->getMessage()]);
            }
        }

        $contraBons->getCollection()->transform(function ($contraBon) use (
            $sourcesMap,
            $purchaseOrdersMap,
            $grNumbersMap,
            $grIdsFromSources,
            $prNumbersMap,
            $roDataMap,
            $retailFoodsMap,
            $warehouseRetailFoodsMap,
            $suppliersMap,
            $creatorsMap
        ) {
            if ($contraBon->supplier_id && isset($suppliersMap[$contraBon->supplier_id])) {
                $contraBon->supplier = $suppliersMap[$contraBon->supplier_id];
            }
            if ($contraBon->created_by && isset($creatorsMap[$contraBon->created_by])) {
                $contraBon->creator = $creatorsMap[$contraBon->created_by];
            }
            $contraBon->sources = isset($sourcesMap[$contraBon->id]) && $sourcesMap[$contraBon->id]->isNotEmpty()
                ? $sourcesMap[$contraBon->id]
                : collect([]);

            if ($contraBon->po_id && isset($purchaseOrdersMap[$contraBon->po_id])) {
                $contraBon->purchaseOrder = $purchaseOrdersMap[$contraBon->po_id];
            }

            if ($contraBon->sources && $contraBon->sources->count() > 0) {
                $sourceNumbers = [];
                $sourceOutlets = [];
                $sourceTypeDisplays = [];

                if (isset($grNumbersMap[$contraBon->id])) {
                    $sourceNumbers = array_merge($sourceNumbers, $grNumbersMap[$contraBon->id]);
                }
                if (isset($grIdsFromSources[$contraBon->id])) {
                    $sourceNumbers = array_merge($sourceNumbers, $grIdsFromSources[$contraBon->id]);
                }

                foreach ($contraBon->sources as $source) {
                    if ($source->source_type === 'purchase_order' && $source->purchaseOrder) {
                        $po = $source->purchaseOrder;
                        if ($po->source_type === 'pr_foods' || !$po->source_type) {
                            if (isset($prNumbersMap[$po->id])) {
                                $sourceNumbers = array_merge($sourceNumbers, $prNumbersMap[$po->id]);
                            }
                            $sourceTypeDisplays[] = 'PR Foods';
                        } elseif ($po->source_type === 'ro_supplier') {
                            if (isset($roDataMap[$po->id])) {
                                $sourceNumbers = array_merge($sourceNumbers, $roDataMap[$po->id]['order_numbers']);
                                $sourceOutlets = array_merge($sourceOutlets, $roDataMap[$po->id]['outlets']);
                            }
                            $sourceTypeDisplays[] = 'RO Supplier';
                        }
                    } elseif ($source->source_type === 'retail_food' && $source->retailFood) {
                        $sourceNumbers[] = $source->retailFood->retail_number ?? '';
                        $sourceOutlets[] = $source->retailFood->outlet ? $source->retailFood->outlet->nama_outlet : '';
                        $sourceTypeDisplays[] = 'Retail Food';
                    } elseif ($source->source_type === 'warehouse_retail_food' && $source->warehouseRetailFood) {
                        $sourceNumbers[] = $source->warehouseRetailFood->retail_number ?? '';
                        $warehouseName = $source->warehouseRetailFood->warehouse ? $source->warehouseRetailFood->warehouse->name : '';
                        $divisionName = $source->warehouseRetailFood->warehouseDivision ? $source->warehouseRetailFood->warehouseDivision->name : '';
                        $sourceOutlets[] = $warehouseName . ($divisionName ? ' - ' . $divisionName : '');
                        $sourceTypeDisplays[] = 'Warehouse Retail Food';
                    } elseif ($source->source_type === 'retail_non_food' && $source->retailNonFood) {
                        $sourceNumbers[] = $source->retailNonFood->retail_number ?? '';
                        $sourceOutlets[] = $source->retailNonFood->outlet ? $source->retailNonFood->outlet->nama_outlet : '';
                        $sourceTypeDisplays[] = 'Retail Non Food';
                    }
                }

                $contraBon->source_numbers = array_values(array_unique(array_filter($sourceNumbers)));
                $contraBon->source_outlets = array_values(array_unique(array_filter($sourceOutlets)));
                $contraBon->source_type_display = implode(', ', array_unique($sourceTypeDisplays)) ?: 'Multiple Sources';
                $contraBon->source_types = array_values(array_unique($sourceTypeDisplays));
            } elseif ($contraBon->source_type === 'purchase_order' && $contraBon->po_id) {
                $po = $purchaseOrdersMap[$contraBon->po_id] ?? null;

                if (!$po) {
                    $contraBon->source_numbers = [];
                    $contraBon->source_outlets = [];
                    $contraBon->source_type_display = 'Unknown';
                    $contraBon->source_types = ['Unknown'];
                    return $contraBon;
                }

                $sourceNumbers = [];
                if (isset($grNumbersMap[$contraBon->id])) {
                    $sourceNumbers = array_merge($sourceNumbers, $grNumbersMap[$contraBon->id]);
                }

                if ($po->source_type === 'pr_foods' || !$po->source_type) {
                    if (isset($prNumbersMap[$po->id])) {
                        $sourceNumbers = array_merge($sourceNumbers, $prNumbersMap[$po->id]);
                    }
                    $contraBon->source_numbers = array_values(array_unique(array_filter($sourceNumbers)));
                    $contraBon->source_outlets = [];
                    $contraBon->source_type_display = 'PR Foods';
                    $contraBon->source_types = ['PR Foods'];
                } elseif ($po->source_type === 'ro_supplier') {
                    if (isset($roDataMap[$po->id])) {
                        $sourceNumbers = array_merge($sourceNumbers, $roDataMap[$po->id]['order_numbers']);
                        $contraBon->source_outlets = $roDataMap[$po->id]['outlets'];
                    }
                    $contraBon->source_numbers = array_values(array_unique(array_filter($sourceNumbers)));
                    $contraBon->source_type_display = 'RO Supplier';
                    $contraBon->source_types = ['RO Supplier'];
                } else {
                    $contraBon->source_numbers = array_values(array_unique(array_filter($sourceNumbers)));
                    $contraBon->source_outlets = [];
                    $contraBon->source_type_display = 'Unknown';
                    $contraBon->source_types = ['Unknown'];
                }
            } elseif ($contraBon->source_type === 'retail_food' && $contraBon->source_id) {
                $retailFood = $retailFoodsMap[$contraBon->source_id] ?? null;
                $contraBon->source_numbers = $retailFood ? [$retailFood->retail_number ?? ''] : [];
                $contraBon->source_outlets = $retailFood ? [$retailFood->outlet ? $retailFood->outlet->nama_outlet : ''] : [];
                $contraBon->source_type_display = 'Retail Food';
                $contraBon->source_types = ['Retail Food'];
            } elseif ($contraBon->source_type === 'warehouse_retail_food' && $contraBon->source_id) {
                $warehouseRetailFood = $warehouseRetailFoodsMap[$contraBon->source_id] ?? null;
                if ($warehouseRetailFood) {
                    $warehouseName = $warehouseRetailFood->warehouse ? $warehouseRetailFood->warehouse->name : '';
                    $divisionName = $warehouseRetailFood->warehouseDivision ? $warehouseRetailFood->warehouseDivision->name : '';
                    $contraBon->source_numbers = [$warehouseRetailFood->retail_number ?? ''];
                    $contraBon->source_outlets = [$warehouseName . ($divisionName ? ' - ' . $divisionName : '')];
                } else {
                    $contraBon->source_numbers = [];
                    $contraBon->source_outlets = [];
                }
                $contraBon->source_type_display = 'Warehouse Retail Food';
                $contraBon->source_types = ['Warehouse Retail Food'];
            } elseif ($contraBon->source_type === 'retail_non_food' && $contraBon->source_id) {
                $retailNonFood = \App\Models\RetailNonFood::with('outlet')->find($contraBon->source_id);
                $contraBon->source_numbers = $retailNonFood ? [$retailNonFood->retail_number ?? ''] : [];
                $contraBon->source_outlets = $retailNonFood ? [$retailNonFood->outlet ? $retailNonFood->outlet->nama_outlet : ''] : [];
                $contraBon->source_type_display = 'Retail Non Food';
                $contraBon->source_types = ['Retail Non Food'];
            } else {
                $contraBon->source_numbers = [];
                $contraBon->source_outlets = [];
                $contraBon->source_type_display = 'Unknown';
                $contraBon->source_types = ['Unknown'];
            }

            return $contraBon;
        });

        return response()->json([
            'success' => true,
            'data' => $contraBons->items(),
            'current_page' => $contraBons->currentPage(),
            'last_page' => $contraBons->lastPage(),
            'per_page' => $contraBons->perPage(),
            'total' => $contraBons->total(),
        ]);
    }

    public function create(Request $request)
    {
        // Get filter parameters
        $supplierId = $request->input('supplier_id');
        $dateFrom = $request->input('date_from');
        $dateTo = $request->input('date_to');

        // Get available Retail Non Food with payment_method = contra_bon that don't have contra bon yet
        $retailNonFoodQuery = DB::table('retail_non_food as rnf')
            ->leftJoin('suppliers as s', 'rnf.supplier_id', '=', 's.id')
            ->leftJoin('tbl_data_outlet as o', 'rnf.outlet_id', '=', 'o.id_outlet')
            ->leftJoin('purchase_requisition_categories as prc', 'rnf.category_budget_id', '=', 'prc.id')
            ->where('rnf.payment_method', 'contra_bon')
            ->where('rnf.status', 'approved')
            ->whereNull('rnf.deleted_at')
            ->select(
                'rnf.id',
                'rnf.retail_number',
                'rnf.transaction_date',
                'rnf.total_amount',
                'rnf.supplier_id',
                'rnf.outlet_id',
                'rnf.notes',
                'rnf.category_budget_id',
                's.name as supplier_name',
                'o.nama_outlet as outlet_name',
                'prc.name as category_name'
            );

        // Apply filters
        if ($supplierId) {
            $retailNonFoodQuery->where('rnf.supplier_id', $supplierId);
        }
        if ($dateFrom) {
            $retailNonFoodQuery->whereDate('rnf.transaction_date', '>=', $dateFrom);
        }
        if ($dateTo) {
            $retailNonFoodQuery->whereDate('rnf.transaction_date', '<=', $dateTo);
        }

        $allRetailNonFoods = $retailNonFoodQuery->orderBy('rnf.transaction_date', 'desc')
            ->limit(100)
            ->get();

        // PERFORMANCE OPTIMIZATION: Batch query untuk cek contra bon sources
        // Kumpulkan semua retail_non_food IDs
        $retailNonFoodIds = $allRetailNonFoods->pluck('id')->toArray();
        
        // Batch query sekali untuk semua retail_non_food yang sudah punya contra bon
        $hasContraBonIds = [];
        if (!empty($retailNonFoodIds)) {
            try {
                $hasContraBonIds = DB::table('food_contra_bon_sources')
                    ->where('source_type', 'retail_non_food')
                    ->whereIn('source_id', $retailNonFoodIds)
                    ->pluck('source_id')
                    ->toArray();
            } catch (\Exception $e) {
                \Log::error('Error batch query contra bon sources', [
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString()
                ]);
            }
        }
        
        // Convert ke Set untuk O(1) lookup
        $hasContraBonSet = array_flip($hasContraBonIds);
        
        // Filter Retail Non Food that don't have contra bon yet (tanpa query di loop)
        $availableRetailNonFoods = $allRetailNonFoods->filter(function($rnf) use ($hasContraBonSet) {
            // Cek di Set (O(1)) instead of query (O(n))
            return !isset($hasContraBonSet[$rnf->id]);
        })->values();

        // Get suppliers for filter dropdown
        $suppliers = DB::table('suppliers')
            ->where('status', 'active')
            ->select('id', 'name')
            ->orderBy('name')
            ->get();

        $outlets = DB::table('tbl_data_outlet')
            ->where('status', 'A')
            ->where('is_outlet', 1)
            ->select('id_outlet as id', 'nama_outlet as name')
            ->orderBy('nama_outlet')
            ->get();

        $warehouses = DB::table('warehouses')
            ->select('id', 'name')
            ->orderBy('name')
            ->get();

        return inertia('ContraBon/Form', [
            'availableRetailNonFoods' => $availableRetailNonFoods,
            'suppliers' => $suppliers,
            'outlets' => $outlets,
            'warehouses' => $warehouses,
            'filters' => $request->only(['supplier_id', 'date_from', 'date_to'])
        ]);
    }

    public function store(Request $request)
    {
        $sourceType = $request->input('source_type', 'purchase_order');
        
        // Debug: Log source_type untuk memastikan deteksi benar
        \Log::info('Contra Bon store - source_type detection', [
            'source_type' => $sourceType,
            'source_type_raw' => $request->input('source_type'),
            'po_id' => $request->input('po_id'),
            'gr_id' => $request->input('gr_id'),
            'source_id' => $request->input('source_id'),
        ]);
        
        $rules = [
            'date' => 'required|date',
            'items' => 'required|array',
            'items.*.quantity' => 'required|numeric|min:0',
            'items.*.price' => 'required|numeric|min:0',
            'notes' => 'nullable|string',
            'image' => 'nullable|image|max:2048',
            'supplier_invoice_number' => 'nullable|string|max:100',
            'supplier_invoice_date' => 'nullable|date',
            'source_type' => 'nullable|in:purchase_order,retail_food,warehouse_retail_food,retail_non_food',
        ];
        
        // Conditional validation based on source_type
        if ($sourceType === 'purchase_order') {
            $rules['po_id'] = 'required|exists:purchase_order_foods,id';
            $rules['gr_id'] = 'required|exists:food_good_receives,id';
            // Untuk purchase_order, item_id dan unit_id harus ada (bisa dari item atau gr_item_id)
            $rules['items.*.item_id'] = 'nullable|exists:items,id';
            $rules['items.*.unit_id'] = 'nullable|exists:units,id';
            $rules['items.*.gr_item_id'] = 'nullable|exists:food_good_receive_items,id';
        } else {
            // For retail_food, warehouse_retail_food, and retail_non_food:
            // - po_id dan gr_id TIDAK required dan harus null/empty
            // - source_id required
            // - item_id dan unit_id tidak required jika ada item_name dan unit_name
            
            // Pastikan po_id dan gr_id tidak ada atau null untuk non-purchase_order
            // (Tidak perlu validasi required karena akan diabaikan)
            
            $rules['source_id'] = 'required';
            // Item_id dan unit_id tidak required, bisa dicari dari item_name dan unit_name
            // Tapi jika item_id/unit_id ada, harus valid
            $rules['items.*.item_id'] = 'nullable|exists:items,id';
            $rules['items.*.unit_id'] = 'nullable|exists:units,id';
            // Item_name dan unit_name required jika item_id/unit_id tidak ada
            foreach ($request->input('items', []) as $index => $item) {
                $itemId = $item['item_id'] ?? null;
                $unitId = $item['unit_id'] ?? null;
                // Convert string "null" atau empty string menjadi null
                if ($itemId === 'null' || $itemId === '' || $itemId === null) {
                    $rules["items.{$index}.item_name"] = 'required|string';
                }
                if ($unitId === 'null' || $unitId === '' || $unitId === null) {
                    $rules["items.{$index}.unit_name"] = 'required|string';
                }
            }
        }
        
        // Logging untuk debugging validasi
        \Log::info('Contra Bon validation rules', [
            'source_type' => $sourceType,
            'has_po_id_rule' => isset($rules['po_id']),
            'has_gr_id_rule' => isset($rules['gr_id']),
            'has_source_id_rule' => isset($rules['source_id']),
            'rules_keys' => array_keys($rules)
        ]);
        
        try {
            $request->validate($rules);
        } catch (\Illuminate\Validation\ValidationException $e) {
            \Log::error('Contra Bon validation failed', [
                'errors' => $e->errors(),
                'request_data' => $request->except(['image']),
                'source_type' => $sourceType,
                'source_id' => $request->input('source_id')
            ]);
            
            // Return JSON error hanya jika request dari axios/ajax (bukan Inertia)
            // Inertia request akan memiliki header X-Inertia, jadi kita skip JSON response untuk itu
            if (($request->wantsJson() || $request->ajax() || $request->expectsJson()) && !$request->header('X-Inertia')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validasi gagal',
                    'errors' => $e->errors()
                ], 422);
            }
            
            throw $e;
        }

        DB::beginTransaction();
        try {
            // Cegah item retail yang sama dibuatkan Contra Bon lebih dari sekali.
            $this->validateRetailContraBonItems($request);

            $sourceType = $request->input('source_type', 'purchase_order');
            $sourceId = $request->input('source_id');
            $supplierId = null;
            $poId = null;
            $grId = null;

            // Handle different source types
            if ($sourceType === 'purchase_order') {
                $po = PurchaseOrderFood::findOrFail($request->po_id);
                $supplierId = $po->supplier_id;
                $poId = $po->id;
                $grId = $request->input('gr_id');
            } elseif ($sourceType === 'retail_food') {
                // Convert source_id to integer if it's a string
                $sourceIdInt = is_numeric($sourceId) ? (int)$sourceId : $sourceId;
                $retailFood = \App\Models\RetailFood::findOrFail($sourceIdInt);
                $supplierId = $retailFood->supplier_id;
                $poId = null;
                $grId = null;
            } elseif ($sourceType === 'warehouse_retail_food') {
                // Convert source_id to integer if it's a string
                $sourceIdInt = is_numeric($sourceId) ? (int)$sourceId : $sourceId;
                $warehouseRetailFood = \App\Models\RetailWarehouseFood::findOrFail($sourceIdInt);
                $supplierId = $warehouseRetailFood->supplier_id;
                $poId = null;
                $grId = null;
            } elseif ($sourceType === 'retail_non_food') {
                // Convert source_id to integer if it's a string
                $sourceIdInt = is_numeric($sourceId) ? (int)$sourceId : $sourceId;
                $retailNonFood = \App\Models\RetailNonFood::findOrFail($sourceIdInt);
                $supplierId = $retailNonFood->supplier_id;
                $poId = null;
                $grId = null;
            }
            
            // Generate contra bon number
            $dateStr = date('Ymd', strtotime($request->date));
            $countToday = ContraBon::whereDate('date', $request->date)->count();
            $number = 'CB-' . $dateStr . '-' . str_pad($countToday + 1, 4, '0', STR_PAD_LEFT);

            // Calculate total amount with discount item
            $subtotal = collect($request->items)->sum(function ($item) {
                $quantity = floatval($item['quantity'] ?? 0);
                $price = floatval($item['price'] ?? 0);
                $subtotalItem = $quantity * $price;
                
                // Apply discount item
                $discountPercent = floatval($item['discount_percent'] ?? 0);
                $discountAmount = floatval($item['discount_amount'] ?? 0);
                
                if ($discountPercent > 0) {
                    $discount = $subtotalItem * ($discountPercent / 100);
                } else if ($discountAmount > 0) {
                    $discount = $discountAmount;
                } else {
                    $discount = 0;
                }
                
                return $subtotalItem - $discount;
            });
            
            // Apply discount total
            $discountTotalPercent = floatval($request->discount_total_percent ?? 0);
            $discountTotalAmount = floatval($request->discount_total_amount ?? 0);
            
            $discountTotal = 0;
            if ($discountTotalPercent > 0) {
                $discountTotal = $subtotal * ($discountTotalPercent / 100);
            } else if ($discountTotalAmount > 0) {
                $discountTotal = $discountTotalAmount;
            }
            
            $totalAmount = $subtotal - $discountTotal;

            // Handle image upload
            $imagePath = null;
            if ($request->hasFile('image')) {
                $imagePath = $request->file('image')->store('contra_bon_images', 'public');
            }

            // Convert source_id to integer if needed (for retail_food, warehouse_retail_food, and retail_non_food)
            // For purchase_order, source_id should be null because we have po_id and gr_id separately
            $sourceIdForSave = null;
            if ($sourceType === 'retail_food' || $sourceType === 'warehouse_retail_food' || $sourceType === 'retail_non_food') {
                $sourceIdForSave = is_numeric($sourceId) ? (int)$sourceId : $sourceId;
            }
            // For purchase_order, source_id is not needed (we use po_id and gr_id)
            
            // Prepare data for contra bon creation
            $contraBonData = [
                'number' => $number,
                'date' => $request->date,
                'supplier_id' => $supplierId,
                'total_amount' => $totalAmount,
                'discount_total_percent' => $discountTotalPercent,
                'discount_total_amount' => $discountTotalAmount,
                'notes' => $request->notes,
                'image_path' => $imagePath,
                'status' => 'approved',
                'created_by' => Auth::id(),
                'approved_by' => Auth::id(),
                'approved_at' => now(),
                'finance_manager_approved_at' => now(),
                'finance_manager_approved_by' => Auth::id(),
                'supplier_invoice_number' => $request->supplier_invoice_number,
                'supplier_invoice_date' => $request->filled('supplier_invoice_date')
                    ? $request->supplier_invoice_date
                    : null,
                'source_type' => $sourceType,
            ];
            
            // Only include source_id if it's not null (for retail_food and warehouse_retail_food)
            if ($sourceIdForSave !== null) {
                $contraBonData['source_id'] = $sourceIdForSave;
            }
            
            // Only include po_id if it's not null (for purchase_order)
            if ($poId !== null) {
                $contraBonData['po_id'] = $poId;
            }
            
            // Create contra bon
            $contraBon = ContraBon::create($contraBonData);
            
            // Save multiple sources if provided
            $sources = $request->input('sources', []);
            if (empty($sources) && $request->input('source_type')) {
                // Backward compatibility: create source from single source_type and source_id
                // For purchase_order, use po_id as source_id (or null if not available)
                $sourceIdForPivot = null;
                if ($sourceType === 'purchase_order') {
                    // For purchase_order, source_id in pivot table should be po_id
                    $sourceIdForPivot = $poId;
                } else {
                    $sourceIdForPivot = $sourceIdForSave;
                }
                
                $sources = [[
                    'source_type' => $sourceType,
                    'source_id' => $sourceIdForPivot,
                    'po_id' => $poId,
                    'gr_id' => $grId,
                ]];
            }
            
            // Save all sources to pivot table
            foreach ($sources as $source) {
                $sourceTypeForSource = $source['source_type'] ?? $sourceType;
                $sourceIdForSource = $source['source_id'] ?? null;
                
                // Handle string 'undefined' from frontend (FormData converts undefined to string 'undefined')
                if ($sourceIdForSource === 'undefined' || $sourceIdForSource === 'null' || $sourceIdForSource === '') {
                    $sourceIdForSource = null;
                }
                
                // For purchase_order, use po_id as source_id if not provided or invalid
                if ($sourceTypeForSource === 'purchase_order') {
                    if ($sourceIdForSource === null || $sourceIdForSource === '' || $sourceIdForSource === 'null' || $sourceIdForSource === 'undefined') {
                        $sourceIdForSource = $source['po_id'] ?? $poId;
                    }
                }
                
                // Convert source_id to integer if needed
                if ($sourceIdForSource !== null && $sourceIdForSource !== '' && $sourceIdForSource !== 'null' && $sourceIdForSource !== 'undefined') {
                    if (is_numeric($sourceIdForSource)) {
                        $sourceIdForSource = (int)$sourceIdForSource;
                    } else {
                        // If not numeric and not null, log warning and set to null
                        \Log::warning('Invalid source_id value for Contra Bon source', [
                            'contra_bon_id' => $contraBon->id,
                            'source_type' => $sourceTypeForSource,
                            'source_id' => $sourceIdForSource,
                            'po_id' => $source['po_id'] ?? null,
                        ]);
                        // For purchase_order, fallback to po_id
                        if ($sourceTypeForSource === 'purchase_order') {
                            $sourceIdForSource = $source['po_id'] ?? $poId;
                        } else {
                            $sourceIdForSource = null;
                        }
                    }
                } else {
                    $sourceIdForSource = null;
                }
                
                // Final check: for purchase_order, ensure source_id is set to po_id if still null
                if ($sourceTypeForSource === 'purchase_order' && $sourceIdForSource === null) {
                    $sourceIdForSource = $source['po_id'] ?? $poId;
                }
                
                ContraBonSource::create([
                    'contra_bon_id' => $contraBon->id,
                    'source_type' => $sourceTypeForSource,
                    'source_id' => $sourceIdForSource,
                    'po_id' => $source['po_id'] ?? ($sourceTypeForSource === 'purchase_order' ? $poId : null),
                    'gr_id' => $source['gr_id'] ?? ($sourceTypeForSource === 'purchase_order' ? $grId : null),
                ]);
            }
            
            // Create contra bon items
            foreach ($request->items as $item) {
                // Handle string "null" dari FormData (FormData mengkonversi null menjadi string "null")
                // Untuk retail food, item_id dan unit_id bisa null
                $itemId = $item['item_id'] ?? null;
                $unitId = $item['unit_id'] ?? null;
                
                // Convert string "null" atau empty string menjadi null
                // FormData mengkonversi null menjadi string "null"
                $originalItemId = $itemId;
                $originalUnitId = $unitId;
                
                if ($itemId === 'null' || $itemId === '' || $itemId === null || (is_string($itemId) && strtolower(trim($itemId)) === 'null')) {
                    $itemId = null;
                } else {
                    $itemId = is_numeric($itemId) ? (int)$itemId : $itemId;
                }
                
                if ($unitId === 'null' || $unitId === '' || $unitId === null || (is_string($unitId) && strtolower(trim($unitId)) === 'null')) {
                    $unitId = null;
                } else {
                    $unitId = is_numeric($unitId) ? (int)$unitId : $unitId;
                }
                
                // Fix: Jika dari PO-GR dan item_id/unit_id null tapi ada gr_item_id, ambil dari GR item
                // Handle gr_item_id yang mungkin string "null" atau empty
                $grItemId = $item['gr_item_id'] ?? null;
                if ($grItemId === 'null' || $grItemId === '' || $grItemId === null) {
                    $grItemId = null;
                } else {
                    $grItemId = is_numeric($grItemId) ? (int)$grItemId : $grItemId;
                }
                
                if ($sourceType === 'purchase_order' && (!$itemId || !$unitId) && $grItemId) {
                    $grItem = DB::table('food_good_receive_items as gri')
                        ->where('gri.id', $grItemId)
                        ->select('gri.item_id', 'gri.unit_id')
                        ->first();
                    
                    if ($grItem) {
                        if (!$itemId && $grItem->item_id) {
                            $itemId = $grItem->item_id;
                        }
                        if (!$unitId && $grItem->unit_id) {
                            $unitId = $grItem->unit_id;
                        }
                    }
                }
                
                // Jika tidak ada item_id tapi ada item_name, WAJIB cari berdasarkan item_name
                // KECUALI untuk retail_non_food (free text, tidak perlu cari di master items)
                $itemSourceType = $item['source_type'] ?? $sourceType;
                $isRetailNonFood = ($itemSourceType === 'retail_non_food' || $sourceType === 'retail_non_food' || isset($item['retail_non_food_item_id']));
                
                if (!$itemId && isset($item['item_name']) && !empty(trim($item['item_name'])) && !$isRetailNonFood) {
                    $itemName = trim($item['item_name']);
                    
                    // Try exact match first
                    $foundItem = \DB::table('items')->where('name', $itemName)->first();
                    // If not found, try case-insensitive match
                    if (!$foundItem) {
                        $foundItem = \DB::table('items')->whereRaw('LOWER(name) = LOWER(?)', [$itemName])->first();
                    }
                    // If still not found, try partial match (contains)
                    if (!$foundItem) {
                        $foundItem = \DB::table('items')->whereRaw('LOWER(name) LIKE LOWER(?)', ['%' . $itemName . '%'])->first();
                    }
                    if ($foundItem) {
                        $itemId = $foundItem->id;
                    } else {
                        \Log::error('Item not found by name', [
                            'item_name' => $itemName, 
                            'source_type' => $sourceType,
                            'item_source_type' => $item['source_type'] ?? 'none',
                            'all_items_sample' => \DB::table('items')->select('name')->limit(5)->pluck('name')->toArray()
                        ]);
                        throw new \Exception("Item dengan nama '{$itemName}' tidak ditemukan di database. Silakan pastikan item sudah terdaftar di master item.");
                    }
                }
                
                // Untuk retail_non_food, item_id dan unit_id boleh null (free text)
                if ($isRetailNonFood) {
                    $itemId = null;
                    // Unit ID juga boleh null untuk retail_non_food
                }
                
                // Jika tidak ada unit_id tapi ada unit_name, WAJIB cari berdasarkan unit_name
                // KECUALI untuk retail_non_food (free text, tidak perlu cari di master units)
                if (!$unitId && isset($item['unit_name']) && !empty(trim($item['unit_name'])) && !$isRetailNonFood) {
                    $unitName = trim($item['unit_name']);
                    
                    // Try exact match first
                    $foundUnit = \DB::table('units')->where('name', $unitName)->first();
                    // If not found, try case-insensitive match
                    if (!$foundUnit) {
                        $foundUnit = \DB::table('units')->whereRaw('LOWER(name) = LOWER(?)', [$unitName])->first();
                    }
                    // If still not found, try partial match (contains)
                    if (!$foundUnit) {
                        $foundUnit = \DB::table('units')->whereRaw('LOWER(name) LIKE LOWER(?)', ['%' . $unitName . '%'])->first();
                    }
                    if ($foundUnit) {
                        $unitId = $foundUnit->id;
                    } else {
                        \Log::error('Unit not found by name', [
                            'unit_name' => $unitName, 
                            'source_type' => $sourceType,
                            'item_source_type' => $item['source_type'] ?? 'none',
                            'all_units_sample' => \DB::table('units')->select('name')->limit(5)->pluck('name')->toArray()
                        ]);
                        throw new \Exception("Unit dengan nama '{$unitName}' tidak ditemukan di database. Silakan pastikan unit sudah terdaftar di master unit.");
                    }
                }
                
                // Validasi: item_id dan unit_id HARUS terisi
                // KECUALI untuk retail_non_food (free text, item_id dan unit_id boleh null)
                if (!$isRetailNonFood) {
                    if (!$itemId) {
                        throw new \Exception("Item ID tidak boleh kosong. Pastikan item_name terisi dan item sudah terdaftar di master item.");
                    }
                    if (!$unitId) {
                        throw new \Exception("Unit ID tidak boleh kosong. Pastikan unit_name terisi dan unit sudah terdaftar di master unit.");
                    }
                }
                
                // Calculate item total with discount
                $quantity = floatval($item['quantity'] ?? 0);
                $price = floatval($item['price'] ?? 0);
                $subtotalItem = $quantity * $price;
                
                $discountPercent = floatval($item['discount_percent'] ?? 0);
                $discountAmount = floatval($item['discount_amount'] ?? 0);
                
                $discount = 0;
                if ($discountPercent > 0) {
                    $discount = $subtotalItem * ($discountPercent / 100);
                } else if ($discountAmount > 0) {
                    $discount = $discountAmount;
                }
                
                $itemTotal = $subtotalItem - $discount;
                
                // Prepare data for contra bon item
                $contraBonItemData = [
                    'contra_bon_id' => $contraBon->id,
                    'quantity' => $item['quantity'],
                    'price' => $item['price'],
                    'discount_percent' => $discountPercent,
                    'discount_amount' => $discountAmount,
                    'total' => $itemTotal,
                    'notes' => $item['notes'] ?? null
                ];
                
                // Untuk retail_non_food, item_id dan unit_id boleh null (free text)
                // Set null jika retail_non_food, atau set nilai jika ada
                $contraBonItemData['item_id'] = $itemId; // Bisa null untuk retail_non_food
                $contraBonItemData['unit_id'] = $unitId; // Bisa null untuk retail_non_food
                
                // Only include optional fields if they are not null
                $poItemId = $item['po_item_id'] ?? null;
                if ($poItemId !== null && $poItemId !== 'null' && $poItemId !== '') {
                    $contraBonItemData['po_item_id'] = is_numeric($poItemId) ? (int)$poItemId : $poItemId;
                }
                
                $grItemId = $item['gr_item_id'] ?? null;
                if ($grItemId !== null && $grItemId !== 'null' && $grItemId !== '') {
                    $contraBonItemData['gr_item_id'] = is_numeric($grItemId) ? (int)$grItemId : $grItemId;
                }
                
                $retailFoodItemId = $item['retail_food_item_id'] ?? null;
                if ($retailFoodItemId !== null && $retailFoodItemId !== 'null' && $retailFoodItemId !== '') {
                    $contraBonItemData['retail_food_item_id'] = is_numeric($retailFoodItemId) ? (int)$retailFoodItemId : $retailFoodItemId;
                }
                
                $warehouseRetailFoodItemId = $item['warehouse_retail_food_item_id'] ?? null;
                if ($warehouseRetailFoodItemId !== null && $warehouseRetailFoodItemId !== 'null' && $warehouseRetailFoodItemId !== '') {
                    $contraBonItemData['warehouse_retail_food_item_id'] = is_numeric($warehouseRetailFoodItemId) ? (int)$warehouseRetailFoodItemId : $warehouseRetailFoodItemId;
                }
                
                $retailNonFoodItemId = $item['retail_non_food_item_id'] ?? null;
                if ($retailNonFoodItemId !== null && $retailNonFoodItemId !== 'null' && $retailNonFoodItemId !== '') {
                    $contraBonItemData['retail_non_food_item_id'] = is_numeric($retailNonFoodItemId) ? (int)$retailNonFoodItemId : $retailNonFoodItemId;
                }
                
                // Create contra bon item
                ContraBonItem::create($contraBonItemData);
            }

            // Catat pembuatan beserta invoice dan total agar bisa ditelusuri.
            $createdSnapshot = $this->contraBonActivitySnapshot($contraBon->fresh());
            $this->writeActivityLog(
                $request,
                'contra_bon',
                'create',
                'Membuat Contra Bon ' . $contraBon->number
                    . ' invoice ' . ($contraBon->supplier_invoice_number ?: '-')
                    . ' total ' . $this->formatContraBonActivityAmount($contraBon->total_amount),
                null,
                $createdSnapshot
            );

            DB::commit();
            
            // Return JSON response hanya jika request dari axios/ajax (bukan Inertia)
            // Inertia request akan memiliki header X-Inertia, jadi kita skip JSON response untuk itu
            if (($request->wantsJson() || $request->ajax() || $request->expectsJson()) && !$request->header('X-Inertia')) {
                return response()->json([
                    'success' => true,
                    'message' => 'Contra Bon berhasil dibuat',
                    'data' => [
                        'id' => $contraBon->id,
                        'number' => $contraBon->number
                    ]
                ], 200);
            }
            
            return redirect()->route('contra-bons.index')
                ->with('success', 'Contra Bon berhasil dibuat');
        } catch (\Exception $e) {
            DB::rollBack();
            
            \Log::error('Error creating Contra Bon', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'source_type' => $sourceType ?? 'unknown',
                'source_id' => $sourceId ?? 'unknown',
                'request_data' => [
                    'source_type' => $request->input('source_type'),
                    'source_id' => $request->input('source_id'),
                    'items_count' => count($request->input('items', [])),
                ]
            ]);
            
            // Return JSON error hanya jika request dari axios/ajax (bukan Inertia)
            // Inertia request akan memiliki header X-Inertia, jadi kita skip JSON response untuk itu
            if (($request->wantsJson() || $request->ajax() || $request->expectsJson()) && !$request->header('X-Inertia')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Terjadi kesalahan: ' . $e->getMessage(),
                    'error' => $e->getMessage()
                ], 500);
            }
            
            return back()->with('error', 'Terjadi kesalahan: ' . $e->getMessage())
                ->withInput();
        }
    }

    public function show($id)
    {
        $contraBon = ContraBon::with([
            'supplier',
            'purchaseOrder',
            'sources',
            'sources.purchaseOrder',
            'sources.retailFood',
            'sources.warehouseRetailFood',
            'sources.retailNonFood',
            'items.item',
            'items.unit',
            'items.grItem' => function($query) {
                $query->with(['item', 'unit']);
            },
            'creator',
            'approver',
            'financeManager',
            'gmFinance'
        ])->findOrFail($id);

        // Handle multiple sources (new) or single source (old data - backward compatibility)
        if ($contraBon->sources && $contraBon->sources->count() > 0) {
            // New data: multiple sources
            $sourceNumbers = [];
            $sourceOutlets = [];
            $sourceTypeDisplays = [];
            
            foreach ($contraBon->sources as $source) {
                if ($source->source_type === 'purchase_order' && $source->purchaseOrder) {
                    $po = $source->purchaseOrder;
                    
                    // Get PO discount information (use first PO for discount info)
                    if (!$contraBon->po_discount_info) {
                        $contraBon->po_discount_info = [
                            'discount_total_percent' => $po->discount_total_percent ?? 0,
                            'discount_total_amount' => $po->discount_total_amount ?? 0,
                            'subtotal' => $po->subtotal ?? 0,
                            'grand_total' => $po->grand_total ?? 0,
                        ];
                    }
                    
                    // Get source information based on PO source_type
                    if ($po->source_type === 'pr_foods' || !$po->source_type) {
                        $prNumbers = DB::table('pr_foods as pr')
                            ->join('pr_food_items as pri', 'pr.id', '=', 'pri.pr_food_id')
                            ->join('purchase_order_food_items as poi', 'pri.id', '=', 'poi.pr_food_item_id')
                            ->where('poi.purchase_order_food_id', $po->id)
                            ->distinct()
                            ->pluck('pr.pr_number')
                            ->toArray();
                        $sourceNumbers = array_merge($sourceNumbers, $prNumbers);
                        $sourceTypeDisplays[] = 'PR Foods';
                    } elseif ($po->source_type === 'ro_supplier') {
                        $roData = DB::table('food_floor_orders as fo')
                            ->join('purchase_order_food_items as poi', 'fo.id', '=', 'poi.ro_id')
                            ->leftJoin('tbl_data_outlet as o', 'fo.id_outlet', '=', 'o.id_outlet')
                            ->where('poi.purchase_order_food_id', $po->id)
                            ->select('fo.order_number', 'o.nama_outlet')
                            ->distinct()
                            ->get();
                        $sourceNumbers = array_merge($sourceNumbers, $roData->pluck('order_number')->unique()->filter()->toArray());
                        $sourceOutlets = array_merge($sourceOutlets, $roData->pluck('nama_outlet')->unique()->filter()->toArray());
                        $sourceTypeDisplays[] = 'RO Supplier';
                    }
                } elseif ($source->source_type === 'retail_food' && $source->retailFood) {
                    $retailFood = $source->retailFood;
                    $sourceNumbers[] = $retailFood->retail_number ?? '';
                    $sourceOutlets[] = $retailFood->outlet ? $retailFood->outlet->nama_outlet : '';
                    $sourceTypeDisplays[] = 'Retail Food';
                } elseif ($source->source_type === 'warehouse_retail_food' && $source->warehouseRetailFood) {
                    $warehouseRetailFood = $source->warehouseRetailFood;
                    $sourceNumbers[] = $warehouseRetailFood->retail_number ?? '';
                    $warehouseName = $warehouseRetailFood->warehouse ? $warehouseRetailFood->warehouse->name : '';
                    $divisionName = $warehouseRetailFood->warehouseDivision ? $warehouseRetailFood->warehouseDivision->name : '';
                    $sourceOutlets[] = $warehouseName . ($divisionName ? ' - ' . $divisionName : '');
                    $sourceTypeDisplays[] = 'Warehouse Retail Food';
                } elseif ($source->source_type === 'retail_non_food' && $source->retailNonFood) {
                    $retailNonFood = $source->retailNonFood;
                    $sourceNumbers[] = $retailNonFood->retail_number ?? '';
                    $sourceOutlets[] = $retailNonFood->outlet ? $retailNonFood->outlet->nama_outlet : '';
                    $sourceTypeDisplays[] = 'Retail Non Food';
                }
            }
            
            $contraBon->source_numbers = array_unique(array_filter($sourceNumbers));
            $contraBon->source_outlets = array_unique(array_filter($sourceOutlets));
            $contraBon->source_type_display = implode(', ', array_unique($sourceTypeDisplays)) ?: 'Multiple Sources';
            $contraBon->source_types = array_unique($sourceTypeDisplays);
        } elseif ($contraBon->source_type === 'purchase_order' && $contraBon->purchaseOrder) {
            // Old data: single source (backward compatibility)
            $po = $contraBon->purchaseOrder;
            
            // Get PO discount information
            $contraBon->po_discount_info = [
                'discount_total_percent' => $po->discount_total_percent ?? 0,
                'discount_total_amount' => $po->discount_total_amount ?? 0,
                'subtotal' => $po->subtotal ?? 0,
                'grand_total' => $po->grand_total ?? 0,
            ];
            
            // Get source information based on PO source_type
            if ($po->source_type === 'pr_foods' || !$po->source_type) {
                // For PR Foods, get PR numbers
                $prNumbers = DB::table('pr_foods as pr')
                    ->join('pr_food_items as pri', 'pr.id', '=', 'pri.pr_food_id')
                    ->join('purchase_order_food_items as poi', 'pri.id', '=', 'poi.pr_food_item_id')
                    ->where('poi.purchase_order_food_id', $po->id)
                    ->distinct()
                    ->pluck('pr.pr_number')
                    ->toArray();
                
                $contraBon->source_numbers = $prNumbers;
                $contraBon->source_outlets = []; // PR Foods tidak punya outlet
                $contraBon->source_type_display = 'PR Foods';
                $contraBon->source_types = ['PR Foods'];
            } elseif ($po->source_type === 'ro_supplier') {
                // Get RO Supplier numbers and outlet names
                $roData = DB::table('food_floor_orders as fo')
                    ->join('purchase_order_food_items as poi', 'fo.id', '=', 'poi.ro_id')
                    ->leftJoin('tbl_data_outlet as o', 'fo.id_outlet', '=', 'o.id_outlet')
                    ->where('poi.purchase_order_food_id', $po->id)
                    ->select('fo.order_number', 'o.nama_outlet', 'fo.id_outlet')
                    ->distinct()
                    ->get();
                
                
                $contraBon->source_numbers = $roData->pluck('order_number')->unique()->filter()->toArray();
                $contraBon->source_outlets = $roData->pluck('nama_outlet')->unique()->filter()->toArray();
                $contraBon->source_type_display = 'RO Supplier';
                $contraBon->source_types = ['RO Supplier'];
            } else {
                $contraBon->source_numbers = [];
                $contraBon->source_outlets = [];
                $contraBon->source_type_display = 'Unknown';
                $contraBon->source_types = ['Unknown'];
            }
            
            // Add discount info to items and fix missing item/unit from GR
            $contraBon->items->each(function($item) {
                // Fix: Jika item_id atau unit_id null tapi ada gr_item_id, ambil dari GR item
                if ((!$item->item_id || !$item->unit_id) && $item->gr_item_id) {
                    $grItem = DB::table('food_good_receive_items as gri')
                        ->join('items as i', 'gri.item_id', '=', 'i.id')
                        ->join('units as u', 'gri.unit_id', '=', 'u.id')
                        ->where('gri.id', $item->gr_item_id)
                        ->select('i.id as item_id', 'i.name as item_name', 'u.id as unit_id', 'u.name as unit_name')
                        ->first();
                    
                    if ($grItem) {
                        // Set item relationship jika belum ada
                        if (!$item->item_id && $grItem->item_id) {
                            $item->item_id = $grItem->item_id;
                            $item->setRelation('item', \App\Models\Item::find($grItem->item_id));
                        }
                        
                        // Set unit relationship jika belum ada
                        if (!$item->unit_id && $grItem->unit_id) {
                            $item->unit_id = $grItem->unit_id;
                            $item->setRelation('unit', \App\Models\Unit::find($grItem->unit_id));
                        }
                        
                        // Tambahkan item_name dan unit_name sebagai attribute langsung
                        $item->item_name = $grItem->item_name;
                        $item->unit_name = $grItem->unit_name;
                    }
                }
                
                // Pastikan item_name dan unit_name selalu ada (dari relasi jika belum ada)
                if (!$item->item_name) {
                    if ($item->item) {
                        $item->item_name = $item->item->name;
                    } elseif ($item->grItem && $item->grItem->item) {
                        $item->item_name = $item->grItem->item->name;
                    }
                }
                if (!$item->unit_name) {
                    if ($item->unit) {
                        $item->unit_name = $item->unit->name;
                    } elseif ($item->grItem && $item->grItem->unit) {
                        $item->unit_name = $item->grItem->unit->name;
                    }
                }
                
                if ($item->po_item_id) {
                    $poItem = PurchaseOrderFoodItem::find($item->po_item_id);
                    if ($poItem) {
                        $item->discount_percent = $poItem->discount_percent ?? 0;
                        $item->specification = $poItem->specification ?? null;
                        $item->brand = $poItem->brand ?? null;
                        $item->discount_amount = $poItem->discount_amount ?? 0;
                        
                        // Calculate total based on Contra Bon item quantity (not PO item quantity)
                        // Formula: (price * contra_bon_quantity) - (discount proportional to quantity)
                        $contraBonQuantity = $item->quantity ?? 0;
                        $poQuantity = $poItem->quantity ?? 1; // Avoid division by zero
                        $price = $poItem->price ?? 0;
                        
                        // Calculate subtotal for Contra Bon quantity
                        $subtotal = $price * $contraBonQuantity;
                        
                        // Calculate discount proportional to quantity ratio
                        $quantityRatio = $poQuantity > 0 ? ($contraBonQuantity / $poQuantity) : 0;
                        $discount = 0;
                        
                        if ($poItem->discount_percent > 0) {
                            // Discount percent applies to subtotal
                            $discount = $subtotal * ($poItem->discount_percent / 100);
                        } elseif ($poItem->discount_amount > 0) {
                            // Discount amount is proportional to quantity
                            $discount = $poItem->discount_amount * $quantityRatio;
                        }
                        
                        $item->po_item_total = $subtotal - $discount;
                    }
                }
            });
        } elseif ($contraBon->source_type === 'retail_food') {
            $retailFood = \App\Models\RetailFood::find($contraBon->source_id);
            $contraBon->source_numbers = [$retailFood->retail_number ?? ''];
            $contraBon->source_outlets = [$retailFood->outlet ? $retailFood->outlet->nama_outlet : ''];
            $contraBon->source_type_display = 'Retail Food';
            $contraBon->source_types = ['Retail Food'];
        } elseif ($contraBon->source_type === 'warehouse_retail_food') {
            $warehouseRetailFood = \App\Models\RetailWarehouseFood::find($contraBon->source_id);
            $contraBon->source_numbers = [$warehouseRetailFood->retail_number ?? ''];
            $warehouseName = $warehouseRetailFood->warehouse ? $warehouseRetailFood->warehouse->name : '';
            $divisionName = $warehouseRetailFood->warehouseDivision ? $warehouseRetailFood->warehouseDivision->name : '';
            $contraBon->source_outlets = [$warehouseName . ($divisionName ? ' - ' . $divisionName : '')];
            $contraBon->source_type_display = 'Warehouse Retail Food';
            $contraBon->source_types = ['Warehouse Retail Food'];
        } elseif ($contraBon->source_type === 'retail_non_food') {
            $retailNonFood = \App\Models\RetailNonFood::find($contraBon->source_id);
            $contraBon->source_numbers = [$retailNonFood->retail_number ?? ''];
            $contraBon->source_outlets = [$retailNonFood->outlet ? $retailNonFood->outlet->nama_outlet : ''];
            $contraBon->source_type_display = 'Retail Non Food';
            $contraBon->source_types = ['Retail Non Food'];
        } else {
            $contraBon->source_numbers = [];
            $contraBon->source_outlets = [];
            $contraBon->source_type_display = 'Unknown';
            $contraBon->source_types = ['Unknown'];
        }
        
        // Add discount info to items (for purchase_order sources)
        $hasPurchaseOrderSource = $contraBon->source_type === 'purchase_order' || 
                                  ($contraBon->sources && $contraBon->sources->where('source_type', 'purchase_order')->count() > 0);
        
        if ($hasPurchaseOrderSource) {
            // Add discount info to items and fix missing item/unit from GR
            $contraBon->items->each(function($item) {
                // Fix: Jika item_id atau unit_id null tapi ada gr_item_id, ambil dari GR item
                if ((!$item->item_id || !$item->unit_id) && $item->gr_item_id) {
                    $grItem = DB::table('food_good_receive_items as gri')
                        ->join('items as i', 'gri.item_id', '=', 'i.id')
                        ->join('units as u', 'gri.unit_id', '=', 'u.id')
                        ->where('gri.id', $item->gr_item_id)
                        ->select('i.id as item_id', 'i.name as item_name', 'u.id as unit_id', 'u.name as unit_name')
                        ->first();
                    
                    if ($grItem) {
                        // Set item relationship jika belum ada
                        if (!$item->item_id && $grItem->item_id) {
                            $item->item_id = $grItem->item_id;
                            $item->setRelation('item', \App\Models\Item::find($grItem->item_id));
                        }
                        
                        // Set unit relationship jika belum ada
                        if (!$item->unit_id && $grItem->unit_id) {
                            $item->unit_id = $grItem->unit_id;
                            $item->setRelation('unit', \App\Models\Unit::find($grItem->unit_id));
                        }
                        
                        // Tambahkan item_name dan unit_name sebagai attribute langsung
                        $item->item_name = $grItem->item_name;
                        $item->unit_name = $grItem->unit_name;
                    }
                }
                
                // Pastikan item_name dan unit_name selalu ada (dari relasi jika belum ada)
                if (!$item->item_name) {
                    if ($item->item) {
                        $item->item_name = $item->item->name;
                    } elseif ($item->grItem && $item->grItem->item) {
                        $item->item_name = $item->grItem->item->name;
                    }
                }
                if (!$item->unit_name) {
                    if ($item->unit) {
                        $item->unit_name = $item->unit->name;
                    } elseif ($item->grItem && $item->grItem->unit) {
                        $item->unit_name = $item->grItem->unit->name;
                    }
                }
                
                if ($item->po_item_id) {
                    $poItem = PurchaseOrderFoodItem::find($item->po_item_id);
                    if ($poItem) {
                        $item->discount_percent = $poItem->discount_percent ?? 0;
                        $item->specification = $poItem->specification ?? null;
                        $item->brand = $poItem->brand ?? null;
                        $item->discount_amount = $poItem->discount_amount ?? 0;
                        
                        // Calculate total based on Contra Bon item quantity (not PO item quantity)
                        // Formula: (price * contra_bon_quantity) - (discount proportional to quantity)
                        $contraBonQuantity = $item->quantity ?? 0;
                        $poQuantity = $poItem->quantity ?? 1; // Avoid division by zero
                        $price = $poItem->price ?? 0;
                        
                        // Calculate subtotal for Contra Bon quantity
                        $subtotal = $price * $contraBonQuantity;
                        
                        // Calculate discount proportional to quantity ratio
                        $quantityRatio = $poQuantity > 0 ? ($contraBonQuantity / $poQuantity) : 0;
                        $discount = 0;
                        
                        if ($poItem->discount_percent > 0) {
                            // Discount percent applies to subtotal
                            $discount = $subtotal * ($poItem->discount_percent / 100);
                        } elseif ($poItem->discount_amount > 0) {
                            // Discount amount is proportional to quantity
                            $discount = $poItem->discount_amount * $quantityRatio;
                        }
                        
                        $item->po_item_total = $subtotal - $discount;
                    }
                }
            });
        }

        $poIdsForApproval = [];
        if ($contraBon->sources && $contraBon->sources->count() > 0) {
            foreach ($contraBon->sources as $source) {
                if ($source->source_type === 'purchase_order' && $source->po_id) {
                    $poIdsForApproval[] = (int) $source->po_id;
                }
            }
        } elseif ($contraBon->po_id) {
            $poIdsForApproval[] = (int) $contraBon->po_id;
        }
        $approvalHistories = PurchaseOrderFood::getApprovalHistoriesByIds($poIdsForApproval);
        $flatHistory = [];
        foreach ($poIdsForApproval as $poId) {
            foreach ($approvalHistories[$poId] ?? [] as $entry) {
                $flatHistory[] = $entry;
            }
        }
        $contraBon->po_approval_history = $flatHistory;

        return inertia('ContraBon/Show', [
            'contraBon' => $contraBon,
            'user' => auth()->user()
        ]);
    }

    public function approve(Request $request, $id)
    {
        // Support both old format (approved boolean) and new format (comment only for approval)
        $approved = $request->has('approved') ? $request->approved : true;
        $note = $request->note ?? $request->comment ?? null;

        $user = Auth::user();
        $contraBon = ContraBon::findOrFail($id);

        // Superadmin check
        $isSuperadmin = $user->id_role === '5af56935b011a' && $user->status === 'A';

        // Finance Manager Approval (Only level - final approval)
        if (
            (in_array((int) $user->id_jabatan, [160, 317], true) && $user->status == 'A' && $contraBon->status == 'draft' && !$contraBon->finance_manager_approved_at)
            || ($isSuperadmin && $contraBon->status == 'draft' && !$contraBon->finance_manager_approved_at)
        ) {
            $oldSnapshot = $this->contraBonActivitySnapshot($contraBon);

            $contraBon->update([
                'finance_manager_approved_at' => now(),
                'finance_manager_approved_by' => $user->id,
                'finance_manager_note' => $note,
                'status' => $approved ? 'approved' : 'rejected'
            ]);

            // Log activity beserta status sebelum dan sesudah approval.
            $this->writeActivityLog(
                $request,
                'contra_bon',
                $approved ? 'approve' : 'reject',
                ($approved ? 'Approve' : 'Reject') . ' Contra Bon (Finance Manager): ' . $contraBon->number
                    . ' total ' . $this->formatContraBonActivityAmount($contraBon->total_amount),
                $oldSnapshot,
                $this->contraBonActivitySnapshot($contraBon->fresh())
            );

            // Send notification to creator if approved
            if ($approved && $contraBon->created_by) {
                \App\Models\Notification::create([
                    'user_id' => $contraBon->created_by,
                    'type' => 'contra_bon_approval',
                    'title' => 'Contra Bon Disetujui',
                    'message' => "Contra Bon {$contraBon->number} telah disetujui oleh Finance Manager.",
                ]);
            }

            $msg = 'Contra Bon berhasil ' . ($approved ? 'diapprove' : 'direject');
            if ($request->expectsJson()) {
                return response()->json(['success' => true, 'message' => $msg]);
            }
            return back()->with('success', $msg);
        }

        if ($request->expectsJson()) {
            return response()->json(['success' => false, 'message' => 'Anda tidak berhak melakukan approval pada tahap ini'], 403);
        }
        return back()->with('error', 'Anda tidak berhak melakukan approval pada tahap ini');
    }

    /**
     * Reject Contra Bon (for API)
     */
    public function reject(Request $request, $id)
    {
        $request->validate([
            'reason' => 'nullable|string',
            'comment' => 'nullable|string'
        ]);

        // Use reject reason or comment
        $note = $request->reason ?? $request->comment ?? null;

        // Call approve with approved=false
        $request->merge(['approved' => false, 'note' => $note]);
        return $this->approve($request, $id);
    }

    /**
     * Get Contra Bon detail for API (JSON response)
     */
    public function getDetail($id)
    {
        try {
            $contraBon = ContraBon::with([
                'supplier',
                'purchaseOrder',
                'retailFood.outlet',
                'warehouseRetailFood.warehouse',
                'warehouseRetailFood.warehouseDivision',
                'retailNonFood.outlet',
                'sources',
                'sources.purchaseOrder',
                'sources.retailFood.outlet',
                'sources.warehouseRetailFood.warehouse',
                'sources.warehouseRetailFood.warehouseDivision',
                'sources.retailNonFood.outlet',
                'items.item',
                'items.unit',
                'items.grItem.item',
                'items.grItem.unit',
                'creator',
                'approver',
                'financeManager',
                'gmFinance'
            ])->findOrFail($id);

            // Add source information for purchase orders
            if ($contraBon->source_type === 'purchase_order' && $contraBon->purchaseOrder) {
                $po = $contraBon->purchaseOrder;
                
                // Get PO discount information
                $contraBon->po_discount_info = [
                    'discount_total_percent' => $po->discount_total_percent ?? 0,
                    'discount_total_amount' => $po->discount_total_amount ?? 0,
                    'subtotal' => $po->subtotal ?? 0,
                    'grand_total' => $po->grand_total ?? 0,
                ];
                
                // Get source information based on PO source_type
                if ($po->source_type === 'pr_foods' || !$po->source_type) {
                    // For PR Foods, get PR numbers
                    $prNumbers = DB::table('pr_foods as pr')
                        ->join('pr_food_items as pri', 'pr.id', '=', 'pri.pr_food_id')
                        ->join('purchase_order_food_items as poi', 'pri.id', '=', 'poi.pr_food_item_id')
                        ->where('poi.purchase_order_food_id', $po->id)
                        ->distinct()
                        ->pluck('pr.pr_number')
                        ->toArray();
                    
                    $contraBon->source_numbers = $prNumbers;
                    $contraBon->source_outlets = [];
                    $contraBon->source_type_display = 'PR Foods';
                    $contraBon->source_types = ['PR Foods'];
                } elseif ($po->source_type === 'ro_supplier') {
                    // Get RO Supplier numbers and outlet names
                    $roData = DB::table('food_floor_orders as fo')
                        ->join('purchase_order_food_items as poi', 'fo.id', '=', 'poi.ro_id')
                        ->leftJoin('tbl_data_outlet as o', 'fo.id_outlet', '=', 'o.id_outlet')
                        ->where('poi.purchase_order_food_id', $po->id)
                        ->select('fo.order_number', 'o.nama_outlet', 'fo.id_outlet')
                        ->distinct()
                        ->get();
                    
                    $contraBon->source_numbers = $roData->pluck('order_number')->unique()->filter()->toArray();
                    $contraBon->source_outlets = $roData->pluck('nama_outlet')->unique()->filter()->toArray();
                    $contraBon->source_type_display = 'RO Supplier';
                    $contraBon->source_types = ['RO Supplier'];
                } else {
                    $contraBon->source_numbers = [];
                    $contraBon->source_outlets = [];
                    $contraBon->source_type_display = 'Unknown';
                    $contraBon->source_types = ['Unknown'];
                }
                
                // Add discount info to items and fix missing item/unit from GR
                $contraBon->items->each(function($item) {
                    // Fix: Jika item_id atau unit_id null tapi ada gr_item_id, ambil dari GR item
                    if ((!$item->item_id || !$item->unit_id) && $item->gr_item_id) {
                        $grItem = DB::table('food_good_receive_items as gri')
                            ->join('items as i', 'gri.item_id', '=', 'i.id')
                            ->join('units as u', 'gri.unit_id', '=', 'u.id')
                            ->where('gri.id', $item->gr_item_id)
                            ->select('i.id as item_id', 'i.name as item_name', 'u.id as unit_id', 'u.name as unit_name')
                            ->first();
                        
                        if ($grItem) {
                            // Set item relationship jika belum ada
                            if (!$item->item_id && $grItem->item_id) {
                                $item->item_id = $grItem->item_id;
                                $item->setRelation('item', \App\Models\Item::find($grItem->item_id));
                            }
                            
                            // Set unit relationship jika belum ada
                            if (!$item->unit_id && $grItem->unit_id) {
                                $item->unit_id = $grItem->unit_id;
                                $item->setRelation('unit', \App\Models\Unit::find($grItem->unit_id));
                            }
                            
                            // Tambahkan item_name dan unit_name sebagai attribute langsung
                            $item->item_name = $grItem->item_name;
                            $item->unit_name = $grItem->unit_name;
                        }
                    }
                    
                    // Pastikan item_name dan unit_name selalu ada (dari relasi jika belum ada)
                    if (!$item->item_name) {
                        if ($item->item) {
                            $item->item_name = $item->item->name;
                        } elseif ($item->grItem && $item->grItem->item) {
                            $item->item_name = $item->grItem->item->name;
                        }
                    }
                    if (!$item->unit_name) {
                        if ($item->unit) {
                            $item->unit_name = $item->unit->name;
                        } elseif ($item->grItem && $item->grItem->unit) {
                            $item->unit_name = $item->grItem->unit->name;
                        }
                    }
                    
                    if ($item->po_item_id) {
                        $poItem = PurchaseOrderFoodItem::find($item->po_item_id);
                        if ($poItem) {
                            $item->discount_percent = $poItem->discount_percent ?? 0;
                            $item->specification = $poItem->specification ?? null;
                            $item->brand = $poItem->brand ?? null;
                            $item->discount_amount = $poItem->discount_amount ?? 0;
                            
                            // Use item.total from database directly (already calculated correctly)
                            // Only calculate po_item_total for reference if needed, but don't use it for display
                            // The item.total from database is the source of truth
                            $item->po_item_total = $item->total; // Use database total as po_item_total
                        }
                    }
                    
                    // Add subtotal as alias of total for backward compatibility (for all items)
                    // total = (quantity * price) - discount
                    $item->subtotal = $item->total ?? 0;
                });
            } elseif ($contraBon->source_type === 'retail_food') {
                $retailFood = $contraBon->retailFood;
                $contraBon->source_numbers = $retailFood ? [$retailFood->retail_number ?? ''] : [];
                $contraBon->source_outlets = $retailFood ? [$retailFood->outlet ? $retailFood->outlet->nama_outlet : ''] : [];
                $contraBon->source_type_display = 'Retail Food';
                $contraBon->source_types = ['Retail Food'];
            } elseif ($contraBon->source_type === 'warehouse_retail_food') {
                $warehouseRetailFood = $contraBon->warehouseRetailFood;
                $contraBon->source_numbers = $warehouseRetailFood ? [$warehouseRetailFood->retail_number ?? ''] : [];
                $warehouseName = $warehouseRetailFood && $warehouseRetailFood->warehouse ? $warehouseRetailFood->warehouse->name : '';
                $divisionName = $warehouseRetailFood && $warehouseRetailFood->warehouseDivision ? $warehouseRetailFood->warehouseDivision->name : '';
                $contraBon->source_outlets = [$warehouseName . ($divisionName ? ' - ' . $divisionName : '')];
                $contraBon->source_type_display = 'Warehouse Retail Food';
                $contraBon->source_types = ['Warehouse Retail Food'];
            } elseif ($contraBon->source_type === 'retail_non_food') {
                $retailNonFood = $contraBon->retailNonFood;
                $contraBon->source_numbers = $retailNonFood ? [$retailNonFood->retail_number ?? ''] : [];
                $contraBon->source_outlets = $retailNonFood ? [$retailNonFood->outlet ? $retailNonFood->outlet->nama_outlet : ''] : [];
                $contraBon->source_type_display = 'Retail Non Food';
                $contraBon->source_types = ['Retail Non Food'];
            } else {
                $contraBon->source_numbers = [];
                $contraBon->source_outlets = [];
                $contraBon->source_type_display = 'Unknown';
                $contraBon->source_types = ['Unknown'];
            }
            
            // Use getSourceTypes for multi-source support (overrides single source logic above)
            $contraBon->source_types = $this->getSourceTypes($contraBon);
            
            // Ensure all items have subtotal alias (for all source types)
            $contraBon->items->each(function($item) {
                // Add subtotal as alias of total for backward compatibility
                // total = (quantity * price) - discount
                $item->subtotal = $item->total ?? 0;
            });
            
            // Build approval flows from legacy approval system
            $approvalFlows = [];
            
            // Finance Manager approval (level 1) - id_jabatan = 160 / 317
            // Get Finance Manager user (first active user with id_jabatan = 160 / 317)
            $financeManager = \App\Models\User::whereIn('id_jabatan', [160, 317])
                ->where('status', 'A')
                ->first();
            
            if ($financeManager) {
                $fmStatus = 'PENDING';
                $fmApprovedAt = null;
                $fmRejectedAt = null;
                
                if ($contraBon->finance_manager_approved_at) {
                    $fmStatus = 'APPROVED';
                    $fmApprovedAt = $contraBon->finance_manager_approved_at;
                } elseif ($contraBon->status === 'rejected' && $contraBon->finance_manager_approved_by) {
                    $fmStatus = 'REJECTED';
                    $fmRejectedAt = $contraBon->finance_manager_approved_at; // Use approved_at as rejected_at
                }
                
                $approvalFlows[] = [
                    'id' => 'fm_' . $contraBon->id,
                    'approval_level' => 1,
                    'approver_id' => $financeManager->id,
                    'approver' => [
                        'id' => $financeManager->id,
                        'nama_lengkap' => $financeManager->nama_lengkap,
                        'email' => $financeManager->email,
                    ],
                    'status' => $fmStatus,
                    'approved_at' => $fmApprovedAt ? $fmApprovedAt->toDateTimeString() : null,
                    'rejected_at' => $fmRejectedAt ? $fmRejectedAt->toDateTimeString() : null,
                    'comments' => $contraBon->finance_manager_note,
                ];
            }
            
            // GM Finance approval (level 2) - if exists
            // Note: GM Finance approval might not be used in current system
            // But we'll check if gm_finance_approved_by exists
            if ($contraBon->gm_finance_approved_by) {
                $gmFinance = \App\Models\User::find($contraBon->gm_finance_approved_by);
                if ($gmFinance) {
                    $gmStatus = 'PENDING';
                    $gmApprovedAt = null;
                    $gmRejectedAt = null;
                    
                    if ($contraBon->gm_finance_approved_at) {
                        $gmStatus = 'APPROVED';
                        $gmApprovedAt = $contraBon->gm_finance_approved_at;
                    } elseif ($contraBon->status === 'rejected' && $contraBon->gm_finance_approved_by) {
                        $gmStatus = 'REJECTED';
                        $gmRejectedAt = $contraBon->gm_finance_approved_at;
                    }
                    
                    $approvalFlows[] = [
                        'id' => 'gm_' . $contraBon->id,
                        'approval_level' => 2,
                        'approver_id' => $gmFinance->id,
                        'approver' => [
                            'id' => $gmFinance->id,
                            'nama_lengkap' => $gmFinance->nama_lengkap,
                            'email' => $gmFinance->email,
                        ],
                        'status' => $gmStatus,
                        'approved_at' => $gmApprovedAt ? $gmApprovedAt->toDateTimeString() : null,
                        'rejected_at' => $gmRejectedAt ? $gmRejectedAt->toDateTimeString() : null,
                        'comments' => $contraBon->gm_finance_note,
                    ];
                }
            }
            
            // Add approval flows to response
            $contraBon->approval_flows = $approvalFlows;

            return response()->json([
                'success' => true,
                'contra_bon' => $contraBon
            ]);
            
        } catch (\Exception $e) {
            \Log::error('Error getting Contra Bon detail: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Gagal memuat detail Contra Bon',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get pending Contra Bon approvals for current user.
     * Approval Contra Bon sudah dihapus — dokumen langsung approved saat dibuat.
     */
    public function getPendingApprovals(Request $request)
    {
        if (!Auth::user()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized: User not authenticated',
                'contra_bons' => []
            ], 401);
        }

        return response()->json([
            'success' => true,
            'contra_bons' => []
        ]);
    }
    
    private function getSourceTypeDisplay($contraBon)
    {
        if ($contraBon->source_type === 'purchase_order' && $contraBon->purchaseOrder) {
            return 'PR Foods';
        } elseif ($contraBon->source_type === 'retail_food') {
            return 'Retail Food';
        } elseif ($contraBon->source_type === 'warehouse_retail_food') {
            return 'Warehouse Retail Food';
        }
        return 'Unknown';
    }
    
    private function getSourceTypes($contraBon)
    {
        $sourceTypes = [];
        
        // Handle multiple sources (new) or single source (old data - backward compatibility)
        if ($contraBon->sources && $contraBon->sources->count() > 0) {
            // New data: multiple sources
            foreach ($contraBon->sources as $source) {
                if ($source->source_type === 'purchase_order' && $source->purchaseOrder) {
                    $po = $source->purchaseOrder;
                    if ($po->source_type === 'pr_foods' || !$po->source_type) {
                        $sourceTypes[] = 'PR Foods';
                    } elseif ($po->source_type === 'ro_supplier') {
                        $sourceTypes[] = 'RO Supplier';
                    }
                } elseif ($source->source_type === 'retail_food' && $source->retailFood) {
                    $sourceTypes[] = 'Retail Food';
                } elseif ($source->source_type === 'warehouse_retail_food' && $source->warehouseRetailFood) {
                    $sourceTypes[] = 'Warehouse Retail Food';
                }
            }
        } elseif ($contraBon->source_type === 'purchase_order' && $contraBon->purchaseOrder) {
            // Old data: single source
            $po = $contraBon->purchaseOrder;
            if ($po->source_type === 'pr_foods' || !$po->source_type) {
                $sourceTypes[] = 'PR Foods';
            } elseif ($po->source_type === 'ro_supplier') {
                $sourceTypes[] = 'RO Supplier';
            } else {
                $sourceTypes[] = 'Unknown';
            }
        } elseif ($contraBon->source_type === 'retail_food') {
            $sourceTypes[] = 'Retail Food';
        } elseif ($contraBon->source_type === 'warehouse_retail_food') {
            $sourceTypes[] = 'Warehouse Retail Food';
        } else {
            $sourceTypes[] = 'Unknown';
        }
        
        return array_unique($sourceTypes);
    }

    private function sendNotification($userIds, $type, $title, $message, $url) {
        $data = [];
        foreach ($userIds as $uid) {
            $data[] = [
                'user_id' => $uid,
                'type' => $type,
                'title' => $title,
                'message' => $message,
                'url' => $url,
                'is_read' => 0,
            ];
        }
        NotificationService::createMany($data);
    }

    // API: Get approved Good Receives with PO, supplier, and items (with PO price)
    public function getApprovedGoodReceives()
    {
        // Note: food_good_receives table doesn't have 'status' column
        $goodReceives = \DB::table('food_good_receives as gr')
            ->join('purchase_order_foods as po', 'gr.po_id', '=', 'po.id')
            ->join('suppliers as s', 'gr.supplier_id', '=', 's.id')
            ->join('pr_foods as pr', 'po.pr_food_id', '=', 'pr.id')
            ->select('gr.id', 'gr.gr_number', 'gr.receive_date', 'gr.po_id', 'po.number as po_number', 'pr.pr_number as pr_number', 's.name as supplier_name')
            ->orderByDesc('gr.receive_date')
            ->get();

        $result = [];
        foreach ($goodReceives as $gr) {
            $items = \DB::table('food_good_receive_items as gri')
                ->join('items as i', 'gri.item_id', '=', 'i.id')
                ->join('units as u', 'gri.unit_id', '=', 'u.id')
                ->join('purchase_order_food_items as poi', 'gri.po_item_id', '=', 'poi.id')
                ->where('gri.good_receive_id', $gr->id)
                ->select(
                    'gri.id',
                    'gri.item_id',
                    'i.name as item_name',
                    'gri.unit_id',
                    'u.name as unit_name',
                    'gri.qty_received',
                    'poi.price as po_price'
                )
                ->get();
            $result[] = [
                'id' => $gr->id,
                'gr_number' => $gr->gr_number,
                'receive_date' => $gr->receive_date,
                'po_id' => $gr->po_id,
                'po_number' => $gr->po_number,
                'pr_number' => $gr->pr_number,
                'supplier_name' => $gr->supplier_name,
                'items' => $items,
            ];
        }
        return response()->json($result);
    }

    // API: Get available Retail Non Food for Contra Bon create (mobile)
    public function apiGetRetailNonFoodForCreate(Request $request)
    {
        try {
            $search = $request->input('search');
            $supplierId = $request->input('supplier_id');
            $dateFrom = $request->input('date_from');
            $dateTo = $request->input('date_to');
            $outletId = $request->filled('outlet_id') ? (int) $request->input('outlet_id') : null;

            $query = DB::table('retail_non_food as rnf')
                ->leftJoin('suppliers as s', 'rnf.supplier_id', '=', 's.id')
                ->leftJoin('tbl_data_outlet as o', 'rnf.outlet_id', '=', 'o.id_outlet')
                ->leftJoin('purchase_requisition_categories as prc', 'rnf.category_budget_id', '=', 'prc.id')
                ->where('rnf.payment_method', 'contra_bon')
                ->where('rnf.status', 'approved')
                ->whereNull('rnf.deleted_at')
                ->whereNotExists(function ($q) {
                    $q->select(DB::raw(1))
                        ->from('food_contra_bon_sources as cbs')
                        ->whereColumn('cbs.source_id', 'rnf.id')
                        ->where('cbs.source_type', 'retail_non_food');
                })
                ->select(
                    'rnf.id',
                    'rnf.retail_number',
                    'rnf.transaction_date',
                    'rnf.total_amount',
                    'rnf.supplier_id',
                    'rnf.outlet_id',
                    'rnf.notes',
                    'rnf.category_budget_id',
                    's.name as supplier_name',
                    'o.nama_outlet as outlet_name',
                    'prc.name as category_name'
                );

            if ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('rnf.retail_number', 'like', "%{$search}%")
                      ->orWhere('s.name', 'like', "%{$search}%")
                      ->orWhere('o.nama_outlet', 'like', "%{$search}%")
                      ->orWhere('prc.name', 'like', "%{$search}%");
                });
            }

            if ($supplierId) {
                $query->where('rnf.supplier_id', $supplierId);
            }
            if ($dateFrom) {
                $query->whereDate('rnf.transaction_date', '>=', $dateFrom);
            }
            if ($dateTo) {
                $query->whereDate('rnf.transaction_date', '<=', $dateTo);
            }
            if ($outletId) {
                $query->where('rnf.outlet_id', $outletId);
            }

            $results = $query->orderBy('rnf.transaction_date', 'desc')->limit(100)->get();

            return response()->json([
                'success' => true,
                'data' => $results,
            ]);
        } catch (\Exception $e) {
            \Log::error('apiGetRetailNonFoodForCreate error: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    // API: Get items for a specific Retail Non Food document (mobile)
    public function apiGetRetailNonFoodItems($id)
    {
        try {
            $items = DB::table('retail_non_food_items as rnfi')
                ->where('rnfi.retail_non_food_id', $id)
                ->select(
                    'rnfi.id',
                    'rnfi.retail_non_food_id',
                    'rnfi.item_name',
                    'rnfi.unit_name',
                    'rnfi.qty as quantity',
                    'rnfi.price',
                    'rnfi.total'
                )
                ->get();

            return response()->json([
                'success' => true,
                'data' => $items,
            ]);
        } catch (\Exception $e) {
            \Log::error('apiGetRetailNonFoodItems error: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * GR masih punya baris item yang belum dipakai Contra Bon (dipakai setelah filter search).
     */
    private function applyAvailableGrItemExists($query): void
    {
        $query->whereExists(function ($q) {
            $q->select(DB::raw(1))
                ->from('food_good_receive_items as gri_avail')
                ->whereColumn('gri_avail.good_receive_id', 'gr.id')
                ->whereNotExists(function ($sub) {
                    $sub->select(DB::raw(1))
                        ->from('food_contra_bon_items as cbi')
                        ->join('food_contra_bons as cb', 'cbi.contra_bon_id', '=', 'cb.id')
                        ->whereColumn('cbi.gr_item_id', 'gri_avail.id');
                    if (Schema::hasColumn('food_contra_bons', 'deleted_at')) {
                        $sub->whereNull('cb.deleted_at');
                    }
                });
        });
    }

    /**
     * Filter cepat: resolve supplier & outlet di query terpisah (terbatas), lalu filter GR.
     */
    private function applyFastPoGrSearchFilter($query, string $search): void
    {
        $searchTerm = '%' . $search . '%';

        $supplierIds = DB::table('suppliers')
            ->where('name', 'like', $searchTerm)
            ->limit(150)
            ->pluck('id')
            ->all();

        $poIdsFromOutlet = DB::table('purchase_order_food_items as poi')
            ->join('food_floor_orders as fo', 'poi.ro_id', '=', 'fo.id')
            ->join('tbl_data_outlet as o', 'fo.id_outlet', '=', 'o.id_outlet')
            ->where('o.nama_outlet', 'like', $searchTerm)
            ->limit(300)
            ->pluck('poi.purchase_order_food_id')
            ->unique()
            ->values()
            ->all();

        $query->where(function ($q) use ($searchTerm, $supplierIds, $poIdsFromOutlet) {
            $q->where('po.number', 'like', $searchTerm)
                ->orWhere('gr.gr_number', 'like', $searchTerm);

            if (!empty($supplierIds)) {
                $q->orWhereIn('po.supplier_id', $supplierIds);
            }

            if (!empty($poIdsFromOutlet)) {
                $q->orWhereIn('po.id', $poIdsFromOutlet);
            }
        });
    }

    private function buildPoGrPaginationMeta(int $page, int $perPage, int $rowCount, bool $hasMore): array
    {
        return [
            'current_page' => $page,
            'per_page' => $perPage,
            'total' => null,
            'has_more' => $hasMore,
            'last_page' => $hasMore ? $page + 1 : $page,
            'from' => $rowCount > 0 ? (($page - 1) * $perPage) + 1 : 0,
            'to' => $rowCount > 0 ? (($page - 1) * $perPage) + $rowCount : 0,
        ];
    }

    /**
     * Daftar ringkas PO/GR untuk modal Contra Bon (tanpa item, tanpa COUNT global).
     */
    private function getPOWithApprovedGRListFast(
        int $perPage,
        int $page,
        string $search,
        ?string $dateFrom = null,
        ?string $dateTo = null,
        ?int $outletId = null,
    ) {
        $query = DB::table('food_good_receives as gr')
            ->join('purchase_order_foods as po', 'gr.po_id', '=', 'po.id')
            ->join('suppliers as s', 'po.supplier_id', '=', 's.id');

        if (mb_strlen($search) >= 2) {
            $this->applyFastPoGrSearchFilter($query, $search);
        }
        $this->applyAvailableGrItemExists($query);

        if ($dateFrom) {
            $query->whereDate('gr.receive_date', '>=', $dateFrom);
        }
        if ($dateTo) {
            $query->whereDate('gr.receive_date', '<=', $dateTo);
        }
        if ($outletId) {
            $query->whereExists(function ($q) use ($outletId) {
                $q->select(DB::raw(1))
                    ->from('purchase_order_food_items as poi_o')
                    ->join('food_floor_orders as fo_o', 'poi_o.ro_id', '=', 'fo_o.id')
                    ->whereColumn('poi_o.purchase_order_food_id', 'po.id')
                    ->where('fo_o.id_outlet', $outletId);
            });
        }

        $query->select(
            'po.id as po_id',
            'po.number as po_number',
            'po.date as po_date',
            'po.source_type',
            'po.discount_total_percent',
            'po.discount_total_amount',
            'po.subtotal',
            'po.grand_total',
            'gr.id as gr_id',
            'gr.gr_number',
            'gr.receive_date as gr_date',
            's.id as supplier_id',
            's.name as supplier_name'
        )
            ->orderByDesc('gr.receive_date');

        $offset = ($page - 1) * $perPage;
        $rows = $query->offset($offset)->limit($perPage + 1)->get();
        $hasMore = $rows->count() > $perPage;
        if ($hasMore) {
            $rows = $rows->take($perPage);
        }

        if ($rows->isEmpty()) {
            return response()->json([
                'data' => [],
                'pagination' => $this->buildPoGrPaginationMeta($page, $perPage, 0, false),
            ]);
        }

        $roSupplierPoIds = $rows->where('source_type', 'ro_supplier')->pluck('po_id')->unique()->values()->all();
        $outletDataMap = [];

        if (!empty($roSupplierPoIds)) {
            $allOutletData = DB::table('purchase_order_food_items as poi')
                ->join('food_floor_orders as fo', 'poi.ro_id', '=', 'fo.id')
                ->leftJoin('tbl_data_outlet as o', 'fo.id_outlet', '=', 'o.id_outlet')
                ->whereIn('poi.purchase_order_food_id', $roSupplierPoIds)
                ->whereNotNull('o.nama_outlet')
                ->select('poi.purchase_order_food_id', 'o.nama_outlet')
                ->distinct()
                ->get();

            foreach ($allOutletData as $outlet) {
                $outletDataMap[$outlet->purchase_order_food_id][] = $outlet->nama_outlet;
            }
        }

        $result = [];
        foreach ($rows as $row) {
            $sourceTypeDisplay = $row->source_type === 'ro_supplier' ? 'RO Supplier' : 'PR Foods';
            $outletNames = $outletDataMap[$row->po_id] ?? [];

            $result[] = [
                'po_id' => $row->po_id,
                'po_number' => $row->po_number,
                'po_date' => $row->po_date,
                'po_creator_name' => null,
                'gr_id' => $row->gr_id,
                'gr_number' => $row->gr_number,
                'gr_date' => $row->gr_date,
                'gr_receiver_name' => null,
                'supplier_id' => $row->supplier_id,
                'supplier_name' => $row->supplier_name,
                'source_type' => $row->source_type,
                'source_type_display' => $sourceTypeDisplay,
                'outlet_names' => array_values(array_unique($outletNames)),
                'items' => [],
                'po_discount_info' => [
                    'discount_total_percent' => $row->discount_total_percent ?? 0,
                    'discount_total_amount' => $row->discount_total_amount ?? 0,
                    'subtotal' => $row->subtotal ?? 0,
                    'grand_total' => $row->grand_total ?? 0,
                ],
                'po_approval_history' => [],
            ];
        }

        $approvalHistories = PurchaseOrderFood::getApprovalHistoriesByIds(
            collect($result)->pluck('po_id')->all()
        );
        foreach ($result as &$item) {
            $item['po_approval_history'] = $approvalHistories[(int) $item['po_id']] ?? [];
        }
        unset($item);

        return response()->json([
            'data' => $result,
            'pagination' => $this->buildPoGrPaginationMeta($page, $perPage, $rows->count(), $hasMore),
        ]);
    }

    /**
     * Map GR line items (belum dipakai contra bon) per good_receive_id.
     */
    private function mapGoodReceiveItemsToGroupedCollection(array $grIds): \Illuminate\Support\Collection
    {
        if (empty($grIds)) {
            return collect();
        }

        $allGRItems = \DB::table('food_good_receive_items as gri')
            ->leftJoin('purchase_order_food_items as poi', 'gri.po_item_id', '=', 'poi.id')
            ->whereIn('gri.good_receive_id', $grIds)
            ->whereNotExists(function ($q) {
                $q->select(\DB::raw(1))
                    ->from('food_contra_bon_items as cbi')
                    ->join('food_contra_bons as cb', 'cbi.contra_bon_id', '=', 'cb.id')
                    ->whereColumn('cbi.gr_item_id', 'gri.id');
                if (Schema::hasColumn('food_contra_bons', 'deleted_at')) {
                    $q->whereNull('cb.deleted_at');
                }
            })
            ->select(
                'gri.good_receive_id',
                'gri.id',
                'gri.item_id',
                'gri.po_item_id',
                'gri.unit_id',
                'gri.qty_received',
                'poi.price as po_price',
                'poi.discount_percent',
                'poi.discount_amount',
                'poi.total as po_item_total',
                'poi.specification as po_specification',
                'poi.brand as po_brand'
            )
            ->get();

        $itemIds = $allGRItems->pluck('item_id')->filter()->unique()->toArray();
        $unitIds = $allGRItems->pluck('unit_id')->filter()->unique()->toArray();

        $itemsMap = [];
        if (!empty($itemIds)) {
            $itemsData = \DB::table('items')->whereIn('id', $itemIds)->get();
            foreach ($itemsData as $item) {
                $itemsMap[$item->id] = $item->name;
            }
        }

        $unitsMap = [];
        if (!empty($unitIds)) {
            $unitsData = \DB::table('units')->whereIn('id', $unitIds)->get();
            foreach ($unitsData as $unit) {
                $unitsMap[$unit->id] = $unit->name;
            }
        }

        $allItems = $allGRItems->map(function ($gri) use ($itemsMap, $unitsMap) {
            return (object) [
                'good_receive_id' => $gri->good_receive_id,
                'id' => $gri->id,
                'item_id' => $gri->item_id,
                'po_item_id' => $gri->po_item_id,
                'unit_id' => $gri->unit_id,
                'item_name' => (string) ($itemsMap[$gri->item_id] ?? ''),
                'unit_name' => (string) ($unitsMap[$gri->unit_id] ?? ''),
                'qty_received' => $gri->qty_received,
                'po_price' => $gri->po_price,
                'discount_percent' => $gri->discount_percent,
                'discount_amount' => $gri->discount_amount,
                'po_item_total' => $gri->po_item_total,
                'specification' => $gri->po_specification,
                'brand' => $gri->po_brand,
            ];
        });

        return $allItems->groupBy('good_receive_id');
    }

    // API: Get PO list with approved GR for Contra Bon create
    public function getPOWithApprovedGR(Request $request)
    {
        try {
            $perPage = min(max((int) $request->get('per_page', 50), 1), 100);
            $page = max((int) $request->get('page', 1), 1);
            $search = trim((string) $request->get('search', ''));
            $includeItems = $request->boolean('include_items', false);
            $dateFrom = $request->input('date_from');
            $dateTo = $request->input('date_to');
            $outletId = $request->filled('outlet_id') ? (int) $request->input('outlet_id') : null;

            if (!$includeItems) {
                $hasSearch = mb_strlen($search) >= 2;
                $hasFilters = $dateFrom || $dateTo || $outletId;
                if (!$hasSearch && !$hasFilters) {
                    return response()->json([
                        'data' => [],
                        'pagination' => $this->buildPoGrPaginationMeta($page, $perPage, 0, false),
                        'message' => 'Ketik minimal 2 karakter, atau isi filter tanggal / outlet.',
                    ]);
                }

                return $this->getPOWithApprovedGRListFast($perPage, $page, $search, $dateFrom, $dateTo, $outletId);
            }

            if ($search === '') {
                return response()->json([
                    'data' => [],
                    'pagination' => $this->buildPoGrPaginationMeta($page, $perPage, 0, false),
                    'message' => 'Parameter search wajib diisi.',
                ]);
            }

            $poWithGRQuery = DB::table('food_good_receives as gr')
                ->join('purchase_order_foods as po', 'gr.po_id', '=', 'po.id')
                ->join('suppliers as s', 'po.supplier_id', '=', 's.id')
                ->join('users as po_creator', 'po.created_by', '=', 'po_creator.id')
                ->join('users as gr_receiver', 'gr.received_by', '=', 'gr_receiver.id');

            $this->applyFastPoGrSearchFilter($poWithGRQuery, $search);
            $this->applyAvailableGrItemExists($poWithGRQuery);

            $poWithGRQuery->select(
                'po.id as po_id',
                'po.number as po_number',
                'po.date as po_date',
                'po.source_type',
                'po.discount_total_percent',
                'po.discount_total_amount',
                'po.subtotal',
                'po.grand_total',
                'po_creator.nama_lengkap as po_creator_name',
                'gr.id as gr_id',
                'gr.gr_number',
                'gr.receive_date as gr_date',
                'gr_receiver.nama_lengkap as gr_receiver_name',
                's.id as supplier_id',
                's.name as supplier_name'
            )->orderByDesc('gr.receive_date');

            $offset = ($page - 1) * $perPage;
            $poWithGRBatch = $poWithGRQuery->offset($offset)->limit($perPage + 1)->get();
            $hasMore = $poWithGRBatch->count() > $perPage;
            $poWithGR = $hasMore ? $poWithGRBatch->take($perPage) : $poWithGRBatch;

            if ($poWithGR->isEmpty()) {
                return response()->json([
                    'data' => [],
                    'pagination' => $this->buildPoGrPaginationMeta($page, $perPage, 0, false),
                ]);
            }

            $grIds = $poWithGR->pluck('gr_id')->toArray();
            $roSupplierPoIds = $poWithGR->where('source_type', 'ro_supplier')->pluck('po_id')->unique()->toArray();

            $allItemsGrouped = $this->mapGoodReceiveItemsToGroupedCollection($grIds);

            // Batch query: Get all outlet data for RO Supplier POs at once
            $outletDataMap = [];
            if (!empty($roSupplierPoIds)) {
                $allOutletData = \DB::table('food_floor_orders as fo')
                    ->join('purchase_order_food_items as poi', 'fo.id', '=', 'poi.ro_id')
                    ->leftJoin('tbl_data_outlet as o', 'fo.id_outlet', '=', 'o.id_outlet')
                    ->whereIn('poi.purchase_order_food_id', $roSupplierPoIds)
                    ->select('poi.purchase_order_food_id', 'o.nama_outlet')
                    ->distinct()
                    ->get();
                
                foreach ($allOutletData as $outlet) {
                    if (!isset($outletDataMap[$outlet->purchase_order_food_id])) {
                        $outletDataMap[$outlet->purchase_order_food_id] = [];
                    }
                    if ($outlet->nama_outlet) {
                        $outletDataMap[$outlet->purchase_order_food_id][] = $outlet->nama_outlet;
                    }
                }
            }

            // Build result array
            $result = [];
            foreach ($poWithGR as $row) {
                $items = $allItemsGrouped->get($row->gr_id, collect());
                
                // Skip if no items available
                if ($items->isEmpty()) {
                    // Log untuk debug - PO di-skip karena tidak ada items yang available
                    \Log::debug('getPOWithApprovedGR - PO skipped (no available items)', [
                        'po_id' => $row->po_id,
                        'po_number' => $row->po_number,
                        'gr_id' => $row->gr_id,
                        'gr_number' => $row->gr_number
                    ]);
                    continue;
                }
                
                // Get source type display and outlet information
                $sourceTypeDisplay = $row->source_type === 'ro_supplier' ? 'RO Supplier' : 'PR Foods';
                $outletNames = $outletDataMap[$row->po_id] ?? [];
                
                // Get PO discount information (already in query)
                $poDiscountInfo = [
                    'discount_total_percent' => $row->discount_total_percent ?? 0,
                    'discount_total_amount' => $row->discount_total_amount ?? 0,
                    'subtotal' => $row->subtotal ?? 0,
                    'grand_total' => $row->grand_total ?? 0,
                ];
                
                // Convert items to array - data sudah di-map dengan item_name dan unit_name di step sebelumnya
                $itemsArray = [];
                foreach ($items as $item) {
                    // Data sudah di-map dengan item_name dan unit_name di query sebelumnya
                    $itemName = (string)($item->item_name ?? '');
                    $unitName = (string)($item->unit_name ?? '');
                    
                    // Warn jika masih kosong
                    if (empty($itemName) || empty($unitName)) {
                        \Log::warning('Item missing name/unit in final mapping', [
                            'gr_item_id' => $item->id,
                            'item_id' => $item->item_id,
                            'unit_id' => $item->unit_id,
                            'item_name' => $itemName,
                            'unit_name' => $unitName,
                            'raw_item' => (array)$item
                        ]);
                    }
                    
                    $itemsArray[] = [
                        'id' => (int)$item->id,
                        'item_id' => $item->item_id ? (int)$item->item_id : null,
                        'po_item_id' => $item->po_item_id ? (int)$item->po_item_id : null,
                        'unit_id' => $item->unit_id ? (int)$item->unit_id : null,
                        'item_name' => $itemName, // Sudah di-map sebelumnya
                        'unit_name' => $unitName, // Sudah di-map sebelumnya
                        'qty_received' => (float)$item->qty_received,
                        'po_price' => (float)$item->po_price,
                        'discount_percent' => $item->discount_percent ? (float)$item->discount_percent : 0,
                        'discount_amount' => $item->discount_amount ? (float)$item->discount_amount : 0,
                        'po_item_total' => $item->po_item_total ? (float)$item->po_item_total : ((float)$item->po_price * (float)$item->qty_received),
                        'specification' => $item->specification ?? null,
                        'brand' => $item->brand ?? null,
                    ];
                }
                
                $result[] = [
                    'po_id' => $row->po_id,
                    'po_number' => $row->po_number,
                    'po_date' => $row->po_date,
                    'po_creator_name' => $row->po_creator_name,
                    'gr_id' => $row->gr_id,
                    'gr_number' => $row->gr_number,
                    'gr_date' => $row->gr_date,
                    'gr_receiver_name' => $row->gr_receiver_name,
                    'supplier_id' => $row->supplier_id,
                    'supplier_name' => $row->supplier_name,
                    'source_type' => $row->source_type,
                    'source_type_display' => $sourceTypeDisplay,
                    'outlet_names' => array_unique($outletNames),
                    'items' => $itemsArray, // Gunakan array yang sudah di-map
                    'po_discount_info' => $poDiscountInfo,
                    'po_approval_history' => [],
                ];
            }

            $approvalHistories = PurchaseOrderFood::getApprovalHistoriesByIds(
                collect($result)->pluck('po_id')->all()
            );
            foreach ($result as &$item) {
                $item['po_approval_history'] = $approvalHistories[(int) $item['po_id']] ?? [];
            }
            unset($item);
            
            return response()->json([
                'data' => $result,
                'pagination' => $this->buildPoGrPaginationMeta($page, $perPage, count($result), $hasMore),
            ]);
        } catch (\Exception $e) {
            \Log::error('Error in getPOWithApprovedGR: ' . $e->getMessage());
            \Log::error('Stack trace: ' . $e->getTraceAsString());
            return response()->json(['error' => 'Gagal mengambil data PO/GR: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Detail satu PO/GR (baris item GR) dipakai setelah user memilih dari daftar ringkas.
     */
    public function getPOGRDetail(Request $request)
    {
        try {
            $request->validate([
                'gr_id' => 'required|integer',
            ]);
            $grId = (int) $request->gr_id;

            $row = \DB::table('purchase_order_foods as po')
                ->join('food_good_receives as gr', 'gr.po_id', '=', 'po.id')
                ->join('suppliers as s', 'po.supplier_id', '=', 's.id')
                ->join('users as po_creator', 'po.created_by', '=', 'po_creator.id')
                ->join('users as gr_receiver', 'gr.received_by', '=', 'gr_receiver.id')
                ->where('gr.id', $grId)
                ->select(
                    'po.id as po_id',
                    'po.number as po_number',
                    'po.date as po_date',
                    'po.source_type',
                    'po.discount_total_percent',
                    'po.discount_total_amount',
                    'po.subtotal',
                    'po.grand_total',
                    'po_creator.nama_lengkap as po_creator_name',
                    'gr.id as gr_id',
                    'gr.gr_number',
                    'gr.receive_date as gr_date',
                    'gr_receiver.nama_lengkap as gr_receiver_name',
                    's.id as supplier_id',
                    's.name as supplier_name'
                )
                ->first();

            if (! $row) {
                return response()->json(['error' => 'Data PO/GR tidak ditemukan'], 404);
            }

            $roSupplierPoIds = $row->source_type === 'ro_supplier' ? [$row->po_id] : [];
            $outletDataMap = [];
            if (! empty($roSupplierPoIds)) {
                $allOutletData = \DB::table('food_floor_orders as fo')
                    ->join('purchase_order_food_items as poi', 'fo.id', '=', 'poi.ro_id')
                    ->leftJoin('tbl_data_outlet as o', 'fo.id_outlet', '=', 'o.id_outlet')
                    ->whereIn('poi.purchase_order_food_id', $roSupplierPoIds)
                    ->select('poi.purchase_order_food_id', 'o.nama_outlet')
                    ->distinct()
                    ->get();

                foreach ($allOutletData as $outlet) {
                    if (! isset($outletDataMap[$outlet->purchase_order_food_id])) {
                        $outletDataMap[$outlet->purchase_order_food_id] = [];
                    }
                    if ($outlet->nama_outlet) {
                        $outletDataMap[$outlet->purchase_order_food_id][] = $outlet->nama_outlet;
                    }
                }
            }

            $allItemsGrouped = $this->mapGoodReceiveItemsToGroupedCollection([$grId]);
            $items = $allItemsGrouped->get($grId, collect());
            if ($items->isEmpty()) {
                return response()->json(['error' => 'Tidak ada baris GR yang tersedia untuk Contra Bon'], 422);
            }

            $sourceTypeDisplay = $row->source_type === 'ro_supplier' ? 'RO Supplier' : 'PR Foods';
            $outletNames = $outletDataMap[$row->po_id] ?? [];
            $poDiscountInfo = [
                'discount_total_percent' => $row->discount_total_percent ?? 0,
                'discount_total_amount' => $row->discount_total_amount ?? 0,
                'subtotal' => $row->subtotal ?? 0,
                'grand_total' => $row->grand_total ?? 0,
            ];

            $itemsArray = [];
            foreach ($items as $item) {
                $itemName = (string) ($item->item_name ?? '');
                $unitName = (string) ($item->unit_name ?? '');
                if (empty($itemName) || empty($unitName)) {
                    \Log::warning('Item missing name/unit in getPOGRDetail', [
                        'gr_item_id' => $item->id,
                    ]);
                }
                $itemsArray[] = [
                    'id' => (int) $item->id,
                    'item_id' => $item->item_id ? (int) $item->item_id : null,
                    'po_item_id' => $item->po_item_id ? (int) $item->po_item_id : null,
                    'unit_id' => $item->unit_id ? (int) $item->unit_id : null,
                    'item_name' => $itemName,
                    'unit_name' => $unitName,
                    'qty_received' => (float) $item->qty_received,
                    'po_price' => (float) $item->po_price,
                    'discount_percent' => $item->discount_percent ? (float) $item->discount_percent : 0,
                    'discount_amount' => $item->discount_amount ? (float) $item->discount_amount : 0,
                    'po_item_total' => $item->po_item_total ? (float) $item->po_item_total : ((float) $item->po_price * (float) $item->qty_received),
                    'specification' => $item->specification ?? null,
                    'brand' => $item->brand ?? null,
                ];
            }

            return response()->json([
                'po_id' => $row->po_id,
                'po_number' => $row->po_number,
                'po_date' => $row->po_date,
                'po_creator_name' => $row->po_creator_name,
                'gr_id' => $row->gr_id,
                'gr_number' => $row->gr_number,
                'gr_date' => $row->gr_date,
                'gr_receiver_name' => $row->gr_receiver_name,
                'supplier_id' => $row->supplier_id,
                'supplier_name' => $row->supplier_name,
                'source_type' => $row->source_type,
                'source_type_display' => $sourceTypeDisplay,
                'outlet_names' => array_unique($outletNames),
                'items' => $itemsArray,
                'po_discount_info' => $poDiscountInfo,
                'po_approval_history' => PurchaseOrderFood::getApprovalHistoriesByIds([(int) $row->po_id])[(int) $row->po_id] ?? [],
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            throw $e;
        } catch (\Exception $e) {
            \Log::error('Error in getPOGRDetail: ' . $e->getMessage());

            return response()->json(['error' => 'Gagal mengambil detail PO/GR: ' . $e->getMessage()], 500);
        }
    }
    
    // Simple test endpoint - langsung return data test
    public function testAPI()
    {
        return response()->json([
            'message' => 'API is working',
            'timestamp' => now(),
            'test_data' => [
                'item_name' => 'Test Item',
                'unit_name' => 'Test Unit'
            ]
        ]);
    }
    
    // Test endpoint untuk debug
    public function testPOGRItems($grId)
    {
        try {
            // Test 1: Query langsung dari food_good_receive_items
            $grItems = DB::table('food_good_receive_items')
                ->where('good_receive_id', $grId)
                ->select('id', 'item_id', 'unit_id', 'qty_received')
                ->get();
            
            // Test 2: Query dengan join
            $itemsWithJoin = DB::table('food_good_receive_items as gri')
                ->leftJoin('items as i', 'gri.item_id', '=', 'i.id')
                ->leftJoin('units as u', 'gri.unit_id', '=', 'u.id')
                ->where('gri.good_receive_id', $grId)
                ->select(
                    'gri.id',
                    'gri.item_id',
                    'gri.unit_id',
                    'i.name as item_name',
                    'u.name as unit_name'
                )
                ->get();
            
            // Test 3: Query items dan units secara terpisah
            $itemIds = $grItems->pluck('item_id')->filter()->unique()->toArray();
            $unitIds = $grItems->pluck('unit_id')->filter()->unique()->toArray();
            
            $itemsMap = [];
            if (!empty($itemIds)) {
                $itemsData = DB::table('items')->whereIn('id', $itemIds)->get();
                foreach ($itemsData as $item) {
                    $itemsMap[$item->id] = $item->name;
                }
            }
            
            $unitsMap = [];
            if (!empty($unitIds)) {
                $unitsData = DB::table('units')->whereIn('id', $unitIds)->get();
                foreach ($unitsData as $unit) {
                    $unitsMap[$unit->id] = $unit->name;
                }
            }
            
            // Build result dengan manual mapping
            $itemsManual = [];
            foreach ($grItems as $gri) {
                $itemsManual[] = [
                    'id' => $gri->id,
                    'item_id' => $gri->item_id,
                    'unit_id' => $gri->unit_id,
                    'item_name' => $itemsMap[$gri->item_id] ?? 'NOT FOUND',
                    'unit_name' => $unitsMap[$gri->unit_id] ?? 'NOT FOUND',
                ];
            }
            
            return response()->json([
                'gr_id' => $grId,
                'test1_raw_items' => $grItems,
                'test2_with_join' => $itemsWithJoin,
                'test3_manual_mapping' => $itemsManual,
                'items_map' => $itemsMap,
                'units_map' => $unitsMap,
            ]);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    /**
     * Daftar ringkas Retail Food (tanpa line items) + pagination.
     */
    /**
     * Tentukan tabel dan kolom penghubung untuk Retail Food outlet atau warehouse.
     */
    private function retailContraBonConfig(string $type): array
    {
        if ($type === 'warehouse_retail_food') {
            return [
                'main' => 'retail_warehouse_food',
                'alias' => 'rwf',
                'items' => 'retail_warehouse_food_items',
                'parent' => 'retail_warehouse_food_id',
                'ref' => 'warehouse_retail_food_item_id',
            ];
        }

        return [
            'main' => 'retail_food',
            'alias' => 'rf',
            'items' => 'retail_food_items',
            'parent' => 'retail_food_id',
            'ref' => 'retail_food_item_id',
        ];
    }

    /**
     * Cari Contra Bon lama yang tidak mencatat item retail asal.
     * Transaksi seperti ini tidak dibuka kembali untuk mencegah penagihan ganda.
     */
    private function legacyRetailContraBonSourceIds(string $type, array $sourceIds, ?int $excludeContraBonId = null): array
    {
        if (!$sourceIds) {
            return [];
        }

        $sources = DB::table('food_contra_bon_sources')
            ->where('source_type', $type)
            ->whereIn('source_id', $sourceIds)
            ->when($excludeContraBonId !== null, fn ($q) => $q->where('contra_bon_id', '!=', $excludeContraBonId))
            ->get(['source_id', 'contra_bon_id']);
        if ($sources->isEmpty()) {
            return [];
        }

        // Baca langsung berdasarkan Contra Bon terkait agar tidak memindai berulang kali.
        $items = DB::table('food_contra_bon_items')
            ->whereIn('contra_bon_id', $sources->pluck('contra_bon_id')->unique()->values()->all())
            ->get(['contra_bon_id', 'retail_food_item_id', 'warehouse_retail_food_item_id', 'gr_item_id', 'po_item_id'])
            ->groupBy('contra_bon_id');

        $legacy = [];
        foreach ($sources as $source) {
            $contraBonItems = $items->get($source->contra_bon_id, collect());
            $hasUnlinkedItem = $contraBonItems->contains(function ($item) {
                return $item->retail_food_item_id === null
                    && $item->warehouse_retail_food_item_id === null
                    && $item->gr_item_id === null
                    && $item->po_item_id === null;
            });
            if ($contraBonItems->isEmpty() || $hasUnlinkedItem) {
                $legacy[] = (int) $source->source_id;
            }
        }

        return array_values(array_unique($legacy));
    }

    /**
     * Tampilkan transaksi retail yang belum memiliki Contra Bon atau masih
     * mempunyai item yang belum dimasukkan ke Contra Bon sebelumnya.
     */
    private function applyAvailableRetailContraBon($query, string $type, ?int $sourceId = null): void
    {
        $cfg = $this->retailContraBonConfig($type);
        $parentId = $cfg['alias'] . '.id';

        // Cari sisa item hanya dari transaksi yang sudah memiliki Contra Bon,
        // agar daftar utama tetap secepat pemeriksaan sebelumnya.
        $partialIds = DB::table('food_contra_bon_sources as partial_src')
            ->join($cfg['items'] . ' as remaining_item', 'remaining_item.' . $cfg['parent'], '=', 'partial_src.source_id')
            ->leftJoin('food_contra_bon_items as used_item', 'used_item.' . $cfg['ref'], '=', 'remaining_item.id')
            ->where('partial_src.source_type', $type)
            ->whereNull('used_item.id')
            ->when($sourceId !== null, fn ($q) => $q->where('partial_src.source_id', $sourceId))
            ->distinct()
            ->pluck('partial_src.source_id')
            ->map(fn ($id) => (int) $id)
            ->all();

        if ($partialIds) {
            $legacyIds = [];
            foreach (array_chunk($partialIds, 1000) as $chunk) {
                $legacyIds = array_merge($legacyIds, $this->legacyRetailContraBonSourceIds($type, $chunk));
            }
            $partialIds = array_values(array_diff($partialIds, $legacyIds));
        }

        $query->where(function ($available) use ($cfg, $type, $parentId, $partialIds) {
            $available->whereNotExists(function ($used) use ($type, $parentId) {
                $used->select(DB::raw(1))
                    ->from('food_contra_bon_sources as cbs')
                    ->whereColumn('cbs.source_id', $parentId)
                    ->where('cbs.source_type', $type);
            });

            // Transaksi yang dihapus tidak dibuka kembali.
            if ($partialIds) {
                $available->orWhere(function ($partial) use ($cfg, $parentId, $partialIds) {
                    $partial->whereNull($cfg['alias'] . '.deleted_at')
                        ->whereIn($parentId, $partialIds);
                });
            }
        });
    }

    /**
     * Ambil ID baris item yang sudah masuk Contra Bon dari daftar item retail.
     */
    private function usedRetailContraBonItemIds($itemIds, string $type): array
    {
        $cfg = $this->retailContraBonConfig($type);
        $used = [];
        foreach (collect($itemIds)->unique()->values()->chunk(1000) as $chunk) {
            $rows = DB::table('food_contra_bon_items')
                ->whereIn($cfg['ref'], $chunk->all())
                ->pluck($cfg['ref']);
            foreach ($rows as $id) {
                $used[(int) $id] = true;
            }
        }
        return $used;
    }

    /**
     * Buang item yang sudah dibuat Contra Bon dari transaksi yang pernah dipakai.
     * Transaksi yang belum pernah dipakai mempertahankan seluruh itemnya.
     */
    private function filterRemainingRetailContraBonItems($items, string $type)
    {
        $cfg = $this->retailContraBonConfig($type);
        $items = collect($items);
        if ($items->isEmpty()) {
            return $items;
        }

        $sourceIds = $items->pluck($cfg['parent'])->unique()->values()->all();
        $usedSources = DB::table('food_contra_bon_sources')
            ->where('source_type', $type)
            ->whereIn('source_id', $sourceIds)
            ->pluck('source_id')
            ->mapWithKeys(fn ($id) => [(int) $id => true]);

        if ($usedSources->isEmpty()) {
            return $items;
        }

        $candidateIds = $items
            ->filter(fn ($item) => $usedSources->has((int) $item->{$cfg['parent']}))
            ->pluck('id');
        $usedItems = $this->usedRetailContraBonItemIds($candidateIds, $type);

        return $items->filter(function ($item) use ($cfg, $usedSources, $usedItems) {
            return !$usedSources->has((int) $item->{$cfg['parent']})
                || !isset($usedItems[(int) $item->id]);
        })->values();
    }

    /**
     * Ubah total transaksi parsial menjadi nilai item yang masih tersisa.
     */
    private function applyRemainingRetailContraBonTotals($rows, string $type): void
    {
        $cfg = $this->retailContraBonConfig($type);
        $rows = collect($rows);
        if ($rows->isEmpty()) {
            return;
        }

        $sourceIds = $rows->pluck($cfg['parent'])->all();
        $usedSources = DB::table('food_contra_bon_sources')
            ->where('source_type', $type)
            ->whereIn('source_id', $sourceIds)
            ->pluck('source_id')
            ->unique()
            ->values();
        if ($usedSources->isEmpty()) {
            return;
        }

        $items = DB::table($cfg['items'])
            ->whereIn($cfg['parent'], $usedSources->all())
            ->get(['id', $cfg['parent'], 'subtotal']);
        $remaining = $this->filterRemainingRetailContraBonItems($items, $type)
            ->groupBy($cfg['parent']);

        $partialIds = $usedSources->mapWithKeys(fn ($id) => [(int) $id => true]);
        foreach ($rows as $row) {
            $id = (int) $row->{$cfg['parent']};
            if ($partialIds->has($id)) {
                $row->total_amount = number_format(
                    (float) $remaining->get($id, collect())->sum('subtotal'),
                    2,
                    '.',
                    ''
                );
            }
        }
    }

    /**
     * Kunci transaksi retail dan cegah item yang sama masuk ke lebih dari satu Contra Bon.
     * Saat edit, item yang sudah ada pada Contra Bon tersebut tetap boleh disimpan.
     */
    private function validateRetailContraBonItems(Request $request, ?int $currentContraBonId = null): void
    {
        $sources = $request->input('sources', []);
        if (is_string($sources)) {
            $decoded = json_decode($sources, true);
            $sources = is_array($decoded) ? $decoded : [];
        }
        if (!is_array($sources)) {
            $sources = [];
        }

        $requestItems = $request->input('items', []);
        foreach (['retail_food', 'warehouse_retail_food'] as $type) {
            $cfg = $this->retailContraBonConfig($type);
            $sourceIds = [];

            if ($request->input('source_type') === $type && is_numeric($request->input('source_id'))) {
                $sourceIds[] = (int) $request->input('source_id');
            }
            foreach ($sources as $source) {
                if (is_array($source)
                    && ($source['source_type'] ?? $request->input('source_type')) === $type
                    && isset($source['source_id'])
                    && is_numeric($source['source_id'])) {
                    $sourceIds[] = (int) $source['source_id'];
                }
            }

            $itemIds = [];
            foreach ($requestItems as $item) {
                if (is_array($item) && isset($item[$cfg['ref']]) && is_numeric($item[$cfg['ref']])) {
                    $itemIds[] = (int) $item[$cfg['ref']];
                }
            }
            $itemIds = array_values(array_unique($itemIds));

            $sourceItems = $itemIds
                ? DB::table($cfg['items'])->whereIn('id', $itemIds)->get()
                : collect();
            foreach ($sourceItems as $sourceItem) {
                $sourceIds[] = (int) $sourceItem->{$cfg['parent']};
            }

            $sourceIds = array_values(array_unique($sourceIds));
            if (!$sourceIds) {
                continue;
            }
            sort($sourceIds);

            // Urutan kunci yang konsisten mencegah dua penyimpanan bersamaan memakai item yang sama.
            DB::table($cfg['main'])->whereIn('id', $sourceIds)->orderBy('id')->lockForUpdate()->get(['id']);

            $existingItems = collect();
            if ($currentContraBonId !== null) {
                $existingItems = DB::table('food_contra_bon_items')
                    ->where('contra_bon_id', $currentContraBonId)
                    ->pluck($cfg['ref'])
                    ->filter()
                    ->map(fn ($id) => (int) $id);
            }

            if ($itemIds) {
                $conflicts = DB::table('food_contra_bon_items')
                    ->whereIn($cfg['ref'], $itemIds)
                    ->when($currentContraBonId !== null, fn ($q) => $q->where('contra_bon_id', '!=', $currentContraBonId))
                    ->lockForUpdate()
                    ->pluck($cfg['ref'])
                    ->map(fn ($id) => (int) $id)
                    ->unique();

                foreach ($conflicts as $conflictId) {
                    // Data lama yang sudah duplikat tetap dapat diedit tanpa menambah item duplikat baru.
                    if ($currentContraBonId !== null && $existingItems->contains($conflictId)) {
                        continue;
                    }
                    $sourceItem = $sourceItems->firstWhere('id', $conflictId);
                    $name = $sourceItem->item_name ?? ('#' . $conflictId);
                    throw new \Exception("Item {$name} sudah dibuat Contra Bon. Silakan muat ulang dan pilih item yang tersisa.");
                }
            }

            // Cegah pembukaan kembali transaksi lama yang item Contra Bon-nya tidak memiliki referensi.
            $legacySources = collect($this->legacyRetailContraBonSourceIds($type, $sourceIds, $currentContraBonId));

            foreach ($sourceItems as $sourceItem) {
                $parent = (int) $sourceItem->{$cfg['parent']};
                if ($legacySources->contains($parent)
                    && !($currentContraBonId !== null && $existingItems->contains((int) $sourceItem->id))) {
                    throw new \Exception("Item {$sourceItem->item_name} berasal dari transaksi yang sudah memiliki Contra Bon lama. Periksa Contra Bon sebelumnya.");
                }
            }

            // Jika klien tidak mengirim referensi item, jangan izinkan pembuatan ulang
            // dari transaksi yang sudah memiliki Contra Bon karena sisa item tidak dapat dipastikan.
            if ($currentContraBonId === null) {
                foreach ($requestItems as $item) {
                    if (!is_array($item)) {
                        continue;
                    }
                    $itemType = $item['source_type'] ?? $request->input('source_type');
                    if ($itemType !== $type || (isset($item[$cfg['ref']]) && is_numeric($item[$cfg['ref']]))) {
                        continue;
                    }
                    $parent = isset($item['source_id']) && is_numeric($item['source_id'])
                        ? (int) $item['source_id']
                        : (is_numeric($request->input('source_id')) ? (int) $request->input('source_id') : null);
                    if ($parent && DB::table('food_contra_bon_sources')
                        ->where('source_type', $type)->where('source_id', $parent)->exists()) {
                        throw new \Exception('Transaksi retail ini sudah memiliki Contra Bon. Silakan muat ulang dan pilih item yang tersisa.');
                    }
                }
            }
        }
    }

    private function getRetailFoodContraBonListOnly(Request $request)
    {
        $perPage = min(max((int) $request->get('per_page', 50), 1), 100);
        $page = max((int) $request->get('page', 1), 1);
        $search = trim((string) $request->get('search', ''));
        $dateFrom = $request->input('date_from');
        $dateTo = $request->input('date_to');
        $outletId = $request->filled('outlet_id') ? (int) $request->input('outlet_id') : null;

        $baseQuery = \DB::table('retail_food as rf')
            ->join('suppliers as s', 'rf.supplier_id', '=', 's.id')
            ->join('users as creator', 'rf.created_by', '=', 'creator.id')
            ->leftJoin('tbl_data_outlet as o', 'rf.outlet_id', '=', 'o.id_outlet')
            ->leftJoin('warehouse_outlets as wo', 'rf.warehouse_outlet_id', '=', 'wo.id')
            ->where('rf.payment_method', 'contra_bon')
            ->where('rf.status', 'approved')
            ->where(function ($availableRetail) {
                $this->applyAvailableRetailContraBon($availableRetail, 'retail_food');
            })
            ->whereExists(function ($query) {
                $query->select(\DB::raw(1))
                    ->from('retail_food_items as rfi')
                    ->whereColumn('rfi.retail_food_id', 'rf.id');
            });

        if ($search !== '') {
            $term = '%'.$search.'%';
            $baseQuery->where(function ($q) use ($term) {
                $q->where('rf.retail_number', 'like', $term)
                    ->orWhere('s.name', 'like', $term)
                    ->orWhere('o.nama_outlet', 'like', $term)
                    ->orWhere('wo.name', 'like', $term);
            });
        }
        if ($dateFrom) {
            $baseQuery->whereDate('rf.transaction_date', '>=', $dateFrom);
        }
        if ($dateTo) {
            $baseQuery->whereDate('rf.transaction_date', '<=', $dateTo);
        }
        if ($outletId) {
            $baseQuery->where('rf.outlet_id', $outletId);
        }

        $total = (clone $baseQuery)->count();
        $retailFoods = (clone $baseQuery)
            ->select(
                'rf.id as retail_food_id',
                'rf.retail_number',
                'rf.transaction_date',
                'rf.total_amount',
                'rf.notes',
                's.id as supplier_id',
                's.name as supplier_name',
                'creator.nama_lengkap as creator_name',
                'o.nama_outlet as outlet_name',
                'wo.name as warehouse_outlet_name'
            )
            ->orderByDesc('rf.transaction_date')
            ->skip(($page - 1) * $perPage)
            ->take($perPage)
            ->get();

        $result = [];
        $this->applyRemainingRetailContraBonTotals($retailFoods, 'retail_food');
        foreach ($retailFoods as $row) {
            $result[] = [
                'retail_food_id' => $row->retail_food_id,
                'retail_number' => $row->retail_number,
                'transaction_date' => $row->transaction_date,
                'total_amount' => $row->total_amount,
                'notes' => $row->notes,
                'supplier_id' => $row->supplier_id,
                'supplier_name' => $row->supplier_name,
                'creator_name' => $row->creator_name,
                'outlet_name' => $row->outlet_name,
                'warehouse_outlet_name' => $row->warehouse_outlet_name,
                'items' => [],
            ];
        }

        return response()->json([
            'data' => $result,
            'pagination' => [
                'current_page' => $page,
                'per_page' => $perPage,
                'total' => $total,
                'last_page' => (int) ceil($total / $perPage),
                'from' => $total > 0 ? (($page - 1) * $perPage) + 1 : 0,
                'to' => min($page * $perPage, $total),
            ],
        ]);
    }

    // API: Get Retail Food with contra bon payment method (include_items=true: perilaku lama; false: daftar ringkas)
    public function getRetailFoodContraBon(Request $request)
    {
        if (! $request->boolean('include_items', true)) {
            return $this->getRetailFoodContraBonListOnly($request);
        }

        try {
            // Get all retail foods in one query
            // Exclude those that already have contra bon
            $retailFoods = \DB::table('retail_food as rf')
                ->join('suppliers as s', 'rf.supplier_id', '=', 's.id')
                ->join('users as creator', 'rf.created_by', '=', 'creator.id')
                ->leftJoin('tbl_data_outlet as o', 'rf.outlet_id', '=', 'o.id_outlet')
                ->leftJoin('warehouse_outlets as wo', 'rf.warehouse_outlet_id', '=', 'wo.id')
                ->where('rf.payment_method', 'contra_bon')
                ->where('rf.status', 'approved')
                ->where(function ($availableRetail) {
                    $this->applyAvailableRetailContraBon($availableRetail, 'retail_food');
                })
                ->select(
                    'rf.id as retail_food_id',
                    'rf.retail_number',
                    'rf.transaction_date',
                    'rf.total_amount',
                    'rf.notes',
                    's.id as supplier_id',
                    's.name as supplier_name',
                    'creator.nama_lengkap as creator_name',
                    'o.nama_outlet as outlet_name',
                    'wo.name as warehouse_outlet_name'
                )
                ->orderByDesc('rf.transaction_date')
                ->limit(500) // Limit untuk performa
                ->get();

            if ($retailFoods->isEmpty()) {
                return response()->json([]);
            }

            // Batch query: Get all retail food IDs
            $retailFoodIds = $retailFoods->pluck('retail_food_id')->toArray();

            // Batch query: Get all items for all retail foods at once
            // Join ke items dan units untuk mendapatkan item_id dan unit_id
            $allItems = \DB::table('retail_food_items as rfi')
                ->leftJoin('items as i', function ($join) {
                    $join->on(\DB::raw('LOWER(i.name)'), '=', \DB::raw('LOWER(rfi.item_name)'));
                })
                ->leftJoin('units as u', function ($join) {
                    $join->on(\DB::raw('LOWER(u.name)'), '=', \DB::raw('LOWER(rfi.unit)'));
                })
                ->whereIn('rfi.retail_food_id', $retailFoodIds)
                ->select(
                    'rfi.retail_food_id',
                    'rfi.id',
                    'rfi.item_name',
                    'rfi.unit as unit_name',
                    'rfi.qty',
                    'rfi.price',
                    'i.id as item_id',
                    'u.id as unit_id'
                )
                ->get()
                ->groupBy('retail_food_id');

            // Hanya kirim item yang belum dimasukkan ke Contra Bon.
            $allItems = $this->filterRemainingRetailContraBonItems($allItems->flatten(1), 'retail_food')
                ->groupBy('retail_food_id');
            $this->applyRemainingRetailContraBonTotals($retailFoods, 'retail_food');

            // Build result array
            $result = [];
            foreach ($retailFoods as $row) {
                $items = $allItems->get($row->retail_food_id, collect());

                // Skip if no items
                if ($items->isEmpty()) {
                    continue;
                }

                $result[] = [
                    'retail_food_id' => $row->retail_food_id,
                    'retail_number' => $row->retail_number,
                    'transaction_date' => $row->transaction_date,
                    'total_amount' => $row->total_amount,
                    'notes' => $row->notes,
                    'supplier_id' => $row->supplier_id,
                    'supplier_name' => $row->supplier_name,
                    'creator_name' => $row->creator_name,
                    'outlet_name' => $row->outlet_name,
                    'warehouse_outlet_name' => $row->warehouse_outlet_name,
                    'items' => $items->values(),
                ];
            }

            return response()->json($result);
        } catch (\Exception $e) {
            \Log::error('Error in getRetailFoodContraBon: ' . $e->getMessage());

            return response()->json(['error' => 'Gagal mengambil data Retail Food: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Satu Retail Food lengkap dengan line items (setelah dipilih dari daftar ringkas).
     */
    public function getRetailFoodContraBonDetail($id)
    {
        try {
            $id = (int) $id;
            $row = \DB::table('retail_food as rf')
                ->join('suppliers as s', 'rf.supplier_id', '=', 's.id')
                ->join('users as creator', 'rf.created_by', '=', 'creator.id')
                ->leftJoin('tbl_data_outlet as o', 'rf.outlet_id', '=', 'o.id_outlet')
                ->leftJoin('warehouse_outlets as wo', 'rf.warehouse_outlet_id', '=', 'wo.id')
                ->where('rf.id', $id)
                ->where('rf.payment_method', 'contra_bon')
                ->where('rf.status', 'approved')
                ->where(function ($availableRetail) use ($id) {
                    $this->applyAvailableRetailContraBon($availableRetail, 'retail_food', $id);
                })
                ->select(
                    'rf.id as retail_food_id',
                    'rf.retail_number',
                    'rf.transaction_date',
                    'rf.total_amount',
                    'rf.notes',
                    's.id as supplier_id',
                    's.name as supplier_name',
                    'creator.nama_lengkap as creator_name',
                    'o.nama_outlet as outlet_name',
                    'wo.name as warehouse_outlet_name'
                )
                ->first();

            if (! $row) {
                return response()->json(['error' => 'Retail Food tidak ditemukan atau sudah dipakai'], 404);
            }

            $items = \DB::table('retail_food_items as rfi')
                ->leftJoin('items as i', function ($join) {
                    $join->on(\DB::raw('LOWER(i.name)'), '=', \DB::raw('LOWER(rfi.item_name)'));
                })
                ->leftJoin('units as u', function ($join) {
                    $join->on(\DB::raw('LOWER(u.name)'), '=', \DB::raw('LOWER(rfi.unit)'));
                })
                ->where('rfi.retail_food_id', $id)
                ->select(
                    'rfi.retail_food_id',
                    'rfi.id',
                    'rfi.item_name',
                    'rfi.unit as unit_name',
                    'rfi.qty',
                    'rfi.price',
                    'i.id as item_id',
                    'u.id as unit_id'
                )
                ->get();

            // Sembunyikan item yang sudah dibuat Contra Bon sebelumnya.
            $items = $this->filterRemainingRetailContraBonItems($items, 'retail_food');
            $this->applyRemainingRetailContraBonTotals([$row], 'retail_food');

            if ($items->isEmpty()) {
                return response()->json(['error' => 'Tidak ada item untuk Retail Food ini'], 422);
            }

            return response()->json([
                'retail_food_id' => $row->retail_food_id,
                'retail_number' => $row->retail_number,
                'transaction_date' => $row->transaction_date,
                'total_amount' => $row->total_amount,
                'notes' => $row->notes,
                'supplier_id' => $row->supplier_id,
                'supplier_name' => $row->supplier_name,
                'creator_name' => $row->creator_name,
                'outlet_name' => $row->outlet_name,
                'warehouse_outlet_name' => $row->warehouse_outlet_name,
                'items' => $items->values(),
            ]);
        } catch (\Exception $e) {
            \Log::error('Error in getRetailFoodContraBonDetail: ' . $e->getMessage());

            return response()->json(['error' => 'Gagal mengambil detail Retail Food: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Daftar ringkas Warehouse Retail Food (tanpa line items).
     */
    private function getWarehouseRetailFoodContraBonListOnly(Request $request)
    {
        $perPage = min(max((int) $request->get('per_page', 50), 1), 100);
        $page = max((int) $request->get('page', 1), 1);
        $search = trim((string) $request->get('search', ''));
        $dateFrom = $request->input('date_from');
        $dateTo = $request->input('date_to');
        $warehouseId = $request->filled('warehouse_id') ? (int) $request->input('warehouse_id') : null;

        $baseQuery = \DB::table('retail_warehouse_food as rwf')
            ->join('suppliers as s', 'rwf.supplier_id', '=', 's.id')
            ->join('users as creator', 'rwf.created_by', '=', 'creator.id')
            ->leftJoin('warehouses as w', 'rwf.warehouse_id', '=', 'w.id')
            ->leftJoin('warehouse_division as wd', 'rwf.warehouse_division_id', '=', 'wd.id')
            ->where('rwf.payment_method', 'contra_bon')
            ->where('rwf.status', 'approved')
            ->where(function ($availableRetail) {
                $this->applyAvailableRetailContraBon($availableRetail, 'warehouse_retail_food');
            })
            ->whereExists(function ($query) {
                $query->select(\DB::raw(1))
                    ->from('retail_warehouse_food_items as rwfi')
                    ->whereColumn('rwfi.retail_warehouse_food_id', 'rwf.id');
            });

        if ($search !== '') {
            $term = '%'.$search.'%';
            $baseQuery->where(function ($q) use ($term) {
                $q->where('rwf.retail_number', 'like', $term)
                    ->orWhere('s.name', 'like', $term)
                    ->orWhere('w.name', 'like', $term)
                    ->orWhere('wd.name', 'like', $term);
            });
        }
        if ($dateFrom) {
            $baseQuery->whereDate('rwf.transaction_date', '>=', $dateFrom);
        }
        if ($dateTo) {
            $baseQuery->whereDate('rwf.transaction_date', '<=', $dateTo);
        }
        if ($warehouseId) {
            $baseQuery->where('rwf.warehouse_id', $warehouseId);
        }

        $total = (clone $baseQuery)->count();
        $warehouseRetailFoods = (clone $baseQuery)
            ->select(
                'rwf.id as retail_warehouse_food_id',
                'rwf.retail_number',
                'rwf.transaction_date',
                'rwf.total_amount',
                'rwf.notes',
                's.id as supplier_id',
                's.name as supplier_name',
                'creator.nama_lengkap as creator_name',
                'w.name as warehouse_name',
                'wd.name as warehouse_division_name'
            )
            ->orderByDesc('rwf.transaction_date')
            ->skip(($page - 1) * $perPage)
            ->take($perPage)
            ->get();

        $result = [];
        $this->applyRemainingRetailContraBonTotals($warehouseRetailFoods, 'warehouse_retail_food');
        foreach ($warehouseRetailFoods as $row) {
            $result[] = [
                'retail_warehouse_food_id' => $row->retail_warehouse_food_id,
                'retail_number' => $row->retail_number,
                'transaction_date' => $row->transaction_date,
                'total_amount' => $row->total_amount,
                'notes' => $row->notes,
                'supplier_id' => $row->supplier_id,
                'supplier_name' => $row->supplier_name,
                'creator_name' => $row->creator_name,
                'warehouse_name' => $row->warehouse_name,
                'warehouse_division_name' => $row->warehouse_division_name,
                'items' => [],
            ];
        }

        return response()->json([
            'data' => $result,
            'pagination' => [
                'current_page' => $page,
                'per_page' => $perPage,
                'total' => $total,
                'last_page' => (int) ceil($total / $perPage),
                'from' => $total > 0 ? (($page - 1) * $perPage) + 1 : 0,
                'to' => min($page * $perPage, $total),
            ],
        ]);
    }

    // API: Get Warehouse Retail Food with contra bon payment method
    public function getWarehouseRetailFoodContraBon(Request $request)
    {
        if (! $request->boolean('include_items', true)) {
            return $this->getWarehouseRetailFoodContraBonListOnly($request);
        }

        try {
            // Get all warehouse retail foods in one query
            // Exclude those that already have contra bon
            $warehouseRetailFoods = \DB::table('retail_warehouse_food as rwf')
                ->join('suppliers as s', 'rwf.supplier_id', '=', 's.id')
                ->join('users as creator', 'rwf.created_by', '=', 'creator.id')
                ->leftJoin('warehouses as w', 'rwf.warehouse_id', '=', 'w.id')
                ->leftJoin('warehouse_division as wd', 'rwf.warehouse_division_id', '=', 'wd.id')
                ->where('rwf.payment_method', 'contra_bon')
                ->where('rwf.status', 'approved')
                ->where(function ($availableRetail) {
                    $this->applyAvailableRetailContraBon($availableRetail, 'warehouse_retail_food');
                })
                ->select(
                    'rwf.id as retail_warehouse_food_id',
                    'rwf.retail_number',
                    'rwf.transaction_date',
                    'rwf.total_amount',
                    'rwf.notes',
                    's.id as supplier_id',
                    's.name as supplier_name',
                    'creator.nama_lengkap as creator_name',
                    'w.name as warehouse_name',
                    'wd.name as warehouse_division_name'
                )
                ->orderByDesc('rwf.transaction_date')
                ->limit(500) // Limit untuk performa
                ->get();

            if ($warehouseRetailFoods->isEmpty()) {
                return response()->json([]);
            }

            // Batch query: Get all warehouse retail food IDs
            $warehouseRetailFoodIds = $warehouseRetailFoods->pluck('retail_warehouse_food_id')->toArray();

            // Batch query: Get all items for all warehouse retail foods at once
            // Join ke items dan units untuk mendapatkan item_id dan unit_id
            $allItems = \DB::table('retail_warehouse_food_items as rwfi')
                ->leftJoin('items as i', function ($join) {
                    $join->on(\DB::raw('LOWER(i.name)'), '=', \DB::raw('LOWER(rwfi.item_name)'));
                })
                ->leftJoin('units as u', function ($join) {
                    $join->on(\DB::raw('LOWER(u.name)'), '=', \DB::raw('LOWER(rwfi.unit)'));
                })
                ->whereIn('rwfi.retail_warehouse_food_id', $warehouseRetailFoodIds)
                ->select(
                    'rwfi.retail_warehouse_food_id',
                    'rwfi.id',
                    'rwfi.item_name',
                    'rwfi.unit as unit_name',
                    'rwfi.qty',
                    'rwfi.price',
                    'i.id as item_id',
                    'u.id as unit_id'
                )
                ->get()
                ->groupBy('retail_warehouse_food_id');

            // Hanya kirim item yang belum dimasukkan ke Contra Bon.
            $allItems = $this->filterRemainingRetailContraBonItems($allItems->flatten(1), 'warehouse_retail_food')
                ->groupBy('retail_warehouse_food_id');
            $this->applyRemainingRetailContraBonTotals($warehouseRetailFoods, 'warehouse_retail_food');

            // Build result array
            $result = [];
            foreach ($warehouseRetailFoods as $row) {
                $items = $allItems->get($row->retail_warehouse_food_id, collect());

                // Skip if no items
                if ($items->isEmpty()) {
                    continue;
                }

                $result[] = [
                    'retail_warehouse_food_id' => $row->retail_warehouse_food_id,
                    'retail_number' => $row->retail_number,
                    'transaction_date' => $row->transaction_date,
                    'total_amount' => $row->total_amount,
                    'notes' => $row->notes,
                    'supplier_id' => $row->supplier_id,
                    'supplier_name' => $row->supplier_name,
                    'creator_name' => $row->creator_name,
                    'warehouse_name' => $row->warehouse_name,
                    'warehouse_division_name' => $row->warehouse_division_name,
                    'items' => $items->values(),
                ];
            }

            return response()->json($result);
        } catch (\Exception $e) {
            \Log::error('Error in getWarehouseRetailFoodContraBon: ' . $e->getMessage());

            return response()->json(['error' => 'Gagal mengambil data Warehouse Retail Food: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Satu Warehouse Retail Food lengkap dengan line items.
     */
    public function getWarehouseRetailFoodContraBonDetail($id)
    {
        try {
            $id = (int) $id;
            $row = \DB::table('retail_warehouse_food as rwf')
                ->join('suppliers as s', 'rwf.supplier_id', '=', 's.id')
                ->join('users as creator', 'rwf.created_by', '=', 'creator.id')
                ->leftJoin('warehouses as w', 'rwf.warehouse_id', '=', 'w.id')
                ->leftJoin('warehouse_division as wd', 'rwf.warehouse_division_id', '=', 'wd.id')
                ->where('rwf.id', $id)
                ->where('rwf.payment_method', 'contra_bon')
                ->where('rwf.status', 'approved')
                ->where(function ($availableRetail) use ($id) {
                    $this->applyAvailableRetailContraBon($availableRetail, 'warehouse_retail_food', $id);
                })
                ->select(
                    'rwf.id as retail_warehouse_food_id',
                    'rwf.retail_number',
                    'rwf.transaction_date',
                    'rwf.total_amount',
                    'rwf.notes',
                    's.id as supplier_id',
                    's.name as supplier_name',
                    'creator.nama_lengkap as creator_name',
                    'w.name as warehouse_name',
                    'wd.name as warehouse_division_name'
                )
                ->first();

            if (! $row) {
                return response()->json(['error' => 'Warehouse Retail Food tidak ditemukan atau sudah dipakai'], 404);
            }

            $items = \DB::table('retail_warehouse_food_items as rwfi')
                ->leftJoin('items as i', function ($join) {
                    $join->on(\DB::raw('LOWER(i.name)'), '=', \DB::raw('LOWER(rwfi.item_name)'));
                })
                ->leftJoin('units as u', function ($join) {
                    $join->on(\DB::raw('LOWER(u.name)'), '=', \DB::raw('LOWER(rwfi.unit)'));
                })
                ->where('rwfi.retail_warehouse_food_id', $id)
                ->select(
                    'rwfi.retail_warehouse_food_id',
                    'rwfi.id',
                    'rwfi.item_name',
                    'rwfi.unit as unit_name',
                    'rwfi.qty',
                    'rwfi.price',
                    'i.id as item_id',
                    'u.id as unit_id'
                )
                ->get();

            // Sembunyikan item yang sudah dibuat Contra Bon sebelumnya.
            $items = $this->filterRemainingRetailContraBonItems($items, 'warehouse_retail_food');
            $this->applyRemainingRetailContraBonTotals([$row], 'warehouse_retail_food');

            if ($items->isEmpty()) {
                return response()->json(['error' => 'Tidak ada item untuk transaksi ini'], 422);
            }

            return response()->json([
                'retail_warehouse_food_id' => $row->retail_warehouse_food_id,
                'retail_number' => $row->retail_number,
                'transaction_date' => $row->transaction_date,
                'total_amount' => $row->total_amount,
                'notes' => $row->notes,
                'supplier_id' => $row->supplier_id,
                'supplier_name' => $row->supplier_name,
                'creator_name' => $row->creator_name,
                'warehouse_name' => $row->warehouse_name,
                'warehouse_division_name' => $row->warehouse_division_name,
                'items' => $items->values(),
            ]);
        } catch (\Exception $e) {
            \Log::error('Error in getWarehouseRetailFoodContraBonDetail: ' . $e->getMessage());

            return response()->json(['error' => 'Gagal mengambil detail Warehouse Retail Food: ' . $e->getMessage()], 500);
        }
    }

    public function edit($id)
    {
        $user = Auth::user();
        
        // Validasi: Finance Manager (160), Assistant Manager Finance (317), atau Superadmin
        $canEditByJabatan = in_array((int) $user->id_jabatan, [160, 317], true) && $user->status == 'A';
        $isSuperadmin = $user->id_role === '5af56935b011a' && $user->status === 'A';
        
        if (!$canEditByJabatan && !$isSuperadmin) {
            return back()->withErrors(['error' => 'Hanya Finance Manager, Assistant Manager Finance, dan Superadmin yang dapat mengedit Contra Bon.']);
        }
        
        $contraBon = ContraBon::with([
            'supplier',
            'purchaseOrder',
            'sources',
            'sources.purchaseOrder',
            'sources.retailFood',
            'sources.warehouseRetailFood',
            'sources.retailNonFood',
            'sources.retailNonFood.categoryBudget',
            'items.item',
            'items.unit',
            'items.grItem' => function($query) {
                $query->with(['item', 'unit']);
            },
            'creator',
            'approver',
            'financeManager',
            'gmFinance'
        ])->findOrFail($id);

        // Add source information and discount info for purchase orders
        if ($contraBon->source_type === 'purchase_order' && $contraBon->purchaseOrder) {
            $po = $contraBon->purchaseOrder;
            
            // Get PO discount information
            $contraBon->po_discount_info = [
                'discount_total_percent' => $po->discount_total_percent ?? 0,
                'discount_total_amount' => $po->discount_total_amount ?? 0,
                'subtotal' => $po->subtotal ?? 0,
                'grand_total' => $po->grand_total ?? 0,
            ];
            
            // Add discount info to items and fix missing item/unit from GR
            $contraBon->items->each(function($item) {
                // Pastikan item_name dan unit_name selalu ada
                // Prioritas: 1. Dari relasi item/unit, 2. Dari grItem, 3. Query langsung dari database
                
                // Ambil item_name
                if (!$item->item_name) {
                    if ($item->item && $item->item->name) {
                        $item->item_name = $item->item->name;
                    } elseif ($item->grItem && $item->grItem->item && $item->grItem->item->name) {
                        $item->item_name = $item->grItem->item->name;
                    } elseif ($item->item_id) {
                        // Query langsung dari database jika relasi tidak ter-load
                        $itemData = DB::table('items')->where('id', $item->item_id)->first();
                        if ($itemData && $itemData->name) {
                            $item->item_name = $itemData->name;
                            // Set relasi juga jika belum ada
                            if (!$item->item) {
                                $item->setRelation('item', \App\Models\Item::find($item->item_id));
                            }
                        } elseif ($item->gr_item_id) {
                            // Fallback: ambil dari GR item
                            $grItem = DB::table('food_good_receive_items as gri')
                                ->join('items as i', 'gri.item_id', '=', 'i.id')
                                ->where('gri.id', $item->gr_item_id)
                                ->select('i.name as item_name')
                                ->first();
                            if ($grItem && $grItem->item_name) {
                                $item->item_name = $grItem->item_name;
                            }
                        }
                    }
                }
                
                // Ambil unit_name
                if (!$item->unit_name) {
                    if ($item->unit && $item->unit->name) {
                        $item->unit_name = $item->unit->name;
                    } elseif ($item->grItem && $item->grItem->unit && $item->grItem->unit->name) {
                        $item->unit_name = $item->grItem->unit->name;
                    } elseif ($item->unit_id) {
                        // Query langsung dari database jika relasi tidak ter-load
                        $unitData = DB::table('units')->where('id', $item->unit_id)->first();
                        if ($unitData && $unitData->name) {
                            $item->unit_name = $unitData->name;
                            // Set relasi juga jika belum ada
                            if (!$item->unit) {
                                $item->setRelation('unit', \App\Models\Unit::find($item->unit_id));
                            }
                        } elseif ($item->gr_item_id) {
                            // Fallback: ambil dari GR item
                            $grItem = DB::table('food_good_receive_items as gri')
                                ->join('units as u', 'gri.unit_id', '=', 'u.id')
                                ->where('gri.id', $item->gr_item_id)
                                ->select('u.name as unit_name')
                                ->first();
                            if ($grItem && $grItem->unit_name) {
                                $item->unit_name = $grItem->unit_name;
                            }
                        }
                    }
                }
                
                if ($item->po_item_id) {
                    $poItem = PurchaseOrderFoodItem::find($item->po_item_id);
                    if ($poItem) {
                        $item->discount_percent = $poItem->discount_percent ?? 0;
                        $item->specification = $poItem->specification ?? null;
                        $item->brand = $poItem->brand ?? null;
                        $item->discount_amount = $poItem->discount_amount ?? 0;
                        
                        // Calculate total based on Contra Bon item quantity (not PO item quantity)
                        // Formula: (price * contra_bon_quantity) - (discount proportional to quantity)
                        $contraBonQuantity = $item->quantity ?? 0;
                        $poQuantity = $poItem->quantity ?? 1; // Avoid division by zero
                        $price = $poItem->price ?? 0;
                        
                        // Calculate subtotal for Contra Bon quantity
                        $subtotal = $price * $contraBonQuantity;
                        
                        // Calculate discount proportional to quantity ratio
                        $quantityRatio = $poQuantity > 0 ? ($contraBonQuantity / $poQuantity) : 0;
                        $discount = 0;
                        
                        if ($poItem->discount_percent > 0) {
                            // Discount percent applies to subtotal
                            $discount = $subtotal * ($poItem->discount_percent / 100);
                        } elseif ($poItem->discount_amount > 0) {
                            // Discount amount is proportional to quantity
                            $discount = $poItem->discount_amount * $quantityRatio;
                        }
                        
                        $item->po_item_total = $subtotal - $discount;
                    }
                }
            });
        }

        $this->enrichContraBonForEditForm($contraBon);

        $outlets = DB::table('tbl_data_outlet')
            ->where('status', 'A')
            ->where('is_outlet', 1)
            ->select('id_outlet as id', 'nama_outlet as name')
            ->orderBy('nama_outlet')
            ->get();

        $warehouses = DB::table('warehouses')
            ->select('id', 'name')
            ->orderBy('name')
            ->get();

        return inertia('ContraBon/Form', [
            'contraBon' => $contraBon,
            'outlets' => $outlets,
            'warehouses' => $warehouses,
        ]);
    }

    /**
     * Siapkan po_id/gr_id untuk form edit (data sering hanya ada di sources / gr_item).
     */
    private function enrichContraBonForEditForm(ContraBon $contraBon): void
    {
        $poSource = $contraBon->sources
            ? $contraBon->sources->firstWhere('source_type', 'purchase_order')
            : null;

        if ($poSource) {
            $contraBon->setAttribute('gr_id', $poSource->gr_id);
            if (!$contraBon->po_id) {
                $contraBon->setAttribute('po_id', $poSource->po_id);
            }
        }

        if (!$contraBon->getAttribute('gr_id')) {
            $firstGrItemId = $contraBon->items->firstWhere('gr_item_id', '!=', null)?->gr_item_id;
            if ($firstGrItemId) {
                $grRow = DB::table('food_good_receive_items')->where('id', $firstGrItemId)->first();
                if ($grRow) {
                    $contraBon->setAttribute('gr_id', $grRow->good_receive_id);
                    if (!$contraBon->po_id) {
                        $contraBon->setAttribute(
                            'po_id',
                            DB::table('food_good_receives')->where('id', $grRow->good_receive_id)->value('po_id')
                        );
                    }
                }
            }
        }

        $defaultPoId = $contraBon->po_id;
        $defaultGrId = $contraBon->getAttribute('gr_id');

        $contraBon->items->each(function ($item) use ($defaultPoId, $defaultGrId, $contraBon) {
            $item->source_type = $item->source_type ?? $contraBon->source_type ?? 'purchase_order';
            $item->po_id = $item->po_id ?? $defaultPoId;
            $item->gr_id = $item->gr_id ?? $defaultGrId;

            if ($item->gr_item_id) {
                $grRow = DB::table('food_good_receive_items')->where('id', $item->gr_item_id)->first();
                if ($grRow) {
                    $item->gr_id = $grRow->good_receive_id;
                    $item->po_id = DB::table('food_good_receives')->where('id', $grRow->good_receive_id)->value('po_id')
                        ?? $item->po_id;
                }
            }
        });
    }

    /**
     * Isi po_id/gr_id dari data existing saat update (mis. user hanya ubah harga).
     */
    private function mergeMissingPurchaseOrderIdsForUpdate(Request $request, ContraBon $contraBon): void
    {
        if ($request->input('source_type', $contraBon->source_type) !== 'purchase_order') {
            return;
        }

        if ($request->filled('po_id') && $request->filled('gr_id')) {
            return;
        }

        $existingPoSource = $contraBon->sources()
            ->where('source_type', 'purchase_order')
            ->whereNotNull('gr_id')
            ->first();

        if ($existingPoSource) {
            $request->merge([
                'po_id' => $request->input('po_id') ?: $existingPoSource->po_id,
                'gr_id' => $request->input('gr_id') ?: $existingPoSource->gr_id,
            ]);

            return;
        }

        $grItemId = collect($request->input('items', []))
            ->pluck('gr_item_id')
            ->filter()
            ->first()
            ?? $contraBon->items()->whereNotNull('gr_item_id')->value('gr_item_id');

        if (!$grItemId) {
            return;
        }

        $grRow = DB::table('food_good_receive_items')->where('id', $grItemId)->first();
        if (!$grRow) {
            return;
        }

        $request->merge([
            'gr_id' => $request->input('gr_id') ?: $grRow->good_receive_id,
            'po_id' => $request->input('po_id')
                ?: DB::table('food_good_receives')->where('id', $grRow->good_receive_id)->value('po_id')
                ?: $contraBon->po_id,
        ]);
    }

    public function update(Request $request, $id)
    {
        $user = Auth::user();
        
        // Validasi: Finance Manager (160), Assistant Manager Finance (317), atau Superadmin
        $canEditByJabatan = in_array((int) $user->id_jabatan, [160, 317], true) && $user->status == 'A';
        $isSuperadmin = $user->id_role === '5af56935b011a' && $user->status === 'A';
        
        if (!$canEditByJabatan && !$isSuperadmin) {
            if ($request->expectsJson() || $request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Hanya Finance Manager, Assistant Manager Finance, dan Superadmin yang dapat mengedit Contra Bon.'
                ], 403);
            }
            return back()->withErrors(['error' => 'Hanya Finance Manager, Assistant Manager Finance, dan Superadmin yang dapat mengedit Contra Bon.']);
        }
        
        $contraBon = ContraBon::findOrFail($id);

        $this->mergeMissingPurchaseOrderIdsForUpdate($request, $contraBon);
        
        // Gunakan logika yang sama dengan store, tapi untuk update
        $sourceType = $request->input('source_type', $contraBon->source_type ?? 'purchase_order');
        
        $rules = [
            'date' => 'required|date',
            'items' => 'required|array',
            'items.*.quantity' => 'required|numeric|min:0',
            'items.*.price' => 'required|numeric|min:0',
            'notes' => 'nullable|string',
            'image' => 'nullable|image|max:2048',
            'supplier_invoice_number' => 'nullable|string|max:100',
            'supplier_invoice_date' => 'nullable|date',
            'source_type' => 'nullable|in:purchase_order,retail_food,warehouse_retail_food,retail_non_food',
        ];
        
        // Conditional validation based on source_type
        if ($sourceType === 'purchase_order') {
            $rules['po_id'] = 'required|exists:purchase_order_foods,id';
            $rules['gr_id'] = 'required|exists:food_good_receives,id';
            $rules['items.*.item_id'] = 'nullable|exists:items,id';
            $rules['items.*.unit_id'] = 'nullable|exists:units,id';
            $rules['items.*.gr_item_id'] = 'nullable|exists:food_good_receive_items,id';
        } else {
            $rules['source_id'] = 'required';
            $rules['items.*.item_id'] = 'nullable|exists:items,id';
            $rules['items.*.unit_id'] = 'nullable|exists:units,id';
            foreach ($request->input('items', []) as $index => $item) {
                $itemId = $item['item_id'] ?? null;
                $unitId = $item['unit_id'] ?? null;
                if ($itemId === 'null' || $itemId === '' || $itemId === null) {
                    $rules["items.{$index}.item_name"] = 'required|string';
                }
                if ($unitId === 'null' || $unitId === '' || $unitId === null) {
                    $rules["items.{$index}.unit_name"] = 'required|string';
                }
            }
        }
        
        try {
            $request->validate($rules);
        } catch (\Illuminate\Validation\ValidationException $e) {
            \Log::error('Contra Bon update validation failed', [
                'errors' => $e->errors(),
                'request_data' => $request->except(['image']),
            ]);
            
            if (($request->wantsJson() || $request->ajax() || $request->expectsJson()) && !$request->header('X-Inertia')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validasi gagal',
                    'errors' => $e->errors()
                ], 422);
            }
            
            throw $e;
        }

        DB::beginTransaction();
        try {
            // Cegah edit menambahkan item yang sudah dipakai Contra Bon lain.
            $this->validateRetailContraBonItems($request, (int) $contraBon->id);

            // Simpan kondisi sebelum item dan total diganti.
            $oldSnapshot = $this->contraBonActivitySnapshot($contraBon);

            $sourceType = $request->input('source_type', $contraBon->source_type ?? 'purchase_order');
            $sourceId = $request->input('source_id');
            $supplierId = null;
            $poId = null;
            $grId = null;

            // Handle different source types (same as store)
            if ($sourceType === 'purchase_order') {
                $po = PurchaseOrderFood::findOrFail($request->po_id);
                $supplierId = $po->supplier_id;
                $poId = $po->id;
                $grId = $request->input('gr_id');
            } elseif ($sourceType === 'retail_food') {
                $sourceIdInt = is_numeric($sourceId) ? (int)$sourceId : $sourceId;
                $retailFood = \App\Models\RetailFood::findOrFail($sourceIdInt);
                $supplierId = $retailFood->supplier_id;
            } elseif ($sourceType === 'warehouse_retail_food') {
                $sourceIdInt = is_numeric($sourceId) ? (int)$sourceId : $sourceId;
                $warehouseRetailFood = \App\Models\RetailWarehouseFood::findOrFail($sourceIdInt);
                $supplierId = $warehouseRetailFood->supplier_id;
            } elseif ($sourceType === 'retail_non_food') {
                $sourceIdInt = is_numeric($sourceId) ? (int)$sourceId : $sourceId;
                $retailNonFood = \App\Models\RetailNonFood::findOrFail($sourceIdInt);
                $supplierId = $retailNonFood->supplier_id;
            }
            
            // Calculate total amount with discount (same as store)
            $subtotal = collect($request->items)->sum(function ($item) {
                $quantity = floatval($item['quantity'] ?? 0);
                $price = floatval($item['price'] ?? 0);
                $subtotalItem = $quantity * $price;
                
                $discountPercent = floatval($item['discount_percent'] ?? 0);
                $discountAmount = floatval($item['discount_amount'] ?? 0);
                
                if ($discountPercent > 0) {
                    $discount = $subtotalItem * ($discountPercent / 100);
                } else if ($discountAmount > 0) {
                    $discount = $discountAmount;
                } else {
                    $discount = 0;
                }
                
                return $subtotalItem - $discount;
            });
            
            $discountTotalPercent = floatval($request->discount_total_percent ?? 0);
            $discountTotalAmount = floatval($request->discount_total_amount ?? 0);
            
            $discountTotal = 0;
            if ($discountTotalPercent > 0) {
                $discountTotal = $subtotal * ($discountTotalPercent / 100);
            } else if ($discountTotalAmount > 0) {
                $discountTotal = $discountTotalAmount;
            }
            
            $totalAmount = $subtotal - $discountTotal;

            // Handle image upload
            $imagePath = $contraBon->image_path;
            if ($request->hasFile('image')) {
                // Delete old image if exists
                if ($imagePath && \Storage::disk('public')->exists($imagePath)) {
                    \Storage::disk('public')->delete($imagePath);
                }
                $imagePath = $request->file('image')->store('contra_bon_images', 'public');
            }

            $sourceIdForSave = null;
            if ($sourceType === 'retail_food' || $sourceType === 'warehouse_retail_food' || $sourceType === 'retail_non_food') {
                $sourceIdForSave = is_numeric($sourceId) ? (int)$sourceId : $sourceId;
            }
            
            // Update contra bon
            $contraBonData = [
                'date' => $request->date,
                'supplier_id' => $supplierId,
                'total_amount' => $totalAmount,
                'discount_total_percent' => $discountTotalPercent,
                'discount_total_amount' => $discountTotalAmount,
                'notes' => $request->notes,
                'image_path' => $imagePath,
                'supplier_invoice_number' => $request->supplier_invoice_number,
                'supplier_invoice_date' => $request->filled('supplier_invoice_date')
                    ? $request->supplier_invoice_date
                    : null,
                'source_type' => $sourceType,
            ];
            
            if ($sourceIdForSave !== null) {
                $contraBonData['source_id'] = $sourceIdForSave;
            }
            
            if ($poId !== null) {
                $contraBonData['po_id'] = $poId;
            }
            
            $contraBon->update($contraBonData);
            
            // Delete existing sources and items
            $contraBon->sources()->delete();
            $contraBon->items()->delete();
            
            // Save multiple sources (same as store)
            $sources = $request->input('sources', []);
            if (empty($sources) && $request->input('source_type')) {
                $sourceIdForPivot = null;
                if ($sourceType === 'purchase_order') {
                    $sourceIdForPivot = $poId;
                } else {
                    $sourceIdForPivot = $sourceIdForSave;
                }
                
                $sources = [[
                    'source_type' => $sourceType,
                    'source_id' => $sourceIdForPivot,
                    'po_id' => $poId,
                    'gr_id' => $grId,
                ]];
            }
            
            foreach ($sources as $source) {
                $sourceTypeForSource = $source['source_type'] ?? $sourceType;
                $sourceIdForSource = $source['source_id'] ?? null;
                
                if ($sourceIdForSource === 'undefined' || $sourceIdForSource === 'null' || $sourceIdForSource === '') {
                    $sourceIdForSource = null;
                }
                
                if ($sourceTypeForSource === 'purchase_order') {
                    if ($sourceIdForSource === null || $sourceIdForSource === '' || $sourceIdForSource === 'null' || $sourceIdForSource === 'undefined') {
                        $sourceIdForSource = $source['po_id'] ?? $poId;
                    }
                }
                
                if ($sourceIdForSource !== null && $sourceIdForSource !== '' && $sourceIdForSource !== 'null' && $sourceIdForSource !== 'undefined') {
                    if (is_numeric($sourceIdForSource)) {
                        $sourceIdForSource = (int)$sourceIdForSource;
                    } else {
                        if ($sourceTypeForSource === 'purchase_order') {
                            $sourceIdForSource = $source['po_id'] ?? $poId;
                        } else {
                            $sourceIdForSource = null;
                        }
                    }
                } else {
                    $sourceIdForSource = null;
                }
                
                if ($sourceTypeForSource === 'purchase_order' && $sourceIdForSource === null) {
                    $sourceIdForSource = $source['po_id'] ?? $poId;
                }
                
                ContraBonSource::create([
                    'contra_bon_id' => $contraBon->id,
                    'source_type' => $sourceTypeForSource,
                    'source_id' => $sourceIdForSource,
                    'po_id' => $source['po_id'] ?? ($sourceTypeForSource === 'purchase_order' ? $poId : null),
                    'gr_id' => $source['gr_id'] ?? ($sourceTypeForSource === 'purchase_order' ? $grId : null),
                ]);
            }
            
            // Create contra bon items (same logic as store)
            foreach ($request->items as $item) {
                $itemId = $item['item_id'] ?? null;
                $unitId = $item['unit_id'] ?? null;
                
                if ($itemId === 'null' || $itemId === '' || $itemId === null || (is_string($itemId) && strtolower(trim($itemId)) === 'null')) {
                    $itemId = null;
                } else {
                    $itemId = is_numeric($itemId) ? (int)$itemId : $itemId;
                }
                
                if ($unitId === 'null' || $unitId === '' || $unitId === null || (is_string($unitId) && strtolower(trim($unitId)) === 'null')) {
                    $unitId = null;
                } else {
                    $unitId = is_numeric($unitId) ? (int)$unitId : $unitId;
                }
                
                $grItemId = $item['gr_item_id'] ?? null;
                if ($grItemId === 'null' || $grItemId === '' || $grItemId === null) {
                    $grItemId = null;
                } else {
                    $grItemId = is_numeric($grItemId) ? (int)$grItemId : $grItemId;
                }
                
                if ($sourceType === 'purchase_order' && (!$itemId || !$unitId) && $grItemId) {
                    $grItem = DB::table('food_good_receive_items as gri')
                        ->where('gri.id', $grItemId)
                        ->select('gri.item_id', 'gri.unit_id')
                        ->first();
                    
                    if ($grItem) {
                        if (!$itemId && $grItem->item_id) {
                            $itemId = $grItem->item_id;
                        }
                        if (!$unitId && $grItem->unit_id) {
                            $unitId = $grItem->unit_id;
                        }
                    }
                }
                
                // Find item by name if needed
                if (!$itemId && isset($item['item_name']) && !empty(trim($item['item_name']))) {
                    $itemName = trim($item['item_name']);
                    $foundItem = \DB::table('items')->where('name', $itemName)->first();
                    if (!$foundItem) {
                        $foundItem = \DB::table('items')->whereRaw('LOWER(name) = LOWER(?)', [$itemName])->first();
                    }
                    if (!$foundItem) {
                        $foundItem = \DB::table('items')->whereRaw('LOWER(name) LIKE LOWER(?)', ['%' . $itemName . '%'])->first();
                    }
                    if ($foundItem) {
                        $itemId = $foundItem->id;
                    } else {
                        throw new \Exception("Item dengan nama '{$itemName}' tidak ditemukan di database.");
                    }
                }
                
                // Find unit by name if needed
                if (!$unitId && isset($item['unit_name']) && !empty(trim($item['unit_name']))) {
                    $unitName = trim($item['unit_name']);
                    $foundUnit = \DB::table('units')->where('name', $unitName)->first();
                    if (!$foundUnit) {
                        $foundUnit = \DB::table('units')->whereRaw('LOWER(name) = LOWER(?)', [$unitName])->first();
                    }
                    if (!$foundUnit) {
                        $foundUnit = \DB::table('units')->whereRaw('LOWER(name) LIKE LOWER(?)', ['%' . $unitName . '%'])->first();
                    }
                    if ($foundUnit) {
                        $unitId = $foundUnit->id;
                    } else {
                        throw new \Exception("Unit dengan nama '{$unitName}' tidak ditemukan di database.");
                    }
                }
                
                if (!$itemId) {
                    throw new \Exception("Item ID tidak boleh kosong.");
                }
                if (!$unitId) {
                    throw new \Exception("Unit ID tidak boleh kosong.");
                }
                
                $quantity = floatval($item['quantity'] ?? 0);
                $price = floatval($item['price'] ?? 0);
                $subtotalItem = $quantity * $price;
                
                $discountPercent = floatval($item['discount_percent'] ?? 0);
                $discountAmount = floatval($item['discount_amount'] ?? 0);
                
                $discount = 0;
                if ($discountPercent > 0) {
                    $discount = $subtotalItem * ($discountPercent / 100);
                } else if ($discountAmount > 0) {
                    $discount = $discountAmount;
                }
                
                $itemTotal = $subtotalItem - $discount;
                
                $contraBonItemData = [
                    'contra_bon_id' => $contraBon->id,
                    'item_id' => $itemId,
                    'unit_id' => $unitId,
                    'quantity' => $item['quantity'],
                    'price' => $item['price'],
                    'discount_percent' => $discountPercent,
                    'discount_amount' => $discountAmount,
                    'total' => $itemTotal,
                    'notes' => $item['notes'] ?? null
                ];
                
                $poItemId = $item['po_item_id'] ?? null;
                if ($poItemId !== null && $poItemId !== 'null' && $poItemId !== '') {
                    $contraBonItemData['po_item_id'] = is_numeric($poItemId) ? (int)$poItemId : $poItemId;
                }
                
                $grItemId = $item['gr_item_id'] ?? null;
                if ($grItemId !== null && $grItemId !== 'null' && $grItemId !== '') {
                    $contraBonItemData['gr_item_id'] = is_numeric($grItemId) ? (int)$grItemId : $grItemId;
                }
                
                $retailFoodItemId = $item['retail_food_item_id'] ?? null;
                if ($retailFoodItemId !== null && $retailFoodItemId !== 'null' && $retailFoodItemId !== '') {
                    $contraBonItemData['retail_food_item_id'] = is_numeric($retailFoodItemId) ? (int)$retailFoodItemId : $retailFoodItemId;
                }
                
                $warehouseRetailFoodItemId = $item['warehouse_retail_food_item_id'] ?? null;
                if ($warehouseRetailFoodItemId !== null && $warehouseRetailFoodItemId !== 'null' && $warehouseRetailFoodItemId !== '') {
                    $contraBonItemData['warehouse_retail_food_item_id'] = is_numeric($warehouseRetailFoodItemId) ? (int)$warehouseRetailFoodItemId : $warehouseRetailFoodItemId;
                }
                
                ContraBonItem::create($contraBonItemData);
            }

            // Catat nilai lama dan baru, termasuk invoice dan total.
            $newSnapshot = $this->contraBonActivitySnapshot($contraBon->fresh());
            $this->writeActivityLog(
                $request,
                'contra_bon',
                'update',
                'Mengubah Contra Bon ' . $contraBon->number
                    . ' total ' . $this->formatContraBonActivityAmount($oldSnapshot['total_amount'])
                    . ' menjadi ' . $this->formatContraBonActivityAmount($newSnapshot['total_amount']),
                $oldSnapshot,
                $newSnapshot
            );

            DB::commit();
            
            if (($request->wantsJson() || $request->ajax() || $request->expectsJson()) && !$request->header('X-Inertia')) {
                return response()->json([
                    'success' => true,
                    'message' => 'Contra Bon berhasil di-update',
                    'data' => [
                        'id' => $contraBon->id,
                        'number' => $contraBon->number
                    ]
                ], 200);
            }
            
            return redirect()->route('contra-bons.show', $contraBon->id)
                ->with('success', 'Contra Bon berhasil di-update');
        } catch (\Exception $e) {
            DB::rollBack();
            
            \Log::error('Error updating Contra Bon', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'contra_bon_id' => $id,
            ]);
            
            if (($request->wantsJson() || $request->ajax() || $request->expectsJson()) && !$request->header('X-Inertia')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Gagal update Contra Bon: ' . $e->getMessage()
                ], 500);
            }
            
            return back()->withErrors(['error' => 'Gagal update Contra Bon: ' . $e->getMessage()]);
        }
    }

    public function destroy(Request $request, $id)
    {
        $contraBon = ContraBon::with(['items', 'sources', 'sources.purchaseOrder', 'sources.retailFood', 'sources.warehouseRetailFood'])->findOrFail($id);
        
        DB::beginTransaction();
        try {
            // Simpan jejak sebelum item dan contra bon dihapus.
            $oldSnapshot = $this->enrichDeleteSnapshot($this->contraBonActivitySnapshot($contraBon));

            // Delete contra bon items first (this will free up the gr_item_id references)
            $contraBon->items()->delete();
            
            // Delete the contra bon
            $contraBon->delete();
            
            DB::commit();

            $this->writeActivityLog(
                $request,
                'contra_bon',
                'delete',
                'Menghapus Contra Bon ' . $oldSnapshot['number']
                    . ' invoice ' . ($oldSnapshot['supplier_invoice_number'] ?: '-')
                    . ' total ' . $this->formatContraBonActivityAmount($oldSnapshot['total_amount']),
                $oldSnapshot,
                null
            );
            
            // Check if this is an Inertia request
            $isInertiaRequest = request()->header('X-Inertia');
            
            if ($isInertiaRequest) {
                // Return Inertia redirect for Inertia requests
                return redirect()->route('contra-bons.index')
                    ->with('success', 'Contra Bon berhasil dihapus. Item-item telah dikembalikan dan dapat digunakan lagi.');
            }
            
            // Return JSON for AJAX/API requests
            if (request()->expectsJson() || request()->ajax()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Contra Bon berhasil dihapus. Item-item telah dikembalikan dan dapat digunakan lagi.'
                ]);
            }
            
            // Fallback to regular redirect
            return redirect()->route('contra-bons.index')
                ->with('success', 'Contra Bon berhasil dihapus. Item-item telah dikembalikan dan dapat digunakan lagi.');
        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('Error deleting Contra Bon', [
                'contra_bon_id' => $id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            // Check if this is an Inertia request
            $isInertiaRequest = request()->header('X-Inertia');
            
            if ($isInertiaRequest) {
                // Return Inertia redirect for Inertia requests
                return redirect()->route('contra-bons.index')
                    ->with('error', 'Gagal menghapus Contra Bon: ' . $e->getMessage());
            }
            
            // Return JSON for AJAX/API requests
            if (request()->expectsJson() || request()->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Gagal menghapus Contra Bon: ' . $e->getMessage()
                ], 500);
            }
            
            // Fallback to regular redirect
            return redirect()->route('contra-bons.index')
                ->with('error', 'Gagal menghapus Contra Bon: ' . $e->getMessage());
        }
    }

    /**
     * API: Trace contra bon untuk debug
     * Endpoint untuk membantu trace masalah delete contra bon
     */
    public function traceContraBon(Request $request)
    {
        $supplierId = $request->input('supplier_id');
        $grDate = $request->input('gr_date');
        
        if (!$supplierId || !$grDate) {
            return response()->json([
                'error' => 'supplier_id dan gr_date wajib diisi'
            ], 422);
        }

        $result = [
            'supplier_id' => $supplierId,
            'gr_date' => $grDate,
            'trace' => []
        ];

        // 1. Cek GR untuk supplier dan tanggal tersebut
        $goodReceives = \DB::table('food_good_receives as gr')
            ->join('purchase_order_foods as po', 'gr.po_id', '=', 'po.id')
            ->where('po.supplier_id', $supplierId)
            ->whereDate('gr.receive_date', $grDate)
            ->select(
                'gr.id as gr_id',
                'gr.gr_number',
                'gr.receive_date',
                'gr.po_id',
                'po.number as po_number',
                'po.supplier_id'
            )
            ->get();

        $result['trace']['good_receives'] = $goodReceives->toArray();
        $result['trace']['gr_count'] = $goodReceives->count();

        if ($goodReceives->isEmpty()) {
            return response()->json($result);
        }

        $grIds = $goodReceives->pluck('gr_id')->toArray();

        // 2. Cek GR items untuk GR tersebut
        $grItems = \DB::table('food_good_receive_items')
            ->whereIn('good_receive_id', $grIds)
            ->select('id', 'good_receive_id', 'item_id', 'unit_id', 'qty_received')
            ->get();

        $result['trace']['gr_items'] = $grItems->toArray();
        $result['trace']['gr_items_count'] = $grItems->count();

        $grItemIds = $grItems->pluck('id')->toArray();

        // 3. Cek contra bon items yang menggunakan GR items tersebut
        $contraBonItems = \DB::table('food_contra_bon_items as cbi')
            ->join('food_contra_bons as cb', 'cbi.contra_bon_id', '=', 'cb.id')
            ->whereIn('cbi.gr_item_id', $grItemIds)
            ->select(
                'cbi.id as item_id',
                'cbi.contra_bon_id',
                'cbi.gr_item_id',
                'cb.number as contra_bon_number',
                'cb.date as contra_bon_date',
                'cb.status',
                'cb.deleted_at'
            )
            ->get();

        $result['trace']['contra_bon_items'] = $contraBonItems->toArray();
        $result['trace']['contra_bon_items_count'] = $contraBonItems->count();

        // 4. Cek contra bon yang masih ada (tidak dihapus)
        $contraBonIds = $contraBonItems->pluck('contra_bon_id')->unique()->toArray();
        
        if (!empty($contraBonIds)) {
            $contraBons = \DB::table('food_contra_bons')
                ->whereIn('id', $contraBonIds)
                ->select('id', 'number', 'date', 'status', 'deleted_at')
                ->get();
            
            $result['trace']['contra_bons'] = $contraBons->toArray();
            $result['trace']['contra_bons_count'] = $contraBons->count();
            $result['trace']['contra_bons_deleted_count'] = $contraBons->whereNotNull('deleted_at')->count();
        }

        // 5. Cek usedGRItemIds dari query getPOWithApprovedGR
        $usedGRItemIdsQuery = \DB::table('food_contra_bon_items as cbi')
            ->join('food_contra_bons as cb', 'cbi.contra_bon_id', '=', 'cb.id')
            ->whereNotNull('cbi.gr_item_id');
        
        if (Schema::hasColumn('food_contra_bons', 'deleted_at')) {
            $usedGRItemIdsQuery->whereNull('cb.deleted_at');
        }
        
        $usedGRItemIds = $usedGRItemIdsQuery->pluck('cbi.gr_item_id')->toArray();
        
        $result['trace']['used_gr_item_ids'] = $usedGRItemIds;
        $result['trace']['used_gr_item_ids_count'] = count($usedGRItemIds);
        
        // 6. Cek GR items yang seharusnya muncul (tidak di usedGRItemIds)
        $availableGRItems = $grItems->whereNotIn('id', $usedGRItemIds);
        $result['trace']['available_gr_items'] = $availableGRItems->values()->toArray();
        $result['trace']['available_gr_items_count'] = $availableGRItems->count();

        // 7. Cek apakah GR items dari supplier dan tanggal tersebut muncul di getPOWithApprovedGR
        $poWithGR = \DB::table('purchase_order_foods as po')
            ->join('food_good_receives as gr', 'gr.po_id', '=', 'po.id')
            ->where('po.supplier_id', $supplierId)
            ->whereDate('gr.receive_date', $grDate)
            ->select('po.id as po_id', 'po.number as po_number', 'gr.id as gr_id', 'gr.gr_number')
            ->get();

        $result['trace']['po_with_gr'] = $poWithGR->toArray();
        $result['trace']['po_with_gr_count'] = $poWithGR->count();

        // 8. Summary
        $result['summary'] = [
            'total_gr' => $goodReceives->count(),
            'total_gr_items' => $grItems->count(),
            'contra_bon_items_using_gr_items' => $contraBonItems->count(),
            'contra_bons_using_gr_items' => !empty($contraBonIds) ? count($contraBonIds) : 0,
            'contra_bons_deleted' => !empty($contraBonIds) ? $contraBons->whereNotNull('deleted_at')->count() : 0,
            'used_gr_item_ids_count' => count($usedGRItemIds),
            'available_gr_items_count' => $availableGRItems->count(),
            'should_appear_in_form' => $availableGRItems->count() > 0 ? 'YES' : 'NO'
        ];

        return response()->json($result);
    }

    /**
     * Snapshot Contra Bon untuk activity log.
     * Menyimpan invoice, total, status, dan item agar perubahan nilai bisa dibandingkan.
     */
    protected function contraBonActivitySnapshot(ContraBon $contraBon): array
    {
        $contraBon->loadMissing(['items', 'supplier']);

        $date = $contraBon->date;
        if ($date instanceof \Carbon\CarbonInterface) {
            $date = $date->format('Y-m-d');
        }

        return [
            'id' => $contraBon->id,
            'number' => $contraBon->number,
            'date' => $date,
            'supplier_id' => $contraBon->supplier_id,
            'supplier_name' => $contraBon->supplier->name ?? null,
            'po_id' => $contraBon->po_id,
            'source_type' => $contraBon->source_type,
            'source_id' => $contraBon->source_id,
            'supplier_invoice_number' => $contraBon->supplier_invoice_number,
            'supplier_invoice_date' => $contraBon->supplier_invoice_date,
            'total_amount' => $contraBon->total_amount,
            'discount_total_amount' => $contraBon->discount_total_amount,
            'status' => $contraBon->status,
            'notes' => $contraBon->notes,
            'created_by' => $contraBon->created_by,
            'items' => $contraBon->items->map(function ($item) {
                return [
                    'id' => $item->id,
                    'item_id' => $item->item_id,
                    'quantity' => $item->quantity,
                    'price' => $item->price,
                    'discount_amount' => $item->discount_amount,
                    'total' => $item->total,
                ];
            })->values()->all(),
        ];
    }

    /**
     * Format nominal Contra Bon untuk deskripsi activity log.
     */
    protected function formatContraBonActivityAmount($amount): string
    {
        return 'Rp ' . number_format((float) $amount, 0, ',', '.');
    }
} 