<?php

namespace App\Services;

use App\Models\Asset;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Company;
use App\Models\Component;
use App\Models\Consumable;
use App\Models\Department;
use App\Models\License;
use App\Models\Location;
use App\Models\MasterCategory;
use App\Models\OperatingSystem;
use App\Models\Position;
use App\Models\Product;
use App\Models\Scopes\DataScope;
use App\Models\Status;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class ImportService
{
    public function supportedFields(string $type): array
    {
        $company = ['company_code', 'company_name'];
        $assignment = [...$company, 'department_code', 'department_name', 'location_name'];
        $product = ['product_name', 'brand_name', 'category_name', 'master_category_name', 'product_type', 'description'];
        $stock = ['name', 'quantity', 'low_threshold', 'purchase_cost', 'notes', 'brand_name', 'category_name', 'master_category_name'];

        return match ($type) {
            'assets' => [
                ...$assignment, ...$product, 'asset_tag', 'device_name', 'serial_number', 'status_name',
                'user_name', 'vendor_name', 'operating_system', 'release_date', 'purchase_date', 'warranty_expiry_date',
                'purchase_cost', 'license_windows', 'license_office', 'specification', 'accessories', 'notes',
            ],
            'users' => [...$assignment, 'name', 'email', 'phone', 'password', 'position_name', 'is_active'],
            'components' => [...$stock, 'serial_number'],
            'consumables' => [...$stock, 'status_name'],
            'licenses' => ['name', 'product_key', 'seats', 'manufacturer', 'purchase_cost', 'purchase_date', 'expiration_date', 'license_email', 'notes'],
            'companies' => [...$company, 'email', 'phone', 'address', 'website'],
            'departments' => [...$company, 'department_name', 'department_code', 'notes'],
            'locations' => [...$company, 'location_name', 'notes'],
            'positions' => ['position_name', 'position_code', 'notes'],
            'brands' => ['brand_name', 'website', 'notes'],
            'categories' => ['category_name', 'category_code', 'master_category_name', 'notes'],
            'products' => $product,
            'vendors' => ['vendor_name', 'contact_person', 'email', 'phone', 'address', 'website', 'npwp_number',
                'npwp_name', 'nib', 'bank_name', 'bank_account_number', 'bank_account_name', 'notes'],
            default => [],
        };
    }

    public function parseCsvFile(UploadedFile $file): array
    {
        $stream = $file->openFile('r');
        // Remove a UTF-8 BOM before parsing the first quoted field.
        if ($stream->fread(3) !== "\xEF\xBB\xBF") {
            $stream->rewind();
        }

        do {
            $start = $stream->ftell();
            $line = $stream->fgets();
        } while (trim($line) === '' && ! $stream->eof());

        $delimiter = collect([',', ';', "\t"])
            ->sortByDesc(fn ($delimiter) => count(str_getcsv($line, $delimiter, '"', '')))
            ->first();
        $stream->fseek($start);
        $header = $stream->fgetcsv($delimiter, '"', '') ?: [];
        $rows = [];
        while (! $stream->eof()) {
            $row = $stream->fgetcsv($delimiter, '"', '');
            if ($row && $row !== [null]) {
                $rows[] = $row;
            }
        }

        return compact('header', 'rows');
    }

    public function processImport(string $type, array $data): int
    {
        return DB::transaction(function () use ($type, $data) {
            $importedCount = 0;

            foreach ($data as $item) {
                switch ($type) {
                    case 'assets':
                        if ($this->importSingleAsset($item)) {
                            $importedCount++;
                        }
                        break;
                    case 'users':
                        if ($this->importSingleUser($item)) {
                            $importedCount++;
                        }
                        break;
                    case 'consumables':
                        if ($this->importSingleConsumable($item)) {
                            $importedCount++;
                        }
                        break;
                    case 'components':
                        if ($this->importSingleComponent($item)) {
                            $importedCount++;
                        }
                        break;
                    case 'licenses':
                        if ($this->importSingleLicense($item)) {
                            $importedCount++;
                        }
                        break;
                    case 'companies':
                        if (! empty($item['company_name']) && ! empty($item['company_code'])) {
                            Company::firstOrCreate(
                                ['code' => trim($item['company_code'])],
                                ['name' => $item['company_name']] + Arr::only($item, ['email', 'phone', 'address', 'website'])
                            );
                            $importedCount++;
                        }
                        break;
                    case 'departments':
                        if (! empty($item['department_name']) && ! empty($item['department_code'])) {
                            $company = $this->companyFor($item);
                            if (! $company) {
                                break;
                            }
                            Department::firstOrCreate(
                                ['code' => $item['department_code'], 'company_id' => $company->id],
                                ['name' => $item['department_name'], 'description' => $item['notes'] ?? null]
                            );
                            $importedCount++;
                        }
                        break;
                    case 'locations':
                        if (! empty($item['location_name'])) {
                            $company = $this->companyFor($item);
                            if (! $company) {
                                break;
                            }
                            Location::firstOrCreate(
                                ['name' => $item['location_name'], 'company_id' => $company->id],
                                ['description' => $item['notes'] ?? null]
                            );
                            $importedCount++;
                        }
                        break;
                    case 'brands':
                        if (! empty($item['brand_name'])) {
                            Brand::firstOrCreate(['name' => $item['brand_name']], [
                                'website' => $item['website'] ?? null,
                                'description' => $item['notes'] ?? null,
                            ]);
                            $importedCount++;
                        }
                        break;
                    case 'categories':
                        if (! empty($item['category_name'])) {
                            Category::firstOrCreate(['name' => $item['category_name']], [
                                'code' => $item['category_code'] ?? null,
                                'master_category_id' => MasterCategory::where('name', $item['master_category_name'] ?? '')->value('id'),
                                'description' => $item['notes'] ?? null,
                            ]);
                            $importedCount++;
                        }
                        break;
                    case 'positions':
                        if (! empty($item['position_name'])) {
                            Position::firstOrCreate(['name' => $item['position_name']], [
                                'code' => $item['position_code'] ?? null,
                                'description' => $item['notes'] ?? null,
                            ]);
                            $importedCount++;
                        }
                        break;
                    case 'products':
                        if (! empty($item['product_name'])) {
                            $this->findOrCreateProduct($item['product_name'], $item);
                            $importedCount++;
                        }
                        break;
                    case 'vendors':
                        if (! empty($item['vendor_name'])) {
                            Vendor::firstOrCreate(['name' => $item['vendor_name']], Arr::only($item, [
                                'contact_person', 'email', 'phone', 'address', 'website', 'npwp_number', 'npwp_name',
                                'nib', 'bank_name', 'bank_account_number', 'bank_account_name', 'notes',
                            ]));
                            $importedCount++;
                        }
                        break;
                }
            }

            return $importedCount;
        });
    }

    private function companyFor(array $data): ?Company
    {
        $companies = Company::query()->withGlobalScope('import', new DataScope);
        if (! empty($data['company_code'])) {
            $companies->where('code', $data['company_code']);
        } elseif (! empty($data['company_name'])) {
            $companies->where('name', $data['company_name']);
        } elseif (auth()->user()?->company_id) {
            return auth()->user()->company;
        }

        $matches = $companies->limit(2)->get();

        return $matches->count() === 1 ? $matches->first() : null;
    }

    private function findOrCreateProduct(string $name, array $data): Product
    {
        $category = filled($data['category_name'] ?? null) ? Category::where('name', $data['category_name'])->first() : null;
        $brand = filled($data['brand_name'] ?? null) ? Brand::firstOrCreate(['name' => $data['brand_name']]) : null;

        return Product::firstOrCreate(['name' => $name], [
            'product_type' => $data['product_type'] ?? null,
            'description' => $data['description'] ?? null,
            'brand_id' => $brand?->id,
            'category_id' => $category?->id,
            'master_category_id' => $category?->master_category_id ?? MasterCategory::where('name', $data['master_category_name'] ?? '')->value('id'),
        ]);
    }

    private function departmentFor(array $data, ?Company $company): ?Department
    {
        $query = Department::where('company_id', $company?->id);
        if (! empty($data['department_code'])) {
            return $query->where('code', $data['department_code'])->first();
        }

        return empty($data['department_name']) ? null : $query->where('name', $data['department_name'])->first();
    }

    private function importSingleAsset(array $data): bool
    {
        if (empty($data['serial_number']) && empty($data['asset_tag'])) {
            return false;
        }

        $company = $this->companyFor($data);
        if (! $company && (! empty($data['company_code']) || ! empty($data['company_name']))) {
            return false;
        }

        $department = $this->departmentFor($data, $company);
        if (! $department && (! empty($data['department_name']) || ! empty($data['department_code']))) {
            return false;
        }
        if (! empty($data['category_name'])) {
            Category::firstOrCreate(['name' => $data['category_name']], [
                'code' => strtoupper(substr($data['category_name'], 0, 3)),
                'master_category_id' => MasterCategory::where('name', 'IT Asset')->value('id'),
            ]);
        }

        $product = ! empty($data['product_name'])
            ? $this->findOrCreateProduct($data['product_name'], $data + ['master_category_name' => 'IT Asset'])
            : null;
        $location = ! empty($data['location_name']) ? Location::where('company_id', $company?->id)->where('name', $data['location_name'])->first() : null;
        $vendor = ! empty($data['vendor_name']) ? Vendor::where('name', trim($data['vendor_name']))->first() : null;

        $status = null;
        if (! empty($data['status_name'])) {
            $status = Status::where('name', trim($data['status_name']))->first();
        }
        if (! $status) {
            $status = Status::where('name', 'Ready to Deploy')->first() ?? Status::first();
        }

        Asset::create([
            'operating_system_id' => OperatingSystem::where('name', $data['operating_system'] ?? '')->value('id'),
            'product_id' => $product?->id,
            'status_id' => $status?->id,
            'department_id' => $department?->id,
            'location_id' => $location?->id,
            'vendor_id' => $vendor?->id,
            'asset_tag' => ! empty($data['asset_tag']) ? trim($data['asset_tag']) : null,
            'serial_number' => $data['serial_number'] ?? null,
            'device_name' => $data['device_name'] ?? null,
            'user_name' => $data['user_name'] ?? null,
            'license_windows' => $data['license_windows'] ?? null,
            'license_office' => $data['license_office'] ?? null,
            'specification' => $data['specification'] ?? null,
            'accessories' => $data['accessories'] ?? null,
            'warranty_expiry_date' => ($data['warranty_expiry_date'] ?? '') ?: null,
            'purchase_date' => ! empty($data['purchase_date']) ? $data['purchase_date'] : null,
            'release_date' => ! empty($data['release_date']) ? $data['release_date'] : null,
            'purchase_cost' => ! empty($data['purchase_cost']) ? (float) $data['purchase_cost'] : null,
            'notes' => $data['notes'] ?? null,
        ]);

        return true;
    }

    private function importSingleUser(array $data): bool
    {
        if (empty($data['email']) || empty($data['name'])) {
            return false;
        }

        $company = $this->companyFor($data);
        if (! $company && (! empty($data['company_code']) || ! empty($data['company_name']))) {
            return false;
        }
        $department = $this->departmentFor($data, $company);
        if (! $department && (! empty($data['department_name']) || ! empty($data['department_code']))) {
            return false;
        }

        User::firstOrCreate(
            ['email' => trim($data['email'])],
            [
                'name' => trim($data['name']),
                'password' => Hash::make(filled($data['password'] ?? null) ? $data['password'] : Str::password()),
                'phone' => $data['phone'] ?? null,
                'position_id' => Position::where('name', $data['position_name'] ?? '')->value('id'),
                'location_id' => Location::where('company_id', $company?->id)->where('name', $data['location_name'] ?? '')->value('id'),
                'is_active' => in_array(strtolower($data['is_active'] ?? 'active'), ['active', 'yes', 'true', '1'], true),
                'company_id' => $company?->id,
                'department_id' => $department?->id,
            ]
        );

        return true;
    }

    private function importSingleConsumable(array $data): bool
    {
        if (empty($data['name'])) {
            return false;
        }

        $product = $this->findOrCreateProduct($data['name'], $data + ['master_category_name' => 'IT Consumable']);

        Consumable::create([
            'product_id' => $product->id,
            'quantity' => (int) ($data['quantity'] ?? 0),
            'status_id' => Status::where('name', $data['status_name'] ?? '')->value('id'),
            'low_threshold' => (int) ($data['low_threshold'] ?? 5),
            'purchase_cost' => ! empty($data['purchase_cost']) ? (float) $data['purchase_cost'] : null,
            'notes' => $data['notes'] ?? null,
        ]);

        return true;
    }

    private function importSingleComponent(array $data): bool
    {
        if (empty($data['name'])) {
            return false;
        }

        $totalQty = (int) ($data['quantity'] ?? 1);
        if ($totalQty < 1 || ($totalQty > 1 && filled($data['serial_number'] ?? null))) {
            return false;
        }
        $product = $this->findOrCreateProduct($data['name'], $data + ['master_category_name' => 'IT Component']);

        $singleCost = ! empty($data['purchase_cost']) ? ((float) $data['purchase_cost'] / max(1, $totalQty)) : null;

        for ($i = 0; $i < $totalQty; $i++) {
            Component::create([
                'product_id' => $product->id,
                'name' => $product->name,
                'qty' => 1,
                'category_id' => $product->category_id,
                'manufacturer' => $data['brand_name'] ?? null,
                'serial' => $data['serial_number'] ?? null,
                'min_qty' => (int) ($data['low_threshold'] ?? 0),
                'purchase_cost' => $singleCost,
                'status' => 'Ready',
                'notes' => $data['notes'] ?? null,
            ]);
        }

        return true;
    }

    private function importSingleLicense(array $data): bool
    {
        if (empty($data['name'])) {
            return false;
        }

        License::create([
            'name' => trim($data['name']),
            'product_key' => $data['product_key'] ?? null,
            'seats' => (int) ($data['seats'] ?? 1),
            'purchase_date' => ($data['purchase_date'] ?? '') ?: null,
            'expiration_date' => ($data['expiration_date'] ?? '') ?: null,
            'license_email' => $data['license_email'] ?? null,
            'manufacturer' => $data['manufacturer'] ?? null,
            'purchase_cost' => ! empty($data['purchase_cost']) ? (float) $data['purchase_cost'] : null,
            'notes' => $data['notes'] ?? null,
        ]);

        return true;
    }
}
