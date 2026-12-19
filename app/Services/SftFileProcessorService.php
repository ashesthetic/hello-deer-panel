<?php

namespace App\Services;

use App\Models\DepartmentSale;
use App\Models\FileImport;
use App\Models\ItemSale;
use App\Models\PbDepartment;
use App\Models\PbSku;
use Illuminate\Support\Facades\Storage;

class SftFileProcessorService
{
    /**
     * Process all SFT files for a given date and return aggregated data
     */
    public function processSftFiles(string $importDate): array
    {
        // Ensure the date is in Y-m-d format
        $formattedDate = \Carbon\Carbon::parse($importDate)->format('Y-m-d');
        
        // Get all unprocessed SFT files for the given date
        $sftFiles = FileImport::whereDate('import_date', $formattedDate)
            ->where(function ($query) {
                $query->where('original_name', 'like', '%.sft')
                    ->orWhere('original_name', 'like', '%.SFT');
            })
            ->get();

        if ($sftFiles->isEmpty()) {
            return [
                'success' => false,
                'message' => "No SFT files found for the date: {$formattedDate}",
                'data' => null
            ];
        }

        $aggregatedData = [
            // Sales totals
            'total_sales' => 0,
            'fuel_sales' => 0,
            'item_sales' => 0,
            'gst' => 0,
            'penny_rounding' => 0,
            'total_pos' => 0,
            'canadian_cash' => 0,
            'safedrops_count' => 0,
            'safedrops_amount' => 0,
            'cash_on_hand' => 0,
            'fuel_tax_gst' => 0,
            'payouts' => 0,
            'pos_payout' => 0,
            'lotto_payout' => 0,
            'cashback_payout' => 0,
            'uhaul_payout' => 0,
            'vendor_payout' => 0,
            'loyalty_discounts' => 0,
            // POS Transaction Details
            'pos_visa' => 0,
            'pos_mastercard' => 0,
            'pos_amex' => 0,
            'pos_commercial' => 0,
            'pos_up_credit' => 0,
            'pos_discover' => 0,
            'pos_interac_debit' => 0,
            'pos_debit_transaction_count' => 0,
            // AFD Transaction Details
            'afd_visa' => 0,
            'afd_mastercard' => 0,
            'afd_amex' => 0,
            'afd_commercial' => 0,
            'afd_up_credit' => 0,
            'afd_discover' => 0,
            'afd_interac_debit' => 0,
            'afd_debit_transaction_count' => 0,
            // Department Totals
            'tobacco_25' => 0,
            'tobacco_20' => 0,
            'lottery_total' => 0,
            'prepay_total' => 0,
            // Loyalty Discounts
            'journey_discount' => 0,
            'aeroplan_discount' => 0,
            // Transaction Counts
            'total_transactions' => 0,
            'fuel_transactions' => 0,
            'store_transactions' => 0,
            // Fuel Volume Data
            'diesel_volume' => 0,
            'diesel_total' => 0,
            'regular_volume' => 0,
            'regular_total' => 0,
            'plus_volume' => 0,
            'plus_total' => 0,
            'sup_plus_volume' => 0,
            'sup_plus_total' => 0,
            'files_processed' => 0,
            'files_with_errors' => 0,
            'processed_files' => [],
            'errors' => []
        ];

        foreach ($sftFiles as $file) {
            try {
                $fileData = $this->parseSftFile($file);
                
                if ($fileData['success']) {
                    $aggregatedData['total_sales'] += $fileData['data']['total_sales'];
                    $aggregatedData['fuel_sales'] += $fileData['data']['fuel_sales'];
                    $aggregatedData['item_sales'] += $fileData['data']['item_sales'];
                    $aggregatedData['gst'] += $fileData['data']['gst'];
                    $aggregatedData['penny_rounding'] += $fileData['data']['penny_rounding'];
                    $aggregatedData['total_pos'] += $fileData['data']['total_pos'];
                    $aggregatedData['canadian_cash'] += $fileData['data']['canadian_cash'];
                    $aggregatedData['safedrops_count'] += $fileData['data']['safedrops_count'];
                    $aggregatedData['safedrops_amount'] += $fileData['data']['safedrops_amount'];
                    $aggregatedData['cash_on_hand'] += $fileData['data']['cash_on_hand'];
                    $aggregatedData['fuel_tax_gst'] += $fileData['data']['fuel_tax_gst'];
                    $aggregatedData['payouts'] += $fileData['data']['payouts'];
                    $aggregatedData['pos_payout'] += $fileData['data']['pos_payout'];
                    $aggregatedData['lotto_payout'] += $fileData['data']['lotto_payout'];
                    $aggregatedData['cashback_payout'] += $fileData['data']['cashback_payout'];
                    $aggregatedData['uhaul_payout'] += $fileData['data']['uhaul_payout'];
                    $aggregatedData['vendor_payout'] += $fileData['data']['vendor_payout'];
                    $aggregatedData['loyalty_discounts'] += $fileData['data']['loyalty_discounts'];
                    // POS Transaction Details
                    $aggregatedData['pos_visa'] += $fileData['data']['pos_visa'];
                    $aggregatedData['pos_mastercard'] += $fileData['data']['pos_mastercard'];
                    $aggregatedData['pos_amex'] += $fileData['data']['pos_amex'];
                    $aggregatedData['pos_commercial'] += $fileData['data']['pos_commercial'];
                    $aggregatedData['pos_up_credit'] += $fileData['data']['pos_up_credit'];
                    $aggregatedData['pos_discover'] += $fileData['data']['pos_discover'];
                    $aggregatedData['pos_interac_debit'] += $fileData['data']['pos_interac_debit'];
                    $aggregatedData['pos_debit_transaction_count'] += $fileData['data']['pos_debit_transaction_count'];
                    // AFD Transaction Details
                    $aggregatedData['afd_visa'] += $fileData['data']['afd_visa'];
                    $aggregatedData['afd_mastercard'] += $fileData['data']['afd_mastercard'];
                    $aggregatedData['afd_amex'] += $fileData['data']['afd_amex'];
                    $aggregatedData['afd_commercial'] += $fileData['data']['afd_commercial'];
                    $aggregatedData['afd_up_credit'] += $fileData['data']['afd_up_credit'];
                    $aggregatedData['afd_discover'] += $fileData['data']['afd_discover'];
                    $aggregatedData['afd_interac_debit'] += $fileData['data']['afd_interac_debit'];
                    $aggregatedData['afd_debit_transaction_count'] += $fileData['data']['afd_debit_transaction_count'];
                    // Department Totals
                    $aggregatedData['tobacco_25'] += $fileData['data']['tobacco_25'];
                    $aggregatedData['tobacco_20'] += $fileData['data']['tobacco_20'];
                    $aggregatedData['lottery_total'] += $fileData['data']['lottery_total'];
                    $aggregatedData['prepay_total'] += $fileData['data']['prepay_total'];
                    // Loyalty Discounts
                    $aggregatedData['journey_discount'] += $fileData['data']['journey_discount'];
                    $aggregatedData['aeroplan_discount'] += $fileData['data']['aeroplan_discount'];
                    // Transaction Counts
                    $aggregatedData['total_transactions'] += $fileData['data']['total_transactions'];
                    $aggregatedData['fuel_transactions'] += $fileData['data']['fuel_transactions'];
                    $aggregatedData['store_transactions'] += $fileData['data']['store_transactions'];
                    // Fuel Volume Data
                    $aggregatedData['diesel_volume'] += $fileData['data']['diesel_volume'];
                    $aggregatedData['diesel_total'] += $fileData['data']['diesel_total'];
                    $aggregatedData['regular_volume'] += $fileData['data']['regular_volume'];
                    $aggregatedData['regular_total'] += $fileData['data']['regular_total'];
                    $aggregatedData['plus_volume'] += $fileData['data']['plus_volume'];
                    $aggregatedData['plus_total'] += $fileData['data']['plus_total'];
                    $aggregatedData['sup_plus_volume'] += $fileData['data']['sup_plus_volume'];
                    $aggregatedData['sup_plus_total'] += $fileData['data']['sup_plus_total'];
                    $aggregatedData['files_processed']++;
                    
                    $aggregatedData['processed_files'][] = [
                        'file_name' => $file->original_name,
                        'total_sales' => $fileData['data']['total_sales'],
                        'fuel_sales' => $fileData['data']['fuel_sales'],
                        'item_sales' => $fileData['data']['item_sales'],
                        'gst' => $fileData['data']['gst'],
                        'penny_rounding' => $fileData['data']['penny_rounding'],
                        'total_pos' => $fileData['data']['total_pos'],
                        'canadian_cash' => $fileData['data']['canadian_cash'],
                        'safedrops_count' => $fileData['data']['safedrops_count'],
                        'safedrops_amount' => $fileData['data']['safedrops_amount'],
                        'cash_on_hand' => $fileData['data']['cash_on_hand'],
                        'fuel_tax_gst' => $fileData['data']['fuel_tax_gst'],
                        'payouts' => $fileData['data']['payouts'],
                        'pos_payout' => $fileData['data']['pos_payout'],
                        'lotto_payout' => $fileData['data']['lotto_payout'],
                        'cashback_payout' => $fileData['data']['cashback_payout'],
                        'uhaul_payout' => $fileData['data']['uhaul_payout'],
                        'vendor_payout' => $fileData['data']['vendor_payout'],
                        'loyalty_discounts' => $fileData['data']['loyalty_discounts'],
                        // POS Transaction Details
                        'pos_visa' => $fileData['data']['pos_visa'],
                        'pos_mastercard' => $fileData['data']['pos_mastercard'],
                        'pos_amex' => $fileData['data']['pos_amex'],
                        'pos_commercial' => $fileData['data']['pos_commercial'],
                        'pos_up_credit' => $fileData['data']['pos_up_credit'],
                        'pos_discover' => $fileData['data']['pos_discover'],
                        'pos_interac_debit' => $fileData['data']['pos_interac_debit'],
                        'pos_debit_transaction_count' => $fileData['data']['pos_debit_transaction_count'],
                        // AFD Transaction Details
                        'afd_visa' => $fileData['data']['afd_visa'],
                        'afd_mastercard' => $fileData['data']['afd_mastercard'],
                        'afd_amex' => $fileData['data']['afd_amex'],
                        'afd_commercial' => $fileData['data']['afd_commercial'],
                        'afd_up_credit' => $fileData['data']['afd_up_credit'],
                        'afd_discover' => $fileData['data']['afd_discover'],
                        'afd_interac_debit' => $fileData['data']['afd_interac_debit'],
                        'afd_debit_transaction_count' => $fileData['data']['afd_debit_transaction_count'],
                        // Department Totals
                        'tobacco_25' => $fileData['data']['tobacco_25'],
                        'tobacco_20' => $fileData['data']['tobacco_20'],
                        'lottery_total' => $fileData['data']['lottery_total'],
                        'prepay_total' => $fileData['data']['prepay_total'],
                        // Loyalty Discounts
                        'journey_discount' => $fileData['data']['journey_discount'],
                        'aeroplan_discount' => $fileData['data']['aeroplan_discount'],
                        // Transaction Counts
                        'total_transactions' => $fileData['data']['total_transactions'],
                        'fuel_transactions' => $fileData['data']['fuel_transactions'],
                        'store_transactions' => $fileData['data']['store_transactions'],
                        // Fuel Volume Data
                        'diesel_volume' => $fileData['data']['diesel_volume'],
                        'diesel_total' => $fileData['data']['diesel_total'],
                        'regular_volume' => $fileData['data']['regular_volume'],
                        'regular_total' => $fileData['data']['regular_total'],
                        'plus_volume' => $fileData['data']['plus_volume'],
                        'plus_total' => $fileData['data']['plus_total'],
                        'sup_plus_volume' => $fileData['data']['sup_plus_volume'],
                        'sup_plus_total' => $fileData['data']['sup_plus_total']
                    ];
                    
                    // Mark file as processed
                    $file->markAsProcessed();
                } else {
                    $aggregatedData['files_with_errors']++;
                    $aggregatedData['errors'][] = [
                        'file_name' => $file->original_name,
                        'error' => $fileData['message']
                    ];
                }
            } catch (\Exception $e) {
                $aggregatedData['files_with_errors']++;
                $aggregatedData['errors'][] = [
                    'file_name' => $file->original_name,
                    'error' => 'Exception: ' . $e->getMessage()
                ];
            }
        }

        return [
            'success' => true,
            'message' => "Processed {$aggregatedData['files_processed']} files successfully",
            'data' => $aggregatedData
        ];
    }

    /**
     * Parse individual SFT file and extract sales data
     */
    private function parseSftFile(FileImport $file): array
    {
        try {
            $filePath = $file->getFullPath();
            
            if (!file_exists($filePath)) {
                return [
                    'success' => false,
                    'message' => 'File not found: ' . $file->original_name
                ];
            }

            $content = file_get_contents($filePath);
            if ($content === false) {
                return [
                    'success' => false,
                    'message' => 'Could not read file: ' . $file->original_name
                ];
            }

            // Split content into lines
            $lines = explode("\n", $content);
            
            $salesData = [
                'total_sales' => 0,
                'fuel_sales' => 0,
                'item_sales' => 0,
                'gst' => 0,
                'penny_rounding' => 0,
                'total_pos' => 0,
                'canadian_cash' => 0,
                'safedrops_count' => 0,
                'safedrops_amount' => 0,
                'cash_on_hand' => 0,
                'fuel_tax_gst' => 0,
                'payouts' => 0,
                'pos_payout' => 0,
                'lotto_payout' => 0,
                'cashback_payout' => 0,
                'uhaul_payout' => 0,
                'vendor_payout' => 0,
                'loyalty_discounts' => 0,
                // POS Transaction Details
                'pos_visa' => 0,
                'pos_mastercard' => 0,
                'pos_amex' => 0,
                'pos_commercial' => 0,
                'pos_up_credit' => 0,
                'pos_discover' => 0,
                'pos_interac_debit' => 0,
                'pos_debit_transaction_count' => 0,
                // AFD Transaction Details
                'afd_visa' => 0,
                'afd_mastercard' => 0,
                'afd_amex' => 0,
                'afd_commercial' => 0,
                'afd_up_credit' => 0,
                'afd_discover' => 0,
                'afd_interac_debit' => 0,
                'afd_debit_transaction_count' => 0,
                // Department Totals
                'tobacco_25' => 0,
                'tobacco_20' => 0,
                'lottery_total' => 0,
                'prepay_total' => 0,
                // Loyalty Discounts
                'journey_discount' => 0,
                'aeroplan_discount' => 0,
                // Transaction Counts
                'total_transactions' => 0,
                'fuel_transactions' => 0,
                'store_transactions' => 0,
                // Fuel Volume Data
                'diesel_volume' => 0,
                'diesel_total' => 0,
                'regular_volume' => 0,
                'regular_total' => 0,
                'plus_volume' => 0,
                'plus_total' => 0,
                'sup_plus_volume' => 0,
                'sup_plus_total' => 0
            ];

            // Parse lines to find sales data
            $currentSection = '';
            $currentDepartment = '';
            $currentLoyaltySection = '';
            foreach ($lines as $line) {
                $line = trim($line);
                
                // Track departments
                if (preg_match('/Department: \d+\s+(.*)/', $line, $matches)) {
                    $currentDepartment = trim($matches[1]);
                    continue;
                }
                
                // Track loyalty sections
                if (preg_match('/^\s*Aeroplan\s*$/', $line)) {
                    $currentLoyaltySection = 'aeroplan';
                    continue;
                } elseif (preg_match('/^\s*JOURNIE Rewards\s*$/', $line)) {
                    $currentLoyaltySection = 'journey';
                    continue;
                } elseif (preg_match('/^\s*Points earned\s*$/', $line)) {
                    // End of loyalty section
                    $currentLoyaltySection = '';
                }
                
                // Track which section we're in
                if (preg_match('/^\s*AFD CREDIT POS TOTALS\s*$/', $line)) {
                    $currentSection = 'afd_credit_totals';
                    continue;
                } elseif (preg_match('/^\s*AFD DEBIT POS TOTALS\s*$/', $line)) {
                    $currentSection = 'afd_debit_totals';
                    continue;
                } elseif (preg_match('/^\s*POS TOTALS\s*$/', $line)) {
                    $currentSection = 'pos_totals';
                    continue;
                } elseif (preg_match('/^\s*DEBIT TOTALS\s*$/', $line)) {
                    $currentSection = 'debit_totals';
                    continue;
                } elseif (preg_match('/^\s*PAYOUTS\s*$/', $line)) {
                    $currentSection = 'payouts';
                    continue;
                } elseif (preg_match('/^[A-Z].*[A-Z]$/', $line) && strlen($line) > 10) {
                    // New section header, reset current section
                    $currentSection = '';
                }
                
                // Look for Fuel sales
                if (preg_match('/Fuel sales\s+(\d+\.\d+)/', $line, $matches)) {
                    $salesData['fuel_sales'] = (float) $matches[1];
                }
                
                // Look for Item Sales
                if (preg_match('/Item Sales\s+(\d+\.\d+)/', $line, $matches)) {
                    $salesData['item_sales'] = (float) $matches[1];
                }
                
                // Look for Total Sales
                if (preg_match('/Total Sales\s+(\d+\.\d+)/', $line, $matches)) {
                    $salesData['total_sales'] = (float) $matches[1];
                }
                
                // Look for GST
                if (preg_match('/^\s*GST\s+(\d+\.\d+)/', $line, $matches)) {
                    $salesData['gst'] = (float) $matches[1];
                }
                
                // Look for Penny Rounding
                if (preg_match('/Penny Rounding\s+(\d+\.\d+)/', $line, $matches)) {
                    $salesData['penny_rounding'] = (float) $matches[1];
                }
                
                // Look for Total POS
                if (preg_match('/Total POS\s+(\d+\.\d+)/', $line, $matches)) {
                    $salesData['total_pos'] = (float) $matches[1];
                }
                
                // Look for Canadian Cash
                if (preg_match('/Canadian Cash\s+(\d+\.\d+)/', $line, $matches)) {
                    $salesData['canadian_cash'] = (float) $matches[1];
                }
                
                // Look for Safedrops (format: "Safedrops      2    178.35")
                if (preg_match('/Safedrops\s+(\d+)\s+(\d+\.\d+)/', $line, $matches)) {
                    $salesData['safedrops_count'] = (int) $matches[1];
                    $salesData['safedrops_amount'] = (float) $matches[2];
                }
                
                // Look for Cash On Hand
                if (preg_match('/Cash On Hand\s+(\d+\.\d+)/', $line, $matches)) {
                    $salesData['cash_on_hand'] = (float) $matches[1];
                }
                
                // Look for Fuel tax - GST
                if (preg_match('/Fuel tax - GST\s+\$\s*(\d+\.\d+)/', $line, $matches)) {
                    $salesData['fuel_tax_gst'] = (float) $matches[1];
                }
                
                // Look for Payouts summary line
                if (preg_match('/^Payouts\s+(\d+\.\d+)/', $line, $matches)) {
                    $salesData['payouts'] = (float) $matches[1];
                }

                // Parse individual payout lines within PAYOUTS section
                if ($currentSection === 'payouts') {
                    if (preg_match('/POS Payout\s+([\d.]+)/', $line, $matches)) {
                        $salesData['pos_payout'] = (float) $matches[1];
                    } elseif (preg_match('/Lotto Payout\s+([\d.]+)/', $line, $matches)) {
                        $salesData['lotto_payout'] = (float) $matches[1];
                    } elseif (preg_match('/Cashback Payout\s+([\d.]+)/', $line, $matches)) {
                        $salesData['cashback_payout'] = (float) $matches[1];
                    } elseif (preg_match('/Uhaul Payout\s+([\d.]+)/', $line, $matches)) {
                        $salesData['uhaul_payout'] = (float) $matches[1];
                    } elseif (preg_match('/Vendor Payout\s+([\d.]+)/', $line, $matches)) {
                        $salesData['vendor_payout'] = (float) $matches[1];
                    }
                }

                // Look for Total loyalty discounts
                if (preg_match('/Total loyalty discounts\s+(\d+\.\d+)/', $line, $matches)) {
                    $salesData['loyalty_discounts'] += (float) $matches[1];
                }
                
                // Parse transaction details based on current section
                if ($currentSection === 'pos_totals') {
                    if (preg_match('/VISA\s+(\d+)\s+(\d+\.\d+)\s+\d+\s+\d+\.\d+/', $line, $matches)) {
                        $salesData['pos_visa'] = (float) $matches[2];
                    } elseif (preg_match('/MASTERCARD\s+(\d+)\s+(\d+\.\d+)\s+\d+\s+\d+\.\d+/', $line, $matches)) {
                        $salesData['pos_mastercard'] = (float) $matches[2];
                    } elseif (preg_match('/AMEX\s+(\d+)\s+(\d+\.\d+)\s+\d+\s+\d+\.\d+/', $line, $matches)) {
                        $salesData['pos_amex'] = (float) $matches[2];
                    } elseif (preg_match('/COMMERCIAL\s+(\d+)\s+(\d+\.\d+)\s+\d+\s+\d+\.\d+/', $line, $matches)) {
                        $salesData['pos_commercial'] = (float) $matches[2];
                    } elseif (preg_match('/UP CREDIT\s+(\d+)\s+(\d+\.\d+)\s+\d+\s+\d+\.\d+/', $line, $matches)) {
                        $salesData['pos_up_credit'] = (float) $matches[2];
                    } elseif (preg_match('/DISCOVER\s+(\d+)\s+(\d+\.\d+)\s+\d+\s+\d+\.\d+/', $line, $matches)) {
                        $salesData['pos_discover'] = (float) $matches[2];
                    }
                } elseif ($currentSection === 'debit_totals') {
                    if (preg_match('/INTERAC\s+(\d+)\s+(\d+\.\d+)\s+\d+\s+\d+\.\d+/', $line, $matches)) {
                        $salesData['pos_interac_debit'] = (float) $matches[2];
                        $salesData['pos_debit_transaction_count'] = (int) $matches[1];
                    }
                } elseif ($currentSection === 'afd_credit_totals') {
                    if (preg_match('/VISA\s+(\d+)\s+(\d+\.\d+)\s+\d+\s+\d+\.\d+/', $line, $matches)) {
                        $salesData['afd_visa'] = (float) $matches[2];
                    } elseif (preg_match('/MASTERCARD\s+(\d+)\s+(\d+\.\d+)\s+\d+\s+\d+\.\d+/', $line, $matches)) {
                        $salesData['afd_mastercard'] = (float) $matches[2];
                    } elseif (preg_match('/AMEX\s+(\d+)\s+(\d+\.\d+)\s+\d+\s+\d+\.\d+/', $line, $matches)) {
                        $salesData['afd_amex'] = (float) $matches[2];
                    } elseif (preg_match('/COMMERCIAL\s+(\d+)\s+(\d+\.\d+)\s+\d+\s+\d+\.\d+/', $line, $matches)) {
                        $salesData['afd_commercial'] = (float) $matches[2];
                    } elseif (preg_match('/UP CREDIT\s+(\d+)\s+(\d+\.\d+)\s+\d+\s+\d+\.\d+/', $line, $matches)) {
                        $salesData['afd_up_credit'] = (float) $matches[2];
                    } elseif (preg_match('/DISCOVER\s+(\d+)\s+(\d+\.\d+)\s+\d+\s+\d+\.\d+/', $line, $matches)) {
                        $salesData['afd_discover'] = (float) $matches[2];
                    }
                } elseif ($currentSection === 'afd_debit_totals') {
                    if (preg_match('/INTERAC\s+(\d+)\s+(\d+\.\d+)/', $line, $matches)) {
                        $salesData['afd_interac_debit'] = (float) $matches[2];
                        $salesData['afd_debit_transaction_count'] = (int) $matches[1];
                    }
                }
                
                // Parse department-based totals
                if (preg_match('/Grand Total\s+\d+\s+\d+\s+\$\s*(\d+\.\d+)/', $line, $matches)) {
                    $total = (float) $matches[1];
                    
                    // Check for Tobacco 25% categories
                    if (stripos($currentDepartment, 'CIG SINGLE 25') !== false ||
                        stripos($currentDepartment, 'RBH 25') !== false ||
                        stripos($currentDepartment, 'JTI 25') !== false ||
                        stripos($currentDepartment, 'Imperial 25') !== false ||
                        stripos($currentDepartment, 'Cigar 25') !== false) {
                        $salesData['tobacco_25'] += $total;
                    }
                    // Check for Tobacco 20% categories  
                    elseif (stripos($currentDepartment, 'CIG SINGLE 20') !== false ||
                            stripos($currentDepartment, 'RBH 20') !== false ||
                            stripos($currentDepartment, 'JTI 20') !== false ||
                            stripos($currentDepartment, 'Imperial 20') !== false ||
                            stripos($currentDepartment, 'Cigar 20') !== false ||
                            stripos($currentDepartment, 'CTC') !== false ||
                            stripos($currentDepartment, '20 Packs') !== false) {
                        $salesData['tobacco_20'] += $total;
                    }
                    // Check for lottery categories
                    elseif (stripos($currentDepartment, 'LOTTO') !== false || 
                            stripos($currentDepartment, 'SCRATCH LOTTERY') !== false) {
                        $salesData['lottery_total'] += $total;
                    }
                    // Check for prepaid categories
                    elseif (stripos($currentDepartment, 'PHONE CARDS') !== false) {
                        $salesData['prepay_total'] += $total;
                    }
                }
                
                // Extract transaction counts (format: "Total transactions................... 82")
                if (preg_match('/Total transactions[\s.]+(\d+)/i', $line, $matches)) {
                    $salesData['total_transactions'] = (int) $matches[1];
                }
                if (preg_match('/Fuel only transactions[\s.]+(\d+)/i', $line, $matches)) {
                    $salesData['fuel_transactions'] = (int) $matches[1];
                }

                // Extract loyalty discounts
                if ($currentLoyaltySection && preg_match('/Total\s+loyalty\s+discounts\s+([\d,]+\.?\d*)/', $line, $matches)) {
                    $value = floatval(str_replace(',', '', $matches[1]));
                    if ($currentLoyaltySection === 'journey') {
                        $salesData['journey_discount'] = $value;
                    } elseif ($currentLoyaltySection === 'aeroplan') {
                        $salesData['aeroplan_discount'] = $value;
                    }
                }
                
                // Parse fuel volume data from the SFT fuel table format
                // Pattern matches: "Diesel                    0.00      0.00"
                // Pattern matches: "Regular(87)             636.05    845.32"
                // Pattern matches: "Sup Plus(94)              0.00      0.00"
                // Pattern matches: "Plus(91)                 31.77     51.13"
                $fuelDataProcessed = false;
                if (preg_match('/^\s*(Diesel|Regular\(\d+\)|Sup\s*Plus\(\d+\)|Plus\(\d+\))\s+([\d,]+\.?\d*)\s+([\d,]+\.?\d*)\s*$/', $line, $matches)) {
                    $fuelType = trim($matches[1]);
                    $volume = floatval(str_replace(',', '', $matches[2]));
                    $total = floatval(str_replace(',', '', $matches[3]));
                    
                    // Normalize fuel type names and assign to proper fields
                    if (stripos($fuelType, 'diesel') !== false) {
                        $salesData['diesel_volume'] += $volume;
                        $salesData['diesel_total'] += $total;
                    } elseif (stripos($fuelType, 'regular') !== false) {
                        $salesData['regular_volume'] += $volume;
                        $salesData['regular_total'] += $total;
                    } elseif (stripos($fuelType, 'sup') !== false && stripos($fuelType, 'plus') !== false) {
                        $salesData['sup_plus_volume'] += $volume;
                        $salesData['sup_plus_total'] += $total;
                    } elseif (stripos($fuelType, 'plus') !== false) {
                        $salesData['plus_volume'] += $volume;
                        $salesData['plus_total'] += $total;
                    }
                    $fuelDataProcessed = true;
                }
                
                // Alternative pattern for fuel data without parentheses (fallback)
                // Only run this if the primary pattern didn't already process this line
                if (!$fuelDataProcessed && preg_match('/^\s*(Diesel|Regular|Sup\s*Plus|Plus)\s+([\d,]+\.?\d*)\s+([\d,]+\.?\d*)\s*$/', $line, $matches)) {
                    $fuelType = trim($matches[1]);
                    $volume = floatval(str_replace(',', '', $matches[2]));
                    $total = floatval(str_replace(',', '', $matches[3]));
                    
                    if (stripos($fuelType, 'diesel') !== false) {
                        $salesData['diesel_volume'] += $volume;
                        $salesData['diesel_total'] += $total;
                    } elseif (stripos($fuelType, 'regular') !== false) {
                        $salesData['regular_volume'] += $volume;
                        $salesData['regular_total'] += $total;
                    } elseif (stripos($fuelType, 'sup') !== false && stripos($fuelType, 'plus') !== false) {
                        $salesData['sup_plus_volume'] += $volume;
                        $salesData['sup_plus_total'] += $total;
                    } elseif (stripos($fuelType, 'plus') !== false) {
                        $salesData['plus_volume'] += $volume;
                        $salesData['plus_total'] += $total;
                    }
                }
            }

            // Compute store_transactions as total minus fuel
            $salesData['store_transactions'] = $salesData['total_transactions'] - $salesData['fuel_transactions'];

            // SFT files can have zero sales data - this is valid, so we'll always return success
            // No validation needed for zero values as empty shifts are legitimate
            return [
                'success' => true,
                'data' => $salesData
            ];

        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => 'Error parsing file: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Scan SFT_RECEIVE_PATH for .sft files matching the given date.
     * Date is embedded in the filename as YYYYMMDD (e.g. "52221 202605010556 14650.sft").
     */
    public function scanPosDataDirectory(string $date): array
    {
        $dateCompact = \Carbon\Carbon::parse($date)->format('Ymd');
        $dir = $this->resolvePath(env('SFT_RECEIVE_PATH', 'pos/data/bulloch/sft'));

        if (!is_dir($dir)) {
            return [];
        }

        $files = glob("{$dir}/*.{sft,SFT}", GLOB_BRACE);
        if ($files === false) {
            return [];
        }

        $result = [];
        foreach ($files as $filePath) {
            $name = basename($filePath);
            if (strpos($name, $dateCompact) !== false) {
                $result[] = [
                    'name' => $name,
                    'size' => filesize($filePath),
                    'path' => $filePath,
                ];
            }
        }

        return $result;
    }

    private function resolvePath(string $path): string
    {
        if (str_starts_with($path, '/') || (strlen($path) > 1 && $path[1] === ':')) {
            return rtrim($path, '/\\');
        }
        return rtrim(base_path($path), '/\\');
    }

    /**
     * List all .sft files in SFT_RECEIVE_PATH with date extracted from file content.
     */
    public function listAllSftFiles(): array
    {
        $dir = $this->resolvePath(env('SFT_RECEIVE_PATH', 'pos/data/bulloch/sft'));
        if (!is_dir($dir)) {
            return [];
        }

        $files = glob("{$dir}/*.{sft,SFT}", GLOB_BRACE) ?: [];
        $result = [];

        foreach ($files as $filePath) {
            $name = basename($filePath);
            $date = $this->extractDateFromSftFile($filePath);
            $result[] = [
                'name' => $name,
                'size' => filesize($filePath),
                'date' => $date,
            ];
        }

        usort($result, fn($a, $b) => strcmp($b['date'] ?? '', $a['date'] ?? ''));
        return $result;
    }

    private function extractDateFromSftFile(string $filePath): ?string
    {
        $content = @file_get_contents($filePath, false, null, 0, 2000);
        if (!$content) {
            return null;
        }

        if (preg_match('/\b(\d{1,2})\s+(Jan|Feb|Mar|Apr|May|Jun|Jul|Aug|Sep|Oct|Nov|Dec)\s+(\d{2})\b/i', $content, $m)) {
            try {
                return \Carbon\Carbon::createFromFormat('j M y', "{$m[1]} {$m[2]} {$m[3]}")->format('Y-m-d');
            } catch (\Exception $e) {
                return null;
            }
        }
        return null;
    }

    /**
     * Process all SFT files for a given date from the pos/data directory
     */
    public function processSftFilesFromPosData(string $date): array
    {
        $formattedDate = \Carbon\Carbon::parse($date)->format('Y-m-d');
        $files = $this->scanPosDataDirectory($formattedDate);

        if (empty($files)) {
            return [
                'success' => false,
                'message' => "No SFT files found for the date: {$formattedDate}",
                'data' => null
            ];
        }

        return $this->aggregateSftFiles($files);
    }

    /**
     * Process specific SFT files by filename, resolving them in SFT_RECEIVE_PATH.
     */
    public function processSftFilesByNames(array $fileNames): array
    {
        $dir = $this->resolvePath(env('SFT_RECEIVE_PATH', 'pos/data/bulloch/sft'));
        $files = [];
        foreach ($fileNames as $name) {
            $path = $dir . '/' . $name;
            if (file_exists($path)) {
                $files[] = ['name' => $name, 'size' => filesize($path), 'path' => $path];
            }
        }

        if (empty($files)) {
            return [
                'success' => false,
                'message' => 'None of the specified SFT files were found.',
                'data' => null
            ];
        }

        return $this->aggregateSftFiles($files);
    }

    private function aggregateSftFiles(array $files): array
    {
        $aggregatedData = [
            'total_sales' => 0, 'fuel_sales' => 0, 'item_sales' => 0,
            'gst' => 0, 'penny_rounding' => 0, 'total_pos' => 0,
            'canadian_cash' => 0, 'safedrops_count' => 0, 'safedrops_amount' => 0,
            'cash_on_hand' => 0, 'fuel_tax_gst' => 0, 'payouts' => 0,
            'pos_payout' => 0, 'lotto_payout' => 0, 'cashback_payout' => 0,
            'uhaul_payout' => 0, 'vendor_payout' => 0,
            'loyalty_discounts' => 0,
            'pos_visa' => 0, 'pos_mastercard' => 0, 'pos_amex' => 0,
            'pos_commercial' => 0, 'pos_up_credit' => 0, 'pos_discover' => 0,
            'pos_interac_debit' => 0, 'pos_debit_transaction_count' => 0,
            'afd_visa' => 0, 'afd_mastercard' => 0, 'afd_amex' => 0,
            'afd_commercial' => 0, 'afd_up_credit' => 0, 'afd_discover' => 0,
            'afd_interac_debit' => 0, 'afd_debit_transaction_count' => 0,
            'tobacco_25' => 0, 'tobacco_20' => 0, 'lottery_total' => 0, 'prepay_total' => 0,
            'journey_discount' => 0, 'aeroplan_discount' => 0,
            'total_transactions' => 0, 'fuel_transactions' => 0, 'store_transactions' => 0,
            'diesel_volume' => 0, 'diesel_total' => 0,
            'regular_volume' => 0, 'regular_total' => 0,
            'plus_volume' => 0, 'plus_total' => 0,
            'sup_plus_volume' => 0, 'sup_plus_total' => 0,
            'files_processed' => 0, 'files_with_errors' => 0,
            'processed_files' => [], 'errors' => []
        ];

        foreach ($files as $fileInfo) {
            try {
                $fileData = $this->parseSftFileFromPath($fileInfo['path'], $fileInfo['name']);

                if ($fileData['success']) {
                    $aggregatedData['total_sales'] += $fileData['data']['total_sales'];
                    $aggregatedData['fuel_sales'] += $fileData['data']['fuel_sales'];
                    $aggregatedData['item_sales'] += $fileData['data']['item_sales'];
                    $aggregatedData['gst'] += $fileData['data']['gst'];
                    $aggregatedData['penny_rounding'] += $fileData['data']['penny_rounding'];
                    $aggregatedData['total_pos'] += $fileData['data']['total_pos'];
                    $aggregatedData['canadian_cash'] += $fileData['data']['canadian_cash'];
                    $aggregatedData['safedrops_count'] += $fileData['data']['safedrops_count'];
                    $aggregatedData['safedrops_amount'] += $fileData['data']['safedrops_amount'];
                    $aggregatedData['cash_on_hand'] += $fileData['data']['cash_on_hand'];
                    $aggregatedData['fuel_tax_gst'] += $fileData['data']['fuel_tax_gst'];
                    $aggregatedData['payouts'] += $fileData['data']['payouts'];
                    $aggregatedData['pos_payout'] += $fileData['data']['pos_payout'];
                    $aggregatedData['lotto_payout'] += $fileData['data']['lotto_payout'];
                    $aggregatedData['cashback_payout'] += $fileData['data']['cashback_payout'];
                    $aggregatedData['uhaul_payout'] += $fileData['data']['uhaul_payout'];
                    $aggregatedData['vendor_payout'] += $fileData['data']['vendor_payout'];
                    $aggregatedData['loyalty_discounts'] += $fileData['data']['loyalty_discounts'];
                    $aggregatedData['pos_visa'] += $fileData['data']['pos_visa'];
                    $aggregatedData['pos_mastercard'] += $fileData['data']['pos_mastercard'];
                    $aggregatedData['pos_amex'] += $fileData['data']['pos_amex'];
                    $aggregatedData['pos_commercial'] += $fileData['data']['pos_commercial'];
                    $aggregatedData['pos_up_credit'] += $fileData['data']['pos_up_credit'];
                    $aggregatedData['pos_discover'] += $fileData['data']['pos_discover'];
                    $aggregatedData['pos_interac_debit'] += $fileData['data']['pos_interac_debit'];
                    $aggregatedData['pos_debit_transaction_count'] += $fileData['data']['pos_debit_transaction_count'];
                    $aggregatedData['afd_visa'] += $fileData['data']['afd_visa'];
                    $aggregatedData['afd_mastercard'] += $fileData['data']['afd_mastercard'];
                    $aggregatedData['afd_amex'] += $fileData['data']['afd_amex'];
                    $aggregatedData['afd_commercial'] += $fileData['data']['afd_commercial'];
                    $aggregatedData['afd_up_credit'] += $fileData['data']['afd_up_credit'];
                    $aggregatedData['afd_discover'] += $fileData['data']['afd_discover'];
                    $aggregatedData['afd_interac_debit'] += $fileData['data']['afd_interac_debit'];
                    $aggregatedData['afd_debit_transaction_count'] += $fileData['data']['afd_debit_transaction_count'];
                    $aggregatedData['tobacco_25'] += $fileData['data']['tobacco_25'];
                    $aggregatedData['tobacco_20'] += $fileData['data']['tobacco_20'];
                    $aggregatedData['lottery_total'] += $fileData['data']['lottery_total'];
                    $aggregatedData['prepay_total'] += $fileData['data']['prepay_total'];
                    $aggregatedData['journey_discount'] += $fileData['data']['journey_discount'];
                    $aggregatedData['aeroplan_discount'] += $fileData['data']['aeroplan_discount'];
                    $aggregatedData['total_transactions'] += $fileData['data']['total_transactions'];
                    $aggregatedData['fuel_transactions'] += $fileData['data']['fuel_transactions'];
                    $aggregatedData['store_transactions'] += $fileData['data']['store_transactions'];
                    $aggregatedData['diesel_volume'] += $fileData['data']['diesel_volume'];
                    $aggregatedData['diesel_total'] += $fileData['data']['diesel_total'];
                    $aggregatedData['regular_volume'] += $fileData['data']['regular_volume'];
                    $aggregatedData['regular_total'] += $fileData['data']['regular_total'];
                    $aggregatedData['plus_volume'] += $fileData['data']['plus_volume'];
                    $aggregatedData['plus_total'] += $fileData['data']['plus_total'];
                    $aggregatedData['sup_plus_volume'] += $fileData['data']['sup_plus_volume'];
                    $aggregatedData['sup_plus_total'] += $fileData['data']['sup_plus_total'];
                    $aggregatedData['files_processed']++;
                    $aggregatedData['processed_files'][] = [
                        'file_name' => $fileInfo['name'],
                        'total_sales' => $fileData['data']['total_sales'],
                        'fuel_sales' => $fileData['data']['fuel_sales'],
                        'item_sales' => $fileData['data']['item_sales'],
                        'gst' => $fileData['data']['gst'],
                        'penny_rounding' => $fileData['data']['penny_rounding'],
                        'total_pos' => $fileData['data']['total_pos'],
                        'canadian_cash' => $fileData['data']['canadian_cash'],
                        'safedrops_count' => $fileData['data']['safedrops_count'],
                        'safedrops_amount' => $fileData['data']['safedrops_amount'],
                        'cash_on_hand' => $fileData['data']['cash_on_hand'],
                        'fuel_tax_gst' => $fileData['data']['fuel_tax_gst'],
                        'payouts' => $fileData['data']['payouts'],
                        'pos_payout' => $fileData['data']['pos_payout'],
                        'lotto_payout' => $fileData['data']['lotto_payout'],
                        'cashback_payout' => $fileData['data']['cashback_payout'],
                        'uhaul_payout' => $fileData['data']['uhaul_payout'],
                        'vendor_payout' => $fileData['data']['vendor_payout'],
                        'loyalty_discounts' => $fileData['data']['loyalty_discounts'],
                        'pos_visa' => $fileData['data']['pos_visa'],
                        'pos_mastercard' => $fileData['data']['pos_mastercard'],
                        'pos_amex' => $fileData['data']['pos_amex'],
                        'pos_commercial' => $fileData['data']['pos_commercial'],
                        'pos_up_credit' => $fileData['data']['pos_up_credit'],
                        'pos_discover' => $fileData['data']['pos_discover'],
                        'pos_interac_debit' => $fileData['data']['pos_interac_debit'],
                        'pos_debit_transaction_count' => $fileData['data']['pos_debit_transaction_count'],
                        'afd_visa' => $fileData['data']['afd_visa'],
                        'afd_mastercard' => $fileData['data']['afd_mastercard'],
                        'afd_amex' => $fileData['data']['afd_amex'],
                        'afd_commercial' => $fileData['data']['afd_commercial'],
                        'afd_up_credit' => $fileData['data']['afd_up_credit'],
                        'afd_discover' => $fileData['data']['afd_discover'],
                        'afd_interac_debit' => $fileData['data']['afd_interac_debit'],
                        'afd_debit_transaction_count' => $fileData['data']['afd_debit_transaction_count'],
                        'tobacco_25' => $fileData['data']['tobacco_25'],
                        'tobacco_20' => $fileData['data']['tobacco_20'],
                        'lottery_total' => $fileData['data']['lottery_total'],
                        'prepay_total' => $fileData['data']['prepay_total'],
                        'journey_discount' => $fileData['data']['journey_discount'],
                        'aeroplan_discount' => $fileData['data']['aeroplan_discount'],
                        'total_transactions' => $fileData['data']['total_transactions'],
                        'fuel_transactions' => $fileData['data']['fuel_transactions'],
                        'store_transactions' => $fileData['data']['store_transactions'],
                        'diesel_volume' => $fileData['data']['diesel_volume'],
                        'diesel_total' => $fileData['data']['diesel_total'],
                        'regular_volume' => $fileData['data']['regular_volume'],
                        'regular_total' => $fileData['data']['regular_total'],
                        'plus_volume' => $fileData['data']['plus_volume'],
                        'plus_total' => $fileData['data']['plus_total'],
                        'sup_plus_volume' => $fileData['data']['sup_plus_volume'],
                        'sup_plus_total' => $fileData['data']['sup_plus_total'],
                    ];
                } else {
                    $aggregatedData['files_with_errors']++;
                    $aggregatedData['errors'][] = [
                        'file_name' => $fileInfo['name'],
                        'error' => $fileData['message']
                    ];
                }
            } catch (\Exception $e) {
                $aggregatedData['files_with_errors']++;
                $aggregatedData['errors'][] = [
                    'file_name' => $fileInfo['name'],
                    'error' => 'Exception: ' . $e->getMessage()
                ];
            }
        }

        return [
            'success' => true,
            'message' => "Processed {$aggregatedData['files_processed']} files successfully",
            'data' => $aggregatedData
        ];
    }

    /**
     * Parse an SFT file directly from a filesystem path (no DB record needed)
     */
    private function parseSftFileFromPath(string $filePath, string $fileName): array
    {
        try {
            if (!file_exists($filePath)) {
                return [
                    'success' => false,
                    'message' => 'File not found: ' . $fileName
                ];
            }

            $content = file_get_contents($filePath);
            if ($content === false) {
                return [
                    'success' => false,
                    'message' => 'Could not read file: ' . $fileName
                ];
            }

            $lines = explode("\n", $content);

            $salesData = [
                'total_sales' => 0, 'fuel_sales' => 0, 'item_sales' => 0,
                'gst' => 0, 'penny_rounding' => 0, 'total_pos' => 0,
                'canadian_cash' => 0, 'safedrops_count' => 0, 'safedrops_amount' => 0,
                'cash_on_hand' => 0, 'fuel_tax_gst' => 0, 'payouts' => 0,
                'pos_payout' => 0, 'lotto_payout' => 0, 'cashback_payout' => 0,
                'uhaul_payout' => 0, 'vendor_payout' => 0,
                'loyalty_discounts' => 0,
                'pos_visa' => 0, 'pos_mastercard' => 0, 'pos_amex' => 0,
                'pos_commercial' => 0, 'pos_up_credit' => 0, 'pos_discover' => 0,
                'pos_interac_debit' => 0, 'pos_debit_transaction_count' => 0,
                'afd_visa' => 0, 'afd_mastercard' => 0, 'afd_amex' => 0,
                'afd_commercial' => 0, 'afd_up_credit' => 0, 'afd_discover' => 0,
                'afd_interac_debit' => 0, 'afd_debit_transaction_count' => 0,
                'tobacco_25' => 0, 'tobacco_20' => 0, 'lottery_total' => 0, 'prepay_total' => 0,
                'journey_discount' => 0, 'aeroplan_discount' => 0,
                'total_transactions' => 0, 'fuel_transactions' => 0, 'store_transactions' => 0,
                'diesel_volume' => 0, 'diesel_total' => 0,
                'regular_volume' => 0, 'regular_total' => 0,
                'plus_volume' => 0, 'plus_total' => 0,
                'sup_plus_volume' => 0, 'sup_plus_total' => 0,
            ];

            $currentSection = '';
            $currentDepartment = '';
            $currentLoyaltySection = '';
            foreach ($lines as $line) {
                $line = trim($line);

                if (preg_match('/Department: \d+\s+(.*)/', $line, $matches)) {
                    $currentDepartment = trim($matches[1]);
                    continue;
                }

                if (preg_match('/^\s*Aeroplan\s*$/', $line)) {
                    $currentLoyaltySection = 'aeroplan';
                    continue;
                } elseif (preg_match('/^\s*JOURNIE Rewards\s*$/', $line)) {
                    $currentLoyaltySection = 'journey';
                    continue;
                } elseif (preg_match('/^\s*Points earned\s*$/', $line)) {
                    $currentLoyaltySection = '';
                }

                if (preg_match('/^\s*AFD CREDIT POS TOTALS\s*$/', $line)) {
                    $currentSection = 'afd_credit_totals';
                    continue;
                } elseif (preg_match('/^\s*AFD DEBIT POS TOTALS\s*$/', $line)) {
                    $currentSection = 'afd_debit_totals';
                    continue;
                } elseif (preg_match('/^\s*POS TOTALS\s*$/', $line)) {
                    $currentSection = 'pos_totals';
                    continue;
                } elseif (preg_match('/^\s*DEBIT TOTALS\s*$/', $line)) {
                    $currentSection = 'debit_totals';
                    continue;
                } elseif (preg_match('/^\s*PAYOUTS\s*$/', $line)) {
                    $currentSection = 'payouts';
                    continue;
                } elseif (preg_match('/^[A-Z].*[A-Z]$/', $line) && strlen($line) > 10) {
                    $currentSection = '';
                }

                if (preg_match('/Fuel sales\s+(\d+\.\d+)/', $line, $matches)) {
                    $salesData['fuel_sales'] = (float) $matches[1];
                }
                if (preg_match('/Item Sales\s+(\d+\.\d+)/', $line, $matches)) {
                    $salesData['item_sales'] = (float) $matches[1];
                }
                if (preg_match('/Total Sales\s+(\d+\.\d+)/', $line, $matches)) {
                    $salesData['total_sales'] = (float) $matches[1];
                }
                if (preg_match('/^\s*GST\s+(\d+\.\d+)/', $line, $matches)) {
                    $salesData['gst'] = (float) $matches[1];
                }
                if (preg_match('/Penny Rounding\s+(\d+\.\d+)/', $line, $matches)) {
                    $salesData['penny_rounding'] = (float) $matches[1];
                }
                if (preg_match('/Total POS\s+(\d+\.\d+)/', $line, $matches)) {
                    $salesData['total_pos'] = (float) $matches[1];
                }
                if (preg_match('/Canadian Cash\s+(\d+\.\d+)/', $line, $matches)) {
                    $salesData['canadian_cash'] = (float) $matches[1];
                }
                if (preg_match('/Safedrops\s+(\d+)\s+(\d+\.\d+)/', $line, $matches)) {
                    $salesData['safedrops_count'] = (int) $matches[1];
                    $salesData['safedrops_amount'] = (float) $matches[2];
                }
                if (preg_match('/Cash On Hand\s+(\d+\.\d+)/', $line, $matches)) {
                    $salesData['cash_on_hand'] = (float) $matches[1];
                }
                if (preg_match('/Fuel tax - GST\s+\$\s*(\d+\.\d+)/', $line, $matches)) {
                    $salesData['fuel_tax_gst'] = (float) $matches[1];
                }
                if (preg_match('/^Payouts\s+(\d+\.\d+)/', $line, $matches)) {
                    $salesData['payouts'] = (float) $matches[1];
                }

                // Parse individual payout lines within PAYOUTS section
                if ($currentSection === 'payouts') {
                    if (preg_match('/POS Payout\s+([\d.]+)/', $line, $matches)) {
                        $salesData['pos_payout'] = (float) $matches[1];
                    } elseif (preg_match('/Lotto Payout\s+([\d.]+)/', $line, $matches)) {
                        $salesData['lotto_payout'] = (float) $matches[1];
                    } elseif (preg_match('/Cashback Payout\s+([\d.]+)/', $line, $matches)) {
                        $salesData['cashback_payout'] = (float) $matches[1];
                    } elseif (preg_match('/Uhaul Payout\s+([\d.]+)/', $line, $matches)) {
                        $salesData['uhaul_payout'] = (float) $matches[1];
                    } elseif (preg_match('/Vendor Payout\s+([\d.]+)/', $line, $matches)) {
                        $salesData['vendor_payout'] = (float) $matches[1];
                    }
                }

                if (preg_match('/Total loyalty discounts\s+(\d+\.\d+)/', $line, $matches)) {
                    $salesData['loyalty_discounts'] += (float) $matches[1];
                }

                if ($currentSection === 'pos_totals') {
                    if (preg_match('/VISA\s+(\d+)\s+(\d+\.\d+)\s+\d+\s+\d+\.\d+/', $line, $matches)) {
                        $salesData['pos_visa'] = (float) $matches[2];
                    } elseif (preg_match('/MASTERCARD\s+(\d+)\s+(\d+\.\d+)\s+\d+\s+\d+\.\d+/', $line, $matches)) {
                        $salesData['pos_mastercard'] = (float) $matches[2];
                    } elseif (preg_match('/AMEX\s+(\d+)\s+(\d+\.\d+)\s+\d+\s+\d+\.\d+/', $line, $matches)) {
                        $salesData['pos_amex'] = (float) $matches[2];
                    } elseif (preg_match('/COMMERCIAL\s+(\d+)\s+(\d+\.\d+)\s+\d+\s+\d+\.\d+/', $line, $matches)) {
                        $salesData['pos_commercial'] = (float) $matches[2];
                    } elseif (preg_match('/UP CREDIT\s+(\d+)\s+(\d+\.\d+)\s+\d+\s+\d+\.\d+/', $line, $matches)) {
                        $salesData['pos_up_credit'] = (float) $matches[2];
                    } elseif (preg_match('/DISCOVER\s+(\d+)\s+(\d+\.\d+)\s+\d+\s+\d+\.\d+/', $line, $matches)) {
                        $salesData['pos_discover'] = (float) $matches[2];
                    }
                } elseif ($currentSection === 'debit_totals') {
                    if (preg_match('/INTERAC\s+(\d+)\s+(\d+\.\d+)\s+\d+\s+\d+\.\d+/', $line, $matches)) {
                        $salesData['pos_interac_debit'] = (float) $matches[2];
                        $salesData['pos_debit_transaction_count'] = (int) $matches[1];
                    }
                } elseif ($currentSection === 'afd_credit_totals') {
                    if (preg_match('/VISA\s+(\d+)\s+(\d+\.\d+)\s+\d+\s+\d+\.\d+/', $line, $matches)) {
                        $salesData['afd_visa'] = (float) $matches[2];
                    } elseif (preg_match('/MASTERCARD\s+(\d+)\s+(\d+\.\d+)\s+\d+\s+\d+\.\d+/', $line, $matches)) {
                        $salesData['afd_mastercard'] = (float) $matches[2];
                    } elseif (preg_match('/AMEX\s+(\d+)\s+(\d+\.\d+)\s+\d+\s+\d+\.\d+/', $line, $matches)) {
                        $salesData['afd_amex'] = (float) $matches[2];
                    } elseif (preg_match('/COMMERCIAL\s+(\d+)\s+(\d+\.\d+)\s+\d+\s+\d+\.\d+/', $line, $matches)) {
                        $salesData['afd_commercial'] = (float) $matches[2];
                    } elseif (preg_match('/UP CREDIT\s+(\d+)\s+(\d+\.\d+)\s+\d+\s+\d+\.\d+/', $line, $matches)) {
                        $salesData['afd_up_credit'] = (float) $matches[2];
                    } elseif (preg_match('/DISCOVER\s+(\d+)\s+(\d+\.\d+)\s+\d+\s+\d+\.\d+/', $line, $matches)) {
                        $salesData['afd_discover'] = (float) $matches[2];
                    }
                } elseif ($currentSection === 'afd_debit_totals') {
                    if (preg_match('/INTERAC\s+(\d+)\s+(\d+\.\d+)/', $line, $matches)) {
                        $salesData['afd_interac_debit'] = (float) $matches[2];
                        $salesData['afd_debit_transaction_count'] = (int) $matches[1];
                    }
                }

                if (preg_match('/Grand Total\s+\d+\s+\d+\s+\$\s*(\d+\.\d+)/', $line, $matches)) {
                    $total = (float) $matches[1];
                    if (stripos($currentDepartment, 'CIG SINGLE 25') !== false ||
                        stripos($currentDepartment, 'RBH 25') !== false ||
                        stripos($currentDepartment, 'JTI 25') !== false ||
                        stripos($currentDepartment, 'Imperial 25') !== false ||
                        stripos($currentDepartment, 'Cigar 25') !== false) {
                        $salesData['tobacco_25'] += $total;
                    } elseif (stripos($currentDepartment, 'CIG SINGLE 20') !== false ||
                               stripos($currentDepartment, 'RBH 20') !== false ||
                               stripos($currentDepartment, 'JTI 20') !== false ||
                               stripos($currentDepartment, 'Imperial 20') !== false ||
                               stripos($currentDepartment, 'Cigar 20') !== false ||
                               stripos($currentDepartment, 'CTC') !== false ||
                               stripos($currentDepartment, '20 Packs') !== false) {
                        $salesData['tobacco_20'] += $total;
                    } elseif (stripos($currentDepartment, 'LOTTO') !== false ||
                               stripos($currentDepartment, 'SCRATCH LOTTERY') !== false) {
                        $salesData['lottery_total'] += $total;
                    } elseif (stripos($currentDepartment, 'PHONE CARDS') !== false) {
                        $salesData['prepay_total'] += $total;
                    }
                }

                if ($currentLoyaltySection && preg_match('/Total\s+loyalty\s+discounts\s+([\d,]+\.?\d*)/', $line, $matches)) {
                    $value = floatval(str_replace(',', '', $matches[1]));
                    if ($currentLoyaltySection === 'journey') {
                        $salesData['journey_discount'] = $value;
                    } elseif ($currentLoyaltySection === 'aeroplan') {
                        $salesData['aeroplan_discount'] = $value;
                    }
                }

                if (preg_match('/Total transactions[\s.]+(\d+)/i', $line, $matches)) {
                    $salesData['total_transactions'] = (int) $matches[1];
                }
                if (preg_match('/Fuel only transactions[\s.]+(\d+)/i', $line, $matches)) {
                    $salesData['fuel_transactions'] = (int) $matches[1];
                }

                $fuelDataProcessed = false;
                if (preg_match('/^\s*(Diesel|Regular\(\d+\)|Sup\s*Plus\(\d+\)|Plus\(\d+\))\s+([\d,]+\.?\d*)\s+([\d,]+\.?\d*)\s*$/', $line, $matches)) {
                    $fuelType = trim($matches[1]);
                    $volume = floatval(str_replace(',', '', $matches[2]));
                    $total = floatval(str_replace(',', '', $matches[3]));
                    if (stripos($fuelType, 'diesel') !== false) {
                        $salesData['diesel_volume'] += $volume;
                        $salesData['diesel_total'] += $total;
                    } elseif (stripos($fuelType, 'regular') !== false) {
                        $salesData['regular_volume'] += $volume;
                        $salesData['regular_total'] += $total;
                    } elseif (stripos($fuelType, 'sup') !== false && stripos($fuelType, 'plus') !== false) {
                        $salesData['sup_plus_volume'] += $volume;
                        $salesData['sup_plus_total'] += $total;
                    } elseif (stripos($fuelType, 'plus') !== false) {
                        $salesData['plus_volume'] += $volume;
                        $salesData['plus_total'] += $total;
                    }
                    $fuelDataProcessed = true;
                }

                if (!$fuelDataProcessed && preg_match('/^\s*(Diesel|Regular|Sup\s*Plus|Plus)\s+([\d,]+\.?\d*)\s+([\d,]+\.?\d*)\s*$/', $line, $matches)) {
                    $fuelType = trim($matches[1]);
                    $volume = floatval(str_replace(',', '', $matches[2]));
                    $total = floatval(str_replace(',', '', $matches[3]));
                    if (stripos($fuelType, 'diesel') !== false) {
                        $salesData['diesel_volume'] += $volume;
                        $salesData['diesel_total'] += $total;
                    } elseif (stripos($fuelType, 'regular') !== false) {
                        $salesData['regular_volume'] += $volume;
                        $salesData['regular_total'] += $total;
                    } elseif (stripos($fuelType, 'sup') !== false && stripos($fuelType, 'plus') !== false) {
                        $salesData['sup_plus_volume'] += $volume;
                        $salesData['sup_plus_total'] += $total;
                    } elseif (stripos($fuelType, 'plus') !== false) {
                        $salesData['plus_volume'] += $volume;
                        $salesData['plus_total'] += $total;
                    }
                }
            }

            $salesData['store_transactions'] = $salesData['total_transactions'] - $salesData['fuel_transactions'];

            return ['success' => true, 'data' => $salesData];

        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => 'Error parsing file: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Get list of available import dates with SFT files
     */
    public function getAvailableImportDates(): array
    {
        $dates = FileImport::where(function ($query) {
                $query->where('original_name', 'like', '%.sft')
                    ->orWhere('original_name', 'like', '%.SFT');
            })
            ->select('import_date')
            ->distinct()
            ->orderBy('import_date', 'desc')
            ->pluck('import_date')
            ->map(function ($date) {
                return $date->format('Y-m-d');
            })
            ->toArray();

        return $dates;
    }

    /**
     * Parse the ITEM SALES section of an SFT file content, returning departments and items.
     */
    private function parseItemSalesFromContent(string $content): array
    {
        $lines = explode("\n", $content);

        $departments = [];
        $items = [];

        $inItemSalesSection = false;
        $currentDeptNumber = null;
        $currentDeptName = null;

        $exitSectionHeaders = [
            'POS TOTALS', 'AFD CREDIT POS TOTALS', 'AFD DEBIT POS TOTALS',
            'DEBIT TOTALS', 'PUMP DATA', 'KIOSK TOTALS',
        ];

        foreach ($lines as $line) {
            $trimmed = trim($line);

            // Detect ITEM SALES section header (all-caps centered)
            if (preg_match('/^\s*ITEM SALES\s*$/', $trimmed)) {
                $inItemSalesSection = true;
                continue;
            }

            if (!$inItemSalesSection) {
                continue;
            }

            // Exit on major section headers
            if (in_array($trimmed, $exitSectionHeaders, true)) {
                break;
            }

            // Skip separator lines and empty lines
            if (empty($trimmed) || preg_match('/^-+$/', $trimmed)) {
                continue;
            }

            // Department header: "Department: 000004          CONFECTION"
            if (preg_match('/^Department:\s+(\d+)\s+(.+)$/', $trimmed, $matches)) {
                $currentDeptNumber = (int) $matches[1];
                $currentDeptName = trim($matches[2]);
                continue;
            }

            if ($currentDeptNumber === null) {
                continue;
            }

            // Skip summary lines that are not individual item entries
            if (preg_match('/^(Sub Total|Deposit Total|GST)\b/i', $trimmed)) {
                continue;
            }

            // Grand Total with qty: "Grand Total   32     0 $  118.09"
            if (preg_match('/Grand Total\s+(\d+)\s+\d+\s+\$\s*([\d.]+)/', $trimmed, $matches)) {
                $qty = (float) $matches[1];
                $price = (float) $matches[2];
                if (!isset($departments[$currentDeptNumber])) {
                    $departments[$currentDeptNumber] = ['name' => $currentDeptName, 'qty' => 0, 'price' => 0.0];
                }
                $departments[$currentDeptNumber]['qty'] += $qty;
                $departments[$currentDeptNumber]['price'] += $price;
                continue;
            }

            // Grand Total without qty: "Grand Total            $  127.99"
            if (preg_match('/Grand Total\s+\$\s*([\d.]+)/', $trimmed, $matches)) {
                $price = (float) $matches[1];
                if (!isset($departments[$currentDeptNumber])) {
                    $departments[$currentDeptNumber] = ['name' => $currentDeptName, 'qty' => 0, 'price' => 0.0];
                }
                $departments[$currentDeptNumber]['price'] += $price;
                continue;
            }

            // Item line: "Cadbury Mr Big Ori     1     0 $    3.99"
            if (preg_match('/^(.+?)\s{2,}(\d+)\s+\d+\s+\$\s*([\d.]+)/', $trimmed, $matches)) {
                $itemName = trim($matches[1]);
                $qty = (float) $matches[2];
                $price = (float) $matches[3];

                // Specials prefix: "2xMonsterEnergyDri" → name="MonsterEnergyDri", qty=2×line_qty
                if (preg_match('/^(\d+)x(.+)$/', $itemName, $sm)) {
                    $qty = (int) $sm[1] * $qty;
                    $itemName = trim($sm[2]);
                }

                $items[] = [
                    'department_number' => $currentDeptNumber,
                    'name' => $itemName,
                    'qty' => $qty,
                    'price' => $price,
                ];
            }
        }

        return ['departments' => $departments, 'items' => $items];
    }

    /**
     * Read all SFT files for a date, parse item/department sales, and persist to DB.
     * Existing records for the date are wiped and re-imported (idempotent).
     */
    public function saveItemAndDepartmentSales(string $date, array $fileNames = []): array
    {
        if (!empty($fileNames)) {
            $dir = $this->resolvePath(env('SFT_RECEIVE_PATH', 'pos/data/bulloch/sft'));
            $files = [];
            foreach ($fileNames as $name) {
                $path = $dir . '/' . $name;
                if (file_exists($path)) {
                    $files[] = ['name' => $name, 'size' => filesize($path), 'path' => $path];
                }
            }
        } else {
            $files = $this->scanPosDataDirectory($date);
        }

        if (empty($files)) {
            return [
                'success' => false,
                'message' => "No SFT files found for the date: {$date}",
                'data' => null,
            ];
        }

        // Aggregate across all SFT files for the day
        $allDepartments = [];
        $allItems = [];
        $errors = [];

        foreach ($files as $fileInfo) {
            $content = @file_get_contents($fileInfo['path']);
            if ($content === false) {
                $errors[] = "Could not read file: {$fileInfo['name']}";
                continue;
            }

            $parsed = $this->parseItemSalesFromContent($content);

            // Merge departments (accumulate qty/price across shifts)
            foreach ($parsed['departments'] as $deptNum => $deptData) {
                if (!isset($allDepartments[$deptNum])) {
                    $allDepartments[$deptNum] = $deptData;
                } else {
                    $allDepartments[$deptNum]['qty'] += $deptData['qty'];
                    $allDepartments[$deptNum]['price'] += $deptData['price'];
                }
            }

            foreach ($parsed['items'] as $item) {
                $allItems[] = $item;
            }
        }

        // Delete existing records for this date (delete+re-import)
        ItemSale::where('date', $date)->forceDelete();
        DepartmentSale::where('date', $date)->forceDelete();

        $departmentsSaved = 0;
        $itemsSaved = 0;
        $itemsWithoutProduct = 0;

        // Save departments
        foreach ($allDepartments as $deptNum => $deptData) {
            // Ensure the department exists in pb_departments
            $department = PbDepartment::find($deptNum);
            if (!$department) {
                PbDepartment::create([
                    'department_number' => (string) $deptNum,
                    'description' => $deptData['name'],
                ]);
            }

            DepartmentSale::create([
                'department_number' => $deptNum,
                'qty' => $deptData['qty'],
                'price' => $deptData['price'],
                'date' => $date,
            ]);
            $departmentsSaved++;
        }

        // Save items
        foreach ($allItems as $item) {
            // Look up SKU by english_description LIKE prefix (SFT names are truncated from the right)
            $sku = PbSku::where('english_description', 'like', $item['name'] . '%')->first();
            $itemNumber = $sku?->item_number;

            if (!$itemNumber) {
                $itemsWithoutProduct++;
            }

            ItemSale::create([
                'item_number' => $itemNumber,
                'department_number' => $item['department_number'],
                'name' => $item['name'],
                'qty' => $item['qty'],
                'price' => $item['price'],
                'date' => $date,
            ]);
            $itemsSaved++;
        }

        // Move processed files to POS_BACKUP_PATH/{date}/sft/
        $backupDir = $this->resolvePath(env('POS_BACKUP_PATH', 'pos/data/bulloch/backup')) . "/{$date}/sft";
        if (!is_dir($backupDir)) {
            mkdir($backupDir, 0755, true);
        }
        $filesMoved = 0;
        $mirrorDir = rtrim(env('POS_MIRROR_PATH', '/home/u424211868/dashboard/current/pos/data/trx/receive'), '/');
        $mirrorReady = is_dir($mirrorDir) || @mkdir($mirrorDir, 0755, true);
        if (!$mirrorReady) {
            $errors[] = "Cannot create mirror directory: {$mirrorDir}";
        }
        foreach ($files as $fileInfo) {
            if (file_exists($fileInfo['path'])) {
                // Copy to mirror directory before moving to backup (skip if it is the same folder)
                if ($mirrorReady && realpath($mirrorDir) !== realpath(dirname($fileInfo['path']))
                    && !@copy($fileInfo['path'], "{$mirrorDir}/" . $fileInfo['name'])) {
                    $errors[] = "Could not copy file to mirror directory: {$fileInfo['name']}";
                }

                $dest = "{$backupDir}/" . $fileInfo['name'];
                if (rename($fileInfo['path'], $dest)) {
                    $filesMoved++;
                } else {
                    $errors[] = "Could not move file to backup: {$fileInfo['name']}";
                }
            }
        }

        return [
            'success' => true,
            'message' => "Saved {$departmentsSaved} department sales and {$itemsSaved} item sales for {$date}.",
            'data' => [
                'departments_saved' => $departmentsSaved,
                'items_saved' => $itemsSaved,
                'items_without_product' => $itemsWithoutProduct,
                'files_moved' => $filesMoved,
                'errors' => $errors,
            ],
        ];
    }

    /**
     * Get SFT files for a specific date
     */
    public function getSftFilesForDate(string $importDate): array
    {
        // Ensure the date is in Y-m-d format
        $formattedDate = \Carbon\Carbon::parse($importDate)->format('Y-m-d');
        
        $files = FileImport::whereDate('import_date', $formattedDate)
            ->where(function ($query) {
                $query->where('original_name', 'like', '%.sft')
                    ->orWhere('original_name', 'like', '%.SFT');
            })
            ->select('id', 'original_name', 'file_size', 'processed', 'created_at')
            ->orderBy('created_at', 'desc')
            ->get()
            ->toArray();

        return $files;
    }
}
