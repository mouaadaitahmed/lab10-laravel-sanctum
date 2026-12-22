<?php

namespace Database\Seeders;

use App\Models\Customer;
use Illuminate\Database\Seeder;

class CustomerSeeder extends Seeder
{
    public function run(): void
    {
        $customers = [
            ['name' => 'Sara Benali', 'email' => 'sara.benali@example.com', 'phone' => '0600000001', 'address' => '12 rue des Oliviers, Marrakech'],
            ['name' => 'Youssef El Amrani', 'email' => 'youssef.elamrani@example.com', 'phone' => '0600000002', 'address' => '8 avenue Mohammed V, Casablanca'],
            ['name' => 'Lina Haddad', 'email' => 'lina.haddad@example.com', 'phone' => '0600000003', 'address' => '25 rue de la Liberté, Rabat'],
            ['name' => 'Omar Chraïbi', 'email' => 'omar.chraibi@example.com', 'phone' => '0600000004', 'address' => '3 impasse des Orangers, Agadir'],
            ['name' => 'Nadia Berrada', 'email' => 'nadia.berrada@example.com', 'phone' => '0600000005', 'address' => '17 boulevard Hassan II, Fès'],
            ['name' => 'Karim Tazi', 'email' => 'karim.tazi@example.com', 'phone' => '0600000006', 'address' => '41 rue Ibn Khaldoun, Tanger'],
            ['name' => 'Meryem Alaoui', 'email' => 'meryem.alaoui@example.com', 'phone' => '0600000007', 'address' => '9 rue des Jasmins, Meknès'],
            ['name' => 'Hamza Rami', 'email' => 'hamza.rami@example.com', 'phone' => '0600000008', 'address' => '30 avenue des FAR, Oujda'],
            ['name' => 'Salma Idrissi', 'email' => 'salma.idrissi@example.com', 'phone' => '0600000009', 'address' => '5 rue de la Plage, Essaouira'],
            ['name' => 'Anas Bennis', 'email' => 'anas.bennis@example.com', 'phone' => '0600000010', 'address' => '22 rue du Commerce, Kénitra'],
        ];

        foreach ($customers as $customer) {
            Customer::updateOrCreate(
                ['email' => $customer['email']],
                [
                    'name' => $customer['name'],
                    'phone' => $customer['phone'],
                    'address' => $customer['address'],
                ]
            );
        }
    }
}
