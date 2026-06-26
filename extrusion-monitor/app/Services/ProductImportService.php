<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Product;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Facades\Excel;

class ProductImportService
{
    /**
     * Import products from an Excel (.xlsx/.xls) file.
     *
     * Expected columns (heading row): customer_name, item_name, revision,
     *   layer, density, thickness, width, length_per_roll, plastic_type
     *
     * - Rows with unknown customer_name are skipped and added to errors.
     * - Duplicate rows (same customer_id + item_name + revision) are skipped silently.
     *
     * @return array{ imported: int, skipped: int, errors: array }
     */
    public function import(UploadedFile $file): array
    {
        $rows = $this->readRows($file);

        $imported      = 0;
        $skipped       = 0;
        $errors        = [];
        $customerCache = [];

        foreach ($rows as $index => $row) {
            $rowNumber    = $index + 2; // +2 = 1-based index + header row
            $customerName = trim((string) ($row['customer_name'] ?? ''));
            $itemName     = trim((string) ($row['item_name'] ?? ''));
            $revision     = trim((string) ($row['revision'] ?? ''));

            // Skip completely empty rows
            if ($customerName === '' && $itemName === '') {
                continue;
            }

            // Look up customer (cached to avoid N+1)
            if (!array_key_exists($customerName, $customerCache)) {
                $customerCache[$customerName] = Customer::where('name', $customerName)->value('id');
            }

            $customerId = $customerCache[$customerName];

            if (!$customerId) {
                $errors[] = ['row' => $rowNumber, 'reason' => "Customer not found: {$customerName}"];
                $skipped++;
                continue;
            }

            // Skip duplicate: same customer_id + item_name + revision
            $isDuplicate = Product::where('customer_id', $customerId)
                ->where('item_name', $itemName)
                ->where('revision', $revision)
                ->exists();

            if ($isDuplicate) {
                $skipped++;
                continue;
            }

            $lengthPerRoll = ($row['length_per_roll'] ?? '') !== ''
                ? (float) $row['length_per_roll']
                : null;

            $plasticType = trim((string) ($row['plastic_type'] ?? ''));

            Product::create([
                'customer_id'     => $customerId,
                'item_name'       => $itemName,
                'revision'        => $revision,
                'layer'           => (int) ($row['layer'] ?? 1),
                'density'         => (float) ($row['density'] ?? 0),
                'thickness'       => (float) ($row['thickness'] ?? 0),
                'width'           => (float) ($row['width'] ?? 0),
                'length_per_roll' => $lengthPerRoll,
                'plastic_type'    => $plasticType !== '' ? $plasticType : 'PE',
                'is_active'       => true,
            ]);

            $imported++;
        }

        return [
            'imported' => $imported,
            'skipped'  => $skipped,
            'errors'   => $errors,
        ];
    }

    // ─── Private Helpers ─────────────────────────────────────────────────────

    /**
     * Read all data rows from the first sheet using heading row as keys.
     */
    private function readRows(UploadedFile $file): Collection
    {
        $importer = new class implements ToCollection, WithHeadingRow {
            public Collection $data;

            public function collection(Collection $rows): void
            {
                $this->data = $rows;
            }
        };

        Excel::import($importer, $file);

        return $importer->data ?? collect();
    }
}
