<?php

namespace App\Http\Controllers;

use App\Services\ImportService;
use Carbon\Exceptions\InvalidFormatException;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ImportController extends Controller
{
    private const TYPES = [
        'Core Modules' => [
            'assets' => 'IT Assets',
            'consumables' => 'Consumables',
            'components' => 'Components & Parts',
            'licenses' => 'Software Licenses',
            'users' => 'User Accounts',
        ],
        'Master Data' => [
            'companies' => 'Companies',
            'departments' => 'Departments',
            'locations' => 'Locations',
            'positions' => 'Positions',
            'brands' => 'Brands',
            'categories' => 'Categories',
            'products' => 'Products / Models',
            'vendors' => 'Vendors',
        ],
    ];

    public function __construct(protected ImportService $importService) {}

    public function index(): View
    {
        $type = old('type', request('type'));
        $group = is_string($type) ? collect(self::TYPES)->search(fn ($types) => isset($types[$type])) : null;

        return view('pages.import.index', [
            'groups' => self::TYPES,
            'selected' => $group ? $type : 'assets',
            'selectedGroup' => $group ?: array_key_first(self::TYPES),
        ]);
    }

    public function preview(Request $request): View|RedirectResponse
    {
        $types = array_merge(...array_values(self::TYPES));
        $request->validate([
            'file' => 'required|file|mimes:csv,txt|extensions:csv,txt|max:10240',
            'type' => ['required', 'string', Rule::in(array_keys($types))],
        ]);

        $file = $request->file('file');
        $parsed = $this->importService->parseCsvFile($file);
        $header = $parsed['header'];
        $rows = $parsed['rows'];

        if (! array_filter($header, fn ($value) => filled($value))) {
            return back()->withInput()->with('error', 'The file needs a header row with column names.');
        }

        if (! mb_check_encoding([$header, $rows], 'UTF-8')) {
            return back()->withInput()->with('error', 'Save the file as UTF-8 and upload it again.');
        }

        $fields = array_map($this->normalizeColumn(...), $header);
        $supported = array_intersect($fields, $this->importService->supportedFields($request->type));
        $ignored = array_diff_key($header, $supported);
        $canImport = $supported && ! in_array('', $fields, true) && count($fields) === count(array_unique($fields));
        $preview = array_slice($rows, 0, 100);
        $totalRows = count($rows);

        $previewId = Str::random(32);
        session()->flash('import_preview_id', $previewId);
        session()->flash('import_rows', json_encode($rows));
        session()->flash('import_header', json_encode($canImport ? $supported : []));
        session()->flash('import_type', $request->type);

        return view('pages.import.preview', [
            'header' => $header,
            'fields' => $fields,
            'ignored' => $ignored,
            'canImport' => $canImport,
            'preview' => $preview,
            'type' => $request->type,
            'label' => $types[$request->type],
            'fileName' => $file->getClientOriginalName(),
            'previewId' => $previewId,
            'unevenRows' => collect($rows)->filter(fn ($row) => count($row) !== count($header))->count(),
            'totalRows' => $totalRows,
        ]);
    }

    public function process(Request $request): RedirectResponse
    {
        if (! session('import_preview_id') || session('import_preview_id') !== $request->input('preview_id')) {
            session()->keep(['import_preview_id', 'import_header', 'import_rows', 'import_type']);

            return redirect()->route('import.index')->with('error', 'This preview has expired or was replaced. Please upload the file again.');
        }

        $header = json_decode(session('import_header'), true);
        $rows = json_decode(session('import_rows'), true);
        $type = session('import_type');

        if (! $rows || ! $header) {
            return redirect()->route('import.index')->with('error', 'No data to import.');
        }

        $formattedData = [];
        foreach ($rows as $row) {
            $item = [];
            foreach ($header as $index => $field) {
                if (isset($row[$index])) {
                    $item[$field] = $field === 'password' ? $row[$index] : trim($row[$index]);
                }
            }
            $formattedData[] = $item;
        }

        try {
            $imported = $this->importService->processImport($type, $formattedData);
        } catch (QueryException|InvalidFormatException $e) {
            // Avoid exposing uploaded credentials or product keys in SQL errors.
            return redirect()->route('import.index', ['type' => $type])
                ->with('error', 'No rows were imported. Check for duplicate values, invalid dates or missing references and try again.');
        }

        session()->forget(['import_preview_id', 'import_header', 'import_rows', 'import_type']);
        $redirect = redirect()->route('import.index', ['type' => $type]);
        $skipped = count($formattedData) - $imported;
        if ($skipped > 0) {
            return $redirect->with('warning', "Processed {$imported} rows. Skipped {$skipped} rows. Check required values and company or department references.");
        }

        return $redirect->with('success', "Processed {$imported} rows successfully.");
    }

    private function normalizeColumn(?string $column): string
    {
        $name = trim((string) $column);
        $key = str($name)->replaceMatches('/([a-z])([A-Z])/', '$1_$2')->lower()
            ->replaceMatches('/[\\s_-]+/', '_')->trim('_')->toString();

        return match ($key) {
            'brand', 'category', 'status', 'company', 'department', 'position',
            'location', 'vendor', 'master_category' => $key.'_name',
            'model', 'product_model', 'model_name' => 'product_name',
            'component_name', 'consumable_name', 'license_name', 'full_name' => 'name',
            'email_address' => 'email',
            'phone_number' => 'phone',
            'holder' => 'user_name',
            'release', 'date_released' => 'release_date',
            'warranty_expiry' => 'warranty_expiry_date',
            'serial' => 'serial_number',
            'qty' => 'quantity',
            'min_qty_alert' => 'low_threshold',
            'license_key', 'activation_key' => 'product_key',
            'windows_license', 'windows_license_key' => 'license_windows',
            'office_license', 'office_license_key' => 'license_office',
            default => $key,
        };
    }

    public function downloadTemplate($type)
    {
        switch ($type) {
            case 'assets':
                $headers = [
                    'Asset Tag',
                    'Device Name',
                    'Brand',
                    'Product Model',
                    'Category',
                    'Serial Number',
                    'Product Number',
                    'Status',
                    'Company',
                    'Department',
                    'Location',
                    'Holder',
                    'Vendor',
                    'Operating System',
                    'Release Date',
                    'Purchase Date',
                    'Warranty Expiry',
                    'Purchase Cost',
                    'Invoice Number',
                    'Windows License',
                    'Office License',
                    'Wireless MAC',
                    'Ethernet MAC',
                    'Specification',
                    'Accessories',
                    'Notes',
                ];
                $rows = [
                    [
                        'AST-IT-2026-001',
                        'MacBook Pro M3 Max',
                        'Apple',
                        'MacBook Pro 16 Inch M3 Max',
                        'Notebook',
                        'SN-MAC2026-001',
                        'PN-MBP16-01',
                        'Ready to Deploy',
                        'PT Diastika Biotekindo',
                        'Information Technology',
                        'Head Office Jakarta',
                        'Dzul Khair Aropian',
                        'Bhinneka Mentari Dimensi',
                        'macOS Sequoia',
                        '2026-01-01',
                        '2026-01-15',
                        '2028-01-15',
                        '45000000',
                        'INV-2026-001',
                        '',
                        '',
                        'AA:BB:CC:DD:EE:FF',
                        '11:22:33:44:55:66',
                        'Apple M3 Max 36GB RAM 1TB SSD',
                        'Charger 140W, Sleeve',
                        'Primary Developer Laptop',
                    ],
                    [
                        'AST-IT-2026-002',
                        'Dell XPS 15 Workstation',
                        'Dell',
                        'Dell XPS 15 9530',
                        'Notebook',
                        'SN-DELL2026-002',
                        'PN-XPS15-9530',
                        'Deployed',
                        'PT Diastika Biotekindo',
                        'Finance & Accounting',
                        'Head Office Jakarta',
                        'Dian',
                        'Global IT Solution',
                        'Windows 11 Pro',
                        '2026-01-10',
                        '2026-02-01',
                        '2029-02-01',
                        '32000000',
                        'INV-2026-088',
                        'WIN-11-PRO-KEY',
                        'MSO-365-BUS',
                        'AA:BB:CC:11:22:33',
                        '44:55:66:77:88:99',
                        'Intel Core i7 32GB RAM 1TB SSD RTX 4060',
                        'Type-C Adapter',
                        'Finance Lead Laptop',
                    ],
                ];
                break;

            case 'consumables':
                $headers = [
                    'Consumable Name',
                    'Category',
                    'Brand',
                    'Company',
                    'Location',
                    'Quantity',
                    'Min Qty Alert',
                    'Purchase Cost',
                    'Status',
                    'Notes',
                ];
                $rows = [
                    [
                        'Logitech MX Master 3S Mouse',
                        'Peripherals',
                        'Logitech',
                        'PT Diastika Biotekindo',
                        'Head Office Jakarta',
                        '50',
                        '5',
                        '1490000',
                        'In Stock',
                        'Wireless Ergonomic Mouse for Staff',
                    ],
                    [
                        'HDMI Cable 2m 4K',
                        'Cables & Adapters',
                        'Vention',
                        'PT Diastika Biotekindo',
                        'Head Office Jakarta',
                        '100',
                        '10',
                        '85000',
                        'In Stock',
                        'High Speed HDMI Cable for Meeting Rooms',
                    ],
                ];
                break;

            case 'users':
                $headers = [
                    'Full Name',
                    'Email Address',
                    'Phone Number',
                    'Company',
                    'Department',
                    'Position',
                    'Location',
                    'Is Active',
                ];
                $rows = [
                    [
                        'Budi Pratama',
                        'budi.pratama@diastika.co.id',
                        '081234567890',
                        'PT Diastika Biotekindo',
                        'Information Technology',
                        'Senior Developer',
                        'Head Office Jakarta',
                        'Active',
                    ],
                    [
                        'Siti Aminah',
                        'siti.aminah@diastika.co.id',
                        '081234567891',
                        'PT Diastika Biotekindo',
                        'Finance & Accounting',
                        'Financial Analyst',
                        'Head Office Jakarta',
                        'Active',
                    ],
                ];
                break;

            case 'companies':
                $headers = ['Company Name', 'Company Code', 'Email', 'Phone', 'Website', 'Address', 'Notes'];
                $rows = [
                    ['PT Diastika Biotekindo', 'DB', 'info@diastika.co.id', '021-1234567', 'https://diastika.co.id', 'Kabayoran Lama, Jakarta', 'Head Company'],
                    ['PT UBC Indonesia', 'UBC', 'contact@ubcindonesia.com', '021-7654321', 'https://ubcindonesia.com', 'Jakarta', 'Subsidiary Company'],
                ];
                break;

            case 'departments':
                $headers = ['Department Name', 'Department Code', 'Company', 'Notes'];
                $rows = [
                    ['Information Technology', 'IT', 'PT Diastika Biotekindo', 'IT Department'],
                    ['Finance & Accounting', 'FIN', 'PT Diastika Biotekindo', 'Finance & Tax Department'],
                    ['Human Resources', 'HR', 'PT Diastika Biotekindo', 'HR & GA Department'],
                ];
                break;

            case 'locations':
                $headers = ['Location Name', 'Location Code', 'Company', 'Address', 'City', 'State', 'Zip Code', 'Country', 'Notes'];
                $rows = [
                    ['Head Office Jakarta', 'HO-JKT', 'PT Diastika Biotekindo', 'Jl. Kebayoran Lama No. 12', 'Jakarta Selatan', 'DKI Jakarta', '12210', 'Indonesia', 'Main Headquarter'],
                    ['Branch Surabaya', 'BR-SBY', 'PT Diastika Biotekindo', 'Jl. Raya Darmo', 'Surabaya', 'Jawa Timur', '60241', 'Indonesia', 'Surabaya Office'],
                ];
                break;

            case 'brands':
                $headers = ['Brand Name', 'Website', 'Support Phone', 'Support Email', 'Notes'];
                $rows = [
                    ['Apple', 'https://apple.com', '1-800-MY-APPLE', 'support@apple.com', 'Apple Hardware & Devices'],
                    ['Dell', 'https://dell.com', '1-800-DELL-CARE', 'support@dell.com', 'Dell Workstations & Servers'],
                    ['Logitech', 'https://logitech.com', '1-800-LOGITECH', 'support@logitech.com', 'Computer Peripherals'],
                ];
                break;

            case 'categories':
                $headers = ['Category Name', 'Master Category', 'Category Code', 'EULA Name', 'Notes'];
                $rows = [
                    ['Notebook', 'IT Asset', 'NB', 'Standard Hardware EULA', 'Laptop Computers'],
                    ['Printer', 'IT Asset', 'PR', 'Standard Hardware EULA', 'Desktop Printers'],
                    ['Peripherals', 'IT Consumable', 'PERIPH', '', 'Mice, Keyboards, Audio'],
                ];
                break;

            case 'positions':
                $headers = ['Position Name', 'Position Code', 'Department', 'Notes'];
                $rows = [
                    ['Senior Developer', 'SR-DEV', 'Information Technology', 'Lead Developer Position'],
                    ['IT Support Specialist', 'IT-SUPP', 'Information Technology', 'Helpdesk & Support'],
                    ['Financial Analyst', 'FIN-ANL', 'Finance & Accounting', 'Finance Analyst'],
                ];
                break;

            case 'vendors':
                $headers = ['Vendor Name', 'Contact Person', 'Email', 'Phone', 'Website', 'Address', 'NPWP Number', 'NPWP Name', 'NIB', 'Bank Name', 'Bank Account Number', 'Bank Account Name', 'Notes'];
                $rows = [
                    ['PT Jasanet Mitra Network', 'Erna', 'admin@jasanet.co.id', '085894711377', 'https://jasanet.co.id', 'Jakarta', '12.345.678.9-012.000', 'PT Jasanet', '1234567890', 'BCA', '1234567890', 'PT Jasanet Mitra Network', 'Network Vendor'],
                    ['Bhinneka Mentari Dimensi', 'Sales Team', 'sales@bhinneka.com', '021-29292828', 'https://bhinneka.com', 'Jakarta', '', '', '', 'BCA', '0987654321', 'Bhinneka Mentari Dimensi', 'IT Hardware Vendor'],
                ];
                break;

            case 'products':
                $headers = ['Product Name', 'Brand', 'Category', 'Master Category', 'Product Type', 'Description'];
                $rows = [
                    ['MacBook Pro 16 M3 Max', 'Apple', 'Notebook', 'IT Asset', 'Hardware', '16-inch Apple Laptop'],
                    ['Dell XPS 15 9530', 'Dell', 'Notebook', 'IT Asset', 'Hardware', '15-inch Dell Laptop'],
                ];
                break;

            case 'components':
                $headers = ['Component Name', 'Category', 'Brand', 'Serial Number', 'Quantity', 'Min Qty Alert', 'Purchase Cost', 'Location', 'Notes'];
                $rows = [
                    ['DDR5 32GB RAM SODIMM', 'Memory RAM', 'Corsair', 'SN-RAM-001', '1', '1', '1850000', 'Head Office Jakarta', 'DDR5 Laptop Memory'],
                    ['Samsung 990 PRO 2TB SSD', 'Storage SSD', 'Samsung', 'SN-SSD-002', '1', '1', '2450000', 'Head Office Jakarta', 'NVMe M.2 SSD'],
                ];
                break;

            case 'licenses':
                $headers = ['License Name', 'License Key', 'Category', 'Manufacturer', 'Seats', 'Purchase Cost', 'Purchase Date', 'Expiration Date', 'Notes'];
                $rows = [
                    ['Microsoft 365 Business Premium', 'MS365-KEY-2026-XYZ', 'Software License', 'Microsoft', '100', '25000000', '2026-01-01', '2027-01-01', 'Annual License'],
                    ['Adobe Creative Cloud All Apps', 'ADOBE-CC-2026-ABC', 'Software License', 'Adobe', '15', '18000000', '2026-02-01', '2027-02-01', 'Design Team Licenses'],
                ];
                break;

            default:
                $headers = ['Name', 'Email'];
                $rows = [];
                break;
        }

        $fp = fopen('php://temp', 'r+');
        fputcsv($fp, $headers);
        foreach ($rows as $row) {
            fputcsv($fp, $row);
        }
        rewind($fp);
        $csv = stream_get_contents($fp);
        fclose($fp);

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename={$type}_template.csv",
        ]);
    }
}
