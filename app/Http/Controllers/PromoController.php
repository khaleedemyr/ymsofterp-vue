<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;
use App\Models\Promo;
use App\Models\Category;
use App\Models\Item;
use App\Models\Outlet;
use App\Models\Region;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PromoController extends Controller
{
    public function index(Request $request)
    {
        $query = Promo::query();
        if ($request->filled('search')) {
            $query->where('name', 'like', '%' . $request->search . '%');
        }
        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }
        $promos = $query->with(['categories', 'items', 'outlets'])
            ->latest()
            ->get()
            ->map(function ($promo) {
                return [
                    'id' => $promo->id,
                    'name' => $promo->name,
                    'type' => $promo->type,
                    'value' => $promo->value,
                    'start_date' => $promo->start_date,
                    'end_date' => $promo->end_date,
                    'status' => $promo->status,
                ];
            });

        return Inertia::render('Promos/Index', [
            'promos' => $promos,
            'search' => $request->search,
            'type' => $request->type,
        ]);
    }

    public function create()
    {
        $categories = \App\Models\Category::where('show_pos', '1')
            ->where('status', 'active')
            ->select('id', 'name')
            ->get();
        $items = \App\Models\Item::where('status', 'active')
            ->whereHas('category', function($q) {
                $q->where('show_pos', '1');
            })
            ->select('id', 'name')
            ->get();
        $outlets = \App\Models\Outlet::where('status', 'A')
            ->whereNotNull('nama_outlet')
            ->where('nama_outlet', '!=', '')
            ->get()
            ->map(function($o) {
                return [
                    'id' => $o->id_outlet,
                    'name' => $o->nama_outlet,
                ];
            })
            ->values();
        $regions = \App\Models\Region::where('status', 'active')->select('id', 'name')->get();
        return Inertia::render('Promos/Form', [
            'categories' => $categories,
            'items' => $items,
            'outlets' => $outlets,
            'regions' => $regions,
            'isEdit' => false
        ]);
    }

    public function store(Request $request)
    {
        try {
            $validated = $request->validate([
                'name' => 'required|string|max:255',
                'code' => 'nullable|string|max:50|unique:promos,code',
                'type' => 'required|in:percent,nominal,bundle,bogo,harga_coret,bill_discount_percent,bill_discount_nominal',
                'value' => 'required_if:type,percent,nominal,bundle,bill_discount_percent,bill_discount_nominal|nullable|numeric|min:0',
                'max_discount' => 'nullable|numeric|min:0',
                'is_multiple' => 'required|in:Yes,No',
                'min_transaction' => 'nullable|numeric|min:0',
                'max_transaction' => 'nullable|numeric|min:0',
                'start_date' => 'required|date',
                'end_date' => 'required|date|after_or_equal:start_date',
                'start_time' => 'nullable|string',
                'end_time' => 'nullable|string',
                'days' => 'nullable|array',
                'days.*' => 'in:Senin,Selasa,Rabu,Kamis,Jumat,Sabtu,Minggu',
                'description' => 'nullable|string',
                'terms' => 'nullable|string',
                'need_member' => 'required|in:Yes,No',
                'all_tiers' => 'nullable|boolean',
                'tiers' => 'nullable|array',
                'tiers.*' => 'in:Silver,Loyal,Elite',
                'banner' => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
                'by_type' => 'required_if:type,percent,nominal,bundle,bogo,harga_coret|nullable|in:kategori,item',
                'categories' => 'required_if:by_type,kategori|array',
                'items' => 'required_if:by_type,item|array',
                'outlets' => 'required_if:outlet_type,outlet|array',
                'regions' => 'required_if:outlet_type,region|array',
                'buy_items' => 'required_if:type,bogo|array',
                'get_items' => 'required_if:type,bogo|array',
                'item_prices' => 'required_if:type,harga_coret|array',
                'status' => 'required|in:active,inactive'
            ]);
            
            // Handle tier logic: if all_tiers is true, set tiers to empty array
            // Convert all_tiers to boolean (handle string "true"/"false" or "1"/"0")
            if (isset($validated['all_tiers'])) {
                $validated['all_tiers'] = filter_var($validated['all_tiers'], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
                if ($validated['all_tiers'] === null) {
                    $validated['all_tiers'] = false;
                }
                
                if ($validated['all_tiers']) {
                    $validated['tiers'] = [];
                } else {
                    // Ensure tiers is an array
                    if (isset($validated['tiers']) && !is_array($validated['tiers'])) {
                        $validated['tiers'] = [];
                    } elseif (!isset($validated['tiers'])) {
                        $validated['tiers'] = [];
                    }
                }
            } else {
                // If all_tiers is not set, default to false
                $validated['all_tiers'] = false;
                if (!isset($validated['tiers'])) {
                    $validated['tiers'] = [];
                }
            }

            DB::beginTransaction();
            
            // Generate unique code if not provided
            if (empty($validated['code'])) {
                do {
                    $newCode = strtoupper(substr($validated['name'], 0, 3) . random_int(100, 999));
                } while (Promo::where('code', $newCode)->exists());
                $validated['code'] = $newCode;
            }

            // Handle banner upload
            if ($request->hasFile('banner')) {
                $banner = $request->file('banner');
                $bannerPath = $banner->store('promo-banners', 'public');
                $validated['banner'] = $bannerPath;
            }

            // Create promo
            $promo = Promo::create($validated);

            // Handle BOGO items
            if ($request->type === 'bogo') {
                $buyItems = $request->buy_items;
                $getItems = $request->get_items;

                if (count($buyItems) !== count($getItems)) {
                    throw new \Exception('Jumlah item beli dan item gratis harus sama');
                }

                foreach ($buyItems as $index => $buyItemId) {
                    $promo->bogoItems()->create([
                        'buy_item_id' => $buyItemId,
                        'get_item_id' => $getItems[$index]
                    ]);
                }
            }

            // Handle other relationships
            if ($request->type !== 'bill_discount_percent' && $request->type !== 'bill_discount_nominal') {
                if ($request->by_type === 'kategori') {
                    $promo->categories()->attach($request->categories);
                } else if ($request->by_type === 'item') {
                    $promo->items()->attach($request->items);
                }
            }

            if ($request->outlet_type === 'region') {
                $promo->regions()->attach($request->regions);
            } else {
                $promo->outlets()->attach($request->outlets);
            }

            // Handle harga_coret
            if ($request->type === 'harga_coret') {
                $itemPrices = $request->item_prices;
                foreach ($itemPrices as $price) {
                    $promo->itemPrices()->create($price);
                }
            }

            DB::commit();

            return redirect()->route('promos.index')
                ->with('success', 'Promo berhasil ditambahkan');
        } catch (\Illuminate\Validation\ValidationException $e) {
            throw $e;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to store promo: ' . $e->getMessage());
            return back()->with('error', 'Gagal menambahkan promo: ' . $e->getMessage());
        }
    }

    public function show($id)
    {
        $promo = Promo::with(['categories', 'items', 'outlets', 'regions', 'itemPrices', 'bogoItems.buyItem', 'bogoItems.getItem'])->findOrFail($id);
        return Inertia::render('Promos/Show', [
            'promo' => [
                ...$promo->toArray(),
                'item_prices' => $promo->itemPrices->map(fn($ip) => [
                    'item_id' => $ip->item_id,
                    'outlet_id' => $ip->outlet_id,
                    'region_id' => $ip->region_id,
                    'item_name' => $ip->item->name ?? '',
                    'outlet_name' => $ip->outlet->nama_outlet ?? '',
                    'region_name' => $ip->region->name ?? '',
                    'new_price' => $ip->new_price,
                ]),
                'bogo_items' => $promo->bogoItems->map(fn($bogo) => [
                    'buy_item' => [
                        'id' => $bogo->buyItem->id,
                        'name' => $bogo->buyItem->name,
                    ],
                    'get_item' => [
                        'id' => $bogo->getItem->id,
                        'name' => $bogo->getItem->name,
                    ],
                ]),
            ]
        ]);
    }

    public function edit($id)
    {
        $promo = Promo::with(['categories', 'items', 'outlets', 'regions', 'bogoItems.buyItem', 'bogoItems.getItem', 'itemPrices'])->findOrFail($id);
        $categories = \App\Models\Category::where('show_pos', '1')
            ->where('status', 'active')
            ->select('id', 'name')
            ->get();
        $items = \App\Models\Item::where('status', 'active')
            ->whereHas('category', function($q) {
                $q->where('show_pos', '1');
            })
            ->select('id', 'name')
            ->get();
        $outlets = \App\Models\Outlet::where('status', 'A')
            ->whereNotNull('nama_outlet')
            ->where('nama_outlet', '!=', '')
            ->get()
            ->map(function($o) {
                return [
                    'id' => $o->id_outlet,
                    'name' => $o->nama_outlet,
                ];
            })
            ->values();
        $regions = \App\Models\Region::where('status', 'active')->select('id', 'name')->get();

        // Use transformPromoDetail so dates are Y-m-d (HTML input type=date),
        // not ISO datetime from toArray() which leaves date fields blank in the browser.
        return Inertia::render('Promos/Form', [
            'promo' => $this->transformPromoDetail($promo),
            'categories' => $categories,
            'items' => $items,
            'outlets' => $outlets,
            'regions' => $regions,
            'isEdit' => true
        ]);
    }

    public function update(Request $request, Promo $promo)
    {
        // Normalize FormData quirks before validate (empty arrays / time objects / booleans as strings)
        $request->merge([
            'code' => $request->input('code', $promo->code),
            'outlet_type' => $request->input('outlet_type', $promo->regions()->exists() ? 'region' : 'outlet'),
            'by_type' => $request->input('by_type', $promo->categories()->exists() ? 'kategori' : 'item'),
            'all_tiers' => $this->normalizeBool($request->input('all_tiers', false)),
            'start_time' => $this->normalizeTimeValue($request->input('start_time')),
            'end_time' => $this->normalizeTimeValue($request->input('end_time')),
            'regions' => array_values(array_filter(array_map('intval', (array) $request->input('regions', [])))),
            'outlets' => array_values(array_filter(array_map('intval', (array) $request->input('outlets', [])))),
            'categories' => array_values(array_filter(array_map('intval', (array) $request->input('categories', [])))),
            'items' => array_values(array_filter(array_map('intval', (array) $request->input('items', [])))),
            'buy_items' => array_values(array_filter(array_map('intval', (array) $request->input('buy_items', [])))),
            'get_items' => array_values(array_filter(array_map('intval', (array) $request->input('get_items', [])))),
            'days' => array_values(array_filter((array) $request->input('days', []))),
            'tiers' => array_values(array_filter((array) $request->input('tiers', []))),
        ]);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'nullable|string|max:50|unique:promos,code,'.$promo->id,
            'type' => 'required|in:percent,nominal,bundle,bogo,harga_coret,bill_discount_percent,bill_discount_nominal',
            'value' => 'required_if:type,percent,nominal,bundle,bill_discount_percent,bill_discount_nominal|nullable|numeric|min:0',
            'max_discount' => 'nullable|numeric|min:0',
            'is_multiple' => 'required|in:Yes,No',
            'min_transaction' => 'nullable|numeric|min:0',
            'max_transaction' => 'nullable|numeric|min:0',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'start_time' => 'nullable|string',
            'end_time' => 'nullable|string',
            'days' => 'nullable|array',
            'days.*' => 'in:Senin,Selasa,Rabu,Kamis,Jumat,Sabtu,Minggu',
            'description' => 'nullable|string',
            'terms' => 'nullable|string',
            'need_member' => 'required|in:Yes,No',
            'all_tiers' => 'nullable|boolean',
            'tiers' => 'nullable|array',
            'tiers.*' => 'in:Silver,Loyal,Elite',
            'banner' => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
            'by_type' => 'required_if:type,percent,nominal,bundle,bogo,harga_coret|nullable|in:kategori,item',
            'outlet_type' => 'required|in:region,outlet',
            'categories' => 'required_if:by_type,kategori|array',
            'items' => 'required_if:by_type,item|array',
            'outlets' => 'required_if:outlet_type,outlet|array',
            'regions' => 'required_if:outlet_type,region|array',
            'buy_items' => 'required_if:type,bogo|array',
            'get_items' => 'required_if:type,bogo|array',
            'item_prices' => 'required_if:type,harga_coret|array',
            'status' => 'required|in:active,inactive',
        ]);

        if (empty($validated['code'])) {
            $validated['code'] = $promo->code;
        }

        $validated['all_tiers'] = $this->normalizeBool($validated['all_tiers'] ?? false);
        if ($validated['all_tiers']) {
            $validated['tiers'] = [];
        } else {
            $validated['tiers'] = array_values($validated['tiers'] ?? []);
        }

        try {
            DB::beginTransaction();

            if ($request->hasFile('banner')) {
                if ($promo->banner) {
                    Storage::disk('public')->delete($promo->banner);
                }
                $validated['banner'] = $request->file('banner')->store('promo-banners', 'public');
            }

            // Only persist real columns — relation keys must not hit update()
            $promo->update(collect($validated)->only((new Promo)->getFillable())->all());

            if ($request->type !== 'bill_discount_percent' && $request->type !== 'bill_discount_nominal') {
                if ($request->input('by_type') === 'kategori') {
                    $promo->categories()->sync($request->input('categories', []));
                    $promo->items()->sync([]);
                } elseif ($request->input('by_type') === 'item') {
                    $promo->items()->sync($request->input('items', []));
                    $promo->categories()->sync([]);
                }
            }

            if ($request->input('outlet_type') === 'region') {
                $promo->regions()->sync($request->input('regions', []));
                $promo->outlets()->sync([]);
            } else {
                $promo->outlets()->sync($request->input('outlets', []));
                $promo->regions()->sync([]);
            }

            if ($request->type === 'bogo') {
                $promo->bogoItems()->delete();
                $buyItems = $request->input('buy_items', []);
                $getItems = $request->input('get_items', []);
                if (count($buyItems) === count($getItems)) {
                    foreach ($buyItems as $index => $buyItemId) {
                        $promo->bogoItems()->create([
                            'buy_item_id' => $buyItemId,
                            'get_item_id' => $getItems[$index],
                        ]);
                    }
                }
            }

            if ($request->type === 'harga_coret') {
                $promo->itemPrices()->delete();
                foreach ((array) $request->input('item_prices', []) as $price) {
                    $promo->itemPrices()->create($price);
                }
            }

            DB::commit();

            return redirect()->route('promos.show', $promo->id)
                ->with('success', 'Promo berhasil diupdate');
        } catch (\Illuminate\Validation\ValidationException $e) {
            throw $e;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to update promo: '.$e->getMessage(), [
                'promo_id' => $promo->id,
                'trace' => $e->getTraceAsString(),
            ]);

            return back()->withInput()->with('error', 'Gagal mengupdate promo: '.$e->getMessage());
        }
    }

    public function destroy($id)
    {
        $promo = Promo::findOrFail($id);
        $promo->delete();

        return redirect()->route('promos.index')
            ->with('success', 'Promo berhasil dihapus!');
    }

    public function toggleStatus(Promo $promo)
    {
        $promo->status = $promo->status === 'active' ? 'inactive' : 'active';
        $promo->save();

        return back()->with('success', 'Status promo berhasil diubah');
    }

    public function apiItemPrices(Request $request)
    {
        $itemIds = $request->input('item_ids', []);
        $outletIds = $request->input('outlet_ids', []);
        $regionIds = $request->input('region_ids', []);
        $result = [];
        if ($outletIds) {
            $prices = \DB::table('item_prices')
                ->whereIn('item_id', $itemIds)
                ->whereIn('outlet_id', $outletIds)
                ->where('availability_price_type', 'outlet')
                ->get();
            foreach ($prices as $row) {
                $result[] = [
                    'item_id' => $row->item_id,
                    'outlet_id' => $row->outlet_id,
                    'region_id' => null,
                    'item_name' => \App\Models\Item::find($row->item_id)?->name,
                    'outlet_name' => \DB::table('tbl_data_outlet')->where('id_outlet', $row->outlet_id)->value('nama_outlet'),
                    'old_price' => $row->price
                ];
            }
        }
        if ($regionIds) {
            $prices = \DB::table('item_prices')
                ->whereIn('item_id', $itemIds)
                ->whereIn('region_id', $regionIds)
                ->where('availability_price_type', 'region')
                ->get();
            foreach ($prices as $row) {
                $result[] = [
                    'item_id' => $row->item_id,
                    'outlet_id' => null,
                    'region_id' => $row->region_id,
                    'item_name' => \App\Models\Item::find($row->item_id)?->name,
                    'region_name' => \App\Models\Region::find($row->region_id)?->name,
                    'old_price' => $row->price
                ];
            }
        }
        return response()->json($result);
    }

    public function apiCreateData()
    {
        $categories = Category::where('show_pos', '1')
            ->where('status', 'active')
            ->select('id', 'name')
            ->orderBy('name')
            ->get();

        $items = Item::where('status', 'active')
            ->whereHas('category', function ($q) {
                $q->where('show_pos', '1');
            })
            ->select('id', 'name')
            ->orderBy('name')
            ->get();

        $outlets = Outlet::where('status', 'A')
            ->whereNotNull('nama_outlet')
            ->where('nama_outlet', '!=', '')
            ->get()
            ->map(function ($o) {
                return [
                    'id' => $o->id_outlet,
                    'name' => $o->nama_outlet,
                ];
            })
            ->values();

        $regions = Region::where('status', 'active')
            ->select('id', 'name')
            ->orderBy('name')
            ->get();

        return response()->json([
            'success' => true,
            'categories' => $categories,
            'items' => $items,
            'outlets' => $outlets,
            'regions' => $regions,
        ]);
    }

    public function apiIndex(Request $request)
    {
        $query = Promo::query();
        if ($request->filled('search')) {
            $query->where('name', 'like', '%' . trim((string) $request->query('search')) . '%');
        }
        if ($request->filled('type')) {
            $query->where('type', $request->query('type'));
        }
        if ($request->filled('status')) {
            $query->where('status', $request->query('status'));
        }

        $perPage = (int) ($request->query('per_page') ?? 10);
        $perPage = max(1, min(200, $perPage));

        $promos = $query->latest()->paginate($perPage);
        $promos->setCollection(
            $promos->getCollection()->map(function (Promo $promo) {
                return $this->transformPromoSummary($promo);
            })
        );

        return response()->json([
            'success' => true,
            'promos' => $promos,
        ]);
    }

    public function apiShow(int $id)
    {
        $promo = Promo::with([
            'categories:id,name',
            'items:id,name',
            'outlets:id_outlet,nama_outlet',
            'regions:id,name',
            'bogoItems.buyItem:id,name',
            'bogoItems.getItem:id,name',
        ])->find($id);

        if (! $promo) {
            return response()->json([
                'success' => false,
                'message' => 'Promo tidak ditemukan',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'promo' => $this->transformPromoDetail($promo),
        ]);
    }

    public function apiStore(Request $request)
    {
        try {
            $validated = $this->validatePromoPayload($request, null);
            DB::beginTransaction();

            if (empty($validated['code'])) {
                do {
                    $newCode = strtoupper(substr($validated['name'], 0, 3) . random_int(100, 999));
                } while (Promo::where('code', $newCode)->exists());
                $validated['code'] = $newCode;
            }

            if ($request->hasFile('banner')) {
                $bannerPath = $request->file('banner')->store('promo-banners', 'public');
                $validated['banner'] = $bannerPath;
            }

            $promo = Promo::create($validated);
            $this->syncPromoRelations($promo, $request, $validated);

            DB::commit();
            return response()->json([
                'success' => true,
                'message' => 'Promo berhasil ditambahkan',
                'promo' => $this->transformPromoSummary($promo->fresh()),
            ], 201);
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Failed apiStore promo: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Gagal menyimpan promo: ' . $e->getMessage(),
            ], 422);
        }
    }

    public function apiUpdate(Request $request, int $id)
    {
        $promo = Promo::find($id);
        if (! $promo) {
            return response()->json([
                'success' => false,
                'message' => 'Promo tidak ditemukan',
            ], 404);
        }

        try {
            $validated = $this->validatePromoPayload($request, $promo);
            DB::beginTransaction();

            $removeBanner = $this->normalizeBool($request->input('remove_banner', false));
            if ($request->hasFile('banner')) {
                if (!empty($promo->banner)) {
                    Storage::disk('public')->delete($promo->banner);
                }
                $validated['banner'] = $request->file('banner')->store('promo-banners', 'public');
            } elseif ($removeBanner) {
                if (!empty($promo->banner)) {
                    Storage::disk('public')->delete($promo->banner);
                }
                $validated['banner'] = null;
            }

            $promo->update($validated);
            $this->syncPromoRelations($promo, $request, $validated);

            DB::commit();
            return response()->json([
                'success' => true,
                'message' => 'Promo berhasil diupdate',
                'promo' => $this->transformPromoSummary($promo->fresh()),
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Failed apiUpdate promo: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Gagal mengupdate promo: ' . $e->getMessage(),
            ], 422);
        }
    }

    public function apiToggleStatus(int $id)
    {
        $promo = Promo::find($id);
        if (! $promo) {
            return response()->json([
                'success' => false,
                'message' => 'Promo tidak ditemukan',
            ], 404);
        }

        $promo->status = $promo->status === 'active' ? 'inactive' : 'active';
        $promo->save();

        return response()->json([
            'success' => true,
            'message' => 'Status promo berhasil diubah',
            'status' => $promo->status,
        ]);
    }

    public function apiDestroy(int $id)
    {
        $promo = Promo::find($id);
        if (! $promo) {
            return response()->json([
                'success' => false,
                'message' => 'Promo tidak ditemukan',
            ], 404);
        }

        $promo->delete();
        return response()->json([
            'success' => true,
            'message' => 'Promo berhasil dihapus',
        ]);
    }

    private function validatePromoPayload(Request $request, ?Promo $promo): array
    {
        $promoId = $promo?->id;
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'nullable|string|max:50|unique:promos,code' . ($promoId ? ',' . $promoId : ''),
            'type' => 'required|in:percent,nominal,bundle,bogo,bill_discount_percent,bill_discount_nominal',
            'value' => 'nullable|numeric|min:0',
            'max_discount' => 'nullable|numeric|min:0',
            'is_multiple' => 'required|in:Yes,No',
            'min_transaction' => 'nullable|numeric|min:0',
            'max_transaction' => 'nullable|numeric|min:0',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'start_time' => 'nullable|string',
            'end_time' => 'nullable|string',
            'days' => 'nullable|array',
            'days.*' => 'in:Senin,Selasa,Rabu,Kamis,Jumat,Sabtu,Minggu',
            'description' => 'nullable|string',
            'terms' => 'nullable|string',
            'need_member' => 'required|in:Yes,No',
            'all_tiers' => 'nullable|boolean',
            'tiers' => 'nullable|array',
            'tiers.*' => 'in:Silver,Loyal,Elite',
            'banner' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'remove_banner' => 'nullable|boolean',
            'status' => 'required|in:active,inactive',
            'by_type' => 'nullable|in:kategori,item',
            'outlet_type' => 'nullable|in:region,outlet',
            'categories' => 'nullable|array',
            'categories.*' => 'exists:categories,id',
            'items' => 'nullable|array',
            'items.*' => 'exists:items,id',
            'outlets' => 'nullable|array',
            'outlets.*' => 'exists:tbl_data_outlet,id_outlet',
            'regions' => 'nullable|array',
            'regions.*' => 'exists:regions,id',
            'buy_items' => 'nullable|array',
            'buy_items.*' => 'exists:items,id',
            'get_items' => 'nullable|array',
            'get_items.*' => 'exists:items,id',
        ]);

        $validated['all_tiers'] = $this->normalizeBool($validated['all_tiers'] ?? false);
        if ($validated['all_tiers']) {
            $validated['tiers'] = [];
        } else {
            $validated['tiers'] = isset($validated['tiers']) && is_array($validated['tiers']) ? array_values($validated['tiers']) : [];
        }

        if (in_array($validated['type'], ['percent', 'nominal', 'bundle', 'bill_discount_percent', 'bill_discount_nominal'], true) && ! isset($validated['value'])) {
            throw new \InvalidArgumentException('Value wajib diisi untuk tipe promo ini');
        }

        if ($validated['type'] === 'bogo') {
            $buyItems = $request->input('buy_items', []);
            $getItems = $request->input('get_items', []);
            if (!is_array($buyItems) || !is_array($getItems) || count($buyItems) === 0 || count($buyItems) !== count($getItems)) {
                throw new \InvalidArgumentException('BOGO membutuhkan pasangan buy_items dan get_items dengan jumlah yang sama');
            }
        }

        return $validated;
    }

    private function syncPromoRelations(Promo $promo, Request $request, array $validated): void
    {
        if (!in_array($validated['type'], ['bill_discount_percent', 'bill_discount_nominal'], true)) {
            $byType = $request->input('by_type');
            if ($byType === 'kategori') {
                $promo->categories()->sync($request->input('categories', []));
                $promo->items()->sync([]);
            } elseif ($byType === 'item') {
                $promo->items()->sync($request->input('items', []));
                $promo->categories()->sync([]);
            } else {
                $promo->categories()->sync([]);
                $promo->items()->sync([]);
            }
        } else {
            $promo->categories()->sync([]);
            $promo->items()->sync([]);
        }

        $outletType = $request->input('outlet_type');
        if ($outletType === 'region') {
            $promo->regions()->sync($request->input('regions', []));
            $promo->outlets()->sync([]);
        } else {
            $promo->outlets()->sync($request->input('outlets', []));
            $promo->regions()->sync([]);
        }

        $promo->bogoItems()->delete();
        if ($validated['type'] === 'bogo') {
            $buyItems = $request->input('buy_items', []);
            $getItems = $request->input('get_items', []);
            foreach ($buyItems as $index => $buyItemId) {
                $promo->bogoItems()->create([
                    'buy_item_id' => $buyItemId,
                    'get_item_id' => $getItems[$index] ?? null,
                ]);
            }
        }
    }

    private function normalizeBool($value): bool
    {
        if (is_bool($value)) return $value;
        if (is_int($value) || is_float($value)) return ((int) $value) !== 0;
        if (is_string($value)) {
            $normalized = strtolower(trim($value));
            if (in_array($normalized, ['1', 'true', 'yes', 'on'], true)) return true;
            if (in_array($normalized, ['0', 'false', 'no', 'off', ''], true)) return false;
        }
        return false;
    }

    /**
     * VueTimepicker may send {HH, mm} or "HH:mm" / "HH:mm:ss" via FormData.
     */
    private function normalizeTimeValue($value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (is_array($value)) {
            $hh = str_pad((string) ($value['HH'] ?? $value['hh'] ?? '00'), 2, '0', STR_PAD_LEFT);
            $mm = str_pad((string) ($value['mm'] ?? $value['MM'] ?? '00'), 2, '0', STR_PAD_LEFT);

            return "{$hh}:{$mm}:00";
        }

        if (is_string($value)) {
            $value = trim($value);
            if (preg_match('/^\d{2}:\d{2}$/', $value)) {
                return $value.':00';
            }
            if (preg_match('/^\d{2}:\d{2}:\d{2}$/', $value)) {
                return $value;
            }
        }

        return is_scalar($value) ? (string) $value : null;
    }

    private function transformPromoSummary(Promo $promo): array
    {
        return [
            'id' => $promo->id,
            'name' => $promo->name,
            'code' => $promo->code,
            'type' => $promo->type,
            'value' => $promo->value,
            'max_discount' => $promo->max_discount,
            'start_date' => $promo->start_date,
            'end_date' => $promo->end_date,
            'status' => $promo->status,
        ];
    }

    private function transformPromoDetail(Promo $promo): array
    {
        return [
            'id' => $promo->id,
            'name' => $promo->name,
            'code' => $promo->code,
            'type' => $promo->type,
            'value' => $promo->value,
            'max_discount' => $promo->max_discount,
            'is_multiple' => $promo->is_multiple,
            'min_transaction' => $promo->min_transaction,
            'max_transaction' => $promo->max_transaction,
            'start_date' => optional($promo->start_date)->format('Y-m-d'),
            'end_date' => optional($promo->end_date)->format('Y-m-d'),
            'start_time' => $promo->start_time,
            'end_time' => $promo->end_time,
            'days' => $promo->days ?? [],
            'description' => $promo->description,
            'terms' => $promo->terms,
            'banner' => $promo->banner,
            'status' => $promo->status,
            'need_member' => $promo->need_member,
            'all_tiers' => (bool) $promo->all_tiers,
            'tiers' => $promo->tiers ?? [],
            'categories' => $promo->categories->map(fn ($c) => ['id' => $c->id, 'name' => $c->name])->values(),
            'items' => $promo->items->map(fn ($i) => ['id' => $i->id, 'name' => $i->name])->values(),
            'outlets' => $promo->outlets->map(fn ($o) => ['id' => $o->id_outlet, 'name' => $o->nama_outlet])->values(),
            'regions' => $promo->regions->map(fn ($r) => ['id' => $r->id, 'name' => $r->name])->values(),
            'buy_items' => $promo->bogoItems->map(fn ($b) => ['id' => $b->buyItem?->id, 'name' => $b->buyItem?->name])->filter(fn ($x) => !empty($x['id']))->values(),
            'get_items' => $promo->bogoItems->map(fn ($b) => ['id' => $b->getItem?->id, 'name' => $b->getItem?->name])->filter(fn ($x) => !empty($x['id']))->values(),
        ];
    }
} 