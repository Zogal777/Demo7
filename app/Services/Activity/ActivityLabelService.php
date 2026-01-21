<?php

namespace App\Services\Activity;

class ActivityLabelService
{
    public static function field(string $entity, string $field): string
    {
        $map = self::map();

        if (isset($map[$entity][$field])) {
            return $map[$entity][$field];
        }

        // fallback: snake_case -> Title Case
        $field = str_replace('_', ' ', $field);
        $field = preg_replace('/\s+/', ' ', $field);
        return ucwords(trim($field));
    }

    protected static function map(): array
    {
        return [
            'User' => [
                'name' => 'Name',
                'email' => 'Email',
                'date_of_birth' => 'Date of birth',
                'password' => 'Password',
            ],

            // ✅ SERVICE
            'Service' => [
                'item_name'   => 'Item Name',
                'description' => 'Description',
                'price'       => 'Price (€)',
            ],

            // ✅ CLIENT
            'Client' => [
                'business_name'    => 'Business name',
                'registration_num' => 'Registration number',
                'tax_num'          => 'Tax number',
                'address'          => 'Address',
                'bank_account'     => 'Bank account',
                'contacts'         => 'Contacts',
            ],

            // ✅ INVOICE — как в PDF
            'Invoice' => [
                'invoice_number'     => 'Invoice Nr.',
                'invoice_date'       => 'Invoice Date',
                'payment_date'       => 'Payment Due',
                'company_name'       => 'Seller',
                'company_address'    => 'Seller Address',
                'company_bank'       => 'Seller Bank',
                'client_name'        => 'Buyer',
                'client_address'     => 'Buyer Address',
                'client_bank'        => 'Buyer Bank',

                'total_without_pvn'  => 'Total without VAT (€)',
                'total_pvn'          => 'VAT 21% (€)',
                'total_sum'          => 'Total (€)',

                'items'              => 'Invoice items',
            ],
        ];
    }
}
